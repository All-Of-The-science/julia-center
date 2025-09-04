<?php
// Include session initialization - this now handles session start properly
require_once 'session_init.php';

// Include database connection
require_once 'db_connect.php';

// Include authentication functions
require_once 'auth.php';

// Redirect logged-in users to their appropriate dashboard
if (isLoggedIn()) {
    $user_role = getUserRole();
    switch ($user_role) {
        case 'student':
            header('Location: student_dashboard.php');
            exit();
        case 'teacher':
            header('Location: teacher/index.php');
            exit();
        case 'manager':
            header('Location: manager/index.php');
            exit();
        default:
            header('Location: student_dashboard.php');
            exit();
    }
}

// Variables are handled by MessageSystem now
$grades = [];

// Fetch grades list for the select dropdown (ordered)
try {
    $pdoGrades = getDBConnection();
    if ($pdoGrades) {
        $stmtGrades = $pdoGrades->query("SELECT id, name FROM grades ORDER BY order_num");
        if ($stmtGrades) {
            $grades = $stmtGrades->fetchAll(PDO::FETCH_ASSOC);
        }
    }
} catch (PDOException $e) {
    // Silence errors here; the form will still render but without dynamic options
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $grade_id = $_POST['grade'] ?? '';
    
    // Validate form data
    $errors = [];
    
    // Validate username
    if (strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = "Le nom d'utilisateur doit contenir entre 3 et 50 caractères.";
    }
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'adresse email n'est pas valide.";
    }
    
    // Validate password
    if (strlen($password) < 8) {
        $errors[] = "Le mot de passe doit contenir au moins 8 caractères.";
    } elseif (!preg_match('/[A-Z]/', $password) || 
              !preg_match('/[a-z]/', $password) || 
              !preg_match('/[0-9]/', $password)) {
        $errors[] = "Le mot de passe doit contenir au moins une lettre majuscule, une lettre minuscule et un chiffre.";
    }
    
    // Validate grade
    if (empty($grade_id) || !is_numeric($grade_id)) {
        $errors[] = "Veuillez sélectionner votre niveau scolaire.";
    }
    
    // If no validation errors, proceed with registration
    if (empty($errors)) {
        try {
            // Get database connection
            $pdo = getDBConnection();
            
            if ($pdo) {
                // Ensure selected grade exists
                $stmt = $pdo->prepare("SELECT id FROM grades WHERE id = ?");
                $stmt->execute([$grade_id]);
                if ($stmt->rowCount() === 0) {
                    MessageSystem::setError("Le niveau sélectionné n'existe pas.");
                } else {
                    // Check if username already exists
                    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
                    $stmt->execute([$username]);
                    
                    if ($stmt->rowCount() > 0) {
                        MessageSystem::setError("Ce nom d'utilisateur est déjà pris.");
                    } else {
                        // Check if email already exists
                        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                        $stmt->execute([$email]);
                        
                        if ($stmt->rowCount() > 0) {
                            MessageSystem::setError("Cette adresse email est déjà utilisée.");
                        } else {
                            // Hash the password
                            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                            
                            // Insert new user with default values
                            $sql = "INSERT INTO users (username, email, password, role, grade_id, premium_status, premium_expires_at, language_preference, created_at, updated_at) 
                                    VALUES (?, ?, ?, 'student', ?, 0, NULL, 'fr', NOW(), NOW())";
                            
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([$username, $email, $hashed_password, $grade_id]);
                            
                            if ($stmt->rowCount() > 0) {
                                MessageSystem::setSuccess("Inscription réussie! Vous pouvez maintenant vous connecter.");
                                // Clear form data on success
                                $username = '';
                                $email = '';
                                $grade_id = '';
                            } else {
                                MessageSystem::setError("Une erreur s'est produite lors de l'inscription. Veuillez réessayer.");
                            }
                        }
                    }
                }
            } else {
                MessageSystem::setError("Impossible de se connecter à la base de données.");
            }
        } catch (PDOException $e) {
            if (isDevelopment()) {
                MessageSystem::setError("Erreur de base de données: " . $e->getMessage());
            } else {
                MessageSystem::setError("Une erreur s'est produite. Veuillez réessayer plus tard.");
            }
        }
    } else {
        MessageSystem::setError(implode(', ', $errors));
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Inscription - Plateforme E-Learning Julia Center">
    <meta name="keywords" content="inscription, e-learning, éducation, Tunisie, étudiants">
    <meta name="author" content="Julia Center">
    <title>Inscription - Julia Center</title>
    
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        body {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .registration-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .registration-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            max-width: 500px;
            width: 100%;
        }
        
        .card-header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            text-align: center;
            padding: 30px 20px;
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
            font-size: 2.5rem;
            font-weight: 700;
            position: relative;
            z-index: 1;
        }
        
        .card-header p {
            margin: 10px 0 0 0;
            opacity: 0.9;
            font-size: 1.1rem;
            position: relative;
            z-index: 1;
        }
        
        .card-body {
            padding: 40px 30px;
        }
        
        .form-floating {
            margin-bottom: 20px;
        }
        
        .form-floating .form-control {
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 15px 20px;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        
        .form-floating .form-control:focus {
            border-color: #1e3c72;
            box-shadow: 0 0 0 0.2rem rgba(30, 60, 114, 0.25);
        }
        
        .form-floating label {
            padding: 15px 20px;
            color: #6c757d;
        }
        
        .btn-register {
            background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
            border: none;
            border-radius: 12px;
            padding: 15px 30px;
            font-size: 18px;
            font-weight: 600;
            color: #1e3c72;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
            width: 100%;
            margin-top: 10px;
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(255, 215, 0, 0.3);
            color: #1e3c72;
        }
        
        .login-link {
            text-align: center;
            margin-top: 25px;
            color: #6c757d;
        }
        
        .login-link a {
            color: #1e3c72;
            text-decoration: none;
            font-weight: 600;
        }
        
        .login-link a:hover {
            text-decoration: underline;
        }
        
        .form-text {
            color: #6c757d;
            font-size: 0.875rem;
            margin-top: 5px;
        }
        
        .password-requirements {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-top: 10px;
            border-left: 4px solid #1e3c72;
        }
        
        .password-requirements h6 {
            color: #1e3c72;
            margin-bottom: 10px;
            font-weight: 600;
        }
        
        .password-requirements ul {
            margin: 0;
            padding-left: 20px;
            color: #6c757d;
        }
        
        .password-requirements li {
            margin-bottom: 5px;
        }
        
        @media (max-width: 576px) {
            .registration-card {
                margin: 10px;
                border-radius: 15px;
            }
            
            .card-header h1 {
                font-size: 2rem;
            }
            
            .card-body {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="registration-container">
        <div class="registration-card">
            <div class="card-header">
                <h1><i class="bi bi-person-plus-fill"></i></h1>
                <h2>Inscription</h2>
                <p>Rejoignez Julia Center pour votre apprentissage en ligne</p>
            </div>
            
            <div class="card-body">
                
                <form id="registrationForm" method="POST" action="">
                    <!-- Username Field -->
                    <div class="form-floating">
                        <input type="text" class="form-control" id="username" name="username" placeholder="Nom d'utilisateur" value="<?php echo htmlspecialchars($username ?? ''); ?>" required>
                        <label for="username">Nom d'utilisateur</label>
                        <div class="form-text">Choisissez un nom d'utilisateur unique (3-50 caractères)</div>
                    </div>
                    
                    <!-- Email Field -->
                    <div class="form-floating">
                        <input type="email" class="form-control" id="email" name="email" placeholder="Email" value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
                        <label for="email">Adresse email</label>
                        <div class="form-text">Votre email sera utilisé pour la connexion et les communications</div>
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
                    
                    <!-- Grade Selection Field -->
                    <div class="form-floating">
                        <select class="form-select" id="grade" name="grade" required>
                            <option value="">Sélectionnez votre niveau</option>
                            <?php foreach ($grades as $grade): ?>
                                <option value="<?php echo htmlspecialchars($grade['id']); ?>" <?php echo (isset($grade_id) && (string)$grade_id === (string)$grade['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($grade['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <label for="grade">Niveau scolaire</label>
                        <div class="form-text">Sélectionnez votre niveau actuel pour accéder aux cours appropriés</div>
                    </div>
                    
                    <!-- Submit Button -->
                    <button type="submit" class="btn btn-register">
                        <i class="bi bi-person-plus"></i> Créer mon compte
                    </button>
                </form>
                
                <div class="login-link">
                    Déjà inscrit ? <a href="login.php">Se connecter</a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" crossorigin="anonymous"></script>
    
    <!-- Enhanced Form Validation - Phase 14E -->
    <script>
        // Form validation function
        function validateRegistrationForm() {
            const username = document.getElementById('username');
            const email = document.getElementById('email');
            const password = document.getElementById('password');
            const grade = document.getElementById('grade');
            let isValid = true;
            
            // Clear previous validation states
            [username, email, password, grade].forEach(field => {
                field.classList.remove('is-valid', 'is-invalid');
            });
            clearErrorMessages();
            
            // Username validation
            const usernameValue = username.value.trim();
            if (!usernameValue) {
                showFieldError(username, 'Le nom d\'utilisateur est requis.');
                isValid = false;
            } else if (usernameValue.length < 3) {
                showFieldError(username, 'Le nom d\'utilisateur doit contenir au moins 3 caractères.');
                isValid = false;
            } else if (usernameValue.length > 50) {
                showFieldError(username, 'Le nom d\'utilisateur ne peut pas dépasser 50 caractères.');
                isValid = false;
            } else if (!/^[a-zA-Z0-9_]+$/.test(usernameValue)) {
                showFieldError(username, 'Le nom d\'utilisateur ne peut contenir que des lettres, chiffres et tirets bas.');
                isValid = false;
            } else {
                showFieldSuccess(username);
            }
            
            // Email validation
            const emailValue = email.value.trim();
            if (!emailValue) {
                showFieldError(email, 'L\'adresse email est requise.');
                isValid = false;
            } else {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(emailValue)) {
                    showFieldError(email, 'Veuillez entrer une adresse email valide.');
                    isValid = false;
                } else {
                    showFieldSuccess(email);
                }
            }
            
            // Password validation with detailed requirements
            const passwordValue = password.value;
            const passwordErrors = [];
            
            if (!passwordValue) {
                showFieldError(password, 'Le mot de passe est requis.');
                isValid = false;
            } else {
                if (passwordValue.length < 8) {
                    passwordErrors.push('au moins 8 caractères');
                }
                if (!/[A-Z]/.test(passwordValue)) {
                    passwordErrors.push('une lettre majuscule');
                }
                if (!/[a-z]/.test(passwordValue)) {
                    passwordErrors.push('une lettre minuscule');
                }
                if (!/\d/.test(passwordValue)) {
                    passwordErrors.push('un chiffre');
                }
                
                if (passwordErrors.length > 0) {
                    const errorMessage = 'Le mot de passe doit contenir : ' + passwordErrors.join(', ') + '.';
                    showFieldError(password, errorMessage);
                    isValid = false;
                } else {
                    showFieldSuccess(password);
                }
            }
            
            // Grade validation
            if (!grade.value) {
                showFieldError(grade, 'Veuillez sélectionner votre niveau scolaire.');
                isValid = false;
            } else {
                showFieldSuccess(grade);
            }
            
            return isValid;
        }
        
        // Show field error with Bootstrap styling
        function showFieldError(field, message) {
            field.classList.add('is-invalid');
            field.classList.remove('is-valid');
            
            let errorDiv = field.parentNode.querySelector('.invalid-feedback');
            if (!errorDiv) {
                errorDiv = document.createElement('div');
                errorDiv.classList.add('invalid-feedback');
                field.parentNode.appendChild(errorDiv);
            }
            errorDiv.textContent = message;
            errorDiv.style.display = 'block';
        }
        
        // Show field success with Bootstrap styling
        function showFieldSuccess(field) {
            field.classList.add('is-valid');
            field.classList.remove('is-invalid');
            
            const errorDiv = field.parentNode.querySelector('.invalid-feedback');
            if (errorDiv) {
                errorDiv.style.display = 'none';
            }
        }
        
        // Clear all error messages
        function clearErrorMessages() {
            const errorDivs = document.querySelectorAll('.invalid-feedback');
            errorDivs.forEach(div => div.style.display = 'none');
        }
        
        // Real-time validation on blur
        document.getElementById('username').addEventListener('blur', function() {
            const usernameValue = this.value.trim();
            if (usernameValue) {
                if (usernameValue.length >= 3 && usernameValue.length <= 50 && /^[a-zA-Z0-9_]+$/.test(usernameValue)) {
                    showFieldSuccess(this);
                }
            }
        });
        
        document.getElementById('email').addEventListener('blur', function() {
            const emailValue = this.value.trim();
            if (emailValue) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (emailRegex.test(emailValue)) {
                    showFieldSuccess(this);
                }
            }
        });
        
        document.getElementById('grade').addEventListener('change', function() {
            if (this.value) {
                showFieldSuccess(this);
            }
        });
        
        // Enhanced password strength indicator
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const requirements = document.querySelector('.password-requirements');
            const requirementsList = requirements.querySelector('ul').children;
            
            // Check each requirement
            const checks = [
                password.length >= 8,
                /[A-Z]/.test(password),
                /[a-z]/.test(password),
                /\d/.test(password)
            ];
            
            let metRequirements = 0;
            
            // Update visual indicators for each requirement
            Array.from(requirementsList).forEach((li, index) => {
                if (checks[index]) {
                    li.style.color = '#28a745';
                    li.innerHTML = '<i class="bi bi-check-circle-fill me-2"></i>' + li.textContent.replace(/^[^A-Za-z]*/, '');
                    metRequirements++;
                } else {
                    li.style.color = '#6c757d';
                    li.innerHTML = '<i class="bi bi-circle me-2"></i>' + li.textContent.replace(/^[^A-Za-z]*/, '');
                }
            });
            
            // Update border color based on strength
            if (metRequirements === 4) {
                requirements.style.borderLeftColor = '#28a745';
                requirements.style.backgroundColor = 'rgba(40, 167, 69, 0.1)';
            } else if (metRequirements >= 2) {
                requirements.style.borderLeftColor = '#ffc107';
                requirements.style.backgroundColor = 'rgba(255, 193, 7, 0.1)';
            } else {
                requirements.style.borderLeftColor = '#dc3545';
                requirements.style.backgroundColor = 'rgba(220, 53, 69, 0.1)';
            }
            
            // Real-time validation for password field
            if (password.length > 0) {
                const passwordErrors = [];
                if (password.length < 8) passwordErrors.push('au moins 8 caractères');
                if (!/[A-Z]/.test(password)) passwordErrors.push('une lettre majuscule');
                if (!/[a-z]/.test(password)) passwordErrors.push('une lettre minuscule');
                if (!/\d/.test(password)) passwordErrors.push('un chiffre');
                
                if (passwordErrors.length === 0) {
                    showFieldSuccess(this);
                }
            }
        });
        
        // Enhanced form submission
        document.getElementById('registrationForm').addEventListener('submit', function(e) {
            if (!validateRegistrationForm()) {
                e.preventDefault();
                
                // Add shake animation
                this.style.animation = 'shake 0.5s ease-in-out';
                setTimeout(() => {
                    this.style.animation = '';
                }, 500);
                
                // Focus on first invalid field
                const firstInvalid = this.querySelector('.is-invalid');
                if (firstInvalid) {
                    firstInvalid.focus();
                }
            } else {
                // Show loading state on submit button
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Création du compte...';
                submitBtn.disabled = true;
                
                // Re-enable button after timeout (in case of server error)
                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }, 15000);
            }
        });
        
        // Add CSS animations and improvements
        const style = document.createElement('style');
        style.textContent = `
            @keyframes shake {
                0%, 100% { transform: translateX(0); }
                25% { transform: translateX(-5px); }
                75% { transform: translateX(5px); }
            }
            .invalid-feedback {
                font-size: 0.875rem;
                margin-top: 0.25rem;
            }
            .password-requirements {
                transition: all 0.3s ease;
                border-radius: 8px;
                padding: 15px;
                margin-top: 10px;
            }
            .password-requirements ul {
                margin-bottom: 0;
            }
            .password-requirements li {
                transition: all 0.3s ease;
                margin-bottom: 5px;
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>
