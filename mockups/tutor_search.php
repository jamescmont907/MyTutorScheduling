
<?php
/**
 * Find Tutors Page
 *
 * @author Sophie Miranda
 * @copyright 2026
 * @version 1.0
 */

/* Quick Paths */
include_once(realpath(dirname(__FILE__, 2) . '/php/path.php'));
/* Start The Session */
session_start();
/* Must be logged in to view tutors */
if (empty($_SESSION['user_id'])) {
    header("location: " . BASE_URL . "/index.php");
    exit();
}
include_once(ROOT_SRC_PATH . '/config.php');
$stmt = $db_connection->prepare(
    "SELECT DISTINCT u.user_id, c.first_name, c.last_name,
            course.course_code, course.course_name
     FROM Users u
     JOIN Contacts c ON c.contact_id = u.contact_id
     LEFT JOIN Tutor_Courses tc ON tc.user_id = u.user_id
     LEFT JOIN Courses course ON course.course_id = tc.course_id
     WHERE u.role_id = 3
     ORDER BY c.last_name, c.first_name, course.course_code, course.course_name"
);
$stmt->execute();
$tutors = [];
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
    $tutor_id = (int) $row['user_id'];
    if (!isset($tutors[$tutor_id])) {
        $tutors[$tutor_id] = [
            'user_id' => $tutor_id,
            'first_name' => $row['first_name'],
            'last_name' => $row['last_name'],
            'courses' => [],
        ];
    }

    if ($row['course_code'] !== null && $row['course_name'] !== null) {
        $tutors[$tutor_id]['courses'][] = [
            'course_code' => $row['course_code'],
            'course_name' => $row['course_name'],
        ];
    }
}
$stmt->close();
$tutors = array_values($tutors);
/* Safely print values into HTML */
function e($value) {return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
/* Search settings */
$search_type = $_GET['search_type'] ?? 'class';
$search = trim($_GET['search'] ?? '');
if (!in_array($search_type, ['class', 'tutor'], true)) {
    $search_type = 'class';
}
/* Filter tutors based on search */
$filtered_tutors = [];
foreach ($tutors as $tutor) {
    $matches = false;
    if ($search === '') {$matches = true;}
     elseif ($search_type === 'tutor') {
        $full_name = $tutor['first_name'] . ' ' . $tutor['last_name'];
        if (stripos($full_name, $search) !== false) 
          {$matches = true;}
    } else {
        foreach ($tutor['courses'] as $course) {
            if (
                stripos($course['course_code'], $search) !== false ||
                stripos($course['course_name'], $search) !== false)
                {$matches = true;
                break;}
        }
    }
    if ($matches) 
      {$filtered_tutors[] = $tutor;}
}
?>
<!doctype html>
<html lang="en">
<head>
    <?php include_once TEMPLATE_PATH . "/head.php"; ?>
</head>
<body class="h-100">
    <?php include_once TEMPLATE_PATH . "/header.php"; ?>
    <?php $active_page = 'search'; ?>
    <div class="d-flex min-vh-100 m-0" style="margin-top: 56px;">
        <?php include_once TEMPLATE_PATH . "/sidebar.php"; ?>
        <main id="main-content" tabindex="-1" role="main"
              class="flex-grow-1 p-4">
            <h1>Find Tutors</h1>
            <p>Find tutors by course or by name.</p>
            <!-- Tutor Search -->
            <form method="GET" action="">
                <div class="row g-2 mb-4">
                    <div class="col-12 col-md-3">
                        <select name="search_type" class="form-select">
                            <option value="class"
                                <?= $search_type === 'class' ? 'selected' : '' ?>>
                                Search by Class
                            </option>
                            <option value="tutor"
                                <?= $search_type === 'tutor' ? 'selected' : '' ?>>
                                Search by Tutor
                            </option>
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            placeholder="<?= $search_type === 'tutor'
                                ? 'Enter tutor name...'
                                : 'Enter course code or name...' ?>"
                            value="<?= e($search) ?>">
                    </div>
                    <div class="col-6 col-md-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search"></i> Search
                        </button>
                    </div>
                    <div class="col-6 col-md-1">
                        <a href="<?= e($_SERVER['PHP_SELF']) ?>"
                           class="btn btn-outline-secondary w-100">
                            Clear
                        </a>
                    </div>
                </div>
            </form>
            <!-- Search Results -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="mb-0">Available Tutors</h4>
                <span class="text-body-secondary">
                    <?= count($filtered_tutors) ?>
                    <?= count($filtered_tutors) === 1 ? 'tutor' : 'tutors' ?> found
                </span>
            </div>
            <?php if (empty($filtered_tutors)): ?>
                <div class="alert alert-info">
                    No tutors found. Try another name or course.
                </div>
            <?php else: ?>
                <!-- Tutor Cards -->
                <div class="row g-4">
                    <?php foreach ($filtered_tutors as $tutor): ?>
                        <div class="col-12 col-md-6 col-lg-4">
                            <div class="card h-100 shadow-sm">
                                <div class="card-body d-flex flex-column">
                                    <!-- Tutor Name -->
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="rounded-circle bg-primary text-white
                                                    d-flex align-items-center
                                                    justify-content-center me-3"
                                             style="width: 50px; height: 50px;
                                                    font-size: 1.2rem;">

                                            <?= e(
                                                strtoupper(
                                                    substr($tutor['first_name'], 0, 1) .
                                                    substr($tutor['last_name'], 0, 1)
                                                )
                                            ) ?>
                                        </div>
                                        <div>
                                            <h5 class="card-title mb-1">
                                                <?= e(
                                                    $tutor['first_name'] . ' ' .
                                                    $tutor['last_name']
                                                ) ?>
                                            </h5>
                                            <small class="text-body-secondary">
                                                Tutor
                                            </small>
                                        </div>
                                    </div>
                                    <hr>
                                    <!-- Courses -->
                                    <h6 class="mb-3">Courses Offered</h6>
                                    <ul class="list-unstyled mb-4">
                                        <?php if (empty($tutor['courses'])): ?>
                                            <li class="text-body-secondary">No courses listed.</li>
                                        <?php else: ?>
                                            <?php foreach ($tutor['courses'] as $course): ?>
                                                <li class="mb-2">
                                                    <span class="badge text-bg-primary me-1">
                                                        <?= e($course['course_code']) ?>
                                                    </span>
                                                    <?= e($course['course_name']) ?>
                                                </li>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </ul>
                                    <!-- Tutor Button -->
                                    <div class="mt-auto">
                                        <a href="<?= BASE_URL ?>/mockups/dashboard.php"class="btn btn-outline-primary w-100">Schedule Tutor</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
    <?php include_once TEMPLATE_PATH . "/footer.php"; ?>
</body>
</html>