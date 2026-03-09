<?php
require 'db_connect.php';

try {
    // Add finder information columns to items table
    $alter_sql = "
        ALTER TABLE items 
        ADD COLUMN finder_name VARCHAR(100) AFTER finder_id,
        ADD COLUMN finder_contact VARCHAR(50) AFTER finder_name,
        ADD COLUMN finder_email VARCHAR(100) AFTER finder_contact,
        ADD COLUMN owner_name VARCHAR(100) AFTER owner_student_id,
        ADD COLUMN owner_contact VARCHAR(50) AFTER owner_name,
        ADD COLUMN owner_email VARCHAR(100) AFTER owner_contact
    ";
    
    $pdo->exec($alter_sql);
    echo "Successfully added finder and owner information columns to items table.";
    
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Columns already exist. No changes needed.";
    } else {
        echo "Error adding columns: " . $e->getMessage();
    }
}
?>
