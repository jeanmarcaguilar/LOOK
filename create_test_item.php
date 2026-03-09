<?php
require 'db_connect.php';

// Create a test student
$student_stmt = $pdo->prepare("INSERT INTO students (student_id_number, full_name, contact_email, qr_token) VALUES (?, ?, ?, ?, ?)");
$student_stmt->execute(['TEST001', 'Test Student', 'test.student@look.com', uniqid('test_token_' . time())]);

// Create a test missing item linked to this student
$item_stmt = $pdo->prepare("
    INSERT INTO items 
    (item_name, description, location_found, category, status, owner_student_id, date_reported) 
    VALUES (?, ?, ?, ?, 'lost', ?, NOW())
");
$item_stmt->execute([
    'Test iPhone 13', 
    'Black iPhone 13 Pro with cracked screen', 
    'Library - Study Area', 
    'Electronics', 
    1, // This links to the student we just created
    NOW()
]);

$item_id = $pdo->lastInsertId();

echo "Created test item with ID: $item_id\n";
echo "Created student with ID: " . $pdo->lastInsertId() . "\n";
echo "Now test the 'I found this' functionality on this item.\n";
?>
