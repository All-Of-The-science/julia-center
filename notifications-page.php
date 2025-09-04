<?php
/**
 * Notifications Page - Display all notifications for the user
 */

// Include session initialization and authentication
require_once 'session_init.php';
require_once 'auth.php';

// Require login
requireLogin();

// Include notification functions
require_once 'notifications.php';

// Get current user
$user_id = getUserId();
$user_role = getUserRole();

// Get all notifications for the user
$all_notifications = getNotifications($user_id, 50, false);
$unread_count = getUnreadNotificationsCount($user_id);

// Include header
require_once 'includes/header.php';
?>

<style>
.notification-page-item {
    transition: all 0.3s ease;
    border-radius: 10px;
    margin-bottom: 10px;
    padding: 15px;
    border: 1px solid #e9ecef;
}

.notification-page-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.notification-page-item.unread {
    background-color: rgba(var(--bs-primary-rgb), 0.05);
    border-left: 4px solid var(--bs-primary);
}

.notification-page-item.read {
    background-color: #f8f9fa;
}

.notification-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
}

.notification-content {
    flex: 1;
    min-width: 0;
}

.notification-title {
    font-weight: 600;
    margin-bottom: 5px;
    color: #2d3436;
}

.notification-message {
    color: #636e72;
    margin-bottom: 8px;
    line-height: 1.4;
}

.notification-time {
    font-size: 0.85rem;
    color: #b2bec3;
}

.delete-btn {
    opacity: 0.6;
    transition: all 0.2s ease;
}

.notification-page-item:hover .delete-btn {
    opacity: 1;
    transform: scale(1.05);
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #636e72;
}

.empty-state i {
    font-size: 4rem;
    color: #ddd;
    margin-bottom: 20px;
}

.filter-tabs {
    border-bottom: 2px solid #e9ecef;
    margin-bottom: 30px;
}

.filter-tab {
    background: none;
    border: none;
    padding: 12px 20px;
    color: #636e72;
    font-weight: 500;
    border-bottom: 2px solid transparent;
    transition: all 0.2s ease;
}

.filter-tab.active {
    color: var(--bs-primary);
    border-bottom-color: var(--bs-primary);
}

.filter-tab:hover {
    color: var(--bs-primary);
    background-color: rgba(var(--bs-primary-rgb), 0.05);
}
</style>

<main class="container my-5">
    <div class="row">
        <div class="col-lg-10 mx-auto">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1><i class="fas fa-bell me-2"></i>Mes Notifications</h1>
                <?php if ($unread_count > 0): ?>
                <button class="btn btn-outline-danger" onclick="deleteAllUnreadNotifications()">
                    <i class="fas fa-trash-alt me-1"></i>
                    Supprimer toutes les non lues (<?php echo $unread_count; ?>)
                </button>
                <?php endif; ?>
            </div>

            <!-- Filter tabs -->
            <div class="filter-tabs">
                <button class="filter-tab active" onclick="filterNotifications('all')">
                    Toutes (<?php echo count($all_notifications); ?>)
                </button>
                <button class="filter-tab" onclick="filterNotifications('unread')">
                    Non lues (<?php echo $unread_count; ?>)
                </button>
                <button class="filter-tab" onclick="filterNotifications('read')">
                    Lues (<?php echo count($all_notifications) - $unread_count; ?>)
                </button>
            </div>

            <!-- Notifications list -->
            <div id="notifications-container">
                <?php if (empty($all_notifications)): ?>
                <div class="empty-state">
                    <i class="fas fa-bell-slash"></i>
                    <h3>Aucune notification</h3>
                    <p>Vous n'avez aucune notification pour le moment.</p>
                    <a href="student_dashboard.php" class="btn btn-primary mt-3">
                        <i class="fas fa-arrow-left me-1"></i>
                        Retour au tableau de bord
                    </a>
                </div>
                <?php else: ?>
                    <?php foreach ($all_notifications as $notification): 
                        $icon_data = getNotificationIcon($notification['type']);
                        $is_unread = !$notification['is_read'];
                    ?>
                    <div class="notification-page-item <?php echo $is_unread ? 'unread' : 'read'; ?>" 
                         data-notification-id="<?php echo $notification['id']; ?>"
                         data-is-read="<?php echo $notification['is_read'] ? '1' : '0'; ?>">
                        <div class="d-flex">
                            <!-- Icon -->
                            <div class="notification-icon bg-light me-3">
                                <i class="<?php echo $icon_data['icon']; ?> <?php echo $icon_data['color']; ?>"></i>
                            </div>
                            
                            <!-- Content -->
                            <div class="notification-content">
                                <div class="notification-title">
                                    <?php echo htmlspecialchars($notification['title']); ?>
                                </div>
                                <div class="notification-message">
                                    <?php echo htmlspecialchars($notification['message']); ?>
                                </div>
                                <div class="notification-time">
                                    <?php echo timeAgo($notification['created_at']); ?>
                                </div>
                            </div>
                            
                            <!-- Actions -->
                            <div class="d-flex flex-column align-items-end">
                                <button class="btn btn-sm btn-outline-danger delete-btn mb-2" 
                                        onclick="deleteSingleNotification(<?php echo $notification['id']; ?>)"
                                        title="Supprimer cette notification">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                                
                                <!-- Always show detail button with enhanced styling -->
                                <button class="btn btn-sm btn-outline-info" 
                                        onclick="handleNotificationClick(<?php echo $notification['id']; ?>, '<?php echo $notification['type']; ?>', <?php echo $notification['related_id'] ?: 'null'; ?>)"
                                        title="Voir les détails et actions">
                                    <i class="fas fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<script>
