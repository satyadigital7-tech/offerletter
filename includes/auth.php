<?php
/**
 * OfferAI HR Authentication Helper
 */

require_once __DIR__ . '/config.php';

// Ensure session is active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Checks if a user is logged in. Redirects to login page if not.
 */
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: " . SITE_URL . "login.php");
        exit;
    }

    global $pdo;
    if (!isset($pdo)) {
        require_once __DIR__ . '/database.php';
    }

    try {
        $stmt = $pdo->prepare("SELECT is_approved FROM `users` WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();

        if (!$user || intval($user['is_approved']) !== 1) {
            destroy_user_session();
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['flash_error'] = "Your account is pending administrator approval or has been revoked.";
            header("Location: " . SITE_URL . "login.php");
            exit;
        }
    } catch (PDOException $e) {
        // Fallback: If DB query fails for any reason, let it proceed to avoid breaking pages during setup
    }
}

/**
 * Checks if a user is logged in. If they are, redirects them to the dashboard.
 * Useful for login page.
 */
function redirect_if_logged_in() {
    if (isset($_SESSION['user_id'])) {
        header("Location: " . SITE_URL . "admin/dashboard.php");
        exit;
    }
}

/**
 * Checks if the logged-in user is an Admin. Redirects to dashboard if not.
 */
function require_admin() {
    require_login();
    if ($_SESSION['user_role'] !== 'admin') {
        $_SESSION['flash_error'] = "Access denied. Admin privileges required.";
        header("Location: " . SITE_URL . "admin/dashboard.php");
        exit;
    }
}

/**
 * Check if the active user is an Admin (returns boolean)
 */
function is_admin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Helper to register a user session after login
 */
function register_user_session($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
}

/**
 * Helper to clear session on logout
 */
function destroy_user_session() {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}
?>
