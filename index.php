<?php
/**
 * OfferAI HR - Root Traffic Router
 */

require_once __DIR__ . '/includes/config.php';

if (isset($_SESSION['user_id'])) {
    header("Location: " . SITE_URL . "admin/dashboard.php");
} else {
    header("Location: " . SITE_URL . "login.php");
}
exit;
?>