// Delete all unread notifications with smooth animation
function deleteAllUnreadNotifications() {
    const button = event.target.closest('button');
    const originalContent = button.innerHTML;
    
    // Show loading state
    button.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Suppression...';
    button.disabled = true;
    
    // Determine API path dynamically
    const currentPath = window.location.pathname;
    const basePath = currentPath.includes('/manager/') || currentPath.includes('/teacher/') ? '../' : '';
    
    fetch(basePath + 'api/delete-all-unread-notifications.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const unreadItems = document.querySelectorAll('.notification-page-item.unread');
            
            if (data.deleted_count === 0) {
                showSuccessMessage('Aucune notification non lue à supprimer');
                button.innerHTML = originalContent;
                button.disabled = false;
                return;
            }
            
            // IMMEDIATE BULK DELETION - No delays!
            console.log(`Deleting ${unreadItems.length} unread notifications immediately`);
            
            // 1. Enhanced bulk slide-out animation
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
                        item.style.padding = '0 15px';
                        item.style.marginBottom = '0';
                    }, 100);
                    
                    // Remove from DOM after animation completes
                    setTimeout(() => {
                        item.remove();
                    }, 450);
                }, index * 50); // Stagger each item by 50ms
            });
            
            // 2. Immediately update button
            button.innerHTML = '<i class="fas fa-check me-1"></i>Supprimées !';
            button.className = 'btn btn-success';
            button.disabled = false;
            
            // 3. Immediately show success message
            showSuccessMessage(`${data.deleted_count} notifications supprimées définitivement`);
            
            // 4. Update UI elements immediately
            setTimeout(() => {
                // Update filter tabs immediately
                updateFilterCounts();
                
                // Check for empty state immediately
                const remainingItems = document.querySelectorAll('.notification-page-item');
                if (remainingItems.length === 0) {
                    // Show empty state immediately
                    const container = document.getElementById('notifications-container');
                    container.innerHTML = `
                        <div class="empty-state">
                            <i class="fas fa-bell-slash"></i>
                            <h3>Aucune notification</h3>
                            <p>Vous n'avez aucune notification pour le moment.</p>
                            <a href="student_dashboard.php" class="btn btn-primary mt-3">
                                <i class="fas fa-arrow-left me-1"></i>
                                Retour au tableau de bord
                            </a>
                        </div>
                    `;
                }
            }, 350);
            
            // 5. Remove the delete all button after showing success
            setTimeout(() => {
                button.style.transition = 'opacity 0.3s ease';
                button.style.opacity = '0';
                setTimeout(() => button.remove(), 300);
            }, 1500);
        } else {
            // Enhanced error handling for bulk delete
            console.error('Bulk delete API failed:', data);
            console.error('Error details:', JSON.stringify(data, null, 2));
            
            // Reset button immediately on error
            button.innerHTML = originalContent;
            button.disabled = false;
            
            // Show specific error message
            const errorMessage = data.error || 'Erreur lors de la suppression des notifications';
            showErrorMessage(errorMessage);
            
            console.error('Delete all unread notifications failed:', errorMessage);
        }
    })
    .catch(error => {
        console.error('Network/Parse error deleting all notifications:', error);
        console.error('Error stack:', error.stack);
        console.error('Current path was:', window.location.pathname);
        
        // Reset button immediately on error
        button.innerHTML = originalContent;
        button.disabled = false;
        
        // Show user-friendly error message
        showErrorMessage('Erreur de connexion au serveur');
        
        // Provide specific error information
        if (error.message.includes('404')) {
            console.error('404 Error: API endpoint not found. Check API path resolution.');
            showErrorMessage('Service non trouvé. Contactez le support.');
        } else if (error.message.includes('500')) {
            console.error('500 Error: Server error occurred.');
            showErrorMessage('Erreur serveur. Réessayez plus tard.');
        }
    });
}

