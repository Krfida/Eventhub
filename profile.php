<?php
session_start();
include 'config.php';

if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}

// Fetch student info using session name
$user_res = $conn->query("SELECT * FROM users WHERE name='{$_SESSION['user']}' AND role='student' LIMIT 1");
if($user_res && $user_res->num_rows > 0){
    $user = $user_res->fetch_assoc();
    $email = $user['email'];
} else {
    die("<h2 style='text-align:center; color:red;'>User profile not found. Please check your login credentials.</h2>");
}

// Handle password update
if(isset($_POST['update'])){
    $new_pass = $_POST['password'];
    if(!empty($new_pass)){
        $conn->query("UPDATE users SET password='$new_pass' WHERE email='$email'");
        echo "<script>alert('Password updated successfully!');</script>";
    }
}

// Handle query submission
if(isset($_POST['submit_query'])){
    $query_text = trim($_POST['query_text']);
    if(!empty($query_text)){
        $stmt = $conn->prepare("INSERT INTO student_queries (student_email, message) VALUES (?, ?)");
        if($stmt){
            $stmt->bind_param("ss", $email, $query_text);
            $stmt->execute();
            echo "<script>alert('Query submitted successfully! Coordinators will check it.');</script>";
        } else {
            echo "<script>alert('Error preparing SQL statement.');</script>";
        }
    }
}

// Fetch registered events
$my_registrations = $conn->query("SELECT e.title, e.description, e.date 
                                  FROM registrations r
                                  JOIN events e ON r.event_id = e.id
                                  WHERE r.email='$email'");
$reg_count = $my_registrations->num_rows;

// Fetch student queries
$my_queries = $conn->query("SELECT * FROM student_queries WHERE student_email='$email' ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Profile - EventHub</title>
<link rel="stylesheet" href="style.css">
<style>
body { font-family:'Poppins', sans-serif; background:#FFDAB9; margin:0; padding:0; }
nav { background:#FF8C42; color:white; display:flex; justify-content:space-between; align-items:center; padding:15px 50px; box-shadow:0 4px 8px rgba(0,0,0,0.1);}
nav h2 { margin:0;}
nav ul { list-style:none; display:flex; gap:20px; margin:0; padding:0;}
nav ul li a { color:white; text-decoration:none; font-weight:500;}
nav ul li a:hover { text-decoration:underline;}

.profile-container { max-width:800px; margin:60px auto; background:#FFE5B4; padding:30px; border-radius:15px; box-shadow:0 4px 15px rgba(0,0,0,0.1);}
.profile-container h1 { text-align:center; color:#333; margin-bottom:20px; }
.profile-container label { color: #000; font-weight: 500; } 
.profile-container input, .profile-container textarea { 
    width:100%; 
    padding:12px; 
    margin-bottom:20px; 
    border-radius:10px; 
    border:1px solid #FFB347; 
    font-size:16px; 
    color: #000; 
}
.profile-container textarea { resize:none; height:100px; }
.profile-container .btn { width:100%; padding:12px; background:#FF8C42; color:white; border:none; border-radius:10px; cursor:pointer; font-size:16px; }
.profile-container .btn:hover { background:#FF9933; }

.events-section, .queries-section { margin-top:30px; }
.events-section h2, .queries-section h2 { color:#FF8C42; margin-bottom:20px; text-align:center; }
.card-container, .query-card-container { display:grid; grid-template-columns:repeat(auto-fit, minmax(250px,1fr)); gap:20px; }
.card, .query-card { background:#FFDAB0; padding:20px; border-radius:15px; box-shadow:0 4px 10px rgba(0,0,0,0.1); transition: transform 0.2s ease, box-shadow 0.2s ease; }
.card:hover, .query-card:hover { transform: translateY(-5px); box-shadow:0 6px 15px rgba(0,0,0,0.15); }
.card h3, .query-card h3 { color:#FF8C42; margin-top:0; }
.card p, .query-card p { color:#000; line-height:1.5; } 
.card b, .query-card b { color:#FF8C42; }
.status-tick { color: green; font-weight:bold; margin-left:5px; }
</style>
</head>
<body>
<nav>
<h2>EventHub</h2>
<ul>
<li><a href="index.html">Home</a></li>
<li><a href="events.php">Dashboard</a></li>
<li><a href="profile.php">Profile</a></li>
<li style="margin-left:auto;"><span style="color:white; font-weight:500;">Hi, <?php echo $_SESSION['user']; ?></span> | <a href="logout.php" style="color:white;">Logout</a></li>
</ul>
</nav>

<section class="profile-container">
<h1>My Profile</h1>
<form method="POST">
<label>Name</label>
<input type="text" value="<?php echo htmlspecialchars($user['name']); ?>" readonly>
<label>Email</label>
<input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
<label>New Password</label>
<input type="password" name="password" placeholder="Enter new password">
<button type="submit" name="update" class="btn">Update Password</button>
</form>

<div class="events-section">
<h2>My Registered Events (<?php echo $reg_count; ?>)</h2>
<div class="card-container">
<?php
if($my_registrations && $my_registrations->num_rows > 0){
    while($row = $my_registrations->fetch_assoc()){
        echo "<div class='card'>
                <h3>".htmlspecialchars($row['title'])."</h3>
                <p>".htmlspecialchars($row['description'])."</p>
                <p><b>Date:</b> ".htmlspecialchars($row['date'])."</p>
              </div>";
    }
}else{
    echo "<p style='text-align:center; color:#333;'>You have not registered for any events yet.</p>";
}
?>
</div>
</div>

<!-- Help / Query Section -->
<div class="queries-section">
<h2>Submit a Query / Help Request</h2>
<form method="POST">
<textarea name="query_text" placeholder="Enter your question or doubt..." required></textarea>
<button type="submit" name="submit_query" class="btn">Send Query</button>
</form>

<h2>My Queries</h2>
<div class="query-card-container">
<?php
if($my_queries && $my_queries->num_rows > 0){
    while($q = $my_queries->fetch_assoc()){
        $status_display = ($q['is_read'] == 1) ? "<span class='status-tick'>&#10003; Read</span>" : "<span style='color:red;'>Unread</span>";
        echo "<div class='query-card'>
                <p>".htmlspecialchars($q['message'])."</p>
                <p><b>Status:</b> $status_display</p>
                <p><b>Submitted:</b> ".htmlspecialchars($q['created_at'])."</p>
              </div>";
    }
}else{
    echo "<p style='text-align:center; color:#333;'>No queries submitted yet.</p>";
}
?>
</div>
</div>

</section>
</body>
</html>
