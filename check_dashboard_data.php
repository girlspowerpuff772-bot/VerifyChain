<?php
/**
 * Check if dashboard data is real
 */

require_once __DIR__ . '/config/database.php';

echo "<h1>🔍 Dashboard Data Verification</h1>\n";

$pdo = getDBConnection();

// Check documents table structure
echo "<div style='background: #f0f8ff; padding: 10px; margin: 10px 0;'>\n";
echo "<h3>📋 Documents Table Structure</h3>\n";
$stmt = $pdo->query('DESCRIBE documents');
echo "<table border='1' style='border-collapse: collapse;'>\n";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>\n";
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
    echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
    echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
    echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
    echo "</tr>\n";
}
echo "</table>\n";
echo "</div>\n";

// Check sample documents data
echo "<div style='background: #f0f8ff; padding: 10px; margin: 10px 0;'>\n";
echo "<h3>📄 Sample Documents Data</h3>\n";
$stmt = $pdo->query('SELECT id, document_name, ipfs_hash, blockchain_tx_hash, ipfs_synced, blockchain_synced, upload_date FROM documents LIMIT 10');
echo "<table border='1' style='border-collapse: collapse;'>\n";
echo "<tr><th>ID</th><th>Name</th><th>IPFS Hash</th><th>Blockchain TX</th><th>IPFS Synced</th><th>Blockchain Synced</th><th>Upload Date</th></tr>\n";
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['id']) . "</td>";
    echo "<td>" . htmlspecialchars(substr($row['document_name'], 0, 30)) . "</td>";
    echo "<td>" . ($row['ipfs_hash'] ? '✅ ' . substr($row['ipfs_hash'], 0, 10) . '...' : '❌ None') . "</td>";
    echo "<td>" . ($row['blockchain_tx_hash'] ? '✅ ' . substr($row['blockchain_tx_hash'], 0, 10) . '...' : '❌ None') . "</td>";
    echo "<td>" . ($row['ipfs_synced'] ? '✅ Yes' : '❌ No') . "</td>";
    echo "<td>" . ($row['blockchain_synced'] ? '✅ Yes' : '❌ No') . "</td>";
    echo "<td>" . htmlspecialchars($row['upload_date']) . "</td>";
    echo "</tr>\n";
}
echo "</table>\n";
echo "</div>\n";

// Check real counts vs dashboard queries
echo "<div style='background: #f0f8ff; padding: 10px; margin: 10px 0;'>\n";
echo "<h3>🔢 Real Data Counts</h3>\n";

// Total documents
$stmt = $pdo->query('SELECT COUNT(*) as count FROM documents');
$total = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
echo "<p><strong>Total documents:</strong> $total</p>\n";

// Documents with IPFS hash
$stmt = $pdo->query('SELECT COUNT(*) as count FROM documents WHERE ipfs_hash IS NOT NULL AND ipfs_hash != ""');
$ipfs = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
echo "<p><strong>Documents with IPFS hash:</strong> $ipfs</p>\n";

// Documents on blockchain (via transactions table)
$stmt = $pdo->query('SELECT COUNT(DISTINCT d.id) as count FROM documents d LEFT JOIN transactions t ON d.id = t.document_id WHERE t.status = "confirmed"');
$blockchain = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
echo "<p><strong>Documents on blockchain (confirmed transactions):</strong> $blockchain</p>\n";

// Documents with blockchain_tx_hash but maybe not confirmed
$stmt = $pdo->query('SELECT COUNT(*) as count FROM documents WHERE blockchain_tx_hash IS NOT NULL AND blockchain_tx_hash != ""');
$blockchain_hash = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
echo "<p><strong>Documents with blockchain hash (any status):</strong> $blockchain_hash</p>\n";

// Check transactions table
$stmt = $pdo->query('SELECT COUNT(*) as count FROM transactions');
$total_tx = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
echo "<p><strong>Total transactions:</strong> $total_tx</p>\n";

