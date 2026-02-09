<?php
require_once 'config/database.php';

$pdo = getDBConnection();

echo "=== BLOCKCHAIN TRANSACTION STATUS ===\n\n";

// Check documents with blockchain transactions
echo "Documents with blockchain_tx_hash: ";
$stmt = $pdo->query('SELECT COUNT(*) FROM documents WHERE blockchain_tx_hash IS NOT NULL AND blockchain_tx_hash != ""');
echo $stmt->fetchColumn() . "\n\n";

// Show all transaction hashes
echo "All blockchain transaction hashes:\n";
$stmt = $pdo->query('SELECT id, document_control_id, document_name, blockchain_tx_hash FROM documents WHERE blockchain_tx_hash IS NOT NULL AND blockchain_tx_hash != "" ORDER BY id');

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "ID: {$row['id']} - {$row['document_control_id']} - {$row['document_name']}\n";
    echo "  TX: {$row['blockchain_tx_hash']}\n";
    echo "  URL: https://sepolia.etherscan.io/tx/{$row['blockchain_tx_hash']}\n\n";
}

// Check if these transactions actually exist on blockchain
echo "=== VERIFYING TRANSACTIONS ON SEPOLIA ===\n";
$stmt = $pdo->query('SELECT blockchain_tx_hash FROM documents WHERE blockchain_tx_hash IS NOT NULL AND blockchain_tx_hash != ""');

$validCount = 0;
$invalidCount = 0;

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $txHash = $row['blockchain_tx_hash'];
    $url = "https://sepolia.etherscan.io/tx/" . $txHash;
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode >= 200 && $httpCode < 300) {
        if (strpos($response, 'Transaction Found') !== false || 
            strpos($response, 'Transaction Receipt') !== false ||
            strpos($response, 'transaction hash') !== false) {
            echo "✅ $txHash - VALID\n";
            $validCount++;
        } else {
            echo "❌ $txHash - NOT FOUND\n";
            $invalidCount++;
        }
    } else {
        echo "❌ $txHash - ERROR (HTTP $httpCode)\n";
        $invalidCount++;
    }
}

echo "\n=== SUMMARY ===\n";
echo "Valid transactions: $validCount\n";
echo "Invalid transactions: $invalidCount\n";

if ($invalidCount > 0) {
    echo "\n⚠️  WARNING: Some transactions are not valid on Sepolia!\n";
    echo "This could mean:\n";
    echo "1. Transactions were never actually sent to blockchain\n";
    echo "2. Wrong network (not Sepolia)\n";
    echo "3. Contract address changed\n";
    echo "4. Private key issues\n";
} else {
    echo "\n✅ All transactions are valid on Sepolia\n";
}
?>
