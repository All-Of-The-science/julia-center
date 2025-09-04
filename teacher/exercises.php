<?php
/**
 * Teacher Exercise Management
 * This page allows teachers to view and manage all their exercises
 */

// CRITICAL FIX: Include session initialization FIRST
require_once '../session_init.php';

// Include authentication helpers
require_once '../auth.php';
require_once '../db_connect.php';

// Require user to be logged in
requireLogin();

// Ensure only teachers can access this page
if (getUserRole() !== 'teacher') {
    header('Location: ../index.php');
    exit();
}

// Get user information
$teacher_id = getUserId();
$username = getUsername();

// Initialize variables
$exercises = [];
$modules = [];
$error_message = '';
$success_message = '';
$filter_module = null;
$search_query = '';

// Handle exercise deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        $pdo = getDBConnection();
        
        if (!$pdo) {
            throw new Exception("Erreur de connexion à la base de données");
        }
        
        if ($_POST['action'] === 'delete_exercise' && isset($_POST['exercise_id'])) {
            $exercise_id = (int)$_POST['exercise_id'];
            
            // Verify that this exercise belongs to the teacher
            $stmt = $pdo->prepare("SELECT pdf_path FROM exercises WHERE id = ? AND teacher_id = ?");
            $stmt->execute([$exercise_id, $teacher_id]);
            $exercise = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$exercise) {
                throw new Exception("Vous n'avez pas l'autorisation de supprimer cet exercice");
            }
            
            // Begin transaction
            $pdo->beginTransaction();
            
            try {
                // Delete related messages first
                $stmt = $pdo->prepare("
                    DELETE em FROM exercise_messages em
                    JOIN exercise_submissions es ON em.submission_id = es.id
                    WHERE es.exercise_id = ?
                ");
                $stmt->execute([$exercise_id]);
                
                // Delete submissions
                $stmt = $pdo->prepare("DELETE FROM exercise_submissions WHERE exercise_id = ?");
                $stmt->execute([$exercise_id]);
                
                // Delete the exercise
                $stmt = $pdo->prepare("DELETE FROM exercises WHERE id = ?");
                $stmt->execute([$exercise_id]);
                
                // Delete PDF file if exists
                if ($exercise['pdf_path']) {
                    $pdf_path = __DIR__ . '/../uploads/exercises/' . $exercise['pdf_path'];
                    if (file_exists($pdf_path)) {
                        unlink($pdf_path);
                    }
                }
                
                $pdo->commit();
                $success_message = "Exercice supprimé avec succès!";
                
            } catch (Exception $e) {
                $pdo->rollback();
                throw $e;
            }
        }
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
        error_log("Teacher exercise deletion error: " . $e->getMessage());
    }
}

// Get filter parameters
if (isset($_GET['module_id']) && is_numeric($_GET['module_id'])) {
    $filter_module = (int)$_GET['module_id'];
}
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search_query = trim($_GET['search']);
}

