<?php
/**
 * API endpoint to mark all notifications as read
 */

header('Content-Type: application/json');

// Include required files
require_once '../config.php';
require_once '../auth.php';
require_once '../db_connect.php';

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

try {
    $result = markAllNotificationsAsRead();
    
    echo json_encode([
        'success' => $result,
        'message' => $result ? 'All notifications marked as read' : 'Failed to mark notifications as read'
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => 'Server error',
        'message' => isDevelopment() ? $e->getMessage() : 'Internal server error'
    ]);
}
?>