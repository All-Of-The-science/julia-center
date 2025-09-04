<?php
/**
 * Simple Contact Page - Streamlined UX
 * Just a message field - all user info auto-collected
 */

require_once 'session_init.php';
require_once 'auth.php';
require_once 'includes/messaging.php';

// Must be logged in to send messages
if (!isLoggedIn()) {
    header('Location: login.php?redirect=contact.php');
    exit;
}

// Process message submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = trim($_POST['message'] ?? '');
    
    // Simple validation
    if (empty($message)) {
        MessageSystem::setError("Veuillez saisir votre message.");
    } elseif (strlen($message) < 10) {
        MessageSystem::setError("Votre message doit contenir au moins 10 caractères.");
    } elseif (strlen($message) > 2000) {
        MessageSystem::setError("Votre message ne peut pas dépasser 2000 caractères.");
    } else {
        try {
            require_once 'db_connect.php';
            $db = getDBConnection();
            
            if ($db) {
                // Get all user info automatically
                $user_id = getUserId();
                $name = getUsername() ?: 'Utilisateur';
                $email = getUserEmail();
                $role = getUserRole();
                
                // Determine subject based on user role and message content
                $subject = 'Message de support';
                $priority = 'normal';
                
                // Auto-categorize based on content
                $content_lower = strtolower($message);
                if (strpos($content_lower, 'urgent') !== false || strpos($content_lower, 'problème') !== false) {
                    $priority = 'high';
                    $subject = 'Demande urgente';
                } elseif (strpos($content_lower, 'paiement') !== false || strpos($content_lower, 'premium') !== false) {
                    $subject = 'Question de paiement';
                    $priority = 'high';
                } elseif (strpos($content_lower, 'technique') !== false || strpos($content_lower, 'bug') !== false) {
                    $subject = 'Support technique';
                } elseif (strpos($content_lower, 'cours') !== false || strpos($content_lower, 'leçon') !== false) {
                    $subject = 'Question sur le contenu';
                }
                
                // Add role context to subject
                $role_prefix = '';
                if ($role === 'teacher') $role_prefix = '[Professeur] ';
                elseif ($role === 'student') $role_prefix = '[Étudiant] ';
                
                $subject = $role_prefix . $subject;
                
                // Insert message
                $stmt = $db->prepare("
                    INSERT INTO contact_messages 
                    (name, email, phone, subject, message, user_id, priority, status, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'unread', NOW())
                ");
                
                $result = $stmt->execute([
                    $name,
                    $email,
                    null, // Phone not collected in simple form
                    $subject,
                    $message,
                    $user_id,
                    $priority
                ]);
                
                if ($result) {
                    MessageSystem::setSuccess(
                        "Votre message a été envoyé avec succès ! Notre équipe vous répondra rapidement.",
                        "Message envoyé"
                    );
                    
                    // Clear form
                    $_POST['message'] = '';
                    header('Location: contact.php?sent=1');
                    exit;
                } else {
                    MessageSystem::setError("Erreur lors de l'envoi du message. Veuillez réessayer.");
                }
            } else {
                MessageSystem::setError("Impossible de se connecter à la base de données.");
            }
        } catch (Exception $e) {
            MessageSystem::setError("Une erreur technique s'est produite. Veuillez réessayer plus tard.");
            if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
                error_log("Contact form error: " . $e->getMessage());
            }
        }
    }
}

// Show success message if redirected after submission
if (isset($_GET['sent']) && $_GET['sent'] === '1') {
    MessageSystem::setSuccess(
        "Votre message a été envoyé avec succès ! Notre équipe vous répondra rapidement.",
        "Message envoyé"
    );
}

require_once 'includes/header.php';
?>

<style>
.contact-container {
    max-width: 800px;
    margin: 0 auto;
}

.message-textarea {
    min-height: 120px;
    resize: vertical;
    font-family: inherit;
    line-height: 1.5;
}

.user-info-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 12px;
    color: white;
}

.send-button {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    border-radius: 8px;
    padding: 12px 30px;
    font-weight: 600;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
}

.send-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
}

.send-button:disabled {
    background: #6c757d;
    transform: none;
    box-shadow: none;
}

.char-counter {
    font-size: 0.875rem;
    text-align: right;
    margin-top: 0.5rem;
}

