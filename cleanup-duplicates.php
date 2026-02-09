<?php
/**
 * Cleanup Script: Remove duplicate documents (keep first, delete duplicates)
 * 
 * This removes the following duplicate document IDs:
 * - 113 (duplicate of 112 - FDD.jpg)
 * - 105 (duplicate of 101 - emo/ghjawa.docx)
 * - 115 (duplicate of 114 - FDN.jpg)
 * - 108 (duplicate of 99 - Chapter II)
 * - 109 (duplicate of 84 - Blockchain System paper)
 */

require_once __DIR__ . '/../config/database.php';

echo "=== Removing Duplicate Documents ===\n\n";

try {
    $pdo = getDBConnection();
    
    // IDs to delete (keeping the first one in each duplicate pair)
    $idsToDelete = [113, 105, 115, 108, 109];
    
    foreach ($idsToDelete as $id) {
        // Get document info before deletion
        $stmt = $pdo->prepare('SELECT id, document_name, document_control_id FROM documents WHERE id = ?');
        $stmt->execute([$id]);
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($doc) {
            // Delete the document
            $deleteStmt = $pdo->prepare('DELETE FROM documents WHERE id = ?');
            $deleteStmt->execute([$id]);
            echo "✓ Deleted ID {$id}: {$doc['document_name']}\n";
        }
    }
    
    echo "\n=== Cleanup Complete ===\n";
    echo "Deleted 5 duplicate documents.\n\n";
    
    // Show remaining documents summary
    $remaining = $pdo->query('SELECT COUNT(*) FROM documents')->fetchColumn();
    echo "Remaining documents in system: $remaining\n";
    
    echo "\nNext step:\n";
    echo "  Run: C:\\xampp\\php\\php.exe scripts/add-sha256-unique-index.php\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}

?>
