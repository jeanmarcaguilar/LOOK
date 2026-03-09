<?php
session_start();
require_once 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Get student ID or token from request
$studentId = null;
$token = null;

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $studentId = $_GET['id'];
} elseif (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = $_GET['token'];
} else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid student ID or token']);
    exit;
}

try {
    // Fetch student details by ID or token
    if ($studentId) {
        $stmt = $pdo->prepare("
            SELECT s.*, 
                   COUNT(i.id) as items_count,
                   COUNT(CASE WHEN i.status = 'lost' THEN 1 END) as lost_items_count
            FROM students s
            LEFT JOIN items i ON s.id = i.owner_student_id
            WHERE s.id = ?
            GROUP BY s.id
        ");
        $stmt->execute([$studentId]);
    } else {
        $stmt = $pdo->prepare("
            SELECT s.*, 
                   COUNT(i.id) as items_count,
                   COUNT(CASE WHEN i.status = 'lost' THEN 1 END) as lost_items_count
            FROM students s
            LEFT JOIN items i ON s.id = i.owner_student_id
            WHERE s.qr_token = ?
            GROUP BY s.id
        ");
        $stmt->execute([$token]);
    }
    
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$student) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Student not found']);
        exit;
    }

    // Return student data as JSON
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'student' => [
            'id' => $student['id'],
            'full_name' => $student['full_name'],
            'student_id_number' => $student['student_id_number'],
            'course_year' => $student['course_year'],
            'contact_email' => $student['contact_email'],
            'contact_phone' => $student['contact_phone'],
            'qr_token' => $student['qr_token'],
            'registered_at' => $student['registered_at'],
            'items_count' => (int)$student['items_count'],
            'lost_items_count' => (int)$student['lost_items_count']
        ]
    ]);

} catch (PDOException $e) {
    error_log("Error fetching student details: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
