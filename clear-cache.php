<?php
/**
 * Clear Cache API
 * Clears the file cache
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/FileCache.php';

// Start session to check authentication
startSecureSession();

// Check if user is logged in as admin
if (!isLoggedIn('admin')) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized. Please log in as admin.']);
    exit;
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

try {
    $fileCache = new FileCache();
    $clearedCount = $fileCache->clearCache();
    
    echo json_encode([
        'success' => true,
        'cleared_files' => $clearedCount,
        'message' => "Successfully cleared {$clearedCount} cached files"
    ]);
    
} catch (Exception $e) {
    error_log('Clear cache error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage()]);
}
?>
