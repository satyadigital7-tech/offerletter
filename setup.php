<?php
/**
 * OfferAI HR Database Setup & Seeding Utility
 */

require_once __DIR__ . '/includes/config.php';

$message = "";
$status = "info"; // info, success, danger
$db_created = false;

if (isset($_POST['run_setup']) || php_sapi_name() === 'cli') {
    try {
        // 1. Connect to MySQL without specifying a database
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]
        );

        // 2. Create Database
        $db_name = DB_NAME;
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `$db_name`");
        
        $db_created = true;

        // 3. Create Tables
        
        // Users Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS `users` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(255) NOT NULL,
            `email` VARCHAR(255) NOT NULL UNIQUE,
            `password` VARCHAR(255) NOT NULL,
            `role` ENUM('admin', 'hr') DEFAULT 'hr',
            `is_approved` TINYINT(1) DEFAULT 0,
            `otp_code` VARCHAR(6) DEFAULT NULL,
            `otp_expiry` DATETIME DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // Company Settings Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS `company_settings` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `company_name` VARCHAR(255) NOT NULL,
            `logo` VARCHAR(255) DEFAULT NULL,
            `address` TEXT DEFAULT NULL,
            `website` VARCHAR(255) DEFAULT NULL,
            `phone` VARCHAR(50) DEFAULT NULL,
            `hr_name` VARCHAR(255) DEFAULT NULL,
            `hr_email` VARCHAR(255) DEFAULT NULL,
            `hr_signature` VARCHAR(255) DEFAULT NULL,
            `openai_key` VARCHAR(255) DEFAULT NULL,
            `smtp_host` VARCHAR(255) DEFAULT NULL,
            `smtp_port` INT DEFAULT 587,
            `smtp_user` VARCHAR(255) DEFAULT NULL,
            `smtp_pass` VARCHAR(255) DEFAULT NULL,
            `smtp_enc` VARCHAR(50) DEFAULT 'tls'
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // Candidates Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS `candidates` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(255) NOT NULL,
            `email` VARCHAR(255) NOT NULL,
            `phone` VARCHAR(50) DEFAULT NULL,
            `address` TEXT DEFAULT NULL,
            `designation` VARCHAR(255) DEFAULT NULL,
            `department` VARCHAR(255) DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // Offer Letters Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS `offer_letters` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `candidate_id` INT NOT NULL,
            `offer_number` VARCHAR(100) NOT NULL UNIQUE,
            `designation` VARCHAR(255) NOT NULL,
            `department` VARCHAR(255) DEFAULT NULL,
            `employment_type` ENUM('Full Time', 'Internship', 'Contract') DEFAULT 'Full Time',
            `salary` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `bonus` DECIMAL(15,2) DEFAULT 0.00,
            `allowances` DECIMAL(15,2) DEFAULT 0.00,
            `joining_date` DATE NOT NULL,
            `work_location` VARCHAR(255) DEFAULT NULL,
            `reporting_manager` VARCHAR(255) DEFAULT NULL,
            `offer_content` LONGTEXT NOT NULL,
            `pdf_path` VARCHAR(255) DEFAULT NULL,
            `status` ENUM('Pending', 'Accepted', 'Rejected') DEFAULT 'Pending',
            `candidate_signature` TEXT DEFAULT NULL,
            `acceptance_date` TIMESTAMP NULL DEFAULT NULL,
            `security_token` VARCHAR(100) NOT NULL UNIQUE,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`candidate_id`) REFERENCES `candidates`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // Templates Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS `templates` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `template_name` VARCHAR(255) NOT NULL,
            `template_content` LONGTEXT NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // 4. Seed Data
        
        // Seed default settings row if empty
        $stmt = $pdo->query("SELECT COUNT(*) FROM `company_settings` WHERE id = 1");
        if ($stmt->fetchColumn() == 0) {
            $pdo->exec("INSERT INTO `company_settings` (id, company_name, address, website, phone, hr_name, hr_email) VALUES (
                1, 
                'OfferAI HR Solutions', 
                '101 Innovation Boulevard, Tech Park, Silicon Valley, CA 94025', 
                'https://offerai.hr', 
                '+1 (555) 019-2834', 
                'Jane Doe', 
                'hr@offerai.com'
            )");
        }

        // Seed default users if empty
        $stmt = $pdo->query("SELECT COUNT(*) FROM `users`");
        if ($stmt->fetchColumn() == 0) {
            $admin_pass = password_hash('admin123', PASSWORD_BCRYPT);
            $hr_pass = password_hash('hr123', PASSWORD_BCRYPT);
            
            $pdo->exec("INSERT INTO `users` (name, email, password, role, is_approved) VALUES 
                ('System Administrator', 'admin@offerai.com', '$admin_pass', 'admin', 1),
                ('HR Coordinator', 'hr@offerai.com', '$hr_pass', 'hr', 1)");
        }

        // Seed templates if empty
        $stmt = $pdo->query("SELECT COUNT(*) FROM `templates`");
        if ($stmt->fetchColumn() == 0) {
            $default_template = "<h3>EMPLOYMENT OFFER LETTER</h3>
<p>Date: {JoiningDate}</p>
<p>Dear <strong>{CandidateName}</strong>,</p>
<p>On behalf of <strong>{CompanyName}</strong>, we are pleased to offer you the position of <strong>{Designation}</strong> in our <strong>{Department}</strong> department.</p>
<p>We are excited about the prospect of you joining our team. Your employment with us will be subject to the following key terms and conditions:</p>
<ul>
    <li><strong>Position:</strong> {Designation} ({EmploymentType})</li>
    <li><strong>Work Location:</strong> {WorkLocation}</li>
    <li><strong>Reporting Manager:</strong> {ReportingManager}</li>
    <li><strong>Annual CTC:</strong> {Salary} (Basic Pay, HRA, Allowances)</li>
</ul>
<h4>Compensation and Benefits</h4>
<p>Your annual compensation package (Cost to Company) will be as details in the attached breakdown. You will also be eligible for standard employee benefits including healthcare, annual leaves, and discretionary bonus schemes as applicable.</p>
<h4>Acceptance of Offer</h4>
<p>To accept this offer, please sign and date this letter using our secure candidate portal on or before {JoiningDate}.</p>
<p>Sincerely,</p>
<p><strong>{HRName}</strong><br>{HRRole}<br>{CompanyName}</p>";
            
            $stmt = $pdo->prepare("INSERT INTO `templates` (template_name, template_content) VALUES (?, ?)");
            $stmt->execute(['Standard Formal Offer Letter', $default_template]);
        }

        // Seed initial sample candidates if empty
        $stmt = $pdo->query("SELECT COUNT(*) FROM `candidates`");
        if ($stmt->fetchColumn() == 0) {
            $pdo->exec("INSERT INTO `candidates` (name, email, phone, address, designation, department) VALUES 
                ('Alex Johnson', 'alex.johnson@example.com', '+1 (555) 432-1098', '123 Pine St, Seattle, WA', 'Senior Software Engineer', 'Engineering'),
                ('Sarah Smith', 'sarah.smith@example.com', '+1 (555) 876-5432', '456 Oak Ln, Austin, TX', 'Product Designer', 'Design'),
                ('Michael Brown', 'michael.brown@example.com', '+1 (555) 567-8901', '789 Maple Dr, New York, NY', 'HR Generalist', 'Human Resources')");
        }

        $message = "Database configured and seeded successfully! You can now log in.";
        $status = "success";
    } catch (PDOException $e) {
        $message = "Database Setup Failed: " . $e->getMessage();
        $status = "danger";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup - OfferAI HR</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/style.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #6366f1;
            --primary-hover: #4f46e5;
            --dark-bg: #0f172a;
            --card-bg: rgba(30, 41, 59, 0.7);
            --border-color: rgba(255, 255, 255, 0.08);
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-main);
            padding: 20px;
        }

        .setup-card {
            background: var(--card-bg);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4);
            max-width: 550px;
            width: 100%;
            padding: 40px;
            animation: fadeIn 0.8s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .logo-text {
            font-weight: 700;
            letter-spacing: -0.5px;
            background: linear-gradient(45deg, #a5b4fc, #818cf8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 2.2rem;
            text-align: center;
            margin-bottom: 5px;
        }

        .subtitle {
            text-align: center;
            color: var(--text-muted);
            font-size: 1rem;
            margin-bottom: 30px;
        }

        .btn-setup {
            background: linear-gradient(135deg, var(--primary) 0%, #4f46e5 100%);
            border: none;
            color: white;
            font-weight: 600;
            padding: 12px 25px;
            border-radius: 10px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.4);
        }

        .btn-setup:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(99, 102, 241, 0.6);
            background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%);
        }

        .btn-login {
            background: transparent;
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: var(--text-main);
            font-weight: 500;
            padding: 12px 25px;
            border-radius: 10px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-login:hover {
            background: rgba(255, 255, 255, 0.05);
            color: white;
            border-color: rgba(255, 255, 255, 0.4);
        }

        .alert-custom {
            border-radius: 10px;
            border: 1px solid transparent;
            padding: 15px;
            margin-bottom: 25px;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.15);
            border-color: rgba(16, 185, 129, 0.25);
            color: #34d399;
        }

        .alert-danger {
            background: rgba(239, 68, 68, 0.15);
            border-color: rgba(239, 68, 68, 0.25);
            color: #f87171;
        }

        .credential-box {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
        }

        .credential-title {
            font-weight: 600;
            font-size: 0.9rem;
            color: #a5b4fc;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .list-unstyled li {
            margin-bottom: 8px;
            font-size: 0.95rem;
        }
    </style>