// Delete single notification
function deleteSingleNotification(notificationId) {
    const button = event.target.closest('button');
    const originalContent = button.innerHTML;
    
    // Show loading state
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    button.disabled = true;
    
    // Determine API path dynamically
    const currentPath = window.location.pathname;
    const basePath = currentPath.includes('/manager/') || currentPath.includes('/teacher/') ? '../' : '';
    
    fetch(basePath + 'api/delete-notification.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ notification_id: notificationId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const item = document.querySelector(`[data-notification-id="${notificationId}"]`);
            if (item) {
                // IMMEDIATE REMOVAL - No delays!
                console.log(`Deleting notification ${notificationId} immediately`);
                
                // 1. Enhanced slide-out animation
                item.style.transition = 'all 0.4s cubic-bezier(0.4, 0, 0.2, 1)';
                item.style.transform = 'translateX(-120%) scale(0.95)';
                item.style.opacity = '0';
                item.style.maxHeight = item.offsetHeight + 'px'; // Capture current height
                
                // Collapse height after slide starts
                setTimeout(() => {
                    item.style.maxHeight = '0';
                    item.style.padding = '0 15px';
                    item.style.marginBottom = '0';
                }, 100);
                
                // 2. Remove from DOM after slide-out animation completes
                setTimeout(() => {
                    item.remove();
                }, 450);
                
                // 3. Immediately reset button
                button.innerHTML = originalContent;
                button.disabled = false;
                
                // 4. Immediately show success message
                showSuccessMessage('Notification supprimée définitivement');
                
                // 5. Immediately update all counters and UI elements
                setTimeout(() => {
                    // Update filter counts immediately
                    updateFilterCounts();
                    
                    // Check for empty state immediately
                    const remainingItems = document.querySelectorAll('.notification-page-item');
                    if (remainingItems.length === 0) {
                        // Show empty state immediately
                        const container = document.getElementById('notifications-container');
                        container.innerHTML = `
                            <div class="empty-state">
                                <i class="fas fa-bell-slash"></i>
                                <h3>Aucune notification</h3>
                                <p>Vous n'avez aucune notification pour le moment.</p>
                                <a href="student_dashboard.php" class="btn btn-primary mt-3">
                                    <i class="fas fa-arrow-left me-1"></i>
                                    Retour au tableau de bord
                                </a>
                            </div>
                        `;
                    }
                    
                    // Update the main delete all button count immediately
                    const deleteAllBtn = document.querySelector('button[onclick="deleteAllUnreadNotifications()"]');
                    if (deleteAllBtn && data.was_unread) {
                        if (data.unread_count === 0) {
                            // Hide the delete all button immediately if no more unread notifications
                            deleteAllBtn.style.transition = 'opacity 0.3s ease';
                            deleteAllBtn.style.opacity = '0';
                            setTimeout(() => deleteAllBtn.remove(), 300);
                        } else {
                            // Update the count in the delete all button immediately
                            const match = deleteAllBtn.textContent.match(/\((\d+)\)/);
                            if (match) {
                                deleteAllBtn.innerHTML = deleteAllBtn.innerHTML.replace(`(${match[1]})`, `(${data.unread_count})`);
                            }
                        }
                    }
                }, 50); // Tiny delay to ensure DOM is ready
            }
        } else {
            // Enhanced error handling for single notification delete
            console.error('Single notification delete API failed:', data);
            console.error('Error details:', JSON.stringify(data, null, 2));
            
            // Reset button immediately on error
            button.innerHTML = originalContent;
            button.disabled = false;
            
            // Show specific error message
            const errorMessage = data.error || 'Erreur lors de la suppression de la notification';
            showErrorMessage(errorMessage);
            
            console.error('Delete single notification failed:', errorMessage);
        }
    })
    .catch(error => {
        console.error('Network/Parse error deleting single notification:', error);
        console.error('Error stack:', error.stack);
        console.error('Notification ID was:', notificationId);
        
        // Reset button immediately on error
        button.innerHTML = originalContent;
        button.disabled = false;
        
        // Show user-friendly error message
        showErrorMessage('Erreur de connexion au serveur');
        
        // Provide specific error information
        if (error.message.includes('404')) {
            console.error('404 Error: API endpoint not found. Check API path resolution.');
            showErrorMessage('Service non trouvé. Contactez le support.');
        } else if (error.message.includes('500')) {
            console.error('500 Error: Server error occurred.');
            showErrorMessage('Erreur serveur. Réessayez plus tard.');
        }
    });
}

