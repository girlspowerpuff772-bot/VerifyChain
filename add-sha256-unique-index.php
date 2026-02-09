<?php
/**
 * Index Creation Script: Add UNIQUE constraint on SHA-256 hash
 * 
 * Usage:
 *   php add-sha256-unique-index.php
 * 
 * This script adds a database-level unique constraint on sha256_hash
 * to prevent duplicate uploads at the database layer.
 */

require_once __DIR__ . '/../config/database.php';

echo "=== Creating SHA-256 Unique Index ===\n\n";

try {
    $pdo = getDBConnection();
    
    // Check if index already exists
    echo "[1] Checking if index already exists...\n";
    $stmt = $pdo->query("
        SELECT COUNT(*) as cnt
        FROM INFORMATION_SCHEMA.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = 'documents'
        AND INDEX_NAME = 'idx_sha256_unique'
    ");
    $exists = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'] > 0;
    
    if ($exists) {
        echo "✓ Index 'idx_sha256_unique' already exists.\n";
    } else {
        echo "[2] Creating UNIQUE index on sha256_hash...\n";
        
        // Create unique index with NULL-safe behavior
        // In MySQL, NULL != NULL, so multiple NULLs are allowed
        try {
            $pdo->exec('
                ALTER TABLE documents
                ADD UNIQUE INDEX idx_sha256_unique (sha256_hash)
            ');
            echo "✓ Unique index created successfully.\n\n";
            echo "Index details:\n";
            echo "  - Table: documents\n";
            echo "  - Column: sha256_hash\n";
            echo "  - Type: UNIQUE (enforces no duplicates, but allows multiple NULLs)\n";
            echo "  - Behavior: Any INSERT/UPDATE with duplicate non-NULL sha256_hash will fail\n";
            
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                echo "❌ Cannot create index: Duplicate SHA-256 hashes already exist.\n";
                echo "   Please manually review and consolidate duplicates first.\n";
                echo "   Run: php migrate-sha256-hashes.php to see duplicates.\n";
                exit(1);
            } else {
                throw $e;
            }
        }
    }
    
    // Verify index
    echo "\n[3] Verifying index creation...\n";
    $stmt = $pdo->query("
        SELECT * FROM INFORMATION_SCHEMA.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = 'documents'
        AND COLUMN_NAME = 'sha256_hash'
    ");
    $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($stats as $stat) {
        echo "  ✓ Index: {$stat['INDEX_NAME']}\n";
        echo "    Unique: " . ($stat['NON_UNIQUE'] == 0 ? 'Yes' : 'No') . "\n";
        echo "    Column: {$stat['COLUMN_NAME']}\n";
        echo "    Seq: {$stat['SEQ_IN_INDEX']}\n";
    }
    
    echo "\n=== INDEX CREATION COMPLETE ===\n";
    echo "Database is now protected against duplicate uploads.\n";
    echo "\nNext steps:\n";
    echo "  1. Update api/upload.php to use global duplicate check.\n";
    echo "  2. Test uploads and error handling.\n";
    echo "  3. Deploy to production.\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}

?>
