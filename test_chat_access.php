<?php
/**
 * Test chat access for different users and submission scenarios
 */

require_once 'db_connect.php';

// Test with different user scenarios
$test_scenarios = [
    ['user_id' => 15, 'role' => 'student', 'submission_id' => 1],  // nejia accessing submission 1
    ['user_id' => 15, 'role' => 'student', 'submission_id' => 2],  // nejia accessing submission 2
    ['user_id' => 11, 'role' => 'teacher', 'submission_id' => 1], // ramzi accessing submission 1
    ['user_id' => 11, 'role' => 'teacher', 'submission_id' => 2], // ramzi accessing submission 2
];

try {
    $pdo = getDBConnection();
    
    if (!$pdo) {
        echo "Database connection failed\n";
        exit();
    }
    
    echo "=== CHAT ACCESS TEST ===\n\n";
    
    foreach ($test_scenarios as $scenario) {
        $user_id = $scenario['user_id'];
        $user_role = $scenario['role'];
        $submission_id = $scenario['submission_id'];
        
        echo "Testing: User {$user_id} ({$user_role}) accessing submission {$submission_id}\n";
        
        // Test access check logic from exercise-chat.php
        $access_check = false;
        
        if ($user_role === 'student') {
            // Student can only access their own submissions
            $stmt = $pdo->prepare("SELECT id FROM exercise_submissions WHERE id = ? AND user_id = ?");
            $stmt->execute([$submission_id, $user_id]);
            $access_check = $stmt->fetch();
        } elseif ($user_role === 'teacher') {
            // Teacher can access submissions for their exercises
            $stmt = $pdo->prepare("
                SELECT es.id 
                FROM exercise_submissions es
                JOIN exercises e ON es.exercise_id = e.id
                WHERE es.id = ? AND e.teacher_id = ?
            ");
            $stmt->execute([$submission_id, $user_id]);
            $access_check = $stmt->fetch();
        }
        
        if ($access_check) {
            echo "✓ Access granted\n";
            
            // Get submission details using the same query as in exercise-chat.php
            if ($user_role === 'student') {
                $stmt = $pdo->prepare("
                    SELECT 
                        es.id as submission_id,
                        es.file_path,
                        es.status,
                        es.submitted_at,
                        es.user_id as student_id,
                        e.id as exercise_id,
                        e.title as exercise_title,
                        e.pdf_path as exercise_pdf,
                        e.teacher_id,
                        m.id as module_id,
                        m.name as module_name,
                        s.id as subject_id,
                        s.name as subject_name,
                        student.username as student_name,
                        student.email as student_email,
                        teacher.username as teacher_name,
                        teacher.email as teacher_email
                    FROM exercise_submissions es
                    JOIN exercises e ON es.exercise_id = e.id
                    JOIN modules m ON e.module_id = m.id
                    JOIN subjects s ON m.subject_id = s.id
                    JOIN users student ON es.user_id = student.id
                    JOIN users teacher ON e.teacher_id = teacher.id
                    WHERE es.id = ? AND es.user_id = ?
                ");
                $stmt->execute([$submission_id, $user_id]);
                
            } elseif ($user_role === 'teacher') {
                $stmt = $pdo->prepare("
                    SELECT 
                        es.id as submission_id,
                        es.file_path,
                        es.status,
                        es.submitted_at,
                        es.user_id as student_id,
                        e.id as exercise_id,
                        e.title as exercise_title,
                        e.pdf_path as exercise_pdf,
                        e.teacher_id,
                        m.id as module_id,
                        m.name as module_name,
                        s.id as subject_id,
                        s.name as subject_name,
                        student.username as student_name,
                        student.email as student_email,
                        teacher.username as teacher_name,
                        teacher.email as teacher_email
                    FROM exercise_submissions es
                    JOIN exercises e ON es.exercise_id = e.id
                    JOIN modules m ON e.module_id = m.id
                    JOIN subjects s ON m.subject_id = s.id
                    JOIN users student ON es.user_id = student.id
                    JOIN users teacher ON e.teacher_id = teacher.id
                    WHERE es.id = ? AND e.teacher_id = ?
                ");
                $stmt->execute([$submission_id, $user_id]);
            }
            
            $submission = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($submission) {
                echo "  → Submission found: {$submission['exercise_title']}\n";
                
                // Get messages for this submission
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
                
                echo "  → Messages found: " . count($messages) . "\n";
                foreach ($messages as $msg) {
                    $is_own = ($msg['sender_id'] == $user_id) ? 'OWN' : 'OTHER';
                    echo "    - [{$is_own}] {$msg['sender_name']}: {$msg['message_text']} ({$msg['created_at']})\n";
                }
                
            } else {
                echo "  → Submission details not found\n";
            }
            
        } else {
            echo "✗ Access denied\n";
        }
        
        echo "\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>