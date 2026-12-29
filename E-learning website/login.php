<?php
session_start();
include('dbc.php'); // Include your database connection

// Ensure the user is already logged in, redirect to the appropriate dashboard if they are
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: admin_dashboard.php");
        exit;
    } elseif ($_SESSION['role'] == 'teacher') {
        header("Location: teachers_dashboard.php");
        exit;
    } elseif ($_SESSION['role'] == 'student') {
        header("Location: student_dashboard.php");
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize and validate the form inputs
    $username = htmlspecialchars($_POST['username'], ENT_QUOTES, 'UTF-8');
    $password = htmlspecialchars($_POST['password'], ENT_QUOTES, 'UTF-8');
    $role = $_POST['role']; // Get the selected role from the form

    // Validate role and set table/redirect
    $role_details = [
        'admin' => ['table' => 'users', 'redirect' => 'admin.php'],
        'teacher' => ['table' => 'teachers', 'redirect' => 'teachers.php'],
        'student' => ['table' => 'students', 'redirect' => 'students.php']
    ];

    if (!array_key_exists($role, $role_details)) {
        echo "<p class='error'>Invalid role selected.</p>";
        exit;
    }

    // Get the table and redirect URL based on the selected role
    $table = $role_details[$role]['table'];
    $redirect = $role_details[$role]['redirect'];

    try {
        // Query the database to check user credentials based on role
        $query = "SELECT * FROM $table WHERE username = :username";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();

        // Fetch user details
        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Check if the entered password matches the stored password (plain text comparison)
            if ($password === $user['password']) {
                // Store user session data
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['username'] = $user['username']; // Store the username in the session

                // Redirect based on role
                header("Location: $redirect");
                exit;
            } else {
                echo "<p class='error'>Invalid password.</p>";
            }
        } else {
            echo "<p class='error'>Invalid username.</p>";
        }
    } catch (PDOException $e) {
        echo "<p class='error'>Database error: " . $e->getMessage() . "</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f9;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .login-container {
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            width: 300px;
        }
        .login-container h2 {
            text-align: center;
            margin-bottom: 20px;
        }
        .login-container label {
            display: block;
            margin-bottom: 5px;
        }
        .login-container input,
        .login-container select {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        .login-container button {
            width: 100%;
            padding: 10px;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .login-container button:hover {
            background-color: #45a049;
        }
        .login-container .secondary-button {
            margin-top: 10px;
            background-color: #007BFF;
            color: white;
            border: none;
            padding: 10px;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
        }
        .login-container .secondary-button:hover {
            background-color: #0056b3;
        }
        .error {
            color: red;
            font-size: 14px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Login</h2>
        <form method="POST" action="">
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" required><br>

            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required><br>

            <label for="role">Select Role:</label>
            <select name="role" id="role" required>
                <option value="admin">Admin</option>
                <option value="teacher">Teacher</option>
                <option value="student">Student</option>
            </select><br>

            <button type="submit">Login</button>
            <button type="button" class="secondary-button" onclick="window.location.href='register.php'">Register</button>
        </form>
    </div>
</body>
</html>
