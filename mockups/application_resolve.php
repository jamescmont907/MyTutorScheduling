<?php
include_once realpath(dirname(__FILE__, 2) . '/php/session.php');
include_once ROOT_SRC_PATH . '/check_admin.php';
include_once ROOT_SRC_PATH . '/finance.php';

$review_page = BASE_URL . '/mockups/application_review.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $review_page);
    exit();
}

if (!csrf_check()) {
    redirect_with($review_page, 'error', 'Your session expired. Please try again.');
}

$requested_document_id = $_POST['document_id'] ?? '';
$document_id = is_string($requested_document_id)
    ? filter_var($requested_document_id, FILTER_VALIDATE_INT)
    : false;
if ($document_id === false || $document_id < 1) {
    redirect_with($review_page, 'error', 'Select a valid application.');
}

$show_resolved = isset($_POST['show_resolved'])
    && is_string($_POST['show_resolved'])
    && $_POST['show_resolved'] === '1';
$redirect_page = $review_page . ($show_resolved ? '?show_resolved=1' : '');

try {
    $statement = $db_connection->prepare(
        'UPDATE Tutor_Application_Documents
         SET resolved = TRUE
         WHERE application_document_id = ? AND resolved = FALSE');
    $statement->bind_param('i', $document_id);
    $statement->execute();
    $updated = $statement->affected_rows === 1;
    $statement->close();

    if (!$updated) {
        $check_statement = $db_connection->prepare(
            'SELECT resolved
             FROM Tutor_Application_Documents
             WHERE application_document_id = ?');
        $check_statement->bind_param('i', $document_id);
        $check_statement->execute();
        $application = $check_statement->get_result()->fetch_assoc();
        $check_statement->close();

        if (!$application) {
            redirect_with($redirect_page, 'error', 'The application could not be found.');
        }
        if ((bool) $application['resolved']) {
            redirect_with($redirect_page, 'message', 'This application was already resolved.');
        }

        redirect_with($redirect_page, 'error', 'The application could not be marked resolved.');
    }
} catch (mysqli_sql_exception $exception) {
    error_log('application_resolve: ' . $exception->getMessage());
    redirect_with($redirect_page, 'error', 'The application could not be updated. Please try again later.');
}

redirect_with($redirect_page, 'message', 'Application marked resolved.');
