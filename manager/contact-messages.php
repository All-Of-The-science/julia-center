<?php
/**
 * Contact Messages Management - Manager Interface (Chat-like)
 * Phase 14H: Contact Page Enhancement - Fixed UX
 */

require_once '../session_init.php';
require_once '../auth.php';

// Require manager authentication
requireAuth('manager');

// Get database connection
require_once '../db_connect.php';
$db = getDBConnection();

if (!$db) {
    MessageSystem::setError("Impossible de se connecter à la base de données.");
    require_once '../includes/header.php';
    echo '<div class="container mt-5"><div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i>Erreur de connexion à la base de données.</div></div>';
    require_once '../includes/footer.php';
    exit;
}

// Handle message actions (AJAX for better UX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $message_id = (int)$_POST['message_id'];
    
    try {
        switch ($action) {
            case 'mark_read':
                $stmt = $db->prepare("UPDATE contact_messages SET status = 'read', updated_at = NOW() WHERE id = ?");
                $stmt->execute([$message_id]);
                
                if (isset($_POST['ajax'])) {
                    echo json_encode(['success' => true, 'message' => 'Message marqué comme lu']);
                    exit;
                }
                MessageSystem::setSuccess("Message marqué comme lu.");
                break;
                
            case 'send_reply':
                $reply_message = trim($_POST['reply_message'] ?? '');
                if (!empty($reply_message)) {
                    // Get message details and find the parent conversation
                    $msg_stmt = $db->prepare("SELECT name, email, user_id, subject, parent_id FROM contact_messages WHERE id = ?");
                    $msg_stmt->execute([$message_id]);
                    $msg_data = $msg_stmt->fetch();
                    
                    if ($msg_data) {
                        // Determine the parent conversation ID
                        $parent_conversation_id = $msg_data['parent_id'] ?? $message_id;
                        
                        // Update the parent conversation with reply info but keep it active
                        $stmt = $db->prepare("
                            UPDATE contact_messages 
                            SET status = 'read', replied_by = ?, replied_at = NOW(), reply_message = ?, updated_at = NOW() 
                            WHERE id = ?
                        ");
                        $stmt->execute([getUserId(), $reply_message, $parent_conversation_id]);
                        
                        // Also mark any follow-up messages in this thread as read
                        $cleanup_stmt = $db->prepare("
                            UPDATE contact_messages 
                            SET status = 'read', updated_at = NOW() 
                            WHERE parent_id = ? AND status = 'unread'
                        ");
                        $cleanup_stmt->execute([$parent_conversation_id]);
                        
                        // Create notification for the user if they're registered
                        if ($msg_data['user_id']) {
                            try {
                                $notif_stmt = $db->prepare("
                                    INSERT INTO notifications (user_id, title, message, type, related_id, created_at) 
                                    VALUES (?, ?, ?, ?, ?, NOW())
                                ");
                                
                                $notif_title = "Réponse à votre message de support";
                                $notif_message = "Notre équipe a répondu à votre message: " . substr($msg_data['subject'], 0, 50) . "...";
                                
                                $notif_stmt->execute([
                                    $msg_data['user_id'],
                                    $notif_title,
                                    $notif_message,
                                    'info',
                                    $parent_conversation_id
                                ]);
                            } catch (Exception $e) {
                                // Notification failed but reply was sent - that's OK
                                if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
                                    error_log("Notification creation failed: " . $e->getMessage());
                                }
                            }
                        }
                    }
                    
                    if (isset($_POST['ajax'])) {
                        echo json_encode([
                            'success' => true, 
                            'message' => 'Réponse envoyée avec succès',
                            'reply_data' => [
                                'reply_message' => $reply_message,
                                'replied_by' => getUsername(),
                                'replied_at' => date('Y-m-d H:i:s')
                            ]
                        ]);
                        exit;
                    }
                    MessageSystem::setSuccess("Réponse envoyée à " . $msg_data['name'] . " (" . $msg_data['email'] . ")");
                } else {
                    if (isset($_POST['ajax'])) {
                        echo json_encode(['success' => false, 'message' => 'La réponse ne peut pas être vide']);
                        exit;
                    }
                    MessageSystem::setError("La réponse ne peut pas être vide.");
                }
                break;
                
            case 'archive':
                $stmt = $db->prepare("UPDATE contact_messages SET status = 'archived', updated_at = NOW() WHERE id = ?");
                $stmt->execute([$message_id]);
                
                if (isset($_POST['ajax'])) {
                    echo json_encode(['success' => true, 'message' => 'Message archivé']);
                    exit;
                }
                MessageSystem::setSuccess("Message archivé.");
                break;
        }
    } catch (PDOException $e) {
        if (isset($_POST['ajax'])) {
            echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
            exit;
        }
        MessageSystem::setError("Erreur lors de l'action: " . $e->getMessage());
    }
}

// Get selected conversation ID
$selected_id = isset($_GET['id']) ? (int)$_GET['id'] : null;

// Get conversations list with threading support - only show parent conversations
$conversations_query = "
    SELECT 
        cm.*,
        u.username as sender_username,
        r.username as replied_by_username,
        (SELECT COUNT(*) FROM contact_messages cm2 WHERE cm2.parent_id = cm.id) as follow_up_count,
        (SELECT MAX(cm3.created_at) FROM contact_messages cm3 WHERE cm3.parent_id = cm.id OR cm3.id = cm.id) as last_activity,
        CASE 
            WHEN cm.status = 'unread' THEN 1
            WHEN cm.status = 'read' THEN 2  
            WHEN cm.status = 'archived' THEN 4
        END as status_priority
    FROM contact_messages cm
    LEFT JOIN users u ON cm.user_id = u.id
    LEFT JOIN users r ON cm.replied_by = r.id
    WHERE cm.status != 'archived' AND cm.parent_id IS NULL
    ORDER BY status_priority ASC, last_activity DESC
";

try {
    $conversations = $db->query($conversations_query)->fetchAll();
} catch (PDOException $e) {
    MessageSystem::setError("Erreur lors de la récupération des messages: " . $e->getMessage());
    $conversations = [];
}

// If no conversation selected, select the first unread one
if (!$selected_id && !empty($conversations)) {
    $selected_id = $conversations[0]['id'];
}

// Get selected conversation details
$selected_conversation = null;
if ($selected_id) {
    foreach ($conversations as $conv) {
        if ($conv['id'] == $selected_id) {
            $selected_conversation = $conv;
            break;
        }
    }
    
    // Mark as read when opened
    if ($selected_conversation && $selected_conversation['status'] === 'unread') {
        $db->prepare("UPDATE contact_messages SET status = 'read', updated_at = NOW() WHERE id = ?")->execute([$selected_id]);
        $selected_conversation['status'] = 'read'; // Update local copy
    }
}

// Get all messages in the selected conversation thread (parent + follow-ups)
$conversation_messages = [];
if ($selected_conversation) {
    try {
        $thread_query = "
            SELECT 
                cm.*,
                u.username as sender_username,
                rm.username as replied_by_username
            FROM contact_messages cm
            LEFT JOIN users u ON cm.user_id = u.id
            LEFT JOIN users rm ON cm.replied_by = rm.id
            WHERE cm.id = ? OR cm.parent_id = ?
            ORDER BY cm.created_at ASC
        ";
        $thread_stmt = $db->prepare($thread_query);
        $thread_stmt->execute([$selected_id, $selected_id]);
        $conversation_messages = $thread_stmt->fetchAll();
    } catch (PDOException $e) {
        MessageSystem::setError("Erreur lors de la récupération des messages de la conversation: " . $e->getMessage());
        $conversation_messages = [];
    }
}

// Get statistics for dashboard - only count parent conversations
$stats_query = "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'unread' THEN 1 ELSE 0 END) as unread,
        SUM(CASE WHEN status = 'read' THEN 1 ELSE 0 END) as read,
        SUM(CASE WHEN replied_by IS NOT NULL THEN 1 ELSE 0 END) as replied,
        SUM(CASE WHEN status = 'archived' THEN 1 ELSE 0 END) as archived
    FROM contact_messages
    WHERE parent_id IS NULL
";
try {
    $stats = $db->query($stats_query)->fetch();
} catch (PDOException $e) {
    // If stats query fails, provide default values
    $stats = [
        'total' => 0,
        'unread' => 0,
        'read' => 0,
        'replied' => 0,
        'archived' => 0
    ];
}

// Include header
require_once '../includes/header.php';
?>

<style>
/* Modern Messaging App Layout - Mobile-First Approach */

/* Base Container - Full Height Layout */
.chat-container {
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

.conversation-item.unread {
    background-color: #fff3cd;
    font-weight: 600;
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
.chat-messages {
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

.message-bubble.user {
    align-self: flex-start;
    background: #e9ecef;
    color: #333;
    border-bottom-left-radius: 4px;
}

.message-bubble.manager {
    align-self: flex-end;
    background: #007bff;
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
.chat-input-area {
    flex-shrink: 0;
    padding: 16px 20px;
    background: #fff;
    border-top: 1px solid #e9ecef;
}

/* Status Indicators */
.priority-badge {
    font-size: 0.7rem;
    padding: 3px 8px;
    border-radius: 10px;
    font-weight: 600;
}

.empty-chat {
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
    .chat-container {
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
    
    .chat-input-area {
        padding: 16px 18px;
    }
}

/* Mobile Responsive Design - Stack Layout */
@media (max-width: 768px) {
    .chat-container {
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
    
    .chat-messages {
        padding: 12px;
        flex: 1;
        min-height: 0;
    }
    
    .chat-input-area {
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
    
    .notification-dropdown {
        width: calc(100vw - 2rem);
        right: 1rem;
        left: 1rem;
    }
}

/* Extra Small Mobile */
@media (max-width: 480px) {
    .chat-container {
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
    
    .chat-input-area {
        padding: 10px 12px;
    }
    
    .chat-messages {
        padding: 8px;
    }
}
</style>

<main class="container-fluid py-4" style="padding-bottom: 120px !important;">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 text-primary mb-1">
                        <i class="fas fa-comments me-2"></i>Messages de Contact
                    </h1>
                    <p class="text-muted mb-0">Interface de messagerie pour répondre aux utilisateurs</p>
                </div>
                <div class="d-flex gap-2">
                    <span class="badge bg-warning"><?= $stats['unread'] ?> non lus</span>
                    <span class="badge bg-info"><?= $stats['total'] ?> total</span>
                    <button onclick="window.location.reload()" class="btn btn-outline-primary btn-sm" title="Actualiser">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                    <a href="index.php" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-arrow-left me-1"></i>Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Chat Interface -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-body p-0">
                    <div class="chat-container">
                        <!-- Conversations Sidebar -->
                        <div class="conversations-sidebar">
                            <div class="p-3 border-bottom">
                                <h6 class="mb-0">
                                    <i class="fas fa-inbox me-2"></i>Conversations
                                    <?php if ($stats['unread'] > 0): ?>
                                        <span class="badge bg-danger ms-2"><?= $stats['unread'] ?></span>
                                    <?php endif; ?>
                                </h6>
                            </div>
                            
                            <div class="conversations-list">
                                
                                <?php if (empty($conversations)): ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-inbox fa-3x text-muted mb-3 opacity-50"></i>
                                        <h6 class="text-muted mb-2">Aucun message</h6>
                                        <p class="text-muted small mb-0">Les messages des utilisateurs apparaîtront ici</p>
                                        <small class="text-muted">Ils peuvent vous contacter via la page Support</small>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($conversations as $conv): ?>
                                        <a href="?id=<?= $conv['id'] ?>" 
                                           class="conversation-item d-block <?= $conv['id'] == $selected_id ? 'active' : '' ?> <?= $conv['status'] === 'unread' ? 'unread' : '' ?>">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="flex-grow-1">
                                                    <div class="fw-bold text-truncate">
                                                        <?= htmlspecialchars($conv['name']) ?>
                                                        <?php if ($conv['sender_username']): ?>
                                                            <small class="text-success">@<?= htmlspecialchars($conv['sender_username']) ?></small>
                                                        <?php else: ?>
                                                            <small class="text-muted">Anonyme</small>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="text-primary small fw-semibold mb-1 text-truncate">
                                                        <?= htmlspecialchars($conv['subject']) ?>
                                                        <?php if ($conv['follow_up_count'] > 0): ?>
                                                            <span class="badge bg-info ms-1" style="font-size: 0.7rem;">
                                                                <i class="fas fa-comments me-1"></i><?= $conv['follow_up_count'] + 1 ?> messages
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="text-muted small text-truncate">
                                                        <?= substr(htmlspecialchars($conv['message']), 0, 65) ?>...
                                                    </div>
                                                </div>
                                                <div class="text-end">
                                                    <small class="text-muted d-block">
                                                        <?= date('d/m H:i', strtotime($conv['last_activity'] ?? $conv['created_at'])) ?>
                                                    </small>
                                                    <div class="mt-1">
                                                        <?php if ($conv['priority'] !== 'normal'): ?>
                                                            <span class="badge priority-badge bg-<?= $conv['priority'] === 'urgent' ? 'danger' : 'warning' ?>">
                                                                <?= strtoupper($conv['priority']) ?>
                                                            </span>
                                                        <?php endif; ?>
                                                        <?php if ($conv['status'] === 'unread'): ?>
                                                            <i class="fas fa-circle text-warning" style="font-size: 0.5rem;"></i>
                                                        <?php elseif ($conv['replied_by']): ?>
                                                            <i class="fas fa-reply text-success" style="font-size: 0.7rem;" title="Conversation avec réponses"></i>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Chat Area -->
                        <div class="chat-area-wrapper">
                                <?php if ($selected_conversation): ?>
                                    <div class="chat-area">
                                        <!-- Chat Header -->
                                        <div class="chat-header">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="mb-1">
                                                        <i class="fas fa-user-circle me-2 text-primary"></i>
                                                        <?= htmlspecialchars($selected_conversation['name']) ?>
                                                        <?php if ($selected_conversation['sender_username']): ?>
                                                            <small class="text-muted">(@<?= htmlspecialchars($selected_conversation['sender_username']) ?>)</small>
                                                        <?php endif; ?>
                                                    </h6>
                                                    <div class="small text-muted">
                                                        <i class="fas fa-envelope me-1"></i>
                                                        <?= htmlspecialchars($selected_conversation['email']) ?>
                                                        <?php if ($selected_conversation['phone']): ?>
                                                            • <i class="fas fa-phone ms-2 me-1"></i><?= htmlspecialchars($selected_conversation['phone']) ?>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <div class="dropdown">
                                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                                        <i class="fas fa-ellipsis-v"></i>
                                                    </button>
                                                    <ul class="dropdown-menu">
                                                        <li><h6 class="dropdown-header">Actions</h6></li>
                                                        <?php if ($selected_conversation['status'] !== 'archived'): ?>
                                                            <li>
                                                                <a class="dropdown-item" href="#" onclick="archiveConversation(<?= $selected_conversation['id'] ?>)">
                                                                    <i class="fas fa-archive me-2"></i>Archiver
                                                                </a>
                                                            </li>
                                                        <?php endif; ?>
                                                        <li>
                                                            <a class="dropdown-item" href="mailto:<?= htmlspecialchars($selected_conversation['email']) ?>">
                                                                <i class="fas fa-external-link-alt me-2"></i>Répondre par email
                                                            </a>
                                                        </li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Messages Display -->
                                        <div class="chat-messages d-flex flex-column">
                                            <!-- Original message -->
                                            <!-- Display all messages in conversation thread -->
                                            <?php foreach ($conversation_messages as $index => $msg): ?>
                                                <?php 
                                                $is_parent = ($msg['parent_id'] === null);
                                                $is_manager_reply = (!empty($msg['reply_message']));
                                                $is_follow_up = ($msg['parent_id'] !== null);
                                                ?>
                                                
                                                <!-- User Message -->
                                                <div class="message-bubble user">
                                                    <?php if ($is_parent): ?>
                                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                                            <div class="fw-bold text-primary"><?= htmlspecialchars($msg['subject']) ?></div>
                                                            <?php if ($msg['priority'] !== 'normal'): ?>
                                                                <span class="badge bg-<?= $msg['priority'] === 'urgent' || $msg['priority'] === 'high' ? 'danger' : 'warning' ?> ms-2">
                                                                    <i class="fas fa-exclamation-triangle me-1"></i><?= strtoupper($msg['priority']) ?>
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php elseif ($is_follow_up): ?>
                                                        <div class="mb-2">
                                                            <span class="badge bg-info">
                                                                <i class="fas fa-reply me-1"></i>Message de suivi
                                                            </span>
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <div class="message-content" style="white-space: pre-wrap; line-height: 1.6;"><?= htmlspecialchars($msg['message']) ?></div>
                                                    <div class="message-meta mt-2 pt-2 border-top">
                                                        <i class="fas fa-clock me-1"></i>
                                                        <?= date('d/m/Y à H:i', strtotime($msg['created_at'])) ?>
                                                        <?php if ($msg['sender_username']): ?>
                                                            • <i class="fas fa-user me-1 ms-2"></i><?= htmlspecialchars($msg['sender_username']) ?>
                                                        <?php else: ?>
                                                            • <i class="fas fa-user-slash me-1 ms-2"></i>Utilisateur anonyme
                                                        <?php endif; ?>
                                                    </div>
                                                </div>

                                                <!-- Manager Reply if exists -->
                                                <?php if ($is_manager_reply): ?>
                                                    <div class="message-bubble manager">
                                                        <div class="mb-2">
                                                            <span class="badge bg-success">
                                                                <i class="fas fa-user-tie me-1"></i>Réponse de l'équipe
                                                            </span>
                                                        </div>
                                                        <div style="white-space: pre-wrap; line-height: 1.6;"><?= htmlspecialchars($msg['reply_message']) ?></div>
                                                        <div class="message-meta mt-2 pt-2 border-top">
                                                            <i class="fas fa-clock me-1"></i>
                                                            <?= date('d/m/Y à H:i', strtotime($msg['replied_at'])) ?>
                                                            • <i class="fas fa-user-tie me-1 ms-2"></i><?= htmlspecialchars($msg['replied_by_username'] ?? 'Manager') ?>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </div>

                                        <!-- Reply Input - Always Available -->
                                        <div class="chat-input-area">
                                            <form id="replyForm" onsubmit="sendReply(event)">
                                                <div class="input-group">
                                                    <textarea class="form-control" 
                                                              id="replyInput" 
                                                              name="reply_message"
                                                              placeholder="Tapez votre réponse ici..." 
                                                              rows="2"
                                                              maxlength="2000" 
                                                              required></textarea>
                                                    <button type="submit" class="btn btn-primary" id="sendButton">
                                                        <i class="fas fa-paper-plane"></i>
                                                    </button>
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center mt-2">
                                                    <small class="form-text text-muted">
                                                        <i class="fas fa-keyboard me-1"></i>
                                                        <kbd>Entrée</kbd> pour envoyer, <kbd>Maj+Entrée</kbd> pour nouvelle ligne
                                                    </small>
                                                    <small class="text-muted" id="charCount">0/2000</small>
                                                </div>
                                                <div class="alert alert-info mt-2 py-2 small">
                                                    <i class="fas fa-lightbulb me-1"></i>
                                                    <strong>Conseil:</strong> Cette réponse est enregistrée dans le système. Pensez également à contacter l'utilisateur par email: 
                                                    <a href="mailto:<?= htmlspecialchars($selected_conversation['email']) ?>" class="text-decoration-none fw-bold">
                                                        <?= htmlspecialchars($selected_conversation['email']) ?>
                                                    </a>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="chat-area">
                                        <div class="empty-chat">
                                            <i class="fas fa-comments fa-4x mb-3 text-primary opacity-50"></i>
                                            <h5 class="text-muted">Sélectionnez une conversation</h5>
                                            <p class="text-muted mb-4">Choisissez un message dans la liste pour commencer à répondre</p>
                                            <?php if (!empty($conversations)): ?>
                                                <small class="text-muted">
                                                    <i class="fas fa-arrow-left me-1"></i>
                                                    <?= count($conversations) ?> message<?= count($conversations) > 1 ? 's' : '' ?> disponible<?= count($conversations) > 1 ? 's' : '' ?>
                                                </small>
                                            <?php endif; ?>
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
let currentConversationId = <?= json_encode($selected_id) ?>;

// Send reply via AJAX
function sendReply(event) {
    event.preventDefault();
    
    const replyInput = document.getElementById('replyInput');
    const sendButton = document.getElementById('sendButton');
    const replyMessage = replyInput.value.trim();
    
    if (!replyMessage) {
        alert('Veuillez saisir une réponse.');
        return;
    }
    
    // Show loading state
    sendButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    sendButton.disabled = true;
    replyInput.disabled = true;
    
    // Send via AJAX
    const formData = new FormData();
    formData.append('action', 'send_reply');
    formData.append('message_id', currentConversationId);
    formData.append('reply_message', replyMessage);
    formData.append('ajax', '1');
    
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Add reply to chat
            const chatMessages = document.querySelector('.chat-messages');
            const replyBubble = document.createElement('div');
            replyBubble.className = 'message-bubble manager';
            replyBubble.innerHTML = `
                <div style="white-space: pre-wrap;">${replyMessage}</div>
                <div class="message-meta">
                    Répondu par <?= htmlspecialchars(getUsername()) ?>
                    • ${new Date().toLocaleDateString('fr-FR')} à ${new Date().toLocaleTimeString('fr-FR', {hour: '2-digit', minute:'2-digit'})}
                </div>
            `;
            chatMessages.appendChild(replyBubble);
            
            // Clear the input field
            replyInput.value = '';
            
            // Update conversation in sidebar
            const conversationItem = document.querySelector(`.conversation-item.active`);
            if (conversationItem) {
                conversationItem.classList.remove('unread');
                // Keep conversation active for continued messaging
            }
            
            // Scroll to bottom
            chatMessages.scrollTop = chatMessages.scrollHeight;
            
            // Show success message
            showToast('Réponse envoyée avec succès!', 'success');
            
        } else {
            showToast(data.message || 'Erreur lors de l\'envoi de la réponse', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Erreur de connexion', 'error');
    })
    .finally(() => {
        // Reset button state
        sendButton.innerHTML = '<i class="fas fa-paper-plane"></i>';
        sendButton.disabled = false;
        replyInput.disabled = false;
    });
}

// Archive conversation
function archiveConversation(messageId) {
    if (!confirm('Êtes-vous sûr de vouloir archiver cette conversation ?')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'archive');
    formData.append('message_id', messageId);
    formData.append('ajax', '1');
    
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Remove from sidebar
            const conversationItem = document.querySelector(`.conversation-item.active`);
            if (conversationItem) {
                conversationItem.remove();
            }
            
            // Redirect to main page
            window.location.href = 'contact-messages.php';
        } else {
            showToast(data.message || 'Erreur lors de l\'archivage', 'error');
        }
    });
}

// Show toast notification
function showToast(message, type = 'info') {
    const toastContainer = document.getElementById('toast-container') || createToastContainer();
    
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-bg-${type === 'error' ? 'danger' : type === 'success' ? 'success' : 'primary'} border-0`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">${message}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    toastContainer.appendChild(toast);
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
    
    setTimeout(() => {
        if (toast.parentNode) {
            toast.remove();
        }
    }, 5000);
}

function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toast-container';
    container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
    container.style.zIndex = '1050';
    document.body.appendChild(container);
    return container;
}

// Auto-resize textarea and character counter
document.getElementById('replyInput')?.addEventListener('input', function() {
    // Auto-resize
    this.style.height = 'auto';
    this.style.height = Math.min(this.scrollHeight, 120) + 'px';
    
    // Character counter
    const charCount = document.getElementById('charCount');
    if (charCount) {
        const remaining = 2000 - this.value.length;
        charCount.textContent = `${this.value.length}/2000`;
        
        if (remaining < 50) {
            charCount.className = 'text-danger';
        } else if (remaining < 200) {
            charCount.className = 'text-warning';
        } else {
            charCount.className = 'text-muted';
        }
    }
});

// Scroll to bottom on page load
document.addEventListener('DOMContentLoaded', function() {
    const chatMessages = document.querySelector('.chat-messages');
    if (chatMessages) {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
});

// Handle Enter key for sending (Shift+Enter for new line)
document.getElementById('replyInput')?.addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendReply(e);
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>