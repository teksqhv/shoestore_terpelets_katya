<?php
// ===== SESSION =====
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ===== SITE SETTINGS =====
define('SITE_NAME', 'Магазин обуви');
define('SITE_URL', 'http://localhost/shoe-store/');
define('BASE_PATH', dirname(__DIR__) . '/');

// ===== DATABASE (SQLite) =====
define('DB_PATH', BASE_PATH . 'storage/database.sqlite');

// ===== UPLOAD SETTINGS =====
define('UPLOAD_PATH', BASE_PATH . 'uploads/products/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB
define('ALLOWED_TYPES', [
    'image/jpeg',
    'image/png',
    'image/gif'
]);

// ===== DEBUG =====
define('DEBUG', true);

if (DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// ===== HELPERS =====
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
