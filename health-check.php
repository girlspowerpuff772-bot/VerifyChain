<?php
/**
 * Health Check API
 * 
 * This endpoint provides health status for all system services:
 * - Database connectivity
 * - Blockchain connectivity 
 * - IPFS connectivity
 * 
 * Usage: GET /api/health-check.php
 * Returns: JSON with service status
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/blockchain.php';
require_once __DIR__ . '/../includes/BlockchainVerification.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

try {
    $healthStatus = [
        'timestamp' => date('c'),
        'status' => 'healthy',
        'services' => []
    ];
    
    // Check Database Health
    $databaseStatus = [
        'service' => 'database',
        'status' => 'offline',
        'response_time' => null,
        'error' => null
    ];
    
    try {
        $startTime = microtime(true);
        $pdo = getPDO();
        $stmt = $pdo->query('SELECT 1');
        $stmt->fetch();
        $endTime = microtime(true);
        
        $databaseStatus['status'] = 'online';
        $databaseStatus['response_time'] = round(($endTime - $startTime) * 1000, 2);
        $databaseStatus['error'] = null;
        
    } catch (Exception $e) {
        $databaseStatus['status'] = 'offline';
        $databaseStatus['error'] = $e->getMessage();
        $healthStatus['status'] = 'degraded';
    }
    
    $healthStatus['services'][] = $databaseStatus;
    
    // Check Blockchain Health
    $blockchainStatus = [
        'service' => 'blockchain',
        'status' => 'offline',
        'response_time' => null,
        'error' => null,
        'contract_address' => CONTRACT_ADDRESS
    ];
    
    try {
        $startTime = microtime(true);
        
        // Test blockchain connectivity by calling the hash endpoint
        $testControlId = 'health-check-' . time();
        $nodeJsUrl = 'http://localhost:3001/api/blockchain/document/' . urlencode($testControlId) . '/hash';
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $nodeJsUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $endTime = microtime(true);
        curl_close($ch);
        
        $blockchainStatus['response_time'] = round(($endTime - $startTime) * 1000, 2);
        
        if ($httpCode === 404) {
            // 404 is expected for non-existent document, means blockchain is responding
            $blockchainStatus['status'] = 'online';
        } elseif ($httpCode >= 200 && $httpCode < 300) {
            $blockchainStatus['status'] = 'online';
        } else {
            $blockchainStatus['status'] = 'offline';
            $blockchainStatus['error'] = 'HTTP ' . $httpCode;
            $healthStatus['status'] = 'degraded';
        }
        
    } catch (Exception $e) {
        $blockchainStatus['status'] = 'offline';
        $blockchainStatus['error'] = $e->getMessage();
        $healthStatus['status'] = 'degraded';
    }
    
    $healthStatus['services'][] = $blockchainStatus;
    
    // Check IPFS Health
    $ipfsStatus = [
        'service' => 'ipfs',
        'status' => 'offline',
        'response_time' => null,
        'error' => null,
        'gateways' => []
    ];
    
    try {
        $startTime = microtime(true);
        $gateways = [
            'https://ipfs.io/ipfs/',
            'https://dweb.link/ipfs/',
            'https://gateway.pinata.cloud/ipfs/'
        ];
        
        $workingGateways = [];
        
        foreach ($gateways as $gateway) {
            try {
                $gatewayStartTime = microtime(true);
                
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $gateway . 'QmYwAPJ1v4C6SJ3PahA1JjVtC1bLMUuvncxhVjRWKUgqZ');
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 5);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
                curl_setopt($ch, CURLOPT_NOBODY, true); // HEAD request only
                curl_setopt($ch, CURLOPT_USERAGENT, 'CICS-Health-Check/1.0');
                
                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $gatewayEndTime = microtime(true);
                curl_close($ch);
                
                if ($httpCode === 200) {
                    $workingGateways[] = [
                        'url' => $gateway,
                        'response_time' => round(($gatewayEndTime - $gatewayStartTime) * 1000, 2),
                        'status' => 'online'
                    ];
                }
                
            } catch (Exception $e) {
                // Continue to next gateway
                continue;
            }
        }
        
        $endTime = microtime(true);
        $ipfsStatus['response_time'] = round(($endTime - $startTime) * 1000, 2);
        
        if (!empty($workingGateways)) {
            $ipfsStatus['status'] = 'online';
            $ipfsStatus['gateways'] = $workingGateways;
        } else {
            $ipfsStatus['status'] = 'offline';
            $ipfsStatus['error'] = 'All IPFS gateways unreachable';
            $healthStatus['status'] = 'degraded';
        }
        
    } catch (Exception $e) {
        $ipfsStatus['status'] = 'offline';
        $ipfsStatus['error'] = $e->getMessage();
        $healthStatus['status'] = 'degraded';
    }
    
    $healthStatus['services'][] = $ipfsStatus;
    
    // Calculate overall response time
    $responseTimes = array_filter(array_map(function($service) {
        return $service['response_time'];
    }, $healthStatus['services']), 'is_numeric');
    
    if (!empty($responseTimes)) {
        $healthStatus['average_response_time'] = round(array_sum($responseTimes) / count($responseTimes), 2);
    } else {
        $healthStatus['average_response_time'] = null;
    }
    
    // Set HTTP status code based on overall health
    $allOnline = true;
    foreach ($healthStatus['services'] as $service) {
        if ($service['status'] !== 'online') {
            $allOnline = false;
            break;
        }
    }
    
    if ($allOnline) {
        http_response_code(200);
    } else {
        http_response_code(503); // Service Unavailable
    }
    
    echo json_encode($healthStatus, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'timestamp' => date('c'),
        'status' => 'error',
        'error' => 'Health check failed: ' . $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
?>
