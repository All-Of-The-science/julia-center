<?php
/**
 * User Management Interface
 * Phase 5C: User Management Interface
 * This page allows managers to view and manage all users in the system
 */

// CRITICAL FIX: Include session initialization FIRST (like student_dashboard.php does)
require_once '../session_init.php';

// Include authentication helpers
require_once '../auth.php';

// Require manager authentication
requireManager();

// Include database connection
require_once '../db_connect.php';

// Get manager information for display
$manager_name = getUsername();
$manager_id = getUserId();

// Initialize variables
$users = [];
$error_message = '';
$success_message = '';
$search_query = '';
$role_filter = '';
$grade_filter = '';
$premium_filter = '';

// Handle search and filters
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $search_query = trim($_GET['search'] ?? '');
    $role_filter = $_GET['role'] ?? '';
    $grade_filter = $_GET['grade'] ?? '';
    $premium_filter = $_GET['premium'] ?? '';
}

try {
    // Get database connection
    $pdo = getDBConnection();
    
    if ($pdo) {
        // Build the query with filters
        $query = "SELECT u.id, u.username, u.email, u.role, u.grade_id, u.premium_status, 
                         u.premium_expires_at, u.language_preference, u.created_at, u.updated_at,
                         g.name as grade_name
                  FROM users u 
                  LEFT JOIN grades g ON u.grade_id = g.id 
                  WHERE 1=1";
        
        $params = [];
        
        // Add search filter
        if (!empty($search_query)) {
            $query .= " AND (u.username LIKE ? OR u.email LIKE ?)";
            $search_param = '%' . $search_query . '%';
            $params[] = $search_param;
            $params[] = $search_param;
        }
        
        // Add role filter
        if (!empty($role_filter)) {
            $query .= " AND u.role = ?";
            $params[] = $role_filter;
        }
        
        // Add grade filter
        if (!empty($grade_filter)) {
            $query .= " AND u.grade_id = ?";
            $params[] = $grade_filter;
        }
        
        // Add premium filter
        if (!empty($premium_filter)) {
            if ($premium_filter === 'premium') {
                $query .= " AND u.premium_status = 'active' AND (u.premium_expires_at IS NULL OR u.premium_expires_at > NOW())";
            } elseif ($premium_filter === 'expired') {
                $query .= " AND u.premium_status = 'active' AND u.premium_expires_at IS NOT NULL AND u.premium_expires_at <= NOW()";
            } elseif ($premium_filter === 'free') {
                $query .= " AND u.premium_status = 'inactive'";
            }
        }
        
        $query .= " ORDER BY u.created_at DESC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get grades for filter dropdown
        $grades_stmt = $pdo->prepare("SELECT id, name FROM grades ORDER BY order_num");
        $grades_stmt->execute();
        $grades = $grades_stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } else {
        $error_message = "Impossible de se connecter à la base de données.";
    }
} catch (PDOException $e) {
    if (isDevelopment()) {
        $error_message = "Erreur de base de données: " . $e->getMessage();
    } else {
        $error_message = "Une erreur s'est produite lors du chargement des utilisateurs.";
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
                        <i class="fas fa-users me-3"></i>
                        Gestion des Utilisateurs
                    </h1>
                    <p class="text-muted mb-0">
                        Gérez tous les utilisateurs de la plateforme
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

    <!-- Alert Messages -->
    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?php echo htmlspecialchars($error_message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($success_message)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?php echo htmlspecialchars($success_message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Search and Filters -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="fas fa-search me-2"></i>
                Recherche et Filtres
            </h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label for="search" class="form-label">Rechercher</label>
                    <input type="text" class="form-control" id="search" name="search" 
                           placeholder="Nom d'utilisateur ou email..." 
                           value="<?php echo htmlspecialchars($search_query); ?>">
                </div>
                <div class="col-md-2">
                    <label for="role" class="form-label">Rôle</label>
                    <select class="form-select" id="role" name="role">
                        <option value="">Tous les rôles</option>
                        <option value="student" <?php echo $role_filter === 'student' ? 'selected' : ''; ?>>Étudiant</option>
                        <option value="teacher" <?php echo $role_filter === 'teacher' ? 'selected' : ''; ?>>Professeur</option>
                        <option value="manager" <?php echo $role_filter === 'manager' ? 'selected' : ''; ?>>Manager</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="grade" class="form-label">Classe</label>
                    <select class="form-select" id="grade" name="grade">
                        <option value="">Toutes les classes</option>
                        <?php foreach ($grades as $grade): ?>
                            <option value="<?php echo $grade['id']; ?>" 
                                    <?php echo $grade_filter == $grade['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($grade['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="premium" class="form-label">Statut Premium</label>
                    <select class="form-select" id="premium" name="premium">
                        <option value="">Tous les statuts</option>
                        <option value="premium" <?php echo $premium_filter === 'premium' ? 'selected' : ''; ?>>Premium Actif</option>
                        <option value="expired" <?php echo $premium_filter === 'expired' ? 'selected' : ''; ?>>Premium Expiré</option>
                        <option value="free" <?php echo $premium_filter === 'free' ? 'selected' : ''; ?>>Gratuit</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">&nbsp;</label>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search me-2"></i>
                            Filtrer
                        </button>
                    </div>
                </div>
            </form>
            
            <?php if (!empty($search_query) || !empty($role_filter) || !empty($grade_filter) || !empty($premium_filter)): ?>
                <div class="mt-3">
                    <a href="users.php" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-times me-2"></i>
                        Effacer les filtres
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Users Statistics -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card border-0 shadow-sm text-center">
                <div class="card-body">
                    <div class="text-primary mb-2">
                        <i class="fas fa-users fa-2x"></i>
                    </div>
                    <h4 class="text-primary mb-0"><?php echo count($users); ?></h4>
                    <small class="text-muted">Utilisateurs affichés</small>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card border-0 shadow-sm text-center">
                <div class="card-body">
                    <div class="text-success mb-2">
                        <i class="fas fa-user-graduate fa-2x"></i>
                    </div>
                    <h4 class="text-success mb-0">
                        <?php echo count(array_filter($users, fn($u) => $u['role'] === 'student')); ?>
                    </h4>
                    <small class="text-muted">Étudiants</small>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card border-0 shadow-sm text-center">
                <div class="card-body">
                    <div class="text-warning mb-2">
                        <i class="fas fa-chalkboard-teacher fa-2x"></i>
                    </div>
                    <h4 class="text-warning mb-0">
                        <?php echo count(array_filter($users, fn($u) => $u['role'] === 'teacher')); ?>
                    </h4>
                    <small class="text-muted">Professeurs</small>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card border-0 shadow-sm text-center">
                <div class="card-body">
                    <div class="text-info mb-2">
                        <i class="fas fa-crown fa-2x"></i>
                    </div>
                    <h4 class="text-info mb-0">
                        <?php 
                        $premium_count = 0;
                        foreach ($users as $user) {
                            if ($user['premium_status'] === 'active' && 
                                (empty($user['premium_expires_at']) || strtotime($user['premium_expires_at']) > time())) {
                                $premium_count++;
                            }
                        }
                        echo $premium_count; 
                        ?>
                    </h4>
                    <small class="text-muted">Premium Actifs</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Users Table -->
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="fas fa-list me-2"></i>
                Liste des Utilisateurs
            </h5>
            <div class="text-muted">
                <?php echo count($users); ?> utilisateur(s) trouvé(s)
            </div>
        </div>
        <div class="card-body p-0">
            <?php if (empty($users)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">Aucun utilisateur trouvé</h5>
                    <p class="text-muted">
                        <?php if (!empty($search_query) || !empty($role_filter) || !empty($grade_filter) || !empty($premium_filter)): ?>
                            Essayez de modifier vos critères de recherche.
                        <?php else: ?>
                            Il n'y a pas encore d'utilisateurs dans le système.
                        <?php endif; ?>
                    </p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">
                                    <i class="fas fa-user me-2"></i>
                                    Utilisateur
                                </th>
                                <th scope="col">
                                    <i class="fas fa-envelope me-2"></i>
                                    Email
                                </th>
                                <th scope="col">
                                    <i class="fas fa-user-tag me-2"></i>
                                    Rôle
                                </th>
                                <th scope="col">
                                    <i class="fas fa-graduation-cap me-2"></i>
                                    Classe
                                </th>
                                <th scope="col">
                                    <i class="fas fa-crown me-2"></i>
                                    Premium
                                </th>
                                <th scope="col">
                                    <i class="fas fa-calendar me-2"></i>
                                    Inscription
                                </th>
                                <th scope="col">
                                    <i class="fas fa-language me-2"></i>
                                    Langue
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <!-- Username Column -->
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-circle me-3">
                                                <?php echo strtoupper(substr($user['username'], 0, 2)); ?>
                                            </div>
                                            <div>
                                                <div class="fw-bold">
                                                    <?php echo htmlspecialchars($user['username']); ?>
                                                </div>
                                                <small class="text-muted">ID: <?php echo $user['id']; ?></small>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Email Column -->
                                    <td>
                                        <div class="text-truncate" style="max-width: 200px;" title="<?php echo htmlspecialchars($user['email']); ?>">
                                            <?php echo htmlspecialchars($user['email']); ?>
                                        </div>
                                    </td>

                                    <!-- Role Column -->
                                    <td>
                                        <?php
                                        $role_badges = [
                                            'student' => '<span class="badge bg-primary"><i class="fas fa-user-graduate me-1"></i>Étudiant</span>',
                                            'teacher' => '<span class="badge bg-warning text-dark"><i class="fas fa-chalkboard-teacher me-1"></i>Professeur</span>',
                                            'manager' => '<span class="badge bg-danger"><i class="fas fa-user-shield me-1"></i>Manager</span>'
                                        ];
                                        echo $role_badges[$user['role']] ?? '<span class="badge bg-secondary">Inconnu</span>';
                                        ?>
                                    </td>

                                    <!-- Grade Column -->
                                    <td>
                                        <?php if ($user['role'] === 'student' && !empty($user['grade_name'])): ?>
                                            <span class="badge bg-info">
                                                <i class="fas fa-graduation-cap me-1"></i>
                                                <?php echo htmlspecialchars($user['grade_name']); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Premium Status Column -->
                                    <td>
                                        <?php if ($user['role'] === 'student'): ?>
                                            <div id="premium-status-<?php echo $user['id']; ?>" class="premium-status-container">
                                                <?php 
                                                $is_expired = false;
                                                if ($user['premium_status'] === 'active') {
                                                    $is_expired = !empty($user['premium_expires_at']) && strtotime($user['premium_expires_at']) <= time();
                                                    if ($is_expired) {
                                                        echo '<span class="badge bg-danger"><i class="fas fa-times me-1"></i>Expiré</span>';
                                                        if (!empty($user['premium_expires_at'])) {
                                                            echo '<br><small class="text-muted">Expiré le ' . date('d/m/Y', strtotime($user['premium_expires_at'])) . '</small>';
                                                        }
                                                    } else {
                                                        echo '<span class="badge bg-success"><i class="fas fa-crown me-1"></i>Premium</span>';
                                                        if (!empty($user['premium_expires_at'])) {
                                                            echo '<br><small class="text-muted">Expire le ' . date('d/m/Y', strtotime($user['premium_expires_at'])) . '</small>';
                                                        } else {
                                                            echo '<br><small class="text-muted">Permanent</small>';
                                                        }
                                                    }
                                                } else {
                                                    echo '<span class="badge bg-light text-dark"><i class="fas fa-user me-1"></i>Gratuit</span>';
                                                }
                                                ?>
                                            </div>
                                            
                                            <!-- Premium Toggle Buttons -->
                                            <div class="mt-2">
                                                <?php if ($user['premium_status'] === 'inactive' || $user['premium_status'] === '' || $user['premium_status'] === null): ?>
                                                    <!-- Upgrade Button for Free Users -->
                                                    <button class="btn btn-success btn-sm premium-toggle-btn" 
                                                            data-user-id="<?php echo $user['id']; ?>" 
                                                            data-action="activate"
                                                            data-username="<?php echo htmlspecialchars($user['username']); ?>"
                                                            title="Upgrade to Premium">
                                                        <i class="fas fa-arrow-up me-1"></i>
                                                        Upgrade
                                                    </button>
                                                <?php else: ?>
                                                    <!-- Premium is active - show extend and deactivate options -->
                                                    <div class="btn-group" role="group">
                                                        <button class="btn btn-info btn-sm premium-toggle-btn" 
                                                                data-user-id="<?php echo $user['id']; ?>" 
                                                                data-action="extend"
                                                                data-username="<?php echo htmlspecialchars($user['username']); ?>"
                                                                title="Prolonger Premium">
                                                            <i class="fas fa-plus me-1"></i>
                                                            Prolonger
                                                        </button>
                                                        <button class="btn btn-danger btn-sm premium-toggle-btn" 
                                                                data-user-id="<?php echo $user['id']; ?>" 
                                                                data-action="deactivate"
                                                                data-username="<?php echo htmlspecialchars($user['username']); ?>"
                                                                title="Désactiver Premium">
                                                            <i class="fas fa-times me-1"></i>
                                                            Désactiver
                                                        </button>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Registration Date Column -->
                                    <td>
                                        <div class="text-nowrap">
                                            <?php echo date('d/m/Y', strtotime($user['created_at'])); ?>
                                        </div>
                                        <small class="text-muted">
                                            <?php echo date('H:i', strtotime($user['created_at'])); ?>
                                        </small>
                                    </td>

                                    <!-- Language Column -->
                                    <td>
                                        <?php
                                        $languages = [
                                            'fr' => '<span class="badge bg-primary">🇫🇷 FR</span>',
                                            'ar' => '<span class="badge bg-success">🇹🇳 AR</span>',
                                            'en' => '<span class="badge bg-info">🇬🇧 EN</span>'
                                        ];
                                        echo $languages[$user['language_preference']] ?? '<span class="badge bg-secondary">—</span>';
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<style>
.avatar-circle {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, var(--jc-deep-navy) 0%, #2a4d7a 100%);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 14px;
}

.table-responsive {
    border-radius: 0.375rem;
}

.table th {
    border-top: none;
    font-weight: 600;
    color: var(--jc-deep-navy);
    background-color: #f8f9fa;
    vertical-align: middle;
}

.table td {
    vertical-align: middle;
    padding: 1rem 0.75rem;
}

.table-hover tbody tr:hover {
    background-color: rgba(30, 60, 114, 0.05);
}

.badge {
    font-size: 0.75rem;
    font-weight: 500;
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
    font-weight: 600;
}

.display-6 {
    font-family: 'Playfair Display', serif;
    font-weight: 700;
    color: var(--jc-deep-navy);
}

/* Premium toggle buttons */
.premium-toggle-btn {
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
    border-radius: 0.25rem;
    transition: all 0.2s ease;
}

.premium-toggle-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
}

.premium-status-container {
    min-height: 40px;
}

.btn-group .premium-toggle-btn {
    font-size: 0.7rem;
    padding: 0.2rem 0.4rem;
}

/* Loading state */
.premium-toggle-btn.loading {
    opacity: 0.6;
    pointer-events: none;
}

.premium-toggle-btn.loading::after {
    content: '';
    width: 12px;
    height: 12px;
    margin-left: 5px;
    border: 1px solid transparent;
    border-top: 1px solid currentColor;
    border-radius: 50%;
    display: inline-block;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .table-responsive {
        font-size: 0.875rem;
    }
    
    .avatar-circle {
        width: 32px;
        height: 32px;
        font-size: 12px;
    }
    
    .display-6 {
        font-size: 1.5rem;
    }
    
    .premium-toggle-btn {
        font-size: 0.7rem;
        padding: 0.2rem 0.4rem;
    }
    
    .btn-group .premium-toggle-btn {
        font-size: 0.65rem;
        padding: 0.15rem 0.3rem;
    }
}
</style>

<!-- Premium Toggle Modal -->
<div class="modal fade" id="premiumToggleModal" tabindex="-1" aria-labelledby="premiumToggleModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="premiumToggleModalLabel">Confirmer l'action</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="modal-content">
                    <!-- Dynamic content will be inserted here -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-primary" id="confirmToggleBtn">Confirmer</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Premium toggle functionality
    const modal = new bootstrap.Modal(document.getElementById('premiumToggleModal'));
    const modalContent = document.getElementById('modal-content');
    const confirmBtn = document.getElementById('confirmToggleBtn');
    
    let currentAction = null;
    
    // Helper functions for date calculations
    function getTodayDate() {
        const today = new Date();
        return today.toISOString().split('T')[0];
    }
    
    function getDefaultExpiryDate() {
        // Default expiration date is 30/06/2026
        return '2026-06-30';
    }
    
    function getExtendedExpiryDate() {
        // Default extension date is also 30/06/2026
        return '2026-06-30';
    }
    
    // Function to attach event listeners to toggle buttons
    function attachToggleListeners() {
        const toggleButtons = document.querySelectorAll('.premium-toggle-btn');
        toggleButtons.forEach(button => {
            button.removeEventListener('click', handleToggleClick); // Remove existing listener
            button.addEventListener('click', handleToggleClick);
        });
    }
    
    // Handle toggle button clicks
    function handleToggleClick() {
        const userId = this.dataset.userId;
        const action = this.dataset.action;
        const username = this.dataset.username;
        
        // Store current action for confirmation
        currentAction = {
            userId: userId,
            action: action,
            username: username,
            button: this
        };
            
            // Set modal content based on action
            let modalTitle = 'Confirmer l\'action';
            let modalText = '';
            let confirmBtnText = 'Confirmer';
            let confirmBtnClass = 'btn-primary';
            
            switch(action) {
                case 'activate':
                    modalTitle = 'Activer Premium';
                    modalText = `Activer le statut Premium pour <strong>${username}</strong><br><br>
                                <div class="mb-3">
                                    <label for="expiryDate" class="form-label">Date d'expiration :</label>
                                    <input type="date" class="form-control" id="expiryDate" 
                                           value="${getDefaultExpiryDate()}" min="${getTodayDate()}">
                                </div>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Choisissez la date d'expiration du statut premium.
                                </div>`;
                    confirmBtnText = 'Activer Premium';
                    confirmBtnClass = 'btn-success';
                    break;
                    
                case 'deactivate':
                    modalTitle = 'Désactiver Premium';
                    modalText = `Êtes-vous sûr de vouloir désactiver le statut Premium pour <strong>${username}</strong> ?<br><br>
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    L'utilisateur perdra immédiatement l'accès aux contenus premium.
                                </div>`;
                    confirmBtnText = 'Désactiver Premium';
                    confirmBtnClass = 'btn-danger';
                    break;
                    
                case 'extend':
                    modalTitle = 'Prolonger Premium';
                    modalText = `Prolonger le statut Premium pour <strong>${username}</strong><br><br>
                                <div class="mb-3">
                                    <label for="expiryDate" class="form-label">Nouvelle date d'expiration :</label>
                                    <input type="date" class="form-control" id="expiryDate" 
                                           value="${getExtendedExpiryDate()}" min="${getTodayDate()}">
                                </div>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Choisissez la nouvelle date d'expiration du statut premium.
                                </div>`;
                    confirmBtnText = 'Prolonger Premium';
                    confirmBtnClass = 'btn-info';
                    break;
            }
            
            // Update modal
            document.getElementById('premiumToggleModalLabel').textContent = modalTitle;
            modalContent.innerHTML = modalText;
            confirmBtn.textContent = confirmBtnText;
            confirmBtn.className = `btn ${confirmBtnClass}`;
            
            // Show modal
            modal.show();
    }
    
    // Initial attachment of event listeners
    attachToggleListeners();
    
    // Handle confirmation
    confirmBtn.addEventListener('click', function() {
        if (!currentAction) return;
        
        // Show loading state
        const button = currentAction.button;
        button.classList.add('loading');
        button.disabled = true;
        
        // Hide modal
        modal.hide();
        
        // Get expiry date if available
        let expiryDate = null;
        const expiryInput = document.getElementById('expiryDate');
        if (expiryInput) {
            expiryDate = expiryInput.value;
        }
        
        // Make AJAX request
        fetch('toggle_premium.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                user_id: currentAction.userId,
                action: currentAction.action,
                expiry_date: expiryDate
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update the premium status display
                updatePremiumStatusDisplay(currentAction.userId, data.data.premium_info);
                
                // Update the buttons
                updatePremiumButtons(currentAction.userId, data.data.premium_info.status);
                
                // Show success message
                showAlert('success', data.message);
                
                // Update statistics if needed
                updateStatistics();
                
            } else {
                showAlert('danger', data.message || 'Une erreur s\'est produite.');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('danger', 'Erreur de connexion. Veuillez réessayer.');
        })
        .finally(() => {
            // Remove loading state
            button.classList.remove('loading');
            button.disabled = false;
            currentAction = null;
        });
    });
    
    // Update premium status display
    function updatePremiumStatusDisplay(userId, premiumInfo) {
        const statusContainer = document.getElementById(`premium-status-${userId}`);
        if (!statusContainer) return;
        
        let badgeHtml = `<span class="badge ${premiumInfo.status_class}">
                            <i class="${premiumInfo.status_icon} me-1"></i>${premiumInfo.status_text}
                         </span>`;
        
        if (premiumInfo.formatted_expiry) {
            badgeHtml += `<br><small class="text-muted">${premiumInfo.formatted_expiry}</small>`;
        }
        
        statusContainer.innerHTML = badgeHtml;
    }
    
    // Update premium toggle buttons
    function updatePremiumButtons(userId, premiumStatus) {
        const row = document.querySelector(`[data-user-id="${userId}"]`).closest('tr');
        const buttonsContainer = row.querySelector('.mt-2');
        
        if (!buttonsContainer) return;
        
        let buttonsHtml = '';
        
        // Check if user is free (handle both string and numeric values for backward compatibility)
        const isFreeUser = premiumStatus === 'inactive' || 
                          premiumStatus === '' || 
                          premiumStatus === null || 
                          premiumStatus == 0 || 
                          premiumStatus === '0';
        
        if (isFreeUser) {
            // Show upgrade button for free users
            buttonsHtml = `
                <button class="btn btn-success btn-sm premium-toggle-btn" 
                        data-user-id="${userId}" 
                        data-action="activate"
                        data-username="${row.querySelector('[data-user-id]').dataset.username}"
                        title="Upgrade to Premium">
                    <i class="fas fa-arrow-up me-1"></i>
                    Upgrade
                </button>
            `;
        } else {
            // Show extend and deactivate buttons for premium users
            buttonsHtml = `
                <div class="btn-group" role="group">
                    <button class="btn btn-info btn-sm premium-toggle-btn" 
                            data-user-id="${userId}" 
                            data-action="extend"
                            data-username="${row.querySelector('[data-user-id]').dataset.username}"
                            title="Prolonger Premium">
                        <i class="fas fa-plus me-1"></i>
                        Prolonger
                    </button>
                    <button class="btn btn-danger btn-sm premium-toggle-btn" 
                            data-user-id="${userId}" 
                            data-action="deactivate"
                            data-username="${row.querySelector('[data-user-id]').dataset.username}"
                            title="Désactiver Premium">
                        <i class="fas fa-times me-1"></i>
                        Désactiver
                    </button>
                </div>
            `;
        }
        
        buttonsContainer.innerHTML = buttonsHtml;
        
        // Re-attach event listeners to new buttons
        attachToggleListeners();
    }
    
    // Update statistics cards
    function updateStatistics() {
        // This could be enhanced to update the statistics in real-time
        // For now, we'll just trigger a page refresh after a successful action
        // In a more advanced implementation, you could make another AJAX call to get updated stats
    }
    
    // Show alert message
    function showAlert(type, message) {
        const alertsContainer = document.querySelector('.container-fluid');
        const alert = document.createElement('div');
        alert.className = `alert alert-${type} alert-dismissible fade show mt-3`;
        alert.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} me-2"></i>
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        `;
        
        // Insert after page header
        const pageHeader = alertsContainer.querySelector('.row').nextElementSibling;
        pageHeader.parentNode.insertBefore(alert, pageHeader);
        
        // Auto-dismiss after 5 seconds
        setTimeout(() => {
            if (alert && alert.parentNode) {
                alert.remove();
            }
        }, 5000);
    }
});
</script>

<?php
// Include footer template
require_once '../includes/footer.php';
?>
