<?php
/**
 * OfferAI HR - Admin OTP Verification Page (2FA)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Already fully logged in → redirect
if (isset($_SESSION['user_id'])) {
    header("Location: " . SITE_URL . "admin/dashboard.php");
    exit;
}

// No pending OTP session → back to login
if (!isset($_SESSION['otp_pending_user_id'])) {
    header("Location: " . SITE_URL . "login.php");
    exit;
}

$error   = "";
$success = "";
$pending_user_id = intval($_SESSION['otp_pending_user_id']);

// ---- Handle: Resend OTP ----
if (isset($_POST['resend_otp'])) {
    $stmt = $pdo->prepare("SELECT * FROM `users` WHERE id = ?");
    $stmt->execute([$pending_user_id]);
    $user = $stmt->fetch();

    if ($user) {
        $otp_result = send_otp_email($user['id'], $user['email'], $user['name']);
        if ($otp_result['mode'] === 'smtp') {
            $_SESSION['flash_otp_info'] = "A new code has been sent to <strong>" . htmlspecialchars($user['email']) . "</strong>.";
        } else {
            $_SESSION['flash_otp_info'] = "SMTP not configured. New test OTP: <strong style='letter-spacing:4px; font-size:1.2rem;'>" . $otp_result['otp_plaintext'] . "</strong>";
        }
    }
    header("Location: verify-otp.php");
    exit;
}

// ---- Handle: Verify OTP ----
if (isset($_POST['verify_otp'])) {
    $entered_otp = trim($_POST['otp_code'] ?? '');

    if (empty($entered_otp) || !ctype_digit($entered_otp) || strlen($entered_otp) !== 6) {
        $error = "Please enter a valid 6-digit code.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM `users` WHERE id = ?");
        $stmt->execute([$pending_user_id]);
        $user = $stmt->fetch();

        if (!$user) {
            $error = "Session expired. Please log in again.";
        } elseif (empty($user['otp_code']) || $user['otp_code'] !== $entered_otp) {
            $error = "Incorrect verification code. Please try again or request a new one.";
        } elseif (strtotime($user['otp_expiry']) < time()) {
            $error = "This code has expired. Please request a new one below.";
            // Clear expired OTP
            $pdo->prepare("UPDATE `users` SET otp_code = NULL, otp_expiry = NULL WHERE id = ?")->execute([$pending_user_id]);
        } else {
            // ✅ OTP verified — grant full session
            $pdo->prepare("UPDATE `users` SET otp_code = NULL, otp_expiry = NULL WHERE id = ?")->execute([$pending_user_id]);
            register_user_session($user);

            // Handle remember me if requested
            if (!empty($_SESSION['otp_pending_remember'])) {
                setcookie('remember_user_email', $user['email'], time() + (86400 * 30), "/");
                setcookie('remember_user_id', $user['id'], time() + (86400 * 30), "/");
            }

            // Clear pending OTP session keys
            unset($_SESSION['otp_pending_user_id'], $_SESSION['otp_pending_remember']);

            $_SESSION['flash_success'] = "Welcome back, " . htmlspecialchars($user['name']) . "! You are now securely signed in.";
            header("Location: " . SITE_URL . "admin/dashboard.php");
            exit;
        }
    }
}

// Fetch display email (masked)
$stmt = $pdo->prepare("SELECT email, name FROM `users` WHERE id = ?");
$stmt->execute([$pending_user_id]);
$pending_user = $stmt->fetch();
$masked_email = '';
if ($pending_user) {
    $parts = explode('@', $pending_user['email']);
    $local  = $parts[0];
    $domain = $parts[1] ?? '';
    $masked = substr($local, 0, 2) . str_repeat('*', max(2, strlen($local) - 3)) . substr($local, -1);
    $masked_email = $masked . '@' . $domain;
}

// Consume flash message
$flash_otp_info = $_SESSION['flash_otp_info'] ?? null;
unset($_SESSION['flash_otp_info']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Identity — OfferAI HR</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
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
            min-height: 100vh;
            padding: 20px;
        }

        .otp-card {
            width: 100%;
            max-width: 460px;
            padding: 44px 40px;
            border-radius: 24px;
            background: rgba(30, 41, 59, 0.55);
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }

        .otp-shield {
            width: 72px;
            height: 72px;
            background: linear-gradient(135deg, rgba(99,102,241,0.2), rgba(79,70,229,0.1));
            border: 1px solid rgba(99,102,241,0.3);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 1.8rem;
            color: #a5b4fc;
        }

        .otp-logo {
            font-size: 1.6rem;
            font-weight: 700;
            background: linear-gradient(45deg, #a5b4fc, #818cf8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-align: center;
            margin-bottom: 6px;
        }

        .otp-subtitle {
            color: var(--text-secondary);
            text-align: center;
            font-size: 0.9rem;
            margin-bottom: 30px;
        }

        /* Split OTP input boxes */
        .otp-inputs {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-bottom: 28px;
        }

        .otp-digit {
            width: 52px;
            height: 58px;
            text-align: center;
            font-size: 1.5rem;
            font-weight: 700;
            background: rgba(15, 23, 42, 0.6) !important;
            border: 1px solid rgba(255, 255, 255, 0.12) !important;
            border-radius: 12px !important;
            color: #f8fafc !important;
            transition: all 0.2s ease;
            caret-color: #818cf8;
        }

        .otp-digit:focus {
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 3px rgba(99,102,241,0.2) !important;
            outline: none !important;
        }

        .otp-digit.filled {
            border-color: rgba(99,102,241,0.5) !important;
            background: rgba(99,102,241,0.1) !important;
        }

        .alert-otp-info {
            background: rgba(99, 102, 241, 0.12);
            border: 1px solid rgba(99, 102, 241, 0.25);
            color: #a5b4fc;
            border-radius: 10px;
            padding: 12px 15px;
            margin-bottom: 24px;
            font-size: 0.875rem;
            text-align: center;
        }

        .alert-otp-error {
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.25);
            color: #f87171;
            border-radius: 10px;
            padding: 12px 15px;
            margin-bottom: 24px;
            font-size: 0.875rem;
            text-align: center;
        }

        .resend-section {
            text-align: center;
            margin-top: 20px;
            color: var(--text-secondary);
            font-size: 0.875rem;
        }

        .resend-btn {
            background: none;
            border: none;
            color: #818cf8;
            font-weight: 600;
            cursor: pointer;
            text-decoration: underline;
            font-size: 0.875rem;
            padding: 0;
            transition: color 0.2s;
        }

        .resend-btn:hover { color: #a5b4fc; }
        .resend-btn:disabled { color: var(--text-muted); cursor: not-allowed; text-decoration: none; }

        .timer-badge {
            display: inline-block;
            background: rgba(245, 158, 11, 0.12);
            border: 1px solid rgba(245, 158, 11, 0.25);
            color: #fbbf24;
            border-radius: 50px;
            padding: 3px 10px;
            font-size: 0.78rem;
            font-weight: 600;
            margin-left: 6px;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 18px;
            color: var(--text-secondary);
            font-size: 0.85rem;
            text-decoration: none;
        }
        .back-link:hover { color: var(--text-main); }
    </style>
</head>
<body>

<div class="otp-card">
    <!-- Shield Icon -->
    <div class="otp-shield">
        <i class="fa-solid fa-shield-halved"></i>
    </div>

    <div class="otp-logo">OfferAI HR</div>
    <div class="otp-subtitle">
        Administrator Two-Factor Verification
        <?php if ($masked_email): ?>
            <br><span style="color: #64748b; font-size:0.8rem;">Code sent to</span> <strong style="color:#94a3b8;"><?php echo htmlspecialchars($masked_email); ?></strong>
        <?php endif; ?>
    </div>

    <!-- Info / Error Alerts -->
    <?php if ($flash_otp_info): ?>
        <div class="alert-otp-info"><i class="fa-solid fa-circle-info me-2"></i><?php echo $flash_otp_info; ?></div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert-otp-error"><i class="fa-solid fa-triangle-exclamation me-2"></i><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <!-- OTP Form -->
    <form method="post" action="verify-otp.php" id="otpForm">
        <!-- Hidden assembled OTP input -->
        <input type="hidden" name="otp_code" id="otp_code_hidden">

        <!-- 6 individual digit boxes -->
        <div class="otp-inputs" id="otpInputs">
            <?php for ($i = 0; $i < 6; $i++): ?>
                <input type="text"
                       class="otp-digit form-control"
                       id="d<?php echo $i; ?>"
                       maxlength="1"
                       inputmode="numeric"
                       pattern="[0-9]"
                       autocomplete="one-time-code"
                       aria-label="OTP digit <?php echo $i + 1; ?>">
            <?php endfor; ?>
        </div>

        <button type="submit" name="verify_otp" class="btn-glow w-100 py-3 hover-lift" id="verifyBtn" disabled>
            <i class="fa-solid fa-unlock-keyhole me-2"></i>Verify & Sign In
        </button>
    </form>

    <!-- Resend OTP -->
    <div class="resend-section">
        Didn't receive the code?
        <form method="post" action="verify-otp.php" style="display:inline;" id="resendForm">
            <button type="submit" name="resend_otp" class="resend-btn" id="resendBtn" disabled>
                Resend Code
            </button>
        </form>
        <span class="timer-badge" id="timerBadge">Wait <span id="countdown">30</span>s</span>
    </div>

    <a href="login.php" class="back-link">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Login
    </a>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const digits   = Array.from(document.querySelectorAll('.otp-digit'));
    const hidden   = document.getElementById('otp_code_hidden');
    const verifyBtn = document.getElementById('verifyBtn');
    const resendBtn = document.getElementById('resendBtn');
    const timerBadge = document.getElementById('timerBadge');
    const countdownEl = document.getElementById('countdown');

    // --- OTP digit navigation ---
    digits.forEach((input, idx) => {
        input.addEventListener('input', function () {
            // Allow only digits
            this.value = this.value.replace(/\D/g, '');
            if (this.value.length === 1) {
                this.classList.add('filled');
                if (idx < 5) digits[idx + 1].focus();
            } else {
                this.classList.remove('filled');
            }
            syncHidden();
        });

        input.addEventListener('keydown', function (e) {
            if (e.key === 'Backspace' && !this.value && idx > 0) {
                digits[idx - 1].value = '';
                digits[idx - 1].classList.remove('filled');
                digits[idx - 1].focus();
                syncHidden();
            }
        });

        // Handle paste on any digit
        input.addEventListener('paste', function (e) {
            e.preventDefault();
            const paste = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
            paste.split('').forEach((ch, i) => {
                if (digits[i]) {
                    digits[i].value = ch;
                    digits[i].classList.add('filled');
                }
            });
            const next = Math.min(paste.length, 5);
            digits[next].focus();
            syncHidden();
        });
    });

    function syncHidden() {
        const assembled = digits.map(d => d.value).join('');
        hidden.value = assembled;
        verifyBtn.disabled = assembled.length < 6 || !/^\d{6}$/.test(assembled);
    }

    // Auto-focus first digit
    digits[0].focus();

    // --- Resend countdown (30s) ---
    let seconds = 30;
    const timer = setInterval(() => {
        seconds--;
        countdownEl.textContent = seconds;
        if (seconds <= 0) {
            clearInterval(timer);
            resendBtn.disabled = false;
            timerBadge.style.display = 'none';
        }
    }, 1000);
});
</script>

</body>
</html>
