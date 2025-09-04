<?php
/**
 * Student Subject Details - Modules Display
 * This page shows modules for a specific subject for students
 * Student Flow: subjects.php → subject-details.php → lesson.php
 */

// Include session initialization for proper session handling
require_once 'session_init.php';

// Include authentication helpers
require_once 'auth.php';
require_once 'db_connect.php';

// Require user to be logged in
requireLogin();

// Ensure only students can access this page
if (getUserRole() !== 'student') {
    header('Location: index.php');
    exit();
}

// Get user information
$user_id = getUserId();
$username = getUsername();
$user_grade = getUserGrade();
$is_premium = isPremium();

// Initialize variables
$subject = null;
$modules = [];
$error_message = '';
$success_message = '';
$subject_id = null;
$can_access_subject = false;

// Get subject ID from URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $error_message = "ID de matière invalide.";
} else {
    $subject_id = (int)$_GET['id'];
}

// Fetch subject details and verify access
if ($subject_id && empty($error_message)) {
    try {
        $pdo = getDBConnection();
        
        if ($pdo) {
            // Get subject information and verify it belongs to student's grade
            $stmt = $pdo->prepare("
                SELECT 
                    s.id,
                    s.name as subject_name,
                    s.description as subject_description,
                    s.premium_required,
                    s.order_num,
                    g.id as grade_id,
                    g.name as grade_name
                FROM subjects s
                JOIN grades g ON s.grade_id = g.id
                WHERE s.id = ? AND s.grade_id = ?
            ");
            
            $stmt->execute([$subject_id, $user_grade]);
            $subject = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$subject) {
                $error_message = "Matière non trouvée ou vous n'avez pas accès à cette matière.";
            } else {
                // Check if student can access this subject (premium control)
                if ($subject['premium_required'] && !$is_premium) {
                    $can_access_subject = false;
                    $error_message = "Cette matière nécessite un abonnement Premium pour y accéder.";
                } else {
                    $can_access_subject = true;
                    
                    // Fetch modules for this subject
                    $stmt = $pdo->prepare("
                        SELECT 
                            m.id,
                            m.name as module_name,
                            m.description as module_description,
                            m.order_num,
                            m.created_at,
                            m.created_by,
                            u.username as teacher_name,
                            COUNT(l.id) as lesson_count,
                            COUNT(CASE WHEN l.video_url IS NOT NULL AND l.video_url != '' THEN 1 END) as video_count,
                            COUNT(CASE WHEN l.pdf_path IS NOT NULL AND l.pdf_path != '' THEN 1 END) as pdf_count,
                            COUNT(q.id) as quiz_count
                        FROM modules m
                        LEFT JOIN lessons l ON m.id = l.module_id
                        LEFT JOIN quizzes q ON l.id = q.lesson_id
                        LEFT JOIN users u ON m.created_by = u.id
                        WHERE m.subject_id = ?
                        GROUP BY m.id, m.name, m.description, m.order_num, m.created_at, m.created_by, u.username
                        ORDER BY m.order_num ASC, m.created_at ASC
                    ");
                    
                    $stmt->execute([$subject_id]);
                    $modules = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
            }
        } else {
            $error_message = "Erreur de connexion à la base de données.";
        }
        
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la récupération des données.";
        error_log("Error fetching subject modules for student: " . $e->getMessage());
    }
}

// Include header template
require_once 'includes/header.php';
?>

<main class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="bg-gradient-subject text-white rounded-3 p-4 shadow-sm">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="display-6 mb-2">
                            <i class="fas fa-book-open me-3"></i>
                            <?php echo htmlspecialchars($subject ? $subject['subject_name'] : 'Matière'); ?>
                        </h1>
                        <?php if ($subject): ?>
                            <p class="mb-0 opacity-75">
                                <?php echo htmlspecialchars($subject['subject_description'] ?: 'Explorez les modules et leçons de cette matière'); ?>
                            </p>
                            <small class="opacity-50">
                                <?php echo htmlspecialchars($subject['grade_name']); ?>
                                <?php if ($subject['premium_required']): ?>
                                    <span class="badge bg-warning ms-2">
                                        <i class="fas fa-crown me-1"></i>Premium
                                    </span>
                                <?php endif; ?>
                            </small>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="text-white-50 mb-2">
                            <i class="fas fa-user me-2"></i>
                            <?php echo htmlspecialchars($username); ?>
                        </div>
                        <div class="text-white-50 mb-2">
                            <i class="fas fa-layer-group me-2"></i>
                            <?php echo count($modules); ?> module(s)
                        </div>
                        <?php if ($is_premium): ?>
                            <div class="text-warning mb-3">
                                <i class="fas fa-crown me-2"></i>
                                Membre Premium
                            </div>
                        <?php endif; ?>
                        
                        <!-- Quick Access Buttons -->
                        <div class="mt-3">
                            <a href="recorded-sessions.php?subject_id=<?php echo $subject_id; ?>" 
                               class="btn btn-light btn-sm me-2 mb-2" 
                               title="Voir les sessions enregistrées de cette matière">
                                <i class="fas fa-video me-1"></i>
                                Sessions Enregistrées
                            </a>
                            <a href="live-sessions.php" 
                               class="btn btn-outline-light btn-sm mb-2"
                               title="Voir toutes les séances en direct">
                                <i class="fas fa-broadcast-tower me-1"></i>
                                Séances en Direct
                            </a>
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
                        <a href="student_dashboard.php" class="text-decoration-none">
                            <i class="fas fa-tachometer-alt me-1"></i>Tableau de Bord
                        </a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="subjects.php" class="text-decoration-none">
                            <i class="fas fa-book me-1"></i>Matières
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <i class="fas fa-book-open me-1"></i>
                        <?php echo htmlspecialchars($subject ? $subject['subject_name'] : 'Matière'); ?>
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

    <?php if (!$subject || !$can_access_subject): ?>
        <!-- Subject Not Accessible -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <div class="text-muted mb-4">
                            <?php if ($subject && $subject['premium_required'] && !$is_premium): ?>
                                <i class="fas fa-crown fa-4x text-warning opacity-50"></i>
                            <?php else: ?>
                                <i class="fas fa-exclamation-triangle fa-4x opacity-50"></i>
                            <?php endif; ?>
                        </div>
                        <h4 class="text-muted mb-3">
                            <?php if ($subject && $subject['premium_required'] && !$is_premium): ?>
                                Abonnement Premium requis
                            <?php else: ?>
                                Accès non autorisé
                            <?php endif; ?>
                        </h4>
                        <p class="text-muted mb-4">
                            <?php if ($subject && $subject['premium_required'] && !$is_premium): ?>
                                Cette matière nécessite un abonnement Premium pour accéder au contenu.
                            <?php else: ?>
                                Vous n'avez pas l'autorisation d'accéder à cette matière.
                            <?php endif; ?>
                        </p>
                        <div class="row justify-content-center">
                            <div class="col-md-6">
                                <?php if ($subject && $subject['premium_required'] && !$is_premium): ?>
                                    <a href="payment-request.php" class="btn btn-warning btn-lg w-100 mb-3">
                                        <i class="fas fa-crown me-2"></i>
                                        Passer au Premium
                                    </a>
                                <?php endif; ?>
                                <a href="subjects.php" class="btn btn-primary btn-lg w-100 mb-3">
                                    <i class="fas fa-book me-2"></i>
                                    Retour aux matières
                                </a>
                                <a href="student_dashboard.php" class="btn btn-outline-secondary w-100">
                                    <i class="fas fa-tachometer-alt me-2"></i>
                                    Tableau de bord
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Subject Modules -->
        <?php if (empty($modules)): ?>
            <!-- No Modules Found -->
            <div class="row">
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center py-5">
                            <div class="text-muted mb-4">
                                <i class="fas fa-layer-group fa-4x opacity-50"></i>
                            </div>
                            <h4 class="text-muted mb-3">Aucun module trouvé</h4>
                            <p class="text-muted mb-4">
                                Cette matière ne contient aucun module pour le moment. Les enseignants sont en train de préparer le contenu.
                            </p>
                            <div class="row justify-content-center">
                                <div class="col-md-6">
                                    <a href="subjects.php" class="btn btn-primary btn-lg w-100 mb-3">
                                        <i class="fas fa-book me-2"></i>
                                        Voir d'autres matières
                                    </a>
                                    <a href="student_dashboard.php" class="btn btn-outline-secondary w-100">
                                        <i class="fas fa-tachometer-alt me-2"></i>
                                        Tableau de bord
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Modules Grid -->
            <div class="row">
                <?php foreach ($modules as $module): ?>
                    <div class="col-lg-6 col-xl-4 mb-4">
                        <div class="card module-card border-0 shadow-sm h-100">
                            <div class="card-header bg-light border-0">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <h5 class="mb-1 text-primary">
                                            <i class="fas fa-layer-group me-2"></i>
                                            <?php echo htmlspecialchars($module['module_name']); ?>
                                        </h5>
                                        <small class="text-muted">
                                            Module <?php echo htmlspecialchars($module['order_num']); ?>
                                            <?php if ($module['teacher_name']): ?>
                                                • <?php echo htmlspecialchars($module['teacher_name']); ?>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                    <span class="badge bg-primary">
                                        <?php echo $module['lesson_count']; ?> leçon(s)
                                    </span>
                                </div>
                            </div>
                            <div class="card-body">
                                <?php if ($module['module_description']): ?>
                                    <p class="text-muted mb-3">
                                        <?php echo htmlspecialchars($module['module_description']); ?>
                                    </p>
                                <?php endif; ?>
                                
                                <!-- Module Statistics -->
                                <div class="row text-center mb-3">
                                    <div class="col-4">
                                        <div class="stat-item">
                                            <div class="stat-number text-danger"><?php echo $module['video_count']; ?></div>
                                            <div class="stat-label">
                                                <i class="fas fa-video me-1"></i>Vidéos
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="stat-item">
                                            <div class="stat-number text-warning"><?php echo $module['pdf_count']; ?></div>
                                            <div class="stat-label">
                                                <i class="fas fa-file-pdf me-1"></i>PDFs
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="stat-item">
                                            <div class="stat-number text-success"><?php echo $module['quiz_count']; ?></div>
                                            <div class="stat-label">
                                                <i class="fas fa-question-circle me-1"></i>Quiz
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer bg-white border-0 pt-0">
                                <?php if ($module['lesson_count'] > 0): ?>
                                    <a href="module-lessons.php?module_id=<?php echo $module['id']; ?>" 
                                       class="btn btn-primary w-100">
                                        <i class="fas fa-play-circle me-2"></i>
                                        Voir les leçons
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-outline-secondary w-100" disabled>
                                        <i class="fas fa-hourglass-half me-2"></i>
                                        Bientôt disponible
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Back Navigation -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="d-flex justify-content-between flex-wrap gap-3">
                        <div>
                            <a href="subjects.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>
                                Retour aux matières
                            </a>
                        </div>
                        <div>
                            <a href="student_dashboard.php" class="btn btn-outline-primary">
                                <i class="fas fa-tachometer-alt me-2"></i>
                                Tableau de bord
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</main>

<style>
.bg-gradient-subject {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.module-card {
    border-radius: 12px;
    overflow: hidden;
    transition: all 0.3s ease;
    border-left: 4px solid #667eea;
}

.module-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.card-header {
    border-bottom: 1px solid rgba(0,0,0,0.125);
    font-weight: 600;
}

.stat-item {
    text-align: center;
}

.stat-number {
    font-size: 1.5rem;
    font-weight: bold;
    line-height: 1;
}

.stat-label {
    font-size: 0.75rem;
    color: #6c757d;
    margin-top: 0.25rem;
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

.badge {
    font-size: 0.875em;
    padding: 0.5em 0.75em;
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

/* Icon styling */
.fa-2x, .fa-3x, .fa-4x {
    filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1));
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
    
    .module-card {
        margin-bottom: 1rem;
    }
    
    .stat-number {
        font-size: 1.25rem;
    }
}

/* Loading animation for future enhancement */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.module-card {
    animation: fadeInUp 0.6s ease-out;
}
</style>

<?php
// Include footer template
require_once 'includes/footer.php';
?>




