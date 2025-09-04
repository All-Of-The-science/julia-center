<?php
/**
 * Logout Script
 * This file handles user logout by destroying the session
 * Phase 1F: Logout Functionality
 */

// Include session initialization for proper session handling
require_once 'session_init.php';

// Include authentication functions
require_once 'auth.php';

// Store whether user was logged in before destroying session (for confirmation message)
$was_logged_in = isLoggedIn();

// Only proceed with logout if user was actually logged in
if ($was_logged_in) {
    // Use the proper session clearing function from auth.php
    clearUserSession();
    
    // Redirect to homepage with logout success parameter
    header('Location: index.php?logout=success');
    exit();
} else {
    // User wasn't logged in, just redirect without message
    header('Location: index.php');
    exit();
}
?>