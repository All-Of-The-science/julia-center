<?php
/**
 * User Settings Page
 * This page allows users to manage their account settings
 */

// Include session initialization for proper session handling
require_once 'session_init.php';

// Include authentication helpers
require_once 'auth.php';

// Require user to be logged in
requireLogin();

// Include database connection
require_once 'db_connect.php';

// Get user information
$user_id = getUserId();
$username = getUsername();
$user_role = getUserRole();
$user_email = getUserEmail();

// Initialize variables
$error_message = '';
$success_message = '';
$user_data = [];

// Fetch user data
try {
    $pdo = getDBConnection();
    
    if ($pdo) {
        $stmt = $pdo->prepare("
            SELECT id, username, email, role, grade_id, premium_status, 
                   premium_expires_at, language_preference, created_at
            FROM users 
            WHERE id = ?
        ");
        $stmt->execute([$user_id]);
        $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération des données utilisateur.";
    error_log("Error fetching user data: " . $e->getMessage());
}

// Process form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = getDBConnection();
        if (!$pdo) {
            throw new Exception("Erreur de connexion à la base de données.");
        }

        if (isset($_POST['update_profile'])) {
            // Update profile information
            $new_username = trim($_POST['username']);
            $new_email = trim($_POST['email']);
            $language_preference = $_POST['language_preference'] ?? 'fr';

            // Validate inputs
            if (empty($new_username)) {
                throw new Exception("Le nom d'utilisateur est requis.");
            }

            if (empty($new_email) || !filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Adresse e-mail valide requise.");
            }

            // Check if email is already taken by another user
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$new_email, $user_id]);
            if ($stmt->fetch()) {
                throw new Exception("Cette adresse e-mail est déjà utilisée.");
            }

            // Update user data
            $stmt = $pdo->prepare("
                UPDATE users 
                SET username = ?, email = ?, language_preference = ? 
                WHERE id = ?
            ");
            $stmt->execute([$new_username, $new_email, $language_preference, $user_id]);

            // Update session data
            $_SESSION['username'] = $new_username;
            $_SESSION['email'] = $new_email;
            $_SESSION['language_preference'] = $language_preference;

            $success_message = "Profil mis à jour avec succès.";
            
            // Refresh user data
            $user_data['username'] = $new_username;
            $user_data['email'] = $new_email;
            $user_data['language_preference'] = $language_preference;

        } elseif (isset($_POST['change_password'])) {
            // Change password
            $current_password = $_POST['current_password'];
            $new_password = $_POST['new_password'];
            $confirm_password = $_POST['confirm_password'];

            // Validate inputs
            if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                throw new Exception("Tous les champs de mot de passe sont requis.");
            }

            if ($new_password !== $confirm_password) {
                throw new Exception("Les nouveaux mots de passe ne correspondent pas.");
            }

            if (strlen($new_password) < 8) {
                throw new Exception("Le nouveau mot de passe doit contenir au moins 8 caractères.");
            }

            // Verify current password
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $stored_password = $stmt->fetchColumn();

            if (!password_verify($current_password, $stored_password)) {
                throw new Exception("Mot de passe actuel incorrect.");
            }

            // Update password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $user_id]);

            $success_message = "Mot de passe modifié avec succès.";
        }

    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Include header template
require_once 'includes/header.php';
?>

