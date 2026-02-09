<?php
/**
 * Admin Diagnostics Page
 * Real-time status of backend server, database, blockchain, and IPFS services
 */

$pageTitle = 'System Diagnostics';
require_once __DIR__ . '/includes/header.php';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/ipfs.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/BlockchainVerification.php';

$pdo = getDBConnection();

// Get current configuration
$config = [
    'backend_url' => 'http://localhost:3001',
    'health_endpoint' => 'http://localhost:3001/api/health',
    'fast_mode' => getIpfsFastMode(),
    'verification_timeout' => IPFS_VERIFICATION_TIMEOUT,
    'gateway_retries' => IPFS_GATEWAY_RETRIES
];

// Initialize diagnostics results
$diagnostics = [
    'backend' => ['status' => 'unknown', 'details' => null, 'error' => null],
    'database' => ['status' => 'unknown', 'details' => null, 'error' => null],
    'blockchain' => ['status' => 'unknown', 'details' => null, 'error' => null],
    'ipfs' => ['status' => 'unknown', 'details' => null, 'error' => null]
];

// Test backend connectivity
function testBackend($url) {
    $start = microtime(true);
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    $responseTime = round((microtime(true) - $start) * 1000, 2);
    
    curl_close($ch);
    
    if ($error) {
        return [
            'status' => 'error',
            'error' => $error,
            'response_time' => null
        ];
    }
    
    if ($httpCode !== 200) {
        return [
            'status' => 'error',
            'error' => "HTTP {$httpCode}",
            'response_time' => $responseTime
        ];
    }
    
    $data = json_decode($response, true);
    if (!$data) {
        return [
            'status' => 'error',
            'error' => 'Invalid JSON response',
            'response_time' => $responseTime
        ];
    }
    
    return [
        'status' => 'success',
        'data' => $data,
        'response_time' => $responseTime
    ];
}

// Test database connectivity
function testDatabase($pdo) {
    $start = microtime(true);
    
    try {
        $stmt = $pdo->query('SELECT 1 as test');
        $result = $stmt->fetch();
        $responseTime = round((microtime(true) - $start) * 1000, 2);
        
        // Get database info
        $version = $pdo->query('SELECT VERSION() as version')->fetch()['version'];
        $stats = $pdo->query("
            SELECT 
                COUNT(*) as total_documents,
                SUM(CASE WHEN blockchain_tx_hash IS NOT NULL AND blockchain_tx_hash != '' THEN 1 ELSE 0 END) as blockchain_documents,
                SUM(CASE WHEN ipfs_hash IS NOT NULL AND ipfs_hash != '' THEN 1 ELSE 0 END) as ipfs_documents
            FROM documents
        ")->fetch();
        
        return [
            'status' => 'success',
            'version' => $version,
            'stats' => $stats,
            'response_time' => $responseTime
        ];
    } catch (Exception $e) {
        return [
            'status' => 'error',
            'error' => $e->getMessage(),
            'response_time' => round((microtime(true) - $start) * 1000, 2)
        ];
    }
}

// Test blockchain connectivity
function testBlockchain() {
    $start = microtime(true);
    
    try {
        // Test with a sample document ID
        $testId = 'CICS1';
        $verification = BlockchainVerification::verifyBlockchainDocument($testId);
        $responseTime = round((microtime(true) - $start) * 1000, 2);
        
        if ($verification['error']) {
            return [
                'status' => 'error',
                'error' => $verification['error'],
                'response_time' => $responseTime
            ];
        }
        
        return [
            'status' => 'success',
            'data' => $verification,
            'response_time' => $responseTime
        ];
    } catch (Exception $e) {
        return [
            'status' => 'error',
            'error' => $e->getMessage(),
            'response_time' => round((microtime(true) - $start) * 1000, 2)
        ];
    }
}

// Test IPFS connectivity
function testIPFS() {
    $start = microtime(true);
    
    // Test with a known valid IPFS hash
    $testHash = 'QmaQwYWpchozXhFv8nvxprECWBSCEppN9dfd2VQiJfRo3F';
    $gateways = [
        'https://ipfs.io/ipfs/',
        'https://gateway.pinata.cloud/ipfs/',
        'https://cloudflare-ipfs.com/ipfs/'
    ];
    
    $results = [];
    $workingGateways = 0;
    
    foreach ($gateways as $gateway) {
        $gatewayStart = microtime(true);
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $gateway . $testHash);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_NOBODY, true); // HEAD request only
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        $gatewayResponseTime = round((microtime(true) - $gatewayStart) * 1000, 2);
        
        curl_close($ch);
        
        $results[] = [
            'gateway' => $gateway,
            'status' => $httpCode === 200 ? 'success' : 'error',
            'http_code' => $httpCode,
            'error' => $error ?: null,
            'response_time' => $gatewayResponseTime
        ];
        
        if ($httpCode === 200) {
            $workingGateways++;
        }
    }
    
    $totalResponseTime = round((microtime(true) - $start) * 1000, 2);
    
    return [
        'status' => $workingGateways > 0 ? 'success' : 'error',
        'working_gateways' => $workingGateways,
        'total_gateways' => count($gateways),
        'gateways' => $results,
        'response_time' => $totalResponseTime
    ];
}

