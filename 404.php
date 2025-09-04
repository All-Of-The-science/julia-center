<?php
/**
 * 404 Error Page - Page Not Found
 * Phase 14C: Error Pages Creation
 */

// Set HTTP response code
http_response_code(404);

// Set current page for navigation (optional for error page)
$current_page = '404';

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
                        <i class="fas fa-exclamation-triangle fa-5x text-warning"></i>
                    </div>
                    
                    <!-- Error Code -->
                    <h1 class="display-1 fw-bold text-primary mb-3">404</h1>
                    
                    <!-- Error Title -->
                    <h2 class="h3 text-dark mb-3">Page Non Trouvée</h2>
                    
                    <!-- Error Description -->
                    <p class="text-muted mb-4 lead">
                        Désolé, la page que vous recherchez n'existe pas ou a été déplacée.
                    </p>
                    
                    <!-- Suggestions -->
                    <div class="mb-4">
                        <h5 class="text-dark mb-3">Que pouvez-vous faire ?</h5>
                        <ul class="list-unstyled text-muted">
                            <li class="mb-2">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                Vérifiez l'URL dans la barre d'adresse
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                Retournez à la page précédente
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                Visitez notre page d'accueil
                            </li>
                        </ul>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="d-grid gap-3 d-md-flex justify-content-md-center">
                        <a href="javascript:history.back()" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Page Précédente
                        </a>
                        <a href="<?= $root_path ?>index.php" class="btn btn-primary">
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
                            <a href="<?= $root_path . $dashboard_page ?>" class="btn btn-success">
                                <i class="fas fa-tachometer-alt me-2"></i>Mon Tableau de Bord
                            </a>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Additional Help -->
                    <div class="mt-4 pt-4 border-top">
                        <p class="small text-muted mb-0">
                            <i class="fas fa-info-circle me-1"></i>
                            Si le problème persiste, veuillez contacter l'administrateur.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Custom styles for 404 page */
.error-icon {
    animation: bounce 2s infinite;
}

@keyframes bounce {
    0%, 100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-10px);
    }
}

.card {
    border-radius: 15px;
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
}
</style>

<?php
// Include footer
require_once 'includes/footer.php';
?>