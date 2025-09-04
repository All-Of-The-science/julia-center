<?php
/**
 * Notification Widget - Dropdown component for all users
 * Enhanced with real-time features and manager-specific notifications
 */

// Get notification data
$unread_count = getUnreadNotificationsCount();
$recent_notifications = getNotifications(null, 10, false);
$user_role = getUserRole();

// Manager-specific data
$pending_payments_count = 0;
$payment_notifications_count = 0;

if (in_array($user_role, ['manager', 'admin'])) {
    $pending_payments_count = getPendingPaymentsCount();
    $payment_notifications_count = getPaymentNotificationsCount();
}

$total_badge_count = $unread_count;
?>

<!-- Notifications Dropdown -->
<div class="dropdown">
    <button class="btn btn-link position-relative p-2 notification-icon-btn" type="button" id="notificationDropdown" data-bs-toggle="dropdown" aria-expanded="false" title="Notifications">
        <i class="fas fa-bell notification-bell-icon"></i>
        <?php if ($total_badge_count > 0): ?>
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notification-badge" id="notificationBadge">
            <?php echo $total_badge_count > 99 ? '99+' : $total_badge_count; ?>
            <span class="visually-hidden">notifications non lues</span>
        </span>
        <?php endif; ?>
    </button>
    
    <div class="dropdown-menu dropdown-menu-end notification-dropdown" aria-labelledby="notificationDropdown">
        <div class="dropdown-header d-flex justify-content-between align-items-center">
            <h6 class="mb-0">Notifications</h6>
            <?php if ($unread_count > 0): ?>
            <button class="btn btn-sm btn-link p-0 text-danger" onclick="markAllAsRead()" title="Supprimer toutes les notifications">
                <i class="fas fa-trash-alt"></i>
            </button>
            <?php endif; ?>
        </div>
        
        <?php if (in_array($user_role, ['manager', 'admin'])): ?>
        <!-- Manager Quick Actions -->
        <div class="dropdown-item-text bg-light border-bottom">
            <div class="row g-2 text-center">
                <div class="col-6">
                    <a href="manager/payment-requests.php?status=pending" class="btn btn-sm btn-outline-warning w-100 position-relative">
                        <i class="fas fa-clock me-1"></i>
                        Paiements
                        <?php if ($pending_payments_count > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark">
                            <?php echo $pending_payments_count; ?>
                        </span>
                        <?php endif; ?>
                    </a>
                </div>
                <div class="col-6">
                    <a href="manager/payment-requests.php" class="btn btn-sm btn-outline-primary w-100">
                        <i class="fas fa-credit-card me-1"></i>
                        Tous
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="notification-list" style="max-height: 400px; overflow-y: auto; overflow-x: hidden;">
            <?php if (empty($recent_notifications)): ?>
            <div class="dropdown-item-text text-center py-4 text-muted">
                <i class="fas fa-bell-slash fa-2x mb-2 d-block"></i>
                <small>Aucune notification</small>
            </div>
            <?php else: ?>
                <?php foreach ($recent_notifications as $notification): ?>
                <div class="dropdown-item notification-item <?php echo $notification['is_read'] ? '' : 'unread'; ?>" 
                     data-notification-id="<?php echo $notification['id']; ?>"
                     onclick="handleNotificationClick(<?php echo $notification['id']; ?>, '<?php echo $notification['type']; ?>', <?php echo $notification['related_id'] ?: 'null'; ?>)"
                     style="cursor: pointer; position: relative;"
                     title="Cliquez pour voir les détails">
                    
                    <div class="d-flex">
                        <div class="flex-shrink-0 me-2">
                            <i class="<?php echo getNotificationIcon($notification['type']); ?>"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="notification-title <?php echo getNotificationColorClass($notification['type'], $notification['is_read']); ?>">
                                <?php echo htmlspecialchars($notification['title']); ?>
                            </div>
                            <div class="notification-message text-muted small">
                                <?php echo htmlspecialchars(substr($notification['message'], 0, 80)) . (strlen($notification['message']) > 80 ? '...' : ''); ?>
                            </div>
                            <div class="notification-time text-muted small">
                                <?php echo timeAgo($notification['created_at']); ?>
                            </div>
                        </div>
                        <?php if (!$notification['is_read']): ?>
                        <div class="flex-shrink-0">
                            <span class="badge bg-primary rounded-pill" style="width: 8px; height: 8px;"></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <?php if (!empty($recent_notifications)): ?>
        <div class="dropdown-divider"></div>
        <div class="dropdown-item-text text-center">
            <a href="<?php echo $user_role === 'manager' || $user_role === 'admin' ? $root_path : ''; ?>notifications-page.php" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-list me-1"></i>
                Voir plus de notifications
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>


<script>
// Set user role for notification routing
window.userRole = '<?= getUserRole() ?>';

// Delete all unread notifications with smooth fade-out animation
function markAllAsRead() {
    const button = event.target.closest('button');
    const originalContent = button.innerHTML;
    
    // Enhanced loading state
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    button.disabled = true;
    button.style.minWidth = button.offsetWidth + 'px'; // Prevent button resize
    
    console.log('Calling delete API...'); // Debug log
    
    // Determine API path dynamically
    const currentPath = window.location.pathname;
    const basePath = currentPath.includes('/manager/') || currentPath.includes('/teacher/') ? '../' : '';
    const apiUrl = basePath + 'api/delete-all-unread-notifications.php';
    
    console.log('API URL:', apiUrl); // Debug log
    
    fetch(apiUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        }
    })
    .then(response => {
        console.log('API Response status:', response.status); // Debug log
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        console.log('API Response data:', data); // Debug log
        if (data.success) {
            const unreadItems = document.querySelectorAll('.notification-item.unread');
            const notificationsList = document.querySelector('.notification-list');
            
            if (data.deleted_count === 0) {
                showNotificationToast('Aucune notification non lue à supprimer', 'info');
                button.innerHTML = originalContent;
                button.disabled = false;
                return;
            }
            
            // IMMEDIATE UI UPDATES - No delays!
            console.log(`Deleting ${unreadItems.length} unread items immediately`);
            
            // 1. Enhanced slide-out animation for dropdown
            unreadItems.forEach((item, index) => {
                // Staggered animation for visual appeal
                setTimeout(() => {
                    item.style.transition = 'all 0.4s cubic-bezier(0.4, 0, 0.2, 1)';
                    item.style.transform = 'translateX(-120%) scale(0.95)';
                    item.style.opacity = '0';
                    item.style.maxHeight = item.offsetHeight + 'px';
                    
                    // Collapse height after slide starts
                    setTimeout(() => {
                        item.style.maxHeight = '0';
                        item.style.padding = '0';
                        item.style.marginBottom = '0';
                    }, 100);
                    
                    // Remove from DOM after animation completes
                    setTimeout(() => {
                        item.remove();
                    }, 450);
                }, index * 30); // Faster stagger for dropdown (30ms vs 50ms)
            });
            
            // 2. Immediately update the badge
            const badge = document.getElementById('notificationBadge');
            if (badge) {
                if (data.unread_count === 0) {
                    // Remove badge immediately if no unread notifications
                    badge.style.transition = 'all 0.3s ease';
                    badge.style.transform = 'scale(0)';
                    badge.style.opacity = '0';
                    setTimeout(() => {
                        badge.remove();
                    }, 300);
                } else {
                    // Update badge count immediately
                    badge.textContent = data.unread_count > 99 ? '99+' : data.unread_count;
                }
            }
            
            // 3. Check for empty state after removal
            setTimeout(() => {
                const remainingNotifications = document.querySelectorAll('.notification-item');
                if (remainingNotifications.length === 0) {
                    // Show empty state immediately
                    notificationsList.innerHTML = `
                        <div class="dropdown-item-text text-center py-4 text-muted">
                            <i class="fas fa-bell-slash fa-2x mb-2 d-block"></i>
                            <small>Aucune notification</small>
                        </div>
                    `;
                    
                    // Hide the "Voir plus" button immediately
                    const viewMoreSection = document.querySelector('.dropdown-divider');
                    if (viewMoreSection) {
                        viewMoreSection.style.display = 'none';
                        const viewMoreContainer = viewMoreSection.nextElementSibling;
                        if (viewMoreContainer) {
                            viewMoreContainer.style.display = 'none';
                        }
                    }
                }
            }, 350);
            
            // 4. Update button state immediately
            button.innerHTML = '<i class="fas fa-check me-1"></i>Supprimées !';
            button.className = 'btn btn-sm btn-success p-0';
            button.disabled = false;
            
            // Remove button after showing success
            setTimeout(() => {
                button.style.transition = 'opacity 0.3s ease';
                button.style.opacity = '0';
                setTimeout(() => button.remove(), 300);
            }, 1500);
            
            // 5. Show success toast immediately
            showNotificationToast(`${data.deleted_count} notifications supprimées définitivement`, 'success');
            
        } else {
            // Enhanced error handling
            console.error('API call failed:', data);
            console.error('Error details:', JSON.stringify(data, null, 2));
            
            // Reset button immediately on error
            button.innerHTML = originalContent;
            button.disabled = false;
            button.style.minWidth = ''; // Reset width
            
            // Show specific error message
            const errorMessage = data.error || 'Erreur lors de la suppression des notifications';
            showNotificationToast(errorMessage, 'error');
            
            // Log error for debugging
            console.error('Delete all notifications failed:', errorMessage);
        }
    })
    .catch(error => {
        console.error('Network/Parse error deleting notifications:', error);
        console.error('Error stack:', error.stack);
        console.error('API URL was:', apiUrl);
        
        // Reset button immediately on error
        button.innerHTML = originalContent;
        button.disabled = false;
        button.style.minWidth = ''; // Reset width
        
        // Show user-friendly error message
        showNotificationToast('Erreur de connexion au serveur', 'error');
        
        // Try to provide more specific error information
        if (error.message.includes('404')) {
            console.error('404 Error: API endpoint not found. Check API path resolution.');
            showNotificationToast('Service non trouvé. Contactez le support.', 'error');
        } else if (error.message.includes('500')) {
            console.error('500 Error: Server error occurred.');
            showNotificationToast('Erreur serveur. Réessayez plus tard.', 'error');
        }
    });
}

