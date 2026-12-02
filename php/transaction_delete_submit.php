<?php
/**
 * Transaction Delete Submit - deletes one of the user's transactions
 *
 * @author    James Montgomery
 * @copyright 2026
 * @version   1.0
 */

include_once (realpath(dirname(__FILE__).'/path.php'));
include_once (realpath(dirname(__FILE__).'/config.php'));

session_start();

$list_page = BASE_URL . "/mockups/transactions.php";

/* only accept the confirm form being submitted */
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

$transaction_id = filter_var($_POST['transaction_id'] ?? '', FILTER_VALIDATE_INT) ?: 0;

try {
    $stmt = $db_connection->prepare(
        "DELETE t FROM Transactions t
         JOIN Accounts a ON a.account_id = t.account_id
         WHERE t.transaction_id = ? AND a.user_id = ?");
    $stmt->bind_param("ii", $transaction_id, $user_id);
    $stmt->execute();
    $deleted = $stmt->affected_rows;
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    error_log("transaction_delete_submit: " . $e->getMessage());
    $deleted = 0;
}

if ($deleted > 0) {
    $_SESSION['tx_success'] = "Transaction deleted.";
} else {
    $_SESSION['tx_error'] = "That transaction couldn't be deleted.";
}

header("location: " . $list_page);
exit();
