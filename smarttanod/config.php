<?php
/**
 * SmartTanod - Configuration
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'u657648637_smarttanod');
define('DB_USER', 'u657648637_smarttanod');
define('DB_PASS', 'SmartTanod67');

// Application Configuration
define('APP_NAME', 'SmartTanod');
define('APP_URL', '');
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('LOGO_DIR', __DIR__ . '/uploads/logos/');
define('TEMPLATE_DIR', __DIR__ . '/uploads/templates/');
define('MAX_FILE_SIZE', 25 * 1024 * 1024); // 25MB
define('MAIL_FROM', 'noreply@smarttanod.site');

// Allowed file types for evidence upload
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'avi', 'mov', 'pdf']);
define('ALLOWED_MIME_TYPES', [
    'image/jpeg',
    'image/png',
    'image/gif',
    'image/webp',
    'video/mp4',
    'video/avi',
    'video/quicktime',
    'application/pdf'
]);

// Database Connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
