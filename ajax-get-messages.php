<?php
/**
 * AJAX endpoint for fetching chat messages
 * Returns JSON response with new messages
 */

// Include authentication helpers
require_once 'auth.php';
require_once 'db_connect.php';

// Set JSON header
header('Content-Type: application/json');

// Require user to be logged in
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Non autorisé']);
    exit();
}

// Get user information
$user_id = getUserId();
$user_role = getUserRole();

// Get parameters
$submission_id = isset($_GET['submission_id']) ? (int)$_GET['submission_id'] : 0;
$last_message_id = isset($_GET['last_message_id']) ? (int)$_GET['last_message_id'] : 0;

if (!$submission_id) {
    http_response_code(400);
    echo json_encode(['error' => 'ID de soumission manquant']);
    exit();
}

try {
    $pdo = getDBConnection();
    
    if (!$pdo) {
        throw new Exception("Erreur de connexion à la base de données");
    }
    
    // Verify user has access to this submission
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
        echo json_encode(['error' => 'Accès non autorisé à cette discussion']);
        exit();
    }
    
    // Get new messages (those with ID greater than last_message_id)
    $stmt = $pdo->prepare("
        SELECT 
            em.id,
            em.message_type,
            em.message_text,
            em.file_path,
            em.meeting_datetime,
            em.meeting_link,
            em.created_at,
            em.sender_id,
            u.username as sender_name
        FROM exercise_messages em
        JOIN users u ON em.sender_id = u.id
        WHERE em.submission_id = ? AND em.id > ?
        ORDER BY em.created_at ASC
    ");
    
    $stmt->execute([$submission_id, $last_message_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format messages for JSON response
    $formatted_messages = [];
    foreach ($messages as $message) {
        $formatted_messages[] = [
            'id' => $message['id'],
            'message_type' => $message['message_type'],
            'message_text' => $message['message_text'],
            'file_path' => $message['file_path'],
            'meeting_datetime' => $message['meeting_datetime'],
            'meeting_link' => $message['meeting_link'],
            'created_at' => $message['created_at'],
            'sender_id' => $message['sender_id'],
            'sender_name' => $message['sender_name'],
            'is_own' => $message['sender_id'] == $user_id,
            'formatted_time' => date('d/m/Y à H:i', strtotime($message['created_at']))
        ];
    }
    
    echo json_encode([
        'success' => true,
        'messages' => $formatted_messages,
        'count' => count($formatted_messages)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur serveur: ' . $e->getMessage()]);
    error_log("AJAX messages error: " . $e->getMessage());
}
?>