<?php
/**
 * Premium Status Toggle Handler
 * Phase 5D: Premium Status Toggle
 * AJAX endpoint for updating user premium status
 */

// CRITICAL FIX: Include session initialization FIRST (like student_dashboard.php does)
require_once '../session_init.php';

// Include authentication helpers
require_once '../auth.php';

// Require manager authentication
requireManager();

// Include database connection
require_once '../db_connect.php';

// Set JSON response header
header('Content-Type: application/json');

// Initialize response
$response = [
    'success' => false,
    'message' => '',
    'data' => null
];

try {
    // Check if request is POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Méthode de requête non autorisée.');
    }
    
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Données JSON invalides.');
    }
    
    // Validate required fields
    if (!isset($input['user_id']) || !isset($input['action'])) {
        throw new Exception('Paramètres requis manquants.');
    }
    
    $user_id = intval($input['user_id']);
    $action = trim($input['action']);
    $expiry_date = isset($input['expiry_date']) ? trim($input['expiry_date']) : null;
    
    if ($user_id <= 0) {
        throw new Exception('ID utilisateur invalide.');
    }
    
    if (!in_array($action, ['activate', 'deactivate', 'extend'])) {
        throw new Exception('Action invalide.');
    }
    
    // Validate expiry date for activate and extend actions
    if (in_array($action, ['activate', 'extend']) && !empty($expiry_date)) {
        $expiry_timestamp = strtotime($expiry_date);
        if ($expiry_timestamp === false || $expiry_timestamp <= time()) {
            throw new Exception('Date d\'expiration invalide. La date doit être dans le futur.');
        }
    }
    
    // Get database connection
    $pdo = getDBConnection();
    if (!$pdo) {
        throw new Exception('Impossible de se connecter à la base de données.');
    }
    
    // Get current user data
    $stmt = $pdo->prepare("SELECT id, username, email, role, premium_status, premium_expires_at FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        throw new Exception('Utilisateur non trouvé.');
    }
    
    // Prevent managers from modifying other managers (security measure)
    if ($user['role'] === 'manager' && $user_id !== getUserId()) {
        throw new Exception('Vous ne pouvez pas modifier le statut premium d\'un autre manager.');
    }
    
    // Get manager info for logging
    $manager_id = getUserId();
    $manager_name = getUsername();
    
    // Get default premium duration from settings (fallback to 30 days)
    $default_duration = 30;
    try {
        $settings_stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'default_premium_duration'");
        $settings_stmt->execute();
        $duration_setting = $settings_stmt->fetch(PDO::FETCH_ASSOC);
        if ($duration_setting) {
            $default_duration = intval($duration_setting['setting_value']);
        }
    } catch (Exception $e) {
        // Use default if settings table doesn't exist or has issues
    }
    
    // Calculate new premium status and expiry date based on action
    $new_premium_status = 'inactive';
    $new_expires_at = null;
    $action_message = '';
    
    switch ($action) {
        case 'activate':
            $new_premium_status = 'active';
            if (!empty($expiry_date)) {
                // Use custom expiry date
                $new_expires_at = date('Y-m-d H:i:s', strtotime($expiry_date . ' 23:59:59'));
                $action_message = "Premium activé jusqu'au " . date('d/m/Y', strtotime($expiry_date));
            } else {
                // Use default expiry date: 30/06/2026
                $new_expires_at = '2026-06-30 23:59:59';
                $action_message = "Premium activé jusqu'au 30/06/2026";
            }
            break;
            
        case 'deactivate':
            $new_premium_status = 'inactive';
            $new_expires_at = null;
            $action_message = "Premium désactivé";
            break;
            
        case 'extend':
            $new_premium_status = 'active';
            if (!empty($expiry_date)) {
                // Use custom expiry date
                $new_expires_at = date('Y-m-d H:i:s', strtotime($expiry_date . ' 23:59:59'));
                $action_message = "Premium prolongé jusqu'au " . date('d/m/Y', strtotime($expiry_date));
            } else {
                // Use default expiry date: 30/06/2026
                $new_expires_at = '2026-06-30 23:59:59';
                $action_message = "Premium prolongé jusqu'au 30/06/2026";
            }
            break;
    }
    
    // Update user premium status
    $update_stmt = $pdo->prepare("
        UPDATE users 
        SET premium_status = ?, 
            premium_expires_at = ?, 
            updated_at = NOW() 
        WHERE id = ?
    ");
    
    $update_result = $update_stmt->execute([$new_premium_status, $new_expires_at, $user_id]);
    
    if (!$update_result) {
        throw new Exception('Échec de la mise à jour de la base de données.');
    }
    
    // Get updated user data
    $stmt->execute([$user_id]);
    $updated_user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Prepare response data
    $premium_info = [
        'status' => $updated_user['premium_status'],
        'expires_at' => $updated_user['premium_expires_at'],
        'is_expired' => false,
        'formatted_expiry' => null,
        'status_text' => 'Gratuit',
        'status_class' => 'bg-light text-dark',
        'status_icon' => 'fas fa-user'
    ];
    
    if ($updated_user['premium_status'] === 'active') {
        $is_expired = !empty($updated_user['premium_expires_at']) && strtotime($updated_user['premium_expires_at']) <= time();
        
        $premium_info['is_expired'] = $is_expired;
        
        if ($is_expired) {
            $premium_info['status_text'] = 'Expiré';
            $premium_info['status_class'] = 'bg-danger';
            $premium_info['status_icon'] = 'fas fa-times';
            $premium_info['formatted_expiry'] = 'Expiré le ' . date('d/m/Y', strtotime($updated_user['premium_expires_at']));
        } else {
            $premium_info['status_text'] = 'Premium';
            $premium_info['status_class'] = 'bg-success';
            $premium_info['status_icon'] = 'fas fa-crown';
            
            if (!empty($updated_user['premium_expires_at'])) {
                $premium_info['formatted_expiry'] = 'Expire le ' . date('d/m/Y', strtotime($updated_user['premium_expires_at']));
            } else {
                $premium_info['formatted_expiry'] = 'Permanent';
            }
        }
    }
    
    // Success response
    $response = [
        'success' => true,
        'message' => $action_message . ' pour ' . htmlspecialchars($user['username']),
        'data' => [
            'user_id' => $user_id,
            'username' => $user['username'],
            'premium_info' => $premium_info,
            'action_performed' => $action,
            'manager' => $manager_name,
            'timestamp' => date('Y-m-d H:i:s')
        ]
    ];
    
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => $e->getMessage(),
        'data' => null
    ];
    
    // Log error in development mode
    if (function_exists('isDevelopment') && isDevelopment()) {
        error_log('Premium Toggle Error: ' . $e->getMessage());
    }
} catch (PDOException $e) {
    $response = [
        'success' => false,
        'message' => 'Erreur de base de données.',
        'data' => null
    ];
    
    // Log database error in development mode
    if (function_exists('isDevelopment') && isDevelopment()) {
        error_log('Premium Toggle DB Error: ' . $e->getMessage());
    }
}

// Output JSON response
echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit();
?>
