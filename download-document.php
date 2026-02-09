<?php
/**
 * Download Document API
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/DocumentDownload.php';

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin_id'])) {
    header('HTTP/1.1 403 Forbidden');
    echo 'Access denied. Please log in.';
    exit;
}

$documentId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($documentId <= 0) {
    header('HTTP/1.1 400 Bad Request');
    echo 'Invalid document ID';
    exit;
}

try {
    $pdo = getDBConnection();
    
    // Student downloads are disabled - reject immediately
    $userType = isset($_SESSION['admin_id']) ? 'admin' : ($_SESSION['user_type'] ?? '');
    if ($userType === 'student') {
        header('HTTP/1.1 403 Forbidden');
        echo 'Download requests are disabled. Students can only view documents online.';
        exit;
    }
    
    // Admin download logic (existing)
    if (isset($_SESSION['admin_id']) || isset($_SESSION['user_id'])) {
        // Initialize document download service
        $documentDownload = new DocumentDownload();
        
        // Get user info from session
        $userId = $_SESSION['admin_id'] ?? $_SESSION['user_id'];
        $userType = isset($_SESSION['admin_id']) ? 'admin' : ($_SESSION['user_type'] ?? '');
        
        // Download document with fallback mechanism
        $result = $documentDownload->downloadDocument($documentId, $userId, $userType);
        
        if (!$result['success']) {
            header('HTTP/1.1 404 Not Found');
            echo $result['message'] ?: 'Document not available';
            exit;
        }
        
        // Serve the file
        $filePath = $result['file_path'];
        $mimeType = $result['file_type'] ?: 'application/octet-stream';
        
        header('Content-Type: ' . $mimeType);
        header('Content-Disposition: attachment; filename="' . $result['file_name'] . '"');
        header('Content-Length: ' . $result['file_size']);
        header('Cache-Control: no-cache, must-revalidate');
        
        readfile($filePath);
        exit;
    }
    
} catch (Exception $e) {
    error_log('Download document error: ' . $e->getMessage());
    header('HTTP/1.1 500 Internal Server Error');
    echo 'Error downloading document';
    exit;
}