// Run diagnostics if requested
if ($_POST['action'] === 'run_diagnostics') {
    $diagnostics['backend'] = testBackend($config['health_endpoint']);
    $diagnostics['database'] = testDatabase($pdo);
    $diagnostics['blockchain'] = testBlockchain();
    $diagnostics['ipfs'] = testIPFS();
    
    // Return JSON response for AJAX requests
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'diagnostics' => $diagnostics,
            'config' => $config
        ]);
        exit;
    }
}

// Test verification if requested
if ($_POST['action'] === 'test_verification' && isset($_POST['document_id'])) {
    $documentId = $_POST['document_id'];
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM documents WHERE document_control_id = ? OR id = ?");
        $stmt->execute([$documentId, $documentId]);
        $document = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$document) {
            throw new Exception("Document not found: {$documentId}");
        }
        
        $start = microtime(true);
        $verification = BlockchainVerification::comprehensiveVerification($document, getIpfsFastMode());
        $responseTime = round((microtime(true) - $start) * 1000, 2);
        
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'verification' => $verification,
                'response_time' => $responseTime,
                'document' => [
                    'id' => $document['id'],
                    'document_control_id' => $document['document_control_id'],
                    'filename' => $document['filename']
                ]
            ]);
            exit;
        }
    } catch (Exception $e) {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
            exit;
        }
    }
}

// Get recent verification failures from logs
function getRecentFailures($limit = 10) {
    $logFile = __DIR__ . '/../backend/logs/health-monitor.log';
    $failures = [];
    
    if (file_exists($logFile)) {
        $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $lines = array_reverse(array_slice($lines, -$limit * 3)); // Get more lines to filter
        
        foreach ($lines as $line) {
            if (strpos($line, '[ERROR]') !== false) {
                $failures[] = [
                    'timestamp' => substr($line, 1, 19), // Extract timestamp
                    'message' => trim(substr($line, strpos($line, ']') + 2))
                ];
                
                if (count($failures) >= $limit) {
                    break;
                }
            }
        }
    }
    
    return $failures;
}

$recentFailures = getRecentFailures();
?>

