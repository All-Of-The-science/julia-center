<?php
/**
 * Debug Chat Access - Ultra-thorough diagnostic
 */

// Start session first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

echo "<!DOCTYPE html><html><head><title>Chat Debug</title></head><body>";
echo "<h1>🔍 ULTRA-THOROUGH CHAT DEBUG</h1>";
echo "<pre>";

echo "=== SESSION INFORMATION ===\n";
echo "Session Status: " . (session_status() === PHP_SESSION_ACTIVE ? "ACTIVE" : "INACTIVE") . "\n";
echo "Session ID: " . session_id() . "\n";
echo "Session Data: " . print_r($_SESSION, true) . "\n";

try {
    require_once 'auth.php';
    require_once 'db_connect.php';
    
    echo "\n=== AUTHENTICATION CHECK ===\n";
    $logged_in = isLoggedIn();
    echo "Is Logged In: " . ($logged_in ? "YES" : "NO") . "\n";
    
    if ($logged_in) {
        $user_id = getUserId();
        $username = getUsername(); 
        $user_role = getUserRole();
        
        echo "User ID: " . ($user_id ?: "NULL") . "\n";
        echo "Username: " . ($username ?: "NULL") . "\n";
        echo "User Role: " . ($user_role ?: "NULL") . "\n";
        
        echo "\n=== DATABASE CONNECTION ===\n";
        $pdo = getDBConnection();
        if ($pdo) {
            echo "Database Connection: SUCCESS\n";
            
            echo "\n=== USER VERIFICATION ===\n";
            $stmt = $pdo->prepare("SELECT id, username, role FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user_data) {
                echo "User found in DB: YES\n";
                echo "DB User ID: {$user_data['id']}\n";
                echo "DB Username: {$user_data['username']}\n";
                echo "DB Role: {$user_data['role']}\n";
            } else {
                echo "User found in DB: NO - THIS IS A PROBLEM!\n";
            }
            
            echo "\n=== SUBMISSIONS ACCESSIBLE TO USER ===\n";
            if ($user_role === 'student') {
                $stmt = $pdo->prepare("
                    SELECT es.id, e.title, e.teacher_id, t.username as teacher_name
                    FROM exercise_submissions es
                    JOIN exercises e ON es.exercise_id = e.id
                    JOIN users t ON e.teacher_id = t.id
                    WHERE es.user_id = ?
                ");
                $stmt->execute([$user_id]);
            } elseif ($user_role === 'teacher') {
                $stmt = $pdo->prepare("
                    SELECT es.id, e.title, es.user_id, s.username as student_name
                    FROM exercise_submissions es
                    JOIN exercises e ON es.exercise_id = e.id
                    JOIN users s ON es.user_id = s.id
                    WHERE e.teacher_id = ?
                ");
                $stmt->execute([$user_id]);
            }
            
            $submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo "Accessible submissions: " . count($submissions) . "\n";
            foreach ($submissions as $sub) {
                if ($user_role === 'student') {
                    echo "  - Submission {$sub['id']}: {$sub['title']} (Teacher: {$sub['teacher_name']})\n";
                } else {
                    echo "  - Submission {$sub['id']}: {$sub['title']} (Student: {$sub['student_name']})\n";
                }
            }
            
            echo "\n=== MESSAGES IN SYSTEM ===\n";
            $stmt = $pdo->prepare("
                SELECT em.id, em.submission_id, em.message_text, u.username, em.created_at
                FROM exercise_messages em
                JOIN users u ON em.sender_id = u.id
                ORDER BY em.created_at DESC LIMIT 10
            ");
            $stmt->execute();
            $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "Total messages in system: " . count($messages) . "\n";
            foreach ($messages as $msg) {
                echo "  - [{$msg['created_at']}] {$msg['username']}: '{$msg['message_text']}' (Submission: {$msg['submission_id']})\n";
            }
            
            // Test specific submission access
            echo "\n=== TESTING SUBMISSION ACCESS ===\n";
            $test_submission_id = 1; // Test with submission 1
            
            echo "Testing access to submission {$test_submission_id}:\n";
            
            $access_check = false;
            if ($user_role === 'student') {
                $stmt = $pdo->prepare("SELECT id FROM exercise_submissions WHERE id = ? AND user_id = ?");
                $stmt->execute([$test_submission_id, $user_id]);
                $access_check = $stmt->fetch();
            } elseif ($user_role === 'teacher') {
                $stmt = $pdo->prepare("
                    SELECT es.id 
                    FROM exercise_submissions es
                    JOIN exercises e ON es.exercise_id = e.id
                    WHERE es.id = ? AND e.teacher_id = ?
                ");
                $stmt->execute([$test_submission_id, $user_id]);
                $access_check = $stmt->fetch();
            }
            
            echo "Access to submission {$test_submission_id}: " . ($access_check ? "ALLOWED" : "DENIED") . "\n";
            
            if ($access_check) {
                echo "\n=== FETCHING MESSAGES FOR SUBMISSION {$test_submission_id} ===\n";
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
                $stmt->execute([$test_submission_id]);
                $sub_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo "Messages for submission {$test_submission_id}: " . count($sub_messages) . "\n";
                foreach ($sub_messages as $msg) {
                    $is_own = ($msg['sender_id'] == $user_id) ? 'OWN' : 'OTHER';
                    echo "  - [{$msg['created_at']}] {$msg['sender_name']} ({$is_own}): '{$msg['message_text']}'\n";
                }
            }
            
        } else {
            echo "Database Connection: FAILED\n";
        }
        
    } else {
        echo "User not logged in - cannot proceed with tests\n";
    }
    
} catch (Exception $e) {
    echo "\n❌ ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}

echo "</pre>";

// Test AJAX endpoint
if (isset($_SESSION['user_id'])) {
    echo "<h2>🔧 AJAX Endpoint Test</h2>";
    echo "<button onclick='testAjax()'>Test AJAX Message Loading</button>";
    echo "<div id='ajaxResult'></div>";
    
    echo "<script>
    function testAjax() {
        const resultDiv = document.getElementById('ajaxResult');
        resultDiv.innerHTML = 'Testing AJAX...';
        
        fetch('ajax_get_messages.php?submission_id=1&last_count=0', {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.text())
        .then(data => {
            resultDiv.innerHTML = '<pre>AJAX Response: ' + data + '</pre>';
        })
        .catch(error => {
            resultDiv.innerHTML = '<pre>AJAX Error: ' + error + '</pre>';
        });
    }
    </script>";
}

echo "</body></html>";
?>