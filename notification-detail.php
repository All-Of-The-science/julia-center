<?php
/**
 * Notification Detail Page - Clean & Professional Implementation
 * Shows detailed notification information with proper actions
 */

require_once 'session_init.php';
require_once 'auth.php';
require_once 'notifications.php';

requireLogin();

// Get notification ID from URL
$notification_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$notification_id) {
    header('Location: notifications-page.php');
    exit;
}

$user_id = getUserId();
$user_role = getUserRole();

// Get notification details
$db = getDBConnection();
if (!$db) {
    die('Database connection failed');
}

try {
    // Get notification details
    $stmt = $db->prepare("
        SELECT n.*, 
               CASE 
                   WHEN n.user_id = ? THEN 'owner'
                   ELSE 'unauthorized'
               END as access_level
        FROM notifications n 
        WHERE n.id = ?
    ");
    $stmt->execute([$user_id, $notification_id]);
    $notification = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$notification || $notification['access_level'] !== 'owner') {
        header('Location: notifications-page.php?error=unauthorized');
        exit;
    }

    // Mark as read if not already
    if (!$notification['is_read']) {
        markNotificationAsRead($notification_id, $user_id);
        $notification['is_read'] = 1;
    }

    // Get related data based on notification type
    $related_data = null;
    if ($notification['related_id'] && $notification['type']) {
        switch ($notification['type']) {
            case 'payment_request':
            case 'payment_approved':
            case 'payment_rejected':
                $stmt = $db->prepare("SELECT * FROM payment_requests WHERE id = ? AND user_id = ?");
                $stmt->execute([$notification['related_id'], $user_id]);
                $related_data = $stmt->fetch(PDO::FETCH_ASSOC);
                break;
                
            case 'exercise_message':
            case 'exercise_meeting':
                $stmt = $db->prepare("
                    SELECT es.*, e.title as exercise_title, u.username as student_name
                    FROM exercise_submissions es 
                    LEFT JOIN exercises e ON es.exercise_id = e.id 
                    LEFT JOIN users u ON es.user_id = u.id
                    WHERE es.id = ?
                ");
                $stmt->execute([$notification['related_id']]);
                $related_data = $stmt->fetch(PDO::FETCH_ASSOC);
                break;
        }
    }

} catch (Exception $e) {
    error_log("Error loading notification: " . $e->getMessage());
    header('Location: notifications-page.php?error=not_found');
    exit;
}

// Get notification icon
$icon_data = getNotificationIcon($notification['type']);

// Define type names
$type_names = [
    'exercise_message' => 'Message d\'exercice',
    'exercise_meeting' => 'Réunion d\'exercice',
    'payment_request' => 'Demande de paiement',
    'payment_approved' => 'Paiement approuvé',
    'payment_rejected' => 'Paiement rejeté',
    'teacher_approved' => 'Enseignant approuvé',
    'teacher_rejected' => 'Enseignant rejeté',
    'lesson_added' => 'Nouvelle leçon',
    'quiz_added' => 'Nouveau quiz',
    'live_session_scheduled' => 'Session live programmée',
    'live_session_reminder' => 'Rappel session live',
    'premium_expired' => 'Premium expiré',
    'info' => 'Information',
    'general' => 'Notification générale'
];

require_once 'includes/header.php';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détail de la notification - Julia Center</title>
    
    <style>
    /* ===== CLEAN NOTIFICATION DETAIL STYLES ===== */
    
    .notification-page {
        min-height: 100vh;
        background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        padding: 2rem 0;
    }
    
    .notification-container {
        max-width: 800px;
        margin: 0 auto;
        padding: 0 1rem;
    }
    
    .notification-card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        overflow: hidden;
        margin-bottom: 2rem;
    }
    
    /* Header Section */
    .notification-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 2rem;
        text-align: center;
        position: relative;
    }
    
    .notification-icon {
        width: 60px;
        height: 60px;
        background: rgba(255,255,255,0.2);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1rem;
        font-size: 1.5rem;
    }
    
    .notification-title {
        font-size: 1.5rem;
        font-weight: 600;
        margin: 0 0 0.5rem 0;
        line-height: 1.3;
    }
    
    .notification-time {
        opacity: 0.9;
        font-size: 0.95rem;
    }
    
    /* Content Section */
    .notification-body {
        padding: 2rem;
    }
    
    .notification-message {
        background: #f8f9fa;
        border-left: 4px solid #667eea;
        padding: 1.5rem;
        border-radius: 8px;
        margin-bottom: 2rem;
    }
    
    .message-label {
        font-weight: 600;
        color: #667eea;
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .message-text {
        color: #495057;
        line-height: 1.6;
        margin: 0;
    }
    
    /* Details Grid */
    .notification-details {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin: 2rem 0;
    }
    
    .detail-item {
        background: #fff;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        padding: 1rem;
        text-align: center;
    }
    
    .detail-label {
        font-size: 0.8rem;
        color: #6c757d;
        text-transform: uppercase;
        font-weight: 600;
        margin-bottom: 0.5rem;
    }
    
    .detail-value {
        font-weight: 500;
        color: #212529;
        word-wrap: break-word;
    }
    
    .status-badge {
        display: inline-block;
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 600;
    }
    
    .status-read {
        background: #d4edda;
        color: #155724;
    }
    
    .status-unread {
        background: #fff3cd;
        color: #856404;
    }
    
    /* Related Data */
    .related-data {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 8px;
        padding: 1.5rem;
        margin: 2rem 0;
    }
    
    .related-title {
        font-weight: 600;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .related-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
    }
    
    .related-item p {
        margin: 0 0 0.75rem 0;
        opacity: 0.95;
        line-height: 1.4;
    }
    
    .related-item strong {
        opacity: 0.8;
        font-weight: 500;
    }
    
    /* Action Buttons */
    .notification-actions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-top: 2rem;
        padding-top: 2rem;
        border-top: 1px solid #e9ecef;
    }
    
    .action-btn {
        padding: 0.75rem 1rem;
        border-radius: 8px;
        text-decoration: none;
        text-align: center;
        font-weight: 500;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        border: none;
        cursor: pointer;
    }
    
    .btn-primary {
        background: #667eea;
        color: white;
    }
    
    .btn-success {
        background: #28a745;
        color: white;
    }
    
    .btn-info {
        background: #17a2b8;
        color: white;
    }
    
    .btn-warning {
        background: #ffc107;
        color: #212529;
    }
    
    .btn-outline {
        background: transparent;
        color: #667eea;
        border: 1px solid #667eea;
    }
    
    .action-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        text-decoration: none;
        color: inherit;
    }
    
    .btn-outline:hover {
        background: #667eea;
        color: white;
    }
    
    /* Breadcrumb */
    .page-breadcrumb {
        margin-bottom: 2rem;
    }
    
    .breadcrumb {
        background: transparent;
        padding: 0;
        margin: 0;
        display: flex;
        gap: 0.5rem;
        align-items: center;
        flex-wrap: wrap;
    }
    
    .breadcrumb-item {
        color: #6c757d;
    }
    
    .breadcrumb-item a {
        color: #667eea;
        text-decoration: none;
    }
    
    .breadcrumb-item a:hover {
        text-decoration: underline;
    }
    
    .breadcrumb-item.active {
        color: #495057;
        font-weight: 500;
    }
    
    /* Responsive Design */
    @media (max-width: 768px) {
        .notification-page {
            padding: 1rem 0;
        }
        
        .notification-container {
            padding: 0 0.5rem;
        }
        
        .notification-header {
            padding: 1.5rem 1rem;
        }
        
        .notification-title {
            font-size: 1.3rem;
        }
        
        .notification-body {
            padding: 1.5rem 1rem;
        }
        
        .notification-details {
            grid-template-columns: 1fr;
            gap: 0.75rem;
        }
        
        .related-grid {
            grid-template-columns: 1fr;
        }
        
        .notification-actions {
            grid-template-columns: 1fr;
            gap: 0.75rem;
        }
    }
    
    @media (max-width: 480px) {
        .notification-header {
            padding: 1rem;
        }
        
        .notification-title {
            font-size: 1.2rem;
        }
        
        .notification-body {
            padding: 1rem;
        }
        
        .notification-message {
            padding: 1rem;
        }
        
        .related-data {
            padding: 1rem;
        }
    }
    
    /* Loading and Animation */
    .notification-card {
        animation: slideUp 0.4s ease-out;
    }
    
    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    </style>
