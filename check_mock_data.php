<?php
/**
 * Check for mock/test data patterns more thoroughly
 */

require_once __DIR__ . '/config/database.php';

echo "<h1>🔍 Deep Mock Data Analysis</h1>\n";

$pdo = getDBConnection();

// Check documents with blockchain hashes but no transactions
echo "<div style='background: #fff0f0; padding: 10px; margin: 10px 0;'>\n";
echo "<h3>🚨 Documents Without Real Blockchain Transactions</h3>\n";

$stmt = $pdo->query('
    SELECT d.*, t.id as tx_id 
    FROM documents d 
    LEFT JOIN transactions t ON d.id = t.document_id 
    WHERE d.blockchain_tx_hash IS NOT NULL AND d.blockchain_tx_hash != "" 
    AND t.id IS NULL
    ORDER BY d.upload_date DESC
');

echo "<p><strong>Documents with blockchain hashes but NO transactions:</strong> " . $stmt->rowCount() . "</p>\n";

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
echo "<tr><th>ID</th><th>Name</th><th>Blockchain Hash</th><th>Upload Date</th><th>Mock Data?</th></tr>\n";

$mock_count = 0;
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $is_mock = false;
    $reasons = [];
    
    // Check upload date - if old but no transaction, likely mock
    $upload_date = new DateTime($row['upload_date']);
    $now = new DateTime();
    $days_old = $now->diff($upload_date)->days;
    
    if ($days_old > 30 && !$row['tx_id']) {
        $is_mock = true;
        $reasons[] = "Old ($days_old days) but no transaction";
    }
    
    // Check for sequential or simple patterns in hash
    $hash = $row['blockchain_tx_hash'];
    if (preg_match('/0x[0-9a-f]*123456[0-9a-f]*/', $hash) ||
        preg_match('/0x[0-9a-f]*abcdef[0-9a-f]*/', $hash) ||
        preg_match('/0x[0-9a-f]*000000[0-9a-f]*/', $hash)) {
        $is_mock = true;
        $reasons[] = "Simple pattern in hash";
    }
    
    // Check if hash is too simple/repeated
    if (preg_match('/0x([0-9a-f])\1{10,}/', $hash)) {
        $is_mock = true;
        $reasons[] = "Repeated characters";
    }
    
    if ($is_mock) {
        $mock_count++;
        echo "<tr style='background: #ffcccc;'>";
    } else {
        echo "<tr>";
    }
    
    echo "<td>" . htmlspecialchars($row['id']) . "</td>";
    echo "<td>" . htmlspecialchars(substr($row['document_name'], 0, 40)) . "</td>";
    echo "<td><code>" . htmlspecialchars(substr($hash, 0, 20)) . "...</code></td>";
    echo "<td>" . htmlspecialchars($row['upload_date']) . " ($days_old days ago)</td>";
    echo "<td>" . ($is_mock ? '🚨 ' . implode(', ', $reasons) : '✅ Possibly real') . "</td>";
    echo "</tr>\n";
}

echo "</table>\n";
echo "</div>\n";

// Check IPFS hashes that might be mock
echo "<div style='background: #f0f8ff; padding: 10px; margin: 10px 0;'>\n";
echo "<h3>🔍 IPFS Hash Pattern Analysis</h3>\n";

$stmt = $pdo->query('SELECT * FROM documents WHERE ipfs_hash IS NOT NULL ORDER BY upload_date DESC LIMIT 20');

$ipfs_mock_patterns = 0;
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $ipfs_hash = $row['ipfs_hash'];
    
    // Check for invalid IPFS patterns
    if (!preg_match('/^Qm[1-9A-HJ-NP-Za-km-z]{44,}$/', $ipfs_hash) && 
        !preg_match('/^bafy[1-9A-HJ-NP-Za-km-z]{50,}$/', $ipfs_hash)) {
        $ipfs_mock_patterns++;
    }
}

echo "<p><strong>Documents with invalid IPFS hash patterns:</strong> $ipfs_mock_patterns</p>\n";