// Handle notification click with enhanced routing
function handleNotificationClick(notificationId, type, relatedId) {
    // Determine base path 
    const currentPath = window.location.pathname;
    const basePath = currentPath.includes('/manager/') || currentPath.includes('/teacher/') ? '../' : '';
    
    // Mark notification as read
    fetch(basePath + 'ajax-mark-notification-read.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `notification_id=${notificationId}`
    });
    
    // Enhanced routing with backward compatibility
    const routes = {
        // Manager notifications
        'payment_request': basePath + 'manager/payment-requests.php',
        'teacher_application': basePath + 'manager/teacher-requests.php',
        
        // Teacher notifications
        'teacher_approved': basePath + 'teacher/index.php',
        'teacher_rejected': basePath + 'notifications-page.php',
        
        // Student/General notifications
        'exercise_message': basePath + 'exercise-chat-fixed.php?submission_id=' + relatedId,
        'lesson_added': basePath + 'subjects.php',
        'live_session_scheduled': basePath + 'live-sessions.php',
        
        // Smart routing for 'general' notifications
        'general': getGeneralNotificationRouteWidget(basePath, relatedId),
    };
    
    const url = routes[type] || basePath + 'notifications-page.php';
    
    // Navigate to the appropriate page
    window.location.href = url;
}

