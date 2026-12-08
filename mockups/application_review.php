<?php
/**
 * Application Review Page
 *
 * @author    Owen Jaekle
 * @copyright 2026
 * @version   2.0
 */


include_once realpath(dirname(__FILE__, 2) . '/php/session.php');
include_once ROOT_SRC_PATH . '/check_admin.php';
include_once ROOT_SRC_PATH . '/helper_functions.php';

if (isset($_GET['document_id'])) {
    $requested_document_id = $_GET['document_id'];
    $document_id = is_string($requested_document_id)
        ? filter_var($requested_document_id, FILTER_VALIDATE_INT)
        : false;
    if ($document_id === false || $document_id === null || $document_id < 1) {
        http_response_code(400);
        exit('Invalid application document.');
    }

    $statement = $db_connection->prepare(
        'SELECT stored_filename, mime_type
         FROM Tutor_Application
         WHERE application_id = ?');
    $statement->bind_param('i', $document_id);
    $statement->execute();
    $document = $statement->get_result()->fetch_assoc();
    $statement->close();

    if (!$document) {
        http_response_code(404);
        exit('Application document not found.');
    }

    $stored_filename = (string) $document['stored_filename'];
    if (!preg_match('/\A[a-f0-9]{32}\.pdf\z/', $stored_filename)
        || $document['mime_type'] !== 'application/pdf') {
        error_log('application_review: invalid stored document metadata for record ' . $document_id);
        http_response_code(500);
        exit('The application document could not be opened.');
    }

    $upload_directory = dirname(__DIR__, 3)
        . DIRECTORY_SEPARATOR . 'private_uploads'
        . DIRECTORY_SEPARATOR . 'tutor_applications';
    $document_path = $upload_directory . DIRECTORY_SEPARATOR . $stored_filename;
    if (!is_file($document_path) || !is_readable($document_path)) {
        error_log('application_review: document file missing or unreadable for record ' . $document_id);
        http_response_code(404);
        exit('Application document file not found.');
    }

    $file_size = filesize($document_path);
    if ($file_size === false) {
        error_log('application_review: unable to read document size for record ' . $document_id);
        http_response_code(500);
        exit('The application document could not be opened.');
    }

    session_write_close();
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="application-document.pdf"');
    header('Content-Length: ' . $file_size);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    if (readfile($document_path) === false) {
        error_log('application_review: failed to stream document record ' . $document_id);
    }
    exit();
}

$show_resolved = isset($_GET['show_resolved'])
    && is_string($_GET['show_resolved'])
    && $_GET['show_resolved'] === '1';

$message = $_SESSION['message'] ?? null;
$error = $_SESSION['error'] ?? null;
unset($_SESSION['message'], $_SESSION['error']);

$applications_sql =
    'SELECT d.application_id, d.original_filename, d.potential_courses, d.file_size, d.uploaded_at, d.resolved,
            c.first_name, c.last_name, c.email
     FROM Tutor_Application d
     INNER JOIN Users u ON u.user_id = d.user_id
     INNER JOIN Contacts c ON c.contact_id = u.contact_id';
if (!$show_resolved) {
    $applications_sql .= ' WHERE d.resolved = FALSE';
}
$applications_sql .= ' ORDER BY d.uploaded_at DESC, d.application_id DESC';

$statement = $db_connection->prepare($applications_sql);
$statement->execute();
$applications = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
$statement->close();
?>
<!doctype html>
<html lang="en">
  <head>
    <?php include_once TEMPLATE_PATH . "/head.php"; ?>
  </head>
  <body class="h-100">
    <?php include_once TEMPLATE_PATH . "/header.php"; ?>

    <?php $active_page = 'applications'; ?>
    <div class="d-flex min-vh-100 m-0">
      <?php include_once TEMPLATE_PATH . "/sidebar.php"; ?>

      <main id="main-content" tabindex="-1" role="main" class="flex-grow-1 p-4">
        <h1>Tutor Applications</h1>
        <p>Review submitted application documents below.</p>

        <?php if ($message): ?>
          <div class="alert alert-success" role="status"><?= h($message) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
          <div class="alert alert-danger" role="alert"><?= h($error) ?></div>
        <?php endif; ?>

        <form method="get" class="mb-3">
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch"
                   id="showResolved" name="show_resolved" value="1"
                   <?= $show_resolved ? 'checked' : '' ?>
                   onchange="this.form.submit()">
            <label class="form-check-label" for="showResolved">Show resolved applications</label>
            <noscript><button type="submit" class="btn btn-sm btn-outline-secondary ms-2">Apply</button></noscript>
          </div>
        </form>

        <?php if (!$applications): ?>
          <div class="alert alert-info" role="status">
            <?= $show_resolved ? 'No application documents have been submitted yet.' : 'No unresolved applications to review.' ?>
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-striped align-middle">
              <thead>
                <tr>
                  <th scope="col">Applicant</th>
                  <th scope="col">Email</th>
                  <th scope="col">Document</th>
                  <th scope="col">Potential Courses</th>
                  <th scope="col">Size</th>
                  <th scope="col">Submitted</th>
                  <th scope="col">Status</th>
                  <th scope="col">Review</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($applications as $application): ?>
                  <tr>
                    <td><?= h($application['first_name'] . ' ' . $application['last_name']) ?></td>
                    <td><?= h($application['email']) ?></td>
                    <td><?= h($application['original_filename']) ?></td>
                    <td><?= h($application['potential_courses']) ?></td>
                    <td><?= number_format((int) $application['file_size'] / 1048576, 2) ?> MB</td>
                    <td><?= h(date('M j, Y g:i a', strtotime($application['uploaded_at']))) ?></td>
                    <td>
                      <?php if ((bool) $application['resolved']): ?>
                        <span class="badge text-bg-success">Resolved</span>
                      <?php else: ?>
                        <span class="badge text-bg-warning">Pending</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <a class="btn btn-sm btn-primary"
                         href="<?= BASE_URL ?>/mockups/application_review.php?document_id=<?= (int) $application['application_id'] ?>"
                         target="_blank" rel="noopener">
                        Open PDF
                      </a>
                      <?php if (!(bool) $application['resolved']): ?>
                        <form class="d-inline" method="post" action="<?= BASE_URL ?>/php/application_resolve.php">
                          <?= csrf_field() ?>
                          <input type="hidden" name="document_id" value="<?= (int) $application['application_id'] ?>">
                          <?php if ($show_resolved): ?>
                            <input type="hidden" name="show_resolved" value="1">
                          <?php endif; ?>
                          <button type="submit" class="btn btn-sm btn-success">Mark Resolved</button>
                        </form>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </main>
    </div>

    <?php include_once TEMPLATE_PATH . "/footer.php"; ?>
  </body>
</html>