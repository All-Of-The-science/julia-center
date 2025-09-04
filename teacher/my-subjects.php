<?php
/**
 * Teacher Subject Assignment Display
 * Phase 7B: Teacher Subject Assignment Display
 * This page shows teacher's assigned subjects grouped by grade
 */

// CRITICAL FIX: Include session initialization FIRST
require_once '../session_init.php';

// Include authentication helpers
require_once '../auth.php';

// Require teacher authentication
requireTeacher();

// Include database connection
require_once '../db_connect.php';

// Get teacher information
$teacher_id = getUserId();
$teacher_name = getUsername();

// Initialize variables
$assigned_subjects = [];
$subjects_by_grade = [];
$total_subjects = 0;
$total_modules = 0;
$total_lessons = 0;
$error_message = '';

// Fetch teacher's assigned subjects
try {
    $pdo = getDBConnection();
    
    if ($pdo) {
        // Query teacher_subjects table for assignments with grade and subject information
        $stmt = $pdo->prepare("
            SELECT 
                s.id as subject_id,
                s.name as subject_name,
                s.description,
                s.premium_required,
                s.order_num as subject_order,
                g.id as grade_id,
                g.name as grade_name,
                g.order_num as grade_order,
                ts.assigned_at,
                assigner.username as assigned_by_name,
                -- Count modules for this subject
                (SELECT COUNT(*) FROM modules m WHERE m.subject_id = s.id) as module_count,
                -- Count lessons for this subject
                (SELECT COUNT(*) FROM lessons l 
                 JOIN modules m ON l.module_id = m.id 
                 WHERE m.subject_id = s.id) as lesson_count
            FROM teacher_subjects ts
            JOIN subjects s ON ts.subject_id = s.id
            JOIN grades g ON s.grade_id = g.id
            LEFT JOIN users assigner ON ts.assigned_by = assigner.id
            WHERE ts.teacher_id = ?
            ORDER BY g.order_num, s.order_num
        ");
        
        $stmt->execute([$teacher_id]);
        $assigned_subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Group subjects by grade for better display
        foreach ($assigned_subjects as $subject) {
            $grade_id = $subject['grade_id'];
            $grade_name = $subject['grade_name'];
            
            if (!isset($subjects_by_grade[$grade_id])) {
                $subjects_by_grade[$grade_id] = [
                    'grade_name' => $grade_name,
                    'grade_order' => $subject['grade_order'],
                    'subjects' => []
                ];
            }
            
            $subjects_by_grade[$grade_id]['subjects'][] = $subject;
            
            // Update totals
            $total_modules += (int)$subject['module_count'];
            $total_lessons += (int)$subject['lesson_count'];
        }
        
        $total_subjects = count($assigned_subjects);
        
        // Sort grades by order
        uasort($subjects_by_grade, function($a, $b) {
            return $a['grade_order'] <=> $b['grade_order'];
        });
        
    } else {
        $error_message = "Erreur de connexion à la base de données.";
    }
    
} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération des matières assignées.";
    error_log("Error fetching teacher subjects: " . $e->getMessage());
}

// Set current page for navigation
$current_page = 'subjects';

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

.page-header {
    background: linear-gradient(135deg, var(--teacher-primary) 0%, var(--teacher-secondary) 100%);
    color: white;
    border-radius: 15px;
    padding: 2.5rem;
    margin-bottom: 2rem;
    position: relative;
    overflow: hidden;
}

.page-header::before {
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

.page-title {
    font-size: 2.2rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
    display: flex;
    align-items: center;
}

.page-title i {
    margin-right: 1rem;
    opacity: 0.9;
}

.page-subtitle {
    opacity: 0.85;
    font-size: 1.1rem;
    margin-bottom: 0;
}

.grade-section {
    background: white;
    border-radius: 15px;
    box-shadow: 0 5px 25px rgba(0, 0, 0, 0.08);
    margin-bottom: 2rem;
    overflow: hidden;
    border: 1px solid #e9ecef;
    transition: all 0.3s ease;
}

.grade-section:hover {
    box-shadow: 0 8px 35px rgba(0, 0, 0, 0.12);
    transform: translateY(-2px);
}

.grade-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    padding: 1.5rem 2rem;
    border-bottom: 2px solid var(--teacher-accent);
    position: relative;
}

.grade-header::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 2px;
    background: linear-gradient(90deg, var(--teacher-accent) 0%, transparent 100%);
}

.grade-title {
    font-size: 1.4rem;
    font-weight: 700;
    color: var(--teacher-dark);
    margin-bottom: 0.3rem;
    display: flex;
    align-items: center;
}

.grade-title i {
    color: var(--teacher-primary);
    margin-right: 0.8rem;
    font-size: 1.2rem;
}

.grade-stats {
    color: #6c757d;
    font-size: 0.9rem;
    font-weight: 500;
}

.subject-grid {
    padding: 2rem;
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 1.5rem;
}

