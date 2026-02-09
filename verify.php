<?php
/**
 * Document Verification API with Blockchain Support
 */

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors in JSON response
ini_set('log_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once '../config/database.php';
require_once '../config/ipfs.php';
require_once '../includes/functions.php';
require_once '../includes/BlockchainVerification.php';
require_once '../includes/SyncService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    // Check internet connectivity before verification
    $syncService = new SyncService();
    if (!$syncService->checkInternetConnectivity()) {
        http_response_code(200);
        echo json_encode([
            'success' => false,
            'message' => 'Cannot verify documents while offline. Please check your internet connection.'
        ]);
        exit;
    }
    
    // Check if file was uploaded
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
        exit;
    }

    $file = $_FILES['file'];
    
    // Validate file
    $maxSize = 10 * 1024 * 1024; // 10MB
    $allowedTypes = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'image/jpeg',
        'image/png',
        'image/gif',
        'text/plain'
    ];

    if ($file['size'] > $maxSize) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'File size exceeds 10MB limit']);
        exit;
    }

    if (!in_array($file['type'], $allowedTypes)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'File type not supported']);
        exit;
    }

    // Compute SHA-256 hash of the uploaded file
    $fileHash = hash_file('sha256', $file['tmp_name']);
    
    if (!$fileHash) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to compute file hash']);
        exit;
    }

    // Search for document with matching SHA256 hash in database
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT * FROM documents WHERE sha256_hash = ?");
    $stmt->execute([$fileHash]);
    $document = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get user info for notifications
    $userId = isset($_POST['userId']) ? intval($_POST['userId']) : null;
    $userRole = isset($_POST['userRole']) ? $_POST['userRole'] : 'admin';
    
    if ($document) {
        try {
            // Document found in database - now perform comprehensive verification (uses IPFS_FAST_MODE config)
            $comprehensiveResult = BlockchainVerification::comprehensiveVerification($document, getIpfsFastMode());
            
            // Determine verification status based on comprehensive results
            $isVerified = $comprehensiveResult['overall']['verified'];
            $confidence = $comprehensiveResult['overall']['confidence'];
            
            // Build enhanced response with all verification details
            $response = [
                'success' => true,
                'isValid' => $isVerified,
                'message' => $isVerified 
                    ? "Document verified successfully with {$confidence}% confidence across multiple sources." 
                    : "Document found but verification incomplete. Confidence: {$confidence}%",
                'documentControlId' => $document['document_control_id'],
                'fileName' => $document['document_name'],
                'sha256Hash' => $document['sha256_hash'],
                'ipfsHash' => $document['ipfs_hash'],
                'uploadDate' => $document['upload_date'],
                'fileSize' => $document['file_size'],
                'fileType' => $document['file_type'],
                'availability' => $document['availability'],
                'blockchainTxHash' => $document['blockchain_tx_hash'],
                
                // Enhanced verification details
                'verification' => $comprehensiveResult,
                'verificationLevel' => $isVerified ? 'comprehensive' : 'database_only',
                'confidence' => $confidence,
                'verifiedSources' => $comprehensiveResult['overall']['verified_sources'],
                'totalSources' => $comprehensiveResult['overall']['total_sources']
            ];
            
            // Add specific verification details for each source
            if (isset($comprehensiveResult['details']['ipfs'])) {
                $response['ipfsVerification'] = $comprehensiveResult['details']['ipfs'];
            }
            
            if (isset($comprehensiveResult['details']['blockchain'])) {
                $response['blockchainVerification'] = $comprehensiveResult['details']['blockchain'];
            }
            
            // Add hash comparison data if present
            if (isset($comprehensiveResult['hash_comparison'])) {
                $response['hash_comparison'] = $comprehensiveResult['hash_comparison'];
                $response['source_of_truth'] = 'blockchain';
                $response['tampering_location'] = $comprehensiveResult['hash_comparison']['tampering_location'];
            }
            
            echo json_encode($response);
            
        } catch (Exception $e) {
            // Fallback to basic verification if blockchain verification fails
            error_log("Blockchain verification failed: " . $e->getMessage());
            
            echo json_encode([
                'success' => true,
                'isValid' => true,
                'message' => 'Document verified successfully (database verification only). Blockchain verification temporarily unavailable.',
                'documentControlId' => $document['document_control_id'],
                'fileName' => $document['document_name'],
                'sha256Hash' => $document['sha256_hash'],
                'ipfsHash' => $document['ipfs_hash'],
                'uploadDate' => $document['upload_date'],
                'fileSize' => $document['file_size'],
                'fileType' => $document['file_type'],
                'availability' => $document['availability'],
                'blockchainTxHash' => $document['blockchain_tx_hash'],
                'verificationLevel' => 'database_only',
                'confidence' => 33.3, // Database only
                'verifiedSources' => 1,
                'totalSources' => 3,
                'error' => 'Blockchain verification unavailable: ' . $e->getMessage()
            ]);
        }
    } else {
        // No matching document found
        
        // Create failure notification for admin
        if ($userId && $userRole === 'admin') {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO notifications (user_id, user_type, type, title, message, related_id) 
                    VALUES (?, 'admin', 'system', ?, ?, NULL)
                ");
                $stmt->execute([
                    $userId,
                    'Document Verification Failed',
                    "File \"{$file['name']}\" verification failed. No matching document found in blockchain records. This file has not been uploaded to the system."
                ]);
            } catch (Exception $e) {
                error_log("Failed to create verification notification: " . $e->getMessage());
            }
        }
        
        echo json_encode([
            'success' => true,
            'isValid' => false,
            'message' => 'No matching document found in blockchain records. This file has not been uploaded to the system. Only files that have been uploaded can be verified.',
            'computedHash' => $fileHash
        ]);
    }

} catch (Exception $e) {
    error_log("Verification error: " . $e->getMessage());
    
    // Create error notification for admin
    $userId = isset($_POST['userId']) ? intval($_POST['userId']) : null;
    $userRole = isset($_POST['userRole']) ? $_POST['userRole'] : 'admin';
    
    if ($userId && $userRole === 'admin') {
        try {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, user_type, type, title, message, related_id) 
                VALUES (?, 'admin', 'system', ?, ?, NULL)
            ");
            $fileName = isset($_FILES['file']['name']) ? $_FILES['file']['name'] : 'unknown file';
            $stmt->execute([
                $userId,
                'Verification System Error',
                "Verification error for file \"{$fileName}\": " . $e->getMessage() . ". Please contact support if this persists."
            ]);
        } catch (Exception $notifError) {
            error_log("Failed to create error notification: " . $notifError->getMessage());
        }
    }
    
    // Ensure we always return JSON
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'isValid' => false,
        'error' => 'Verification service error',
        'message' => 'An unexpected error occurred during verification: ' . $e->getMessage() . '. Please try again or contact support if the problem persists.',
        'technical' => [
            'file' => basename($e->getFile()),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]
    ]);
}
?>
