<?php
session_start();
require_once 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get form data
$studentId = $_POST['student_id'] ?? '';
$fullName = $_POST['full_name'] ?? '';
$studentIdNumber = $_POST['student_id_number'] ?? '';
$courseYear = $_POST['course_year'] ?? '';
$contactPhone = $_POST['contact_phone'] ?? '';
$contactEmail = $_POST['contact_email'] ?? '';

// Validate required fields
if (empty($studentId) || empty($fullName) || empty($studentIdNumber) || empty($contactEmail)) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
    exit;
}

// Validate email
if (!filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address']);
    exit;
}

try {
    // Check if student ID number already exists for another student
    $stmt = $pdo->prepare("SELECT id FROM students WHERE student_id_number = ? AND id != ?");
    $stmt->execute([$studentIdNumber, $studentId]);
    if ($stmt->fetch()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Student ID number already exists']);
        exit;
    }
    
    // Check if email already exists for another student
    $stmt = $pdo->prepare("SELECT id FROM students WHERE contact_email = ? AND id != ?");
    $stmt->execute([$contactEmail, $studentId]);
    if ($stmt->fetch()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Email address already exists']);
        exit;
    }
    
    // Update student
    $stmt = $pdo->prepare("
        UPDATE students 
        SET full_name = ?, student_id_number = ?, course_year = ?, contact_phone = ?, contact_email = ?
        WHERE id = ?
    ");
    $result = $stmt->execute([$fullName, $studentIdNumber, $courseYear, $contactPhone, $contactEmail, $studentId]);
    
    if ($result) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Student updated successfully']);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Failed to update student']);
    }
    
} catch (PDOException $e) {
    error_log("Error updating student: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>
