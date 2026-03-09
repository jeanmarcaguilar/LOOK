<?php
require 'db_connect.php';

try {
    echo "Adding finder columns to items table...\n";
    
    // Add finder_name column
    $pdo->exec("ALTER TABLE items ADD COLUMN finder_name VARCHAR(100) AFTER finder_id");
    echo "Added finder_name column\n";
    
    // Add finder_contact column  
    $pdo->exec("ALTER TABLE items ADD COLUMN finder_contact VARCHAR(50) AFTER finder_name");
    echo "Added finder_contact column\n";
    
    // Add finder_email column
    $pdo->exec("ALTER TABLE items ADD COLUMN finder_email VARCHAR(100) AFTER finder_contact");
    echo "Added finder_email column\n";
    
    echo "All finder columns added successfully!\n";
    
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Column already exists: " . $e->getMessage() . "\n";
    } else {
        echo "Error adding column: " . $e->getMessage() . "\n";
    }
}
?>
