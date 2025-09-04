<?php
// Include session initialization for proper session handling
require_once 'session_init.php';

// Include database connection
require_once 'db_connect.php';

// Include authentication functions
require_once 'auth.php';

// Redirect logged-in users to their appropriate dashboard
if (isLoggedIn()) {
    // CRITICAL FIX: Refresh user role from database in case it was updated after login
    // This fixes the issue where approved teachers can't access teacher dashboard
    refreshUserRole();
    
    $user_role = getUserRole();
    $user_id = getUserId();
    
    // Check if student has a teacher application
    if ($user_role === 'student') {
        $pdo = getDBConnection();
        if ($pdo) {
            $stmt = $pdo->prepare("SELECT id, status FROM teacher_applications WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $application = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($application) {
                // User has a teacher application, redirect to status page
                header('Location: teacher-application-status.php');
                exit();
            }
        }
        // Regular student without application
        header('Location: student_dashboard.php');
        exit();
    } elseif ($user_role === 'teacher') {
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

// Variables are handled by MessageSystem now

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Validate form data
    $errors = [];
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'adresse email n'est pas valide.";
    }
    
    // Validate password
    if (empty($password)) {
        $errors[] = "Le mot de passe est requis.";
    }
    
    // If no validation errors, proceed with login
    if (empty($errors)) {
        try {
            // Get database connection
            $pdo = getDBConnection();
            
            if ($pdo) {
                // Fetch user by email
                $stmt = $pdo->prepare("SELECT id, username, email, password, role, grade_id, premium_status, premium_expires_at, language_preference 
                                      FROM users 
                                      WHERE email = ?");
                $stmt->execute([$email]);
                
                if ($stmt->rowCount() > 0) {
                    $user = $stmt->fetch();
                    
                    // Verify password
                    if (password_verify($password, $user['password'])) {
                        // Password is correct, set session variables
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['email'] = $user['email'];
                        $_SESSION['role'] = $user['role'];
                        $_SESSION['grade_id'] = $user['grade_id'];
                        $_SESSION['premium_status'] = $user['premium_status'];
                        $_SESSION['premium_expires_at'] = $user['premium_expires_at'];
                        $_SESSION['language_preference'] = $user['language_preference'];
                        $_SESSION['login_time'] = time();
                        
                        // Update updated_at timestamp (last_login column doesn't exist yet)
                        $updateStmt = $pdo->prepare("UPDATE users SET updated_at = NOW() WHERE id = ?");
                        $updateStmt->execute([$user['id']]);
                        
                        // Check if there's a redirect URL stored in session
                        if (isset($_SESSION['redirect_after_login']) && !empty($_SESSION['redirect_after_login'])) {
                            $redirect_url = $_SESSION['redirect_after_login'];
                            unset($_SESSION['redirect_after_login']); // Clear the redirect URL
                            header('Location: ' . $redirect_url);
                            exit();
                        }
                        
                        // CRITICAL FIX: Refresh role from database in case it was updated since last login
                        refreshUserRole();
                        $current_role = getUserRole(); // Get the refreshed role
                        
                        // Check if student has a teacher application before redirecting
                        if ($current_role === 'student') {
                            $stmt = $pdo->prepare("SELECT id, status FROM teacher_applications WHERE user_id = ?");
                            $stmt->execute([$user['id']]);
                            $application = $stmt->fetch(PDO::FETCH_ASSOC);
                            
                            if ($application) {
                                // User has a teacher application, redirect to status page
                                header('Location: teacher-application-status.php');
                                exit();
                            }
                            // Regular student without application
                            header('Location: student_dashboard.php');
                            exit();
                        }
                        
                        // Redirect based on role for non-students
                        switch ($current_role) {
                            case 'teacher':
                                header('Location: teacher/index.php');
                                exit();
                                break;
                            case 'manager':
                                header('Location: manager/index.php');
                                exit();
                                break;
                            default:
                                header('Location: student_dashboard.php');
                                exit();
                        }
                    } else {
                        MessageSystem::setError("Email ou mot de passe incorrect.");
                    }
                } else {
                    MessageSystem::setError("Email ou mot de passe incorrect.");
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
    <meta name="description" content="Connexion - Plateforme E-Learning Julia Center">
    <meta name="keywords" content="connexion, e-learning, éducation, Tunisie, étudiants">
    <meta name="author" content="Julia Center">
    <title>Connexion - Julia Center</title>
    
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        body {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            max-width: 450px;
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
        
        .btn-login {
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
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(255, 215, 0, 0.3);
            color: #1e3c72;
        }
        
        .register-link {
            text-align: center;
            margin-top: 25px;
            color: #6c757d;
        }
        
        .register-link a {
            color: #1e3c72;
            text-decoration: none;
            font-weight: 600;
        }
        
        .register-link a:hover {
            text-decoration: underline;
        }
        
        .form-text {
            color: #6c757d;
            font-size: 0.875rem;
            margin-top: 5px;
        }
        
        .forgot-password {
            text-align: center;
            margin-top: 20px;
        }
        
        .forgot-password a {
            color: #6c757d;
            text-decoration: none;
            font-size: 0.9rem;
        }
        
        .forgot-password a:hover {
            color: #1e3c72;
            text-decoration: underline;
        }
        
        @media (max-width: 576px) {
            .login-card {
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
    <div class="login-container">
        <div class="login-card">
            <div class="card-header">
                <h1><i class="bi bi-person-circle"></i></h1>
                <h2>Connexion</h2>
                <p>Accédez à votre espace d'apprentissage</p>
            </div>
            
            <div class="card-body">
                
                <form id="loginForm" method="POST" action="">
                    <!-- Email Field -->
                    <div class="form-floating">
                        <input type="email" class="form-control" id="email" name="email" placeholder="Email" value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
                        <label for="email">Adresse email</label>
                        <div class="form-text">Entrez l'email utilisé lors de l'inscription</div>
                    </div>
                    
                    <!-- Password Field -->
                    <div class="form-floating">
                        <input type="password" class="form-control" id="password" name="password" placeholder="Mot de passe" required>
                        <label for="password">Mot de passe</label>
                        <div class="form-text">Entrez votre mot de passe</div>
                    </div>
                    
                    <!-- Submit Button -->
                    <button type="submit" class="btn btn-login">
                        <i class="bi bi-box-arrow-in-right"></i> Se connecter
                    </button>
                </form>
                
                <!-- Forgot password functionality not implemented yet
                <div class="forgot-password">
                    <a href="#">Mot de passe oublié ?</a>
                </div>
                -->
                
                <div class="register-link">
                    Pas encore de compte ? <a href="register.php">S'inscrire</a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" crossorigin="anonymous"></script>
    
    <!-- Enhanced Form Validation - Phase 14E -->
    <script>
        // Form validation function
        function validateLoginForm() {
            const form = document.getElementById('loginForm');
            const email = document.getElementById('email');
            const password = document.getElementById('password');
            let isValid = true;
            
            // Remove previous validation classes
            email.classList.remove('is-valid', 'is-invalid');
            password.classList.remove('is-valid', 'is-invalid');
            
            // Clear previous error messages
            clearErrorMessages();
            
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
            
            // Password validation
            if (!password.value) {
                showFieldError(password, 'Le mot de passe est requis.');
                isValid = false;
            } else if (password.value.length < 3) {
                showFieldError(password, 'Le mot de passe est trop court.');
                isValid = false;
            } else {
                showFieldSuccess(password);
            }
            
            return isValid;
        }
        
        // Show field error with Bootstrap styling
        function showFieldError(field, message) {
            field.classList.add('is-invalid');
            field.classList.remove('is-valid');
            
            // Create or update error message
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
            
            // Hide error message if exists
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
        
        // Real-time validation on input
        document.getElementById('email').addEventListener('blur', function() {
            const emailValue = this.value.trim();
            if (emailValue) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (emailRegex.test(emailValue)) {
                    showFieldSuccess(this);
                } else {
                    showFieldError(this, 'Format d\'email invalide.');
                }
            }
        });
        
        document.getElementById('password').addEventListener('blur', function() {
            if (this.value && this.value.length >= 3) {
                showFieldSuccess(this);
            }
        });
        
        // Enhanced form submission
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            if (!validateLoginForm()) {
                e.preventDefault();
                // Add shake animation to form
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
                submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Connexion...';
                submitBtn.disabled = true;
                
                // Re-enable button after timeout (in case of server error)
                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }, 10000);
            }
        });
        
        // Add shake animation CSS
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
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>