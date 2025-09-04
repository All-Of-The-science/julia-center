<?php
/**
 * Student Exercise Listing
 * Phase 10B: Exercise Processing - Student Interface
 * This page shows exercises for a specific module for students
 */

// CRITICAL FIX: Include session initialization FIRST (like student_dashboard.php does)
require_once 'session_init.php';

// Include authentication helpers
require_once 'auth.php';
require_once 'db_connect.php';

// Debug logging to track execution
if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
    error_log("EXERCISES.PHP: Script started");
    error_log("EXERCISES.PHP: Session ID: " . session_id());
    error_log("EXERCISES.PHP: User Role: " . getUserRole());
    error_log("EXERCISES.PHP: User ID: " . getUserId());
}

// Require user to be logged in
requireLogin();

// Ensure only students can access this page
if (getUserRole() !== 'student') {
    // Log the redirect for debugging
    if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
        error_log("EXERCISES.PHP: Non-student user detected, redirecting. Role: " . getUserRole());
    }
    header('Location: index.php');
    exit();
}

// Get user information
$user_id = getUserId();
$username = getUsername();
$user_grade = getUserGrade();
$is_premium = isPremium();

// Initialize variables
$module = null;
$exercises = [];
$error_message = '';
$success_message = '';
$module_id = null;
$can_access_module = false;

// Get module ID from URL
if (!isset($_GET['module_id']) || !is_numeric($_GET['module_id'])) {
    $error_message = "ID de module invalide.";
} else {
    $module_id = (int)$_GET['module_id'];
}

