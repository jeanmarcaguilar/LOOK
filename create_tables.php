<?php
require 'db_connect.php';

try {
    // Create the database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS look_system");
    $pdo->exec("USE look_system");
    
    // Create students table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS students (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id_number VARCHAR(20) UNIQUE NOT NULL,
            full_name VARCHAR(100) NOT NULL,
            course_year VARCHAR(50),
            contact_email VARCHAR(100),
            contact_phone VARCHAR(20),
            qr_token VARCHAR(64) UNIQUE NOT NULL,
            registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Create items table (unified for lost and found)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            item_name VARCHAR(100) NOT NULL,
            category VARCHAR(50),
            description TEXT,
            image_path VARCHAR(255),
            status ENUM('lost', 'found', 'claimed') DEFAULT 'lost',
            location_found VARCHAR(100),
            date_reported TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            finder_id INT,
            owner_student_id INT,
            FOREIGN KEY (owner_student_id) REFERENCES students(id) ON DELETE SET NULL
        )
    ");
    
    // Create notifications table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_target VARCHAR(100),
            message TEXT,
            is_read BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Create users table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            full_name VARCHAR(100) NOT NULL,
            role ENUM('admin', 'student') NOT NULL,
            student_id INT NULL,
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            last_login TIMESTAMP NULL,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE SET NULL
        )
    ");
    
    // Insert default admin user if not exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = 'admin'");
    $stmt->execute();
    $adminExists = $stmt->fetchColumn();
    
    if (!$adminExists) {
        $insertStmt = $pdo->prepare("
            INSERT INTO users (username, email, password_hash, full_name, role) VALUES 
            ('admin', 'admin@look.com', '\$2y\$10\$tx6GNbXJ0keBoqoXPAuMFudH9IuuZnmPvgxClosN7iF0hVNB7N8bu', 'System Administrator', 'admin')
        ");
        $insertStmt->execute();
    }
    
    // Insert sample missing items if none exist
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM items WHERE status = 'lost'");
    $stmt->execute();
    $lostItemsExist = $stmt->fetchColumn();
    
    if (!$lostItemsExist) {
        $sampleItems = [
            [
                'item_name' => 'iPhone 13 Pro',
                'category' => 'Electronics',
                'description' => 'Black iPhone 13 Pro with blue case, screen cracked but still working. Contains photos and important contacts.',
                'location_found' => 'Library - Study Area',
                'status' => 'lost',
                'date_reported' => '2024-01-15 10:30:00'
            ],
            [
                'item_name' => 'Silver Wallet',
                'category' => 'Wallet/Purse',
                'description' => 'Brown leather wallet with silver clasp, contains student ID, credit cards, and cash.',
                'location_found' => 'Cafeteria',
                'status' => 'lost',
                'date_reported' => '2024-01-14 14:20:00'
            ],
            [
                'item_name' => 'Car Keys',
                'category' => 'Keys',
                'description' => 'Toyota car keys with red keychain and small silver key. Remote control included.',
                'location_found' => 'Parking Lot B',
                'status' => 'lost',
                'date_reported' => '2024-01-13 09:15:00'
            ],
            [
                'item_name' => 'Textbook - Calculus',
                'category' => 'Books',
                'description' => 'Calculus textbook with blue cover, some highlighting inside. Author: James Stewart.',
                'location_found' => 'Math Building - Room 203',
                'status' => 'lost',
                'date_reported' => '2024-01-12 16:45:00'
            ],
            [
                'item_name' => 'Gold Necklace',
                'category' => 'Jewelry',
                'description' => 'Gold chain necklace with small heart pendant. Very sentimental value.',
                'location_found' => 'Gym - Locker Room',
                'status' => 'lost',
                'date_reported' => '2024-01-11 11:30:00'
            ]
        ];
        
        foreach ($sampleItems as $item) {
            $insertStmt = $pdo->prepare("
                INSERT INTO items (item_name, category, description, location_found, status, date_reported) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $insertStmt->execute([
                $item['item_name'],
                $item['category'],
                $item['description'],
                $item['location_found'],
                $item['status'],
                $item['date_reported']
            ]);
        }
    }
    
    echo "Database tables created successfully!";
    
} catch (PDOException $e) {
    echo "Error creating database tables: " . $e->getMessage();
}
?>
