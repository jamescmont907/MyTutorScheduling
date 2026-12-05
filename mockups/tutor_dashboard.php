<?php
/**
 * Dashboard Page
 *
 * @author    James Montgomery
 * @copyright 2026
 * @version   2.0
 */

  /* Quick Paths */
  include_once (realpath(dirname(__FILE__, 2).'/php/path.php'));

  /* Start The Session */
  session_start();

  /* must be logged in to see the dashboard */
  if (empty($_SESSION['user_id'])) {
    header("location: " . BASE_URL . "/index.php");
    exit();
  }
  include_once (ROOT_SRC_PATH . '/config.php');
  $user_id = $_SESSION['user_id'];

  $stmt = $db_connection->prepare(
    "SELECT DISTINCT DATE_FORMAT(t.transaction_date, '%Y-%m') AS ym
    FROM Transactions t
    JOIN Accounts a ON a.account_id = t.account_id
    WHERE a.user_id = ?
    ORDER BY ym DESC");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $months = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'ym');
  $stmt->close();

  $this_month = date('Y-m');
  $month = $_GET['month'] ?? '';
  if ($month !== 'all' && !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
  
    $month = in_array($this_month, $months) || empty($months) ? $this_month : $months[0];
  }
  $all_time = ($month === 'all');

  $period_label = $all_time ? 'All Time' : date('F Y', strtotime($month . '-01'));

  if (!in_array($this_month, $months)) {
    array_unshift($months, $this_month);
  }

  $stmt = $db_connection->prepare(
    "SELECT
        COALESCE(SUM(CASE WHEN t.type_id = 1 THEN t.amount END), 0) AS income,
        COALESCE(SUM(CASE WHEN t.type_id = 2 THEN t.amount END), 0) AS expenses
    FROM Transactions t
    JOIN Accounts a ON a.account_id = t.account_id
    WHERE a.user_id = ?
      AND (? = 'all' OR DATE_FORMAT(t.transaction_date, '%Y-%m') = ?)");
  $stmt->bind_param("iss", $user_id, $month, $month);
  $stmt->execute();
  $totals = $stmt->get_result()->fetch_assoc();
  $stmt->close();
  $income   = (float)$totals['income'];
  $expenses = (float)$totals['expenses'];
  $balance  = $income - $expenses;





  ///////////////////////////////////////////////////////////
  $stmt = $db_connection->prepare(
    "SELECT c.category_id, c.category_name, SUM(t.amount) AS spent
    FROM Transactions t
    JOIN Accounts a ON a.account_id = t.account_id
    JOIN Categories c ON c.category_id = t.category_id
    WHERE a.user_id = ? AND t.type_id = 2
      AND (? = 'all' OR DATE_FORMAT(t.transaction_date, '%Y-%m') = ?)
    GROUP BY c.category_id, c.category_name
    ORDER BY spent DESC");
  $stmt->bind_param("iss", $user_id, $month, $month);
  $stmt->execute();
  $spending = [];
  foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
    $spending[$row['category_id']] = [
      'name'  => $row['category_name'],
      'spent' => (float)$row['spent'],
      'limit' => null,
    ];
  }
  $stmt->close();

  $budget_total = 0;
  $budget_spent = 0;
  $has_budgets = false;
  if (!$all_time) {
    $budget_month = $month . '-01';
    $stmt = $db_connection->prepare(
      "SELECT b.category_id, c.category_name, b.amount_limit
      FROM Budgets b
      JOIN Categories c ON c.category_id = b.category_id
      WHERE b.user_id = ? AND b.budget_month = ?");
    $stmt->bind_param("is", $user_id, $budget_month);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
      $id = $row['category_id'];
      if (!isset($spending[$id])) {
        $spending[$id] = ['name' => $row['category_name'], 'spent' => 0.0, 'limit' => null];
      }
      $spending[$id]['limit'] = (float)$row['amount_limit'];
      $budget_total += (float)$row['amount_limit'];
      $budget_spent += $spending[$id]['spent'];
      $has_budgets = true;
    }
    $stmt->close();
  }
  $left_to_spend = $budget_total - $budget_spent;

  $bar_max = 0;
  foreach ($spending as $s) {
    $bar_max = max($bar_max, $s['spent'], $s['limit'] ?? 0);
  }

  $stmt = $db_connection->prepare(
    "SELECT t.transaction_date, t.description, t.amount, t.type_id, c.category_name
    FROM Transactions t
    JOIN Accounts a ON a.account_id = t.account_id
    JOIN Categories c ON c.category_id = t.category_id
    WHERE a.user_id = ?
      AND (? = 'all' OR DATE_FORMAT(t.transaction_date, '%Y-%m') = ?)
    ORDER BY t.transaction_date DESC, t.transaction_id DESC
    LIMIT 5");
  $stmt->bind_param("iss", $user_id, $month, $month);
  $stmt->execute();
  $recent = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();


  function money($amount) {
    return ($amount < 0 ? '-' : '') . '$' . number_format(abs($amount), 2);
  }

  /* safely print values into the HTML */
  function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
  }
?>
<!doctype html>
<html lang="en">
  <head>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.10.1/main.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@5.10.1/main.min.css">
    <script>
      document.addEventListener('DOMContentLoaded', function() {
        const calendarEl = document.getElementById('calendar');
        const calendar = new FullCalendar.Calendar(calendarEl, {
          initialView: 'dayGridMonth',
          height: window.matchMedia('(min-width: 992px)').matches ? '100%' : 'auto',
          expandRows: true,
          events: []
        });
        window.addEventListener('resize', function() {
          calendar.setOption(
            'height',
            window.matchMedia('(min-width: 992px)').matches ? '100%' : 'auto'
          );
        });
        calendar.render();
      });
    </script>






    <?php include_once TEMPLATE_PATH . "/head.php"; ?>
    <style>
      @media (min-width: 992px) {
        .dashboard-layout {
          height: calc(100vh - 124px);
          height: calc(100dvh - 124px);
          min-height: 0;
          overflow: hidden;
        }
        .dashboard-layout .sidebar {
          height: 100%;
          min-height: 0;
        }
        .dashboard-main {
          display: flex;
          flex-direction: column;
          min-height: 0;
          overflow: hidden;
        }
        .dashboard-panels {
          flex: 1 1 0;
          min-height: 0;
        }
        .dashboard-panels > [class*="col-"] {
          height: 100%;
          min-height: 0;
        }
        .dashboard-calendar-card {
          height: 100%;
          overflow: hidden;
        }
        .dashboard-calendar-card .card-body {
          display: flex;
          flex-direction: column;
          flex: 1 1 auto;
          min-height: 0;
          overflow: hidden;
        }
        .dashboard-calendar-card #calendar {
          flex: 1 1 0;
          min-height: 0;
          width: 100%;
        }
      }
    </style>
  </head>
  <body class="dashboard-page">
    <?php include_once TEMPLATE_PATH . "/header.php"; ?>

    <?php $active_page = 'dashboard'; ?>
    <div class="dashboard-layout d-flex m-0">
      <?php include_once TEMPLATE_PATH . "/sidebar.php"; ?>
      <main id="main-content" tabindex="-1" role="main" class="dashboard-main flex-grow-1 p-4">
        <h1>MyTutor Dashboard</h1>
        <p>Welcome to MyTutor Scheduling<?= !empty($_SESSION['user_first']) ? ', ' . e($_SESSION['user_first']) : '' ?></p>

        <!-- Main dashboard elements -->

        <div class="row g-4 mt-1 dashboard-panels">
   
          <!-- Upcoming Sessions -->
          <div class="col-lg-5">
            <div class="card h-100">
              <div class="card-body">
                <h5 class="card-title"><i class="bi bi-clock-history me-2"></i>Upcoming Sessions</h5>

                <?php if (empty($recent)): ?>
                  <p class="text-muted">No sessions scheduled for this period.</p>
                <?php else: ?>
                  <ul class="list-group list-group-flush mb-3">
                    <?php foreach ($recent as $t): ?>
                      <li class="list-group-item d-flex justify-content-between align-items-start px-0">
                        <div>
                          <div><?= e($t['description']) ?></div>
                          <small class="text-muted"><?= e(date('M j', strtotime($t['transaction_date']))) ?> &middot; <?= e($t['category_name']) ?></small>
                        </div>
                        <?php if ($t['type_id'] == 1): ?>
                          <span class="fw-bold text-success">+<?= money($t['amount']) ?></span>
                        <?php else: ?>
                          <span class="fw-bold text-danger">-<?= money($t['amount']) ?></span>
                        <?php endif; ?>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>

                <a href="<?= BASE_URL ?>/mockups/transactions.php<?= $all_time ? '' : '?month=' . e($month) ?>" class="btn btn-outline-primary btn-sm">
                  View all sessions
                </a>
              </div>
            </div>
          </div>


          <!-- Calendar -->
          <div class="col-lg-7">
            <div class="card h-100 dashboard-calendar-card">
              <div class="card-body">
                <h5 class="card-title"><i class="bi bi-bar-chart me-2"></i>Schedule a New Session</h5>
                <p class="card-text text-muted"><?= e($period_label) ?></p>
                <div id="calendar"></div>
              </div>
            </div>
          </div>

        </div>
      </main>
    </div>

    <!-- One footer file for all pages -->
    <?php include_once TEMPLATE_PATH . "/footer.php"; ?>
  </body>
</html>