<?php
/**
 * API endpoint to get detailed information about a specific notification
 * Used by the intelligent support message detection system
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

// Get notification ID from query parameter
$notification_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$notification_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing notification ID']);
    exit;
}

try {
    $user_id = getUserId();
    $db = getDBConnection();
    
    if (!$db) {
        throw new Exception('Database connection failed');
    }
    
    // Get notification details - ensure it belongs to the current user
    $stmt = $db->prepare("
        SELECT id, type, title, message, related_id, is_read, created_at 
        FROM notifications 
        WHERE id = ? AND user_id = ?
    ");
    $stmt->execute([$notification_id, $user_id]);
    $notification = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$notification) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Notification not found or access denied']);
        exit;
    }
    
    // Add additional context based on notification type
    $additional_context = null;
    
    switch ($notification['type']) {
        case 'exercise_message':
        case 'exercise_meeting':
            if ($notification['related_id']) {
                // Get exercise submission details
                $stmt = $db->prepare("
                    SELECT es.id, es.exercise_id, e.title as exercise_title 
                    FROM exercise_submissions es 
                    LEFT JOIN exercises e ON es.exercise_id = e.id 
                    WHERE es.id = ?
                ");
                $stmt->execute([$notification['related_id']]);
                $additional_context = $stmt->fetch(PDO::FETCH_ASSOC);
            }
            break;
            
        case 'payment_request':
        case 'payment_approved':
        case 'payment_rejected':
            if ($notification['related_id']) {
                // Get payment request details
                $stmt = $db->prepare("
                    SELECT id, amount, status, phone_number, created_at 
                    FROM payment_requests 
                    WHERE id = ? AND user_id = ?
                ");
                $stmt->execute([$notification['related_id'], $user_id]);
                $additional_context = $stmt->fetch(PDO::FETCH_ASSOC);
            }
            break;
            
        case 'info':
            // For info type, check if it's support-related by examining related_id
            if ($notification['related_id']) {
                // Check if related_id refers to a contact message
                $stmt = $db->prepare("
                    SELECT id, subject, created_at, status 
                    FROM contact_messages 
                    WHERE id = ? AND user_id = ?
                ");
                $stmt->execute([$notification['related_id'], $user_id]);
                $contact_message = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($contact_message) {
                    $additional_context = $contact_message;
                    $notification['is_support_related'] = true;
                }
            }
            break;
    }
    
    // Format response
    $response = [
        'success' => true,
        'notification' => [
            'id' => $notification['id'],
            'type' => $notification['type'],
            'title' => $notification['title'],
            'message' => $notification['message'],
            'related_id' => $notification['related_id'],
            'is_read' => (bool)$notification['is_read'],
            'created_at' => $notification['created_at'],
            'formatted_time' => formatNotificationTime($notification['created_at'])
        ]
    ];
    
    // Add context if available
    if ($additional_context) {
        $response['context'] = $additional_context;
    }
    
    // Add support detection flag for info notifications
    if (isset($notification['is_support_related'])) {
        $response['notification']['is_support_related'] = true;
    }
    
    echo json_encode($response);

} catch (Exception $e) {
    error_log("Error in get-notification-details.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Internal server error'
    ]);
}
?>