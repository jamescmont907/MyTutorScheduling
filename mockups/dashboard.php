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
  $user_id = (int) $_SESSION['user_id'];
  $user_role = (int) ($_SESSION['user_role'] ?? 0);

  function e($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
  }

  $calendar_events = [];
  $availability_sql = "SELECT a.day_of_week, a.start_time, a.end_time,
                              c.first_name, c.last_name
                       FROM Tutor_Availability a
                       JOIN Users u ON u.user_id = a.user_id
                       JOIN Contacts c ON c.contact_id = u.contact_id";
  if ($user_role === 3) {
    $availability_sql .= " WHERE a.user_id = ?";
  } else {
    $availability_sql .= " WHERE u.role_id = 3";
  }
  $availability_sql .= " ORDER BY c.last_name, c.first_name, a.day_of_week, a.start_time";

  $stmt = $db_connection->prepare($availability_sql);
  if ($user_role === 3) {
    $stmt->bind_param("i", $user_id);
  }
  $stmt->execute();
  $availability = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();

  $weekday_numbers = [
    'Sunday' => 0,
    'Monday' => 1,
    'Tuesday' => 2,
    'Wednesday' => 3,
    'Thursday' => 4,
    'Friday' => 5,
    'Saturday' => 6,
  ];
  foreach ($availability as $slot) {
    $tutor_name = trim($slot['first_name'] . ' ' . $slot['last_name']);
    $calendar_events[] = [
      'title' => 'Available - ' . $tutor_name,
      'daysOfWeek' => [$weekday_numbers[$slot['day_of_week']]],
      'startTime' => $slot['start_time'],
      'endTime' => $slot['end_time'],
      'startRecur' => date('Y-m-d'),
      'display' => 'block',
      'backgroundColor' => '#d1e7dd',
      'borderColor' => '#198754',
      'extendedProps' => [
        'type' => 'availability',
        'tutor' => $tutor_name,
      ],
    ];
  }

  $stmt = $db_connection->prepare(
    "SELECT a.appointment_id, a.tutor_id, a.student_id, a.appointment_date,
            a.start_time, a.end_time, a.status,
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
     WHERE (a.tutor_id = ? OR a.student_id = ?)
       AND a.status <> 'canceled'
     ORDER BY a.appointment_date, a.start_time");
  $stmt->bind_param("ii", $user_id, $user_id);
  $stmt->execute();
  $appointments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();

  $upcoming_sessions = [];
  foreach ($appointments as $appointment) {
    $is_tutor = (int) $appointment['tutor_id'] === $user_id;
    $start_timestamp = strtotime($appointment['appointment_date'] . ' ' . $appointment['start_time']);
    $participant = $is_tutor
      ? $appointment['student_first_name'] . ' ' . $appointment['student_last_name']
      : $appointment['tutor_first_name'] . ' ' . $appointment['tutor_last_name'];
    $course = trim($appointment['course_code'] . ' ' . $appointment['course_name']);

    $calendar_events[] = [
      'id' => 'appointment-' . $appointment['appointment_id'],
      'title' => $course . ' - ' . trim($participant),
      'start' => $appointment['appointment_date'] . 'T' . $appointment['start_time'],
      'end' => $appointment['appointment_date'] . 'T' . $appointment['end_time'],
      'backgroundColor' => '#0d6efd',
      'borderColor' => '#0a58ca',
      'extendedProps' => [
        'type' => 'appointment',
        'status' => $appointment['status'],
      ],
    ];

    if ($appointment['status'] === 'scheduled'
        && $start_timestamp >= time()
        && count($upcoming_sessions) < 5) {
      $upcoming_sessions[] = [
        'date' => $appointment['appointment_date'],
        'start_time' => $appointment['start_time'],
        'title' => $course,
        'participant' => trim($participant),
      ];
    }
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
          events: <?= json_encode(
            $calendar_events,
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
          ) ?>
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

                <?php if (empty($upcoming_sessions)): ?>
                  <p class="text-muted">No sessions scheduled for this period.</p>
                <?php else: ?>
                  <ul class="list-group list-group-flush mb-3">
                    <?php foreach ($upcoming_sessions as $session): ?>
                      <li class="list-group-item d-flex justify-content-between align-items-start px-0">
                        <div>
                          <div><?= e($session['title']) ?></div>
                          <small class="text-muted">
                            <?= e(date('M j', strtotime($session['date']))) ?>
                            &middot; <?= e(date('g:i A', strtotime($session['start_time']))) ?>
                            &middot; <?= e($session['participant']) ?>
                          </small>
                        </div>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
              </div>
            </div>
          </div>


          <!-- Calendar -->
          <div class="col-lg-7">
            <div class="card h-100 dashboard-calendar-card">
              <div class="card-body">
                <h5 class="card-title"><i class="bi bi-bar-chart me-2"></i>Schedule a New Session</h5>
                <p class="card-text text-muted">
                  Green events show recurring tutor availability; blue events are scheduled sessions.
                </p>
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