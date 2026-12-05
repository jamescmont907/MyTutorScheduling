<?php
/**
 * Tutor Application Page
 *
 * @author    Sophie Miranda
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
  $user_id = $_SESSION['user_id'];
  $applicant_name = $_SESSION['user_first'] ?? '';

  /* Application messages */
  $application_success = $_SESSION['application_success'] ?? null;
  $application_error = $_SESSION['application_error'] ?? null;

  unset($_SESSION['application_success'], $_SESSION['application_error']);

  /* Safely print values into the HTML */
  function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
  }
?>

<!doctype html>
<html lang="en">
  <head>
    <?php include_once TEMPLATE_PATH . "/head.php"; ?>
  </head>
  <body class="h-100">
    <?php include_once TEMPLATE_PATH . "/header.php"; ?>

    <?php $active_page = 'receipt'; ?>
    <div class="d-flex vh-100 m-0" style="margin-top: 56px;">
      <?php include_once TEMPLATE_PATH . "/sidebar.php"; ?>

      <!-- main -->
      <main id="main-content" tabindex="-1" role="main" class="flex-grow-1 p-4">
<h1>Tutor Application</h1>
<p>Apply to become a tutor</p>

<?php if ($application_success): ?>
  <div class="alert alert-success" role="alert">
    <?= e($application_success) ?>
  </div>
<?php endif; ?>

<?php if ($application_error): ?>
  <div class="alert alert-danger" role="alert">
    <?= e($application_error) ?>
  </div>
<?php endif; ?>

<form action="<?= SRC_PATH ?>/submit_tutor_application.php" method="POST">

  <div class="row g-4">

    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-body p-3">
          <h5 class="card-title fw-normal">Applicant Information</h5>

          <div class="mb-3">
            <label class="form-label">Applicant Name</label>
            <p class="form-control-plaintext">
              <?= e($applicant_name) ?>
            </p>
          </div>
          <div class="mb-3">
            <label class="form-label">Application Date</label>
            <p class="form-control-plaintext">
              <?= date('F j, Y') ?>
            </p>
          </div>
          <p class="text-muted small">
            Your application will be submitted for administrator review.
          </p>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-body p-3">
          <h5 class="card-title fw-normal">Courses You Wish to Tutor</h5>
          <p class="card-text mb-3">Enter the courses you feel qualified to tutor.</p>
          <div class="mb-3">
            <textarea
              class="form-control"
              id="courses"
              name="courses"
              rows="5"
              placeholder="Enter the course names or course codes eg. MAT101, CSC330..."
              required></textarea>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="d-flex justify-content-end gap-2 mt-4">
    <button type="reset" class="btn btn-outline-secondary">Clear</button>
    <button type="submit" class="btn btn-primary">
      <i class="bi bi-check-lg me-1"></i>Submit Application
    </button>
  </div>
</form>
      </main>
    </div>

    <?php include_once TEMPLATE_PATH . "/footer.php"; ?>
  </body>
</html>