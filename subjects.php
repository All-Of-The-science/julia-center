<?php
/**
 * Subjects Listing Page
 * Phase 4E: Subject Access Control
 * Displays subjects for the student's grade with premium access restrictions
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

// Get student's grade ID
$student_grade_id = getUserGrade();

// If student doesn't have a grade assigned, show error
if ($student_grade_id === null) {
    $error_message = "Aucun niveau d'études n'est assigné à votre compte. Veuillez contacter l'administration.";
    $subjects = [];
    $grade_name = "Non défini";
} else {
    // Get database connection
    $db = getDBConnection();
    
    if ($db === null) {
        $error_message = "Erreur de connexion à la base de données.";
        $subjects = [];
        $grade_name = "Non défini";
    } else {
        try {
            // Get grade name
            $grade_stmt = $db->prepare("SELECT name FROM grades WHERE id = ?");
            $grade_stmt->execute([$student_grade_id]);
            $grade_result = $grade_stmt->fetch();
            $grade_name = $grade_result ? $grade_result['name'] : "Niveau inconnu";
            
            // Get subjects for this grade
            $subjects_stmt = $db->prepare("
                SELECT id, name, description, premium_required, order_num 
                FROM subjects 
                WHERE grade_id = ? 
                ORDER BY order_num ASC, name ASC
            ");
            $subjects_stmt->execute([$student_grade_id]);
            $subjects = $subjects_stmt->fetchAll();
            
            $error_message = null;
            
        } catch (PDOException $e) {
            $error_message = "Erreur lors de la récupération des matières.";
            $subjects = [];
            $grade_name = "Erreur";
            
            // Log error in development mode
            if (isDevelopment()) {
                error_log("Subjects page database error: " . $e->getMessage());
            }
        }
    }
}

// Get user info for display
$username = getUsername() ?? 'Étudiant';
$is_premium = isPremium();

// Count free and premium subjects
$free_count = 0;
$premium_count = 0;
$locked_count = 0;
if (!empty($subjects)) {
    foreach ($subjects as $subject) {
        if ($subject['premium_required']) {
            $premium_count++;
            if (!$is_premium) {
                $locked_count++;
            }
        } else {
            $free_count++;
        }
    }
}

// Include header
require_once 'includes/header.php';
?>

<style>
    .subjects-header {
        background: linear-gradient(135deg, var(--jc-deep-navy), #2a5298);
        color: white;
        padding: 3rem 1.5rem;
        border-radius: 0.75rem;
        margin-bottom: 2rem;
        text-align: center;
    }

    .subjects-header h1 {
        font-family: 'Playfair Display', serif;
        font-weight: 700;
        font-size: 2.2rem;
        margin-bottom: 0.5rem;
    }

    .subjects-header .grade-badge {
        background: rgba(255, 215, 0, 0.2);
        color: var(--jc-gold);
        border: 1px solid var(--jc-gold);
        border-radius: 999px;
        padding: 0.5rem 1rem;
        font-weight: 600;
        display: inline-block;
        margin-top: 1rem;
    }

    .subject-card {
        background-color: #fff;
        border: 1px solid var(--julia-border-color);
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.07);
        transition: all 0.3s ease;
        overflow: hidden;
        height: 100%;
        position: relative;
        margin-bottom: 24px;
    }

    .subject-card:hover:not(.locked-card) {
        transform: translateY(-4px);
        box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
    }

    .subject-card.locked-card {
        opacity: 0.6;
        position: relative;
        overflow: hidden;
    }

    .subject-card.locked-card::before {
        content: '\f023';
        font-family: 'Font Awesome 5 Free';
        font-weight: 900;
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-size: 3rem;
        color: var(--julia-navy);
        background-color: rgba(255, 255, 255, 0.9);
        padding: 20px;
        border-radius: 50%;
        z-index: 2;
    }

    .subject-card .card-body {
        padding: 24px;
        display: flex;
        flex-direction: column;
        height: 100%;
        position: relative;
    }

    .subject-card .card-title {
        font-family: 'Playfair Display', serif;
        font-size: 1.4rem;
        color: var(--julia-navy);
        margin-bottom: 0.75rem;
        font-weight: 700;
    }

    .subject-card .card-text {
        color: #6c757d;
        flex-grow: 1;
        margin-bottom: 1.5rem;
        line-height: 1.5;
    }

    .premium-badge {
        position: absolute;
        top: 1rem;
        right: 1rem;
        background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
        color: var(--jc-deep-navy);
        border: 1px solid #e6c300;
        border-radius: 999px;
        padding: 0.25rem 0.75rem;
        font-size: 0.75rem;
        font-weight: 600;
        box-shadow: 0 2px 8px rgba(255, 215, 0, 0.3);
        z-index: 2;
    }

    .free-badge {
        position: absolute;
        top: 1rem;
        right: 1rem;
        background: #28a745;
        color: white;
        border-radius: 999px;
        padding: 0.25rem 0.75rem;
        font-size: 0.75rem;
        font-weight: 600;
        z-index: 2;
    }

    .locked-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.05);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 3;
    }

    .locked-content {
        background: white;
        border-radius: 0.5rem;
        padding: 1.5rem;
        text-align: center;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        max-width: 280px;
    }

    .locked-content i {
        font-size: 2.5rem;
        color: var(--jc-gold);
        margin-bottom: 0.75rem;
    }

    .locked-content h6 {
        font-weight: 600;
        color: var(--jc-deep-navy);
        margin-bottom: 0.5rem;
    }

    .locked-content p {
        font-size: 0.875rem;
        color: #6c757d;
        margin-bottom: 1rem;
    }

    .btn-access {
        width: 100%;
        padding: 0.75rem;
        font-weight: 600;
        border-radius: 0.5rem;
        transition: all 0.3s ease;
        position: relative;
        z-index: 2;
    }

    .btn-premium-locked {
        background: #f8f9fa;
        color: #6c757d;
        border: 1px solid #dee2e6;
        cursor: not-allowed;
    }

    .btn-premium-locked:hover {
        background: #f8f9fa;
        color: #6c757d;
        border: 1px solid #dee2e6;
        transform: none;
    }

    .error-container {
        background: #fff3cd;
        color: #856404;
        padding: 1.5rem;
        border: 1px solid #ffeaa7;
        border-radius: 0.5rem;
        text-align: center;
        margin: 2rem 0;
    }

    .no-subjects {
        text-align: center;
        padding: 3rem;
        color: #6c757d;
    }

    .no-subjects i {
        font-size: 4rem;
        color: #dee2e6;
        margin-bottom: 1rem;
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

    .premium-notice {
        background: linear-gradient(135deg, #fff8e1, #fff3c4);
        border: 1px solid #ffd54f;
        border-radius: 0.75rem;
        padding: 1.5rem;
        text-align: center;
        margin-bottom: 2rem;
    }

    .premium-notice .icon {
        font-size: 2rem;
        color: var(--jc-gold);
        margin-bottom: 0.5rem;
    }

    .premium-notice .stats {
        display: flex;
        justify-content: center;
        gap: 2rem;
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid rgba(255, 213, 79, 0.3);
    }

    .premium-notice .stat-item {
        text-align: center;
    }

    .premium-notice .stat-number {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--jc-deep-navy);
    }

    .premium-notice .stat-label {
        font-size: 0.875rem;
        color: #6c757d;
    }

    .upgrade-prompt {
        margin-top: auto;
        padding-top: 1rem;
        border-top: 1px solid #f0f0f0;
        text-align: center;
    }

    .upgrade-prompt a {
        color: var(--jc-gold);
        text-decoration: none;
        font-weight: 500;
        font-size: 0.875rem;
    }

    .upgrade-prompt a:hover {
        text-decoration: underline;
    }
</style>

<main class="container my-5">
    <!-- Back to Dashboard Link -->
    <a href="student_dashboard.php" class="back-link">
        <i class="fas fa-arrow-left"></i>
        Retour au tableau de bord
    </a>

    <!-- Page Header -->
    <div class="subjects-header shadow">
        <h1>Vos matières</h1>
        <p>Explorez les cours disponibles pour votre niveau d'études</p>
        <div class="grade-badge">
            <?php echo htmlspecialchars($grade_name); ?>
        </div>
    </div>

    <?php if ($error_message): ?>
        <!-- Error Message -->
        <div class="error-container">
            <i class="fas fa-exclamation-triangle" style="font-size: 2rem; margin-bottom: 1rem;"></i>
            <h4>Erreur</h4>
            <p><?php echo htmlspecialchars($error_message); ?></p>
            <a href="student_dashboard.php" class="btn btn-gold mt-2">Retour au tableau de bord</a>
        </div>
    <?php else: ?>
        
        <?php if (!$is_premium && $locked_count > 0): ?>
            <!-- Premium Notice for Free Users with Locked Content -->
            <div class="premium-notice">
                <div class="icon"><i class="fas fa-crown"></i></div>
                <h5>Débloquez tout le contenu avec Premium</h5>
                <p class="mb-3">Accédez à toutes les matières, exercices et séances en direct avec un abonnement Premium.</p>
                
                <div class="stats">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $free_count; ?></div>
                        <div class="stat-label">Matières gratuites</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $locked_count; ?></div>
                        <div class="stat-label">Matières verrouillées</div>
                    </div>
                </div>
                
                <a href="payment-request.php" class="btn btn-gold mt-3">
                    <i class="fas fa-unlock"></i> Débloquer tout le contenu
                </a>
            </div>
        <?php endif; ?>

        <?php if (empty($subjects)): ?>
            <!-- No Subjects Found -->
            <div class="no-subjects">
                <i class="fas fa-book-open"></i>
                <h4>Aucune matière disponible</h4>
                <p>Il n'y a actuellement aucune matière disponible pour votre niveau.</p>
                <a href="student_dashboard.php" class="btn btn-gold">Retour au tableau de bord</a>
            </div>
        <?php else: ?>
            <!-- Subjects Grid -->
            <div class="row g-4">
                <?php foreach ($subjects as $subject): ?>
                    <?php 
                    // Determine if user can access this subject
                    $can_access = !$subject['premium_required'] || $is_premium;
                    $is_locked = $subject['premium_required'] && !$is_premium;
                    ?>
                    
                    <div class="col-md-6 col-lg-4">
                        <div class="card subject-card <?php echo $is_locked ? 'locked-card' : ''; ?>">
                            <!-- Premium/Free Badge -->
                            <?php if ($subject['premium_required']): ?>
                                <div class="premium-badge">
                                    <i class="fas fa-crown"></i> Premium
                                </div>
                            <?php else: ?>
                                <div class="free-badge">
                                    <i class="fas fa-unlock"></i> Gratuit
                                </div>
                            <?php endif; ?>

                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($subject['name']); ?></h5>
                                <p class="card-text">
                                    <?php 
                                    if (!empty($subject['description'])) {
                                        echo htmlspecialchars($subject['description']);
                                    } else {
                                        echo "Découvrez les cours et exercices de " . htmlspecialchars($subject['name']) . " adaptés à votre niveau.";
                                    }
                                    ?>
                                </p>

                                <?php if ($can_access): ?>
                                    <a href="subject-details.php?id=<?php echo $subject['id']; ?>" 
                                       class="btn btn-gold btn-access">
                                        <i class="fas fa-play-circle"></i> Accéder aux cours
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-premium-locked btn-access" disabled>
                                        <i class="fas fa-lock"></i> Premium requis
                                    </button>
                                    <div class="upgrade-prompt">
                                        <a href="payment-request.php">
                                            <i class="fas fa-crown"></i> Passer au Premium pour accéder
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <?php if ($is_locked): ?>
                                <!-- Locked Overlay -->
                                <div class="locked-overlay">
                                    <div class="locked-content">
                                        <i class="fas fa-lock"></i>
                                        <h6>Contenu Premium</h6>
                                        <p>Débloquez cette matière avec un abonnement Premium</p>
                                        <a href="payment-request.php" class="btn btn-gold btn-sm">
                                            Débloquer maintenant
                                        </a>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Additional Info -->
            <div class="mt-5 text-center text-muted">
                <p>
                    <i class="fas fa-info-circle"></i> 
                    Vous consultez les matières pour le niveau : <strong><?php echo htmlspecialchars($grade_name); ?></strong>
                </p>
                <?php if (!$is_premium): ?>
                    <p>
                        <i class="fas fa-star"></i> 
                        <?php echo $free_count; ?> matière(s) gratuite(s) • <?php echo $premium_count; ?> matière(s) premium disponible(s)
                    </p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</main>

<?php
// Include footer
require_once 'includes/footer.php';
?>