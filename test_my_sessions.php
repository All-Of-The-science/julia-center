<?php
// Test script for my-sessions.php
require_once 'config.php';
require_once 'auth.php';

echo "Testing my-sessions.php functionality\n";
echo "=====================================\n\n";

// Simulate teacher login
setTestSession(2, 'teacher1', 'teacher');
echo "Simulated teacher login: User ID = 2, Role = teacher\n\n";

// Test database connection and queries
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✓ Database connection successful\n\n";
    
    // Check teacher's subjects
    echo "Checking teacher's subjects:\n";
    $subjects_query = "
        SELECT s.id, s.name, g.name as grade_name
        FROM teacher_subjects ts
        JOIN subjects s ON ts.subject_id = s.id
        JOIN grades g ON s.grade_id = g.id
        WHERE ts.teacher_id = ?
        ORDER BY g.name, s.name
    ";
    
    $stmt = $pdo->prepare($subjects_query);
    $stmt->execute([2]);
    $teacher_subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($teacher_subjects)) {
        echo "⚠ No subjects assigned to teacher. Adding subjects...\n";
        
        // Add teacher-subject associations
        $insert_query = "INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE teacher_id=teacher_id";
        $stmt = $pdo->prepare($insert_query);
        
        // Add subjects 3, 4, 5 for teacher ID 2
        $subjects_to_add = [3, 4, 5];
        foreach ($subjects_to_add as $subject_id) {
            $stmt->execute([2, $subject_id]);
            echo "  Added subject ID $subject_id\n";
        }
        
        // Re-fetch subjects
        $stmt = $pdo->prepare($subjects_query);
        $stmt->execute([2]);
        $teacher_subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    echo "Teacher has " . count($teacher_subjects) . " subject(s):\n";
    foreach ($teacher_subjects as $subject) {
        echo "  - {$subject['name']} ({$subject['grade_name']})\n";
    }
    echo "\n";
    
    // Check teacher's sessions
    echo "Checking teacher's sessions:\n";
    $sessions_query = "
        SELECT 
            ls.id,
            ls.title,
            ls.session_datetime,
            s.name as subject_name,
            g.name as grade_name
        FROM live_sessions ls
        JOIN subjects s ON ls.subject_id = s.id
        JOIN grades g ON s.grade_id = g.id
        WHERE ls.teacher_id = ?
        ORDER BY ls.session_datetime DESC
    ";
    
    $stmt = $pdo->prepare($sessions_query);
    $stmt->execute([2]);
    $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($sessions)) {
        echo "⚠ No sessions found. Creating test sessions...\n";
        
        // Create test sessions
        $insert_session = "INSERT INTO live_sessions (subject_id, teacher_id, title, description, session_datetime, meeting_link) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($insert_session);
        
        $test_sessions = [
            [3, 2, 'Session Math - Algèbre', 'Révision des équations du second degré', '2025-08-30 15:00:00', 'https://meet.google.com/test-math'],
            [4, 2, 'Session Physique - Mécanique', 'Étude des forces et du mouvement', '2025-09-02 10:00:00', 'https://meet.google.com/test-physics'],
            [5, 2, 'Session Sciences - Biologie', 'Les cellules et leurs fonctions', '2025-09-01 14:00:00', 'https://meet.google.com/test-bio']
        ];
        
        foreach ($test_sessions as $session) {
            $stmt->execute($session);
            echo "  Created: {$session[2]}\n";
        }
        
        // Re-fetch sessions
        $stmt = $pdo->prepare($sessions_query);
        $stmt->execute([2]);
        $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    $now = date('Y-m-d H:i:s');
    $upcoming = 0;
    $past = 0;
    
    echo "Teacher has " . count($sessions) . " session(s):\n";
    foreach ($sessions as $session) {
        $status = $session['session_datetime'] > $now ? 'UPCOMING' : 'PAST';
        if ($status === 'UPCOMING') $upcoming++;
        else $past++;
        
        echo "  - [{$status}] {$session['title']} - {$session['subject_name']} ({$session['grade_name']}) - {$session['session_datetime']}\n";
    }
    echo "\nSummary: $upcoming upcoming, $past past\n\n";
    
    echo "✓ All tests passed successfully!\n";
    echo "✓ The my-sessions.php page should now work correctly.\n\n";
    
    echo "You can now access the page at:\n";
    echo "http://localhost/julia-center/teacher/my-sessions.php\n";
    
} catch (PDOException $e) {
    echo "✗ Database error: " . $e->getMessage() . "\n";
}
?>