<main class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="bg-gradient-settings text-white rounded-3 p-4 shadow-sm">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="display-6 mb-2">
                            <i class="fas fa-cog me-3"></i>
                            Paramètres du compte
                        </h1>
                        <p class="mb-0 opacity-75">
                            Gérez vos informations personnelles et préférences
                        </p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="text-white-50">
                            <i class="fas fa-user me-2"></i>
                            <?php echo htmlspecialchars($username); ?>
                        </div>
                        <div class="text-white-50">
                            <i class="fas fa-shield-alt me-2"></i>
                            <?php echo ucfirst($user_role); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Breadcrumb Navigation -->
    <div class="row mb-3">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item">
                        <a href="<?php echo $user_role === 'student' ? 'student_dashboard.php' : ($user_role === 'teacher' ? 'teacher/index.php' : 'manager/index.php'); ?>" class="text-decoration-none">
                            <i class="fas fa-tachometer-alt me-1"></i>Tableau de Bord
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <i class="fas fa-cog me-1"></i>Paramètres
                    </li>
                </ol>
            </nav>
        </div>
    </div>

    <?php if ($error_message): ?>
        <!-- Error Message -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($success_message): ?>
        <!-- Success Message -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="alert alert-success alert-dismissible" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo htmlspecialchars($success_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-4">
            <!-- Account Overview -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0">
                        <i class="fas fa-user-circle me-2 text-primary"></i>
                        Aperçu du compte
                    </h5>
                </div>
                <div class="card-body">
                    <div class="text-center mb-3">
                        <div class="avatar-circle mx-auto mb-3">
                            <i class="fas fa-user fa-3x text-muted"></i>
                        </div>
                        <h5><?php echo htmlspecialchars($user_data['username'] ?? ''); ?></h5>
                        <p class="text-muted mb-1"><?php echo htmlspecialchars($user_data['email'] ?? ''); ?></p>
                        <span class="badge bg-<?php echo $user_role === 'student' ? 'primary' : ($user_role === 'teacher' ? 'success' : 'warning'); ?>">
                            <?php echo ucfirst($user_role); ?>
                        </span>
                    </div>
                    
                    <hr>
                    
                    <div class="row text-center">
                        <div class="col-6">
                            <div class="text-muted">
                                <i class="fas fa-calendar me-1"></i>
                                Membre depuis
                            </div>
                            <small><?php echo date('M Y', strtotime($user_data['created_at'] ?? '')); ?></small>
                        </div>
                        <div class="col-6">
                            <div class="text-muted">
                                <i class="fas fa-crown me-1"></i>
                                Statut Premium
                            </div>
                            <small>
                                <?php if ($user_data['premium_status'] ?? false): ?>
                                    <span class="text-warning">Actif</span>
                                <?php else: ?>
                                    <span class="text-muted">Inactif</span>
                                <?php endif; ?>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <!-- Profile Settings -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0">
                        <i class="fas fa-edit me-2 text-success"></i>
                        Informations du profil
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" novalidate>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label">Nom d'utilisateur</label>
                                <input type="text" 
                                       class="form-control" 
                                       id="username" 
                                       name="username" 
                                       value="<?php echo htmlspecialchars($user_data['username'] ?? ''); ?>"
                                       required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Adresse e-mail</label>
                                <input type="email" 
                                       class="form-control" 
                                       id="email" 
                                       name="email" 
                                       value="<?php echo htmlspecialchars($user_data['email'] ?? ''); ?>"
                                       required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="language_preference" class="form-label">Langue préférée</label>
                                <select class="form-select" id="language_preference" name="language_preference">
                                    <option value="fr" <?php echo ($user_data['language_preference'] ?? 'fr') === 'fr' ? 'selected' : ''; ?>>Français</option>
                                    <option value="en" <?php echo ($user_data['language_preference'] ?? '') === 'en' ? 'selected' : ''; ?>>English</option>
                                    <option value="ar" <?php echo ($user_data['language_preference'] ?? '') === 'ar' ? 'selected' : ''; ?>>العربية</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Rôle</label>
                                <input type="text" 
                                       class="form-control" 
                                       value="<?php echo ucfirst($user_role); ?>"
                                       readonly>
                            </div>
                        </div>
                        
                        <div class="text-end">
                            <button type="submit" name="update_profile" class="btn btn-success">
                                <i class="fas fa-save me-2"></i>
                                Sauvegarder les modifications
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Password Change -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0">
                        <i class="fas fa-lock me-2 text-warning"></i>
                        Changer le mot de passe
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" novalidate>
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Mot de passe actuel</label>
                            <input type="password" 
                                   class="form-control" 
                                   id="current_password" 
                                   name="current_password" 
                                   required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="new_password" class="form-label">Nouveau mot de passe</label>
                                <input type="password" 
                                       class="form-control" 
                                       id="new_password" 
                                       name="new_password" 
                                       minlength="8"
                                       required>
                                <div class="form-text">Minimum 8 caractères</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="confirm_password" class="form-label">Confirmer le mot de passe</label>
                                <input type="password" 
                                       class="form-control" 
                                       id="confirm_password" 
                                       name="confirm_password" 
                                       minlength="8"
                                       required>
                            </div>
                        </div>
                        
                        <div class="text-end">
                            <button type="submit" name="change_password" class="btn btn-warning">
                                <i class="fas fa-key me-2"></i>
                                Changer le mot de passe
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
.bg-gradient-settings {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.card {
    border-radius: 12px;
    overflow: hidden;
}

.card-header {
    border-bottom: 1px solid rgba(0,0,0,0.125);
    font-weight: 600;
}

.avatar-circle {
    width: 80px;
    height: 80px;
    background: #f8f9fa;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 3px solid #e9ecef;
}

.form-control, .form-select {
    border-radius: 8px;
    border: 1px solid #dee2e6;
    transition: all 0.3s ease;
}

.form-control:focus, .form-select:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
}

.btn {
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

/* Breadcrumb styling */
.breadcrumb {
    background: transparent;
    padding: 0;
    margin: 0;
}

.breadcrumb-item a {
    color: #6c757d;
    text-decoration: none;
}

.breadcrumb-item a:hover {
    color: #667eea;
}

.breadcrumb-item.active {
    color: #667eea;
    font-weight: 500;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .container-fluid {
        padding-left: 15px;
        padding-right: 15px;
    }
    
    .display-6 {
        font-size: 1.75rem;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Password confirmation validation
    const newPassword = document.getElementById('new_password');
    const confirmPassword = document.getElementById('confirm_password');
    
    function validatePassword() {
        if (newPassword.value !== confirmPassword.value) {
            confirmPassword.setCustomValidity('Les mots de passe ne correspondent pas');
        } else {
            confirmPassword.setCustomValidity('');
        }
    }
    
    newPassword.addEventListener('change', validatePassword);
    confirmPassword.addEventListener('keyup', validatePassword);
});
</script>

<?php
// Include footer template
require_once 'includes/footer.php';
?>

