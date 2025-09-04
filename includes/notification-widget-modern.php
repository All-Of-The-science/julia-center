<?php
/**
 * Modern Notification Widget - Clean Facebook-style Design
 * Replaces the complex notification system with a simple, efficient solution
 */

// Ensure user is logged in
if (!function_exists('isLoggedIn') || !isLoggedIn()) {
    return;
}

// Get initial data
$unread_count = 0;
if (function_exists('getUnreadNotificationCount') && function_exists('getUserId')) {
    $user_id = getUserId();
    if ($user_id) {
        $unread_count = getUnreadNotificationCount($user_id);
    }
}
?>

<!-- Include CSS and JS -->
<link rel="stylesheet" href="<?php echo $root_path ?? ''; ?>assets/css/notifications.css">

<!-- Modern Notification Widget -->
<div class="notification-container">
    <!-- Bell Button -->
    <button 
        class="notification-bell" 
        id="notificationBell"
        type="button"
        aria-label="Notifications<?php echo $unread_count > 0 ? " - {$unread_count} non lues" : ''; ?>"
        aria-expanded="false"
        aria-haspopup="true"
    >
        <i class="fas fa-bell" aria-hidden="true"></i>
        <?php if ($unread_count > 0): ?>
            <span class="notification-badge" id="notificationBadge">
                <?php echo $unread_count > 99 ? '99+' : $unread_count; ?>
            </span>
        <?php endif; ?>
    </button>

    <!-- Dropdown -->
    <div class="notification-dropdown" id="notificationDropdown" role="menu">
        <!-- Header -->
        <div class="notification-header">
            <h3>Notifications</h3>
            <button 
                class="mark-all-read-btn" 
                id="markAllReadBtn"
                type="button"
                aria-label="Marquer toutes comme lues"
                style="display: <?php echo $unread_count > 0 ? 'block' : 'none'; ?>;"
            >
                <i class="fas fa-check-double"></i>
            </button>
        </div>

        <!-- Loading State -->
        <div class="notification-loading" id="notificationLoading">
            <div class="loading-spinner"></div>
            <span>Chargement...</span>
        </div>

        <!-- List -->
        <div class="notification-list" id="notificationList" role="list">
            <!-- Dynamic content -->
        </div>

        <!-- Empty State -->
        <div class="notification-empty" id="notificationEmpty" style="display: none;">
            <i class="fas fa-bell-slash"></i>
            <p>Aucune notification</p>
        </div>

        <!-- Error State -->
        <div class="notification-error" id="notificationError" style="display: none;">
            <i class="fas fa-exclamation-triangle"></i>
            <p>Erreur de chargement</p>
            <button class="retry-btn" id="retryBtn">
                <i class="fas fa-redo"></i> Réessayer
            </button>
        </div>

        <!-- Footer -->
        <div class="notification-footer">
            <a href="<?php echo $root_path ?? ''; ?>notifications-page.php" class="view-all-link">
                Voir toutes les notifications
            </a>
        </div>
    </div>
</div>

<!-- Load JavaScript -->
<script src="<?php echo $root_path ?? ''; ?>assets/js/notifications.js"></script>