$stmt = $pdo->query('SELECT COUNT(*) as count FROM transactions WHERE status = "confirmed"');
$confirmed_tx = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
echo "<p><strong>Confirmed transactions:</strong> $confirmed_tx</p>\n";

echo "</div>\n";

// Test the exact queries from admin dashboard
echo "<div style='background: #fff0f0; padding: 10px; margin: 10px 0;'>\n";
echo "<h3>📊 Admin Dashboard Query Test</h3>\n";

// Total documents (same as dashboard)
$stmt = $pdo->query('SELECT COUNT(*) as count FROM documents');
$dashboard_total = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
echo "<p><strong>Dashboard Total Documents:</strong> $dashboard_total</p>\n";

// Blockchain documents (same as dashboard)
$stmt = $pdo->query('SELECT COUNT(DISTINCT d.id) as count FROM documents d LEFT JOIN transactions t ON d.id = t.document_id WHERE t.status = "confirmed"');
$dashboard_blockchain = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
echo "<p><strong>Dashboard Blockchain Documents:</strong> $dashboard_blockchain</p>\n";

// IPFS documents (same as dashboard)
$stmt = $pdo->query("SELECT COUNT(*) as count FROM documents WHERE ipfs_hash IS NOT NULL AND ipfs_hash != ''");
$dashboard_ipfs = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
echo "<p><strong>Dashboard IPFS Documents:</strong> $dashboard_ipfs</p>\n";

echo "</div>\n";

// Check if data is real or fake
echo "<div style='background: #f0fff0; padding: 10px; margin: 10px 0;'>\n";
echo "<h3>✅ Data Verification Results</h3>\n";

if ($total > 0) {
    echo "<p style='color: green;'>✅ <strong>Real data found:</strong> $total documents in database</p>\n";
} else {
    echo "<p style='color: red;'>❌ <strong>No data found:</strong> Database appears to be empty</p>\n";
}

if ($ipfs > 0) {
    echo "<p style='color: green;'>✅ <strong>Real IPFS data:</strong> $ipfs documents have IPFS hashes</p>\n";
} else {
    echo "<p style='color: orange;'>⚠️ <strong>No IPFS data:</strong> No documents have IPFS hashes</p>\n";
}

if ($blockchain > 0) {
    echo "<p style='color: green;'>✅ <strong>Real blockchain data:</strong> $blockchain documents have confirmed transactions</p>\n";
} else {
    echo "<p style='color: orange;'>⚠️ <strong>No blockchain data:</strong> No documents have confirmed transactions</p>\n";
}

// Check for test/fake data patterns
$stmt = $pdo->query('SELECT document_name FROM documents WHERE document_name LIKE "%test%" OR document_name LIKE "%sample%" OR document_name LIKE "%demo%" LIMIT 5');
$test_docs = $stmt->fetchAll(PDO::FETCH_ASSOC);
if (!empty($test_docs)) {
    echo "<p style='color: orange;'>⚠️ <strong>Possible test data found:</strong></p>\n";
    echo "<ul>\n";
    foreach ($test_docs as $doc) {
        echo "<li>" . htmlspecialchars($doc['document_name']) . "</li>\n";
    }
    echo "</ul>\n";
} else {
    echo "<p style='color: green;'>✅ <strong>No obvious test data:</strong> Document names appear legitimate</p>\n";
}

echo "</div>\n";

echo "<h3>🔧 Conclusion</h3>\n";
echo "<p>The dashboard cards are showing <strong>";
echo ($total > 0) ? "REAL" : "FAKE/EMPTY";
echo "</strong> data from your database.</p>\n";

if ($total > 0 && $ipfs == 0 && $blockchain == 0) {
    echo "<p style='color: orange;'>⚠️ <strong>Note:</strong> You have documents but none are synced to IPFS or blockchain yet.</p>\n";
} elseif ($total > 0 && $ipfs > 0 && $blockchain > 0) {
    echo "<p style='color: green;'>✅ <strong>Great!</strong> Your system is working with real blockchain and IPFS data.</p>\n";
}
?>
