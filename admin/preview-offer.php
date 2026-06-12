<?php
/**
 * OfferAI HR - Offer Letter Preview, Editor & Sharing Panel
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Enforce login
require_login();

$offer_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($offer_id <= 0) {
    $_SESSION['flash_error'] = "Invalid Offer Letter ID.";
    header("Location: dashboard.php");
    exit;
}

// Fetch Offer Details
$stmt = $pdo->prepare("SELECT ol.*, c.name as candidate_name, c.email as candidate_email, c.phone as candidate_phone 
                        FROM `offer_letters` ol 
                        JOIN `candidates` c ON ol.candidate_id = c.id 
                        WHERE ol.id = ?");
$stmt->execute([$offer_id]);
$offer = $stmt->fetch();

if (!$offer) {
    $_SESSION['flash_error'] = "Offer Letter not found.";
    header("Location: dashboard.php");
    exit;
}

// Action: Save changes & regenerate PDF
if (isset($_POST['save_offer'])) {
    $edited_content = $_POST['offer_content'];
    
    try {
        $stmt = $pdo->prepare("UPDATE `offer_letters` SET offer_content = ? WHERE id = ?");
        $stmt->execute([$edited_content, $offer_id]);
        
        // Regenerate PDF
        generate_offer_pdf($offer_id);
        
        $_SESSION['flash_success'] = "Offer letter updated and PDF regenerated successfully.";
        // Refresh details
        header("Location: preview-offer.php?id=" . $offer_id);
        exit;
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Error updating offer: " . $e->getMessage();
    }
}

// Action: Send email
if (isset($_GET['send_email'])) {
    $mail_result = send_offer_email($offer_id);
    if ($mail_result && $mail_result['success']) {
        if ($mail_result['mode'] === 'smtp') {
            $_SESSION['flash_success'] = "Offer letter email successfully dispatched to " . htmlspecialchars($offer['candidate_email']) . " via SMTP.";
        } else {
            $_SESSION['flash_success'] = "Email dispatch simulated! Mock copy generated at: <a href='" . SITE_URL . $mail_result['log_file'] . "' target='_blank' class='alert-link'>" . basename($mail_result['log_file']) . "</a>";
        }
    } else {
        $_SESSION['flash_error'] = "Failed to send email. Check SMTP settings in company profile.";
    }
    header("Location: preview-offer.php?id=" . $offer_id);
    exit;
}

$whatsapp_link = get_whatsapp_share_link($offer_id);
$candidate_portal_link = SITE_URL . "candidate/offer-view.php?code=" . $offer['security_token'];

$page_title = "Review Offer Letter";
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h2 class="text-white mb-1"><i class="fa-solid fa-file-invoice text-primary me-2"></i> Offer Review & Dispatch</h2>
                <p class="text-secondary mb-0">Reference Number: <strong class="text-white"><?php echo htmlspecialchars($offer['offer_number']); ?></strong> | Candidate: <strong class="text-white"><?php echo htmlspecialchars($offer['candidate_name']); ?></strong></p>
            </div>
            <div class="d-flex gap-2">
                <a href="dashboard.php" class="btn btn-outline-custom hover-lift">
                    <i class="fa-solid fa-chart-line me-1"></i> Dashboard
                </a>
                <a href="candidates.php" class="btn btn-outline-custom hover-lift">
                    <i class="fa-solid fa-users me-1"></i> Candidates
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Editor Column (Left) -->
    <div class="col-lg-8 mb-4">
        <form method="post" action="preview-offer.php?id=<?php echo $offer_id; ?>" id="editorForm">
            <input type="hidden" name="save_offer" value="1">
            <input type="hidden" name="offer_content" id="offer_content_input">
            
            <div class="card-custom p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="text-white mb-0"><i class="fa-solid fa-pen-to-square text-primary me-2"></i> Wording Editor</h5>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-custom" onclick="formatDoc('bold')" title="Bold"><i class="fa-solid fa-bold"></i></button>
                        <button type="button" class="btn btn-outline-custom" onclick="formatDoc('italic')" title="Italic"><i class="fa-solid fa-italic"></i></button>
                        <button type="button" class="btn btn-outline-custom" onclick="formatDoc('underline')" title="Underline"><i class="fa-solid fa-underline"></i></button>
                        <button type="button" class="btn btn-outline-custom" onclick="formatDoc('insertUnorderedList')" title="Bullet List"><i class="fa-solid fa-list-ul"></i></button>
                        <button type="button" class="btn btn-outline-custom" onclick="formatDoc('insertOrderedList')" title="Numbered List"><i class="fa-solid fa-list-ol"></i></button>
                        <button type="button" class="btn btn-outline-custom" onclick="formatDoc('formatBlock', 'h3')" title="Header 3">H3</button>
                        <button type="button" class="btn btn-outline-custom" onclick="formatDoc('formatBlock', 'h4')" title="Header 4">H4</button>
                        <button type="button" class="btn btn-outline-custom" onclick="formatDoc('formatBlock', 'p')" title="Paragraph">P</button>
                    </div>
                </div>
                
                <!-- The Visual ContentEditable Container -->
                <div class="editor-container mb-4">
                    <div id="wysiwygEditor" class="offer-wysiwyg" contenteditable="true">
                        <?php echo $offer['offer_content']; ?>
                    </div>
                </div>
                
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted" style="font-size: 0.85rem;"><i class="fa-regular fa-clock me-1"></i> Auto-saves PDF when clicking save changes</span>
                    <button type="button" id="saveBtn" class="btn btn-glow hover-lift">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                    </button>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Sidebar Actions Column (Right) -->
    <div class="col-lg-4">
        <!-- Candidate status card -->
        <div class="card-custom p-4 mb-4">
            <h5 class="text-white mb-3"><i class="fa-solid fa-circle-info text-primary me-2"></i> Offer Status</h5>
            
            <div class="d-flex align-items-center justify-content-between mb-4">
                <span class="text-secondary">Current Status:</span>
                <?php if ($offer['status'] === 'Pending'): ?>
                    <span class="badge-custom badge-pending"><i class="fa-solid fa-clock-rotate-left"></i> Pending Acceptance</span>
                <?php elseif ($offer['status'] === 'Accepted'): ?>
                    <span class="badge-custom badge-accepted"><i class="fa-solid fa-circle-check"></i> Accepted</span>
                <?php else: ?>
                    <span class="badge-custom badge-rejected"><i class="fa-solid fa-circle-xmark"></i> Rejected</span>
                <?php endif; ?>
            </div>
            
            <div class="text-secondary mb-3" style="font-size: 0.9rem;">
                <strong>Role:</strong> <?php echo htmlspecialchars($offer['designation']); ?><br>
                <strong>Department:</strong> <?php echo htmlspecialchars($offer['department']); ?><br>
                <strong>Compensation:</strong> $<?php echo number_format($offer['salary'], 2); ?> CTC<br>
                <strong>Commences:</strong> <?php echo date('Y-m-d', strtotime($offer['joining_date'])); ?>
            </div>
            
            <?php if ($offer['status'] === 'Accepted'): ?>
                <div class="p-3 bg-dark border border-success rounded text-success" style="font-size: 0.85rem;">
                    <i class="fa-solid fa-signature me-1"></i> Digitally Signed on: <br>
                    <strong class="text-white"><?php echo date('Y-m-d H:i', strtotime($offer['acceptance_date'])); ?></strong>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Sharing and Actions panel -->
        <div class="card-custom p-4 mb-4">
            <h5 class="text-white mb-4"><i class="fa-solid fa-share-nodes text-primary me-2"></i> Actions & Sharing</h5>
            
            <div class="d-grid gap-3">
                <!-- PDF Download -->
                <?php if (!empty($offer['pdf_path'])): ?>
                    <a href="../<?php echo $offer['pdf_path']; ?>" target="_blank" class="btn btn-outline-custom text-start hover-lift py-3 px-4">
                        <i class="fa-solid fa-file-pdf text-danger me-3 fa-lg"></i> Download PDF Document
                    </a>
                <?php else: ?>
                    <button class="btn btn-outline-custom text-start disabled py-3 px-4">
                        <i class="fa-solid fa-file-pdf text-muted me-3 fa-lg"></i> No PDF Generated
                    </button>
                <?php endif; ?>
                
                <!-- Email Share -->
                <a href="preview-offer.php?id=<?php echo $offer_id; ?>&send_email=1" class="btn btn-outline-custom text-start hover-lift py-3 px-4">
                    <i class="fa-solid fa-paper-plane text-info me-3 fa-lg"></i> Send via HR Email
                </a>
                
                <!-- WhatsApp Share -->
                <a href="<?php echo $whatsapp_link; ?>" target="_blank" class="btn btn-outline-custom text-start hover-lift py-3 px-4">
                    <i class="fa-brands fa-whatsapp text-success me-3 fa-lg"></i> Send via WhatsApp Share
                </a>
                
                <!-- Portal Link -->
                <div class="border-top border-secondary pt-3 mt-2">
                    <label class="form-label form-label-custom mb-1">Candidate Portal Link</label>
                    <div class="input-group input-group-sm">
                        <input type="text" id="portalLinkInput" class="form-control form-control-custom bg-dark text-secondary" style="font-size:0.75rem;" value="<?php echo htmlspecialchars($candidate_portal_link); ?>" readonly>
                        <button class="btn btn-outline-custom" type="button" onclick="copyPortalLink()"><i class="fa-regular fa-copy"></i></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Compliance Checker Widget -->
        <div class="card-custom p-4">
            <h5 class="text-white mb-3"><i class="fa-solid fa-shield-halved text-primary me-2"></i> AI Compliance Checker</h5>
            <p class="text-secondary" style="font-size: 0.85rem;">Inspecting live editor content for essential corporate variables.</p>
            
            <div class="d-grid gap-2">
                <div id="comp-candidate" class="compliance-item compliance-success">
                    <i class="fa-solid fa-circle-check"></i> Candidate Name Found
                </div>
                <div id="comp-salary" class="compliance-item compliance-success">
                    <i class="fa-solid fa-circle-check"></i> Compensation Table Present
                </div>
                <div id="comp-notice" class="compliance-item compliance-success">
                    <i class="fa-solid fa-circle-check"></i> Notice Period Clause Present
                </div>
                <div id="comp-probation" class="compliance-item compliance-success">
                    <i class="fa-solid fa-circle-check"></i> Probation Clause Included
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Wysiwyg Formatting Helper
function formatDoc(cmd, value = null) {
    document.execCommand(cmd, false, value);
}

// Copy Candidate Portal Link
function copyPortalLink() {
    const input = document.getElementById('portalLinkInput');
    input.select();
    input.setSelectionRange(0, 99999);
    navigator.clipboard.writeText(input.value);
    alert('Candidate Portal Link copied to clipboard!');
}

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('editorForm');
    const editor = document.getElementById('wysiwygEditor');
    const hiddenInput = document.getElementById('offer_content_input');
    const saveBtn = document.getElementById('saveBtn');

    // On submit, write content from WYSIWYG editor to hidden field
    saveBtn.addEventListener('click', function() {
        hiddenInput.value = editor.innerHTML;
        form.submit();
    });

    // Client-side compliance checker
    function checkCompliance() {
        const text = editor.innerText.toLowerCase();
        
        // 1. Candidate Name check
        const candName = "<?php echo strtolower($offer['candidate_name']); ?>";
        const hasCand = text.includes(candName);
        toggleCompliance('comp-candidate', hasCand, "Candidate Name '" + candName + "' Found", "Missing Candidate Name");

        // 2. Salary check
        const hasSalaryTable = text.includes('basic') || text.includes('ctc') || text.includes('salary');
        toggleCompliance('comp-salary', hasSalaryTable, "Compensation Details Present", "Salary Details Missing");

        // 3. Notice Period check
        const hasNotice = text.includes('notice') || text.includes('termination') || text.includes('days');
        toggleCompliance('comp-notice', hasNotice, "Notice Period Clause Present", "No Notice Period Clause");

        // 4. Probation check
        const hasProbation = text.includes('probation') || text.includes('confirmation');
        toggleCompliance('comp-probation', hasProbation, "Probation Clause Included", "No Probation Clause");
    }

    function toggleCompliance(elementId, isValid, successText, failText) {
        const el = document.getElementById(elementId);
        if (isValid) {
            el.className = "compliance-item compliance-success";
            el.innerHTML = '<i class="fa-solid fa-circle-check"></i> ' + successText;
        } else {
            el.className = "compliance-item compliance-danger";
            el.innerHTML = '<i class="fa-solid fa-circle-xmark"></i> ' + failText;
        }
    }

    // Run compliance test on load and on typing
    checkCompliance();
    editor.addEventListener('input', checkCompliance);
});
</script>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