// Fetch module details and verify access
if ($module_id && empty($error_message)) {
    try {
        $pdo = getDBConnection();
        
        if ($pdo) {
            // Get module information and verify it belongs to student's grade
            $stmt = $pdo->prepare("
                SELECT 
                    m.id,
                    m.name as module_name,
                    m.description as module_description,
                    m.order_num,
                    m.created_at,
                    s.id as subject_id,
                    s.name as subject_name,
                    s.description as subject_description,
                    s.premium_required,
                    g.id as grade_id,
                    g.name as grade_name
                FROM modules m
                JOIN subjects s ON m.subject_id = s.id
                JOIN grades g ON s.grade_id = g.id
                WHERE m.id = ? AND s.grade_id = ?
            ");
            
            $stmt->execute([$module_id, $user_grade]);
            $module = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$module) {
                $error_message = "Module non trouvé ou vous n'avez pas accès à ce module.";
            } else {
                // Check if student can access this module (premium control)
                if ($module['premium_required'] && !$is_premium) {
                    $can_access_module = false;
                    $error_message = "Ce module nécessite un abonnement Premium pour y accéder.";
                } else {
                    $can_access_module = true;
                    
                    // Fetch exercises for this module with submission status
                    $stmt = $pdo->prepare("
                        SELECT 
                            e.id,
                            e.title,
                            e.pdf_path,
                            e.created_at,
                            u.username as teacher_name,
                            es.id as submission_id,
                            es.file_path as submission_file,
                            es.status as submission_status,
                            es.submitted_at
                        FROM exercises e
                        LEFT JOIN users u ON e.teacher_id = u.id
                        LEFT JOIN exercise_submissions es ON e.id = es.exercise_id AND es.user_id = ?
                        WHERE e.module_id = ?
                        ORDER BY e.created_at ASC
                    ");
                    
                    $stmt->execute([$user_id, $module_id]);
                    $exercises = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
            }
        } else {
            $error_message = "Erreur de connexion à la base de données.";
        }
        
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la récupération des données.";
        error_log("Error fetching module exercises for student: " . $e->getMessage());
    }
}

// Include header template
require_once 'includes/header.php';
?>

<style>
    .bg-gradient-exercises {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }
    
    .exercise-card {
        border-radius: 12px;
        border: none;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
        transition: all 0.3s ease;
        margin-bottom: 1.5rem;
    }
    
    .exercise-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    }
    
    .exercise-header {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-radius: 12px 12px 0 0;
        padding: 1.25rem;
        border-bottom: 1px solid #dee2e6;
    }
    
    .exercise-body {
        padding: 1.25rem;
    }
    
    .status-badge {
        font-size: 0.8rem;
        padding: 0.4rem 0.8rem;
        border-radius: 20px;
        font-weight: 600;
    }
    
    .status-pending {
        background: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);
        color: #8b4513;
    }
    
    .status-submitted {
        background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
        color: #0f5132;
    }
    
    .status-reviewed {
        background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);
        color: #0c4128;
    }
    
    .status-completed {
        background: linear-gradient(135deg, #96fbc4 0%, #f9f047 100%);
        color: #0a3622;
    }
    
    .btn-exercise {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border: none;
        color: white;
        font-weight: 600;
        padding: 0.6rem 1.2rem;
        border-radius: 8px;
        transition: all 0.3s ease;
    }
    
    .btn-exercise:hover {
        background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
        color: white;
        transform: translateY(-1px);
    }
    
    .btn-submit {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        border: none;
        color: white;
        font-weight: 600;
        padding: 0.6rem 1.2rem;
        border-radius: 8px;
        transition: all 0.3s ease;
    }
    
    .btn-submit:hover {
        background: linear-gradient(135deg, #0d8377 0%, #2dd865 100%);
        color: white;
        transform: translateY(-1px);
    }
    
    .exercise-meta {
        color: #6c757d;
        font-size: 0.9rem;
    }
    
    .no-exercises {
        text-align: center;
        padding: 3rem 1rem;
        color: #6c757d;
    }
    
    .exercise-icon {
        width: 48px;
        height: 48px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.2rem;
    }
    
    .exercise-clickable {
        transition: all 0.3s ease;
        position: relative;
    }
    
    .exercise-clickable:hover {
        background: linear-gradient(135deg, #f0f7ff 0%, #e8f4fd 100%);
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.1);
    }
    
    .exercise-clickable:hover .exercise-icon {
        background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
        transform: scale(1.05);
    }
    
    .exercise-clickable::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(135deg, rgba(102, 126, 234, 0.05) 0%, rgba(118, 75, 162, 0.05) 100%);
        border-radius: 12px 12px 0 0;
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    
    .exercise-clickable:hover::after {
        opacity: 1;
    }
</style>

<main class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="bg-gradient-exercises text-white rounded-3 p-4 shadow-sm">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="display-6 mb-2">
                            <i class="fas fa-clipboard-list me-3"></i>
                            Exercices - <?php echo htmlspecialchars($module ? $module['module_name'] : 'Module'); ?>
                        </h1>
                        <?php if ($module): ?>
                            <p class="mb-0 opacity-75">
                                Consultez et soumettez vos exercices pour ce module
                            </p>
                            <small class="opacity-50">
                                <?php echo htmlspecialchars($module['subject_name'] . ' - ' . $module['grade_name']); ?>
                                <?php if ($module['premium_required']): ?>
                                    <span class="badge bg-warning ms-2">
                                        <i class="fas fa-crown me-1"></i>Premium
                                    </span>
                                <?php endif; ?>
                            </small>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="text-white-50">
                            <i class="fas fa-user me-2"></i>
                            <?php echo htmlspecialchars($username); ?>
                        </div>
                        <div class="text-white-50">
                            <i class="fas fa-clipboard-list me-2"></i>
                            <?php echo count($exercises); ?> exercice(s)
                        </div>
                        <?php if ($is_premium): ?>
                            <div class="text-warning">
                                <i class="fas fa-crown me-2"></i>
                                Membre Premium
                            </div>
                        <?php endif; ?>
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
                    <?php if ($module): ?>
                        <li class="breadcrumb-item">
                            <a href="subject-details.php?id=<?php echo $module['subject_id']; ?>" class="text-decoration-none">
                                <i class="fas fa-book-open me-1"></i><?php echo htmlspecialchars($module['subject_name']); ?>
                            </a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="module-lessons.php?module_id=<?php echo $module['id']; ?>" class="text-decoration-none">
                                <i class="fas fa-list-alt me-1"></i><?php echo htmlspecialchars($module['module_name']); ?>
                            </a>
                        </li>
                    <?php endif; ?>
                    <li class="breadcrumb-item active" aria-current="page">
                        <i class="fas fa-clipboard-list me-1"></i>Exercices
                    </li>
                </ol>
            </nav>
        </div>
    </div>

    <!-- Error/Success Messages -->
    <?php if (!empty($error_message)): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($success_message)): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo htmlspecialchars($success_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Exercise Content -->
    <div class="row">
        <div class="col-12">
            <?php if (!$can_access_module): ?>
                <!-- Premium Required Message -->
                <div class="card exercise-card">
                    <div class="card-body text-center py-5">
                        <div class="mb-4">
                            <div class="display-1 text-warning">
                                <i class="fas fa-crown"></i>
                            </div>
                        </div>
                        <h3 class="text-muted mb-3">Abonnement Premium Requis</h3>
                        <p class="text-muted mb-4">
                            Ce module nécessite un abonnement Premium pour accéder aux exercices.
                        </p>
                        <a href="payment-request.php" class="btn btn-warning btn-lg">
                            <i class="fas fa-crown me-2"></i>
                            Passer au Premium
                        </a>
                    </div>
                </div>
            <?php elseif (empty($exercises)): ?>
                <!-- No Exercises -->
                <div class="card exercise-card">
                    <div class="card-body no-exercises">
                        <div class="mb-4">
                            <div class="display-1 text-muted">
                                <i class="fas fa-clipboard-list"></i>
                            </div>
                        </div>
                        <h3 class="text-muted mb-3">Aucun exercice disponible</h3>
                        <p class="text-muted">
                            Il n'y a pas encore d'exercices pour ce module. 
                            Revenez plus tard ou contactez votre enseignant.
                        </p>
                        <a href="module-lessons.php?module_id=<?php echo $module_id; ?>" class="btn btn-exercise">
                            <i class="fas fa-arrow-left me-2"></i>
                            Retour aux leçons
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <!-- Exercise List -->
                <?php foreach ($exercises as $exercise): ?>
                    <div class="card exercise-card">
                        <!-- Clickable Exercise Header to View Exercise -->
                        <?php if ($exercise['pdf_path']): ?>
                            <?php
                            // Handle both old and new path formats for clickable header
                            $pdf_path = $exercise['pdf_path'];
                            if (strpos($pdf_path, 'uploads/exercises/') === 0) {
                                $header_check_path = __DIR__ . '/' . $pdf_path;
                            } else {
                                $header_check_path = __DIR__ . '/uploads/exercises/' . $pdf_path;
                            }
                            $file_exists_for_click = file_exists($header_check_path);
                            ?>
                            <?php if ($file_exists_for_click): ?>
                                <div class="exercise-header exercise-clickable" 
                                     onclick="window.open('file-viewer.php?type=exercise&id=<?php echo $exercise['id']; ?>', '_blank')"
                                     style="cursor: pointer;"
                                     title="Cliquez pour voir l'exercice">
                            <?php else: ?>
                                <div class="exercise-header">
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="exercise-header">
                        <?php endif; ?>
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <div class="d-flex align-items-center">
                                        <div class="exercise-icon me-3">
                                            <i class="fas fa-file-pdf"></i>
                                        </div>
                                        <div>
                                            <h5 class="mb-1 fw-bold text-dark">
                                                <?php echo htmlspecialchars($exercise['title']); ?>
                                                <?php if ($file_exists_for_click): ?>
                                                    <i class="fas fa-external-link-alt ms-2 text-primary" title="Cliquez pour voir l'exercice"></i>
                                                <?php endif; ?>
                                            </h5>
                                            <div class="exercise-meta">
                                                <i class="fas fa-user me-1"></i>
                                                Par: <?php echo htmlspecialchars($exercise['teacher_name'] ?: 'Enseignant'); ?>
                                                <span class="ms-3">
                                                    <i class="fas fa-calendar me-1"></i>
                                                    Publié: <?php echo date('d/m/Y', strtotime($exercise['created_at'])); ?>
                                                </span>
                                                <?php if ($file_exists_for_click): ?>
                                                    <span class="ms-3 text-primary">
                                                        <i class="fas fa-mouse-pointer me-1"></i>
                                                        Cliquez pour voir l'exercice
                                                    </span>
                                                <?php elseif ($exercise['pdf_path']): ?>
                                                    <span class="ms-3 text-warning">
                                                        <i class="fas fa-exclamation-triangle me-1"></i>
                                                        Fichier d'exercice manquant
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 text-md-end">
                                    <?php if ($exercise['submission_id']): ?>
                                        <?php
                                        $status_class = '';
                                        $status_text = '';
                                        $status_icon = '';
                                        
                                        switch ($exercise['submission_status']) {
                                            case 'pending':
                                                $status_class = 'status-submitted';
                                                $status_text = 'En attente';
                                                $status_icon = 'fas fa-clock';
                                                break;
                                            case 'reviewed':
                                                $status_class = 'status-reviewed';
                                                $status_text = 'Révisé';
                                                $status_icon = 'fas fa-eye';
                                                break;
                                            case 'completed':
                                                $status_class = 'status-completed';
                                                $status_text = 'Terminé';
                                                $status_icon = 'fas fa-check';
                                                break;
                                            default:
                                                $status_class = 'status-submitted';
                                                $status_text = 'Soumis';
                                                $status_icon = 'fas fa-upload';
                                        }
                                        ?>
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <i class="<?php echo $status_icon; ?> me-1"></i>
                                            <?php echo $status_text; ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="status-badge status-pending">
                                            <i class="fas fa-exclamation-circle me-1"></i>
                                            Non soumis
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="exercise-body">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <?php if ($exercise['submission_id']): ?>
                                        <p class="text-muted mb-2">
                                            <i class="fas fa-check-circle text-success me-2"></i>
                                            Exercice soumis le <?php echo date('d/m/Y à H:i', strtotime($exercise['submitted_at'])); ?>
                                        </p>
                                        <p class="mb-0">
                                            <small class="text-muted">
                                                Vous pouvez consulter l'exercice et soumettre une nouvelle version si nécessaire.
                                            </small>
                                        </p>
                                    <?php else: ?>
                                        <p class="text-muted mb-0">
                                            <i class="fas fa-info-circle me-2"></i>
                                            Cliquez sur "Consulter" pour voir l'énoncé et soumettre votre travail.
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-4 text-md-end">
                                    <div class="d-flex gap-2 justify-content-md-end flex-wrap">
                                        <!-- View Exercise Button -->
                                        <?php if ($exercise['pdf_path']): ?>
                                            <?php
                                            // Handle both old and new path formats for file existence check
                                            $pdf_path = $exercise['pdf_path'];
                                            if (strpos($pdf_path, 'uploads/exercises/') === 0) {
                                                $check_path = __DIR__ . '/' . $pdf_path;
                                            } else {
                                                $check_path = __DIR__ . '/uploads/exercises/' . $pdf_path;
                                            }
                                            ?>
                                            <?php if (file_exists($check_path)): ?>
                                                <a href="file-viewer.php?type=exercise&id=<?php echo $exercise['id']; ?>" 
                                                   class="btn btn-exercise btn-sm">
                                                    <i class="fas fa-eye me-1"></i>
                                                    Voir l'exercice
                                                </a>
                                            <?php else: ?>
                                                <button class="btn btn-outline-secondary btn-sm" disabled>
                                                    <i class="fas fa-exclamation-triangle me-1"></i>
                                                    Fichier manquant
                                                </button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        
                                        <!-- Submit/Resubmit Button -->
                                        <a href="submit-exercise.php?exercise_id=<?php echo $exercise['id']; ?>" 
                                           class="btn btn-submit btn-sm">
                                            <i class="fas fa-upload me-1"></i>
                                            <?php echo $exercise['submission_id'] ? 'Renouveler' : 'Soumettre'; ?>
                                        </a>
                                        
                                        <!-- View Submission Button (if submitted) -->
                                        <?php if ($exercise['submission_id']): ?>
                                            <a href="file-viewer.php?type=submission&id=<?php echo $exercise['submission_id']; ?>" 
                                               class="btn btn-outline-info btn-sm">
                                                <i class="fas fa-file-alt me-1"></i>
                                                Voir ma soumission
                                            </a>
                                        <?php endif; ?>
                                        
                                        <!-- Chat Button (if submitted) -->
                                        <?php if ($exercise['submission_id']): ?>
                                            <a href="exercise-chat-fixed.php?submission_id=<?php echo $exercise['submission_id']; ?>" 
                                               class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-comments me-1"></i>
                                                Discussion
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Return to Module Button -->
    <?php if ($module): ?>
        <div class="row mt-4">
            <div class="col-12 text-center">
                <a href="module-lessons.php?module_id=<?php echo $module['id']; ?>" 
                   class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>
                    Retour aux leçons du module
                </a>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php
// Include footer
require_once 'includes/footer.php';
?>