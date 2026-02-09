<?php
/**
 * Admin Document Review API
 * Approve or decline documents. Decline requires a message.
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

startSecureSession();

if (!isLoggedIn('admin')) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized. Admin only.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || !isset($input['document_id']) || !isset($input['action'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing document_id or action']);
    exit;
}

$documentId = (int) $input['document_id'];
$action = strtolower(trim($input['action']));
$reviewMessage = isset($input['review_message']) ? trim($input['review_message']) : '';

if (!in_array($action, ['approve', 'decline'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Action must be approve or decline']);
    exit;
}

if ($action === 'decline' && $reviewMessage === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'A message is required when declining']);
    exit;
}

try {
    $pdo = getDBConnection();
    $adminId = (int) $_SESSION['user_id'];

    $stmt = $pdo->prepare("
        SELECT id, document_name, document_control_id, status, uploaded_by, uploaded_by_type
        FROM documents WHERE id = ?
    ");
    $stmt->execute([$documentId]);
    $doc = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$doc) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Document not found']);
        exit;
    }

    if ($doc['status'] !== 'pending') {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Document is not pending review']);
        exit;
    }

    $newStatus = $action === 'approve' ? 'approved' : 'declined';

    $stmt = $pdo->prepare("
        UPDATE documents
        SET status = ?, review_message = ?, reviewed_by = ?, reviewed_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$newStatus, $action === 'decline' ? $reviewMessage : null, $adminId, $documentId]);

    logAudit($pdo, $adminId, 'admin', $action === 'approve' ? 'DOCUMENT_APPROVED' : 'DOCUMENT_DECLINED',
        ($action === 'approve' ? 'Approved' : 'Declined') . " document: {$doc['document_name']} (ID: $documentId)" . ($action === 'decline' ? '. Message: ' . $reviewMessage : ''),
        $_SERVER['REMOTE_ADDR'] ?? null);

    echo json_encode([
        'success' => true,
        'documentId' => $documentId,
        'status' => $newStatus,
        'message' => $action === 'approve' ? 'Document approved.' : 'Document declined.'
    ]);
} catch (Exception $e) {
    error_log('Review document error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error']);
}
