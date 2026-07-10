<?php 
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $desc  = $_POST['description'];
    $date  = $_POST['date'];
    $max_students = $_POST['max_students']; // new field

    if(!empty($title) && !empty($desc) && !empty($date) && !empty($max_students)){
        $stmt = $conn->prepare("INSERT INTO events (title, description, date, max_students, current_registered) VALUES (?, ?, ?, ?, 0)");
        $stmt->bind_param("sssi", $title, $desc, $date, $max_students);
        $stmt->execute();
        echo "<script>alert('New event added successfully!'); window.location='coordinator.php';</script>";
    } else {
        echo "<script>alert('Please fill all fields!');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Add Event</title>
  <link rel="stylesheet" href="style.css">
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background: #FFDAB9; /* Peach background */
      margin: 0;
      padding: 0;
      color: black;
    }
    nav {
      background: #FF8C42; /* Darker peach/nav accent */
      color: white;
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 15px 50px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    nav h2 { margin: 0; color: white; }
    nav ul { list-style: none; display: flex; gap: 20px; margin: 0; padding: 0; }
    nav ul li a { color: white; text-decoration: none; font-weight: 500; }
    nav ul li a:hover { text-decoration: underline; }

    .form-container {
      max-width: 600px;
      margin: 50px auto;
      background: #FFE5B4; /* Light peach container */
      padding: 30px;
      border-radius: 15px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }

    h1 { text-align: center; margin-bottom: 30px; color: black; }

    .form-container input, 
    .form-container textarea {
      width: 100%;
      padding: 12px;
      margin-bottom: 15px;
      border: 1px solid #FFB347;
      border-radius: 10px;
      color: black;
    }

    .form-container button {
      background: #FF8C42;
      color: white;
      border: none;
      padding: 12px 20px;
      border-radius: 10px;
      font-weight: bold;
      cursor: pointer;
      transition: background 0.3s ease;
      width: 100%;
    }
    .form-container button:hover {
      background: #FF9933;
    }
  </style>
</head>
<body>
  <nav>
    <h2>EventHub - Coordinator</h2>
    <ul>
      <li><a href="index.html">Home</a></li>
      <li><a href="coordinator.php">Dashboard</a></li>
    </ul>
  </nav>

  <section class="form-container">
    <h1>Add New Event</h1>
    <form method="POST">
      <input type="text" name="title" placeholder="Event Title" required>
      <textarea name="description" placeholder="Event Description" rows="4" required></textarea>
      <input type="date" name="date" required>
      <input type="number" name="max_students" placeholder="Max Students" min="1" required>
      <button type="submit">Add Event</button>
    </form>
  </section>
</body>
</html>
