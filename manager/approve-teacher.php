<?php
/**
 * Teacher Application Approval Processing
 * Phase 6D: Teacher Application Approval
 * This script handles the approval of teacher applications
 */

// CRITICAL FIX: Include session initialization FIRST (like student_dashboard.php does)
require_once '../session_init.php';

// Include authentication helpers
require_once '../auth.php';

// Require manager authentication
requireManager();

// Include database connection
require_once '../db_connect.php';

// Include notification system
require_once '../notifications.php';

// Initialize variables
$error_message = '';
$success_message = '';
$application_id = 0;
$application_data = null;

// Get application ID from URL
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $application_id = (int)$_GET['id'];
} else {
    header('Location: teacher-requests.php?error=invalid_id');
    exit();
}

// Fetch application data to display confirmation
try {
    $pdo = getDBConnection();
    if ($pdo) {
        // Fetch application details
        $stmt = $pdo->prepare("
            SELECT 
                ta.id as application_id,
                ta.user_id,
                ta.experience,
                ta.motivation,
                ta.status,
                ta.created_at,
                u.username,
                u.email,
                u.role as user_role
            FROM teacher_applications ta
            JOIN users u ON ta.user_id = u.id
            WHERE ta.id = ?
        ");
        $stmt->execute([$application_id]);
        $application_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$application_data) {
            header('Location: teacher-requests.php?error=application_not_found');
            exit();
        }
        
        // Check if application is still pending
        if ($application_data['status'] !== 'pending') {
            header('Location: teacher-requests.php?error=already_processed&id=' . $application_id);
            exit();
        }
        
        // Fetch requested subjects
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
        $subject_stmt->execute([$application_id]);
        $application_data['subjects'] = $subject_stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } else {
        $error_message = "Erreur de connexion à la base de données.";
    }
} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération de la candidature.";
    if (function_exists('isDevelopment') && isDevelopment()) {
        error_log("Error fetching application for approval: " . $e->getMessage());
    }
}

