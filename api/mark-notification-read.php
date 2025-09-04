<?php
/**
 * API endpoint to mark a specific notification as read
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

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$notification_id = $input['notification_id'] ?? null;

if (!$notification_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing notification ID']);
    exit;
}

try {
    $result = markNotificationAsRead($notification_id);
    
    echo json_encode([
        'success' => $result,
        'message' => $result ? 'Notification marked as read' : 'Failed to mark notification as read'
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