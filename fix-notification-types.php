<?php
/**
 * Fix notification types for better routing
 */

require_once 'session_init.php';
require_once 'auth.php';
require_once 'db_connect.php';

// Require manager/admin access
if (!isLoggedIn() || !in_array(getUserRole(), ['manager', 'admin'])) {
    die('Access denied. Manager/Admin access required.');
}

$pdo = getDBConnection();
if (!$pdo) {
    die('Database connection failed');
}

echo "<h2>Fix Notification Types</h2>\n";

try {
    // Find 'general' notifications for managers that should be teacher applications
    $stmt = $pdo->prepare("
        SELECT n.id, n.title, n.message, n.related_id, u.username, u.role
        FROM notifications n
        JOIN users u ON n.user_id = u.id
        WHERE n.type = 'general' 
        AND u.role IN ('manager', 'admin')
        AND (n.title LIKE '%candidature%' OR n.title LIKE '%professeur%' OR n.title LIKE '%teacher%')
    ");
    $stmt->execute();
    $generalNotifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Found " . count($generalNotifications) . " 'general' notifications that should be 'teacher_application':</h3>\n";
    
    if (!empty($generalNotifications)) {
        echo "<ul>\n";
        foreach ($generalNotifications as $notif) {
            echo "<li>ID: {$notif['id']} - User: {$notif['username']} - Title: " . htmlspecialchars($notif['title']) . "</li>\n";
        }
        echo "</ul>\n";
        
        // Update these notifications to teacher_application type
        $updateStmt = $pdo->prepare("
            UPDATE notifications 
            SET type = 'teacher_application' 
            WHERE type = 'general' 
            AND user_id IN (SELECT id FROM users WHERE role IN ('manager', 'admin'))
            AND (title LIKE '%candidature%' OR title LIKE '%professeur%' OR title LIKE '%teacher%')
        ");
        $updateStmt->execute();
        $updatedCount = $updateStmt->rowCount();
        
        echo "<div style='background: #d4edda; padding: 10px; border: 1px solid #c3e6cb; border-radius: 4px; margin: 10px 0;'>";
        echo "<strong>✅ Updated {$updatedCount} notifications from 'general' to 'teacher_application'</strong>";
        echo "</div>\n";
    }
    
    // Show current notification type distribution for managers
    echo "<h3>Current Notification Types for Managers:</h3>\n";
    $stmt = $pdo->prepare("
        SELECT n.type, COUNT(*) as count
        FROM notifications n
        JOIN users u ON n.user_id = u.id
        WHERE u.role IN ('manager', 'admin')
        GROUP BY n.type
        ORDER BY count DESC
    ");
    $stmt->execute();
    $typeCounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>\n";
    echo "<tr><th>Notification Type</th><th>Count</th><th>Expected Routing</th></tr>\n";
    
    $routes = [
        'payment_request' => 'manager/payment-requests.php ✅',
        'teacher_application' => 'manager/teacher-requests.php ✅',
        'teacher_approved' => 'teacher/index.php (for teachers)',
        'teacher_rejected' => 'notifications-page.php',
        'exercise_message' => 'exercise-chat-fixed.php',
        'lesson_added' => 'subjects.php',
        'live_session_scheduled' => 'live-sessions.php',
        'general' => 'Smart routing based on content ⚠️',
    ];
    
    foreach ($typeCounts as $typeCount) {
        $type = $typeCount['type'];
        $count = $typeCount['count'];
        $route = $routes[$type] ?? 'notifications-page.php (fallback)';
        
        echo "<tr>";
        echo "<td><strong>{$type}</strong></td>";
        echo "<td>{$count}</td>";
        echo "<td>{$route}</td>";
        echo "</tr>\n";
    }
    echo "</table>\n";
    
    echo "<h3>✅ Notification routing has been optimized!</h3>\n";
    echo "<p>Manager notifications should now redirect properly to the appropriate management pages.</p>\n";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 10px; border: 1px solid #f5c6cb; border-radius: 4px; margin: 10px 0;'>";
    echo "<strong>❌ Error: " . htmlspecialchars($e->getMessage()) . "</strong>";
    echo "</div>\n";
}

echo "<p><a href='notifications-page.php'>← Back to Notifications</a></p>\n";
?>