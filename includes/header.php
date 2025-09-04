<?php
// We include config.php here to access global constants like SITE_TITLE.
// Note: To avoid issues, it's better to include config only once. 
// If index.php includes it, and header.php includes it again, it might cause errors.
// Let's ensure it's included safely.
if (file_exists(__DIR__ . '/../config.php')) {
    require_once __DIR__ . '/../config.php';
}

// Include authentication helpers to know whether a user is logged in
// These helpers will safely initialize the session if needed
if (file_exists(__DIR__ . '/../auth.php')) {
    require_once __DIR__ . '/../auth.php';
}

// Include notifications helper
if (file_exists(__DIR__ . '/../notifications.php')) {
    require_once __DIR__ . '/../notifications.php';
}

// Include messaging system for consistent success/error messages
if (file_exists(__DIR__ . '/messaging.php')) {
    require_once __DIR__ . '/messaging.php';
}

// Determine current page for active link highlighting
$current_page = basename($_SERVER['PHP_SELF'] ?? '');
$current_script_name = $_SERVER['SCRIPT_NAME'] ?? '';

// Convenience values for header rendering
$site_title = defined('SITE_TITLE') ? SITE_TITLE : 'Julia Center';
$site_name = defined('SITE_NAME') ? SITE_NAME : 'Julia Center';

// Root path detection for navigation and assets
$root_path = '';

// Active page checking function
function isPageActive($page_name, $additional_pages = []) {
    global $current_page, $current_script_name;
    
    // Handle index variations
    $page_variations = [$page_name];
    
    if ($page_name === 'index.php') {
        $page_variations = ['index.php', ''];
    }
    
    // Add any additional pages to check
    if (!empty($additional_pages)) {
        $page_variations = array_merge($page_variations, $additional_pages);
    }
    
    // Check if current page matches any variation
    foreach ($page_variations as $variation) {
        if ($current_page === $variation || $current_script_name === $variation) {
            return true;
        }
    }
    
    return false;
}

// Initialize user variables FIRST (needed for active detection functions)
$user_logged_in = function_exists('isLoggedIn') ? isLoggedIn() : false;
$user_role = $user_logged_in && function_exists('getUserRole') ? getUserRole() : null;
$username = $user_logged_in && function_exists('getUsername') ? getUsername() : null;
$has_premium = $user_logged_in && function_exists('isPremium') ? isPremium() : false;
$user_id = $user_logged_in && function_exists('getUserId') ? getUserId() : null;

// Dashboard active detection
function isDashboardActive() {
    global $current_script_name, $user_role;
    
    // Check based on current role and location
    $dashboard_patterns = [
        'student_dashboard.php',
        '/teacher/index.php',
        '/manager/index.php',
        'teacher/index.php',
        'manager/index.php'
    ];
    
    foreach ($dashboard_patterns as $pattern) {
        if (strpos($current_script_name, $pattern) !== false) {
            return true;
        }
    }
    
    return false;
}

// Detect path for asset loading - Enhanced version
$current_dir = dirname($_SERVER['SCRIPT_FILENAME']);
$base_dir = dirname(dirname(__FILE__));

if (basename($current_dir) === 'manager' || basename($current_dir) === 'teacher') {
    $root_path = '../';
} else {
    $root_path = '';
}

// Set up active section detection
$active_sections = [
    'home' => isPageActive('index.php'),
    'dashboard' => isDashboardActive(),
    'subjects' => isPageActive('subjects.php') || strpos($current_script_name, 'subject') !== false,
    'exercises' => isPageActive('exercises.php') || strpos($current_script_name, 'exercise') !== false,
    'live_sessions' => isPageActive('live-sessions.php') || strpos($current_script_name, 'live-session') !== false,
    'notifications' => isPageActive('notifications.php') || isPageActive('notifications-page.php'),
    'settings' => isPageActive('settings.php'),
    'profile' => isPageActive('profile.php') || isPageActive('my-profile.php'),
    'premium' => isPageActive('premium.php'),
    'payment' => strpos($current_script_name, 'payment') !== false,
    'contact' => isPageActive('contact.php'),
    'about' => isPageActive('about.php')
];

// Premium status display text
$premium_status_text = $has_premium ? 'Premium Actif' : 'Accès Gratuit';
$premium_status_class = $has_premium ? 'text-warning' : 'text-muted';

// Define dashboard link based on user role
$dashboard_href = 'index.php'; // Default fallback
if ($user_logged_in) {
    switch ($user_role) {
        case 'student':
            $dashboard_href = $root_path . 'student_dashboard.php';
            break;
        case 'teacher':
            $dashboard_href = $root_path . 'teacher/index.php';
            break;
        case 'manager':
            $dashboard_href = $root_path . 'manager/index.php';
            break;
        default:
            $dashboard_href = $root_path . 'index.php';
    }
}

