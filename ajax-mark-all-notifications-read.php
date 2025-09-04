<?php
/**
 * AJAX endpoint for marking all notifications as read for a user
 * Accepts POST request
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
    
    // Mark all notifications as read for this user
    $success = markAllNotificationsAsRead($user_id);
    
    if ($success) {
        echo json_encode([
            'success' => true,
            'message' => 'Toutes les notifications ont été marquées comme lues',
            'unread_count' => 0
        ]);
        
        // Log the action
        error_log("User $user_id marked all notifications as read");
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Erreur lors de la mise à jour', 'success' => false]);
    }
    
} catch (Exception $e) {
    error_log("Mark All Notifications Read AJAX Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'error' => 'Erreur serveur lors de la mise à jour',
        'success' => false
    ]);
}
?>