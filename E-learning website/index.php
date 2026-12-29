
<?php
include("dbc.php");
// Simulate a logged-in user (replace this with actual authentication logic)
session_start();
$_SESSION['user'] = [
    'name' => 'Naima Admin', // Replace with actual user data
    'image' => 'user.jpg' // Path to the user's profile image
];

// Get the logged-in user's details
$userName = $_SESSION['user']['name'] ?? 'Guest'; // Default to 'Guest' if no session
$userImage = $_SESSION['user']['image'] ?? 'default.jpg'; // Default image if not provided
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard</title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: Arial, sans-serif;
    }
    body {
      display: flex;
      height: 100vh;
    }
    .sidebar {
      width: 250px;
      background-color: #4CAF50;
      color: white;
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 20px;
    }
    .profile {
      text-align: center;
      margin-bottom: 20px;
    }
    .profile img {
      width: 100px;
      height: 100px;
      border-radius: 50%; /* Makes the image circular */
      border: 3px solid white;
      object-fit: cover; /* Ensures the image fits within the circle */
    }
    .profile h2 {
      margin-top: 10px;
      font-size: 18px;
      color: #ffffff;
    }
    .sidebar ul {
      list-style-type: none;
      width: 100%;
      padding: 0;
    }
    .sidebar ul li {
      margin: 10px 0;
    }
    .sidebar ul li a {
      color: white;
      text-decoration: none;
      font-size: 18px;
      display: block;
      padding: 10px;
      border-radius: 5px;
      transition: background 0.3s;
      text-align: center;
    }
    .sidebar ul li a:hover {
      background-color: #388E3C;
    }
    .main-content {
      flex-grow: 1;
      padding: 20px;
      background-color: #f9f9f9;
    }
    .main-content h1 {
      font-size: 28px;
      margin-bottom: 20px;
    }
    .main-content .dashboard-content {
      background: white;
      padding: 20px;
      border-radius: 8px;
      box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    }
    .main-content .dashboard-content p {
      font-size: 18px;
      line-height: 1.6;
    }
  </style>
</head>
<body>
  <!-- Sidebar -->
  <div class="sidebar">
    <!-- Display user's profile -->
    <div class="profile">
      <img src="images\pro1.webp" alt="Profile Image">
      <h2><?php echo htmlspecialchars($userName); ?></h2>
    </div>
    <ul>
      <li><a href="courses.php">Courses</a></li>
      <li><a href="teachers.php">Teachers</a></li>
      <li><a href="students.php">Student</a></li>
      <li><a href="admin_exam_types.php">Exams</a></li>
      <!-- <li><a href="#">Quiz</a></li>
      <li><a href="courses.php">Courses</a></li>
      <li><a href="#">Exams</a></li>
      <li><a href="#">Quiz</a></li> -->
    </ul>
  </div>

  <!-- Main Content -->
 
</body>
</html>
