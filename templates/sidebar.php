<?php
/**
 * Sidebar Navigation Include File
 *
 * Set $active_page before including this file to highlight the current page.
 * Valid values: 'dashboard', 'accounts', 'transactions', 'reports', 'settings'
 * 
 * @author    James Montgomery
 * @copyright 2026 
 * 
 * @version   2.0
 */
if (!isset($active_page)) {
    $active_page = '';
}
?>
<nav class="sidebar d-flex flex-column flex-shrink-0 p-3 text-white" style="width: 250px; background-color: #0f5c23;">
  <ul class="nav nav-pills flex-column mb-auto">
    <li class="nav-item">
      <a href="<?php echo BASE_URL; ?>/mockups/dashboard.php" class="nav-link text-white <?php echo ($active_page === 'dashboard') ? 'active' : ''; ?>" <?php if ($active_page === 'dashboard') echo 'style="background-color: #1a7a33;"'; ?>>
        <i class="bi bi-speedometer2 me-2"></i>Dashboard
      </a>
    </li>
    <li class="nav-item">
      <a href="<?php echo BASE_URL; ?>/mockups/accounts.php" class="nav-link text-white <?php echo ($active_page === 'accounts') ? 'active' : ''; ?>" <?php if ($active_page === 'accounts') echo 'style="background-color: #1a7a33;"'; ?>>
        <i class="bi bi-person-square me-2"></i>Find Tutor
      </a>
    </li>
    <li class="nav-item">
      <a href="<?php echo BASE_URL; ?>/mockups/transactions.php" class="nav-link text-white <?php echo ($active_page === 'transactions') ? 'active' : ''; ?>" <?php if ($active_page === 'transactions') echo 'style="background-color: #1a7a33;"'; ?>>
        <i class="bi bi-calendar3 me-2"></i>Session History
      </a>
    </li>
    <li class="nav-item">
      <a href="<?php echo BASE_URL; ?>/mockups/receipt.php" class="nav-link text-white <?php echo ($active_page === 'receipt') ? 'active' : ''; ?>" <?php if ($active_page === 'receipt') echo 'style="background-color: #1a7a33;"'; ?>>
        <i class="bi bi-clock me-2"></i>Become a Tutor
      </a>
    </li>
    <li class="nav-item">
      <a href="<?php echo BASE_URL; ?>/dashboards/user/settings.php" class="nav-link text-white <?php echo ($active_page === 'settings') ? 'active' : ''; ?>" <?php if ($active_page === 'settings') echo 'style="background-color: #1a7a33;"'; ?>>
        <i class="bi bi-gear me-2"></i>Settings
      </a>
    </li>
  </ul>
</nav>
