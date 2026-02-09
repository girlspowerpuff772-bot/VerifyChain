<?php
require_once __DIR__ . '/config/database.php';

echo "<h2>Checking audit_logs table...</h2>\n";

try {
    $pdo = getDBConnection();
    
    // Check if table exists
    $result = $pdo->query("SHOW TABLES LIKE 'audit_logs'");
    if ($result->rowCount() > 0) {
        echo "<p style='color: green;'>✓ audit_logs table exists</p>\n";
        
        // Show table structure
        $columns = $pdo->query("SHOW COLUMNS FROM audit_logs")->fetchAll();
        echo "<h3>Table Structure:</h3>\n";
        echo "<table border='1'>\n";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>\n";
        foreach ($columns as $col) {
            echo "<tr><td>{$col['Field']}</td><td>{$col['Type']}</td><td>{$col['Null']}</td><td>{$col['Key']}</td></tr>\n";
        }
        echo "</table>\n";
        
        // Test insert
        echo "<h3>Testing Insert:</h3>\n";
        $testStmt = $pdo->prepare("
            INSERT INTO audit_logs (user_id, user_type, action, description) 
            VALUES (?, 'admin', 'TEST', 'Test entry')
        ");
        $testStmt->execute([1]);
        echo "<p style='color: green;'>✓ Test insert successful</p>\n";
        
        // Remove test entry
        $pdo->exec("DELETE FROM audit_logs WHERE action = 'TEST'");
        echo "<p>✓ Test entry removed</p>\n";
        
    } else {
        echo "<p style='color: red;'>✗ audit_logs table does not exist</p>\n";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>\n";
}
?>
