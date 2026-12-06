<?php
/**
 * Account Submit - saves the Add Account form
 *
 * @author    James Montgomery
 * @copyright 2026
 * @version   1.0
 */

include_once (realpath(dirname(__FILE__).'/path.php'));
include_once (realpath(dirname(__FILE__).'/config.php'));

session_start();

$list_page = BASE_URL . "/mockups/accounts.php";
$form_page = BASE_URL . "/mockups/account_form.php";

/* we keep what they typed */
function back_with_error($message, $page) {
    $_SESSION['acct_error'] = $message;
    $_SESSION['acct_old'] = [
        'account_name'     => $_POST['account_name'] ?? '',
        'account_type'     => $_POST['account_type'] ?? '',
        'starting_balance' => $_POST['starting_balance'] ?? '',
    ];
    header("location: " . $page);
    exit();
}

/* only accept the form being submitted */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("location: " . $list_page);
    exit();
}

/* logged in */
if (empty($_SESSION['user_id'])) {
    header("location: " . BASE_URL . "/index.php");
    exit();
}
$user_id = (int)$_SESSION['user_id'];

/* name */
$account_name = trim($_POST['account_name'] ?? '');
if ($account_name === '') {
    back_with_error("Please enter an account name.", $form_page);
}
if (mb_strlen($account_name) > 255) {
    back_with_error("Account name is too long (255 characters max).", $form_page);
}

/* 1 of the 4 allowed by the ENUM in schema.sql */
$account_type = $_POST['account_type'] ?? '';
if (!in_array($account_type, ['checking', 'savings', 'credit', 'cash'], true)) {
    back_with_error("Please choose an account type.", $form_page);
}


$balance_raw = trim($_POST['starting_balance'] ?? '');
if ($balance_raw === '') {
    $balance_raw = '0';
}
if (!is_numeric($balance_raw)) {
    back_with_error("Starting balance must be a number.", $form_page);
}
$starting_balance = round((float)$balance_raw, 2);
if (abs($starting_balance) > 99999999.99) {
    back_with_error("That starting balance is too large.", $form_page);
}

/* save */
try {
    $stmt = $db_connection->prepare(
        "INSERT INTO Accounts (user_id, account_name, account_type, starting_balance)
         VALUES (?, ?, ?, ?)");
    $stmt->bind_param("issd", $user_id, $account_name, $account_type, $starting_balance);
    $stmt->execute();
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() == 1062) {
        back_with_error("You already have an account called \"" . $account_name . "\".", $form_page);
    }
    error_log("account_submit: " . $e->getMessage());
    back_with_error("Something went wrong saving the account. Please try again.", $form_page);
}

$_SESSION['acct_success'] = "Added account: " . $account_name . ".";
header("location: " . $list_page);
exit();
