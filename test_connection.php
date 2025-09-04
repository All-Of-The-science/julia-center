<?php
/**
 * Database Connection Test Script
 * This script tests the database connection and creates the initial schema
 * Phase 0E: Database Connection Test
 */

// Include the database connection file
require_once 'db_connect.php';

// Set content type to HTML
header('Content-Type: text/html; charset=UTF-8');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Connection Test - Julia Center</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 900px;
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
        .warning {
            color: #f39c12;
            font-weight: bold;
        }
        .details {
            margin-top: 10px;
            padding: 10px;
            background-color: #ecf0f1;
            border-radius: 4px;
            font-family: monospace;
            font-size: 14px;
        }
        .details ul {
            margin: 5px 0;
            padding-left: 20px;
        }
        .details li {
            margin: 3px 0;
        }
        .button {
            display: inline-block;
            padding: 10px 20px;
            margin: 10px 5px;
            background-color: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-size: 16px;
        }
        .button:hover {
            background-color: #2980b9;
        }
        .button.danger {
            background-color: #e74c3c;
        }
        .button.danger:hover {
            background-color: #c0392b;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            padding: 8px;
            text-align: left;
            border: 1px solid #ddd;
        }
        th {
            background-color: #3498db;
            color: white;
        }
        tr:nth-child(even) {
            background-color: #f2f2f2;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Database Connection Test</h1>
        <p>Testing database connection and schema setup for Julia Center E-Learning Platform</p>
        
        <?php
        // Step 1: Test Database Connection
        echo '<div class="test-section">';
        echo '<h2>Step 1: Testing Database Connection</h2>';
        
        $connectionTest = testConnection();
        
        if ($connectionTest['success']) {
            echo '<p class="success">✓ ' . $connectionTest['message'] . '</p>';
            
            if (!empty($connectionTest['details'])) {
                echo '<div class="details">';
                echo '<ul>';
                foreach ($connectionTest['details'] as $detail) {
                    echo '<li>' . htmlspecialchars($detail) . '</li>';
                }
                echo '</ul>';
                echo '</div>';
            }
        } else {
            echo '<p class="error">✗ ' . $connectionTest['message'] . '</p>';
            
            if (!empty($connectionTest['details'])) {
                echo '<div class="details">';
                echo '<ul>';
                foreach ($connectionTest['details'] as $detail) {
                    echo '<li>' . htmlspecialchars($detail) . '</li>';
                }
                echo '</ul>';
                echo '</div>';
            }
        }
        echo '</div>';
        
        // Step 2: Check if tables exist
        if ($connectionTest['success']) {
            echo '<div class="test-section">';
            echo '<h2>Step 2: Checking Core Tables</h2>';
            
            $tableCheck = checkTables(['grades', 'users', 'subjects']);
            
            if (isset($tableCheck['error'])) {
                echo '<p class="error">✗ ' . $tableCheck['error'] . '</p>';
            } else {
                echo '<table>';
                echo '<tr><th>Table Name</th><th>Status</th></tr>';
                
                foreach ($tableCheck['tables'] as $table => $exists) {
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($table) . '</td>';
                    echo '<td>';
                    if ($exists) {
                        echo '<span class="success">✓ Exists</span>';
                    } else {
                        echo '<span class="warning">⚠ Not Found</span>';
                    }
                    echo '</td>';
                    echo '</tr>';
                }
                echo '</table>';
                
                if (!$tableCheck['all_exist']) {
                    echo '<p class="warning">⚠ Some tables are missing. They need to be created.</p>';
                } else {
                    echo '<p class="success">✓ All core tables exist!</p>';
                }
            }
            echo '</div>';
            
            // Step 3: Execute schema if tables don't exist
            if (!$tableCheck['all_exist']) {
                echo '<div class="test-section">';
                echo '<h2>Step 3: Creating Database Schema</h2>';
                
                $schemaFile = __DIR__ . '/database_schema.sql';
                
                if (file_exists($schemaFile)) {
                    echo '<p>Found schema file: <code>' . $schemaFile . '</code></p>';
                    
                    // Check if user wants to execute
                    if (isset($_GET['execute']) && $_GET['execute'] === 'schema') {
                        echo '<p>Executing database schema...</p>';
                        
                        $schemaResult = executeSQLFile($schemaFile);
                        
                        if ($schemaResult['success']) {
                            echo '<p class="success">✓ ' . $schemaResult['message'] . '</p>';
                        } else {
                            echo '<p class="error">✗ ' . $schemaResult['message'] . '</p>';
                        }
                        
                        if (!empty($schemaResult['details'])) {
                            echo '<div class="details">';
                            echo '<ul>';
                            foreach ($schemaResult['details'] as $detail) {
                                echo '<li>' . htmlspecialchars($detail) . '</li>';
                            }
                            echo '</ul>';
                            echo '</div>';
                        }
                        
                        // Re-check tables after execution
                        echo '<h3>Verifying Tables After Creation:</h3>';
                        $tableRecheck = checkTables(['grades', 'users', 'subjects']);
                        
                        echo '<table>';
                        echo '<tr><th>Table Name</th><th>Status</th></tr>';
                        
                        foreach ($tableRecheck['tables'] as $table => $exists) {
                            echo '<tr>';
                            echo '<td>' . htmlspecialchars($table) . '</td>';
                            echo '<td>';
                            if ($exists) {
                                echo '<span class="success">✓ Created Successfully</span>';
                            } else {
                                echo '<span class="error">✗ Creation Failed</span>';
                            }
                            echo '</td>';
                            echo '</tr>';
                        }
                        echo '</table>';
                        
                    } else {
                        echo '<p>Ready to create database tables.</p>';
                        echo '<a href="?execute=schema" class="button">Execute Database Schema</a>';
                        echo '<p><small>This will create the grades, users, and subjects tables with sample data.</small></p>';
                    }
                } else {
                    echo '<p class="error">✗ Schema file not found: ' . $schemaFile . '</p>';
                }
                echo '</div>';
            }
            
            // Step 4: Show table statistics if all exist
            if ($tableCheck['all_exist'] || (isset($_GET['execute']) && $_GET['execute'] === 'schema')) {
                echo '<div class="test-section">';
                echo '<h2>Step 4: Database Statistics</h2>';
                
                $pdo = getDBConnection();
                
                if ($pdo !== null) {
                    try {
                        // Count records in each table
                        $stats = [];
                        
                        // Grades
                        $stmt = $pdo->query("SELECT COUNT(*) as count FROM grades");
                        $stats['grades'] = $stmt->fetch()['count'];
                        
                        // Users
                        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
                        $stats['users'] = $stmt->fetch()['count'];
                        
                        // Users by role
                        $stmt = $pdo->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
                        $usersByRole = $stmt->fetchAll();
                        
                        // Subjects
                        $stmt = $pdo->query("SELECT COUNT(*) as count FROM subjects");
                        $stats['subjects'] = $stmt->fetch()['count'];
                        
                        // Subjects by premium status
                        $stmt = $pdo->query("SELECT premium_required, COUNT(*) as count FROM subjects GROUP BY premium_required");
                        $subjectsByPremium = $stmt->fetchAll();
                        
                        echo '<table>';
                        echo '<tr><th>Table</th><th>Record Count</th><th>Details</th></tr>';
                        
                        // Grades
                        echo '<tr>';
                        echo '<td>Grades</td>';
                        echo '<td>' . $stats['grades'] . '</td>';
                        echo '<td>Educational levels</td>';
                        echo '</tr>';
                        
                        // Users
                        echo '<tr>';
                        echo '<td>Users</td>';
                        echo '<td>' . $stats['users'] . '</td>';
                        echo '<td>';
                        if (!empty($usersByRole)) {
                            $roleDetails = [];
                            foreach ($usersByRole as $role) {
                                $roleDetails[] = ucfirst($role['role']) . ': ' . $role['count'];
                            }
                            echo implode(', ', $roleDetails);
                        } else {
                            echo 'No users yet';
                        }
                        echo '</td>';
                        echo '</tr>';
                        
                        // Subjects
                        echo '<tr>';
                        echo '<td>Subjects</td>';
                        echo '<td>' . $stats['subjects'] . '</td>';
                        echo '<td>';
                        if (!empty($subjectsByPremium)) {
                            $premiumDetails = [];
                            foreach ($subjectsByPremium as $premium) {
                                $type = $premium['premium_required'] ? 'Premium' : 'Free';
                                $premiumDetails[] = $type . ': ' . $premium['count'];
                            }
                            echo implode(', ', $premiumDetails);
                        } else {
                            echo 'No subjects yet';
                        }
                        echo '</td>';
                        echo '</tr>';
                        
                        echo '</table>';
                        
                        if ($stats['grades'] > 0 && $stats['subjects'] > 0) {
                            echo '<p class="success">✓ Database is properly initialized with sample data!</p>';
                        } elseif ($stats['grades'] == 0 || $stats['subjects'] == 0) {
                            echo '<p class="warning">⚠ Tables exist but sample data may not be loaded.</p>';
                        }
                        
                    } catch (PDOException $e) {
                        echo '<p class="error">✗ Error fetching statistics: ' . $e->getMessage() . '</p>';
                    }
                } else {
                    echo '<p class="error">✗ Failed to connect to database for statistics.</p>';
                }
                echo '</div>';
            }
        }
        ?>
        
        <div class="test-section">
            <h2>Test Summary</h2>
            <?php
            if ($connectionTest['success']) {
                if (isset($tableCheck) && $tableCheck['all_exist']) {
                    echo '<p class="success">✓ <strong>All tests passed!</strong> Database connection is working and all tables are created.</p>';
                    echo '<p>Phase 0E completed successfully. You can proceed to the next phase.</p>';
                } elseif (isset($_GET['execute']) && $_GET['execute'] === 'schema') {
                    echo '<p class="success">✓ <strong>Schema executed!</strong> Please refresh the page to verify all tables are created.</p>';
                    echo '<a href="test_connection.php" class="button">Refresh Page</a>';
                } else {
                    echo '<p class="warning">⚠ <strong>Action Required:</strong> Click "Execute Database Schema" above to create the necessary tables.</p>';
                }
            } else {
                echo '<p class="error">✗ <strong>Connection Failed:</strong> Please check your database configuration in config.php</p>';
                echo '<p>Make sure:</p>';
                echo '<ul>';
                echo '<li>XAMPP MySQL service is running</li>';
                echo '<li>Database credentials in config.php are correct</li>';
                echo '<li>Database user has proper permissions</li>';
                echo '</ul>';
            }
            ?>
        </div>
        
        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; text-align: center;">
            <p style="color: #7f8c8d;">Julia Center E-Learning Platform - Database Connection Test</p>
            <p style="color: #95a5a6; font-size: 12px;">Phase 0E: Database Connection Test</p>
        </div>
    </div>
</body>
</html>