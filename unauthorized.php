<?php
/**
 * Unauthorized Access Page
 * Displayed when users try to access areas they don't have permission for
 */

require_once 'auth.php';

// Get current user info for personalized message
$user_role = getUserRole();
$username = getUsername();
$is_logged_in = isLoggedIn();

// Determine appropriate dashboard link based on user role
$dashboard_link = 'index.php'; // Default to homepage
if ($is_logged_in) {
    switch ($user_role) {
        case 'student':
            $dashboard_link = 'student_dashboard.php';
            break;
        case 'teacher':
            $dashboard_link = 'teacher/index.php';
            break;
        case 'manager':
            $dashboard_link = 'manager/index.php';
            break;
    }
}

// Include header
require_once 'includes/header.php';
?>

<style>
    .unauthorized-container {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 80vh;
        padding: 2rem 0;
    }
    
    .unauthorized-card {
        max-width: 600px;
        text-align: center;
        padding: 3rem 2rem;
        background: white;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        border-left: 5px solid var(--jc-gold);
    }
    
    .unauthorized-icon {
        font-size: 4rem;
        color: #dc3545;
        margin-bottom: 1.5rem;
    }
    
    .unauthorized-title {
        font-family: 'Playfair Display', serif;
        font-size: 2rem;
        color: var(--jc-deep-navy);
        margin-bottom: 1rem;
        font-weight: 700;
    }
    
    .unauthorized-message {
        color: #6c757d;
        margin-bottom: 2rem;
        line-height: 1.6;
    }
    
    .btn-home {
        background: var(--jc-deep-navy);
        color: white;
        border: none;
        padding: 0.75rem 2rem;
        border-radius: 6px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.3s ease;
    }
    
    .btn-home:hover {
        background: #1a2951;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(30, 60, 114, 0.2);
    }
</style>

<main class="container">
    <div class="unauthorized-container">
        <div class="unauthorized-card">
            <div class="unauthorized-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            
            <h1 class="unauthorized-title">Accès non autorisé</h1>
            
            <div class="unauthorized-message">
                <?php if ($is_logged_in): ?>
                    <p><strong>Bonjour <?php echo htmlspecialchars($username); ?></strong></p>
                    <p>Vous n'avez pas les permissions nécessaires pour accéder à cette page.</p>
                    <p>Votre rôle actuel (<?php echo htmlspecialchars($user_role); ?>) ne permet pas d'accéder à cette section.</p>
                <?php else: ?>
                    <p>Vous devez être connecté pour accéder à cette page.</p>
                    <p>Veuillez vous connecter avec un compte autorisé.</p>
                <?php endif; ?>
            </div>
            
            <?php if ($is_logged_in): ?>
                <a href="<?php echo htmlspecialchars($dashboard_link); ?>" class="btn-home">
                    <i class="fas fa-home me-2"></i>Retour au tableau de bord
                </a>
            <?php else: ?>
                <a href="login.php" class="btn-home">
                    <i class="fas fa-sign-in-alt me-2"></i>Se connecter
                </a>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php
// Include footer
require_once 'includes/footer.php';
?>