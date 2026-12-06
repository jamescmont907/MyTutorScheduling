<?php
/**
 * Accounts Page
 *
 * @author    James Montgomery
 * @copyright 2026
 * @version   1.0
 */

  /* Quick Paths */
  include_once (realpath(dirname(__FILE__, 2).'/php/path.php'));

  /* Start The Session */
  session_start();

  if (empty($_SESSION['user_id'])){
    header("location: " . BASE_URL . "/index.php");
    exit();
  }
  include_once (ROOT_SRC_PATH . '/config.php');
  $user_id = (int) $_SESSION['user_id'];
  $stmt = $db_connection->prepare(
    "SELECT day_of_week, start_time, end_time
     FROM Tutor_Availability
     WHERE user_id = ?
     ORDER BY FIELD(day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday',
                    'Friday', 'Saturday', 'Sunday'), start_time");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $availability = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();

  /* safely print values into the HTML */
  function e($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
  }
?>

<!doctype html>
<html lang="en">
  <head>
    <?php include_once TEMPLATE_PATH . "/head.php"; ?>
  </head>
  <body class="h-100">
    <?php include_once TEMPLATE_PATH . "/header.php"; ?>

    <?php $active_page = 'availability'; ?>
    <div class="d-flex vh-100 m-0" style="margin-top: 56px;">
      <?php include_once TEMPLATE_PATH . "/sidebar.php"; ?>

      <!-- main -->
      <main id="main-content" tabindex="-1" role="main" class="flex-grow-1 p-4">
        <h1>Availability</h1>
        <p>Your weekly availability for tutoring sessions</p>

        <div class="card">
          <div class="card-body">
            <h2 class="h5 card-title">Adjust Availability</h2>
            <?php if (empty($availability)): ?>
              <p class="text-muted mb-0">No availability has been set yet.</p>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table align-middle mb-0">
                  <thead>
                    <tr>
                      <th scope="col">Day</th>
                      <th scope="col">Start time</th>
                      <th scope="col">End time</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($availability as $slot): ?>
                      <tr>
                        <td><?= e($slot['day_of_week']) ?></td>
                        <td><?= e(date('g:i A', strtotime($slot['start_time']))) ?></td>
                        <td><?= e(date('g:i A', strtotime($slot['end_time']))) ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>

      </main>
    </div>

    <?php include_once TEMPLATE_PATH . "/footer.php"; ?>
  </body>
</html>