</head>
<body>

<div class="setup-card">
    <div class="logo-text">OfferAI HR</div>
    <div class="subtitle">System Database Setup Utility</div>

    <?php if ($message): ?>
        <div class="alert-custom alert-<?php echo $status; ?> text-center" role="alert">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <?php if ($db_created && $status === 'success'): ?>
        <div class="credential-box">
            <div class="credential-title">Default Login Credentials</div>
            <ul class="list-unstyled mb-0">
                <li><strong>Admin Account:</strong></li>
                <li class="ps-3 text-info">Email: <span class="text-white">admin@offerai.com</span></li>
                <li class="ps-3 text-info mb-2">Password: <span class="text-white">admin123</span></li>
                
                <li><strong>HR Account:</strong></li>
                <li class="ps-3 text-info">Email: <span class="text-white">hr@offerai.com</span></li>
                <li class="ps-3 text-info">Password: <span class="text-white">hr123</span></li>
            </ul>
        </div>
        <div class="text-center">
            <a href="login.php" class="btn-setup px-5">Go to Login</a>
        </div>
    <?php else: ?>
        <p class="text-center text-secondary mb-4">
            Click the button below to initialize the MySQL database <strong>offerai_hr</strong>, construct all required tables, and insert sample seed data.
        </p>
        <form method="post" class="text-center">
            <button type="submit" name="run_setup" class="btn-setup w-100 mb-3">Initialize Database</button>
            <a href="login.php" class="btn-login w-100">Cancel & Go to Login</a>
        </form>
    <?php endif; ?>
</div>

</body>
</html>
