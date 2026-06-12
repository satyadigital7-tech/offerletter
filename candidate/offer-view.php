<?php
/**
 * OfferAI HR - Candidate Offer Letter Acceptance Portal
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';

$code = isset($_GET['code']) ? trim($_GET['code']) : '';

if (empty($code)) {
    $error_msg = "No security token provided. Please review the link sent to your email.";
} else {
    // Fetch Offer details by security token
    $stmt = $pdo->prepare("SELECT ol.*, c.name as candidate_name, c.email as candidate_email, c.phone as candidate_phone 
                            FROM `offer_letters` ol 
                            JOIN `candidates` c ON ol.candidate_id = c.id 
                            WHERE ol.security_token = ?");
    $stmt->execute([$code]);
    $offer = $stmt->fetch();
    
    if (!$offer) {
        $error_msg = "Invalid or expired offer letter link. Please contact the hiring team.";
    }
}

// Action: Process Acceptance / Rejection
if (isset($offer) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'accept') {
        $signatory_name = trim($_POST['signatory_name']);
        $signature_data = $_POST['signature_data']; // base64 canvas image data
        
        if (empty($signatory_name) || empty($signature_data) || $signature_data === 'data:,') {
            $post_error = "Please draw your signature and enter your full name to accept.";
        } else {
            try {
                // Update Offer Letter database record
                $stmt = $pdo->prepare("UPDATE `offer_letters` SET 
                    status = 'Accepted', 
                    candidate_signature = ?, 
                    acceptance_date = CURRENT_TIMESTAMP 
                    WHERE id = ?");
                $stmt->execute([$signature_data, $offer['id']]);
                
                // Regenerate PDF to bake in signature and dates
                generate_offer_pdf($offer['id']);
                
                $_SESSION['flash_portal_success'] = "Congratulations! You have successfully accepted the offer.";
                header("Location: offer-view.php?code=" . urlencode($code));
                exit;
            } catch (PDOException $e) {
                $post_error = "An error occurred while saving: " . $e->getMessage();
            }
        }
    } elseif ($action === 'reject') {
        try {
            $stmt = $pdo->prepare("UPDATE `offer_letters` SET status = 'Rejected' WHERE id = ?");
            $stmt->execute([$offer['id']]);
            
            // Regenerate PDF
            generate_offer_pdf($offer['id']);
            
            $_SESSION['flash_portal_success'] = "You have declined the employment offer. Thank you for your consideration.";
            header("Location: offer-view.php?code=" . urlencode($code));
            exit;
        } catch (PDOException $e) {
            $post_error = "An error occurred while rejecting: " . $e->getMessage();
        }
    }
}

$settings = get_company_settings();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employment Offer - <?php echo isset($offer) ? htmlspecialchars($offer['candidate_name']) : 'OfferAI HR'; ?></title>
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
        body {
            background: radial-gradient(circle at top, #1e1b4b 0%, #0f172a 50%, #090d16 100%);
            padding-bottom: 80px;
        }

        .portal-header {
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--card-border);
            padding: 20px 0;
            margin-bottom: 40px;
        }

        .logo-text-portal {
            font-weight: 700;
            font-size: 1.6rem;
            background: linear-gradient(45deg, #a5b4fc, #818cf8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Styling for the formal letter preview */
        .letter-paper {
            background: white;
            color: #334155;
            border-radius: 16px;
            padding: 50px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.1);
            line-height: 1.7;
            font-family: 'Georgia', Times, serif;
            font-size: 1.1rem;
        }

        .letter-paper h3, .letter-paper h4 {
            font-family: 'Outfit', sans-serif;
            color: #0f172a;
            font-weight: 700;
            margin-top: 1.8rem;
            margin-bottom: 1rem;
        }

        .letter-paper table {
            font-family: 'Outfit', sans-serif;
            margin: 20px 0;
            font-size: 1rem;
        }

        .letter-paper th {
            background: #f8fafc;
            border-bottom: 2px solid #cbd5e1;
            padding: 10px;
        }

        .letter-paper td {
            padding: 10px;
            border-bottom: 1px solid #f1f5f9;
        }

        .letter-header-table {
            width: 100%;
            border-bottom: 2px solid #6366f1;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .sign-canvas-area {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 12px;
            padding: 15px;
        }

        #sig-canvas {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            cursor: crosshair;
            background: white;
            touch-action: none; /* Prevents scrolling when signing on mobile */
            width: 100%;
            height: 150px;
        }
        
        .portal-success-box {
            background: rgba(16, 185, 129, 0.12);
            border: 1px solid rgba(16, 185, 129, 0.25);
            border-radius: 12px;
            padding: 20px;
            color: #34d399;
            margin-bottom: 30px;
            text-align: center;
        }
    </style>
