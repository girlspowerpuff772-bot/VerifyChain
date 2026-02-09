<?php
require_once 'config/database.php';
$pdo = getDBConnection();

// Check current state
$stmt = $pdo->query('SELECT id, document_name, ipfs_hash, blockchain_tx_hash FROM documents WHERE blockchain_tx_hash IS NOT NULL ORDER BY id');
echo 'Documents with blockchain hashes:' . PHP_EOL;
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo 'ID: ' . $row['id'] . ' - ' . substr($row['document_name'], 0, 30) . ' - IPFS: ' . ($row['ipfs_hash'] ? 'Yes' : 'No') . ' - Blockchain: ' . substr($row['blockchain_tx_hash'], 0, 10) . '...' . PHP_EOL;
}

// Check transactions table
$stmt = $pdo->query('SELECT COUNT(*) as count FROM transactions WHERE status = "confirmed"');
$confirmed = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
echo 'Confirmed transactions: ' . $confirmed . PHP_EOL;
?>
