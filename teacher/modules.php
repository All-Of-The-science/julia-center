<?php
/**
 * Teacher Module Management Interface
 * Phase 7D: Module Management Interface
 * This page displays modules for a specific subject assigned to the teacher
 */

// CRITICAL FIX: Include session initialization FIRST
require_once '../session_init.php';

// Include authentication helpers
require_once '../auth.php';

// Require teacher authentication
requireTeacher();

// Include database connection
require_once '../db_connect.php';

// Get teacher information
$teacher_id = getUserId();
$teacher_name = getUsername();

// Initialize variables
$subject_id = null;
$subject_info = null;
$modules = [];
$error_message = '';
$success_message = '';

// Validate and get subject_id from URL
if (isset($_GET['subject_id']) && is_numeric($_GET['subject_id'])) {
    $subject_id = (int)$_GET['subject_id'];
} else {
    $error_message = "ID de matière requis.";
}

// Fetch subject information and verify teacher assignment
if ($subject_id && empty($error_message)) {
    try {
        $pdo = getDBConnection();
        
        if ($pdo) {
            // Verify that this teacher is assigned to this subject
            $stmt = $pdo->prepare("
                SELECT 
                    s.id,
                    s.name as subject_name,
                    s.description as subject_description,
                    s.premium_required,
                    g.name as grade_name,
                    g.id as grade_id,
                    ts.assigned_at
                FROM subjects s
                JOIN grades g ON s.grade_id = g.id
                JOIN teacher_subjects ts ON s.id = ts.subject_id
                WHERE s.id = ? AND ts.teacher_id = ?
            ");
            
            $stmt->execute([$subject_id, $teacher_id]);
            $subject_info = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$subject_info) {
                $error_message = "Cette matière ne vous est pas assignée ou n'existe pas.";
            }
            
        } else {
            $error_message = "Erreur de connexion à la base de données.";
        }
        
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la vérification de la matière.";
        error_log("Error verifying teacher subject assignment: " . $e->getMessage());
    }
}

// Fetch modules for this subject
if ($subject_id && $subject_info && empty($error_message)) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                m.id,
                m.name as module_name,
                m.description,
                m.order_num,
                m.created_at,
                creator.username as created_by_name,
                -- Count lessons in this module
                (SELECT COUNT(*) FROM lessons l WHERE l.module_id = m.id) as lesson_count,
                -- Count exercises in this module by this teacher
                (SELECT COUNT(*) FROM exercises e WHERE e.module_id = m.id AND e.teacher_id = ?) as exercise_count
            FROM modules m
            LEFT JOIN users creator ON m.created_by = creator.id
            WHERE m.subject_id = ?
            ORDER BY m.order_num ASC, m.created_at ASC
        ");
        
        $stmt->execute([$teacher_id, $subject_id]);
        $modules = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la récupération des modules.";
        error_log("Error fetching modules: " . $e->getMessage());
    }
}

// Include header template
require_once '../includes/header.php';
?>

