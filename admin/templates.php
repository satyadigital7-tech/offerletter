<?php
/**
 * OfferAI HR - Offer Template Management
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Enforce login
require_login();

// Form Actions: Add / Edit / Delete
if (isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'add') {
        $name = trim($_POST['template_name']);
        $content = trim($_POST['template_content']);
        
        if (empty($name) || empty($content)) {
            $_SESSION['flash_error'] = "Template Name and Content are required.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO `templates` (template_name, template_content) VALUES (?, ?)");
                $stmt->execute([$name, $content]);
                $_SESSION['flash_success'] = "Template '{$name}' created successfully.";
            } catch (PDOException $e) {
                $_SESSION['flash_error'] = "Error creating template: " . $e->getMessage();
            }
        }
    } elseif ($action === 'edit') {
        $id = intval($_POST['id']);
        $name = trim($_POST['template_name']);
        $content = trim($_POST['template_content']);
        
        if (empty($name) || empty($content)) {
            $_SESSION['flash_error'] = "Template Name and Content are required.";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE `templates` SET template_name = ?, template_content = ? WHERE id = ?");
                $stmt->execute([$name, $content, $id]);
                $_SESSION['flash_success'] = "Template updated successfully.";
            } catch (PDOException $e) {
                $_SESSION['flash_error'] = "Error updating template: " . $e->getMessage();
            }
        }
    } elseif ($action === 'delete') {
        $id = intval($_POST['id']);
        try {
            $stmt = $pdo->prepare("DELETE FROM `templates` WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['flash_success'] = "Template deleted successfully.";
        } catch (PDOException $e) {
            $_SESSION['flash_error'] = "Error deleting template: " . $e->getMessage();
        }
    }
    
    header("Location: templates.php");
    exit;
}

$page_title = "Manage Templates";
require_once __DIR__ . '/../includes/admin_header.php';

// Fetch Templates
$stmt = $pdo->query("SELECT * FROM `templates` ORDER BY id DESC");
$templates = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h2 class="text-white mb-1"><i class="fa-solid fa-cubes text-primary me-2"></i> Offer Templates</h2>
        <p class="text-secondary mb-0">Pre-set contract layout templates with placeholder keys</p>
    </div>
    <button type="button" class="btn btn-glow hover-lift" data-bs-toggle="modal" data-bs-target="#addTemplateModal">
        <i class="fa-solid fa-plus me-1"></i> Add Template
    </button>
</div>

<!-- Placeholder Keys Documentation Alert -->
<div class="alert alert-info border-0 rounded-3 text-white mb-4" style="background: rgba(99,102,241,0.12);">
    <h5 class="text-white mb-2"><i class="fa-solid fa-code text-primary-light me-2"></i> Template Placeholders</h5>
    <p class="mb-3" style="font-size: 0.9rem;">You can use the following bracket tags within your templates. The system will swap these out dynamically with real candidate parameters before drafting or sending to OpenAI:</p>
    <div class="row" style="font-size: 0.85rem; font-family: monospace;">
        <div class="col-md-3 col-sm-6 mb-2 text-primary-light">{CandidateName} <span class="text-secondary">- Full Name</span></div>
        <div class="col-md-3 col-sm-6 mb-2 text-primary-light">{CompanyName} <span class="text-secondary">- Company Name</span></div>
        <div class="col-md-3 col-sm-6 mb-2 text-primary-light">{Designation} <span class="text-secondary">- Job Title</span></div>
        <div class="col-md-3 col-sm-6 mb-2 text-primary-light">{Department} <span class="text-secondary">- Department</span></div>
        
        <div class="col-md-3 col-sm-6 mb-2 text-primary-light">{EmploymentType} <span class="text-secondary">- Fulltime/Contract</span></div>
        <div class="col-md-3 col-sm-6 mb-2 text-primary-light">{Salary} <span class="text-secondary">- Annual CTC</span></div>
        <div class="col-md-3 col-sm-6 mb-2 text-primary-light">{JoiningDate} <span class="text-secondary">- Start Date</span></div>
        <div class="col-md-3 col-sm-6 mb-2 text-primary-light">{WorkLocation} <span class="text-secondary">- Address location</span></div>
        
        <div class="col-md-3 col-sm-6 mb-2 text-primary-light">{ReportingManager} <span class="text-secondary">- Manager</span></div>
        <div class="col-md-3 col-sm-6 mb-2 text-primary-light">{HRName} <span class="text-secondary">- Signatory Name</span></div>
        <div class="col-md-3 col-sm-6 mb-2 text-primary-light">{HRRole} <span class="text-secondary">- Representative</span></div>
    </div>
</div>

<!-- Templates List -->
<div class="row">
    <?php if (count($templates) > 0): ?>
        <?php foreach ($templates as $t): ?>
            <div class="col-md-6 mb-4">
                <div class="card-custom h-100 p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <h4 class="text-white mb-0"><?php echo htmlspecialchars($t['template_name']); ?></h4>
                            <span class="text-muted" style="font-size: 0.8rem;"><i class="fa-regular fa-calendar"></i> <?php echo date('Y-m-d', strtotime($t['created_at'])); ?></span>
                        </div>
                        <div class="text-secondary overflow-hidden mb-4" style="max-height: 150px; font-size: 0.9rem; line-height: 1.5; mask-image: linear-gradient(to bottom, black 50%, transparent 100%); -webkit-mask-image: linear-gradient(to bottom, black 50%, transparent 100%);">
                            <?php echo strip_tags($t['template_content']); ?>
                        </div>
                    </div>
                    
                    <div class="d-flex gap-2 justify-content-end border-top border-secondary pt-3">
                        <button type="button" class="btn btn-sm btn-outline-custom hover-lift edit-template-btn"
                            data-id="<?php echo $t['id']; ?>"
                            data-name="<?php echo htmlspecialchars($t['template_name']); ?>"
                            data-content="<?php echo htmlspecialchars($t['template_content']); ?>">
                            <i class="fa-solid fa-pen-to-square me-1"></i> Edit Template
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger hover-lift delete-template-btn"
                            data-id="<?php echo $t['id']; ?>"
                            data-name="<?php echo htmlspecialchars($t['template_name']); ?>">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="card-custom text-center py-5">
                <i class="fa-solid fa-box-open fa-3x mb-3 text-muted"></i>
                <p class="text-secondary mb-0">No customized templates found. Please create one.</p>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal: Add Template -->
<div class="modal fade" id="addTemplateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="post" action="templates.php" class="modal-content modal-content-custom">
            <input type="hidden" name="action" value="add">
            
            <div class="modal-header modal-header-custom">
                <h5 class="modal-title text-white"><i class="fa-solid fa-plus text-primary me-2"></i> Add Custom Template</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label form-label-custom">Template Name</label>
                    <input type="text" name="template_name" class="form-control form-control-custom" placeholder="e.g. Executive Level Offer" required>
                </div>
                <div class="mb-3">
                    <label class="form-label form-label-custom">Template Body (HTML Wording)</label>
                    <textarea name="template_content" class="form-control form-control-custom" rows="12" placeholder="<h3>OFFER OF EMPLOYMENT</h3><p>Dear {CandidateName}, ...</p>" required></textarea>
                    <small class="text-muted">You can write HTML tags for custom paragraphs, headers, and bullet lists.</small>
                </div>
            </div>
            
            <div class="modal-footer modal-footer-custom">
                <button type="button" class="btn btn-outline-custom hover-lift" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-glow hover-lift">Create Template</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Template -->
<div class="modal fade" id="editTemplateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="post" action="templates.php" class="modal-content modal-content-custom">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editTemplateId">
            
            <div class="modal-header modal-header-custom">
                <h5 class="modal-title text-white"><i class="fa-solid fa-file-pen text-primary me-2"></i> Edit Template</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label form-label-custom">Template Name</label>
                    <input type="text" name="template_name" id="editTemplateName" class="form-control form-control-custom" required>
                </div>
                <div class="mb-3">
                    <label class="form-label form-label-custom">Template Body (HTML Wording)</label>
                    <textarea name="template_content" id="editTemplateContent" class="form-control form-control-custom" rows="12" required></textarea>
                </div>
            </div>
            
            <div class="modal-footer modal-footer-custom">
                <button type="button" class="btn btn-outline-custom hover-lift" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-glow hover-lift">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Delete Template -->
<div class="modal fade" id="deleteTemplateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="templates.php" class="modal-content modal-content-custom">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" id="deleteTemplateId">
            
            <div class="modal-header modal-header-custom">
                <h5 class="modal-title text-white"><i class="fa-solid fa-triangle-exclamation text-danger me-2"></i> Confirm Delete</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <div class="modal-body p-4 text-center">
                <p class="text-secondary mb-0">Are you sure you want to delete template <strong class="text-white" id="deleteTemplateName"></strong>?</p>
            </div>
            
            <div class="modal-footer modal-footer-custom">
                <button type="button" class="btn btn-outline-custom hover-lift" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger hover-lift py-2 px-3">Delete Template</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const editModal = new bootstrap.Modal(document.getElementById('editTemplateModal'));
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteTemplateModal'));

    // Edit Template Trigger
    document.querySelectorAll('.edit-template-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('editTemplateId').value = this.dataset.id;
            document.getElementById('editTemplateName').value = this.dataset.name;
            document.getElementById('editTemplateContent').value = this.dataset.content;
            editModal.show();
        });
    });

    // Delete Template Trigger
    document.querySelectorAll('.delete-template-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('deleteTemplateId').value = this.dataset.id;
            document.getElementById('deleteTemplateName').innerText = this.dataset.name;
            deleteModal.show();
        });
    });
});
</script>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
