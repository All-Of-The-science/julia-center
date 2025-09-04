<?php
/**
 * AJAX endpoint for fetching user notifications
 * Returns JSON response with notifications and unread count
 */

// Set JSON header
header('Content-Type: application/json');

// Include required files  
require_once 'session_init.php';
require_once 'auth.php';
require_once 'notifications.php';

// Enable error logging for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors in JSON response
ini_set('log_errors', 1);

// Check if user is logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Non autorisé', 'success' => false]);
    exit();
}

try {
    $user_id = getUserId();
    
    // Check if only count is requested (for auto-refresh)
    $count_only = isset($_GET['count_only']) && $_GET['count_only'] == '1';
    
    if ($count_only) {
        $unread_count = getUnreadNotificationCount($user_id);
        echo json_encode([
            'success' => true,
            'unread_count' => $unread_count
        ]);
        exit();
    }
    
    // Check if dropdown mode (latest 4 for dropdown widget)
    $dropdown_mode = isset($_GET['dropdown']) && $_GET['dropdown'] == '1';
    
    // Get limit from request (default 20, or 4 for dropdown)
    if ($dropdown_mode) {
        $limit = 4;
    } else {
        $limit = isset($_GET['limit']) ? min(50, max(1, (int)$_GET['limit'])) : 20;
    }
    
    // Get notifications with grouping
    $notifications = getUserNotifications($user_id, $limit);
    
    // Get unread count
    $unread_count = getUnreadNotificationCount($user_id);
    
    // Clean up old notifications (only if this user has notifications)
    if (!empty($notifications)) {
        cleanupOldNotifications();
    }
    
    // Format notifications for frontend
    $formatted_notifications = [];
    foreach ($notifications as $notification) {
        $formatted_notifications[] = [
            'id' => $notification['id'],
            'type' => $notification['type'],
            'title' => $notification['title'],
            'message' => $notification['message'],
            'related_id' => $notification['related_id'],
            'is_read' => $notification['is_read'],
            'created_at' => $notification['created_at'],
            'group_count' => $notification['group_count'],
            'latest_date' => $notification['latest_date'],
            'has_unread' => $notification['has_unread'],
            'formatted_time' => formatNotificationTime($notification['latest_date'] ?? $notification['created_at'])
        ];
    }
    
    echo json_encode([
        'success' => true,
        'notifications' => $formatted_notifications,
        'unread_count' => $unread_count,
        'total_count' => count($formatted_notifications)
    ]);
    
} catch (Exception $e) {
    error_log("Get Notifications AJAX Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'error' => 'Erreur serveur lors du chargement des notifications',
        'success' => false
    ]);
}
?>