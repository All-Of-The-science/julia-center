<?php
/**
 * Test script for authentication helper functions
 * This file tests all functions in auth.php
 */

// Include the auth helper file
require_once 'auth.php';

// Set content type to HTML
header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Authentication Helpers Test - Julia Center</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background-color: white;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #2c3e50;
            border-bottom: 3px solid #3498db;
            padding-bottom: 10px;
        }
        .test-section {
            margin: 20px 0;
            padding: 15px;
            border-left: 4px solid #3498db;
            background-color: #f8f9fa;
        }
        .success {
            color: #27ae60;
            font-weight: bold;
        }
        .error {
            color: #e74c3c;
            font-weight: bold;
        }
        .info {
            color: #3498db;
            font-weight: bold;
        }
        .result {
            margin: 10px 0;
            padding: 10px;
            background-color: #ecf0f1;
            border-radius: 4px;
            font-family: monospace;
        }
        .button {
            display: inline-block;
            padding: 10px 20px;
            margin: 10px 5px;
            background-color: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
        .button:hover {
            background-color: #2980b9;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔐 Authentication Helpers Test</h1>
        <p>Testing all authentication helper functions</p>
        
        <div class="test-section">
            <h2>Session Status</h2>
            <?php
            $session_status = session_status();
            echo '<div class="result">';
            if ($session_status === PHP_SESSION_NONE) {
                echo '<span class="error">Session not started</span>';
            } elseif ($session_status === PHP_SESSION_ACTIVE) {
                echo '<span class="success">Session is active</span>';
            }
            echo '</div>';
            ?>
        </div>
        
        <div class="test-section">
            <h2>Test 1: isLoggedIn()</h2>
            <?php
            $logged_in = isLoggedIn();
            echo '<div class="result">';
            echo 'Result: <span class="' . ($logged_in ? 'success' : 'info') . '">' . 
                 ($logged_in ? 'User is logged in' : 'User is NOT logged in') . '</span>';
            echo '</div>';
            ?>
        </div>
        
        <div class="test-section">
            <h2>Test 2: getUserRole()</h2>
            <?php
            $role = getUserRole();
            echo '<div class="result">';
            if ($role !== null) {
                echo 'User role: <span class="success">' . htmlspecialchars($role) . '</span>';
            } else {
                echo '<span class="info">No role (user not logged in)</span>';
            }
            echo '</div>';
            ?>
        </div>
        
        <div class="test-section">
            <h2>Test 3: getUserGrade()</h2>
            <?php
            $grade = getUserGrade();
            echo '<div class="result">';
            if ($grade !== null) {
                echo 'User grade ID: <span class="success">' . htmlspecialchars($grade) . '</span>';
            } else {
                echo '<span class="info">No grade (user not logged in or not a student)</span>';
            }
            echo '</div>';
            ?>
        </div>
        
        <div class="test-section">
            <h2>Test 4: isPremium()</h2>
            <?php
            $premium = isPremium();
            echo '<div class="result">';
            echo 'Premium status: <span class="' . ($premium ? 'success' : 'info') . '">' . 
                 ($premium ? 'User has PREMIUM access' : 'User does NOT have premium access') . '</span>';
            echo '</div>';
            ?>
        </div>
        
        <div class="test-section">
            <h2>Test 5: Additional Helper Functions</h2>
            <?php
            echo '<div class="result">';
            
            $user_id = getUserId();
            echo 'User ID: <span class="info">' . 
                 ($user_id !== null ? htmlspecialchars($user_id) : 'Not logged in') . '</span><br>';
            
            $username = getUsername();
            echo 'Username: <span class="info">' . 
                 ($username !== null ? htmlspecialchars($username) : 'Not logged in') . '</span><br>';
            
            $email = getUserEmail();
            echo 'Email: <span class="info">' . 
                 ($email !== null ? htmlspecialchars($email) : 'Not logged in') . '</span><br>';
            
            echo '</div>';
            ?>
        </div>
        
        <div class="test-section">
            <h2>Session Variables Debug</h2>
            <?php
            echo '<div class="result">';
            if (!empty($_SESSION)) {
                echo '<pre>';
                print_r($_SESSION);
                echo '</pre>';
            } else {
                echo '<span class="info">No session variables set</span>';
            }
            echo '</div>';
            ?>
        </div>
        
        <div class="test-section">
            <h2>Test Actions</h2>
            <p>Test the authentication functions with different scenarios:</p>
            <a href="login.php" class="button">Go to Login</a>
            <a href="register.php" class="button">Go to Register</a>
            <?php if (isLoggedIn()): ?>
                <a href="logout.php" class="button">Logout</a>
            <?php endif; ?>
        </div>
        
        <div class="test-section">
            <h2>Test requireLogin() Function</h2>
            <p>⚠️ Warning: Clicking this will redirect you to login if not logged in!</p>
            <a href="test_require_login.php" class="button">Test requireLogin()</a>
        </div>
    </div>
</body>
</html>