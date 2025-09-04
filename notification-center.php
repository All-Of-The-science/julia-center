<?php
/**
 * Notification Center - Advanced notification management interface
 * Enhanced UX with filtering, bulk actions, and detailed insights
 */

require_once 'session_init.php';
require_once 'auth.php';
require_once 'notifications.php';

requireLogin();

$user_id = getUserId();
$user_role = getUserRole();

// Get notification statistics
$stats = [
    'total' => 0,
    'unread' => 0,
    'by_type' => []
];

$db = getDBConnection();
if ($db) {
    try {
        // Get basic stats
        $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $stats['total'] = (int)$stmt->fetchColumn();
        
        $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$user_id]);
        $stats['unread'] = (int)$stmt->fetchColumn();
        
        // Get stats by type
        $stmt = $db->prepare("
            SELECT type, COUNT(*) as count, SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) as unread_count
            FROM notifications 
            WHERE user_id = ? 
            GROUP BY type 
            ORDER BY count DESC
        ");
        $stmt->execute([$user_id]);
        $stats['by_type'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        error_log("Error getting notification stats: " . $e->getMessage());
    }
}

require_once 'includes/header.php';
?>

<style>
.notification-center {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 3rem 0;
    margin-bottom: 2rem;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
    margin: 2rem 0;
}

.stat-card {
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
    border-radius: 15px;
    padding: 1.5rem;
    text-align: center;
    transition: all 0.3s ease;
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.stat-card:hover {
    transform: translateY(-5px);
    background: rgba(255, 255, 255, 0.2);
}

.stat-number {
    font-size: 2.5rem;
    font-weight: bold;
    margin-bottom: 0.5rem;
    color: #ffd700;
}

.stat-label {
    font-size: 0.9rem;
    opacity: 0.8;
}

.type-breakdown {
    background: white;
    border-radius: 15px;
    padding: 2rem;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    margin: 2rem 0;
}

.type-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1rem;
    margin: 0.5rem 0;
    background: #f8f9fa;
    border-radius: 10px;
    transition: all 0.3s ease;
}

.type-item:hover {
    background: #e9ecef;
    transform: translateX(5px);
}

.type-info {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.type-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    color: white;
}

.type-counts {
    text-align: right;
}

.quick-actions {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
    margin: 2rem 0;
}

.action-btn {
    flex: 1;
    min-width: 200px;
    padding: 1rem;
    border-radius: 10px;
    font-weight: 600;
    transition: all 0.3s ease;
    text-decoration: none;
}

.action-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.2);
    color: white;
    text-decoration: none;
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .action-btn {
        min-width: 100%;
    }
}
</style>

