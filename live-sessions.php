<?php
/**
 * Live Sessions Calendar
 * Phase 11C: Live Sessions Calendar Display
 * Weekly calendar showing live sessions for student's grade subjects
 */

// Include session initialization for proper session handling
require_once 'session_init.php';

require_once 'auth.php';
require_once 'db_connect.php';

// Require student authentication
requireLogin();

$user_id = getUserId();
$user_grade_id = getUserGrade();
$page_title = 'Sessions Live';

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

// Get sessions for the week and user's grade subjects
$sessions = [];
try {
    $pdo = getDBConnection();
    if ($pdo && $user_grade_id) {
        // Get sessions for the student's grade subjects only
        $stmt = $pdo->prepare("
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
            WHERE s.grade_id = ?
            AND DATE(ls.session_datetime) BETWEEN ? AND ?
            ORDER BY ls.session_datetime ASC
        ");
        
        $stmt->execute([
            $user_grade_id,
            $start_of_week->format('Y-m-d'),
            $end_of_week->format('Y-m-d')
        ]);
        
        $session_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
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
    error_log("Live Sessions Calendar Error: " . $e->getMessage());
}

// Check if user is premium
$is_premium = isPremium();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Julia Center</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    
    <style>
        :root {
            --primary-color: #1a365d;
            --gold-color: #d4af37;
            --light-bg: #f8f9fa;
            --border-color: #e9ecef;
            --hover-color: #f1f3f4;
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
        }

        .week-navigation {
            display: flex;
            gap: 0.5rem;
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

        .week-info h4 {
            margin: 0;
            font-weight: 600;
        }

        .week-dates {
            opacity: 0.9;
            font-size: 0.9rem;
            margin-top: 0.25rem;
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: 80px repeat(7, 1fr);
            font-size: 0.875rem;
        }

        .calendar-header-row {
            display: contents;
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

        .session-locked {
            background: linear-gradient(135deg, #9ca3af, #6b7280);
            cursor: not-allowed;
            opacity: 0.7;
        }

        .session-locked:hover {
            transform: none;
            box-shadow: none;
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

        .lock-badge {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 1rem;
            opacity: 0.7;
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

        .legend-locked {
            background: linear-gradient(135deg, #9ca3af, #6b7280);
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
                gap: 1rem;
                text-align: center;
            }
            
            .legend-items {
                flex-direction: column;
                align-items: center;
                gap: 1rem;
            }
        }

        @media (max-width: 576px) {
            .calendar-grid {
                grid-template-columns: 50px repeat(7, 1fr);
                font-size: 0.7rem;
            }
            
            .day-name {
                font-size: 0.7rem;
            }
            
            .day-date {
                font-size: 0.6rem;
            }
            
            .session-item {
                font-size: 0.6rem;
                padding: 0.25rem;
            }
        }
    </style>
</head>
<body class="bg-light">
    <?php include 'includes/header.php'; ?>
    
    <div class="container-fluid px-3 px-md-4 mt-4">
        <div class="calendar-container">
            <!-- Calendar Header with Navigation -->
            <div class="calendar-header">
                <div class="week-info">
                    <h4>
                        <i class="fas fa-calendar-week me-2"></i>
                        Sessions Live
                    </h4>
                    <div class="week-dates">
                        <?php echo $start_of_week->format('d M'); ?> - <?php echo $end_of_week->format('d M Y'); ?>
                    </div>
                </div>
                
                <div class="week-navigation">
                    <a href="?week=<?php echo $week_offset - 1; ?>" class="nav-btn" title="Semaine précédente">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                    <?php if ($week_offset !== 0): ?>
                        <a href="?" class="nav-btn" title="Cette semaine">
                            <i class="fas fa-home"></i>
                        </a>
                    <?php endif; ?>
                    <a href="?week=<?php echo $week_offset + 1; ?>" class="nav-btn" title="Semaine suivante">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                </div>
            </div>
            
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
                                        $can_access = !$is_premium_session || $is_premium;
                                        $session_datetime = new DateTime($session['session_datetime']);
                                ?>
                                    <div class="session-item <?php echo $is_premium_session ? 'session-premium' : ''; ?> <?php echo !$can_access ? 'session-locked' : ''; ?>" 
                                         onclick="showSessionDetails(<?php echo htmlspecialchars(json_encode($session)); ?>, <?php echo $can_access ? 'true' : 'false'; ?>)">
                                        
                                        <?php if ($is_premium_session): ?>
                                            <div class="premium-badge">★</div>
                                        <?php endif; ?>
                                        
                                        <?php if (!$can_access): ?>
                                            <div class="lock-badge">
                                                <i class="fas fa-lock"></i>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <span class="session-title"><?php echo htmlspecialchars($session['title']); ?></span>
                                        <span class="session-subject"><?php echo htmlspecialchars($session['subject_name']); ?></span>
                                        <span class="session-teacher"><?php echo htmlspecialchars($session['teacher_name']); ?></span>
                                    </div>
                                <?php 
                                    endforeach;
                                endif; 
                                ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            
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
                    <?php if (!$is_premium): ?>
                        <div class="legend-item">
                            <div class="legend-color legend-locked"></div>
                            <span>Sessions verrouillées <i class="fas fa-lock"></i></span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Session Details Modal -->
    <div class="modal fade" id="sessionModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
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
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" crossorigin="anonymous"></script>
    
    <script>
        function showSessionDetails(session, canAccess) {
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
            
            if (!canAccess) {
                content += `
                    <div class="col-12">
                        <div class="alert alert-warning border-0">
                            <i class="fas fa-lock me-2"></i>
                            <strong>Session Premium</strong><br>
                            Cette session nécessite un abonnement premium pour y accéder.
                        </div>
                    </div>
                `;
            }
            
            content += '</div>';
            modalContent.innerHTML = content;
            
            // Set modal actions
            let actions = '';
            if (canAccess && session.meeting_link) {
                const now = new Date();
                const sessionTime = new Date(session.session_datetime);
                const timeDiff = sessionTime.getTime() - now.getTime();
                const minutesDiff = Math.floor(timeDiff / (1000 * 60));
                
                if (minutesDiff <= 15 && minutesDiff >= -60) { // 15 minutes before to 1 hour after
                    actions = `<a href="${session.meeting_link}" target="_blank" class="btn btn-primary">
                        <i class="fas fa-video me-2"></i>Rejoindre la session
                    </a>`;
                } else if (minutesDiff > 15) {
                    actions = `<span class="text-muted">
                        <i class="fas fa-clock me-1"></i>La session sera accessible 15 minutes avant le début
                    </span>`;
                }
            } else if (!canAccess) {
                actions = `<a href="payment-request.php" class="btn btn-warning">
                    <i class="fas fa-star me-2"></i>Devenir Premium
                </a>`;
            }
            
            modalActions.innerHTML = actions;
            
            modal.show();
        }
    </script>
</body>
</html>