<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">System Diagnostics</h1>
                    <p class="text-gray-600 mt-2">Real-time monitoring and troubleshooting for verification services</p>
                </div>
                <div class="flex gap-3">
                    <button onclick="runDiagnostics()" 
                            class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition-colors">
                        <i class="fas fa-stethoscope"></i>
                        Run Diagnostics
                    </button>
                    <button onclick="refreshPage()" 
                            class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition-colors">
                        <i class="fas fa-sync-alt"></i>
                        Refresh
                    </button>
                </div>
            </div>
        </div>

        <!-- Configuration Display -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <h2 class="text-xl font-semibold text-gray-900 mb-4 flex items-center gap-2">
                <i class="fas fa-cog text-purple-600"></i>
                Current Configuration
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-gray-50 p-4 rounded-lg">
                    <div class="text-sm font-medium text-gray-500">Backend URL</div>
                    <div class="text-lg font-semibold text-gray-900"><?php echo htmlspecialchars($config['backend_url']); ?></div>
                </div>
                <div class="bg-gray-50 p-4 rounded-lg">
                    <div class="text-sm font-medium text-gray-500">Fast Mode</div>
                    <div class="text-lg font-semibold <?php echo $config['fast_mode'] ? 'text-green-600' : 'text-red-600'; ?>">
                        <?php echo $config['fast_mode'] ? 'ENABLED' : 'DISABLED'; ?>
                    </div>
                </div>
                <div class="bg-gray-50 p-4 rounded-lg">
                    <div class="text-sm font-medium text-gray-500">Verification Timeout</div>
                    <div class="text-lg font-semibold text-gray-900"><?php echo $config['verification_timeout']; ?>s</div>
                </div>
                <div class="bg-gray-50 p-4 rounded-lg">
                    <div class="text-sm font-medium text-gray-500">Gateway Retries</div>
                    <div class="text-lg font-semibold text-gray-900"><?php echo $config['gateway_retries']; ?></div>
                </div>
            </div>
        </div>

        <!-- Service Status Cards -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Backend Status -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center gap-2">
                    <i class="fas fa-server text-blue-600"></i>
                    Backend Server
                    <span id="backend-status" class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-600">Unknown</span>
                </h3>
                <div id="backend-details" class="space-y-2 text-sm">
                    <div class="text-gray-500">Click "Run Diagnostics" to check status</div>
                </div>
            </div>

            <!-- Database Status -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center gap-2">
                    <i class="fas fa-database text-green-600"></i>
                    Database
                    <span id="database-status" class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-600">Unknown</span>
                </h3>
                <div id="database-details" class="space-y-2 text-sm">
                    <div class="text-gray-500">Click "Run Diagnostics" to check status</div>
                </div>
            </div>

            <!-- Blockchain Status -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center gap-2">
                    <i class="fas fa-link text-purple-600"></i>
                    Blockchain
                    <span id="blockchain-status" class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-600">Unknown</span>
                </h3>
                <div id="blockchain-details" class="space-y-2 text-sm">
                    <div class="text-gray-500">Click "Run Diagnostics" to check status</div>
                </div>
            </div>

            <!-- IPFS Status -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center gap-2">
                    <i class="fas fa-network-wired text-cyan-600"></i>
                    IPFS
                    <span id="ipfs-status" class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-600">Unknown</span>
                </h3>
                <div id="ipfs-details" class="space-y-2 text-sm">
                    <div class="text-gray-500">Click "Run Diagnostics" to check status</div>
                </div>
            </div>
        </div>

        <!-- Test Verification Section -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <h2 class="text-xl font-semibold text-gray-900 mb-4 flex items-center gap-2">
                <i class="fas fa-vial text-orange-600"></i>
                Test Verification
            </h2>
            <div class="flex gap-4 items-end">
                <div class="flex-1">
                    <label for="test-document-id" class="block text-sm font-medium text-gray-700 mb-2">
                        Document Control ID or Document ID
                    </label>
                    <input type="text" 
                           id="test-document-id" 
                           placeholder="e.g., CICS1 or 123"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>
                <button onclick="testVerification()" 
                        class="bg-orange-600 hover:bg-orange-700 text-white px-6 py-2 rounded-lg flex items-center gap-2 transition-colors">
                    <i class="fas fa-play"></i>
                    Test Verification
                </button>
            </div>
            <div id="verification-result" class="mt-4 hidden">
                <!-- Results will be displayed here -->
            </div>
        </div>

        <!-- Recent Failures -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <h2 class="text-xl font-semibold text-gray-900 mb-4 flex items-center gap-2">
                <i class="fas fa-exclamation-triangle text-red-600"></i>
                Recent Verification Failures
            </h2>
            <?php if (empty($recentFailures)): ?>
                <div class="text-gray-500 text-center py-8">
                    <i class="fas fa-check-circle text-green-500 text-3xl mb-2 block"></i>
                    No recent failures found
                </div>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($recentFailures as $failure): ?>
                        <div class="border-l-4 border-red-500 bg-red-50 p-4 rounded">
                            <div class="flex items-start gap-3">
                                <i class="fas fa-times-circle text-red-500 mt-1"></i>
                                <div class="flex-1">
                                    <div class="text-sm font-medium text-red-800">
                                        <?php echo htmlspecialchars($failure['timestamp']); ?>
                                    </div>
                                    <div class="text-sm text-red-700 mt-1">
                                        <?php echo htmlspecialchars($failure['message']); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Documentation Links -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-xl font-semibold text-gray-900 mb-4 flex items-center gap-2">
                <i class="fas fa-book text-indigo-600"></i>
                Documentation & Troubleshooting
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <a href="../backend/README.md" target="_blank" 
                   class="flex items-center gap-3 p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                    <i class="fas fa-file-alt text-blue-600"></i>
                    <div>
                        <div class="font-medium text-gray-900">Backend Setup Guide</div>
                        <div class="text-sm text-gray-600">Server configuration and startup</div>
                    </div>
                </a>
                <a href="../SYSTEM_VERIFICATION.md" target="_blank" 
                   class="flex items-center gap-3 p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                    <i class="fas fa-shield-alt text-green-600"></i>
                    <div>
                        <div class="font-medium text-gray-900">Verification Guide</div>
                        <div class="text-sm text-gray-600">How document verification works</div>
                    </div>
                </a>
                <a href="../VERIFICATION_FAQ.md" target="_blank" 
                   class="flex items-center gap-3 p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                    <i class="fas fa-question-circle text-purple-600"></i>
                    <div>
                        <div class="font-medium text-gray-900">Verification FAQ</div>
                        <div class="text-sm text-gray-600">Common issues and solutions</div>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>

