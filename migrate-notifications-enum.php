<?php
/**
 * Migrate notifications table to support faculty notifications
 */
require_once __DIR__ . '/../config/database.php';

try {
    $pdo = getDBConnection();
    
    echo "Altering notifications table to add new notification types...\n";
    
    // Add faculty notification types to ENUM
    $sql = "ALTER TABLE notifications MODIFY COLUMN type ENUM(
        'download_request',
        'download_approved', 
        'download_rejected',
        'system',
        'faculty_document_upload',
        'faculty_sync_request'
    ) NOT NULL";
    
    $pdo->exec($sql);
    echo "✓ Successfully updated notifications table\n";
    
    // Also update user_type enum to include 'faculty'
    $sql2 = "ALTER TABLE notifications MODIFY COLUMN user_type ENUM('admin','student','faculty') NOT NULL";
    $pdo->exec($sql2);
    echo "✓ Successfully updated user_type enum\n";
    
    // Verify the structure
    echo "\nVerifying new structure...\n";
    $stmt = $pdo->query("DESCRIBE notifications");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($columns as $col) {
        if ($col['Field'] === 'type') {
            echo "Type column: {$col['Type']}\n";
        }
        if ($col['Field'] === 'user_type') {
            echo "User_type column: {$col['Type']}\n";
        }
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    die();
}
