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
$current_page = 'calendar';

// Get selected grade or default to first assigned grade
$selected_grade_id = isset($_GET['grade_id']) ? (int)$_GET['grade_id'] : null;

// Initialize variables
$teacher_grades = [];
$sessions = [];
$selected_grade_name = '';
$error_message = null;

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get all grades that the teacher is assigned to
    $grades_query = "
        SELECT DISTINCT g.id, g.name
        FROM teacher_subjects ts
        JOIN subjects s ON ts.subject_id = s.id
        JOIN grades g ON s.grade_id = g.id
        WHERE ts.teacher_id = ?
        ORDER BY g.name
    ";
    
    $stmt = $pdo->prepare($grades_query);
    $stmt->execute([$teacher_id]);
    $teacher_grades = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // If no grade selected, use first one
    if (!$selected_grade_id && !empty($teacher_grades)) {
        $selected_grade_id = $teacher_grades[0]['id'];
    }
    
    $selected_grade_name = '';
    foreach ($teacher_grades as $grade) {
        if ($grade['id'] == $selected_grade_id) {
            $selected_grade_name = $grade['name'];
            break;
        }
    }
    
    // Get current week or specified week
    $week_offset = isset($_GET['week']) ? (int)$_GET['week'] : 0;
    $current_date = new DateTime();
    $current_date->modify($week_offset . ' weeks');
    
    // Get the start of the week (Monday)
    $start_of_week = clone $current_date;
    $start_of_week->modify('Monday this week');
    
    // Generate the 7 days of the week
    $week_days = [];
    for ($i = 0; $i < 7; $i++) {
        $day = clone $start_of_week;
        $day->modify("+$i days");
        $week_days[] = $day;
    }
    
    // Get sessions for the selected grade and week
    $sessions = [];
    if ($selected_grade_id) {
        $start_date = $start_of_week->format('Y-m-d 00:00:00');
        $end_date = clone $start_of_week;
        $end_date->modify('+6 days 23:59:59');
        $end_date_str = $end_date->format('Y-m-d 23:59:59');
        
        $sessions_query = "
            SELECT 
                ls.id,
                ls.title,
                ls.description,
                ls.session_datetime,
                ls.meeting_link,
                s.name as subject_name,
                s.premium_required,
                u.username as teacher_name,
                g.name as grade_name
            FROM live_sessions ls
            JOIN subjects s ON ls.subject_id = s.id
            JOIN grades g ON s.grade_id = g.id
            JOIN users u ON ls.teacher_id = u.id
            WHERE g.id = ? 
            AND ls.session_datetime BETWEEN ? AND ?
            ORDER BY ls.session_datetime
        ";
        
        $stmt = $pdo->prepare($sessions_query);
        $stmt->execute([$selected_grade_id, $start_date, $end_date_str]);
        $sessions_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Organize sessions by day and hour
        foreach ($sessions_data as $session) {
            $session_datetime = new DateTime($session['session_datetime']);
            $day_key = $session_datetime->format('Y-m-d');
            $hour = (int)$session_datetime->format('H');
            
            if (!isset($sessions[$day_key])) {
                $sessions[$day_key] = [];
            }
            if (!isset($sessions[$day_key][$hour])) {
                $sessions[$day_key][$hour] = [];
            }
            $sessions[$day_key][$hour][] = $session;
        }
    }
    
} catch (PDOException $e) {
    error_log("Teacher Class Calendar Error: " . $e->getMessage());
    $error_message = "Erreur lors du chargement du calendrier";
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

.calendar-controls {
    background-color: #fff;
    border: 1px solid var(--julia-border-color);
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.07);
    padding: 24px;
    margin-bottom: 32px;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 32px;
    flex-wrap: wrap;
}

