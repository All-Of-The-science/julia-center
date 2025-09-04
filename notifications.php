<?php
/**
 * Unified Notification System for Julia Center
 * Consolidated all notification functions to prevent redeclaration errors
 */

// Prevent multiple inclusions
if (defined('NOTIFICATIONS_LOADED')) {
    return;
}
define('NOTIFICATIONS_LOADED', true);

require_once __DIR__ . '/db_connect.php';

// Helper function to check if we're in development mode
if (!function_exists('isDevelopment')) {
    function isDevelopment() {
        return defined('ENVIRONMENT') && ENVIRONMENT === 'development';
    }
}

/**
 * Create a new notification
 * @param int $user_id The user who should receive the notification
 * @param string $type Notification type from enum
 * @param string $title Short notification title
 * @param string $message Detailed notification message
 * @param int|null $related_id ID of related record (exercise_id, message_id, etc.)
 * @return bool Success status
 */
if (!function_exists('createNotification')) {
    function createNotification($user_id, $type, $title, $message, $related_id = null) {
        try {
            $pdo = getDBConnection();
            if (!$pdo) {
                if (isDevelopment()) {
                    error_log("Notification Error: Database connection failed");
                }
                return false;
            }

            // Valid notification types
            $valid_types = [
                'exercise_message', 'exercise_meeting', 'payment_approved', 'payment_rejected',
                'teacher_approved', 'teacher_rejected', 'lesson_added', 'quiz_added',
                'live_session_scheduled', 'live_session_reminder', 'premium_expired', 'general',
                'payment_request'
            ];

            if (!in_array($type, $valid_types)) {
                if (isDevelopment()) {
                    error_log("Notification Error: Invalid type '$type'");
                }
                return false;
            }

            // Check if user exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            if (!$stmt->fetch()) {
                if (isDevelopment()) {
                    error_log("Notification Error: User ID $user_id not found");
                }
                return false;
            }

            // Insert notification
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, type, title, message, related_id, is_read, created_at)
                VALUES (?, ?, ?, ?, ?, 0, NOW())
            ");
            
            $result = $stmt->execute([$user_id, $type, $title, $message, $related_id]);
            
            if ($result && isDevelopment()) {
                error_log("Notification created: Type=$type, User=$user_id, Title=$title");
            }
            
            return $result;
        } catch (Exception $e) {
            if (isDevelopment()) {
                error_log("Notification Error: " . $e->getMessage());
            }
            return false;
        }
    }
}

/**
 * Get notifications for a user with grouping
 * @param int $user_id User ID
 * @param int $limit Maximum number of notification groups to return
 * @param bool $unread_only Whether to return only unread notifications
 * @return array Array of notification groups
 */
