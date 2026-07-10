<?php
session_start();
include 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name  = $_POST['name'];
    $email = $_POST['email'];
    $pass  = $_POST['password'];
    $role  = $_POST['role'];

    // Check if email already exists
    $stmt_check = $conn->prepare("SELECT * FROM users WHERE email=?");
    $stmt_check->bind_param("s", $email);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();

    if ($result_check->num_rows > 0) {
        $error = "Email already registered!";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $email, $pass, $role);
        $stmt->execute();
        echo "<script>alert('Signup successful! You can now login.'); window.location='login.php';</script>";
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Sign Up - EventHub</title>
  <link rel="stylesheet" href="style.css">
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background: linear-gradient(135deg, #FFDAB9, #FFE5B4); /* Matching login.php background */
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      margin: 0;
    }
    .auth-box {
      background: rgba(255,235,205,0.95); /* Light peach container */
      padding: 40px;
      border-radius: 20px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.1);
      width: 350px;
      text-align: center;
    }
    .auth-box h2 {
      margin-bottom: 20px;
      color: #FF8C42; /* Dark peach heading */
    }
    .auth-box input, .auth-box select {
      width: 100%;
      padding: 12px 15px;
      margin: 10px 0;
      border-radius: 10px;
      border: 1px solid #FFB347; /* Peach border */
      font-size: 16px;
    }
    .auth-box button {
      width: 100%;
      padding: 12px;
      background: #FF8C42; /* Dark peach button */
      color: white;
      border: none;
      border-radius: 10px;
      font-weight: bold;
      cursor: pointer;
      margin-top: 10px;
      font-size: 16px;
      transition: background 0.3s ease;
    }
    .auth-box button:hover { background: #FF9933; }
    .auth-box p { margin-top: 15px; color: #333; }
    .auth-box a { color: #FF8C42; text-decoration: none; font-weight: bold; }
    .error { color: red; margin-bottom: 10px; font-weight: bold; }
  </style>
</head>
<body>
  <div class="auth-box">
    <h2>Create Account</h2>
    <?php if(isset($error)) { echo "<div class='error'>{$error}</div>"; } ?>
    <form method="POST">
      <input type="text" name="name" placeholder="Full Name" required>
      <input type="email" name="email" placeholder="College Email" required>
      <input type="password" name="password" placeholder="Password" required>
      <select name="role" required>
        <option value="" disabled selected>Select Role</option>
        <option value="student">Student</option>
        <option value="coordinator">Coordinator</option>
      </select>
      <button type="submit">Sign Up</button>
    </form>
    <p>Already have an account? <a href="login.php">Login here</a></p>
  </div>
</body>
</html>
