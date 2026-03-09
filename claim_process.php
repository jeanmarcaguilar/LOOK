<?php
require 'auth_helper.php';
requireRole('admin');

require 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $owner_id = $_POST['owner_id'] ?? $_POST['student_id'] ?? null;
    $finder_name = $_POST['finder_name'];
    $location = $_POST['location'];
    $item_description = $_POST['item_description'] ?? 'Found via QR Scan';
    $is_ajax = isset($_POST['ajax']) && $_POST['ajax'] === 'true';
    
    if (!$owner_id || !$finder_name || !$location) {
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Missing required fields']);
            exit;
        } else {
            die("Error: Missing required fields");
        }
    }
    
    try {
        // 1. Record the Found Item
        $stmt = $pdo->prepare("INSERT INTO items (item_name, category, description, status, location_found, owner_student_id) VALUES ('QR Tagged Item', 'General', ?, 'found', ?, ?)");
        $stmt->execute([$item_description, $location, $owner_id]);
        
        // 2. Get Owner Email for Notification
        $owner_stmt = $pdo->prepare("SELECT contact_email, full_name FROM students WHERE id = ?");
        $owner_stmt->execute([$owner_id]);
        $owner = $owner_stmt->fetch();
        
        if (!$owner) {
            if ($is_ajax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Student not found']);
                exit;
            } else {
                die("Error: Student not found");
            }
        }
        
        // 3. Create Notification Entry
        $msg = "Good news! An item tagged with your QR code was found at $location by $finder_name. Please visit the Guidance Office to claim it.";
        $notif_stmt = $pdo->prepare("INSERT INTO notifications (user_target, message) VALUES (?, ?)");
        $notif_stmt->execute([$owner['contact_email'], $msg]);
        
        // In a real app, send an actual email here using mail() or PHPMailer
        // mail($owner['contact_email'], "LOOK: Item Found", $msg);
        
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Found item reported successfully']);
            exit;
        } else {
            echo "<h1>Report Submitted!</h1>";
            echo "<p>Thank you, $finder_name. The owner (" . $owner['full_name'] . ") has been notified via the system.</p>";
            echo "<p>Please bring the item to the Guidance Office for final verification.</p>";
        }
        
    } catch (PDOException $e) {
        error_log("Error in claim_process: " . $e->getMessage());
        
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Database error']);
            exit;
        } else {
            die("Error: Database error occurred");
        }
    }
}
?>