.grade-selector {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.grade-selector label {
    font-weight: 600;
    color: var(--teacher-dark);
    display: flex;
    align-items: center;
    margin-bottom: 0;
    white-space: nowrap;
}

.grade-selector label i {
    color: var(--teacher-primary);
    margin-right: 0.5rem;
}

.form-select {
    border: 2px solid #e9ecef;
    border-radius: 8px;
    padding: 0.6rem 1rem;
    font-weight: 500;
    transition: all 0.3s ease;
    min-width: 200px;
}

.form-select:focus {
    border-color: var(--teacher-primary);
    box-shadow: 0 0 0 0.2rem rgba(44, 90, 160, 0.25);
}

.week-navigation {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.week-nav-btn {
    background: white;
    border: 2px solid #e9ecef;
    color: var(--teacher-primary);
    padding: 0.6rem 1rem;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.week-nav-btn:hover {
    background: var(--teacher-primary);
    border-color: var(--teacher-primary);
    color: white;
}

.current-week {
    background: linear-gradient(135deg, var(--teacher-accent) 0%, #b8941f 100%);
    color: white;
    padding: 0.6rem 1.5rem;
    border-radius: 8px;
    font-weight: 600;
    text-align: center;
    min-width: 200px;
}

.calendar-container {
    background-color: #fff;
    border: 1px solid var(--julia-border-color);
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.07);
    overflow: hidden;
    margin-bottom: 32px;
    transition: all 0.3s ease;
}

.calendar-grid {
    display: grid;
    grid-template-columns: 100px repeat(7, 1fr);
    gap: 0;
    min-height: 600px;
}

.time-header {
    background: linear-gradient(135deg, var(--teacher-primary) 0%, var(--teacher-secondary) 100%);
    color: white;
    padding: 1rem;
    font-weight: 700;
    text-align: center;
    display: flex;
    align-items: center;
    justify-content: center;
    position: sticky;
    top: 0;
    z-index: 10;
}

.day-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    color: var(--teacher-dark);
    padding: 1rem;
    text-align: center;
    font-weight: 600;
    border-bottom: 2px solid var(--teacher-accent);
    position: sticky;
    top: 0;
    z-index: 5;
}

.day-header.today {
    background: linear-gradient(135deg, var(--teacher-accent) 0%, #b8941f 100%);
    color: white;
}

.day-name {
    display: block;
    font-size: 1rem;
    margin-bottom: 0.3rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.day-date {
    display: block;
    font-size: 1.1rem;
    font-weight: 700;
}

.time-slot {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    color: var(--teacher-dark);
    padding: 0.8rem;
    text-align: center;
    font-weight: 600;
    font-size: 0.9rem;
    border-bottom: 1px solid #dee2e6;
    display: flex;
    align-items: center;
    justify-content: center;
}

.session-cell {
    background: #fafbfc;
    border-bottom: 1px solid #dee2e6;
    border-right: 1px solid #dee2e6;
    padding: 0.5rem;
    min-height: 60px;
    transition: all 0.3s ease;
    position: relative;
}

.session-cell:hover {
    background: #f1f3f4;
}

.session-item {
    background-color: #fff;
    border: 1px solid var(--julia-border-color);
    border-radius: 8px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.07);
    padding: 0.6rem;
    margin-bottom: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
    position: relative;
}

.session-item:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
}

.session-item.session-premium {
    border-color: var(--teacher-accent);
    background: linear-gradient(135deg, #fffbf0 0%, #fff8e1 100%);
}

.session-item.session-premium:hover {
    border-color: var(--teacher-accent);
    box-shadow: 0 4px 15px rgba(212, 175, 55, 0.3);
}

.premium-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background: linear-gradient(135deg, var(--teacher-accent) 0%, #b8941f 100%);
    color: white;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.7rem;
    font-weight: 700;
    border: 2px solid white;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
}

.session-title {
    font-size: 0.8rem;
    font-weight: 700;
    color: var(--teacher-dark);
    margin-bottom: 0.3rem;
    line-height: 1.2;
}

.session-subject {
    font-size: 0.7rem;
    color: var(--teacher-primary);
    font-weight: 600;
    margin-bottom: 0.2rem;
}

.session-teacher {
    font-size: 0.65rem;
    color: #6c757d;
    font-weight: 500;
}

.calendar-legend {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    padding: 1.5rem 2rem;
    display: flex;
    justify-content: center;
    gap: 2rem;
    flex-wrap: wrap;
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.9rem;
    font-weight: 500;
    color: var(--teacher-dark);
}

.legend-color {
    width: 20px;
    height: 20px;
    border-radius: 4px;
    border: 2px solid #dee2e6;
}

.legend-free {
    background: white;
}

.legend-premium {
    background: linear-gradient(135deg, var(--teacher-accent) 0%, #b8941f 100%);
    border-color: var(--teacher-accent);
}

.empty-calendar {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 400px;
    text-align: center;
    color: #6c757d;
}

.empty-calendar i {
    font-size: 4rem;
    color: #dee2e6;
    margin-bottom: 1rem;
}

.empty-calendar h4 {
    color: var(--teacher-dark);
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.empty-calendar p {
    font-size: 1rem;
    margin-bottom: 0;
}

@media (max-width: 1200px) {
    .calendar-grid {
        grid-template-columns: 80px repeat(7, 1fr);
    }
    
    .time-header,
    .time-slot {
        padding: 0.6rem 0.3rem;
        font-size: 0.8rem;
    }
}

@media (max-width: 992px) {
    .page-header {
        padding: 1.5rem;
        text-align: center;
    }
    
    .page-title {
        font-size: 1.8rem;
        justify-content: center;
    }
    
    .calendar-controls {
        flex-direction: column;
        align-items: stretch;
        gap: 1.5rem;
    }
    
    .grade-selector,
    .week-navigation {
        justify-content: center;
    }
    
    .form-select {
        min-width: 100%;
    }
    
    .current-week {
        min-width: 100%;
    }
}

@media (max-width: 768px) {
    .calendar-grid {
        grid-template-columns: 60px repeat(7, 1fr);
        font-size: 0.8rem;
    }
    
    .session-item {
        padding: 0.4rem;
    }
    
    .session-title {
        font-size: 0.7rem;
    }
    
    .session-subject,
    .session-teacher {
        font-size: 0.6rem;
    }
    
    .calendar-legend {
        padding: 1rem;
        gap: 1rem;
    }
    
    .legend-item {
        font-size: 0.8rem;
    }
}

@media (max-width: 576px) {
    .calendar-controls {
        padding: 1.5rem;
    }
    
    .week-navigation {
        flex-direction: column;
        gap: 0.8rem;
    }
    
    .calendar-grid {
        display: block;
    }
    
    .time-header,
    .day-header {
        position: relative;
    }
    
    .session-cell {
        min-height: 80px;
        padding: 0.8rem;
    }
}
</style>

<main class="container-fluid py-4">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-calendar-week me-2"></i>Calendrier des Classes
            </h1>
            <p class="page-subtitle">Visualisez le calendrier des sessions pour chaque classe de vos matières</p>
        </div>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($teacher_grades)): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-circle me-2"></i>
                <strong>Aucune matière assignée</strong><br>
                Vous n'êtes assigné à aucune matière pour le moment. Contactez l'administration.
            </div>
        <?php else: ?>
            <!-- Calendar Controls -->
            <div class="calendar-controls">
                <div class="grade-selector">
                    <label for="gradeSelect"><i class="fas fa-graduation-cap me-2"></i>Classe:</label>
                    <select id="gradeSelect" class="form-select" onchange="changeGrade()">
                        <?php foreach ($teacher_grades as $grade): ?>
                            <option value="<?php echo $grade['id']; ?>" <?php echo $grade['id'] == $selected_grade_id ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($grade['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="week-navigation">
                    <a href="?grade_id=<?php echo $selected_grade_id; ?>&week=<?php echo $week_offset - 1; ?>" class="week-nav-btn">
                        <i class="fas fa-chevron-left"></i> Précédent
                    </a>
                    
                    <div class="current-week">
                        <?php 
                        $start_week = clone $start_of_week;
                        $end_week = clone $start_of_week;
                        $end_week->modify('+6 days');
                        echo $start_week->format('d M') . ' - ' . $end_week->format('d M Y');
                        ?>
                    </div>
                    
                    <a href="?grade_id=<?php echo $selected_grade_id; ?>&week=<?php echo $week_offset + 1; ?>" class="week-nav-btn">
                        Suivant <i class="fas fa-chevron-right"></i>
                    </a>
                </div>

                <?php if ($week_offset != 0): ?>
                    <a href="?grade_id=<?php echo $selected_grade_id; ?>" class="week-nav-btn" style="background: var(--gold-color);">
                        <i class="fas fa-home"></i> Aujourd'hui
                    </a>
                <?php endif; ?>
            </div>

            <!-- Calendar -->
            <div class="calendar-container">
                <?php if ($selected_grade_id): ?>
                    <div class="calendar-grid">
                        <!-- Header row -->
                        <div class="time-header">Heure</div>
                        <?php foreach ($week_days as $day): ?>
                            <div class="day-header <?php echo $day->format('Y-m-d') === date('Y-m-d') ? 'today' : ''; ?>">
                                <span class="day-name"><?php echo ucfirst($day->format('D')); ?></span>
                                <span class="day-date"><?php echo $day->format('d/m'); ?></span>
                            </div>
                        <?php endforeach; ?>
                        
                        <!-- Time slots and sessions -->
                        <?php for ($hour = 7; $hour <= 23; $hour++): ?>
                            <div class="time-slot">
                                <?php echo sprintf('%02d:00', $hour); ?>
                            </div>
                            
                            <?php foreach ($week_days as $day): ?>
                                <div class="session-cell">
                                    <?php
                                    $day_key = $day->format('Y-m-d');
                                    if (isset($sessions[$day_key][$hour])): 
                                        foreach ($sessions[$day_key][$hour] as $session):
                                            $is_premium_session = $session['premium_required'];
                                            $session_datetime = new DateTime($session['session_datetime']);
                                    ?>
                                        <div class="session-item <?php echo $is_premium_session ? 'session-premium' : ''; ?>" 
                                             onclick="showSessionDetails(<?php echo htmlspecialchars(json_encode($session)); ?>)">
                                            
                                            <?php if ($is_premium_session): ?>
                                                <div class="premium-badge">★</div>
                                            <?php endif; ?>
                                            
                                            <div class="session-title">
                                                <?php echo htmlspecialchars($session['title']); ?>
                                            </div>
                                            <div class="session-subject">
                                                <?php echo htmlspecialchars($session['subject_name']); ?>
                                            </div>
                                            <div class="session-teacher">
                                                Prof. <?php echo htmlspecialchars($session['teacher_name']); ?>
                                            </div>
                                        </div>
                                    <?php 
                                        endforeach; 
                                    endif; 
                                    ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endfor; ?>
                    </div>

                    <!-- Legend -->
                    <div class="calendar-legend">
                        <div class="legend-item">
                            <div class="legend-color legend-free"></div>
                            <span>Sessions gratuites</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color legend-premium"></div>
                            <span>Sessions premium ★</span>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="empty-calendar">
                        <div>
                            <i class="fas fa-calendar-times"></i>
                            <h4>Sélectionnez une classe</h4>
                            <p>Choisissez une classe dans le menu déroulant pour voir son calendrier.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

    <!-- Session Details Modal -->
    <div class="modal fade" id="sessionModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-video me-2"></i>Détails de la session
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="sessionModalContent">
                    <!-- Content will be populated by JavaScript -->
                </div>
                <div class="modal-footer" id="sessionModalActions">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function changeGrade() {
            const gradeSelect = document.getElementById('gradeSelect');
            const selectedGradeId = gradeSelect.value;
            const currentWeek = <?php echo $week_offset; ?>;
            
            if (selectedGradeId) {
                window.location.href = `?grade_id=${selectedGradeId}&week=${currentWeek}`;
            }
        }

        function showSessionDetails(session) {
            const modal = new bootstrap.Modal(document.getElementById('sessionModal'));
            const modalContent = document.getElementById('sessionModalContent');
            const modalActions = document.getElementById('sessionModalActions');
            
            // Parse session datetime
            const sessionDate = new Date(session.session_datetime);
            const now = new Date();
            
            // Build content
            let content = `
                <div class="row">
                    <div class="col-md-8">
                        <h4>${session.title}</h4>
                        <div class="mb-3">
                            <p class="mb-2"><i class="fas fa-book text-primary me-2"></i><strong>Matière:</strong> ${session.subject_name}</p>
                            <p class="mb-2"><i class="fas fa-calendar text-primary me-2"></i><strong>Date:</strong> ${sessionDate.toLocaleDateString('fr-FR')}</p>
                            <p class="mb-2"><i class="fas fa-clock text-primary me-2"></i><strong>Heure:</strong> ${sessionDate.toLocaleTimeString('fr-FR', {hour: '2-digit', minute: '2-digit'})}</p>
                            <p class="mb-2"><i class="fas fa-user text-primary me-2"></i><strong>Professeur:</strong> ${session.teacher_name}</p>
                            <p class="mb-2"><i class="fas fa-graduation-cap text-primary me-2"></i><strong>Classe:</strong> ${session.grade_name}</p>
                        </div>
            `;
            
            if (session.description) {
                content += `
                    <div class="mb-3">
                        <h6><i class="fas fa-info-circle text-primary me-2"></i>Description:</h6>
                        <p class="text-muted">${session.description.replace(/\n/g, '<br>')}</p>
                    </div>
                `;
            }
            
            if (session.premium_required) {
                content += `
                    <div class="alert alert-warning border-0">
                        <i class="fas fa-star me-2"></i>
                        <strong>Session Premium</strong><br>
                        Cette session est réservée aux étudiants premium.
                    </div>
                `;
            }
            
            content += '</div>';
            
            // Add session status
            const timeDiff = sessionDate.getTime() - now.getTime();
            const minutesDiff = Math.floor(timeDiff / (1000 * 60));
            
            content += '<div class="col-md-4">';
            
            if (minutesDiff > 15) {
                content += `
                    <div class="alert alert-info text-center">
                        <i class="fas fa-clock mb-2" style="font-size: 2rem;"></i>
                        <h6>Session à venir</h6>
                        <p class="mb-0">Démarre dans ${Math.floor(minutesDiff / 60)}h ${minutesDiff % 60}min</p>
                    </div>
                `;
            } else if (minutesDiff >= -60) {
                content += `
                    <div class="alert alert-success text-center">
                        <i class="fas fa-play-circle mb-2" style="font-size: 2rem;"></i>
                        <h6>Session en cours</h6>
                        <p class="mb-0">Accessible maintenant</p>
                    </div>
                `;
            } else {
                content += `
                    <div class="alert alert-secondary text-center">
                        <i class="fas fa-check-circle mb-2" style="font-size: 2rem;"></i>
                        <h6>Session terminée</h6>
                        <p class="mb-0">Ended ${Math.abs(Math.floor(minutesDiff / 60))}h ago</p>
                    </div>
                `;
            }
            
            content += '</div></div>';
            modalContent.innerHTML = content;
            
            // Set modal actions for teacher (view-only, no join buttons)
            let actions = `
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
            `;
            
            if (session.meeting_link) {
                actions = `
                    <a href="${session.meeting_link}" target="_blank" class="btn btn-primary">
                        <i class="fas fa-external-link-alt me-2"></i>Voir le lien de session
                    </a>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                `;
            }
            
            modalActions.innerHTML = actions;
            modal.show();
        }
    </script>

<?php
// Include footer template
require_once '../includes/footer.php';
?>