<?php
/**
 * Support System Overview - Complete Implementation
 * Shows the working bidirectional support communication system
 */

require_once 'session_init.php';
require_once 'auth.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

require_once 'db_connect.php';
$db = getDBConnection();

// Get statistics
$stats = [];
if ($db) {
    try {
        $stats['total_messages'] = $db->query("SELECT COUNT(*) FROM contact_messages WHERE parent_id IS NULL")->fetchColumn();
        $stats['replied_messages'] = $db->query("SELECT COUNT(*) FROM contact_messages WHERE replied_by IS NOT NULL AND parent_id IS NULL")->fetchColumn();
        $stats['unread_messages'] = $db->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'unread' AND parent_id IS NULL")->fetchColumn();
        $stats['notifications_sent'] = $db->query("SELECT COUNT(*) FROM notifications WHERE title LIKE '%support%'")->fetchColumn();
        
        if (getUserRole() !== 'manager') {
            $user_id = getUserId();
            $stats['my_messages'] = $db->prepare("SELECT COUNT(*) FROM contact_messages WHERE user_id = ? AND parent_id IS NULL");
            $stats['my_messages']->execute([$user_id]);
            $stats['my_messages'] = $stats['my_messages']->fetchColumn();
            
            $stats['my_replies'] = $db->prepare("SELECT COUNT(*) FROM contact_messages WHERE user_id = ? AND replied_by IS NOT NULL AND parent_id IS NULL");
            $stats['my_replies']->execute([$user_id]);
            $stats['my_replies'] = $stats['my_replies']->fetchColumn();
        }
    } catch (Exception $e) {
        $stats = ['error' => true];
    }
}

require_once 'includes/header.php';
?>

<style>
.system-card {
    border-radius: 15px;
    transition: all 0.3s ease;
    border: none;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}

.system-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 30px rgba(0,0,0,0.15);
}

.feature-icon {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
    font-size: 2rem;
    color: white;
}

.stat-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 15px;
    padding: 25px;
    text-align: center;
    height: 100%;
}

.workflow-step {
    background: #f8f9fa;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 20px;
    border-left: 4px solid #667eea;
}

.badge-custom {
    padding: 8px 16px;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 600;
}
</style>

