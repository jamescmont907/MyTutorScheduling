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
    redirect_with($course_page, 'error', 'Only administrators may manage tutor courses.');
}

if (!csrf_check()) {
    redirect_with($course_page, 'error', 'Your session expired. Please try again.');
}

$operation = $_POST['operation'] ?? '';
$tutor_id = filter_var($_POST['tutor_id'] ?? '', FILTER_VALIDATE_INT);
$course_id = filter_var($_POST['course_id'] ?? '', FILTER_VALIDATE_INT);

if (
    !is_string($operation)
    || !in_array($operation, ['assign', 'remove'], true)
    || $tutor_id === false || $tutor_id < 1
    || $course_id === false || $course_id < 1
) {
    redirect_with($course_page, 'error', 'Choose a valid tutor and course.');
}

$transaction_started = false;

try {
    $db_connection->begin_transaction();
    $transaction_started = true;

    $tutor_stmt = $db_connection->prepare(
        'SELECT user_id FROM Users WHERE user_id = ? AND role_id = 3 FOR UPDATE'
    );
    $tutor_stmt->bind_param('i', $tutor_id);
    $tutor_stmt->execute();
    $tutor = $tutor_stmt->get_result()->fetch_assoc();
    $tutor_stmt->close();

    $course_stmt = $db_connection->prepare(
        'SELECT course_id FROM Courses WHERE course_id = ? FOR UPDATE'
    );
    $course_stmt->bind_param('i', $course_id);
    $course_stmt->execute();
    $course = $course_stmt->get_result()->fetch_assoc();
    $course_stmt->close();

    if (!$tutor || !$course) {
        $db_connection->rollback();
        $transaction_started = false;
        redirect_with($course_page, 'error', 'That tutor or course no longer exists.');
    }

    if ($operation === 'assign') {
        $existing_stmt = $db_connection->prepare(
            'SELECT tutor_course_id
             FROM Tutor_Courses
             WHERE user_id = ? AND course_id = ?
             LIMIT 1
             FOR UPDATE'
        );
        $existing_stmt->bind_param('ii', $tutor_id, $course_id);
        $existing_stmt->execute();
        $existing_assignment = $existing_stmt->get_result()->fetch_assoc();
        $existing_stmt->close();

        if ($existing_assignment) {
            $db_connection->rollback();
            $transaction_started = false;
            redirect_with($course_page, 'error', 'That course is already assigned to this tutor.');
        }

        $assignment_stmt = $db_connection->prepare(
            'INSERT INTO Tutor_Courses (user_id, course_id) VALUES (?, ?)'
        );
        $assignment_stmt->bind_param('ii', $tutor_id, $course_id);
        $assignment_stmt->execute();
        $assignment_stmt->close();
    } else {
        $assignment_stmt = $db_connection->prepare(
            'DELETE FROM Tutor_Courses WHERE user_id = ? AND course_id = ?'
        );
        $assignment_stmt->bind_param('ii', $tutor_id, $course_id);
        $assignment_stmt->execute();
        $deleted = $assignment_stmt->affected_rows;
        $assignment_stmt->close();

        if ($deleted === 0) {
            $db_connection->rollback();
            $transaction_started = false;
            redirect_with($course_page, 'error', 'That tutor-course assignment no longer exists.');
        }
    }

    $db_connection->commit();
    $transaction_started = false;
} catch (mysqli_sql_exception $e) {
    if ($transaction_started) {
        $db_connection->rollback();
    }

    error_log('tutor_course_submit: ' . $e->getMessage());
    redirect_with($course_page, 'error', 'Could not update the tutor-course assignment. Please try again.');
}

redirect_with(
    $course_page,
    'success',
    $operation === 'assign' ? 'Course assigned to tutor successfully.' : 'Tutor-course assignment removed.'
);
