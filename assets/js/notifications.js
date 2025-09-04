/**
 * Modern Notification System - Facebook Style
 * Clean, efficient, and robust notification handling
 * Replaces the complex 650+ line JavaScript in header.php
 */

class NotificationSystem {
    constructor() {
        this.isOpen = false;
        this.isLoading = false;
        this.pollInterval = null;
        this.rootPath = this.detectRootPath();
        this.cache = new Map();
        this.lastUpdate = Date.now();
        
        this.init();
    }

    init() {
        this.bindEvents();
        this.setupPolling();
        this.setupAccessibility();
        this.loadInitialNotifications();
    }

    detectRootPath() {
        const path = window.location.pathname;
        return (path.includes('/teacher/') || path.includes('/manager/')) ? '../' : '';
    }

    bindEvents() {
        // Bell click toggle
        document.addEventListener('click', (e) => {
            const bell = e.target.closest('#notificationBell');
            if (bell) {
                e.preventDefault();
                this.toggle();
                return;
            }

            // Click outside to close
            if (this.isOpen && !e.target.closest('.notification-dropdown')) {
                this.close();
            }

            // Mark all read button
            const markAllBtn = e.target.closest('#markAllReadBtn');
            if (markAllBtn) {
                this.markAllAsRead();
            }

            // Retry button
            const retryBtn = e.target.closest('#retryBtn');
            if (retryBtn) {
                this.retryLoadNotifications();
            }

            // Individual notification click
            const notificationItem = e.target.closest('[data-notification-id]');
            if (notificationItem) {
                const id = notificationItem.dataset.notificationId;
                const type = notificationItem.dataset.notificationType;
                const relatedId = notificationItem.dataset.relatedId;
                this.handleNotificationClick(id, type, relatedId);
            }
        });

        // Keyboard navigation
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.isOpen) {
                this.close();
            }
        });
    }

    setupPolling() {
        // Smart polling - more frequent when tab is active
        this.pollInterval = setInterval(() => {
            if (!document.hidden && !this.isOpen) {
                this.checkForUpdates();
            }
        }, 30000); // 30 seconds

        // Check immediately when tab becomes visible
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                this.checkForUpdates();
            }
        });
    }

    setupAccessibility() {
        const bell = document.getElementById('notificationBell');
        if (bell) {
            bell.setAttribute('role', 'button');
            bell.setAttribute('tabindex', '0');
        }
    }

    async loadInitialNotifications() {
        if (this.isOpen) {
            await this.loadNotifications();
        }
    }
    
    // Add method to retry loading notifications
    async retryLoadNotifications() {
        console.log('Retrying notification load...');
        this.isLoading = false; // Reset loading state
        await this.loadNotifications();
    }

    toggle() {
        if (this.isOpen) {
            this.close();
        } else {
            this.open();
        }
    }

    async open() {
        const dropdown = document.getElementById('notificationDropdown');
        const bell = document.getElementById('notificationBell');
        
        if (!dropdown) return;

        this.isOpen = true;
        dropdown.classList.add('show');
        bell?.setAttribute('aria-expanded', 'true');

        // Load notifications
        await this.loadNotifications();
    }

    close() {
        const dropdown = document.getElementById('notificationDropdown');
        const bell = document.getElementById('notificationBell');
        
        if (!dropdown) return;

        this.isOpen = false;
        dropdown.classList.remove('show');
        bell?.setAttribute('aria-expanded', 'false');
    }

    showState(state) {
        const states = ['loading', 'list', 'empty', 'error'];
        states.forEach(s => {
            const el = document.getElementById(`notification${s.charAt(0).toUpperCase() + s.slice(1)}`);
            if (el) {
                el.style.display = s === state ? 'block' : 'none';
            }
        });
    }

    async loadNotifications() {
        if (this.isLoading) return;
        
        this.isLoading = true;
        this.showState('loading');

        try {
            console.log('Loading notifications from:', `${this.rootPath}ajax-get-notifications.php?dropdown=1`);
            const response = await fetch(`${this.rootPath}ajax-get-notifications.php?dropdown=1`, {
                method: 'GET',
                credentials: 'same-origin', // Ensure cookies are sent
                headers: {
                    'Cache-Control': 'no-cache',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            console.log('Response status:', response.status);
            console.log('Response headers:', response.headers);
            
            if (!response.ok) {
                // Log the actual response content for debugging
                const errorText = await response.text();
                console.error('Error response body:', errorText);
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();

            if (data.success) {
                this.renderNotifications(data.notifications);
                this.updateBadge(data.unread_count);
                this.cache.set('notifications', data);
                this.lastUpdate = Date.now();
            } else {
                throw new Error(data.error || 'Failed to load notifications');
            }
        } catch (error) {
            console.error('Error loading notifications:', error);
            console.error('Request URL was:', `${this.rootPath}ajax-get-notifications.php?dropdown=1`);
            console.error('Response status:', error.message);
            
            // More specific error handling
            if (error.message.includes('401')) {
                this.showToast('Session expirée - veuillez vous reconnecter', 'error');
                // Optional: redirect to login after a delay
                setTimeout(() => {
                    window.location.href = this.rootPath + 'login.php';
                }, 3000);
            } else if (error.message.includes('404')) {
                this.showToast('Service de notifications indisponible', 'error');
            } else {
                this.showToast('Erreur de chargement des notifications', 'error');
            }
            
            this.showState('error');
        } finally {
            this.isLoading = false;
        }
    }

    renderNotifications(notifications) {
        const list = document.getElementById('notificationList');
        if (!list) return;

        if (!notifications || notifications.length === 0) {
            this.showState('empty');
            return;
        }

        this.showState('list');

        list.innerHTML = notifications.map(notification => {
            const icon = this.getNotificationIcon(notification.type);
            const isUnread = !notification.is_read;
            
            return `
                <div class="notification-item ${isUnread ? 'unread' : ''}" 
                     data-notification-id="${notification.id}"
                     data-notification-type="${notification.type}"
                     data-related-id="${notification.related_id || ''}"
                     role="listitem"
                     tabindex="0">
                    <div class="notification-content">
                        <div class="notification-icon">
                            <i class="${icon.class}" style="color: ${icon.color}"></i>
                        </div>
                        <div class="notification-text">
                            <div class="notification-title">${this.escapeHtml(notification.title)}</div>
                            <div class="notification-message">${this.escapeHtml(notification.message)}</div>
                            <div class="notification-time">${notification.formatted_time}</div>
                        </div>
                        ${isUnread ? '<div class="notification-indicator"></div>' : ''}
                    </div>
                </div>
            `;
        }).join('');

        // Show/hide mark all read button
        const hasUnread = notifications.some(n => !n.is_read);
        const markAllBtn = document.getElementById('markAllReadBtn');
        if (markAllBtn) {
            markAllBtn.style.display = hasUnread ? 'block' : 'none';
        }
    }

    async checkForUpdates() {
        try {
            const response = await fetch(`${this.rootPath}ajax-get-notifications.php?count_only=1`);
            const data = await response.json();

            if (data.success && data.unread_count !== this.getCurrentBadgeCount()) {
                this.updateBadge(data.unread_count);
                
                // If dropdown is closed and we have new notifications, show subtle animation
                if (!this.isOpen && data.unread_count > this.getCurrentBadgeCount()) {
                    this.animateBell();
                }
            }
        } catch (error) {
            console.error('Error checking for updates:', error);
        }
    }

    getCurrentBadgeCount() {
        const badge = document.getElementById('notificationBadge');
        if (!badge) return 0;
        const text = badge.textContent.replace('+', '');
        return parseInt(text) || 0;
    }

    updateBadge(count) {
        const bell = document.getElementById('notificationBell');
        let badge = document.getElementById('notificationBadge');

        if (count > 0) {
            if (!badge) {
                badge = document.createElement('span');
                badge.id = 'notificationBadge';
                badge.className = 'notification-badge';
                bell?.appendChild(badge);
            }
            badge.textContent = count > 99 ? '99+' : count.toString();
            badge.setAttribute('aria-label', `${count} notifications non lues`);
        } else if (badge) {
            badge.remove();
        }

        // Update bell aria-label
        if (bell) {
            const label = count > 0 ? `Notifications - ${count} non lues` : 'Notifications';
            bell.setAttribute('aria-label', label);
        }
    }

    animateBell() {
        const bell = document.getElementById('notificationBell');
        if (bell) {
            bell.style.animation = 'bellShake 0.5s ease-in-out';
            setTimeout(() => {
                bell.style.animation = '';
            }, 500);
        }
    }

    async handleNotificationClick(id, type, relatedId) {
        // Mark as read optimistically
        this.markNotificationAsRead(id);
        
        // Navigate based on type
        const url = this.getNotificationUrl(type, relatedId);
        
        if (url) {
            window.location.href = url;
        }
        
        this.close();
    }

    async markNotificationAsRead(id) {
        try {
            await fetch(`${this.rootPath}ajax-mark-notification-read.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `notification_id=${id}`
            });

            // Update UI optimistically
            const item = document.querySelector(`[data-notification-id="${id}"]`);
            if (item) {
                item.classList.remove('unread');
                const indicator = item.querySelector('.notification-indicator');
                if (indicator) {
                    indicator.remove();
                }
            }

            // Update badge
            const currentCount = this.getCurrentBadgeCount();
            if (currentCount > 0) {
                this.updateBadge(currentCount - 1);
            }
        } catch (error) {
            console.error('Error marking notification as read:', error);
        }
    }

    async markAllAsRead() {
        const markAllBtn = document.getElementById('markAllReadBtn');
        if (!markAllBtn) return;

        const originalText = markAllBtn.innerHTML;
        markAllBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        markAllBtn.disabled = true;

        try {
            const response = await fetch(`${this.rootPath}ajax-mark-all-notifications-read.php`, {
                method: 'POST'
            });

            const data = await response.json();

            if (data.success) {
                // Update UI
                document.querySelectorAll('.notification-item.unread').forEach(item => {
                    item.classList.remove('unread');
                    const indicator = item.querySelector('.notification-indicator');
                    if (indicator) {
                        indicator.remove();
                    }
                });

                this.updateBadge(0);
                markAllBtn.style.display = 'none';
                this.showToast('Toutes les notifications ont été marquées comme lues', 'success');
            } else {
                throw new Error(data.error || 'Failed to mark all as read');
            }
        } catch (error) {
            console.error('Error marking all as read:', error);
            markAllBtn.innerHTML = originalText;
            markAllBtn.disabled = false;
            this.showToast('Erreur lors du marquage', 'error');
        }
    }

    getNotificationUrl(type, relatedId) {
        // Enhanced routing with backward compatibility and smart detection
        const routes = {
            // Manager notifications
            'payment_request': `${this.rootPath}manager/payment-requests.php`,
            'teacher_application': `${this.rootPath}manager/teacher-requests.php`,
            
            // Teacher notifications
            'teacher_approved': `${this.rootPath}teacher/index.php`,
            'teacher_rejected': `${this.rootPath}notifications-page.php`,
            
            // Student/General notifications
            'exercise_message': `${this.rootPath}exercise-chat-fixed.php?submission_id=${relatedId}`,
            'lesson_added': `${this.rootPath}subjects.php`,
            'live_session_scheduled': `${this.rootPath}live-sessions.php`,
            
            // Backward compatibility for old notification types
            'general': this.getGeneralNotificationRoute(relatedId),
        };

        return routes[type] || `${this.rootPath}notifications-page.php`;
    }
    
    // Smart routing for 'general' notifications based on content or user role
    getGeneralNotificationRoute(relatedId) {
        const userRole = window.userRole;
        
        // If user is manager and notification has related_id, it might be a teacher application
        if (userRole === 'manager' || userRole === 'admin') {
            if (relatedId) {
                // Assume it's a teacher application if manager has a notification with related_id
                return `${this.rootPath}manager/teacher-requests.php`;
            }
            // Default manager page
            return `${this.rootPath}manager/index.php`;
        }
        
        // For non-managers, go to notifications page
        return `${this.rootPath}notifications-page.php`;
    }

    getNotificationIcon(type) {
        const icons = {
            'payment_request': { class: 'fas fa-credit-card', color: '#ffd700' },
            'teacher_application': { class: 'fas fa-user-plus', color: '#17a2b8' },
            'exercise_message': { class: 'fas fa-comment', color: '#007bff' },
            'teacher_approved': { class: 'fas fa-user-check', color: '#28a745' },
            'teacher_rejected': { class: 'fas fa-user-times', color: '#dc3545' },
            'lesson_added': { class: 'fas fa-book-open', color: '#fd7e14' },
            'live_session_scheduled': { class: 'fas fa-calendar-plus', color: '#007bff' },
            'general': { class: 'fas fa-info-circle', color: '#6c757d' },
        };

        return icons[type] || { class: 'fas fa-bell', color: '#6c757d' };
    }

    showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `notification-toast notification-toast-${type}`;
        toast.innerHTML = `
            <div class="toast-content">
                <i class="fas ${type === 'success' ? 'fa-check' : type === 'error' ? 'fa-times' : 'fa-info'}"></i>
                <span>${message}</span>
            </div>
        `;

        document.body.appendChild(toast);

        // Show with animation
        requestAnimationFrame(() => {
            toast.classList.add('show');
        });

        // Remove after delay
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        }, 4000);
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    destroy() {
        if (this.pollInterval) {
            clearInterval(this.pollInterval);
        }
    }
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    window.notificationSystem = new NotificationSystem();
});

// Clean up on page unload
window.addEventListener('beforeunload', () => {
    if (window.notificationSystem) {
        window.notificationSystem.destroy();
    }
});