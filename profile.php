<?php
/**
 * User Profile Display Page - Phase 13A
 * This page displays user profile information (read-only)
 */

// Include session initialization for proper session handling
require_once 'session_init.php';

// Include authentication helpers
require_once 'auth.php';

// Require user to be logged in
requireLogin();

// Include database connection
require_once 'db_connect.php';

// Get user information from session
$user_id = getUserId();
$username = getUsername();
$user_role = getUserRole();
$user_email = getUserEmail();
$user_grade_id = getUserGradeId();

// Initialize variables
$error_message = '';
$user_data = [];
$grade_name = null;

// Fetch user data from database
try {
    $pdo = getDBConnection();
    
    if ($pdo) {
        // Fetch user data with grade information if applicable
        $stmt = $pdo->prepare("
            SELECT u.id, u.username, u.email, u.role, u.grade_id, u.premium_status, 
                   u.premium_expires_at, u.language_preference, u.created_at,
                   g.name as grade_name
            FROM users u
            LEFT JOIN grades g ON u.grade_id = g.id
            WHERE u.id = ?
        ");
        $stmt->execute([$user_id]);
        $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user_data) {
            $grade_name = $user_data['grade_name'];
        }
    }
} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération des données utilisateur.";
    error_log("Error fetching user data: " . $e->getMessage());
}

// Include header template
require_once 'includes/header.php';
?>