</head>

<body>
    <div class="notification-page">
        <div class="notification-container">
            
            <!-- Breadcrumb -->
            <div class="page-breadcrumb">
                <nav class="breadcrumb">
                    <span class="breadcrumb-item">
                        <a href="<?= $user_role === 'student' ? 'student_dashboard.php' : ($user_role === 'teacher' ? 'teacher/index.php' : 'manager/index.php') ?>">
                            <i class="fas fa-home"></i> Tableau de bord
                        </a>
                    </span>
                    <span class="breadcrumb-item">
                        <i class="fas fa-chevron-right"></i>
                    </span>
                    <span class="breadcrumb-item">
                        <a href="notifications-page.php">
                            <i class="fas fa-bell"></i> Notifications
                        </a>
                    </span>
                    <span class="breadcrumb-item">
                        <i class="fas fa-chevron-right"></i>
                    </span>
                    <span class="breadcrumb-item active">Détail</span>
                </nav>
            </div>

            <!-- Main Notification Card -->
            <div class="notification-card">
                
                <!-- Header -->
                <div class="notification-header">
                    <div class="notification-icon">
                        <i class="<?= $icon_data['icon'] ?>"></i>
                    </div>
                    <h1 class="notification-title"><?= htmlspecialchars($notification['title']) ?></h1>
                    <div class="notification-time">
                        <i class="fas fa-clock"></i>
                        <?= formatNotificationTime($notification['created_at']) ?>
                    </div>
                </div>

                <!-- Body -->
                <div class="notification-body">
                    
                    <!-- Message -->
                    <div class="notification-message">
                        <div class="message-label">
                            <i class="fas fa-comment-alt"></i>
                            Message
                        </div>
                        <p class="message-text"><?= nl2br(htmlspecialchars($notification['message'])) ?></p>
                    </div>

                    <!-- Details Grid -->
                    <div class="notification-details">
                        <div class="detail-item">
                            <div class="detail-label">Type</div>
                            <div class="detail-value">
                                <?= $type_names[$notification['type']] ?? 'Type inconnu' ?>
                            </div>
                        </div>
                        
                        <div class="detail-item">
                            <div class="detail-label">Référence</div>
                            <div class="detail-value">#<?= $notification['id'] ?></div>
                        </div>
                        
                        <div class="detail-item">
                            <div class="detail-label">Date de création</div>
                            <div class="detail-value">
                                <?= date('d/m/Y à H:i', strtotime($notification['created_at'])) ?>
                            </div>
                        </div>
                        
                        <div class="detail-item">
                            <div class="detail-label">Statut</div>
                            <div class="detail-value">
                                <span class="status-badge <?= $notification['is_read'] ? 'status-read' : 'status-unread' ?>">
                                    <i class="fas fa-<?= $notification['is_read'] ? 'check' : 'eye' ?>"></i>
                                    <?= $notification['is_read'] ? 'Lue' : 'Non lue' ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Related Data -->
                    <?php if ($related_data): ?>
                    <div class="related-data">
                        <div class="related-title">
                            <i class="fas fa-link"></i>
                            Informations liées
                        </div>
                        
                        <div class="related-grid">
                            <?php if ($notification['type'] === 'payment_request' || $notification['type'] === 'payment_approved' || $notification['type'] === 'payment_rejected'): ?>
                                <div class="related-item">
                                    <p><strong>Montant :</strong> <?= number_format($related_data['amount'], 0, ',', ' ') ?> TND</p>
                                    <p><strong>Statut :</strong> 
                                        <?php
                                        $status_text = [
                                            'pending' => 'En attente',
                                            'approved' => 'Approuvé',
                                            'rejected' => 'Rejeté'
                                        ];
                                        echo $status_text[$related_data['status']] ?? $related_data['status'];
                                        ?>
                                    </p>
                                </div>
                                <div class="related-item">
                                    <p><strong>Numéro D17 :</strong> <?= htmlspecialchars($related_data['phone_number']) ?></p>
                                    <p><strong>Demande créée :</strong> <?= date('d/m/Y à H:i', strtotime($related_data['created_at'])) ?></p>
                                </div>
                            <?php elseif (in_array($notification['type'], ['exercise_message', 'exercise_meeting'])): ?>
                                <div class="related-item">
                                    <p><strong>Exercice :</strong> <?= htmlspecialchars($related_data['exercise_title']) ?></p>
                                    <p><strong>Étudiant :</strong> <?= htmlspecialchars($related_data['student_name']) ?></p>
                                </div>
                                <div class="related-item">
                                    <p><strong>Soumission :</strong> #<?= $related_data['id'] ?></p>
                                    <p><strong>Date :</strong> <?= date('d/m/Y à H:i', strtotime($related_data['submitted_at'])) ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Action Buttons -->
                    <div class="notification-actions">
                        
                        <?php
                        // Specific actions based on notification type
                        switch ($notification['type']) {
                            case 'payment_request':
                                if ($user_role === 'manager' || $user_role === 'admin') {
                                    echo '<a href="manager/payment-requests.php?highlight=' . $notification['related_id'] . '" class="action-btn btn-primary">';
                                    echo '<i class="fas fa-cogs"></i> Gérer la demande</a>';
                                }
                                break;
                            
                            case 'payment_approved':
                            case 'payment_rejected':
                                echo '<a href="payment-status.php" class="action-btn btn-success">';
                                echo '<i class="fas fa-credit-card"></i> Voir mes paiements</a>';
                                break;
                            
                            case 'exercise_message':
                            case 'exercise_meeting':
                                if ($related_data) {
                                    echo '<a href="exercise-chat-fixed.php?submission_id=' . $notification['related_id'] . '" class="action-btn btn-info">';
                                    echo '<i class="fas fa-comments"></i> Ouvrir la conversation</a>';
                                }
                                break;
                            
                            case 'lesson_added':
                                echo '<a href="subjects.php" class="action-btn btn-success">';
                                echo '<i class="fas fa-book"></i> Voir les leçons</a>';
                                break;
                                
                            case 'quiz_added':
                                echo '<a href="exercises.php" class="action-btn btn-warning">';
                                echo '<i class="fas fa-question-circle"></i> Voir les exercices</a>';
                                break;
                                
                            case 'live_session_scheduled':
                            case 'live_session_reminder':
                                echo '<a href="live-sessions.php" class="action-btn btn-info">';
                                echo '<i class="fas fa-video"></i> Sessions Live</a>';
                                break;
                                
                            case 'premium_expired':
                                echo '<a href="payment-request.php" class="action-btn btn-warning">';
                                echo '<i class="fas fa-crown"></i> Renouveler Premium</a>';
                                break;
                        }
                        ?>
                        
                        <!-- Universal actions -->
                        <a href="contact.php" class="action-btn btn-outline">
                            <i class="fas fa-headset"></i> Support
                        </a>
                        
                        <a href="notifications-page.php" class="action-btn btn-outline">
                            <i class="fas fa-arrow-left"></i> Retour
                        </a>
                        
                        <?php if (!$notification['is_read']): ?>
                        <button class="action-btn btn-success" onclick="markAsRead(<?= $notification['id'] ?>)">
                            <i class="fas fa-check"></i> Marquer comme lue
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    function markAsRead(notificationId) {
        fetch('api/mark-notification-read.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ notification_id: notificationId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Notification marquée comme lue', 'success');
                setTimeout(() => {
                    location.reload();
                }, 1000);
            } else {
                showToast('Erreur lors du marquage', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('Erreur de connexion', 'error');
        });
    }

    function showToast(message, type) {
        // Simple toast implementation
        const toast = document.createElement('div');
        toast.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: ${type === 'success' ? '#28a745' : '#dc3545'};
            color: white;
            padding: 1rem 1.5rem;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 9999;
            animation: slideIn 0.3s ease-out;
        `;
        toast.textContent = message;
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease-out';
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 300);
        }, 3000);
    }
    
    // Add CSS for toast animations
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
    `;
    document.head.appendChild(style);

    // Handle notification context
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const context = urlParams.get('context');
        const enhanced = urlParams.get('enhanced') === 'true';
        
        if (context || enhanced) {
            // Add subtle highlight effect for context navigation
            document.querySelector('.notification-card').style.boxShadow = '0 4px 20px rgba(102, 126, 234, 0.15)';
        }
    });
    </script>
</body>
</html>

<?php require_once 'includes/footer.php'; ?>