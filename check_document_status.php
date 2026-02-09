<?php
require_once 'config/database.php';
$pdo = getDBConnection();

echo "<h2>Document Status Report</h2>\n";
echo "<table border='1' cellpadding='5'>\n";

echo "<tr><th>Metric</th><th>Count</th></tr>\n";

// Total Documents
$stmt = $pdo->query('SELECT COUNT(*) as count FROM documents');
$total = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
echo "<tr><td>Total Documents</td><td>$total</td></tr>\n";

// On Blockchain
$stmt = $pdo->query('SELECT COUNT(DISTINCT d.id) as count FROM documents d LEFT JOIN transactions t ON d.id = t.document_id WHERE t.status = "confirmed"');
$blockchain = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
echo "<tr><td>On Blockchain</td><td>$blockchain</td></tr>\n";

// With IPFS Hash
$stmt = $pdo->query('SELECT COUNT(*) as count FROM documents WHERE ipfs_hash IS NOT NULL AND ipfs_hash != ""');
$ipfs = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
echo "<tr><td>With IPFS Hash</td><td>$ipfs</td></tr>\n";

// With Blockchain Transaction
$stmt = $pdo->query('SELECT COUNT(*) as count FROM documents WHERE blockchain_tx_hash IS NOT NULL AND blockchain_tx_hash != ""');
$tx = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
echo "<tr><td>With Blockchain Tx</td><td>$tx</td></tr>\n";

// In Upload Queue
$stmt = $pdo->query('SELECT COUNT(*) as count FROM upload_queue');
$queue = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
echo "<tr><td>In Upload Queue</td><td>$queue</td></tr>\n";

echo "</table>\n";

// Show documents not on blockchain
echo "<h3>Documents NOT on Blockchain:</h3>\n";
$stmt = $pdo->query('SELECT d.id, d.document_name, d.upload_date FROM documents d LEFT JOIN transactions t ON d.id = t.document_id WHERE t.document_id IS NULL OR t.status != "confirmed" ORDER BY d.upload_date DESC LIMIT 10');

echo "<table border='1' cellpadding='5'>\n";
echo "<tr><th>ID</th><th>Document Name</th><th>Upload Date</th></tr>\n";

while ($doc = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "<tr><td>{$doc['id']}</td><td>{$doc['document_name']}</td><td>{$doc['upload_date']}</td></tr>\n";
}

echo "</table>\n";
?>
