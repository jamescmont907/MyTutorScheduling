<?php
include_once __DIR__ . '/path.php';
include_once ROOT_SRC_PATH . '/config.php';
include_once ROOT_SRC_PATH . '/helper_functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

function respond_booking($status, array $payload) {
    http_response_code($status);
    echo json_encode($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond_booking(405, ['success' => false, 'message' => 'This action requires a POST request.']);
}

if (empty($_SESSION['user_id'])) {
    respond_booking(401, ['success' => false, 'message' => 'Please sign in again.']);
}

if ((int) ($_SESSION['user_role'] ?? 0) !== 2) {
    respond_booking(403, ['success' => false, 'message' => 'Only students may schedule sessions.']);
}

if (
    !isset($_POST['csrf_token'])
    || !is_string($_POST['csrf_token'])
    || !csrf_check()
) {
    respond_booking(403, ['success' => false, 'message' => 'Your session expired. Refresh the page and try again.']);
}

$date_value = $_POST['appointment_date'] ?? '';
$tutor_value = $_POST['tutor_id'] ?? '';
$course_value = $_POST['course_id'] ?? '';
$start_value = $_POST['start_time'] ?? '';
$duration_value = $_POST['duration_minutes'] ?? '';

if (
    !is_string($date_value)
    || !is_string($tutor_value)
    || !is_string($course_value)
    || !is_string($start_value)
    || !is_string($duration_value)
) {
    respond_booking(400, ['success' => false, 'message' => 'Complete all session details.']);
}

$appointment_date = DateTimeImmutable::createFromFormat('!Y-m-d', $date_value);
if (!$appointment_date || $appointment_date->format('Y-m-d') !== $date_value) {
    respond_booking(400, ['success' => false, 'message' => 'Choose a valid session date.']);
}
if ($appointment_date < new DateTimeImmutable('today')) {
    respond_booking(400, ['success' => false, 'message' => 'Sessions must be scheduled for today or a future date.']);
}

$tutor_id = filter_var($tutor_value, FILTER_VALIDATE_INT);
$course_id = filter_var($course_value, FILTER_VALIDATE_INT);
$duration = filter_var($duration_value, FILTER_VALIDATE_INT);
if (
    $tutor_id === false || $tutor_id < 1
    || $course_id === false || $course_id < 1
    || !in_array($duration, [30, 60, 90], true)
    || preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $start_value) !== 1
) {
    respond_booking(400, ['success' => false, 'message' => 'Choose a valid tutor, course, start time, and session length.']);
}

$session_start_at = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date_value . ' ' . $start_value);
if (!$session_start_at || $session_start_at <= new DateTimeImmutable()) {
    respond_booking(400, ['success' => false, 'message' => 'Choose a start time later than now.']);
}

$start_minutes = ((int) substr($start_value, 0, 2) * 60) + (int) substr($start_value, 3, 2);
$end_minutes = $start_minutes + $duration;
if ($end_minutes >= 24 * 60) {
    respond_booking(400, ['success' => false, 'message' => 'The session must end before midnight.']);
}

$start_time = sprintf('%02d:%02d:00', intdiv($start_minutes, 60), $start_minutes % 60);
$end_time = sprintf('%02d:%02d:00', intdiv($end_minutes, 60), $end_minutes % 60);
$day_of_week = $appointment_date->format('l');
$student_id = (int) $_SESSION['user_id'];
$transaction_started = false;

