<?php
/**
 * OfferAI HR - Offer Letter History & Reports
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Enforce login
require_login();

// Action: Delete Offer
if (isset($_POST['action']) && $_POST['action'] === 'delete_offer') {
    $offer_id = intval($_POST['id']);
    try {
        // Fetch PDF path first to clean up file
        $stmt = $pdo->prepare("SELECT pdf_path FROM `offer_letters` WHERE id = ?");
        $stmt->execute([$offer_id]);
        $row = $stmt->fetch();
        if ($row && !empty($row['pdf_path'])) {
            @unlink(BASE_DIR . $row['pdf_path']);
        }
        
        $stmt = $pdo->prepare("DELETE FROM `offer_letters` WHERE id = ?");
        $stmt->execute([$offer_id]);
        $_SESSION['flash_success'] = "Offer letter deleted successfully.";
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Error deleting offer letter: " . $e->getMessage();
    }
    header("Location: reports.php");
    exit;
}

$page_title = "Offer Letter History";
require_once __DIR__ . '/../includes/admin_header.php';

// Fetch Departments list for filter dropdown
$dept_stmt = $pdo->query("SELECT DISTINCT department FROM `offer_letters` WHERE department IS NOT NULL AND department != '' ORDER BY department ASC");
$departments = $dept_stmt->fetchAll(PDO::FETCH_COLUMN);

// Handle Filters
$filter_status = isset($_GET['status']) ? trim($_GET['status']) : '';
$filter_dept = isset($_GET['department']) ? trim($_GET['department']) : '';
$filter_start = isset($_GET['start_date']) ? trim($_GET['start_date']) : '';
$filter_end = isset($_GET['end_date']) ? trim($_GET['end_date']) : '';

$query = "SELECT ol.*, c.name as candidate_name, c.email as candidate_email 
          FROM `offer_letters` ol 
          JOIN `candidates` c ON ol.candidate_id = c.id";
$where_clauses = [];
$params = [];

if (!empty($filter_status)) {
    $where_clauses[] = "ol.status = ?";
    $params[] = $filter_status;
}

if (!empty($filter_dept)) {
    $where_clauses[] = "ol.department = ?";
    $params[] = $filter_dept;
}

if (!empty($filter_start)) {
    $where_clauses[] = "DATE(ol.created_at) >= ?";
    $params[] = $filter_start;
}

if (!empty($filter_end)) {
    $where_clauses[] = "DATE(ol.created_at) <= ?";
    $params[] = $filter_end;
}

if (count($where_clauses) > 0) {
    $query .= " WHERE " . implode(" AND ", $where_clauses);
}

$query .= " ORDER BY ol.id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$offers = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h2 class="text-white mb-1"><i class="fa-solid fa-file-invoice text-primary me-2"></i> Offer Letter History</h2>
        <p class="text-secondary mb-0">Search, filter, and audit all generated employee contracts</p>
    </div>
    <a href="generate-offer.php" class="btn btn-glow hover-lift">
        <i class="fa-solid fa-plus me-1"></i> New Offer Letter
    </a>
</div>

<!-- Filters Panel -->
<div class="card-custom p-4 mb-4">
    <form method="get" action="reports.php" class="row align-items-end g-3">
        <div class="col-md-3 col-sm-6">
            <label class="form-label form-label-custom">Status</label>
            <select name="status" class="form-control form-control-custom">
                <option value="">-- All Statuses --</option>
                <option value="Pending" <?php echo $filter_status === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="Accepted" <?php echo $filter_status === 'Accepted' ? 'selected' : ''; ?>>Accepted</option>
                <option value="Rejected" <?php echo $filter_status === 'Rejected' ? 'selected' : ''; ?>>Rejected</option>
            </select>
        </div>
        
        <div class="col-md-3 col-sm-6">
            <label class="form-label form-label-custom">Department</label>
            <select name="department" class="form-control form-control-custom">
                <option value="">-- All Departments --</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?php echo htmlspecialchars($d); ?>" <?php echo $filter_dept === $d ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($d); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-2 col-sm-6">
            <label class="form-label form-label-custom">Start Date</label>
            <input type="date" name="start_date" class="form-control form-control-custom" value="<?php echo htmlspecialchars($filter_start); ?>">
        </div>

        <div class="col-md-2 col-sm-6">
            <label class="form-label form-label-custom">End Date</label>
            <input type="date" name="end_date" class="form-control form-control-custom" value="<?php echo htmlspecialchars($filter_end); ?>">
        </div>

        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-glow w-100 py-2"><i class="fa-solid fa-filter me-1"></i> Filter</button>
            <?php if (!empty($filter_status) || !empty($filter_dept) || !empty($filter_start) || !empty($filter_end)): ?>
                <a href="reports.php" class="btn btn-outline-custom py-2"><i class="fa-solid fa-xmark"></i></a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- History Table -->
<div class="table-custom-container">
    <table class="table table-custom">
        <thead>
            <tr>
                <th>Offer #</th>
                <th>Candidate</th>
                <th>Designation / Dept</th>
                <th>Salary (CTC)</th>
                <th>Wording Status</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($offers) > 0): ?>
                <?php foreach ($offers as $off): ?>
                    <tr>
                        <td>
                            <strong class="text-white"><?php echo htmlspecialchars($off['offer_number']); ?></strong>
                            <div class="text-muted" style="font-size: 0.8rem;"><?php echo date('Y-m-d H:i', strtotime($off['created_at'])); ?></div>
                        </td>
                        <td>
                            <div class="fw-semibold text-white"><?php echo htmlspecialchars($off['candidate_name']); ?></div>
                            <span class="text-secondary" style="font-size: 0.85rem;"><?php echo htmlspecialchars($off['candidate_email']); ?></span>
                        </td>
                        <td>
                            <div class="text-white"><?php echo htmlspecialchars($off['designation']); ?></div>
                            <span class="text-secondary" style="font-size: 0.8rem;"><?php echo htmlspecialchars($off['department'] ?: 'N/A'); ?></span>
                        </td>
                        <td>
                            <div class="text-white fw-bold">$<?php echo number_format($off['salary'], 2); ?></div>
                            <span class="text-muted" style="font-size: 0.8rem;"><?php echo htmlspecialchars($off['employment_type']); ?></span>
                        </td>
                        <td>
                            <?php if ($off['status'] === 'Pending'): ?>
                                <span class="badge-custom badge-pending"><i class="fa-solid fa-clock-rotate-left"></i> Pending</span>
                            <?php elseif ($off['status'] === 'Accepted'): ?>
                                <span class="badge-custom badge-accepted"><i class="fa-solid fa-circle-check"></i> Accepted</span>
                            <?php else: ?>
                                <span class="badge-custom badge-rejected"><i class="fa-solid fa-circle-xmark"></i> Rejected</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <div class="dropdown d-inline-block">
                                <button class="btn btn-sm btn-outline-custom hover-lift py-2 px-3 dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="true">
                                    <i class="fa-solid fa-ellipsis-vertical me-1"></i> Options
                                </button>
                                <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end border-secondary">
                                    <li>
                                        <a class="dropdown-item" href="preview-offer.php?id=<?php echo $off['id']; ?>">
                                            <i class="fa-solid fa-pen-to-square me-2"></i> Review & Edit
                                        </a>
                                    </li>
                                    <?php if (!empty($off['pdf_path'])): ?>
                                        <li>
                                            <a class="dropdown-item" href="../<?php echo $off['pdf_path']; ?>" target="_blank">
                                                <i class="fa-solid fa-file-pdf text-danger me-2"></i> Download PDF
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                    <li>
                                        <a class="dropdown-item" href="<?php echo get_whatsapp_share_link($off['id']); ?>" target="_blank">
                                            <i class="fa-brands fa-whatsapp text-success me-2"></i> Send WhatsApp
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="preview-offer.php?id=<?php echo $off['id']; ?>&send_email=1">
                                            <i class="fa-regular fa-envelope text-info me-2"></i> Send Email
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider border-secondary"></li>
                                    <li>
                                        <button class="dropdown-item text-danger delete-offer-btn" type="button" data-id="<?php echo $off['id']; ?>" data-num="<?php echo htmlspecialchars($off['offer_number']); ?>">
                                            <i class="fa-solid fa-trash-can me-2"></i> Delete Offer
                                        </button>
                                    </li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" class="text-center py-5 text-secondary">
                        <i class="fa-solid fa-folder-open fa-3x mb-3 text-muted"></i>
                        <p class="mb-0">No offer letters match selected filters.</p>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Modal: Delete Offer -->
<div class="modal fade" id="deleteOfferModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="reports.php" class="modal-content modal-content-custom">
            <input type="hidden" name="action" value="delete_offer">
            <input type="hidden" name="id" id="deleteOfferId">
            
            <div class="modal-header modal-header-custom">
                <h5 class="modal-title text-white"><i class="fa-solid fa-triangle-exclamation text-danger me-2"></i> Confirm Delete</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <div class="modal-body p-4 text-center">
                <p class="text-secondary mb-0">Are you sure you want to delete offer letter record <strong class="text-white" id="deleteOfferNum"></strong>?</p>
                <small class="text-muted d-block mt-2">This deletes the record and its related PDF log file. This action is irreversible.</small>
            </div>
            
            <div class="modal-footer modal-footer-custom">
                <button type="button" class="btn btn-outline-custom hover-lift" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger hover-lift py-2 px-3">Delete Offer</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteOfferModal'));

    document.querySelectorAll('.delete-offer-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('deleteOfferId').value = this.dataset.id;
            document.getElementById('deleteOfferNum').innerText = this.dataset.num;
            deleteModal.show();
        });
    });
});
</script>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
