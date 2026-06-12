<?php
/**
 * OfferAI HR - Company & System Settings
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Enforce admin role
require_login();
require_admin();

// Action: Change Password
if (isset($_POST['change_password'])) {
    $current_pass   = $_POST['current_password'] ?? '';
    $new_pass       = $_POST['new_password'] ?? '';
    $confirm_pass   = $_POST['confirm_password'] ?? '';
    $my_id          = intval($_SESSION['user_id']);

    $stmt = $pdo->prepare("SELECT password FROM `users` WHERE id = ?");
    $stmt->execute([$my_id]);
    $me = $stmt->fetch();

    if (!$me || !password_verify($current_pass, $me['password'])) {
        $_SESSION['flash_error'] = "Current password is incorrect.";
    } elseif (strlen($new_pass) < 6) {
        $_SESSION['flash_error'] = "New password must be at least 6 characters.";
    } elseif ($new_pass !== $confirm_pass) {
        $_SESSION['flash_error'] = "New passwords do not match.";
    } else {
        $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE `users` SET password = ? WHERE id = ?")->execute([$hashed, $my_id]);
        $_SESSION['flash_success'] = "Password changed successfully. Please use your new password next time you log in.";
    }
    header("Location: settings.php?tab=security");
    exit;
}

// Action: User Management (Approve / Revoke / Delete)
if (isset($_POST['user_action'])) {
    $user_action = $_POST['user_action'];
    $target_user_id = intval($_POST['target_user_id']);
    
    if ($target_user_id === intval($_SESSION['user_id']) && $user_action === 'delete_user') {
        $_SESSION['flash_error'] = "You cannot delete your own account.";
    } else {
        try {
            if ($user_action === 'approve_user') {
                $stmt = $pdo->prepare("UPDATE `users` SET is_approved = 1 WHERE id = ?");
                $stmt->execute([$target_user_id]);
                $_SESSION['flash_success'] = "User account approved successfully.";
            } elseif ($user_action === 'revoke_user') {
                $stmt = $pdo->prepare("UPDATE `users` SET is_approved = 0 WHERE id = ?");
                $stmt->execute([$target_user_id]);
                $_SESSION['flash_success'] = "User account approval revoked.";
            } elseif ($user_action === 'delete_user') {
                $stmt = $pdo->prepare("DELETE FROM `users` WHERE id = ?");
                $stmt->execute([$target_user_id]);
                $_SESSION['flash_success'] = "User account deleted successfully.";
            }
        } catch (PDOException $e) {
            $_SESSION['flash_error'] = "Database error: " . $e->getMessage();
        }
    }
    header("Location: settings.php?tab=users");
    exit;
}

$settings = get_company_settings();
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'company';

if (isset($_POST['save_settings'])) {
    $company_name = trim($_POST['company_name']);
    $address = trim($_POST['address']);
    $website = trim($_POST['website']);
    $phone = trim($_POST['phone']);
    $hr_name = trim($_POST['hr_name']);
    $hr_email = trim($_POST['hr_email']);
    $openai_key = trim($_POST['openai_key']);
    $smtp_host = trim($_POST['smtp_host']);
    $smtp_port = intval($_POST['smtp_port']);
    $smtp_user = trim($_POST['smtp_user']);
    $smtp_pass = trim($_POST['smtp_pass']);
    $smtp_enc = trim($_POST['smtp_enc']);

    // Handle File Uploads
    $logo_name = $settings['logo'];
    $sig_name = $settings['hr_signature'];

    $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'svg'];

    // Logo Upload
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $logo_tmp = $_FILES['logo']['tmp_name'];
        $logo_ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        
        if (in_array($logo_ext, $allowed_exts)) {
            $logo_name = "logo_" . time() . "." . $logo_ext;
            // Delete old logo if exists
            if (!empty($settings['logo']) && file_exists(LOGO_UPLOAD_DIR . $settings['logo'])) {
                @unlink(LOGO_UPLOAD_DIR . $settings['logo']);
            }
            move_uploaded_file($logo_tmp, LOGO_UPLOAD_DIR . $logo_name);
        } else {
            $_SESSION['flash_error'] = "Invalid logo file format. Allowed formats: JPG, PNG, GIF, SVG.";
        }
    }

    // HR Signature Upload
    if (isset($_FILES['hr_signature']) && $_FILES['hr_signature']['error'] === UPLOAD_ERR_OK) {
        $sig_tmp = $_FILES['hr_signature']['tmp_name'];
        $sig_ext = strtolower(pathinfo($_FILES['hr_signature']['name'], PATHINFO_EXTENSION));
        
        if (in_array($sig_ext, $allowed_exts)) {
            $sig_name = "sig_" . time() . "." . $sig_ext;
            // Delete old signature if exists
            if (!empty($settings['hr_signature']) && file_exists(SIGNATURE_UPLOAD_DIR . $settings['hr_signature'])) {
                @unlink(SIGNATURE_UPLOAD_DIR . $settings['hr_signature']);
            }
            move_uploaded_file($sig_tmp, SIGNATURE_UPLOAD_DIR . $sig_name);
        } else {
            $_SESSION['flash_error'] = "Invalid signature file format. Allowed formats: JPG, PNG, GIF, SVG.";
        }
    }

    // Update settings in database
    if (!isset($_SESSION['flash_error'])) {
        try {
            $stmt = $pdo->prepare("UPDATE `company_settings` SET 
                company_name = ?, logo = ?, address = ?, website = ?, phone = ?, 
                hr_name = ?, hr_email = ?, hr_signature = ?, openai_key = ?, 
                smtp_host = ?, smtp_port = ?, smtp_user = ?, smtp_pass = ?, smtp_enc = ? 
                WHERE id = 1");
            
            $stmt->execute([
                $company_name, $logo_name, $address, $website, $phone,
                $hr_name, $hr_email, $sig_name, $openai_key,
                $smtp_host, $smtp_port, $smtp_user, $smtp_pass, $smtp_enc
            ]);

            $_SESSION['flash_success'] = "Settings saved successfully.";
            // Refresh settings array
            $settings = get_company_settings();
        } catch (PDOException $e) {
            $_SESSION['flash_error'] = "Database error: " . $e->getMessage();
        }
    }
    
}

$page_title = "Company Settings";
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="row">
    <div class="col-lg-3 mb-4">
        <!-- Vertical Settings Tabs Navigation -->
        <div class="card-custom p-3">
            <h5 class="text-white mb-3 ps-2">System Config</h5>
            <div class="nav flex-column nav-pills" id="settings-tabs" role="tablist">
                <a class="nav-link text-start mb-2 <?php echo $active_tab === 'company' ? 'active bg-primary text-white' : 'text-secondary'; ?>" href="?tab=company">
                    <i class="fa-solid fa-building me-2"></i> Company Details
                </a>
                <a class="nav-link text-start mb-2 <?php echo $active_tab === 'branding' ? 'active bg-primary text-white' : 'text-secondary'; ?>" href="?tab=branding">
                    <i class="fa-solid fa-palette me-2"></i> Logo & Signature
                </a>
                <a class="nav-link text-start mb-2 <?php echo $active_tab === 'openai' ? 'active bg-primary text-white' : 'text-secondary'; ?>" href="?tab=openai">
                    <i class="fa-solid fa-brain me-2"></i> OpenAI Integration
                </a>
                <a class="nav-link text-start mb-2 <?php echo $active_tab === 'smtp' ? 'active bg-primary text-white' : 'text-secondary'; ?>" href="?tab=smtp">
                    <i class="fa-solid fa-envelope me-2"></i> Mail (SMTP) Config
                </a>
                <a class="nav-link text-start mb-2 <?php echo $active_tab === 'users' ? 'active bg-primary text-white' : 'text-secondary'; ?>" href="?tab=users">
                    <i class="fa-solid fa-user-check me-2"></i> User Approvals
                </a>
                <a class="nav-link text-start mb-2 <?php echo $active_tab === 'security' ? 'active bg-primary text-white' : 'text-secondary'; ?>" href="?tab=security">
                    <i class="fa-solid fa-lock me-2"></i> Security
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-lg-9">
        <?php if ($active_tab === 'users'): ?>
            <!-- User Approvals & Management -->
            <div class="card-custom p-4 shadow-sm">
                <h3 class="text-white mb-4"><i class="fa-solid fa-user-check me-2 text-primary"></i> User Approvals & Management</h3>
                
                <!-- Pending Approvals Section -->
                <h5 class="text-warning mb-3"><i class="fa-solid fa-clock-rotate-left me-2"></i> Pending Approvals</h5>
                <div class="table-responsive mb-5 border border-secondary border-opacity-25 rounded-3 overflow-hidden">
                    <table class="table table-custom mb-0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Registration Date</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $p_stmt = $pdo->prepare("SELECT * FROM `users` WHERE is_approved = 0 ORDER BY id DESC");
                            $p_stmt->execute();
                            $pending = $p_stmt->fetchAll();
                            
                            if (count($pending) > 0):
                                foreach ($pending as $u):
                            ?>
                                <tr>
                                    <td><strong class="text-white"><?php echo htmlspecialchars($u['name']); ?></strong></td>
                                    <td><span class="text-secondary"><?php echo htmlspecialchars($u['email']); ?></span></td>
                                    <td><span class="badge bg-secondary-subtle text-secondary text-uppercase py-1 px-2" style="font-size:0.7rem;"><?php echo htmlspecialchars($u['role']); ?></span></td>
                                    <td><span class="text-muted" style="font-size: 0.85rem;"><?php echo date('Y-m-d H:i', strtotime($u['created_at'])); ?></span></td>
                                    <td class="text-end">
                                        <div class="d-flex gap-2 justify-content-end">
                                            <form method="post" action="settings.php?tab=users" style="display:inline-block;">
                                                <input type="hidden" name="user_action" value="approve_user">
                                                <input type="hidden" name="target_user_id" value="<?php echo $u['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-glow py-1 px-3" style="font-size:0.8rem;"><i class="fa-solid fa-check me-1"></i> Approve</button>
                                            </form>
                                            <form method="post" action="settings.php?tab=users" style="display:inline-block;" onsubmit="return confirm('Are you sure you want to reject and delete this registration?')">
                                                <input type="hidden" name="user_action" value="delete_user">
                                                <input type="hidden" name="target_user_id" value="<?php echo $u['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" style="font-size:0.8rem;" title="Reject Registration"><i class="fa-solid fa-trash-can"></i> Reject</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php 
                                endforeach;
                            else:
                            ?>
                                <tr>
                                    <td colspan="5" class="text-center text-secondary py-4">No pending registration approvals.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Active Users Section -->
                <h5 class="text-success mb-3"><i class="fa-solid fa-circle-check me-2"></i> Active Users</h5>
                <div class="table-responsive border border-secondary border-opacity-25 rounded-3 overflow-hidden">
                    <table class="table table-custom mb-0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $a_stmt = $pdo->prepare("SELECT * FROM `users` WHERE is_approved = 1 ORDER BY id DESC");
                            $a_stmt->execute();
                            $active_users = $a_stmt->fetchAll();
                            
                            foreach ($active_users as $u):
                                $is_self = intval($u['id']) === intval($_SESSION['user_id']);
                            ?>
                                <tr>
                                    <td>
                                        <strong class="text-white"><?php echo htmlspecialchars($u['name']); ?></strong>
                                        <?php if ($is_self): ?><span class="badge bg-primary ms-1" style="font-size:0.65rem;">You</span><?php endif; ?>
                                    </td>
                                    <td><span class="text-secondary"><?php echo htmlspecialchars($u['email']); ?></span></td>
                                    <td><span class="badge bg-secondary-subtle text-secondary text-uppercase py-1 px-2" style="font-size:0.7rem;"><?php echo htmlspecialchars($u['role']); ?></span></td>
                                    <td><span class="text-success" style="font-size: 0.85rem;"><i class="fa-solid fa-circle me-1" style="font-size:0.5rem; color:#10b981;"></i> Active</span></td>
                                    <td class="text-end">
                                        <?php if (!$is_self): ?>
                                            <div class="d-flex gap-2 justify-content-end">
                                                <form method="post" action="settings.php?tab=users" style="display:inline-block;">
                                                    <input type="hidden" name="user_action" value="revoke_user">
                                                    <input type="hidden" name="target_user_id" value="<?php echo $u['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-custom" title="Revoke Approval">Revoke</button>
                                                </form>
                                                <form method="post" action="settings.php?tab=users" style="display:inline-block;" onsubmit="return confirm('Are you sure you want to permanently delete this user account?')">
                                                    <input type="hidden" name="user_action" value="delete_user">
                                                    <input type="hidden" name="target_user_id" value="<?php echo $u['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="Delete User"><i class="fa-solid fa-trash-can"></i> Delete</button>
                                                </form>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted" style="font-size:0.85rem;">System Owner</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
        <?php else: ?>
            <form method="post" enctype="multipart/form-data" action="settings.php?tab=<?php echo htmlspecialchars($active_tab); ?>">
                <input type="hidden" name="save_settings" value="1">
                
                <div class="card-custom p-4">
                    
                    <!-- Company Details Tab -->
                    <?php if ($active_tab === 'company'): ?>
                        <h3 class="text-white mb-4"><i class="fa-solid fa-building me-2 text-primary"></i> Company Details</h3>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label form-label-custom">Company Name</label>
                                <input type="text" name="company_name" class="form-control form-control-custom" value="<?php echo htmlspecialchars($settings['company_name']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label form-label-custom">Company Website</label>
                                <input type="url" name="website" class="form-control form-control-custom" value="<?php echo htmlspecialchars($settings['website']); ?>" placeholder="https://mycompany.com">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label form-label-custom">Contact Number</label>
                                <input type="text" name="phone" class="form-control form-control-custom" value="<?php echo htmlspecialchars($settings['phone']); ?>" placeholder="+1 (555) 123-4567">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label form-label-custom">HR Contact Email</label>
                                <input type="email" name="hr_email" class="form-control form-control-custom" value="<?php echo htmlspecialchars($settings['hr_email']); ?>" placeholder="hr@mycompany.com" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label form-label-custom">Default HR Signatory Name</label>
                                <input type="text" name="hr_name" class="form-control form-control-custom" value="<?php echo htmlspecialchars($settings['hr_name']); ?>" placeholder="Jane Doe" required>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label form-label-custom">Company Address</label>
                                <textarea name="address" class="form-control form-control-custom" rows="3" required><?php echo htmlspecialchars($settings['address']); ?></textarea>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Logo & Signature Tab -->
                    <?php if ($active_tab === 'branding'): ?>
                        <h3 class="text-white mb-4"><i class="fa-solid fa-palette me-2 text-primary"></i> Company Assets</h3>
                        <div class="row">
                            <!-- Company Logo -->
                            <div class="col-md-6 mb-4">
                                <label class="form-label form-label-custom">Company Logo</label>
                                <input type="file" name="logo" class="form-control form-control-custom mb-3">
                                <small class="text-muted d-block mb-3">Recommended format: PNG transparent, horizontal orientation.</small>
                                <div class="p-3 border rounded border-secondary bg-dark text-center" style="min-height: 120px; display: flex; align-items: center; justify-content: center;">
                                    <?php if (!empty($settings['logo']) && file_exists(LOGO_UPLOAD_DIR . $settings['logo'])): ?>
                                        <img src="../uploads/logos/<?php echo $settings['logo']; ?>" alt="Logo Preview" style="max-height: 80px; max-width: 100%;">
                                    <?php else: ?>
                                        <span class="text-secondary">No logo uploaded yet</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- HR Signature -->
                            <div class="col-md-6 mb-4">
                                <label class="form-label form-label-custom">Default HR Signature</label>
                                <input type="file" name="hr_signature" class="form-control form-control-custom mb-3">
                                <small class="text-muted d-block mb-3">Recommended format: Transparent PNG, dark ink.</small>
                                <div class="p-3 border rounded border-secondary bg-dark text-center" style="min-height: 120px; display: flex; align-items: center; justify-content: center;">
                                    <?php if (!empty($settings['hr_signature']) && file_exists(SIGNATURE_UPLOAD_DIR . $settings['hr_signature'])): ?>
                                        <img src="../uploads/signatures/<?php echo $settings['hr_signature']; ?>" alt="Signature Preview" style="max-height: 80px; max-width: 100%;">
                                    <?php else: ?>
                                        <span class="text-secondary">No signature uploaded yet</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Include hidden inputs to preserve other settings -->
                        <input type="hidden" name="company_name" value="<?php echo htmlspecialchars($settings['company_name']); ?>">
                        <input type="hidden" name="website" value="<?php echo htmlspecialchars($settings['website']); ?>">
                        <input type="hidden" name="phone" value="<?php echo htmlspecialchars($settings['phone']); ?>">
                        <input type="hidden" name="hr_email" value="<?php echo htmlspecialchars($settings['hr_email']); ?>">
                        <input type="hidden" name="hr_name" value="<?php echo htmlspecialchars($settings['hr_name']); ?>">
                        <input type="hidden" name="address" value="<?php echo htmlspecialchars($settings['address']); ?>">
                    <?php endif; ?>

                    <!-- OpenAI Integration Tab -->
                    <?php if ($active_tab === 'openai'): ?>
                        <h3 class="text-white mb-4"><i class="fa-solid fa-brain me-2 text-primary"></i> OpenAI AI Configuration</h3>
                        <div class="alert alert-info border-0 rounded-3 text-white mb-4" style="background: rgba(99,102,241,0.15);">
                            <i class="fa-solid fa-circle-info me-2 text-primary-light"></i> 
                            OfferAI HR utilizes OpenAI's GPT models to write highly customized offer letters. If you do not have an API Key, the application will automatically activate its <strong>Simulated AI Engine</strong> so you can still preview and test all generation pipelines seamlessly!
                        </div>
                        <div class="mb-3">
                            <label class="form-label form-label-custom">OpenAI API Key</label>
                            <input type="password" name="openai_key" class="form-control form-control-custom" value="<?php echo htmlspecialchars($settings['openai_key']); ?>" placeholder="sk-proj-...">
                            <small class="text-muted">Your API Key is saved locally in the database and never transmitted elsewhere.</small>
                        </div>
                        
                        <!-- Include hidden inputs to preserve other settings -->
                        <input type="hidden" name="company_name" value="<?php echo htmlspecialchars($settings['company_name']); ?>">
                        <input type="hidden" name="website" value="<?php echo htmlspecialchars($settings['website']); ?>">
                        <input type="hidden" name="phone" value="<?php echo htmlspecialchars($settings['phone']); ?>">
                        <input type="hidden" name="hr_email" value="<?php echo htmlspecialchars($settings['hr_email']); ?>">
                        <input type="hidden" name="hr_name" value="<?php echo htmlspecialchars($settings['hr_name']); ?>">
                        <input type="hidden" name="address" value="<?php echo htmlspecialchars($settings['address']); ?>">
                    <?php endif; ?>

                    <!-- SMTP Config Tab -->
                    <?php if ($active_tab === 'smtp'): ?>
                        <h3 class="text-white mb-4"><i class="fa-solid fa-envelope me-2 text-primary"></i> SMTP Mail Server Configuration</h3>
                        <div class="alert alert-warning border-0 rounded-3 text-white mb-4" style="background: rgba(245, 158, 11, 0.15);">
                            <i class="fa-solid fa-triangle-exclamation me-2 text-warning"></i> 
                            If SMTP is unconfigured, or if connection tests fail, outbox emails will be safely saved inside the <code>uploads/emails/</code> workspace directory as local HTML files so you can preview candidate notifications.
                        </div>
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label class="form-label form-label-custom">SMTP Host</label>
                                <input type="text" name="smtp_host" class="form-control form-control-custom" value="<?php echo htmlspecialchars($settings['smtp_host']); ?>" placeholder="smtp.mailtrap.io or smtp.gmail.com">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label form-label-custom">SMTP Port</label>
                                <input type="number" name="smtp_port" class="form-control form-control-custom" value="<?php echo intval($settings['smtp_port']); ?>" placeholder="587">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label form-label-custom">SMTP Username</label>
                                <input type="text" name="smtp_user" class="form-control form-control-custom" value="<?php echo htmlspecialchars($settings['smtp_user']); ?>" placeholder="user@domain.com">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label form-label-custom">SMTP Password</label>
                                <input type="password" name="smtp_pass" class="form-control form-control-custom" value="<?php echo htmlspecialchars($settings['smtp_pass']); ?>" placeholder="••••••••">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label form-label-custom">SMTP Encryption</label>
                                <select name="smtp_enc" class="form-control form-control-custom">
                                    <option value="tls" <?php echo $settings['smtp_enc'] === 'tls' ? 'selected' : ''; ?>>TLS (Recommended)</option>
                                    <option value="ssl" <?php echo $settings['smtp_enc'] === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                                    <option value="none" <?php echo $settings['smtp_enc'] === 'none' ? 'selected' : ''; ?>>None</option>
                                </select>
                            </div>
                        </div>
                        
                        <!-- Include hidden inputs to preserve other settings -->
                        <input type="hidden" name="company_name" value="<?php echo htmlspecialchars($settings['company_name']); ?>">
                        <input type="hidden" name="website" value="<?php echo htmlspecialchars($settings['website']); ?>">
                        <input type="hidden" name="phone" value="<?php echo htmlspecialchars($settings['phone']); ?>">
                        <input type="hidden" name="hr_email" value="<?php echo htmlspecialchars($settings['hr_email']); ?>">
                        <input type="hidden" name="hr_name" value="<?php echo htmlspecialchars($settings['hr_name']); ?>">
                        <input type="hidden" name="address" value="<?php echo htmlspecialchars($settings['address']); ?>">
                    <?php endif; ?>
                    
                    <!-- Common fields not included in tab form values are maintained as hidden input items -->
                    <?php if ($active_tab !== 'branding'): ?>
                        <input type="hidden" name="logo" value="<?php echo htmlspecialchars($settings['logo']); ?>">
                        <input type="hidden" name="hr_signature" value="<?php echo htmlspecialchars($settings['hr_signature']); ?>">
                    <?php endif; ?>
                    <?php if ($active_tab !== 'openai'): ?>
                        <input type="hidden" name="openai_key" value="<?php echo htmlspecialchars($settings['openai_key']); ?>">
                    <?php endif; ?>
                    <?php if ($active_tab !== 'smtp'): ?>
                        <input type="hidden" name="smtp_host" value="<?php echo htmlspecialchars($settings['smtp_host']); ?>">
                        <input type="hidden" name="smtp_port" value="<?php echo intval($settings['smtp_port']); ?>">
                        <input type="hidden" name="smtp_user" value="<?php echo htmlspecialchars($settings['smtp_user']); ?>">
                        <input type="hidden" name="smtp_pass" value="<?php echo htmlspecialchars($settings['smtp_pass']); ?>">
                        <input type="hidden" name="smtp_enc" value="<?php echo htmlspecialchars($settings['smtp_enc']); ?>">
                    <?php endif; ?>

                    <hr class="my-4 border-secondary">
                    
                    <div class="d-flex justify-content-end gap-2">
                        <button type="reset" class="btn btn-outline-custom hover-lift">Reset</button>
                        <button type="submit" class="btn btn-glow hover-lift">Save Changes</button>
                    </div>
                </div>
            </form>
        <?php endif; ?>

        <?php if ($active_tab === 'security'): ?>
        <!-- Security / Change Password -->
        <div class="card-custom p-4 shadow-sm">
            <h3 class="text-white mb-1"><i class="fa-solid fa-lock me-2 text-primary"></i> Security Settings</h3>
            <p class="text-secondary mb-4" style="font-size:0.9rem;">Change your admin account password. You'll need your current password to make this change.</p>

            <?php if (isset($_SESSION['flash_error'])): ?>
                <div class="alert border-0 rounded-3 mb-4" style="background:rgba(239,68,68,0.12); color:#f87171; border: 1px solid rgba(239,68,68,0.25) !important;">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i><?php echo $_SESSION['flash_error']; unset($_SESSION['flash_error']); ?>
                </div>
            <?php endif; ?>
            <?php if (isset($_SESSION['flash_success'])): ?>
                <div class="alert border-0 rounded-3 mb-4" style="background:rgba(16,185,129,0.12); color:#34d399; border: 1px solid rgba(16,185,129,0.25) !important;">
                    <i class="fa-solid fa-circle-check me-2"></i><?php echo $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?>
                </div>
            <?php endif; ?>

            <form method="post" action="settings.php?tab=security" autocomplete="off">
                <div class="row g-4">
                    <!-- Logged in as -->
                    <div class="col-12">
                        <div class="p-3 rounded-3" style="background:rgba(99,102,241,0.07); border:1px solid rgba(99,102,241,0.18);">
                            <span class="text-secondary" style="font-size:0.85rem;"><i class="fa-solid fa-user me-2"></i>Changing password for:</span>
                            <strong class="text-white ms-2"><?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?></strong>
                            <span class="badge ms-2" style="background:rgba(99,102,241,0.2); color:#a5b4fc; font-size:0.72rem;"><?php echo strtoupper($_SESSION['user_role'] ?? ''); ?></span>
                        </div>
                    </div>

                    <!-- Current Password -->
                    <div class="col-12">
                        <label class="form-label form-label-custom" for="current_password">Current Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" class="form-control form-control-custom" id="current_password" name="current_password" placeholder="Enter your current password" required autocomplete="current-password">
                            <button type="button" class="btn btn-outline-custom" onclick="togglePwd('current_password', this)" tabindex="-1" title="Show/hide">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <!-- New Password -->
                    <div class="col-md-6">
                        <label class="form-label form-label-custom" for="new_password">New Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" class="form-control form-control-custom" id="new_password" name="new_password" placeholder="Min. 6 characters" required minlength="6" autocomplete="new-password" oninput="checkStrength(this.value)">
                            <button type="button" class="btn btn-outline-custom" onclick="togglePwd('new_password', this)" tabindex="-1" title="Show/hide">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                        <!-- Strength bar -->
                        <div class="mt-2" id="strengthWrap" style="display:none;">
                            <div style="height:4px; border-radius:4px; background:rgba(255,255,255,0.08); overflow:hidden;">
                                <div id="strengthBar" style="height:100%; width:0%; border-radius:4px; transition:all 0.3s ease;"></div>
                            </div>
                            <small id="strengthLabel" class="text-secondary mt-1 d-block" style="font-size:0.78rem;"></small>
                        </div>
                    </div>

                    <!-- Confirm Password -->
                    <div class="col-md-6">
                        <label class="form-label form-label-custom" for="confirm_password">Confirm New Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" class="form-control form-control-custom" id="confirm_password" name="confirm_password" placeholder="Repeat new password" required autocomplete="new-password" oninput="checkMatch()">
                            <button type="button" class="btn btn-outline-custom" onclick="togglePwd('confirm_password', this)" tabindex="-1" title="Show/hide">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                        <small id="matchMsg" class="mt-1 d-block" style="font-size:0.78rem;"></small>
                    </div>

                    <!-- Submit -->
                    <div class="col-12">
                        <hr class="border-secondary">
                        <div class="d-flex justify-content-end">
                            <button type="submit" name="change_password" class="btn btn-glow hover-lift px-5">
                                <i class="fa-solid fa-key me-2"></i>Update Password
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <script>
        function togglePwd(fieldId, btn) {
            const input = document.getElementById(fieldId);
            const icon  = btn.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        function checkStrength(val) {
            const bar   = document.getElementById('strengthBar');
            const label = document.getElementById('strengthLabel');
            const wrap  = document.getElementById('strengthWrap');
            wrap.style.display = val.length ? 'block' : 'none';
            let score = 0;
            if (val.length >= 6)  score++;
            if (val.length >= 10) score++;
            if (/[A-Z]/.test(val)) score++;
            if (/[0-9]/.test(val)) score++;
            if (/[^A-Za-z0-9]/.test(val)) score++;
            const levels = [
                { w: '20%',  c: '#ef4444', t: 'Very Weak' },
                { w: '40%',  c: '#f97316', t: 'Weak' },
                { w: '60%',  c: '#eab308', t: 'Fair' },
                { w: '80%',  c: '#22c55e', t: 'Strong' },
                { w: '100%', c: '#6366f1', t: 'Very Strong' },
            ];
            const lvl = levels[Math.min(score - 1, 4)] || levels[0];
            bar.style.width = lvl.w;
            bar.style.background = lvl.c;
            label.textContent = lvl.t;
            label.style.color = lvl.c;
        }

        function checkMatch() {
            const newP  = document.getElementById('new_password').value;
            const confP = document.getElementById('confirm_password').value;
            const msg   = document.getElementById('matchMsg');
            if (!confP) { msg.textContent = ''; return; }
            if (newP === confP) {
                msg.textContent = '✓ Passwords match';
                msg.style.color = '#34d399';
            } else {
                msg.textContent = '✗ Passwords do not match';
                msg.style.color = '#f87171';
            }
        }
        </script>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