.suggestions-card {
    background: #f8f9ff;
    border-left: 4px solid #667eea;
    border-radius: 8px;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.fade-in {
    animation: fadeIn 0.5s ease-out;
}
</style>

<main class="container py-5">
    <div class="contact-container">
        <!-- Header -->
        <div class="text-center mb-5">
            <h1 class="display-5 fw-bold text-primary mb-3">
                <i class="fas fa-comments me-3"></i>Contactez notre équipe
            </h1>
            <p class="lead text-muted">
                Posez votre question ou décrivez votre problème. Notre équipe vous répondra rapidement.
            </p>
        </div>

        <!-- User Info Display -->
        <div class="user-info-card p-4 mb-4 fade-in">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h5 class="mb-2">
                        <i class="fas fa-user-circle me-2"></i>
                        <?= htmlspecialchars(getUsername()) ?>
                    </h5>
                    <div class="mb-1">
                        <i class="fas fa-envelope me-2"></i>
                        <?= htmlspecialchars(getUserEmail()) ?>
                    </div>
                    <div>
                        <i class="fas fa-tag me-2"></i>
                        <?= ucfirst(getUserRole()) ?>
                        <?php if (isPremium()): ?>
                            <span class="badge bg-warning text-dark ms-2">
                                <i class="fas fa-crown me-1"></i>Premium
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="text-white-50">
                        <i class="fas fa-info-circle me-2"></i>
                        Ces informations seront<br>automatiquement incluses
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact Form -->
        <div class="card shadow-sm border-0 fade-in">
            <div class="card-body p-4">
                <form method="POST" id="contactForm">
                    <div class="mb-4">
                        <label for="message" class="form-label fs-5 fw-semibold text-primary">
                            <i class="fas fa-pen me-2"></i>Votre message
                        </label>
                        <textarea 
                            class="form-control message-textarea"
                            id="message"
                            name="message"
                            placeholder="Décrivez votre question, problème, ou demande d'information..."
                            maxlength="2000"
                            required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                        <div class="char-counter text-muted">
                            <span id="charCount">0</span>/2000 caractères
                        </div>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-primary send-button" id="sendBtn">
                            <i class="fas fa-paper-plane me-2"></i>
                            Envoyer le message
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Quick Suggestions -->
        <div class="suggestions-card p-4 mt-4">
            <h6 class="fw-bold text-primary mb-3">
                <i class="fas fa-lightbulb me-2"></i>
                Suggestions pour une réponse plus rapide
            </h6>
            <div class="row">
                <div class="col-md-6">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Soyez précis dans votre description
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Mentionnez les étapes déjà tentées
                        </li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Incluez des détails sur l'erreur
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Marquez "urgent" si nécessaire
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="text-center mt-5">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <a href="my-support.php" class="btn btn-success w-100 btn-lg">
                        <i class="fas fa-headset me-2"></i>
                        Voir Mes Messages de Support
                    </a>
                </div>
                <?php if (getUserRole() === 'student'): ?>
                <div class="col-md-6 mb-3">
                    <a href="student_dashboard.php" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-tachometer-alt me-2"></i>
                        Mon Dashboard
                    </a>
                </div>
                <div class="col-md-4 mb-3">
                    <a href="subjects.php" class="btn btn-outline-primary w-100">
                        <i class="fas fa-book me-2"></i>
                        Mes Cours
                    </a>
                </div>
                <div class="col-md-4 mb-3">
                    <a href="live-sessions.php" class="btn btn-outline-info w-100">
                        <i class="fas fa-video me-2"></i>
                        Sessions Live
                    </a>
                </div>
                <div class="col-md-4 mb-3">
                    <a href="student_dashboard.php" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-tachometer-alt me-2"></i>
                        Dashboard
                    </a>
                </div>
                <?php elseif (getUserRole() === 'teacher'): ?>
                <div class="col-md-6 mb-3">
                    <a href="teacher/index.php" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-tachometer-alt me-2"></i>
                        Mon Dashboard
                    </a>
                </div>
                <div class="col-md-4 mb-3">
                    <a href="teacher/my-subjects.php" class="btn btn-outline-primary w-100">
                        <i class="fas fa-chalkboard me-2"></i>
                        Mes Classes
                    </a>
                </div>
                <div class="col-md-4 mb-3">
                    <a href="teacher/my-lessons.php" class="btn btn-outline-success w-100">
                        <i class="fas fa-book-open me-2"></i>
                        Mes Leçons
                    </a>
                </div>
                <div class="col-md-4 mb-3">
                    <a href="teacher/index.php" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-tachometer-alt me-2"></i>
                        Dashboard
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const messageTextarea = document.getElementById('message');
    const charCountSpan = document.getElementById('charCount');
    const sendBtn = document.getElementById('sendBtn');
    const form = document.getElementById('contactForm');

    // Character counter
    function updateCharCount() {
        const length = messageTextarea.value.length;
        charCountSpan.textContent = length;
        
        // Color coding
        if (length > 1800) {
            charCountSpan.className = 'text-danger fw-bold';
        } else if (length > 1500) {
            charCountSpan.className = 'text-warning fw-bold';
        } else {
            charCountSpan.className = 'text-muted';
        }
    }

    // Auto-resize textarea
    function autoResize() {
        messageTextarea.style.height = 'auto';
        messageTextarea.style.height = Math.min(messageTextarea.scrollHeight, 300) + 'px';
    }

    // Event listeners
    messageTextarea.addEventListener('input', function() {
        updateCharCount();
        autoResize();
    });

    // Form submission with loading state
    form.addEventListener('submit', function(e) {
        const message = messageTextarea.value.trim();
        
        if (message.length < 10) {
            e.preventDefault();
            alert('Votre message doit contenir au moins 10 caractères.');
            return;
        }
        
        // Show loading state
        sendBtn.disabled = true;
        sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Envoi en cours...';
    });

    // Initialize
    updateCharCount();
    autoResize();
    
    // Focus on textarea
    messageTextarea.focus();
});
</script>

<?php
require_once 'includes/footer.php';
?>