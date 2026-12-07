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
    redirect_with($course_page, 'error', 'Only administrators may add courses.');
}

$course_code = $_POST['course_code'] ?? '';
$course_name = $_POST['course_name'] ?? '';

if (!is_string($course_code) || !is_string($course_name)) {
    $course_code = '';
    $course_name = '';
    $_SESSION['course_form'] = [
        'course_code' => $course_code,
        'course_name' => $course_name,
    ];
    redirect_with($course_page, 'error', 'Please enter a valid course code and name.');
}

$course_code = trim($course_code);
$course_name = trim($course_name);
$_SESSION['course_form'] = [
    'course_code' => $course_code,
    'course_name' => $course_name,
];

if (!csrf_check()) {
    redirect_with($course_page, 'error', 'Your session expired. Please try again.');
}

if ($course_code === '' || mb_strlen($course_code, 'UTF-8') > 10) {
    redirect_with($course_page, 'error', 'Course code is required and must be 10 characters or fewer.');
}

if ($course_name === '' || mb_strlen($course_name, 'UTF-8') > 255) {
    redirect_with($course_page, 'error', 'Course name is required and must be 255 characters or fewer.');
}

try {
    $stmt = $db_connection->prepare(
        'INSERT INTO Courses (course_code, course_name) VALUES (?, ?)'
    );
    $stmt->bind_param('ss', $course_code, $course_name);
    $stmt->execute();
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    if ((int) $e->getCode() === 1062) {
        redirect_with($course_page, 'error', 'That course already exists.');
    }

    error_log('add_course_submit: ' . $e->getMessage());
    redirect_with($course_page, 'error', 'Could not save the course. Please try again.');
}

unset($_SESSION['course_form']);
redirect_with($course_page, 'success', 'Course added successfully.');
