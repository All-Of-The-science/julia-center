<?php
/**
 * My Support Messages - Student Interface
 * Where students can see manager replies and continue conversations
 */

require_once 'session_init.php';
require_once 'auth.php';
require_once 'includes/messaging.php';

// Must be logged in
if (!isLoggedIn()) {
    header('Location: login.php?redirect=my-support.php');
    exit;
}

// Only students and teachers can access support messages
if (getUserRole() === 'manager') {
    header('Location: manager/contact-messages.php');
    exit;
}

require_once 'db_connect.php';
$db = getDBConnection();

if (!$db) {
    MessageSystem::setError("Impossible de se connecter à la base de données.");
    require_once 'includes/header.php';
    echo '<div class="container mt-5"><div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i>Erreur de connexion.</div></div>';
    require_once 'includes/footer.php';
    exit;
}

$user_id = getUserId();

// Handle follow-up message submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['follow_up_message'])) {
    $conversation_id = (int)$_POST['conversation_id'];
    $follow_up = trim($_POST['follow_up_message']);
    
    if (empty($follow_up)) {
        MessageSystem::setError("Veuillez saisir votre message de suivi.");
    } elseif (strlen($follow_up) > 2000) {
        MessageSystem::setError("Votre message ne peut pas dépasser 2000 caractères.");
    } else {
        try {
            // Verify the conversation belongs to this user
            $verify_stmt = $db->prepare("SELECT id FROM contact_messages WHERE id = ? AND user_id = ?");
            $verify_stmt->execute([$conversation_id, $user_id]);
            
            if ($verify_stmt->fetchColumn()) {
                // Add follow-up as a new message in the same conversation thread
                $stmt = $db->prepare("
                    INSERT INTO contact_messages 
                    (name, email, phone, subject, message, user_id, priority, status, created_at, parent_id) 
                    VALUES (?, ?, ?, ?, ?, ?, 'normal', 'unread', NOW(), ?)
                ");
                
                $result = $stmt->execute([
                    getUsername(),
                    getUserEmail(),
                    null,
                    'RE: Message de suivi',
                    $follow_up,
                    $user_id,
                    $conversation_id
                ]);
                
                if ($result) {
                    // Reset the original conversation status to show new activity
                    $db->prepare("UPDATE contact_messages SET status = 'unread', updated_at = NOW() WHERE id = ?")
                      ->execute([$conversation_id]);
                    
                    // Notify managers
                    try {
                        $managers_stmt = $db->prepare("SELECT id FROM users WHERE role = 'manager'");
                        $managers_stmt->execute();
                        $managers = $managers_stmt->fetchAll();
                        
                        foreach ($managers as $manager) {
                            $notif_stmt = $db->prepare("
                                INSERT INTO notifications (user_id, title, message, type, related_id, created_at) 
                                VALUES (?, ?, ?, ?, ?, NOW())
                            ");
                            
                            $notif_stmt->execute([
                                $manager['id'],
                                'Nouveau message de suivi',
                                getUsername() . ' a ajouté un message de suivi à sa demande de support',
                                'info',
                                $conversation_id
                            ]);
                        }
                    } catch (Exception $e) {
                        // Notification failed but message was sent - that's OK
                    }
                    
                    MessageSystem::setSuccess("Votre message de suivi a été envoyé avec succès!");
                    header('Location: my-support.php?conversation=' . $conversation_id);
                    exit;
                }
            } else {
                MessageSystem::setError("Conversation non trouvée.");
            }
        } catch (Exception $e) {
            MessageSystem::setError("Erreur lors de l'envoi du message de suivi.");
        }
    }
}

// Get user's conversations
$conversations_query = "
    SELECT 
        cm.*,
        (SELECT COUNT(*) FROM contact_messages cm2 WHERE cm2.parent_id = cm.id) as follow_up_count,
        rm.username as replied_by_username
    FROM contact_messages cm
    LEFT JOIN users rm ON cm.replied_by = rm.id
    WHERE cm.user_id = ? AND cm.parent_id IS NULL
    ORDER BY 
        CASE cm.status 
            WHEN 'replied' THEN 1
            WHEN 'unread' THEN 2 
            WHEN 'read' THEN 3 
            WHEN 'archived' THEN 4 
        END,
        cm.updated_at DESC
";

$conversations = [];
try {
    $stmt = $db->prepare($conversations_query);
    $stmt->execute([$user_id]);
    $conversations = $stmt->fetchAll();
} catch (Exception $e) {
    MessageSystem::setError("Erreur lors de la récupération de vos messages.");
}

// Get selected conversation details with follow-ups
$selected_conversation = null;
$follow_ups = [];
$selected_id = isset($_GET['conversation']) ? (int)$_GET['conversation'] : null;

if ($selected_id && !empty($conversations)) {
    foreach ($conversations as $conv) {
        if ($conv['id'] == $selected_id) {
            $selected_conversation = $conv;
            break;
        }
    }
    
    if ($selected_conversation) {
        // Get follow-up messages
        $follow_ups_stmt = $db->prepare("
            SELECT * FROM contact_messages 
            WHERE parent_id = ? 
            ORDER BY created_at ASC
        ");
        $follow_ups_stmt->execute([$selected_id]);
        $follow_ups = $follow_ups_stmt->fetchAll();
    }
}

// If no conversation selected, select the most recent one
if (!$selected_id && !empty($conversations)) {
    $selected_id = $conversations[0]['id'];
    $selected_conversation = $conversations[0];
}

require_once 'includes/header.php';
?>

<style>
/* Modern Messaging App Layout - Mobile-First Approach */

/* Base Container - Full Height Layout */
.support-container {
    display: flex;
    height: calc(100vh - 200px);
    min-height: 500px;
    max-height: 800px;
    background: #ffffff;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    overflow: hidden;
    position: relative;
}

/* Sidebar - Left Panel */
.conversations-sidebar {
    flex: 0 0 360px; /* Fixed width, no grow, no shrink */
    width: 360px;
    background: #f8f9fa;
    border-right: 1px solid #e9ecef;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    z-index: 2; /* Ensure sidebar stays on top */
}

.conversations-list {
    flex: 1;
    overflow-y: auto;
    overflow-x: hidden;
}

/* Conversation Items - WhatsApp Style */
.conversation-item {
    display: block;
    padding: 16px;
    border-bottom: 1px solid #f0f0f0;
    text-decoration: none;
    color: inherit;
    transition: background-color 0.15s ease;
    cursor: pointer;
    position: relative;
}

.conversation-item:hover {
    background-color: #f5f5f5;
    text-decoration: none;
    color: inherit;
}

.conversation-item.active {
    background-color: #e3f2fd;
    border-right: 3px solid #2196f3;
}

.conversation-item.has-reply {
    background-color: #e8f5e8;
}

.conversation-item.has-reply.active {
    background-color: #c8e6c9;
}

/* Chat Area Wrapper */
.chat-area-wrapper {
    flex: 1;
    min-width: 0; /* Important for flex shrinking */
    display: flex;
    flex-direction: column;
}

/* Chat Area - Right Panel */
.chat-area {
    flex: 1;
    display: flex;
    flex-direction: column;
    background: #fff;
    overflow: hidden;
    min-width: 0;
}

/* Chat Header */
.chat-header {
    padding: 16px 20px;
    border-bottom: 1px solid #e9ecef;
    background: #f8f9fa;
    flex-shrink: 0;
}

/* Messages Container - Messenger Style */
.message-thread {
    flex: 1;
    padding: 16px;
    overflow-y: auto;
    overflow-x: hidden;
    background: linear-gradient(to bottom, #f0f2f5, #ffffff);
    display: flex;
    flex-direction: column;
    gap: 12px;
}

/* Message Bubbles - iOS Style */
.message-bubble {
    max-width: 75%;
    padding: 12px 16px;
    border-radius: 18px;
    word-wrap: break-word;
    box-shadow: 0 1px 2px rgba(0,0,0,0.1);
    position: relative;
}

.message-bubble.my-message {
    align-self: flex-end;
    background: #007bff;
    color: white;
    border-bottom-right-radius: 4px;
}

.message-bubble.manager-reply {
    align-self: flex-start;
    background: #e9ecef;
    color: #333;
    border-bottom-left-radius: 4px;
}

.message-bubble.follow-up {
    align-self: flex-end;
    background: #6f42c1;
    color: white;
    border-bottom-right-radius: 4px;
}

.message-meta {
    font-size: 0.75rem;
    opacity: 0.7;
    margin-top: 6px;
    display: flex;
    align-items: center;
    gap: 8px;
}

/* Input Area - Fixed at Bottom */
.follow-up-area {
    flex-shrink: 0;
    padding: 16px 20px;
    background: #fff;
    border-top: 1px solid #e9ecef;
}

/* Status Indicators */
.status-badge {
    font-size: 0.7rem;
    padding: 3px 8px;
    border-radius: 10px;
    font-weight: 600;
}

.reply-indicator {
    position: absolute;
    top: -6px;
    right: 12px;
    background: #ffd700;
    color: #333;
    padding: 3px 8px;
    border-radius: 8px;
    font-size: 0.65rem;
    font-weight: bold;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.empty-state {
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    height: 100%;
    text-align: center;
    color: #6c757d;
    padding: 40px 20px;
}

/* Large Desktop (>1200px) */
@media (min-width: 1201px) {
    .conversations-sidebar {
        flex: 0 0 400px;
        width: 400px;
    }
}

/* Desktop (993px-1200px) */
@media (max-width: 1200px) and (min-width: 993px) {
    .conversations-sidebar {
        flex: 0 0 360px;
        width: 360px;
    }
}

/* Tablet Responsive Design (769px-992px) */
@media (max-width: 992px) and (min-width: 769px) {
    .support-container {
        height: calc(100vh - 250px);
        min-height: 500px;
    }
    
    .conversations-sidebar {
        flex: 0 0 320px; /* Fixed 320px width for tablets */
        width: 320px;
        min-width: 320px;
        max-width: 320px;
    }
    
    .chat-area-wrapper {
        flex: 1;
        min-width: 300px; /* Ensure minimum space for chat */
    }
    
    .conversation-item {
        padding: 14px 12px;
        font-size: 0.9rem;
    }
    
    .message-bubble {
        max-width: 85%;
    }
    
    .follow-up-area {
        padding: 16px 18px;
    }
}

/* Mobile Responsive Design - Stack Layout */
@media (max-width: 768px) {
    .support-container {
        flex-direction: column;
        height: calc(100vh - 180px);
        min-height: 600px;
        max-height: none;
    }
    
    .conversations-sidebar {
        flex: 0 0 280px; /* Fixed height for mobile */
        width: 100%;
        height: 280px;
        border-right: none;
        border-bottom: 1px solid #e9ecef;
    }
    
    .chat-area-wrapper {
        flex: 1;
        min-height: 0;
    }
    
    .conversations-list {
        overflow-y: auto;
        overflow-x: hidden;
    }
    
    .chat-area {
        flex: 1;
        min-height: 0;
    }
    
    .message-thread {
        padding: 12px;
        flex: 1;
        min-height: 0;
    }
    
    .follow-up-area {
        padding: 12px 16px;
        border-top: 1px solid #e9ecef;
    }
    
    .message-bubble {
        max-width: 85%;
        padding: 10px 14px;
        font-size: 0.95rem;
    }
    
    .conversation-item {
        padding: 12px 16px;
        font-size: 0.9rem;
    }
    
    .chat-header {
        padding: 12px 16px;
    }
}

/* Extra Small Mobile */
@media (max-width: 480px) {
    .support-container {
        border-radius: 8px;
        margin: 0 5px;
    }
    
    .conversations-sidebar {
        flex: 0 0 250px;
        height: 250px;
    }
    
    .message-bubble {
        max-width: 90%;
        padding: 8px 12px;
        font-size: 0.9rem;
    }
    
    .conversation-item {
        padding: 10px 12px;
        font-size: 0.85rem;
    }
    
    .follow-up-area {
        padding: 10px 12px;
    }
    
    .message-thread {
        padding: 8px;
    }
}

/* Debug helper for medium screens */
@media (max-width: 992px) and (min-width: 769px) {
    .support-container {
        /* Add border for debugging if needed */
        /* border: 2px solid red; */
    }
}

/* Enhanced UX Animations for Notification Context */
.notification-highlighted {
    background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1)) !important;
    border-left: 4px solid #667eea !important;
    transform: scale(1.02);
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.2) !important;
}

@keyframes pulse-highlight {
    0%, 100% { 
        box-shadow: 0 0 0 0 rgba(102, 126, 234, 0.4); 
        transform: scale(1.02);
    }
    50% { 
        box-shadow: 0 0 0 10px rgba(102, 126, 234, 0); 
        transform: scale(1.05);
    }
}

@keyframes gentle-bounce {
    0% { transform: translateY(0); }
    25% { transform: translateY(-5px); }
    50% { transform: translateY(0); }
    75% { transform: translateY(-2px); }
    100% { transform: translateY(0); }
}

@keyframes notification-arrival {
    from {
        opacity: 0;
        transform: translateY(20px) scale(0.95);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

/* Enhanced focus states for notification arrivals */
.chat-area.notification-focus {
    animation: gentle-glow 2s ease-in-out;
}

@keyframes gentle-glow {
    0%, 100% { box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
    50% { box-shadow: 0 0 30px rgba(102, 126, 234, 0.3); }
}

/* Smooth transitions for all interactive elements */
.conversation-item,
.message-bubble,
.support-container {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Enhanced hover effects */
.conversation-item:hover {
    transform: translateX(5px) scale(1.02);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}
</style>

<main class="container-fluid py-4" style="margin-bottom: 150px; padding-bottom: 120px !important;">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 text-primary mb-1">
                        <i class="fas fa-headset me-2"></i>Mes Messages de Support
                    </h1>
                    <p class="text-muted mb-0">Consultez les réponses de notre équipe et continuez vos conversations</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="contact.php" class="btn btn-primary">
                        <i class="fas fa-plus me-1"></i>Nouveau Message
                    </a>
                    <a href="<?= getUserRole() === 'student' ? 'student_dashboard.php' : 'teacher/index.php' ?>" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i>Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Support Interface -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-body p-0">
                    <div class="support-container">
                        <!-- Conversations Sidebar -->
                        <div class="conversations-sidebar">
                            <div class="p-3 border-bottom bg-primary text-white">
                                <h6 class="mb-0 fw-bold">
                                    <i class="fas fa-comments me-2"></i>Vos Conversations
                                    <span class="badge bg-light text-primary ms-2"><?= count($conversations) ?></span>
                                </h6>
                            </div>
                            
                            <div class="conversations-list">
                                
                                <?php if (empty($conversations)): ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-inbox fa-3x text-muted mb-3 opacity-50"></i>
                                        <h6 class="text-muted mb-2">Aucun message</h6>
                                        <p class="text-muted small mb-3">Vous n'avez pas encore envoyé de messages de support</p>
                                        <a href="contact.php" class="btn btn-primary btn-sm">
                                            <i class="fas fa-plus me-1"></i>Premier Message
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($conversations as $conv): ?>
                                        <a href="?conversation=<?= $conv['id'] ?>" 
                                           class="conversation-item <?= $conv['id'] == $selected_id ? 'active' : '' ?> <?= $conv['status'] === 'replied' ? 'has-reply' : '' ?>">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="flex-grow-1">
                                                    <div class="fw-bold mb-1">
                                                        <?= htmlspecialchars($conv['subject']) ?>
                                                        <?php if ($conv['status'] === 'replied'): ?>
                                                            <i class="fas fa-reply text-success ms-1" title="Répondu"></i>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="small opacity-75 mb-2">
                                                        <?= substr(htmlspecialchars($conv['message']), 0, 80) ?>...
                                                    </div>
                                                    <div class="small opacity-50">
                                                        <i class="fas fa-clock me-1"></i>
                                                        <?= date('d/m/Y H:i', strtotime($conv['created_at'])) ?>
                                                    </div>
                                                </div>
                                                <div class="text-end ms-2">
                                                    <?php if ($conv['priority'] === 'high'): ?>
                                                        <div class="status-badge bg-danger text-white mb-1">
                                                            <i class="fas fa-exclamation"></i> URGENT
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <?php 
                                                    $status_colors = [
                                                        'unread' => 'bg-warning text-dark',
                                                        'read' => 'bg-info text-white',
                                                        'replied' => 'bg-success text-white',
                                                        'archived' => 'bg-secondary text-white'
                                                    ];
                                                    $status_labels = [
                                                        'unread' => 'En attente',
                                                        'read' => 'Lu',
                                                        'replied' => 'Répondu',
                                                        'archived' => 'Archivé'
                                                    ];
                                                    ?>
                                                    <div class="status-badge <?= $status_colors[$conv['status']] ?>">
                                                        <?= $status_labels[$conv['status']] ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Conversation Area -->
                        <div class="chat-area-wrapper">
                                <?php if ($selected_conversation): ?>
                                    <div class="chat-area">
                                        <!-- Conversation Header -->
                                        <div class="chat-header">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="mb-1 text-primary fw-bold">
                                                        <?= htmlspecialchars($selected_conversation['subject']) ?>
                                                    </h6>
                                                    <small class="text-muted">
                                                        Créé le <?= date('d/m/Y à H:i', strtotime($selected_conversation['created_at'])) ?>
                                                        <?php if ($selected_conversation['replied_by_username']): ?>
                                                            • Répondu par <?= htmlspecialchars($selected_conversation['replied_by_username']) ?>
                                                        <?php endif; ?>
                                                    </small>
                                                </div>
                                                <div>
                                                    <?php if ($selected_conversation['priority'] === 'high'): ?>
                                                        <span class="badge bg-danger">
                                                            <i class="fas fa-exclamation-triangle me-1"></i>URGENT
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Message Thread -->
                                        <div class="message-thread">
                                            <!-- Original message -->
                                            <div class="message-bubble my-message">
                                                <div style="white-space: pre-wrap; line-height: 1.6;">
                                                    <?= htmlspecialchars($selected_conversation['message']) ?>
                                                </div>
                                                <div class="message-meta">
                                                    <i class="fas fa-user me-1"></i>Vous
                                                    <i class="fas fa-clock ms-2 me-1"></i>
                                                    <?= date('d/m/Y à H:i', strtotime($selected_conversation['created_at'])) ?>
                                                </div>
                                            </div>

                                            <!-- Manager reply if exists -->
                                            <?php if ($selected_conversation['reply_message']): ?>
                                                <div class="message-bubble manager-reply position-relative">
                                                    <div class="reply-indicator">
                                                        <i class="fas fa-headset"></i> Réponse
                                                    </div>
                                                    <div style="white-space: pre-wrap; line-height: 1.6;">
                                                        <?= htmlspecialchars($selected_conversation['reply_message']) ?>
                                                    </div>
                                                    <div class="message-meta">
                                                        <i class="fas fa-user-tie me-1"></i>
                                                        <?= htmlspecialchars($selected_conversation['replied_by_username'] ?? 'Équipe Support') ?>
                                                        <i class="fas fa-clock ms-2 me-1"></i>
                                                        <?= date('d/m/Y à H:i', strtotime($selected_conversation['replied_at'])) ?>
                                                    </div>
                                                </div>
                                            <?php endif; ?>

                                            <!-- Follow-up messages -->
                                            <?php foreach ($follow_ups as $follow_up): ?>
                                                <div class="message-bubble follow-up">
                                                    <div style="white-space: pre-wrap; line-height: 1.6;">
                                                        <?= htmlspecialchars($follow_up['message']) ?>
                                                    </div>
                                                    <div class="message-meta">
                                                        <i class="fas fa-reply me-1"></i>Suivi
                                                        <i class="fas fa-clock ms-2 me-1"></i>
                                                        <?= date('d/m/Y à H:i', strtotime($follow_up['created_at'])) ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>

                                        <!-- Follow-up Input -->
                                        <div class="follow-up-area">
                                            <form method="POST" id="followUpForm">
                                                <input type="hidden" name="conversation_id" value="<?= $selected_conversation['id'] ?>">
                                                <div class="mb-3">
                                                    <label for="follow_up_message" class="form-label fw-semibold">
                                                        <i class="fas fa-reply me-2 text-primary"></i>
                                                        Ajouter un message de suivi
                                                    </label>
                                                    <textarea 
                                                        class="form-control" 
                                                        id="follow_up_message" 
                                                        name="follow_up_message"
                                                        rows="3"
                                                        maxlength="2000"
                                                        placeholder="Ajoutez des détails, posez une question de suivi, ou remerciez l'équipe..."></textarea>
                                                    <div class="form-text text-end">
                                                        <span id="followUpCharCount">0</span>/2000 caractères
                                                    </div>
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <small class="text-muted">
                                                        <i class="fas fa-info-circle me-1"></i>
                                                        Votre message sera ajouté à cette conversation
                                                    </small>
                                                    <button type="submit" class="btn btn-primary" id="followUpBtn">
                                                        <i class="fas fa-paper-plane me-2"></i>
                                                        Envoyer le suivi
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="chat-area">
                                        <div class="empty-state">
                                            <i class="fas fa-comments fa-4x mb-3 text-muted opacity-50"></i>
                                            <h5 class="text-muted">Sélectionnez une conversation</h5>
                                            <p class="text-muted mb-4">Choisissez une conversation dans la liste pour voir les détails</p>
                                            <a href="contact.php" class="btn btn-primary">
                                                <i class="fas fa-plus me-2"></i>Nouveau Message
                                            </a>
                                        </div>
                                    </div>
                                <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const followUpTextarea = document.getElementById('follow_up_message');
    const charCountSpan = document.getElementById('followUpCharCount');
    const followUpBtn = document.getElementById('followUpBtn');
    const form = document.getElementById('followUpForm');

    if (followUpTextarea && charCountSpan) {
        // Character counter for follow-up
        followUpTextarea.addEventListener('input', function() {
            const length = this.value.length;
            charCountSpan.textContent = length;
            
            if (length > 1800) {
                charCountSpan.className = 'text-danger fw-bold';
            } else if (length > 1500) {
                charCountSpan.className = 'text-warning fw-bold';
            } else {
                charCountSpan.className = 'text-muted';
            }

            // Auto-resize
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 120) + 'px';
        });

        // Form submission
        if (form) {
            form.addEventListener('submit', function(e) {
                const message = followUpTextarea.value.trim();
                
                if (message.length === 0) {
                    e.preventDefault();
                    alert('Veuillez saisir un message de suivi.');
                    return;
                }
                
                // Show loading state
                followUpBtn.disabled = true;
                followUpBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Envoi en cours...';
            });
        }
    }

    // Auto-scroll to bottom of message thread
    const messageThread = document.querySelector('.message-thread');
    if (messageThread) {
        messageThread.scrollTop = messageThread.scrollHeight;
    }
    
    // INTELLIGENT NOTIFICATION CONTEXT HANDLING
    handleNotificationContext();
});

// Handle incoming notification context for enhanced UX
function handleNotificationContext() {
    // Check URL parameters for notification routing
    const urlParams = new URLSearchParams(window.location.search);
    const fromNotification = urlParams.get('from_notification') === 'true';
    const conversationId = urlParams.get('conversation');
    const shouldHighlight = urlParams.get('highlight') === 'true';
    const autoScroll = urlParams.get('auto_scroll') === 'true';
    const shouldFocus = urlParams.get('focus') === 'true';
    
    // Check sessionStorage for additional context
    const notificationContext = sessionStorage.getItem('notification_context');
    let context = null;
    
    if (notificationContext) {
        try {
            context = JSON.parse(notificationContext);
            // Clear after use
            sessionStorage.removeItem('notification_context');
        } catch (e) {
            console.log('Could not parse notification context');
        }
    }
    
    // Show welcome message for first-time notification visitors
    if (fromNotification && context && context.type === 'info') {
        showNotificationWelcomeToast();
    }
    
    // Handle conversation highlighting
    if (conversationId && shouldHighlight) {
        highlightSpecificConversation(conversationId);
    }
    
    // Handle auto-scroll with smooth animation
    if (autoScroll) {
        setTimeout(() => {
            smoothScrollToLatestMessage();
        }, 500);
    }
    
    // Handle focus - bring attention to the relevant area
    if (shouldFocus) {
        focusOnActiveConversation();
    }
    
    // Add notification arrival animation
    if (fromNotification) {
        addNotificationArrivalAnimation();
    }
}

// Show a friendly welcome toast for notification arrivals
function showNotificationWelcomeToast() {
    const toast = document.createElement('div');
    toast.className = 'alert alert-info alert-dismissible fade show position-fixed';
    toast.style.cssText = `
        top: 80px;
        right: 20px;
        z-index: 1050;
        max-width: 350px;
        box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        border-radius: 15px;
        border: none;
    `;
    
    toast.innerHTML = `
        <div class="d-flex align-items-center">
            <i class="fas fa-comment-dots text-primary me-2 fs-5"></i>
            <div>
                <strong>Voici votre conversation !</strong><br>
                <small class="text-muted">Cliquez sur une conversation à gauche pour voir l'historique complet.</small>
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(toast);
    
    // Auto-dismiss after 8 seconds
    setTimeout(() => {
        if (toast.parentNode) {
            const bsAlert = new bootstrap.Alert(toast);
            bsAlert.close();
        }
    }, 8000);
}

// Highlight specific conversation with smooth animation
function highlightSpecificConversation(conversationId) {
    const conversationElement = document.querySelector(`[data-conversation-id="${conversationId}"]`);
    
    if (conversationElement) {
        // Add highlighting class
        conversationElement.classList.add('notification-highlighted');
        
        // Scroll into view
        conversationElement.scrollIntoView({ 
            behavior: 'smooth', 
            block: 'center' 
        });
        
        // Add pulsing animation
        conversationElement.style.animation = 'pulse-highlight 2s ease-in-out 3';
        
        // Remove highlight after animation
        setTimeout(() => {
            conversationElement.classList.remove('notification-highlighted');
            conversationElement.style.animation = '';
        }, 6000);
    }
}

// Smooth scroll to the latest message in the thread
function smoothScrollToLatestMessage() {
    const messageThread = document.querySelector('.message-thread');
    if (messageThread) {
        // Add smooth scroll behavior
        messageThread.style.scrollBehavior = 'smooth';
        
        // Scroll to the bottom with a little bounce effect
        messageThread.scrollTop = messageThread.scrollHeight;
        
        // Add attention-grabbing effect to the latest message
        const messages = messageThread.querySelectorAll('.message-bubble');
        if (messages.length > 0) {
            const latestMessage = messages[messages.length - 1];
            latestMessage.style.animation = 'gentle-bounce 1s ease-out';
            
            setTimeout(() => {
                latestMessage.style.animation = '';
            }, 1000);
        }
    }
}

// Focus on the active conversation area
function focusOnActiveConversation() {
    const chatArea = document.querySelector('.chat-area');
    const followUpTextarea = document.querySelector('#follow_up_message');
    
    if (chatArea) {
        // Add gentle glow effect
        chatArea.style.boxShadow = '0 0 20px rgba(102, 126, 234, 0.3)';
        chatArea.style.transition = 'box-shadow 0.5s ease';
        
        // Remove glow after 3 seconds
        setTimeout(() => {
            chatArea.style.boxShadow = '';
        }, 3000);
    }
    
    // Focus on textarea after a short delay
    if (followUpTextarea) {
        setTimeout(() => {
            followUpTextarea.focus();
            
            // Add subtle border highlight
            followUpTextarea.style.borderColor = '#667eea';
            followUpTextarea.style.boxShadow = '0 0 10px rgba(102, 126, 234, 0.2)';
            
            // Reset after focus is lost
            followUpTextarea.addEventListener('blur', () => {
                followUpTextarea.style.borderColor = '';
                followUpTextarea.style.boxShadow = '';
            }, { once: true });
        }, 1000);
    }
}

// Add arrival animation for notification-based visits
function addNotificationArrivalAnimation() {
    const supportContainer = document.querySelector('.support-container');
    
    if (supportContainer) {
        // Start with slight fade
        supportContainer.style.opacity = '0.3';
        supportContainer.style.transform = 'translateY(20px)';
        supportContainer.style.transition = 'all 0.6s ease-out';
        
        // Animate to full visibility
        setTimeout(() => {
            supportContainer.style.opacity = '1';
            supportContainer.style.transform = 'translateY(0)';
        }, 100);
        
        // Add welcoming pulsing border
        supportContainer.style.border = '2px solid rgba(102, 126, 234, 0.3)';
        supportContainer.style.borderRadius = '15px';
        
        // Fade out the border after 4 seconds
        setTimeout(() => {
            supportContainer.style.border = '';
            supportContainer.style.transition = 'border 1s ease-out';
        }, 4000);
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>