
<?php
session_start();
require_once "dbc.php";

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$username = $_SESSION['username'];

/* ---------------- DATABASE HELPERS ---------------- */

function tableExists($pdo, $table) {
    $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
    $stmt->execute([$table]);
    return $stmt->fetchColumn() !== false;
}

function getColumns($pdo, $table) {
    if (!tableExists($pdo, $table)) {
        return [];
    }

    $columns = [];
    foreach ($pdo->query("SHOW COLUMNS FROM `$table`") as $row) {
        $columns[] = $row['Field'];
    }
    return $columns;
}

function firstColumn($columns, $possible) {
    foreach ($possible as $column) {
        if (in_array($column, $columns, true)) {
            return $column;
        }
    }
    return null;
}

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/* ---------------- GET STUDENT ---------------- */

$stmt = $pdo->prepare("SELECT * FROM students WHERE username = ? LIMIT 1");
$stmt->execute([$username]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$studentId = $student['id'] ?? null;
$studentName = $student['full_name'] ?? $username;
$studentPicture = $student['profile_picture'] ?? '';

/* ---------------- PROFILE IMAGE ---------------- */

$picturePath = '';

if (!empty($studentPicture)) {
    $possiblePaths = [
        $studentPicture,
        "uploads/" . basename($studentPicture)
    ];

    foreach ($possiblePaths as $path) {
        if (file_exists(__DIR__ . "/" . $path)) {
            $picturePath = $path;
            break;
        }
    }
}

/* ---------------- CURRENT PAGE ---------------- */

$page = $_GET['page'] ?? 'dashboard';

$allowedPages = [
    'dashboard',
    'courses',
    'reminders',
    'exams',
    'results'
];

if (!in_array($page, $allowedPages, true)) {
    $page = 'dashboard';
}

/* ---------------- LOGOUT ---------------- */

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit;
}

/* ---------------- REMINDERS ---------------- */

$reminders = [];

if (tableExists($pdo, 'teacher_messages')) {

    $stmt = $pdo->prepare("
        SELECT *
        FROM teacher_messages
        WHERE student_username = ?
        ORDER BY created_at DESC
    ");

    $stmt->execute([$username]);
    $reminders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($page === 'reminders') {
        $update = $pdo->prepare("
            UPDATE teacher_messages
            SET is_read = 1
            WHERE student_username = ?
        ");
        $update->execute([$username]);
    }
}

$unreadReminders = 0;

foreach ($reminders as $reminder) {
    if (isset($reminder['is_read']) && $reminder['is_read'] == 0) {
        $unreadReminders++;
    }
}

/* ---------------- STUDENT COURSES ---------------- */

$courses = [];
$courseMessage = '';

$enrollmentTables = [
    'student_courses',
    'course_enrollments',
    'enrollments'
];

$enrollmentFound = false;

foreach ($enrollmentTables as $enrollmentTable) {

    if (!tableExists($pdo, $enrollmentTable)) {
        continue;
    }

    $columns = getColumns($pdo, $enrollmentTable);

    $studentUsernameColumn = firstColumn($columns, [
        'student_username',
        'username'
    ]);

    $studentIdColumn = firstColumn($columns, [
        'student_id'
    ]);

    $courseIdColumn = firstColumn($columns, [
        'course_id'
    ]);

    if (!$courseIdColumn) {
        continue;
    }

    if ($studentUsernameColumn) {

        $sql = "
            SELECT c.*
            FROM courses c
            INNER JOIN `$enrollmentTable` sc
            ON c.id = sc.`$courseIdColumn`
            WHERE sc.`$studentUsernameColumn` = ?
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$username]);

        $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $enrollmentFound = true;
        break;

    } elseif ($studentIdColumn && $studentId !== null) {

        $sql = "
            SELECT c.*
            FROM courses c
            INNER JOIN `$enrollmentTable` sc
            ON c.id = sc.`$courseIdColumn`
            WHERE sc.`$studentIdColumn` = ?
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$studentId]);

        $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $enrollmentFound = true;
        break;
    }
}

