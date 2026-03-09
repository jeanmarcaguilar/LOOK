<?php
require 'auth_helper.php';
requireRole('admin');

require 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id = $_POST['student_id'];
    $full_name = $_POST['full_name'];
    $course = $_POST['course'];
    $email = $_POST['email'];
    
    // Generate a unique secure token for the QR Code
    $qr_token = bin2hex(random_bytes(16)); 

    $stmt = $pdo->prepare("INSERT INTO students (student_id_number, full_name, course_year, contact_email, qr_token) VALUES (?, ?, ?, ?, ?)");
    
    if ($stmt->execute([$student_id, $full_name, $course, $email, $qr_token])) {
        echo "<h3>Student Registered Successfully!</h3>";
        echo "<p>Name: $full_name</p>";
        echo "<p>QR Token: $qr_token</p>";
        
        // In a real system, use a library like 'phpqrcode' to generate the image here
        // Example URL structure for the QR: yoursite.com/scan.php?token=XYZ
        $qr_url = "http://yourwebsite.com/scan.php?token=" . $qr_token;
        
        echo "<img src='https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=$qr_url' alt='Student QR Code'>";
        echo "<p><strong>Instruction:</strong> Print this QR code and give it to the student to stick on their items.</p>";
    } else {
        echo "Error registering student.";
    }
}
?>

<!-- Simple Form for Guidance -->
<form method="POST">
    <input type="text" name="student_id" placeholder="Student ID Number" required><br>
    <input type="text" name="full_name" placeholder="Full Name" required><br>
    <input type="text" name="course" placeholder="Course & Year"><br>
    <input type="email" name="email" placeholder="Email Address"><br>
    <button type="submit">Register & Generate QR</button>
</form>