<?php
/**
 * API: Update Admin Profile
 */

require_once __DIR__ . '/../includes/functions.php';
requireLogin('admin');

header('Content-Type: application/json');

$pdo = getDBConnection();
$adminId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    $fullName = $_POST['full_name'] ?? '';
    $profilePicture = $_POST['profile_picture'] ?? '';

    // Update admin table directly
    $stmt = $pdo->prepare('UPDATE admin SET 
        full_name = ?, 
        profile_picture = ?,
        updated_at = CURRENT_TIMESTAMP 
        WHERE id = ?');
    
    $stmt->execute([$fullName, $profilePicture, $adminId]);

    echo json_encode([
        'success' => true,
        'message' => 'Profile updated successfully'
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error updating profile: ' . $e->getMessage()
    ]);
}
