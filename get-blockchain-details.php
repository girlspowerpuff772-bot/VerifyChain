<?php
/**
 * API Endpoint: Get Blockchain Details for a Document
 * Returns blockchain verification information for student transparency
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/paths.php';

// Check if user is logged in as student
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$documentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($documentId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid document ID']);
    exit;
}

try {
    $pdo = getDBConnection();
    
    // Get document with blockchain data
    $sql = "SELECT 
                d.id,
                d.document_name,
                d.document_control_id,
                d.sha256_hash,
                d.upload_date,
                d.file_type,
                d.file_size,
                d.availability,
                d.category,
                d.blockchain_tx_hash as transaction_hash,
                d.ipfs_hash,
                d.blockchain_synced,
                d.ipfs_synced,
                t.block_number,
                t.status as tx_status,
                t.created_at as tx_created_at,
                i.ipfs_url,
                i.created_at as ipfs_created_at
            FROM documents d
            LEFT JOIN transactions t ON d.id = t.document_id
            LEFT JOIN ipfs_hashes i ON d.id = i.document_id
            WHERE d.id = ?
            AND (LOWER(d.availability) = 'students_only' OR LOWER(d.availability) = 'both')
            LIMIT 1";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$documentId]);
    $document = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$document) {
        echo json_encode(['success' => false, 'message' => 'Document not found or not accessible']);
        exit;
    }
    
    // Format the response
    $response = [
        'success' => true,
        'data' => [
            'document' => [
                'name' => $document['document_name'],
                'control_id' => $document['document_control_id'],
                'file_type' => $document['file_type'],
                'file_size' => $document['file_size'] ? formatFileSize($document['file_size']) : 'N/A',
                'upload_date' => $document['upload_date'],
                'upload_date_formatted' => date('F d, Y \a\t g:i A', strtotime($document['upload_date'])),
                'category' => $document['category'] ?? null
            ],
            'blockchain' => [
                'transaction_hash' => $document['transaction_hash'],
                'block_number' => $document['block_number'],
                'status' => $document['tx_status'] ?? ($document['blockchain_synced'] ? 'confirmed' : 'pending'),
                'etherscan_url' => $document['transaction_hash'] ? 'https://sepolia.etherscan.io/tx/' . $document['transaction_hash'] : null,
                'stored_at' => $document['tx_created_at'],
                'stored_at_formatted' => $document['tx_created_at'] ? date('F d, Y \a\t g:i A', strtotime($document['tx_created_at'])) : null,
                'synced' => $document['blockchain_synced'] ?? false
            ],
            'ipfs' => [
                'hash' => $document['ipfs_hash'],
                'url' => $document['ipfs_url'],
                'gateway_url' => $document['ipfs_hash'] ? 'https://ipfs.io/ipfs/' . $document['ipfs_hash'] : null,
                'pinned_at' => $document['ipfs_created_at'],
                'pinned_at_formatted' => $document['ipfs_created_at'] ? date('F d, Y \a\t g:i A', strtotime($document['ipfs_created_at'])) : null,
                'synced' => $document['ipfs_synced'] ?? false
            ],
            'security' => [
                'sha256_hash' => $document['sha256_hash'],
                'is_verified' => ($document['tx_status'] === 'confirmed') || ($document['blockchain_synced'] && $document['transaction_hash']),
                'is_immutable' => !empty($document['transaction_hash']) && !empty($document['ipfs_hash'])
            ]
        ]
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    error_log("Blockchain details error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred']);
}

function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}
