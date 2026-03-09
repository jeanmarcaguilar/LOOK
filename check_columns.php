<?php
require 'db_connect.php';

echo "Checking database columns...\n";

try {
    // Get column information for items table
    $stmt = $pdo->prepare("DESCRIBE items");
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Current columns in items table:\n";
    foreach ($columns as $column) {
        echo "- " . $column['Field'] . " (" . $column['Type'] . ")\n";
    }
    
    // Check if finder columns exist
    $finder_columns = ['finder_name', 'finder_contact', 'finder_email'];
    $owner_columns = ['owner_name', 'owner_contact', 'owner_email'];
    
    echo "\nChecking required columns:\n";
    foreach ($finder_columns as $col) {
        $exists = false;
        foreach ($columns as $column) {
            if ($column['Field'] === $col) {
                $exists = true;
                break;
            }
        }
        echo "- $col: " . ($exists ? "EXISTS" : "MISSING") . "\n";
    }
    
    foreach ($owner_columns as $col) {
        $exists = false;
        foreach ($columns as $column) {
            if ($column['Field'] === $col) {
                $exists = true;
                break;
            }
        }
        echo "- $col: " . ($exists ? "EXISTS" : "MISSING") . "\n";
    }
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
