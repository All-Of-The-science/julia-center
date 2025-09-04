<?php
/**
 * API endpoint to delete a specific notification
 * This will completely remove the notification from the database
 */

header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

require_once '../session_init.php';
require_once '../auth.php';
require_once '../notifications.php';

// Check authentication
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$notification_id = $input['notification_id'] ?? null;

if (!$notification_id || !is_numeric($notification_id)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Valid notification ID required']);
    exit;
}

try {
    $user_id = getUserId();
    
    // Check if notification exists and belongs to user before deleting
    $db = getDBConnection();
    if (!$db) {
        throw new Exception('Database connection failed');
    }
    
    $stmt = $db->prepare("SELECT id, is_read FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->execute([$notification_id, $user_id]);
    $notification = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$notification) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Notification not found or access denied']);
        exit;
    }
    
    // Delete the notification
    $result = deleteNotification($notification_id, $user_id);
    
    if ($result) {
        // Get updated unread count
        $unread_count = getUnreadNotificationsCount($user_id);
        
        echo json_encode([
            'success' => true,
            'message' => 'Notification deleted successfully',
            'unread_count' => $unread_count,
            'was_unread' => !$notification['is_read'] // Tell frontend if this was an unread notification
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to delete notification']);
    }

} catch (Exception $e) {
    error_log("Error in delete-notification.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Internal server error'
    ]);
}
?>