.subject-card {
    background: white;
    border: 2px solid #f1f3f4;
    border-radius: 12px;
    padding: 1.5rem;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.subject-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: var(--teacher-primary);
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.3s ease;
}

.subject-card:hover {
    border-color: var(--teacher-primary);
    box-shadow: 0 8px 25px rgba(44, 90, 160, 0.15);
    transform: translateY(-3px);
}

.subject-card:hover::before {
    transform: scaleX(1);
}

.subject-header {
    display: flex;
    justify-content: between;
    align-items: start;
    margin-bottom: 1rem;
}

.subject-name {
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--teacher-dark);
    margin-bottom: 0.3rem;
    flex-grow: 1;
}

.premium-badge {
    background: linear-gradient(135deg, var(--teacher-accent) 0%, #b8941f 100%);
    color: white;
    padding: 0.25rem 0.8rem;
    border-radius: 15px;
    font-size: 0.75rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 0.3rem;
    margin-left: 1rem;
    flex-shrink: 0;
}

.subject-description {
    color: #6c757d;
    font-size: 0.9rem;
    line-height: 1.5;
    margin-bottom: 1.2rem;
}

.subject-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 0.8rem;
    margin-bottom: 1.2rem;
}

.meta-item {
    display: flex;
    align-items: center;
    color: #6c757d;
    font-size: 0.85rem;
    font-weight: 500;
}

.meta-item i {
    color: var(--teacher-primary);
    margin-right: 0.4rem;
    width: 16px;
    text-align: center;
}

.subject-actions {
    display: flex;
    gap: 0.8rem;
    margin-top: auto;
}

.btn-subject {
    flex: 1;
    padding: 0.7rem 1rem;
    border-radius: 8px;
    border: none;
    font-weight: 600;
    font-size: 0.85rem;
    text-decoration: none;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    transition: all 0.3s ease;
    cursor: pointer;
}

.btn-primary-subject {
    background: var(--teacher-primary);
    color: white;
}

.btn-primary-subject:hover {
    background: var(--teacher-secondary);
    color: white;
    transform: translateY(-1px);
}

.btn-outline-subject {
    background: white;
    color: var(--teacher-primary);
    border: 2px solid var(--teacher-primary);
}

.btn-outline-subject:hover {
    background: var(--teacher-primary);
    color: white;
}

.empty-state {
    text-align: center;
    padding: 3rem 2rem;
    color: #6c757d;
}

.empty-state i {
    font-size: 4rem;
    color: #dee2e6;
    margin-bottom: 1.5rem;
}

.empty-state h3 {
    color: var(--teacher-dark);
    font-weight: 600;
    margin-bottom: 1rem;
}

.empty-state p {
    font-size: 1rem;
    line-height: 1.6;
    margin-bottom: 2rem;
}

.btn-contact-admin {
    background: var(--teacher-info);
    color: white;
    padding: 0.8rem 2rem;
    border-radius: 25px;
    text-decoration: none;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    transition: all 0.3s ease;
}

.btn-contact-admin:hover {
    background: #138496;
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(23, 162, 184, 0.3);
}

