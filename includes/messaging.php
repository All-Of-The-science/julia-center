<?php
/**
 * Success/Error Message System
 * Phase 14F: Consistent messaging across Julia Center platform
 * 
 * Provides centralized message handling for user feedback
 */

// Prevent direct access
if (!defined('ALLOW_CONFIG_ACCESS')) {
    define('ALLOW_CONFIG_ACCESS', true);
}

class MessageSystem {
    
    /**
     * Set a success message in session
     * @param string $message The success message
     * @param string $title Optional title for the message
     */
    public static function setSuccess($message, $title = 'Succès') {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['message'] = [
            'type' => 'success',
            'title' => $title,
            'message' => $message,
            'timestamp' => time()
        ];
    }
    
    /**
     * Set an error message in session
     * @param string $message The error message
     * @param string $title Optional title for the message
     */
    public static function setError($message, $title = 'Erreur') {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['message'] = [
            'type' => 'error',
            'title' => $title,
            'message' => $message,
            'timestamp' => time()
        ];
    }
    
    /**
     * Set an info message in session
     * @param string $message The info message
     * @param string $title Optional title for the message
     */
    public static function setInfo($message, $title = 'Information') {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['message'] = [
            'type' => 'info',
            'title' => $title,
            'message' => $message,
            'timestamp' => time()
        ];
    }
    
    /**
     * Set a warning message in session
     * @param string $message The warning message
     * @param string $title Optional title for the message
     */
    public static function setWarning($message, $title = 'Attention') {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['message'] = [
            'type' => 'warning',
            'title' => $title,
            'message' => $message,
            'timestamp' => time()
        ];
    }
    
    /**
     * Check if there's a message to display
     * @return bool
     */
    public static function hasMessage() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return isset($_SESSION['message']);
    }
    
    /**
     * Get and clear the message from session
     * @return array|null Message array or null if no message
     */
    public static function getMessage() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['message'])) {
            return null;
        }
        
        $message = $_SESSION['message'];
        unset($_SESSION['message']);
        
        return $message;
    }
    
    /**
     * Display the message as HTML alert
     * @param bool $dismissible Whether the alert can be dismissed
     * @param bool $auto_hide Whether to auto-hide after a delay
     * @return string HTML for the alert or empty string if no message
     */
    public static function displayMessage($dismissible = true, $auto_hide = true) {
        $message = self::getMessage();
        
        if (!$message) {
            return '';
        }
        
        $type = $message['type'];
        $title = htmlspecialchars($message['title']);
        $text = htmlspecialchars($message['message']);
        
        // Map message types to Bootstrap alert classes
        $alertClass = 'alert-primary';
        $icon = 'fas fa-info-circle';
        
        switch ($type) {
            case 'success':
                $alertClass = 'alert-success';
                $icon = 'fas fa-check-circle';
                break;
            case 'error':
                $alertClass = 'alert-danger';
                $icon = 'fas fa-exclamation-triangle';
                break;
            case 'warning':
                $alertClass = 'alert-warning';
                $icon = 'fas fa-exclamation-circle';
                break;
            case 'info':
                $alertClass = 'alert-info';
                $icon = 'fas fa-info-circle';
                break;
        }
        
        $dismissButton = $dismissible ? '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>' : '';
        $fadeClass = $dismissible ? 'fade show' : '';
        $autoHideClass = $auto_hide ? 'jc-auto-hide' : '';
        
        return "
        <div class=\"alert {$alertClass} {$fadeClass} {$autoHideClass} jc-message-alert\" role=\"alert\">
            <i class=\"{$icon} me-2\"></i>
            <strong>{$title}!</strong> {$text}
            {$dismissButton}
        </div>";
    }
    
    /**
     * Display multiple messages as HTML alerts
     * @param array $messages Array of message arrays
     * @param bool $dismissible Whether the alerts can be dismissed
     * @return string HTML for the alerts
     */
    public static function displayMultipleMessages($messages, $dismissible = true) {
        if (empty($messages)) {
            return '';
        }
        
        $html = '';
        foreach ($messages as $message) {
            // Temporarily store message in session to use displayMessage
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['message'] = $message;
            $html .= self::displayMessage($dismissible, false);
        }
        
        return $html;
    }
    
    /**
     * Add JavaScript for message handling
     * @param int $autoHideDelay Delay in milliseconds before auto-hiding (default: 5000)
     * @return string JavaScript code
     */
    public static function getMessageScript($autoHideDelay = 5000) {
        return "
        <script>
        // Julia Center Message System JavaScript
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-hide messages after delay
            const autoHideMessages = document.querySelectorAll('.jc-auto-hide');
            autoHideMessages.forEach(function(message) {
                setTimeout(function() {
                    if (message.parentNode) {
                        // Fade out animation
                        message.style.transition = 'opacity 0.5s ease-out';
                        message.style.opacity = '0';
                        
                        setTimeout(function() {
                            if (message.parentNode) {
                                message.remove();
                            }
                        }, 500);
                    }
                }, {$autoHideDelay});
            });
            
            // Smooth scroll to message
            const messages = document.querySelectorAll('.jc-message-alert');
            if (messages.length > 0) {
                messages[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
        </script>";
    }
    
    /**
     * Validate form and set appropriate message
     * @param bool $isValid Whether the form validation passed
     * @param string $successMessage Message to show on success
     * @param string $errorMessage Message to show on error
     * @param array $errors Array of validation errors (optional)
     */
    public static function handleFormValidation($isValid, $successMessage, $errorMessage, $errors = []) {
        if ($isValid) {
            self::setSuccess($successMessage);
        } else {
            if (!empty($errors)) {
                $errorText = $errorMessage . " " . implode(', ', $errors);
            } else {
                $errorText = $errorMessage;
            }
            self::setError($errorText);
        }
    }
    
    /**
     * Handle database operation result
     * @param mixed $result Database operation result
     * @param string $successMessage Message to show on success
     * @param string $errorMessage Message to show on error
     */
    public static function handleDatabaseResult($result, $successMessage, $errorMessage) {
        if ($result) {
            self::setSuccess($successMessage);
        } else {
            self::setError($errorMessage);
        }
    }
}

// Convenience functions for backward compatibility
function setSuccessMessage($message, $title = 'Succès') {
    MessageSystem::setSuccess($message, $title);
}

function setErrorMessage($message, $title = 'Erreur') {
    MessageSystem::setError($message, $title);
}

function setInfoMessage($message, $title = 'Information') {
    MessageSystem::setInfo($message, $title);
}

function setWarningMessage($message, $title = 'Attention') {
    MessageSystem::setWarning($message, $title);
}

function displayMessage($dismissible = true, $auto_hide = true) {
    return MessageSystem::displayMessage($dismissible, $auto_hide);
}

function hasMessage() {
    return MessageSystem::hasMessage();
}
?>