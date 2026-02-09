<?php
/**
 * Migration Script: Push existing SHA-256 hashes to the new blockchain contract
 *
 * Usage (CLI):
 *   php scripts/migrate-sha256-to-blockchain.php            # normal run
 *   php scripts/migrate-sha256-to-blockchain.php --dry-run # simulate only
 *
 * Behaviour:
 *   - Finds documents that:
 *       * have a non-empty document_control_id
 *       * have a non-empty sha256_hash
 *       * have ipfs_hash present
 *       * are marked blockchain_synced = 1 (uploaded previously)
 *       * (optionally) are NOT yet marked blockchain_hash_synced = 1
 *   - Calls the Node.js backend /api/blockchain/upload endpoint with
 *     documentControlId, ipfsHash and sha256Hash so the new contract
 *     can store the SHA-256 hash on-chain.
 *   - Processes in small batches (default 10 per run).
 *   - Supports dry-run mode to preview without sending transactions.
 *
 * Notes:
 *   - This script assumes the Node.js backend is reachable at
 *     BACKEND_URL or http://localhost:3001.
 *   - If your documents table does not yet have blockchain_hash_synced,
 *     you can add it with:
 *       ALTER TABLE documents
 *         ADD COLUMN blockchain_hash_synced TINYINT(1) NOT NULL DEFAULT 0
 *         AFTER blockchain_synced;
 */

use PDO;

require_once __DIR__ . '/../config/database.php';

// --- CLI options ------------------------------------------------------------
$dryRun     = in_array('--dry-run', $argv, true);
$batchSize  = 10;
$sleepDelay = 2; // seconds between batches

echo "=== SHA-256 → Blockchain Migration ===\n";
echo "Dry run: " . ($dryRun ? 'YES' : 'NO') . "\n";

$pdo = getDBConnection();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Ensure blockchain_hash_synced column exists (best-effort, non-fatal)
try {
    $columnsStmt = $pdo->query("SHOW COLUMNS FROM documents LIKE 'blockchain_hash_synced'");
    if ($columnsStmt->rowCount() === 0) {
        echo "Info: 'blockchain_hash_synced' column not found. You may want to add it for tracking.\n";
    }
} catch (Throwable $e) {
    echo "Warning: unable to inspect documents table columns: " . $e->getMessage() . "\n";
}

// Resolve backend URL
$backendUrl = getenv('BACKEND_URL') ?: 'http://localhost:3001';
$uploadUrl  = rtrim($backendUrl, '/') . '/api/blockchain/upload';

echo "Using backend: {$backendUrl}\n\n";

$totalProcessed = 0;
$totalSucceeded = 0;
$totalFailed    = 0;

