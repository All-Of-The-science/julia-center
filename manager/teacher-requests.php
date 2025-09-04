<?php
/**
 * Teacher Applications Management Interface
 * Phase 6C: Teacher Applications Management Interface
 * This page lists pending teacher applications for managers to review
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
$applications = [];
$error_message = '';
$success_message = '';

// Handle success/error messages from approval/rejection
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'application_approved':
            $username = $_GET['username'] ?? 'Utilisateur';
            $subjects_count = $_GET['subjects_count'] ?? 0;
            $success_message = "La candidature de <strong>" . htmlspecialchars($username) . "</strong> a été approuvée avec succès ! " . 
                             "L'utilisateur est maintenant un professeur avec {$subjects_count} matière(s) assignée(s).";
            break;
        case 'application_rejected':
            $username = $_GET['username'] ?? 'Utilisateur';
            $success_message = "La candidature de <strong>" . htmlspecialchars($username) . "</strong> a été rejetée.";
            break;
    }
}

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'invalid_id':
            $error_message = "ID de candidature invalide.";
            break;
        case 'application_not_found':
            $error_message = "Candidature non trouvée.";
            break;
        case 'already_processed':
            $error_message = "Cette candidature a déjà été traitée.";
            break;
        default:
            $error_message = "Une erreur est survenue.";
            break;
    }
}

// Get filter parameters
$status_filter = $_GET['status'] ?? 'pending';
$sort_by = $_GET['sort'] ?? 'created_at';
$sort_order = $_GET['order'] ?? 'DESC';

// Validate sort parameters
$allowed_sort_fields = ['created_at', 'username', 'email', 'status'];
$allowed_sort_orders = ['ASC', 'DESC'];

if (!in_array($sort_by, $allowed_sort_fields)) {
    $sort_by = 'created_at';
}
if (!in_array($sort_order, $allowed_sort_orders)) {
    $sort_order = 'DESC';
}

// Fetch teacher applications
try {
    $pdo = getDBConnection();
    if ($pdo) {
        // Build the query based on status filter
        $where_clause = '';
        $params = [];
        
        if ($status_filter !== 'all') {
            $where_clause = 'WHERE ta.status = ?';
            $params[] = $status_filter;
        }
        
        // Main query to fetch applications with user info
        $sql = "
            SELECT 
                ta.id as application_id,
                ta.user_id,
                ta.experience,
                ta.motivation,
                ta.status,
                ta.reviewed_by,
                ta.reviewed_at,
                ta.created_at,
                u.username,
                u.email,
                u.created_at as user_created_at,
                reviewer.username as reviewed_by_name
            FROM teacher_applications ta
            JOIN users u ON ta.user_id = u.id
            LEFT JOIN users reviewer ON ta.reviewed_by = reviewer.id
            $where_clause
            ORDER BY ta.$sort_by $sort_order
        ";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $applications_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // For each application, fetch the requested subjects
        foreach ($applications_data as &$application) {
            $subject_stmt = $pdo->prepare("
                SELECT 
                    s.id,
                    s.name as subject_name,
                    g.name as grade_name,
                    g.id as grade_id
                FROM teacher_application_subjects tas
                JOIN subjects s ON tas.subject_id = s.id
                JOIN grades g ON s.grade_id = g.id
                WHERE tas.application_id = ?
                ORDER BY g.order_num, s.order_num
            ");
            $subject_stmt->execute([$application['application_id']]);
            $application['subjects'] = $subject_stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        $applications = $applications_data;
        
    } else {
        $error_message = "Erreur de connexion à la base de données.";
    }
} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération des candidatures.";
    if (function_exists('isDevelopment') && isDevelopment()) {
        error_log("Error fetching teacher applications: " . $e->getMessage());
    }
}

// Get statistics for dashboard cards
$stats = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'total' => 0];
try {
    if ($pdo) {
        $stats_stmt = $pdo->query("
            SELECT 
                status,
                COUNT(*) as count
            FROM teacher_applications 
            GROUP BY status
        ");
        $stats_data = $stats_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($stats_data as $stat) {
            $stats[$stat['status']] = $stat['count'];
            $stats['total'] += $stat['count'];
        }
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
                        <i class="fas fa-user-check me-3 text-warning"></i>
                        Demandes de Candidature Professeurs
                    </h1>
                    <p class="text-muted mb-0">
                        Examinez et gérez les candidatures des professeurs
                    </p>
                </div>
                <div>
                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>
                        Retour au tableau de bord
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card border-0 shadow-sm bg-warning bg-opacity-10">
                <div class="card-body text-center">
                    <div class="text-warning mb-2">
                        <i class="fas fa-clock fa-2x"></i>
                    </div>
                    <h4 class="text-warning mb-1"><?php echo $stats['pending']; ?></h4>
                    <p class="text-muted small mb-0">En Attente</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card border-0 shadow-sm bg-success bg-opacity-10">
                <div class="card-body text-center">
                    <div class="text-success mb-2">
                        <i class="fas fa-check-circle fa-2x"></i>
                    </div>
                    <h4 class="text-success mb-1"><?php echo $stats['approved']; ?></h4>
                    <p class="text-muted small mb-0">Approuvées</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card border-0 shadow-sm bg-danger bg-opacity-10">
                <div class="card-body text-center">
                    <div class="text-danger mb-2">
                        <i class="fas fa-times-circle fa-2x"></i>
                    </div>
                    <h4 class="text-danger mb-1"><?php echo $stats['rejected']; ?></h4>
                    <p class="text-muted small mb-0">Rejetées</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card border-0 shadow-sm bg-primary bg-opacity-10">
                <div class="card-body text-center">
                    <div class="text-primary mb-2">
                        <i class="fas fa-list fa-2x"></i>
                    </div>
                    <h4 class="text-primary mb-1"><?php echo $stats['total']; ?></h4>
                    <p class="text-muted small mb-0">Total</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Controls -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-4 mb-3 mb-md-0">
                            <label for="statusFilter" class="form-label">Filtrer par statut :</label>
                            <select id="statusFilter" class="form-select" onchange="updateFilters()">
                                <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Tous les statuts</option>
                                <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>En attente</option>
                                <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approuvées</option>
                                <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejetées</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3 mb-md-0">
                            <label for="sortBy" class="form-label">Trier par :</label>
                            <select id="sortBy" class="form-select" onchange="updateFilters()">
                                <option value="created_at" <?php echo $sort_by === 'created_at' ? 'selected' : ''; ?>>Date de candidature</option>
                                <option value="username" <?php echo $sort_by === 'username' ? 'selected' : ''; ?>>Nom d'utilisateur</option>
                                <option value="email" <?php echo $sort_by === 'email' ? 'selected' : ''; ?>>Email</option>
                                <option value="status" <?php echo $sort_by === 'status' ? 'selected' : ''; ?>>Statut</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="sortOrder" class="form-label">Ordre :</label>
                            <select id="sortOrder" class="form-select" onchange="updateFilters()">
                                <option value="DESC" <?php echo $sort_order === 'DESC' ? 'selected' : ''; ?>>Décroissant</option>
                                <option value="ASC" <?php echo $sort_order === 'ASC' ? 'selected' : ''; ?>>Croissant</option>
                            </select>
                        </div>
                    </div>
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

    <!-- Applications List -->
    <div class="row">
        <div class="col-12">
            <?php if (empty($applications)): ?>
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <div class="text-muted mb-3">
                            <i class="fas fa-inbox fa-4x"></i>
                        </div>
                        <h5 class="text-muted">Aucune candidature trouvée</h5>
                        <p class="text-muted">
                            <?php if ($status_filter === 'pending'): ?>
                                Il n'y a aucune candidature en attente pour le moment.
                            <?php elseif ($status_filter === 'approved'): ?>
                                Aucune candidature n'a été approuvée pour le moment.
                            <?php elseif ($status_filter === 'rejected'): ?>
                                Aucune candidature n'a été rejetée pour le moment.
                            <?php else: ?>
                                Il n'y a aucune candidature dans le système pour le moment.
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($applications as $application): ?>
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-light">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h5 class="mb-1">
                                        <i class="fas fa-user me-2"></i>
                                        <?php echo htmlspecialchars($application['username']); ?>
                                        
                                        <!-- Status Badge -->
                                        <?php
                                        $status_class = 'secondary';
                                        $status_icon = 'question-circle';
                                        $status_text = 'Inconnu';
                                        
                                        switch ($application['status']) {
                                            case 'pending':
                                                $status_class = 'warning';
                                                $status_icon = 'clock';
                                                $status_text = 'En attente';
                                                break;
                                            case 'approved':
                                                $status_class = 'success';
                                                $status_icon = 'check-circle';
                                                $status_text = 'Approuvée';
                                                break;
                                            case 'rejected':
                                                $status_class = 'danger';
                                                $status_icon = 'times-circle';
                                                $status_text = 'Rejetée';
                                                break;
                                        }
                                        ?>
                                        <span class="badge bg-<?php echo $status_class; ?> ms-2">
                                            <i class="fas fa-<?php echo $status_icon; ?> me-1"></i>
                                            <?php echo $status_text; ?>
                                        </span>
                                    </h5>
                                    <p class="text-muted mb-0">
                                        <i class="fas fa-envelope me-1"></i>
                                        <?php echo htmlspecialchars($application['email']); ?>
                                    </p>
                                </div>
                                <div class="col-md-4 text-md-end">
                                    <small class="text-muted">
                                        <i class="fas fa-calendar me-1"></i>
                                        Candidature soumise le <?php echo date('d/m/Y à H:i', strtotime($application['created_at'])); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card-body">
                            <div class="row">
                                <!-- Left Column: Application Details -->
                                <div class="col-lg-8">
                                    <!-- Requested Subjects -->
                                    <div class="mb-4">
                                        <h6 class="text-primary mb-3">
                                            <i class="fas fa-book me-2"></i>
                                            Matières demandées
                                        </h6>
                                        <?php if (!empty($application['subjects'])): ?>
                                            <?php
                                            // Group subjects by grade
                                            $subjects_by_grade = [];
                                            foreach ($application['subjects'] as $subject) {
                                                $subjects_by_grade[$subject['grade_name']][] = $subject;
                                            }
                                            ?>
                                            <?php foreach ($subjects_by_grade as $grade_name => $grade_subjects): ?>
                                                <div class="mb-3">
                                                    <div class="fw-semibold text-secondary mb-2">
                                                        <?php echo htmlspecialchars($grade_name); ?>
                                                    </div>
                                                    <div class="d-flex flex-wrap gap-2">
                                                        <?php foreach ($grade_subjects as $subject): ?>
                                                            <span class="badge bg-primary bg-opacity-15 text-primary px-3 py-2">
                                                                <?php echo htmlspecialchars($subject['subject_name']); ?>
                                                            </span>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div class="text-muted">
                                                <i class="fas fa-exclamation-triangle me-1"></i>
                                                Aucune matière spécifiée
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Experience -->
                                    <div class="mb-4">
                                        <h6 class="text-primary mb-3">
                                            <i class="fas fa-briefcase me-2"></i>
                                            Expérience professionnelle
                                        </h6>
                                        <div class="bg-light rounded p-3">
                                            <p class="mb-0" style="white-space: pre-line; line-height: 1.6;">
                                                <?php echo htmlspecialchars($application['experience']); ?>
                                            </p>
                                        </div>
                                    </div>
                                    
                                    <!-- Motivation -->
                                    <div class="mb-4">
                                        <h6 class="text-primary mb-3">
                                            <i class="fas fa-heart me-2"></i>
                                            Motivation
                                        </h6>
                                        <div class="bg-light rounded p-3">
                                            <p class="mb-0" style="white-space: pre-line; line-height: 1.6;">
                                                <?php echo htmlspecialchars($application['motivation']); ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Right Column: Application Info & Actions -->
                                <div class="col-lg-4">
                                    <div class="bg-light rounded p-3 mb-3">
                                        <h6 class="text-secondary mb-3">
                                            <i class="fas fa-info-circle me-2"></i>
                                            Informations de candidature
                                        </h6>
                                        <div class="small">
                                            <div class="mb-2">
                                                <strong>ID de candidature :</strong> #<?php echo $application['application_id']; ?>
                                            </div>
                                            <div class="mb-2">
                                                <strong>Utilisateur créé le :</strong><br>
                                                <?php echo date('d/m/Y à H:i', strtotime($application['user_created_at'])); ?>
                                            </div>
                                            <div class="mb-2">
                                                <strong>Candidature soumise le :</strong><br>
                                                <?php echo date('d/m/Y à H:i', strtotime($application['created_at'])); ?>
                                            </div>
                                            <?php if ($application['status'] !== 'pending'): ?>
                                                <div class="mb-2">
                                                    <strong>Traitée le :</strong><br>
                                                    <?php echo $application['reviewed_at'] ? date('d/m/Y à H:i', strtotime($application['reviewed_at'])) : 'Non spécifié'; ?>
                                                </div>
                                                <div class="mb-2">
                                                    <strong>Traitée par :</strong><br>
                                                    <?php echo $application['reviewed_by_name'] ? htmlspecialchars($application['reviewed_by_name']) : 'Non spécifié'; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <!-- Action Buttons -->
                                    <?php if ($application['status'] === 'pending'): ?>
                                        <div class="d-grid gap-2">
                                            <a href="approve-teacher.php?id=<?php echo $application['application_id']; ?>" 
                                               class="btn btn-success">
                                                <i class="fas fa-check me-2"></i>
                                                Approuver
                                            </a>
                                            <a href="reject-teacher.php?id=<?php echo $application['application_id']; ?>" 
                                               class="btn btn-danger">
                                                <i class="fas fa-times me-2"></i>
                                                Rejeter
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-center text-muted">
                                            <i class="fas fa-lock me-2"></i>
                                            Candidature déjà traitée
                                        </div>
                                    <?php endif; ?>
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

.btn-success {
    background-color: #28a745;
    border-color: #28a745;
}

.btn-danger {
    background-color: #dc3545;
    border-color: #dc3545;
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

@media (max-width: 768px) {
    .card-header .row {
        text-align: left !important;
    }
    
    .card-header .col-md-4 {
        margin-top: 10px;
    }
    
    .d-grid .btn {
        margin-bottom: 10px;
    }
}
</style>

<script>
function updateFilters() {
    const status = document.getElementById('statusFilter').value;
    const sortBy = document.getElementById('sortBy').value;
    const sortOrder = document.getElementById('sortOrder').value;
    
    const url = new URL(window.location);
    url.searchParams.set('status', status);
    url.searchParams.set('sort', sortBy);
    url.searchParams.set('order', sortOrder);
    
    window.location = url;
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
