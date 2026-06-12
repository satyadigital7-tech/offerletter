<?php
/**
 * OfferAI HR - Reusable Admin Header Layout
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

// Enforce login
require_login();

// Retrieve page name to set active navigation link
$current_page = basename($_SERVER['SCRIPT_NAME']);
$settings = get_company_settings();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . " - OfferAI HR" : "OfferAI HR"; ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Main Style -->
    <link rel="stylesheet" href="../assets/css/index.css">
    <style>
        /* Specific header adjustment */
        .navbar-nav .nav-link {
            color: var(--text-secondary);
            font-weight: 500;
            padding: 8px 16px !important;
            border-radius: 8px;
            transition: var(--transition-smooth);
        }
        .navbar-nav .nav-link:hover {
            color: var(--text-main);
            background: rgba(255, 255, 255, 0.05);
        }
        .navbar-nav .nav-link.active {
            color: white;
            background: var(--primary-glow);
            border-left: 3px solid var(--primary);
        }
        @media(min-width: 992px) {
            .navbar-nav .nav-link.active {
                border-left: none;
                border-bottom: 3px solid var(--primary);
                border-radius: 8px 8px 0 0;
            }
        }
    </style>
</head>
<body>

<!-- Responsive Glassmorphic Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
    <div class="container">
        <a class="navbar-brand navbar-brand-custom" href="<?php echo SITE_URL; ?>admin/dashboard.php">
            <i class="fa-solid fa-wand-magic-sparkles me-2"></i>OfferAI HR
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar" aria-controls="adminNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="adminNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4">
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>admin/dashboard.php">
                        <i class="fa-solid fa-chart-line me-1"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'candidates.php' ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>admin/candidates.php">
                        <i class="fa-solid fa-users me-1"></i> Candidates
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'generate-offer.php' ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>admin/generate-offer.php">
                        <i class="fa-solid fa-file-signature me-1"></i> Create Offer
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'templates.php' ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>admin/templates.php">
                        <i class="fa-solid fa-cubes me-1"></i> Templates
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'reports.php' ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>admin/reports.php">
                        <i class="fa-solid fa-file-invoice me-1"></i> History
                    </a>
                </li>
                <?php if (is_admin()): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'settings.php' ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>admin/settings.php">
                        <i class="fa-solid fa-sliders me-1"></i> Settings
                    </a>
                </li>
                <?php endif; ?>
            </ul>
            
            <div class="d-flex align-items-center">
                <div class="text-end me-3 d-none d-md-block">
                    <div class="fw-semibold text-white" style="font-size: 0.9rem;"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
                    <div class="text-uppercase text-muted" style="font-size: 0.7rem; font-weight: 600;"><?php echo htmlspecialchars($_SESSION['user_role']); ?></div>
                </div>
                <a href="<?php echo SITE_URL; ?>logout.php" class="btn btn-outline-custom hover-lift py-2 px-3" style="font-size: 0.9rem;">
                    <i class="fa-solid fa-right-from-bracket me-1"></i> Sign Out
                </a>
            </div>
        </div>
    </div>
</nav>

<div class="container py-4">
    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 rounded-3 shadow-sm mb-4" role="alert" style="background: rgba(239, 68, 68, 0.15); color: #f87171;">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> <?php echo $_SESSION['flash_error']; unset($_SESSION['flash_error']); ?>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 shadow-sm mb-4" role="alert" style="background: rgba(16, 185, 129, 0.15); color: #34d399;">
            <i class="fa-solid fa-circle-check me-2"></i> <?php echo $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