while (true) {
    // Select a batch of candidate documents
    $sql = "
        SELECT id, document_control_id, sha256_hash, ipfs_hash,
               blockchain_tx_hash, blockchain_synced,
               IFNULL(blockchain_hash_synced, 0) AS blockchain_hash_synced
        FROM documents
        WHERE blockchain_synced = 1
          AND document_control_id IS NOT NULL
          AND document_control_id != ''
          AND sha256_hash IS NOT NULL
          AND sha256_hash != ''
          AND ipfs_hash IS NOT NULL
          AND ipfs_hash != ''
          AND IFNULL(blockchain_hash_synced, 0) = 0
        ORDER BY id ASC
        LIMIT :limit
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limit', $batchSize, PDO::PARAM_INT);
    $stmt->execute();
    $docs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$docs) {
        echo "No more documents to migrate.\n";
        break;
    }

    echo "Processing batch of " . count($docs) . " documents...\n";

    foreach ($docs as $doc) {
        $totalProcessed++;
        $id   = (int) $doc['id'];
        $cid  = $doc['document_control_id'];
        $hash = $doc['sha256_hash'];
        $ipfs = $doc['ipfs_hash'];

        echo "[#{$id}] {$cid} | IPFS={$ipfs} | SHA-256={$hash}\n";

        // Basic SHA-256 validation before sending
        if (!preg_match('/^[a-f0-9]{64}$/i', $hash)) {
            echo "  -> Skipping (invalid SHA-256 format)\n";
            $totalFailed++;
            continue;
        }

        if ($dryRun) {
            echo "  -> DRY RUN: would call {$uploadUrl} with documentControlId={$cid}\n";
            $totalSucceeded++;
            continue;
        }

        $payload = json_encode([
            'documentControlId' => $cid,
            'ipfsHash'          => $ipfs,
            'sha256Hash'        => $hash,
        ]);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $uploadUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($payload),
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);

        $response  = curl_exec($ch);
        $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            echo "  -> ERROR: cURL error: {$curlError}\n";
            $totalFailed++;
            continue;
        }

        $data = json_decode($response, true);

        if ($httpCode !== 200 || !$data || empty($data['success'])) {
            $err = $data['message'] ?? $data['error'] ?? "HTTP {$httpCode}";
            echo "  -> ERROR: upload failed: {$err}\n";
            $totalFailed++;
            continue;
        }

        $tx = $data['transactionHash'] ?? null;
        echo "  -> OK: tx={$tx}\n";

        // Mark as hash-synced if column exists
        try {
            $update = $pdo->prepare("
                UPDATE documents
                SET blockchain_hash_synced = 1
                WHERE id = :id
            ");
            $update->bindValue(':id', $id, PDO::PARAM_INT);
            $update->execute();
        } catch (Throwable $e) {
            // Non-fatal if column doesn't exist
            echo "  -> Warning: could not mark blockchain_hash_synced for id {$id}: " . $e->getMessage() . "\n";
        }

        $totalSucceeded++;
    }

    echo "Batch complete. Sleeping {$sleepDelay}s before next batch...\n\n";
    sleep($sleepDelay);
}

echo "=== Migration Finished ===\n";
echo "Processed : {$totalProcessed}\n";
echo "Succeeded : {$totalSucceeded}\n";
echo "Failed    : {$totalFailed}\n";

if ($dryRun) {
    echo "Dry-run mode: no blockchain transactions were actually sent.\n";
}

