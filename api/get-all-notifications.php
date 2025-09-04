<?php
/**
 * API endpoint to get all notifications for current user
 * Used by notification dropdown when "Show more" is clicked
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

try {
    $user_id = getUserId();
    
    // Get all notifications (not just recent ones)
    $notifications = getNotifications($user_id, 100, false);
    
    // Format notifications with additional info
    $formatted_notifications = [];
    foreach ($notifications as $notification) {
        $icon_data = getNotificationIcon($notification['type']);
        $formatted_notifications[] = [
            'id' => $notification['id'],
            'type' => $notification['type'],
            'title' => $notification['title'],
            'message' => $notification['message'],
            'related_id' => $notification['related_id'],
            'is_read' => (bool)$notification['is_read'],
            'created_at' => $notification['created_at'],
            'icon' => $icon_data['icon'],
            'color' => $icon_data['color'],
            'formatted_time' => formatNotificationTime($notification['created_at'])
        ];
    }
    
    echo json_encode([
        'success' => true,
        'notifications' => $formatted_notifications,
        'count' => count($formatted_notifications)
    ]);

} catch (Exception $e) {
    error_log("Error in get-all-notifications.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Internal server error'
    ]);
}
?>