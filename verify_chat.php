<?php
/**
 * Simple Chat Verification Script
 */

require_once 'db_connect.php';

try {
    $pdo = getDBConnection();
    
    // Get total message count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM exercise_messages");
    $stmt->execute();
    $total_messages = $stmt->fetchColumn();
    
    // Get latest messages
    $stmt = $pdo->prepare("
        SELECT em.id, em.submission_id, em.message_text, u.username, em.created_at
        FROM exercise_messages em
        JOIN users u ON em.sender_id = u.id
        ORDER BY em.created_at DESC LIMIT 3
    ");
    $stmt->execute();
    $latest_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get submissions count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM exercise_submissions");
    $stmt->execute();
    $submissions_count = $stmt->fetchColumn();
    
    echo "✅ Chat System Status Check\n";
    echo "==========================\n";
    echo "Total Messages: $total_messages\n";
    echo "Exercise Submissions: $submissions_count\n";
    echo "Latest Messages:\n";
    
    foreach ($latest_messages as $msg) {
        echo "  - [{$msg['created_at']}] {$msg['username']}: " . substr($msg['message_text'], 0, 50) . "...\n";
    }
    
    echo "\nChat system is ready for testing!\n";
    echo "Access: http://localhost/julia-center/exercise-chat.php?submission_id=1\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>