try {
    $db_connection->begin_transaction();
    $transaction_started = true;

    $lock_stmt = $db_connection->prepare(
        'SELECT user_id, role_id
         FROM Users
         WHERE user_id IN (?, ?)
         ORDER BY user_id
         FOR UPDATE'
    );
    $lock_stmt->bind_param('ii', $student_id, $tutor_id);
    $lock_stmt->execute();
    $roles = [];
    foreach ($lock_stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $user) {
        $roles[(int) $user['user_id']] = (int) $user['role_id'];
    }
    $lock_stmt->close();

    if (($roles[$student_id] ?? null) !== 2 || ($roles[$tutor_id] ?? null) !== 3) {
        $db_connection->rollback();
        $transaction_started = false;
        respond_booking(400, ['success' => false, 'message' => 'Choose a valid tutor.']);
    }

    $course_stmt = $db_connection->prepare(
        'SELECT c.course_code, c.course_name
         FROM Tutor_Courses tc
         JOIN Courses c ON c.course_id = tc.course_id
         WHERE tc.user_id = ? AND tc.course_id = ?
         LIMIT 1'
    );
    $course_stmt->bind_param('ii', $tutor_id, $course_id);
    $course_stmt->execute();
    $course = $course_stmt->get_result()->fetch_assoc();
    $course_stmt->close();

    if (!$course) {
        $db_connection->rollback();
        $transaction_started = false;
        respond_booking(400, ['success' => false, 'message' => 'Choose a course offered by this tutor.']);
    }

    $tutor_name_stmt = $db_connection->prepare(
        'SELECT c.first_name, c.last_name
         FROM Users u
         JOIN Contacts c ON c.contact_id = u.contact_id
         WHERE u.user_id = ?'
    );
    $tutor_name_stmt->bind_param('i', $tutor_id);
    $tutor_name_stmt->execute();
    $tutor_name = $tutor_name_stmt->get_result()->fetch_assoc();
    $tutor_name_stmt->close();

    $availability_stmt = $db_connection->prepare(
        'SELECT availability_id
         FROM Tutor_Availability
         WHERE user_id = ?
           AND day_of_week = ?
           AND start_time <= ?
           AND end_time >= ?
         LIMIT 1
         FOR UPDATE'
    );
    $availability_stmt->bind_param('isss', $tutor_id, $day_of_week, $start_time, $end_time);
    $availability_stmt->execute();
    $is_available = (bool) $availability_stmt->get_result()->fetch_assoc();
    $availability_stmt->close();

    if (!$is_available) {
        $db_connection->rollback();
        $transaction_started = false;
        respond_booking(409, ['success' => false, 'message' => 'That time is outside the tutor’s availability.']);
    }

    $tutor_conflict_stmt = $db_connection->prepare(
        "SELECT appointment_id
         FROM Appointments
         WHERE tutor_id = ?
           AND appointment_date = ?
           AND status <> 'canceled'
           AND start_time < ?
           AND end_time > ?
         LIMIT 1"
    );
    $tutor_conflict_stmt->bind_param('isss', $tutor_id, $date_value, $end_time, $start_time);
    $tutor_conflict_stmt->execute();
    $tutor_has_conflict = (bool) $tutor_conflict_stmt->get_result()->fetch_assoc();
    $tutor_conflict_stmt->close();

    if ($tutor_has_conflict) {
        $db_connection->rollback();
        $transaction_started = false;
        respond_booking(409, ['success' => false, 'message' => 'The tutor already has a session at that time.']);
    }

    $student_conflict_stmt = $db_connection->prepare(
        "SELECT appointment_id
         FROM Appointments
         WHERE student_id = ?
           AND appointment_date = ?
           AND status <> 'canceled'
           AND start_time < ?
           AND end_time > ?
         LIMIT 1"
    );
    $student_conflict_stmt->bind_param('isss', $student_id, $date_value, $end_time, $start_time);
    $student_conflict_stmt->execute();
    $student_has_conflict = (bool) $student_conflict_stmt->get_result()->fetch_assoc();
    $student_conflict_stmt->close();

    if ($student_has_conflict) {
        $db_connection->rollback();
        $transaction_started = false;
        respond_booking(409, ['success' => false, 'message' => 'You already have a session at that time.']);
    }

    $insert_stmt = $db_connection->prepare(
        "INSERT INTO Appointments
            (tutor_id, student_id, course_id, appointment_date, start_time, end_time, status)
         VALUES (?, ?, ?, ?, ?, ?, 'scheduled')"
    );
    $insert_stmt->bind_param(
        'iiisss',
        $tutor_id,
        $student_id,
        $course_id,
        $date_value,
        $start_time,
        $end_time
    );
    $insert_stmt->execute();
    $appointment_id = (int) $db_connection->insert_id;
    $insert_stmt->close();
    $db_connection->commit();
    $transaction_started = false;
} catch (mysqli_sql_exception $e) {
    if ($transaction_started) {
        $db_connection->rollback();
    }

    error_log('book_session_submit: ' . $e->getMessage());
    respond_booking(500, ['success' => false, 'message' => 'Could not schedule the session. Please try again.']);
}

respond_booking(200, [
    'success' => true,
    'message' => 'Session scheduled successfully.',
    'appointment' => [
        'id' => $appointment_id,
        'title' => trim($course['course_code'] . ' ' . $course['course_name'] . ' - ' .
            $tutor_name['first_name'] . ' ' . $tutor_name['last_name']),
        'start' => $date_value . 'T' . $start_time,
        'end' => $date_value . 'T' . $end_time,
    ],
]);
