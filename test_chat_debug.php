<?php
/**
 * Debug script for chat functionality
 */

require_once 'db_connect.php';

try {
    $pdo = getDBConnection();
    
    if (!$pdo) {
        echo "Database connection failed\n";
        exit();
    }
    
    echo "=== CHAT DEBUG INFORMATION ===\n\n";
    
    // Check existing messages
    echo "1. Existing messages in exercise_messages table:\n";
    $stmt = $pdo->prepare("
        SELECT em.*, u.username as sender_name 
        FROM exercise_messages em 
        JOIN users u ON em.sender_id = u.id 
        ORDER BY em.created_at DESC LIMIT 10
    ");
    $stmt->execute();
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($messages)) {
        echo "No messages found in database.\n";
    } else {
        foreach ($messages as $msg) {
            echo "ID: {$msg['id']} | Submission: {$msg['submission_id']} | Sender: {$msg['sender_name']} | Text: {$msg['message_text']} | Date: {$msg['created_at']}\n";
        }
    }
    
    echo "\n2. Exercise submissions:\n";
    $stmt = $pdo->prepare("
        SELECT es.id, es.user_id, u.username, e.title, e.teacher_id, t.username as teacher_name
        FROM exercise_submissions es
        JOIN users u ON es.user_id = u.id
        JOIN exercises e ON es.exercise_id = e.id
        JOIN users t ON e.teacher_id = t.id
        ORDER BY es.id DESC LIMIT 5
    ");
    $stmt->execute();
    $submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($submissions as $sub) {
        echo "ID: {$sub['id']} | Student: {$sub['username']} (ID: {$sub['user_id']}) | Teacher: {$sub['teacher_name']} (ID: {$sub['teacher_id']}) | Exercise: {$sub['title']}\n";
    }
    
    echo "\n3. Users table:\n";
    $stmt = $pdo->prepare("SELECT id, username, role FROM users ORDER BY id");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($users as $user) {
        echo "ID: {$user['id']} | Username: {$user['username']} | Role: {$user['role']}\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>