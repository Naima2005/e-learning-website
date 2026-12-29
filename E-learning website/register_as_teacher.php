<?php
// Include the database connection file
include 'dbc.php';

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone_number = $_POST['phone_number'];
    $profile_picture = $_FILES['profile_picture']['name'];
    $qualification = $_FILES['qualification']['name'];
    $username = $_POST['username'];
    $password = $_POST['password']; // Not hashed, as per your requirement
    $years_of_experience = $_POST['years_of_experience'];
    $date = $_POST['date'];

    // Handle file uploads
    $target_dir = "uploads/";
    $profile_picture_path = $target_dir . basename($profile_picture);
    $qualification_path = $target_dir . basename($qualification);

    // Check if the files are uploaded successfully
    if (move_uploaded_file($_FILES["profile_picture"]["tmp_name"], $profile_picture_path) &&
        move_uploaded_file($_FILES["qualification"]["tmp_name"], $qualification_path)) {
        
        // Prepare SQL query to insert data into teachers table
        $sql = "INSERT INTO teachers (full_name, email, phone_number, profile_picture, qualification, username, password, years_of_experience, date) 
                VALUES (:full_name, :email, :phone_number, :profile_picture, :qualification, :username, :password, :years_of_experience, :date)";

        // Prepare and execute the query
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':full_name' => $full_name,
            ':email' => $email,
            ':phone_number' => $phone_number,
            ':profile_picture' => $profile_picture,
            ':qualification' => $qualification,
            ':username' => $username,
            ':password' => $password,  // No hashing here
            ':years_of_experience' => $years_of_experience,
            ':date' => $date
        ]);

        echo "<script>alert('Teacher registered successfully!');</script>";
    } else {
        echo "<script>alert('Error uploading files!');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Registration</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f9f9f9;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .registration-form {
            margin-top: 20%;
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
        }

        .registration-form h2 {
            margin-bottom: 20px;
            font-size: 24px;
            color: #333;
            text-align: center;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #555;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 16px;
        }

        .form-group input:focus {
            border-color: #007bff;
            outline: none;
            box-shadow: 0 0 4px rgba(0, 123, 255, 0.5);
        }

        .register-button {
            width: 100%;
            padding: 10px;
            background-color: #007bff;
            color: #fff;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .register-button:hover {
            background-color: #0056b3;
        }

        .register-button:active {
            background-color: #004085;
        }
    </style>
</head>
<body>
<div class="registration-form">
    <h2>Instructor Registration</h2>
    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name" placeholder="Enter your full name" required>
        </div>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" placeholder="Enter your email" required>
        </div>

        <div class="form-group">
            <label for="phone_number">Phone Number</label>
            <input type="tel" id="phone_number" name="phone_number" placeholder="Enter your phone number" required>
        </div>

        <div class="form-group">
            <label for="profile_picture">Profile Picture</label>
            <input type="file" id="profile_picture" name="profile_picture" accept="image/*" required>
        </div>

        <div class="form-group">
            <label for="qualification">Qualification</label>
            <input type="file" id="qualification" name="qualification" accept="image/*" required>
        </div>

        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" placeholder="Enter a username" required>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Enter a password" required>
        </div>

        <div class="form-group">
            <label for="years_of_experience">Years of Experience</label>
            <input type="number" id="years_of_experience" name="years_of_experience" placeholder="Enter years of experience" min="0" required>
        </div>

        <div class="form-group">
            <label for="date">Date</label>
            <input type="date" id="date" name="date" required>
        </div>

        <button type="submit" class="register-button">Register</button>
    </form>
</div>
</body>
</html>
