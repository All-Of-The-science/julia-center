<?php
/**
 * 403 Error Page - Access Denied
 * Phase 14C: Error Pages Creation
 */

// Set HTTP response code
http_response_code(403);

// Set current page for navigation (optional for error page)
$current_page = '403';

// Include header
require_once 'includes/header.php';
?>

<div class="container-fluid min-vh-100 d-flex align-items-center justify-content-center bg-light">
    <div class="row justify-content-center w-100">
        <div class="col-md-8 col-lg-6 col-xl-5">
            <div class="card border-0 shadow-lg">
                <div class="card-body text-center p-5">
                    <!-- Error Icon -->
                    <div class="error-icon mb-4">
                        <i class="fas fa-ban fa-5x text-danger"></i>
                    </div>
                    
                    <!-- Error Code -->
                    <h1 class="display-1 fw-bold text-primary mb-3">403</h1>
                    
                    <!-- Error Title -->
                    <h2 class="h3 text-dark mb-3">Accès Refusé</h2>
                    
                    <!-- Error Description -->
                    <p class="text-muted mb-4 lead">
                        Vous n'avez pas l'autorisation d'accéder à cette page ou ressource.
                    </p>
                    
                    <!-- Context-specific messages -->
                    <div class="mb-4">
                        <div class="alert alert-warning border-0 rounded-3" role="alert">
                            <i class="fas fa-info-circle me-2"></i>
                            <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
                                <?php
                                $user_role = getUserRole();
                                switch($user_role) {
                                    case 'student':
                                        echo "Cette page est réservée aux enseignants et administrateurs.";
                                        break;
                                    case 'teacher':
                                        echo "Cette page est réservée aux administrateurs uniquement.";
                                        break;
                                    default:
                                        echo "Vous n'avez pas les permissions nécessaires pour accéder à cette ressource.";
                                        break;
                                }
                                ?>
                            <?php else: ?>
                                Vous devez vous connecter pour accéder à cette page.
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Suggestions -->
                    <div class="mb-4">
                        <h5 class="text-dark mb-3">Que pouvez-vous faire ?</h5>
                        <ul class="list-unstyled text-muted">
                            <?php if (!function_exists('isLoggedIn') || !isLoggedIn()): ?>
                                <li class="mb-2">
                                    <i class="fas fa-sign-in-alt text-primary me-2"></i>
                                    Connectez-vous avec un compte autorisé
                                </li>
                            <?php endif; ?>
                            <li class="mb-2">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                Vérifiez vos permissions d'accès
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                Contactez l'administrateur si nécessaire
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                Retournez à une page autorisée
                            </li>
                        </ul>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="d-grid gap-3 d-md-flex justify-content-md-center">
                        <?php if (!function_exists('isLoggedIn') || !isLoggedIn()): ?>
                            <a href="<?= $root_path ?>login.php" class="btn btn-primary">
                                <i class="fas fa-sign-in-alt me-2"></i>Se Connecter
                            </a>
                        <?php endif; ?>
                        
                        <a href="javascript:history.back()" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Page Précédente
                        </a>
                        
                        <a href="<?= $root_path ?>index.php" class="btn btn-success">
                            <i class="fas fa-home me-2"></i>Page d'Accueil
                        </a>
                        
                        <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
                            <?php 
                            $user_role = getUserRole();
                            $dashboard_page = '';
                            switch($user_role) {
                                case 'manager':
                                    $dashboard_page = 'manager/manager_dashboard.php';
                                    break;
                                case 'teacher':
                                    $dashboard_page = 'teacher/teacher_dashboard.php';
                                    break;
                                default:
                                    $dashboard_page = 'student_dashboard.php';
                                    break;
                            }
                            ?>
                            <a href="<?= $root_path . $dashboard_page ?>" class="btn btn-info">
                                <i class="fas fa-tachometer-alt me-2"></i>Mon Tableau de Bord
                            </a>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Additional Help -->
                    <div class="mt-4 pt-4 border-top">
                        <p class="small text-muted mb-0">
                            <i class="fas fa-shield-alt me-1"></i>
                            Cette restriction est en place pour protéger le contenu sensible.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Custom styles for 403 page */
.error-icon {
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% {
        transform: scale(1);
        opacity: 1;
    }
    50% {
        transform: scale(1.05);
        opacity: 0.8;
    }
    100% {
        transform: scale(1);
        opacity: 1;
    }
}

.card {
    border-radius: 15px;
}

.alert {
    background: linear-gradient(135deg, #fff3cd, #fef7e3);
}

.btn {
    border-radius: 8px;
    padding: 0.6rem 1.5rem;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.list-unstyled li {
    transition: all 0.2s ease;
}

.list-unstyled li:hover {
    color: #495057 !important;
    transform: translateX(5px);
}

/* Role-specific styling */
.btn-primary {
    background: linear-gradient(135deg, #007bff, #0056b3);
    border: none;
}

.btn-success {
    background: linear-gradient(135deg, #28a745, #1e7e34);
    border: none;
}

.btn-info {
    background: linear-gradient(135deg, #17a2b8, #117a8b);
    border: none;
}

/* Responsive adjustments */
@media (max-width: 576px) {
    .display-1 {
        font-size: 4rem;
    }
    
    .error-icon i {
        font-size: 3rem !important;
    }
    
    .d-grid .btn {
        margin-bottom: 0.5rem;
    }
    
    .alert {
        font-size: 0.9rem;
    }
}
</style>

<?php
// Include footer
require_once 'includes/footer.php';
?>