<?php
require_once 'config/database.php';

$pdo = getDBConnection();

echo "=== DOCUMENT ANALYSIS ===\n";
echo "Total documents: ";
$stmt = $pdo->query('SELECT COUNT(*) FROM documents');
echo $stmt->fetchColumn() . "\n";

echo "Documents with IPFS hash: ";
$stmt = $pdo->query('SELECT COUNT(*) FROM documents WHERE ipfs_hash IS NOT NULL AND ipfs_hash != ""');
echo $stmt->fetchColumn() . "\n";

echo "Documents with blockchain tx: ";
$stmt = $pdo->query('SELECT COUNT(*) FROM documents WHERE blockchain_tx_hash IS NOT NULL AND blockchain_tx_hash != ""');
echo $stmt->fetchColumn() . "\n";

echo "Documents synced to both: ";
$stmt = $pdo->query('SELECT COUNT(*) FROM documents WHERE ipfs_synced = 1 AND blockchain_synced = 1');
echo $stmt->fetchColumn() . "\n";

echo "Documents NOT synced to IPFS: ";
$stmt = $pdo->query('SELECT COUNT(*) FROM documents WHERE ipfs_synced = 0 OR ipfs_hash IS NULL OR ipfs_hash = ""');
echo $stmt->fetchColumn() . "\n";

echo "Documents NOT synced to blockchain: ";
$stmt = $pdo->query('SELECT COUNT(*) FROM documents WHERE blockchain_synced = 0 OR blockchain_tx_hash IS NULL OR blockchain_tx_hash = ""');
echo $stmt->fetchColumn() . "\n";

echo "\n=== DOCUMENTS NOT FULLY SYNCED ===\n";
$stmt = $pdo->query('
    SELECT id, document_control_id, document_name, ipfs_synced, blockchain_synced, ipfs_hash, blockchain_tx_hash
    FROM documents 
    WHERE ipfs_synced = 0 OR blockchain_synced = 0 OR ipfs_hash IS NULL OR blockchain_tx_hash IS NULL
    ORDER BY id
');

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "ID: {$row['id']} | Control ID: {$row['document_control_id']} | Name: {$row['document_name']}\n";
    echo "  IPFS Synced: " . ($row['ipfs_synced'] ? 'YES' : 'NO') . " | Hash: " . ($row['ipfs_hash'] ?: 'NULL') . "\n";
    echo "  Blockchain Synced: " . ($row['blockchain_synced'] ? 'YES' : 'NO') . " | TX: " . ($row['blockchain_tx_hash'] ?: 'NULL') . "\n\n";
}

echo "\n=== DOCUMENTS FULLY SYNCED (Should Keep) ===\n";
$stmt = $pdo->query('
    SELECT id, document_control_id, document_name, ipfs_hash, blockchain_tx_hash
    FROM documents 
    WHERE ipfs_synced = 1 AND blockchain_synced = 1 
    AND ipfs_hash IS NOT NULL AND blockchain_tx_hash IS NOT NULL
    ORDER BY id
');

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "ID: {$row['id']} | Control ID: {$row['document_control_id']} | Name: {$row['document_name']}\n";
    echo "  IPFS: {$row['ipfs_hash']}\n";
    echo "  Blockchain TX: {$row['blockchain_tx_hash']}\n\n";
}
?>
