<?php
/**
 * Teacher Management Interface
 * Phase 6E: Teacher Management Interface
 * This page lists all current teachers for managers to manage
 */

// CRITICAL FIX: Include session initialization FIRST (like student_dashboard.php does)
require_once '../session_init.php';

// Include authentication helpers
require_once '../auth.php';

// Require manager authentication - redirects if not logged in or not a manager
requireManager();

// Include database connection
require_once '../db_connect.php';

// Initialize variables
$teachers = [];
$error_message = '';
$success_message = '';

// Handle success/error messages from profile management
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'teacher_deleted':
            $success_message = "Le compte professeur a été supprimé définitivement avec succès.";
            break;
    }
}

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'invalid_teacher_id':
            $error_message = "ID de professeur invalide.";
            break;
        case 'teacher_not_found':
            $error_message = "Professeur non trouvé.";
            break;
        default:
            $error_message = "Une erreur est survenue.";
            break;
    }
}

// Get filter parameters
$search_term = $_GET['search'] ?? '';
$sort_by = $_GET['sort'] ?? 'username';
$sort_order = $_GET['order'] ?? 'ASC';

// Validate sort parameters
$allowed_sort_fields = ['username', 'email', 'created_at', 'subjects_count'];
$allowed_sort_orders = ['ASC', 'DESC'];

if (!in_array($sort_by, $allowed_sort_fields)) {
    $sort_by = 'username';
}
if (!in_array($sort_order, $allowed_sort_orders)) {
    $sort_order = 'ASC';
}

