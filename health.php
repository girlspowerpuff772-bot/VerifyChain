<?php
/**
 * Health Check Endpoint
 *
 * Checks connectivity to:
 *  - Node.js blockchain service
 *  - IPFS primary gateway
 *
 * Response shape:
 * {
 *   "ok": true/false,
 *   "services": {
 *     "blockchain": { "ok": true/false, "latency_ms": float, "error": string|null },
 *     "ipfs":       { "ok": true/false, "latency_ms": float, "error": string|null }
 *   },
 *   "timestamp": 1234567890
 * }
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

use function microtime as microtime_alias;

require_once __DIR__ . '/../includes/BlockchainVerification.php';

$services   = [];
$allHealthy = true;

// --- Blockchain / Node.js service check ------------------------------------
$backendUrl = getenv('BACKEND_URL') ?: 'http://localhost:3001';
$pingUrl    = rtrim($backendUrl, '/') . '/api/blockchain/document/health-check/hash';

$start = microtime_alias(true);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $pingUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
curl_setopt($ch, CURLOPT_USERAGENT, 'CICS-HealthCheck/1.0');

$response  = curl_exec($ch);
$httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

$latencyMs = round((microtime_alias(true) - $start) * 1000, 2);

if ($curlError) {
    $services['blockchain'] = [
        'ok'         => false,
        'latency_ms' => $latencyMs,
        'error'      => 'Connection error: ' . $curlError,
    ];
    $allHealthy = false;
} elseif ($httpCode >= 200 && $httpCode < 500) {
    $services['blockchain'] = [
        'ok'         => true,
        'latency_ms' => $latencyMs,
        'error'      => null,
    ];
} else {
    $services['blockchain'] = [
        'ok'         => false,
        'latency_ms' => $latencyMs,
        'error'      => 'Unexpected HTTP status: ' . $httpCode,
    ];
    $allHealthy = false;
}

// --- IPFS gateway check (HEAD request) -------------------------------------
$ipfsGateway = 'https://ipfs.io/';
$start       = microtime_alias(true);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $ipfsGateway);
curl_setopt($ch, CURLOPT_NOBODY, true);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
curl_setopt($ch, CURLOPT_USERAGENT, 'CICS-HealthCheck/1.0');

curl_exec($ch);
$httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

$latencyMs = round((microtime_alias(true) - $start) * 1000, 2);

if ($curlError) {
    $services['ipfs'] = [
        'ok'         => false,
        'latency_ms' => $latencyMs,
        'error'      => 'Connection error: ' . $curlError,
    ];
    $allHealthy = false;
} elseif ($httpCode >= 200 && $httpCode < 400) {
    $services['ipfs'] = [
        'ok'         => true,
        'latency_ms' => $latencyMs,
        'error'      => null,
    ];
} else {
    $services['ipfs'] = [
        'ok'         => false,
        'latency_ms' => $latencyMs,
        'error'      => 'Unexpected HTTP status: ' . $httpCode,
    ];
    $allHealthy = false;
}

http_response_code($allHealthy ? 200 : 503);

echo json_encode([
    'ok'        => $allHealthy,
    'services'  => $services,
    'timestamp' => time(),
]);

