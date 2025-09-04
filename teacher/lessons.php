<?php
/**
 * Module Lessons Display
 * This page displays all lessons for a specific module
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
$module_id = null;
$module_info = null;
$lessons = [];
$error_message = '';
$success_message = '';

// Validate and get module_id from URL
if (isset($_GET['module_id']) && is_numeric($_GET['module_id'])) {
    $module_id = (int)$_GET['module_id'];
} else {
    $error_message = "ID de module requis.";
}

// Fetch module information and verify teacher access
if ($module_id && empty($error_message)) {
    try {
        $pdo = getDBConnection();
        
        if ($pdo) {
            // Verify that this teacher has access to this module
            $stmt = $pdo->prepare("
                SELECT 
                    m.id,
                    m.name as module_name,
                    m.description as module_description,
                    m.order_num,
                    s.id as subject_id,
                    s.name as subject_name,
                    g.name as grade_name,
                    g.id as grade_id
                FROM modules m
                JOIN subjects s ON m.subject_id = s.id
                JOIN grades g ON s.grade_id = g.id
                JOIN teacher_subjects ts ON s.id = ts.subject_id
                WHERE m.id = ? AND ts.teacher_id = ?
            ");
            
            $stmt->execute([$module_id, $teacher_id]);
            $module_info = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$module_info) {
                $error_message = "Module non trouvé ou vous n'avez pas l'autorisation d'accéder à ce module.";
            } else {
                // Fetch lessons for this module
                $stmt = $pdo->prepare("
                    SELECT 
                        l.id,
                        l.title,
                        l.video_url,
                        l.pdf_path,
                        l.order_num,
                        l.created_at,
                        (SELECT COUNT(*) FROM quizzes q WHERE q.lesson_id = l.id) as has_quiz,
                        (SELECT q.id FROM quizzes q WHERE q.lesson_id = l.id LIMIT 1) as quiz_id
                    FROM lessons l
                    WHERE l.module_id = ? AND l.teacher_id = ?
                    ORDER BY l.order_num ASC, l.created_at ASC
                ");
                
                $stmt->execute([$module_id, $teacher_id]);
                $lessons = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        } else {
            $error_message = "Erreur de connexion à la base de données.";
        }
        
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la récupération des données.";
        error_log("Error fetching module lessons: " . $e->getMessage());
    }
}

// Include header template
require_once '../includes/header.php';
?>

<main class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="bg-gradient-lessons text-white rounded-3 p-4 shadow-sm">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="display-6 mb-2">
                            <i class="fas fa-list-alt me-3"></i>
                            Leçons du Module
                        </h1>
                        <?php if ($module_info): ?>
                            <p class="mb-0 opacity-75">
                                Module: <?php echo htmlspecialchars($module_info['module_name']); ?>
                            </p>
                            <small class="opacity-50">
                                <?php echo htmlspecialchars($module_info['grade_name'] . ' - ' . $module_info['subject_name']); ?>
                            </small>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="text-white-50">
                            <i class="fas fa-user me-2"></i>
                            <?php echo htmlspecialchars($teacher_name); ?>
                        </div>
                        <div class="text-white-50">
                            <i class="fas fa-book me-2"></i>
                            <?php echo count($lessons); ?> leçon(s)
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
                    <?php if ($module_info): ?>
                        <li class="breadcrumb-item">
                            <a href="modules.php?subject_id=<?php echo $module_info['subject_id']; ?>" class="text-decoration-none">
                                <i class="fas fa-folder me-1"></i>Modules
                            </a>
                        </li>
                    <?php endif; ?>
                    <li class="breadcrumb-item active" aria-current="page">
                        <i class="fas fa-list-alt me-1"></i>Leçons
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

    <?php if (!$module_info): ?>
        <!-- Module Not Found -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <div class="text-muted mb-4">
                            <i class="fas fa-exclamation-triangle fa-4x opacity-50"></i>
                        </div>
                        <h4 class="text-muted mb-3">Module non trouvé</h4>
                        <p class="text-muted mb-4">
                            Le module demandé n'existe pas ou vous n'avez pas l'autorisation d'y accéder.
                        </p>
                        <div class="row justify-content-center">
                            <div class="col-md-6">
                                <a href="my-subjects.php" class="btn btn-primary btn-lg w-100 mb-3">
                                    <i class="fas fa-book me-2"></i>
                                    Mes Matières
                                </a>
                                <a href="index.php" class="btn btn-outline-secondary w-100">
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
        <!-- Module Info Card -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h5 class="mb-2">
                                    <i class="fas fa-folder-open me-2 text-primary"></i>
                                    <?php echo htmlspecialchars($module_info['module_name']); ?>
                                </h5>
                                <?php if ($module_info['module_description']): ?>
                                    <p class="text-muted mb-2"><?php echo htmlspecialchars($module_info['module_description']); ?></p>
                                <?php endif; ?>
                                <small class="text-muted">
                                    <?php echo htmlspecialchars($module_info['grade_name'] . ' - ' . $module_info['subject_name']); ?>
                                </small>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <div class="d-flex gap-2 justify-content-md-end flex-wrap">
                                    <a href="add-lesson.php?module_id=<?php echo $module_id; ?>" class="btn btn-primary">
                                        <i class="fas fa-plus me-1"></i>
                                        Leçon
                                    </a>
                                    <a href="add-exercise.php?module_id=<?php echo $module_id; ?>" class="btn btn-warning">
                                        <i class="fas fa-plus me-1"></i>
                                        Exercice
                                    </a>
                                    <a href="exercises.php?module_id=<?php echo $module_id; ?>" class="btn btn-outline-warning">
                                        <i class="fas fa-clipboard-list me-1"></i>
                                        Exercices
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (empty($lessons)): ?>
            <!-- No Lessons Found -->
            <div class="row">
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center py-5">
                            <div class="text-muted mb-4">
                                <i class="fas fa-video fa-4x opacity-50"></i>
                            </div>
                            <h4 class="text-muted mb-3">Aucune leçon trouvée</h4>
                            <p class="text-muted mb-4">
                                Ce module ne contient aucune leçon pour le moment.
                            </p>
                            <div class="row justify-content-center">
                                <div class="col-md-8">
                                    <div class="row g-2">
                                        <div class="col-md-6">
                                            <a href="add-lesson.php?module_id=<?php echo $module_id; ?>" class="btn btn-primary btn-lg w-100">
                                                <i class="fas fa-plus me-2"></i>
                                                Créer une leçon
                                            </a>
                                        </div>
                                        <div class="col-md-6">
                                            <a href="add-exercise.php?module_id=<?php echo $module_id; ?>" class="btn btn-warning btn-lg w-100">
                                                <i class="fas fa-clipboard-list me-2"></i>
                                                Créer un exercice
                                            </a>
                                        </div>
                                        <div class="col-12">
                                            <a href="modules.php?subject_id=<?php echo $module_info['subject_id']; ?>" class="btn btn-outline-secondary w-100 mt-2">
                                                <i class="fas fa-arrow-left me-2"></i>
                                                Retour aux modules
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Lessons Table -->
            <div class="row">
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-light border-0">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h5 class="mb-0">
                                        <i class="fas fa-list-alt me-2 text-primary"></i>
                                        Leçons du Module
                                    </h5>
                                </div>
                                <div class="col-md-4 text-md-end">
                                    <span class="badge bg-primary">
                                        <?php echo count($lessons); ?> leçon(s)
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="bg-light">
                                        <tr>
                                            <th class="px-4 py-3">Ordre</th>
                                            <th class="px-4 py-3">Titre de la Leçon</th>
                                            <th class="px-4 py-3 text-center">Contenu</th>
                                            <th class="px-4 py-3 text-center">Quiz</th>
                                            <th class="px-4 py-3 text-center">Date</th>
                                            <th class="px-4 py-3 text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($lessons as $lesson): ?>
                                            <tr>
                                                <td class="px-4 py-3">
                                                    <span class="badge bg-secondary">
                                                        <?php echo htmlspecialchars($lesson['order_num']); ?>
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3">
                                                    <div class="fw-bold">
                                                        <?php echo htmlspecialchars($lesson['title']); ?>
                                                    </div>
                                                </td>
                                                <td class="px-4 py-3 text-center">
                                                    <div class="d-flex justify-content-center gap-2">
                                                        <?php if (!empty($lesson['video_url'])): ?>
                                                            <span class="badge bg-danger" title="Vidéo disponible">
                                                                <i class="fas fa-video"></i>
                                                            </span>
                                                        <?php endif; ?>
                                                        <?php if (!empty($lesson['pdf_path'])): ?>
                                                            <span class="badge bg-warning" title="PDF disponible">
                                                                <i class="fas fa-file-pdf"></i>
                                                            </span>
                                                        <?php endif; ?>
                                                        <?php if (empty($lesson['video_url']) && empty($lesson['pdf_path'])): ?>
                                                            <span class="text-muted">-</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td class="px-4 py-3 text-center">
                                                    <?php if ($lesson['has_quiz'] > 0): ?>
                                                        <span class="badge bg-success">
                                                            <i class="fas fa-check-circle me-1"></i>Oui
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">
                                                            <i class="fas fa-times-circle me-1"></i>Non
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="px-4 py-3 text-center">
                                                    <small class="text-muted">
                                                        <?php echo date('d/m/Y', strtotime($lesson['created_at'])); ?>
                                                    </small>
                                                </td>
                                                <td class="px-4 py-3">
                                                    <div class="d-flex justify-content-center gap-1">
                                                        <!-- Preview Lesson -->
                                                        <a href="view-lessons.php?module_id=<?php echo htmlspecialchars($module_id); ?>&lesson_id=<?php echo htmlspecialchars($lesson['id']); ?>" 
                                                           class="btn btn-outline-info btn-sm" 
                                                           title="Aperçu">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        
                                                        <!-- Edit Lesson -->
                                                        <a href="edit-lesson.php?id=<?php echo htmlspecialchars($lesson['id']); ?>" 
                                                           class="btn btn-outline-primary btn-sm" 
                                                           title="Modifier">
                                                            <i class="fas fa-edit"></i>
                                                        </a>

                                                        <!-- Quiz Action -->
                                                        <?php if ($lesson['has_quiz'] > 0): ?>
                                                            <a href="edit-quiz.php?id=<?php echo htmlspecialchars($lesson['quiz_id']); ?>" 
                                                               class="btn btn-outline-success btn-sm" 
                                                               title="Modifier le quiz">
                                                                <i class="fas fa-question-circle"></i>
                                                            </a>
                                                        <?php else: ?>
                                                            <a href="add-quiz.php?lesson_id=<?php echo htmlspecialchars($lesson['id']); ?>" 
                                                               class="btn btn-outline-warning btn-sm" 
                                                               title="Créer un quiz">
                                                                <i class="fas fa-plus-circle"></i>
                                                            </a>
                                                        <?php endif; ?>

                                                        <!-- Delete Lesson -->
                                                        <button type="button" 
                                                                class="btn btn-outline-danger btn-sm" 
                                                                onclick="confirmDelete(<?php echo htmlspecialchars($lesson['id']); ?>, '<?php echo htmlspecialchars(json_encode($lesson['title']), ENT_QUOTES, 'UTF-8'); ?>')"
                                                                title="Supprimer">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Action Buttons -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="d-flex justify-content-between flex-wrap gap-3">
                    <div>
                        <a href="modules.php?subject_id=<?php echo $module_info['subject_id']; ?>" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>
                            Retour aux modules
                        </a>
                    </div>
                    <div>
                        <a href="add-lesson.php?module_id=<?php echo $module_id; ?>" class="btn btn-success">
                            <i class="fas fa-plus me-2"></i>
                            Nouvelle Leçon
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<style>
.bg-gradient-lessons {
    background: linear-gradient(135deg, #6f42c1 0%, #e83e8c 100%);
}

.card {
    border-radius: 12px;
    overflow: hidden;
}

.card-header {
    border-bottom: 1px solid rgba(0,0,0,0.125);
    font-weight: 600;
}

.table th {
    border-top: none;
    font-weight: 600;
    color: #495057;
}

.table td {
    vertical-align: middle;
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
    color: #6f42c1;
}

.breadcrumb-item.active {
    color: #6f42c1;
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
    
    .table-responsive {
        font-size: 0.875rem;
    }
}
</style>

<script>
// Simple delete function with confirmation
function confirmDelete(lessonId, lessonTitle) {
    if (confirm(`Êtes-vous sûr de vouloir supprimer définitivement la leçon "${lessonTitle}" ?\n\nCette action ne peut pas être annulée.`)) {
        // Show loading state
        const button = event.target.closest('button');
        const originalContent = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        button.disabled = true;
        
        // Send AJAX request to delete lesson
        fetch('delete-lesson.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'lesson_id=' + lessonId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Show success message
                alert('Succès: ' + data.message);
                // Reload the page to show updated list
                window.location.reload();
            } else {
                // Show error message
                alert('Erreur: ' + data.message);
                // Restore button
                button.innerHTML = originalContent;
                button.disabled = false;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Erreur de connexion. Veuillez réessayer.');
            // Restore button
            button.innerHTML = originalContent;
            button.disabled = false;
        });
    }
}
</script>

<?php
// Include footer template
require_once '../includes/footer.php';
?>

