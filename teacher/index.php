<?php
/**
 * Teacher Dashboard
 * Phase 7A: Teacher Dashboard HTML
 * This page provides the main dashboard interface for approved teachers
 */

// Include session initialization for proper session handling
require_once '../session_init.php';

// Include authentication helpers
require_once '../auth.php';

// Require teacher authentication - redirects if not logged in or not a teacher
requireTeacher();

// Get teacher information for display
$teacher_name = getUsername();
$teacher_email = getUserEmail();

// Initialize basic teacher statistics for display
$stats = [
    'assigned_subjects' => 0,
    'total_lessons' => 0,
    'active_students' => 0,
    'pending_submissions' => 0,
    'scheduled_sessions' => 0,
    'uploaded_materials' => 0
];

// Fetch real statistics from database
try {
    require_once '../db_connect.php';
    $pdo = getDBConnection();
    
    if ($pdo) {
        $teacher_id = getUserId();
        
        // Get assigned subjects count
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM teacher_subjects WHERE teacher_id = ?");
        $stmt->execute([$teacher_id]);
        $stats['assigned_subjects'] = $stmt->fetchColumn();
        
        // Get total lessons created by this teacher
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM lessons WHERE teacher_id = ?");
        $stmt->execute([$teacher_id]);
        $stats['total_lessons'] = $stmt->fetchColumn();
        
        // Get upcoming live sessions count
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM live_sessions 
            WHERE teacher_id = ? AND session_datetime > NOW()
        ");
        $stmt->execute([$teacher_id]);
        $stats['scheduled_sessions'] = $stmt->fetchColumn();
        
        // Get pending exercise submissions for teacher's subjects
        $stmt = $pdo->prepare("
            SELECT COUNT(DISTINCT es.id) 
            FROM exercise_submissions es
            JOIN exercises e ON es.exercise_id = e.id
            WHERE e.teacher_id = ? AND es.status = 'pending'
        ");
        $stmt->execute([$teacher_id]);
        $stats['pending_submissions'] = $stmt->fetchColumn();
        
        // Count active students in teacher's subjects (students who have accessed content in last 30 days)
        // For now, we'll count all students with premium access as a proxy
        $stmt = $pdo->prepare("
            SELECT COUNT(DISTINCT u.id) 
            FROM users u
            JOIN teacher_subjects ts ON u.grade_id IN (
                SELECT DISTINCT s.grade_id 
                FROM subjects s 
                WHERE s.id IN (SELECT ts2.subject_id FROM teacher_subjects ts2 WHERE ts2.teacher_id = ?)
            )
            WHERE u.role = 'student' AND u.premium_status = 1
        ");
        $stmt->execute([$teacher_id]);
        $stats['active_students'] = $stmt->fetchColumn();
        
        // Count uploaded materials (lessons + PDFs)
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM lessons 
            WHERE teacher_id = ? AND (video_url IS NOT NULL OR pdf_path IS NOT NULL)
        ");
        $stmt->execute([$teacher_id]);
        $stats['uploaded_materials'] = $stmt->fetchColumn();
        
        // Count teacher's exercises
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM exercises WHERE teacher_id = ?");
        $stmt->execute([$teacher_id]);
        $stats['total_exercises'] = $stmt->fetchColumn();
    }
} catch (PDOException $e) {
    // If database error, stats will remain 0
    error_log("Error fetching teacher dashboard statistics: " . $e->getMessage());
}

// Set current page for active navigation
$current_page = 'dashboard';

// Include header template
require_once '../includes/header.php';
?>

<style>
:root {
    --teacher-primary: #2c5aa0;
    --teacher-secondary: #1e3a5f;
    --teacher-accent: #d4af37;
    --teacher-success: #28a745;
    --teacher-info: #17a2b8;
    --teacher-warning: #ffc107;
    --teacher-danger: #dc3545;
    --teacher-light: #f8f9fa;
    --teacher-dark: #343a40;
}

.bg-gradient-teacher {
    background: linear-gradient(135deg, var(--teacher-primary) 0%, var(--teacher-secondary) 100%);
}

.stats-card {
    background-color: #fff;
    border: 1px solid var(--julia-border-color);
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.07);
    transition: all 0.3s ease;
    overflow: hidden;
    position: relative;
    margin-bottom: 24px;
}

.stats-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
}

.stats-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: var(--teacher-accent);
}

.stats-card .card-body {
    padding: 24px;
}

.stats-icon {
    font-size: 2.5rem;
    margin-bottom: 1rem;
    color: var(--teacher-primary);
    opacity: 0.8;
}

.stats-number {
    font-size: 2.8rem;
    font-weight: 700;
    color: var(--teacher-primary);
    line-height: 1;
    margin-bottom: 0.5rem;
}

