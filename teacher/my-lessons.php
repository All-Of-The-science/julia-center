<?php
/**
 * Teacher Lessons Listing
 * Phase 8D: Teacher Lessons Listing
 * This page displays all lessons created by the current teacher, grouped by module/subject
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
$lessons = [];
$error_message = '';
$success_message = '';
$total_lessons = 0;

// Check for quiz creation success message
if (isset($_GET['quiz_created']) && $_GET['quiz_created'] == '1' && isset($_GET['quiz_title'])) {
    $success_message = "Quiz \"" . htmlspecialchars(urldecode($_GET['quiz_title'])) . "\" créé avec succès!";
}

// Fetch lessons created by this teacher
try {
    $pdo = getDBConnection();
    
    if ($pdo) {
        // Get lessons with module and subject information, including quiz information
        $stmt = $pdo->prepare("
            SELECT 
                l.id,
                l.title,
                l.video_url,
                l.pdf_path,
                l.order_num,
                l.created_at,
                m.id as module_id,
                m.name as module_name,
                m.order_num as module_order,
                s.id as subject_id,
                s.name as subject_name,
                s.order_num as subject_order,
                g.name as grade_name,
                g.order_num as grade_order,
                q.id as quiz_id,
                q.title as quiz_title
            FROM lessons l
            JOIN modules m ON l.module_id = m.id
            JOIN subjects s ON m.subject_id = s.id
            JOIN grades g ON s.grade_id = g.id
            LEFT JOIN quizzes q ON l.id = q.lesson_id
            WHERE l.teacher_id = ?
            ORDER BY g.order_num, s.order_num, m.order_num, l.order_num
        ");
        
        $stmt->execute([$teacher_id]);
        $lessons = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $total_lessons = count($lessons);
        
    } else {
        $error_message = "Erreur de connexion à la base de données.";
    }
    
} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération des leçons.";
    error_log("Error fetching teacher lessons: " . $e->getMessage());
}

// Group lessons by subject and module for display
$grouped_lessons = [];
foreach ($lessons as $lesson) {
    $grade_subject = $lesson['grade_name'] . ' - ' . $lesson['subject_name'];
    $module_key = $lesson['module_id'];
    
    if (!isset($grouped_lessons[$grade_subject])) {
        $grouped_lessons[$grade_subject] = [];
    }
    
    if (!isset($grouped_lessons[$grade_subject][$module_key])) {
        $grouped_lessons[$grade_subject][$module_key] = [
            'module_name' => $lesson['module_name'],
            'module_order' => $lesson['module_order'],
            'lessons' => []
        ];
    }
    
    $grouped_lessons[$grade_subject][$module_key]['lessons'][] = $lesson;
}

// Include header template
require_once '../includes/header.php';
?>

<main class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="bg-gradient-teacher text-white rounded-3 p-4 shadow-sm">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="display-6 mb-2">
                            <i class="fas fa-list-alt me-3"></i>
                            Mes Leçons
                        </h1>
                        <p class="mb-0 opacity-75">
                            Gérez et consultez toutes vos leçons créées
                        </p>
                        <small class="opacity-50">
                            Professeur: <strong><?php echo htmlspecialchars($teacher_name); ?></strong>
                        </small>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="text-white-50 mb-2">
                            <i class="fas fa-book-open me-2"></i>
                            <?php echo $total_lessons; ?> leçon<?php echo $total_lessons !== 1 ? 's' : ''; ?> créée<?php echo $total_lessons !== 1 ? 's' : ''; ?>
                        </div>
                        <div class="text-white-50">
                            <i class="fas fa-calendar-alt me-2"></i>
                            <?php echo date('d/m/Y H:i'); ?>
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
                    <li class="breadcrumb-item active" aria-current="page">
                        <i class="fas fa-list-alt me-1"></i>Mes Leçons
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
                <div class="alert alert-success" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Quick Actions -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h5 class="mb-0">
                                <i class="fas fa-bolt me-2 text-primary"></i>
                                Actions Rapides
                            </h5>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <a href="add-lesson.php" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>
                                Nouvelle Leçon
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (empty($lessons)): ?>
        <!-- No Lessons Available -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <div class="text-muted mb-4">
                            <i class="fas fa-book-open fa-4x opacity-50"></i>
                        </div>
                        <h4 class="text-muted mb-3">Aucune leçon créée</h4>
                        <p class="text-muted mb-4">
                            Vous n'avez pas encore créé de leçons.<br>
                            Commencez par créer votre première leçon pour vos étudiants.
                        </p>
                        <div class="row justify-content-center">
                            <div class="col-md-6">
                                <a href="add-lesson.php" class="btn btn-primary btn-lg w-100 mb-3">
                                    <i class="fas fa-plus me-2"></i>
                                    Créer ma première leçon
                                </a>
                                <a href="my-subjects.php" class="btn btn-outline-secondary w-100">
                                    <i class="fas fa-book me-2"></i>
                                    Voir mes matières
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Lessons Listing -->
        <div class="row">
            <div class="col-12">
                <?php foreach ($grouped_lessons as $subject_name => $modules): ?>
                    <!-- Subject Section -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-gradient-primary text-white">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h5 class="mb-0">
                                        <i class="fas fa-book me-2"></i>
                                        <?php echo htmlspecialchars($subject_name); ?>
                                    </h5>
                                </div>
                                <div class="col-md-4 text-md-end">
                                    <small class="opacity-75">
                                        <?php 
                                        $subject_lesson_count = 0;
                                        foreach ($modules as $module) {
                                            $subject_lesson_count += count($module['lessons']);
                                        }
                                        echo $subject_lesson_count; 
                                        ?> leçon<?php echo $subject_lesson_count !== 1 ? 's' : ''; ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card-body p-0">
                            <?php foreach ($modules as $module_id => $module_data): ?>
                                <!-- Module Section -->
                                <div class="border-bottom">
                                    <div class="bg-light p-3">
                                        <div class="row align-items-center">
                                            <div class="col-md-8">
                                                <h6 class="mb-0">
                                                    <i class="fas fa-layer-group me-2 text-info"></i>
                                                    Module <?php echo htmlspecialchars($module_data['module_order']); ?>: 
                                                    <?php echo htmlspecialchars($module_data['module_name']); ?>
                                                </h6>
                                            </div>
                                            <div class="col-md-4 text-md-end">
                                                <small class="text-muted">
                                                    <?php echo count($module_data['lessons']); ?> leçon<?php echo count($module_data['lessons']) !== 1 ? 's' : ''; ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Lessons Table -->
                                    <div class="table-responsive">
                                        <table class="table table-hover mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th scope="col" width="5%">#</th>
                                                    <th scope="col" width="30%">Titre de la Leçon</th>
                                                    <th scope="col" width="15%">Contenu</th>
                                                    <th scope="col" width="15%">Quiz</th>
                                                    <th scope="col" width="15%">Date de Création</th>
                                                    <th scope="col" width="20%" class="text-center">Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($module_data['lessons'] as $lesson): ?>
                                                    <tr>
                                                        <td>
                                                            <span class="badge bg-secondary">
                                                                <?php echo htmlspecialchars($lesson['order_num']); ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <div class="fw-bold text-dark">
                                                                <?php echo htmlspecialchars($lesson['title']); ?>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <div class="d-flex flex-wrap gap-1">
                                                                <?php if ($lesson['video_url']): ?>
                                                                    <span class="badge bg-danger">
                                                                        <i class="fas fa-video me-1"></i>Vidéo
                                                                    </span>
                                                                <?php endif; ?>
                                                                <?php if ($lesson['pdf_path']): ?>
                                                                    <span class="badge bg-warning text-dark">
                                                                        <i class="fas fa-file-pdf me-1"></i>PDF
                                                                    </span>
                                                                <?php endif; ?>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <?php if ($lesson['quiz_id']): ?>
                                                                <span class="badge bg-success">
                                                                    <i class="fas fa-question-circle me-1"></i>
                                                                    Quiz Créé
                                                                </span>
                                                            <?php else: ?>
                                                                <span class="badge bg-secondary">
                                                                    <i class="fas fa-minus me-1"></i>
                                                                    Pas de Quiz
                                                                </span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <small class="text-muted">
                                                                <?php echo date('d/m/Y H:i', strtotime($lesson['created_at'])); ?>
                                                            </small>
                                                        </td>
                                                        <td class="text-center">
                                                            <div class="btn-group btn-group-sm" role="group">
                                                                <a href="view-lessons.php?module_id=<?php echo htmlspecialchars($lesson['module_id']); ?>&lesson_id=<?php echo htmlspecialchars($lesson['id']); ?>" 
                                                                   class="btn btn-outline-info" 
                                                                   title="Aperçu">
                                                                    <i class="fas fa-eye"></i>
                                                                </a>
                                                                <a href="edit-lesson.php?id=<?php echo htmlspecialchars($lesson['id']); ?>" 
                                                                   class="btn btn-outline-primary" 
                                                                   title="Modifier">
                                                                    <i class="fas fa-edit"></i>
                                                                </a>
                                                                <?php if ($lesson['quiz_id']): ?>
                                                                    <a href="edit-quiz.php?id=<?php echo htmlspecialchars($lesson['quiz_id']); ?>" 
                                                                       class="btn btn-outline-success" 
                                                                       title="Modifier Quiz">
                                                                        <i class="fas fa-question-circle"></i>
                                                                    </a>
                                                                <?php else: ?>
                                                                    <a href="add-quiz.php?lesson_id=<?php echo htmlspecialchars($lesson['id']); ?>" 
                                                                       class="btn btn-outline-success" 
                                                                       title="Créer Quiz">
                                                                        <i class="fas fa-plus"></i>
                                                                    </a>
                                                                <?php endif; ?>
                                                                <button type="button" 
                                                                        class="btn btn-outline-danger" 
                                                                        onclick="confirmDelete(<?php echo htmlspecialchars($lesson['id']); ?>, <?php echo htmlspecialchars(json_encode($lesson['title'])); ?>)"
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
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Summary Statistics -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-3 mb-3">
                                <div class="text-primary">
                                    <i class="fas fa-book fa-2x mb-2"></i>
                                    <h4 class="mb-0"><?php echo count($grouped_lessons); ?></h4>
                                    <small class="text-muted">Matière<?php echo count($grouped_lessons) !== 1 ? 's' : ''; ?></small>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="text-info">
                                    <i class="fas fa-layer-group fa-2x mb-2"></i>
                                    <h4 class="mb-0">
                                        <?php 
                                        $total_modules = 0;
                                        foreach ($grouped_lessons as $modules) {
                                            $total_modules += count($modules);
                                        }
                                        echo $total_modules;
                                        ?>
                                    </h4>
                                    <small class="text-muted">Module<?php echo $total_modules !== 1 ? 's' : ''; ?></small>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="text-success">
                                    <i class="fas fa-list-alt fa-2x mb-2"></i>
                                    <h4 class="mb-0"><?php echo $total_lessons; ?></h4>
                                    <small class="text-muted">Leçon<?php echo $total_lessons !== 1 ? 's' : ''; ?></small>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="text-warning">
                                    <i class="fas fa-question-circle fa-2x mb-2"></i>
                                    <h4 class="mb-0">
                                        <?php 
                                        $quiz_count = 0;
                                        foreach ($lessons as $lesson) {
                                            if ($lesson['quiz_id']) {
                                                $quiz_count++;
                                            }
                                        }
                                        echo $quiz_count;
                                        ?>
                                    </h4>
                                    <small class="text-muted">Quiz Créé<?php echo $quiz_count !== 1 ? 's' : ''; ?></small>
                                </div>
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

.bg-gradient-primary {
    background: linear-gradient(135deg, #4285f4 0%, #5a95f5 100%);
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

.badge {
    font-size: 0.75em;
}

.btn-group-sm > .btn {
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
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
    color: #2c5aa0;
}

.breadcrumb-item.active {
    color: #2c5aa0;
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
    
    .btn-group {
        flex-direction: column;
    }
    
    .table-responsive {
        font-size: 0.875rem;
    }
}

/* Icon styling */
.fa-2x, .fa-3x, .fa-4x {
    filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1));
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

// Auto-refresh functionality (optional)
document.addEventListener('DOMContentLoaded', function() {
    // Add any additional JavaScript functionality here
    console.log('Teacher Lessons Listing loaded successfully');
});
</script>

<?php
// Include footer template
require_once '../includes/footer.php';
?>