// Fetch teachers with their subject assignments
try {
    $pdo = getDBConnection();
    if ($pdo) {
        // Build the query with search functionality
        $where_clause = "WHERE u.role = 'teacher'";
        $params = [];
        
        if (!empty($search_term)) {
            $where_clause .= " AND (u.username LIKE ? OR u.email LIKE ?)";
            $search_param = '%' . $search_term . '%';
            $params[] = $search_param;
            $params[] = $search_param;
        }
        
        // Main query to fetch teachers with subject count
        $sql = "
            SELECT 
                u.id as teacher_id,
                u.username,
                u.email,
                u.created_at as user_created_at,
                u.language_preference,
                COUNT(ts.subject_id) as subjects_count,
                MAX(ts.assigned_at) as last_assignment_date
            FROM users u
            LEFT JOIN teacher_subjects ts ON u.id = ts.teacher_id
            $where_clause
            GROUP BY u.id, u.username, u.email, u.created_at, u.language_preference
            ORDER BY ";
        
        // Handle sorting
        if ($sort_by === 'subjects_count') {
            $sql .= "subjects_count $sort_order";
        } else {
            $sql .= "u.$sort_by $sort_order";
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $teachers_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // For each teacher, fetch their detailed subject assignments
        foreach ($teachers_data as &$teacher) {
            $subject_stmt = $pdo->prepare("
                SELECT 
                    s.id as subject_id,
                    s.name as subject_name,
                    g.name as grade_name,
                    g.id as grade_id,
                    ts.assigned_at,
                    assigner.username as assigned_by_name
                FROM teacher_subjects ts
                JOIN subjects s ON ts.subject_id = s.id
                JOIN grades g ON s.grade_id = g.id
                LEFT JOIN users assigner ON ts.assigned_by = assigner.id
                WHERE ts.teacher_id = ?
                ORDER BY g.order_num, s.order_num
            ");
            $subject_stmt->execute([$teacher['teacher_id']]);
            $teacher['subjects'] = $subject_stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        $teachers = $teachers_data;
        
    } else {
        $error_message = "Erreur de connexion à la base de données.";
    }
} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération des professeurs.";
    if (function_exists('isDevelopment') && isDevelopment()) {
        error_log("Error fetching teachers: " . $e->getMessage());
    }
}

// Get statistics for dashboard cards
$stats = ['total_teachers' => 0, 'active_assignments' => 0, 'total_subjects' => 0, 'recent_assignments' => 0];
try {
    if ($pdo) {
        // Total teachers
        $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'teacher'");
        $stats['total_teachers'] = $stmt->fetchColumn();
        
        // Active assignments
        $stmt = $pdo->query("SELECT COUNT(*) FROM teacher_subjects");
        $stats['active_assignments'] = $stmt->fetchColumn();
        
        // Total subjects available
        $stmt = $pdo->query("SELECT COUNT(*) FROM subjects");
        $stats['total_subjects'] = $stmt->fetchColumn();
        
        // Recent assignments (last 30 days)
        $stmt = $pdo->query("SELECT COUNT(*) FROM teacher_subjects WHERE assigned_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $stats['recent_assignments'] = $stmt->fetchColumn();
    }
} catch (PDOException $e) {
    // Ignore stats errors
}

// Include header template
require_once '../includes/header.php';
?>

<main class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="display-6 mb-2">
                        <i class="fas fa-chalkboard-teacher me-3 text-success"></i>
                        Gestion des Professeurs
                    </h1>
                    <p class="text-muted mb-0">
                        Gérez les professeurs actifs et leurs affectations de matières
                    </p>
                </div>
                <div>
                    <a href="index.php" class="btn btn-outline-secondary me-2">
                        <i class="fas fa-arrow-left me-2"></i>
                        Retour au tableau de bord
                    </a>
                    <a href="teacher-requests.php" class="btn btn-outline-warning">
                        <i class="fas fa-user-plus me-2"></i>
                        Candidatures
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card border-0 shadow-sm bg-success bg-opacity-10">
                <div class="card-body text-center">
                    <div class="text-success mb-2">
                        <i class="fas fa-chalkboard-teacher fa-2x"></i>
                    </div>
                    <h4 class="text-success mb-1"><?php echo $stats['total_teachers']; ?></h4>
                    <p class="text-muted small mb-0">Professeurs Actifs</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card border-0 shadow-sm bg-primary bg-opacity-10">
                <div class="card-body text-center">
                    <div class="text-primary mb-2">
                        <i class="fas fa-link fa-2x"></i>
                    </div>
                    <h4 class="text-primary mb-1"><?php echo $stats['active_assignments']; ?></h4>
                    <p class="text-muted small mb-0">Affectations Actives</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card border-0 shadow-sm bg-info bg-opacity-10">
                <div class="card-body text-center">
                    <div class="text-info mb-2">
                        <i class="fas fa-book fa-2x"></i>
                    </div>
                    <h4 class="text-info mb-1"><?php echo $stats['total_subjects']; ?></h4>
                    <p class="text-muted small mb-0">Matières Disponibles</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card border-0 shadow-sm bg-warning bg-opacity-10">
                <div class="card-body text-center">
                    <div class="text-warning mb-2">
                        <i class="fas fa-calendar-plus fa-2x"></i>
                    </div>
                    <h4 class="text-warning mb-1"><?php echo $stats['recent_assignments']; ?></h4>
                    <p class="text-muted small mb-0">Affectations Récentes</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Search and Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <form method="GET" action="" class="row align-items-center">
                        <div class="col-md-4 mb-3 mb-md-0">
                            <label for="search" class="form-label">Rechercher :</label>
                            <input type="text" id="search" name="search" class="form-control" 
                                   placeholder="Nom d'utilisateur ou email..." 
                                   value="<?php echo htmlspecialchars($search_term); ?>">
                        </div>
                        <div class="col-md-3 mb-3 mb-md-0">
                            <label for="sort" class="form-label">Trier par :</label>
                            <select id="sort" name="sort" class="form-select">
                                <option value="username" <?php echo $sort_by === 'username' ? 'selected' : ''; ?>>Nom d'utilisateur</option>
                                <option value="email" <?php echo $sort_by === 'email' ? 'selected' : ''; ?>>Email</option>
                                <option value="created_at" <?php echo $sort_by === 'created_at' ? 'selected' : ''; ?>>Date d'inscription</option>
                                <option value="subjects_count" <?php echo $sort_by === 'subjects_count' ? 'selected' : ''; ?>>Nombre de matières</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3 mb-md-0">
                            <label for="order" class="form-label">Ordre :</label>
                            <select id="order" name="order" class="form-select">
                                <option value="ASC" <?php echo $sort_order === 'ASC' ? 'selected' : ''; ?>>Croissant</option>
                                <option value="DESC" <?php echo $sort_order === 'DESC' ? 'selected' : ''; ?>>Décroissant</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search me-2"></i>
                                Rechercher
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Error/Success Messages -->
    <?php if (!empty($error_message)): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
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
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Teachers List -->
    <div class="row">
        <div class="col-12">
            <?php if (empty($teachers)): ?>
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <div class="text-muted mb-3">
                            <i class="fas fa-user-graduate fa-4x"></i>
                        </div>
                        <h5 class="text-muted">Aucun professeur trouvé</h5>
                        <p class="text-muted">
                            <?php if (!empty($search_term)): ?>
                                Aucun professeur ne correspond à votre recherche "<?php echo htmlspecialchars($search_term); ?>".
                            <?php else: ?>
                                Il n'y a aucun professeur actif dans le système pour le moment.
                            <?php endif; ?>
                        </p>
                        <a href="teacher-requests.php" class="btn btn-primary">
                            <i class="fas fa-user-plus me-2"></i>
                            Voir les candidatures
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($teachers as $teacher): ?>
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-light">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h5 class="mb-1">
                                        <i class="fas fa-chalkboard-teacher me-2 text-success"></i>
                                        <?php echo htmlspecialchars($teacher['username']); ?>
                                        

                                    </h5>
                                    <p class="text-muted mb-0">
                                        <i class="fas fa-envelope me-1"></i>
                                        <?php echo htmlspecialchars($teacher['email']); ?>
                                        <span class="ms-3">
                                            <i class="fas fa-book me-1"></i>
                                            <?php echo $teacher['subjects_count']; ?> matière(s)
                                        </span>
                                    </p>
                                </div>
                                <div class="col-md-4 text-md-end">
                                    <small class="text-muted">
                                        <i class="fas fa-user-plus me-1"></i>
                                        Professeur depuis le <?php echo date('d/m/Y', strtotime($teacher['user_created_at'])); ?>
                                    </small>
                                    <?php if ($teacher['last_assignment_date']): ?>
                                        <br>
                                        <small class="text-muted">
                                            <i class="fas fa-calendar me-1"></i>
                                            Dernière affectation: <?php echo date('d/m/Y', strtotime($teacher['last_assignment_date'])); ?>
                                        </small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card-body">
                            <div class="row">
                                <!-- Left Column: Subject Assignments -->
                                <div class="col-lg-8">
                                    <h6 class="text-primary mb-3">
                                        <i class="fas fa-book me-2"></i>
                                        Matières Assignées
                                        <span class="badge bg-primary bg-opacity-15 text-primary ms-2">
                                            <?php echo count($teacher['subjects']); ?>
                                        </span>
                                    </h6>
                                    
                                    <?php if (!empty($teacher['subjects'])): ?>
                                        <?php
                                        // Group subjects by grade
                                        $subjects_by_grade = [];
                                        foreach ($teacher['subjects'] as $subject) {
                                            $subjects_by_grade[$subject['grade_name']][] = $subject;
                                        }
                                        ?>
                                        
                                        <?php foreach ($subjects_by_grade as $grade_name => $grade_subjects): ?>
                                            <div class="mb-3">
                                                <div class="fw-semibold text-secondary mb-2">
                                                    <i class="fas fa-graduation-cap me-1"></i>
                                                    <?php echo htmlspecialchars($grade_name); ?>
                                                </div>
                                                <div class="row">
                                                    <?php foreach ($grade_subjects as $subject): ?>
                                                        <div class="col-md-6 mb-2">
                                                            <div class="bg-light rounded p-2 d-flex justify-content-between align-items-center">
                                                                <span class="text-success">
                                                                    <i class="fas fa-check-circle me-1"></i>
                                                                    <?php echo htmlspecialchars($subject['subject_name']); ?>
                                                                </span>
                                                                <small class="text-muted">
                                                                    <?php echo date('d/m/Y', strtotime($subject['assigned_at'])); ?>
                                                                </small>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="alert alert-warning">
                                            <i class="fas fa-exclamation-triangle me-2"></i>
                                            Ce professeur n'a aucune matière assignée pour le moment.
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Right Column: Teacher Info & Actions -->
                                <div class="col-lg-4">
                                    <div class="bg-light rounded p-3 mb-3">
                                        <h6 class="text-secondary mb-3">
                                            <i class="fas fa-info-circle me-2"></i>
                                            Informations du Professeur
                                        </h6>
                                        <div class="small">
                                            <div class="mb-2">
                                                <strong>ID :</strong> #<?php echo $teacher['teacher_id']; ?>
                                            </div>
                                            <div class="mb-2">
                                                <strong>Langue préférée :</strong><br>
                                                <?php 
                                                $languages = ['ar' => 'العربية', 'fr' => 'Français', 'en' => 'English'];
                                                echo $languages[$teacher['language_preference']] ?? 'Français';
                                                ?>
                                            </div>

                                        </div>
                                    </div>
                                    
                                    <!-- Action Buttons -->
                                    <div class="d-grid gap-2">
                                        <button class="btn btn-primary btn-sm" onclick="manageSubjects(<?php echo $teacher['teacher_id']; ?>)">
                                            <i class="fas fa-cog me-2"></i>
                                            Gérer les Matières
                                        </button>
                                        <button class="btn btn-outline-secondary btn-sm" onclick="editTeacher(<?php echo $teacher['teacher_id']; ?>)">
                                            <i class="fas fa-edit me-2"></i>
                                            Modifier le Profil
                                        </button>
                                        <button class="btn btn-outline-info btn-sm" onclick="viewDetails(<?php echo $teacher['teacher_id']; ?>)">
                                            <i class="fas fa-eye me-2"></i>
                                            Voir Détails
                                        </button>
                                        <hr class="my-2">
                                        <button class="btn btn-outline-danger btn-sm" onclick="deleteTeacher(<?php echo $teacher['teacher_id']; ?>, '<?php echo htmlspecialchars($teacher['username'], ENT_QUOTES); ?>')">
                                            <i class="fas fa-trash-alt me-2"></i>
                                            Supprimer le Compte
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

<style>
.hover-lift {
    transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
}

.hover-lift:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15) !important;
}

.badge {
    font-size: 0.85em;
}

.card-header {
    border-bottom: 1px solid rgba(0,0,0,0.125);
}

.bg-light {
    background-color: #f8f9fa !important;
}

.text-primary {
    color: var(--jc-deep-navy) !important;
}

.btn {
    border-radius: 6px;
    font-weight: 500;
}

.btn-primary {
    background-color: var(--jc-deep-navy);
    border-color: var(--jc-deep-navy);
}

.btn-outline-secondary {
    color: #6c757d;
    border-color: #6c757d;
}

.btn-outline-secondary:hover {
    color: #fff;
    background-color: #6c757d;
    border-color: #6c757d;
}

.form-control:focus {
    border-color: var(--jc-deep-navy);
    box-shadow: 0 0 0 0.2rem rgba(30, 60, 114, 0.25);
}

.form-select:focus {
    border-color: var(--jc-deep-navy);
    box-shadow: 0 0 0 0.2rem rgba(30, 60, 114, 0.25);
}

.btn-outline-danger {
    color: #dc3545;
    border-color: #dc3545;
}

.btn-outline-danger:hover {
    color: #fff;
    background-color: #dc3545;
    border-color: #dc3545;
}

.btn-outline-danger:focus {
    box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
}

@media (max-width: 768px) {
    .card-header .row {
        text-align: left !important;
    }
    
    .card-header .col-md-4 {
        margin-top: 10px;
    }
    
    .d-grid .btn {
        margin-bottom: 5px;
    }
}
</style>

<script>
// Subject management function - now functional in Phase 6F
function manageSubjects(teacherId) {
    window.location.href = 'assign-subjects.php?teacher_id=' + teacherId;
}

// Profile editing function - now functional in Phase 6G
function editTeacher(teacherId) {
    window.location.href = 'edit-teacher.php?id=' + teacherId;
}

function viewDetails(teacherId) {
    alert('Vue détaillée sera disponible dans une future phase');
    // Future: redirect to teacher details page or open modal
    // window.location.href = 'teacher-details.php?id=' + teacherId;
}

// Teacher deletion function - now functional in Phase 6G
function deleteTeacher(teacherId, username) {
    // Show confirmation dialog with warning
    const confirmed = confirm(
        '⚠️ ATTENTION - SUPPRESSION DÉFINITIVE ⚠️\n\n' +
        'Êtes-vous sûr de vouloir supprimer définitivement le compte du professeur "' + username + '" ?\n\n' +
        'Cette action va :\n' +
        '• Supprimer complètement le compte utilisateur\n' +
        '• Supprimer toutes les affectations de matières\n' +
        '• Supprimer tous les contenus créés (modules, leçons, etc.)\n' +
        '• Cette action est IRRÉVERSIBLE\n\n' +
        'Cliquez OK pour procéder à la page de suppression avec confirmation.'
    );
    
    if (confirmed) {
        // Redirect to edit page where deletion can be handled with proper confirmation
        window.location.href = 'edit-teacher.php?id=' + teacherId + '#delete';
    }
}

// Auto-dismiss alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
});
</script>

<?php
// Include footer template
require_once '../includes/footer.php';
?>