.stats-label {
    font-size: 0.95rem;
    color: #6c757d;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.quick-actions .card {
    background-color: #fff;
    border: 1px solid var(--julia-border-color);
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.07);
    transition: all 0.3s ease;
    height: 100%;
    margin-bottom: 24px;
}

.quick-actions .card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
}

.btn-action {
    background: white;
    border: 2px solid #e9ecef;
    color: #495057;
    padding: 1rem 1.5rem;
    border-radius: 10px;
    transition: all 0.3s ease;
    text-decoration: none;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    min-height: 60px;
}

.btn-action:hover {
    background: var(--teacher-primary);
    border-color: var(--teacher-primary);
    color: white;
    transform: translateY(-2px);
}

.btn-action i {
    margin-right: 0.5rem;
    font-size: 1.1rem;
}

.page-header {
    margin-bottom: 2rem;
}

.page-title {
    color: var(--teacher-dark);
    font-weight: 700;
    margin-bottom: 0.5rem;
}

.page-subtitle {
    color: #6c757d;
    font-size: 1rem;
    margin-bottom: 0;
}

.activity-card {
    background-color: #fff;
    border: 1px solid var(--julia-border-color);
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.07);
    margin-bottom: 24px;
    transition: all 0.3s ease;
}

.activity-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
}

.activity-header {
    background-color: var(--julia-background-grey);
    border-bottom: 1px solid var(--julia-border-color);
    border-radius: 12px 12px 0 0;
    padding: 16px 24px;
}

.activity-title {
    font-weight: 600;
    color: var(--teacher-dark);
    margin-bottom: 0;
}

.activity-time {
    font-size: 0.85rem;
    color: #6c757d;
}

.badge-status {
    padding: 0.4rem 0.8rem;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.75rem;
    letter-spacing: 0.3px;
}

.badge-success {
    background: linear-gradient(135deg, var(--teacher-success) 0%, #20c997 100%);
    color: white;
}

.badge-warning {
    background: linear-gradient(135deg, var(--teacher-warning) 0%, #ffab00 100%);
    color: white;
}

.badge-info {
    background: linear-gradient(135deg, var(--teacher-info) 0%, #138496 100%);
    color: white;
}

.welcome-banner {
    background: linear-gradient(135deg, var(--teacher-primary) 0%, var(--teacher-secondary) 100%);
    border-radius: 15px;
    color: white;
    padding: 2.5rem;
    margin-bottom: 2rem;
    position: relative;
    overflow: hidden;
}

.welcome-banner::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 200px;
    height: 200px;
    background: rgba(212, 175, 55, 0.1);
    border-radius: 50%;
    transform: translate(50%, -50%);
}

.welcome-banner h1 {
    font-weight: 700;
    margin-bottom: 0.5rem;
}

.welcome-banner p {
    opacity: 0.9;
    margin-bottom: 0.5rem;
}

.welcome-banner small {
    opacity: 0.7;
}

.section-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--teacher-dark);
    margin-bottom: 1.5rem;
    position: relative;
    padding-bottom: 0.5rem;
}

.section-title::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 50px;
    height: 3px;
    background: var(--teacher-accent);
    border-radius: 2px;
}

@media (max-width: 768px) {
    .stats-card .card-body {
        padding: 16px;
    }
    
    .stats-number {
        font-size: 2.2rem;
    }
    
    .stats-icon {
        font-size: 2rem;
    }
    
    .welcome-banner {
        padding: 1.5rem;
        text-align: center;
    }
    
    .btn-action {
        padding: 0.8rem 1rem;
        min-height: 50px;
    }
}
</style>

