<?php
/**
 * AJAX endpoint for real-time message loading - FIXED VERSION
 * Phase 10G: Chat Interface - Real-time Updates
 */

// Start session first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set JSON header
header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors in response

// Start output buffering to catch any errors
ob_start();

try {
    // Log request for debugging
    error_log("AJAX Request: " . $_SERVER['REQUEST_URI']);
    error_log("Session ID: " . session_id());
    error_log("Session data: " . json_encode($_SESSION));
    
    // Don't require AJAX header for now - for debugging
    // if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || $_SERVER['HTTP_X_REQUESTED_WITH'] !== 'XMLHttpRequest') {
    //     throw new Exception('Direct access not allowed');
    // }
    
    require_once 'auth.php';
    require_once 'db_connect.php';
    
    // Check if user is logged in without redirecting
    if (!isLoggedIn()) {
        throw new Exception('User not authenticated - session may have expired');
    }
    
    // Get user information
    $user_id = getUserId();
    $user_role = getUserRole();
    
    if (!$user_id || !$user_role) {
        throw new Exception('User information not available');
    }
    
    error_log("User authenticated: ID=$user_id, Role=$user_role");
    
    // Get parameters
    $submission_id = isset($_GET['submission_id']) ? (int)$_GET['submission_id'] : 0;
    $last_count = isset($_GET['last_count']) ? (int)$_GET['last_count'] : 0;
    
    error_log("Request params: submission_id=$submission_id, last_count=$last_count");
    
    if (!$submission_id) {
        throw new Exception("Invalid submission ID: $submission_id");
    }
    
    $pdo = getDBConnection();
    if (!$pdo) {
        throw new Exception("Database connection failed");
    }
    
    error_log("Database connected successfully");
    
    // Verify user has access to this submission
    $access_check = false;
    if ($user_role === 'student') {
        $stmt = $pdo->prepare("SELECT id FROM exercise_submissions WHERE id = ? AND user_id = ?");
        $stmt->execute([$submission_id, $user_id]);
        $access_check = $stmt->fetch();
        error_log("Student access check for submission $submission_id: " . ($access_check ? 'ALLOWED' : 'DENIED'));
    } elseif ($user_role === 'teacher') {
        $stmt = $pdo->prepare("
            SELECT es.id 
            FROM exercise_submissions es
            JOIN exercises e ON es.exercise_id = e.id
            WHERE es.id = ? AND e.teacher_id = ?
        ");
        $stmt->execute([$submission_id, $user_id]);
        $access_check = $stmt->fetch();
        error_log("Teacher access check for submission $submission_id: " . ($access_check ? 'ALLOWED' : 'DENIED'));
    }
    
    if (!$access_check) {
        throw new Exception("Access denied to submission $submission_id for user $user_id ($user_role)");
    }
    
    // Get total message count first
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_count FROM exercise_messages WHERE submission_id = ?");
    $stmt->execute([$submission_id]);
    $total_count = (int)$stmt->fetchColumn();
    
    error_log("Total messages for submission $submission_id: $total_count");
    
    // Get new messages if count has increased
    $new_messages = [];
    if ($total_count > $last_count) {
        // Get messages starting from last_count
        $stmt = $pdo->prepare("
            SELECT 
                em.id,
                em.message_type,
                em.message_text,
                em.file_path,
                em.created_at,
                em.sender_id,
                u.username as sender_name
            FROM exercise_messages em
            JOIN users u ON em.sender_id = u.id
            WHERE em.submission_id = ?
            ORDER BY em.created_at ASC
            LIMIT ?, 999999
        ");
        $stmt->execute([$submission_id, $last_count]);
        $new_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        error_log("New messages found: " . count($new_messages));
        
        // Format timestamps and sanitize content
        foreach ($new_messages as &$message) {
            $message['message_text'] = htmlspecialchars($message['message_text']);
            $message['sender_name'] = htmlspecialchars($message['sender_name']);
            // Convert to ISO format for JavaScript
            $message['created_at'] = date('c', strtotime($message['created_at']));
        }
    }
    
    // Clear any output buffer
    $output = ob_get_clean();
    if (!empty(trim($output))) {
        error_log("Unexpected output: $output");
    }
    
    $response = [
        'success' => true,
        'messages' => $new_messages,
        'total_count' => $total_count,
        'last_count' => $last_count,
        'new_count' => count($new_messages),
        'debug' => [
            'user_id' => $user_id,
            'user_role' => $user_role,
            'submission_id' => $submission_id,
            'access_granted' => true
        ]
    ];
    
    error_log("Sending response: " . json_encode($response));
    echo json_encode($response);
    
} catch (Exception $e) {
    // Clear any output buffer
    ob_clean();
    
    error_log("AJAX Error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    echo json_encode([
        'success' => false, 
        'error' => $e->getMessage(),
        'messages' => [],
        'total_count' => 0,
        'debug' => [
            'session_status' => session_status(),
            'session_id' => session_id(),
            'user_logged_in' => isset($_SESSION['logged_in']) ? $_SESSION['logged_in'] : false,
            'user_id' => isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null,
            'request_method' => $_SERVER['REQUEST_METHOD'],
            'request_uri' => $_SERVER['REQUEST_URI']
        ]
    ]);
}
?>