// Fetch teacher's modules for filter dropdown
try {
    $pdo = getDBConnection();
    
    if ($pdo) {
        // Get teacher's subjects and modules
        $stmt = $pdo->prepare("
            SELECT DISTINCT m.id, m.name as module_name, s.name as subject_name,
                   COUNT(e.id) as exercise_count
            FROM teacher_subjects ts
            JOIN subjects s ON ts.subject_id = s.id
            JOIN modules m ON s.id = m.subject_id
            LEFT JOIN exercises e ON m.id = e.module_id AND e.teacher_id = ?
            WHERE ts.teacher_id = ?
            GROUP BY m.id, m.name, s.name
            ORDER BY s.name, m.name
        ");
        $stmt->execute([$teacher_id, $teacher_id]);
        $modules = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Build exercises query with filters
        $where_conditions = ["e.teacher_id = ?"];
        $params = [$teacher_id];
        
        if ($filter_module) {
            $where_conditions[] = "e.module_id = ?";
            $params[] = $filter_module;
        }
        
        if ($search_query) {
            $where_conditions[] = "e.title LIKE ?";
            $params[] = "%$search_query%";
        }
        
        $where_clause = "WHERE " . implode(" AND ", $where_conditions);
        
        // Get exercises with submission statistics
        $stmt = $pdo->prepare("
            SELECT 
                e.id,
                e.title,
                e.pdf_path,
                e.created_at,
                m.name as module_name,
                s.name as subject_name,
                s.id as subject_id,
                COUNT(es.id) as total_submissions,
                COUNT(CASE WHEN es.status = 'pending' THEN 1 END) as pending_submissions,
                COUNT(CASE WHEN es.status = 'reviewed' THEN 1 END) as reviewed_submissions,
                COUNT(CASE WHEN es.status = 'completed' THEN 1 END) as completed_submissions
            FROM exercises e
            JOIN modules m ON e.module_id = m.id
            JOIN subjects s ON m.subject_id = s.id
            LEFT JOIN exercise_submissions es ON e.id = es.exercise_id
            $where_clause
            GROUP BY e.id, e.title, e.pdf_path, e.created_at, m.name, s.name, s.id
            ORDER BY e.created_at DESC
        ");
        
        $stmt->execute($params);
        $exercises = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } else {
        $error_message = "Erreur de connexion à la base de données.";
    }
    
} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération des données.";
    error_log("Error fetching teacher exercises: " . $e->getMessage());
}

// Include header template
require_once '../includes/header.php';
?>

<style>
    .bg-gradient-exercises {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }
    
    .exercise-card {
        background-color: #fff;
        border: 1px solid var(--julia-border-color);
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.07);
        transition: all 0.3s ease;
        margin-bottom: 24px;
    }
    
    .exercise-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
    }
    
    .exercise-header {
        background-color: var(--julia-background-grey);
        border-bottom: 1px solid var(--julia-border-color);
        border-radius: 12px 12px 0 0;
        padding: 24px;
    }
    
    .stats-mini {
        display: inline-block;
        padding: 0.3rem 0.6rem;
        border-radius: 15px;
        font-size: 0.75rem;
        font-weight: 600;
        margin: 0.1rem;
    }
    
    .stats-total { background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%); color: #1565c0; }
    .stats-pending { background: linear-gradient(135deg, #fff3e0 0%, #ffcc02 100%); color: #f57c00; }
    .stats-reviewed { background: linear-gradient(135deg, #e8f5e8 0%, #a5d6a7 100%); color: #2e7d32; }
    .stats-completed { background: linear-gradient(135deg, #f3e5f5 0%, #ce93d8 100%); color: #7b1fa2; }
    
    .filter-card {
        background-color: #fff;
        border: 1px solid var(--julia-border-color);
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.07);
        margin-bottom: 32px;
    }
    
    .btn-action {
        border: none;
        color: white;
        font-weight: 600;
        padding: 0.4rem 0.8rem;
        border-radius: 6px;
        font-size: 0.8rem;
        margin: 0.1rem;
        transition: all 0.3s ease;
    }
    
    .btn-view { background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); }
    .btn-edit { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); }
    .btn-submissions { background: linear-gradient(135deg, #ffc107 0%, #ffab00 100%); color: #212529 !important; }
    .btn-delete { background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); }
    
    .btn-action:hover {
        color: white;
        transform: translateY(-1px);
    }
    
    .btn-submissions:hover { color: #212529 !important; }
    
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
    
    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
        color: #6c757d;
    }
    
    .quick-stats {
        background-color: var(--julia-background-grey);
        border: 1px solid var(--julia-border-color);
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.07);
        padding: 24px;
        margin-bottom: 32px;
    }
    
    .stat-item {
        text-align: center;
        padding: 0.5rem;
    }
    
    .stat-number {
        font-size: 1.5rem;
        font-weight: bold;
        color: #667eea;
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
                            Mes Exercices
                        </h1>
                        <p class="mb-0 opacity-75">
                            Gérez tous vos exercices et consultez les statistiques de soumission
                        </p>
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
                        <i class="fas fa-clipboard-list me-1"></i>Mes Exercices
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

    <!-- Quick Statistics -->
    <?php if (!empty($exercises)): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card quick-stats">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 stat-item">
                                <div class="stat-number"><?php echo count($exercises); ?></div>
                                <div class="text-muted">Total Exercices</div>
                            </div>
                            <div class="col-md-3 stat-item">
                                <div class="stat-number"><?php echo array_sum(array_column($exercises, 'total_submissions')); ?></div>
                                <div class="text-muted">Total Soumissions</div>
                            </div>
                            <div class="col-md-3 stat-item">
                                <div class="stat-number"><?php echo array_sum(array_column($exercises, 'pending_submissions')); ?></div>
                                <div class="text-muted">En Attente</div>
                            </div>
                            <div class="col-md-3 stat-item">
                                <div class="stat-number"><?php echo array_sum(array_column($exercises, 'completed_submissions')); ?></div>
                                <div class="text-muted">Terminées</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Filters and Actions -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card filter-card">
                <div class="card-body">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label for="module_id" class="form-label fw-bold">
                                <i class="fas fa-book me-1"></i>Filtrer par module
                            </label>
                            <select name="module_id" id="module_id" class="form-select">
                                <option value="">Tous les modules</option>
                                <?php foreach ($modules as $module): ?>
                                    <option value="<?php echo $module['id']; ?>" 
                                            <?php echo $filter_module == $module['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($module['subject_name'] . ' - ' . $module['module_name']); ?>
                                        (<?php echo $module['exercise_count']; ?> exercices)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="search" class="form-label fw-bold">
                                <i class="fas fa-search me-1"></i>Rechercher
                            </label>
                            <input type="text" name="search" id="search" class="form-control" 
                                   placeholder="Titre d'exercice..." 
                                   value="<?php echo htmlspecialchars($search_query); ?>">
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="fas fa-search me-2"></i>Filtrer
                            </button>
                            <a href="exercises.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-1"></i>Reset
                            </a>
                        </div>
                        <div class="col-md-2 text-md-end">
                            <a href="add-exercise.php" class="btn btn-success">
                                <i class="fas fa-plus me-2"></i>Nouvel Exercice
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Exercises List -->
    <div class="row">
        <div class="col-12">
            <?php if (empty($exercises)): ?>
                <!-- No Exercises -->
                <div class="card exercise-card">
                    <div class="card-body empty-state">
                        <div class="mb-4">
                            <div class="display-1 text-muted">
                                <i class="fas fa-clipboard-list"></i>
                            </div>
                        </div>
                        <h3 class="text-muted mb-3">Aucun exercice trouvé</h3>
                        <p class="text-muted mb-4">
                            <?php if (empty($modules)): ?>
                                Vous n'avez pas encore de matières assignées. Contactez l'administrateur.
                            <?php elseif ($search_query || $filter_module): ?>
                                Aucun exercice ne correspond aux critères de recherche.
                            <?php else: ?>
                                Vous n'avez pas encore créé d'exercices. Commencez par créer votre premier exercice.
                            <?php endif; ?>
                        </p>
                        <div class="d-flex gap-2 justify-content-center">
                            <?php if (!empty($modules)): ?>
                                <a href="add-exercise.php" class="btn btn-primary btn-lg">
                                    <i class="fas fa-plus me-2"></i>
                                    Créer mon premier exercice
                                </a>
                            <?php endif; ?>
                            <?php if ($search_query || $filter_module): ?>
                                <a href="exercises.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-eye me-2"></i>
                                    Voir tous les exercices
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($exercises as $exercise): ?>
                    <div class="card exercise-card">
                        <div class="exercise-header">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <div class="d-flex align-items-center">
                                        <div class="exercise-icon me-3">
                                            <i class="fas fa-file-pdf"></i>
                                        </div>
                                        <div>
                                            <h5 class="mb-1 fw-bold text-dark">
                                                <?php echo htmlspecialchars($exercise['title']); ?>
                                            </h5>
                                            <div class="text-muted mb-2">
                                                <i class="fas fa-book me-1"></i>
                                                <?php echo htmlspecialchars($exercise['subject_name'] . ' - ' . $exercise['module_name']); ?>
                                                <span class="ms-3">
                                                    <i class="fas fa-calendar me-1"></i>
                                                    Créé le: <?php echo date('d/m/Y', strtotime($exercise['created_at'])); ?>
                                                </span>
                                            </div>
                                            <!-- Statistics -->
                                            <div>
                                                <span class="stats-mini stats-total">
                                                    <i class="fas fa-users me-1"></i>
                                                    <?php echo $exercise['total_submissions']; ?> soumissions
                                                </span>
                                                <?php if ($exercise['pending_submissions'] > 0): ?>
                                                    <span class="stats-mini stats-pending">
                                                        <i class="fas fa-clock me-1"></i>
                                                        <?php echo $exercise['pending_submissions']; ?> en attente
                                                    </span>
                                                <?php endif; ?>
                                                <?php if ($exercise['reviewed_submissions'] > 0): ?>
                                                    <span class="stats-mini stats-reviewed">
                                                        <i class="fas fa-eye me-1"></i>
                                                        <?php echo $exercise['reviewed_submissions']; ?> révisées
                                                    </span>
                                                <?php endif; ?>
                                                <?php if ($exercise['completed_submissions'] > 0): ?>
                                                    <span class="stats-mini stats-completed">
                                                        <i class="fas fa-check me-1"></i>
                                                        <?php echo $exercise['completed_submissions']; ?> terminées
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 text-md-end">
                                    <div class="d-flex gap-1 justify-content-md-end flex-wrap">
                                        <!-- View PDF -->
                                        <?php if ($exercise['pdf_path'] && file_exists(__DIR__ . '/../uploads/exercises/' . $exercise['pdf_path'])): ?>
                                            <a href="../uploads/exercises/<?php echo htmlspecialchars($exercise['pdf_path']); ?>" 
                                               target="_blank" 
                                               class="btn btn-action btn-view btn-sm"
                                               title="Voir l'exercice">
                                                <i class="fas fa-eye me-1"></i>Voir
                                            </a>
                                        <?php endif; ?>
                                        
                                        <!-- Edit Exercise -->
                                        <a href="add-exercise.php?edit=<?php echo $exercise['id']; ?>" 
                                           class="btn btn-action btn-edit btn-sm"
                                           title="Modifier l'exercice">
                                            <i class="fas fa-edit me-1"></i>Modifier
                                        </a>
                                        
                                        <!-- View Submissions -->
                                        <a href="submissions.php?exercise_id=<?php echo $exercise['id']; ?>" 
                                           class="btn btn-action btn-submissions btn-sm"
                                           title="Voir les soumissions">
                                            <i class="fas fa-inbox me-1"></i>
                                            Soumissions
                                            <?php if ($exercise['pending_submissions'] > 0): ?>
                                                <span class="badge bg-danger ms-1"><?php echo $exercise['pending_submissions']; ?></span>
                                            <?php endif; ?>
                                        </a>
                                        
                                        <!-- Delete Exercise -->
                                        <button type="button" 
                                                class="btn btn-action btn-delete btn-sm"
                                                onclick="confirmDelete(<?php echo $exercise['id']; ?>, '<?php echo htmlspecialchars($exercise['title'], ENT_QUOTES); ?>')"
                                                title="Supprimer l'exercice">
                                            <i class="fas fa-trash me-1"></i>Supprimer
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                    Confirmer la suppression
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Êtes-vous sûr de vouloir supprimer l'exercice <strong id="exerciseTitle"></strong> ?</p>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Attention :</strong> Cette action supprimera également :
                    <ul class="mb-0 mt-2">
                        <li>Toutes les soumissions des étudiants</li>
                        <li>Tous les messages de discussion</li>
                        <li>Le fichier PDF de l'exercice</li>
                    </ul>
                </div>
                <p class="text-muted mb-0">Cette action est irréversible.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="delete_exercise">
                    <input type="hidden" name="exercise_id" id="deleteExerciseId">
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash me-2"></i>Supprimer définitivement
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(exerciseId, exerciseTitle) {
    document.getElementById('deleteExerciseId').value = exerciseId;
    document.getElementById('exerciseTitle').textContent = exerciseTitle;
    
    const modal = new bootstrap.Modal(document.getElementById('deleteModal'));
    modal.show();
}

// Auto-refresh pending submissions count every 30 seconds
setInterval(function() {
    const currentUrl = new URL(window.location.href);
    // Only refresh if no modals are open
    if (!document.querySelector('.modal.show')) {
        location.reload();
    }
}, 30000);
</script>

<?php
// Include footer
require_once '../includes/footer.php';
?>