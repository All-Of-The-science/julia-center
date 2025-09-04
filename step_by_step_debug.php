<?php
/**
 * Step-by-Step Debug Script
 * This script tests each step of the authentication process
 */

// Step 1: Test basic session functionality
echo "<h1>Step-by-Step Authentication Debug</h1>";

echo "<h2>Step 1: Basic Session Test</h2>";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
    echo "<p style='color: green;'>✓ Session started successfully</p>";
} else {
    echo "<p style='color: blue;'>ℹ Session already active</p>";
}

echo "<p><strong>Session ID:</strong> " . session_id() . "</p>";
echo "<p><strong>Session Status:</strong> " . session_status() . "</p>";

// Step 2: Test setting session variables
echo "<h2>Step 2: Setting Test Session Variables</h2>";
$_SESSION['test_user_id'] = 123;
$_SESSION['test_username'] = 'testuser';
$_SESSION['test_role'] = 'manager';
$_SESSION['test_logged_in'] = true;

echo "<p style='color: green;'>✓ Test session variables set</p>";
echo "<p><strong>Session variables:</strong></p>";
echo "<pre>" . print_r($_SESSION, true) . "</pre>";

// Step 3: Test reading session variables
echo "<h2>Step 3: Reading Session Variables</h2>";
$user_id = $_SESSION['test_user_id'] ?? null;
$username = $_SESSION['test_username'] ?? null;
$role = $_SESSION['test_role'] ?? null;
$logged_in = $_SESSION['test_logged_in'] ?? false;

echo "<p><strong>User ID:</strong> " . ($user_id ?? 'NULL') . "</p>";
echo "<p><strong>Username:</strong> " . ($username ?? 'NULL') . "</p>";
echo "<p><strong>Role:</strong> " . ($role ?? 'NULL') . "</p>";
echo "<p><strong>Logged In:</strong> " . ($logged_in ? 'TRUE' : 'FALSE') . "</p>";

// Step 4: Test the isLoggedIn logic
echo "<h2>Step 4: Testing isLoggedIn Logic</h2>";
$has_user_id = isset($_SESSION['test_user_id']) && !empty($_SESSION['test_user_id']);
$has_logged_in = isset($_SESSION['test_logged_in']) && $_SESSION['test_logged_in'] === true;

echo "<p><strong>Has User ID:</strong> " . ($has_user_id ? 'TRUE' : 'FALSE') . "</p>";
echo "<p><strong>Has Logged In:</strong> " . ($has_logged_in ? 'TRUE' : 'FALSE') . "</p>";

$is_logged_in_result = $has_user_id && $has_logged_in;
echo "<p><strong>Combined Result:</strong> " . ($is_logged_in_result ? 'TRUE' : 'FALSE') . "</p>";

// Step 5: Test auth.php functions
echo "<h2>Step 5: Testing Auth.php Functions</h2>";
if (file_exists('auth.php')) {
    require_once 'auth.php';
    
    echo "<p><strong>isLoggedIn():</strong> ";
    try {
        $result = isLoggedIn();
        echo $result ? '<span style="color: green;">TRUE</span>' : '<span style="color: red;">FALSE</span>';
    } catch (Exception $e) {
        echo '<span style="color: red;">ERROR: ' . $e->getMessage() . '</span>';
    }
    echo "</p>";
    
    echo "<p><strong>getUserRole():</strong> ";
    try {
        $role_result = getUserRole();
        echo $role_result ? '<span style="color: blue;">' . htmlspecialchars($role_result) . '</span>' : '<span style="color: red;">NULL</span>';
    } catch (Exception $e) {
        echo '<span style="color: red;">ERROR: ' . $e->getMessage() . '</span>';
    }
    echo "</p>";
    
    echo "<p><strong>isManager():</strong> ";
    try {
        $manager_result = isManager();
        echo $manager_result ? '<span style="color: green;">TRUE</span>' : '<span style="color: red;">FALSE</span>';
    } catch (Exception $e) {
        echo '<span style="color: red;">ERROR: ' . $e->getMessage() . '</span>';
    }
    echo "</p>";
    
} else {
    echo "<p style='color: red;'>✗ auth.php file not found!</p>";
}

// Step 6: Check if we're in a real login session
echo "<h2>Step 6: Checking Real Login Session</h2>";
if (isset($_SESSION['user_id']) && isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    echo "<p style='color: green;'>✓ Real login session detected!</p>";
    echo "<p><strong>Real User ID:</strong> " . $_SESSION['user_id'] . "</p>";
    echo "<p><strong>Real Username:</strong> " . ($_SESSION['username'] ?? 'Not set') . "</p>";
    echo "<p><strong>Real Role:</strong> " . ($_SESSION['role'] ?? 'Not set') . "</p>";
} else {
    echo "<p style='color: orange;'>⚠ No real login session found</p>";
    echo "<p>This means you need to login first at <a href='login.php'>login.php</a></p>";
}

// Step 7: Show all session variables
echo "<h2>Step 7: All Current Session Variables</h2>";
if (empty($_SESSION)) {
    echo "<p style='color: red;'>✗ No session variables found!</p>";
} else {
    echo "<pre>" . print_r($_SESSION, true) . "</pre>";
}

echo "<hr>";
echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li>If Step 1-4 work but Step 5 fails, the issue is in auth.php</li>";
echo "<li>If Step 6 shows no real login session, you need to login first</li>";
echo "<li>If all steps fail, there's a server/session configuration issue</li>";
echo "</ol>";

echo "<div style='margin-top: 20px;'>";
echo "<a href='login.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>Go to Login</a>";
echo "<a href='debug_session.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>Debug Session</a>";
echo "<a href='simple_session_test.php' style='background: #ffc107; color: black; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Simple Session Test</a>";
echo "</div>";
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Step-by-Step Debug - Julia Center</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
        h1, h2, h3 { color: #1e3c72; }
        .success { color: green; }
        .error { color: red; }
        .warning { color: orange; }
        .info { color: blue; }
        hr { margin: 20px 0; border: 1px solid #ddd; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 5px; overflow-x: auto; }
        ol { margin: 10px 0; padding-left: 20px; }
        a { color: #1e3c72; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
</body>
</html>
