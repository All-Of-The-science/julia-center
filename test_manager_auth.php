<?php
/**
 * Test file for Manager Authentication Functions
 * This file tests the manager authentication functions
 * Phase 5A: Manager Authentication Check Test
 * 
 * DELETE THIS FILE AFTER TESTING
 */

// Include the authentication helper
require_once 'auth.php';

// Start output
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Manager Authentication</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h1 class="mb-4">Manager Authentication Test</h1>
        
        <div class="card mb-3">
            <div class="card-header">
                <h5>Current Session Status</h5>
            </div>
            <div class="card-body">
                <?php if (isLoggedIn()): ?>
                    <p class="alert alert-info">
                        <strong>Logged in as:</strong> <?php echo htmlspecialchars(getUsername()); ?><br>
                        <strong>Role:</strong> <?php echo htmlspecialchars(getUserRole()); ?><br>
                        <strong>Email:</strong> <?php echo htmlspecialchars(getUserEmail()); ?>
                    </p>
                <?php else: ?>
                    <p class="alert alert-warning">Not logged in</p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card mb-3">
            <div class="card-header">
                <h5>Function Test Results</h5>
            </div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Function</th>
                            <th>Result</th>
                            <th>Expected</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><code>isLoggedIn()</code></td>
                            <td><?php echo isLoggedIn() ? '<span class="badge bg-success">TRUE</span>' : '<span class="badge bg-danger">FALSE</span>'; ?></td>
                            <td>TRUE if logged in</td>
                        </tr>
                        <tr>
                            <td><code>isManager()</code></td>
                            <td><?php echo isManager() ? '<span class="badge bg-success">TRUE</span>' : '<span class="badge bg-danger">FALSE</span>'; ?></td>
                            <td>TRUE only if role is 'manager'</td>
                        </tr>
                        <tr>
                            <td><code>hasManagerAccess()</code></td>
                            <td><?php echo hasManagerAccess() ? '<span class="badge bg-success">TRUE</span>' : '<span class="badge bg-danger">FALSE</span>'; ?></td>
                            <td>Same as isManager()</td>
                        </tr>
                        <tr>
                            <td><code>getUserRole()</code></td>
                            <td>
                                <?php 
                                $role = getUserRole();
                                if ($role) {
                                    echo '<span class="badge bg-primary">' . htmlspecialchars($role) . '</span>';
                                } else {
                                    echo '<span class="badge bg-secondary">NULL</span>';
                                }
                                ?>
                            </td>
                            <td>User's role or NULL</td>
                        </tr>
                        <tr>
                            <td><code>getManagerData()</code></td>
                            <td>
                                <?php 
                                $managerData = getManagerData();
                                if ($managerData) {
                                    echo '<pre class="mb-0">' . print_r($managerData, true) . '</pre>';
                                } else {
                                    echo '<span class="badge bg-secondary">NULL</span>';
                                }
                                ?>
                            </td>
                            <td>Array if manager, NULL otherwise</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="card mb-3">
            <div class="card-header">
                <h5>Test Actions</h5>
            </div>
            <div class="card-body">
                <div class="btn-group" role="group">
                    <a href="login.php" class="btn btn-primary">Go to Login</a>
                    <a href="logout.php" class="btn btn-warning">Logout</a>
                    <a href="index.php" class="btn btn-secondary">Homepage</a>
                </div>
                
                <hr>
                
                <h6>Test requireManager() Function:</h6>
                <p class="text-muted">Click the button below to test the requireManager() function. It should:</p>
                <ul class="text-muted">
                    <li>Redirect to login if not logged in</li>
                    <li>Redirect to student_dashboard.php if logged in as student</li>
                    <li>Redirect to teacher/index.php if logged in as teacher</li>
                    <li>Allow access only if logged in as manager</li>
                </ul>
                <a href="test_require_manager.php" class="btn btn-danger">Test requireManager()</a>
            </div>
        </div>
        
        <div class="alert alert-warning mt-4">
            <strong>Note:</strong> Remember to delete this test file after testing is complete!
        </div>
    </div>
</body>
</html>