<main class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="bg-gradient-profile text-white rounded-3 p-4 shadow-sm">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="display-6 mb-2">
                            <i class="fas fa-user me-3"></i>
                            Mon Profil
                        </h1>
                        <p class="mb-0 opacity-75">
                            Informations de votre compte
                        </p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="text-white-50">
                            <i class="fas fa-calendar me-2"></i>
                            Membre depuis <?php echo date('M Y', strtotime($user_data['created_at'] ?? '')); ?>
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
                        <i class="fas fa-user me-1"></i>Profil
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

    <div class="row">
        <div class="col-lg-4">
            <!-- Profile Avatar -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body text-center">
                    <div class="avatar-large mx-auto mb-3">
                        <i class="fas fa-user fa-4x text-muted"></i>
                    </div>
                    <h3 class="mb-2"><?php echo htmlspecialchars($user_data['username'] ?? ''); ?></h3>
                    <p class="text-muted mb-3"><?php echo htmlspecialchars($user_data['email'] ?? ''); ?></p>
                    
                    <!-- Role Badge -->
                    <span class="badge fs-6 bg-<?php echo $user_role === 'student' ? 'primary' : ($user_role === 'teacher' ? 'success' : 'warning'); ?> mb-3">
                        <i class="fas fa-<?php echo $user_role === 'student' ? 'graduation-cap' : ($user_role === 'teacher' ? 'chalkboard-teacher' : 'user-shield'); ?> me-2"></i>
                        <?php echo ucfirst($user_role); ?>
                    </span>
                    
                    <!-- Premium Status -->
                    <?php if ($user_data['premium_status'] ?? false): ?>
                        <div class="premium-badge">
                            <i class="fas fa-crown text-warning me-2"></i>
                            <span class="text-warning fw-bold">Premium</span>
                            <?php if ($user_data['premium_expires_at']): ?>
                                <small class="d-block text-muted">
                                    Expire le <?php echo date('d/m/Y', strtotime($user_data['premium_expires_at'])); ?>
                                </small>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="free-badge">
                            <i class="fas fa-user-circle text-muted me-2"></i>
                            <span class="text-muted">Compte gratuit</span>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Actions -->
                    <div class="mt-4">
                        <a href="settings.php" class="btn btn-outline-primary">
                            <i class="fas fa-edit me-2"></i>
                            Modifier le profil
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <!-- Profile Information -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0">
                        <i class="fas fa-info-circle me-2 text-primary"></i>
                        Informations du compte
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="info-item">
                                <label class="info-label">
                                    <i class="fas fa-user me-2 text-primary"></i>
                                    Nom d'utilisateur
                                </label>
                                <div class="info-value">
                                    <?php echo htmlspecialchars($user_data['username'] ?? ''); ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="info-item">
                                <label class="info-label">
                                    <i class="fas fa-envelope me-2 text-primary"></i>
                                    Adresse e-mail
                                </label>
                                <div class="info-value">
                                    <?php echo htmlspecialchars($user_data['email'] ?? ''); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="info-item">
                                <label class="info-label">
                                    <i class="fas fa-user-tag me-2 text-primary"></i>
                                    Rôle
                                </label>
                                <div class="info-value">
                                    <span class="badge bg-<?php echo $user_role === 'student' ? 'primary' : ($user_role === 'teacher' ? 'success' : 'warning'); ?>">
                                        <?php echo ucfirst($user_role); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <?php if ($user_role === 'student' && $grade_name): ?>
                        <div class="col-md-6 mb-3">
                            <div class="info-item">
                                <label class="info-label">
                                    <i class="fas fa-graduation-cap me-2 text-primary"></i>
                                    Classe
                                </label>
                                <div class="info-value">
                                    <?php echo htmlspecialchars($grade_name); ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="info-item">
                                <label class="info-label">
                                    <i class="fas fa-language me-2 text-primary"></i>
                                    Langue préférée
                                </label>
                                <div class="info-value">
                                    <?php 
                                    $language_map = [
                                        'fr' => 'Français',
                                        'en' => 'English', 
                                        'ar' => 'العربية'
                                    ];
                                    $lang_pref = $user_data['language_preference'] ?? 'fr';
                                    echo $language_map[$lang_pref] ?? 'Français';
                                    ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="info-item">
                                <label class="info-label">
                                    <i class="fas fa-calendar-plus me-2 text-primary"></i>
                                    Membre depuis
                                </label>
                                <div class="info-value">
                                    <?php echo date('d F Y', strtotime($user_data['created_at'] ?? '')); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Account Status -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0">
                        <i class="fas fa-shield-alt me-2 text-success"></i>
                        Statut du compte
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="status-item">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="status-icon me-3">
                                        <i class="fas fa-crown text-warning"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-1">Statut Premium</h6>
                                        <?php if ($user_data['premium_status'] ?? false): ?>
                                            <span class="badge bg-warning text-dark">
                                                <i class="fas fa-check me-1"></i>Actif
                                            </span>
                                            <?php if ($user_data['premium_expires_at']): ?>
                                                <small class="d-block text-muted mt-1">
                                                    Expire le <?php echo date('d F Y', strtotime($user_data['premium_expires_at'])); ?>
                                                </small>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">
                                                <i class="fas fa-times me-1"></i>Inactif
                                            </span>
                                            <small class="d-block text-muted mt-1">
                                                <a href="payment-request.php" class="text-decoration-none">
                                                    Passer au premium
                                                </a>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="status-item">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="status-icon me-3">
                                        <i class="fas fa-check-circle text-success"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-1">Compte vérifié</h6>
                                        <span class="badge bg-success">
                                            <i class="fas fa-check me-1"></i>Actif
                                        </span>
                                        <small class="d-block text-muted mt-1">
                                            Votre compte est vérifié et actif
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
.bg-gradient-profile {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.card {
    border-radius: 12px;
    overflow: hidden;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
}

.card-header {
    border-bottom: 1px solid rgba(0,0,0,0.125);
    font-weight: 600;
}

.avatar-large {
    width: 120px;
    height: 120px;
    background: #f8f9fa;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 4px solid #e9ecef;
    margin: 0 auto;
}

.info-item {
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 8px;
    border-left: 4px solid var(--jc-deep-navy);
}

.info-label {
    font-size: 0.875rem;
    font-weight: 600;
    color: #6c757d;
    margin-bottom: 0.5rem;
    display: block;
}

.info-value {
    font-size: 1rem;
    color: #212529;
    font-weight: 500;
}

.status-icon {
    width: 40px;
    height: 40px;
    background: #f8f9fa;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
}

.premium-badge, .free-badge {
    padding: 0.75rem;
    border-radius: 8px;
    background: #f8f9fa;
    border: 1px solid #e9ecef;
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
    color: var(--jc-deep-navy);
}

.breadcrumb-item.active {
    color: var(--jc-deep-navy);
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
    
    .avatar-large {
        width: 100px;
        height: 100px;
    }
    
    .info-item {
        margin-bottom: 1rem;
    }
}

/* Dark mode support */
@media (prefers-color-scheme: dark) {
    .info-item {
        background: #343a40;
        border-left-color: var(--jc-gold);
    }
    
    .info-label {
        color: #adb5bd;
    }
    
    .info-value {
        color: #ffffff;
    }
    
    .status-icon {
        background: #343a40;
    }
}
</style>

<?php
// Include footer template
require_once 'includes/footer.php';
?>