<main class="container-fluid py-4">
    <?php if ($error_message): ?>
        <!-- Error State -->
        <div class="row">
            <div class="col-12">
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
                <div class="text-center mt-4">
                    <a href="my-subjects.php" class="btn btn-primary">
                        <i class="fas fa-arrow-left me-2"></i>
                        Retour à mes matières
                    </a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Page Header -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="bg-gradient-teacher text-white rounded-3 p-4 shadow-sm">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h1 class="display-6 mb-2">
                                <i class="fas fa-layer-group me-3"></i>
                                Modules - <?php echo htmlspecialchars($subject_info['subject_name']); ?>
                            </h1>
                            <p class="mb-1 opacity-75">
                                <strong><?php echo htmlspecialchars($subject_info['grade_name']); ?></strong>
                            </p>
                            <small class="opacity-50">
                                Professeur: <strong><?php echo htmlspecialchars($teacher_name); ?></strong>
                            </small>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="text-white-50 mb-2">
                                <i class="fas fa-calendar-alt me-2"></i>
                                <?php echo date('d/m/Y'); ?>
                            </div>
                            <div class="text-white-50">
                                <?php if ($subject_info['premium_required']): ?>
                                    <span class="badge bg-warning text-dark">
                                        <i class="fas fa-crown me-1"></i>Premium
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-light text-dark">
                                        <i class="fas fa-unlock me-1"></i>Gratuit
                                    </span>
                                <?php endif; ?>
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
                            <a href="index.php" class="text-decoration-none">
                                <i class="fas fa-tachometer-alt me-1"></i>Tableau de Bord
                            </a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="my-subjects.php" class="text-decoration-none">
                                <i class="fas fa-book me-1"></i>Mes Matières
                            </a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">
                            <i class="fas fa-layer-group me-1"></i>Modules
                        </li>
                    </ol>
                </nav>
            </div>
        </div>

        <!-- Subject Information Card -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h5 class="card-title mb-2">
                                    <i class="fas fa-info-circle text-primary me-2"></i>
                                    À propos de cette matière
                                </h5>
                                <p class="text-muted mb-0">
                                    <?php echo htmlspecialchars($subject_info['subject_description'] ?: 'Aucune description disponible.'); ?>
                                </p>
                                <small class="text-muted">
                                    Assigné le: <?php echo date('d/m/Y', strtotime($subject_info['assigned_at'])); ?>
                                </small>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <div class="text-center">
                                    <div class="text-primary mb-2">
                                        <i class="fas fa-layer-group fa-2x"></i>
                                    </div>
                                    <h4 class="text-primary mb-0"><?php echo count($modules); ?></h4>
                                    <small class="text-muted">Module(s) disponible(s)</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (empty($modules)): ?>
            <!-- No Modules State -->
            <div class="row">
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center py-5">
                            <div class="text-muted mb-4">
                                <i class="fas fa-layer-group fa-4x opacity-50"></i>
                            </div>
                            <h4 class="text-muted mb-3">Aucun module disponible</h4>
                            <p class="text-muted mb-4">
                                Cette matière ne contient actuellement aucun module.<br>
                                Les modules seront créés au fur et à mesure du développement du contenu pédagogique.
                            </p>
                            <div class="row justify-content-center">
                                <div class="col-md-6">
                                    <a href="my-subjects.php" class="btn btn-outline-primary me-2">
                                        <i class="fas fa-arrow-left me-2"></i>
                                        Retour aux matières
                                    </a>
                                    <a href="add-lesson.php?subject_id=<?php echo $subject_id; ?>" class="btn btn-primary">
                                        <i class="fas fa-plus me-2"></i>
                                        Créer une leçon
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Modules Display -->
            <div class="row">
                <?php foreach ($modules as $module): ?>
                    <div class="col-lg-6 col-xl-4 mb-4">
                        <div class="card border-0 shadow-sm h-100 hover-lift">
                            <div class="card-header bg-light border-0">
                                <div class="row align-items-center">
                                    <div class="col">
                                        <h5 class="card-title mb-0 text-primary">
                                            <i class="fas fa-layer-group me-2"></i>
                                            Module <?php echo $module['order_num']; ?>
                                        </h5>
                                    </div>
                                    <div class="col-auto">
                                        <span class="badge bg-secondary me-1">
                                            <?php echo $module['lesson_count']; ?> leçon(s)
                                        </span>
                                        <span class="badge bg-success">
                                            <?php echo $module['exercise_count']; ?> exercice(s)
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body">
                                <h6 class="fw-bold text-dark mb-3">
                                    <?php echo htmlspecialchars($module['module_name']); ?>
                                </h6>
                                
                                <p class="card-text text-muted mb-3">
                                    <?php 
                                    $description = $module['description'] ?: 'Aucune description disponible.';
                                    echo htmlspecialchars(strlen($description) > 100 ? 
                                        substr($description, 0, 100) . '...' : $description); 
                                    ?>
                                </p>

                                <!-- Module Statistics -->
                                <div class="row text-center mb-3">
                                    <div class="col-4">
                                        <div class="border-end">
                                            <div class="text-success">
                                                <i class="fas fa-play-circle"></i>
                                            </div>
                                            <small class="text-muted d-block">Leçons</small>
                                            <strong class="text-success"><?php echo $module['lesson_count']; ?></strong>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="border-end">
                                            <div class="text-warning">
                                                <i class="fas fa-clipboard-list"></i>
                                            </div>
                                            <small class="text-muted d-block">Exercices</small>
                                            <strong class="text-warning"><?php echo $module['exercise_count']; ?></strong>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="text-info">
                                            <i class="fas fa-sort-numeric-up"></i>
                                        </div>
                                        <small class="text-muted d-block">Ordre</small>
                                        <strong class="text-info"><?php echo $module['order_num']; ?></strong>
                                    </div>
                                </div>

                                <!-- Module Information -->
                                <div class="text-muted small mb-3">
                                    <i class="fas fa-calendar-plus me-1"></i>
                                    Créé le: <?php echo date('d/m/Y', strtotime($module['created_at'])); ?>
                                    <?php if ($module['created_by_name']): ?>
                                        <br>
                                        <i class="fas fa-user me-1"></i>
                                        Par: <?php echo htmlspecialchars($module['created_by_name']); ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="card-footer bg-transparent border-0">
                                <div class="row g-2">
                                    <div class="col-6">
                                        <a href="lessons.php?module_id=<?php echo $module['id']; ?>" 
                                           class="btn btn-outline-primary btn-sm w-100">
                                            <i class="fas fa-eye me-1"></i>
                                            Leçons
                                        </a>
                                    </div>
                                    <div class="col-6">
                                        <a href="add-lesson.php?module_id=<?php echo $module['id']; ?>" 
                                           class="btn btn-primary btn-sm w-100">
                                            <i class="fas fa-plus me-1"></i>
                                            + Leçon
                                        </a>
                                    </div>
                                    <div class="col-6">
                                        <a href="exercises.php?module_id=<?php echo $module['id']; ?>" 
                                           class="btn btn-outline-warning btn-sm w-100">
                                            <i class="fas fa-clipboard-list me-1"></i>
                                            Exercices
                                            <?php if ($module['exercise_count'] > 0): ?>
                                                <span class="badge bg-warning text-dark ms-1"><?php echo $module['exercise_count']; ?></span>
                                            <?php endif; ?>
                                        </a>
                                    </div>
                                    <div class="col-6">
                                        <a href="add-exercise.php?module_id=<?php echo $module['id']; ?>" 
                                           class="btn btn-warning btn-sm w-100">
                                            <i class="fas fa-plus me-1"></i>
                                            + Exercice
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Quick Actions -->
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
                                <button class="btn btn-outline-primary w-100" onclick="location.href='my-subjects.php'">
                                    <i class="fas fa-arrow-left me-2"></i>
                                    Mes Matières
                                </button>
                            </div>
                            <div class="col-md-3 mb-2">
                                <button class="btn btn-outline-success w-100" onclick="location.href='add-lesson.php?subject_id=<?php echo $subject_id; ?>'">
                                    <i class="fas fa-plus-circle me-2"></i>
                                    Nouvelle Leçon
                                </button>
                            </div>
                            <div class="col-md-3 mb-2">
                                <button class="btn btn-outline-info w-100" onclick="location.href='my-lessons.php'">
                                    <i class="fas fa-list me-2"></i>
                                    Toutes mes Leçons
                                </button>
                            </div>
                            <div class="col-md-3 mb-2">
                                <button class="btn btn-outline-warning w-100" onclick="location.href='index.php'">
                                    <i class="fas fa-tachometer-alt me-2"></i>
                                    Tableau de Bord
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<style>
.bg-gradient-teacher {
    background: linear-gradient(135deg, #2c5aa0 0%, #3d6bb3 100%);
}

.hover-lift {
    transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
}

.hover-lift:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15) !important;
}

