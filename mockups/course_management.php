<?php
/**
 * Course Management Page
 *
 * @author    Owen Jaekle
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
  if ((int) ($_SESSION['user_role'] ?? 0) !== 1) {
    header("location: " . BASE_URL . "/index.php");
    exit();
  }
  include_once (ROOT_SRC_PATH . '/config.php');
  include_once (ROOT_SRC_PATH . '/helper_functions.php');
  $user_id = $_SESSION['user_id'];

$stmt = $db_connection->prepare(
  "SELECT course_id, course_code, course_name
   FROM Courses
   ORDER BY course_code, course_name");
$stmt->execute();
$courses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stmt = $db_connection->prepare(
  "SELECT u.user_id, c.first_name, c.last_name
   FROM Users u
   JOIN Contacts c ON c.contact_id = u.contact_id
   WHERE u.role_id = 3
   ORDER BY c.last_name, c.first_name");
$stmt->execute();
$tutors = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stmt = $db_connection->prepare(
  "SELECT tc.user_id AS tutor_id, tc.course_id,
          tutor_contact.first_name, tutor_contact.last_name,
          c.course_code, c.course_name
   FROM Tutor_Courses tc
   JOIN Users tutor ON tutor.user_id = tc.user_id
   JOIN Contacts tutor_contact ON tutor_contact.contact_id = tutor.contact_id
   JOIN Courses c ON c.course_id = tc.course_id
   ORDER BY tutor_contact.last_name, tutor_contact.first_name,
            c.course_code, c.course_name");
$stmt->execute();
$tutor_course_assignments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$course_form = $_SESSION['course_form'] ?? [];
unset($_SESSION['course_form']);

function e($value): string {
  return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<!doctype html>
<html lang="en">
  <head>
    <?php include_once TEMPLATE_PATH . "/head.php"; ?>
    <style>
      @media (min-width: 992px) {
        body.course-management-page {
          display: flex;
          flex-direction: column;
          height: 100vh;
          height: 100dvh;
          min-height: 0;
          overflow: hidden;
          padding-bottom: 0;
        }
        body.course-management-page > header {
          flex: 0 0 auto;
        }
        .course-management-layout {
          flex: 1 1 0;
          height: auto;
          min-height: 0;
          overflow: hidden;
        }
        .course-management-layout .sidebar {
          height: 100%;
          min-height: 0;
        }
        .course-management-main {
          display: flex;
          flex-direction: column;
          min-height: 0;
          overflow: hidden;
          padding-bottom: 4rem !important;
        }
        .course-management-form {
          display: flex;
          flex: 1 1 0;
          flex-direction: column;
          min-height: 0;
        }
        .course-management-panels {
          flex: 1 1 0;
          min-height: 0;
        }
        .course-management-panels > [class*="col-"] {
          height: 100%;
          min-height: 0;
        }
        .course-management-panels .card {
          min-height: 0;
        }
        .scrollable-card-body {
          flex: 1 1 auto;
          min-height: 0;
          overflow-y: auto;
        }
      }
    </style>
  </head>
  <body class="course-management-page">
    <?php include_once TEMPLATE_PATH . "/header.php"; ?>

    <?php $active_page = 'courses'; ?>
    <div class="course-management-layout d-flex m-0">
      <?php include_once TEMPLATE_PATH . "/sidebar.php"; ?>

      <!-- main -->
      <main id="main-content" tabindex="-1" role="main" class="course-management-main flex-grow-1 p-4">
        <?php include ROOT_SRC_PATH . '/error_rprt.php'; ?>
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
          <div>
            <h1>Course Management</h1>
            <p>Create/Modify Courses and edit Tutor course information</p>
          </div>
          <button type="button" class="btn btn-outline-primary"
                  data-bs-toggle="modal" data-bs-target="#tutor-courses-modal">
            Manage Tutor Courses
          </button>
        </div>

        <form class="course-management-form" action="<?= SRC_PATH ?>/add_course_submit.php" method="POST">
          <?= csrf_field() ?>
          <div class="course-management-panels row g-4">

            <div class="col-lg-6">
              <section class="card h-100" aria-labelledby="current-courses-heading">
                <div class="card-header">
                  <h2 class="h5 mb-0" id="current-courses-heading">Current Courses</h2>
                </div>
                <div class="scrollable-card-body card-body p-3">
                  <?php if (empty($courses)): ?>
                    <p class="text-muted mb-0">No currently offered courses.</p>
                  <?php else: ?>
                    <ul class="list-group list-group-flush">
                      <?php foreach ($courses as $course): ?>
                        <li class="list-group-item px-0 d-flex align-items-center justify-content-between gap-2">
                          <div>
                            <strong><?= e($course['course_name']) ?></strong>
                            <span class="text-muted ms-2"><?= e($course['course_code']) ?></span>
                          </div>
                          <button
                            type="submit"
                            class="btn btn-sm btn-outline-danger flex-shrink-0"
                            name="course_id"
                            value="<?= (int) $course['course_id'] ?>"
                            formaction="<?= SRC_PATH ?>/delete_course_submit.php"
                            formmethod="post"
                            formnovalidate
                            aria-label="Remove <?= e($course['course_name']) ?>"
                            onclick="return confirm('Remove this course?');">
                            Remove
                          </button>
                        </li>
                      <?php endforeach; ?>
                    </ul>
                  <?php endif; ?>
                </div>
              </section>
            </div>

            <div class="col-lg-6">
              <div class="card h-100">
                <div class="card-body p-3">
                  <h5 class="card-title fw-normal"><i class="bi bi-cash-stack me-2"></i>Add a New Course</h5>
                  <p class="card-text mb-3">Enter the Course Details</p>

                  <div class="row g-3">
                    <div class="col-sm-6">
                      <label for="course_code" class="form-label">Course Code</label>
                      <div class="input-group">
                        <input type="text" class="form-control" id="course_code" name="course_code"
                               value="<?= e($course_form['course_code'] ?? '') ?>" maxlength="10" required>
                      </div>
                    </div>
                    <div class="col-sm-6">
                      <label for="course_name" class="form-label">Course Name</label>
                      <div class="input-group">
                        <input type="text" class="form-control" id="course_name" name="course_name"
                               value="<?= e($course_form['course_name'] ?? '') ?>" maxlength="255" required>
                      </div>
                    </div>
                    
                  </div>
                </div>
              </div>
            </div>

          </div>

          <div class="d-flex justify-content-end gap-2 mt-4">
            <button type="reset" class="btn btn-outline-secondary">Clear</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Course</button>
          </div>
        </form>

        <div class="modal fade" id="tutor-courses-modal" tabindex="-1"
             aria-labelledby="tutor-courses-modal-title" aria-hidden="true">
          <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
              <div class="modal-header">
                <h2 class="modal-title fs-5" id="tutor-courses-modal-title">Manage Tutor Courses</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body">
                <form action="<?= SRC_PATH ?>/tutor_course_submit.php" method="POST"
                      class="row g-3 align-items-end mb-4">
                  <?= csrf_field() ?>
                  <input type="hidden" name="operation" value="assign">
                  <div class="col-md-5">
                    <label for="assignment-tutor" class="form-label">Tutor</label>
                    <select class="form-select" id="assignment-tutor" name="tutor_id"
                            required <?= empty($tutors) ? 'disabled' : '' ?>>
                      <option value="">Choose a tutor</option>
                      <?php foreach ($tutors as $tutor): ?>
                        <option value="<?= (int) $tutor['user_id'] ?>">
                          <?= e(trim($tutor['first_name'] . ' ' . $tutor['last_name'])) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-md-5">
                    <label for="assignment-course" class="form-label">Course</label>
                    <select class="form-select" id="assignment-course" name="course_id"
                            required <?= empty($courses) ? 'disabled' : '' ?>>
                      <option value="">Choose a course</option>
                      <?php foreach ($courses as $course): ?>
                        <option value="<?= (int) $course['course_id'] ?>">
                          <?= e(trim($course['course_code'] . ' - ' . $course['course_name'])) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary"
                            <?= empty($tutors) || empty($courses) ? 'disabled' : '' ?>>
                      Assign
                    </button>
                  </div>
                </form>

                <h3 class="h6">Current Assignments</h3>
                <?php if (empty($tutor_course_assignments)): ?>
                  <p class="text-muted mb-0">No tutor courses have been assigned yet.</p>
                <?php else: ?>
                  <ul class="list-group">
                    <?php foreach ($tutor_course_assignments as $assignment): ?>
                      <li class="list-group-item d-flex justify-content-between align-items-center gap-3">
                        <span>
                          <?= e(trim($assignment['first_name'] . ' ' . $assignment['last_name'])) ?>
                          <span class="text-muted">-</span>
                          <?= e(trim($assignment['course_code'] . ' - ' . $assignment['course_name'])) ?>
                        </span>
                        <form action="<?= SRC_PATH ?>/tutor_course_submit.php" method="POST">
                          <?= csrf_field() ?>
                          <input type="hidden" name="operation" value="remove">
                          <input type="hidden" name="tutor_id" value="<?= (int) $assignment['tutor_id'] ?>">
                          <input type="hidden" name="course_id" value="<?= (int) $assignment['course_id'] ?>">
                          <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                        </form>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Done</button>
              </div>
            </div>
          </div>
        </div>

      </main>
    </div>

    <?php include_once TEMPLATE_PATH . "/footer.php"; ?>
  </body>
</html>