<div class="notification-center">
    <div class="container">
        <div class="text-center">
            <h1 class="display-4 mb-3">
                <i class="fas fa-bell-concierge me-3"></i>
                Centre de Notifications
            </h1>
            <p class="lead opacity-75">
                Gérez toutes vos notifications depuis un seul endroit
            </p>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?= $stats['total'] ?></div>
                <div class="stat-label">Total notifications</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?= $stats['unread'] ?></div>
                <div class="stat-label">Non lues</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?= $stats['total'] - $stats['unread'] ?></div>
                <div class="stat-label">Lues</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?= count($stats['by_type']) ?></div>
                <div class="stat-label">Types différents</div>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <!-- Quick Actions -->
    <div class="quick-actions">
        <a href="notifications-page.php" class="action-btn btn btn-primary">
            <i class="fas fa-list me-2"></i>
            Voir toutes les notifications
        </a>
        
        <?php if ($stats['unread'] > 0): ?>
        <button class="action-btn btn btn-danger" onclick="deleteAllUnreadFromCenter()">
            <i class="fas fa-trash-alt me-2"></i>
            Supprimer toutes les non lues (<?= $stats['unread'] ?>)
        </button>
        <?php endif; ?>
        
        <a href="contact.php" class="action-btn btn btn-info">
            <i class="fas fa-headset me-2"></i>
            Contacter le support
        </a>
        
        <?php if ($user_role === 'manager' || $user_role === 'admin'): ?>
        <a href="manager/contact-messages.php" class="action-btn btn btn-warning">
            <i class="fas fa-cogs me-2"></i>
            Interface Manager
        </a>
        <?php endif; ?>
    </div>

    <!-- Notification Types Breakdown -->
    <?php if (!empty($stats['by_type'])): ?>
    <div class="type-breakdown">
        <h3 class="text-primary mb-4">
            <i class="fas fa-chart-pie me-2"></i>
            Répartition par type
        </h3>
        
        <?php foreach ($stats['by_type'] as $type_stat): 
            $icon_data = getNotificationIcon($type_stat['type']);
            $type_names = [
                'exercise_message' => 'Messages d\'exercice',
                'exercise_meeting' => 'Réunions d\'exercice',
                'payment_request' => 'Demandes de paiement',
                'payment_approved' => 'Paiements approuvés',
                'payment_rejected' => 'Paiements rejetés',
                'teacher_approved' => 'Enseignants approuvés',
                'teacher_rejected' => 'Enseignants rejetés',
                'lesson_added' => 'Nouvelles leçons',
                'quiz_added' => 'Nouveaux quiz',
                'live_session_scheduled' => 'Sessions live programmées',
                'live_session_reminder' => 'Rappels sessions live',
                'premium_expired' => 'Premium expiré',
                'general' => 'Notifications générales'
            ];
            $type_name = $type_names[$type_stat['type']] ?? ucfirst($type_stat['type']);
        ?>
        <div class="type-item">
            <div class="type-info">
                <div class="type-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <i class="<?= $icon_data['icon'] ?>"></i>
                </div>
                <div>
                    <h6 class="mb-1"><?= $type_name ?></h6>
                    <small class="text-muted">Type: <?= $type_stat['type'] ?></small>
                </div>
            </div>
            <div class="type-counts">
                <div class="fw-bold"><?= $type_stat['count'] ?> total</div>
                <?php if ($type_stat['unread_count'] > 0): ?>
                <div class="text-warning">
                    <small><i class="fas fa-circle me-1"></i><?= $type_stat['unread_count'] ?> non lues</small>
                </div>
                <?php else: ?>
                <div class="text-success">
                    <small><i class="fas fa-check-circle me-1"></i>Toutes lues</small>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Help Section -->
    <div class="row mt-5">
        <div class="col-lg-8 mx-auto">
            <div class="card border-0 bg-light">
                <div class="card-body text-center p-4">
                    <h5 class="text-primary mb-3">
                        <i class="fas fa-question-circle me-2"></i>
                        Besoin d'aide ?
                    </h5>
                    <p class="text-muted mb-4">
                        Notre centre de notifications vous permet de rester informé de toutes les activités importantes.
                        Cliquez sur n'importe quelle notification pour accéder aux détails et aux actions disponibles.
                    </p>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <a href="support-system-overview.php" class="btn btn-outline-primary w-100">
                                <i class="fas fa-info-circle me-2"></i>
                                Guide du système
                            </a>
                        </div>
                        <div class="col-md-4 mb-3">
                            <a href="contact.php" class="btn btn-outline-success w-100">
                                <i class="fas fa-envelope me-2"></i>
                                Contacter l'équipe
                            </a>
                        </div>
                        <div class="col-md-4">
                            <a href="<?= $user_role === 'student' ? 'student_dashboard.php' : ($user_role === 'teacher' ? 'teacher/index.php' : 'manager/index.php') ?>" class="btn btn-outline-secondary w-100">
                                <i class="fas fa-home me-2"></i>
                                Retour dashboard
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function deleteAllUnreadFromCenter() {
    const button = event.target;
    const originalContent = button.innerHTML;
    
    // Show loading state
    button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Suppression en cours...';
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
            // Show success state
            button.innerHTML = '<i class="fas fa-check me-2"></i>Toutes supprimées !';
            button.className = 'action-btn btn btn-success';
            
            // Show success toast
            showToast(`${data.deleted_count} notifications supprimées définitivement`, 'success');
            
            // Reload page after delay to show updated stats
            setTimeout(() => {
                location.reload();
            }, 2000);
        } else {
            // Enhanced error handling for notification center
            console.error('Notification center delete API failed:', data);
            console.error('Error details:', JSON.stringify(data, null, 2));
            
            // Reset button immediately on error
            button.innerHTML = originalContent;
            button.disabled = false;
            
            // Show specific error message
            const errorMessage = data.error || 'Erreur lors de la suppression des notifications';
            showToast(errorMessage, 'error');
            
            console.error('Delete all from center failed:', errorMessage);
        }
    })
    .catch(error => {
        console.error('Network/Parse error in notification center:', error);
        console.error('Error stack:', error.stack);
        console.error('Current path was:', window.location.pathname);
        
        // Reset button immediately on error
        button.innerHTML = originalContent;
        button.disabled = false;
        
        // Show user-friendly error message
        showToast('Erreur de connexion au serveur', 'error');
        
        // Provide specific error information
        if (error.message.includes('404')) {
            console.error('404 Error: API endpoint not found. Check API path resolution.');
            showToast('Service non trouvé. Contactez le support.', 'error');
        } else if (error.message.includes('500')) {
            console.error('500 Error: Server error occurred.');
            showToast('Erreur serveur. Réessayez plus tard.', 'error');
        }
    });
}

function showToast(message, type) {
    const toastContainer = document.getElementById('toast-container') || createToastContainer();
    const toastId = 'toast-' + Date.now();
    const bgColor = type === 'success' ? 'bg-success' : type === 'error' ? 'bg-danger' : 'bg-primary';
    const icon = type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle';
    
    const toastHTML = `
        <div id="${toastId}" class="toast align-items-center text-white ${bgColor} border-0" role="alert">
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
    
    toastElement.addEventListener('hidden.bs.toast', () => {
        toastElement.remove();
    });
}

function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toast-container';
    container.className = 'toast-container position-fixed top-0 end-0 p-3';
    container.style.zIndex = '9999';
    document.body.appendChild(container);
    return container;
}
</script>

<?php require_once 'includes/footer.php'; ?>