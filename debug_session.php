<?php
/**
 * Debug Session Script
 * This script shows all session variables to debug login issues
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Session - Julia Center</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h1>Session Debug Information</h1>
        
        <div class="card mb-3">
            <div class="card-header">
                <h5>Session Status</h5>
            </div>
            <div class="card-body">
                <p><strong>Session ID:</strong> <?php echo session_id(); ?></p>
                <p><strong>Session Status:</strong> <?php echo session_status(); ?></p>
                <p><strong>Session Name:</strong> <?php echo session_name(); ?></p>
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
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Variable Name</th>
                                <th>Value</th>
                                <th>Type</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($_SESSION as $key => $value): ?>
                                <tr>
                                    <td><code><?php echo htmlspecialchars($key); ?></code></td>
                                    <td>
                                        <?php 
                                        if (is_array($value)) {
                                            echo '<pre>' . print_r($value, true) . '</pre>';
                                        } else {
                                            echo htmlspecialchars($value);
                                        }
                                        ?>
                                    </td>
                                    <td><span class="badge bg-secondary"><?php echo gettype($value); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card mb-3">
            <div class="card-header">
                <h5>Login Test</h5>
            </div>
            <div class="card-body">
                <p><strong>isLoggedIn():</strong> 
                    <?php 
                    require_once 'auth.php';
                    echo isLoggedIn() ? '<span class="badge bg-success">TRUE</span>' : '<span class="badge bg-danger">FALSE</span>'; 
                    ?>
                </p>
                <p><strong>getUserRole():</strong> 
                    <?php 
                    $role = getUserRole();
                    echo $role ? '<span class="badge bg-primary">' . htmlspecialchars($role) . '</span>' : '<span class="badge bg-secondary">NULL</span>'; 
                    ?>
                </p>
                <p><strong>isManager():</strong> 
                    <?php 
                    echo isManager() ? '<span class="badge bg-success">TRUE</span>' : '<span class="badge bg-danger">FALSE</span>'; 
                    ?>
                </p>
            </div>
        </div>
        
        <div class="card mb-3">
            <div class="card-header">
                <h5>Actions</h5>
            </div>
            <div class="card-body">
                <div class="btn-group" role="group">
                    <a href="login.php" class="btn btn-primary">Go to Login</a>
                    <a href="logout.php" class="btn btn-warning">Logout</a>
                    <a href="test_manager_auth.php" class="btn btn-info">Test Manager Auth</a>
                    <a href="index.php" class="btn btn-secondary">Homepage</a>
                </div>
            </div>
        </div>
        
        <div class="alert alert-info">
            <h6>Expected Session Variables After Login:</h6>
            <ul>
                <li><code>user_id</code> - User's database ID</li>
                <li><code>username</code> - User's username</li>
                <li><code>email</code> - User's email</li>
                <li><code>role</code> - User's role (student/teacher/manager)</li>
                <li><code>grade_id</code> - User's grade (for students)</li>
                <li><code>premium_status</code> - Premium status (0 or 1)</li>
                <li><code>premium_expires_at</code> - Premium expiry date</li>
                <li><code>language_preference</code> - User's language preference</li>
                <li><code>logged_in</code> - Should be true</li>
            </ul>
        </div>
    </div>
</body>
</html>
