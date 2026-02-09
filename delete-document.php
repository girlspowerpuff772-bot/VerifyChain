<?php
/**
 * Delete Document API
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . url('login.php'));
    exit;
}

$documentId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($documentId <= 0) {
    header('Location: ' . url('admin/document-management.php?error=Invalid document ID'));
    exit;
}

try {
    $pdo = getDBConnection();
    
    // Get document info first
    $stmt = $pdo->prepare('SELECT * FROM documents WHERE id = ?');
    $stmt->execute([$documentId]);
    $document = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$document) {
        header('Location: ' . url('admin/document-management.php?error=Document not found'));
        exit;
    }
    
    // Delete associated transactions first (foreign key constraint)
    $stmt = $pdo->prepare('DELETE FROM transactions WHERE document_id = ?');
    $stmt->execute([$documentId]);
    
    // Delete the document record
    $stmt = $pdo->prepare('DELETE FROM documents WHERE id = ?');
    $stmt->execute([$documentId]);
    
    // Delete the physical file if it exists
    $filePath = __DIR__ . '/../uploads/documents/' . $document['file_name'];
    if (file_exists($filePath)) {
        unlink($filePath);
    }
    
    // Log the action
    $stmt = $pdo->prepare('INSERT INTO audit_logs (user_id, user_type, user_name, action, description, ip_address) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([
        $_SESSION['user_id'],
        'admin',
        $_SESSION['username'] ?? 'Admin',
        'DOCUMENT_DELETE',
        'Deleted document: ' . $document['document_name'] . ' (ID: ' . $document['document_control_id'] . ')',
        $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
    ]);
    
    header('Location: ' . url('admin/document-management.php?success=Document deleted successfully'));
    exit;
    
} catch (PDOException $e) {
    error_log('Delete document error: ' . $e->getMessage());
    header('Location: ' . url('admin/document-management.php?error=Failed to delete document'));
    exit;
}
