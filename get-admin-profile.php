<?php
/**
 * API: Get Admin Profile
 */

require_once __DIR__ . '/../includes/functions.php';
requireLogin('admin');

header('Content-Type: application/json');

$pdo = getDBConnection();
$adminId = $_SESSION['user_id'];

try {
    $stmt = $pdo->prepare('SELECT * FROM admin_profiles WHERE admin_id = ?');
    $stmt->execute([$adminId]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$profile) {
        // Create default profile if it doesn't exist
        $stmt = $pdo->prepare('INSERT INTO admin_profiles (admin_id) VALUES (?)');
        $stmt->execute([$adminId]);
        
        $stmt = $pdo->prepare('SELECT * FROM admin_profiles WHERE admin_id = ?');
        $stmt->execute([$adminId]);
        $profile = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    echo json_encode([
        'success' => true,
        'profile' => $profile
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error loading profile: ' . $e->getMessage()
    ]);
}
