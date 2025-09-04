<?php
// CRITICAL FIX: Include session initialization FIRST
require_once '../session_init.php';

require_once '../config.php';
require_once '../auth.php';

// Check if user is logged in and is a teacher
if (!isLoggedIn() || getUserRole() !== 'teacher') {
    header('Location: ../login.php');
    exit;
}

$teacher_id = getUserId();
$current_page = 'sessions';

// Initialize variables
$upcoming_sessions = [];
$past_sessions = [];
$teacher_subjects = [];
$error_message = null;

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get teacher's sessions with subject and grade information
    $sessions_query = "
        SELECT 
            ls.id,
            ls.title,
            ls.description,
            ls.session_datetime,
            ls.meeting_link,
            ls.recording_url,
            ls.pdf_path,
            s.name as subject_name,
            g.name as grade_name,
            COUNT(DISTINCT n.id) as notification_count
        FROM live_sessions ls
        JOIN subjects s ON ls.subject_id = s.id
        JOIN grades g ON s.grade_id = g.id
        LEFT JOIN notifications n ON n.related_id = ls.id AND n.is_read = 0 AND n.type IN ('live_session_scheduled', 'live_session_reminder')
        WHERE ls.teacher_id = ?
        GROUP BY ls.id
        ORDER BY ls.session_datetime DESC
    ";
    
    $stmt = $pdo->prepare($sessions_query);
    $stmt->execute([$teacher_id]);
    $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Separate upcoming and past sessions
    $now = date('Y-m-d H:i:s');
    
    foreach ($sessions as $session) {
        if ($session['session_datetime'] > $now) {
            $upcoming_sessions[] = $session;
        } else {
            $past_sessions[] = $session;
        }
    }
    
    // Get teacher's subjects for the create session button
    $subjects_query = "
        SELECT s.id, s.name, g.name as grade_name
        FROM teacher_subjects ts
        JOIN subjects s ON ts.subject_id = s.id
        JOIN grades g ON s.grade_id = g.id
        WHERE ts.teacher_id = ?
        ORDER BY g.name, s.name
    ";
    
    $stmt = $pdo->prepare($subjects_query);
    $stmt->execute([$teacher_id]);
    $teacher_subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Teacher Sessions Error: " . $e->getMessage());
    $error_message = "Erreur lors du chargement des sessions. Détails: " . $e->getMessage();
}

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

.sessions-section {
    background: white;
    border-radius: 15px;
    box-shadow: 0 5px 25px rgba(0, 0, 0, 0.08);
    margin-bottom: 2rem;
    overflow: hidden;
    border: 1px solid #e9ecef;
}

.section-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    padding: 1.5rem 2rem;
    border-bottom: 2px solid var(--teacher-accent);
    position: relative;
}

.section-header::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 2px;
    background: linear-gradient(90deg, var(--teacher-accent) 0%, transparent 100%);
}

.section-title {
    font-size: 1.4rem;
    font-weight: 700;
    color: var(--teacher-dark);
    margin-bottom: 0.3rem;
    display: flex;
    align-items: center;
}

.section-title i {
    color: var(--teacher-primary);
    margin-right: 0.8rem;
    font-size: 1.2rem;
}

.section-subtitle {
    color: #6c757d;
    font-size: 0.9rem;
    font-weight: 500;
    margin-bottom: 0;
}

.sessions-list {
    padding: 2rem;
}

.session-card {
    background: white;
    border: 2px solid #f1f3f4;
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.session-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: var(--teacher-info);
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.3s ease;
}

.session-card.upcoming::before {
    background: var(--teacher-success);
}

.session-card.live::before {
    background: var(--teacher-danger);
}

.session-card.past::before {
    background: #6c757d;
}

.session-card:hover {
    border-color: var(--teacher-primary);
    box-shadow: 0 8px 25px rgba(44, 90, 160, 0.15);
    transform: translateY(-3px);
}

.session-card:hover::before {
    transform: scaleX(1);
}

.session-header {
    display: flex;
    justify-content: space-between;
    align-items: start;
    margin-bottom: 1rem;
}

.session-info {
    flex-grow: 1;
}

.session-title {
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--teacher-dark);
    margin-bottom: 0.5rem;
}

.session-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 1rem;
    margin-bottom: 0.8rem;
}

.meta-item {
    display: flex;
    align-items: center;
    color: #6c757d;
    font-size: 0.9rem;
    font-weight: 500;
}

