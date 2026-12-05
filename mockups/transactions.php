<?php
/**
 * Calendar Page
 *
 * @author    Sophie Miranda
 * @copyright 2026
 * @version   1.0
 */
// Load project paths
include_once(realpath(dirname(__FILE__, 2) . '/php/path.php'));

// Start session
session_start();

// Require login
if (empty($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "/index.php");
    exit();
}

// Load project configuration
include_once(ROOT_SRC_PATH . '/config.php');

// Get logged-in user information
$user_id = (int) $_SESSION['user_id'];
$user_role = (int) ($_SESSION['user_role'] ?? 0);

// Role IDs from the README:
// 1 = Administrator
// 2 = Student (formerly User)
// 3 = Tutor (formerly Guest)

$is_student = ($user_role === 2);
$is_tutor = ($user_role === 3);

// Only students and tutors can use this calendar
if (!$is_student && !$is_tutor) {
    header("Location: " . BASE_URL . "/dashboards/");
    exit();
}

// Calendar starts today and displays 21 days
$today = new DateTime('today');
$calendar_days = [];

for ($i = 0; $i < 21; $i++) {
    $day = clone $today;
    $day->modify("+{$i} days");
    $calendar_days[] = $day;
}

// Sample tutor availability and bookings.
// These are temporary examples; no database changes are made.
$sample_events = [
    [
        'day' => 1,
        'time' => '10:00 AM',
        'course' => 'CSC 212',
        'type' => 'available',
        'tutor' => 'Alex Morgan'
    ],
    [
        'day' => 2,
        'time' => '11:00 AM',
        'course' => 'MAT 264',
        'type' => 'booked',
        'tutor' => 'Alex Morgan',
        'student' => 'Jane Smith'
    ],
    [
        'day' => 4,
        'time' => '1:00 PM',
        'course' => 'CSC 212',
        'type' => 'available',
        'tutor' => 'Alex Morgan'
    ],
    [
        'day' => 7,
        'time' => '2:00 PM',
        'course' => 'MAT 264',
        'type' => 'booked',
        'tutor' => 'Alex Morgan',
        'student' => 'Jane Smith'
    ],
    [
        'day' => 9,
        'time' => '10:00 AM',
        'course' => 'CSC 212',
        'type' => 'available',
        'tutor' => 'Alex Morgan'
    ],
    [
        'day' => 12,
        'time' => '12:00 PM',
        'course' => 'MAT 264',
        'type' => 'available',
        'tutor' => 'Alex Morgan'
    ],
    [
        'day' => 15,
        'time' => '3:00 PM',
        'course' => 'CSC 212',
        'type' => 'booked',
        'tutor' => 'Alex Morgan',
        'student' => 'Jane Smith'
    ],
    [
        'day' => 18,
        'time' => '11:00 AM',
        'course' => 'MAT 264',
        'type' => 'available',
        'tutor' => 'Alex Morgan'
    ]
];
// Temporary calendar time slots
$time_slots = [
    '9:00 AM',
    '10:00 AM',
    '11:00 AM',
    '12:00 PM',
    '1:00 PM',
    '2:00 PM',
    '3:00 PM',
    '4:00 PM'
];

