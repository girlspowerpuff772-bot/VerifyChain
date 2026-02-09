<?php
/**
 * Public Verification API by Document Control ID
 * GET /api/verify-by-id.php?document_control_id=...
 *
 * Uses BlockchainVerification::comprehensiveVerification() to compute:
 *  - database status
 *  - IPFS verification
 *  - blockchain verification
 *  - overall confidence and timestamps
 *
 * Does NOT require authentication.
 */

use PDO;

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/ipfs.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/BlockchainVerification.php';
require_once __DIR__ . '/../includes/DocumentRetrieval.php';
require_once __DIR__ . '/../includes/SyncService.php';

// Simple IP-based rate limiting: max 10 requests/minute
function rateLimitVerifyById(): bool {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $key = 'public_verify_' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $ip);
    $now = time();
    $window = 60;
    $maxRequests = 10;

    $dir = __DIR__ . '/../cache';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $file = $dir . '/' . $key . '.json';

    $data = ['start' => $now, 'count' => 0];
    if (file_exists($file)) {
        $raw = @file_get_contents($file);
        if ($raw !== false) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && isset($decoded['start'], $decoded['count'])) {
                $data = $decoded;
            }
        }
    }

    if ($now - $data['start'] > $window) {
        $data = ['start' => $now, 'count' => 0];
    }

    if ($data['count'] >= $maxRequests) {
        return false;
    }

    $data['count']++;
    @file_put_contents($file, json_encode($data));
    return true;
}

try {
    if (!rateLimitVerifyById()) {
        ob_clean();
        http_response_code(429);
        echo json_encode([
            'success' => false,
            'message' => 'Too many verification requests. Please wait a moment and try again.',
        ]);
        exit;
    }
    
    // Check internet connectivity before verification
    $syncService = new SyncService();
    if (!$syncService->checkInternetConnectivity()) {
        ob_clean();
        http_response_code(200);
        echo json_encode([
            'success' => false,
            'message' => 'Cannot verify documents while offline. Please check your internet connection.'
        ]);
        exit;
    }

    $controlId = trim($_GET['document_control_id'] ?? '');

    if ($controlId === '') {
        ob_clean();
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'document_control_id is required.',
        ]);
        exit;
    }

    // Basic format validation – keep lenient but non-empty
    if (strlen($controlId) < 4 || strlen($controlId) > 128) {
        ob_clean();
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid document_control_id format.',
        ]);
        exit;
    }

    $pdo = getDBConnection();

    // Only allow publicly-verifiable documents, per plan
    $availabilityFilter = "availability = 'public'";

    $stmt = $pdo->prepare("
        SELECT *
        FROM documents
        WHERE document_control_id = :control_id
          AND {$availabilityFilter}
        LIMIT 1
    ");
    $stmt->bindValue(':control_id', $controlId, PDO::PARAM_STR);
    $stmt->execute();
    $document = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$document) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Document not found or not available for public verification.',
        ]);
        exit;
    }

    // Perform comprehensive verification using existing service (uses IPFS_FAST_MODE config)
    $verification = BlockchainVerification::comprehensiveVerification($document, getIpfsFastMode());

    $overall = $verification['overall'] ?? [
        'verified' => false,
        'confidence' => 0,
        'verified_sources' => 1,
        'total_sources' => 3,
    ];

    $isVerified = (bool) ($overall['verified'] ?? false);
    $confidence = (float) ($overall['confidence'] ?? 0.0);

    // Initialize DocumentRetrieval to get gateway info
    $retrieval = new DocumentRetrieval();
    
    $response = [
        'success'               => true,
        'isValid'               => $isVerified,
        'verification'          => $verification,
        'confidence'            => $confidence,
        'document_control_id'   => $document['document_control_id'],
        'document_name'         => $document['document_name'],
        'file_type'             => $document['file_type'],
        'file_size'             => $document['file_size'],
        'upload_date'           => $document['upload_date'],
        'ipfs_hash'             => $document['ipfs_hash'],
        'blockchain_tx_hash'    => $document['blockchain_tx_hash'],
        'availability'          => $document['availability'],
        // Always show uploader as CICS for public portal
        'uploader'              => 'CICS',
        // Enhanced fields for new viewer system
        'local_view_path'       => 'public-viewer.php?control_id=' . urlencode($document['document_control_id']),
        'ipfs_gateways'         => $retrieval->getAvailableGateways(),
    ];

    // Attach IPFS verification details if present
    if (isset($verification['details']['ipfs'])) {
        $response['ipfsVerification'] = $verification['details']['ipfs'];
    }

    // Attach blockchain verification details if present
    if (isset($verification['details']['blockchain'])) {
        $response['blockchainVerification'] = $verification['details']['blockchain'];
    }

    // Attach hash comparison data if present
    if (isset($verification['hash_comparison'])) {
        $response['hash_comparison'] = $verification['hash_comparison'];
        $response['source_of_truth'] = 'blockchain';
    }

    ob_clean();
    echo json_encode($response);
} catch (Throwable $e) {
    ob_clean();
    error_log('verify-by-id error: ' . $e->getMessage() . ' | Trace: ' . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Verification service temporarily unavailable. Please try again later.',
    ]);
}

