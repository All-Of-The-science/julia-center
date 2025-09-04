<?php
// Ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get current page for active state
$current_page = $current_page ?? '';
?>

<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="/julia-center/teacher/index.php">
            <i class="fas fa-graduation-cap me-2"></i>
            Julia Center - Espace Enseignant
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'dashboard' ? 'active' : ''; ?>" href="/julia-center/teacher/index.php">
                        <i class="fas fa-home"></i> Tableau de bord
                    </a>
                </li>
                
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?php echo in_array($current_page, ['sessions', 'my-sessions', 'past-sessions']) ? 'active' : ''; ?>" href="#" id="sessionsDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-video"></i> Mes Sessions
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item <?php echo $current_page === 'calendar' ? 'active' : ''; ?>" href="/julia-center/teacher/class-calendar.php">
                            <i class="fas fa-calendar-alt me-2"></i>Sessions Programmées
                        </a></li>
                        <li><a class="dropdown-item <?php echo $current_page === 'past-sessions' ? 'active' : ''; ?>" href="/julia-center/teacher/past-sessions.php">
                            <i class="fas fa-history me-2"></i>Sessions Passées
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="/julia-center/teacher/schedule-session.php">
                            <i class="fas fa-plus me-2"></i>Programmer Session
                        </a></li>
                    </ul>
                </li>
                
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'calendar' ? 'active' : ''; ?>" href="/julia-center/teacher/class-calendar.php">
                        <i class="fas fa-calendar"></i> Calendrier Classes
                    </a>
                </li>
                
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'subjects' ? 'active' : ''; ?>" href="/julia-center/teacher/my-subjects.php">
                        <i class="fas fa-book-open"></i> Mes Matières
                    </a>
                </li>
                
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'exercises' ? 'active' : ''; ?>" href="/julia-center/teacher/exercises.php">
                        <i class="fas fa-tasks"></i> Exercices
                    </a>
                </li>
                
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'submissions' ? 'active' : ''; ?>" href="/julia-center/teacher/submissions.php">
                        <i class="fas fa-envelope"></i> Soumissions
                    </a>
                </li>
                
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['username'] ?? 'Enseignant'); ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="/julia-center/settings.php">
                            <i class="fas fa-user-edit me-2"></i>Mon Profil
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="/julia-center/logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Déconnexion
                        </a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<style>
.navbar {
    padding: 1rem 0;
}

.navbar-brand {
    font-weight: 700;
    font-size: 1.25rem;
}

.nav-link {
    padding: 0.5rem 1rem;
    transition: all 0.3s ease;
    border-radius: 6px;
    margin: 0 0.25rem;
}

.nav-link:hover {
    background-color: rgba(255, 255, 255, 0.1);
}

.nav-link.active {
    background-color: rgba(255, 255, 255, 0.2);
    font-weight: 600;
}

.dropdown-menu {
    border: none;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    border-radius: 8px;
}

.dropdown-item {
    padding: 0.75rem 1.25rem;
    transition: all 0.3s ease;
}

.dropdown-item:hover {
    background-color: var(--light-bg);
    color: var(--primary-color);
}

@media (max-width: 768px) {
    .navbar-collapse {
        margin-top: 1rem;
    }
    
    .nav-link {
        margin: 0.25rem 0;
    }
}
</style>