<script>
function runDiagnostics() {
    const button = event.target.closest('button');
    const originalHtml = button.innerHTML;
    
    // Show loading state
    button.disabled = true;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Running...';
    
    fetch('diagnostics.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: 'action=run_diagnostics'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateDiagnosticsDisplay(data.diagnostics);
            showNotification('Diagnostics completed successfully', 'success');
        } else {
            throw new Error('Diagnostics failed');
        }
    })
    .catch(error => {
        console.error('Diagnostics error:', error);
        showNotification('Failed to run diagnostics', 'error');
    })
    .finally(() => {
        button.disabled = false;
        button.innerHTML = originalHtml;
    });
}

function updateDiagnosticsDisplay(diagnostics) {
    // Backend
    updateServiceStatus('backend', diagnostics.backend);
    
    // Database
    updateServiceStatus('database', diagnostics.database);
    
    // Blockchain
    updateServiceStatus('blockchain', diagnostics.blockchain);
    
    // IPFS
    updateServiceStatus('ipfs', diagnostics.ipfs);
}

function updateServiceStatus(service, result) {
    const statusEl = document.getElementById(`${service}-status`);
    const detailsEl = document.getElementById(`${service}-details`);
    
    if (result.status === 'success') {
        statusEl.className = 'px-2 py-1 text-xs rounded-full bg-green-100 text-green-800';
        statusEl.textContent = 'Healthy';
        
        let details = '';
        if (result.response_time) {
            details += `<div class="text-green-600">Response time: ${result.response_time}ms</div>`;
        }
        
        if (service === 'backend' && result.data) {
            details += `<div class="text-gray-600">Uptime: ${Math.floor(result.data.uptime)}s</div>`;
        }
        
        if (service === 'database' && result.stats) {
            details += `<div class="text-gray-600">Documents: ${result.stats.total_documents}</div>`;
            details += `<div class="text-gray-600">On blockchain: ${result.stats.blockchain_documents}</div>`;
            details += `<div class="text-gray-600">On IPFS: ${result.stats.ipfs_documents}</div>`;
        }
        
        if (service === 'ipfs' && result.gateways) {
            details += `<div class="text-gray-600">Working gateways: ${result.working_gateways}/${result.total_gateways}</div>`;
            result.gateways.forEach(gateway => {
                const status = gateway.status === 'success' ? 'text-green-600' : 'text-red-600';
                details += `<div class="${status} text-xs">${gateway.gateway}: ${gateway.response_time}ms</div>`;
            });
        }
        
        detailsEl.innerHTML = details;
    } else {
        statusEl.className = 'px-2 py-1 text-xs rounded-full bg-red-100 text-red-800';
        statusEl.textContent = 'Error';
        
        let details = '';
        if (result.response_time) {
            details += `<div class="text-red-600">Response time: ${result.response_time}ms</div>`;
        }
        if (result.error) {
            details += `<div class="text-red-600">Error: ${result.error}</div>`;
        }
        
        detailsEl.innerHTML = details || '<div class="text-red-600">Service unavailable</div>';
    }
}

