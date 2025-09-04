<?php
/**
 * Final comprehensive chat test
 */

require_once 'db_connect.php';

try {
    $pdo = getDBConnection();
    
    if (!$pdo) {
        echo "❌ Database connection failed\n";
        exit();
    }
    
    echo "🧪 COMPREHENSIVE CHAT FUNCTIONALITY TEST\n";
    echo "=========================================\n\n";
    
    // Test 1: Check database structure
    echo "1. 📊 Database Structure Check\n";
    $tables = ['exercise_messages', 'exercise_submissions', 'exercises', 'users'];
    foreach ($tables as $table) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM $table");
        $stmt->execute();
        $count = $stmt->fetchColumn();
        echo "   ✓ Table '$table': $count records\n";
    }
    
    // Test 2: Verify existing messages
    echo "\n2. 📨 Existing Messages\n";
    $stmt = $pdo->prepare("
        SELECT em.id, em.submission_id, em.message_text, u.username, em.created_at
        FROM exercise_messages em
        JOIN users u ON em.sender_id = u.id
        ORDER BY em.created_at DESC LIMIT 5
    ");
    $stmt->execute();
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($messages)) {
        echo "   ⚠️  No messages found\n";
    } else {
        foreach ($messages as $msg) {
            echo "   📝 [{$msg['created_at']}] {$msg['username']}: '{$msg['message_text']}' (Submission: {$msg['submission_id']})\n";
        }
    }
    
    // Test 3: Send a test message
    echo "\n3. ✉️ Test Message Sending\n";
    $test_submission_id = 1;
    $test_sender_id = 11; // ramzi (teacher)
    $test_message = "Final test message - " . date('Y-m-d H:i:s');
    
    // Check access
    $stmt = $pdo->prepare("
        SELECT es.id 
        FROM exercise_submissions es
        JOIN exercises e ON es.exercise_id = e.id
        WHERE es.id = ? AND e.teacher_id = ?
    ");
    $stmt->execute([$test_submission_id, $test_sender_id]);
    $access = $stmt->fetch();
    
    if ($access) {
        echo "   ✓ Access check passed\n";
        
        // Send message
        $stmt = $pdo->prepare("
            INSERT INTO exercise_messages (submission_id, sender_id, message_type, message_text) 
            VALUES (?, ?, 'text', ?)
        ");
        $result = $stmt->execute([$test_submission_id, $test_sender_id, $test_message]);
        
        if ($result) {
            $message_id = $pdo->lastInsertId();
            echo "   ✅ Message sent successfully (ID: $message_id)\n";
            
            // Verify retrieval
            $stmt = $pdo->prepare("
                SELECT em.message_text, u.username, em.created_at
                FROM exercise_messages em
                JOIN users u ON em.sender_id = u.id
                WHERE em.id = ?
            ");
            $stmt->execute([$message_id]);
            $sent_message = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($sent_message) {
                echo "   ✓ Message retrieval works: '{$sent_message['message_text']}' by {$sent_message['username']}\n";
            }
        } else {
            echo "   ❌ Message sending failed\n";
        }
    } else {
        echo "   ❌ Access check failed\n";
    }
    
    // Test 4: Check AJAX endpoint
    echo "\n4. 🔗 AJAX Endpoint Test\n";
    if (file_exists('ajax_get_messages.php')) {
        echo "   ✓ AJAX endpoint file exists\n";
        
        // Test file permissions
        if (is_readable('ajax_get_messages.php')) {
            echo "   ✓ AJAX endpoint is readable\n";
        } else {
            echo "   ❌ AJAX endpoint is not readable\n";
        }
    } else {
        echo "   ❌ AJAX endpoint file missing\n";
    }
    
    // Test 5: Chat page accessibility
    echo "\n5. 🌐 Chat Page Accessibility\n";
    if (file_exists('exercise-chat.php')) {
        echo "   ✓ Chat page exists\n";
        
        // Check for key functions in chat page
        $chat_content = file_get_contents('exercise-chat.php');
        $features = [
            'loadNewMessages' => 'Real-time message loading',
            'scrollToBottom' => 'Auto-scroll functionality',
            'updateConnectionStatus' => 'Connection monitoring',
            'ajax_get_messages.php' => 'AJAX integration'
        ];
        
        foreach ($features as $feature => $description) {
            if (strpos($chat_content, $feature) !== false) {
                echo "   ✓ $description implemented\n";
            } else {
                echo "   ❌ $description missing\n";
            }
        }
    } else {
        echo "   ❌ Chat page missing\n";
    }
    
    // Test 6: Final conversation state
    echo "\n6. 💬 Current Conversation States\n";
    $stmt = $pdo->prepare("
        SELECT 
            es.id as submission_id,
            e.title as exercise_title,
            student.username as student_name,
            teacher.username as teacher_name,
            COUNT(em.id) as message_count,
            MAX(em.created_at) as last_message
        FROM exercise_submissions es
        JOIN exercises e ON es.exercise_id = e.id
        JOIN users student ON es.user_id = student.id
        JOIN users teacher ON e.teacher_id = teacher.id
        LEFT JOIN exercise_messages em ON es.id = em.submission_id
        GROUP BY es.id
        ORDER BY MAX(em.created_at) DESC
        LIMIT 5
    ");
    $stmt->execute();
    $conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($conversations as $conv) {
        echo "   💬 Submission {$conv['submission_id']} ({$conv['exercise_title']}):\n";
        echo "      👤 {$conv['student_name']} ↔️ {$conv['teacher_name']}\n";
        echo "      📊 {$conv['message_count']} messages, last: " . ($conv['last_message'] ?: 'No messages') . "\n";
    }
    
    echo "\n🎉 CHAT FUNCTIONALITY TEST COMPLETE\n";
    echo "====================================\n";
    
} catch (Exception $e) {
    echo "❌ Test failed with error: " . $e->getMessage() . "\n";
}
?>