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
    "SELECT a.appointment_date, a.start_time, a.end_time, a.status,
            a.tutor_id, a.student_id,
            c.course_code, c.course_name,
            tutor_contact.first_name AS tutor_first_name,
            tutor_contact.last_name AS tutor_last_name,
            student_contact.first_name AS student_first_name,
            student_contact.last_name AS student_last_name
     FROM Appointments a
     JOIN Courses c ON c.course_id = a.course_id
     JOIN Users tutor ON tutor.user_id = a.tutor_id
     JOIN Contacts tutor_contact ON tutor_contact.contact_id = tutor.contact_id
     JOIN Users student ON student.user_id = a.student_id
     JOIN Contacts student_contact ON student_contact.contact_id = student.contact_id
     WHERE (a.student_id = ? OR a.tutor_id = ?)
       AND (TIMESTAMP(a.appointment_date, a.end_time) < CURRENT_TIMESTAMP
            OR a.status IN ('completed', 'canceled'))
     ORDER BY a.appointment_date DESC, a.start_time DESC");
  $stmt->bind_param("ii", $user_id, $user_id);
  $stmt->execute();
  $sessions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();

  function e($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
  }
  $status_classes = [
    'scheduled' => 'text-bg-primary',
    'completed' => 'text-bg-success',
    'canceled' => 'text-bg-secondary',
  ];
?>

<!doctype html>
<html lang="en">
  <head>
    <?php include_once TEMPLATE_PATH . "/head.php"; ?>
  </head>
  <body class="h-100">
    <?php include_once TEMPLATE_PATH . "/header.php"; ?>

    <?php $active_page = 'history'; ?>
    <div class="d-flex vh-100 m-0" style="margin-top: 56px;">
      <?php include_once TEMPLATE_PATH . "/sidebar.php"; ?>

      <!-- main -->
      <main id="main-content" tabindex="-1" role="main" class="flex-grow-1 p-4">
        <h1>Session History</h1>
        <p>View your past tutoring sessions</p>

        <div class="card">
          <div class="card-body">
            <?php if (empty($sessions)): ?>
              <p class="text-muted mb-0">No past tutoring sessions were found for your account.</p>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table align-middle mb-0">
                  <thead>
                    <tr>
                      <th scope="col">Date</th>
                      <th scope="col">Time</th>
                      <th scope="col">Course</th>
                      <th scope="col">Other participant</th>
                      <th scope="col">Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($sessions as $session): ?>
                      <?php
                        $is_tutor = (int) $session['tutor_id'] === $user_id;
                        $participant = $is_tutor
                          ? trim($session['student_first_name'] . ' ' . $session['student_last_name'])
                          : trim($session['tutor_first_name'] . ' ' . $session['tutor_last_name']);
                      ?>
                      <tr>
                        <td><?= e(date('M j, Y', strtotime($session['appointment_date']))) ?></td>
                        <td>
                          <?= e(date('g:i A', strtotime($session['start_time']))) ?>
                          &ndash;
                          <?= e(date('g:i A', strtotime($session['end_time']))) ?>
                        </td>
                        <td><?= e(trim($session['course_code'] . ' ' . $session['course_name'])) ?></td>
                        <td><?= e($participant) ?></td>
                        <td>
                          <span class="badge <?= e($status_classes[$session['status']] ?? 'text-bg-light') ?>">
                            <?= e(ucfirst($session['status'])) ?>
                          </span>
                        </td>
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