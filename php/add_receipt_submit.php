<?php
/**
 * Add Receipt - saves te Receipt page form as a new expense in Transactions
 *
 * @author    James Montgomery
 * @copyright today 2026
 * @version   1.0
 */

include_once (realpath(dirname(__FILE__).'/path.php'));
include_once (realpath(dirname(__FILE__).'/config.php'));

session_start();

$receipt_page = BASE_URL . "/mockups/receipt.php";

/* expense type */
const EXPENSE_TYPE_ID = 2;

function back_with_error($message, $page) {
    $_SESSION['receipt_error'] = $message;
    $_SESSION['receipt_old'] = [
        'merchant'     => $_POST['merchant'] ?? '',
        'receipt_date' => $_POST['receipt_date'] ?? '',
        'category_id'  => $_POST['category_id'] ?? '',
        'account_id'   => $_POST['account_id'] ?? '',
        'subtotal'     => $_POST['subtotal'] ?? '',
        'tax'          => $_POST['tax'] ?? '',
        'tip'          => $_POST['tip'] ?? '',
        'total'        => $_POST['total'] ?? '',
    ];
    header("location: " . $page);
    exit();
}

/* take a money field into a number, or null if it was left blank */
function money_or_null($value) {
    $value = trim((string)$value);
    if ($value === '') {
        return null;
    }
    if (!is_numeric($value) || $value < 0) {
        return false;
    }
    return round((float)$value, 2);
}


/* only accept post reuqest */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("location: " . $receipt_page);
    exit();
}

/* logged in */
if (empty($_SESSION['user_id'])) {
    header("location: " . BASE_URL . "/index.php");
    exit();
}
$user_id = (int)$_SESSION['user_id'];

/* merchant > saved as the transaction descriptio */
$merchant = trim($_POST['merchant'] ?? '');
if ($merchant === '') {
    back_with_error("Please enter the merchant.", $receipt_page);
}
if (mb_strlen($merchant) > 250) {
    back_with_error("Merchant name is too long (250 characters max).", $receipt_page);
}

/* date must be a real date in YYYY-MM-DD form */
$receipt_date = $_POST['receipt_date'] ?? '';
$date = DateTime::createFromFormat('Y-m-d', $receipt_date);
if (!$date || $date->format('Y-m-d') !== $receipt_date) {
    back_with_error("ENTER VALID DATE!", $receipt_page);
}

/* use sub+tax+tip=total unless they give us one and make sure input is valid*/
$total    = money_or_null($_POST['total'] ?? '');
$subtotal = money_or_null($_POST['subtotal'] ?? '');
$tax      = money_or_null($_POST['tax'] ?? '');
$tip      = money_or_null($_POST['tip'] ?? '');

if ($total === false || $subtotal === false || $tax === false || $tip === false) {
    back_with_error("Amounts must be numbers of 0 or more.", $receipt_page);
}
if ($total === null) {
    $total = round(($subtotal ?? 0) + ($tax ?? 0) + ($tip ?? 0), 2);
}
if ($total <= 0) {
    back_with_error("Please enter a total, or a subtotal, greater than $0.00.", $receipt_page);
}
if ($total > 99999999.99) {
    back_with_error("That total is too large.", $receipt_page);
}

/*account belong to this user */
$account_id = filter_var($_POST['account_id'] ?? '', FILTER_VALIDATE_INT);
$check = $db_connection->prepare(
    "SELECT account_id 
    FROM Accounts 
    WHERE account_id = ? AND user_id = ?");
$check->bind_param("ii", $account_id, $user_id);
$check->execute();
$check->store_result();
$account_ok = ($check->num_rows === 1);
$check->close();
if (!$account_ok) {
    back_with_error("Cchoose one of your accounts.", $receipt_page);
}

/* go with existing category or let user choose their own*/
$category_id = filter_var($_POST['category_id'] ?? '', FILTER_VALIDATE_INT);
$check = $db_connection->prepare(
    "SELECT category_id FROM Categories
     WHERE category_id = ? AND (user_id IS NULL OR user_id = ?)");
$check->bind_param("ii", $category_id, $user_id);
$check->execute();
$check->store_result();
$category_ok = ($check->num_rows === 1);
$check->close();
if (!$category_ok) {
    back_with_error("Please choose a category.", $receipt_page);
}

/* save transaction*/
$type_id = EXPENSE_TYPE_ID;
$insert = $db_connection->prepare(
    "INSERT INTO Transactions (account_id, category_id, type_id, description, amount, transaction_date)
     VALUES (?, ?, ?, ?, ?, ?)");
$insert->bind_param("iiisds", $account_id, $category_id, $type_id, $merchant, $total, $receipt_date);

try {
    $insert->execute();
    $insert->close();
} catch (mysqli_sql_exception $e) {
    error_log("add_receipt_submit: " . $e->getMessage());
    back_with_error("We ran into an error processinf your receipt. Please try again later...", $receipt_page);
}

$_SESSION['receipt_success'] = "Saved: " . $merchant . " for $" . number_format($total, 2) . ".";
header("location: " . $receipt_page);
exit();