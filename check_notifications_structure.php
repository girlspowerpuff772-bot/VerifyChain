<?php
/**
 * Check notifications table structure
 */
require_once __DIR__ . '/config/database.php';

try {
    $pdo = getDBConnection();
    
    // Get table structure
    $stmt = $pdo->query("DESCRIBE notifications");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "=== NOTIFICATIONS TABLE STRUCTURE ===\n";
    foreach ($columns as $col) {
        echo "Field: {$col['Field']}\n";
        echo "  Type: {$col['Type']}\n";
        echo "  Null: {$col['Null']}\n";
        echo "  Key: {$col['Key']}\n";
        echo "  Default: {$col['Default']}\n";
        echo "  Extra: {$col['Extra']}\n";
        echo "\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
