<?php
/**
 * AJAX endpoint for marking chat-related notifications as read when user views the chat
 * Marks all exercise_message and exercise_meeting notifications for a specific submission as read
 */

// Set JSON header
header('Content-Type: application/json');

// Include required files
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
    
    // Get submission ID from POST data
    $submission_id = isset($_POST['submission_id']) ? (int)$_POST['submission_id'] : 0;
    
    if (!$submission_id) {
        http_response_code(400);
        echo json_encode(['error' => 'ID de soumission manquant', 'success' => false]);
        exit();
    }
    
    $pdo = getDBConnection();
    if (!$pdo) {
        throw new Exception("Erreur de connexion à la base de données");
    }
    
    // Verify user has access to this submission
    $user_role = getUserRole();
    $access_check = false;
    
    if ($user_role === 'student') {
        $stmt = $pdo->prepare("SELECT id FROM exercise_submissions WHERE id = ? AND user_id = ?");
        $stmt->execute([$submission_id, $user_id]);
        $access_check = $stmt->fetch();
    } elseif ($user_role === 'teacher') {
        $stmt = $pdo->prepare("
            SELECT es.id 
            FROM exercise_submissions es
            JOIN exercises e ON es.exercise_id = e.id
            WHERE es.id = ? AND e.teacher_id = ?
        ");
        $stmt->execute([$submission_id, $user_id]);
        $access_check = $stmt->fetch();
    }
    
    if (!$access_check) {
        http_response_code(403);
        echo json_encode(['error' => 'Accès non autorisé à cette discussion', 'success' => false]);
        exit();
    }
    
    // Mark all exercise_message and exercise_meeting notifications as read for this submission
    $stmt = $pdo->prepare("
        UPDATE notifications 
        SET is_read = 1 
        WHERE user_id = ? 
        AND type IN ('exercise_message', 'exercise_meeting') 
        AND related_id = ? 
        AND is_read = 0
    ");
    
    $success = $stmt->execute([$user_id, $submission_id]);
    $marked_count = $stmt->rowCount();
    
    if ($success) {
        // Get updated unread count
        $unread_count = getUnreadNotificationCount($user_id);
        
        echo json_encode([
            'success' => true,
            'message' => 'Notifications de chat marquées comme lues',
            'marked_count' => $marked_count,
            'unread_count' => $unread_count
        ]);
        
        // Log the action for debugging
        if ($marked_count > 0) {
            error_log("Marked $marked_count chat notifications as read for user $user_id, submission $submission_id");
        }
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Erreur lors de la mise à jour', 'success' => false]);
    }
    
} catch (Exception $e) {
    error_log("Mark Chat Notifications Read AJAX Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'error' => 'Erreur serveur lors de la mise à jour',
        'success' => false
    ]);
}
?>