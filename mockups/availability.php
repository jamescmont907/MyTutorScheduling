<?php
/**
 * Accounts Page
 *
 * @author    James Montgomery
 * @updated   Nik Shovkomud
 * @copyright 2026
 * @version   2.0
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
  $user_id = (int) $_SESSION['user_id'];
  $message = "";
  $message_type = "";
  $edit_availability = null;
  if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_availability'])) {

    $availability_id = (int) $_POST['availability_id'];

    $stmt = $db_connection->prepare(
        "DELETE FROM Tutor_Availability
         WHERE availability_id = ? AND user_id = ?"
    );

    $stmt->bind_param("ii", $availability_id, $user_id);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        $message = "Availability deleted successfully.";
        $message_type = "success";
    }
    else {
        $message = "Availability not found.";
        $message_type = "danger";
    }

    $stmt->close();
}
  if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_availability'])) {

    $availability_id = (int) $_POST['availability_id'];

    $stmt = $db_connection->prepare(
        "SELECT availability_id, day_of_week, start_time, end_time
         FROM Tutor_Availability
         WHERE availability_id = ? AND user_id = ?"
    );

    $stmt->bind_param("ii", $availability_id, $user_id);
    $stmt->execute();
    $edit_availability = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
  if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_availability'])) {

    $availability_id = (int) $_POST['availability_id'];
    $day = $_POST['day_of_week'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];

    // keep the submitted values in the form if validation fails
    $edit_availability = [
        'availability_id' => $availability_id,
        'day_of_week' => $day,
        'start_time' => $start_time,
        'end_time' => $end_time
    ];

    $valid_days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    if (!in_array($day, $valid_days, true)) {
        $message = "Please select a valid day.";
        $message_type = "danger";
    }
    elseif (empty($start_time) || empty($end_time)) {
        $message = "Please enter both start and end times.";
        $message_type = "danger";
    }
    elseif ($start_time >= $end_time) {
        $message = "End time must be later than start time.";
        $message_type = "danger";
    }
    else {

        // check that this availability belongs to the logged-in tutor
        $stmt = $db_connection->prepare(
            "SELECT availability_id
             FROM Tutor_Availability
             WHERE availability_id = ? AND user_id = ?"
        );

        $stmt->bind_param("ii", $availability_id, $user_id);
        $stmt->execute();
        $exists = $stmt->get_result()->num_rows;
        $stmt->close();

        if ($exists == 0) {
            $message = "Availability not found.";
            $message_type = "danger";
        }
        else {

            // check for overlapping slots excluding the slot being edited
            $stmt = $db_connection->prepare(
                "SELECT availability_id
                 FROM Tutor_Availability
                 WHERE user_id = ? AND day_of_week = ?
                 AND start_time < ? AND end_time > ?
                 AND availability_id != ?"
            );

            $stmt->bind_param("isssi", $user_id, $day, $end_time, $start_time, $availability_id);
            $stmt->execute();
            $existing = $stmt->get_result()->num_rows;
            $stmt->close();

            if ($existing > 0) {
                $message = "This availability overlaps with an existing time slot.";
                $message_type = "danger";
            }
            else {

                $stmt = $db_connection->prepare(
                    "UPDATE Tutor_Availability
                     SET day_of_week = ?, start_time = ?, end_time = ?
                     WHERE availability_id = ? AND user_id = ?"
                );

                $stmt->bind_param("sssii", $day, $start_time, $end_time, $availability_id, $user_id);
                $stmt->execute();
                $stmt->close();

                $message = "Availability updated successfully.";
                $message_type = "success";
                $edit_availability = null;
            }
        }
    }
}
  if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_availability'])) {

      $day = $_POST['day_of_week'];
      $start_time = $_POST['start_time'];
      $end_time = $_POST['end_time'];

      $valid_days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

      if (!in_array($day, $valid_days, true)) {
          $message = "Please select a valid day.";
          $message_type = "danger";
      }
      elseif (empty($start_time) || empty($end_time)) {
          $message = "Please enter both start and end times.";
          $message_type = "danger";
      }
      elseif ($start_time >= $end_time) {
          $message = "End time must be later than start time.";
          $message_type = "danger";
      }
      else {

          $stmt = $db_connection->prepare(
              "SELECT availability_id
               FROM Tutor_Availability
               WHERE user_id = ? AND day_of_week = ?
               AND start_time < ? AND end_time > ?"
          );

          $stmt->bind_param("isss", $user_id, $day, $end_time, $start_time);
          $stmt->execute();
          $existing = $stmt->get_result()->num_rows;
          $stmt->close();

          if ($existing > 0) {
              $message = "This availability overlaps with an existing time slot.";
              $message_type = "danger";
          }
          else {

              $stmt = $db_connection->prepare(
                  "INSERT INTO Tutor_Availability (user_id, day_of_week, start_time, end_time)
                   VALUES (?, ?, ?, ?)"
              );

              $stmt->bind_param("isss", $user_id, $day, $start_time, $end_time);
              $stmt->execute();
              $stmt->close();

              $message = "Availability added successfully.";
              $message_type = "success";
          }
      }
  }
  $stmt = $db_connection->prepare(
    "SELECT availability_id, day_of_week, start_time, end_time
     FROM Tutor_Availability
     WHERE user_id = ?
     ORDER BY FIELD(day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday',
                    'Friday', 'Saturday', 'Sunday'), start_time");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $availability = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();

  /* safely print values into the HTML */
  function e($value): string {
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

    <?php $active_page = 'availability'; ?>
    <div class="d-flex vh-100 m-0" style="margin-top: 56px;">
      <?php include_once TEMPLATE_PATH . "/sidebar.php"; ?>

      <!-- main -->
      <main id="main-content" tabindex="-1" role="main" class="flex-grow-1 p-4">
        <h1>Availability</h1>
        <p>Your weekly availability for tutoring sessions</p>

        <div class="card">
          <div class="card-body">
            <h2 class="h5 card-title">Adjust Availability</h2>
            <?php if (!empty($message)): ?>
    <div class="alert alert-<?= e($message_type) ?>">
        <?= e($message) ?>
    </div>
<?php endif; ?>

<form method="POST" action="">
    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <label for="day_of_week" class="form-label">Day</label>
            <select name="day_of_week" id="day_of_week" class="form-select" required>
                <option value="">Select a day</option>
                <option value="Monday" <?= ($edit_availability && $edit_availability['day_of_week'] == 'Monday') ? 'selected' : '' ?>>Monday</option>
                <option value="Tuesday" <?= ($edit_availability && $edit_availability['day_of_week'] == 'Tuesday') ? 'selected' : '' ?>>Tuesday</option>
                <option value="Wednesday" <?= ($edit_availability && $edit_availability['day_of_week'] == 'Wednesday') ? 'selected' : '' ?>>Wednesday</option>
                <option value="Thursday" <?= ($edit_availability && $edit_availability['day_of_week'] == 'Thursday') ? 'selected' : '' ?>>Thursday</option>
                <option value="Friday" <?= ($edit_availability && $edit_availability['day_of_week'] == 'Friday') ? 'selected' : '' ?>>Friday</option>
                <option value="Saturday" <?= ($edit_availability && $edit_availability['day_of_week'] == 'Saturday') ? 'selected' : '' ?>>Saturday</option>
                <option value="Sunday" <?= ($edit_availability && $edit_availability['day_of_week'] == 'Sunday') ? 'selected' : '' ?>>Sunday</option>
            </select>
        </div>

        <div class="col-md-3">
            <label for="start_time" class="form-label">Start time</label>
            <input type="time" name="start_time" id="start_time"
                   class="form-control" 
                   value="<?= $edit_availability ? e(substr($edit_availability['start_time'], 0, 5)) : '' ?>"
                   required>
        </div>

        <div class="col-md-3">
            <label for="end_time" class="form-label">End time</label>
            <input type="time" name="end_time" id="end_time"
                   class="form-control" 
                   value="<?= $edit_availability ? e(substr($edit_availability['end_time'], 0, 5)) : '' ?>"
                   required>
        </div>

        <div class="col-md-2 d-flex align-items-end">
            <?php if ($edit_availability): ?>
              <input type="hidden" name="availability_id"
                      value="<?= e($edit_availability['availability_id']) ?>">
              <button type="submit" name="update_availability"
                      class="btn btn-success w-100">
                  Save Changes
              </button>
            <?php else: ?>
              <button type="submit" name="add_availability"
                      class="btn btn-primary w-100">
                  Add
              </button>
            <?php endif; ?>
        </div>

    </div>
</form>
            <?php if (empty($availability)): ?>
              <p class="text-muted mb-0">No availability has been set yet.</p>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table align-middle mb-0">
                  <thead>
                    <tr>
                      <th scope="col">Day</th>
                      <th scope="col">Start time</th>
                      <th scope="col">End time</th>
                      <th scope="col">Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($availability as $slot): ?>
                      <tr>
                        <td><?= e($slot['day_of_week']) ?></td>
                        <td><?= e(date('g:i A', strtotime($slot['start_time']))) ?></td>
                        <td><?= e(date('g:i A', strtotime($slot['end_time']))) ?></td>
                        <td>

                          <div class="d-flex gap-2">
                              <form method="POST" action="">
                                  <input type="hidden" name="availability_id"
                                         value="<?= e($slot['availability_id']) ?>">
                                  <button type="submit" name="edit_availability"
                                         class="btn btn-sm btn-outline-primary">
                                        Edit
                                  </button>
                                </form>

                                <form method="POST" action=""
                                      onsubmit="return confirm('Are you sure you want to delete this availability?');">
                                      <input type="hidden" name="availability_id"
                                        value="<?= e($slot['availability_id']) ?>">
                                      <button type="submit" name="delete_availability"
                                        class="btn btn-sm btn-outline-danger">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>

      </main>
    </div>

    <?php include_once TEMPLATE_PATH . "/footer.php"; ?>
  </body>
</html>