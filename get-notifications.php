<?php
/**
 * API endpoint to get notifications for admin users
 * Supports admin notification types only
 */

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = $_SESSION['user_id'];
$userType = $_SESSION['user_type'];

try {
    $pdo = getDBConnection();
    
    // Build query for admin notifications
    if ($userType === 'admin') {
        // Admin gets system notifications only
        $stmt = $pdo->prepare("
            SELECT n.id, n.type, n.title, n.message, n.related_id, n.is_read, n.created_at,
                   d.document_name AS doc_name
            FROM notifications n
            LEFT JOIN documents d ON d.id = n.related_id
            WHERE n.user_id = ? AND n.user_type = 'admin'
            ORDER BY n.created_at DESC
            LIMIT 20
        ");
        $stmt->execute([$userId]);
    } else {
        // Unknown user type - return empty
        echo json_encode(['success' => true, 'notifications' => []]);
        exit;
    }
    
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get unread count for admin
    $unreadStmt = $pdo->prepare("
        SELECT COUNT(*) as unread_count 
        FROM notifications 
        WHERE user_id = ? AND user_type = ? AND is_read = 0
    ");
    $unreadStmt->execute([$userId, $userType]);
    $unreadCount = $unreadStmt->fetch(PDO::FETCH_ASSOC)['unread_count'];
    
    $notifications = [];
    foreach ($rows as $r) {
        $document_name = $r['doc_name'] ?? '';
        
        $notifications[] = [
            'id' => $r['id'],
            'type' => $r['type'],
            'title' => $r['title'],
            'message' => $r['message'],
            'related_id' => $r['related_id'],
            'is_read' => (bool) $r['is_read'],
            'created_at' => $r['created_at'],
            'document_name' => $document_name
        ];
    }
    
    echo json_encode([
        'success' => true,
        'notifications' => $notifications,
        'unread_count' => (int) $unreadCount
    ]);
    
} catch (PDOException $e) {
    error_log("Database error in get-notifications.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
