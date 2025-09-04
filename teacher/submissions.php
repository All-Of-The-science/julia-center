<?php
/**
 * Teacher Exercise Submissions Review
 * Phase 10B: Exercise Processing - Teacher Interface
 * This page allows teachers to view and review exercise submissions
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
$submissions = [];
$exercises = [];
$error_message = '';
$success_message = '';
$filter_exercise = null;
$filter_status = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        $pdo = getDBConnection();
        
        if (!$pdo) {
            throw new Exception("Erreur de connexion à la base de données");
        }
        
        if ($_POST['action'] === 'update_status' && isset($_POST['submission_id'], $_POST['new_status'])) {
            $submission_id = (int)$_POST['submission_id'];
            $new_status = $_POST['new_status'];
            
            // Validate status
            if (!in_array($new_status, ['pending', 'reviewed', 'completed'])) {
                throw new Exception("Statut invalide");
            }
            
            // Verify that this submission belongs to the teacher's exercise
            $stmt = $pdo->prepare("
                SELECT es.id 
                FROM exercise_submissions es
                JOIN exercises e ON es.exercise_id = e.id
                WHERE es.id = ? AND e.teacher_id = ?
            ");
            $stmt->execute([$submission_id, $teacher_id]);
            
            if (!$stmt->fetch()) {
                throw new Exception("Vous n'avez pas l'autorisation de modifier cette soumission");
            }
            
            // Update status
            $stmt = $pdo->prepare("UPDATE exercise_submissions SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $submission_id]);
            
            $success_message = "Statut de la soumission mis à jour avec succès!";
        }
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
        error_log("Teacher submission update error: " . $e->getMessage());
    }
}

// Get filter parameters
if (isset($_GET['exercise_id']) && is_numeric($_GET['exercise_id'])) {
    $filter_exercise = (int)$_GET['exercise_id'];
}
if (isset($_GET['status']) && in_array($_GET['status'], ['pending', 'reviewed', 'completed'])) {
    $filter_status = $_GET['status'];
}

// Fetch teacher's exercises for filter dropdown
try {
    $pdo = getDBConnection();
    
    if ($pdo) {
        // Get teacher's exercises
        $stmt = $pdo->prepare("
            SELECT e.id, e.title, m.name as module_name, s.name as subject_name,
                   COUNT(es.id) as submission_count
            FROM exercises e
            JOIN modules m ON e.module_id = m.id
            JOIN subjects s ON m.subject_id = s.id
            LEFT JOIN exercise_submissions es ON e.id = es.exercise_id
            WHERE e.teacher_id = ?
            GROUP BY e.id, e.title, m.name, s.name
            ORDER BY e.created_at DESC
        ");
        $stmt->execute([$teacher_id]);
        $exercises = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Build submissions query with filters
        $where_conditions = ["e.teacher_id = ?"];
        $params = [$teacher_id];
        
        if ($filter_exercise) {
            $where_conditions[] = "e.id = ?";
            $params[] = $filter_exercise;
        }
        
        if ($filter_status) {
            $where_conditions[] = "es.status = ?";
            $params[] = $filter_status;
        }
        
        $where_clause = "WHERE " . implode(" AND ", $where_conditions);
        
        // Get submissions with student and exercise details
        $stmt = $pdo->prepare("
            SELECT 
                es.id as submission_id,
                es.file_path,
                es.status,
                es.submitted_at,
                e.id as exercise_id,
                e.title as exercise_title,
                m.name as module_name,
                s.name as subject_name,
                u.id as student_id,
                u.username as student_name,
                u.email as student_email,
                COUNT(em.id) as message_count
            FROM exercise_submissions es
            JOIN exercises e ON es.exercise_id = e.id
            JOIN modules m ON e.module_id = m.id
            JOIN subjects s ON m.subject_id = s.id
            JOIN users u ON es.user_id = u.id
            LEFT JOIN exercise_messages em ON es.id = em.submission_id
            $where_clause
            GROUP BY es.id, es.file_path, es.status, es.submitted_at, e.id, e.title, 
                     m.name, s.name, u.id, u.username, u.email
            ORDER BY es.submitted_at DESC
        ");
        
        $stmt->execute($params);
        $submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } else {
        $error_message = "Erreur de connexion à la base de données.";
    }
    
} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération des données.";
    error_log("Error fetching teacher submissions: " . $e->getMessage());
}

// Include header template
require_once '../includes/header.php';
?>

<style>
    .bg-gradient-submissions {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }
    
    .submission-card {
        border-radius: 12px;
        border: none;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
        transition: all 0.3s ease;
        margin-bottom: 1.5rem;
    }
    
    .submission-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    }
    
    .submission-header {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-radius: 12px 12px 0 0;
        padding: 1.25rem;
        border-bottom: 1px solid #dee2e6;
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
    
    .status-reviewed {
        background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
        color: #0f5132;
    }
    
    .status-completed {
        background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);
        color: #0c4128;
    }
    
    .filter-card {
        background: white;
        border-radius: 12px;
        border: none;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        margin-bottom: 2rem;
    }
    
    .stats-card {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-radius: 12px;
        padding: 1.5rem;
        text-align: center;
        margin-bottom: 1rem;
    }
    
    .stats-number {
        font-size: 2rem;
        font-weight: bold;
        color: #667eea;
        margin-bottom: 0.5rem;
    }
    
    .btn-status {
        border: none;
        color: white;
        font-weight: 600;
        padding: 0.4rem 0.8rem;
        border-radius: 6px;
        font-size: 0.8rem;
        margin: 0.1rem;
        transition: all 0.3s ease;
    }
    
    .btn-pending {
        background: linear-gradient(135deg, #ffc107 0%, #ffab00 100%);
    }
    
    .btn-reviewed {
        background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
    }
    
    .btn-completed {
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    }
    
    .btn-status:hover {
        color: white;
        transform: translateY(-1px);
    }
</style>

<main class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="bg-gradient-submissions text-white rounded-3 p-4 shadow-sm">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="display-6 mb-2">
                            <i class="fas fa-clipboard-check me-3"></i>
                            Soumissions d'Exercices
                        </h1>
                        <p class="mb-0 opacity-75">
                            Consultez et évaluez les travaux de vos étudiants
                        </p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="text-white-50">
                            <i class="fas fa-user me-2"></i>
                            <?php echo htmlspecialchars($username); ?>
                        </div>
                        <div class="text-white-50">
                            <i class="fas fa-clipboard-check me-2"></i>
                            <?php echo count($submissions); ?> soumission(s)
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
                        <i class="fas fa-clipboard-check me-1"></i>Soumissions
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

    <!-- Statistics Row -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="stats-card">
                <div class="stats-number"><?php echo count(array_filter($submissions, fn($s) => $s['status'] === 'pending')); ?></div>
                <div class="text-muted">En attente</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card">
                <div class="stats-number"><?php echo count(array_filter($submissions, fn($s) => $s['status'] === 'reviewed')); ?></div>
                <div class="text-muted">Révisées</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card">
                <div class="stats-number"><?php echo count(array_filter($submissions, fn($s) => $s['status'] === 'completed')); ?></div>
                <div class="text-muted">Terminées</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card">
                <div class="stats-number"><?php echo count($exercises); ?></div>
                <div class="text-muted">Exercices créés</div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card filter-card">
                <div class="card-body">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label for="exercise_id" class="form-label fw-bold">
                                <i class="fas fa-clipboard-list me-1"></i>Filtrer par exercice
                            </label>
                            <select name="exercise_id" id="exercise_id" class="form-select">
                                <option value="">Tous les exercices</option>
                                <?php foreach ($exercises as $exercise): ?>
                                    <option value="<?php echo $exercise['id']; ?>" 
                                            <?php echo $filter_exercise == $exercise['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($exercise['subject_name'] . ' - ' . $exercise['module_name'] . ' - ' . $exercise['title']); ?>
                                        (<?php echo $exercise['submission_count']; ?> soumissions)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="status" class="form-label fw-bold">
                                <i class="fas fa-flag me-1"></i>Filtrer par statut
                            </label>
                            <select name="status" id="status" class="form-select">
                                <option value="">Tous les statuts</option>
                                <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>>En attente</option>
                                <option value="reviewed" <?php echo $filter_status === 'reviewed' ? 'selected' : ''; ?>>Révisé</option>
                                <option value="completed" <?php echo $filter_status === 'completed' ? 'selected' : ''; ?>>Terminé</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search me-2"></i>Filtrer
                            </button>
                            <a href="submissions.php" class="btn btn-outline-secondary ms-2">
                                <i class="fas fa-times me-1"></i>Réinitialiser
                            </a>
                        </div>
                        <div class="col-md-2 text-md-end">
                            <a href="add-exercise.php" class="btn btn-success">
                                <i class="fas fa-plus me-2"></i>Nouvel exercice
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Submissions List -->
    <div class="row">
        <div class="col-12">
            <?php if (empty($submissions)): ?>
                <!-- No Submissions -->
                <div class="card submission-card">
                    <div class="card-body text-center py-5">
                        <div class="mb-4">
                            <div class="display-1 text-muted">
                                <i class="fas fa-clipboard-check"></i>
                            </div>
                        </div>
                        <h3 class="text-muted mb-3">Aucune soumission trouvée</h3>
                        <p class="text-muted mb-4">
                            <?php if (empty($exercises)): ?>
                                Vous n'avez pas encore créé d'exercices. Commencez par créer un exercice.
                            <?php else: ?>
                                Aucune soumission ne correspond aux filtres sélectionnés.
                            <?php endif; ?>
                        </p>
                        <div class="d-flex gap-2 justify-content-center">
                            <?php if (empty($exercises)): ?>
                                <a href="add-exercise.php" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>
                                    Créer un exercice
                                </a>
                            <?php else: ?>
                                <a href="submissions.php" class="btn btn-primary">
                                    <i class="fas fa-eye me-2"></i>
                                    Voir toutes les soumissions
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($submissions as $submission): ?>
                    <div class="card submission-card">
                        <div class="submission-header">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h5 class="mb-1 fw-bold text-dark">
                                        <i class="fas fa-user me-2"></i>
                                        <?php echo htmlspecialchars($submission['student_name']); ?>
                                    </h5>
                                    <div class="text-muted">
                                        <strong><?php echo htmlspecialchars($submission['exercise_title']); ?></strong>
                                        <br>
                                        <small>
                                            <i class="fas fa-book me-1"></i>
                                            <?php echo htmlspecialchars($submission['subject_name'] . ' - ' . $submission['module_name']); ?>
                                        </small>
                                    </div>
                                </div>
                                <div class="col-md-4 text-md-end">
                                    <?php
                                    $status_class = '';
                                    $status_text = '';
                                    $status_icon = '';
                                    
                                    switch ($submission['status']) {
                                        case 'pending':
                                            $status_class = 'status-pending';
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
                                    }
                                    ?>
                                    <span class="status-badge <?php echo $status_class; ?>">
                                        <i class="<?php echo $status_icon; ?> me-1"></i>
                                        <?php echo $status_text; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <p class="mb-2">
                                        <i class="fas fa-calendar me-2"></i>
                                        <strong>Soumis le:</strong> 
                                        <?php echo date('d/m/Y à H:i', strtotime($submission['submitted_at'])); ?>
                                    </p>
                                    <p class="mb-2">
                                        <i class="fas fa-envelope me-2"></i>
                                        <strong>Email:</strong> 
                                        <a href="mailto:<?php echo htmlspecialchars($submission['student_email']); ?>">
                                            <?php echo htmlspecialchars($submission['student_email']); ?>
                                        </a>
                                    </p>
                                    <?php if ($submission['message_count'] > 0): ?>
                                        <p class="mb-0">
                                            <i class="fas fa-comments me-2"></i>
                                            <strong><?php echo $submission['message_count']; ?></strong> message(s) dans la discussion
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-6">
                                    <div class="d-flex gap-2 justify-content-md-end flex-wrap">
                                        <!-- View Exercise Button -->
                                        <a href="../file-viewer.php?type=exercise&id=<?php echo $submission['exercise_id']; ?>" 
                                           class="btn btn-outline-info btn-sm">
                                            <i class="fas fa-eye me-1"></i>
                                            Voir l'exercice
                                        </a>
                                        
                                        <!-- View Submission -->
                                        <?php if ($submission['file_path'] && file_exists(__DIR__ . '/../uploads/' . $submission['file_path'])): ?>
                                            <a href="../file-viewer.php?type=submission&id=<?php echo $submission['submission_id']; ?>" 
                                               class="btn btn-primary btn-sm">
                                                <i class="fas fa-file-alt me-1"></i>
                                                Voir la soumission
                                            </a>
                                        <?php endif; ?>
                                        
                                        <!-- Chat Button -->
                                        <a href="../exercise-chat-fixed.php?submission_id=<?php echo $submission['submission_id']; ?>" 
                                           class="btn btn-outline-success btn-sm">
                                            <i class="fas fa-comments me-1"></i>
                                            Discussion
                                            <?php if ($submission['message_count'] > 0): ?>
                                                <span class="badge bg-danger ms-1"><?php echo $submission['message_count']; ?></span>
                                            <?php endif; ?>
                                        </a>
                                        
                                        <!-- Status Update Buttons -->
                                        <div class="dropdown">
                                            <button class="btn btn-outline-secondary btn-sm dropdown-toggle" 
                                                    type="button" 
                                                    data-bs-toggle="dropdown">
                                                <i class="fas fa-cog me-1"></i>
                                                Statut
                                            </button>
                                            <ul class="dropdown-menu">
                                                <?php if ($submission['status'] !== 'pending'): ?>
                                                    <li>
                                                        <form method="POST" style="display: inline;">
                                                            <input type="hidden" name="action" value="update_status">
                                                            <input type="hidden" name="submission_id" value="<?php echo $submission['submission_id']; ?>">
                                                            <input type="hidden" name="new_status" value="pending">
                                                            <button type="submit" class="dropdown-item">
                                                                <i class="fas fa-clock me-2"></i>Marquer "En attente"
                                                            </button>
                                                        </form>
                                                    </li>
                                                <?php endif; ?>
                                                <?php if ($submission['status'] !== 'reviewed'): ?>
                                                    <li>
                                                        <form method="POST" style="display: inline;">
                                                            <input type="hidden" name="action" value="update_status">
                                                            <input type="hidden" name="submission_id" value="<?php echo $submission['submission_id']; ?>">
                                                            <input type="hidden" name="new_status" value="reviewed">
                                                            <button type="submit" class="dropdown-item">
                                                                <i class="fas fa-eye me-2"></i>Marquer "Révisé"
                                                            </button>
                                                        </form>
                                                    </li>
                                                <?php endif; ?>
                                                <?php if ($submission['status'] !== 'completed'): ?>
                                                    <li>
                                                        <form method="POST" style="display: inline;">
                                                            <input type="hidden" name="action" value="update_status">
                                                            <input type="hidden" name="submission_id" value="<?php echo $submission['submission_id']; ?>">
                                                            <input type="hidden" name="new_status" value="completed">
                                                            <button type="submit" class="dropdown-item">
                                                                <i class="fas fa-check me-2"></i>Marquer "Terminé"
                                                            </button>
                                                        </form>
                                                    </li>
                                                <?php endif; ?>
                                            </ul>
                                        </div>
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

<?php
// Include footer
require_once '../includes/footer.php';
?>