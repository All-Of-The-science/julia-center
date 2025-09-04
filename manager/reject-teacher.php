<?php
/**
 * Teacher Application Rejection Processing
 * Phase 6D: Teacher Application Approval (Rejection part)
 * This script handles the rejection of teacher applications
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
        
        // Fetch requested subjects for display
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
        error_log("Error fetching application for rejection: " . $e->getMessage());
    }
}

// Process rejection if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_rejection'])) {
    
    $rejection_reason = trim($_POST['rejection_reason'] ?? '');
    
    // Validate rejection reason
    if (empty($rejection_reason)) {
        $error_message = "Veuillez fournir une raison pour le rejet de cette candidature.";
    } elseif (!$application_data || $application_data['status'] !== 'pending') {
        $error_message = "Cette candidature ne peut pas être rejetée.";
    } else {
        try {
            $pdo->beginTransaction();
            
            $manager_id = getUserId();
            
            // Update application status to refused (matching database ENUM)
            $stmt = $pdo->prepare("
                UPDATE teacher_applications 
                SET status = 'refused', 
                    reviewed_by = ?, 
                    reviewed_at = NOW() 
                WHERE id = ? AND status = 'pending'
            ");
            $stmt->execute([$manager_id, $application_id]);
            
            if ($stmt->rowCount() === 0) {
                throw new Exception("Impossible de mettre à jour le statut de la candidature.");
            }
            
            $pdo->commit();
            
            // Notify the rejected teacher
            notifyTeacherRejected($application_data['user_id'], $application_data['username'], $rejection_reason);
            
            // Success - redirect with success message
            $success_params = [
                'success' => 'application_rejected',
                'username' => urlencode($application_data['username'])
            ];
            
            header('Location: teacher-requests.php?' . http_build_query($success_params));
            exit();
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error_message = "Erreur lors du rejet de la candidature : " . $e->getMessage();
            if (function_exists('isDevelopment') && isDevelopment()) {
                error_log("Error rejecting teacher application: " . $e->getMessage());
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
                        <i class="fas fa-user-times me-3 text-danger"></i>
                        Rejeter la Candidature
                    </h1>
                    <p class="text-muted mb-0">
                        Confirmez le rejet de cette candidature professeur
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
                    <div class="card-header bg-danger bg-opacity-10">
                        <h5 class="mb-0 text-danger">
                            <i class="fas fa-times-circle me-2"></i>
                            Confirmer le Rejet
                        </h5>
                    </div>
                    <div class="card-body">
                        <!-- Warning Message -->
                        <div class="alert alert-warning mb-4">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Attention :</strong> Cette action va rejeter définitivement la candidature. 
                            L'utilisateur restera un étudiant et ne pourra pas accéder aux fonctionnalités enseignant.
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

                            <!-- Right Column: Requested Subjects -->
                            <div class="col-lg-6">
                                <h6 class="text-primary mb-3">
                                    <i class="fas fa-book me-2"></i>
                                    Matières Demandées
                                </h6>
                                
                                <?php if (!empty($application_data['subjects'])): ?>
                                    <?php
                                    // Group subjects by grade
                                    $subjects_by_grade = [];
                                    foreach ($application_data['subjects'] as $subject) {
                                        $subjects_by_grade[$subject['grade_name']][] = $subject;
                                    }
                                    ?>
                                    
                                    <div class="bg-light rounded p-3 mb-4">
                                        <?php foreach ($subjects_by_grade as $grade_name => $grade_subjects): ?>
                                            <div class="mb-3">
                                                <div class="fw-semibold text-secondary mb-2">
                                                    <i class="fas fa-graduation-cap me-1"></i>
                                                    <?php echo htmlspecialchars($grade_name); ?>
                                                </div>
                                                <div class="d-flex flex-wrap gap-2">
                                                    <?php foreach ($grade_subjects as $subject): ?>
                                                        <span class="badge bg-danger bg-opacity-15 text-dark px-3 py-2">
                                                            <i class="fas fa-times me-1"></i>
                                                            <?php echo htmlspecialchars($subject['subject_name']); ?>
                                                        </span>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                        
                                        <div class="mt-3 text-center">
                                            <small class="text-muted">
                                                <i class="fas fa-info-circle me-1"></i>
                                                Ces matières ne seront pas assignées
                                            </small>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-triangle me-1"></i>
                                        Aucune matière spécifiée dans cette candidature.
                                    </div>
                                <?php endif; ?>

                                <!-- Rejection Reason Form -->
                                <form method="POST" action="" id="rejectionForm">
                                    <div class="mb-3">
                                        <label for="rejection_reason" class="form-label">
                                            <i class="fas fa-comment me-2"></i>
                                            <strong>Raison du rejet *</strong>
                                        </label>
                                        <textarea 
                                            class="form-control" 
                                            id="rejection_reason" 
                                            name="rejection_reason" 
                                            rows="4" 
                                            placeholder="Expliquez brièvement pourquoi cette candidature est rejetée..."
                                            required
                                        ><?php echo isset($_POST['rejection_reason']) ? htmlspecialchars($_POST['rejection_reason']) : ''; ?></textarea>
                                        <div class="form-text">
                                            Cette information peut aider le candidat à améliorer une future candidature.
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Confirmation Buttons -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="border-top pt-4">
                                    <div class="d-flex justify-content-center gap-3">
                                        <a href="teacher-requests.php" class="btn btn-outline-secondary btn-lg px-4">
                                            <i class="fas fa-times me-2"></i>
                                            Annuler
                                        </a>
                                        <button type="submit" form="rejectionForm" name="confirm_rejection" class="btn btn-danger btn-lg px-4" onclick="return confirmRejection()">
                                            <i class="fas fa-user-times me-2"></i>
                                            Confirmer le Rejet
                                        </button>
                                    </div>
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

.badge {
    font-size: 0.85em;
}

.alert {
    border-radius: 8px;
}

.form-control {
    border-radius: 6px;
}

.form-control:focus {
    border-color: var(--jc-deep-navy);
    box-shadow: 0 0 0 0.2rem rgba(30, 60, 114, 0.25);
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
function confirmRejection() {
    const reason = document.getElementById('rejection_reason').value.trim();
    
    if (reason.length < 10) {
        alert('Veuillez fournir une raison plus détaillée pour le rejet (minimum 10 caractères).');
        return false;
    }
    
    return confirm(
        'Êtes-vous sûr de vouloir rejeter cette candidature ?\n\n' +
        'Cette action va :\n' +
        '• Marquer la candidature comme rejetée\n' +
        '• L\'utilisateur restera un étudiant\n' +
        '• L\'utilisateur ne pourra pas accéder aux fonctionnalités enseignant\n\n' +
        'Raison du rejet : ' + reason.substring(0, 100) + (reason.length > 100 ? '...' : '') + '\n\n' +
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

// Character counter for rejection reason
document.getElementById('rejection_reason').addEventListener('input', function() {
    const length = this.value.length;
    const button = document.querySelector('button[name="confirm_rejection"]');
    
    if (length < 10) {
        button.disabled = true;
        button.innerHTML = '<i class="fas fa-user-times me-2"></i>Raison requise (' + length + '/10)';
    } else {
        button.disabled = false;
        button.innerHTML = '<i class="fas fa-user-times me-2"></i>Confirmer le Rejet';
    }
});
</script>

<?php
// Include footer template
require_once '../includes/footer.php';
?>
