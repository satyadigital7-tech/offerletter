<?php
/**
 * OfferAI HR - Signup Page
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/auth.php';

// If already logged in, redirect to dashboard
redirect_if_logged_in();

$error = "";
$success = "";
$name = "";
$email = "";
$role = "hr";

if (isset($_POST['signup'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    if (empty($name) || empty($email) || empty($password) || empty($role)) {
        $error = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } elseif ($role !== 'admin' && $role !== 'hr') {
        $error = "Invalid user role selected.";
    } else {
        try {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM `users` WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetchColumn() > 0) {
                $error = "An account with this email address already exists.";
            } else {
                // Hash Password and Insert
                $hashed_pass = password_hash($password, PASSWORD_BCRYPT);
                
                $stmt = $pdo->prepare("INSERT INTO `users` (name, email, password, role) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $email, $hashed_pass, $role]);
                
                $_SESSION['flash_success'] = "Account created! It is currently pending administrator approval. You will be able to log in once an admin activates your account.";
                header("Location: login.php");
                exit;
            }
        } catch (PDOException $e) {
            $error = "Database error occurred: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - OfferAI HR</title>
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
        
        .signup-card {
            width: 100%;
            max-width: 480px;
            padding: 40px;
            border-radius: 24px;
            background: rgba(30, 41, 59, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
        }

        .signup-logo {
            font-size: 2.2rem;
            font-weight: 700;
            background: linear-gradient(45deg, #a5b4fc, #818cf8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-align: center;
            margin-bottom: 5px;
        }

        .signup-subtitle {
            color: var(--text-secondary);
            text-align: center;
            font-size: 0.95rem;
            margin-bottom: 30px;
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

<div class="signup-card">
    <div class="signup-logo">OfferAI HR</div>
    <div class="signup-subtitle">Register a new system user profile</div>

    <?php if (!empty($error)): ?>
        <div class="alert-danger-custom" role="alert">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form method="post" action="signup.php">
        <div class="mb-3">
            <label for="name" class="form-label form-label-custom">Full Name</label>
            <input type="text" name="name" id="name" class="form-control form-control-custom" placeholder="Jane Doe" value="<?php echo htmlspecialchars($name); ?>" required autofocus>
        </div>

        <div class="mb-3">
            <label for="email" class="form-label form-label-custom">Email Address</label>
            <input type="email" name="email" id="email" class="form-control form-control-custom" placeholder="name@company.com" value="<?php echo htmlspecialchars($email); ?>" required>
        </div>

        <div class="mb-3">
            <label for="password" class="form-label form-label-custom">Password (6+ characters)</label>
            <input type="password" name="password" id="password" class="form-control form-control-custom" placeholder="••••••••" required>
        </div>

        <div class="mb-4">
            <label for="role" class="form-label form-label-custom">Select Role</label>
            <select name="role" id="role" class="form-control form-control-custom" required>
                <option value="hr" <?php echo $role === 'hr' ? 'selected' : ''; ?>>HR Coordinator (Standard Access)</option>
                <option value="admin" <?php echo $role === 'admin' ? 'selected' : ''; ?>>System Administrator (Full Settings Control)</option>
            </select>
        </div>

        <button type="submit" name="signup" class="btn-glow w-100 py-3 mb-3 hover-lift">Create Account</button>
    </form>

    <div class="text-center mt-3">
        <span class="text-secondary" style="font-size: 0.9rem;">Already have an account?</span>
        <a href="login.php" class="text-primary-light text-decoration-none ms-1" style="font-size: 0.9rem; font-weight: 500;">Sign In</a>
    </div>
</div>

</body>
</html>
