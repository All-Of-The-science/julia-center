<?php
/**
 * Manager Live Sessions Management
 * Allows managers to view and manage live sessions across all grades/classes
 */

// Include session initialization for proper session handling
require_once '../session_init.php';

// Include authentication helpers
require_once '../auth.php';
require_once '../db_connect.php';

// Require manager authentication
requireManager();

// Get manager information for display
$manager_name = getUsername();

// Get selected grade filter
$selected_grade = isset($_GET['grade']) ? intval($_GET['grade']) : null;

// Get week parameter from URL or default to current week
$week_offset = isset($_GET['week']) ? intval($_GET['week']) : 0;

// Calculate week dates
$today = new DateTime();
$today->modify('+' . $week_offset . ' weeks');

// Get the start of the week (Monday)
$start_of_week = clone $today;
$start_of_week->modify('monday this week');

$end_of_week = clone $start_of_week;
$end_of_week->modify('+6 days');

// Generate week days array
$week_days = [];
for ($i = 0; $i < 7; $i++) {
    $day = clone $start_of_week;
    $day->modify('+' . $i . ' days');
    $week_days[] = $day;
}

// Generate hours array (7:00 to 23:00)
$hours = [];
for ($h = 7; $h <= 23; $h++) {
    $hours[] = sprintf('%02d:00', $h);
}

// Get all grades for the dropdown
$grades = [];
$sessions = [];
$total_sessions = 0;

