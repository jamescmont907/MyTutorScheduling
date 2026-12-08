<?php
include_once __DIR__ . '/path.php';
include_once ROOT_SRC_PATH . '/config.php';
include_once ROOT_SRC_PATH . '/helper_functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$user_id = (int) ($_SESSION['user_id'] ?? 0);
$user_role = (int) ($_SESSION['user_role'] ?? 0);
$dashboard_page = $user_role === 3
    ? BASE_URL . '/mockups/tutor_dashboard.php'
    : BASE_URL . '/mockups/dashboard.php';

if ($user_id < 1 || !in_array($user_role, [2, 3], true)) {
    header('Location: ' . BASE_URL . '/index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_with($dashboard_page, 'error', 'This action requires a POST request.');
}

if (!csrf_check()) {
    redirect_with($dashboard_page, 'error', 'Your session expired. Please try again.');
}

$appointment_id_value = $_POST['appointment_id'] ?? '';
$appointment_id = is_string($appointment_id_value)
    ? filter_var($appointment_id_value, FILTER_VALIDATE_INT)
    : false;
if ($appointment_id === false || $appointment_id < 1) {
    redirect_with($dashboard_page, 'error', 'Choose a valid session to cancel.');
}

$transaction_started = false;

try {
    $db_connection->begin_transaction();
    $transaction_started = true;

    $appointment_stmt = $db_connection->prepare(
        'SELECT appointment_id, tutor_id, student_id, appointment_date, start_time, status
         FROM Appointments
         WHERE appointment_id = ?
         FOR UPDATE'
    );
    $appointment_stmt->bind_param('i', $appointment_id);
    $appointment_stmt->execute();
    $appointment = $appointment_stmt->get_result()->fetch_assoc();
    $appointment_stmt->close();

    if (!$appointment) {
        $db_connection->rollback();
        $transaction_started = false;
        redirect_with($dashboard_page, 'error', 'That session no longer exists.');
    }

    $is_participant = $user_role === 2
        ? (int) $appointment['student_id'] === $user_id
        : (int) $appointment['tutor_id'] === $user_id;
    if (!$is_participant) {
        $db_connection->rollback();
        $transaction_started = false;
        redirect_with($dashboard_page, 'error', 'You cannot cancel a session you are not part of.');
    }

    $session_start = new DateTimeImmutable(
        $appointment['appointment_date'] . ' ' . $appointment['start_time']
    );
    if ($appointment['status'] !== 'scheduled' || $session_start <= new DateTimeImmutable()) {
        $db_connection->rollback();
        $transaction_started = false;
        redirect_with($dashboard_page, 'error', 'Only upcoming scheduled sessions can be canceled.');
    }

    $cancel_stmt = $db_connection->prepare(
        "UPDATE Appointments
         SET status = 'canceled'
         WHERE appointment_id = ? AND status = 'scheduled'"
    );
    $cancel_stmt->bind_param('i', $appointment_id);
    $cancel_stmt->execute();
    $updated = $cancel_stmt->affected_rows;
    $cancel_stmt->close();

    if ($updated !== 1) {
        $db_connection->rollback();
        $transaction_started = false;
        redirect_with($dashboard_page, 'error', 'That session could not be canceled.');
    }

    $db_connection->commit();
    $transaction_started = false;
} catch (mysqli_sql_exception $e) {
    if ($transaction_started) {
        $db_connection->rollback();
    }

    error_log('cancel_session_submit: ' . $e->getMessage());
    redirect_with($dashboard_page, 'error', 'Could not cancel the session. Please try again.');
}

redirect_with($dashboard_page, 'success', 'Session canceled successfully.');
