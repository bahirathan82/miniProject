<?php
// ============================================================
// LabSync Configuration File
// ============================================================

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'labsync');
define('DB_CHARSET', 'utf8mb4');

// Application Configuration
define('APP_NAME', 'LabSync');
define('APP_TAGLINE', 'Smart Lab Resource Reservation System');
define('APP_URL', 'http://localhost/labsync');
define('APP_VERSION', '1.0.0');

// Session Configuration
define('SESSION_LIFETIME', 3600); // 1 hour
define('REMEMBER_ME_DAYS', 30);

// Upload Configuration
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('EQUIPMENT_UPLOAD_PATH', __DIR__ . '/../uploads/equipment/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Error Reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