// Smart routing for 'general' notifications in widget
function getGeneralNotificationRouteWidget(basePath, relatedId) {
    const userRole = window.userRole;
    
    // If user is manager and notification has related_id, it might be a teacher application
    if (userRole === 'manager' || userRole === 'admin') {
        if (relatedId) {
            return basePath + 'manager/teacher-requests.php';
        }
        return basePath + 'manager/index.php';
    }
    
    return basePath + 'notifications-page.php';
}

// Auto-refresh notifications for managers
<?php if (in_array($user_role, ['manager', 'admin'])): ?>
let lastNotificationCheck = Date.now();

function checkForNewNotifications() {
    if (document.hidden) return; // Don't check if page is not visible
    
    // Determine API path dynamically  
    const currentPath = window.location.pathname;
    const basePath = currentPath.includes('/manager/') || currentPath.includes('/teacher/') ? '../' : '';
    const apiUrl = basePath + `api/get-notification-updates.php?since=${lastNotificationCheck}`;
    
    fetch(apiUrl)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.newNotifications > 0) {
                // Update badge
                const badge = document.getElementById('notificationBadge');
                const currentCount = parseInt(badge?.textContent || '0');
                const newCount = currentCount + data.newNotifications;
                
                if (badge) {
                    badge.textContent = newCount > 99 ? '99+' : newCount;
                    badge.style.display = 'inline';
                } else if (newCount > 0) {
                    // Create badge if it doesn't exist
                    const button = document.getElementById('notificationDropdown');
                    const newBadge = document.createElement('span');
                    newBadge.id = 'notificationBadge';
                    newBadge.className = 'position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notification-badge';
                    newBadge.innerHTML = `${newCount > 99 ? '99+' : newCount}<span class="visually-hidden">notifications non lues</span>`;
                    button.appendChild(newBadge);
                }
                
                // Play notification sound (optional)
                if (data.hasPaymentNotifications) {
                    playNotificationSound();
                }
                
                // Show desktop notification
                if (Notification.permission === 'granted' && data.hasPaymentNotifications) {
                    new Notification('Nouvelle demande de paiement', {
                        body: 'Une nouvelle demande de paiement premium nécessite votre attention.',
                        icon: 'assets/images/favicon.png'
                    });
                }
            }
            
            lastNotificationCheck = Date.now();
        })
        .catch(error => {
            console.error('Error checking for notifications:', error);
        });
}

