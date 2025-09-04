<?php
/**
 * Premium Management Page
 * Phase 4G: Premium Status and Upgrade Management
 * Allows students to view premium status and manage subscription
 */

// Include session initialization for proper session handling
require_once 'session_init.php';

// Include authentication helpers
require_once 'auth.php';
require_once 'db_connect.php';

// Redirect user to login page if they are not logged in
requireLogin();

// Ensure only students can access this page
if (getUserRole() !== 'student') {
    header('Location: index.php');
    exit();
}

// Get student information
$user_id = getUserId();
$username = getUsername();
$is_premium = isPremium();
$premium_expires_at = $_SESSION['premium_expires_at'] ?? null;

// Get premium statistics
$premium_stats = [
    'premium_subjects' => 0,
    'free_subjects' => 0,
    'total_subjects' => 0,
    'locked_subjects' => 0
];

try {
    $pdo = getDBConnection();
    if ($pdo) {
        $grade_id = getUserGrade();
        
        if ($grade_id) {
            // Get subject statistics
            $stmt = $pdo->prepare("
                SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN premium_required = 1 THEN 1 ELSE 0 END) as premium_required,
                    SUM(CASE WHEN premium_required = 0 THEN 1 ELSE 0 END) as free
                FROM subjects 
                WHERE grade_id = ?
            ");
            $stmt->execute([$grade_id]);
            $stats = $stmt->fetch();
            
            if ($stats) {
                $premium_stats['total_subjects'] = $stats['total'];
                $premium_stats['premium_subjects'] = $stats['premium_required'];
                $premium_stats['free_subjects'] = $stats['free'];
                $premium_stats['locked_subjects'] = $is_premium ? 0 : $stats['premium_required'];
            }
        }
    }
} catch (PDOException $e) {
    error_log("Premium page database error: " . $e->getMessage());
}

// Calculate premium expiry info
$premium_status_info = [];
if ($is_premium && $premium_expires_at) {
    $expires_date = new DateTime($premium_expires_at);
    $now = new DateTime();
    $diff = $now->diff($expires_date);
    
    if ($expires_date > $now) {
        $premium_status_info['status'] = 'active';
        $premium_status_info['expires_in_days'] = $diff->days;
        $premium_status_info['expires_date'] = $expires_date->format('d/m/Y');
        $premium_status_info['is_expiring_soon'] = $diff->days <= 7;
    } else {
        $premium_status_info['status'] = 'expired';
        $premium_status_info['expired_days_ago'] = $diff->days;
    }
} elseif ($is_premium) {
    $premium_status_info['status'] = 'permanent';
} else {
    $premium_status_info['status'] = 'free';
}

// Include header
require_once 'includes/header.php';
?>

