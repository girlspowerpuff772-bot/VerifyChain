<?php
/**
 * View Document API - Enhanced with DocumentRetrieval Service
 */

require_once __DIR__ . '/../includes/DocumentRetrieval.php';

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin_id'])) {
    header('HTTP/1.1 403 Forbidden');
    echo 'Access denied. Please log in.';
    exit;
}

$documentId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$forceDownload = isset($_GET['download']) && $_GET['download'] === '1';

if ($documentId <= 0) {
    header('HTTP/1.1 400 Bad Request');
    echo 'Invalid document ID';
    exit;
}

try {
    // Use DocumentRetrieval service
    $retrieval = new DocumentRetrieval();
    $result = $retrieval->retrieveDocument($documentId);

    if ($result['success']) {
        // Set appropriate headers based on source
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: frame-ancestors 'self'");
        
        // Disable output buffering for large files
        if (function_exists('ob_get_level')) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
        }

        header('Content-Type: ' . $result['mimeType']);
        
        $disposition = $forceDownload ? 'attachment' : 'inline';
        header('Content-Disposition: ' . $disposition . '; filename="' . addslashes($result['fileName']) . '"');
        header('Content-Length: ' . $result['fileSize']);
        
        // Cache headers based on source
        if ($result['source'] === 'cache') {
            header('X-Document-Source: cache');
            header('Cache-Control: private, max-age=3600');
        } else if ($result['source'] === 'ipfs') {
            header('X-Document-Source: ipfs');
            header('Cache-Control: private, max-age=86400');
            if (isset($result['gateway'])) {
                header('X-IPFS-Gateway: ' . $result['gateway']);
                header('X-Gateway-Response-Time: ' . $result['gatewayResponseTime'] . 'ms');
            }
        } else {
            header('X-Document-Source: local');
            header('Cache-Control: private, max-age=0, must-revalidate');
        }
        
        header('X-Load-Time: ' . $result['loadTime'] . 'ms');
        
        echo $result['content'];
    } else {
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode([
            'error' => $result['message'],
            'suggestions' => $result['suggestions'] ?? [],
            'loadTime' => $result['loadTime']
        ]);
    }
    
} catch (Exception $e) {
    error_log('View document error: ' . $e->getMessage());
    header('HTTP/1.1 500 Internal Server Error');
    echo 'Error retrieving document';
}
?>
