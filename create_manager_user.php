<?php
/**
 * Create Manager User Script
 * This script creates a proper manager user with a real password hash
 * Run this once to fix the login issue
 */

// Include database connection
require_once 'db_connect.php';

// Manager credentials
$manager_username = 'admin';
$manager_email = 'admin@juliacenter.tn';
$manager_password = 'admin123'; // This will be the actual password
$manager_role = 'manager';

try {
    // Get database connection
    $pdo = getDBConnection();
    
    if ($pdo) {
        echo "<h2>Creating Manager User...</h2>";
        
        // Check if manager user already exists
        $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
        $checkStmt->execute([$manager_email, $manager_username]);
        
        if ($checkStmt->rowCount() > 0) {
            // Update existing user with proper password hash
            $hashedPassword = password_hash($manager_password, PASSWORD_DEFAULT);
            
            $updateStmt = $pdo->prepare("UPDATE users SET 
                password = ?, 
                role = ?, 
                updated_at = NOW() 
                WHERE email = ? OR username = ?");
            
            $updateStmt->execute([$hashedPassword, $manager_role, $manager_email, $manager_username]);
            
            echo "<p style='color: green;'>✓ Manager user updated successfully!</p>";
            echo "<p><strong>Username:</strong> {$manager_username}</p>";
            echo "<p><strong>Email:</strong> {$manager_email}</p>";
            echo "<p><strong>Password:</strong> {$manager_password}</p>";
            echo "<p><strong>Role:</strong> {$manager_role}</p>";
            
        } else {
            // Create new manager user
            $hashedPassword = password_hash($manager_password, PASSWORD_DEFAULT);
            
            $insertStmt = $pdo->prepare("INSERT INTO users 
                (username, email, password, role, grade_id, premium_status, language_preference, created_at, updated_at) 
                VALUES (?, ?, ?, ?, NULL, 0, 'fr', NOW(), NOW())");
            
            $insertStmt->execute([$manager_username, $manager_email, $hashedPassword, $manager_role]);
            
            echo "<p style='color: green;'>✓ Manager user created successfully!</p>";
            echo "<p><strong>Username:</strong> {$manager_username}</p>";
            echo "<p><strong>Email:</strong> {$manager_email}</p>";
            echo "<p><strong>Password:</strong> {$manager_password}</p>";
            echo "<p><strong>Role:</strong> {$manager_role}</p>";
        }
        
        echo "<hr>";
        echo "<h3>Login Instructions:</h3>";
        echo "<p>You can now login using:</p>";
        echo "<ul>";
        echo "<li><strong>Email:</strong> {$manager_email}</li>";
        echo "<li><strong>Password:</strong> {$manager_password}</li>";
        echo "</ul>";
        echo "<p><a href='login.php'>Go to Login Page</a></p>";
        
        // Verify the user was created/updated
        $verifyStmt = $pdo->prepare("SELECT id, username, email, role, created_at FROM users WHERE email = ?");
        $verifyStmt->execute([$manager_email]);
        $user = $verifyStmt->fetch();
        
        if ($user) {
            echo "<hr>";
            echo "<h3>User Verification:</h3>";
            echo "<p><strong>ID:</strong> {$user['id']}</p>";
            echo "<p><strong>Username:</strong> {$user['username']}</p>";
            echo "<p><strong>Email:</strong> {$user['email']}</p>";
            echo "<p><strong>Role:</strong> {$user['role']}</p>";
            echo "<p><strong>Created:</strong> {$user['created_at']}</p>";
        }
        
    } else {
        echo "<p style='color: red;'>✗ Failed to connect to database!</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Database Error: " . $e->getMessage() . "</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Manager User - Julia Center</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h2 { color: #1e3c72; }
        .success { color: green; }
        .error { color: red; }
        hr { margin: 20px 0; }
        ul { margin: 10px 0; }
        a { color: #1e3c72; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <h1>Julia Center - Manager User Creation</h1>
    <p>This script creates or updates the manager user account.</p>
</body>
</html>
