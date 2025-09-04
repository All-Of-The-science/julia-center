<?php
/**
 * Manager Dashboard
 * Phase 5B: Manager Dashboard HTML
 * This page provides the main dashboard interface for managers
 */

// Include session initialization for proper session handling
require_once '../session_init.php';

// Include authentication helpers
require_once '../auth.php';

// Require manager authentication - redirects if not logged in or not a manager
requireManager();

// Get manager information for display
$manager_name = getUsername();
$manager_email = getUserEmail();

// Initialize statistics
$stats = [
    'total_users' => 0,
    'premium_users' => 0,
    'active_teachers' => 0,
    'total_subjects' => 0,
    'students' => 0,
    'pending_applications' => 0,
    'recent_registrations' => 0,
    'total_assignments' => 0,
    'contact_messages' => 0,
    'unread_messages' => 0
];

// Fetch real statistics from database
try {
    require_once '../db_connect.php';
    $pdo = getDBConnection();
    
    if ($pdo) {
        // Total users (excluding managers for user count)
        $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('student', 'teacher')");
        $stats['total_users'] = $stmt->fetchColumn();
        
        // Students count
        $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'");
        $stats['students'] = $stmt->fetchColumn();
        
        // Premium users (active premium status)
        $stmt = $pdo->query("
            SELECT COUNT(*) FROM users 
            WHERE premium_status = 1 
            AND (premium_expires_at IS NULL OR premium_expires_at > NOW())
        ");
        $stats['premium_users'] = $stmt->fetchColumn();
        
        // Active teachers
        $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'teacher'");
        $stats['active_teachers'] = $stmt->fetchColumn();
        
        // Total subjects available
        $stmt = $pdo->query("SELECT COUNT(*) FROM subjects");
        $stats['total_subjects'] = $stmt->fetchColumn();
        
        // Pending teacher applications
        $stmt = $pdo->query("SELECT COUNT(*) FROM teacher_applications WHERE status = 'pending'");
        $stats['pending_applications'] = $stmt->fetchColumn();
        
        // Recent registrations (last 30 days)
        $stmt = $pdo->query("
            SELECT COUNT(*) FROM users 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            AND role IN ('student', 'teacher')
        ");
        $stats['recent_registrations'] = $stmt->fetchColumn();
        
        // Total teacher-subject assignments
        $stmt = $pdo->query("SELECT COUNT(*) FROM teacher_subjects");
        $stats['total_assignments'] = $stmt->fetchColumn();
        
        // Contact messages statistics - only count parent conversations
        if ($pdo->query("SELECT 1 FROM information_schema.tables WHERE table_name = 'contact_messages'")->fetchColumn()) {
            $stmt = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status != 'archived' AND parent_id IS NULL");
            $stats['contact_messages'] = $stmt->fetchColumn();
            
            $stmt = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'unread' AND parent_id IS NULL");
            $stats['unread_messages'] = $stmt->fetchColumn();
        }
        
        // Calculate some percentages
        if ($stats['total_users'] > 0) {
            $stats['premium_percentage'] = round(($stats['premium_users'] / $stats['total_users']) * 100);
            $stats['teacher_percentage'] = round(($stats['active_teachers'] / $stats['total_users']) * 100);
        } else {
            $stats['premium_percentage'] = 0;
            $stats['teacher_percentage'] = 0;
        }
        
    }
} catch (PDOException $e) {
    // If database error, stats will remain 0
    if (function_exists('isDevelopment') && isDevelopment()) {
        error_log("Error fetching dashboard statistics: " . $e->getMessage());
    }
    $stats['premium_percentage'] = 0;
    $stats['teacher_percentage'] = 0;
}

// Include header template
require_once '../includes/header.php';
?>

<main class="container-fluid py-4">
    <!-- Welcome Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="bg-gradient-primary text-white rounded-3 p-4 shadow-sm">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="display-6 mb-2">
                            <i class="fas fa-tachometer-alt me-3"></i>
                            Tableau de Bord Manager
                        </h1>
                        <p class="mb-0 opacity-75">
                            Bienvenue, <strong><?php echo htmlspecialchars($manager_name); ?></strong>
                        </p>
                        <small class="opacity-50">
                            Gérez votre plateforme e-learning depuis ce panneau de contrôle
                        </small>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="text-white-50">
                            <i class="fas fa-calendar-alt me-2"></i>
                            <?php echo date('d/m/Y'); ?>
                        </div>
                        <div class="text-white-50">
                            <i class="fas fa-clock me-2"></i>
                            <?php echo date('H:i'); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Stats Row -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="text-primary mb-3">
                        <i class="fas fa-users fa-2x"></i>
                    </div>
                    <h5 class="card-title text-muted">Utilisateurs Totaux</h5>
                    <h2 class="text-primary mb-0"><?php echo number_format($stats['total_users']); ?></h2>
                    <small class="text-muted">Étudiants et professeurs</small>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="text-success mb-3">
                        <i class="fas fa-crown fa-2x"></i>
                    </div>
                    <h5 class="card-title text-muted">Comptes Premium</h5>
                    <h2 class="text-success mb-0"><?php echo number_format($stats['premium_users']); ?></h2>
                    <small class="text-muted">
                        <?php echo $stats['premium_percentage']; ?>% des utilisateurs
                    </small>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="text-warning mb-3">
                        <i class="fas fa-chalkboard-teacher fa-2x"></i>
                    </div>
                    <h5 class="card-title text-muted">Professeurs Actifs</h5>
                    <h2 class="text-warning mb-0"><?php echo number_format($stats['active_teachers']); ?></h2>
                    <small class="text-muted">
                        <?php echo $stats['teacher_percentage']; ?>% des utilisateurs
                    </small>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="text-info mb-3">
                        <i class="fas fa-book-open fa-2x"></i>
                    </div>
                    <h5 class="card-title text-muted">Matières Disponibles</h5>
                    <h2 class="text-info mb-0"><?php echo number_format($stats['total_subjects']); ?></h2>
                    <small class="text-muted">
                        <?php echo $stats['total_assignments']; ?> affectations actives
                    </small>
                </div>
            </div>
        </div>
    </div>

    <!-- Management Cards -->
    <div class="row">
        <div class="col-12 mb-4">
            <h3 class="text-muted mb-3">
                <i class="fas fa-cogs me-2"></i>
                Outils de Gestion
            </h3>
        </div>

        <!-- User Management Card -->
        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100 hover-lift">
                <div class="card-body text-center p-4">
                    <div class="text-primary mb-3">
                        <i class="fas fa-users-cog fa-3x"></i>
                    </div>
                    <h5 class="card-title font-weight-bold">Gestion des Utilisateurs</h5>
                    <p class="card-text text-muted">
                        Gérez les comptes étudiants, professeurs et leurs statuts premium. 
                        Approuvez ou rejetez les demandes d'inscription.
                    </p>
                    <div class="mt-auto">
                        <a href="users.php" class="btn btn-primary btn-lg w-100">
                            <i class="fas fa-arrow-right me-2"></i>
                            Gérer les Utilisateurs
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content Management Card -->
        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100 hover-lift">
                <div class="card-body text-center p-4">
                    <div class="text-success mb-3">
                        <i class="fas fa-book fa-3x"></i>
                    </div>
                    <h5 class="card-title font-weight-bold">Gestion du Contenu</h5>
                    <p class="card-text text-muted">
                        Administrez les classes, matières et modules. 
                        Contrôlez le contenu gratuit et premium de la plateforme.
                    </p>
                    <div class="mt-auto">
                        <a href="content.php" class="btn btn-success btn-lg w-100">
                            <i class="fas fa-arrow-right me-2"></i>
                            Gérer le Contenu
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Teacher Management Card -->
        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100 hover-lift">
                <div class="card-body text-center p-4">
                    <div class="text-success mb-3">
                        <i class="fas fa-chalkboard-teacher fa-3x"></i>
                    </div>
                    <h5 class="card-title font-weight-bold">Gestion des Professeurs</h5>
                    <p class="card-text text-muted">
                        Gérez les professeurs actifs, leurs affectations de matières 
                        et leurs informations personnelles.
                    </p>
                    <div class="mt-auto">
                        <a href="teachers.php" class="btn btn-success btn-lg w-100">
                            <i class="fas fa-arrow-right me-2"></i>
                            Gérer les Professeurs
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Teacher Applications Card -->
        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100 hover-lift">
                <div class="card-body text-center p-4">
                    <div class="text-warning mb-3">
                        <i class="fas fa-user-check fa-3x"></i>
                    </div>
                    <h5 class="card-title font-weight-bold">Demandes Professeurs</h5>
                    <p class="card-text text-muted">
                        Examinez et approuvez les candidatures des professeurs. 
                        Assignez les matières et classes appropriées.
                    </p>
                    <div class="mt-auto">
                        <a href="teacher-requests.php" class="btn btn-warning btn-lg w-100">
                            <i class="fas fa-arrow-right me-2"></i>
                            Examiner les Demandes
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payment Management Card -->
        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100 hover-lift">
                <div class="card-body text-center p-4">
                    <div class="text-info mb-3">
                        <i class="fas fa-credit-card fa-3x"></i>
                    </div>
                    <h5 class="card-title font-weight-bold">Gestion des Paiements</h5>
                    <p class="card-text text-muted">
                        Traitez les demandes de paiement D17. 
                        Activez les comptes premium après vérification.
                    </p>
                    <div class="mt-auto">
                        <a href="payment-requests.php" class="btn btn-info btn-lg w-100">
                            <i class="fas fa-arrow-right me-2"></i>
                            Gérer les Paiements
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Live Sessions Management Card -->
        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100 hover-lift">
                <div class="card-body text-center p-4">
                    <div class="text-danger mb-3">
                        <i class="fas fa-video fa-3x"></i>
                    </div>
                    <h5 class="card-title font-weight-bold">Séances en Direct</h5>
                    <p class="card-text text-muted">
                        Supervisez le calendrier des séances en direct. 
                        Gérez les liens de réunion et les enregistrements.
                    </p>
                    <div class="mt-auto">
                        <a href="live-sessions.php" class="btn btn-danger btn-lg w-100">
                            <i class="fas fa-arrow-right me-2"></i>
                            Gérer les Séances
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact Messages Card -->
        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100 hover-lift">
                <div class="card-body text-center p-4">
                    <div class="text-primary mb-3 position-relative">
                        <i class="fas fa-comments fa-3x"></i>
                        <?php if ($stats['unread_messages'] > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                <?= $stats['unread_messages'] ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <h5 class="card-title font-weight-bold">Messages de Contact</h5>
                    <p class="card-text text-muted">
                        Répondez aux messages des utilisateurs via l'interface de chat. 
                        <?= $stats['unread_messages'] ?> message<?= $stats['unread_messages'] != 1 ? 's' : '' ?> non lu<?= $stats['unread_messages'] != 1 ? 's' : '' ?>.
                    </p>
                    <div class="mt-auto">
                        <a href="contact-messages.php" class="btn btn-primary btn-lg w-100<?= $stats['unread_messages'] > 0 ? ' position-relative' : '' ?>">
                            <i class="fas fa-arrow-right me-2"></i>
                            Gérer les Messages
                            <?php if ($stats['unread_messages'] > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark">
                                    <?= $stats['unread_messages'] ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- System Settings Card -->
        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100 hover-lift">
                <div class="card-body text-center p-4">
                    <div class="text-secondary mb-3">
                        <i class="fas fa-cog fa-3x"></i>
                    </div>
                    <h5 class="card-title font-weight-bold">Paramètres Système</h5>
                    <p class="card-text text-muted">
                        Configurez les paramètres globaux de la plateforme. 
                        Gérez les informations de contact et les préférences.
                    </p>
                    <div class="mt-auto">
                        <a href="settings.php" class="btn btn-secondary btn-lg w-100">
                            <i class="fas fa-arrow-right me-2"></i>
                            Paramètres
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions Section -->
    <div class="row mt-5">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0">
                        <i class="fas fa-bolt me-2"></i>
                        Actions Rapides
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-2">
                            <button class="btn btn-outline-primary w-100" onclick="location.href='users.php'">
                                <i class="fas fa-user-plus me-2"></i>
                                Nouveaux Utilisateurs
                                <?php if ($stats['recent_registrations'] > 0): ?>
                                    <span class="badge bg-primary ms-2"><?php echo $stats['recent_registrations']; ?></span>
                                <?php endif; ?>
                            </button>
                        </div>
                        <div class="col-md-3 mb-2">
                            <button class="btn btn-outline-warning w-100" onclick="location.href='teacher-requests.php?status=pending'">
                                <i class="fas fa-clipboard-check me-2"></i>
                                Demandes en Attente
                                <?php if ($stats['pending_applications'] > 0): ?>
                                    <span class="badge bg-warning text-dark ms-2"><?php echo $stats['pending_applications']; ?></span>
                                <?php endif; ?>
                            </button>
                        </div>
                        <div class="col-md-3 mb-2">
                            <button class="btn btn-outline-info w-100" onclick="location.href='payment-requests.php?status=pending'">
                                <i class="fas fa-money-bill-wave me-2"></i>
                                Paiements à Vérifier
                                <span class="badge bg-info ms-2">0</span>
                            </button>
                        </div>
                        <div class="col-md-3 mb-2">
                            <button class="btn btn-outline-success w-100" onclick="location.href='content.php?action=add'">
                                <i class="fas fa-plus-circle me-2"></i>
                                Ajouter du Contenu
                                <span class="badge bg-success ms-2"><?php echo $stats['total_subjects']; ?></span>
                            </button>
                        </div>
                        <div class="col-md-3 mb-2">
                            <button class="btn btn-outline-primary w-100" onclick="location.href='contact-messages.php'">
                                <i class="fas fa-envelope me-2"></i>
                                Messages de Contact
                                <?php if ($stats['unread_messages'] > 0): ?>
                                    <span class="badge bg-danger ms-2"><?php echo $stats['unread_messages']; ?></span>
                                <?php else: ?>
                                    <span class="badge bg-secondary ms-2"><?php echo $stats['contact_messages']; ?></span>
                                <?php endif; ?>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
.bg-gradient-primary {
    background: linear-gradient(135deg, var(--jc-deep-navy) 0%, #2a4d7a 100%);
}

.hover-lift {
    transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
}

.hover-lift:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15) !important;
}

.card-body .btn {
    transition: all 0.3s ease;
}

.card-body .btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.font-weight-bold {
    font-weight: 600;
}

/* Custom styles for better visual hierarchy */
.display-6 {
    font-family: 'Playfair Display', serif;
    font-weight: 700;
}

.card-title {
    color: var(--jc-deep-navy);
    font-family: 'Playfair Display', serif;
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

<?php
// Include footer template
require_once '../includes/footer.php';
?>

