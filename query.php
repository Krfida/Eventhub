<?php
include 'config.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $update = $conn->prepare("UPDATE student_queries SET is_read = 1 WHERE id = ?");
    $update->bind_param("i", $id);
    $update->execute();
}

header("Location: coordinator.php");
exit;
?>
