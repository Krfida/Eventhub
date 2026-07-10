<?php
session_start();
include 'config.php';

// Redirect if student not logged in
if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}

// Get logged-in student's email from name
$user_res = $conn->query("SELECT email FROM users WHERE name='{$_SESSION['user']}' AND role='student' LIMIT 1");
if($user_res && $user_res->num_rows > 0){
    $student_email = $user_res->fetch_assoc()['email'];
} else {
    die("Student not found!");
}

// Handle registration
if(isset($_POST['event_id'])){
    $event_id = intval($_POST['event_id']);

    // Check if already registered
    $already = $conn->query("SELECT COUNT(*) AS c FROM registrations WHERE event_id=$event_id AND email='$student_email'")->fetch_assoc()['c'];
    if($already > 0){
        echo "<script>alert('You are already registered for this event!'); window.location='events.php';</script>";
        exit;
    }

    // Check event capacity
    $event_data = $conn->query("SELECT max_students, (SELECT COUNT(*) FROM registrations WHERE event_id=$event_id) AS current_count FROM events WHERE id=$event_id")->fetch_assoc();
    if($event_data['current_count'] >= $event_data['max_students']){
        echo "<script>alert('Registration full for this event!'); window.location='events.php';</script>";
        exit;
    }

    // Insert registration
    $stmt = $conn->prepare("INSERT INTO registrations (name,email,event_id) VALUES (?,?,?)");
    $stmt->bind_param("ssi", $_SESSION['user'], $student_email, $event_id);
    $stmt->execute();

    // Update current_registered in events table
    $conn->query("UPDATE events SET current_registered = current_registered + 1 WHERE id=$event_id");

    echo "<script>alert('Successfully Registered!'); window.location='events.php';</script>";
    exit;
}

// Handle cancellation
if(isset($_GET['cancel_id'])){
    $reg_id = intval($_GET['cancel_id']);
    $event_res = $conn->query("SELECT event_id FROM registrations WHERE id=$reg_id");
    if($event_res && $event_res->num_rows > 0){
        $event_id = $event_res->fetch_assoc()['event_id'];
        $conn->query("DELETE FROM registrations WHERE id=$reg_id");
        $conn->query("UPDATE events SET current_registered = current_registered - 1 WHERE id=$event_id");
    }
    echo "<script>alert('Registration cancelled!'); window.location='events.php';</script>";
    exit;
}

// Fetch registered events of this student
$my_registrations = $conn->query("SELECT r.id AS reg_id, e.id AS event_id, e.title, e.description, e.date 
                                  FROM registrations r 
                                  JOIN events e ON r.event_id = e.id 
                                  WHERE r.email='$student_email'");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Dashboard - EventHub</title>
<link rel="stylesheet" href="style.css">
<style>
body { font-family: 'Poppins', sans-serif; background: #FFDAB9; margin:0; padding:0; }
nav { background: #FF8C42; color: white; display: flex; justify-content: space-between; align-items: center; padding: 15px 50px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
nav h2 { margin:0; }
nav ul { list-style:none; display:flex; gap:20px; margin:0; padding:0; }
nav ul li a { color:white; text-decoration:none; font-weight:500; }
nav ul li a:hover { text-decoration: underline; }

.container { max-width:1000px; margin:40px auto; padding:20px; }
h1 { text-align:center; color:#333; margin-bottom:40px; }

.tabs { display:flex; justify-content:center; gap:20px; margin-bottom:30px; }
.tabs button { padding:10px 20px; border:none; border-radius:10px; background:#FF8C42; color:white; font-weight:bold; cursor:pointer; transition: background 0.3s ease; }
.tabs button.active, .tabs button:hover { background:#FF9933; }

.card-container { display:grid; grid-template-columns:repeat(auto-fit, minmax(250px,1fr)); gap:20px; }
.card { background:#FFE5B4; padding:20px; border-radius:15px; box-shadow:0 4px 10px rgba(0,0,0,0.1); transition: transform 0.2s ease, box-shadow 0.2s ease; }
.card:hover { transform: translateY(-5px); box-shadow:0 6px 15px rgba(0,0,0,0.15); }
.card h3 { color:#FF8C42; margin-top:0; }
.card p { color:#333; line-height:1.5; }
.card b { color:#FF8C42; }
.register-btn, .cancel-btn { margin-top:10px; padding:8px 12px; border:none; border-radius:8px; cursor:pointer; }
.register-btn { background:#FF8C42; color:white; }
.register-btn:disabled { background:#FFD580; cursor:not-allowed; }
.cancel-btn { background:#FF6347; color:white; }

@media (max-width:600px){ .card-container { grid-template-columns:1fr; } }
</style>
<script>
function openTab(tabName){
    document.getElementById('upcoming').style.display='none';
    document.getElementById('myregs').style.display='none';
    document.getElementById(tabName).style.display='block';
    document.querySelectorAll('.tabs button').forEach(btn => btn.classList.remove('active'));
    document.querySelector('[data-tab="'+tabName+'"]').classList.add('active');
}
</script>
</head>
<body>
<nav>
<h2>EventHub</h2>
<ul>
<li><a href="index.html">Home</a></li>
<li><a href="events.php">Events</a></li>
<li><a href="profile.php">Profile</a></li>
<li style="margin-left:auto;">
<span style="color:white; font-weight:500;">Hi, <?php echo $_SESSION['user']; ?></span>
| <a href="logout.php" style="color:white;">Logout</a>
</li>
</ul>
</nav>

<section class="container">
<h1>Student Dashboard</h1>
<div class="tabs">
<button class="active" data-tab="upcoming" onclick="openTab('upcoming')">Upcoming Events</button>
<button data-tab="myregs" onclick="openTab('myregs')">My Registrations</button>
</div>

<div id="upcoming">
<div class="card-container">
<?php
$events = $conn->query("SELECT * FROM events ORDER BY date ASC");
if($events && $events->num_rows > 0){
    while($row=$events->fetch_assoc()){
        $already = $conn->query("SELECT COUNT(*) AS c FROM registrations WHERE event_id={$row['id']} AND email='$student_email'")->fetch_assoc()['c'];
        $count = $conn->query("SELECT COUNT(*) AS c FROM registrations WHERE event_id={$row['id']}")->fetch_assoc()['c'];
        $full = ($count >= $row['max_students'] || $already>0);
        $disabled = $full ? "disabled" : "";
        $label = $full ? ($already>0 ? " (Registered)" : " (Full)") : "";
        echo "<div class='card'>
                <h3>{$row['title']} $label</h3>
                <p>{$row['description']}</p>
                <p><b>Date:</b> {$row['date']}</p>
                <p><b>Registered:</b> $count / {$row['max_students']}</p>
                <form method='POST'>
                    <input type='hidden' name='event_id' value='{$row['id']}'>
                    <button class='register-btn' $disabled>Register</button>
                </form>
              </div>";
    }
}else{ echo "<p style='text-align:center; color:#333;'>No upcoming events</p>"; }
?>
</div>
</div>

<div id="myregs" style="display:none;">
<div class="card-container">
<?php
if($my_registrations && $my_registrations->num_rows > 0){
    while($row=$my_registrations->fetch_assoc()){
        echo "<div class='card'>
                <h3>{$row['title']}</h3>
                <p>{$row['description']}</p>
                <p><b>Date:</b> {$row['date']}</p>
                <a href='events.php?cancel_id={$row['reg_id']}' class='cancel-btn'>Cancel Registration</a>
              </div>";
    }
}else{ echo "<p style='text-align:center; color:#333;'>You have not registered for any events yet.</p>"; }
?>
</div>
</div>
</section>
</body>
</html>