// Escape output safely
function e($value) {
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

    <?php $active_page = 'transactions'; ?>
    <div class="d-flex min-vh-100 m-0" style="margin-top: 56px;">
      <?php include_once TEMPLATE_PATH . "/sidebar.php"; ?>

      <!-- main-->
<main id="main-content" tabindex="-1" role="main" class="flex-grow-1 p-4">

    <style>
.calendar-week {
    margin-bottom: 16px;
    background: var(--bs-body-bg);
    border: 1px solid var(--bs-border-color);
    border-radius: 10px;
    padding: 12px;
}
.calendar-table {
    table-layout: fixed;
    min-width: 1100px;
    width: 100%;
    border-collapse: collapse;
}
.calendar-table th,
.calendar-table td {
    border: 1px solid var(--bs-border-color);
}
.calendar-table th {
    background: var(--bs-tertiary-bg);
    color: var(--bs-body-color);
}
.calendar-table .time-column {
    background: var(--bs-secondary-bg);
    color: var(--bs-body-color);
}
.calendar-slot {
    display: block;
    width: 100%;
    height: 22px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}
.available-slot {
    background: #dce9df;
    border: 1px solid #a8c5ae;
}
.booked-slot {
    background: #355c48;
}
.empty-slot {
    background: transparent;
}
.calendar-slot:hover {
    outline: 2px solid var(--bs-secondary-color);
    outline-offset: 1px;
}
.calendar-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 18px;
    margin-bottom: 16px;
}
.legend-item {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 13px;
}
.legend-color {
    width: 15px;
    height: 15px;
    border-radius: 4px;
}
@media (max-width: 768px) {
    .calendar-week {
        padding: 6px;
    }
}
.compact-calendar td {
    height: 65px;
    vertical-align: top;
    text-align: left;
    padding: 8px;
}
.calendar-indicator {
    height: 9px;
    width: 100%;
    border-radius: 4px;
    margin-top: 6px;
}
    </style>

    <div class="container-fluid">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-1">
                    <?= $is_tutor ? 'My Tutoring Calendar' : 'Tutoring Calendar' ?>
                </h2>
                <p class="text-muted mb-0">
                    <?php if ($is_tutor): ?>
                        Manage your availability and tutoring sessions. 
                    <?php else: ?>
                        View available tutoring times and your scheduled sessions.
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <!-- Calendar legend -->
        <div class="calendar-legend">
            <div class="legend-item">
                <span class="legend-color available-slot"></span>
                Available
            </div>

            <div class="legend-item">
                <span class="legend-color booked-slot"></span>
                Booked
            </div>
        </div>
        

<!-- Current week: detailed calendar -->
<section class="calendar-week">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Upcoming Availability</h4>
        <span class="text-muted small">
            <?= e($calendar_days[0]->format('M j')) ?>
            –
            <?= e($calendar_days[6]->format('M j, Y')) ?>
        </span>
    </div>

    <div class="table-responsive">
        <table class="table calendar-table mb-0">
            <thead>
                <tr>
                    <th class="time-column">Time</th>
                    <?php for ($day = 0; $day < 7; $day++): ?>
                        <th>
                            <?= e($calendar_days[$day]->format('D')) ?>
                            <br>
                            <?= e($calendar_days[$day]->format('M j')) ?>
                        </th>
                    <?php endfor; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($time_slots as $time): ?>
                    <tr>
                        <td class="time-column"><?= e($time) ?></td>

                        <?php for ($day = 0; $day < 7; $day++): ?>
                            <td>
                                <?php
                                $slot_event = null;
                                foreach ($sample_events as $event) {
                                    if ($event['day'] === $day &&
                                        $event['time'] === $time) {
                                        $slot_event = $event;
                                        break;
                                    }
                                }
                                ?>

                                <?php if ($slot_event): ?>
                                    <div class="calendar-slot <?= $slot_event['type'] === 'available' ? 'available-slot' : 'booked-slot' ?>">
                                        <small><?= e($slot_event['course']) ?></small>
                                    </div>
                                <?php else: ?>
                                    <span class="empty-slot">—</span>
                                <?php endif; ?>
                            </td>
                        <?php endfor; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Following two weeks: compact calendar -->
<section class="calendar-week">
    <div class="table-responsive">
        <table class="table calendar-table compact-calendar mb-0">
            <tbody>
                <?php for ($week = 1; $week < 3; $week++): ?>
                    <tr>
                        <?php for ($day = $week * 7; $day < ($week * 7) + 7; $day++): ?>
                            <td>
                                <strong>
                                    <?= e($calendar_days[$day]->format('D j')) ?>
                                </strong>

                                <?php foreach ($sample_events as $event): ?>
                                    <?php if ($event['day'] === $day): ?>
                                        <div class="calendar-indicator <?= $event['type'] === 'available' ? 'available-slot' : 'booked-slot' ?>"
                                             title="<?= e($event['course'] . ' - ' . $event['time']) ?>">
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </td>
                        <?php endfor; ?>
                    </tr>
                <?php endfor; ?>
            </tbody>
        </table>
    </div>
</section>
</div>
</main>
</div>
<?php include_once TEMPLATE_PATH . "/footer.php"; ?>
</body>
</html>