.card {
    border-radius: 12px;
    overflow: hidden;
}

.card-header {
    border-bottom: 1px solid rgba(0,0,0,0.125);
    font-weight: 600;
}

.card-title {
    color: var(--jc-deep-navy);
    font-family: 'Playfair Display', serif;
}

/* Module card specific styling */
.card-footer {
    padding: 1rem;
}

.btn-sm {
    padding: 0.5rem 0.75rem;
    font-size: 0.875rem;
}

/* Badge styling */
.badge {
    font-size: 0.75rem;
    padding: 0.35em 0.65em;
}

/* Statistics styling */
.border-end {
    border-color: rgba(0,0,0,0.125) !important;
}

/* Breadcrumb styling */
.breadcrumb {
    background: transparent;
    padding: 0;
    margin: 0;
}

.breadcrumb-item a {
    color: #6c757d;
}

.breadcrumb-item.active {
    color: #2c5aa0;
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
    
    .card-body .btn {
        font-size: 0.8rem;
        padding: 0.4rem 0.6rem;
    }
    
    .col-6 .btn {
        font-size: 0.75rem;
    }
}

/* Enhanced visual feedback */
.btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 3px 8px rgba(0,0,0,0.15);
}

/* Loading state styling (for future use) */
.loading {
    opacity: 0.6;
    pointer-events: none;
}

/* Empty state styling */
.opacity-50 {
    opacity: 0.5;
}

/* Premium badge styling */
.badge.bg-warning {
    color: #000 !important;
}
</style>

<?php
// Include footer template
require_once '../includes/footer.php';
?>