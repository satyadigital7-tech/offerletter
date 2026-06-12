<?php
/**
 * OfferAI HR - Logout Handler
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

// Clear Remember Me cookies
if (isset($_COOKIE['remember_user_email'])) {
    setcookie('remember_user_email', '', time() - 3600, "/");
}
if (isset($_COOKIE['remember_user_id'])) {
    setcookie('remember_user_id', '', time() - 3600, "/");
}

// Destroy PHP Session
destroy_user_session();

// Redirect to login page
header("Location: " . SITE_URL . "login.php");
exit;
?>
