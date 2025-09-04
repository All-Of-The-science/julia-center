<?php
/**
 * Premium Status Check System - Phase 12D
 * Automatic premium expiration handling and status verification
 */

// Prevent multiple inclusions
if (defined('PREMIUM_CHECK_LOADED')) {
    return;
}
define('PREMIUM_CHECK_LOADED', true);

// Include required dependencies
require_once __DIR__ . '/../db_connect.php';

// Include auth functions if available (for getUserId function)
if (file_exists(__DIR__ . '/../auth.php')) {
    require_once __DIR__ . '/../auth.php';
}

/**
 * Check and update expired premium users automatically
 * This function should be called on every page load or via cron job
 */
function checkAndUpdateExpiredPremium() {
    // Check if required function exists
    if (!function_exists('getDBConnection')) {
        if (function_exists('isDevelopment') && isDevelopment()) {
            error_log("Premium check error: getDBConnection function not available");
        }
        return false;
    }
    
    $db = getDBConnection();
    
    if ($db === null) {
        return false;
    }
    
    try {
        // Find users whose premium has expired
        $stmt = $db->prepare("
            SELECT id, username, email 
            FROM users 
            WHERE premium_status = 'active' 
            AND premium_expires_at IS NOT NULL 
            AND premium_expires_at <= NOW()
        ");
        $stmt->execute();
        $expired_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (!empty($expired_users)) {
            // Update expired users to inactive status
            $stmt = $db->prepare("
                UPDATE users 
                SET premium_status = 'inactive', premium_expires_at = NULL 
                WHERE premium_status = 'active' 
                AND premium_expires_at IS NOT NULL 
                AND premium_expires_at <= NOW()
            ");
            $stmt->execute();
            $affected_rows = $stmt->rowCount();
            
            // Create notifications for expired users
            foreach ($expired_users as $user) {
                $stmt = $db->prepare("
                    INSERT INTO notifications (user_id, title, message, type, created_at) 
                    VALUES (?, ?, ?, ?, NOW())
                ");
                $stmt->execute([
                    $user['id'],
                    'Abonnement Premium Expiré ⚠️',
                    'Votre abonnement premium a expiré. Renouvelez votre abonnement pour continuer à accéder aux contenus premium.',
                    'warning'
                ]);
            }
            
            // Log the expiration event
            if (isDevelopment()) {
                error_log("Premium expiration check: {$affected_rows} users expired");
            }
            
            return $affected_rows;
        }
        
        return 0;
        
    } catch (PDOException $e) {
        if (isDevelopment()) {
            error_log("Error in premium expiration check: " . $e->getMessage());
        }
        return false;
    }
}

/**
 * Get user's premium status with expiration info
 */
function getPremiumStatus($user_id = null) {
    if ($user_id === null && function_exists('getUserId')) {
        $user_id = getUserId();
    }
    
    // Check if required function exists
    if (!function_exists('getDBConnection')) {
        return [
            'is_premium' => false,
            'status' => 'inactive',
            'expires_at' => null,
            'days_remaining' => 0,
            'is_expired' => false
        ];
    }
    
    $db = getDBConnection();
    
    if ($db === null) {
        return [
            'is_premium' => false,
            'status' => 'inactive',
            'expires_at' => null,
            'days_remaining' => 0,
            'is_expired' => false
        ];
    }
    
    try {
        $stmt = $db->prepare("
            SELECT premium_status, premium_expires_at 
            FROM users 
            WHERE id = ?
        ");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            return [
                'is_premium' => false,
                'status' => 'inactive',
                'expires_at' => null,
                'days_remaining' => 0,
                'is_expired' => false
            ];
        }
        
        $is_premium = $user['premium_status'] === 'active';
        $expires_at = $user['premium_expires_at'];
        $days_remaining = 0;
        $is_expired = false;
        
        if ($expires_at) {
            $expiry_timestamp = strtotime($expires_at);
            $current_timestamp = time();
            $seconds_remaining = $expiry_timestamp - $current_timestamp;
            $days_remaining = max(0, ceil($seconds_remaining / (24 * 60 * 60)));
            $is_expired = $seconds_remaining <= 0;
            
            // If expired but status is still active, update it
            if ($is_expired && $is_premium) {
                $stmt = $db->prepare("
                    UPDATE users 
                    SET premium_status = 'inactive', premium_expires_at = NULL 
                    WHERE id = ?
                ");
                $stmt->execute([$user_id]);
                $is_premium = false;
            }
        }
        
        return [
            'is_premium' => $is_premium,
            'status' => $user['premium_status'],
            'expires_at' => $expires_at,
            'days_remaining' => $days_remaining,
            'is_expired' => $is_expired
        ];
        
    } catch (PDOException $e) {
        if (isDevelopment()) {
            error_log("Error getting premium status: " . $e->getMessage());
        }
        
        return [
            'is_premium' => false,
            'status' => 'inactive',
            'expires_at' => null,
            'days_remaining' => 0,
            'is_expired' => false
        ];
    }
}

/**
 * Check if user has premium access to specific content
 */
function hasPremiumAccess($content_type = 'general', $user_id = null) {
    $premium_status = getPremiumStatus($user_id);
    
    // Always allow access to free content
    if ($content_type === 'free') {
        return true;
    }
    
    // Premium content requires active premium status
    if ($content_type === 'premium') {
        return $premium_status['is_premium'];
    }
    
    // For mixed content, allow access to premium users or if marked as free
    return $premium_status['is_premium'];
}

/**
 * Get payment history for a user
 */
function getPaymentHistory($user_id = null, $limit = 10) {
    if ($user_id === null && function_exists('getUserId')) {
        $user_id = getUserId();
    }
    
    if (!function_exists('getDBConnection')) {
        return [];
    }
    
    $db = getDBConnection();
    
    if ($db === null) {
        return [];
    }
    
    try {
        $stmt = $db->prepare("
            SELECT 
                pr.*,
                processor.username as processed_by_name
            FROM payment_requests pr
            LEFT JOIN users processor ON pr.processed_by = processor.id
            WHERE pr.user_id = ?
            ORDER BY pr.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$user_id, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        if (isDevelopment()) {
            error_log("Error getting payment history: " . $e->getMessage());
        }
        return [];
    }
}

/**
 * Check if user has a pending payment request
 */
function hasPendingPaymentRequest($user_id = null) {
    if ($user_id === null && function_exists('getUserId')) {
        $user_id = getUserId();
    }
    
    if (!function_exists('getDBConnection')) {
        return false;
    }
    
    $db = getDBConnection();
    
    if ($db === null) {
        return false;
    }
    
    try {
        $stmt = $db->prepare("
            SELECT COUNT(*) 
            FROM payment_requests 
            WHERE user_id = ? AND status = 'pending'
        ");
        $stmt->execute([$user_id]);
        return $stmt->fetchColumn() > 0;
        
    } catch (PDOException $e) {
        if (isDevelopment()) {
            error_log("Error checking pending payment request: " . $e->getMessage());
        }
        return false;
    }
}

/**
 * Get premium statistics for admin dashboard
 */
function getPremiumStatistics() {
    if (!function_exists('getDBConnection')) {
        return [
            'total_premium' => 0,
            'active_premium' => 0,
            'expired_premium' => 0,
            'pending_payments' => 0,
            'total_revenue' => 0,
            'monthly_revenue' => 0
        ];
    }
    
    $db = getDBConnection();
    
    if ($db === null) {
        return [
            'total_premium' => 0,
            'active_premium' => 0,
            'expired_premium' => 0,
            'pending_payments' => 0,
            'total_revenue' => 0,
            'monthly_revenue' => 0
        ];
    }
    
    try {
        // Get user counts
        $stmt = $db->query("
            SELECT 
                COUNT(*) as total_users,
                SUM(CASE WHEN premium_status = 'active' THEN 1 ELSE 0 END) as active_premium,
                SUM(CASE WHEN premium_status = 'inactive' AND premium_expires_at IS NOT NULL THEN 1 ELSE 0 END) as expired_premium
            FROM users
        ");
        $user_stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get payment statistics
        $stmt = $db->query("
            SELECT 
                COUNT(*) as total_payments,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_payments,
                SUM(CASE WHEN status = 'approved' THEN amount ELSE 0 END) as total_revenue,
                SUM(CASE WHEN status = 'approved' AND MONTH(processed_at) = MONTH(NOW()) AND YEAR(processed_at) = YEAR(NOW()) THEN amount ELSE 0 END) as monthly_revenue
            FROM payment_requests
        ");
        $payment_stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return [
            'total_premium' => (int)$user_stats['active_premium'] + (int)$user_stats['expired_premium'],
            'active_premium' => (int)$user_stats['active_premium'],
            'expired_premium' => (int)$user_stats['expired_premium'],
            'pending_payments' => (int)$payment_stats['pending_payments'],
            'total_revenue' => (float)$payment_stats['total_revenue'],
            'monthly_revenue' => (float)$payment_stats['monthly_revenue']
        ];
        
    } catch (PDOException $e) {
        if (isDevelopment()) {
            error_log("Error getting premium statistics: " . $e->getMessage());
        }
        return [
            'total_premium' => 0,
            'active_premium' => 0,
            'expired_premium' => 0,
            'pending_payments' => 0,
            'total_revenue' => 0,
            'monthly_revenue' => 0
        ];
    }
}

/**
 * Format premium expiration date for display
 */
function formatPremiumExpiration($expires_at) {
    if (!$expires_at) {
        return 'Aucune expiration';
    }
    
    $expiry_timestamp = strtotime($expires_at);
    $current_timestamp = time();
    $seconds_remaining = $expiry_timestamp - $current_timestamp;
    
    if ($seconds_remaining <= 0) {
        return '<span class="text-danger">Expiré</span>';
    }
    
    $days_remaining = ceil($seconds_remaining / (24 * 60 * 60));
    
    if ($days_remaining <= 3) {
        return '<span class="text-warning">Expire dans ' . $days_remaining . ' jour' . ($days_remaining > 1 ? 's' : '') . '</span>';
    } else {
        return '<span class="text-success">Expire le ' . date('d/m/Y', $expiry_timestamp) . '</span>';
    }
}

/**
 * Send premium expiration warnings (to be called via cron job)
 */
function sendPremiumExpirationWarnings() {
    if (!function_exists('getDBConnection')) {
        return false;
    }
    
    $db = getDBConnection();
    
    if ($db === null) {
        return false;
    }
    
    try {
        // Find users whose premium expires in 3 days
        $stmt = $db->prepare("
            SELECT id, username, email, premium_expires_at
            FROM users 
            WHERE premium_status = 'active' 
            AND premium_expires_at IS NOT NULL 
            AND premium_expires_at BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 3 DAY)
            AND id NOT IN (
                SELECT user_id FROM notifications 
                WHERE title LIKE '%expiration%' 
                AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)
            )
        ");
        $stmt->execute();
        $warning_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($warning_users as $user) {
            $days_remaining = ceil((strtotime($user['premium_expires_at']) - time()) / (24 * 60 * 60));
            
            $stmt = $db->prepare("
                INSERT INTO notifications (user_id, title, message, type, created_at) 
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $user['id'],
                'Abonnement Premium - Expiration prochaine ⚠️',
                "Votre abonnement premium expire dans {$days_remaining} jour" . ($days_remaining > 1 ? 's' : '') . ". Renouvelez dès maintenant pour ne pas perdre l'accès aux contenus premium.",
                'warning'
            ]);
        }
        
        return count($warning_users);
        
    } catch (PDOException $e) {
        if (isDevelopment()) {
            error_log("Error sending premium expiration warnings: " . $e->getMessage());
        }
        return false;
    }
}

// Auto-run premium expiration check on include (but not too frequently)
// Only run if all dependencies are available
if (function_exists('getDBConnection') && function_exists('isDevelopment')) {
    $last_check_file = sys_get_temp_dir() . '/julia_premium_check.txt';
    $current_time = time();
    $should_check = true;

    if (file_exists($last_check_file)) {
        $last_check = (int)file_get_contents($last_check_file);
        // Only check every 10 minutes to avoid database overload
        $should_check = ($current_time - $last_check) > 600; // 10 minutes
    }

    if ($should_check) {
        checkAndUpdateExpiredPremium();
        file_put_contents($last_check_file, $current_time);
    }
}
?>