// Filter notifications
function filterNotifications(filter) {
    const items = document.querySelectorAll('.notification-page-item');
    const tabs = document.querySelectorAll('.filter-tab');
    
    // Update active tab
    tabs.forEach(tab => tab.classList.remove('active'));
    event.target.classList.add('active');
    
    // Filter items with animation
    items.forEach((item, index) => {
        const isRead = item.dataset.isRead === '1';
        let shouldShow = false;
        
        switch(filter) {
            case 'all':
                shouldShow = true;
                break;
            case 'unread':
                shouldShow = !isRead;
                break;
            case 'read':
                shouldShow = isRead;
                break;
        }
        
        if (shouldShow) {
            setTimeout(() => {
                item.style.display = 'block';
                item.style.opacity = '0';
                item.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    item.style.opacity = '1';
                    item.style.transform = 'translateY(0)';
                }, 50);
            }, index * 50);
        } else {
            item.style.opacity = '0';
            item.style.transform = 'translateY(-20px)';
            setTimeout(() => item.style.display = 'none', 300);
        }
    });
}

// Update filter tab counts
function updateFilterCounts() {
    const allItems = document.querySelectorAll('.notification-page-item').length;
    const unreadItems = document.querySelectorAll('.notification-page-item.unread').length;
    const readItems = document.querySelectorAll('.notification-page-item.read').length;
    
    const tabs = document.querySelectorAll('.filter-tab');
    if (tabs.length >= 3) {
        tabs[0].textContent = `Toutes (${allItems})`;
        tabs[1].textContent = `Non lues (${unreadItems})`;
        tabs[2].textContent = `Lues (${readItems})`;
    }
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
        'general': getGeneralNotificationRoute(basePath, relatedId),
    };
    
    const url = routes[type] || basePath + 'notifications-page.php';
    
    // Navigate to the appropriate page
    window.location.href = url;
}

// Smart routing for 'general' notifications
function getGeneralNotificationRoute(basePath, relatedId) {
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

// Show success/error messages
function showSuccessMessage(message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = 'alert alert-success alert-dismissible fade show position-fixed';
    alertDiv.style.top = '20px';
    alertDiv.style.right = '20px';
    alertDiv.style.zIndex = '9999';
    alertDiv.style.minWidth = '300px';
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    document.body.appendChild(alertDiv);
    
    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}

function showErrorMessage(message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = 'alert alert-danger alert-dismissible fade show position-fixed';
    alertDiv.style.top = '20px';
    alertDiv.style.right = '20px';
    alertDiv.style.zIndex = '9999';
    alertDiv.style.minWidth = '300px';
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    document.body.appendChild(alertDiv);
    
    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}
</script>

<?php
// Include footer
require_once 'includes/footer.php';
?>