<?php
// Include session initialization - this now handles session start properly
require_once 'session_init.php';

// Include authentication helpers
require_once 'auth.php';

// Include database connection
require_once 'db_connect.php';

// Include notification system
require_once 'notifications.php';

// Check if user is already logged in
if (isLoggedIn()) {
    $user_role = getUserRole();
    $user_id = getUserId();
    
    // Check if logged-in user has a teacher application
    $pdo = getDBConnection();
    if ($pdo) {
        $stmt = $pdo->prepare("SELECT id FROM teacher_applications WHERE user_id = ?");
        $stmt->execute([$user_id]);
        if ($stmt->rowCount() > 0) {
            // User has an application, redirect to status page
            header('Location: teacher-application-status.php');
            exit();
        }
    }
    
    // Redirect based on role
    if ($user_role === 'teacher') {
        header('Location: teacher/index.php');
        exit();
    } elseif ($user_role === 'manager') {
        header('Location: manager/index.php');
        exit();
    } else {
        header('Location: student_dashboard.php');
        exit();
    }
}

// Initialize variables
$error_message = '';
$success_message = '';
$grades = [];
$subjects_by_grade = [];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $experience = trim($_POST['experience'] ?? '');
    $motivation = trim($_POST['motivation'] ?? '');
    $selected_subjects = $_POST['subjects'] ?? [];
    
    // Validation
    $validation_errors = [];
    
    // Validate username
    if (strlen($username) < 3 || strlen($username) > 50) {
        $validation_errors[] = "Le nom d'utilisateur doit contenir entre 3 et 50 caractères.";
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $validation_errors[] = "L'adresse email n'est pas valide.";
    }
    
    // Validate password
    if (strlen($password) < 8) {
        $validation_errors[] = "Le mot de passe doit contenir au moins 8 caractères.";
    } elseif (!preg_match('/[A-Z]/', $password) || 
              !preg_match('/[a-z]/', $password) || 
              !preg_match('/[0-9]/', $password)) {
        $validation_errors[] = "Le mot de passe doit contenir au moins une lettre majuscule, une lettre minuscule et un chiffre.";
    }
    
    // Tunisian phone number validation (optional)
    if (!empty($phone)) {
        $clean_phone = preg_replace('/\s/', '', $phone);
        if (!preg_match('/^(\+216|216)?[2-9][0-9]{7}$/', $clean_phone)) {
            $validation_errors[] = "Le numéro de téléphone n'est pas valide.";
        }
    }
    
    if (empty($selected_subjects) || !is_array($selected_subjects)) {
        $validation_errors[] = "Veuillez sélectionner au moins une matière.";
    }
    
    if (strlen($experience) < 100) {
        $validation_errors[] = "La description de l'expérience doit contenir au moins 100 caractères.";
    }
    
    if (strlen($motivation) < 100) {
        $validation_errors[] = "La motivation doit contenir au moins 100 caractères.";
    }
    
    // Check if username/email already exists and validate selected subjects
    if (empty($validation_errors)) {
        try {
            $pdo = getDBConnection();
            if ($pdo) {
                // Check if username already exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
                $stmt->execute([$username]);
                if ($stmt->rowCount() > 0) {
                    $validation_errors[] = "Ce nom d'utilisateur est déjà pris.";
                }
                
                // Check if email already exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->rowCount() > 0) {
                    $validation_errors[] = "Cette adresse email est déjà utilisée.";
                }
                
                // Validate selected subjects exist
                if (!empty($selected_subjects)) {
                    $placeholders = str_repeat('?,', count($selected_subjects) - 1) . '?';
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM subjects WHERE id IN ($placeholders)");
                    $stmt->execute($selected_subjects);
                    $valid_subjects_count = $stmt->fetchColumn();
                    
                    if ($valid_subjects_count != count($selected_subjects)) {
                        $validation_errors[] = "Certaines matières sélectionnées ne sont pas valides.";
                    }
                }
            } else {
                $validation_errors[] = "Erreur de connexion à la base de données.";
            }
        } catch (PDOException $e) {
            $validation_errors[] = "Erreur lors de la validation des données.";
            if (isDevelopment()) {
                error_log("Teacher application validation error: " . $e->getMessage());
            }
        }
    }
    
    // If validation passes, create user and insert application
    if (empty($validation_errors)) {
        try {
            $pdo->beginTransaction();
            
            // Hash the password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new user with role 'student' initially (will change to 'teacher' upon approval)
            $sql = "INSERT INTO users (username, email, password, role, grade_id, premium_status, premium_expires_at, language_preference, created_at, updated_at) 
                    VALUES (?, ?, ?, 'student', NULL, 0, NULL, 'fr', NOW(), NOW())";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$username, $email, $hashed_password]);
            
            $user_id = $pdo->lastInsertId();
            
            // Insert teacher application
            $stmt = $pdo->prepare("
                INSERT INTO teacher_applications (user_id, experience, motivation, status, created_at) 
                VALUES (?, ?, ?, 'pending', NOW())
            ");
            $stmt->execute([$user_id, $experience, $motivation]);
            
            // Get the inserted application ID
            $application_id = $pdo->lastInsertId();
            
            // Insert selected subjects
            $stmt = $pdo->prepare("
                INSERT INTO teacher_application_subjects (application_id, subject_id) 
                VALUES (?, ?)
            ");
            
            foreach ($selected_subjects as $subject_id) {
                $stmt->execute([$application_id, $subject_id]);
            }
            
            $pdo->commit();
            
            // Notify managers of new teacher application
            $selected_subject_names = [];
            if (!empty($selected_subjects)) {
                $stmt = $pdo->prepare("SELECT name FROM subjects WHERE id IN (" . str_repeat('?,', count($selected_subjects) - 1) . "?)");
                $stmt->execute($selected_subjects);
                $selected_subject_names = $stmt->fetchAll(PDO::FETCH_COLUMN);
            }
            notifyManagersOfNewTeacherApplication($application_id, $user_id, $username, $selected_subject_names);
            
            $success_message = "Votre candidature a été soumise avec succès ! Vous pouvez maintenant vous connecter pour suivre l'état de votre candidature.";
            
            // Clear form data on success
            $username = '';
            $email = '';
            $phone = '';
            $experience = '';
            $motivation = '';
            $selected_subjects = [];
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error_message = "Une erreur est survenue lors de l'enregistrement de votre candidature. Veuillez réessayer.";
            if (isDevelopment()) {
                error_log("Teacher application insertion error: " . $e->getMessage());
            }
        }
    } else {
        $error_message = implode('<br>', $validation_errors);
    }
}

// Fetch grades and subjects for the form
try {
    $pdo = getDBConnection();
    if ($pdo) {
        // Fetch grades
        $stmtGrades = $pdo->query("SELECT id, name FROM grades ORDER BY order_num");
        if ($stmtGrades) {
            $grades = $stmtGrades->fetchAll(PDO::FETCH_ASSOC);
        }
        
        // Fetch subjects grouped by grade
        $stmtSubjects = $pdo->query("
            SELECT s.id, s.name, s.grade_id, g.name as grade_name 
            FROM subjects s 
            JOIN grades g ON s.grade_id = g.id 
            ORDER BY g.order_num, s.order_num
        ");
        if ($stmtSubjects) {
            $subjects = $stmtSubjects->fetchAll(PDO::FETCH_ASSOC);
            foreach ($subjects as $subject) {
                $subjects_by_grade[$subject['grade_id']][] = $subject;
            }
        }
    }
} catch (PDOException $e) {
    // Silence errors here; the form will still render but without dynamic options
    if (isDevelopment()) {
        error_log("Error fetching grades/subjects: " . $e->getMessage());
    }
}

// Pre-fill form data if validation failed
$form_data = [
    'username' => $username ?? '',
    'email' => $email ?? '',
    'phone' => $phone ?? '',
    'experience' => $experience ?? '',
    'motivation' => $motivation ?? '',
    'selected_subjects' => $selected_subjects ?? []
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Candidature Enseignant - Julia Center E-Learning Platform">
    <meta name="keywords" content="candidature, enseignant, professeur, e-learning, éducation, Tunisie">
    <meta name="author" content="Julia Center">
    <title>Candidature Enseignant - Julia Center</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- Julia Academy Design System -->
    <link href="assets/css/custom.css" rel="stylesheet">
    
    <style>
        body {
            background: linear-gradient(135deg, var(--julia-navy) 0%, #2c5aa0 100%);
            min-height: 100vh;
            font-family: var(--bs-body-font-family);
        }
        
        .application-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }
        
        .application-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 8px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            max-width: 800px;
            width: 100%;
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--julia-navy) 0%, #2c5aa0 100%);
            color: white;
            text-align: center;
            padding: 40px 30px;
            position: relative;
        }
        
        .card-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="50" cy="50" r="1" fill="white" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.3;
        }
        
        .card-header h1 {
            margin: 0;
            font-size: 2.8rem;
            font-weight: 700;
            position: relative;
            z-index: 1;
            font-family: 'Playfair Display', serif;
        }
        
        .card-header h2 {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            color: white;
        }
        
        .card-header p {
            margin: 15px 0 0 0;
            opacity: 0.9;
            font-size: 1.2rem;
            position: relative;
            z-index: 1;
        }
        
        .card-body {
            padding: 50px 40px;
        }
        
        .section-title {
            color: var(--julia-navy);
            font-size: 1.4rem;
            font-weight: 600;
            margin: 30px 0 20px 0;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--julia-gold);
            display: flex;
            align-items: center;
            font-family: 'Playfair Display', serif;
        }
        
        .section-title:first-child {
            margin-top: 0;
        }
        
        .section-title i {
            margin-right: 12px;
            color: var(--julia-gold);
        }
        
        .form-floating {
            margin-bottom: 25px;
        }
        
        .form-floating .form-control,
        .form-floating .form-select {
            border: 1px solid var(--julia-border-color);
            border-radius: 8px;
            padding: 20px;
            font-size: 16px;
            transition: all 0.3s ease;
            min-height: 60px;
        }
        
        .form-floating textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }
        
        .form-floating .form-control:focus,
        .form-floating .form-select:focus {
            border-color: var(--julia-gold);
            box-shadow: 0 0 0 0.2rem rgba(212, 175, 55, 0.25);
        }
        
        .form-floating label {
            padding: 20px;
            color: var(--julia-navy);
            font-weight: 600;
        }
        
        .subjects-section {
            background: var(--julia-background-grey);
            border-radius: 8px;
            padding: 30px;
            margin: 25px 0;
            border-left: 4px solid var(--julia-navy);
        }
        
        .grade-group {
            margin-bottom: 30px;
        }
        
        .grade-title {
            color: white;
            font-weight: 600;
            font-size: 1.1rem;
            margin-bottom: 15px;
            padding: 10px 15px;
            background: linear-gradient(135deg, var(--julia-navy) 0%, #2c5aa0 100%);
            border-radius: 8px;
            display: inline-block;
            font-family: 'Playfair Display', serif;
        }
        
        .subject-checkbox {
            margin-bottom: 10px;
        }
        
        .form-check {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            background: white;
            border-radius: 8px;
            border: 1px solid var(--julia-border-color);
            transition: all 0.3s ease;
        }
        
        .form-check:hover {
            background: var(--julia-background-grey);
            border-color: var(--julia-navy);
        }
        
        .form-check-input:checked {
            background-color: var(--julia-navy);
            border-color: var(--julia-navy);
        }
        
        .form-check-input:focus {
            box-shadow: 0 0 0 0.2rem rgba(26, 43, 72, 0.25);
        }
        
        .form-check-label {
            color: var(--julia-text-dark);
            font-weight: 500;
            margin-left: 10px;
        }
        
        .btn-apply {
            background-color: var(--julia-gold);
            border: none;
            border-radius: 8px;
            padding: 20px 40px;
            font-size: 18px;
            font-weight: 600;
            color: var(--julia-navy);
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
            width: 100%;
            margin-top: 30px;
        }
        
        .btn-apply:hover {
            background-color: var(--julia-gold-hover);
            color: var(--julia-navy);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(212, 175, 55, 0.3);
        }
        
        .login-link {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid var(--julia-border-color);
            color: #6c757d;
        }
        
        .login-link a {
            color: var(--julia-navy);
            text-decoration: none;
            font-weight: 600;
        }
        
        .login-link a:hover {
            color: var(--julia-gold);
            text-decoration: underline;
        }
        
        .form-text {
            color: #6c757d;
            font-size: 0.9rem;
            margin-top: 8px;
            line-height: 1.4;
        }
        
        .requirements-box {
            background: linear-gradient(135deg, #e3f2fd 0%, #f3e5f5 100%);
            border-radius: 8px;
            padding: 25px;
            margin: 25px 0;
            border-left: 4px solid var(--julia-navy);
        }
        
        .requirements-box h6 {
            color: var(--julia-navy);
            margin-bottom: 15px;
            font-weight: 600;
            font-size: 1.1rem;
            font-family: 'Playfair Display', serif;
        }
        
        .requirements-box ul {
            margin: 0;
            padding-left: 20px;
            color: var(--julia-text-dark);
        }
        
        .requirements-box li {
            margin-bottom: 8px;
            line-height: 1.5;
        }
        
        .password-requirements {
            background: var(--julia-background-grey);
            border: 1px solid var(--julia-border-color);
            border-radius: 8px;
            padding: 16px;
            margin: 16px 0;
        }
        
        .password-requirements h6 {
            color: var(--julia-navy);
            margin-bottom: 10px;
            font-weight: 600;
            font-family: 'Playfair Display', serif;
        }
        
        .password-requirements ul {
            margin: 0;
            padding-left: 20px;
            color: var(--julia-text-dark);
        }
        
        .password-requirements li {
            margin-bottom: 4px;
        }
        
        @media (max-width: 768px) {
            .application-card {
                margin: 20px 10px;
                border-radius: 8px;
            }
            
            .card-header h1 {
                font-size: 2.2rem;
            }
            
            .card-body {
                padding: 30px 25px;
            }
            
            .subjects-section {
                padding: 20px;
            }
            
            .btn-apply {
                padding: 18px 30px;
                font-size: 16px;
            }
        }
        
        @media (max-width: 576px) {
            .application-container {
                padding: 20px 10px;
            }
            
            .card-header {
                padding: 30px 20px;
            }
            
            .card-body {
                padding: 25px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="application-container">
        <div class="application-card">
            <div class="card-header">
                <h1><i class="bi bi-mortarboard-fill"></i></h1>
                <h2>Candidature Enseignant</h2>
                <p>Rejoignez notre équipe pédagogique d'excellence</p>
            </div>
            
            <div class="card-body">
                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill"></i> <?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle-fill"></i> <?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <div class="requirements-box">
                    <h6><i class="bi bi-info-circle-fill"></i> Critères de candidature</h6>
                    <ul>
                        <li>Diplôme universitaire dans la matière à enseigner</li>
                        <li>Expérience d'enseignement (minimum 2 ans recommandé)</li>
                        <li>Maîtrise des outils numériques et plateformes d'e-learning</li>
                        <li>Excellente communication en français et/ou arabe</li>
                        <li>Passion pour l'enseignement et l'accompagnement des élèves</li>
                    </ul>
                </div>
                
                <form id="teacherApplicationForm" method="POST" action="">
                    <!-- Account Information Section -->
                    <div class="section-title">
                        <i class="bi bi-person-circle"></i>
                        Informations de compte
                    </div>
                    
                    <!-- Username Field -->
                    <div class="form-floating">
                        <input type="text" class="form-control" id="username" name="username" placeholder="Nom d'utilisateur" value="<?php echo htmlspecialchars($form_data['username']); ?>" required>
                        <label for="username">Nom d'utilisateur</label>
                        <div class="form-text">Choisissez un nom d'utilisateur unique (3-50 caractères)</div>
                    </div>
                    
                    <!-- Email Field -->
                    <div class="form-floating">
                        <input type="email" class="form-control" id="email" name="email" placeholder="Email" value="<?php echo htmlspecialchars($form_data['email']); ?>" required>
                        <label for="email">Adresse email professionnelle</label>
                        <div class="form-text">Cette adresse sera utilisée pour la connexion et les communications officielles</div>
                    </div>
                    
                    <!-- Password Field -->
                    <div class="form-floating">
                        <input type="password" class="form-control" id="password" name="password" placeholder="Mot de passe" required>
                        <label for="password">Mot de passe</label>
                        <div class="password-requirements">
                            <h6><i class="bi bi-shield-check"></i> Exigences du mot de passe :</h6>
                            <ul>
                                <li>Au moins 8 caractères</li>
                                <li>Au moins une lettre majuscule</li>
                                <li>Au moins une lettre minuscule</li>
                                <li>Au moins un chiffre</li>
                            </ul>
                        </div>
                    </div>
                    
                    <!-- Phone Field (Optional) -->
                    <div class="form-floating">
                        <input type="tel" class="form-control" id="phone" name="phone" placeholder="Téléphone" value="<?php echo htmlspecialchars($form_data['phone']); ?>">
                        <label for="phone">Numéro de téléphone (optionnel)</label>
                        <div class="form-text">Format: +216 XX XXX XXX ou XX XXX XXX</div>
                    </div>
                    
                    <!-- Subjects Section -->
                    <div class="section-title">
                        <i class="bi bi-book-fill"></i>
                        Matières souhaitées
                    </div>
                    
                    <div class="subjects-section">
                        <p class="text-muted mb-4">
                            <i class="bi bi-info-circle"></i>
                            Sélectionnez les matières que vous souhaitez enseigner. Vous pouvez choisir plusieurs matières dans différents niveaux.
                        </p>
                        
                        <?php if (!empty($subjects_by_grade)): ?>
                            <?php foreach ($grades as $grade): ?>
                                <?php if (isset($subjects_by_grade[$grade['id']])): ?>
                                    <div class="grade-group">
                                        <div class="grade-title">
                                            <?php echo htmlspecialchars($grade['name']); ?>
                                        </div>
                                        
                                        <?php foreach ($subjects_by_grade[$grade['id']] as $subject): ?>
                                            <div class="subject-checkbox">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" value="<?php echo $subject['id']; ?>" id="subject_<?php echo $subject['id']; ?>" name="subjects[]" <?php echo in_array($subject['id'], $form_data['selected_subjects']) ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="subject_<?php echo $subject['id']; ?>">
                                                        <?php echo htmlspecialchars($subject['name']); ?>
                                                    </label>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="alert alert-warning">
                                <i class="bi bi-exclamation-triangle"></i>
                                Aucune matière disponible pour le moment. Veuillez réessayer plus tard.
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Experience Section -->
                    <div class="section-title">
                        <i class="bi bi-briefcase-fill"></i>
                        Expérience professionnelle
                    </div>
                    
                    <!-- Experience Field -->
                    <div class="form-floating">
                        <textarea class="form-control" id="experience" name="experience" placeholder="Expérience" style="min-height: 150px;" required><?php echo htmlspecialchars($form_data['experience']); ?></textarea>
                        <label for="experience">Décrivez votre expérience d'enseignement</label>
                        <div class="form-text">
                            Mentionnez vos diplômes, expériences d'enseignement précédentes, certifications, 
                            et toute autre qualification pertinente (minimum 100 caractères)
                        </div>
                    </div>
                    
                    <!-- Motivation Section -->
                    <div class="section-title">
                        <i class="bi bi-heart-fill"></i>
                        Motivation
                    </div>
                    
                    <!-- Motivation Field -->
                    <div class="form-floating">
                        <textarea class="form-control" id="motivation" name="motivation" placeholder="Motivation" style="min-height: 150px;" required><?php echo htmlspecialchars($form_data['motivation']); ?></textarea>
                        <label for="motivation">Pourquoi souhaitez-vous rejoindre Julia Center ?</label>
                        <div class="form-text">
                            Expliquez votre motivation pour enseigner sur notre plateforme, votre vision pédagogique, 
                            et comment vous comptez contribuer au succès de nos étudiants (minimum 100 caractères)
                        </div>
                    </div>
                    
                    <!-- Submit Button -->
                    <button type="submit" class="btn btn-apply">
                        <i class="bi bi-send-fill"></i> Soumettre ma candidature
                    </button>
                </form>
                
                <div class="login-link">
                    Déjà candidat ? <a href="login.php">Se connecter pour voir le statut</a> | 
                    <a href="register.php">S'inscrire comme étudiant</a> | 
                    <a href="index.php">Retour à l'accueil</a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Form Validation and Enhancement -->
    <script>
        document.getElementById('teacherApplicationForm').addEventListener('submit', function(e) {
            const username = document.getElementById('username').value.trim();
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            const phone = document.getElementById('phone').value.trim();
            const experience = document.getElementById('experience').value.trim();
            const motivation = document.getElementById('motivation').value.trim();
            const subjects = document.querySelectorAll('input[name="subjects[]"]:checked');
            
            // Basic validation
            if (username.length < 3 || username.length > 50) {
                e.preventDefault();
                alert('Le nom d\'utilisateur doit contenir entre 3 et 50 caractères.');
                return;
            }
            
            if (!email) {
                e.preventDefault();
                alert('Veuillez entrer une adresse email valide.');
                return;
            }
            
            if (password.length < 8) {
                e.preventDefault();
                alert('Le mot de passe doit contenir au moins 8 caractères.');
                return;
            }
            
            // Password strength validation
            const hasUpperCase = /[A-Z]/.test(password);
            const hasLowerCase = /[a-z]/.test(password);
            const hasNumbers = /\d/.test(password);
            
            if (!hasUpperCase || !hasLowerCase || !hasNumbers) {
                e.preventDefault();
                alert('Le mot de passe doit contenir au moins une lettre majuscule, une lettre minuscule et un chiffre.');
                return;
            }
            
            if (subjects.length === 0) {
                e.preventDefault();
                alert('Veuillez sélectionner au moins une matière à enseigner.');
                return;
            }
            
            if (experience.length < 100) {
                e.preventDefault();
                alert('Veuillez décrire votre expérience plus en détail (minimum 100 caractères).');
                return;
            }
            
            if (motivation.length < 100) {
                e.preventDefault();
                alert('Veuillez expliquer votre motivation plus en détail (minimum 100 caractères).');
                return;
            }
            
            // Email format validation
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                alert('Veuillez entrer une adresse email valide.');
                return;
            }
            
            // Phone format validation (Tunisian format) - only if provided
            if (phone) {
                const phoneRegex = /^(\+216|216)?[2-9][0-9]{7}$/;
                const cleanPhone = phone.replace(/\s/g, '');
                if (!phoneRegex.test(cleanPhone)) {
                    e.preventDefault();
                    alert('Veuillez entrer un numéro de téléphone tunisien valide.');
                    return;
                }
            }
        });
        
        // Character counter for textarea fields
        function addCharacterCounter(textareaId, minChars) {
            const textarea = document.getElementById(textareaId);
            const counter = document.createElement('div');
            counter.className = 'form-text text-end';
            counter.style.fontSize = '0.8rem';
            textarea.parentNode.appendChild(counter);
            
            function updateCounter() {
                const length = textarea.value.length;
                const remaining = Math.max(0, minChars - length);
                if (remaining > 0) {
                    counter.textContent = `${length}/${minChars} caractères (${remaining} requis)`;
                    counter.style.color = '#dc3545';
                } else {
                    counter.textContent = `${length} caractères`;
                    counter.style.color = '#28a745';
                }
            }
            
            textarea.addEventListener('input', updateCounter);
            updateCounter();
        }
        
        // Add character counters
        addCharacterCounter('experience', 100);
        addCharacterCounter('motivation', 100);
        
        // Real-time password strength indicator
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const requirements = document.querySelector('.password-requirements');
            
            if (password.length >= 8) {
                requirements.style.borderLeftColor = '#28a745';
            } else {
                requirements.style.borderLeftColor = '#1e3c72';
            }
        });
        
        // Phone number formatting
        document.getElementById('phone').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            
            // Remove country code if present
            if (value.startsWith('216')) {
                value = value.substring(3);
            }
            
            // Format as XX XXX XXX
            if (value.length >= 2 && value.length <= 8) {
                value = value.replace(/(\d{2})(\d{3})?(\d{3})?/, function(match, p1, p2, p3) {
                    return p1 + (p2 ? ' ' + p2 : '') + (p3 ? ' ' + p3 : '');
                });
            }
            
            e.target.value = value;
        });
        
        // Subject selection feedback
        document.addEventListener('change', function(e) {
            if (e.target.type === 'checkbox' && e.target.name === 'subjects[]') {
                const checkedSubjects = document.querySelectorAll('input[name="subjects[]"]:checked');
                const feedback = document.querySelector('.subjects-section p');
                
                if (checkedSubjects.length > 0) {
                    feedback.innerHTML = `<i class="bi bi-check-circle-fill text-success"></i> ${checkedSubjects.length} matière(s) sélectionnée(s)`;
                } else {
                    feedback.innerHTML = `<i class="bi bi-info-circle"></i> Sélectionnez les matières que vous souhaitez enseigner. Vous pouvez choisir plusieurs matières dans différents niveaux.`;
                }
            }
        });
    </script>
</body>
</html>