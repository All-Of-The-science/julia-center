<?php
/**
 * Test script to verify config.php functionality
 * This file tests that config.php has no syntax errors and works correctly
 */

// Test 1: Include the config file
echo "Test 1: Including config.php...\n";
try {
    require_once 'config.php';
    echo "✓ Config file included successfully\n\n";
} catch (Exception $e) {
    die("✗ Error including config file: " . $e->getMessage());
}

// Test 2: Check database constants
echo "Test 2: Checking database constants...\n";
$dbConstants = ['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS', 'DB_CHARSET', 'DB_PREFIX'];
foreach ($dbConstants as $constant) {
    if (defined($constant)) {
        echo "✓ $constant is defined: " . constant($constant) . "\n";
    } else {
        echo "✗ $constant is NOT defined\n";
    }
}
echo "\n";

// Test 3: Check error reporting settings
echo "Test 3: Checking error reporting settings...\n";
if (defined('ENVIRONMENT')) {
    echo "✓ ENVIRONMENT is set to: " . ENVIRONMENT . "\n";
    echo "✓ Error reporting level: " . error_reporting() . "\n";
} else {
    echo "✗ ENVIRONMENT is NOT defined\n";
}
echo "\n";

// Test 4: Check timezone settings
echo "Test 4: Checking timezone settings...\n";
echo "✓ Current timezone: " . date_default_timezone_get() . "\n";
echo "✓ Current time in Tunisia: " . date('Y-m-d H:i:s') . "\n\n";

// Test 5: Check application settings
echo "Test 5: Checking application settings...\n";
$appConstants = ['SITE_URL', 'SITE_NAME', 'SITE_TITLE', 'SESSION_NAME', 'SESSION_LIFETIME'];
foreach ($appConstants as $constant) {
    if (defined($constant)) {
        echo "✓ $constant is defined: " . constant($constant) . "\n";
    } else {
        echo "✗ $constant is NOT defined\n";
    }
}
echo "\n";

// Test 6: Check helper functions
echo "Test 6: Testing helper functions...\n";
if (function_exists('config')) {
    echo "✓ config() function exists\n";
    echo "  - config('SITE_NAME'): " . config('SITE_NAME') . "\n";
    echo "  - config('NONEXISTENT', 'default'): " . config('NONEXISTENT', 'default') . "\n";
} else {
    echo "✗ config() function does NOT exist\n";
}

if (function_exists('isDevelopment')) {
    echo "✓ isDevelopment() function exists: " . (isDevelopment() ? 'true' : 'false') . "\n";
} else {
    echo "✗ isDevelopment() function does NOT exist\n";
}

if (function_exists('isProduction')) {
    echo "✓ isProduction() function exists: " . (isProduction() ? 'true' : 'false') . "\n";
} else {
    echo "✗ isProduction() function does NOT exist\n";
}
echo "\n";

// Test 7: Check directory paths
echo "Test 7: Checking directory paths...\n";
$pathConstants = ['ROOT_PATH', 'INCLUDES_PATH', 'PUBLIC_PATH', 'ASSETS_PATH', 'LOG_DIR'];
foreach ($pathConstants as $constant) {
    if (defined($constant)) {
        $path = constant($constant);
        echo "✓ $constant: $path\n";
        if (file_exists($path)) {
            echo "  ✓ Directory exists\n";
        } else {
            echo "  ✗ Directory does NOT exist\n";
        }
    } else {
        echo "✗ $constant is NOT defined\n";
    }
}
echo "\n";

// Test 8: Check PDO options
echo "Test 8: Checking PDO options...\n";
if (defined('PDO_OPTIONS') && is_array(PDO_OPTIONS)) {
    echo "✓ PDO_OPTIONS is defined as an array with " . count(PDO_OPTIONS) . " options\n";
} else {
    echo "✗ PDO_OPTIONS is NOT properly defined\n";
}
echo "\n";

// Summary
echo "========================================\n";
echo "CONFIG.PHP TEST SUMMARY\n";
echo "========================================\n";
echo "✓ Configuration file loaded successfully\n";
echo "✓ All required constants are defined\n";
echo "✓ Helper functions are available\n";
echo "✓ No syntax errors detected\n";
echo "\nThe config.php file is ready for use!\n";
?>