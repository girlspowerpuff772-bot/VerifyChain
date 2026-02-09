<?php
/**
 * Update IPFS Configuration Handler
 * Handles AJAX requests to update IPFS fast mode setting
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Check if user is authenticated (admin only)
session_start();
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit;
}

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['fast_mode'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'fast_mode parameter is required']);
        exit;
    }
    
    $fastMode = $input['fast_mode'] ? 'true' : 'false';
    
    // Update environment file
    $envFile = __DIR__ . '/../.env';
    $envContent = '';
    $updated = false;
    
    if (file_exists($envFile)) {
        $envLines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        foreach ($envLines as $line) {
            if (strpos(trim($line), 'IPFS_FAST_MODE=') === 0) {
                $envContent .= "IPFS_FAST_MODE={$fastMode}\n";
                $updated = true;
            } else {
                $envContent .= $line . "\n";
            }
        }
        
        // If IPFS_FAST_MODE wasn't found, add it
        if (!$updated) {
            $envContent .= "\nIPFS_FAST_MODE={$fastMode}\n";
        }
        
        // Write back to file
        if (file_put_contents($envFile, $envContent) === false) {
            throw new Exception('Failed to update environment file');
        }
    } else {
        // Create new .env file with IPFS fast mode setting
        $envContent = "# IPFS Fast Mode Configuration\nIPFS_FAST_MODE={$fastMode}\n";
        if (file_put_contents($envFile, $envContent) === false) {
            throw new Exception('Failed to create environment file');
        }
    }
    
    // Log the change
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/../includes/functions.php';
    
    $pdo = getDBConnection();
    $userId = $_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? null;
    $userType = isset($_SESSION['admin_id']) ? 'admin' : 'user';
    
    logAudit($pdo, $userId, $userType, 'IPFS_CONFIG_UPDATE', 
             "IPFS Fast Mode set to: " . ($fastMode === 'true' ? 'ENABLED' : 'DISABLED'));
    
    echo json_encode([
        'success' => true,
        'message' => 'IPFS Fast Mode updated successfully',
        'fast_mode' => $fastMode === 'true'
    ]);
    
} catch (Exception $e) {
    error_log('IPFS Config Update Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update IPFS configuration: ' . $e->getMessage()
    ]);
}
?>
