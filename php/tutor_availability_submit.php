<?php
include_once __DIR__ . '/path.php';
include_once ROOT_SRC_PATH . '/config.php';
include_once ROOT_SRC_PATH . '/helper_functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

function respond_tutor_availability($status, array $payload) {
    http_response_code($status);
    echo json_encode($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond_tutor_availability(405, ['success' => false, 'message' => 'This action requires a POST request.']);
}

if (empty($_SESSION['user_id'])) {
    respond_tutor_availability(401, ['success' => false, 'message' => 'Please sign in again.']);
}

if ((int) ($_SESSION['user_role'] ?? 0) !== 3) {
    respond_tutor_availability(403, ['success' => false, 'message' => 'Only tutors may manage availability.']);
}

if (!csrf_check()) {
    respond_tutor_availability(403, ['success' => false, 'message' => 'Your session expired. Refresh the page and try again.']);
}

$operation = $_POST['operation'] ?? '';
$day = $_POST['day'] ?? '';
$start_value = $_POST['start_time'] ?? '';
$end_value = $_POST['end_time'] ?? '';
$availability_id_value = $_POST['availability_id'] ?? '';

if (
    !is_string($operation)
    || !in_array($operation, ['save', 'delete'], true)
    || !is_string($availability_id_value)
) {
    respond_tutor_availability(400, ['success' => false, 'message' => 'Choose a valid availability action.']);
}

$availability_id = $availability_id_value === ''
    ? 0
    : filter_var($availability_id_value, FILTER_VALIDATE_INT);
if ($availability_id === false || $availability_id < 0) {
    respond_tutor_availability(400, ['success' => false, 'message' => 'Choose a valid availability time.']);
}

if ($operation === 'delete' && $availability_id < 1) {
    respond_tutor_availability(400, ['success' => false, 'message' => 'Choose an availability time to remove.']);
}

$valid_days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
if ($operation === 'save') {
    if (
        !is_string($day)
        || !in_array($day, $valid_days, true)
        || !is_string($start_value)
        || !is_string($end_value)
        || preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $start_value) !== 1
        || preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $end_value) !== 1
        || $start_value >= $end_value
    ) {
        respond_tutor_availability(400, ['success' => false, 'message' => 'Enter a valid day and time range.']);
    }
}

$user_id = (int) $_SESSION['user_id'];
$transaction_started = false;

try {
    $db_connection->begin_transaction();
    $transaction_started = true;

    $user_stmt = $db_connection->prepare(
        'SELECT user_id FROM Users WHERE user_id = ? AND role_id = 3 FOR UPDATE'
    );
    $user_stmt->bind_param('i', $user_id);
    $user_stmt->execute();
    $tutor = $user_stmt->get_result()->fetch_assoc();
    $user_stmt->close();

    if (!$tutor) {
        $db_connection->rollback();
        $transaction_started = false;
        respond_tutor_availability(403, ['success' => false, 'message' => 'Only tutors may manage availability.']);
    }

    if ($operation === 'delete') {
        $delete_stmt = $db_connection->prepare(
            'DELETE FROM Tutor_Availability WHERE availability_id = ? AND user_id = ?'
        );
        $delete_stmt->bind_param('ii', $availability_id, $user_id);
        $delete_stmt->execute();
        $deleted = $delete_stmt->affected_rows;
        $delete_stmt->close();

        if ($deleted !== 1) {
            $db_connection->rollback();
            $transaction_started = false;
            respond_tutor_availability(404, ['success' => false, 'message' => 'That availability time no longer exists.']);
        }

        $db_connection->commit();
        $transaction_started = false;
        respond_tutor_availability(200, [
            'success' => true,
            'message' => 'Availability removed successfully.',
            'availabilityId' => $availability_id,
        ]);
    }

    $start_time = $start_value . ':00';
    $end_time = $end_value . ':00';

    if ($availability_id > 0) {
        $existing_stmt = $db_connection->prepare(
            'SELECT availability_id
             FROM Tutor_Availability
             WHERE availability_id = ? AND user_id = ?
             FOR UPDATE'
        );
        $existing_stmt->bind_param('ii', $availability_id, $user_id);
        $existing_stmt->execute();
        $existing = $existing_stmt->get_result()->fetch_assoc();
        $existing_stmt->close();

        if (!$existing) {
            $db_connection->rollback();
            $transaction_started = false;
            respond_tutor_availability(404, ['success' => false, 'message' => 'That availability time no longer exists.']);
        }

        $overlap_stmt = $db_connection->prepare(
            'SELECT availability_id
             FROM Tutor_Availability
             WHERE user_id = ?
               AND day_of_week = ?
               AND start_time < ?
               AND end_time > ?
               AND availability_id <> ?
             LIMIT 1
             FOR UPDATE'
        );
        $overlap_stmt->bind_param('isssi', $user_id, $day, $end_time, $start_time, $availability_id);
    } else {
        $overlap_stmt = $db_connection->prepare(
            'SELECT availability_id
             FROM Tutor_Availability
             WHERE user_id = ?
               AND day_of_week = ?
               AND start_time < ?
               AND end_time > ?
             LIMIT 1
             FOR UPDATE'
        );
        $overlap_stmt->bind_param('isss', $user_id, $day, $end_time, $start_time);
    }

    $overlap_stmt->execute();
    $has_overlap = (bool) $overlap_stmt->get_result()->fetch_assoc();
    $overlap_stmt->close();

    if ($has_overlap) {
        $db_connection->rollback();
        $transaction_started = false;
        respond_tutor_availability(409, [
            'success' => false,
            'message' => 'This time overlaps with another availability slot.',
        ]);
    }

    if ($availability_id > 0) {
        $save_stmt = $db_connection->prepare(
            'UPDATE Tutor_Availability
             SET day_of_week = ?, start_time = ?, end_time = ?
             WHERE availability_id = ? AND user_id = ?'
        );
        $save_stmt->bind_param('sssii', $day, $start_time, $end_time, $availability_id, $user_id);
        $save_stmt->execute();
        $save_stmt->close();
    } else {
        $save_stmt = $db_connection->prepare(
            'INSERT INTO Tutor_Availability (user_id, day_of_week, start_time, end_time)
             VALUES (?, ?, ?, ?)'
        );
        $save_stmt->bind_param('isss', $user_id, $day, $start_time, $end_time);
        $save_stmt->execute();
        $availability_id = (int) $db_connection->insert_id;
        $save_stmt->close();
    }

    $db_connection->commit();
    $transaction_started = false;
} catch (mysqli_sql_exception $e) {
    if ($transaction_started) {
        $db_connection->rollback();
    }

    error_log('tutor_availability_submit: ' . $e->getMessage());
    respond_tutor_availability(500, [
        'success' => false,
        'message' => 'Could not save availability. Please try again.',
    ]);
}

respond_tutor_availability(200, [
    'success' => true,
    'message' => 'Availability saved successfully.',
    'availability' => [
        'id' => $availability_id,
        'day' => $day,
        'startTime' => $start_time,
        'endTime' => $end_time,
    ],
]);
