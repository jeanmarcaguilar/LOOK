<?php
require 'auth_helper.php';
requireRole('admin');

require 'db_connect.php';

$token = $_GET['token'] ?? '';

if (empty($token)) {
    die("Invalid QR Code.");
}

// Fetch student info based on QR Token
$stmt = $pdo->prepare("SELECT * FROM students WHERE qr_token = ?");
$stmt->execute([$token]);
$student = $stmt->fetch();

if ($student) {
    // Item Found Logic: Create a 'Found' entry linked to this owner automatically
    // In a real scenario, the finder would fill out a form first, but scanning auto-links the owner.
    
    echo "<h1>Item Identified!</h1>";
    echo "<p>This item belongs to a registered student of this institution.</p>";
    
    // Privacy Protection: Mask details
    $masked_name = substr($student['full_name'], 0, 3) . "***";
    $masked_contact = "Hidden for privacy";
    
    echo "<div style='border: 1px solid #ccc; padding: 20px;'>";
    echo "<h3>Owner Details (Partial):</h3>";
    echo "<p><strong>Name:</strong> $masked_name</p>";
    echo "<p><strong>ID:</strong> " . substr($student['student_id_number'], 0, 4) . "****</p>";
    echo "<p><strong>Status:</strong> Pending Verification</p>";
    
    echo "<hr>";
    echo "<h4>Are you the finder?</h4>";
    echo "<form action='claim_process.php' method='POST'>";
    echo "<input type='hidden' name='owner_id' value='" . $student['id'] . "'>";
    echo "<input type='hidden' name='token' value='$token'>";
    echo "<label>Your Name (Finder):</label><br>";
    echo "<input type='text' name='finder_name' required><br>";
    echo "<label>Where did you find it?</label><br>";
    echo "<input type='text' name='location' required><br>";
    echo "<button type='submit'>Submit Found Item Report</button>";
    echo "</form>";
    echo "</div>";
    
    // Send Notification to Admin/Guidance
    $notif_stmt = $pdo->prepare("INSERT INTO notifications (user_target, message) VALUES ('admin', 'New item scanned with QR. Owner: " . $student['full_name'] . "')");
    $notif_stmt->execute();

} else {
    echo "<h1>Unknown Item</h1><p>This QR code is not registered in the LOOK system.</p>";
}
?>