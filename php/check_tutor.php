<?php

// Check if user role is 3 (tutor user).
// Include after php/session.php, which sets $user_role.

if ($user_role != 3) {
  // Access Denied
  $_SESSION['message'] = "Access Denied";
  // Redirect to logout, and stop here so the protected page is never sent
  header("location: " . SRC_PATH . "/logout.php");
  exit();
}
