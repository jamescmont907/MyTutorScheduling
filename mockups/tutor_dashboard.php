<?php
/**
 * Tutor Dashboard Page
 *
 * @author    Owen Jaekle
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
  if ((int) ($_SESSION['user_role'] ?? 0) !== 3) {
    header("location: " . BASE_URL . "/index.php");
    exit();
  }
  include_once (ROOT_SRC_PATH . '/config.php');
  include_once (ROOT_SRC_PATH . '/helper_functions.php');
  $user_id = (int) $_SESSION['user_id'];

  function e($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
  }

  $stmt = $db_connection->prepare(
    "SELECT availability_id, day_of_week, start_time, end_time
     FROM Tutor_Availability
     WHERE user_id = ?
     ORDER BY day_of_week, start_time");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $availability = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();

  $stmt = $db_connection->prepare(
    "SELECT a.appointment_id, a.student_id, a.appointment_date,
            a.start_time, a.end_time, a.status,
            c.course_code, c.course_name,
            student_contact.first_name AS student_first_name,
            student_contact.last_name AS student_last_name
     FROM Appointments a
     JOIN Courses c ON c.course_id = a.course_id
     JOIN Users student ON student.user_id = a.student_id
     JOIN Contacts student_contact ON student_contact.contact_id = student.contact_id
     WHERE a.tutor_id = ?
       AND a.status <> 'canceled'
     ORDER BY a.appointment_date, a.start_time");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $appointments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();

  $upcoming_sessions = [];
  foreach ($appointments as $appointment) {
    $start_timestamp = strtotime($appointment['appointment_date'] . ' ' . $appointment['start_time']);
    $student_name = trim($appointment['student_first_name'] . ' ' . $appointment['student_last_name']);
    $course = trim($appointment['course_code'] . ' ' . $appointment['course_name']);

    if ($appointment['status'] === 'scheduled'
        && $start_timestamp >= time()
        && count($upcoming_sessions) < 5) {
      $upcoming_sessions[] = [
        'appointment_id' => (int) $appointment['appointment_id'],
        'date' => $appointment['appointment_date'],
        'start_time' => $appointment['start_time'],
        'title' => $course,
        'student' => $student_name,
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
        const weekdays = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        const availabilitySlots = <?= json_encode(
          $availability,
          JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
        ) ?>;
        const availabilityModalElement = document.getElementById('availability-modal');
        const availabilityModal = new bootstrap.Modal(availabilityModalElement);
        const availabilityForm = document.getElementById('availability-editor-form');
        const availabilityIdInput = document.getElementById('availability-id');
        const availabilityDayInput = document.getElementById('availability-day');
        const availabilitySlotInput = document.getElementById('availability-slot');
        const availabilityStartInput = document.getElementById('availability-start');
        const availabilityEndInput = document.getElementById('availability-end');
        const availabilityActionInput = document.getElementById('availability-action');
        const availabilityEndpoint = availabilityForm.getAttribute('action');
        const availabilityModalTitle = document.getElementById('availability-modal-title');
        const availabilityModalError = document.getElementById('availability-modal-error');
        const removeAvailabilityButton = document.getElementById('remove-availability');
        const availabilityFeedback = document.getElementById('availability-feedback');

        function formatAvailabilityTime(value) {
          const [hours, minutes] = value.slice(0, 5).split(':').map(Number);
          const displayHours = hours % 12 || 12;
          return displayHours + ':' + String(minutes).padStart(2, '0') +
            (hours >= 12 ? ' PM' : ' AM');
        }

        function populateAvailabilitySlots(day) {
          availabilitySlotInput.replaceChildren(new Option('Add a new time', ''));
          availabilitySlots
            .filter((slot) => slot.day_of_week === day)
            .forEach((slot) => {
              const label = formatAvailabilityTime(slot.start_time) +
                ' - ' + formatAvailabilityTime(slot.end_time);
              availabilitySlotInput.add(new Option(label, slot.availability_id));
            });
        }

        function selectAvailabilitySlot() {
          const slot = availabilitySlots.find(
            (entry) => String(entry.availability_id) === availabilitySlotInput.value
          );
          availabilityIdInput.value = slot ? slot.availability_id : '';
          availabilityStartInput.value = slot ? slot.start_time.slice(0, 5) : '';
          availabilityEndInput.value = slot ? slot.end_time.slice(0, 5) : '';
          availabilityModalTitle.textContent = slot
            ? 'Edit Weekly Availability'
            : 'Add Weekly Availability';
          removeAvailabilityButton.classList.toggle('d-none', !slot);
        }

        function openAvailabilityEditor(day) {
          availabilityForm.reset();
          availabilityDayInput.value = day;
          populateAvailabilitySlots(day);
          availabilitySlotInput.value = '';
          selectAvailabilitySlot();
          availabilityActionInput.value = 'save';
          availabilityModalError.classList.add('d-none');
          availabilityModal.show();
        }

        function showAvailabilityFeedback(message, isError = false) {
          availabilityFeedback.textContent = message;
          availabilityFeedback.className = 'alert mb-2 ' + (isError ? 'alert-danger' : 'alert-success');
          availabilityFeedback.classList.remove('d-none');
        }

        async function submitAvailability(action) {
          availabilityActionInput.value = action;
          availabilityModalError.classList.add('d-none');
          const saveButton = availabilityForm.querySelector('button[type="submit"]');
          saveButton.disabled = true;
          removeAvailabilityButton.disabled = true;

          try {
            const response = await fetch(availabilityEndpoint, {
              method: 'POST',
              headers: { 'Accept': 'application/json' },
              body: new FormData(availabilityForm)
            });
            const result = await response.json();

            if (!response.ok || !result.success) {
              throw new Error(result.message || 'Could not save availability.');
            }

            if (action === 'delete') {
              const slotIndex = availabilitySlots.findIndex(
                (slot) => String(slot.availability_id) === String(result.availabilityId)
              );
              if (slotIndex !== -1) {
                availabilitySlots.splice(slotIndex, 1);
              }
            } else {
              const slot = {
                availability_id: result.availability.id,
                day_of_week: result.availability.day,
                start_time: result.availability.startTime,
                end_time: result.availability.endTime
              };
              const slotIndex = availabilitySlots.findIndex(
                (entry) => String(entry.availability_id) === String(slot.availability_id)
              );
              if (slotIndex === -1) {
                availabilitySlots.push(slot);
              } else {
                availabilitySlots[slotIndex] = slot;
              }
            }

            availabilityModal.hide();
            showAvailabilityFeedback(result.message);
          } catch (error) {
            availabilityModalError.textContent = error instanceof Error
              ? error.message
              : 'Could not save availability. Please try again.';
            availabilityModalError.classList.remove('d-none');
          } finally {
            saveButton.disabled = false;
            removeAvailabilityButton.disabled = false;
          }
        }

        const calendar = new FullCalendar.Calendar(calendarEl, {
          initialView: 'dayGridMonth',
          height: window.matchMedia('(min-width: 992px)').matches ? '100%' : 'auto',
          expandRows: true,
          dateClick: function(info) {
            openAvailabilityEditor(weekdays[info.date.getDay()]);
          }
        });
        availabilitySlotInput.addEventListener('change', selectAvailabilitySlot);
        availabilityDayInput.addEventListener('change', function() {
          if (!availabilityIdInput.value) {
            populateAvailabilitySlots(availabilityDayInput.value);
            availabilitySlotInput.value = '';
            selectAvailabilitySlot();
          }
        });
        availabilityForm.addEventListener('submit', function(event) {
          event.preventDefault();
          submitAvailability('save');
        });
        removeAvailabilityButton.addEventListener('click', function() {
          if (window.confirm('Remove this weekly availability time?')) {
            submitAvailability('delete');
          }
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
                <?php include ROOT_SRC_PATH . '/error_rprt.php'; ?>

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
                            &middot; <?= e($session['student']) ?>
                          </small>
                        </div>
                        <form action="<?= SRC_PATH ?>/cancel_session_submit.php" method="POST"
                              onsubmit="return confirm('Cancel this upcoming session?');">
                          <?= csrf_field() ?>
                          <input type="hidden" name="appointment_id"
                                 value="<?= (int) $session['appointment_id'] ?>">
                          <button type="submit" class="btn btn-sm btn-outline-danger ms-2">Cancel</button>
                        </form>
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
                <h5 class="card-title"><i class="bi bi-bar-chart me-2"></i>Adjust Availability</h5>
                <p class="card-text text-muted">
                  Click a date to add availability. Choose an existing time in the editor to update or remove it.
                </p>
                <div id="availability-feedback" class="alert mb-2 d-none" role="status"></div>
                <div id="calendar"></div>
              </div>
            </div>
          </div>

        </div>

        <div class="modal fade" id="availability-modal" tabindex="-1"
             aria-labelledby="availability-modal-title" aria-hidden="true">
          <div class="modal-dialog">
            <form class="modal-content" id="availability-editor-form"
                  action="<?= SRC_PATH ?>/tutor_availability_submit.php" method="POST">
              <div class="modal-header">
                <h2 class="modal-title fs-5" id="availability-modal-title">Add Weekly Availability</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body">
                <?= csrf_field() ?>
                <input type="hidden" name="availability_id" id="availability-id">
                <input type="hidden" name="operation" id="availability-action" value="save">

                <div class="mb-3">
                  <label for="availability-day" class="form-label">Day of week</label>
                  <select class="form-select" name="day" id="availability-day" required>
                    <option value="Monday">Monday</option>
                    <option value="Tuesday">Tuesday</option>
                    <option value="Wednesday">Wednesday</option>
                    <option value="Thursday">Thursday</option>
                    <option value="Friday">Friday</option>
                    <option value="Saturday">Saturday</option>
                    <option value="Sunday">Sunday</option>
                  </select>
                </div>
                <div class="mb-3">
                  <label for="availability-slot" class="form-label">Existing availability</label>
                  <select class="form-select" id="availability-slot">
                    <option value="">Add a new time</option>
                  </select>
                  <div class="form-text">Select a saved time to edit or remove it.</div>
                </div>
                <div class="mb-3">
                  <label for="availability-start" class="form-label">Start time</label>
                  <input class="form-control" type="time" name="start_time"
                         id="availability-start" required>
                </div>
                <div class="mb-3">
                  <label for="availability-end" class="form-label">End time</label>
                  <input class="form-control" type="time" name="end_time"
                         id="availability-end" required>
                </div>
                <div id="availability-modal-error" class="alert alert-danger d-none"
                     role="alert"></div>
              </div>
              <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-outline-danger d-none" id="remove-availability">
                  Remove availability
                </button>
                <div class="d-flex gap-2 ms-auto">
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                  <button type="submit" class="btn btn-primary">Save availability</button>
                </div>
              </div>
            </form>
          </div>
        </div>
      </main>
    </div>

    <!-- One footer file for all pages -->
    <?php include_once TEMPLATE_PATH . "/footer.php"; ?>
  </body>
</html>