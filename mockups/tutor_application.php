<?php
/**
 * Tutor application document upload page.
 */
include_once realpath(dirname(__FILE__, 2) . '/php/user_page.php');

$success = $_SESSION['message'] ?? null;
$error = $_SESSION['error'] ?? null;
unset($_SESSION['message'], $_SESSION['error']);
?>

<!doctype html>
<html lang="en">
  <head>
    <?php include_once TEMPLATE_PATH . "/head.php"; ?>
  </head>
  <body class="h-100">
    <?php include_once TEMPLATE_PATH . "/header.php"; ?>

    <?php $active_page = 'application'; ?>
    <div class="d-flex vh-100 m-0" style="margin-top: 56px;">
      <?php include_once TEMPLATE_PATH . "/sidebar.php"; ?>

      <main id="main-content" tabindex="-1" role="main" class="flex-grow-1 p-4">
        <h1>Tutor Application</h1>
        <p>Upload your resume (PDF, max 10 MB) to apply for a tutor position.</p>

        <?php if ($success): ?>
          <div class="alert alert-success" role="alert">
            <?= htmlspecialchars((string) $success, ENT_QUOTES, 'UTF-8') ?>
          </div>
        <?php endif; ?>
        <?php if ($error): ?>
          <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?>
          </div>
        <?php endif; ?>

        <form action="<?= SRC_PATH ?>/tutor_application_submit.php" method="POST" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="MAX_FILE_SIZE" value="10485760">
          <div class="mb-3">
            <label for="application_document" class="form-label">Resume (PDF, max 10 MB)</label>
            <input class="form-control" type="file" id="application_document" name="application_document"
                   accept=".pdf,application/pdf" required>
          </div>
          <button type="submit" class="btn btn-primary">Apply</button>
        </form>

      </main>
    </div>

    <?php include_once TEMPLATE_PATH . "/footer.php"; ?>
  </body>
</html>