<?php
/**
 * Migration Script: SHA-256 Hash to Blockchain
 * 
 * This script migrates existing documents that have blockchain_synced = TRUE
 * but no SHA-256 hash stored on the blockchain. It retrieves the SHA-256 hash
 * from the database and sends it to the blockchain as an update transaction.
 * 
 * Usage:
 * php scripts/migrate-sha256-to-blockchain.php [--dry-run] [--batch-size=10]
 * 
 * Options:
 * --dry-run     Preview changes without executing
 * --batch-size  Number of documents to process per batch (default: 10)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/blockchain.php';
require_once __DIR__ . '/../includes/BlockchainVerification.php';

class Sha256BlockchainMigrator {
    private $pdo;
    private $dryRun;
    private $batchSize;
    private $logFile;
    
    public function __construct($dryRun = false, $batchSize = 10) {
        $this->dryRun = $dryRun;
        $this->batchSize = $batchSize;
        $this->pdo = getPDO();
        $this->logFile = __DIR__ . '/../logs/sha256-migration-' . date('Y-m-d-H-i-s') . '.log';
        
        // Create logs directory if it doesn't exist
        $logDir = dirname($this->logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
    }
    
    /**
     * Main migration process
     */
    public function migrate() {
        $this->log("Starting SHA-256 to blockchain migration...");
        $this->log("Dry run: " . ($this->dryRun ? 'YES' : 'NO'));
        $this->log("Batch size: " . $this->batchSize);
        
        try {
            // Get documents that need migration
            $documentsToMigrate = $this->getDocumentsNeedingMigration();
            
            if (empty($documentsToMigrate)) {
                $this->log("No documents found needing migration.");
                return;
            }
            
            $totalDocuments = count($documentsToMigrate);
            $this->log("Found {$totalDocuments} documents needing migration.");
            
            // Process in batches
            $processed = 0;
            $successes = 0;
            $failures = 0;
            
            for ($i = 0; $i < $totalDocuments; $i += $this->batchSize) {
                $batch = array_slice($documentsToMigrate, $i, $this->batchSize);
                $batchNumber = floor($i / $this->batchSize) + 1;
                $totalBatches = ceil($totalDocuments / $this->batchSize);
                
                $this->log("Processing batch {$batchNumber} of {$totalBatches} (" . count($batch) . " documents)...");
                
                $batchResults = $this->processBatch($batch);
                
                $processed += count($batch);
                $successes += $batchResults['successes'];
                $failures += $batchResults['failures'];
                
                $this->log("Batch {$batchNumber} completed: {$batchResults['successes']} successes, {$batchResults['failures']} failures");
                
                // Add delay between batches to avoid overwhelming blockchain
                if (!$this->dryRun && $i + $this->batchSize < $totalDocuments) {
                    sleep(2); // 2 second delay between batches
                }
            }
            
            // Summary
            $this->log("\n" . str_repeat("=", 50));
            $this->log("MIGRATION SUMMARY");
            $this->log(str_repeat("=", 50));
            $this->log("Total documents processed: {$processed}");
            $this->log("Successful migrations: {$successes}");
            $this->log("Failed migrations: {$failures}");
            $this->log("Success rate: " . round(($successes / $processed) * 100, 2) . "%");
            
            if ($this->dryRun) {
                $this->log("\nDRY RUN COMPLETED - No actual changes made");
                $this->log("Run without --dry-run flag to execute migration.");
            } else {
                $this->log("\nMIGRATION COMPLETED");
                $this->log("Check blockchain for migrated hashes.");
            }
            
        } catch (Exception $e) {
            $this->log("Migration failed: " . $e->getMessage());
            $this->log("Stack trace: " . $e->getTraceAsString());
        }
    }
    
    /**
     * Get documents that need SHA-256 migration
     */
    private function getDocumentsNeedingMigration() {
        $sql = "
            SELECT d.id, d.document_control_id, d.sha256_hash, d.blockchain_tx_hash, d.ipfs_hash
            FROM documents d
            WHERE d.blockchain_synced = TRUE 
            AND d.sha256_hash IS NOT NULL 
            AND d.sha256_hash != ''
            AND d.document_control_id IS NOT NULL
            ORDER BY d.upload_date ASC
        ";
        
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Process a batch of documents
     */
    private function processBatch($documents) {
        $results = ['successes' => 0, 'failures' => 0, 'details' => []];
        
        foreach ($documents as $document) {
            $result = $this->migrateDocument($document);
            $results['details'][] = $result;
            
            if ($result['success']) {
                $results['successes']++;
            } else {
                $results['failures']++;
            }
        }
        
        return $results;
    }
    
    /**
     * Migrate a single document
     */
    private function migrateDocument($document) {
        $controlId = $document['document_control_id'];
        $sha256Hash = $document['sha256_hash'];
        
        $this->log("Processing document ID: {$document['id']}, Control ID: {$controlId}");
        
        try {
            // Check if hash already exists on blockchain
            $existingHash = $this->getBlockchainHash($controlId);
            
            if ($existingHash && $existingHash['success']) {
                $this->log("  SHA-256 hash already exists on blockchain: {$existingHash['hash']}");
                return [
                    'success' => true,
                    'action' => 'skipped',
                    'reason' => 'Hash already exists on blockchain',
                    'document_id' => $document['id'],
                    'control_id' => $controlId,
                    'hash' => $sha256Hash
                ];
            }
            
            if ($this->dryRun) {
                $this->log("  DRY RUN: Would upload SHA-256 hash to blockchain: {$sha256Hash}");
                return [
                    'success' => true,
                    'action' => 'dry_run',
                    'reason' => 'Dry run - would upload hash',
                    'document_id' => $document['id'],
                    'control_id' => $controlId,
                    'hash' => $sha256Hash
                ];
            }
            
            // Upload hash to blockchain via Node.js backend
            $uploadResult = $this->uploadHashToBlockchain($controlId, $sha256Hash);
            
            if ($uploadResult['success']) {
                $this->log("  Successfully uploaded SHA-256 hash to blockchain");
                $this->log("  Transaction hash: {$uploadResult['transaction_hash']}");
                
                return [
                    'success' => true,
                    'action' => 'uploaded',
                    'reason' => 'Hash uploaded to blockchain',
                    'document_id' => $document['id'],
                    'control_id' => $controlId,
                    'hash' => $sha256Hash,
                    'transaction_hash' => $uploadResult['transaction_hash']
                ];
            } else {
                $this->log("  Failed to upload SHA-256 hash: {$uploadResult['error']}");
                
                return [
                    'success' => false,
                    'action' => 'failed',
                    'reason' => $uploadResult['error'],
                    'document_id' => $document['id'],
                    'control_id' => $controlId,
                    'hash' => $sha256Hash
                ];
            }
            
        } catch (Exception $e) {
            $this->log("  Error processing document: " . $e->getMessage());
            
            return [
                'success' => false,
                'action' => 'error',
                'reason' => $e->getMessage(),
                'document_id' => $document['id'],
                'control_id' => $controlId,
                'hash' => $sha256Hash
            ];
        }
    }
    
    /**
     * Get existing hash from blockchain
     */
    private function getBlockchainHash($controlId) {
        try {
            $nodeJsUrl = 'http://localhost:3001/api/blockchain/document/' . urlencode($controlId) . '/hash';
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $nodeJsUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json'
            ]);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            
            if ($curlError) {
                return ['success' => false, 'error' => 'CURL error: ' . $curlError];
            }
            
            if ($httpCode === 200) {
                $data = json_decode($response, true);
                if ($data && isset($data['sha256Hash'])) {
                    return ['success' => true, 'hash' => $data['sha256Hash']];
                }
            }
            
            if ($httpCode === 404) {
                return ['success' => false, 'error' => 'Document not found on blockchain'];
            }
            
            return ['success' => false, 'error' => 'HTTP ' . $httpCode . ': ' . $response];
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => 'Exception: ' . $e->getMessage()];
        }
    }
    
    /**
     * Upload hash to blockchain via Node.js backend
     */
    private function uploadHashToBlockchain($controlId, $sha256Hash) {
        try {
            $nodeJsUrl = 'http://localhost:3001/api/blockchain/upload';
            
            $postData = [
                'documentControlId' => $controlId,
                'sha256Hash' => $sha256Hash,
                // Note: We can't upload IPFS hash again, so we'll use a placeholder
                // This is a limitation of the current smart contract design
                'ipfsHash' => 'QmPlaceholder' // This won't be used but is required by the API
            ];
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $nodeJsUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_TIMEOUT, 60);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            
            if ($curlError) {
                return ['success' => false, 'error' => 'CURL error: ' . $curlError];
            }
            
            if ($httpCode === 200) {
                $data = json_decode($response, true);
                if ($data && isset($data['transactionHash'])) {
                    return ['success' => true, 'transaction_hash' => $data['transactionHash']];
                }
            }
            
            return ['success' => false, 'error' => 'Upload failed: HTTP ' . $httpCode . ' - ' . $response];
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => 'Exception: ' . $e->getMessage()];
        }
    }
    
    /**
     * Log message to file and console
     */
    private function log($message) {
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[{$timestamp}] {$message}" . PHP_EOL;
        
        // Write to log file
        file_put_contents($this->logFile, $logMessage, FILE_APPEND | LOCK_EX);
        
        // Also output to console
        echo $logMessage;
    }
}

// Parse command line arguments
$dryRun = in_array('--dry-run', $argv);
$batchSize = 10;

foreach ($argv as $arg) {
    if (strpos($arg, '--batch-size=') === 0) {
        $batchSize = (int)substr($arg, 13);
    }
}

// Run migration
$migrator = new Sha256BlockchainMigrator($dryRun, $batchSize);
$migrator->migrate();

?>