.meta-item i {
    color: var(--teacher-primary);
    margin-right: 0.5rem;
    width: 16px;
    text-align: center;
}

.session-description {
    color: #6c757d;
    font-size: 0.95rem;
    line-height: 1.5;
    margin-bottom: 1rem;
}

.session-status {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1rem;
}

.status-badge {
    padding: 0.4rem 0.8rem;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.75rem;
    letter-spacing: 0.3px;
    display: flex;
    align-items: center;
    gap: 0.3rem;
}

.badge-upcoming {
    background: linear-gradient(135deg, var(--teacher-success) 0%, #20c997 100%);
    color: white;
}

.badge-live {
    background: linear-gradient(135deg, var(--teacher-danger) 0%, #ff6b6b 100%);
    color: white;
    animation: pulse 2s infinite;
}

.badge-past {
    background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
    color: white;
}

@keyframes pulse {
    0% {
        box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.4);
    }
    70% {
        box-shadow: 0 0 0 10px rgba(220, 53, 69, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(220, 53, 69, 0);
    }
}

.premium-indicator {
    background: linear-gradient(135deg, var(--teacher-accent) 0%, #b8941f 100%);
    color: white;
    padding: 0.25rem 0.8rem;
    border-radius: 15px;
    font-size: 0.75rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 0.3rem;
}

.session-actions {
    display: flex;
    gap: 0.8rem;
    flex-wrap: wrap;
}

.btn-session {
    padding: 0.6rem 1.2rem;
    border-radius: 8px;
    border: none;
    font-weight: 600;
    font-size: 0.85rem;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    transition: all 0.3s ease;
    cursor: pointer;
    white-space: nowrap;
}

.btn-primary-session {
    background: var(--teacher-primary);
    color: white;
}

.btn-primary-session:hover {
    background: var(--teacher-secondary);
    color: white;
    transform: translateY(-1px);
}

.btn-success-session {
    background: var(--teacher-success);
    color: white;
}

.btn-success-session:hover {
    background: #218838;
    color: white;
    transform: translateY(-1px);
}

.btn-info-session {
    background: var(--teacher-info);
    color: white;
}

.btn-info-session:hover {
    background: #138496;
    color: white;
    transform: translateY(-1px);
}

.btn-outline-session {
    background: white;
    color: var(--teacher-primary);
    border: 2px solid var(--teacher-primary);
}

.btn-outline-session:hover {
    background: var(--teacher-primary);
    color: white;
}

.empty-state {
    text-align: center;
    padding: 4rem 2rem;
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

.btn-create-session {
    background: var(--teacher-success);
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

.btn-create-session:hover {
    background: #218838;
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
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
    
    .section-header {
        padding: 1rem 1.5rem;
    }
    
    .sessions-list {
        padding: 1.5rem;
    }
    
    .session-card {
        padding: 1.2rem;
    }
    
    .session-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }
    
    .session-meta {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .session-actions {
        justify-content: flex-start;
    }
}

@media (max-width: 576px) {
    .session-actions {
        flex-direction: column;
        width: 100%;
    }
    
    .btn-session {
        justify-content: center;
        width: 100%;
    }
    
    .session-status {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.5rem;
    }
}
</style>

<main class="container-fluid py-4">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-video me-2"></i>Mes Sessions Live
            </h1>
            <p class="page-subtitle">Gérez vos sessions en direct et planifiez de nouvelles sessions pour vos étudiants</p>
        </div>

        <!-- Create Session Card -->
        <div class="create-session-card">
            <h3><i class="fas fa-plus-circle me-2"></i>Créer une nouvelle session</h3>
            <p>Planifiez une nouvelle session live pour vos étudiants</p>
            <a href="schedule-session.php" class="btn-create">
                <i class="fas fa-calendar-plus me-2"></i>Programmer une session
            </a>
        </div>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <!-- Upcoming Sessions -->
        <div class="sessions-section">
            <h2 class="section-title">
                <i class="fas fa-clock me-2"></i>Sessions à venir 
                <span class="upcoming-badge"><?php echo count($upcoming_sessions); ?></span>
            </h2>
            
            <?php if (empty($upcoming_sessions)): ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-times"></i>
                    <h4>Aucune session à venir</h4>
                    <p>Vous n'avez pas de sessions programmées pour le moment.</p>
                    <a href="schedule-session.php" class="btn btn-primary mt-3">
                        <i class="fas fa-plus me-2"></i>Créer une session
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($upcoming_sessions as $session): ?>
                    <?php
                        $session_datetime = new DateTime($session['session_datetime']);
                        $now = new DateTime();
                        $is_soon = $session_datetime->getTimestamp() - $now->getTimestamp() <= 900; // 15 minutes
                    ?>
                    <div class="session-card">
                        <div class="session-title">
                            <?php echo htmlspecialchars($session['title']); ?>
                        </div>
                        
                        <div class="session-meta">
                            <div class="meta-item">
                                <i class="fas fa-book"></i>
                                <?php echo htmlspecialchars($session['subject_name'] . ' - ' . $session['grade_name']); ?>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-calendar"></i>
                                <?php echo $session_datetime->format('d/m/Y'); ?>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-clock"></i>
                                <?php echo $session_datetime->format('H:i'); ?>
                            </div>
                            <?php if ($session['notification_count'] > 0): ?>
                                <div class="meta-item">
                                    <i class="fas fa-bell"></i>
                                    <?php echo $session['notification_count']; ?> notifications
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <?php if (!empty($session['description'])): ?>
                            <div class="session-description">
                                <?php echo nl2br(htmlspecialchars($session['description'])); ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="session-actions">
                            <?php if ($is_soon && !empty($session['meeting_link'])): ?>
                                <a href="<?php echo htmlspecialchars($session['meeting_link']); ?>" target="_blank" class="btn-action btn-success">
                                    <i class="fas fa-video"></i>Démarrer la session
                                </a>
                            <?php endif; ?>
                            
                            <a href="schedule-session.php?edit=<?php echo $session['id']; ?>" class="btn-action btn-warning">
                                <i class="fas fa-edit"></i>Modifier
                            </a>
                            
                            <?php if (!empty($session['pdf_path'])): ?>
                                <a href="../uploads/recordings/<?php echo htmlspecialchars($session['pdf_path']); ?>" target="_blank" class="btn-action btn-info">
                                    <i class="fas fa-file-pdf"></i>PDF
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Past Sessions -->
        <div class="sessions-section">
            <h2 class="section-title">
                <i class="fas fa-history me-2"></i>Sessions passées 
                <span class="past-badge"><?php echo count($past_sessions); ?></span>
            </h2>
            
            <?php if (empty($past_sessions)): ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-check"></i>
                    <h4>Aucune session passée</h4>
                    <p>Vos sessions terminées apparaîtront ici.</p>
                </div>
            <?php else: ?>
                <?php foreach (array_slice($past_sessions, 0, 10) as $session): ?>
                    <?php $session_datetime = new DateTime($session['session_datetime']); ?>
                    <div class="session-card">
                        <div class="session-title">
                            <?php echo htmlspecialchars($session['title']); ?>
                        </div>
                        
                        <div class="session-meta">
                            <div class="meta-item">
                                <i class="fas fa-book"></i>
                                <?php echo htmlspecialchars($session['subject_name'] . ' - ' . $session['grade_name']); ?>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-calendar"></i>
                                <?php echo $session_datetime->format('d/m/Y'); ?>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-clock"></i>
                                <?php echo $session_datetime->format('H:i'); ?>
                            </div>
                        </div>
                        
                        <?php if (!empty($session['description'])): ?>
                            <div class="session-description">
                                <?php echo nl2br(htmlspecialchars($session['description'])); ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="session-actions">
                            <?php if (!empty($session['recording_url'])): ?>
                                <a href="<?php echo htmlspecialchars($session['recording_url']); ?>" target="_blank" class="btn-action btn-primary">
                                    <i class="fas fa-play"></i>Voir l'enregistrement
                                </a>
                            <?php else: ?>
                                <a href="upload-recording.php?session_id=<?php echo $session['id']; ?>" class="btn-action btn-warning">
                                    <i class="fas fa-upload"></i>Ajouter enregistrement
                                </a>
                            <?php endif; ?>
                            
                            <?php if (!empty($session['pdf_path'])): ?>
                                <a href="../uploads/recordings/<?php echo htmlspecialchars($session['pdf_path']); ?>" target="_blank" class="btn-action btn-info">
                                    <i class="fas fa-file-pdf"></i>PDF
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <?php if (count($past_sessions) > 10): ?>
                    <div class="text-center mt-3">
                        <p class="text-muted">Affichage des 10 dernières sessions passées. Total: <?php echo count($past_sessions); ?></p>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php
// Include footer template
require_once '../includes/footer.php';
?>