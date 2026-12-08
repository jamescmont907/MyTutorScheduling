<?php
include_once realpath(dirname(__FILE__) . '/session.php');
include_once ROOT_SRC_PATH . '/check_admin.php';
include_once ROOT_SRC_PATH . '/helper_functions.php';

$admin_page = BASE_URL . '/dashboards/admin/';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $admin_page);
    exit();
}

if (!csrf_check()) {
    redirect_with($admin_page, 'error', 'Your session expired. Please try again.');
}

$target_user_id = filter_var($_POST['user_id'] ?? '', FILTER_VALIDATE_INT);
$new_role_id = filter_var($_POST['role_id'] ?? '', FILTER_VALIDATE_INT);
if ($target_user_id === false || $target_user_id < 1
    || $new_role_id === false || $new_role_id < 1) {
    redirect_with($admin_page, 'error', 'Select a valid account and role.');
}

if ((int) $target_user_id === (int) $user_id) {
    redirect_with($admin_page, 'error', 'You cannot change your own role.');
}

try {
    $role_statement = $db_connection->prepare('SELECT role_type FROM Roles WHERE role_id = ?');
    $role_statement->bind_param('i', $new_role_id);
    $role_statement->execute();
    $role = $role_statement->get_result()->fetch_assoc();
    $role_statement->close();
    if (!$role) {
        redirect_with($admin_page, 'error', 'The selected role does not exist.');
    }

    $user_statement = $db_connection->prepare('SELECT role_id FROM Users WHERE user_id = ?');
    $user_statement->bind_param('i', $target_user_id);
    $user_statement->execute();
    $target_user = $user_statement->get_result()->fetch_assoc();
    $user_statement->close();
    if (!$target_user) {
        redirect_with($admin_page, 'error', 'The selected account could not be found.');
    }
    if ((int) $target_user['role_id'] === (int) $new_role_id) {
        redirect_with($admin_page, 'message', 'That account already has the selected role.');
    }

    $update_statement = $db_connection->prepare(
        'UPDATE Users SET role_id = ? WHERE user_id = ? AND user_id <> ?');
    $update_statement->bind_param('iii', $new_role_id, $target_user_id, $user_id);
    $update_statement->execute();
    $updated = $update_statement->affected_rows === 1;
    $update_statement->close();

    if (!$updated) {
        redirect_with($admin_page, 'error', 'The account role was not changed. Please try again.');
    }
} catch (mysqli_sql_exception $exception) {
    error_log('admin_role_submit: ' . $exception->getMessage());
    redirect_with($admin_page, 'error', 'The account role could not be updated. Please try again later.');
}

redirect_with($admin_page, 'message', 'Account role updated to ' . $role['role_type'] . '.');
