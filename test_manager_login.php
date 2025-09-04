<?php
/**
 * Test Manager Login Script
 * This script tests the database connection and manager user login
 */

// Include database connection
require_once 'db_connect.php';

echo "<h1>Julia Center - Manager Login Test</h1>";

try {
    // Test database connection
    echo "<h2>1. Testing Database Connection...</h2>";
    $pdo = getDBConnection();
    
    if ($pdo) {
        echo "<p style='color: green;'>✓ Database connection successful!</p>";
        
        // Test if users table exists
        echo "<h2>2. Checking Users Table...</h2>";
        $tablesStmt = $pdo->query("SHOW TABLES LIKE 'users'");
        if ($tablesStmt->rowCount() > 0) {
            echo "<p style='color: green;'>✓ Users table exists!</p>";
            
            // Check if manager user exists
            echo "<h2>3. Checking Manager User...</h2>";
            $userStmt = $pdo->prepare("SELECT id, username, email, role, password FROM users WHERE role = 'manager'");
            $userStmt->execute();
            
            if ($userStmt->rowCount() > 0) {
                $manager = $userStmt->fetch();
                echo "<p style='color: green;'>✓ Manager user found!</p>";
                echo "<p><strong>ID:</strong> {$manager['id']}</p>";
                echo "<p><strong>Username:</strong> {$manager['username']}</p>";
                echo "<p><strong>Email:</strong> {$manager['email']}</p>";
                echo "<p><strong>Role:</strong> {$manager['role']}</p>";
                
                // Check password hash
                if (strlen($manager['password']) > 20 && strpos($manager['password'], '$2y$') === 0) {
                    echo "<p style='color: green;'>✓ Password is properly hashed!</p>";
                } else {
                    echo "<p style='color: red;'>✗ Password is NOT properly hashed!</p>";
                    echo "<p>Current password hash: " . substr($manager['password'], 0, 50) . "...</p>";
                }
                
                // Test login with admin123 password
                echo "<h2>4. Testing Login...</h2>";
                $testPassword = 'admin123';
                if (password_verify($testPassword, $manager['password'])) {
                    echo "<p style='color: green;'>✓ Login test successful! Password 'admin123' works!</p>";
                } else {
                    echo "<p style='color: red;'>✗ Login test failed! Password 'admin123' does NOT work!</p>";
                    
                    // Show what the password should be
                    echo "<p><strong>To fix this, run:</strong> <a href='create_manager_user.php'>create_manager_user.php</a></p>";
                }
                
            } else {
                echo "<p style='color: red;'>✗ No manager user found!</p>";
                echo "<p><strong>To create a manager user, run:</strong> <a href='create_manager_user.php'>create_manager_user.php</a></p>";
            }
            
        } else {
            echo "<p style='color: red;'>✗ Users table does not exist!</p>";
            echo "<p>You need to run your database schema first.</p>";
        }
        
    } else {
        echo "<p style='color: red;'>✗ Database connection failed!</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Database Error: " . $e->getMessage() . "</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h2>Next Steps:</h2>";
echo "<ol>";
echo "<li>If the database connection failed, check your config.php file</li>";
echo "<li>If the users table doesn't exist, run your database schema</li>";
echo "<li>If no manager user exists, run create_manager_user.php</li>";
echo "<li>If the password hash is wrong, run create_manager_user.php</li>";
echo "<li>Once everything works, try logging in at <a href='login.php'>login.php</a></li>";
echo "</ol>";

echo "<hr>";
echo "<p><a href='login.php'>← Back to Login Page</a></p>";
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Login Test - Julia Center</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
        h1, h2 { color: #1e3c72; }
        .success { color: green; }
        .error { color: red; }
        hr { margin: 20px 0; border: 1px solid #ddd; }
        ol { margin: 10px 0; padding-left: 20px; }
        a { color: #1e3c72; text-decoration: none; }
        a:hover { text-decoration: underline; }
        p { margin: 10px 0; }
    </style>
</head>
<body>
</body>
</html>