</head>
<body>

<!-- Header -->
<header class="portal-header">
    <div class="container d-flex justify-content-between align-items-center">
        <div class="logo-text-portal">
            <i class="fa-solid fa-wand-magic-sparkles me-2 text-primary-light"></i>OfferAI HR Portal
        </div>
        <?php if (isset($offer)): ?>
            <span class="text-secondary" style="font-size: 0.9rem;">
                Offer Ref: <strong class="text-white"><?php echo htmlspecialchars($offer['offer_number']); ?></strong>
            </span>
        <?php endif; ?>
    </div>
</header>

<div class="container">
    
    <!-- Case: Link errors -->
    <?php if (isset($error_msg)): ?>
        <div class="row justify-content-center">
            <div class="col-md-6 text-center">
                <div class="card-custom p-5">
                    <i class="fa-solid fa-circle-exclamation text-danger fa-4x mb-4"></i>
                    <h3 class="text-white mb-3">Invalid Link</h3>
                    <p class="text-secondary mb-4"><?php echo $error_msg; ?></p>
                    <a href="mailto:<?php echo htmlspecialchars($settings['hr_email']); ?>" class="btn btn-glow"><i class="fa-regular fa-envelope me-1"></i> Contact Hiring Team</a>
                </div>
            </div>
        </div>
        
    <?php else: ?>
        
        <!-- Flash notifications inside portal -->
        <?php if (isset($_SESSION['flash_portal_success'])): ?>
            <div class="portal-success-box">
                <i class="fa-solid fa-circle-check fa-2x mb-2 d-block"></i>
                <h4 class="mb-1">Thank You!</h4>
                <p class="mb-0"><?php echo $_SESSION['flash_portal_success']; unset($_SESSION['flash_portal_success']); ?></p>
            </div>
        <?php endif; ?>

        <?php if (isset($post_error)): ?>
            <div class="alert alert-danger border-0 rounded-3 text-white mb-4" style="background: rgba(239, 68, 68, 0.15); color: #f87171;">
                <i class="fa-solid fa-circle-xmark me-2"></i> <?php echo $post_error; ?>
            </div>
        <?php endif; ?>

        <div class="row">
            
            <!-- Left Side: Offer Document Paper -->
            <div class="col-lg-8 mb-4">
                <div class="letter-paper">
                    <!-- Letter Header (Matching PDF Layout) -->
                    <table class="letter-header-table" style="width: 100%; border-bottom: 2px solid #6366f1; margin-bottom: 30px;">
                        <tr>
                            <td style="border: none; padding: 0; vertical-align: middle;">
                                <?php if (!empty($settings['logo']) && file_exists(LOGO_UPLOAD_DIR . $settings['logo'])): ?>
                                    <img src="../uploads/logos/<?php echo $settings['logo']; ?>" style="max-height: 60px;" />
                                <?php else: ?>
                                    <div style="font-size: 18pt; font-weight: bold; color: #1e1b4b; font-family:'Outfit',sans-serif;"><?php echo htmlspecialchars($settings['company_name']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td style="border: none; padding: 0; text-align: right; font-size: 9pt; color: #666; font-family:'Outfit',sans-serif; line-height: 1.4;">
                                <strong><?php echo htmlspecialchars($settings['company_name']); ?></strong><br>
                                <?php echo nl2br(htmlspecialchars($settings['address'])); ?><br>
                                Website: <?php echo htmlspecialchars($settings['website']); ?><br>
                                Phone: <?php echo htmlspecialchars($settings['phone']); ?>
                            </td>
                        </tr>
                    </table>

                    <div style="font-family:'Outfit',sans-serif; font-size:9pt; margin-bottom: 25px; color:#475569;">
                        <strong>Offer Reference:</strong> <?php echo htmlspecialchars($offer['offer_number']); ?><br>
                        <strong>Date:</strong> <?php echo date('F d, Y', strtotime($offer['created_at'])); ?>
                    </div>

                    <!-- Main Offer Content -->
                    <div class="offer-wording-body">
                        <?php echo $offer['offer_content']; ?>
                    </div>

                    <!-- Signatures Block (Matching PDF Layout) -->
                    <table style="width: 100%; border: none; border-top: 1px solid #e2e8f0; margin-top: 40px; padding-top: 20px;">
                        <tr>
                            <td style="border: none; padding: 0; width: 50%; vertical-align: top; font-family:'Outfit',sans-serif;">
                                <strong>For <?php echo htmlspecialchars($settings['company_name']); ?></strong><br>
                                <?php if (!empty($settings['hr_signature']) && file_exists(SIGNATURE_UPLOAD_DIR . $settings['hr_signature'])): ?>
                                    <div style="margin-top: 10px;">
                                        <img src="../uploads/signatures/<?php echo $settings['hr_signature']; ?>" style="max-height: 50px;" />
                                    </div>
                                <?php endif; ?>
                                <div style="margin-top: 10px; font-size: 9pt; color:#475569;">
                                    <strong><?php echo htmlspecialchars($settings['hr_name']); ?></strong><br>
                                    <?php echo htmlspecialchars($settings['hr_email']); ?>
                                </div>
                            </td>
                            <td style="border: none; padding: 0; width: 50%; text-align: right; vertical-align: top; font-family:'Outfit',sans-serif;">
                                <strong>Candidate Acceptance</strong><br>
                                <?php if ($offer['status'] === 'Accepted'): ?>
                                    <div style="margin-top: 10px;">
                                        <img src="<?php echo $offer['candidate_signature']; ?>" style="max-height: 50px; border-bottom: 1px solid #ddd;" />
                                    </div>
                                    <div style="margin-top: 10px; font-size: 9pt; color:#475569;">
                                        <strong><?php echo htmlspecialchars($offer['candidate_name']); ?></strong><br>
                                        Accepted on: <?php echo date('Y-m-d H:i', strtotime($offer['acceptance_date'])); ?>
                                    </div>
                                <?php elseif ($offer['status'] === 'Rejected'): ?>
                                    <div style="margin-top: 30px; color: #ef4444; font-weight: bold;">
                                        <i class="fa-solid fa-circle-xmark"></i> Offer Declined
                                    </div>
                                <?php else: ?>
                                    <div style="margin-top: 30px; border-bottom: 1px dashed #cbd5e1; width: 200px; display: inline-block;"></div>
                                    <div style="margin-top: 10px; font-size: 9pt; color:#94a3b8;">
                                        Awaiting Digital Signature
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <!-- Right Side: Sidebar Actions / Acceptance Form -->
            <div class="col-lg-4">
                <div class="card-custom p-4 sticky-lg-top" style="top: 100px; z-index: 10;">
                    <h4 class="text-white mb-3"><i class="fa-solid fa-signature text-primary me-2"></i> Action Panel</h4>
                    
                    <?php if ($offer['status'] === 'Pending'): ?>
                        <p class="text-secondary mb-4" style="font-size: 0.9rem;">Please review the contract details. To accept, sign on the canvas pad and type your name below.</p>
                        
                        <!-- Accept Form -->
                        <form method="post" action="offer-view.php?code=<?php echo htmlspecialchars($code); ?>" id="acceptanceForm">
                            <input type="hidden" name="action" value="accept">
                            <input type="hidden" name="signature_data" id="signature_data_input">
                            
                            <div class="mb-3">
                                <label class="form-label form-label-custom">Type Your Full Name</label>
                                <input type="text" name="signatory_name" id="signatory_name" class="form-control form-control-custom" placeholder="e.g. <?php echo htmlspecialchars($offer['candidate_name']); ?>" required>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label form-label-custom d-flex justify-content-between">
                                    <span>Draw Signature</span>
                                    <button type="button" id="clearBtn" class="btn btn-sm btn-link text-decoration-none text-danger p-0" style="font-size: 0.8rem;"><i class="fa-solid fa-eraser"></i> Clear</button>
                                </label>
                                <div class="sign-canvas-area">
                                    <canvas id="sig-canvas" height="150"></canvas>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-glow w-100 py-3 mb-3 hover-lift">
                                <i class="fa-solid fa-circle-check me-1"></i> Accept & Sign Offer
                            </button>
                        </form>
                        
                        <!-- Reject Action -->
                        <form method="post" action="offer-view.php?code=<?php echo htmlspecialchars($code); ?>" onsubmit="return confirm('Are you sure you want to decline this employment offer?')">
                            <input type="hidden" name="action" value="reject">
                            <button type="submit" class="btn btn-outline-danger w-100 py-2 hover-lift">
                                <i class="fa-solid fa-circle-xmark me-1"></i> Decline Offer
                            </button>
                        </form>
                        
                    <?php else: ?>
                        <!-- Accepted / Rejected Box -->
                        <div class="text-center py-4">
                            <?php if ($offer['status'] === 'Accepted'): ?>
                                <i class="fa-solid fa-circle-check text-success fa-3x mb-3"></i>
                                <h4 class="text-success mb-2">Offer Accepted</h4>
                                <p class="text-secondary mb-4" style="font-size: 0.9rem;">Thank you for accepting the offer. We are excited to welcome you to the team!</p>
                                
                                <?php if (!empty($offer['pdf_path'])): ?>
                                    <a href="../<?php echo $offer['pdf_path']; ?>" target="_blank" class="btn btn-glow w-100 py-3"><i class="fa-solid fa-file-pdf me-1"></i> Download PDF Contract</a>
                                <?php endif; ?>
                            <?php else: ?>
                                <i class="fa-solid fa-circle-xmark text-danger fa-3x mb-3"></i>
                                <h4 class="text-danger mb-2">Offer Declined</h4>
                                <p class="text-secondary mb-0" style="font-size: 0.9rem;">You declined this employment invitation. If this was a mistake, please reach out to HR representative.</p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
        </div>
    <?php endif; ?>
</div>

<!-- Touch & Draw Logic for HTML5 Canvas Signature Pad -->
<?php if (isset($offer) && $offer['status'] === 'Pending'): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const canvas = document.getElementById('sig-canvas');
    const ctx = canvas.getContext('2d');
    const clearBtn = document.getElementById('clearBtn');
    const form = document.getElementById('acceptanceForm');
    const sigInput = document.getElementById('signature_data_input');
    
    // Setup high-res scaling on canvas if container sizes change
    function resizeCanvas() {
        const rect = canvas.getBoundingClientRect();
        canvas.width = rect.width;
        // Keep fixed height
        ctx.strokeStyle = '#0f172a'; // dark ink
        ctx.lineWidth = 3;
        ctx.lineCap = 'round';
    }
    
    resizeCanvas();
    window.addEventListener('resize', resizeCanvas);

    let drawing = false;
    let mousePos = { x: 0, y: 0 };
    let lastPos = mousePos;

    // Canvas drawing core
    function draw() {
        if (!drawing) return;
        ctx.beginPath();
        ctx.moveTo(lastPos.x, lastPos.y);
        ctx.lineTo(mousePos.x, mousePos.y);
        ctx.stroke();
        lastPos = mousePos;
    }

    // Helper to get coordinates relative to canvas bounding client rect
    function getMouseCoords(e) {
        const rect = canvas.getBoundingClientRect();
        // Check for touch
        if (e.touches && e.touches.length > 0) {
            return {
                x: e.touches[0].clientX - rect.left,
                y: e.touches[0].clientY - rect.top
            };
        }
        // Check mouse
        return {
            x: e.clientX - rect.left,
            y: e.clientY - rect.top
        };
    }

    // Mouse listener events
    canvas.addEventListener('mousedown', function(e) {
        drawing = true;
        lastPos = getMouseCoords(e);
    });
    canvas.addEventListener('mousemove', function(e) {
        mousePos = getMouseCoords(e);
        draw();
    });
    window.addEventListener('mouseup', function() {
        drawing = false;
    });

    // Touch listener events (Mobile support)
    canvas.addEventListener('touchstart', function(e) {
        drawing = true;
        lastPos = getMouseCoords(e);
        e.preventDefault(); // Prevents touch drag page scroll
    });
    canvas.addEventListener('touchmove', function(e) {
        mousePos = getMouseCoords(e);
        draw();
        e.preventDefault();
    });
    canvas.addEventListener('touchend', function(e) {
        drawing = false;
        e.preventDefault();
    });

    // Clear Signature Canvas
    clearBtn.addEventListener('click', function() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
    });

    // Set signature data on form submit
    form.addEventListener('submit', function(e) {
        const dataURL = canvas.toDataURL('image/png');
        sigInput.value = dataURL;
    });
});
</script>
<?php endif; ?>

</body>
</html>
