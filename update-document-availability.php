<?php
/**
 * Update Document Availability API
 * Updates documents.availability for admin document verification.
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
$availability = isset($input['availability']) ? trim((string) $input['availability']) : '';

if ($documentId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Document ID is required']);
    exit;
}

$validAvailability = ['public', 'private'];
if (!in_array($availability, $validAvailability)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid availability value']);
    exit;
}

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare('UPDATE documents SET availability = ? WHERE id = ?');
    $stmt->execute([$availability, $documentId]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Document not found']);
        exit;
    }

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    error_log('update-document-availability error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