<main class="container-fluid py-4">
    <!-- Welcome Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="bg-gradient-teacher text-white rounded-3 p-4 shadow-sm">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="display-6 mb-2">
                            <i class="fas fa-chalkboard-teacher me-3"></i>
                            Tableau de Bord Professeur
                        </h1>
                        <p class="mb-0 opacity-75">
                            Bienvenue, <strong><?php echo htmlspecialchars($teacher_name); ?></strong>
                        </p>
                        <small class="opacity-50">
                            Gérez vos cours, étudiants et contenus pédagogiques depuis ce panneau
                        </small>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="text-white-50">
                            <i class="fas fa-calendar-alt me-2"></i>
                            <?php echo date('d/m/Y'); ?>
                        </div>
                        <div class="text-white-50">
                            <i class="fas fa-clock me-2"></i>
                            <?php echo date('H:i'); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Stats Row -->
    <div class="row mb-4">
        <div class="col-lg-4 col-md-6 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="text-primary mb-3">
                        <i class="fas fa-book-open fa-2x"></i>
                    </div>
                    <h5 class="card-title text-muted">Matières Assignées</h5>
                    <h2 class="text-primary mb-0"><?php echo number_format($stats['assigned_subjects']); ?></h2>
                    <small class="text-muted">Classes et matières</small>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="text-success mb-3">
                        <i class="fas fa-play-circle fa-2x"></i>
                    </div>
                    <h5 class="card-title text-muted">Leçons Créées</h5>
                    <h2 class="text-success mb-0"><?php echo number_format($stats['total_lessons']); ?></h2>
                    <small class="text-muted">Vidéos et contenus</small>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="text-info mb-3">
                        <i class="fas fa-users fa-2x"></i>
                    </div>
                    <h5 class="card-title text-muted">Étudiants Actifs</h5>
                    <h2 class="text-info mb-0"><?php echo number_format($stats['active_students']); ?></h2>
                    <small class="text-muted">Dans vos matières</small>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="text-warning mb-3">
                        <i class="fas fa-inbox fa-2x"></i>
                    </div>
                    <h5 class="card-title text-muted">Soumissions en Attente</h5>
                    <h2 class="text-warning mb-0"><?php echo number_format($stats['pending_submissions']); ?></h2>
                    <small class="text-muted">Exercices à corriger</small>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="text-danger mb-3">
                        <i class="fas fa-video fa-2x"></i>
                    </div>
                    <h5 class="card-title text-muted">Séances Programmées</h5>
                    <h2 class="text-danger mb-0"><?php echo number_format($stats['scheduled_sessions']); ?></h2>
                    <small class="text-muted">À venir</small>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="text-secondary mb-3">
                        <i class="fas fa-file-upload fa-2x"></i>
                    </div>
                    <h5 class="card-title text-muted">Matériels Uploadés</h5>
                    <h2 class="text-secondary mb-0"><?php echo number_format($stats['uploaded_materials']); ?></h2>
                    <small class="text-muted">Vidéos et PDFs</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Teaching Tools Cards -->
    <div class="row">
        <div class="col-12 mb-4">
            <h3 class="text-muted mb-3">
                <i class="fas fa-tools me-2"></i>
                Outils Pédagogiques
            </h3>
        </div>

        <!-- My Subjects Card -->
        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100 hover-lift">
                <div class="card-body text-center p-4">
                    <div class="text-primary mb-3">
                        <i class="fas fa-book fa-3x"></i>
                    </div>
                    <h5 class="card-title font-weight-bold">Mes Matières</h5>
                    <p class="card-text text-muted">
                        Accédez aux matières qui vous sont assignées. 
                        Gérez les modules, leçons et exercices pour vos classes.
                    </p>
                    <div class="mt-auto">
                        <a href="my-subjects.php" class="btn btn-primary btn-lg w-100">
                            <i class="fas fa-arrow-right me-2"></i>
                            Voir mes Matières
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content Creation Card -->
        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100 hover-lift">
                <div class="card-body text-center p-4">
                    <div class="text-success mb-3">
                        <i class="fas fa-plus-circle fa-3x"></i>
                    </div>
                    <h5 class="card-title font-weight-bold">Créer du Contenu</h5>
                    <p class="card-text text-muted">
                        Ajoutez de nouvelles leçons, vidéos et exercices. 
                        Uploadez des PDF et créez des quiz pour vos étudiants.
                    </p>
                    <div class="mt-auto">
                        <a href="add-lesson.php" class="btn btn-success btn-lg w-100">
                            <i class="fas fa-arrow-right me-2"></i>
                            Ajouter une Leçon
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Live Sessions Card -->
        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100 hover-lift">
                <div class="card-body text-center p-4">
                    <div class="text-danger mb-3">
                        <i class="fas fa-video fa-3x"></i>
                    </div>
                    <h5 class="card-title font-weight-bold">Séances en Direct</h5>
                    <p class="card-text text-muted">
                        Programmez et gérez vos séances en direct. 
                        Uploadez les enregistrements et les matériels.
                    </p>
                    <div class="mt-auto">
                        <a href="my-sessions.php" class="btn btn-danger btn-lg w-100 mb-2">
                            <i class="fas fa-list me-2"></i>
                            Mes Sessions
                        </a>
                        <a href="schedule-session.php" class="btn btn-outline-danger w-100">
                            <i class="fas fa-plus me-2"></i>
                            Programmer une Séance
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Student Submissions Card -->
        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100 hover-lift">
                <div class="card-body text-center p-4">
                    <div class="text-warning mb-3">
                        <i class="fas fa-tasks fa-3x"></i>
                    </div>
                    <h5 class="card-title font-weight-bold">Soumissions d'Exercices</h5>
                    <p class="card-text text-muted">
                        Révisez et corrigez les travaux de vos étudiants. 
                        Communiquez via le système de chat intégré.
                    </p>
                    <div class="mt-auto">
                        <a href="submissions.php" class="btn btn-warning btn-lg w-100">
                            <i class="fas fa-arrow-right me-2"></i>
                            Voir les Soumissions
                            <?php if ($stats['pending_submissions'] > 0): ?>
                                <span class="badge bg-light text-dark ms-2"><?php echo $stats['pending_submissions']; ?></span>
                            <?php endif; ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- My Lessons Card -->
        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100 hover-lift">
                <div class="card-body text-center p-4">
                    <div class="text-info mb-3">
                        <i class="fas fa-list fa-3x"></i>
                    </div>
                    <h5 class="card-title font-weight-bold">Mes Leçons</h5>
                    <p class="card-text text-muted">
                        Gérez toutes vos leçons existantes. 
                        Modifiez le contenu, organisez les modules.
                    </p>
                    <div class="mt-auto">
                        <a href="my-lessons.php" class="btn btn-info btn-lg w-100">
                            <i class="fas fa-arrow-right me-2"></i>
                            Gérer mes Leçons
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Exercise Management Card -->
        <div class="col-lg-4 col-md-6 mb-4">
            <div class="card border-0 shadow-sm h-100 hover-lift">
                <div class="card-body text-center p-4">
                    <div class="text-secondary mb-3">
                        <i class="fas fa-clipboard-list fa-3x"></i>
                    </div>
                    <h5 class="card-title font-weight-bold">Gestion des Exercices</h5>
                    <p class="card-text text-muted">
                        Créez et gérez des exercices pour vos modules. 
                        Définissez les dates limites et les instructions.
                    </p>
                    <div class="mt-auto">
                        <div class="d-grid gap-2">
                            <a href="exercises.php" class="btn btn-secondary btn-lg">
                                <i class="fas fa-list me-2"></i>
                                Gérer mes Exercices
                            </a>
                            <a href="add-exercise.php" class="btn btn-outline-secondary">
                                <i class="fas fa-plus me-2"></i>
                                Créer un Exercice
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions Section -->
    <div class="row mt-5">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0">
                        <i class="fas fa-bolt me-2"></i>
                        Actions Rapides
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-2">
                            <button class="btn btn-outline-primary w-100" onclick="location.href='my-subjects.php'">
                                <i class="fas fa-book me-2"></i>
                                Mes Matières
                                <span class="badge bg-primary ms-2"><?php echo $stats['assigned_subjects']; ?></span>
                            </button>
                        </div>
                        <div class="col-md-3 mb-2">
                            <button class="btn btn-outline-success w-100" onclick="location.href='exercises.php'">
                                <i class="fas fa-clipboard-list me-2"></i>
                                Mes Exercices
                                <span class="badge bg-success ms-2"><?php echo $stats['total_exercises']; ?></span>
                            </button>
                        </div>
                        <div class="col-md-3 mb-2">
                            <button class="btn btn-outline-warning w-100" onclick="location.href='submissions.php?status=pending'">
                                <i class="fas fa-inbox me-2"></i>
                                Soumissions Pending
                                <?php if ($stats['pending_submissions'] > 0): ?>
                                    <span class="badge bg-warning text-dark ms-2"><?php echo $stats['pending_submissions']; ?></span>
                                <?php endif; ?>
                            </button>
                        </div>
                        <div class="col-md-3 mb-2">
                            <button class="btn btn-outline-danger w-100" onclick="location.href='my-sessions.php'">
                                <i class="fas fa-video me-2"></i>
                                Mes Sessions
                                <span class="badge bg-danger ms-2"><?php echo $stats['scheduled_sessions']; ?></span>
                            </button>
                        </div>
                        <div class="col-md-3 mb-2">
                            <button class="btn btn-outline-info w-100" onclick="location.href='class-calendar.php'">
                                <i class="fas fa-calendar-week me-2"></i>
                                Calendrier Classes
                                <span class="badge bg-info ms-2"><?php echo count($teacher_grades ?? []); ?></span>
                            </button>
                        </div>
                        <div class="col-md-3 mb-2">
                            <button class="btn btn-outline-success w-100" onclick="location.href='add-lesson.php'">
                                <i class="fas fa-plus-circle me-2"></i>
                                Nouvelle Leçon
                                <span class="badge bg-success ms-2"><?php echo $stats['total_lessons']; ?></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </div>
</main>

<?php
// Include footer template
require_once '../includes/footer.php';
?>
