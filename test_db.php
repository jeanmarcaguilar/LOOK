<?php
require_once 'db_connect.php';

echo "Testing database connection...\n";

try {
    // Test basic connection
    $stmt = $pdo->query("SELECT 1");
    echo "✓ Database connection successful\n";
    
    // Test if students table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'students'");
    if ($stmt->rowCount() > 0) {
        echo "✓ Students table exists\n";
        
        // Test table structure
        $stmt = $pdo->query("DESCRIBE students");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "✓ Students table columns:\n";
        foreach ($columns as $column) {
            echo "  - {$column['Field']} ({$column['Type']})\n";
        }
        
        // Test if there are any students
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM students");
        $count = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "✓ Total students: {$count['count']}\n";
        
        // Test a sample query
        if ($count['count'] > 0) {
            $stmt = $pdo->query("SELECT id, full_name, student_id_number FROM students LIMIT 1");
            $student = $stmt->fetch(PDO::FETCH_ASSOC);
            echo "✓ Sample student: ID {$student['id']} - {$student['full_name']} ({$student['student_id_number']})\n";
        }
        
    } else {
        echo "✗ Students table does not exist\n";
    }
    
} catch (PDOException $e) {
    echo "✗ Database error: " . $e->getMessage() . "\n";
}
?>
