<?php
// File Upload Helper Functions

/**
 * Get allowed file types for submissions
 * @return array - Array of allowed MIME types with descriptions
 */
function getAllowedSubmissionTypes() {
    return [
        // PDFs
        'application/pdf' => ['ext' => 'pdf', 'description' => 'Documents PDF'],
        
        // Images
        'image/jpeg' => ['ext' => 'jpg', 'description' => 'Images JPEG'],
        'image/jpg' => ['ext' => 'jpg', 'description' => 'Images JPG'], 
        'image/png' => ['ext' => 'png', 'description' => 'Images PNG'],
        'image/gif' => ['ext' => 'gif', 'description' => 'Images GIF'],
        'image/bmp' => ['ext' => 'bmp', 'description' => 'Images BMP'],
        'image/webp' => ['ext' => 'webp', 'description' => 'Images WebP'],
        'image/svg+xml' => ['ext' => 'svg', 'description' => 'Images SVG'],
        
        // Word Documents
        'application/msword' => ['ext' => 'doc', 'description' => 'Documents Word (DOC)'],
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => ['ext' => 'docx', 'description' => 'Documents Word (DOCX)'],
        
        // Other Documents
        'text/plain' => ['ext' => 'txt', 'description' => 'Fichiers texte'],
        'application/rtf' => ['ext' => 'rtf', 'description' => 'Documents RTF'],
    ];
}

/**
 * Validate file upload with support for multiple file types
 * @param array $file - $_FILES array element
 * @param array $allowed_types - Array of allowed MIME types (default: all submission types)
 * @param int $max_size - Maximum file size in bytes (default 10MB)
 * @return array - ['success' => bool, 'message' => string, 'file_info' => array]
 */
function validateFileUpload($file, $allowed_types = null, $max_size = 10485760) {
    // Default to all submission types if none specified
    if ($allowed_types === null) {
        $allowed_types = array_keys(getAllowedSubmissionTypes());
    }
    
    // Check if file was uploaded
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        $error_message = 'Échec du téléchargement du fichier.';
        if (isset($file['error'])) {
            switch ($file['error']) {
                case UPLOAD_ERR_INI_SIZE:
                case UPLOAD_ERR_FORM_SIZE:
                    $error_message = 'Le fichier dépasse la taille limite autorisée.';
                    break;
                case UPLOAD_ERR_NO_FILE:
                    $error_message = 'Aucun fichier sélectionné.';
                    break;
                case UPLOAD_ERR_PARTIAL:
                    $error_message = 'Le téléchargement du fichier est incomplet.';
                    break;
                default:
                    $error_message = 'Une erreur est survenue lors du téléchargement.';
            }
        }
        return ['success' => false, 'message' => $error_message];
    }
    
    // Check file size
    if ($file['size'] > $max_size) {
        $max_mb = round($max_size / 1048576, 1);
        return ['success' => false, 'message' => "Le fichier dépasse la limite de {$max_mb}MB."];
    }
    
    // Get file extension
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    // Check MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    // Get allowed types info
    $submission_types = getAllowedSubmissionTypes();
    
    if (!in_array($mime_type, $allowed_types)) {
        $allowed_descriptions = [];
        foreach ($allowed_types as $type) {
            if (isset($submission_types[$type])) {
                $allowed_descriptions[] = $submission_types[$type]['description'];
            }
        }
        $allowed_list = implode(', ', array_unique($allowed_descriptions));
        return ['success' => false, 'message' => "Type de fichier non autorisé. Types acceptés: $allowed_list"];
    }
    
    // Validate file extension matches MIME type
    if (isset($submission_types[$mime_type])) {
        $expected_ext = $submission_types[$mime_type]['ext'];
        if ($file_extension !== $expected_ext && !($expected_ext === 'jpg' && $file_extension === 'jpeg')) {
            return ['success' => false, 'message' => "L'extension du fichier ne correspond pas à son type."];
        }
    }
    
    return [
        'success' => true, 
        'message' => 'Validation du fichier réussie.',
        'file_info' => [
            'mime_type' => $mime_type,
            'extension' => $file_extension,
            'size' => $file['size'],
            'original_name' => $file['name']
        ]
    ];
}

