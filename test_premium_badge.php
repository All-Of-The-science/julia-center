<?php
// Test helper to simulate premium/free states and render the student dashboard
// Usage:
//  - /test_premium_badge.php?state=free
//  - /test_premium_badge.php?state=premium
//  - /test_premium_badge.php?state=expired

require_once __DIR__ . '/session_init.php';
session_start();

// Base identity for a logged-in student
$_SESSION['logged_in'] = true;
$_SESSION['user_id'] = 99999;
$_SESSION['role'] = 'student';
$_SESSION['username'] = 'Étudiant Test';
$_SESSION['email'] = 'test@example.com';

$state = isset($_GET['state']) ? strtolower(trim($_GET['state'])) : 'free';

switch ($state) {
    case 'premium':
        $_SESSION['premium_status'] = 1;
        // Valid future expiry
        $_SESSION['premium_expires_at'] = date('Y-m-d', strtotime('+30 days'));
        break;
    case 'expired':
        $_SESSION['premium_status'] = 1;
        // Past expiry to simulate expiration
        $_SESSION['premium_expires_at'] = date('Y-m-d', strtotime('-2 days'));
        break;
    case 'free':
    default:
        // Either not set or set to 0 -> free
        $_SESSION['premium_status'] = 0;
        unset($_SESSION['premium_expires_at']);
        break;
}

// Render the dashboard with this simulated session
require_once __DIR__ . '/student_dashboard.php';
?>



