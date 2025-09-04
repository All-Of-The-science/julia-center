<?php
/**
 * Authentication functions for Julia Center
 * This file contains all authentication related functions
 */

// Start session if not already started and not properly initialized
if (session_status() === PHP_SESSION_NONE && !defined('SESSION_INITIALIZED')) {
    session_start();
}

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user's ID
 * @return int|null
 */
function getUserId() {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

/**
 * Get current user's username
 * @return string|null
 */
function getUsername() {
    return isset($_SESSION['username']) ? $_SESSION['username'] : null;
}

/**
 * Get current user's role
 * @return string|null
 */
function getUserRole() {
    return isset($_SESSION['role']) ? $_SESSION['role'] : null;
}

/**
 * Get current user's email
 * @return string|null
 */
function getUserEmail() {
    return isset($_SESSION['email']) ? $_SESSION['email'] : null;
}

/**
 * Get current user's grade ID (for students)
 * @return int|null
 */
function getUserGradeId() {
    return isset($_SESSION['grade_id']) ? (int)$_SESSION['grade_id'] : null;
}

/**
 * Check if user is a teacher
 * @return bool
 */
function isTeacher() {
    return getUserRole() === 'teacher';
}

/**
 * Check if user is a student
 * @return bool
 */
function isStudent() {
    return getUserRole() === 'student';
}

/**
 * Check if user is an admin
 * @return bool
 */
function isAdmin() {
    return getUserRole() === 'admin';
}

/**
 * Check if user has premium status
 * @return bool
 */
function isPremium() {
    // First check session
    if (isset($_SESSION['premium_status'])) {
        // Handle both old numeric format and new ENUM format
        if ($_SESSION['premium_status'] === 'active' || $_SESSION['premium_status'] == 1) {
            return true;
        }
        if ($_SESSION['premium_status'] === 'inactive' || $_SESSION['premium_status'] == 0) {
            return false;
        }
    }
    
    // If session value is unclear or missing, check database
    return refreshPremiumStatus();
}

/**
 * Set user session data after successful login
 * @param array $userData User data from database
 */
function setUserSession($userData) {
    $_SESSION['user_id'] = $userData['id'];
    $_SESSION['username'] = $userData['username'];
    $_SESSION['email'] = $userData['email'];
    $_SESSION['role'] = $userData['role'];
    $_SESSION['grade_id'] = $userData['grade_id'] ?? null;
    
    // Handle premium status - normalize to 'active' or 'inactive'
    $premium_status = $userData['premium_status'] ?? 'inactive';
    if ($premium_status == 1 || $premium_status === 'active') {
        $_SESSION['premium_status'] = 'active';
    } else {
        $_SESSION['premium_status'] = 'inactive';
    }
    
    $_SESSION['premium_expires_at'] = $userData['premium_expires_at'] ?? null;
    $_SESSION['login_time'] = time();
}

/**
 * Clear user session (logout)
 */
function clearUserSession() {
    // Unset all session variables
    $_SESSION = array();
    
    // Destroy the session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destroy the session
    session_destroy();
}

/**
 * Redirect to login if not authenticated
 * @param string $requiredRole Optional required role
 */
function requireAuth($requiredRole = null) {
    if (!isLoggedIn()) {
        // Determine the correct path to login.php based on current directory
        $current_dir = dirname($_SERVER['SCRIPT_FILENAME']);
        $site_root = dirname(__FILE__);
        
        // Calculate relative path from current location to site root
        $relative_path = '';
        if (basename($current_dir) === 'teacher' || basename($current_dir) === 'manager') {
            $relative_path = '../';
        }
        
        header('Location: ' . $relative_path . 'login.php');
        exit;
    }
    
    if ($requiredRole && getUserRole() !== $requiredRole) {
        // Determine the correct path to unauthorized.php based on current directory
        $current_dir = dirname($_SERVER['SCRIPT_FILENAME']);
        $relative_path = '';
        if (basename($current_dir) === 'teacher' || basename($current_dir) === 'manager') {
            $relative_path = '../';
        }
        
        header('Location: ' . $relative_path . 'unauthorized.php');
        exit;
    }
}

/**
 * Check if session has expired
 * @param int $timeout Session timeout in seconds (default 3600 = 1 hour)
 * @return bool
 */
function isSessionExpired($timeout = 3600) {
    if (!isset($_SESSION['login_time'])) {
        return true;
    }
    
    return (time() - $_SESSION['login_time']) > $timeout;
}

/**
 * Refresh session timestamp
 */
function refreshSession() {
    $_SESSION['login_time'] = time();
}

/**
 * Get safe display name for user
 * @return string
 */
function getDisplayName() {
    $username = getUsername();
    return $username ? htmlspecialchars($username) : 'Utilisateur';
}

/**
 * Refresh premium status from database and update session
 * @return bool Current premium status after refresh
 */
function refreshPremiumStatus() {
    if (!isLoggedIn()) {
        return false;
    }
    
    require_once __DIR__ . '/db_connect.php';
    $db = getDBConnection();
    
    if ($db === null) {
        // If database is unavailable, return current session status
        return isset($_SESSION['premium_status']) && $_SESSION['premium_status'] === 'active';
    }
    
    try {
        $stmt = $db->prepare("
            SELECT premium_status, premium_expires_at 
            FROM users 
            WHERE id = ?
        ");
        $stmt->execute([getUserId()]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            $premium_status = $user['premium_status'] ?? 'inactive';
            $expires_at = $user['premium_expires_at'];
            
            // Check if premium has expired
            if ($premium_status === 'active' && $expires_at) {
                $current_time = time();
                $expiry_time = strtotime($expires_at);
                
                if ($expiry_time <= $current_time) {
                    // Premium has expired, update database and session
                    $stmt = $db->prepare("
                        UPDATE users 
                        SET premium_status = 'inactive', premium_expires_at = NULL 
                        WHERE id = ?
                    ");
                    $stmt->execute([getUserId()]);
                    $premium_status = 'inactive';
                    $expires_at = null;
                }
            }
            
            // Update session with fresh data
            $_SESSION['premium_status'] = $premium_status;
            $_SESSION['premium_expires_at'] = $expires_at;
            
            return $premium_status === 'active';
        }
        
        return false;
        
    } catch (PDOException $e) {
        // On database error, return current session status
        if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
            error_log("Error refreshing premium status: " . $e->getMessage());
        }
        return isset($_SESSION['premium_status']) && $_SESSION['premium_status'] === 'active';
    }
}

/**
 * Check if user can access premium content
 * @param bool $premiumRequired Whether the content requires premium
 * @return bool
 */
function canAccessContent($premiumRequired = false) {
    if (!isLoggedIn()) {
        return false;
    }
    
    if (!$premiumRequired) {
        return true;
    }
    
    return isPremium() || isTeacher() || isAdmin();
}

/**
 * Generate CSRF token
 * @return string
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 * @param string $token Token to verify
 * @return bool
 */
function verifyCSRFToken($token) {
    if (!isset($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Alias for requireAuth() function for backward compatibility
 * @param string $requiredRole Optional required role
 */
function requireLogin($requiredRole = null) {
    requireAuth($requiredRole);
}

/**
 * Require student authentication
 */
function requireStudent() {
    requireAuth('student');
}

/**
 * Require teacher authentication
 */
function requireTeacher() {
    requireAuth('teacher');
}

/**
 * Require manager/admin authentication
 */
function requireManager() {
    requireAuth('manager');
}

/**
 * Require admin authentication (alias for requireManager)
 */
function requireAdmin() {
    requireAuth('manager');
}

/**
 * Get current user's grade ID (backward compatibility alias)
 * @return int|null
 */
function getUserGrade() {
    return getUserGradeId();
}

/**
 * Set temporary login session for testing
 * This function should only be used for development/testing
 * NOTE: Auto-login has been disabled to fix authentication issues
 */
function setTestSession($userId = 2, $username = 'teacher1', $role = 'teacher') {
    $_SESSION['user_id'] = $userId;
    $_SESSION['username'] = $username;
    $_SESSION['email'] = $username . '@example.com';
    $_SESSION['role'] = $role;
    $_SESSION['grade_id'] = null;
    $_SESSION['premium_status'] = 0;
    $_SESSION['login_time'] = time();
}

// Auto-login has been removed to fix authentication and UX issues
// Users must now properly log in through the login form

/**
 * Refresh user role from database and update session
 * This fixes issues where database role changes but session role is stale
 * @return bool True if role was refreshed, false on error
 */
function refreshUserRole() {
    if (!isLoggedIn()) {
        return false;
    }
    
    require_once __DIR__ . '/db_connect.php';
    $pdo = getDBConnection();
    
    if (!$pdo) {
        return false;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->execute([getUserId()]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && isset($user['role'])) {
            $_SESSION['role'] = $user['role'];
            return true;
        }
        
        return false;
        
    } catch (PDOException $e) {
        error_log("Error refreshing user role: " . $e->getMessage());
        return false;
    }
}

/**
 * Get current user's complete profile data
 * @return array|null User data or null if not logged in
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'id' => getUserId(),
        'username' => getUsername(),
        'email' => getUserEmail(),
        'role' => getUserRole(),
        'grade_id' => getUserGradeId(),
        'is_premium' => isPremium()
    ];
}

/**
 * Check if current user has permission for a specific action
 * @param string $action The action to check
 * @param mixed $resource Optional resource (e.g., subject_id, user_id)
 * @return bool
 */
function hasPermission($action, $resource = null) {
    if (!isLoggedIn()) {
        return false;
    }
    
    $role = getUserRole();
    $user_id = getUserId();
    
    switch ($action) {
        case 'view_subjects':
            return $role === 'student' || $role === 'teacher' || $role === 'manager';
            
        case 'view_live_sessions':
            return $role === 'student' || $role === 'teacher' || $role === 'manager';
            
        case 'manage_users':
            return $role === 'manager';
            
        case 'teach_classes':
            return $role === 'teacher' || $role === 'manager';
            
        case 'view_own_profile':
            return true; // All logged-in users can view their own profile
            
        case 'apply_as_teacher':
            return $role === 'student'; // Only students can apply to become teachers
            
        default:
            return false;
    }
}

/**
 * Redirect user based on their role and login state
 * @param bool $force_redirect Force redirect even if already on correct page
 */
function redirectToDashboard($force_redirect = false) {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
    
    $role = getUserRole();
    switch ($role) {
        case 'student':
            // Allow students to access certain pages without redirecting to dashboard
            $current_page = basename($_SERVER['PHP_SELF']);
            $allowed_pages = [
                'student_dashboard.php',
                'subjects.php',
                'exercises.php',
                'take-quiz.php',
                'lesson.php',
                'lessons.php',
                'module-lessons.php',
                'live-sessions.php',
                'settings.php',
                'profile.php',
                'payment-request.php',
                'submit-exercise.php',
                'file-viewer.php',
                'exercise-chat-fixed.php'
            ];
            
            if ($force_redirect || (!in_array($current_page, $allowed_pages) && $current_page !== 'student_dashboard.php')) {
                header('Location: student_dashboard.php');
                exit();
            }
            break;
            
        case 'teacher':
            if ($force_redirect || !str_contains($_SERVER['REQUEST_URI'], '/teacher/')) {
                header('Location: teacher/index.php');
                exit();
            }
            break;
            
        case 'manager':
            if ($force_redirect || !str_contains($_SERVER['REQUEST_URI'], '/manager/')) {
                header('Location: manager/index.php');
                exit();
            }
            break;
    }
}

/**
 * Redirect to 403 error page for access denied
 * Phase 14C: Error Pages Integration
 */
function accessDenied() {
    // Determine the correct path to 403.php based on current directory
    $current_dir = dirname($_SERVER['SCRIPT_FILENAME']);
    $project_root = dirname(__FILE__); // auth.php is in project root
    
    // Calculate relative path from current script to project root
    $relative_path = '';
    if (basename($current_dir) === 'manager' || basename($current_dir) === 'teacher') {
        $relative_path = '../';
    }
    
    header('Location: ' . $relative_path . '403.php');
    exit();
}

/**
 * Check role-based access and redirect to 403 if denied
 * @param array $allowed_roles Array of allowed roles
 * @param bool $redirect_on_deny Whether to redirect to 403 or just return false
 * @return bool True if access allowed, false if denied (when $redirect_on_deny is false)
 */
function checkRoleAccess($allowed_roles = [], $redirect_on_deny = true) {
    if (!isLoggedIn()) {
        if ($redirect_on_deny) {
            header('Location: login.php');
            exit();
        }
        return false;
    }
    
    $user_role = getUserRole();
    
    // If no specific roles required, any logged-in user can access
    if (empty($allowed_roles)) {
        return true;
    }
    
    // Check if user's role is in allowed roles
    if (in_array($user_role, $allowed_roles)) {
        return true;
    }
    
    // Access denied
    if ($redirect_on_deny) {
        accessDenied();
    }
    
    return false;
}

/**
 * Require specific role access or redirect to error page
 * @param array|string $allowed_roles Single role or array of allowed roles
 */
function requireRoleAccess($allowed_roles) {
    if (!is_array($allowed_roles)) {
        $allowed_roles = [$allowed_roles];
    }
    
    checkRoleAccess($allowed_roles, true);
}
?>