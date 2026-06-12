<?php
/**
 * OfferAI HR - Candidate Management
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Enforce login
require_login();

// Form actions: Add / Edit / Delete
if (isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'add') {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $address = trim($_POST['address']);
        $designation = trim($_POST['designation']);
        $department = trim($_POST['department']);
        
        if (empty($name) || empty($email)) {
            $_SESSION['flash_error'] = "Name and Email are required.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO `candidates` (name, email, phone, address, designation, department) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $email, $phone, $address, $designation, $department]);
                $_SESSION['flash_success'] = "Candidate '{$name}' added successfully.";
            } catch (PDOException $e) {
                $_SESSION['flash_error'] = "Error adding candidate: " . $e->getMessage();
            }
        }
    } elseif ($action === 'edit') {
        $id = intval($_POST['id']);
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $address = trim($_POST['address']);
        $designation = trim($_POST['designation']);
        $department = trim($_POST['department']);
        
        if (empty($name) || empty($email)) {
            $_SESSION['flash_error'] = "Name and Email are required.";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE `candidates` SET name = ?, email = ?, phone = ?, address = ?, designation = ?, department = ? WHERE id = ?");
                $stmt->execute([$name, $email, $phone, $address, $designation, $department, $id]);
                $_SESSION['flash_success'] = "Candidate info updated successfully.";
            } catch (PDOException $e) {
                $_SESSION['flash_error'] = "Error updating candidate: " . $e->getMessage();
            }
        }
    } elseif ($action === 'delete') {
        $id = intval($_POST['id']);
        try {
            // Because of ON DELETE CASCADE, offer letters linked to candidate are deleted
            $stmt = $pdo->prepare("DELETE FROM `candidates` WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['flash_success'] = "Candidate deleted successfully.";
        } catch (PDOException $e) {
            $_SESSION['flash_error'] = "Error deleting candidate: " . $e->getMessage();
        }
    }
    
    header("Location: candidates.php");
    exit;
}

$page_title = "Candidate Management";
require_once __DIR__ . '/../includes/admin_header.php';

// Fetch Candidates with search query filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$query = "SELECT * FROM `candidates`";
$params = [];

if (!empty($search)) {
    $query .= " WHERE name LIKE ? OR email LIKE ? OR designation LIKE ? OR department LIKE ?";
    $like_search = "%" . $search . "%";
    $params = [$like_search, $like_search, $like_search, $like_search];
}

$query .= " ORDER BY id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$candidates = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h2 class="text-white mb-1"><i class="fa-solid fa-users text-primary me-2"></i> Candidates</h2>
        <p class="text-secondary mb-0">Manage candidates and initiate AI offer letters</p>
    </div>
    <button type="button" class="btn btn-glow hover-lift" data-bs-toggle="modal" data-bs-target="#addCandidateModal">
        <i class="fa-solid fa-plus me-1"></i> Add Candidate
    </button>
</div>

<!-- Search Bar -->
<div class="row mb-4">
    <div class="col-md-6 col-lg-4">
        <form method="get" action="candidates.php">
            <div class="input-group">
                <input type="text" name="search" class="form-control form-control-custom" placeholder="Search by name, email, role..." value="<?php echo htmlspecialchars($search); ?>">
                <button class="btn btn-outline-custom" type="submit">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
                <?php if (!empty($search)): ?>
                    <a href="candidates.php" class="btn btn-outline-custom"><i class="fa-solid fa-xmark"></i></a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Candidates Table -->
<div class="table-custom-container">
    <table class="table table-custom">
        <thead>
            <tr>
                <th>Name</th>
                <th>Email / Phone</th>
                <th>Role Details</th>
                <th>Joined Date</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($candidates) > 0): ?>
                <?php foreach ($candidates as $cand): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold text-white"><?php echo htmlspecialchars($cand['name']); ?></div>
                            <span class="text-muted" style="font-size: 0.85rem;"><i class="fa-solid fa-location-dot me-1"></i> <?php echo htmlspecialchars($cand['address'] ?: 'Not Provided'); ?></span>
                        </td>
                        <td>
                            <div class="text-secondary"><i class="fa-regular fa-envelope me-1"></i> <?php echo htmlspecialchars($cand['email']); ?></div>
                            <div class="text-muted" style="font-size: 0.85rem;"><i class="fa-solid fa-phone me-1"></i> <?php echo htmlspecialchars($cand['phone'] ?: 'N/A'); ?></div>
                        </td>
                        <td>
                            <div class="text-white"><?php echo htmlspecialchars($cand['designation'] ?: 'N/A'); ?></div>
                            <span class="badge bg-secondary-subtle text-secondary py-1 px-2 mt-1" style="font-size: 0.75rem;"><?php echo htmlspecialchars($cand['department'] ?: 'N/A'); ?></span>
                        </td>
                        <td>
                            <span class="text-secondary"><?php echo date('Y-m-d', strtotime($cand['created_at'])); ?></span>
                        </td>
                        <td class="text-end">
                            <div class="dropdown d-inline-block">
                                <button class="btn btn-sm btn-outline-custom hover-lift py-2 px-3 dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-haspopup="true">
                                    <i class="fa-solid fa-ellipsis-vertical me-1"></i> Options
                                </button>
                                <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end border-secondary">
                                    <li>
                                        <a class="dropdown-item" href="generate-offer.php?candidate_id=<?php echo $cand['id']; ?>">
                                            <i class="fa-solid fa-wand-magic-sparkles text-primary me-2"></i> Generate Offer
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider border-secondary"></li>
                                    <li>
                                        <button class="dropdown-item edit-btn" type="button" 
                                            data-id="<?php echo $cand['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($cand['name']); ?>"
                                            data-email="<?php echo htmlspecialchars($cand['email']); ?>"
                                            data-phone="<?php echo htmlspecialchars($cand['phone']); ?>"
                                            data-address="<?php echo htmlspecialchars($cand['address']); ?>"
                                            data-designation="<?php echo htmlspecialchars($cand['designation']); ?>"
                                            data-department="<?php echo htmlspecialchars($cand['department']); ?>">
                                            <i class="fa-solid fa-pen-to-square me-2"></i> Edit Candidate
                                        </button>
                                    </li>
                                    <li>
                                        <button class="dropdown-item text-danger delete-btn" type="button" data-id="<?php echo $cand['id']; ?>" data-name="<?php echo htmlspecialchars($cand['name']); ?>">
                                            <i class="fa-solid fa-trash-can me-2"></i> Delete Candidate
                                        </button>
                                    </li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" class="text-center py-5 text-secondary">
                        <i class="fa-solid fa-users-slash fa-3x mb-3 text-muted"></i>
                        <p class="mb-0">No candidates found in database.</p>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Modal: Add Candidate -->
<div class="modal fade" id="addCandidateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="candidates.php" class="modal-content modal-content-custom">
            <input type="hidden" name="action" value="add">
            
            <div class="modal-header modal-header-custom">
                <h5 class="modal-title text-white"><i class="fa-solid fa-user-plus text-primary me-2"></i> Add Candidate</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label form-label-custom">Full Name</label>
                    <input type="text" name="name" class="form-control form-control-custom" placeholder="John Doe" required>
                </div>
                <div class="mb-3">
                    <label class="form-label form-label-custom">Email Address</label>
                    <input type="email" name="email" class="form-control form-control-custom" placeholder="john.doe@email.com" required>
                </div>
                <div class="mb-3">
                    <label class="form-label form-label-custom">Phone Number</label>
                    <input type="text" name="phone" class="form-control form-control-custom" placeholder="+1 (555) 012-3456">
                </div>
                <div class="mb-3">
                    <label class="form-label form-label-custom">Position Applied For</label>
                    <input type="text" name="designation" class="form-control form-control-custom" placeholder="Software Engineer">
                </div>
                <div class="mb-3">
                    <label class="form-label form-label-custom">Department</label>
                    <input type="text" name="department" class="form-control form-control-custom" placeholder="Engineering">
                </div>
                <div class="mb-3">
                    <label class="form-label form-label-custom">Address</label>
                    <textarea name="address" class="form-control form-control-custom" rows="2" placeholder="Street, City, Country"></textarea>
                </div>
            </div>
            
            <div class="modal-footer modal-footer-custom">
                <button type="button" class="btn btn-outline-custom hover-lift" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-glow hover-lift">Add Candidate</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Candidate -->
<div class="modal fade" id="editCandidateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="candidates.php" class="modal-content modal-content-custom" id="editForm">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editId">
            
            <div class="modal-header modal-header-custom">
                <h5 class="modal-title text-white"><i class="fa-solid fa-user-pen text-primary me-2"></i> Edit Candidate Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label form-label-custom">Full Name</label>
                    <input type="text" name="name" id="editName" class="form-control form-control-custom" required>
                </div>
                <div class="mb-3">
                    <label class="form-label form-label-custom">Email Address</label>
                    <input type="email" name="email" id="editEmail" class="form-control form-control-custom" required>
                </div>
                <div class="mb-3">
                    <label class="form-label form-label-custom">Phone Number</label>
                    <input type="text" name="phone" id="editPhone" class="form-control form-control-custom">
                </div>
                <div class="mb-3">
                    <label class="form-label form-label-custom">Position Applied For</label>
                    <input type="text" name="designation" id="editDesignation" class="form-control form-control-custom">
                </div>
                <div class="mb-3">
                    <label class="form-label form-label-custom">Department</label>
                    <input type="text" name="department" id="editDepartment" class="form-control form-control-custom">
                </div>
                <div class="mb-3">
                    <label class="form-label form-label-custom">Address</label>
                    <textarea name="address" id="editAddress" class="form-control form-control-custom" rows="2"></textarea>
                </div>
            </div>
            
            <div class="modal-footer modal-footer-custom">
                <button type="button" class="btn btn-outline-custom hover-lift" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-glow hover-lift">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Delete Candidate -->
<div class="modal fade" id="deleteCandidateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="candidates.php" class="modal-content modal-content-custom">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" id="deleteId">
            
            <div class="modal-header modal-header-custom">
                <h5 class="modal-title text-white"><i class="fa-solid fa-triangle-exclamation text-danger me-2"></i> Confirm Delete</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            
            <div class="modal-body p-4 text-center">
                <p class="mb-3 text-secondary">Are you sure you want to permanently delete candidate <strong class="text-white" id="deleteName"></strong>?</p>
                <p class="text-muted" style="font-size: 0.85rem;"><i class="fa-solid fa-circle-exclamation me-1 text-warning"></i> This will delete all generated offer letters and related PDF logs for this candidate.</p>
            </div>
            
            <div class="modal-footer modal-footer-custom">
                <button type="button" class="btn btn-outline-custom hover-lift" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger hover-lift py-2 px-3">Delete Candidate</button>
            </div>
        </form>
    </div>
</div>

<!-- JS Page Handling -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const editModal = new bootstrap.Modal(document.getElementById('editCandidateModal'));
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteCandidateModal'));

    // Handle Edit Button Click
    document.querySelectorAll('.edit-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('editId').value = this.dataset.id;
            document.getElementById('editName').value = this.dataset.name;
            document.getElementById('editEmail').value = this.dataset.email;
            document.getElementById('editPhone').value = this.dataset.phone;
            document.getElementById('editAddress').value = this.dataset.address;
            document.getElementById('editDesignation').value = this.dataset.designation;
            document.getElementById('editDepartment').value = this.dataset.department;
            editModal.show();
        });
    });

    // Handle Delete Button Click
    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('deleteId').value = this.dataset.id;
            document.getElementById('deleteName').innerText = this.dataset.name;
            deleteModal.show();
        });
    });
});
</script>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
