<?php
/**
 * AJAX endpoint for marking a notification as read
 * Accepts POST request with notification_id parameter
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

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Méthode non autorisée', 'success' => false]);
    exit();
}

try {
    $user_id = getUserId();
    
    // Get notification details from POST data
    $notification_id = isset($_POST['notification_id']) ? (int)$_POST['notification_id'] : 0;
    $notification_type = isset($_POST['notification_type']) ? $_POST['notification_type'] : '';
    $related_id = isset($_POST['related_id']) ? (int)$_POST['related_id'] : null;
    
    if (!$notification_id) {
        http_response_code(400);
        echo json_encode(['error' => 'ID de notification manquant', 'success' => false]);
        exit();
    }
    
    $pdo = getDBConnection();
    if (!$pdo) {
        throw new Exception("Erreur de connexion à la base de données");
    }
    
    // Get the notification details to determine the group
    $stmt = $pdo->prepare("SELECT id, type, related_id FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->execute([$notification_id, $user_id]);
    $notification = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$notification) {
        http_response_code(403);
        echo json_encode(['error' => 'Notification non trouvée ou accès refusé', 'success' => false]);
        exit();
    }
    
    // Mark all notifications in the same group as read
    if ($notification['related_id']) {
        // Group by type and related_id
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET is_read = 1 
            WHERE user_id = ? AND type = ? AND related_id = ? AND is_read = 0
        ");
        $success = $stmt->execute([$user_id, $notification['type'], $notification['related_id']]);
    } else {
        // Single notification (no related_id)
        $success = markNotificationsAsRead($user_id, $notification_id);
    }
    
    if ($success) {
        // Get updated unread count
        $unread_count = getUnreadNotificationCount($user_id);
        
        echo json_encode([
            'success' => true,
            'message' => 'Notification marquée comme lue',
            'unread_count' => $unread_count
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Erreur lors de la mise à jour', 'success' => false]);
    }
    
} catch (Exception $e) {
    error_log("Mark Notification Read AJAX Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'error' => 'Erreur serveur lors de la mise à jour',
        'success' => false
    ]);
}
?>