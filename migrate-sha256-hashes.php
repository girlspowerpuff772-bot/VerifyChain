<?php
/**
 * Migration Script: Populate missing SHA-256 hashes and report duplicates
 * 
 * Usage:
 *   php migrate-sha256-hashes.php
 * 
 * This script:
 *   1. Computes SHA-256 hashes for documents with NULL/empty sha256_hash but valid local_file_path
 *   2. Reports all documents grouped by hash (to identify duplicates)
 *   3. Lists any documents that cannot be hashed (missing local file or no path)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

echo "=== SHA-256 Hash Migration & Duplicate Report ===\n\n";

try {
    $pdo = getDBConnection();
    
    // Step 1: Find documents needing hash computation
    echo "[1] Finding documents with missing SHA-256 hashes...\n";
    $stmt = $pdo->query('
        SELECT id, document_name, local_file_path, sha256_hash, uploaded_by, uploaded_by_type
        FROM documents
        WHERE (sha256_hash IS NULL OR sha256_hash = "")
        AND local_file_path IS NOT NULL
        AND local_file_path != ""
        ORDER BY id
    ');
    $toHash = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Found " . count($toHash) . " documents needing hash computation.\n\n";
    
    // Step 2: Compute hashes
    if (count($toHash) > 0) {
        echo "[2] Computing SHA-256 hashes from local files...\n";
        $updated = 0;
        $notFound = 0;
        $errors = [];
        
        foreach ($toHash as $doc) {
            $filePath = __DIR__ . '/../' . $doc['local_file_path'];
            if (file_exists($filePath)) {
                $hash = hash_file('sha256', $filePath);
                if ($hash) {
                    $updateStmt = $pdo->prepare('UPDATE documents SET sha256_hash = ? WHERE id = ?');
                    $updateStmt->execute([$hash, $doc['id']]);
                    echo "  ✓ ID {$doc['id']}: {$doc['document_name']} → " . substr($hash, 0, 16) . "...\n";
                    $updated++;
                } else {
                    $errors[] = "ID {$doc['id']}: {$doc['document_name']} - hash_file failed";
                }
            } else {
                echo "  ✗ ID {$doc['id']}: {$doc['document_name']} - local file not found at {$doc['local_file_path']}\n";
                $notFound++;
            }
        }
        
        echo "\nResults: $updated hashed, $notFound files not found.\n";
        if (count($errors) > 0) {
            echo "Errors:\n";
            foreach ($errors as $err) {
                echo "  - $err\n";
            }
        }
        echo "\n";
    }
    
    // Step 3: Report all hashes and identify duplicates
    echo "[3] Analyzing all documents by SHA-256 hash...\n";
    $stmt = $pdo->query('
        SELECT sha256_hash, COUNT(*) as count, GROUP_CONCAT(id ORDER BY id) as doc_ids, GROUP_CONCAT(document_name ORDER BY id SEPARATOR " | ") as names
        FROM documents
        WHERE sha256_hash IS NOT NULL AND sha256_hash != ""
        GROUP BY sha256_hash
        ORDER BY count DESC
    ');
    $hashes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Total unique SHA-256 hashes: " . count($hashes) . "\n";
    echo "Total documents with hashes: " . $pdo->query('SELECT COUNT(*) FROM documents WHERE sha256_hash IS NOT NULL AND sha256_hash != ""')->fetchColumn() . "\n\n";
    
    echo "=== DUPLICATES DETECTED ===\n";
    $duplicateCount = 0;
    $duplicateGroupsCount = 0;
    foreach ($hashes as $h) {
        if ($h['count'] > 1) {
            $duplicateGroupsCount++;
            $duplicateCount += $h['count'];
            echo "\nHash: {$h['sha256_hash']}\n";
            echo "  Count: {$h['count']} documents\n";
            echo "  Document IDs: {$h['doc_ids']}\n";
            echo "  Names: {$h['names']}\n";
        }
    }
    
    if ($duplicateGroupsCount === 0) {
        echo "\n✓ No duplicates found!\n";
    } else {
        echo "\n\n⚠️  Found $duplicateGroupsCount duplicate groups containing $duplicateCount total documents.\n";
    }
    
    // Step 4: Report documents without hashes
    echo "\n=== DOCUMENTS WITHOUT SHA-256 HASH ===\n";
    $stmt = $pdo->query('
        SELECT id, document_name, local_file_path, uploaded_by, uploaded_by_type
        FROM documents
        WHERE sha256_hash IS NULL OR sha256_hash = ""
        ORDER BY id
    ');
    $noHash = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($noHash) > 0) {
        echo "Found " . count($noHash) . " documents without SHA-256 hash:\n";
        foreach ($noHash as $doc) {
            $reason = (empty($doc['local_file_path'])) ? "no local_file_path" : "local file missing or hash_file failed";
            echo "  ID {$doc['id']}: {$doc['document_name']} ({$reason})\n";
        }
    } else {
        echo "✓ All documents have SHA-256 hashes!\n";
    }
    
    echo "\n=== MIGRATION COMPLETE ===\n";
    echo "Next steps:\n";
    echo "  1. Review duplicates above and decide on consolidation policy.\n";
    echo "  2. Run: php scripts/add-sha256-unique-index.php\n";
    echo "  3. Update api/upload.php to use global duplicate check.\n";
    echo "  4. Test and deploy.\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}

?>
