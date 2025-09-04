<?php
/**
 * Teacher Profile Management
 * Phase 6G: Teacher Profile Management
 * This page handles editing teacher profiles and account management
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
$error_message = '';
$success_message = '';

// Get teacher ID from URL
$teacher_id = 0;
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $teacher_id = (int)$_GET['id'];
} else {
    header('Location: teachers.php?error=invalid_teacher_id');
    exit();
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $manager_id = getUserId();
    
    try {
        $pdo = getDBConnection();
        if (!$pdo) {
            throw new Exception("Erreur de connexion à la base de données.");
        }
        
        if ($action === 'update_profile') {
            // Update teacher profile
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $language_preference = $_POST['language_preference'] ?? 'fr';
            $role = $_POST['role'] ?? 'teacher';
            
            // Validation
            if (empty($username) || strlen($username) < 3) {
                throw new Exception("Le nom d'utilisateur doit contenir au moins 3 caractères.");
            }
            
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("L'adresse email n'est pas valide.");
            }
            
            if (!in_array($language_preference, ['ar', 'fr', 'en'])) {
                $language_preference = 'fr';
            }
            
            if (!in_array($role, ['student', 'teacher', 'manager'])) {
                throw new Exception("Rôle invalide.");
            }
            
            // Check for username/email conflicts with other users
            $stmt = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
            $stmt->execute([$username, $email, $teacher_id]);
            if ($stmt->rowCount() > 0) {
                throw new Exception("Ce nom d'utilisateur ou cette adresse email est déjà utilisé par un autre utilisateur.");
            }
            
            // Update user profile
            $stmt = $pdo->prepare("
                UPDATE users 
                SET username = ?, 
                    email = ?, 
                    role = ?, 
                    language_preference = ?, 
                    updated_at = NOW() 
                WHERE id = ?
            ");
            
            if ($stmt->execute([$username, $email, $role, $language_preference, $teacher_id])) {
                $success_message = "Le profil a été mis à jour avec succès.";
                
                // If role changed from teacher, remove subject assignments
                if ($role !== 'teacher') {
                    $stmt = $pdo->prepare("DELETE FROM teacher_subjects WHERE teacher_id = ?");
                    $stmt->execute([$teacher_id]);
                    $success_message .= " Les affectations de matières ont été supprimées car le rôle a changé.";
                }
                
            } else {
                throw new Exception("Erreur lors de la mise à jour du profil.");
            }
            
        } elseif ($action === 'deactivate_account') {
            // Deactivate account by changing role to 'student' and removing assignments
            $stmt = $pdo->prepare("
                UPDATE users 
                SET role = 'student', 
                    updated_at = NOW() 
                WHERE id = ? AND role = 'teacher'
            ");
            
            if ($stmt->execute([$teacher_id]) && $stmt->rowCount() > 0) {
                // Remove all subject assignments
                $stmt = $pdo->prepare("DELETE FROM teacher_subjects WHERE teacher_id = ?");
                $stmt->execute([$teacher_id]);
                
                $success_message = "Le compte professeur a été désactivé avec succès. L'utilisateur est maintenant un étudiant.";
            } else {
                throw new Exception("Erreur lors de la désactivation du compte.");
            }
            
        } elseif ($action === 'delete_account') {
            $confirm_text = $_POST['confirm_text'] ?? '';
            
            if ($confirm_text !== 'SUPPRIMER') {
                throw new Exception("Texte de confirmation incorrect. La suppression a été annulée.");
            }
            
            // Begin transaction for complete deletion
            $pdo->beginTransaction();
            
            try {
                // Delete subject assignments first
                $stmt = $pdo->prepare("DELETE FROM teacher_subjects WHERE teacher_id = ?");
                $stmt->execute([$teacher_id]);
                
                // Delete teacher applications if any
                $stmt = $pdo->prepare("DELETE FROM teacher_applications WHERE user_id = ?");
                $stmt->execute([$teacher_id]);
                
                // Delete exercise submissions, messages, etc. (if tables exist)
                $cleanup_tables = [
                    'exercise_submissions' => 'user_id',
                    'exercise_messages' => 'sender_id',
                    'quiz_attempts' => 'user_id',
                    'payment_requests' => 'user_id',
                    'notifications' => 'user_id'
                ];
                
                foreach ($cleanup_tables as $table => $column) {
                    try {
                        $stmt = $pdo->prepare("DELETE FROM $table WHERE $column = ?");
                        $stmt->execute([$teacher_id]);
                    } catch (PDOException $e) {
                        // Table might not exist yet, continue
                    }
                }
                
                // Finally delete the user account
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                if ($stmt->execute([$teacher_id]) && $stmt->rowCount() > 0) {
                    $pdo->commit();
                    
                    // Redirect to teachers page with success message
                    header('Location: teachers.php?success=teacher_deleted');
                    exit();
                } else {
                    throw new Exception("Erreur lors de la suppression du compte utilisateur.");
                }
                
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
            
        } else {
            throw new Exception("Action invalide.");
        }
        
    } catch (PDOException $e) {
        $error_message = "Erreur de base de données: " . $e->getMessage();
        if (function_exists('isDevelopment') && isDevelopment()) {
            error_log("Error in teacher profile management: " . $e->getMessage());
        }
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Fetch teacher information
try {
    $pdo = getDBConnection();
    if ($pdo) {
        // Get teacher details with subject count
        $stmt = $pdo->prepare("
            SELECT 
                u.id, 
                u.username, 
                u.email, 
                u.role, 
                u.language_preference, 
                u.created_at, 
                u.updated_at,
                COUNT(ts.subject_id) as subjects_count
            FROM users u
            LEFT JOIN teacher_subjects ts ON u.id = ts.teacher_id
            WHERE u.id = ?
            GROUP BY u.id
        ");
        $stmt->execute([$teacher_id]);
        $teacher_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$teacher_data) {
            header('Location: teachers.php?error=teacher_not_found');
            exit();
        }
        
    } else {
        $error_message = "Erreur de connexion à la base de données.";
    }
} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération des données.";
    if (function_exists('isDevelopment') && isDevelopment()) {
        error_log("Error fetching teacher data: " . $e->getMessage());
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
                        <i class="fas fa-user-edit me-3 text-primary"></i>
                        Modifier le Profil Professeur
                    </h1>
                    <p class="text-muted mb-0">
                        Modifiez les informations et gérez le compte de 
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

    <?php if ($teacher_data): ?>
    <!-- Profile Editing Form -->
    <div class="row">
        <!-- Profile Information -->
        <div class="col-lg-8 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-primary bg-opacity-10">
                    <h5 class="mb-0 text-primary">
                        <i class="fas fa-user-edit me-2"></i>
                        Informations du Profil
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="" id="profileForm">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="row">
                            <!-- Username -->
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label">
                                    <i class="fas fa-user me-1"></i>
                                    Nom d'utilisateur *
                                </label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo htmlspecialchars($teacher_data['username']); ?>" 
                                       required minlength="3" maxlength="50">
                                <div class="form-text">Nom d'utilisateur unique (3-50 caractères)</div>
                            </div>
                            
                            <!-- Email -->
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">
                                    <i class="fas fa-envelope me-1"></i>
                                    Adresse email *
                                </label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($teacher_data['email']); ?>" 
                                       required>
                                <div class="form-text">Adresse email pour la connexion</div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <!-- Role -->
                            <div class="col-md-6 mb-3">
                                <label for="role" class="form-label">
                                    <i class="fas fa-user-tag me-1"></i>
                                    Rôle *
                                </label>
                                <select class="form-select" id="role" name="role" required>
                                    <option value="student" <?php echo $teacher_data['role'] === 'student' ? 'selected' : ''; ?>>Étudiant</option>
                                    <option value="teacher" <?php echo $teacher_data['role'] === 'teacher' ? 'selected' : ''; ?>>Professeur</option>
                                    <option value="manager" <?php echo $teacher_data['role'] === 'manager' ? 'selected' : ''; ?>>Manager</option>
                                </select>
                                <div class="form-text">
                                    ⚠️ Changer le rôle de "Professeur" supprimera toutes les affectations de matières
                                </div>
                            </div>
                            
                            <!-- Language -->
                            <div class="col-md-6 mb-3">
                                <label for="language_preference" class="form-label">
                                    <i class="fas fa-language me-1"></i>
                                    Langue préférée
                                </label>
                                <select class="form-select" id="language_preference" name="language_preference">
                                    <option value="fr" <?php echo $teacher_data['language_preference'] === 'fr' ? 'selected' : ''; ?>>Français</option>
                                    <option value="ar" <?php echo $teacher_data['language_preference'] === 'ar' ? 'selected' : ''; ?>>العربية</option>
                                    <option value="en" <?php echo $teacher_data['language_preference'] === 'en' ? 'selected' : ''; ?>>English</option>
                                </select>
                            </div>
                        </div>
                        
                        <!-- Submit Button -->
                        <div class="row">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-save me-2"></i>
                                    Mettre à jour le Profil
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Account Management -->
        <div class="col-lg-4">
            <!-- Account Info -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-info bg-opacity-10">
                    <h5 class="mb-0 text-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Informations du Compte
                    </h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <strong>ID Utilisateur:</strong><br>
                        #<?php echo $teacher_data['id']; ?>
                    </div>
                    <div class="mb-3">
                        <strong>Rôle Actuel:</strong><br>
                        <span class="badge bg-<?php echo $teacher_data['role'] === 'teacher' ? 'success' : ($teacher_data['role'] === 'manager' ? 'primary' : 'secondary'); ?>">
                            <?php echo ucfirst($teacher_data['role']); ?>
                        </span>
                    </div>
                    <div class="mb-3">
                        <strong>Matières Assignées:</strong><br>
                        <span class="badge bg-primary"><?php echo $teacher_data['subjects_count']; ?> matière(s)</span>
                    </div>
                    <div class="mb-3">
                        <strong>Compte Créé:</strong><br>
                        <?php echo date('d/m/Y à H:i', strtotime($teacher_data['created_at'])); ?>
                    </div>
                    <div class="mb-3">
                        <strong>Dernière Modification:</strong><br>
                        <?php echo date('d/m/Y à H:i', strtotime($teacher_data['updated_at'])); ?>
                    </div>
                </div>
            </div>

            <!-- Account Actions -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-warning bg-opacity-10">
                    <h5 class="mb-0 text-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Actions sur le Compte
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Deactivate Account -->
                    <?php if ($teacher_data['role'] === 'teacher'): ?>
                    <div class="mb-3">
                        <form method="POST" action="" class="d-inline">
                            <input type="hidden" name="action" value="deactivate_account">
                            <button type="submit" class="btn btn-warning w-100" 
                                    onclick="return confirm('Êtes-vous sûr de vouloir désactiver ce compte professeur ?\n\nCela va :\n• Changer le rôle en étudiant\n• Supprimer toutes les affectations de matières')">
                                <i class="fas fa-user-times me-2"></i>
                                Désactiver le Compte Professeur
                            </button>
                        </form>
                        <div class="form-text mt-2">
                            Transforme le professeur en étudiant et supprime ses affectations
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Delete Account -->
                    <div class="border-top pt-3">
                        <h6 class="text-danger mb-3">
                            <i class="fas fa-skull-crossbones me-2"></i>
                            Zone Dangereuse
                        </h6>
                        
                        <button type="button" class="btn btn-outline-danger w-100" onclick="showDeleteConfirmation()">
                            <i class="fas fa-trash-alt me-2"></i>
                            Supprimer Définitivement
                        </button>
                        <div class="form-text mt-2">
                            ⚠️ Cette action est irréversible et supprimera toutes les données
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteModalLabel">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Confirmation de Suppression
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger">
                        <h6><i class="fas fa-skull-crossbones me-2"></i>ATTENTION - SUPPRESSION DÉFINITIVE</h6>
                        <p class="mb-2">Vous êtes sur le point de supprimer définitivement le compte de <strong><?php echo htmlspecialchars($teacher_data['username']); ?></strong>.</p>
                        <p class="mb-0">Cette action va :</p>
                        <ul class="mb-0">
                            <li>Supprimer complètement le compte utilisateur</li>
                            <li>Supprimer toutes les affectations de matières</li>
                            <li>Supprimer tous les contenus créés</li>
                            <li>Supprimer l'historique et les données associées</li>
                        </ul>
                    </div>
                    
                    <form method="POST" action="" id="deleteForm">
                        <input type="hidden" name="action" value="delete_account">
                        <div class="mb-3">
                            <label for="confirm_text" class="form-label">
                                <strong>Pour confirmer, tapez exactement "SUPPRIMER" :</strong>
                            </label>
                            <input type="text" class="form-control" id="confirm_text" name="confirm_text" 
                                   placeholder="Tapez SUPPRIMER" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>
                        Annuler
                    </button>
                    <button type="button" class="btn btn-danger" onclick="confirmDelete()">
                        <i class="fas fa-trash-alt me-2"></i>
                        Supprimer Définitivement
                    </button>
                </div>
            </div>
        </div>
    </div>

    <?php else: ?>
    <!-- Teacher Not Found -->
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <div class="text-muted mb-3">
                        <i class="fas fa-user-slash fa-4x"></i>
                    </div>
                    <h5 class="text-muted">Professeur non trouvé</h5>
                    <p class="text-muted">
                        Le professeur demandé n'existe pas ou n'est plus disponible.
                    </p>
                    <a href="teachers.php" class="btn btn-primary">
                        <i class="fas fa-arrow-left me-2"></i>
                        Retour aux Professeurs
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</main>

<style>
.card {
    transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
}

.text-primary {
    color: var(--jc-deep-navy) !important;
}

.bg-primary {
    background-color: var(--jc-deep-navy) !important;
}

.btn-primary {
    background-color: var(--jc-deep-navy);
    border-color: var(--jc-deep-navy);
}

.form-control:focus,
.form-select:focus {
    border-color: var(--jc-deep-navy);
    box-shadow: 0 0 0 0.2rem rgba(30, 60, 114, 0.25);
}

.form-check-input:checked {
    background-color: var(--jc-deep-navy);
    border-color: var(--jc-deep-navy);
}

.modal-content {
    border: none;
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
}

@media (max-width: 768px) {
    .container-fluid {
        padding-left: 15px;
        padding-right: 15px;
    }
}
</style>

<script>
function showDeleteConfirmation() {
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
    deleteModal.show();
}

function confirmDelete() {
    const confirmText = document.getElementById('confirm_text').value;
    
    if (confirmText !== 'SUPPRIMER') {
        alert('Veuillez taper exactement "SUPPRIMER" pour confirmer la suppression.');
        return;
    }
    
    if (confirm('DERNIÈRE CONFIRMATION\n\nÊtes-vous absolument sûr de vouloir supprimer définitivement ce compte ?\n\nCette action ne peut pas être annulée.')) {
        document.getElementById('deleteForm').submit();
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
    
    // Real-time form validation
    const form = document.getElementById('profileForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            const username = document.getElementById('username').value.trim();
            const email = document.getElementById('email').value.trim();
            
            if (username.length < 3) {
                e.preventDefault();
                alert('Le nom d\'utilisateur doit contenir au moins 3 caractères.');
                return;
            }
            
            if (!email || !email.includes('@')) {
                e.preventDefault();
                alert('Veuillez entrer une adresse email valide.');
                return;
            }
        });
    }
});
</script>

<?php
// Include footer template
require_once '../includes/footer.php';
?>
