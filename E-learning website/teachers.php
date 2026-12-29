<?php
session_start();
include("dbc.php");

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$teacher = $_SESSION['username'];

// Verify teacher and get registered profile information
$checkTeacher = $pdo->prepare("
    SELECT username, full_name, profile_picture
    FROM teachers
    WHERE username = ?
");
$checkTeacher->execute([$teacher]);

$teacherInfo = $checkTeacher->fetch(PDO::FETCH_ASSOC);

if (!$teacherInfo) {
    die("Access denied. This page is for teachers only.");
}

$teacherName = $teacherInfo['full_name'] ?? $teacher;
$teacherPicture = trim($teacherInfo['profile_picture'] ?? '');

// Resolve profile picture path
$teacherPictureUrl = '';

if (!empty($teacherPicture)) {

    // First, check the exact path saved in the database
    $cleanPath = str_replace('\\', '/', $teacherPicture);
    $cleanPath = ltrim($cleanPath, '/');

    $possiblePaths = [
        $cleanPath,
        'uploads/teachers/' . basename($cleanPath),
        'uploads/teacher/' . basename($cleanPath),
        'uploads/profile_pictures/' . basename($cleanPath),
        'uploads/' . basename($cleanPath)
    ];

    foreach ($possiblePaths as $path) {

        $fullPath = __DIR__ . '/' . $path;

        if (is_file($fullPath)) {
            $teacherPictureUrl = $path;
            break;
        }
    }
}

$page = $_GET['page'] ?? 'dashboard';
$success = "";
$error = "";

// Upload folder helper
function uploadFile($inputName, $folder, $allowedExtensions) {

    if (
        !isset($_FILES[$inputName]) ||
        $_FILES[$inputName]['error'] !== UPLOAD_ERR_OK
    ) {
        throw new Exception("Please select a valid file.");
    }

    $file = $_FILES[$inputName];

    if ($file['size'] > 10 * 1024 * 1024) {
        throw new Exception("File must not exceed 10MB.");
    }

    $extension = strtolower(
        pathinfo($file['name'], PATHINFO_EXTENSION)
    );

    if (!in_array($extension, $allowedExtensions)) {
        throw new Exception("File type is not allowed.");
    }

    if (!is_dir($folder)) {
        mkdir($folder, 0777, true);
    }

    $newName = uniqid() . "." . $extension;
    $target = $folder . $newName;

    if (!move_uploaded_file($file['tmp_name'], $target)) {
        throw new Exception("File upload failed.");
    }

    return $target;
}

// Handle forms
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    try {

        // Upload course material
        if ($action === 'upload_material') {

            $courseId = (int)($_POST['course_id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');

            $check = $pdo->prepare(
                "SELECT id FROM courses WHERE id = ?"
            );
            $check->execute([$courseId]);

            if (!$check->fetch() || $title === '') {
                throw new Exception("Please select a course and enter a title.");
            }

            $filePath = uploadFile(
                'material_file',
                'uploads/course_materials/',
                ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt', 'zip']
            );

            $stmt = $pdo->prepare("
                INSERT INTO course_materials
                (teacher_username, course_id, title, description, file_path)
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $teacher,
                $courseId,
                $title,
                $description,
                $filePath
            ]);

            $success = "Course material uploaded successfully!";
            $page = 'courses';
        }

        // Upload exam
        elseif ($action === 'upload_exam') {

            $title = trim($_POST['exam_title'] ?? '');
            $description = trim($_POST['description'] ?? '');

            if ($title === '') {
                throw new Exception("Please enter exam title.");
            }

            $filePath = uploadFile(
                'exam_file',
                'uploads/exams/',
                ['pdf', 'doc', 'docx', 'txt']
            );

            $stmt = $pdo->prepare("
                INSERT INTO teacher_exams
                (teacher_username, title, description, file_path)
                VALUES (?, ?, ?, ?)
            ");

            $stmt->execute([
                $teacher,
                $title,
                $description,
                $filePath
            ]);

            $success = "Exam uploaded successfully!";
            $page = 'exams';
        }

        // Send reminder
        elseif ($action === 'send_message') {

            $student = $_POST['student_username'] ?? '';
            $subject = trim($_POST['subject'] ?? '');
            $message = trim($_POST['message'] ?? '');

            if ($subject === '' || $message === '' || $student === '') {
                throw new Exception("Please fill in all message fields.");
            }

            if ($student === 'all') {

                $studentsList = $pdo->query(
                    "SELECT username FROM students"
                )->fetchAll(PDO::FETCH_COLUMN);

                if (empty($studentsList)) {
                    throw new Exception("No students found.");
                }

                $stmt = $pdo->prepare("
                    INSERT INTO teacher_messages
                    (teacher_username, student_username, subject, message)
                    VALUES (?, ?, ?, ?)
                ");

                foreach ($studentsList as $username) {
                    $stmt->execute([
                        $teacher,
                        $username,
                        $subject,
                        $message
                    ]);
                }

            } else {

                $check = $pdo->prepare(
                    "SELECT username FROM students WHERE username = ?"
                );
                $check->execute([$student]);

                if (!$check->fetch()) {
                    throw new Exception("Student not found.");
                }

                $stmt = $pdo->prepare("
                    INSERT INTO teacher_messages
                    (teacher_username, student_username, subject, message)
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->execute([
                    $teacher,
                    $student,
                    $subject,
                    $message
                ]);
            }

            $success = "Reminder sent successfully!";
            $page = 'messages';
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Dashboard statistics
$totalCourses = (int)$pdo->query(
    "SELECT COUNT(*) FROM courses"
)->fetchColumn();

$totalStudents = (int)$pdo->query(
    "SELECT COUNT(*) FROM students"
)->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM teacher_exams
    WHERE teacher_username = ?
");
$stmt->execute([$teacher]);
$totalExams = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM teacher_messages
    WHERE teacher_username = ?
");
$stmt->execute([$teacher]);
$totalMessages = (int)$stmt->fetchColumn();

// Fetch courses
$courses = $pdo->query(
    "SELECT * FROM courses ORDER BY id DESC"
)->fetchAll(PDO::FETCH_ASSOC);

// Fetch teacher materials
$stmt = $pdo->prepare("
    SELECT cm.*, c.name AS course_name
    FROM course_materials cm
    LEFT JOIN courses c ON cm.course_id = c.id
    WHERE cm.teacher_username = ?
    ORDER BY cm.id DESC
");
$stmt->execute([$teacher]);
$materials = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch exams
$stmt = $pdo->prepare("
    SELECT * FROM teacher_exams
    WHERE teacher_username = ?
    ORDER BY id DESC
");
$stmt->execute([$teacher]);
$exams = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch students
$students = $pdo->query("
    SELECT id, full_name, email, phone_number, username
    FROM students
    ORDER BY id DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Fetch sent messages
$stmt = $pdo->prepare("
    SELECT * FROM teacher_messages
    WHERE teacher_username = ?
    ORDER BY created_at DESC
");
$stmt->execute([$teacher]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Teacher Dashboard</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    display: flex;
    min-height: 100vh;
    background: #f4f6f9;
}

/* Sidebar */

.sidebar {
    width: 250px;
    min-height: 100vh;
    background: #238b45;
    color: white;
    padding: 25px 15px;
    flex-shrink: 0;
}

/* Teacher Profile */

.profile {
    text-align: center;
    padding: 15px 5px 30px;
}

.profile-image {
    width: 105px;
    height: 105px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid white;
    margin-bottom: 15px;
    background: #e0e0e0;
}

.profile-placeholder {
    width: 105px;
    height: 105px;
    border-radius: 50%;
    background: #176b35;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 42px;
    font-weight: bold;
    margin: 0 auto 15px;
    border: 4px solid white;
}

.profile h2 {
    font-size: 19px;
    color: white;
}

.profile p {
    font-size: 13px;
    margin-top: 8px;
    color: #d8f5df;
}

.sidebar ul {
    list-style: none;
}

.sidebar li {
    margin-bottom: 10px;
}

.sidebar a {
    display: block;
    padding: 14px;
    color: white;
    text-decoration: none;
    border-radius: 7px;
    font-size: 15px;
    transition: .3s;
}

.sidebar a:hover,
.sidebar a.active {
    background: #176b35;
}

/* Main Content */

.main-content {
    flex: 1;
    min-width: 0;
    padding: 30px;
}

.header {
    margin-bottom: 25px;
}

.header h1 {
    color: #222;
    font-size: 28px;
}

.header p {
    color: #777;
    margin-top: 8px;
}

/* Statistics */

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 23px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,.05);
    border-left: 5px solid #238b45;
}

.stat-card h3 {
    font-size: 15px;
    color: #777;
    margin-bottom: 12px;
}

.stat-card h2 {
    font-size: 28px;
    color: #238b45;
}

/* Cards */

.card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,.05);
    margin-bottom: 25px;
}

.card h2 {
    color: #238b45;
    margin-bottom: 20px;
    font-size: 21px;
}

/* Forms */

label {
    display: block;
    font-weight: bold;
    color: #444;
    margin-bottom: 8px;
}

input,
select,
textarea {
    width: 100%;
    padding: 12px;
    margin-bottom: 18px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 14px;
}

textarea {
    min-height: 120px;
    resize: vertical;
}

input:focus,
select:focus,
textarea:focus {
    outline: none;
    border-color: #238b45;
}

button {
    background: #238b45;
    color: white;
    padding: 12px 22px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
}

button:hover {
    background: #176b35;
}

/* Tables */

.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 600px;
}

th, td {
    padding: 13px 10px;
    border-bottom: 1px solid #eee;
    text-align: left;
    font-size: 14px;
}

th {
    background: #238b45;
    color: white;
}

tr:nth-child(even) {
    background: #f7faf7;
}

tr:hover {
    background: #eaf5ed;
}

table a {
    color: #238b45;
    text-decoration: none;
    font-weight: bold;
}

/* Messages */

.success {
    background: #e0f4e5;
    color: #176b35;
    padding: 13px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.error {
    background: #ffe5e5;
    color: #b42318;
    padding: 13px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.empty {
    text-align: center;
    color: #777;
    padding: 20px;
}

.message-box {
    padding: 17px;
    border-bottom: 1px solid #eee;
}

.message-box h3 {
    color: #238b45;
    margin-bottom: 8px;
}

.message-box p {
    line-height: 1.6;
    margin-bottom: 8px;
}

.message-box small {
    color: #777;
}

.quick-links {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.quick-links a {
    background: #238b45;
    color: white;
    text-decoration: none;
    padding: 12px 17px;
    border-radius: 6px;
}

/* Responsive */

@media(max-width: 1000px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 600px) {

    body {
        display: block;
    }

    .sidebar {
        width: 100%;
        min-height: auto;
    }

    .main-content {
        padding: 15px;
    }

    .stats {
        grid-template-columns: 1fr;
    }
}

</style>
</head>

<body>

<!-- SIDEBAR -->

<div class="sidebar">

    <div class="profile">

        <?php if (!empty($teacherPictureUrl)): ?>

            <img
                src="<?= htmlspecialchars($teacherPictureUrl) ?>"
                alt="Teacher Profile Picture"
                class="profile-image"
            >

        <?php else: ?>

            <div class="profile-placeholder">
                <?= htmlspecialchars(strtoupper(substr($teacherName, 0, 1))) ?>
            </div>

        <?php endif; ?>

        <h2><?= htmlspecialchars($teacherName) ?></h2>

        <p>Teacher Panel</p>

    </div>

    <ul>

        <li>
            <a href="teachers.php?page=dashboard"
               class="<?= $page === 'dashboard' ? 'active' : '' ?>">
               🏠 Dashboard
            </a>
        </li>

        <li>
            <a href="teachers.php?page=courses"
               class="<?= $page === 'courses' ? 'active' : '' ?>">
               📚 My Courses
            </a>
        </li>

        <li>
            <a href="teachers.php?page=exams"
               class="<?= $page === 'exams' ? 'active' : '' ?>">
               📝 Upload Exams
            </a>
        </li>

        <li>
            <a href="teachers.php?page=students"
               class="<?= $page === 'students' ? 'active' : '' ?>">
               👨‍🎓 My Students
            </a>
        </li>

        <li>
            <a href="teachers.php?page=messages"
               class="<?= $page === 'messages' ? 'active' : '' ?>">
               🔔 Reminders
            </a>
        </li>

        <li>
            <a href="logout.php">🚪 Logout</a>
        </li>

    </ul>

</div>

<!-- MAIN CONTENT -->

<div class="main-content">

    <?php if ($success): ?>
        <div class="success">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>


    <!-- DASHBOARD -->

    <?php if ($page === 'dashboard'): ?>

        <div class="header">
            <h1>Teacher Dashboard</h1>
            <p>Welcome to your teaching workspace.</p>
        </div>

        <div class="stats">

            <div class="stat-card">
                <h3>📚 Total Courses</h3>
                <h2><?= $totalCourses ?></h2>
            </div>

            <div class="stat-card">
                <h3>👨‍🎓 Total Students</h3>
                <h2><?= $totalStudents ?></h2>
            </div>

            <div class="stat-card">
                <h3>📝 My Exams</h3>
                <h2><?= $totalExams ?></h2>
            </div>

            <div class="stat-card">
                <h3>🔔 Messages Sent</h3>
                <h2><?= $totalMessages ?></h2>
            </div>

        </div>

        <div class="card">
            <h2>Welcome to Teacher Panel</h2>

            <p>
                Manage your courses, upload learning materials,
                upload exams and communicate with your students.
            </p>
        </div>

        <div class="card">
            <h2>Quick Access</h2>

            <div class="quick-links">
                <a href="teachers.php?page=courses">📚 Manage Courses</a>
                <a href="teachers.php?page=exams">📝 Upload Exam</a>
                <a href="teachers.php?page=students">👨‍🎓 My Students</a>
                <a href="teachers.php?page=messages">🔔 Send Reminder</a>
            </div>
        </div>


    <!-- COURSES -->

    <?php elseif ($page === 'courses'): ?>

        <div class="header">
            <h1>My Courses</h1>
            <p>View courses and upload course materials.</p>
        </div>

        <div class="card">

            <h2>📚 Available Courses</h2>

            <div class="table-wrapper">
                <table>

                    <thead>
                        <tr>
                            <th>Course ID</th>
                            <th>Course Name</th>
                            <th>Description</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($courses): ?>

                        <?php foreach ($courses as $course): ?>
                            <tr>
                                <td><?= htmlspecialchars($course['id']) ?></td>
                                <td><?= htmlspecialchars($course['name']) ?></td>
                                <td><?= htmlspecialchars($course['description']) ?></td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="3" class="empty">
                                No courses available.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">

            <h2>⬆️ Upload Course Material</h2>

            <form method="POST" enctype="multipart/form-data">

                <input type="hidden" name="action" value="upload_material">

                <label>Select Course</label>

                <select name="course_id" required>
                    <option value="">Choose Course</option>

                    <?php foreach ($courses as $course): ?>
                        <option value="<?= (int)$course['id'] ?>">
                            <?= htmlspecialchars($course['name']) ?>
                        </option>
                    <?php endforeach; ?>

                </select>

                <label>Material Title</label>

                <input type="text" name="title"
                       placeholder="Enter material title" required>

                <label>Description</label>

                <textarea name="description"
                          placeholder="Enter description"></textarea>

                <label>Choose File (Maximum 10MB)</label>

                <input type="file" name="material_file"
                       accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.zip"
                       required>

                <button type="submit">Upload Material</button>

            </form>

        </div>

        <div class="card">

            <h2>My Uploaded Materials</h2>

            <div class="table-wrapper">
                <table>

                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Title</th>
                            <th>Description</th>
                            <th>File</th>
                            <th>Date</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($materials): ?>

                        <?php foreach ($materials as $material): ?>
                            <tr>
                                <td><?= htmlspecialchars($material['course_name'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($material['title']) ?></td>
                                <td><?= htmlspecialchars($material['description'] ?? '') ?></td>
                                <td>
                                    <a href="<?= htmlspecialchars($material['file_path']) ?>"
                                       target="_blank">View File</a>
                                </td>
                                <td><?= htmlspecialchars($material['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="empty">
                                No materials uploaded yet.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>
            </div>
        </div>


    <!-- EXAMS -->

    <?php elseif ($page === 'exams'): ?>

        <div class="header">
            <h1>Upload Exams</h1>
            <p>Upload exam documents for your students.</p>
        </div>

        <div class="card">

            <h2>📝 Upload New Exam</h2>

            <form method="POST" enctype="multipart/form-data">

                <input type="hidden" name="action" value="upload_exam">

                <label>Exam Title</label>

                <input type="text" name="exam_title"
                       placeholder="Enter exam title" required>

                <label>Description</label>

                <textarea name="description"
                          placeholder="Enter exam description"></textarea>

                <label>Exam File (Maximum 10MB)</label>

                <input type="file" name="exam_file"
                       accept=".pdf,.doc,.docx,.txt" required>

                <button type="submit">Upload Exam</button>

            </form>

        </div>

        <div class="card">

            <h2>My Uploaded Exams</h2>

            <div class="table-wrapper">
                <table>

                    <thead>
                        <tr>
                            <th>Exam Title</th>
                            <th>Description</th>
                            <th>File</th>
                            <th>Date</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($exams): ?>

                        <?php foreach ($exams as $exam): ?>
                            <tr>
                                <td><?= htmlspecialchars($exam['title']) ?></td>
                                <td><?= htmlspecialchars($exam['description'] ?? '') ?></td>
                                <td>
                                    <a href="<?= htmlspecialchars($exam['file_path']) ?>"
                                       target="_blank">View Exam</a>
                                </td>
                                <td><?= htmlspecialchars($exam['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" class="empty">
                                No exams uploaded yet.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>
            </div>
        </div>


    <!-- STUDENTS -->

    <?php elseif ($page === 'students'): ?>

        <div class="header">
            <h1>My Students</h1>
            <p>View registered student information.</p>
        </div>

        <div class="card">

            <h2>👨‍🎓 Students List</h2>

            <div class="table-wrapper">
                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Phone Number</th>
                            <th>Username</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($students): ?>

                        <?php foreach ($students as $student): ?>

                            <tr>
                                <td><?= htmlspecialchars($student['id']) ?></td>
                                <td><?= htmlspecialchars($student['full_name']) ?></td>
                                <td><?= htmlspecialchars($student['email']) ?></td>
                                <td><?= htmlspecialchars($student['phone_number']) ?></td>
                                <td><?= htmlspecialchars($student['username']) ?></td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="empty">
                                No students available.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>
            </div>
        </div>


    <!-- MESSAGES -->

    <?php elseif ($page === 'messages'): ?>

        <div class="header">
            <h1>Student Reminders</h1>
            <p>Send announcements and reminders to your students.</p>
        </div>

        <div class="card">

            <h2>📨 Send New Message</h2>

            <form method="POST">

                <input type="hidden" name="action" value="send_message">

                <label>Select Student</label>

                <select name="student_username" required>

                    <option value="">Choose Student</option>
                    <option value="all">All Students</option>

                    <?php foreach ($students as $student): ?>
                        <option value="<?= htmlspecialchars($student['username']) ?>">
                            <?= htmlspecialchars($student['full_name']) ?>
                            (<?= htmlspecialchars($student['username']) ?>)
                        </option>
                    <?php endforeach; ?>

                </select>

                <label>Subject</label>

                <input type="text" name="subject"
                       placeholder="Enter message subject" required>

                <label>Message</label>

                <textarea name="message"
                          placeholder="Write your reminder here..."
                          required></textarea>

                <button type="submit">📨 Send Message</button>

            </form>

        </div>

        <div class="card">

            <h2>📩 Sent Messages</h2>

            <?php if ($messages): ?>

                <?php foreach ($messages as $message): ?>

                    <div class="message-box">

                        <h3><?= htmlspecialchars($message['subject']) ?></h3>

                        <p>
                            <?= nl2br(htmlspecialchars($message['message'])) ?>
                        </p>

                        <small>
                            To: <?= htmlspecialchars($message['student_username']) ?>
                            |
                            Date: <?= htmlspecialchars($message['created_at']) ?>
                            |
                            Status:
                            <?= !empty($message['is_read']) ? 'Read' : 'Unread' ?>
                        </small>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p class="empty">You have not sent any messages yet.</p>

            <?php endif; ?>

        </div>


    <?php else: ?>

        <div class="card">
            <h2>Page not found</h2>
            <p>Please select a section from the sidebar.</p>
        </div>

    <?php endif; ?>

</div>

</body>
</html>