<?php
/**
 * Teacher Subject Assignment Management
 * Phase 6F: Teacher Subject Assignment Management
 * This page handles assigning and unassigning subjects to teachers
 */

// CRITICAL FIX: Include session initialization FIRST (like student_dashboard.php does)
require_once '../session_init.php';

// Include authentication helpers
require_once '../auth.php';

// Require manager authentication
requireManager();

// Include database connection
require_once '../db_connect.php';

// Initialize variables
$teacher_data = null;
$available_subjects = [];
$assigned_subjects = [];
$error_message = '';
$success_message = '';

// Get teacher ID from URL
$teacher_id = 0;
if (isset($_GET['teacher_id']) && is_numeric($_GET['teacher_id'])) {
    $teacher_id = (int)$_GET['teacher_id'];
} else {
    header('Location: teachers.php?error=invalid_teacher_id');
    exit();
}

// Process assignment/unassignment actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $subject_id = (int)($_POST['subject_id'] ?? 0);
    $manager_id = getUserId();
    
    try {
        $pdo = getDBConnection();
        if (!$pdo) {
            throw new Exception("Erreur de connexion à la base de données.");
        }
        
        if ($action === 'assign' && $subject_id > 0) {
            // Assign subject to teacher
            $stmt = $pdo->prepare("
                INSERT INTO teacher_subjects (teacher_id, subject_id, assigned_at, assigned_by) 
                VALUES (?, ?, NOW(), ?)
            ");
            
            if ($stmt->execute([$teacher_id, $subject_id, $manager_id])) {
                // Get subject name for success message
                $subject_stmt = $pdo->prepare("SELECT name FROM subjects WHERE id = ?");
                $subject_stmt->execute([$subject_id]);
                $subject_name = $subject_stmt->fetchColumn();
                
                $success_message = "La matière \"" . htmlspecialchars($subject_name) . "\" a été assignée avec succès.";
            } else {
                $error_message = "Erreur lors de l'assignation de la matière.";
            }
            
        } elseif ($action === 'unassign' && $subject_id > 0) {
            // Unassign subject from teacher
            $stmt = $pdo->prepare("
                DELETE FROM teacher_subjects 
                WHERE teacher_id = ? AND subject_id = ?
            ");
            
            if ($stmt->execute([$teacher_id, $subject_id])) {
                // Get subject name for success message
                $subject_stmt = $pdo->prepare("SELECT name FROM subjects WHERE id = ?");
                $subject_stmt->execute([$subject_id]);
                $subject_name = $subject_stmt->fetchColumn();
                
                $success_message = "La matière \"" . htmlspecialchars($subject_name) . "\" a été retirée avec succès.";
            } else {
                $error_message = "Erreur lors du retrait de la matière.";
            }
            
        } else {
            $error_message = "Action ou matière invalide.";
        }
        
    } catch (PDOException $e) {
        if ($e->getCode() == '23000') {
            // Duplicate entry error
            $error_message = "Cette matière est déjà assignée à ce professeur.";
        } else {
            $error_message = "Erreur de base de données lors de l'opération.";
        }
        
        if (function_exists('isDevelopment') && isDevelopment()) {
            error_log("Error in subject assignment: " . $e->getMessage());
        }
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Fetch teacher information
try {
    $pdo = getDBConnection();
    if ($pdo) {
        // Get teacher details
        $stmt = $pdo->prepare("
            SELECT id, username, email, created_at, premium_status, language_preference
            FROM users 
            WHERE id = ? AND role = 'teacher'
        ");
        $stmt->execute([$teacher_id]);
        $teacher_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$teacher_data) {
            header('Location: teachers.php?error=teacher_not_found');
            exit();
        }
        
        // Get currently assigned subjects
        $stmt = $pdo->prepare("
            SELECT 
                s.id,
                s.name as subject_name,
                s.description,
                s.premium_required,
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
        $stmt->execute([$teacher_id]);
        $assigned_subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get available subjects (not yet assigned)
        $assigned_ids = array_column($assigned_subjects, 'id');
        
        if (!empty($assigned_ids)) {
            $placeholders = str_repeat('?,', count($assigned_ids) - 1) . '?';
            $stmt = $pdo->prepare("
                SELECT 
                    s.id,
                    s.name as subject_name,
                    s.description,
                    s.premium_required,
                    g.name as grade_name,
                    g.id as grade_id
                FROM subjects s
                JOIN grades g ON s.grade_id = g.id
                WHERE s.id NOT IN ($placeholders)
                ORDER BY g.order_num, s.order_num
            ");
            $stmt->execute($assigned_ids);
        } else {
            $stmt = $pdo->query("
                SELECT 
                    s.id,
                    s.name as subject_name,
                    s.description,
                    s.premium_required,
                    g.name as grade_name,
                    g.id as grade_id
                FROM subjects s
                JOIN grades g ON s.grade_id = g.id
                ORDER BY g.order_num, s.order_num
            ");
        }
        
        $available_subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } else {
        $error_message = "Erreur de connexion à la base de données.";
    }
} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération des données.";
    if (function_exists('isDevelopment') && isDevelopment()) {
        error_log("Error fetching teacher assignment data: " . $e->getMessage());
    }
}

// Group subjects by grade for better organization
$available_by_grade = [];
foreach ($available_subjects as $subject) {
    $available_by_grade[$subject['grade_name']][] = $subject;
}

$assigned_by_grade = [];
foreach ($assigned_subjects as $subject) {
    $assigned_by_grade[$subject['grade_name']][] = $subject;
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
                        <i class="fas fa-cog me-3 text-primary"></i>
                        Gestion des Matières
                    </h1>
                    <p class="text-muted mb-0">
                        Assignez et retirez des matières pour 
                        <strong><?php echo htmlspecialchars($teacher_data['username'] ?? ''); ?></strong>
                    </p>
                </div>
                <div>
                    <a href="teachers.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>
                        Retour aux Professeurs
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Teacher Information -->
    <?php if ($teacher_data): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-primary bg-opacity-10">
                        <h5 class="mb-0 text-primary">
                            <i class="fas fa-user me-2"></i>
                            Informations du Professeur
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <strong>Nom d'utilisateur :</strong><br>
                                <?php echo htmlspecialchars($teacher_data['username']); ?>
                            </div>
                            <div class="col-md-4">
                                <strong>Email :</strong><br>
                                <?php echo htmlspecialchars($teacher_data['email']); ?>
                            </div>
                            <div class="col-md-3">
                                <strong>Professeur depuis :</strong><br>
                                <?php echo date('d/m/Y', strtotime($teacher_data['created_at'])); ?>
                            </div>
                            <div class="col-md-2">
                                <strong>Statut :</strong><br>
                                <?php if ($teacher_data['premium_status']): ?>
                                    <span class="badge bg-warning text-dark">
                                        <i class="fas fa-crown me-1"></i>Premium
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Standard</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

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

    <!-- Main Content -->
    <div class="row">
        <!-- Currently Assigned Subjects -->
        <div class="col-lg-6 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-success bg-opacity-10">
                    <h5 class="mb-0 text-success">
                        <i class="fas fa-check-circle me-2"></i>
                        Matières Assignées
                        <span class="badge bg-success bg-opacity-25 text-success ms-2">
                            <?php echo count($assigned_subjects); ?>
                        </span>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($assigned_subjects)): ?>
                        <div class="text-center py-4">
                            <div class="text-muted mb-3">
                                <i class="fas fa-book-open fa-3x"></i>
                            </div>
                            <h6 class="text-muted">Aucune matière assignée</h6>
                            <p class="text-muted small">
                                Ce professeur n'a aucune matière assignée pour le moment.
                            </p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($assigned_by_grade as $grade_name => $grade_subjects): ?>
                            <div class="mb-4">
                                <h6 class="text-secondary border-bottom pb-2 mb-3">
                                    <i class="fas fa-graduation-cap me-2"></i>
                                    <?php echo htmlspecialchars($grade_name); ?>
                                </h6>
                                
                                <?php foreach ($grade_subjects as $subject): ?>
                                    <div class="card mb-2 border-success border-opacity-25">
                                        <div class="card-body p-3">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="flex-grow-1">
                                                    <h6 class="mb-1 text-success">
                                                        <i class="fas fa-check me-2"></i>
                                                        <?php echo htmlspecialchars($subject['subject_name']); ?>
                                                        
                                                        <?php if ($subject['premium_required']): ?>
                                                            <span class="badge bg-warning text-dark ms-2">Premium</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-info ms-2">Gratuit</span>
                                                        <?php endif; ?>
                                                    </h6>
                                                    
                                                    <?php if (!empty($subject['description'])): ?>
                                                        <p class="text-muted small mb-2">
                                                            <?php echo htmlspecialchars($subject['description']); ?>
                                                        </p>
                                                    <?php endif; ?>
                                                    
                                                    <small class="text-muted">
                                                        <i class="fas fa-calendar me-1"></i>
                                                        Assignée le <?php echo date('d/m/Y à H:i', strtotime($subject['assigned_at'])); ?>
                                                        <?php if ($subject['assigned_by_name']): ?>
                                                            par <?php echo htmlspecialchars($subject['assigned_by_name']); ?>
                                                        <?php endif; ?>
                                                    </small>
                                                </div>
                                                
                                                <div class="ms-3">
                                                    <form method="POST" action="" class="d-inline">
                                                        <input type="hidden" name="action" value="unassign">
                                                        <input type="hidden" name="subject_id" value="<?php echo $subject['id']; ?>">
                                                        <button type="submit" class="btn btn-outline-danger btn-sm" 
                                                                onclick="return confirm('Êtes-vous sûr de vouloir retirer la matière \'<?php echo htmlspecialchars($subject['subject_name']); ?>\' ?')">
                                                            <i class="fas fa-times me-1"></i>
                                                            Retirer
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Available Subjects to Assign -->
        <div class="col-lg-6 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-warning bg-opacity-10">
                    <h5 class="mb-0 text-warning">
                        <i class="fas fa-plus-circle me-2"></i>
                        Matières Disponibles
                        <span class="badge bg-warning bg-opacity-25 text-warning ms-2">
                            <?php echo count($available_subjects); ?>
                        </span>
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($available_subjects)): ?>
                        <div class="text-center py-4">
                            <div class="text-muted mb-3">
                                <i class="fas fa-check-circle fa-3x"></i>
                            </div>
                            <h6 class="text-muted">Toutes les matières sont assignées</h6>
                            <p class="text-muted small">
                                Ce professeur a toutes les matières disponibles assignées.
                            </p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($available_by_grade as $grade_name => $grade_subjects): ?>
                            <div class="mb-4">
                                <h6 class="text-secondary border-bottom pb-2 mb-3">
                                    <i class="fas fa-graduation-cap me-2"></i>
                                    <?php echo htmlspecialchars($grade_name); ?>
                                </h6>
                                
                                <?php foreach ($grade_subjects as $subject): ?>
                                    <div class="card mb-2 border-warning border-opacity-25">
                                        <div class="card-body p-3">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="flex-grow-1">
                                                    <h6 class="mb-1 text-warning">
                                                        <i class="fas fa-plus me-2"></i>
                                                        <?php echo htmlspecialchars($subject['subject_name']); ?>
                                                        
                                                        <?php if ($subject['premium_required']): ?>
                                                            <span class="badge bg-warning text-dark ms-2">Premium</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-info ms-2">Gratuit</span>
                                                        <?php endif; ?>
                                                    </h6>
                                                    
                                                    <?php if (!empty($subject['description'])): ?>
                                                        <p class="text-muted small mb-0">
                                                            <?php echo htmlspecialchars($subject['description']); ?>
                                                        </p>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <div class="ms-3">
                                                    <form method="POST" action="" class="d-inline">
                                                        <input type="hidden" name="action" value="assign">
                                                        <input type="hidden" name="subject_id" value="<?php echo $subject['id']; ?>">
                                                        <button type="submit" class="btn btn-outline-success btn-sm"
                                                                onclick="return confirm('Êtes-vous sûr de vouloir assigner la matière \'<?php echo htmlspecialchars($subject['subject_name']); ?>\' ?')">
                                                            <i class="fas fa-plus me-1"></i>
                                                            Assigner
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Assignment Statistics -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-info bg-opacity-10">
                    <h5 class="mb-0 text-info">
                        <i class="fas fa-chart-bar me-2"></i>
                        Statistiques d'Assignation
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-3">
                            <div class="h4 text-success"><?php echo count($assigned_subjects); ?></div>
                            <div class="text-muted">Matières Assignées</div>
                        </div>
                        <div class="col-md-3">
                            <div class="h4 text-warning"><?php echo count($available_subjects); ?></div>
                            <div class="text-muted">Matières Disponibles</div>
                        </div>
                        <div class="col-md-3">
                            <div class="h4 text-info"><?php echo count($assigned_subjects) + count($available_subjects); ?></div>
                            <div class="text-muted">Total Matières</div>
                        </div>
                        <div class="col-md-3">
                            <div class="h4 text-primary">
                                <?php 
                                $total = count($assigned_subjects) + count($available_subjects);
                                echo $total > 0 ? round((count($assigned_subjects) / $total) * 100) : 0; 
                                ?>%
                            </div>
                            <div class="text-muted">Pourcentage Assigné</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
.card {
    transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
}

.card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.text-primary {
    color: var(--jc-deep-navy) !important;
}

.bg-primary {
    background-color: var(--jc-deep-navy) !important;
}

.btn-outline-success:hover {
    background-color: #28a745;
    border-color: #28a745;
}

.btn-outline-danger:hover {
    background-color: #dc3545;
    border-color: #dc3545;
}

.border-success {
    border-color: #28a745 !important;
}

.border-warning {
    border-color: #ffc107 !important;
}

@media (max-width: 768px) {
    .d-flex .ms-3 {
        margin-left: 0 !important;
        margin-top: 10px;
    }
    
    .d-flex {
        flex-direction: column;
    }
}
</style>

<script>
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

// Smooth scrolling for better UX
document.querySelectorAll('form').forEach(function(form) {
    form.addEventListener('submit', function() {
        setTimeout(function() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }, 100);
    });
});
</script>

<?php
// Include footer template
require_once '../includes/footer.php';
?>

