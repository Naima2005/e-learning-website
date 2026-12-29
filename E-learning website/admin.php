
<?php
session_start();
include("dbc.php");

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$activeSection = $_GET['section'] ?? 'dashboard';
$error = "";

// ===============================
// HANDLE FORMS
// ===============================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    // ADD COURSE
    if ($action === 'add_course') {

        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($name !== '') {
            $stmt = $pdo->prepare(
                "INSERT INTO courses (name, description) VALUES (?, ?)"
            );
            $stmt->execute([$name, $description]);

            header("Location: admin.php?section=courses&success=course");
            exit;
        } else {
            $error = "Please enter course name.";
            $activeSection = "courses";
        }
    }

    // EDIT COURSE
    elseif ($action === 'edit_course') {

        $id = $_POST['id'] ?? '';
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($id !== '' && $name !== '') {
            $stmt = $pdo->prepare(
                "UPDATE courses SET name = ?, description = ? WHERE id = ?"
            );
            $stmt->execute([$name, $description, $id]);

            header("Location: admin.php?section=courses&success=course_updated");
            exit;
        } else {
            $error = "Please enter course name.";
            $activeSection = "courses";
        }
    }

    // DELETE COURSE
    elseif ($action === 'delete_course') {

        $id = $_POST['id'] ?? '';

        if ($id !== '') {
            $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
            $stmt->execute([$id]);
        }

        header("Location: admin.php?section=courses&success=course_deleted");
        exit;
    }

    // ADD TEACHER
    elseif ($action === 'add_teacher') {

        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone_number = trim($_POST['phone_number'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        $profile_picture = '';

        if ($full_name && $email && $phone_number && $username && $password) {

            if (
                isset($_FILES['profile_picture']) &&
                $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK
            ) {
                if (!is_dir('uploads')) {
                    mkdir('uploads', 0777, true);
                }

                $fileName = time() . '_' .
                    basename($_FILES['profile_picture']['name']);

                if (move_uploaded_file(
                    $_FILES['profile_picture']['tmp_name'],
                    'uploads/' . $fileName
                )) {
                    $profile_picture = $fileName;
                }
            }

            $stmt = $pdo->prepare(
                "INSERT INTO teachers
                (full_name, email, phone_number, username, password, profile_picture)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $full_name,
                $email,
                $phone_number,
                $username,
                $password,
                $profile_picture
            ]);

            header("Location: admin.php?section=teachers&success=teacher");
            exit;

        } else {
            $error = "Please fill in all required teacher fields.";
            $activeSection = "teachers";
        }
    }

    // EDIT TEACHER
    elseif ($action === 'edit_teacher') {

        $old_username = trim($_POST['old_username'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone_number = trim($_POST['phone_number'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if ($old_username && $full_name && $email && $phone_number && $username) {

            if (
                isset($_FILES['profile_picture']) &&
                $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK
            ) {
                if (!is_dir('uploads')) {
                    mkdir('uploads', 0777, true);
                }

                $fileName = time() . '_' .
                    basename($_FILES['profile_picture']['name']);

                if (move_uploaded_file(
                    $_FILES['profile_picture']['tmp_name'],
                    'uploads/' . $fileName
                )) {
                    $stmt = $pdo->prepare(
                        "UPDATE teachers
                         SET full_name=?, email=?, phone_number=?,
                             username=?, profile_picture=?
                         WHERE username=?"
                    );

                    $stmt->execute([
                        $full_name,
                        $email,
                        $phone_number,
                        $username,
                        $fileName,
                        $old_username
                    ]);
                }
            } else {
                $stmt = $pdo->prepare(
                    "UPDATE teachers
                     SET full_name=?, email=?, phone_number=?, username=?
                     WHERE username=?"
                );

                $stmt->execute([
                    $full_name,
                    $email,
                    $phone_number,
                    $username,
                    $old_username
                ]);
            }

            // Update password only when a new password is entered
            if ($password !== '') {
                $stmt = $pdo->prepare(
                    "UPDATE teachers SET password=? WHERE username=?"
                );
                $stmt->execute([$password, $username]);
            }

            header("Location: admin.php?section=teachers&success=teacher_updated");
            exit;

        } else {
            $error = "Please fill in all required teacher fields.";
            $activeSection = "teachers";
        }
    }

    // DELETE TEACHER
    elseif ($action === 'delete_teacher') {

        $username = $_POST['username'] ?? '';

        if ($username !== '') {
            $stmt = $pdo->prepare(
                "DELETE FROM teachers WHERE username = ?"
            );
            $stmt->execute([$username]);
        }

        header("Location: admin.php?section=teachers&success=teacher_deleted");
        exit;
    }

    // ADD STUDENT
    elseif ($action === 'add_student') {

        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone_number = trim($_POST['phone_number'] ?? '');

        $profile_picture = '';

        if ($full_name && $email && $phone_number) {

            if (
                isset($_FILES['profile_picture']) &&
                $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK
            ) {
                if (!is_dir('uploads')) {
                    mkdir('uploads', 0777, true);
                }

                $fileName = time() . '_' .
                    basename($_FILES['profile_picture']['name']);

                $targetFile = 'uploads/' . $fileName;

                if (move_uploaded_file(
                    $_FILES['profile_picture']['tmp_name'],
                    $targetFile
                )) {
                    $profile_picture = $targetFile;
                }
            }

            $stmt = $pdo->prepare(
                "INSERT INTO students
                (full_name, email, phone_number, profile_picture)
                VALUES (?, ?, ?, ?)"
            );

            $stmt->execute([
                $full_name,
                $email,
                $phone_number,
                $profile_picture
            ]);

            header("Location: admin.php?section=students&success=student");
            exit;

        } else {
            $error = "Please fill in all required student fields.";
            $activeSection = "students";
        }
    }

    // EDIT STUDENT
    elseif ($action === 'edit_student') {

        $id = $_POST['id'] ?? '';
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone_number = trim($_POST['phone_number'] ?? '');

        if ($id !== '' && $full_name && $email && $phone_number) {

            if (
                isset($_FILES['profile_picture']) &&
                $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK
            ) {
                if (!is_dir('uploads')) {
                    mkdir('uploads', 0777, true);
                }

                $fileName = time() . '_' .
                    basename($_FILES['profile_picture']['name']);

                $targetFile = 'uploads/' . $fileName;

                if (move_uploaded_file(
                    $_FILES['profile_picture']['tmp_name'],
                    $targetFile
                )) {
                    $stmt = $pdo->prepare(
                        "UPDATE students
                         SET full_name=?, email=?, phone_number=?, profile_picture=?
                         WHERE id=?"
                    );

                    $stmt->execute([
                        $full_name,
                        $email,
                        $phone_number,
                        $targetFile,
                        $id
                    ]);
                }
            } else {
                $stmt = $pdo->prepare(
                    "UPDATE students
                     SET full_name=?, email=?, phone_number=?
                     WHERE id=?"
                );

                $stmt->execute([
                    $full_name,
                    $email,
                    $phone_number,
                    $id
                ]);
            }

            header("Location: admin.php?section=students&success=student_updated");
            exit;

        } else {
            $error = "Please fill in all required student fields.";
            $activeSection = "students";
        }
    }

    // DELETE STUDENT
    elseif ($action === 'delete_student') {

        $id = $_POST['id'] ?? '';

        if ($id !== '') {
            $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
            $stmt->execute([$id]);
        }

        header("Location: admin.php?section=students&success=student_deleted");
        exit;
    }

    // ADD EXAM
    elseif ($action === 'add_exam') {

        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($name !== '') {
            $stmt = $pdo->prepare(
                "INSERT INTO exam_types (name, description) VALUES (?, ?)"
            );
            $stmt->execute([$name, $description]);

            header("Location: admin.php?section=exams&success=exam");
            exit;
        } else {
            $error = "Please enter exam name.";
            $activeSection = "exams";
        }
    }
}

// ===============================
// FETCH DATA
// ===============================

$courses = $pdo->query(
    "SELECT id, name, description FROM courses ORDER BY id DESC"
)->fetchAll(PDO::FETCH_ASSOC);

$teachers = $pdo->query(
    "SELECT * FROM teachers"
)->fetchAll(PDO::FETCH_ASSOC);

$students = $pdo->query(
    "SELECT * FROM students"
)->fetchAll(PDO::FETCH_ASSOC);

$exams = $pdo->query(
    "SELECT * FROM exam_types ORDER BY id DESC"
)->fetchAll(PDO::FETCH_ASSOC);

$totalCourses = count($courses);
$totalTeachers = count($teachers);
$totalStudents = count($students);
$totalExams = count($exams);

// Get records for editing
$editCourse = null;
$editStudent = null;
$editTeacher = null;

if (isset($_GET['edit_course'])) {
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->execute([$_GET['edit_course']]);
    $editCourse = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (isset($_GET['edit_student'])) {
    $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
    $stmt->execute([$_GET['edit_student']]);
    $editStudent = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (isset($_GET['edit_teacher'])) {
    $stmt = $pdo->prepare(
        "SELECT * FROM teachers WHERE username = ?"
    );
    $stmt->execute([$_GET['edit_teacher']]);
    $editTeacher = $stmt->fetch(PDO::FETCH_ASSOC);
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>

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

.sidebar {
    width: 250px;
    min-height: 100vh;
    background: #238b45;
    color: white;
    padding: 25px 15px;
    flex-shrink: 0;
}

.profile {
    text-align: center;
    padding: 15px 5px 30px;
}

.profile h2 {
    font-size: 19px;
}

.profile p {
    font-size: 12px;
    margin-top: 8px;
    color: #d8f5df;
}

.sidebar ul {
    list-style: none;
}

.sidebar ul li {
    margin-bottom: 10px;
}

.sidebar ul li button {
    width: 100%;
    display: block;
    text-align: left;
    color: white;
    padding: 14px;
    border: none;
    border-radius: 7px;
    font-size: 16px;
    cursor: pointer;
    background: transparent;
    transition: 0.3s;
}

.sidebar ul li button:hover,
.sidebar ul li button.active {
    background: #176b35;
}

.main-content {
    flex: 1;
    padding: 30px;
    min-width: 0;
}

.header {
    margin-bottom: 30px;
}

.header h1 {
    font-size: 28px;
    color: #222;
}

.header p {
    color: #777;
    margin-top: 8px;
}

.section {
    display: none;
}

.section.active {
    display: block;
}

.dashboard-topbar {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 15px;
    margin-bottom: 22px;
}

.dashboard-topbar .header {
    margin-bottom: 0;
}

.admin-badge {
    background: #e3f5e8;
    color: #238b45;
    padding: 7px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    white-space: nowrap;
    margin-top: 5px;
}

.stats-container {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 22px;
}

.stat-card {
    background: white;
    min-height: 125px;
    padding: 22px 18px;
    border-radius: 9px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    border-left: 4px solid #36a2d8;
}

.stat-card:nth-child(2) {
    border-left-color: #36c982;
}

.stat-card:nth-child(3) {
    border-left-color: #f0a52b;
}

.stat-card:nth-child(4) {
    border-left-color: #9862b5;
}

.stat-icon {
    font-size: 21px;
    margin-bottom: 10px;
}

.stat-card h3 {
    color: #777;
    font-size: 12px;
    font-weight: normal;
    margin-bottom: 6px;
}

.stat-card h2 {
    color: #222;
    font-size: 24px;
}

.welcome-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.dashboard-welcome {
    margin-bottom: 20px;
}

.dashboard-welcome h2 {
    color: #238b45;
    font-size: 18px;
    margin-bottom: 10px;
}

.dashboard-welcome p {
    color: #777;
    font-size: 13px;
    line-height: 1.6;
}

.quick-access {
    background: white;
    padding: 20px;
    border-radius: 9px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.quick-access h2 {
    color: #333;
    font-size: 17px;
    margin-bottom: 16px;
}

.quick-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
}

.quick-card {
    min-height: 78px;
    border: 0;
    border-radius: 7px;
    background: #eff7f1;
    color: #238b45;
    font-weight: bold;
    font-size: 13px;
    cursor: pointer;
    transition: 0.2s;
}

.quick-card:hover {
    background: #238b45;
    color: white;
}

.quick-icon {
    display: block;
    font-size: 20px;
    margin-bottom: 7px;
}

.table-container,
.form-container {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.table-container h2,
.form-container h2 {
    color: #238b45;
    margin-bottom: 20px;
    font-size: 21px;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    border-bottom: 1px solid #eee;
    padding: 13px 10px;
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

.form-container label {
    display: block;
    font-weight: bold;
    margin-bottom: 9px;
    color: #444;
}

.form-container input,
.form-container textarea {
    width: 100%;
    padding: 12px;
    margin-bottom: 20px;
    border: 1px solid #ddd;
    border-radius: 6px;
    outline: none;
    font-size: 14px;
}

.form-container input:focus,
.form-container textarea:focus {
    border-color: #238b45;
}

.form-container button,
.add-button {
    background: #238b45;
    color: white;
    padding: 12px 22px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 15px;
}

.form-container button:hover,
.add-button:hover {
    background: #176b35;
}

.add-button {
    margin-bottom: 20px;
}

.edit-button {
    background: #e9a326;
    color: white;
    padding: 8px 13px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    font-size: 13px;
}

.delete-button {
    background: #dc3545;
    color: white;
    padding: 8px 13px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 13px;
}

.action-form {
    display: inline-block;
}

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

.teacher-img {
    width: 45px;
    height: 45px;
    object-fit: cover;
    border-radius: 50%;
}

.management-list.hidden,
.management-form.hidden {
    display: none;
}

@media (max-width: 1100px) {
    .stats-container,
    .quick-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 600px) {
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

    .stats-container,
    .quick-grid {
        grid-template-columns: 1fr;
    }

    .dashboard-topbar {
        flex-direction: column;
    }

    .table-container {
        overflow-x: auto;
    }
}
</style>
</head>

<body>

<!-- SIDEBAR -->

<div class="sidebar">

    <div class="profile">
        <h2>
            Welcome,
            <?php echo htmlspecialchars($_SESSION['username']); ?>!
        </h2>
        <p>Administrator Panel</p>
    </div>

    <ul>
        <li>
            <button type="button"
                class="nav-button <?php echo $activeSection === 'dashboard' ? 'active' : ''; ?>"
                onclick="showSection('dashboard', this)">
                🏠 Dashboard
            </button>
        </li>

        <li>
            <button type="button"
                class="nav-button <?php echo $activeSection === 'students' ? 'active' : ''; ?>"
                onclick="showSection('students', this)">
                👨‍🎓 Manage Students
            </button>
        </li>

        <li>
            <button type="button"
                class="nav-button <?php echo $activeSection === 'teachers' ? 'active' : ''; ?>"
                onclick="showSection('teachers', this)">
                👨‍🏫 Manage Teachers
            </button>
        </li>

        <li>
            <button type="button"
                class="nav-button <?php echo $activeSection === 'courses' ? 'active' : ''; ?>"
                onclick="showSection('courses', this)">
                📚 Manage Courses
            </button>
        </li>

        <li>
            <button type="button"
                class="nav-button <?php echo $activeSection === 'exams' ? 'active' : ''; ?>"
                onclick="showSection('exams', this)">
                📝 Exams
            </button>
        </li>

        <li>
            <button type="button"
                onclick="window.location.href='logout.php'">
                🚪 Logout
            </button>
        </li>
    </ul>

</div>

<!-- MAIN CONTENT -->

<div class="main-content">

    <!-- DASHBOARD -->

    <div id="dashboard"
        class="section <?php echo $activeSection === 'dashboard' ? 'active' : ''; ?>">

        <div class="dashboard-topbar">

            <div class="header">
                <h1>Admin Dashboard</h1>
                <p>Welcome to your E-Learning Management System.</p>
            </div>

            <span class="admin-badge">Administrator</span>

        </div>

        <div class="stats-container">

            <div class="stat-card">
                <div class="stat-icon">👨‍🎓</div>
                <h3>Total Students</h3>
                <h2><?php echo $totalStudents; ?></h2>
            </div>

            <div class="stat-card">
                <div class="stat-icon">👨‍🏫</div>
                <h3>Total Teachers</h3>
                <h2><?php echo $totalTeachers; ?></h2>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📚</div>
                <h3>Total Courses</h3>
                <h2><?php echo $totalCourses; ?></h2>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📝</div>
                <h3>Total Exams</h3>
                <h2><?php echo $totalExams; ?></h2>
            </div>

        </div>

        <div class="welcome-card dashboard-welcome">
            <h2>Welcome to Admin Dashboard 👋</h2>
            <p>
                Manage your E-Learning System from one place.
                You can manage students, teachers, courses and exams.
            </p>
        </div>

        <div class="quick-access">
            <h2>Quick Access</h2>

            <div class="quick-grid">

                <button type="button" class="quick-card"
                    onclick="document.querySelectorAll('.nav-button')[1].click()">
                    <span class="quick-icon">👨‍🎓</span>
                    Manage Students
                </button>

                <button type="button" class="quick-card"
                    onclick="document.querySelectorAll('.nav-button')[2].click()">
                    <span class="quick-icon">👨‍🏫</span>
                    Manage Teachers
                </button>

                <button type="button" class="quick-card"
                    onclick="document.querySelectorAll('.nav-button')[3].click()">
                    <span class="quick-icon">📚</span>
                    Manage Courses
                </button>

                <button type="button" class="quick-card"
                    onclick="document.querySelectorAll('.nav-button')[4].click()">
                    <span class="quick-icon">📝</span>
                    Manage Exams
                </button>

            </div>
        </div>

    </div>

    <!-- MANAGE STUDENTS -->

    <div id="students"
        class="section <?php echo $activeSection === 'students' ? 'active' : ''; ?>">

        <div class="header">
            <h1>Manage Students</h1>
            <p>Add, edit and delete registered students.</p>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <?php if ($_GET['success'] === 'student'): ?>
                <div class="success">Student added successfully!</div>
            <?php elseif ($_GET['success'] === 'student_updated'): ?>
                <div class="success">Student updated successfully!</div>
            <?php elseif ($_GET['success'] === 'student_deleted'): ?>
                <div class="success">Student deleted successfully!</div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($error && $activeSection === 'students'): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($editStudent): ?>

            <div class="form-container">
                <h2>✏️ Edit Student</h2>

                <form method="POST" enctype="multipart/form-data">

                    <input type="hidden" name="action" value="edit_student">
                    <input type="hidden" name="id"
                        value="<?php echo htmlspecialchars($editStudent['id']); ?>">

                    <label>Full Name</label>
                    <input type="text" name="full_name" required
                        value="<?php echo htmlspecialchars($editStudent['full_name']); ?>">

                    <label>Email</label>
                    <input type="email" name="email" required
                        value="<?php echo htmlspecialchars($editStudent['email']); ?>">

                    <label>Phone Number</label>
                    <input type="text" name="phone_number" required
                        value="<?php echo htmlspecialchars($editStudent['phone_number']); ?>">

                    <label>Profile Picture</label>
                    <input type="file" name="profile_picture" accept="image/*">

                    <button type="submit">Update Student</button>

                    <button type="button"
                        onclick="window.location.href='admin.php?section=students'">
                        Cancel
                    </button>

                </form>
            </div>

        <?php else: ?>

            <button class="add-button" type="button"
                onclick="showManagementForm('studentList','studentForm')">
                + Add New Student
            </button>

            <div id="studentList" class="management-list">

                <div class="table-container">
                    <h2>👨‍🎓 All Students</h2>

                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Profile</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (count($students) > 0): ?>

                            <?php foreach ($students as $student): ?>

                                <tr>
                                    <td><?php echo htmlspecialchars($student['id']); ?></td>

                                    <td>
                                        <?php if (!empty($student['profile_picture'])): ?>

                                            <?php
                                            $studentPicture = ltrim($student['profile_picture'], '/');

                                            if (strpos($studentPicture, 'uploads/') !== 0) {
                                                $studentPicture = 'uploads/' . $studentPicture;
                                            }

                                            $projectFolder = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
                                            $studentImageUrl = $projectFolder . '/' . $studentPicture;
                                            ?>

                                            <img src="<?php echo htmlspecialchars($studentImageUrl); ?>"
                                                class="teacher-img" alt="Student Profile">

                                        <?php else: ?>
                                            No Image
                                        <?php endif; ?>
                                    </td>

                                    <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($student['email']); ?></td>
                                    <td><?php echo htmlspecialchars($student['phone_number']); ?></td>

                                    <td>
                                        <a class="edit-button"
                                            href="admin.php?section=students&edit_student=<?php echo urlencode($student['id']); ?>">
                                            Edit
                                        </a>

                                        <form method="POST" class="action-form"
                                            onsubmit="return confirm('Are you sure you want to delete this student?');">

                                            <input type="hidden" name="action" value="delete_student">
                                            <input type="hidden" name="id"
                                                value="<?php echo htmlspecialchars($student['id']); ?>">

                                            <button type="submit" class="delete-button">
                                                Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6" class="empty">No students available.</td>
                            </tr>

                        <?php endif; ?>

                        </tbody>
                    </table>
                </div>
            </div>

            <div id="studentForm" class="management-form hidden">

                <div class="form-container">
                    <h2>➕ Add New Student</h2>

                    <form method="POST" enctype="multipart/form-data">

                        <input type="hidden" name="action" value="add_student">

                        <label>Full Name</label>
                        <input type="text" name="full_name"
                            placeholder="Enter full name" required>

                        <label>Email</label>
                        <input type="email" name="email"
                            placeholder="Enter email" required>

                        <label>Phone Number</label>
                        <input type="text" name="phone_number"
                            placeholder="Enter phone number" required>

                        <label>Profile Picture</label>
                        <input type="file" name="profile_picture" accept="image/*">

                        <button type="submit">+ Add Student</button>

                        <button type="button"
                            onclick="showManagementForm('studentForm','studentList')">
                            Back
                        </button>

                    </form>
                </div>
            </div>

        <?php endif; ?>

    </div>

    <!-- MANAGE TEACHERS -->

    <div id="teachers"
        class="section <?php echo $activeSection === 'teachers' ? 'active' : ''; ?>">

        <div class="header">
            <h1>Manage Teachers</h1>
            <p>Add, edit and delete registered teachers.</p>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <?php if ($_GET['success'] === 'teacher'): ?>
                <div class="success">Teacher added successfully!</div>
            <?php elseif ($_GET['success'] === 'teacher_updated'): ?>
                <div class="success">Teacher updated successfully!</div>
            <?php elseif ($_GET['success'] === 'teacher_deleted'): ?>
                <div class="success">Teacher deleted successfully!</div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($error && $activeSection === 'teachers'): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($editTeacher): ?>

            <div class="form-container">
                <h2>✏️ Edit Teacher</h2>

                <form method="POST" enctype="multipart/form-data">

                    <input type="hidden" name="action" value="edit_teacher">

                    <input type="hidden" name="old_username"
                        value="<?php echo htmlspecialchars($editTeacher['username']); ?>">

                    <label>Full Name</label>
                    <input type="text" name="full_name" required
                        value="<?php echo htmlspecialchars($editTeacher['full_name']); ?>">

                    <label>Email</label>
                    <input type="email" name="email" required
                        value="<?php echo htmlspecialchars($editTeacher['email']); ?>">

                    <label>Phone Number</label>
                    <input type="text" name="phone_number" required
                        value="<?php echo htmlspecialchars($editTeacher['phone_number']); ?>">

                    <label>Username</label>
                    <input type="text" name="username" required
                        value="<?php echo htmlspecialchars($editTeacher['username']); ?>">

                    <label>New Password (leave blank to keep current password)</label>
                    <input type="password" name="password"
                        placeholder="Enter new password">

                    <label>Profile Picture</label>
                    <input type="file" name="profile_picture" accept="image/*">

                    <button type="submit">Update Teacher</button>

                    <button type="button"
                        onclick="window.location.href='admin.php?section=teachers'">
                        Cancel
                    </button>

                </form>
            </div>

        <?php else: ?>

            <button class="add-button" type="button"
                onclick="showManagementForm('teacherList','teacherForm')">
                + Add New Teacher
            </button>

            <div id="teacherList" class="management-list">

                <div class="table-container">
                    <h2>👨‍🏫 All Teachers</h2>

                    <table>
                        <thead>
                            <tr>
                                <th>Profile</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Username</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (count($teachers) > 0): ?>

                            <?php foreach ($teachers as $teacher): ?>

                                <tr>

                                    <td>
                                        <?php if (!empty($teacher['profile_picture'])): ?>

                                            <?php
                                            $teacherPicture = ltrim($teacher['profile_picture'], '/');

                                            if (strpos($teacherPicture, 'uploads/') !== 0) {
                                                $teacherPicture = 'uploads/' . $teacherPicture;
                                            }

                                            $projectFolder = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
                                            $teacherImageUrl = $projectFolder . '/' . $teacherPicture;
                                            ?>

                                            <img src="<?php echo htmlspecialchars($teacherImageUrl); ?>"
                                                class="teacher-img" alt="Teacher Profile">

                                        <?php else: ?>
                                            No Image
                                        <?php endif; ?>
                                    </td>

                                    <td><?php echo htmlspecialchars($teacher['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                                    <td><?php echo htmlspecialchars($teacher['phone_number']); ?></td>
                                    <td><?php echo htmlspecialchars($teacher['username']); ?></td>

                                    <td>
                                        <a class="edit-button"
                                            href="admin.php?section=teachers&edit_teacher=<?php echo urlencode($teacher['username']); ?>">
                                            Edit
                                        </a>

                                        <form method="POST" class="action-form"
                                            onsubmit="return confirm('Are you sure you want to delete this teacher?');">

                                            <input type="hidden" name="action" value="delete_teacher">

                                            <input type="hidden" name="username"
                                                value="<?php echo htmlspecialchars($teacher['username']); ?>">

                                            <button type="submit" class="delete-button">
                                                Delete
                                            </button>
                                        </form>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6" class="empty">No teachers available.</td>
                            </tr>

                        <?php endif; ?>

                        </tbody>
                    </table>
                </div>
            </div>

            <div id="teacherForm" class="management-form hidden">

                <div class="form-container">
                    <h2>➕ Add New Teacher</h2>

                    <form method="POST" enctype="multipart/form-data">

                        <input type="hidden" name="action" value="add_teacher">

                        <label>Full Name</label>
                        <input type="text" name="full_name"
                            placeholder="Enter full name" required>

                        <label>Email</label>
                        <input type="email" name="email"
                            placeholder="Enter email" required>

                        <label>Phone Number</label>
                        <input type="text" name="phone_number"
                            placeholder="Enter phone number" required>

                        <label>Username</label>
                        <input type="text" name="username"
                            placeholder="Enter username" required>

                        <label>Password</label>
                        <input type="password" name="password"
                            placeholder="Enter password" required>

                        <label>Profile Picture</label>
                        <input type="file" name="profile_picture" accept="image/*">

                        <button type="submit">+ Add Teacher</button>

                        <button type="button"
                            onclick="showManagementForm('teacherForm','teacherList')">
                            Back
                        </button>

                    </form>
                </div>
            </div>

        <?php endif; ?>

    </div>

    <!-- MANAGE COURSES -->

    <div id="courses"
        class="section <?php echo $activeSection === 'courses' ? 'active' : ''; ?>">

        <div class="header">
            <h1>Manage Courses</h1>
            <p>Add, edit and delete available courses.</p>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <?php if ($_GET['success'] === 'course'): ?>
                <div class="success">Course added successfully!</div>
            <?php elseif ($_GET['success'] === 'course_updated'): ?>
                <div class="success">Course updated successfully!</div>
            <?php elseif ($_GET['success'] === 'course_deleted'): ?>
                <div class="success">Course deleted successfully!</div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($error && $activeSection === 'courses'): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($editCourse): ?>

            <div class="form-container">
                <h2>✏️ Edit Course</h2>

                <form method="POST">

                    <input type="hidden" name="action" value="edit_course">

                    <input type="hidden" name="id"
                        value="<?php echo htmlspecialchars($editCourse['id']); ?>">

                    <label>Course Name</label>
                    <input type="text" name="name" required
                        value="<?php echo htmlspecialchars($editCourse['name']); ?>">

                    <label>Description</label>
                    <textarea name="description" rows="5"><?php
                        echo htmlspecialchars($editCourse['description'] ?? '');
                    ?></textarea>

                    <button type="submit">Update Course</button>

                    <button type="button"
                        onclick="window.location.href='admin.php?section=courses'">
                        Cancel
                    </button>

                </form>
            </div>

        <?php else: ?>

            <button class="add-button" type="button"
                onclick="showManagementForm('courseList','courseForm')">
                + Add New Course
            </button>

            <div id="courseList" class="management-list">

                <div class="table-container">
                    <h2>📚 All Courses</h2>

                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Course Name</th>
                                <th>Description</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (count($courses) > 0): ?>

                            <?php foreach ($courses as $course): ?>

                                <tr>
                                    <td><?php echo htmlspecialchars($course['id']); ?></td>

                                    <td><?php echo htmlspecialchars($course['name']); ?></td>

                                    <td><?php echo htmlspecialchars($course['description'] ?? ''); ?></td>

                                    <td>
                                        <a class="edit-button"
                                            href="admin.php?section=courses&edit_course=<?php echo urlencode($course['id']); ?>">
                                            Edit
                                        </a>

                                        <form method="POST" class="action-form"
                                            onsubmit="return confirm('Are you sure you want to delete this course?');">

                                            <input type="hidden" name="action" value="delete_course">

                                            <input type="hidden" name="id"
                                                value="<?php echo htmlspecialchars($course['id']); ?>">

                                            <button type="submit" class="delete-button">
                                                Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="4" class="empty">No courses available.</td>
                            </tr>

                        <?php endif; ?>

                        </tbody>
                    </table>
                </div>
            </div>

            <div id="courseForm" class="management-form hidden">

                <div class="form-container">
                    <h2>➕ Add New Course</h2>

                    <form method="POST">

                        <input type="hidden" name="action" value="add_course">

                        <label>Course Name</label>
                        <input type="text" name="name"
                            placeholder="Enter course name" required>

                        <label>Description</label>
                        <textarea name="description" rows="5"
                            placeholder="Enter course description"></textarea>

                        <button type="submit">+ Add Course</button>

                        <button type="button"
                            onclick="showManagementForm('courseForm','courseList')">
                            Back
                        </button>

                    </form>
                </div>
            </div>

        <?php endif; ?>

    </div>

    <!-- EXAMS -->

    <div id="exams"
        class="section <?php echo $activeSection === 'exams' ? 'active' : ''; ?>">

        <div class="header">
            <h1>Exams Management</h1>
            <p>Manage and organize examination types.</p>
        </div>

        <?php if (isset($_GET['success']) && $_GET['success'] === 'exam'): ?>
            <div class="success">Exam added successfully!</div>
        <?php endif; ?>

        <?php if ($error && $activeSection === 'exams'): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div id="examList" class="management-list">

            <button class="add-button" type="button"
                onclick="showManagementForm('examList','examForm')">
                + Add New Exam
            </button>

            <div class="table-container">
                <h2>📝 All Exams</h2>

                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Exam Name</th>
                            <th>Description</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (count($exams) > 0): ?>

                        <?php foreach ($exams as $exam): ?>

                            <tr>
                                <td><?php echo htmlspecialchars($exam['id']); ?></td>
                                <td><?php echo htmlspecialchars($exam['name']); ?></td>
                                <td><?php echo htmlspecialchars($exam['description'] ?? ''); ?></td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="3" class="empty">No exams available.</td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>
            </div>
        </div>

        <div id="examForm" class="management-form hidden">

            <div class="form-container">
                <h2>➕ Add New Exam</h2>

                <form method="POST">

                    <input type="hidden" name="action" value="add_exam">

                    <label>Exam Name</label>
                    <input type="text" name="name"
                        placeholder="Enter exam name" required>

                    <label>Description</label>
                    <textarea name="description" rows="5"
                        placeholder="Enter exam description"></textarea>

                    <button type="submit">+ Add Exam</button>

                    <button type="button"
                        onclick="showManagementForm('examForm','examList')">
                        Back
                    </button>

                </form>
            </div>
        </div>

    </div>

</div>

<!-- JAVASCRIPT -->

<script>

function showSection(sectionId, button) {

    document.querySelectorAll('.section').forEach(function(section) {
        section.classList.remove('active');
    });

    document.getElementById(sectionId).classList.add('active');

    document.querySelectorAll('.nav-button').forEach(function(nav) {
        nav.classList.remove('active');
    });

    button.classList.add('active');
}

function showManagementForm(hideId, showId) {

    document.getElementById(hideId).classList.add('hidden');

    document.getElementById(showId).classList.remove('hidden');

}

</script>

</body>
</html>
