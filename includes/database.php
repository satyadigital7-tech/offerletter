<?php
/**
 * OfferAI HR Database Connection File
 */

require_once __DIR__ . '/config.php';

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    // Error code 1049 represents "Unknown database"
    if ($e->getCode() == 1049) {
        $current_script = basename($_SERVER['SCRIPT_NAME']);
        if ($current_script !== 'setup.php') {
            // Determine relative path to setup.php
            $redirect_url = SITE_URL . 'setup.php';
            header("Location: " . $redirect_url);
            exit;
        }
    } else {
        die("<div style='font-family: Arial, sans-serif; padding: 20px; background: #fee; border: 1px solid #fcc; color: #900;'>
                <h3>Database Connection Failed</h3>
                <p>Error: " . htmlspecialchars($e->getMessage()) . "</p>
                <p>Please check your database server is running and credentials in <code>includes/config.php</code> are correct.</p>
             </div>");
    }
}
?>