// Process approval if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_approval'])) {
    
    // Additional verification of application ID
    if (!$application_data || $application_data['status'] !== 'pending') {
        $error_message = "Cette candidature ne peut pas être approuvée.";
    } else {
        try {
            $pdo->beginTransaction();
            
            $manager_id = getUserId();
            $user_id = $application_data['user_id'];
            
            // Step 1: Update application status to accepted (matching database ENUM)
            $stmt = $pdo->prepare("
                UPDATE teacher_applications 
                SET status = 'accepted', 
                    reviewed_by = ?, 
                    reviewed_at = NOW() 
                WHERE id = ? AND status = 'pending'
            ");
            $stmt->execute([$manager_id, $application_id]);
            
            if ($stmt->rowCount() === 0) {
                throw new Exception("Impossible de mettre à jour le statut de la candidature.");
            }
            
            // Step 2: Update user role to teacher
            $stmt = $pdo->prepare("
                UPDATE users 
                SET role = 'teacher', 
                    updated_at = NOW() 
                WHERE id = ? AND role = 'student'
            ");
            $stmt->execute([$user_id]);
            
            if ($stmt->rowCount() === 0) {
                throw new Exception("Impossible de mettre à jour le rôle de l'utilisateur.");
            }
            
            // Step 3: Insert approved subjects into teacher_subjects table
            $subject_insert_stmt = $pdo->prepare("
                INSERT INTO teacher_subjects (teacher_id, subject_id, assigned_at, assigned_by) 
                VALUES (?, ?, NOW(), ?)
            ");
            
            $subjects_assigned = 0;
            foreach ($application_data['subjects'] as $subject) {
                try {
                    $subject_insert_stmt->execute([$user_id, $subject['id'], $manager_id]);
                    $subjects_assigned++;
                } catch (PDOException $e) {
                    // Skip if already assigned (unique constraint)
                    if ($e->getCode() != '23000') {
                        throw $e;
                    }
                }
            }
            
            $pdo->commit();
            
            // Notify the approved teacher
            notifyTeacherApproved($user_id, $application_data['username'], $application_data['subjects']);
            
            // Success - redirect with success message
            $success_params = [
                'success' => 'application_approved',
                'username' => urlencode($application_data['username']),
                'subjects_count' => $subjects_assigned
            ];
            
            header('Location: teacher-requests.php?' . http_build_query($success_params));
            exit();
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error_message = "Erreur lors de l'approbation de la candidature : " . $e->getMessage();
            if (function_exists('isDevelopment') && isDevelopment()) {
                error_log("Error approving teacher application: " . $e->getMessage());
            }
        }
    }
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
                        <i class="fas fa-user-check me-3 text-success"></i>
                        Approuver la Candidature
                    </h1>
                    <p class="text-muted mb-0">
                        Confirmez l'approbation de cette candidature professeur
                    </p>
                </div>
                <div>
                    <a href="teacher-requests.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>
                        Retour aux candidatures
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Error Messages -->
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

    <!-- Application Details for Confirmation -->
    <?php if ($application_data): ?>
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-success bg-opacity-10">
                        <h5 class="mb-0 text-success">
                            <i class="fas fa-check-circle me-2"></i>
                            Confirmer l'Approbation
                        </h5>
                    </div>
                    <div class="card-body">
                        <!-- Confirmation Message -->
                        <div class="alert alert-warning mb-4">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Attention :</strong> Cette action va approuver définitivement la candidature et :
                            <ul class="mt-2 mb-0">
                                <li>Changer le rôle de l'utilisateur en "professeur"</li>
                                <li>Assigner les matières demandées au nouveau professeur</li>
                                <li>Permettre à l'utilisateur d'accéder aux fonctionnalités enseignant</li>
                            </ul>
                        </div>

                        <div class="row">
                            <!-- Left Column: Applicant Information -->
                            <div class="col-lg-6">
                                <h6 class="text-primary mb-3">
                                    <i class="fas fa-user me-2"></i>
                                    Informations du Candidat
                                </h6>
                                
                                <div class="bg-light rounded p-3 mb-4">
                                    <div class="row">
                                        <div class="col-sm-6 mb-2">
                                            <strong>Nom d'utilisateur :</strong><br>
                                            <?php echo htmlspecialchars($application_data['username']); ?>
                                        </div>
                                        <div class="col-sm-6 mb-2">
                                            <strong>Email :</strong><br>
                                            <?php echo htmlspecialchars($application_data['email']); ?>
                                        </div>
                                        <div class="col-sm-6 mb-2">
                                            <strong>Rôle actuel :</strong><br>
                                            <span class="badge bg-secondary"><?php echo ucfirst($application_data['user_role']); ?></span>
                                        </div>
                                        <div class="col-sm-6 mb-2">
                                            <strong>Date de candidature :</strong><br>
                                            <?php echo date('d/m/Y à H:i', strtotime($application_data['created_at'])); ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- Experience Preview -->
                                <h6 class="text-primary mb-3">
                                    <i class="fas fa-briefcase me-2"></i>
                                    Expérience (Aperçu)
                                </h6>
                                <div class="bg-light rounded p-3 mb-4">
                                    <p class="mb-0 small">
                                        <?php 
                                        $experience = $application_data['experience'];
                                        echo strlen($experience) > 200 ? 
                                            htmlspecialchars(substr($experience, 0, 200)) . '...' : 
                                            htmlspecialchars($experience); 
                                        ?>
                                    </p>
                                </div>
                            </div>

                            <!-- Right Column: Subjects to Assign -->
                            <div class="col-lg-6">
                                <h6 class="text-primary mb-3">
                                    <i class="fas fa-book me-2"></i>
                                    Matières à Assigner
                                </h6>
                                
                                <?php if (!empty($application_data['subjects'])): ?>
                                    <?php
                                    // Group subjects by grade
                                    $subjects_by_grade = [];
                                    foreach ($application_data['subjects'] as $subject) {
                                        $subjects_by_grade[$subject['grade_name']][] = $subject;
                                    }
                                    ?>
                                    
                                    <div class="bg-light rounded p-3">
                                        <?php foreach ($subjects_by_grade as $grade_name => $grade_subjects): ?>
                                            <div class="mb-3">
                                                <div class="fw-semibold text-secondary mb-2">
                                                    <i class="fas fa-graduation-cap me-1"></i>
                                                    <?php echo htmlspecialchars($grade_name); ?>
                                                </div>
                                                <div class="d-flex flex-wrap gap-2">
                                                    <?php foreach ($grade_subjects as $subject): ?>
                                                        <span class="badge bg-success bg-opacity-15 text-dark px-3 py-2">
                                                            <i class="fas fa-check me-1"></i>
                                                            <?php echo htmlspecialchars($subject['subject_name']); ?>
                                                        </span>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                        
                                        <div class="mt-3 text-center">
                                            <small class="text-muted">
                                                <i class="fas fa-info-circle me-1"></i>
                                                Total : <?php echo count($application_data['subjects']); ?> matière(s) seront assignées
                                            </small>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-triangle me-1"></i>
                                        Aucune matière spécifiée dans cette candidature.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Confirmation Form -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="border-top pt-4">
                                    <form method="POST" action="" id="approvalForm">
                                        <div class="d-flex justify-content-center gap-3">
                                            <a href="teacher-requests.php" class="btn btn-outline-secondary btn-lg px-4">
                                                <i class="fas fa-times me-2"></i>
                                                Annuler
                                            </a>
                                            <button type="submit" name="confirm_approval" class="btn btn-success btn-lg px-4" onclick="return confirmApproval()">
                                                <i class="fas fa-check me-2"></i>
                                                Confirmer l'Approbation
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <div class="text-muted mb-3">
                            <i class="fas fa-exclamation-triangle fa-4x"></i>
                        </div>
                        <h5 class="text-muted">Candidature non trouvée</h5>
                        <p class="text-muted">
                            La candidature demandée n'existe pas ou a déjà été traitée.
                        </p>
                        <a href="teacher-requests.php" class="btn btn-primary">
                            <i class="fas fa-arrow-left me-2"></i>
                            Retour aux candidatures
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<style>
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

.btn-outline-secondary {
    color: #6c757d;
    border-color: #6c757d;
}

.btn-outline-secondary:hover {
    color: #fff;
    background-color: #6c757d;
    border-color: #6c757d;
}

.badge {
    font-size: 0.85em;
}

.alert {
    border-radius: 8px;
}

@media (max-width: 768px) {
    .d-flex.gap-3 {
        flex-direction: column;
    }
    
    .btn-lg {
        width: 100%;
        margin-bottom: 10px;
    }
}
</style>

<script>
function confirmApproval() {
    return confirm(
        'Êtes-vous sûr de vouloir approuver cette candidature ?\n\n' +
        'Cette action va :\n' +
        '• Changer le rôle de l\'utilisateur en "professeur"\n' +
        '• Assigner les matières sélectionnées\n' +
        '• Permettre l\'accès aux fonctionnalités enseignant\n\n' +
        'Cette action ne peut pas être annulée facilement.'
    );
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
