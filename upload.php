<?php
/**
 * Document Upload API Handler
 * Handles file uploads with SHA-256 hash and database recording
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
require_once __DIR__ . '/../includes/SyncService.php';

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

// Check if file was uploaded
if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    $errorMessage = 'No file uploaded';
    if (isset($_FILES['file'])) {
        switch ($_FILES['file']['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $errorMessage = 'File too large';
                break;
            case UPLOAD_ERR_PARTIAL:
                $errorMessage = 'File partially uploaded';
                break;
            case UPLOAD_ERR_NO_FILE:
                $errorMessage = 'No file selected';
                break;
            default:
                $errorMessage = 'Upload error code: ' . $_FILES['file']['error'];
        }
    }
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $errorMessage]);
    exit;
}

$file = $_FILES['file'];
$availability = isset($_POST['availability']) ? $_POST['availability'] : 'confidential';
$customFileName = isset($_POST['customFileName']) ? trim($_POST['customFileName']) : '';
$originalExtension = isset($_POST['originalExtension']) ? $_POST['originalExtension'] : '';
$category = isset($_POST['category']) ? trim($_POST['category']) : '';

// Initialize database connection
$pdo = getDBConnection();

// Validate custom filename
if (empty($customFileName)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Custom file name is required']);
    exit;
}

// Validate availability
$validAvailability = ['public', 'private'];
if (!in_array($availability, $validAvailability)) {
    $availability = 'private';
}

// Validate file size (10MB max)
$maxSize = 10 * 1024 * 1024;
if ($file['size'] > $maxSize) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'File size exceeds 10MB limit']);
    exit;
}

// Allowed file types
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

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mimeType, $allowedTypes)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'File type not allowed: ' . $mimeType]);
    exit;
}

try {
    // Initialize sync service
    $syncService = new SyncService();
    
    // Check internet connectivity before processing upload
    if (!$syncService->checkInternetConnectivity()) {
        http_response_code(200);
        echo json_encode([
            'success' => false,
            'error' => 'Cannot upload documents while offline. Please check your internet connection.'
        ]);
        exit;
    }
    
    // Get admin user ID from session
    $uploadedBy = $_SESSION['user_id'];
    
    // Get original filename
    $originalName = $file['name'];
    
    // Calculate SHA256 hash for duplicate detection
    $sha256Hash = hash_file('sha256', $file['tmp_name']);
    
    // Debug logging
    error_log("Upload attempt - Filename: $originalName, Size: {$file['size']}, User: $uploadedBy, Hash: $sha256Hash");
    
    // Check for duplicate files by SHA256 hash (global check - all users)
    
    // First try with uploader name lookup, fall back to simple query if tables don't exist
    $duplicate = null;
    $uploaderName = "Unknown";
    
    try {
        $duplicateCheck = $pdo->prepare('
            SELECT d.id, d.document_control_id, d.document_name, d.upload_date, d.sha256_hash, d.ipfs_hash, d.blockchain_tx_hash, d.uploaded_by, d.uploaded_by_type,
                   COALESCE(u.full_name, f.full_name, "Unknown") as uploader_name
            FROM documents d
            LEFT JOIN users u ON d.uploaded_by = u.id AND d.uploaded_by_type = "admin"
            LEFT JOIN faculty f ON d.uploaded_by = f.id AND d.uploaded_by_type = "faculty"
            WHERE d.sha256_hash = ?
            LIMIT 1
        ');
        $duplicateCheck->execute([$sha256Hash]);
        $duplicate = $duplicateCheck->fetch(PDO::FETCH_ASSOC);
        if ($duplicate) {
            $uploaderName = $duplicate['uploader_name'];
        }
    } catch (PDOException $e) {
        // If uploader tables don't exist, use simple query
        $duplicateCheck = $pdo->prepare('
            SELECT d.id, d.document_control_id, d.document_name, d.upload_date, d.sha256_hash, d.ipfs_hash, d.blockchain_tx_hash, d.uploaded_by, d.uploaded_by_type
            FROM documents d
            WHERE d.sha256_hash = ?
            LIMIT 1
        ');
        $duplicateCheck->execute([$sha256Hash]);
        $duplicate = $duplicateCheck->fetch(PDO::FETCH_ASSOC);
    }
    
    if ($duplicate) {
        // File already exists - return detailed info with uploader details
        http_response_code(409); // Conflict
        echo json_encode([
            'success' => false,
            'error' => 'Duplicate file detected',
            'message' => 'A document with this exact content has already been uploaded',
            'duplicate' => [
                'documentId' => $duplicate['id'],
                'documentControlId' => $duplicate['document_control_id'],
                'documentName' => $duplicate['document_name'],
                'uploadDate' => $duplicate['upload_date'],
                'sha256Hash' => $duplicate['sha256_hash'],
                'ipfsHash' => $duplicate['ipfs_hash'],
                'blockchainTxHash' => $duplicate['blockchain_tx_hash'],
                'uploadedBy' => $uploaderName,
                'uploaderType' => $duplicate['uploaded_by_type']
            ],
            'filename' => $originalName,
            'sha256Hash' => $sha256Hash
        ]);
        exit;
    }
    
    // Handle file upload with offline support
    $result = $syncService->handleFileUpload($file, $customFileName, $uploadedBy, 'admin', $availability, $originalExtension, $category, $assignedFacultyIds);
    
    error_log("Upload result: " . json_encode($result));
    
    if ($result['success']) {
        // Log the upload
        logAudit($pdo, $uploadedBy, 'admin', 'DOCUMENT_UPLOAD', 
            "Uploaded document: {$originalName} (ID: {$result['document_id']})", 
            $_SERVER['REMOTE_ADDR'] ?? null);
        
        // Log audit trail
        logAudit($pdo, $_SESSION['user_id'], 'admin', 'DOCUMENT_UPLOAD', 
            "Document '{$customFileName}' uploaded with availability: {$availability}", 
            $_SERVER['REMOTE_ADDR'] ?? null);
        
        // Return success response
        echo json_encode([
            'success' => true,
            'documentId' => $result['document_id'],
            'documentControlId' => $result['document_control_id'] ?? null,
            'filename' => $originalName,
            'fileSize' => $file['size'],
            'sha256Hash' => $sha256Hash,
            'availability' => $availability,
            'message' => $result['message']
        ]);
    } else {
        // Upload failed
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => $result['message'],
            'filename' => $originalName,
            'sha256Hash' => $sha256Hash
        ]);
    }
    
} catch (Exception $e) {
    error_log('Upload error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage()]);
}
