<?php
include_once __DIR__ . '/path.php';
include_once ROOT_SRC_PATH . '/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond_open_times($status, array $payload) {
    http_response_code($status);
    echo json_encode($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    respond_open_times(405, ['success' => false, 'message' => 'This action requires a GET request.']);
}

if (empty($_SESSION['user_id'])) {
    respond_open_times(401, ['success' => false, 'message' => 'Please sign in again.']);
}

if ((int) ($_SESSION['user_role'] ?? 0) !== 2) {
    respond_open_times(403, ['success' => false, 'message' => 'Only students may view tutor availability.']);
}

$tutor_value = $_GET['tutor_id'] ?? '';
$date_value = $_GET['date'] ?? '';
$tutor_id = is_string($tutor_value) ? filter_var($tutor_value, FILTER_VALIDATE_INT) : false;
$date = is_string($date_value)
    ? DateTimeImmutable::createFromFormat('!Y-m-d', $date_value)
    : false;

if (
    $tutor_id === false || $tutor_id < 1
    || !$date
    || $date->format('Y-m-d') !== $date_value
    || $date < new DateTimeImmutable('today')
) {
    respond_open_times(400, ['success' => false, 'message' => 'Choose a valid tutor and session date.']);
}

try {
    $tutor_stmt = $db_connection->prepare(
        'SELECT user_id FROM Users WHERE user_id = ? AND role_id = 3'
    );
    $tutor_stmt->bind_param('i', $tutor_id);
    $tutor_stmt->execute();
    $is_tutor = (bool) $tutor_stmt->get_result()->fetch_assoc();
    $tutor_stmt->close();

    if (!$is_tutor) {
        respond_open_times(404, ['success' => false, 'message' => 'Choose a valid tutor.']);
    }

    $day_of_week = $date->format('l');
    $availability_stmt = $db_connection->prepare(
        'SELECT start_time, end_time
         FROM Tutor_Availability
         WHERE user_id = ? AND day_of_week = ?
         ORDER BY start_time'
    );
    $availability_stmt->bind_param('is', $tutor_id, $day_of_week);
    $availability_stmt->execute();
    $availability = $availability_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $availability_stmt->close();

    $appointments_stmt = $db_connection->prepare(
        "SELECT start_time, end_time
         FROM Appointments
         WHERE (tutor_id = ? OR student_id = ?)
           AND appointment_date = ? AND status <> 'canceled'
         ORDER BY start_time"
    );
    $appointment_date = $date->format('Y-m-d');
    $student_id = (int) $_SESSION['user_id'];
    $appointments_stmt->bind_param('iis', $tutor_id, $student_id, $appointment_date);
    $appointments_stmt->execute();
    $appointments = $appointments_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $appointments_stmt->close();
} catch (mysqli_sql_exception $e) {
    error_log('tutor_open_times: ' . $e->getMessage());
    respond_open_times(500, ['success' => false, 'message' => 'Could not load tutor availability. Please try again.']);
}

$to_minutes = function ($time): int {
    return ((int) substr($time, 0, 2) * 60) + (int) substr($time, 3, 2);
};
$from_minutes = function (int $minutes): string {
    return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
};

$open_times = [];
foreach ($availability as $slot) {
    $slot_start = $to_minutes($slot['start_time']);
    $slot_end = $to_minutes($slot['end_time']);
    $cursor = $slot_start;

    foreach ($appointments as $appointment) {
        $busy_start = $to_minutes($appointment['start_time']);
        $busy_end = $to_minutes($appointment['end_time']);
        if ($busy_end <= $cursor || $busy_start >= $slot_end) {
            continue;
        }

        if ($busy_start > $cursor) {
            $open_times[] = [
                'start' => $from_minutes($cursor),
                'end' => $from_minutes(min($busy_start, $slot_end)),
            ];
        }
        $cursor = max($cursor, $busy_end);
        if ($cursor >= $slot_end) {
            break;
        }
    }

    if ($cursor < $slot_end) {
        $open_times[] = [
            'start' => $from_minutes($cursor),
            'end' => $from_minutes($slot_end),
        ];
    }
}

respond_open_times(200, ['success' => true, 'open_times' => $open_times]);