try {
    $pdo = getDBConnection();
    if ($pdo) {
        // Get all grades
        $stmt = $pdo->query("SELECT id, name FROM grades ORDER BY order_num ASC, name ASC");
        $grades = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Build the sessions query
        $where_conditions = ["DATE(ls.session_datetime) BETWEEN ? AND ?"];
        $query_params = [$start_of_week->format('Y-m-d'), $end_of_week->format('Y-m-d')];
        
        if ($selected_grade) {
            $where_conditions[] = "s.grade_id = ?";
            $query_params[] = $selected_grade;
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        // Get sessions for the week (and optionally filtered by grade)
        $stmt = $pdo->prepare("
            SELECT 
                ls.id,
                ls.title,
                ls.description,
                ls.session_datetime,
                ls.meeting_link,
                ls.recording_url,
                s.name as subject_name,
                s.premium_required,
                u.username as teacher_name,
                g.name as grade_name,
                g.id as grade_id
            FROM live_sessions ls
            JOIN subjects s ON ls.subject_id = s.id
            JOIN grades g ON s.grade_id = g.id
            JOIN users u ON ls.teacher_id = u.id
            WHERE $where_clause
            ORDER BY ls.session_datetime ASC
        ");
        
        $stmt->execute($query_params);
        $session_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $total_sessions = count($session_results);
        
        // Organize sessions by day and hour
        foreach ($session_results as $session) {
            $session_datetime = new DateTime($session['session_datetime']);
            $day_key = $session_datetime->format('Y-m-d');
            $hour_key = $session_datetime->format('H:00');
            
            if (!isset($sessions[$day_key])) {
                $sessions[$day_key] = [];
            }
            if (!isset($sessions[$day_key][$hour_key])) {
                $sessions[$day_key][$hour_key] = [];
            }
            
            $sessions[$day_key][$hour_key][] = $session;
        }
    }
} catch (Exception $e) {
    error_log("Manager Live Sessions Error: " . $e->getMessage());
}

// Get selected grade name
$selected_grade_name = 'Toutes les classes';
if ($selected_grade) {
    foreach ($grades as $grade) {
        if ($grade['id'] == $selected_grade) {
            $selected_grade_name = $grade['name'];
            break;
        }
    }
}

// Include header
require_once '../includes/header.php';
?>

<style>
    :root {
        --primary-color: #1a365d;
        --gold-color: #d4af37;
        --light-bg: #f8f9fa;
        --border-color: #e9ecef;
        --hover-color: #f1f3f4;
    }

    .manager-header {
        background: linear-gradient(135deg, var(--primary-color), #2c5282);
        color: white;
        padding: 2rem;
        border-radius: 16px;
        margin-bottom: 2rem;
        box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    }

    .calendar-container {
        background: white;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        overflow: hidden;
        margin-bottom: 2rem;
    }

    .calendar-header {
        background: linear-gradient(135deg, var(--primary-color), #2c5282);
        color: white;
        padding: 1.5rem 2rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .week-navigation {
        display: flex;
        gap: 0.5rem;
        align-items: center;
    }

    .nav-btn {
        background: rgba(255,255,255,0.2);
        border: 1px solid rgba(255,255,255,0.3);
        color: white;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        transition: all 0.3s ease;
    }

    .nav-btn:hover {
        background: rgba(255,255,255,0.3);
        color: white;
        transform: scale(1.05);
    }

    .grade-selector {
        background: rgba(255,255,255,0.1);
        border: 1px solid rgba(255,255,255,0.3);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 25px;
        min-width: 200px;
    }

    .grade-selector:focus {
        background: rgba(255,255,255,0.2);
        color: white;
        border-color: rgba(255,255,255,0.5);
        box-shadow: 0 0 0 0.25rem rgba(255,255,255,0.25);
    }

    .grade-selector option {
        background: var(--primary-color);
        color: white;
    }

    .week-info h4 {
        margin: 0;
        font-weight: 600;
    }

    .week-dates {
        opacity: 0.9;
        font-size: 0.9rem;
        margin-top: 0.25rem;
    }

    .session-stats {
        display: flex;
        gap: 2rem;
        margin-top: 1rem;
        font-size: 0.9rem;
    }

    .stat-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        opacity: 0.9;
    }

    .calendar-grid {
        display: grid;
        grid-template-columns: 80px repeat(7, 1fr);
        font-size: 0.875rem;
    }

    .time-header, .day-header {
        background: var(--light-bg);
        border: 1px solid var(--border-color);
        padding: 1rem 0.5rem;
        font-weight: 600;
        text-align: center;
        color: var(--primary-color);
    }

    .day-header {
        background: linear-gradient(135deg, #f8f9fa, #e9ecef);
    }

    .day-name {
        display: block;
        font-weight: 700;
        color: var(--primary-color);
    }

    .day-date {
        display: block;
        font-size: 0.75rem;
        color: #6c757d;
        margin-top: 0.25rem;
    }

    .today .day-header {
        background: linear-gradient(135deg, var(--gold-color), #b8941f);
        color: white;
    }

    .today .day-date {
        color: rgba(255,255,255,0.9);
    }

    .time-slot, .session-cell {
        border: 1px solid var(--border-color);
        padding: 0.5rem;
        min-height: 60px;
        position: relative;
    }

    .time-slot {
        background: var(--light-bg);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        color: #666;
    }

    .session-cell {
        background: white;
        transition: background-color 0.2s ease;
    }

    .session-cell:hover {
        background: var(--hover-color);
    }

    .session-item {
        background: linear-gradient(135deg, #4f46e5, #7c3aed);
        color: white;
        padding: 0.5rem;
        border-radius: 8px;
        margin-bottom: 0.25rem;
        font-size: 0.75rem;
        line-height: 1.2;
        cursor: pointer;
        transition: all 0.3s ease;
        border: 2px solid transparent;
    }

    .session-item:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
        border-color: rgba(255,255,255,0.2);
    }

    .session-premium {
        background: linear-gradient(135deg, var(--gold-color), #b8941f);
    }

    .session-premium:hover {
        box-shadow: 0 4px 12px rgba(212, 175, 55, 0.3);
    }

    .session-title {
        font-weight: 600;
        margin-bottom: 0.125rem;
        display: block;
    }

    .session-subject {
        font-size: 0.65rem;
        opacity: 0.9;
        display: block;
    }

    .session-teacher {
        font-size: 0.6rem;
        opacity: 0.8;
        display: block;
        margin-top: 0.125rem;
    }

    .session-grade {
        font-size: 0.6rem;
        opacity: 0.7;
        display: block;
        margin-top: 0.125rem;
    }

    .premium-badge {
        position: absolute;
        top: -2px;
        right: -2px;
        background: var(--gold-color);
        color: white;
        font-size: 0.5rem;
        padding: 0.125rem 0.25rem;
        border-radius: 0.25rem;
        font-weight: 600;
    }

    .empty-state {
        grid-column: span 8;
        text-align: center;
        padding: 3rem;
        color: #6c757d;
    }

    .empty-icon {
        font-size: 3rem;
        margin-bottom: 1rem;
        opacity: 0.5;
    }

    .legend {
        padding: 1.5rem 2rem;
        background: #f8f9fa;
        border-top: 1px solid var(--border-color);
    }

    .legend-items {
        display: flex;
        gap: 2rem;
        justify-content: center;
        flex-wrap: wrap;
    }

    .legend-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.875rem;
    }

    .legend-color {
        width: 16px;
        height: 16px;
        border-radius: 4px;
    }

    .legend-free {
        background: linear-gradient(135deg, #4f46e5, #7c3aed);
    }

    .legend-premium {
        background: linear-gradient(135deg, var(--gold-color), #b8941f);
    }

    /* Mobile responsiveness */
    @media (max-width: 768px) {
        .calendar-grid {
            font-size: 0.75rem;
            grid-template-columns: 60px repeat(7, 1fr);
        }
        
        .time-header, .day-header {
            padding: 0.75rem 0.25rem;
        }
        
        .session-item {
            font-size: 0.65rem;
            padding: 0.375rem;
        }
        
        .calendar-header {
            padding: 1rem;
            flex-direction: column;
            text-align: center;
        }
        
        .session-stats {
            justify-content: center;
            flex-wrap: wrap;
        }
    }
</style>

<main class="container-fluid px-3 px-md-4 mt-4">
    <!-- Manager Header -->
    <div class="manager-header">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="mb-2">
                    <i class="fas fa-video me-3"></i>
                    Gestion des Séances Live
                </h1>
                <p class="mb-0 opacity-75">
                    Supervisez et gérez toutes les séances en direct de la plateforme
                </p>
            </div>
            <div class="col-md-4 text-md-end">
                <div class="session-stats">
                    <div class="stat-item">
                        <i class="fas fa-calendar-check"></i>
                        <span><?php echo $total_sessions; ?> séance(s) cette semaine</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="calendar-container">
        <!-- Calendar Header with Navigation and Grade Filter -->
        <div class="calendar-header">
            <div class="week-info">
                <h4>
                    <i class="fas fa-calendar-week me-2"></i>
                    <?php echo $selected_grade_name; ?>
                </h4>
                <div class="week-dates">
                    <?php echo $start_of_week->format('d M'); ?> - <?php echo $end_of_week->format('d M Y'); ?>
                </div>
            </div>
            
            <div class="d-flex gap-3 align-items-center flex-wrap">
                <!-- Grade Selector -->
                <select class="form-select grade-selector" onchange="filterByGrade(this.value)">
                    <option value="">Toutes les classes</option>
                    <?php foreach ($grades as $grade): ?>
                        <option value="<?php echo $grade['id']; ?>" <?php echo $selected_grade == $grade['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($grade['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <!-- Week Navigation -->
                <div class="week-navigation">
                    <a href="?week=<?php echo $week_offset - 1; ?><?php echo $selected_grade ? '&grade=' . $selected_grade : ''; ?>" class="nav-btn" title="Semaine précédente">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                    <?php if ($week_offset !== 0): ?>
                        <a href="?<?php echo $selected_grade ? 'grade=' . $selected_grade : ''; ?>" class="nav-btn" title="Cette semaine">
                            <i class="fas fa-home"></i>
                        </a>
                    <?php endif; ?>
                    <a href="?week=<?php echo $week_offset + 1; ?><?php echo $selected_grade ? '&grade=' . $selected_grade : ''; ?>" class="nav-btn" title="Semaine suivante">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                </div>
            </div>
        </div>
        
        <?php if (empty($sessions)): ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fas fa-calendar-times"></i>
                </div>
                <h5>Aucune session programmée</h5>
                <p class="mb-0">
                    Il n'y a pas de sessions live programmées pour cette semaine
                    <?php echo $selected_grade ? ' dans la classe sélectionnée' : ''; ?>.
                </p>
            </div>
        <?php else: ?>
            <!-- Calendar Grid -->
            <div class="calendar-grid">
                <!-- Header Row -->
                <div class="time-header">Heure</div>
                <?php foreach ($week_days as $day): ?>
                    <div class="day-header <?php echo $day->format('Y-m-d') === date('Y-m-d') ? 'today' : ''; ?>">
                        <span class="day-name"><?php echo ucfirst($day->format('D')); ?></span>
                        <span class="day-date"><?php echo $day->format('d/m'); ?></span>
                    </div>
                <?php endforeach; ?>
                
                <!-- Time Slots and Sessions -->
                <?php foreach ($hours as $hour): ?>
                    <div class="time-slot"><?php echo $hour; ?></div>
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
                                    
                                    <span class="session-title"><?php echo htmlspecialchars($session['title']); ?></span>
                                    <span class="session-subject"><?php echo htmlspecialchars($session['subject_name']); ?></span>
                                    <span class="session-teacher">👨‍🏫 <?php echo htmlspecialchars($session['teacher_name']); ?></span>
                                    <span class="session-grade">📚 <?php echo htmlspecialchars($session['grade_name']); ?></span>
                                </div>
                            <?php 
                                endforeach;
                            endif; 
                            ?>
                        </div>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <!-- Legend -->
        <div class="legend">
            <div class="legend-items">
                <div class="legend-item">
                    <div class="legend-color legend-free"></div>
                    <span>Sessions gratuites</span>
                </div>
                <div class="legend-item">
                    <div class="legend-color legend-premium"></div>
                    <span>Sessions premium ★</span>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Session Details Modal -->
<div class="modal fade" id="sessionModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-0">
                <h5 class="modal-title" id="sessionModalTitle"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="sessionModalContent"></div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fermer</button>
                <div id="sessionModalActions"></div>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    function filterByGrade(gradeId) {
        const url = new URL(window.location);
        if (gradeId) {
            url.searchParams.set('grade', gradeId);
        } else {
            url.searchParams.delete('grade');
        }
        // Preserve week parameter if it exists
        const week = url.searchParams.get('week');
        if (week) {
            url.searchParams.set('week', week);
        }
        window.location.href = url.toString();
    }

    function showSessionDetails(session) {
        const modal = new bootstrap.Modal(document.getElementById('sessionModal'));
        const modalTitle = document.getElementById('sessionModalTitle');
        const modalContent = document.getElementById('sessionModalContent');
        const modalActions = document.getElementById('sessionModalActions');
        
        // Format date and time
        const sessionDate = new Date(session.session_datetime);
        const dateStr = sessionDate.toLocaleDateString('fr-FR', { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric' 
        });
        const timeStr = sessionDate.toLocaleTimeString('fr-FR', { 
            hour: '2-digit', 
            minute: '2-digit' 
        });
        
        // Set modal title
        modalTitle.innerHTML = `<i class="fas fa-video me-2"></i>${session.title}`;
        
        // Build modal content
        let content = `
            <div class="row g-3">
                <div class="col-12">
                    <div class="d-flex align-items-center mb-3">
                        <div class="me-3">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                <i class="fas fa-chalkboard-teacher"></i>
                            </div>
                        </div>
                        <div>
                            <h6 class="mb-1">${session.teacher_name}</h6>
                            <small class="text-muted">${session.subject_name} - ${session.grade_name}</small>
                            ${session.premium_required ? '<span class="badge bg-warning ms-2"><i class="fas fa-crown me-1"></i>Premium</span>' : '<span class="badge bg-success ms-2">Gratuit</span>'}
                        </div>
                    </div>
                </div>
                
                <div class="col-12">
                    <div class="border rounded p-3 bg-light">
                        <div class="d-flex align-items-center mb-2">
                            <i class="fas fa-calendar text-primary me-2"></i>
                            <strong>Date:</strong>
                            <span class="ms-2">${dateStr}</span>
                        </div>
                        <div class="d-flex align-items-center">
                            <i class="fas fa-clock text-primary me-2"></i>
                            <strong>Heure:</strong>
                            <span class="ms-2">${timeStr}</span>
                        </div>
                    </div>
                </div>
        `;
        
        if (session.description) {
            content += `
                <div class="col-12">
                    <h6><i class="fas fa-info-circle text-primary me-2"></i>Description</h6>
                    <p class="mb-0">${session.description}</p>
                </div>
            `;
        }

        if (session.meeting_link) {
            content += `
                <div class="col-12">
                    <h6><i class="fas fa-link text-primary me-2"></i>Lien de réunion</h6>
                    <div class="input-group">
                        <input type="text" class="form-control" value="${session.meeting_link}" readonly onclick="this.select()">
                        <button class="btn btn-outline-secondary" onclick="copyToClipboard('${session.meeting_link}')">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                </div>
            `;
        }

        if (session.recording_url) {
            content += `
                <div class="col-12">
                    <h6><i class="fas fa-play-circle text-primary me-2"></i>Enregistrement</h6>
                    <a href="${session.recording_url}" target="_blank" class="btn btn-outline-primary">
                        <i class="fas fa-external-link-alt me-1"></i>Voir l'enregistrement
                    </a>
                </div>
            `;
        }
        
        content += '</div>';
        modalContent.innerHTML = content;
        
        // Set modal actions
        let actions = '';
        if (session.meeting_link) {
            actions += `<a href="${session.meeting_link}" target="_blank" class="btn btn-primary me-2">
                <i class="fas fa-video me-2"></i>Accéder à la session
            </a>`;
        }
        
        modalActions.innerHTML = actions;
        
        modal.show();
    }

    function copyToClipboard(text) {
        navigator.clipboard.writeText(text).then(function() {
            // You could add a toast notification here
            alert('Lien copié dans le presse-papiers !');
        });
    }
</script>

<?php
// Include footer
require_once '../includes/footer.php';
?>