<style>
    .premium-header {
        background: linear-gradient(135deg, var(--jc-deep-navy), #2a5298);
        color: white;
        padding: 3rem 1.5rem;
        border-radius: 0.75rem;
        margin-bottom: 2rem;
        text-align: center;
        position: relative;
        overflow: hidden;
    }

    .premium-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><radialGradient id="grad"><stop offset="0%" stop-color="rgba(255,255,255,0.1)"/><stop offset="100%" stop-color="rgba(255,255,255,0.05)"/></radialGradient></defs><circle cx="20" cy="20" r="2" fill="url(%23grad)"/><circle cx="80" cy="30" r="1.5" fill="url(%23grad)"/><circle cx="60" cy="70" r="1" fill="url(%23grad)"/><circle cx="30" cy="80" r="2.5" fill="url(%23grad)"/></svg>');
        opacity: 0.3;
    }

    .premium-header h1 {
        font-family: 'Playfair Display', serif;
        font-weight: 700;
        font-size: 2.2rem;
        margin-bottom: 0.5rem;
        position: relative;
        z-index: 1;
    }

    .status-card {
        background: white;
        border-radius: 1rem;
        padding: 2rem;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        margin-bottom: 2rem;
        position: relative;
        overflow: hidden;
    }

    .status-premium {
        background: linear-gradient(135deg, #fff8e1, #fff3c4);
        border: 2px solid var(--jc-gold);
    }

    .status-premium::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 100px;
        height: 100px;
        background: radial-gradient(circle, rgba(212, 175, 55, 0.1) 0%, transparent 70%);
        z-index: 1;
    }

    .status-free {
        background: linear-gradient(135deg, #f8f9fa, #e9ecef);
        border: 2px solid #dee2e6;
    }

    .status-icon {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        margin-bottom: 1rem;
    }

    .status-premium .status-icon {
        background: linear-gradient(135deg, var(--jc-gold), #b8941f);
        color: white;
    }

    .status-free .status-icon {
        background: linear-gradient(135deg, #6c757d, #495057);
        color: white;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        margin: 2rem 0;
    }

    .stat-card {
        background: white;
        border-radius: 0.75rem;
        padding: 1.5rem;
        text-align: center;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.12);
    }

    .stat-number {
        font-size: 2rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
        display: block;
    }

    .stat-free .stat-number {
        color: #28a745;
    }

    .stat-premium .stat-number {
        color: var(--jc-gold);
    }

    .stat-locked .stat-number {
        color: #dc3545;
    }

    .stat-total .stat-number {
        color: #007bff;
    }

    .features-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 1.5rem;
        margin: 2rem 0;
    }

    .feature-card {
        background: white;
        border-radius: 0.75rem;
        padding: 1.5rem;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    }

    .feature-premium {
        border-left: 4px solid var(--jc-gold);
    }

    .feature-free {
        border-left: 4px solid #28a745;
    }

    .feature-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 1rem;
        font-size: 1.2rem;
    }

    .feature-premium .feature-icon {
        background: rgba(212, 175, 55, 0.2);
        color: var(--jc-gold);
    }

    .feature-free .feature-icon {
        background: rgba(40, 167, 69, 0.2);
        color: #28a745;
    }

    .upgrade-card {
        background: linear-gradient(135deg, var(--jc-gold), #b8941f);
        color: white;
        border-radius: 1rem;
        padding: 2rem;
        text-align: center;
        margin: 2rem 0;
        position: relative;
        overflow: hidden;
    }

    .upgrade-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="crown" patternUnits="userSpaceOnUse" width="20" height="20"><path d="M10 5 L15 15 L10 10 L5 15 Z" fill="rgba(255,255,255,0.05)"/></pattern></defs><rect width="100" height="100" fill="url(%23crown)"/></svg>');
        opacity: 0.3;
    }

    .upgrade-card h3 {
        position: relative;
        z-index: 1;
        font-family: 'Playfair Display', serif;
        font-weight: 700;
        margin-bottom: 1rem;
    }

    .upgrade-card p {
        position: relative;
        z-index: 1;
        opacity: 0.9;
        margin-bottom: 1.5rem;
    }

    .btn-upgrade {
        background: rgba(255, 255, 255, 0.2);
        border: 2px solid rgba(255, 255, 255, 0.3);
        color: white;
        padding: 0.75rem 2rem;
        border-radius: 50px;
        font-weight: 600;
        transition: all 0.3s ease;
        position: relative;
        z-index: 1;
    }

    .btn-upgrade:hover {
        background: white;
        color: var(--jc-gold);
        border-color: white;
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
    }

    .alert-expiring {
        background: linear-gradient(135deg, #fff3cd, #ffeaa7);
        border: 1px solid #ffd54f;
        color: #856404;
        border-radius: 0.75rem;
        padding: 1rem;
        margin-bottom: 2rem;
    }

    .back-link {
        color: var(--jc-deep-navy);
        text-decoration: none;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        margin-bottom: 2rem;
        transition: color 0.3s ease;
    }

    .back-link:hover {
        color: var(--jc-gold);
    }

    .back-link i {
        margin-right: 0.5rem;
    }

    @media (max-width: 768px) {
        .premium-header {
            padding: 2rem 1rem;
        }
        
        .premium-header h1 {
            font-size: 1.8rem;
        }
        
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }
        
        .features-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<main class="container my-5">
    <!-- Back to Dashboard Link -->
    <a href="student_dashboard.php" class="back-link">
        <i class="fas fa-arrow-left"></i>
        Retour au tableau de bord
    </a>

    <!-- Page Header -->
    <div class="premium-header shadow">
        <i class="fas fa-crown fa-3x mb-3" style="color: var(--jc-gold);"></i>
        <h1>Gestion Premium</h1>
        <p>Gérez votre abonnement et découvrez les avantages premium</p>
    </div>

    <!-- Premium Status Alerts -->
    <?php if ($premium_status_info['status'] === 'active' && $premium_status_info['is_expiring_soon']): ?>
        <div class="alert-expiring">
            <div class="d-flex align-items-center">
                <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
                <div>
                    <h5 class="mb-1">Votre abonnement premium expire bientôt !</h5>
                    <p class="mb-0">Votre accès premium expire dans <?php echo $premium_status_info['expires_in_days']; ?> jour(s) le <?php echo $premium_status_info['expires_date']; ?>.</p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Premium Status Card -->
    <div class="status-card <?php echo $is_premium ? 'status-premium' : 'status-free'; ?>">
        <div class="row align-items-center">
            <div class="col-md-2 text-center">
                <div class="status-icon">
                    <?php if ($is_premium): ?>
                        <i class="fas fa-crown"></i>
                    <?php else: ?>
                        <i class="fas fa-user"></i>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-10">
                <div class="row">
                    <div class="col-md-8">
                        <h3 class="mb-2">
                            <?php if ($is_premium): ?>
                                <i class="fas fa-star text-warning me-2"></i>Compte Premium Actif
                            <?php else: ?>
                                Compte Gratuit
                            <?php endif; ?>
                        </h3>
                        <p class="mb-0 text-muted">
                            <?php if ($premium_status_info['status'] === 'active'): ?>
                                Votre abonnement premium expire le <?php echo $premium_status_info['expires_date']; ?>
                            <?php elseif ($premium_status_info['status'] === 'permanent'): ?>
                                Vous avez un accès premium permanent
                            <?php elseif ($premium_status_info['status'] === 'expired'): ?>
                                Votre abonnement premium a expiré il y a <?php echo $premium_status_info['expired_days_ago']; ?> jour(s)
                            <?php else: ?>
                                Vous utilisez actuellement la version gratuite de Julia Center
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <?php if (!$is_premium || $premium_status_info['status'] === 'expired'): ?>
                            <a href="payment-request.php" class="btn btn-warning btn-lg">
                                <i class="fas fa-crown me-2"></i>Passer au Premium
                            </a>
                        <?php elseif ($premium_status_info['is_expiring_soon']): ?>
                            <a href="payment-request.php" class="btn btn-success btn-lg">
                                <i class="fas fa-refresh me-2"></i>Renouveler
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics -->
    <div class="stats-grid">
        <div class="stat-card stat-total">
            <span class="stat-number"><?php echo $premium_stats['total_subjects']; ?></span>
            <div class="stat-label">Matières Totales</div>
            <small class="text-muted">Dans votre niveau</small>
        </div>
        <div class="stat-card stat-free">
            <span class="stat-number"><?php echo $premium_stats['free_subjects']; ?></span>
            <div class="stat-label">Matières Gratuites</div>
            <small class="text-muted">Accès libre</small>
        </div>
        <div class="stat-card stat-premium">
            <span class="stat-number"><?php echo $premium_stats['premium_subjects']; ?></span>
            <div class="stat-label">Matières Premium</div>
            <small class="text-muted">Contenu exclusif</small>
        </div>
        <?php if (!$is_premium && $premium_stats['locked_subjects'] > 0): ?>
            <div class="stat-card stat-locked">
                <span class="stat-number"><?php echo $premium_stats['locked_subjects']; ?></span>
                <div class="stat-label">Matières Verrouillées</div>
                <small class="text-muted">Nécessitent Premium</small>
            </div>
        <?php endif; ?>
    </div>

    <!-- Features Comparison -->
    <div class="row">
        <div class="col-12 mb-4">
            <h3 class="text-center mb-4">
                <i class="fas fa-list-ul me-2"></i>
                Fonctionnalités et Avantages
            </h3>
        </div>
    </div>

    <div class="features-grid">
        <!-- Free Features -->
        <div class="feature-card feature-free">
            <div class="feature-icon">
                <i class="fas fa-unlock"></i>
            </div>
            <h5 class="mb-3">Accès Gratuit</h5>
            <ul class="list-unstyled">
                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Matières de base</li>
                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Leçons gratuites</li>
                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Exercices limités</li>
                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Support communautaire</li>
            </ul>
        </div>

        <!-- Premium Features -->
        <div class="feature-card feature-premium">
            <div class="feature-icon">
                <i class="fas fa-crown"></i>
            </div>
            <h5 class="mb-3">Avantages Premium</h5>
            <ul class="list-unstyled">
                <li class="mb-2"><i class="fas fa-star text-warning me-2"></i>Toutes les matières</li>
                <li class="mb-2"><i class="fas fa-star text-warning me-2"></i>Séances live illimitées</li>
                <li class="mb-2"><i class="fas fa-star text-warning me-2"></i>Exercices avancés</li>
                <li class="mb-2"><i class="fas fa-star text-warning me-2"></i>Support prioritaire</li>
                <li class="mb-2"><i class="fas fa-star text-warning me-2"></i>Accès aux enregistrements</li>
                <li class="mb-2"><i class="fas fa-star text-warning me-2"></i>Contenu exclusif</li>
            </ul>
        </div>
    </div>

    <?php if (!$is_premium): ?>
        <!-- Upgrade Call-to-Action -->
        <div class="upgrade-card">
            <i class="fas fa-rocket fa-3x mb-3"></i>
            <h3>Débloquez Votre Potentiel</h3>
            <p>Accédez à tout le contenu premium et boostez votre réussite scolaire avec nos cours exclusifs et notre support personnalisé.</p>
            <a href="payment-request.php" class="btn btn-upgrade btn-lg">
                <i class="fas fa-crown me-2"></i>Devenir Premium Maintenant
            </a>
        </div>
    <?php endif; ?>

    <!-- Help Section -->
    <div class="row mt-5">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center p-4">
                    <h5 class="card-title">
                        <i class="fas fa-question-circle text-primary me-2"></i>
                        Besoin d'aide ?
                    </h5>
                    <p class="card-text text-muted mb-3">
                        Notre équipe de support est là pour vous aider avec votre abonnement premium.
                    </p>
                    <a href="my-support.php" class="btn btn-outline-primary">
                        <i class="fas fa-headset me-2"></i>Contacter le Support
                    </a>
                </div>
            </div>
        </div>
    </div>
</main>

<?php
// Include footer
require_once 'includes/footer.php';
?>