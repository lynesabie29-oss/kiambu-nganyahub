<?php
// ============================================================
// NganyaHub Kenya - Application Configuration
// ============================================================

// Base URL (update for production)
define('BASE_URL', 'http://localhost/lyne/nganyahub');
define('BASE_PATH', dirname(__DIR__));

// Site Info
define('SITE_NAME', 'NganyaHub Kenya');
define('SITE_TAGLINE', 'The Ultimate Kiambu Nganya Fan Platform');
define('SITE_VERSION', '1.0.0');

// Upload Directories
define('UPLOAD_PATH', BASE_PATH . '/uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');
define('MAX_UPLOAD_MB', 50);
define('MAX_UPLOAD_BYTES', MAX_UPLOAD_MB * 1024 * 1024);

// Allowed MIME types
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('ALLOWED_VIDEO_TYPES', ['video/mp4', 'video/webm', 'video/quicktime']);
define('ALLOWED_IMAGE_EXTS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('ALLOWED_VIDEO_EXTS', ['mp4', 'webm', 'mov']);

// Session Configuration
define('SESSION_LIFETIME', 86400); // 24 hours
define('REMEMBER_ME_DAYS', 30);

// Security
define('CSRF_TOKEN_NAME', '_csrf_token');
define('BCRYPT_COST', 12);

// Pagination
define('POSTS_PER_PAGE', 12);
define('NOTIFICATIONS_PER_PAGE', 20);

// Timezone
date_default_timezone_set('Africa/Nairobi');

// Error Reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Load database
require_once BASE_PATH . '/config/database.php';