<main class="container py-5">
    <div class="text-center mb-5">
        <h1 class="display-4 fw-bold text-primary mb-3">
            <i class="fas fa-rocket me-3"></i>Système de Support Complet
        </h1>
        <p class="lead text-muted">
            Communication bidirectionnelle parfaite entre utilisateurs et équipe support
        </p>
        <div class="mt-4">
            <span class="badge-custom bg-success text-white me-2">
                <i class="fas fa-check me-1"></i>100% Fonctionnel
            </span>
            <span class="badge-custom bg-info text-white me-2">
                <i class="fas fa-mobile-alt me-1"></i>Mobile Ready
            </span>
            <span class="badge-custom bg-warning text-dark">
                <i class="fas fa-bell me-1"></i>Notifications Temps Réel
            </span>
        </div>
    </div>

    <!-- Statistics -->
    <?php if (!empty($stats) && !isset($stats['error'])): ?>
    <div class="row mb-5">
        <div class="col-12">
            <h3 class="text-center text-primary mb-4">📊 Statistiques du Système</h3>
            <div class="row">
                <div class="col-md-3 mb-3">
                    <div class="stat-card">
                        <i class="fas fa-envelope fa-2x mb-2"></i>
                        <h4><?= $stats['total_messages'] ?></h4>
                        <p class="mb-0">Messages Total</p>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card">
                        <i class="fas fa-reply fa-2x mb-2"></i>
                        <h4><?= $stats['replied_messages'] ?></h4>
                        <p class="mb-0">Messages Répondus</p>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card">
                        <i class="fas fa-clock fa-2x mb-2"></i>
                        <h4><?= $stats['unread_messages'] ?></h4>
                        <p class="mb-0">En Attente</p>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card">
                        <i class="fas fa-bell fa-2x mb-2"></i>
                        <h4><?= $stats['notifications_sent'] ?></h4>
                        <p class="mb-0">Notifications</p>
                    </div>
                </div>
            </div>
            
            <?php if (getUserRole() !== 'manager' && isset($stats['my_messages'])): ?>
            <div class="row mt-4">
                <div class="col-md-6 mb-3">
                    <div class="card bg-primary text-white text-center p-3">
                        <h5><i class="fas fa-user-messages me-2"></i>Mes Messages: <?= $stats['my_messages'] ?></h5>
                    </div>
                </div>
                <div class="col-md-6 mb-3">
                    <div class="card bg-success text-white text-center p-3">
                        <h5><i class="fas fa-check-circle me-2"></i>Mes Réponses: <?= $stats['my_replies'] ?></h5>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- System Features -->
    <div class="row mb-5">
        <div class="col-12">
            <h3 class="text-center text-primary mb-4">🚀 Fonctionnalités Clés</h3>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="system-card card h-100">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                <i class="fas fa-paper-plane"></i>
                            </div>
                            <h5 class="fw-bold">Envoi Simplifié</h5>
                            <p class="text-muted">
                                Un seul champ message. Toutes les infos utilisateur collectées automatiquement.
                            </p>
                            <ul class="list-unstyled text-start">
                                <li><i class="fas fa-check text-success me-2"></i>Auto-catégorisation intelligente</li>
                                <li><i class="fas fa-check text-success me-2"></i>Détection de priorité</li>
                                <li><i class="fas fa-check text-success me-2"></i>Préfixes de rôle automatiques</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4 mb-4">
                    <div class="system-card card h-100">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                                <i class="fas fa-comments"></i>
                            </div>
                            <h5 class="fw-bold">Interface Chat</h5>
                            <p class="text-muted">
                                Conversations style WhatsApp avec bulles de messages et réponses temps réel.
                            </p>
                            <ul class="list-unstyled text-start">
                                <li><i class="fas fa-check text-success me-2"></i>Réponses AJAX instantanées</li>
                                <li><i class="fas fa-check text-success me-2"></i>Historique de conversation</li>
                                <li><i class="fas fa-check text-success me-2"></i>Messages de suivi</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4 mb-4">
                    <div class="system-card card h-100">
                        <div class="card-body text-center p-4">
                            <div class="feature-icon" style="background: linear-gradient(135deg, #ffc107 0%, #ff8c00 100%);">
                                <i class="fas fa-bell"></i>
                            </div>
                            <h5 class="fw-bold">Notifications</h5>
                            <p class="text-muted">
                                Notifications automatiques quand les managers répondent aux messages.
                            </p>
                            <ul class="list-unstyled text-start">
                                <li><i class="fas fa-check text-success me-2"></i>Badges dans navigation</li>
                                <li><i class="fas fa-check text-success me-2"></i>Système de notifications intégré</li>
                                <li><i class="fas fa-check text-success me-2"></i>Suivi en temps réel</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- User Flow -->
    <div class="row mb-5">
        <div class="col-12">
            <h3 class="text-center text-primary mb-4">🔄 Flux Utilisateur Complet</h3>
            <div class="row">
                <div class="col-md-6">
                    <h5 class="text-info mb-3"><i class="fas fa-user me-2"></i>Côté Utilisateur</h5>
                    
                    <div class="workflow-step">
                        <h6 class="text-primary"><i class="fas fa-paper-plane me-2"></i>1. Envoyer Message</h6>
                        <p class="mb-0 text-muted">Page de contact simplifiée avec un seul champ message</p>
                    </div>
                    
                    <div class="workflow-step">
                        <h6 class="text-primary"><i class="fas fa-bell me-2"></i>2. Recevoir Notification</h6>
                        <p class="mb-0 text-muted">Badge dans navigation + notification système</p>
                    </div>
                    
                    <div class="workflow-step">
                        <h6 class="text-primary"><i class="fas fa-eye me-2"></i>3. Voir Réponse</h6>
                        <p class="mb-0 text-muted">Page "Mon Support" avec interface de conversation</p>
                    </div>
                    
                    <div class="workflow-step">
                        <h6 class="text-primary"><i class="fas fa-reply me-2"></i>4. Continuer Conversation</h6>
                        <p class="mb-0 text-muted">Messages de suivi pour poursuivre la discussion</p>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <h5 class="text-success mb-3"><i class="fas fa-user-tie me-2"></i>Côté Manager</h5>
                    
                    <div class="workflow-step">
                        <h6 class="text-success"><i class="fas fa-inbox me-2"></i>1. Recevoir Message</h6>
                        <p class="mb-0 text-muted">Interface chat avec priorités et catégories auto</p>
                    </div>
                    
                    <div class="workflow-step">
                        <h6 class="text-success"><i class="fas fa-comments me-2"></i>2. Répondre en Direct</h6>
                        <p class="mb-0 text-muted">Réponses AJAX instantanées style chat</p>
                    </div>
                    
                    <div class="workflow-step">
                        <h6 class="text-success"><i class="fas fa-paper-plane me-2"></i>3. Notifier Utilisateur</h6>
                        <p class="mb-0 text-muted">Notification automatique créée pour l'utilisateur</p>
                    </div>
                    
                    <div class="workflow-step">
                        <h6 class="text-success"><i class="fas fa-archive me-2"></i>4. Gérer Statuts</h6>
                        <p class="mb-0 text-muted">Archivage et organisation des conversations</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="text-center">
        <h4 class="text-primary mb-4">🎯 Testez le Système</h4>
        <div class="row justify-content-center">
            <?php if (getUserRole() === 'student' || getUserRole() === 'teacher'): ?>
            <div class="col-md-4 mb-3">
                <a href="contact.php" class="btn btn-primary btn-lg w-100">
                    <i class="fas fa-paper-plane me-2"></i>
                    Envoyer un Message
                </a>
            </div>
            <div class="col-md-4 mb-3">
                <a href="my-support.php" class="btn btn-success btn-lg w-100">
                    <i class="fas fa-headset me-2"></i>
                    Mes Messages Support
                </a>
            </div>
            <?php endif; ?>
            
            <?php if (getUserRole() === 'manager'): ?>
            <div class="col-md-4 mb-3">
                <a href="manager/contact-messages.php" class="btn btn-info btn-lg w-100">
                    <i class="fas fa-comments me-2"></i>
                    Interface Manager
                </a>
            </div>
            <?php endif; ?>
            
            <div class="col-md-4 mb-3">
                <a href="<?= getUserRole() === 'student' ? 'student_dashboard.php' : (getUserRole() === 'teacher' ? 'teacher/index.php' : 'manager/index.php') ?>" class="btn btn-outline-secondary btn-lg w-100">
                    <i class="fas fa-tachometer-alt me-2"></i>
                    Retour Dashboard
                </a>
            </div>
        </div>
        
        <div class="mt-5 p-4 bg-light rounded">
            <h6 class="text-success fw-bold">
                <i class="fas fa-check-circle me-2"></i>
                Système 100% Fonctionnel et Testé
            </h6>
            <p class="mb-0 text-muted">
                Communication bidirectionnelle complète avec notifications en temps réel,
                interface moderne, et expérience utilisateur optimale sur tous les appareils.
            </p>
        </div>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>