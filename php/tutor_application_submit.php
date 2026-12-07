<?php
/**
 * Validate and store a tutor application document upload.
 */
include_once realpath(dirname(__FILE__) . '/student_page.php');

$application_page = BASE_URL . '/mockups/tutor_application.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $application_page);
    exit();
}

if (!csrf_check()) {
    redirect_with($application_page, 'error', 'Your session expired. Please try again.');
}

$courses_input = $_POST['courses'] ?? '';
if (!is_string($courses_input)) {
    redirect_with($application_page, 'error', 'Enter the courses you wish to tutor.');
}
$potential_courses = trim($courses_input);
if ($potential_courses === '') {
    redirect_with($application_page, 'error', 'Enter the courses you wish to tutor.');
}
if (mb_strlen($potential_courses, 'UTF-8') > 255) {
    redirect_with($application_page, 'error', 'Keep the courses list to 255 characters or fewer.');
}

$upload = $_FILES['application_document'] ?? null;
if (!is_array($upload) || !isset($upload['error'])) {
    redirect_with($application_page, 'error', 'Choose a PDF document to upload.');
}

if ($upload['error'] !== UPLOAD_ERR_OK) {
    if ($upload['error'] === UPLOAD_ERR_INI_SIZE || $upload['error'] === UPLOAD_ERR_FORM_SIZE) {
        redirect_with($application_page, 'error', 'The document exceeds the 10 MB upload limit.');
    }
    if ($upload['error'] === UPLOAD_ERR_NO_FILE) {
        redirect_with($application_page, 'error', 'Choose a PDF document to upload.');
    }

    error_log('tutor_application_submit: PHP upload error ' . (int) $upload['error']);
    redirect_with($application_page, 'error', 'The document could not be uploaded. Please try again.');
}

$maximum_size = 10 * 1024 * 1024;
$temporary_path = $upload['tmp_name'] ?? '';
$file_size = (int) ($upload['size'] ?? 0);
$original_name = basename(str_replace('\\', '/', (string) ($upload['name'] ?? '')));
$original_name = trim(preg_replace('/[\x00-\x1F\x7F]/', '', $original_name) ?? '');

if ($file_size < 1 || $file_size > $maximum_size) {
    redirect_with($application_page, 'error', 'Choose a document no larger than 10 MB.');
}
if ($original_name === '' || strtolower(pathinfo($original_name, PATHINFO_EXTENSION)) !== 'pdf') {
    redirect_with($application_page, 'error', 'Only PDF documents are accepted.');
}
if (!is_uploaded_file($temporary_path)) {
    redirect_with($application_page, 'error', 'The uploaded document could not be verified. Please try again.');
}

$file_info = new finfo(FILEINFO_MIME_TYPE);
$mime_type = $file_info->file($temporary_path);
if ($mime_type !== 'application/pdf') {
    redirect_with($application_page, 'error', 'The selected file is not a valid PDF document.');
}

$original_name = mb_substr($original_name, 0, 255, 'UTF-8');
$stored_name = bin2hex(random_bytes(16)) . '.pdf';
$upload_directory = dirname(__DIR__, 3)
    . DIRECTORY_SEPARATOR . 'private_uploads'
    . DIRECTORY_SEPARATOR . 'tutor_applications';

if (!is_dir($upload_directory)
    && !mkdir($upload_directory, 0700, true)
    && !is_dir($upload_directory)) {
    error_log('tutor_application_submit: unable to create private upload directory');
    redirect_with($application_page, 'error', 'Uploads are temporarily unavailable. Please try again later.');
}
if (!is_writable($upload_directory)) {
    error_log('tutor_application_submit: private upload directory is not writable');
    redirect_with($application_page, 'error', 'Uploads are temporarily unavailable. Please try again later.');
}

$stored_path = $upload_directory . DIRECTORY_SEPARATOR . $stored_name;
if (!move_uploaded_file($temporary_path, $stored_path)) {
    error_log('tutor_application_submit: unable to move uploaded document');
    redirect_with($application_page, 'error', 'The document could not be saved. Please try again.');
}

try {
    $statement = $db_connection->prepare(
        'INSERT INTO Tutor_Application
            (user_id, original_filename, stored_filename, mime_type, file_size, potential_courses)
         VALUES (?, ?, ?, ?, ?, ?)');
    $statement->bind_param(
        'isssis',
        $user_id,
        $original_name,
        $stored_name,
        $mime_type,
        $file_size,
        $potential_courses
    );
    $statement->execute();
    $statement->close();
} catch (mysqli_sql_exception $exception) {
    error_log('tutor_application_submit: ' . $exception->getMessage());
    if (!unlink($stored_path)) {
        error_log('tutor_application_submit: unable to remove document after database failure');
    }
    redirect_with($application_page, 'error', 'We could not save your application. Please try again later.');
}

redirect_with($application_page, 'message', 'Your application was submitted successfully.');