@media (max-width: 768px) {
    .page-header {
        padding: 1.5rem;
        text-align: center;
    }
    
    .page-title {
        font-size: 1.8rem;
        justify-content: center;
    }
    
    .grade-header {
        padding: 1rem 1.5rem;
    }
    
    .subject-grid {
        padding: 1.5rem;
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .subject-card {
        padding: 1.2rem;
    }
    
    .subject-actions {
        flex-direction: column;
    }
}

@media (max-width: 576px) {
    .premium-badge {
        margin-left: 0;
        margin-top: 0.5rem;
        align-self: flex-start;
    }
    
    .subject-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .subject-meta {
        flex-direction: column;
        gap: 0.5rem;
    }
}
</style>

<main class="container-fluid py-4">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-book-open me-2"></i>Mes Matières Assignées
            </h1>
            <p class="page-subtitle">Gérez vos matières et consultez les modules par classe</p>
            <small class="text-muted">
                Professeur: <strong><?php echo htmlspecialchars($teacher_name); ?></strong> | 
                <i class="fas fa-calendar-alt me-1"></i><?php echo date('d/m/Y H:i'); ?>
            </small>
        </div>

        <!-- Quick Stats -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="stats-card">
                    <div class="text-primary mb-3">
                        <i class="fas fa-book fa-2x"></i>
                    </div>
                    <h5 class="text-muted">Matières Assignées</h5>
                    <h2 class="text-primary mb-0"><?php echo number_format($total_subjects); ?></h2>
                    <small class="text-muted">Toutes classes confondues</small>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card">
                    <div class="text-success mb-3">
                        <i class="fas fa-layer-group fa-2x"></i>
                    </div>
                    <h5 class="text-muted">Modules Créés</h5>
                    <h2 class="text-success mb-0"><?php echo number_format($total_modules); ?></h2>
                    <small class="text-muted">Modules disponibles</small>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card">
                    <div class="text-info mb-3">
                        <i class="fas fa-play-circle fa-2x"></i>
                    </div>
                    <h5 class="text-muted">Leçons Créées</h5>
                    <h2 class="text-info mb-0"><?php echo number_format($total_lessons); ?></h2>
                    <small class="text-muted">Contenu pédagogique</small>
                </div>
            </div>
        </div>

        <?php if ($error_message): ?>
            <!-- Error Message -->
            <div class="alert alert-danger" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($assigned_subjects)): ?>
            <!-- No Subjects Assigned -->
            <div class="subjects-section">
                <div class="text-center py-5">
                    <div class="text-muted mb-4">
                        <i class="fas fa-book-open fa-4x"></i>
                    </div>
                    <h4 class="text-muted mb-3">Aucune matière assignée</h4>
                    <p class="text-muted mb-4">
                        Vous n'avez actuellement aucune matière assignée. 
                        Contactez un administrateur pour obtenir des affectations.
                    </p>
                    <a href="../index.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-home me-2"></i>
                        Retour à l'accueil
                    </a>
                </div>
            </div>
        <?php else: ?>
            <!-- Display Subjects Grouped by Grade -->
            <?php foreach ($subjects_by_grade as $grade_id => $grade_data): ?>
                <div class="subjects-section">
                    <h2 class="section-title">
                        <i class="fas fa-graduation-cap me-2"></i>
                        <?php echo htmlspecialchars($grade_data['grade_name']); ?>
                        <span class="badge bg-secondary ms-2"><?php echo count($grade_data['subjects']); ?> matière(s)</span>
                    </h2>

                    <div class="row">
                        <?php foreach ($grade_data['subjects'] as $subject): ?>
                            <div class="col-lg-6 col-xl-4 mb-4">
                                <div class="subject-card">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <h5 class="text-primary mb-0">
                                            <i class="fas fa-book me-2"></i>
                                            <?php echo htmlspecialchars($subject['subject_name']); ?>
                                        </h5>
                                        <?php if ($subject['premium_required']): ?>
                                            <span class="badge bg-warning text-dark">
                                                <i class="fas fa-crown me-1"></i>Premium
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-success">
                                                <i class="fas fa-unlock me-1"></i>Gratuit
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <p class="text-muted mb-3">
                                        <?php echo htmlspecialchars($subject['description'] ?: 'Aucune description disponible.'); ?>
                                    </p>
                                    
                                    <!-- Subject Statistics -->
                                    <div class="row text-center mb-3">
                                        <div class="col-6">
                                            <div class="text-primary">
                                                <i class="fas fa-layer-group"></i>
                                            </div>
                                            <small class="text-muted d-block">Modules</small>
                                            <strong class="text-primary"><?php echo $subject['module_count']; ?></strong>
                                        </div>
                                        <div class="col-6">
                                            <div class="text-success">
                                                <i class="fas fa-play-circle"></i>
                                            </div>
                                            <small class="text-muted d-block">Leçons</small>
                                            <strong class="text-success"><?php echo $subject['lesson_count']; ?></strong>
                                        </div>
                                    </div>

                                    <!-- Assignment Information -->
                                    <div class="text-muted small mb-3">
                                        <i class="fas fa-calendar-plus me-1"></i>
                                        Assigné le: <?php echo date('d/m/Y', strtotime($subject['assigned_at'])); ?>
                                        <?php if ($subject['assigned_by_name']): ?>
                                            <br>
                                            <i class="fas fa-user-shield me-1"></i>
                                            Par: <?php echo htmlspecialchars($subject['assigned_by_name']); ?>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Action Buttons -->
                                    <div class="d-flex gap-2">
                                        <a href="modules.php?subject_id=<?php echo $subject['subject_id']; ?>" 
                                           class="btn btn-primary btn-sm flex-fill">
                                            <i class="fas fa-eye me-1"></i>Voir Modules
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <!-- Quick Actions -->
            <div class="subjects-section">
                <h2 class="section-title">
                    <i class="fas fa-bolt me-2"></i>Actions Rapides
                </h2>
                <div class="row">
                    <div class="col-md-3 mb-2">
                        <a href="add-lesson.php" class="btn btn-outline-primary w-100">
                            <i class="fas fa-plus-circle me-2"></i>Nouvelle Leçon
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="my-lessons.php" class="btn btn-outline-success w-100">
                            <i class="fas fa-list me-2"></i>Mes Leçons
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="schedule-session.php" class="btn btn-outline-info w-100">
                            <i class="fas fa-video me-2"></i>Séance Live
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="index.php" class="btn btn-outline-warning w-100">
                            <i class="fas fa-tachometer-alt me-2"></i>Tableau de Bord
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php
// Include footer template
require_once '../includes/footer.php';
?>

