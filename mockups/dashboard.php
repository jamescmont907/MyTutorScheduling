<?php
/**
 * Student Dashboard Page
 *
 * @author    James Montgomery
 * @updated   Owen Jaekle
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
  if ((int) ($_SESSION['user_role'] ?? 0) !== 2) {
    header("location: " . BASE_URL . "/index.php");
    exit();
  }
  include_once (ROOT_SRC_PATH . '/config.php');
  include_once (ROOT_SRC_PATH . '/helper_functions.php');
  $user_id = (int) $_SESSION['user_id'];

  function e($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
  }

  $availability_sql = "SELECT a.day_of_week, a.start_time, a.end_time,
                              a.user_id AS tutor_id,
                              c.first_name, c.last_name
                       FROM Tutor_Availability a
                       JOIN Users u ON u.user_id = a.user_id
                       JOIN Contacts c ON c.contact_id = u.contact_id
                       WHERE u.role_id = 3";
  $availability_sql .= " ORDER BY c.last_name, c.first_name, a.day_of_week, a.start_time";

  $stmt = $db_connection->prepare($availability_sql);
  $stmt->execute();
  $availability = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();

  $tutor_courses = [];
  $stmt = $db_connection->prepare(
    "SELECT tc.user_id AS tutor_id, c.course_id, c.course_code, c.course_name
     FROM Tutor_Courses tc
     JOIN Courses c ON c.course_id = tc.course_id
     JOIN Users u ON u.user_id = tc.user_id
     WHERE u.role_id = 3
     ORDER BY c.course_code, c.course_name");
  $stmt->execute();
  foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $course) {
    $tutor_id = (string) $course['tutor_id'];
    $tutor_courses[$tutor_id][] = [
      'id' => (int) $course['course_id'],
      'label' => trim($course['course_code'] . ' - ' . $course['course_name']),
    ];
  }
  $stmt->close();

  $stmt = $db_connection->prepare(
    "SELECT a.appointment_id, a.tutor_id, a.appointment_date, a.start_time, a.status,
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

    if ($appointment['status'] === 'scheduled'
        && $start_timestamp >= time()
        && count($upcoming_sessions) < 5) {
      $upcoming_sessions[] = [
        'appointment_id' => (int) $appointment['appointment_id'],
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
        const availabilitySlots = <?= json_encode(
          $availability,
          JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
        ) ?>;
        const tutorCourses = <?= json_encode(
          $tutor_courses,
          JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
        ) ?>;
        const upcomingSessions = <?= json_encode(
          $upcoming_sessions,
          JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
        ) ?>;
        const weekdays = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        const bookingModalElement = document.getElementById('booking-modal');
        const bookingModal = new bootstrap.Modal(bookingModalElement);
        const bookingForm = document.getElementById('booking-form');
        const bookingDate = document.getElementById('booking-date');
        const bookingTutor = document.getElementById('booking-tutor');
        const bookingCourse = document.getElementById('booking-course');
        const bookingStart = document.getElementById('booking-start');
        const bookingDuration = document.getElementById('booking-duration');
        const bookingStatus = document.getElementById('booking-availability-status');
        const bookingOpenTimes = document.getElementById('booking-open-times');
        const bookingError = document.getElementById('booking-error');
        const bookingSave = document.getElementById('booking-save');
        const bookingFeedback = document.getElementById('booking-feedback');
        const upcomingSessionsList = document.getElementById('upcoming-sessions-list');
        const upcomingSessionsEmpty = document.getElementById('upcoming-sessions-empty');
        const cancelSessionEndpoint = <?= json_encode(
          SRC_PATH . '/cancel_session_submit.php',
          JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
        ) ?>;
        const tutorOpenTimesEndpoint = <?= json_encode(
          SRC_PATH . '/tutor_open_times.php',
          JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
        ) ?>;
        const csrfToken = <?= json_encode(
          csrf_token(),
          JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
        ) ?>;
        let selectedTutorOpenTimes = null;
        let openTimesError = null;
        let openTimesRequestId = 0;

        function localDateString(date = new Date()) {
          const year = date.getFullYear();
          const month = String(date.getMonth() + 1).padStart(2, '0');
          const day = String(date.getDate()).padStart(2, '0');
          return year + '-' + month + '-' + day;
        }

        function minutesFromTime(value) {
          const parts = value.slice(0, 5).split(':').map(Number);
          return parts[0] * 60 + parts[1];
        }

        function formatTime(value) {
          const minutes = minutesFromTime(value);
          const hours = Math.floor(minutes / 60);
          return (hours % 12 || 12) + ':' +
            String(minutes % 60).padStart(2, '0') + (hours >= 12 ? ' PM' : ' AM');
        }

        async function loadTutorOpenTimes() {
          const requestId = ++openTimesRequestId;
          const selectedDate = bookingDate.value;
          const selectedTutor = bookingTutor.value;
          selectedTutorOpenTimes = null;
          openTimesError = null;

          if (!selectedDate || !selectedTutor) {
            bookingOpenTimes.textContent = 'Select a date and tutor to see open times.';
            updateBookingAvailabilityStatus();
            return;
          }

          if (selectedDate < localDateString()) {
            bookingOpenTimes.textContent = 'Choose today or a future date to see open times.';
            updateBookingAvailabilityStatus();
            return;
          }

          bookingOpenTimes.textContent = 'Loading open times...';
          updateBookingAvailabilityStatus();

          try {
            const query = new URLSearchParams({ date: selectedDate, tutor_id: selectedTutor });
            const response = await fetch(tutorOpenTimesEndpoint + '?' + query.toString(), {
              headers: { 'Accept': 'application/json' }
            });
            const result = await response.json();

            if (!response.ok || !result.success) {
              throw new Error(result.message || 'Could not load tutor availability.');
            }
            if (requestId !== openTimesRequestId) {
              return;
            }

            selectedTutorOpenTimes = result.open_times;
            bookingOpenTimes.replaceChildren();
            if (selectedTutorOpenTimes.length === 0) {
              bookingOpenTimes.textContent = 'No times are open for you and this tutor on this date.';
            } else {
              const label = document.createElement('div');
              const list = document.createElement('ul');
              label.className = 'fw-semibold mb-1';
              label.textContent = 'Times you can book on this date:';
              list.className = 'mb-0 ps-3';
              selectedTutorOpenTimes.forEach((window) => {
                const item = document.createElement('li');
                item.textContent = formatTime(window.start) + ' – ' + formatTime(window.end);
                list.append(item);
              });
              bookingOpenTimes.append(label, list);
            }
            updateBookingAvailabilityStatus();
          } catch (error) {
            if (requestId !== openTimesRequestId) {
              return;
            }
            selectedTutorOpenTimes = null;
            openTimesError = error instanceof Error
              ? error.message
              : 'Could not load tutor availability. Please try again.';
            bookingOpenTimes.textContent = openTimesError;
            updateBookingAvailabilityStatus();
          }
        }

        function showBookingFeedback(message, isError = false) {
          bookingFeedback.textContent = message;
          bookingFeedback.className = 'alert mb-2 ' + (isError ? 'alert-danger' : 'alert-success');
          bookingFeedback.classList.remove('d-none');
        }

        function createCancelSessionForm(appointmentId) {
          const form = document.createElement('form');
          const csrfInput = document.createElement('input');
          const appointmentInput = document.createElement('input');
          const button = document.createElement('button');

          form.action = cancelSessionEndpoint;
          form.method = 'POST';
          form.onsubmit = function() {
            return window.confirm('Cancel this upcoming session?');
          };
          csrfInput.type = 'hidden';
          csrfInput.name = 'csrf_token';
          csrfInput.value = csrfToken;
          appointmentInput.type = 'hidden';
          appointmentInput.name = 'appointment_id';
          appointmentInput.value = appointmentId;
          button.type = 'submit';
          button.className = 'btn btn-sm btn-outline-danger ms-2';
          button.textContent = 'Cancel';
          form.append(csrfInput, appointmentInput, button);
          return form;
        }

        function renderUpcomingSessions() {
          const visibleSessions = [...upcomingSessions]
            .sort((first, second) => (
              (first.date + ' ' + first.start_time).localeCompare(second.date + ' ' + second.start_time)
            ))
            .slice(0, 5);
          upcomingSessionsList.replaceChildren();

          visibleSessions.forEach((session) => {
            const [year, month, day] = session.date.split('-').map(Number);
            const sessionDate = new Date(year, month - 1, day);
            const [hours, minutes] = session.start_time.slice(0, 5).split(':').map(Number);
            const timeLabel = (hours % 12 || 12) + ':' +
              String(minutes).padStart(2, '0') + (hours >= 12 ? ' PM' : ' AM');
            const listItem = document.createElement('li');
            const details = document.createElement('div');
            const title = document.createElement('div');
            const metadata = document.createElement('small');

            listItem.className = 'list-group-item d-flex justify-content-between align-items-start px-0';
            title.textContent = session.title;
            metadata.className = 'text-muted';
            metadata.textContent = sessionDate.toLocaleDateString(undefined, {
              month: 'short',
              day: 'numeric'
            }) + ' · ' + timeLabel + ' · ' + session.participant;
            details.append(title, metadata);
            listItem.append(details);
            listItem.append(createCancelSessionForm(session.appointment_id));
            upcomingSessionsList.append(listItem);
          });

          upcomingSessionsEmpty.classList.toggle('d-none', visibleSessions.length > 0);
          upcomingSessionsList.classList.toggle('d-none', visibleSessions.length === 0);
        }

        function updateBookingAvailabilityStatus() {
          const selectedDate = bookingDate.value;
          const selectedTutor = bookingTutor.value;
          const selectedCourse = bookingCourse.value;
          const startValue = bookingStart.value;
          const duration = Number(bookingDuration.value);
          bookingSave.disabled = true;

          if (selectedDate && selectedDate < localDateString()) {
            bookingStatus.textContent = 'Sessions must be scheduled for today or a future date.';
            bookingStatus.className = 'alert alert-warning';
            return;
          }

          if (!selectedDate || !selectedTutor || !selectedCourse) {
            bookingStatus.textContent = 'Choose a tutor, course, start time, and session length.';
            bookingStatus.className = 'alert alert-info';
            return;
          }

          if (openTimesError !== null) {
            bookingStatus.textContent = openTimesError;
            bookingStatus.className = 'alert alert-warning';
            return;
          }

          if (selectedTutorOpenTimes === null) {
            bookingStatus.textContent = 'Checking this tutor’s open times...';
            bookingStatus.className = 'alert alert-info';
            return;
          }

          if (selectedTutorOpenTimes.length === 0) {
            bookingStatus.textContent = 'No times are open for you and this tutor on the selected date.';
            bookingStatus.className = 'alert alert-warning';
            return;
          }

          if (!startValue || !duration) {
            bookingStatus.textContent = 'Choose a start time and session length. Open times are listed above.';
            bookingStatus.className = 'alert alert-info';
            return;
          }

          const startMinutes = minutesFromTime(startValue);
          const endMinutes = startMinutes + duration;
          const currentTime = new Date();
          const currentMinutes = currentTime.getHours() * 60 + currentTime.getMinutes();
          if (selectedDate === localDateString() && startMinutes <= currentMinutes) {
            bookingStatus.textContent = 'Choose a start time later than now.';
            bookingStatus.className = 'alert alert-warning';
            return;
          }
          if (endMinutes >= 24 * 60) {
            bookingStatus.textContent = 'The session must end before midnight.';
            bookingStatus.className = 'alert alert-warning';
            return;
          }

          const withinAvailability = selectedTutorOpenTimes.some((window) => (
            minutesFromTime(window.start) <= startMinutes
            && minutesFromTime(window.end) >= endMinutes
          ));

          if (!withinAvailability) {
            bookingStatus.textContent = 'That time is not open for you and this tutor. Choose one of the times listed above.';
            bookingStatus.className = 'alert alert-warning';
            return;
          }

          bookingStatus.textContent = 'This time is open for you and the selected tutor. It will be checked again when booking.';
          bookingStatus.className = 'alert alert-success';
          bookingSave.disabled = false;
        }

        function populateCourses() {
          const courses = tutorCourses[bookingTutor.value] || [];
          bookingCourse.replaceChildren(new Option('Choose a course', ''));

          courses.forEach((course) => {
            bookingCourse.add(new Option(course.label, course.id));
          });
          bookingCourse.disabled = courses.length === 0;
          updateBookingAvailabilityStatus();
        }

        function populateTutors() {
          const selectedDate = bookingDate.value;
          const selectedDay = selectedDate
            ? weekdays[new Date(selectedDate + 'T12:00:00').getDay()]
            : '';
          const tutorsForDay = new Map();

          availabilitySlots.forEach((slot) => {
            const tutorId = String(slot.tutor_id);
            if (
              slot.day_of_week === selectedDay
              && Array.isArray(tutorCourses[tutorId])
              && tutorCourses[tutorId].length > 0
            ) {
              tutorsForDay.set(
                tutorId,
                (slot.first_name + ' ' + slot.last_name).trim()
              );
            }
          });

          bookingTutor.replaceChildren(new Option(
            tutorsForDay.size ? 'Choose a tutor' : 'No tutors with courses are available this day',
            ''
          ));
          tutorsForDay.forEach((name, tutorId) => {
            bookingTutor.add(new Option(name, tutorId));
          });
          bookingTutor.disabled = tutorsForDay.size === 0;
          populateCourses();
          loadTutorOpenTimes();
        }

        function openBookingForm(date, tutorId = null) {
          bookingForm.reset();
          bookingDate.value = date;
          bookingDate.min = localDateString();
          bookingError.classList.add('d-none');
          populateTutors();
          if (tutorId !== null) {
            bookingTutor.value = String(tutorId);
            populateCourses();
            loadTutorOpenTimes();
          }
          bookingModal.show();
        }

        async function submitBooking() {
          bookingError.classList.add('d-none');
          bookingSave.disabled = true;

          try {
            const response = await fetch(bookingForm.getAttribute('action'), {
              method: 'POST',
              headers: { 'Accept': 'application/json' },
              body: new FormData(bookingForm)
            });
            const result = await response.json();

            if (!response.ok || !result.success) {
              throw new Error(result.message || 'Could not schedule the session.');
            }

            upcomingSessions.push({
              appointment_id: result.appointment.id,
              date: bookingDate.value,
              start_time: bookingStart.value,
              title: bookingCourse.options[bookingCourse.selectedIndex].text.replace(' - ', ' '),
              participant: bookingTutor.options[bookingTutor.selectedIndex].text
            });
            renderUpcomingSessions();
            bookingModal.hide();
            showBookingFeedback(result.message);
          } catch (error) {
            bookingError.textContent = error instanceof Error
              ? error.message
              : 'Could not schedule the session. Please try again.';
            bookingError.classList.remove('d-none');
          } finally {
            updateBookingAvailabilityStatus();
          }
        }

        const calendar = new FullCalendar.Calendar(calendarEl, {
          initialView: 'dayGridMonth',
          height: window.matchMedia('(min-width: 992px)').matches ? '100%' : 'auto',
          expandRows: true,
          dateClick: function(info) {
            openBookingForm(info.dateStr.slice(0, 10));
          }
        });
        bookingTutor.addEventListener('change', function() {
          populateCourses();
          loadTutorOpenTimes();
        });
        bookingDate.addEventListener('change', populateTutors);
        bookingCourse.addEventListener('change', updateBookingAvailabilityStatus);
        bookingStart.addEventListener('input', updateBookingAvailabilityStatus);
        bookingDuration.addEventListener('change', updateBookingAvailabilityStatus);
        bookingForm.addEventListener('submit', function(event) {
          event.preventDefault();
          submitBooking();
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

                <p id="upcoming-sessions-empty"
                   class="text-muted <?= empty($upcoming_sessions) ? '' : 'd-none' ?>">
                  No sessions scheduled for this period.
                </p>
                <ul id="upcoming-sessions-list"
                    class="list-group list-group-flush mb-3 <?= empty($upcoming_sessions) ? 'd-none' : '' ?>">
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
              </div>
            </div>
          </div>


          <!-- Calendar -->
          <div class="col-lg-7">
            <div class="card h-100 dashboard-calendar-card">
              <div class="card-body">
                <h5 class="card-title"><i class="bi bi-bar-chart me-2"></i>Schedule a New Session</h5>
                <p class="card-text text-muted">
                  Click a date to schedule a session. Choose a tutor, course, start time, and length.
                </p>
                <div id="booking-feedback" class="alert mb-2 d-none" role="status"></div>
                <div id="calendar"></div>
              </div>
            </div>
          </div>

        </div>

        <div class="modal fade" id="booking-modal" tabindex="-1"
             aria-labelledby="booking-modal-title" aria-hidden="true">
          <div class="modal-dialog">
            <form class="modal-content" id="booking-form"
                  action="<?= SRC_PATH ?>/book_session_submit.php" method="POST">
              <div class="modal-header">
                <h2 class="modal-title fs-5" id="booking-modal-title">Schedule a Session</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body">
                <?= csrf_field() ?>
                <div class="mb-3">
                  <label for="booking-date" class="form-label">Date</label>
                  <input class="form-control" type="date" name="appointment_date"
                         id="booking-date" required>
                </div>
                <div class="mb-3">
                  <label for="booking-tutor" class="form-label">Tutor</label>
                  <select class="form-select" name="tutor_id" id="booking-tutor" required disabled>
                    <option value="">Choose a tutor</option>
                  </select>
                </div>
                <div id="booking-open-times" class="alert alert-light mb-3" role="status" aria-live="polite">
                  Select a date and tutor to see open times.
                </div>
                <div class="mb-3">
                  <label for="booking-course" class="form-label">Course</label>
                  <select class="form-select" name="course_id" id="booking-course" required disabled>
                    <option value="">Choose a course</option>
                  </select>
                </div>
                <div class="mb-3">
                  <label for="booking-start" class="form-label">Start time</label>
                  <input class="form-control" type="time" name="start_time"
                         id="booking-start" required>
                </div>
                <div class="mb-3">
                  <label for="booking-duration" class="form-label">Session length</label>
                  <select class="form-select" name="duration_minutes" id="booking-duration" required>
                    <option value="">Choose a length</option>
                    <option value="30">30 minutes</option>
                    <option value="60">60 minutes</option>
                    <option value="90">90 minutes</option>
                  </select>
                </div>
                <div id="booking-availability-status" class="alert alert-info" role="status">
                  Choose a tutor, course, start time, and session length.
                </div>
                <div id="booking-error" class="alert alert-danger d-none" role="alert"></div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="booking-save" disabled>
                  Schedule session
                </button>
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