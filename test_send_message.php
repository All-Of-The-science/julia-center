<?php
/**
 * Test message sending functionality
 */

require_once 'db_connect.php';

try {
    $pdo = getDBConnection();
    
    if (!$pdo) {
        echo "Database connection failed\n";
        exit();
    }
    
    echo "=== MESSAGE SENDING TEST ===\n\n";
    
    // Test sending a message from teacher (ramzi, id=11) to submission 1
    $submission_id = 1;
    $sender_id = 11; // ramzi (teacher)
    $message_text = "Test message from teacher - " . date('Y-m-d H:i:s');
    
    echo "1. Testing message sending:\n";
    echo "   Submission ID: {$submission_id}\n";
    echo "   Sender ID: {$sender_id}\n";
    echo "   Message: {$message_text}\n\n";
    
    // Verify access (same logic as exercise-chat.php)
    $stmt = $pdo->prepare("
        SELECT es.id 
        FROM exercise_submissions es
        JOIN exercises e ON es.exercise_id = e.id
        WHERE es.id = ? AND e.teacher_id = ?
    ");
    $stmt->execute([$submission_id, $sender_id]);
    $access_check = $stmt->fetch();
    
    if (!$access_check) {
        echo "✗ Access check failed\n";
        exit();
    }
    
    echo "✓ Access check passed\n";
    
    // Insert message
    $stmt = $pdo->prepare("
        INSERT INTO exercise_messages (submission_id, sender_id, message_type, message_text) 
        VALUES (?, ?, 'text', ?)
    ");
    $result = $stmt->execute([$submission_id, $sender_id, $message_text]);
    
    if ($result) {
        $message_id = $pdo->lastInsertId();
        echo "✓ Message inserted successfully with ID: {$message_id}\n\n";
        
        // Verify the message was inserted
        $stmt = $pdo->prepare("
            SELECT em.*, u.username 
            FROM exercise_messages em 
            JOIN users u ON em.sender_id = u.id 
            WHERE em.id = ?
        ");
        $stmt->execute([$message_id]);
        $inserted_message = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($inserted_message) {
            echo "2. Verification of inserted message:\n";
            echo "   ID: {$inserted_message['id']}\n";
            echo "   Submission ID: {$inserted_message['submission_id']}\n";
            echo "   Sender: {$inserted_message['username']}\n";
            echo "   Text: {$inserted_message['message_text']}\n";
            echo "   Created: {$inserted_message['created_at']}\n\n";
            
            // Now get all messages for this submission to show the conversation
            echo "3. All messages for submission {$submission_id}:\n";
            $stmt = $pdo->prepare("
                SELECT 
                    em.id,
                    em.message_text,
                    em.created_at,
                    em.sender_id,
                    u.username as sender_name
                FROM exercise_messages em
                JOIN users u ON em.sender_id = u.id
                WHERE em.submission_id = ?
                ORDER BY em.created_at ASC
            ");
            $stmt->execute([$submission_id]);
            $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($messages as $msg) {
                echo "   [{$msg['created_at']}] {$msg['sender_name']}: {$msg['message_text']}\n";
            }
            
        } else {
            echo "✗ Could not verify inserted message\n";
        }
        
    } else {
        echo "✗ Message insertion failed\n";
        $errorInfo = $stmt->errorInfo();
        echo "Error: " . $errorInfo[2] . "\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>