/*
 If no enrollment table is available, show the courses table.
 This is a fallback until student-course enrollment is configured.
*/

if (!$enrollmentFound && tableExists($pdo, 'courses')) {
    $stmt = $pdo->query("SELECT * FROM courses ORDER BY id DESC");
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $courseMessage = "Showing available courses. Student enrollment information was not found.";
}

/* ---------------- COURSE MATERIALS ---------------- */

$materials = [];

if (tableExists($pdo, 'course_materials')) {

    if (!empty($courses)) {

        $courseIds = array_column($courses, 'id');
        $courseIds = array_filter($courseIds, 'is_numeric');

        if (!empty($courseIds)) {
            $placeholders = implode(',', array_fill(0, count($courseIds), '?'));

            $stmt = $pdo->prepare("
                SELECT cm.*, c.name AS course_name
                FROM course_materials cm
                LEFT JOIN courses c ON cm.course_id = c.id
                WHERE cm.course_id IN ($placeholders)
                ORDER BY cm.created_at DESC
            ");

            $stmt->execute(array_values($courseIds));
            $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
}

/* ---------------- EXAMINATIONS ---------------- */

$exams = [];

if (tableExists($pdo, 'teacher_exams')) {
    $stmt = $pdo->query("
        SELECT *
        FROM teacher_exams
        ORDER BY created_at DESC
    ");

    $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/* ---------------- RESULTS ---------------- */

$results = [];
$resultTableUsed = '';

$resultTables = [
    'exam_results',
    'student_results',
    'results'
];

foreach ($resultTables as $resultTable) {

    if (!tableExists($pdo, $resultTable)) {
        continue;
    }

    $columns = getColumns($pdo, $resultTable);

    $studentUsernameColumn = firstColumn($columns, [
        'student_username',
        'username'
    ]);

    $studentIdColumn = firstColumn($columns, [
        'student_id'
    ]);

    if ($studentUsernameColumn) {

        $stmt = $pdo->prepare("
            SELECT *
            FROM `$resultTable`
            WHERE `$studentUsernameColumn` = ?
            ORDER BY id DESC
        ");

        $stmt->execute([$username]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $resultTableUsed = $resultTable;
        break;

    } elseif ($studentIdColumn && $studentId !== null) {

        $stmt = $pdo->prepare("
            SELECT *
            FROM `$resultTable`
            WHERE `$studentIdColumn` = ?
            ORDER BY id DESC
        ");

        $stmt->execute([$studentId]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $resultTableUsed = $resultTable;
        break;
    }
}

/* ---------------- DASHBOARD COUNTS ---------------- */

$totalCourses = count($courses);
$totalExams = count($exams);
$totalResults = count($results);
$totalReminders = count($reminders);

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Student Dashboard</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f4f7f5;
    color: #333;
}

.sidebar {
    width: 250px;
    height: 100vh;
    background: #176b35;
    color: white;
    position: fixed;
    left: 0;
    top: 0;
    padding: 25px 15px;
    overflow-y: auto;
}

.logo {
    text-align: center;
    font-size: 22px;
    font-weight: bold;
    margin-bottom: 35px;
}

.logo i {
    margin-right: 8px;
    color: #b7f0c6;
}

.profile {
    text-align: center;
    margin-bottom: 30px;
}

.profile img,
.profile-placeholder {
    width: 75px;
    height: 75px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid white;
}

.profile-placeholder {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    background: #ffffff;
    color: #176b35;
    font-size: 28px;
    font-weight: bold;
}

.profile h3 {
    margin-top: 10px;
    font-size: 15px;
}

.profile p {
    font-size: 12px;
    color: #d5eadb;
    margin-top: 5px;
}

.menu a {
    display: flex;
    align-items: center;
    gap: 12px;
    color: white;
    text-decoration: none;
    padding: 14px 15px;
    border-radius: 7px;
    margin-bottom: 7px;
    font-size: 14px;
    transition: 0.3s;
}

.menu a:hover,
.menu a.active {
    background: #ffffff;
    color: #176b35;
}

.menu a i {
    width: 20px;
}

.menu .logout {
    margin-top: 25px;
    background: #b52d2d;
}

.menu .logout:hover {
    background: #ffffff;
    color: #b52d2d;
}

.main {
    margin-left: 250px;
    padding: 30px;
    min-height: 100vh;
}

.topbar {
    background: white;
    padding: 18px 22px;
    border-radius: 10px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
}

.topbar h2 {
    color: #176b35;
    font-size: 22px;
}

.topbar .welcome {
    font-size: 14px;
    color: #666;
}

.welcome strong {
    color: #176b35;
}

.page-title {
    margin-bottom: 20px;
}

.page-title h2 {
    color: #176b35;
    margin-bottom: 7px;
}

.page-title p {
    color: #777;
    font-size: 14px;
}

.cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    border-radius: 10px;
    padding: 22px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.stat-card h3 {
    font-size: 27px;
    color: #176b35;
    margin-bottom: 7px;
}

.stat-card p {
    color: #777;
    font-size: 13px;
}

.stat-card .stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 10px;
    background: #e8f5ec;
    color: #176b35;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 21px;
}

.section {
    background: white;
    padding: 23px;
    border-radius: 10px;
    margin-bottom: 22px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
}

.section h3 {
    color: #176b35;
    margin-bottom: 18px;
}

.course-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
}

.course-card {
    border: 1px solid #e6eee8;
    border-radius: 9px;
    padding: 20px;
    transition: 0.3s;
}

.course-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.07);
}

.course-card .course-icon {
    width: 45px;
    height: 45px;
    border-radius: 9px;
    background: #e8f5ec;
    color: #176b35;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    margin-bottom: 15px;
}

.course-card h4 {
    color: #176b35;
    margin-bottom: 9px;
}

.course-card p {
    font-size: 13px;
    color: #777;
    line-height: 1.6;
}

.table-container {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 600px;
}

th, td {
    padding: 14px 12px;
    text-align: left;
    border-bottom: 1px solid #eee;
    font-size: 13px;
}

th {
    background: #eaf5ed;
    color: #176b35;
    font-weight: bold;
}

tr:hover td {
    background: #fafdfb;
}

.btn {
    display: inline-block;
    background: #238b45;
    color: white;
    padding: 9px 14px;
    border-radius: 5px;
    text-decoration: none;
    font-size: 12px;
}

.btn:hover {
    background: #176b35;
}

.reminder {
    border: 1px solid #e5eee7;
    border-left: 4px solid #238b45;
    padding: 17px;
    border-radius: 7px;
    margin-bottom: 13px;
}

.reminder h4 {
    color: #176b35;
    margin-bottom: 8px;
}

.reminder p {
    color: #555;
    font-size: 14px;
    line-height: 1.6;
}

.reminder small {
    display: block;
    margin-top: 10px;
    color: #888;
}

.badge {
    display: inline-block;
    background: #e8f5ec;
    color: #176b35;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 11px;
}

.empty {
    text-align: center;
    padding: 35px 15px;
    color: #888;
}

.empty i {
    font-size: 35px;
    color: #a8cbb1;
    margin-bottom: 12px;
}

.notice {
    background: #fff7df;
    color: #80651a;
    padding: 12px 15px;
    border-radius: 6px;
    margin-bottom: 18px;
    font-size: 13px;
}

@media(max-width: 1100px) {
    .cards {
        grid-template-columns: repeat(2, 1fr);
    }

    .course-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 750px) {
    .sidebar {
        width: 70px;
        padding: 20px 8px;
    }

    .logo {
        font-size: 0;
    }

    .logo i {
        font-size: 24px;
        margin: 0;
    }

    .profile h3,
    .profile p,
    .menu a span {
        display: none;
    }

    .profile img,
    .profile-placeholder {
        width: 45px;
        height: 45px;
    }

    .menu a {
        justify-content: center;
        padding: 15px 5px;
    }

    .menu a i {
        font-size: 17px;
    }

    .main {
        margin-left: 70px;
        padding: 15px;
    }

    .cards {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .course-grid {
        grid-template-columns: 1fr;
    }

    .topbar {
        align-items: flex-start;
        flex-direction: column;
        gap: 8px;
    }
}

@media(max-width: 450px) {
    .cards {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>

<!-- SIDEBAR -->

<div class="sidebar">

    <div class="logo">
        <i class="fas fa-graduation-cap"></i>
        Student Panel
    </div>

    <div class="profile">

        <?php if ($picturePath): ?>
            <img src="<?php echo e($picturePath); ?>" alt="Student Profile">
        <?php else: ?>
            <div class="profile-placeholder">
                <?php echo strtoupper(substr($studentName, 0, 1)); ?>
            </div>
        <?php endif; ?>

        <h3><?php echo e($studentName); ?></h3>
        <p>Student</p>

    </div>

    <div class="menu">

        <a href="students.php?page=dashboard"
           class="<?php echo $page === 'dashboard' ? 'active' : ''; ?>">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
        </a>

        <a href="students.php?page=courses"
           class="<?php echo $page === 'courses' ? 'active' : ''; ?>">
            <i class="fas fa-book"></i>
            <span>My Courses</span>
        </a>

        <a href="students.php?page=reminders"
           class="<?php echo $page === 'reminders' ? 'active' : ''; ?>">
            <i class="fas fa-bell"></i>
            <span>Reminders
                <?php if ($unreadReminders > 0): ?>
                    (<?php echo $unreadReminders; ?>)
                <?php endif; ?>
            </span>
        </a>

        <a href="students.php?page=exams"
           class="<?php echo $page === 'exams' ? 'active' : ''; ?>">
            <i class="fas fa-file-alt"></i>
            <span>Examinations</span>
        </a>

        <a href="students.php?page=results"
           class="<?php echo $page === 'results' ? 'active' : ''; ?>">
            <i class="fas fa-chart-bar"></i>
            <span>My Results</span>
        </a>

        <a href="students.php?logout=1" class="logout">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>

    </div>
</div>

<!-- MAIN CONTENT -->

<div class="main">

    <div class="topbar">
        <h2>
            <?php
            $titles = [
                'dashboard' => 'Student Dashboard',
                'courses' => 'My Courses',
                'reminders' => 'My Reminders',
                'exams' => 'Examinations',
                'results' => 'My Results'
            ];

            echo e($titles[$page]);
            ?>
        </h2>

        <div class="welcome">
            Welcome, <strong><?php echo e($studentName); ?></strong>
        </div>
    </div>

    <!-- DASHBOARD -->

    <?php if ($page === 'dashboard'): ?>

        <div class="page-title">
            <h2>Welcome Back, <?php echo e($studentName); ?>!</h2>
            <p>Welcome to your E-Learning student dashboard.</p>
        </div>

        <div class="cards">

            <div class="stat-card">
                <div>
                    <h3><?php echo $totalCourses; ?></h3>
                    <p>My Courses</p>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-book"></i>
                </div>
            </div>

            <div class="stat-card">
                <div>
                    <h3><?php echo $totalReminders; ?></h3>
                    <p>Reminders</p>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-bell"></i>
                </div>
            </div>

            <div class="stat-card">
                <div>
                    <h3><?php echo $totalExams; ?></h3>
                    <p>Examinations</p>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-file-alt"></i>
                </div>
            </div>

            <div class="stat-card">
                <div>
                    <h3><?php echo $totalResults; ?></h3>
                    <p>My Results</p>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
            </div>

        </div>

        <div class="section">
            <h3><i class="fas fa-book-open"></i> My Courses</h3>

            <?php if ($courseMessage): ?>
                <div class="notice"><?php echo e($courseMessage); ?></div>
            <?php endif; ?>

            <?php if (!empty($courses)): ?>

                <div class="course-grid">

                    <?php foreach (array_slice($courses, 0, 3) as $course): ?>

                        <div class="course-card">
                            <div class="course-icon">
                                <i class="fas fa-book"></i>
                            </div>

                            <h4><?php echo e($course['name'] ?? 'Course'); ?></h4>

                            <p>
                                <?php echo e($course['description'] ?? 'No description available.'); ?>
                            </p>
                        </div>

                    <?php endforeach; ?>

                </div>

                <br>
                <a href="students.php?page=courses" class="btn">
                    View All Courses
                </a>

            <?php else: ?>

                <div class="empty">
                    <i class="fas fa-book-open"></i>
                    <p>No courses available yet.</p>
                </div>

            <?php endif; ?>
        </div>

        <div class="section">
            <h3><i class="fas fa-bell"></i> Recent Reminders</h3>

            <?php if (!empty($reminders)): ?>

                <?php foreach (array_slice($reminders, 0, 3) as $reminder): ?>

                    <div class="reminder">
                        <h4><?php echo e($reminder['subject']); ?></h4>
                        <p><?php echo nl2br(e($reminder['message'])); ?></p>
                        <small>
                            <i class="far fa-clock"></i>
                            <?php echo e($reminder['created_at']); ?>
                        </small>
                    </div>

                <?php endforeach; ?>

                <a href="students.php?page=reminders" class="btn">
                    View All Reminders
                </a>

            <?php else: ?>

                <div class="empty">
                    <i class="fas fa-bell-slash"></i>
                    <p>You don't have any reminders yet.</p>
                </div>

            <?php endif; ?>
        </div>

    <!-- MY COURSES -->

    <?php elseif ($page === 'courses'): ?>

        <div class="page-title">
            <h2>My Courses</h2>
            <p>View your courses and learning materials.</p>
        </div>

        <?php if ($courseMessage): ?>
            <div class="notice"><?php echo e($courseMessage); ?></div>
        <?php endif; ?>

        <div class="section">

            <?php if (!empty($courses)): ?>

                <div class="course-grid">

                    <?php foreach ($courses as $course): ?>

                        <div class="course-card">

                            <div class="course-icon">
                                <i class="fas fa-book"></i>
                            </div>

                            <h4><?php echo e($course['name'] ?? 'Course'); ?></h4>

                            <p>
                                <?php echo e($course['description'] ?? 'No description available.'); ?>
                            </p>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="empty">
                    <i class="fas fa-book-open"></i>
                    <p>You have no courses available.</p>
                </div>

            <?php endif; ?>

        </div>

        <div class="section">
            <h3><i class="fas fa-folder-open"></i> Course Materials</h3>

            <?php if (!empty($materials)): ?>

                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Course</th>
                                <th>Material Title</th>
                                <th>Description</th>
                                <th>File</th>
                                <th>Date</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($materials as $material): ?>

                                <tr>
                                    <td><?php echo e($material['course_name'] ?? 'Course'); ?></td>
                                    <td><?php echo e($material['title'] ?? ''); ?></td>
                                    <td><?php echo e($material['description'] ?? ''); ?></td>
                                    <td>
                                        <?php if (!empty($material['file_path'])): ?>
                                            <a class="btn"
                                               href="<?php echo e($material['file_path']); ?>"
                                               target="_blank">
                                                <i class="fas fa-download"></i> Open
                                            </a>
                                        <?php else: ?>
                                            Not available
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo e($material['created_at'] ?? ''); ?></td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>
                    </table>
                </div>

            <?php else: ?>

                <div class="empty">
                    <i class="fas fa-folder-open"></i>
                    <p>No course materials available.</p>
                </div>

            <?php endif; ?>

        </div>

    <!-- REMINDERS -->

    <?php elseif ($page === 'reminders'): ?>

        <div class="page-title">
            <h2>My Reminders</h2>
            <p>Messages and reminders sent by your teachers.</p>
        </div>

        <div class="section">

            <?php if (!empty($reminders)): ?>

                <?php foreach ($reminders as $reminder): ?>

                    <div class="reminder">

                        <h4>
                            <?php echo e($reminder['subject']); ?>

                            <?php if (isset($reminder['is_read']) && $reminder['is_read'] == 0): ?>
                                <span class="badge">New</span>
                            <?php endif; ?>
                        </h4>

                        <p><?php echo nl2br(e($reminder['message'])); ?></p>

                        <small>
                            <i class="far fa-clock"></i>
                            <?php echo e($reminder['created_at']); ?>
                        </small>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty">
                    <i class="fas fa-bell-slash"></i>
                    <p>No reminders have been sent to you yet.</p>
                </div>

            <?php endif; ?>

        </div>

    <!-- EXAMINATIONS -->

    <?php elseif ($page === 'exams'): ?>

        <div class="page-title">
            <h2>Examinations</h2>
            <p>View examinations uploaded by your teachers.</p>
        </div>

        <div class="section">

            <?php if (!empty($exams)): ?>

                <div class="table-container">
                    <table>

                        <thead>
                            <tr>
                                <th>Exam Title</th>
                                <th>Description</th>
                                <th>Date Uploaded</th>
                                <th>Exam File</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($exams as $exam): ?>

                                <tr>
                                    <td><?php echo e($exam['title'] ?? ''); ?></td>

                                    <td><?php echo e($exam['description'] ?? ''); ?></td>

                                    <td><?php echo e($exam['created_at'] ?? ''); ?></td>

                                    <td>
                                        <?php if (!empty($exam['file_path'])): ?>

                                            <a href="<?php echo e($exam['file_path']); ?>"
                                               target="_blank"
                                               class="btn">
                                                <i class="fas fa-download"></i>
                                                View Exam
                                            </a>

                                        <?php else: ?>
                                            No file
                                        <?php endif; ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>
                </div>

            <?php else: ?>

                <div class="empty">
                    <i class="fas fa-file-circle-xmark"></i>
                    <p>No examinations available yet.</p>
                </div>

            <?php endif; ?>

        </div>

    <!-- RESULTS -->

    <?php elseif ($page === 'results'): ?>

        <div class="page-title">
            <h2>My Results</h2>
            <p>View your examination results and marks.</p>
        </div>

        <div class="section">

            <?php if (!empty($results)): ?>

                <div class="table-container">
                    <table>

                        <thead>
                            <tr>
                                <?php
                                $resultColumns = getColumns($pdo, $resultTableUsed);

                                $displayColumns = array_values(array_filter(
                                    $resultColumns,
                                    function($column) {
                                        return !in_array($column, [
                                            'id',
                                            'student_id',
                                            'student_username',
                                            'username'
                                        ], true);
                                    }
                                ));
                                ?>

                                <?php foreach ($displayColumns as $column): ?>
                                    <th><?php echo e(ucwords(str_replace('_', ' ', $column))); ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($results as $result): ?>

                                <tr>

                                    <?php foreach ($displayColumns as $column): ?>

                                        <td><?php echo e($result[$column] ?? ''); ?></td>

                                    <?php endforeach; ?>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>
                </div>

            <?php else: ?>

                <div class="empty">
                    <i class="fas fa-chart-column"></i>
                    <p>Your examination results are not available yet.</p>
                </div>

            <?php endif; ?>

        </div>

    <?php endif; ?>

</div>

</body>
</html>
