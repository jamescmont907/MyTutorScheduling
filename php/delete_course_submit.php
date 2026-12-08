<?php
include_once __DIR__ . '/path.php';
include_once ROOT_SRC_PATH . '/config.php';
include_once ROOT_SRC_PATH . '/helper_functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$course_page = BASE_URL . '/mockups/course_management.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $course_page);
    exit();
}

if (empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/index.php');
    exit();
}

if ((int) ($_SESSION['user_role'] ?? 0) !== 1) {
    redirect_with($course_page, 'error', 'Only administrators may remove courses.');
}

if (!csrf_check()) {
    redirect_with($course_page, 'error', 'Your session expired. Please try again.');
}

$course_id = filter_var($_POST['course_id'] ?? '', FILTER_VALIDATE_INT);
if ($course_id === false || $course_id < 1) {
    redirect_with($course_page, 'error', 'Please select a valid course to remove.');
}

$transaction_started = false;

try {
    $db_connection->begin_transaction();
    $transaction_started = true;

    $course_stmt = $db_connection->prepare(
        'SELECT course_id FROM Courses WHERE course_id = ? FOR UPDATE'
    );
    $course_stmt->bind_param('i', $course_id);
    $course_stmt->execute();
    $course = $course_stmt->get_result()->fetch_assoc();
    $course_stmt->close();

    if (!$course) {
        $db_connection->rollback();
        $transaction_started = false;
        redirect_with($course_page, 'error', 'That course no longer exists.');
    }

    $references_stmt = $db_connection->prepare(
        'SELECT
            EXISTS (SELECT 1 FROM Tutor_Courses WHERE course_id = ?) AS has_tutors,
            EXISTS (SELECT 1 FROM Appointments WHERE course_id = ?) AS has_appointments'
    );
    $references_stmt->bind_param('ii', $course_id, $course_id);
    $references_stmt->execute();
    $references = $references_stmt->get_result()->fetch_assoc();
    $references_stmt->close();

    if ((int) $references['has_tutors'] === 1 || (int) $references['has_appointments'] === 1) {
        $db_connection->rollback();
        $transaction_started = false;
        redirect_with(
            $course_page,
            'error',
            'This course cannot be removed while tutors or appointments are associated with it.'
        );
    }

    $delete_stmt = $db_connection->prepare(
        'DELETE FROM Courses WHERE course_id = ?'
    );
    $delete_stmt->bind_param('i', $course_id);
    $delete_stmt->execute();
    $deleted = $delete_stmt->affected_rows;
    $delete_stmt->close();

    if ($deleted !== 1) {
        $db_connection->rollback();
        $transaction_started = false;
        redirect_with($course_page, 'error', 'The course could not be removed.');
    }

    $db_connection->commit();
    $transaction_started = false;
} catch (mysqli_sql_exception $e) {
    if ($transaction_started) {
        $db_connection->rollback();
    }

    error_log('delete_course_submit: ' . $e->getMessage());
    redirect_with($course_page, 'error', 'Could not remove the course. Please try again.');
}

redirect_with($course_page, 'success', 'Course removed successfully.');
