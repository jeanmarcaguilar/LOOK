<?php
session_start();
$_SESSION['user_id'] = 1; // Simulate logged in user
$_GET['id'] = 3; // Test with existing student ID

require_once 'get_student_details.php';
?>
