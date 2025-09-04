<?php
/**
 * Test page for requireLogin() function
 */

// Include auth helpers
require_once 'auth.php';

// This will redirect to login.php if user is not logged in
requireLogin();

// If we reach here, user is logged in
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Protected Page - Julia Center</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background-color: white;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        .success {
            color: #27ae60;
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
    </style>
</head>
<body>
    <div class="container">
        <h1 class="success">✓ Protected Page</h1>
        <p>You successfully accessed this protected page!</p>
        <p>This means the <code>requireLogin()</code> function is working correctly.</p>
        <p>User: <strong><?php echo htmlspecialchars(getUsername()); ?></strong></p>
        <p>Role: <strong><?php echo htmlspecialchars(getUserRole()); ?></strong></p>
        <a href="test_auth.php" class="button">Back to Tests</a>
        <a href="logout.php" class="button">Logout</a>
    </div>
</body>
</html>