// Get notification count for badge
$notification_count = 0;
if ($user_logged_in && $user_id && function_exists('getUnreadNotificationCount')) {
    $notification_count = getUnreadNotificationCount($user_id);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title><?php echo htmlspecialchars($site_title); ?></title>
    
    <!-- Meta tags for SEO and social sharing -->
    <meta name="description" content="Julia Center - Plateforme d'apprentissage en ligne pour les étudiants tunisiens suivant le programme scolaire national.">
    <meta name="keywords" content="e-learning, éducation, Tunisie, cours en ligne, étudiants">
    <meta name="author" content="Julia Center">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo defined('SITE_URL') ? SITE_URL : ''; ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($site_title); ?>">
    <meta property="og:description" content="Plateforme d'apprentissage en ligne pour les étudiants tunisiens">
    
    <!-- Bootstrap 5 CSS from CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo $root_path; ?>assets/css/mobile-responsive.css">
    
    <!-- Julia Center Brand Colors CSS Variables -->
    <style>
        :root {
            --jc-deep-navy: #1e3a5f;
            --jc-gold: #d4af37;
            --jc-ivory: #f8f8f6;
            --jc-charcoal: #2c3e50;
            --jc-light-gray: #ecf0f1;
            --jc-success: #27ae60;
            --jc-warning: #f39c12;
            --jc-danger: #e74c3c;
            --jc-info: #3498db;
        }
        
        /* Custom navigation styles */
        .navbar-brand {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            color: var(--jc-gold) !important;
        }
        
        .nav-link {
            font-weight: 500;
            transition: color 0.3s ease;
        }
        
        .nav-link.active {
            color: var(--jc-gold) !important;
            background-color: rgba(212, 175, 55, 0.1);
            border-radius: 6px;
        }
        
        .btn-outline-light.active {
            background-color: var(--jc-gold);
            border-color: var(--jc-gold);
            color: var(--jc-deep-navy);
        }
        
        /* Premium status styling */
        .premium-badge {
            background: linear-gradient(135deg, var(--jc-gold), #b8941f);
            color: white;
            font-size: 0.75rem;
            padding: 2px 8px;
            border-radius: 12px;
            font-weight: 600;
        }
        
        /* Notification badge */
        .notification-badge {
            background-color: var(--jc-danger);
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 0.7rem;
            font-weight: 600;
            min-width: 18px;
            text-align: center;
            position: absolute;
            top: -2px;
            right: -2px;
            border: 2px solid white;
        }
        
        /* User Dropdown Styling - Perfect Implementation */
        .nav-item.dropdown {
            position: relative;
        }
        
        .dropdown-menu {
            position: absolute !important;
            top: 100% !important;
            right: 0 !important;
            left: auto !important;
            z-index: 1050 !important;
            display: none !important;
            border: none;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            padding: 0.75rem 0;
            min-width: 220px;
            margin-top: 0.5rem;
            background-color: white;
            opacity: 0;
            transform: translateY(-10px);
            transition: all 0.3s ease;
        }
        
        .dropdown-menu.show {
            display: block !important;
            opacity: 1 !important;
            transform: translateY(0) !important;
        }
        
        .dropdown-item {
            padding: 0.65rem 1.25rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            color: #495057;
            font-weight: 500;
            text-decoration: none;
            border: none;
            background: none;
            width: 100%;
        }
        
        .dropdown-item:hover, 
        .dropdown-item:focus {
            background-color: #f8f9fa;
            color: var(--jc-deep-navy);
            text-decoration: none;
        }
        
        .dropdown-item i {
            width: 20px;
            text-align: center;
            color: #6c757d;
            margin-right: 0.5rem;
        }
        
        .dropdown-item:hover i {
            color: var(--jc-deep-navy);
        }
        
        .dropdown-item.text-danger:hover {
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
        }
        
        .dropdown-item.text-danger:hover i {
            color: #dc3545;
        }
        
        .nav-link.dropdown-toggle {
            color: rgba(255, 255, 255, 0.9);
            transition: all 0.3s ease;
            text-decoration: none;
            cursor: pointer;
        }
        
        .nav-link.dropdown-toggle:hover,
        .nav-link.dropdown-toggle:focus,
        .nav-link.dropdown-toggle.show {
            color: white;
            text-decoration: none;
        }
        
        .nav-link.dropdown-toggle i.fas.fa-user-circle {
            color: var(--jc-gold);
            font-size: 1.2rem;
        }
        
        .nav-link.dropdown-toggle i.fas.fa-chevron-down {
            font-size: 0.8rem;
            transition: transform 0.3s ease;
        }
        
        .dropdown-divider {
            margin: 0.5rem 0;
            border-top: 1px solid #e9ecef;
        }
        
        /* Responsive adjustments */
        @media (max-width: 991px) {
            .navbar-collapse {
                background-color: rgba(30, 58, 95, 0.95);
                margin-top: 10px;
                border-radius: 8px;
                padding: 15px;
            }
            
            .dropdown-menu {
                position: static !important;
                transform: none !important;
                box-shadow: none;
                border: 1px solid rgba(255, 255, 255, 0.2);
                background: rgba(255, 255, 255, 0.95);
                margin: 0.5rem 0;
            }
        }
    </style>
</head>

<body class="d-flex flex-column min-vh-100">
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, var(--jc-deep-navy) 0%, #2c5aa0 100%);">
        <div class="container-fluid">
            <!-- Brand Logo -->
            <a class="navbar-brand d-flex align-items-center" href="<?php echo $user_logged_in ? $dashboard_href : $root_path . 'index.php'; ?>">
                <i class="fas fa-graduation-cap me-2"></i>
                <?php echo htmlspecialchars($site_name); ?>
            </a>

            <!-- Mobile Toggle Button -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- Navigation Links -->
            <div class="collapse navbar-collapse" id="navbarNav">
                <!-- Left Side Navigation -->
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $active_sections['home'] ? 'active' : ''; ?>" href="<?php echo $user_logged_in ? $dashboard_href : $root_path . 'index.php'; ?>">
                            <i class="fa-solid fa-house me-1"></i>Accueil
                        </a>
                    </li>
                    
                    <?php if ($user_logged_in): ?>
                        <!-- Student Navigation -->
                        <?php if ($user_role === 'student'): ?>
                            <li class="nav-item">
                                <a class="nav-link <?php echo $active_sections['subjects'] ? 'active' : ''; ?>" href="<?php echo $root_path; ?>subjects.php">
                                    <i class="fa-solid fa-book me-1"></i>Matières
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo $active_sections['contact'] ? 'active' : ''; ?>" href="<?php echo $root_path; ?>contact.php">
                                    <i class="fa-solid fa-envelope me-1"></i>Contact
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php echo $active_sections['live_sessions'] ? 'active' : ''; ?>" href="<?php echo $root_path; ?>live-sessions.php">
                                    <i class="fa-solid fa-video me-1"></i>Séances
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <!-- Teacher Navigation -->
                        <?php if ($user_role === 'teacher'): ?>
                            <li class="nav-item">
                                <a class="nav-link <?php echo $active_sections['subjects'] ? 'active' : ''; ?>" href="<?php echo $root_path; ?>teacher/my-subjects.php">
                                    <i class="fa-solid fa-chalkboard-user me-1"></i>Mes Matières
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $root_path; ?>teacher/my-sessions.php">
                                    <i class="fa-solid fa-video me-1"></i>Mes Séances
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $root_path; ?>teacher/submissions.php">
                                    <i class="fa-solid fa-inbox me-1"></i>Soumissions
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <!-- Manager Navigation -->
                        <?php if ($user_role === 'manager'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $root_path; ?>manager/users.php">
                                    <i class="fa-solid fa-users me-1"></i>Utilisateurs
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $root_path; ?>manager/payment-requests.php">
                                    <i class="fa-solid fa-credit-card me-1"></i>Paiements
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo $root_path; ?>manager/content.php">
                                    <i class="fa-solid fa-book-open me-1"></i>Contenu
                                </a>
                            </li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>

                <!-- Right Side Navigation -->
                <?php if ($user_logged_in): ?>
                <ul class="navbar-nav ms-auto align-items-lg-center">
                    <!-- Dashboard Button (Mobile & Desktop) -->
                    <li class="nav-item me-2 mb-2 mb-lg-0">
                        <a href="<?php echo $dashboard_href; ?>" class="btn btn-outline-light btn-sm w-100 <?php echo $active_sections['dashboard'] ? 'active' : ''; ?>">Tableau de bord</a>
                    </li>
                    <li class="nav-item me-2">
                        <?php include __DIR__ . '/notification-widget-modern.php'; ?>
                    </li>
                    <!-- User Account Dropdown with onclick event -->
                    <li class="nav-item dropdown position-relative">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdownToggle" onclick="toggleUserDropdown(event)" role="button" aria-expanded="false">
                            <i class="fas fa-user-circle me-2"></i>
                            <?php echo htmlspecialchars($username); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" id="userDropdownMenu" style="display: none;">
                            <li><a class="dropdown-item" href="<?php echo $root_path; ?>profile.php"><i class="fas fa-user me-2"></i>Mon Profil</a></li>
                            <li><a class="dropdown-item" href="<?php echo $root_path; ?>notifications-page.php"><i class="fas fa-bell me-2"></i>Notifications</a></li>
                            <?php if ($user_role === 'student'): ?>
                            <li><a class="dropdown-item" href="<?php echo $root_path; ?>premium.php"><i class="fas fa-crown me-2"></i>Premium</a></li>
                            <?php endif; ?>
                            <li><a class="dropdown-item" href="<?php echo $root_path; ?>my-support.php"><i class="fas fa-headset me-2"></i>Support</a></li>
                            <li><a class="dropdown-item" href="<?php echo $root_path; ?>settings.php"><i class="fas fa-cog me-2"></i>Paramètres</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?php echo $root_path; ?>logout.php"><i class="fas fa-sign-out-alt me-2"></i>Se déconnecter</a></li>
                        </ul>
                    </li>
                </ul>
                <?php else: ?>
                <!-- Not logged in - show login/register -->
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item me-2">
                        <a class="btn btn-outline-light" href="<?php echo $root_path; ?>login.php">
                            <i class="fa-solid fa-sign-in-alt me-1"></i>Connexion
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-light text-dark" href="<?php echo $root_path; ?>register.php">
                            <i class="fa-solid fa-user-plus me-1"></i>Inscription
                        </a>
                    </li>
                </ul>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Message Display Area - Phase 14F -->
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <?php echo MessageSystem::displayMessage(true, true); ?>
            </div>
        </div>
    </div>

    <?php if ($user_logged_in): ?>
    <script>
    // Modern notification system is loaded via the widget
    // Set user role for notification routing (backward compatibility)
    window.userRole = '<?= getUserRole() ?>';
    </script>
    <?php endif; ?>

    <!-- Message System JavaScript - Phase 14F -->
    <?php echo MessageSystem::getMessageScript(5000); ?>

    <!-- Bootstrap 5 JavaScript from CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" crossorigin="anonymous"></script>
    
    <!-- Custom Dropdown JavaScript -->
    <script>
        // Global variable to track dropdown state
        let dropdownOpen = false;
        
        // Toggle dropdown function
        function toggleUserDropdown(event) {
            event.preventDefault();
            event.stopPropagation();
            
            console.log('Dropdown clicked'); // Debug log
            
            const menu = document.getElementById('userDropdownMenu');
            const toggle = document.getElementById('userDropdownToggle');
            
            if (!menu) {
                console.error('Dropdown menu not found');
                return;
            }
            
            if (dropdownOpen) {
                // Close dropdown
                closeDropdown();
            } else {
                // Open dropdown
                openDropdown();
            }
        }
        
        // Open dropdown function
        function openDropdown() {
            console.log('Opening dropdown'); // Debug log
            
            const menu = document.getElementById('userDropdownMenu');
            const toggle = document.getElementById('userDropdownToggle');
            
            if (menu) {
                menu.style.display = 'block';
                menu.classList.add('show');
                dropdownOpen = true;
            }
            
            if (toggle) {
                toggle.setAttribute('aria-expanded', 'true');
                toggle.classList.add('show');
            }
            
            // Position dropdown
            positionDropdown();
        }
        
        // Close dropdown function
        function closeDropdown() {
            console.log('Closing dropdown'); // Debug log
            
            const menu = document.getElementById('userDropdownMenu');
            const toggle = document.getElementById('userDropdownToggle');
            
            if (menu) {
                menu.style.display = 'none';
                menu.classList.remove('show');
                dropdownOpen = false;
            }
            
            if (toggle) {
                toggle.setAttribute('aria-expanded', 'false');
                toggle.classList.remove('show');
            }
        }
        
        // Position dropdown properly
        function positionDropdown() {
            const menu = document.getElementById('userDropdownMenu');
            const toggle = document.getElementById('userDropdownToggle');
            
            if (!menu || !toggle) return;
            
            const toggleRect = toggle.getBoundingClientRect();
            const menuHeight = menu.offsetHeight;
            const viewportHeight = window.innerHeight;
            
            // Check if dropdown fits below
            if (toggleRect.bottom + menuHeight > viewportHeight - 20) {
                menu.style.top = 'auto';
                menu.style.bottom = '100%';
            } else {
                menu.style.top = '100%';
                menu.style.bottom = 'auto';
            }
        }
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const menu = document.getElementById('userDropdownMenu');
            const toggle = document.getElementById('userDropdownToggle');
            
            if (dropdownOpen && menu && toggle) {
                if (!toggle.contains(event.target) && !menu.contains(event.target)) {
                    closeDropdown();
                }
            }
        });
        
        // Close dropdown on escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape' && dropdownOpen) {
                closeDropdown();
                const toggle = document.getElementById('userDropdownToggle');
                if (toggle) toggle.focus();
            }
        });
        
        // Handle window resize
        window.addEventListener('resize', function() {
            if (dropdownOpen) {
                positionDropdown();
            }
        });
        
        // Debug: Log when script loads
        console.log('User dropdown script loaded');
        
        // Ensure dropdown is closed on page load
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM loaded, initializing dropdown');
            closeDropdown();
        });
    </script>