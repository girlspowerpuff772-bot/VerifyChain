<?php
/**
 * Performance Test API
 * Tests verification speed and identifies bottlenecks
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/BlockchainVerification.php';

try {
    $testResults = [
        'timestamp' => date('c'),
        'tests' => []
    ];
    
    // Test 1: Database Query Speed
    $dbStart = microtime(true);
    $pdo = getDBConnection();
    $stmt = $pdo->prepare('SELECT * FROM documents WHERE blockchain_synced = TRUE LIMIT 5');
    $stmt->execute();
    $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $dbTime = round((microtime(true) - $dbStart) * 1000, 2);
    
    $testResults['tests']['database_query'] = [
        'status' => 'success',
        'time_ms' => $dbTime,
        'documents_found' => count($documents)
    ];
    
    // Test 2: Blockchain Hash Retrieval Speed
    if (!empty($documents)) {
        $testDoc = $documents[0];
        $bcStart = microtime(true);
        $blockchainResult = BlockchainVerification::getHashFromBlockchain($testDoc['document_control_id']);
        $bcTime = round((microtime(true) - $bcStart) * 1000, 2);
        
        $testResults['tests']['blockchain_hash'] = [
            'status' => $blockchainResult['success'] ? 'success' : 'failed',
            'time_ms' => $bcTime,
            'document_id' => $testDoc['document_control_id'],
            'cached' => file_exists(sys_get_temp_dir() . '/blockchain_hash_' . md5($testDoc['document_control_id']))
        ];
    }
    
    // Test 3: IPFS Availability Check (Fast Mode)
    if (!empty($documents) && !empty($documents[0]['ipfs_hash'])) {
        $testDoc = $documents[0];
        $ipfsStart = microtime(true);
        $ipfsResult = BlockchainVerification::verifyIPFSFileWithHash($testDoc['ipfs_hash'], true); // Fast mode
        $ipfsTime = round((microtime(true) - $ipfsStart) * 1000, 2);
        
        $testResults['tests']['ipfs_availability'] = [
            'status' => $ipfsResult['success'] ? 'success' : 'failed',
            'time_ms' => $ipfsTime,
            'ipfs_hash' => substr($testDoc['ipfs_hash'], 0, 16) . '...',
            'gateway' => $ipfsResult['gateway'] ?? 'none'
        ];
    }
    
    // Test 4: Full Verification Speed (Fast Mode)
    if (!empty($documents)) {
        $testDoc = $documents[0];
        $fullStart = microtime(true);
        $verification = BlockchainVerification::comprehensiveVerification($testDoc, true); // Fast mode
        $fullTime = round((microtime(true) - $fullStart) * 1000, 2);
        
        $testResults['tests']['full_verification_fast'] = [
            'status' => 'success',
            'time_ms' => $fullTime,
            'document_id' => $testDoc['document_control_id'],
            'confidence' => $verification['overall']['confidence'] ?? 0,
            'performance_breakdown' => $verification['performance']['breakdown'] ?? []
        ];
    }
    
    // Test 5: Full Verification Speed (Slow Mode)
    if (!empty($documents) && !empty($documents[0]['ipfs_hash'])) {
        $testDoc = $documents[0];
        $slowStart = microtime(true);
        $verification = BlockchainVerification::comprehensiveVerification($testDoc, false); // Full mode
        $slowTime = round((microtime(true) - $slowStart) * 1000, 2);
        
        $testResults['tests']['full_verification_slow'] = [
            'status' => 'success',
            'time_ms' => $slowTime,
            'document_id' => $testDoc['document_control_id'],
            'confidence' => $verification['overall']['confidence'] ?? 0,
            'performance_breakdown' => $verification['performance']['breakdown'] ?? []
        ];
    }
    
    // Overall performance assessment
    $totalTests = count($testResults['tests']);
    $successfulTests = count(array_filter($testResults['tests'], fn($test) => $test['status'] === 'success'));
    
    $testResults['summary'] = [
        'total_tests' => $totalTests,
        'successful_tests' => $successfulTests,
        'success_rate' => round(($successfulTests / $totalTests) * 100, 1),
        'recommendations' => []
    ];
    
    // Add recommendations based on performance
    if (isset($testResults['tests']['blockchain_hash']['time_ms']) && $testResults['tests']['blockchain_hash']['time_ms'] > 5000) {
        $testResults['summary']['recommendations'][] = 'Blockchain hash retrieval is slow (>5s). Check Node.js backend performance.';
    }
    
    if (isset($testResults['tests']['ipfs_availability']['time_ms']) && $testResults['tests']['ipfs_availability']['time_ms'] > 3000) {
        $testResults['summary']['recommendations'][] = 'IPFS gateway response is slow (>3s). Consider using faster gateways.';
    }
    
    if (isset($testResults['tests']['full_verification_fast']['time_ms']) && $testResults['tests']['full_verification_fast']['time_ms'] > 10000) {
        $testResults['summary']['recommendations'][] = 'Fast verification is slow (>10s). Check network connectivity and service responses.';
    }
    
    if (isset($testResults['tests']['full_verification_slow']['time_ms']) && isset($testResults['tests']['full_verification_fast']['time_ms'])) {
        $slowTime = $testResults['tests']['full_verification_slow']['time_ms'];
        $fastTime = $testResults['tests']['full_verification_fast']['time_ms'];
        $improvement = round((($slowTime - $fastTime) / $slowTime) * 100, 1);
        $testResults['summary']['fast_mode_improvement'] = "{$improvement}% faster";
    }
    
    echo json_encode($testResults, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
        'timestamp' => date('c')
    ], JSON_PRETTY_PRINT);
}
?>
