<?php
/**
 * Step-by-step chat functionality test
 */
session_start();

// Simulate logged in user for testing - nejia (student, id=15)
$_SESSION['user_id'] = 15;
$_SESSION['username'] = 'nejia';
$_SESSION['role'] = 'student';
$_SESSION['logged_in'] = true;

require_once 'auth.php';
require_once 'db_connect.php';

echo "<!DOCTYPE html><html><head><title>Chat Step Test</title></head><body>";
echo "<h1>🔍 Step-by-Step Chat Test</h1>";

echo "<h2>Step 1: Authentication</h2>";
echo "User ID: " . getUserId() . "<br>";
echo "Username: " . getUsername() . "<br>"; 
echo "Role: " . getUserRole() . "<br>";
echo "Logged in: " . (isLoggedIn() ? 'YES' : 'NO') . "<br>";

try {
    $pdo = getDBConnection();
    
    echo "<h2>Step 2: Database Connection</h2>";
    echo "Connection: " . ($pdo ? 'SUCCESS' : 'FAILED') . "<br>";
    
    echo "<h2>Step 3: Test Manual Message Retrieval</h2>";
    $submission_id = 1;
    $user_id = 15;
    
    // Test the exact same query as in exercise-chat.php
    $stmt = $pdo->prepare("
        SELECT 
            em.id,
            em.message_type,
            em.message_text,
            em.file_path,
            em.created_at,
            em.sender_id,
            u.username as sender_name,
            u.id as sender_user_id
        FROM exercise_messages em
        JOIN users u ON em.sender_id = u.id
        WHERE em.submission_id = ?
        ORDER BY em.created_at ASC
    ");
    $stmt->execute([$submission_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Messages found: " . count($messages) . "<br>";
    echo "<div style='border: 1px solid #ccc; padding: 10px; margin: 10px 0; max-height: 300px; overflow-y: auto;'>";
    
    if (empty($messages)) {
        echo "<p>No messages found for submission $submission_id</p>";
    } else {
        foreach ($messages as $message) {
            $is_own = ($message['sender_id'] == $user_id) ? 'own' : 'other';
            $style = $is_own == 'own' ? 'background: #e3f2fd; text-align: right; margin-left: 20%;' : 'background: #f5f5f5; margin-right: 20%;';
            
            echo "<div style='$style; padding: 10px; margin: 5px 0; border-radius: 10px;'>";
            if ($is_own !== 'own') {
                echo "<strong>{$message['sender_name']}</strong><br>";
            }
            echo "{$message['message_text']}<br>";
            echo "<small>{$message['created_at']}</small>";
            echo "</div>";
        }
    }
    echo "</div>";
    
    echo "<h2>Step 4: Test Message Sending</h2>";
    echo "<form method='POST'>";
    echo "<input type='hidden' name='test_send' value='1'>";
    echo "<input type='hidden' name='submission_id' value='$submission_id'>";
    echo "<textarea name='message_text' placeholder='Test message...' style='width: 100%; height: 50px;'></textarea><br>";
    echo "<button type='submit'>Send Test Message</button>";
    echo "</form>";
    
    // Handle test message sending
    if ($_POST['test_send'] ?? false) {
        $test_message = trim($_POST['message_text'] ?? '');
        if ($test_message) {
            echo "<h3>Sending message: '$test_message'</h3>";
            
            // Check access (same as exercise-chat.php)
            $access_check = false;
            if (getUserRole() === 'student') {
                $stmt = $pdo->prepare("SELECT id FROM exercise_submissions WHERE id = ? AND user_id = ?");
                $stmt->execute([$submission_id, getUserId()]);
                $access_check = $stmt->fetch();
            }
            
            if ($access_check) {
                echo "Access check: PASSED<br>";
                
                // Insert message
                $stmt = $pdo->prepare("
                    INSERT INTO exercise_messages (submission_id, sender_id, message_type, message_text) 
                    VALUES (?, ?, 'text', ?)
                ");
                $result = $stmt->execute([$submission_id, getUserId(), $test_message]);
                
                if ($result) {
                    echo "Message insert: SUCCESS<br>";
                    echo "Message ID: " . $pdo->lastInsertId() . "<br>";
                    echo "<script>setTimeout(() => location.reload(), 1000);</script>";
                } else {
                    echo "Message insert: FAILED<br>";
                    print_r($stmt->errorInfo());
                }
            } else {
                echo "Access check: FAILED<br>";
            }
        }
    }
    
    echo "<h2>Step 5: Test AJAX Endpoint</h2>";
    echo "<button onclick='testAjaxDirect()'>Test AJAX Endpoint Directly</button>";
    echo "<div id='ajaxTestResult'></div>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}

echo "
<script>
function testAjaxDirect() {
    const resultDiv = document.getElementById('ajaxTestResult');
    resultDiv.innerHTML = 'Testing AJAX endpoint...';
    
    // First test without AJAX header to see raw response
    fetch('ajax_get_messages.php?submission_id=1&last_count=0')
    .then(response => response.text())
    .then(data => {
        resultDiv.innerHTML = '<h4>Raw AJAX Response:</h4><pre>' + data + '</pre>';
        
        // Now test with proper AJAX header
        return fetch('ajax_get_messages.php?submission_id=1&last_count=0', {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
    })
    .then(response => response.text())
    .then(data => {
        resultDiv.innerHTML += '<h4>AJAX with headers:</h4><pre>' + data + '</pre>';
    })
    .catch(error => {
        resultDiv.innerHTML += '<h4>Error:</h4><pre>' + error + '</pre>';
    });
}
</script>
";

echo "</body></html>";
?>