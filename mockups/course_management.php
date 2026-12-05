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
  $user_id = $_SESSION['user_id'];

  /* accounts of users */
  $accounts = [];
  $stmt = $db_connection->prepare(
    "SELECT account_id, account_name, account_type
    FROM Accounts
    WHERE user_id = ?
    ORDER BY FIELD(account_type, 'checking', 'savings', 'credit', 'cash'), account_name");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $result = $stmt->get_result();
  while ($row = $result->fetch_assoc()) {
    $accounts[$row['account_type']][] = $row;
  }
  $stmt->close();

  $categories = [];
  $stmt = $db_connection->prepare(
    "SELECT category_id, category_name
    FROM Categories
    WHERE user_id IS NULL OR user_id = ?
    ORDER BY category_name");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $categories = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();


  $receipt_success= $_SESSION['receipt_success'] ?? null;
  $receipt_error= $_SESSION['receipt_error'] ?? null;
  $old= $_SESSION['receipt_old'] ?? [];
  unset($_SESSION['receipt_success'], $_SESSION['receipt_error'], $_SESSION['receipt_old']);

  $account_labels = [
    'checking' => 'Checking',
    'savings'=> 'Savings',
    'credit' => 'Credit Card',
    'cash'=> 'Cash',
  ];
  
    /* merchants this user has used before - suggestions for the Merchant box */
  $merchants = [];
  $stmt = $db_connection->prepare(
    "SELECT DISTINCT t.description
    FROM Transactions t
    JOIN Accounts a ON a.account_id = t.account_id
    WHERE a.user_id = ? AND t.type_id = 2
    ORDER BY t.description");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $merchants = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();

  /* safely print values into the HTML */
  function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
  }

$courses = [
    ['course_id' => 10, 'course_code' => 'CSC207', 'course_name' => 'Programming Logic'],
    ['course_id' => 11, 'course_code' => 'CSC 207', 'course_name' => 'Object Oriented Programming'],
    ['course_id' => 12, 'course_code' => 'CSC 321', 'course_name' => 'Algorithms'],
];
?>

<!doctype html>
<html lang="en">
  <head>
    <?php include_once TEMPLATE_PATH . "/head.php"; ?>
  </head>
  <body class="h-100">
    <?php include_once TEMPLATE_PATH . "/header.php"; ?>

    <?php $active_page = 'courses'; ?>
    <div class="d-flex vh-100 m-0" style="margin-top: 56px;">
      <?php include_once TEMPLATE_PATH . "/sidebar.php"; ?>

      <!-- main -->
      <main id="main-content" tabindex="-1" role="main" class="flex-grow-1 p-4">
        <h1>Course Management</h1>
        <p>Create/Modify Courses and edit Tutor course information</p>
        
        
        
        

        <form action="<?= SRC_PATH ?>/add_receipt_submit.php" method="POST">
          <div class="row g-4">

            <div class="col-lg-6">
              <section class="card h-100" aria-labelledby="current-courses-heading">
                <div class="card-header">
                  <h2 class="h5 mb-0" id="current-courses-heading">Current Courses</h2> <!-- connect to database and create menu that allows deletion of courses -->
                </div>
                <div class="card-body">
                  <?php if (empty($courses)): ?>
                    <p class="text-muted mb-0">No currently offered courses.</p>
                  <?php else: ?>
                    <ul class="list-group list-group-flush">
                      <?php foreach ($courses as $course): ?>
                        <li class="list-group-item px-0">
                          <strong><?= e($course['course_name']) ?></strong>
                          <span class="text-muted ms-2"><?= e($course['course_code']) ?></span>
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
                      <label for="subtotal" class="form-label">Course Code</label>
                      <div class="input-group">
                        <input type="text" class="form-control" id="course_code" name="course_code"
                               value="<?= e($old['course_code'] ?? '') ?>">
                      </div>
                    </div>
                    <div class="col-sm-6">
                      <label for="tax" class="form-label">Course Name</label>
                      <div class="input-group">
                        <input type="text" class="form-control" id="course_name" name="course_name"
                               value="<?= e($old['course_name'] ?? '') ?>">
                      </div>
                    </div>
                    
                  </div>
                </div>
              </div>
            </div>

          </div>

          <div class="d-flex justify-content-end gap-2 mt-4">
            <button type="reset" class="btn btn-outline-secondary">Clear</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Course</button> <!-- attach to database when courses table is created -->
          </div>
        </form>

      </main>
    </div>

    <?php include_once TEMPLATE_PATH . "/footer.php"; ?>
  </body>
</html>