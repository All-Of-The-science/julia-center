<?php
/**
 * API endpoint to get notification updates for real-time refresh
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

$since_timestamp = $_GET['since'] ?? null;
$user_id = getUserId();
$user_role = getUserRole();

if (!$since_timestamp) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing timestamp']);
    exit;
}

try {
    $db = getDBConnection();
    if ($db === null) {
        throw new Exception('Database connection failed');
    }
    
    // Convert JavaScript timestamp to MySQL datetime
    $since_datetime = date('Y-m-d H:i:s', $since_timestamp / 1000);
    
    // Get new notifications since the last check
    $stmt = $db->prepare("
        SELECT COUNT(*) as new_notifications,
               SUM(CASE WHEN type = 'payment_request' THEN 1 ELSE 0 END) as payment_notifications
        FROM notifications 
        WHERE user_id = ? 
        AND created_at > ? 
        AND is_read = 0
    ");
    $stmt->execute([$user_id, $since_datetime]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $new_notifications = (int)$result['new_notifications'];
    $payment_notifications = (int)$result['payment_notifications'];
    
    // For managers, also check for new pending payment requests
    $new_pending_payments = 0;
    if (in_array($user_role, ['manager', 'admin'])) {
        $stmt = $db->prepare("
            SELECT COUNT(*) 
            FROM payment_requests 
            WHERE created_at > ? 
            AND status = 'pending'
        ");
        $stmt->execute([$since_datetime]);
        $new_pending_payments = (int)$stmt->fetchColumn();
    }
    
    echo json_encode([
        'success' => true,
        'newNotifications' => $new_notifications,
        'hasPaymentNotifications' => $payment_notifications > 0,
        'paymentNotifications' => $payment_notifications,
        'newPendingPayments' => $new_pending_payments,
        'timestamp' => time() * 1000 // Return current timestamp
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