// Show some examples
$stmt = $pdo->query('SELECT id, document_name, ipfs_hash FROM documents WHERE ipfs_hash IS NOT NULL ORDER BY upload_date DESC LIMIT 10');
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
echo "<tr><th>ID</th><th>Name</th><th>IPFS Hash</th><th>Valid?</th></tr>\n";

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $valid = preg_match('/^Qm[1-9A-HJ-NP-Za-km-z]{44,}$/', $row['ipfs_hash']) || 
              preg_match('/^bafy[1-9A-HJ-NP-Za-km-z]{50,}$/', $row['ipfs_hash']);
    
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['id']) . "</td>";
    echo "<td>" . htmlspecialchars(substr($row['document_name'], 0, 30)) . "</td>";
    echo "<td><code>" . htmlspecialchars(substr($row['ipfs_hash'], 0, 30)) . "...</code></td>";
    echo "<td>" . ($valid ? '✅ Valid' : '❌ Invalid') . "</td>";
    echo "</tr>\n";
}

echo "</table>\n";
echo "</div>\n";

// Timeline analysis
echo "<div style='background: #f0fff0; padding: 10px; margin: 10px 0;'>\n";
echo "<h3>📅 Timeline Analysis</h3>\n";

// Check when blockchain integration was actually working
$stmt = $pdo->query('SELECT DATE(created_at) as date, COUNT(*) as count FROM transactions WHERE status = "confirmed" GROUP BY DATE(created_at) ORDER BY date DESC');

echo "<h4>Confirmed Transactions by Date:</h4>\n";
echo "<table border='1' style='border-collapse: collapse;'>\n";
echo "<tr><th>Date</th><th>Confirmed Transactions</th></tr>\n";

$total_confirmed = 0;
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "<tr><td>" . htmlspecialchars($row['date']) . "</td><td>" . $row['count'] . "</td></tr>\n";
    $total_confirmed += $row['count'];
}

echo "</table>\n";
echo "<p><strong>Total confirmed transactions:</strong> $total_confirmed</p>\n";

// Check documents uploaded before blockchain was working
$stmt = $pdo->query('SELECT COUNT(*) as count FROM documents WHERE upload_date < "2025-12-09" AND blockchain_tx_hash IS NOT NULL');
$early_docs_with_hashes = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

echo "<p><strong>Documents uploaded before 2025-12-09 with blockchain hashes:</strong> $early_docs_with_hashes</p>\n";

if ($early_docs_with_hashes > 0) {
    echo "<p style='color: red;'>🚨 This suggests mock data was added before blockchain integration was working!</p>\n";
}

echo "</div>\n";

// Final conclusion
echo "<div style='background: #f0f0ff; padding: 10px; margin: 10px 0;'>\n";
echo "<h3>🎯 Final Conclusion</h3>\n";

$total_docs = 52;
$docs_with_hashes_but_no_tx = $stmt->rowCount() - $total_confirmed;

echo "<p><strong>Total documents:</strong> $total_docs</p>\n";
echo "<p><strong>Documents with confirmed transactions:</strong> $total_confirmed</p>\n";
echo "<p><strong>Documents with hashes but no transactions:</strong> $docs_with_hashes_but_no_tx</p>\n";
echo "<p><strong>Possible mock data found:</strong> $mock_count</p>\n";
echo "<p><strong>Invalid IPFS patterns:</strong> $ipfs_mock_patterns</p>\n";

if ($docs_with_hashes_but_no_tx > 20) {
    echo "<p style='color: red;'>🚨 <strong>VERDICT:</strong> LIKELY MOCK DATA</p>\n";
    echo "<p>The majority of documents ($docs_with_hashes_but_no_tx) have blockchain hashes but no actual transactions.</p>\n";
    echo "<p>This happens when blockchain integration wasn't working but hashes were still generated/faked.</p>\n";
} elseif ($mock_count > 0 || $ipfs_mock_patterns > 0) {
    echo "<p style='color: orange;'>⚠️ <strong>VERDICT:</strong> SOME MOCK DATA DETECTED</p>\n";
    echo "<p>Found $mock_count documents with suspicious patterns and $ipfs_mock_patterns invalid IPFS hashes.</p>\n";
} else {
    echo "<p style='color: green;'>✅ <strong>VERDICT:</strong> DATA APPEARS LEGITIMATE</p>\n";
    echo "<p>Most data appears to be real, though some documents may be pending blockchain confirmation.</p>\n";
}

echo "</div>\n";
?>
