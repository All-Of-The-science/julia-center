<?php
/**
 * Comprehensive Chat System Test
 * Phase 10G: Final Testing of Bulletproof Chat
 */

require_once 'db_connect.php';

echo "<!DOCTYPE html><html><head><title>Chat System Test</title>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "</head><body class='container py-4'>";

echo "<h1 class='mb-4'>🧪 Chat System Comprehensive Test</h1>";

try {
    $pdo = getDBConnection();
    
    if (!$pdo) {
        throw new Exception("Database connection failed");
    }
    
    echo "<div class='alert alert-success'>✅ Database connection: SUCCESS</div>";
    
    // Test 1: Check existing data
    echo "<div class='card mb-4'>";
    echo "<div class='card-header'><h3>Test 1: Existing Data Check</h3></div>";
    echo "<div class='card-body'>";
    
    // Check submissions
    $stmt = $pdo->prepare("
        SELECT es.id, e.title, student.username as student_name, teacher.username as teacher_name
        FROM exercise_submissions es
        JOIN exercises e ON es.exercise_id = e.id
        JOIN users student ON es.user_id = student.id
        JOIN users teacher ON e.teacher_id = teacher.id
        ORDER BY es.id
    ");
    $stmt->execute();
    $submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h5>📝 Exercise Submissions:</h5>";
    if (empty($submissions)) {
        echo "<p class='text-warning'>⚠️ No exercise submissions found. You need to create some first.</p>";
    } else {
        echo "<ul class='list-group'>";
        foreach ($submissions as $sub) {
            echo "<li class='list-group-item'>";
            echo "<strong>Submission {$sub['id']}:</strong> {$sub['title']} ";
            echo "<small class='text-muted'>({$sub['student_name']} → {$sub['teacher_name']})</small>";
            echo " <a href='exercise-chat.php?submission_id={$sub['id']}' class='btn btn-sm btn-primary ms-2'>Test Chat</a>";
            echo "</li>";
        }
        echo "</ul>";
    }
    
    // Check existing messages
    echo "<h5 class='mt-3'>💬 Existing Messages:</h5>";
    $stmt = $pdo->prepare("
        SELECT em.*, u.username, es.id as sub_id
        FROM exercise_messages em
        JOIN users u ON em.sender_id = u.id
        JOIN exercise_submissions es ON em.submission_id = es.id
        ORDER BY em.created_at DESC LIMIT 10
    ");
    $stmt->execute();
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($messages)) {
        echo "<p class='text-info'>ℹ️ No messages found yet.</p>";
    } else {
        echo "<div class='table-responsive'>";
        echo "<table class='table table-sm'>";
        echo "<thead><tr><th>ID</th><th>Submission</th><th>Sender</th><th>Message</th><th>Time</th></tr></thead>";
        echo "<tbody>";
        foreach ($messages as $msg) {
            echo "<tr>";
            echo "<td>{$msg['id']}</td>";
            echo "<td>{$msg['sub_id']}</td>";
            echo "<td>{$msg['username']}</td>";
            echo "<td>" . htmlspecialchars(substr($msg['message_text'], 0, 50)) . "...</td>";
            echo "<td>" . date('H:i:s', strtotime($msg['created_at'])) . "</td>";
            echo "</tr>";
        }
        echo "</tbody></table></div>";
    }
    
    echo "</div></div>";
    
    // Test 2: Simulate message sending
    echo "<div class='card mb-4'>";
    echo "<div class='card-header'><h3>Test 2: Simulate Message Sending</h3></div>";
    echo "<div class='card-body'>";
    
    if (!empty($submissions)) {
        $test_sub_id = $submissions[0]['id'];
        echo "<h5>Testing with Submission ID: $test_sub_id</h5>";
        
        // Simulate sending from student (user 15 - nejia)
        $student_id = 15;
        $test_message = "Test message from student - " . date('H:i:s');
        
        $stmt = $pdo->prepare("
            INSERT INTO exercise_messages (submission_id, sender_id, message_type, message_text, created_at) 
            VALUES (?, ?, 'text', ?, NOW())
        ");
        
        if ($stmt->execute([$test_sub_id, $student_id, $test_message])) {
            echo "<div class='alert alert-success'>✅ Test message sent successfully from student</div>";
            
            // Now simulate teacher response (user 11 - ramzi)  
            $teacher_id = 11;
            $teacher_message = "Test response from teacher - " . date('H:i:s');
            
            if ($stmt->execute([$test_sub_id, $teacher_id, $teacher_message])) {
                echo "<div class='alert alert-success'>✅ Test response sent successfully from teacher</div>";
            }
        } else {
            echo "<div class='alert alert-danger'>❌ Failed to send test message</div>";
        }
        
        // Show recent messages for this submission
        echo "<h5>Recent Messages for Submission $test_sub_id:</h5>";
        $stmt = $pdo->prepare("
            SELECT em.message_text, u.username, em.created_at
            FROM exercise_messages em
            JOIN users u ON em.sender_id = u.id
            WHERE em.submission_id = ?
            ORDER BY em.created_at DESC LIMIT 5
        ");
        $stmt->execute([$test_sub_id]);
        $recent_msgs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (!empty($recent_msgs)) {
            echo "<ul class='list-group'>";
            foreach ($recent_msgs as $msg) {
                echo "<li class='list-group-item'>";
                echo "<strong>{$msg['username']}:</strong> {$msg['message_text']} ";
                echo "<small class='text-muted'>({$msg['created_at']})</small>";
                echo "</li>";
            }
            echo "</ul>";
        }
        
    } else {
        echo "<div class='alert alert-warning'>⚠️ No submissions available for testing</div>";
    }
    
    echo "</div></div>";
    
    // Test 3: Access Control Test
    echo "<div class='card mb-4'>";
    echo "<div class='card-header'><h3>Test 3: Access Control Verification</h3></div>";
    echo "<div class='card-body'>";
    
    if (!empty($submissions)) {
        $test_sub_id = $submissions[0]['id'];
        
        echo "<h5>Testing Access Control for Submission $test_sub_id:</h5>";
        
        // Get submission details
        $stmt = $pdo->prepare("
            SELECT es.user_id as student_id, e.teacher_id
            FROM exercise_submissions es
            JOIN exercises e ON es.exercise_id = e.id
            WHERE es.id = ?
        ");
        $stmt->execute([$test_sub_id]);
        $access_info = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($access_info) {
            echo "<ul class='list-group'>";
            echo "<li class='list-group-item'>";
            echo "<strong>Student ID:</strong> {$access_info['student_id']} - ";
            
            // Test student access
            $stmt = $pdo->prepare("SELECT id FROM exercise_submissions WHERE id = ? AND user_id = ?");
            $stmt->execute([$test_sub_id, $access_info['student_id']]);
            $student_access = $stmt->fetch() ? "✅ GRANTED" : "❌ DENIED";
            echo "Access: $student_access";
            echo "</li>";
            
            echo "<li class='list-group-item'>";
            echo "<strong>Teacher ID:</strong> {$access_info['teacher_id']} - ";
            
            // Test teacher access
            $stmt = $pdo->prepare("
                SELECT es.id 
                FROM exercise_submissions es
                JOIN exercises e ON es.exercise_id = e.id
                WHERE es.id = ? AND e.teacher_id = ?
            ");
            $stmt->execute([$test_sub_id, $access_info['teacher_id']]);
            $teacher_access = $stmt->fetch() ? "✅ GRANTED" : "❌ DENIED";
            echo "Access: $teacher_access";
            echo "</li>";
            echo "</ul>";
        }
    }
    
    echo "</div></div>";
    
    // Test 4: Chat Links Test
    echo "<div class='card mb-4'>";
    echo "<div class='card-header'><h3>Test 4: Chat Access Links</h3></div>";
    echo "<div class='card-body'>";
    
    echo "<p>Test these chat links in different browser tabs/windows to simulate different users:</p>";
    
    if (!empty($submissions)) {
        echo "<div class='row'>";
        foreach ($submissions as $sub) {
            echo "<div class='col-md-6 mb-3'>";
            echo "<div class='card'>";
            echo "<div class='card-body'>";
            echo "<h6>Submission {$sub['id']}: {$sub['title']}</h6>";
            echo "<p><strong>Student:</strong> {$sub['student_name']}<br>";
            echo "<strong>Teacher:</strong> {$sub['teacher_name']}</p>";
            echo "<a href='exercise-chat.php?submission_id={$sub['id']}' class='btn btn-primary' target='_blank'>";
            echo "<i class='fas fa-comments me-1'></i> Open Chat";
            echo "</a>";
            echo "</div></div></div>";
        }
        echo "</div>";
    }
    
    echo "</div></div>";
    
    // Final Instructions
    echo "<div class='alert alert-info'>";
    echo "<h4>🔧 How to Test the Chat System:</h4>";
    echo "<ol>";
    echo "<li><strong>Open two different browsers</strong> (Chrome and Firefox, or Incognito windows)</li>";
    echo "<li><strong>Login as student</strong> in first browser (nejia/password)</li>";
    echo "<li><strong>Login as teacher</strong> in second browser (ramzi/password)</li>";
    echo "<li><strong>Access the same submission chat</strong> in both browsers using links above</li>";
    echo "<li><strong>Send messages</strong> from both sides</li>";
    echo "<li><strong>Wait 10 seconds</strong> for auto-refresh to see messages appear</li>";
    echo "<li><strong>Verify</strong> that messages sent by one user appear for the other user</li>";
    echo "</ol>";
    echo "</div>";
    
    echo "<div class='alert alert-success'>";
    echo "<h4>✅ Expected Results:</h4>";
    echo "<ul>";
    echo "<li>Messages should be stored in database immediately</li>";
    echo "<li>Sender sees their message right away after sending</li>";
    echo "<li>Receiver sees new messages after 10-second auto-refresh</li>";
    echo "<li>Message bubbles should be styled correctly (blue for own, white for others)</li>";
    echo "<li>Auto-refresh indicator should be visible</li>";
    echo "<li>Chat should auto-scroll to bottom</li>";
    echo "</ul>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>❌ Error: " . $e->getMessage() . "</div>";
}

echo "</body></html>";
?>