// Play notification sound
function playNotificationSound() {
    try {
        const audio = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/LDciUFLIHO8tiJNwgZaLvt559NEAxQp+PwtmMcBjiR1/LMeSwFJHfH8N2QQAoUXrTp66hVFApGn+D2uWkfCTGH0fLNeSsFJIDM8dpIVZNx'); 
        audio.volume = 0.3;
        audio.play().catch(() => {}); // Ignore errors if user hasn't interacted with page
    } catch (e) {
        // Ignore audio errors
    }
}

// Request notification permission
if ('Notification' in window && Notification.permission === 'default') {
    Notification.requestPermission();
}

// Check for new notifications every 30 seconds
setInterval(checkForNewNotifications, 30000);
<?php endif; ?>

// Show toast notification
function showNotificationToast(message, type = 'info') {
    const toastContainer = document.getElementById('toast-container') || createToastContainer();
    
    const toastId = 'toast-' + Date.now();
    const bgColor = type === 'success' ? 'bg-success' : type === 'error' ? 'bg-danger' : 'bg-primary';
    const icon = type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle';
    
    const toastHTML = `
        <div id="${toastId}" class="toast align-items-center text-white ${bgColor} border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body">
                    <i class="fas ${icon} me-2"></i>${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    `;
    
    toastContainer.insertAdjacentHTML('beforeend', toastHTML);
    const toastElement = document.getElementById(toastId);
    const toast = new bootstrap.Toast(toastElement, { delay: 4000 });
    toast.show();
    
    // Remove toast element after it's hidden
    toastElement.addEventListener('hidden.bs.toast', () => {
        toastElement.remove();
    });
}

// Create toast container if it doesn't exist
function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toast-container';
    container.className = 'toast-container position-fixed top-0 end-0 p-3';
    container.style.zIndex = '9999';
    document.body.appendChild(container);
    return container;
}

</script>