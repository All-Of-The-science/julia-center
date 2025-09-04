<?php
/**
 * API endpoint to delete all unread notifications for the current user
 * This replaces the "mark all as read" functionality with complete removal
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

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

try {
    $user_id = getUserId();
    
    // Get count of unread notifications before deleting
    $unread_count_before = getUnreadNotificationsCount($user_id);
    
    if ($unread_count_before === 0) {
        echo json_encode([
            'success' => true,
            'message' => 'No unread notifications to delete',
            'deleted_count' => 0,
            'unread_count' => 0
        ]);
        exit;
    }
    
    // Delete all unread notifications
    $result = deleteAllUnreadNotifications($user_id);
    
    if ($result) {
        // Get updated unread count (should be 0 now)
        $unread_count_after = getUnreadNotificationsCount($user_id);
        
        echo json_encode([
            'success' => true,
            'message' => "Successfully deleted $unread_count_before unread notifications",
            'deleted_count' => $unread_count_before,
            'unread_count' => $unread_count_after
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to delete notifications']);
    }

} catch (Exception $e) {
    error_log("Error in delete-all-unread-notifications.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Internal server error'
    ]);
}
?>