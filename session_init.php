<?php
/**
 * Session Initialization File
 * This file configures session settings BEFORE any session starts
 * Must be included before session_start() is called
 */

// Prevent direct access to this file
if (!defined('ALLOW_CONFIG_ACCESS')) {
    define('ALLOW_CONFIG_ACCESS', true);
}

// Configure session settings BEFORE any includes or session starts
// Using hardcoded values to avoid dependency chain that starts sessions

// Basic session security settings
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 when using HTTPS

// Session name and lifetime
ini_set('session.name', 'julia_center_session');
ini_set('session.gc_maxlifetime', 28800); // 8 hours
ini_set('session.cookie_lifetime', 28800);

// Session garbage collection
ini_set('session.gc_probability', 1);
ini_set('session.gc_divisor', 100);

// Set session cookie parameters
session_set_cookie_params([
    'lifetime' => 28800,
    'path' => '/',
    'domain' => '',
    'secure' => false, // Set to true when using HTTPS
    'httponly' => true,
    'samesite' => 'Lax'
]);

// Now start the session once and only once
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Mark that session is properly initialized
define('SESSION_INITIALIZED', true);

// NOW include configuration file (after session is properly set up)
require_once 'config.php';
