<?php
/**
 * Sidebar Navigation Include File
 *
 * Set $active_page before including this file to highlight the current page.
 * Valid values: 'dashboard', 'applications', 'courses', 'search', 'history', 'application', 'availability', 'tutorsessions', 'settings'
 * 
 * @author    Owen Jaekle
 * @copyright 2026 
 * 
 * @version   2.0
 */
if (!isset($active_page)) {
    $active_page = '';
}

$sidebar_items = [];

if (isset($_SESSION['user_name'], $_SESSION['user_role'])) {
    switch ((int) $_SESSION['user_role']) {
        case 1: // update labels/ urls once new pages are made
            $sidebar_items = [
                ['page' => 'dashboard', 'label' => 'Admin Dashboard', 'icon' => 'bi-speedometer2', 'url' => '/dashboards/admin/'],
                ['page' => 'applications', 'label' => 'Tutor Applications', 'icon' => 'bi-person-square', 'url' => '/mockups/application_review.php'],
                ['page' => 'courses', 'label' => 'Course Management', 'icon' => 'bi-calendar3', 'url' => '/mockups/course_management.php'], // change to course management once made
            ];
            break;
        case 2: // update labels/ urls once new pages are made
            $sidebar_items = [
                ['page' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'url' => '/mockups/dashboard.php'],
                ['page' => 'search', 'label' => 'Find Tutor', 'icon' => 'bi-person-square', 'url' => '/mockups/tutor_search.php'],
                ['page' => 'history', 'label' => 'Session History', 'icon' => 'bi-calendar3', 'url' => '/mockups/session_history.php'],
                ['page' => 'application', 'label' => 'Become a Tutor', 'icon' => 'bi-clock', 'url' => '/mockups/tutor_application.php'],
                ['page' => 'settings', 'label' => 'Profile', 'icon' => 'bi-gear', 'url' => '/dashboards/student/settings.php'],
            ];
            break;
        case 3: // update labels/ urls once new pages are made
            $sidebar_items = [
                ['page' => 'dashboard', 'label' => 'Tutor Dashboard', 'icon' => 'bi-speedometer2', 'url' => '/mockups/tutor_dashboard.php/'],
                ['page' => 'availability', 'label' => 'My Availability', 'icon' => 'bi-person-square', 'url' => '/mockups/availability.php'],
                ['page' => 'tutorsessions', 'label' => 'My Sessions', 'icon' => 'bi-calendar3', 'url' => '/mockups/tutor_sessions.php'],
                ['page' => 'settings', 'label' => 'Profile', 'icon' => 'bi-gear', 'url' => '/dashboards/tutor/settings.php'],
            ];
            break;
    }
}
?>

<?php if ($sidebar_items): ?>
  <nav class="sidebar d-flex flex-column flex-shrink-0 p-3 text-white" style="width: 250px; background-color: #0f5c23;">
    <ul class="nav nav-pills flex-column mb-auto">
      <?php foreach ($sidebar_items as $item): ?>
        <?php $is_active = $active_page === $item['page']; ?>
        <li class="nav-item">
          <a href="<?php echo BASE_URL . $item['url']; ?>"
             class="nav-link text-white <?php echo $is_active ? 'active' : ''; ?>"
             <?php if ($is_active) echo 'aria-current="page" style="background-color: #1a7a33;"'; ?>>
            <i class="bi <?php echo $item['icon']; ?> me-2"></i><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </nav>
<?php endif; ?>
