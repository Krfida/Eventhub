<?php
session_start();
include 'config.php';

$error = ""; // To store login errors

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $pass  = $_POST['password'];
    $role  = $_POST['role'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email=? AND role=?");
    $stmt->bind_param("ss", $email, $role);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        if ($user['password'] === $pass) { // simple plain-text password check
            $_SESSION['user'] = $user['name'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] == 'student') {
                header("Location: events.php");
            } else {
                header("Location: coodinator.php");
            }
            exit();
        } else {
            $error = "Incorrect password!";
        }
    } else {
        $error = "User not found!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login - EventHub</title>
  <link rel="stylesheet" href="style.css">
  <style>
    body {
        font-family: 'Poppins', sans-serif;
        background: linear-gradient(135deg, #FFDAB9, #FFE5B4); /* Peach gradient */
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
        margin: 0;
    }
    .auth-container {
        background: rgba(255, 235, 205, 0.95); /* Light peach container */
        padding: 40px;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        width: 350px;
        text-align: center;
    }
    .auth-container h1 {
        margin-bottom: 30px;
        color: #FF8C42; /* Dark peach heading */
    }
    .auth-container input,
    .auth-container select {
        width: 100%;
        padding: 12px 15px;
        margin: 10px 0;
        border-radius: 10px;
        border: 1px solid #FFB347; /* Peach border */
        font-size: 16px;
    }
    .auth-container button {
        background: #FF8C42; /* Dark peach button */
        color: white;
        border: none;
        padding: 12px;
        width: 100%;
        border-radius: 10px;
        cursor: pointer;
        margin-top: 10px;
        font-weight: bold;
        transition: background 0.3s ease;
    }
    .auth-container button:hover {
        background: #FF9933; /* Lighter peach hover */
    }
    .auth-container p {
        margin-top: 15px;
        color: #333;
    }
    .auth-container a {
        color: #FF8C42;
        text-decoration: none;
        font-weight: 500;
    }
    .auth-container a:hover {
        text-decoration: underline;
    }
    .error {
        color: red;
        margin-bottom: 15px;
        font-weight: bold;
    }
  </style>
</head>
<body>
  <div class="auth-container">
    <h1>Login to EventHub</h1>

    <!-- Display error if login failed -->
    <?php if($error) echo "<div class='error'>$error</div>"; ?>

    <form method="POST">
      <input type="email" name="email" placeholder="College Email" required>
      <input type="password" name="password" placeholder="Password" required>
      <select name="role" required>
        <option value="" disabled selected>Select Role</option>
        <option value="student">Student</option>
        <option value="coordinator">Coordinator</option>
      </select>
      <button type="submit">Login</button>
    </form>
    <p>Don't have an account? <a href="signup.php">Sign Up</a></p>
  </div>
</body>
</html>