/**
 * Generate safe filename with proper extension handling
 * @param string $original_name - Original filename
 * @param string $prefix - Optional prefix for the filename
 * @param string $extension - File extension (if not provided, extracted from original_name)
 * @return string - Safe filename
 */
function generateSafeFilename($original_name, $prefix = '', $extension = null) {
    // Get extension from original filename if not provided
    if ($extension === null) {
        $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
    }
    
    // Security: Validate extension against allowed types
    $allowed_extensions = [];
    foreach (getAllowedSubmissionTypes() as $mime => $info) {
        $allowed_extensions[] = $info['ext'];
    }
    
    if (!in_array($extension, $allowed_extensions)) {
        $extension = 'bin'; // Fallback for unknown extensions
    }
    
    $base_name = pathinfo($original_name, PATHINFO_FILENAME);
    
    // Remove special characters and spaces
    $safe_name = preg_replace('/[^a-zA-Z0-9_-]/', '_', $base_name);
    $safe_name = substr($safe_name, 0, 30); // Limit length for better readability
    
    // Generate unique filename
    $unique_id = uniqid();
    $timestamp = date('Ymd_His');
    
    if ($prefix) {
        $filename = "{$prefix}_{$timestamp}_{$unique_id}.{$extension}";
    } else {
        $filename = "{$safe_name}_{$timestamp}_{$unique_id}.{$extension}";
    }
    
    return $filename;
}

/**
 * Upload file to specified directory
 * @param array $file - $_FILES array element
 * @param string $upload_dir - Target upload directory
 * @param string $prefix - Optional filename prefix
 * @return array - ['success' => bool, 'message' => string, 'filename' => string]
 */
function uploadFile($file, $upload_dir, $prefix = '') {
    // Validate the file first
    $validation = validateFileUpload($file);
    if (!$validation['success']) {
        return $validation;
    }
    
    // Ensure upload directory exists
    if (!createUploadDirectory($upload_dir)) {
        return ['success' => false, 'message' => 'Failed to create upload directory.'];
    }
    
    // Generate safe filename
    $safe_filename = generateSafeFilename($file['name'], $prefix);
    $target_path = $upload_dir . '/' . $safe_filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        return [
            'success' => true,
            'message' => 'File uploaded successfully.',
            'filename' => $safe_filename,
            'path' => $target_path
        ];
    } else {
        return ['success' => false, 'message' => 'Failed to move uploaded file.'];
    }
}

/**
 * Create upload directory if it doesn't exist
 * @param string $dir_path - Directory path to create
 * @return bool - Success status
 */
function createUploadDirectory($dir_path) {
    if (!file_exists($dir_path)) {
        return mkdir($dir_path, 0755, true);
    }
    return true;
}

/**
 * Delete file from uploads directory
 * @param string $file_path - File path to delete
 * @return bool - Success status
 */
function deleteUploadedFile($file_path) {
    // Security check - ensure file is within uploads directory
    $uploads_base = realpath(__DIR__ . '/../uploads');
    $real_file_path = realpath($file_path);
    
    if ($real_file_path && strpos($real_file_path, $uploads_base) === 0) {
        if (file_exists($real_file_path)) {
            return unlink($real_file_path);
        }
    }
    return false;
}

/**
 * Get file size in human readable format
 * @param int $bytes - File size in bytes
 * @return string - Formatted file size
 */
function formatFileSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    
    return round($bytes, 2) . ' ' . $units[$pow];
}

/**
 * Check if uploads directory is writable
 * @param string $dir_path - Directory path to check
 * @return array - ['writable' => bool, 'message' => string]
 */
function checkUploadPermissions($dir_path) {
    if (!file_exists($dir_path)) {
        if (!createUploadDirectory($dir_path)) {
            return [
                'writable' => false,
                'message' => 'Directory does not exist and cannot be created.'
            ];
        }
    }
    
    if (!is_writable($dir_path)) {
        return [
            'writable' => false,
            'message' => 'Directory exists but is not writable.'
        ];
    }
    
    return [
        'writable' => true,
        'message' => 'Directory is writable and ready for uploads.'
    ];
}
?>