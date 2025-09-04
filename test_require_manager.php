<?php
/**
 * Test requireManager() Function
 * This file tests the requireManager() function
 * Phase 5A: Manager Authentication Check
 * 
 * DELETE THIS FILE AFTER TESTING
 */

// Include the authentication helper
require_once 'auth.php';

// This will redirect non-managers
requireManager();

// If we reach here, user is a manager
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Access Granted</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="alert alert-success">
            <h4 class="alert-heading">Success!</h4>
            <p>You have manager access. The <code>requireManager()</code> function worked correctly.</p>
            <hr>
            <p class="mb-0">
                <strong>Logged in as:</strong> <?php echo htmlspecialchars(getUsername()); ?><br>
                <strong>Role:</strong> <?php echo htmlspecialchars(getUserRole()); ?>
            </p>
        </div>
        
        <a href="test_manager_auth.php" class="btn btn-primary">Back to Test Page</a>
        <a href="logout.php" class="btn btn-warning">Logout</a>
    </div>
</body>
</html>