function testVerification() {
    const documentId = document.getElementById('test-document-id').value.trim();
    if (!documentId) {
        showNotification('Please enter a document ID', 'error');
        return;
    }
    
    const button = event.target.closest('button');
    const originalHtml = button.innerHTML;
    const resultDiv = document.getElementById('verification-result');
    
    // Show loading state
    button.disabled = true;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Testing...';
    resultDiv.classList.remove('hidden');
    resultDiv.innerHTML = '<div class="text-center py-4"><i class="fas fa-spinner fa-spin text-blue-600"></i> Running verification test...</div>';
    
    fetch('diagnostics.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: `action=test_verification&document_id=${encodeURIComponent(documentId)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayVerificationResult(data.verification, data.response_time, data.document);
            showNotification('Verification test completed', 'success');
        } else {
            throw new Error(data.error || 'Verification test failed');
        }
    })
    .catch(error => {
        console.error('Verification test error:', error);
        resultDiv.innerHTML = `<div class="bg-red-50 border border-red-200 rounded-lg p-4">
            <div class="text-red-800 font-medium">Verification Test Failed</div>
            <div class="text-red-600 text-sm mt-1">${error.message}</div>
        </div>`;
        showNotification('Verification test failed', 'error');
    })
    .finally(() => {
        button.disabled = false;
        button.innerHTML = originalHtml;
    });
}

function displayVerificationResult(verification, responseTime, document) {
    const resultDiv = document.getElementById('verification-result');
    const overall = verification.overall || {};
    const isValid = overall.verified || false;
    const confidence = overall.confidence || 0;
    
    const statusClass = isValid ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200';
    const statusIcon = isValid ? 'fa-check-circle text-green-600' : 'fa-times-circle text-red-600';
    const statusText = isValid ? 'Valid' : 'Invalid';
    
    let html = `
        <div class="${statusClass} border rounded-lg p-4">
            <div class="flex items-center gap-3 mb-4">
                <i class="fas ${statusIcon} text-xl"></i>
                <div>
                    <div class="font-semibold text-gray-900">Verification Result: ${statusText}</div>
                    <div class="text-sm text-gray-600">Document: ${document.document_control_id || document.id} (${document.filename})</div>
                    <div class="text-sm text-gray-600">Response time: ${responseTime}ms</div>
                    <div class="text-sm text-gray-600">Confidence: ${(confidence * 100).toFixed(1)}%</div>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="text-center p-3 bg-gray-50 rounded">
                    <div class="text-sm font-medium text-gray-600">Database</div>
                    <div class="text-lg font-semibold ${verification.database?.verified ? 'text-green-600' : 'text-red-600'}">
                        ${verification.database?.verified ? 'Found' : 'Not Found'}
                    </div>
                </div>
                <div class="text-center p-3 bg-gray-50 rounded">
                    <div class="text-sm font-medium text-gray-600">IPFS</div>
                    <div class="text-lg font-semibold ${verification.ipfs?.verified ? 'text-green-600' : 'text-red-600'}">
                        ${verification.ipfs?.verified ? 'Verified' : 'Failed'}
                    </div>
                </div>
                <div class="text-center p-3 bg-gray-50 rounded">
                    <div class="text-sm font-medium text-gray-600">Blockchain</div>
                    <div class="text-lg font-semibold ${verification.blockchain?.verified ? 'text-green-600' : 'text-red-600'}">
                        ${verification.blockchain?.verified ? 'Verified' : 'Failed'}
                    </div>
                </div>
            </div>
        </div>
    `;
    
    resultDiv.innerHTML = html;
}

function refreshPage() {
    location.reload();
}

function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 px-4 py-3 rounded-lg shadow-lg z-50 flex items-center gap-2 ${
        type === 'success' ? 'bg-green-50 text-green-700 border border-green-200' :
        type === 'error' ? 'bg-red-50 text-red-700 border border-red-200' :
        'bg-blue-50 text-blue-700 border border-blue-200'
    }`;
    
    const icon = type === 'success' ? 'fa-check-circle' : 
                 type === 'error' ? 'fa-exclamation-circle' : 
                 'fa-info-circle';
    
    notification.innerHTML = `
        <i class="fas ${icon}"></i>
        <span>${message}</span>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.opacity = '0';
        notification.style.transform = 'translateX(100%)';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
