<?php
/**
 * Update Document Category API
 * Updates documents.document_category for admin document verification.
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/paths.php';
require_once __DIR__ . '/../includes/functions.php';

startSecureSession();

if (!isLoggedIn('admin')) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: [];
$documentId = isset($input['documentId']) ? (int) $input['documentId'] : 0;
$category = isset($input['category']) ? trim((string) $input['category']) : null;

if ($documentId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Document ID is required']);
    exit;
}

$validCategories = ['', 'Announcement', 'Meeting', 'Routing Slip', 'College Documents', 'Other'];
if ($category !== null && $category !== '' && !in_array($category, $validCategories)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid category value']);
    exit;
}

$categoryValue = ($category === '' || $category === null) ? null : $category;

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare('UPDATE documents SET document_category = ? WHERE id = ?');
    $stmt->execute([$categoryValue, $documentId]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Document not found']);
        exit;
    }

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    error_log('update-document-category error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
