<?php
/**
 * OfferAI HR Configuration File
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'offerai_hr');

// Site URL Configuration
// Automatically detect protocol, host, and subfolder path relative to DOCUMENT_ROOT
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';

// Normalize document root and base directory paths to use forward slashes
$doc_root = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? '');
$base_dir = str_replace('\\', '/', dirname(__DIR__) . '/');

$doc_root = rtrim($doc_root, '/') . '/';
$base_dir = rtrim($base_dir, '/') . '/';

// Calculate relative web directory path
$relative_path = '/';
if (strpos($base_dir, $doc_root) === 0) {
    $relative_path = '/' . substr($base_dir, strlen($doc_root));
}

// URL encode directories (e.g. space to %20)
$path_parts = explode('/', $relative_path);
$encoded_parts = array_map('rawurlencode', $path_parts);
$relative_path = implode('/', $encoded_parts);

// Fix rawurlencode encoding slashes back
$relative_path = str_replace('%2F', '/', $relative_path);
$relative_path = rtrim($relative_path, '/') . '/';

define('SITE_URL', $protocol . $host . $relative_path);

// Directories Setup
define('BASE_DIR', dirname(__DIR__) . '/');
define('UPLOAD_DIR', BASE_DIR . 'uploads/');
define('LOGO_UPLOAD_DIR', UPLOAD_DIR . 'logos/');
define('SIGNATURE_UPLOAD_DIR', UPLOAD_DIR . 'signatures/');
define('PDF_UPLOAD_DIR', UPLOAD_DIR . 'pdfs/');
define('EMAIL_LOG_DIR', UPLOAD_DIR . 'emails/');

// Auto-create Upload Directories if they don't exist
$directories = [
    UPLOAD_DIR,
    LOGO_UPLOAD_DIR,
    SIGNATURE_UPLOAD_DIR,
    PDF_UPLOAD_DIR,
    EMAIL_LOG_DIR
];

foreach ($directories as $dir) {
    if (!file_exists($dir)) {
        @mkdir($dir, 0777, true);
    }
}
?>
