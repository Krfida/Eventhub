<?php 
session_start();
include 'config.php';

// Restrict access to coordinators only
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'coordinator') {
    header("Location: login.php");
    exit;
}

// Handle adding new event
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_event'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $date = $_POST['date'];
    $max_students = $_POST['max_students']; 

    if (!empty($title) && !empty($description) && !empty($date) && !empty($max_students)) {
        $stmt = $conn->prepare("INSERT INTO events (title, description, date, max_students, current_registered) VALUES (?, ?, ?, ?, 0)");
        $stmt->bind_param("sssi", $title, $description, $date, $max_students);
        $stmt->execute();
        echo "<script>alert('Event added successfully!');</script>";
    } else {
        echo "<script>alert('Please fill all fields!');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Coordinator Dashboard</title>
<link rel="stylesheet" href="style.css">
<style>
  body {
    font-family: 'Poppins', sans-serif;
    background: #FFDAB9;
    margin: 0;
    padding: 0;
    color: black;
  }
  nav {
    background: #FF8C42;
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 50px;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
  }
  nav h2 { margin:0; color:white; }
  nav ul { list-style:none; display:flex; gap:20px; margin:0; padding:0; }
  nav ul li a { color:white; text-decoration:none; font-weight:500; }
  nav ul li a:hover { text-decoration: underline; }

  .container {
    max-width: 900px;
    margin: 40px auto;
    background: #FFE5B4;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    color: black;
  }

  h1, h2 { text-align: center; color: black; }
  h2 { margin-top: 40px; }

  .tab-buttons {
    display: flex;
    justify-content: center;
    gap: 20px;
    margin-bottom: 30px;
  }
  .tab-buttons button {
    background: #FF8C42;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 10px;
    font-weight: bold;
    cursor: pointer;
    transition: background 0.3s ease;
  }
  .tab-buttons button:hover {
    background: #FF9933;
  }

  table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 30px;
  }
  th, td {
    border: 1px solid #FFB347;
    padding: 12px;
    text-align: center;
    color: black;
  }
  th { background: #FF8C42; color: white; }
  tr:nth-child(even) { background-color: #FFDAB9; }

  .add-event-form input, .add-event-form textarea {
    width: 100%;
    padding: 10px;
    margin-top: 8px;
    margin-bottom: 15px;
    border: 1px solid #FFB347;
    border-radius: 10px;
    color: black;
  }

  .add-event-form button {
    background: #FF8C42;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 10px;
    cursor: pointer;
    font-weight: bold;
    transition: background 0.3s ease;
  }
  .add-event-form button:hover {
    background: #FF9933;
  }

  .tab-section { display: none; }
</style>
</head>
<body>
  <nav>
    <h2>EventHub - Coordinator</h2>
    <ul>
      <li><a href="index.html">Home</a></li>
      <li><a href="events.php">Events</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </nav>

  <section class="container">
    <div class="tab-buttons">
      <button onclick="showTab('students')">Registered Students</button>
      <button onclick="showTab('events')">Current Events</button>
      <button onclick="showTab('add-event')">Add Event</button>
      <button onclick="showTab('queries')">Student Queries</button>
    </div>

    <!-- Registered Students -->
    <div id="students" class="tab-section">
      <h2>Registered Students</h2>
      <table>
        <tr>
          <th>Name</th>
          <th>Email</th>
          <th>Event</th>
        </tr>
        <?php
        $sql = "SELECT r.name, r.email, e.title 
                FROM registrations r 
                JOIN events e ON r.event_id = e.id";
        $result = $conn->query($sql);
        if ($result && $result->num_rows > 0) {
          while ($row = $result->fetch_assoc()) {
            echo "<tr>
                    <td>{$row['name']}</td>
                    <td>{$row['email']}</td>
                    <td>{$row['title']}</td>
                  </tr>";
          }
        } else {
          echo "<tr><td colspan='3'>No registrations yet</td></tr>";
        }
        ?>
      </table>
    </div>

    <!-- Current Events -->
    <div id="events" class="tab-section">
      <h2>Current Events</h2>
      <table>
        <tr>
          <th>Title</th>
          <th>Date</th>
          <th>Registered</th>
          <th>Max Students</th>
        </tr>
        <?php
        $events_sql = "SELECT e.*, 
                       (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id) AS current_registered 
                       FROM events e";
        $events_result = $conn->query($events_sql);
        if ($events_result && $events_result->num_rows > 0) {
            while($event = $events_result->fetch_assoc()){
                echo "<tr>
                        <td>{$event['title']}</td>
                        <td>{$event['date']}</td>
                        <td>{$event['current_registered']}</td>
                        <td>{$event['max_students']}</td>
                      </tr>";
            }
        } else {
            echo "<tr><td colspan='4'>No events added yet</td></tr>";
        }
        ?>
      </table>
    </div>

    <!-- Add Event -->
    <div id="add-event" class="tab-section">
      <h2>Add New Event</h2>
      <div class="add-event-form">
        <form method="POST">
          <input type="text" name="title" placeholder="Event Title" required>
          <textarea name="description" rows="3" placeholder="Event Description" required></textarea>
          <input type="date" name="date" required>
          <input type="number" name="max_students" placeholder="Max Students" min="1" required>
          <button type="submit" name="add_event">Add Event</button>
        </form>
      </div>
    </div>

    <!-- Student Queries -->
    <div id="queries" class="tab-section">
      <h2>Student Queries</h2>
      <table>
        <tr>
          <th>Student Email</th>
          <th>Message</th>
          <th>Date</th>
        </tr>
        <?php
        $query_sql = "SELECT student_email, message, created_at FROM student_queries ORDER BY created_at DESC";
        $query_result = $conn->query($query_sql);
        if ($query_result && $query_result->num_rows > 0) {
          while ($query = $query_result->fetch_assoc()) {
            echo "<tr>
                    <td>{$query['student_email']}</td>
                    <td>{$query['message']}</td>
                    <td>{$query['created_at']}</td>
                  </tr>";
          }
        } else {
          echo "<tr><td colspan='3'>No queries yet</td></tr>";
        }
        ?>
      </table>
    </div>

  </section>

<script>
function showTab(tabId){
  document.querySelectorAll('.tab-section').forEach(s => s.style.display='none');
  document.getElementById(tabId).style.display='block';
}
showTab('students');
</script>
</body>
</html>
