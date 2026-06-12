<?php
/**
 * OfferAI HR - Login Page
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/auth.php';

// If already logged in, redirect to dashboard
redirect_if_logged_in();

$error = "";
$email = "";

// Display any session flash error
if (isset($_SESSION['flash_error'])) {
    $error = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

// Check if remember_me cookie exists
if (isset($_COOKIE['remember_user_email']) && isset($_COOKIE['remember_user_id'])) {
    // Perform auto-login
    $stmt = $pdo->prepare("SELECT * FROM `users` WHERE id = ? AND email = ?");
    $stmt->execute([$_COOKIE['remember_user_id'], $_COOKIE['remember_user_email']]);
    $user = $stmt->fetch();
    if ($user) {
        if (intval($user['is_approved']) !== 1) {
            // Clear invalid remember-me cookies
            setcookie('remember_user_email', '', time() - 3600, "/");
            setcookie('remember_user_id', '', time() - 3600, "/");
            $error = "Your account is pending administrator approval. Please contact a system administrator.";
        } else {
            register_user_session($user);
            header("Location: " . SITE_URL . "admin/dashboard.php");
            exit;
        }
    }
}

if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);

    if (empty($email) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM `users` WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if (intval($user['is_approved']) !== 1) {
                $error = "Your account is pending administrator approval. Please contact a system administrator.";
            } elseif ($user['role'] === 'admin') {
                // ---- ADMIN: Require OTP 2FA ----
                require_once __DIR__ . '/includes/functions.php';
                $otp_result = send_otp_email($user['id'], $user['email'], $user['name']);

                // Store pending login state in session (NOT a full session yet)
                $_SESSION['otp_pending_user_id'] = $user['id'];
                $_SESSION['otp_pending_remember'] = $remember;

                if ($otp_result['mode'] === 'smtp') {
                    $_SESSION['flash_otp_info'] = "A 6-digit verification code has been sent to <strong>" . htmlspecialchars($user['email']) . "</strong>. Please check your inbox.";
                } else {
                    // SMTP not configured: show OTP directly on screen for dev/testing
                    $_SESSION['flash_otp_info'] = "SMTP not configured. Your test OTP is: <strong style='letter-spacing:4px; font-size:1.2rem;'>" . $otp_result['otp_plaintext'] . "</strong>";
                }

                header("Location: " . SITE_URL . "verify-otp.php");
                exit;
            } else {
                // ---- HR User: Direct session login ----
                register_user_session($user);

                if ($remember) {
                    setcookie('remember_user_email', $user['email'], time() + (86400 * 30), "/");
                    setcookie('remember_user_id', $user['id'], time() + (86400 * 30), "/");
                }

                header("Location: " . SITE_URL . "admin/dashboard.php");
                exit;
            }
        } else {
            $error = "Invalid email or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - OfferAI HR</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Core CSS -->
    <link rel="stylesheet" href="assets/css/index.css">
    <style>
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .login-card {
            width: 100%;
            max-width: 450px;
            padding: 40px;
            border-radius: 24px;
            background: rgba(30, 41, 59, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
        }

        .login-logo {
            font-size: 2.2rem;
            font-weight: 700;
            background: linear-gradient(45deg, #a5b4fc, #818cf8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-align: center;
            margin-bottom: 5px;
        }

        .login-subtitle {
            color: var(--text-secondary);
            text-align: center;
            font-size: 0.95rem;
            margin-bottom: 35px;
        }

        .form-check-input-custom {
            background-color: rgba(15, 23, 42, 0.6) !important;
            border: 1px solid var(--card-border) !important;
        }

        .form-check-input-custom:checked {
            background-color: var(--primary) !important;
            border-color: var(--primary) !important;
        }

        .alert-danger-custom {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.25);
            color: #f87171;
            border-radius: 10px;
            padding: 12px;
            margin-bottom: 20px;
            font-size: 0.9rem;
            text-align: center;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="login-logo">OfferAI HR</div>
    <div class="login-subtitle">Offer Letter Generation & Candidate Management</div>

    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success border-0 rounded-3 text-center mb-3 text-white" style="background: rgba(16, 185, 129, 0.15); color: #34d399; font-size: 0.9rem; padding: 12px;" role="alert">
            <?php echo $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert-danger-custom" role="alert">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form method="post" action="login.php">
        <div class="mb-3">
            <label for="email" class="form-label form-label-custom">Email Address</label>
            <input type="email" name="email" id="email" class="form-control form-control-custom" placeholder="name@company.com" value="<?php echo htmlspecialchars($email); ?>" required autofocus>
        </div>

        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <label for="password" class="form-label form-label-custom mb-0">Password</label>
                <a href="#" class="text-decoration-none text-primary-light" style="font-size: 0.85rem;" onclick="alert('Please contact your administrator to reset your password.')">Forgot Password?</a>
            </div>
            <input type="password" name="password" id="password" class="form-control form-control-custom" placeholder="••••••••" required>
        </div>

        <div class="form-check mb-4">
            <input class="form-check-input form-check-input-custom" type="checkbox" name="remember" id="remember">
            <label class="form-check-label text-secondary" for="remember" style="font-size: 0.9rem;">
                Remember me on this device
            </label>
        </div>

        <button type="submit" name="login" class="btn-glow w-100 py-3 mb-3">Sign In</button>
    </form>

    <div class="text-center mb-3">
        <span class="text-secondary" style="font-size: 0.9rem;">Don't have an account?</span>
        <a href="signup.php" class="text-primary-light text-decoration-none ms-1" style="font-size: 0.9rem; font-weight: 500;">Sign Up</a>
    </div>

    <div class="text-center text-muted border-top border-secondary pt-3" style="font-size: 0.85rem;">
        Demo Accounts:<br>
        Admin: <span class="text-secondary">admin@offerai.com</span> (pwd: admin123)<br>
        HR User: <span class="text-secondary">hr@offerai.com</span> (pwd: hr123)
    </div>
</div>

</body>
</html>
