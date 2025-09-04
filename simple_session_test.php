<?php
/**
 * Simple Session Test
 * This script tests basic session functionality without complex configuration
 */

// Start a simple session
session_start();

// Set a test session variable
$_SESSION['test_var'] = 'Hello World';
$_SESSION['timestamp'] = time();

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Simple Session Test - Julia Center</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h1>Simple Session Test</h1>
        
        <div class="card mb-3">
            <div class="card-header">
                <h5>Session Information</h5>
            </div>
            <div class="card-body">
                <p><strong>Session ID:</strong> <?php echo session_id(); ?></p>
                <p><strong>Session Status:</strong> <?php echo session_status(); ?></p>
                <p><strong>Session Name:</strong> <?php echo session_name(); ?></p>
                <p><strong>Test Variable:</strong> <?php echo htmlspecialchars($_SESSION['test_var'] ?? 'Not set'); ?></p>
                <p><strong>Timestamp:</strong> <?php echo $_SESSION['timestamp'] ?? 'Not set'; ?></p>
            </div>
        </div>
        
        <div class="card mb-3">
            <div class="card-header">
                <h5>All Session Variables</h5>
            </div>
            <div class="card-body">
                <?php if (empty($_SESSION)): ?>
                    <p class="alert alert-warning">No session variables found!</p>
                <?php else: ?>
                    <pre><?php print_r($_SESSION); ?></pre>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card mb-3">
            <div class="card-header">
                <h5>Actions</h5>
            </div>
            <div class="card-body">
                <div class="btn-group" role="group">
                    <a href="simple_session_test.php" class="btn btn-primary">Refresh</a>
                    <a href="logout.php" class="btn btn-warning">Logout</a>
                    <a href="debug_session.php" class="btn btn-info">Debug Session</a>
                    <a href="index.php" class="btn btn-secondary">Homepage</a>
                </div>
            </div>
        </div>
        
        <div class="alert alert-info">
            <h6>What This Test Does:</h6>
            <ul>
                <li>Starts a simple session without complex configuration</li>
                <li>Sets test session variables</li>
                <li>Shows if basic session functionality works</li>
                <li>If this works, the issue is in session configuration</li>
                <li>If this doesn't work, there's a server/session issue</li>
            </ul>
        </div>
    </div>
</body>
</html>