if (!function_exists('getUserNotifications')) {
    function getUserNotifications($user_id, $limit = 20, $unread_only = false) {
        try {
            $pdo = getDBConnection();
            if (!$pdo) {
                return [];
            }

            $unread_filter = $unread_only ? " AND is_read = 0" : "";
            
            // Get notifications grouped by type and related_id for better UX
            $stmt = $pdo->prepare("
                SELECT 
                    n.id,
                    n.type,
                    n.title,
                    n.message,
                    n.related_id,
                    n.is_read,
                    n.created_at,
                    COUNT(*) as group_count,
                    MAX(n.created_at) as latest_date,
                    MIN(n.is_read) as has_unread
                FROM notifications n
                WHERE n.user_id = ? $unread_filter
                GROUP BY n.type, COALESCE(n.related_id, n.id)
                ORDER BY latest_date DESC, has_unread ASC
                LIMIT ?
            ");
            
            $stmt->execute([$user_id, $limit]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            if (isDevelopment()) {
                error_log("Get Notifications Error: " . $e->getMessage());
            }
            return [];
        }
    }
}

/**
 * Get unread notification count for a user (counting groups, not individual notifications)
 * @param int $user_id User ID
 * @return int Number of unread notification groups
 */
if (!function_exists('getUnreadNotificationCount')) {
    function getUnreadNotificationCount($user_id) {
        try {
            $pdo = getDBConnection();
            if (!$pdo) {
                return 0;
            }

            // Count groups that have at least one unread notification
            $stmt = $pdo->prepare("
                SELECT COUNT(DISTINCT CONCAT(n.type, '-', COALESCE(n.related_id, n.id))) as group_count
                FROM notifications n
                WHERE n.user_id = ? AND n.is_read = 0
            ");
            $stmt->execute([$user_id]);
            return (int)$stmt->fetchColumn();
            
        } catch (Exception $e) {
            if (isDevelopment()) {
                error_log("Get Unread Count Error: " . $e->getMessage());
            }
            return 0;
        }
    }
}

/**
 * Alternative function name for backward compatibility
 */
if (!function_exists('getUnreadNotificationsCount')) {
    function getUnreadNotificationsCount($user_id = null) {
        if ($user_id === null && function_exists('getUserId')) {
            $user_id = getUserId();
        }
        
        if (!$user_id) {
            return 0;
        }
        
        return getUnreadNotificationCount($user_id);
    }
}

/**
 * Get recent notifications for a user (alternative function for backward compatibility)
 * @param int $user_id User ID
 * @param int $limit Maximum notifications to return
 * @param bool $unread_only Whether to return only unread notifications
 * @return array Array of notifications
 */
if (!function_exists('getNotifications')) {
    function getNotifications($user_id = null, $limit = 20, $unread_only = false) {
        if ($user_id === null && function_exists('getUserId')) {
            $user_id = getUserId();
        }
        
        if (!$user_id) {
            return [];
        }
        
        $db = getDBConnection();
        if ($db === null) {
            return [];
        }
        
        try {
            $where_clause = "WHERE user_id = ?";
            $params = [$user_id];
            
            if ($unread_only) {
                $where_clause .= " AND is_read = 0";
            }
            
            $stmt = $db->prepare("
                SELECT * 
                FROM notifications 
                {$where_clause}
                ORDER BY created_at DESC 
                LIMIT ?
            ");
            $params[] = $limit;
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            if (isDevelopment()) {
                error_log("Error getting notifications: " . $e->getMessage());
            }
            return [];
        }
    }
}

/**
 * Mark notifications as read
 * @param int $user_id User ID
 * @param array|int $notification_ids Single notification ID or array of IDs
 * @return bool Success status
 */
if (!function_exists('markNotificationsAsRead')) {
    function markNotificationsAsRead($user_id, $notification_ids) {
        try {
            $pdo = getDBConnection();
            if (!$pdo) {
                return false;
            }

            // Convert single ID to array
            if (!is_array($notification_ids)) {
                $notification_ids = [$notification_ids];
            }

            if (empty($notification_ids)) {
                return true;
            }

            // Create placeholders for IN clause
            $placeholders = str_repeat('?,', count($notification_ids) - 1) . '?';
            
            $stmt = $pdo->prepare("
                UPDATE notifications 
                SET is_read = 1 
                WHERE user_id = ? AND id IN ($placeholders)
            ");
            
            $params = array_merge([$user_id], $notification_ids);
            return $stmt->execute($params);
            
        } catch (Exception $e) {
            if (isDevelopment()) {
                error_log("Mark Read Error: " . $e->getMessage());
            }
            return false;
        }
    }
}

/**
 * Mark single notification as read (backward compatibility)
 */
if (!function_exists('markNotificationAsRead')) {
    function markNotificationAsRead($notification_id, $user_id = null) {
        if ($user_id === null && function_exists('getUserId')) {
            $user_id = getUserId();
        }
        
        if (!$user_id) {
            return false;
        }
        
        return markNotificationsAsRead($user_id, [$notification_id]);
    }
}

/**
 * Mark all notifications as read for a user
 * @param int $user_id User ID
 * @return bool Success status
 */
if (!function_exists('markAllNotificationsAsRead')) {
    function markAllNotificationsAsRead($user_id = null) {
        if ($user_id === null && function_exists('getUserId')) {
            $user_id = getUserId();
        }
        
        if (!$user_id) {
            return false;
        }
        
        try {
            $pdo = getDBConnection();
            if (!$pdo) {
                return false;
            }

            $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
            return $stmt->execute([$user_id]);
            
        } catch (Exception $e) {
            if (isDevelopment()) {
                error_log("Mark All Read Error: " . $e->getMessage());
            }
            return false;
        }
    }
}

/**
 * Clean up old notifications
 * @param int $days Number of days to keep (default 30)
 * @return bool Success status
 */
if (!function_exists('cleanupOldNotifications')) {
    function cleanupOldNotifications($days = 30) {
        try {
            $pdo = getDBConnection();
            if (!$pdo) {
                return false;
            }

            $stmt = $pdo->prepare("DELETE FROM notifications WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)");
            $result = $stmt->execute([$days]);
            
            if ($result && isDevelopment()) {
                $deleted_count = $stmt->rowCount();
                if ($deleted_count > 0) {
                    error_log("Cleaned up $deleted_count notifications older than {$days} days");
                }
            }
            
            return $result;
            
        } catch (Exception $e) {
            if (isDevelopment()) {
                error_log("Cleanup Error: " . $e->getMessage());
            }
            return false;
        }
    }
}

/**
 * Delete a single notification
 * @param int $notification_id Notification ID to delete
 * @param int|null $user_id User ID for security (optional, will use current user if not provided)
 * @return bool Success status
 */
if (!function_exists('deleteNotification')) {
    function deleteNotification($notification_id, $user_id = null) {
        if ($user_id === null && function_exists('getUserId')) {
            $user_id = getUserId();
        }
        
        if (!$user_id) {
            return false;
        }
        
        try {
            $pdo = getDBConnection();
            if (!$pdo) {
                return false;
            }

            // Delete notification only if it belongs to the user (security check)
            $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
            $result = $stmt->execute([$notification_id, $user_id]);
            
            if ($result && isDevelopment()) {
                $deleted_count = $stmt->rowCount();
                if ($deleted_count > 0) {
                    error_log("Deleted notification ID: $notification_id for user: $user_id");
                }
            }
            
            return $result;
            
        } catch (Exception $e) {
            if (isDevelopment()) {
                error_log("Delete Notification Error: " . $e->getMessage());
            }
            return false;
        }
    }
}

/**
 * Delete multiple notifications by IDs
 * @param array $notification_ids Array of notification IDs to delete
 * @param int|null $user_id User ID for security (optional, will use current user if not provided)
 * @return bool Success status
 */
if (!function_exists('deleteNotifications')) {
    function deleteNotifications($notification_ids, $user_id = null) {
        if ($user_id === null && function_exists('getUserId')) {
            $user_id = getUserId();
        }
        
        if (!$user_id || empty($notification_ids)) {
            return false;
        }
        
        try {
            $pdo = getDBConnection();
            if (!$pdo) {
                return false;
            }

            // Create placeholders for the IN clause
            $placeholders = str_repeat('?,', count($notification_ids) - 1) . '?';
            $params = array_merge($notification_ids, [$user_id]);
            
            // Delete notifications only if they belong to the user (security check)
            $stmt = $pdo->prepare("DELETE FROM notifications WHERE id IN ($placeholders) AND user_id = ?");
            $result = $stmt->execute($params);
            
            if ($result && isDevelopment()) {
                $deleted_count = $stmt->rowCount();
                if ($deleted_count > 0) {
                    error_log("Deleted $deleted_count notifications for user: $user_id");
                }
            }
            
            return $result;
            
        } catch (Exception $e) {
            if (isDevelopment()) {
                error_log("Delete Notifications Error: " . $e->getMessage());
            }
            return false;
        }
    }
}

/**
 * Delete all unread notifications for a user
 * @param int|null $user_id User ID (optional, will use current user if not provided)
 * @return bool Success status
 */
if (!function_exists('deleteAllUnreadNotifications')) {
    function deleteAllUnreadNotifications($user_id = null) {
        if ($user_id === null && function_exists('getUserId')) {
            $user_id = getUserId();
        }
        
        if (!$user_id) {
            return false;
        }
        
        try {
            $pdo = getDBConnection();
            if (!$pdo) {
                return false;
            }

            // Delete all unread notifications for the user
            $stmt = $pdo->prepare("DELETE FROM notifications WHERE user_id = ? AND is_read = 0");
            $result = $stmt->execute([$user_id]);
            
            if ($result && isDevelopment()) {
                $deleted_count = $stmt->rowCount();
                if ($deleted_count > 0) {
                    error_log("Deleted $deleted_count unread notifications for user: $user_id");
                }
            }
            
            return $result;
            
        } catch (Exception $e) {
            if (isDevelopment()) {
                error_log("Delete All Unread Error: " . $e->getMessage());
            }
            return false;
        }
    }
}

/**
 * Get notification icon and styling based on type
 * @param string $type Notification type
 * @return array Icon class and color
 */
if (!function_exists('getNotificationIcon')) {
    function getNotificationIcon($type) {
        $icons = [
            'exercise_message' => ['icon' => 'fas fa-comment', 'color' => 'text-primary'],
            'exercise_meeting' => ['icon' => 'fas fa-video', 'color' => 'text-info'],
            'payment_approved' => ['icon' => 'fas fa-check-circle', 'color' => 'text-success'],
            'payment_rejected' => ['icon' => 'fas fa-times-circle', 'color' => 'text-danger'],
            'teacher_approved' => ['icon' => 'fas fa-user-check', 'color' => 'text-success'],
            'teacher_rejected' => ['icon' => 'fas fa-user-times', 'color' => 'text-danger'],
            'lesson_added' => ['icon' => 'fas fa-book-open', 'color' => 'text-warning'],
            'quiz_added' => ['icon' => 'fas fa-question-circle', 'color' => 'text-info'],
            'live_session_scheduled' => ['icon' => 'fas fa-calendar-plus', 'color' => 'text-primary'],
            'live_session_reminder' => ['icon' => 'fas fa-bell', 'color' => 'text-warning'],
            'premium_expired' => ['icon' => 'fas fa-crown', 'color' => 'text-warning'],
            'payment_request' => ['icon' => 'fas fa-credit-card', 'color' => 'text-warning'],
            'general' => ['icon' => 'fas fa-info-circle', 'color' => 'text-secondary']
        ];

        return $icons[$type] ?? ['icon' => 'fas fa-bell', 'color' => 'text-secondary'];
    }
}

/**
 * Get notification color class based on type (backward compatibility)
 */
if (!function_exists('getNotificationColorClass')) {
    function getNotificationColorClass($type, $is_read = false) {
        if ($is_read) {
            return 'text-muted';
        }
        
        $colors = [
            'payment_request' => 'text-warning fw-bold',
            'success' => 'text-success fw-bold',
            'warning' => 'text-warning fw-bold',
            'error' => 'text-danger fw-bold',
            'info' => 'text-info fw-bold',
            'payment_approved' => 'text-success fw-bold',
            'payment_rejected' => 'text-danger fw-bold',
            'premium_expired' => 'text-warning fw-bold'
        ];
        
        return $colors[$type] ?? 'text-dark fw-bold';
    }
}

/**
 * Format notification time for display
 * @param string $created_at Timestamp
 * @return string Formatted time
 */
if (!function_exists('formatNotificationTime')) {
    function formatNotificationTime($created_at) {
        $time = strtotime($created_at);
        $now = time();
        $diff = $now - $time;

        if ($diff < 60) {
            return 'À l\'instant';
        } elseif ($diff < 3600) {
            $minutes = floor($diff / 60);
            return $minutes . ' min';
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            return $hours . ' h';
        } elseif ($diff < 604800) {
            $days = floor($diff / 86400);
            return $days . ' j';
        } else {
            return date('d/m/Y', $time);
        }
    }
}

/**
 * Alternative time format function (backward compatibility)
 */
if (!function_exists('timeAgo')) {
    function timeAgo($datetime) {
        return formatNotificationTime($datetime);
    }
}

/**
 * Create notification for exercise message
 * @param int $receiver_id User receiving the notification
 * @param int $sender_id User sending the message
 * @param int $exercise_id Exercise ID
 * @param string $exercise_title Exercise title
 * @param int $submission_id Submission ID for linking
 * @return bool Success status
 */
if (!function_exists('createExerciseMessageNotification')) {
    function createExerciseMessageNotification($receiver_id, $sender_id, $exercise_id, $exercise_title, $submission_id) {
        try {
            // Don't notify sender about their own message
            if ($receiver_id == $sender_id) {
                return true;
            }

            // Get sender name
            $pdo = getDBConnection();
            $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
            $stmt->execute([$sender_id]);
            $sender_name = $stmt->fetchColumn();

            $title = "Nouveau message - $exercise_title";
            $message = "$sender_name vous a envoyé un message concernant l'exercice.";

            return createNotification($receiver_id, 'exercise_message', $title, $message, $submission_id);
        } catch (Exception $e) {
            if (isDevelopment()) {
                error_log("Exercise Message Notification Error: " . $e->getMessage());
            }
            return false;
        }
    }
}

/**
 * Create notification for exercise meeting
 * @param int $receiver_id User receiving the notification
 * @param int $sender_id User scheduling the meeting
 * @param string $exercise_title Exercise title
 * @param string $meeting_type 'instant' or 'scheduled'
 * @param string|null $meeting_time For scheduled meetings
 * @param int $submission_id Submission ID for linking
 * @return bool Success status
 */
if (!function_exists('createExerciseMeetingNotification')) {
    function createExerciseMeetingNotification($receiver_id, $sender_id, $exercise_title, $meeting_type, $meeting_time, $submission_id) {
        try {
            if ($receiver_id == $sender_id) {
                return true;
            }

            $pdo = getDBConnection();
            $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
            $stmt->execute([$sender_id]);
            $sender_name = $stmt->fetchColumn();

            if ($meeting_type === 'instant') {
                $title = "Réunion immédiate - $exercise_title";
                $message = "$sender_name a démarré une réunion immédiate.";
            } else {
                $title = "Réunion programmée - $exercise_title";
                $formatted_time = date('d/m/Y à H:i', strtotime($meeting_time));
                $message = "$sender_name a programmé une réunion pour le $formatted_time.";
            }

            return createNotification($receiver_id, 'exercise_meeting', $title, $message, $submission_id);
        } catch (Exception $e) {
            if (isDevelopment()) {
                error_log("Exercise Meeting Notification Error: " . $e->getMessage());
            }
            return false;
        }
    }
}

/**
 * Create notification for new payment request (notify all managers)
 */
if (!function_exists('notifyManagersOfNewPaymentRequest')) {
    function notifyManagersOfNewPaymentRequest($payment_request_id, $user_id, $username, $amount) {
        $db = getDBConnection();
        if ($db === null) {
            return false;
        }
        
        try {
            // Get all managers/admins
            $stmt = $db->prepare("
                SELECT id, username 
                FROM users 
                WHERE role IN ('manager', 'admin')
            ");
            $stmt->execute();
            $managers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($managers)) {
                return false;
            }
            
            $title = "Nouvelle demande de paiement 💰";
            $message = "Une nouvelle demande de paiement premium a été soumise par {$username} pour un montant de {$amount} TND. Cliquez pour traiter la demande.";
            
            foreach ($managers as $manager) {
                createNotification($manager['id'], 'payment_request', $title, $message, $payment_request_id);
            }
            
            if (isDevelopment()) {
                error_log("Notified " . count($managers) . " managers of new payment request #{$payment_request_id}");
            }
            
            return true;
            
        } catch (PDOException $e) {
            if (isDevelopment()) {
                error_log("Error notifying managers of new payment request: " . $e->getMessage());
            }
            return false;
        }
    }
}

/**
 * Get pending payments count for managers
 */
if (!function_exists('getPendingPaymentsCount')) {
    function getPendingPaymentsCount() {
        if (!function_exists('getUserRole')) {
            return 0;
        }
        
        $user_role = getUserRole();
        if (!in_array($user_role, ['manager', 'admin'])) {
            return 0;
        }
        
        $db = getDBConnection();
        if ($db === null) {
            return 0;
        }
        
        try {
            $stmt = $db->query("
                SELECT COUNT(*) 
                FROM payment_requests 
                WHERE status = 'pending'
            ");
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            if (isDevelopment()) {
                error_log("Error getting pending payments count: " . $e->getMessage());
            }
            return 0;
        }
    }
}

/**
 * Get payment request notifications count for managers
 */
if (!function_exists('getPaymentNotificationsCount')) {
    function getPaymentNotificationsCount($user_id = null) {
        if ($user_id === null && function_exists('getUserId')) {
            $user_id = getUserId();
        }
        
        if (!function_exists('getUserRole')) {
            return 0;
        }
        
        $user_role = getUserRole();
        if (!in_array($user_role, ['manager', 'admin'])) {
            return 0;
        }
        
        $db = getDBConnection();
        if ($db === null) {
            return 0;
        }
        
        try {
            $stmt = $db->prepare("
                SELECT COUNT(*) 
                FROM notifications 
                WHERE user_id = ? AND type = 'payment_request' AND is_read = 0
            ");
            $stmt->execute([$user_id]);
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            if (isDevelopment()) {
                error_log("Error getting payment notifications count: " . $e->getMessage());
            }
            return 0;
        }
    }
}

/**
 * Create notification for teacher application approval
 * @param int $teacher_id User ID of the newly approved teacher
 * @param string $teacher_username Username of the approved teacher
 * @param array $subjects Array of subjects assigned
 * @return bool Success status
 */
if (!function_exists('notifyTeacherApproved')) {
    function notifyTeacherApproved($teacher_id, $teacher_username, $subjects = []) {
        try {
            $subject_count = count($subjects);
            $subject_text = $subject_count > 0 ? " avec {$subject_count} matière(s) assignée(s)" : "";
            
            $title = "Candidature approuvée ✅";
            $message = "Félicitations ! Votre candidature professeur a été approuvée{$subject_text}. Vous pouvez maintenant accéder à l'interface professeur et commencer à créer du contenu éducatif.";
            
            return createNotification($teacher_id, 'teacher_approved', $title, $message, null);
            
        } catch (Exception $e) {
            if (isDevelopment()) {
                error_log("Teacher Approval Notification Error: " . $e->getMessage());
            }
            return false;
        }
    }
}

/**
 * Create notification for teacher application rejection
 * @param int $teacher_id User ID of the rejected teacher
 * @param string $teacher_username Username of the rejected teacher
 * @param string $reason Optional rejection reason
 * @return bool Success status
 */
if (!function_exists('notifyTeacherRejected')) {
    function notifyTeacherRejected($teacher_id, $teacher_username, $reason = '') {
        try {
            $title = "Candidature rejetée ❌";
            $reason_text = !empty($reason) ? " Raison: {$reason}" : "";
            $message = "Nous regrettons de vous informer que votre candidature professeur n'a pas été retenue.{$reason_text} Vous pouvez soumettre une nouvelle candidature après révision.";
            
            return createNotification($teacher_id, 'teacher_rejected', $title, $message, null);
            
        } catch (Exception $e) {
            if (isDevelopment()) {
                error_log("Teacher Rejection Notification Error: " . $e->getMessage());
            }
            return false;
        }
    }
}

/**
 * Notify managers of new teacher application
 * @param int $application_id Teacher application ID
 * @param int $user_id User ID of the applicant
 * @param string $username Username of the applicant
 * @param array $subjects Array of requested subjects
 * @return bool Success status
 */
if (!function_exists('notifyManagersOfNewTeacherApplication')) {
    function notifyManagersOfNewTeacherApplication($application_id, $user_id, $username, $subjects = []) {
        $db = getDBConnection();
        if ($db === null) {
            return false;
        }
        
        try {
            // Get all managers/admins
            $stmt = $db->prepare("
                SELECT id, username 
                FROM users 
                WHERE role IN ('manager', 'admin')
            ");
            $stmt->execute();
            $managers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($managers)) {
                return false;
            }
            
            $subject_count = count($subjects);
            $subject_text = $subject_count > 0 ? " pour {$subject_count} matière(s)" : "";
            
            $title = "Nouvelle candidature professeur 👩‍🏫";
            $message = "Une nouvelle candidature professeur a été soumise par {$username}{$subject_text}. Cliquez pour examiner la candidature et prendre une décision.";
            
            foreach ($managers as $manager) {
                createNotification($manager['id'], 'teacher_application', $title, $message, $application_id);
            }
            
            if (isDevelopment()) {
                error_log("Notified " . count($managers) . " managers of new teacher application #{$application_id}");
            }
            
            return true;
            
        } catch (PDOException $e) {
            if (isDevelopment()) {
                error_log("Error notifying managers of new teacher application: " . $e->getMessage());
            }
            return false;
        }
    }
}

/**
 * Create notification for payment approval
 * @param int $user_id User ID receiving the notification
 * @param int $payment_request_id Payment request ID
 * @param float $amount Payment amount
 * @return bool Success status
 */
if (!function_exists('notifyPaymentApproved')) {
    function notifyPaymentApproved($user_id, $payment_request_id, $amount) {
        try {
            $title = "Paiement approuvé ✅";
            $message = "Votre demande de paiement premium de {$amount} TND a été approuvée. Votre compte premium est maintenant actif !";
            
            return createNotification($user_id, 'payment_approved', $title, $message, $payment_request_id);
            
        } catch (Exception $e) {
            if (isDevelopment()) {
                error_log("Payment Approved Notification Error: " . $e->getMessage());
            }
            return false;
        }
    }
}

/**
 * Create notification for payment rejection
 * @param int $user_id User ID receiving the notification
 * @param int $payment_request_id Payment request ID
 * @param float $amount Payment amount
 * @param string $reason Optional rejection reason
 * @return bool Success status
 */
if (!function_exists('notifyPaymentRejected')) {
    function notifyPaymentRejected($user_id, $payment_request_id, $amount, $reason = '') {
        try {
            $title = "Paiement rejeté ❌";
            $reason_text = !empty($reason) ? " Raison: {$reason}" : "";
            $message = "Votre demande de paiement premium de {$amount} TND a été rejetée.{$reason_text} Veuillez vérifier les informations et soumettre une nouvelle demande si nécessaire.";
            
            return createNotification($user_id, 'payment_rejected', $title, $message, $payment_request_id);
            
        } catch (Exception $e) {
            if (isDevelopment()) {
                error_log("Payment Rejected Notification Error: " . $e->getMessage());
            }
            return false;
        }
    }
}

?>