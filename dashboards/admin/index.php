<?php
/**
 * Admin Index Page
 *
 * @author    Joshua Connor <connorj4@southernct.edu>
 * @copyright 2026 
 * @date      2026-02-24
 * @version   1.0
 */

error_reporting(E_ALL);
ini_set('display_errors', 0); // set to 1 to display errors, 0 to hide them

include_once realpath(dirname(__FILE__, 3) . '/php/session.php');
include_once realpath(dirname(__FILE__, 3) . '/php/path.php');
include_once ROOT_SRC_PATH . '/check_admin.php';
include_once ROOT_SRC_PATH . '/helper_functions.php';

$page_name = 'admin';

$users_statement = $db_connection->prepare(
    'SELECT u.user_id, u.role_id, c.first_name, c.last_name, c.email, cr.username, r.role_type
     FROM Users u
     INNER JOIN Contacts c ON c.contact_id = u.contact_id
     INNER JOIN Credentials cr ON cr.user_id = u.user_id
     INNER JOIN Roles r ON r.role_id = u.role_id
     ORDER BY u.user_id ASC');
$users_statement->execute();
$users = $users_statement->get_result()->fetch_all(MYSQLI_ASSOC);
$users_statement->close();

$roles_result = $db_connection->query('SELECT role_id, role_type FROM Roles ORDER BY role_id ASC');
$roles = $roles_result->fetch_all(MYSQLI_ASSOC);
$roles_result->free();

?>
<!doctype html>
<html lang="en">
  <head>
  <?php include_once (TEMPLATE_PATH . '/head.php'); ?>
  </head>
  <body class="<?php echo $page_name; ?>">

  <?php include_once (TEMPLATE_PATH . '/header.php'); ?>

  <?php $active_page = 'dashboard'; ?>
  <div class="d-flex min-vh-100 m-0">
    <?php include_once TEMPLATE_PATH . "/sidebar.php"; ?>

    <main id="main-content" tabindex="-1" role="main" class="flex-grow-1 p-4">
    <h1>Welcome <?= h($_SESSION['user_first']) ?></h1>
    <p class="lead">This is the <?= h($_SESSION['user_type']) ?> dashboard.</p>
    <p>Only users with the <?= h($_SESSION['user_type']) ?> role can access this page.</p>

    <?php include ROOT_SRC_PATH . '/error_rprt.php'; ?>

    <section class="mb-4">
      <h2>All System Users</h2>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th scope="col">#</th>
              <th scope="col">First</th>
              <th scope="col">Last</th>
              <th scope="col">Email</th>
              <th scope="col">Username</th>
              <th scope="col">Role</th>
              <th scope="col">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$users): ?>
              <tr><td colspan="7">No users found.</td></tr>
            <?php else: ?>
              <?php foreach ($users as $user): ?>
                <tr>
                  <th scope="row"><?= (int) $user['user_id'] ?></th>
                  <td><?= h($user['first_name']) ?></td>
                  <td><?= h($user['last_name']) ?></td>
                  <td><?= h($user['email']) ?></td>
                  <td><?= h($user['username']) ?></td>
                  <td><?= h($user['role_type']) ?></td>
                  <td>
                    <?php if ((int) $user['user_id'] === (int) $user_id): ?>
                      <span class="text-muted">Current account</span>
                    <?php else: ?>
                      <button type="button" class="btn btn-sm btn-outline-primary"
                              data-bs-toggle="modal" data-bs-target="#editRoleModal"
                              data-user-id="<?= (int) $user['user_id'] ?>"
                              data-user-name="<?= h($user['first_name'] . ' ' . $user['last_name']) ?>"
                              data-current-role="<?= (int) $user['role_id'] ?>">
                        Edit role
                      </button>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
    </main>
  </div>

  <div class="modal fade" id="editRoleModal" tabindex="-1" aria-labelledby="editRoleModalLabel" aria-hidden="true">
    <div class="modal-dialog">
    <form class="modal-content" action="<?= SRC_PATH ?>/admin_role_submit.php" method="POST">
      <div class="modal-header">
        <h2 class="modal-title fs-5" id="editRoleModalLabel">Edit account role</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <?= csrf_field() ?>
        <input type="hidden" name="user_id" id="editRoleUserId">
        <p>Choose a new role for <strong id="editRoleUserName"></strong>.</p>
        <label for="editRoleSelect" class="form-label">Role</label>
        <select class="form-select" name="role_id" id="editRoleSelect" required>
          <?php foreach ($roles as $role): ?>
            <option value="<?= (int) $role['role_id'] ?>"><?= h($role['role_type']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save role</button>
      </div>
    </form>
    </div>
  </div>

  <script>
    document.getElementById('editRoleModal').addEventListener('show.bs.modal', function (event) {
    const button = event.relatedTarget;
    document.getElementById('editRoleUserId').value = button.getAttribute('data-user-id');
    document.getElementById('editRoleUserName').textContent = button.getAttribute('data-user-name');
    document.getElementById('editRoleSelect').value = button.getAttribute('data-current-role');
    });
  </script>

    <?php include_once (TEMPLATE_PATH . '/footer.php'); ?>
  </body>
</html>
