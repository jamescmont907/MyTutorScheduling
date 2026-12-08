<?php

/* Escape text before printing it into HTML */
function h($value) {
  return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/* Run a prepared SELECT and return every row as an associative array */
function db_all($db, $sql, $types = '', ...$params) {
  $stmt = $db->prepare($sql);
  if ($types !== '') {
    $stmt->bind_param($types, ...$params);
  }
  $stmt->execute();
  $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();
  return $rows;
}

/* Same as db_all but only the first row (or null) */
function db_one($db, $sql, $types = '', ...$params) {
  $rows = db_all($db, $sql, $types, ...$params);
  return $rows[0] ?? null;
}


/* Name, email, phone and address for the settings page */
function get_profile($db, $user_id) {
  return db_one($db,
    "SELECT c.contact_id, c.first_name, c.last_name, c.email, 
            cr.username, r.role_type, u.creation_date
     FROM Users u
     JOIN Contacts c ON c.contact_id = u.contact_id
     JOIN Credentials cr ON cr.user_id = u.user_id
     JOIN Roles r ON r.role_id = u.role_id
     WHERE u.user_id = ?", "i", $user_id);
}


/* Send the user back to a page with a message shown by php/error_rprt.php */
function redirect_with($url, $type, $text) {
  $_SESSION[$type] = $text; // 'success', 'error' or 'message'
  header("location: " . $url);
  exit();
}
//======================================================================
// CSRF PROTECTION (stops other sites from submitting our forms)
//======================================================================

function csrf_token() {
  if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  }
  return $_SESSION['csrf_token'];
}

/* Put inside every <form method="post"> */
function csrf_field() {
  return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

/* Call at the top of every form handler */
function csrf_check() {
  $sent = $_POST['csrf_token'] ?? '';
  return $sent !== '' && hash_equals(csrf_token(), $sent);
}

?>