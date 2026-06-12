<?php
/**
 * OfferAI HR - Main Dashboard
 */

$page_title = "HR Dashboard";
require_once __DIR__ . '/../includes/admin_header.php';

// Fetch Aggregate Statistics
try {
    // 1. Total Candidates
    $stmt = $pdo->query("SELECT COUNT(*) FROM `candidates`");
    $total_candidates = $stmt->fetchColumn();

    // 2. Total Offers Generated
    $stmt = $pdo->query("SELECT COUNT(*) FROM `offer_letters`");
    $total_offers = $stmt->fetchColumn();

    // 3. Pending Offers
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM `offer_letters` WHERE status = ?");
    $stmt->execute(['Pending']);
    $pending_offers = $stmt->fetchColumn();

    // 4. Accepted Offers
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM `offer_letters` WHERE status = ?");
    $stmt->execute(['Accepted']);
    $accepted_offers = $stmt->fetchColumn();

    // 5. Rejected Offers
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM `offer_letters` WHERE status = ?");
    $stmt->execute(['Rejected']);
    $rejected_offers = $stmt->fetchColumn();
    
    // Calculate Ratios for Progress Bars
    $accepted_rate = $total_offers > 0 ? round(($accepted_offers / $total_offers) * 100) : 0;
    $rejected_rate = $total_offers > 0 ? round(($rejected_offers / $total_offers) * 100) : 0;
    $pending_rate = $total_offers > 0 ? round(($pending_offers / $total_offers) * 100) : 0;
} catch (PDOException $e) {
    die("Database stats fetch error: " . $e->getMessage());
}

// Fetch 5 Latest Offers
$stmt = $pdo->query("SELECT ol.*, c.name as candidate_name 
                      FROM `offer_letters` ol 
                      JOIN `candidates` c ON ol.candidate_id = c.id 
                      ORDER BY ol.id DESC LIMIT 5");
$latest_offers = $stmt->fetchAll();

// Fetch 5 Recent Candidates
$stmt = $pdo->query("SELECT * FROM `candidates` ORDER BY id DESC LIMIT 5");
$recent_candidates = $stmt->fetchAll();
?>

<div class="mb-5">
    <h2 class="text-white mb-1"><i class="fa-solid fa-chart-line text-primary me-2"></i> HR Command Center</h2>
    <p class="text-secondary mb-0">Overview of candidate conversions and AI offer letters</p>
</div>

<!-- Statistics Grid: 5 columns on large screens -->
<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-5 g-4 mb-5">
    <!-- Total Candidates -->
    <div class="col">
        <div class="card-custom h-100 p-3 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-center">
                <span class="card-title-custom">Total Candidates</span>
                <i class="fa-solid fa-users text-primary fa-lg"></i>
            </div>
            <div class="stat-value"><?php echo $total_candidates; ?></div>
            <div>
                <small class="text-muted">Registered in database</small>
            </div>
        </div>
    </div>
    
    <!-- Offers Generated -->
    <div class="col">
        <div class="card-custom h-100 p-3 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-center">
                <span class="card-title-custom">Offers Drafted</span>
                <i class="fa-solid fa-wand-magic-sparkles text-info fa-lg"></i>
            </div>
            <div class="stat-value"><?php echo $total_offers; ?></div>
            <div>
                <small class="text-muted">AI generated letter logs</small>
            </div>
        </div>
    </div>
    
    <!-- Pending Offers -->
    <div class="col">
        <div class="card-custom h-100 p-3 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-center">
                <span class="card-title-custom">Pending</span>
                <i class="fa-solid fa-clock-rotate-left text-warning fa-lg"></i>
            </div>
            <div class="stat-value text-warning"><?php echo $pending_offers; ?></div>
            <div>
                <div class="progress bg-dark" style="height: 4px;">
                    <div class="progress-bar bg-warning" role="progressbar" style="width: <?php echo $pending_rate; ?>%"></div>
                </div>
                <small class="text-muted mt-1 d-block"><?php echo $pending_rate; ?>% of total offers</small>
            </div>
        </div>
    </div>
    
    <!-- Accepted Offers -->
    <div class="col">
        <div class="card-custom h-100 p-3 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-center">
                <span class="card-title-custom">Accepted</span>
                <i class="fa-solid fa-circle-check text-success fa-lg"></i>
            </div>
            <div class="stat-value text-success"><?php echo $accepted_offers; ?></div>
            <div>
                <div class="progress bg-dark" style="height: 4px;">
                    <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $accepted_rate; ?>%"></div>
                </div>
                <small class="text-muted mt-1 d-block"><?php echo $accepted_rate; ?>% conversion rate</small>
            </div>
        </div>
    </div>
    
    <!-- Rejected Offers -->
    <div class="col">
        <div class="card-custom h-100 p-3 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-center">
                <span class="card-title-custom">Rejected</span>
                <i class="fa-solid fa-circle-xmark text-danger fa-lg"></i>
            </div>
            <div class="stat-value text-danger"><?php echo $rejected_offers; ?></div>
            <div>
                <div class="progress bg-dark" style="height: 4px;">
                    <div class="progress-bar bg-danger" role="progressbar" style="width: <?php echo $rejected_rate; ?>%"></div>
                </div>
                <small class="text-muted mt-1 d-block"><?php echo $rejected_rate; ?>% bounce rate</small>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Activities (Left Column) -->
    <div class="col-xl-8 mb-4">
        <!-- Latest Offer Letters -->
        <div class="card-custom p-4 mb-4">
            <h5 class="text-white mb-3"><i class="fa-solid fa-file-invoice text-primary me-2"></i> Recent Offer Letters</h5>
            <div class="table-responsive">
                <table class="table table-custom mb-0">
                    <thead>
                        <tr>
                            <th>Ref #</th>
                            <th>Candidate</th>
                            <th>Designation</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($latest_offers) > 0): ?>
                            <?php foreach ($latest_offers as $off): ?>
                                <tr>
                                    <td><strong class="text-white"><?php echo htmlspecialchars($off['offer_number']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($off['candidate_name']); ?></td>
                                    <td><?php echo htmlspecialchars($off['designation']); ?></td>
                                    <td>
                                        <?php if ($off['status'] === 'Pending'): ?>
                                            <span class="badge-custom badge-pending" style="font-size:0.7rem; padding: 4px 8px;"><i class="fa-solid fa-clock-rotate-left"></i> Pending</span>
                                        <?php elseif ($off['status'] === 'Accepted'): ?>
                                            <span class="badge-custom badge-accepted" style="font-size:0.7rem; padding: 4px 8px;"><i class="fa-solid fa-circle-check"></i> Accepted</span>
                                        <?php else: ?>
                                            <span class="badge-custom badge-rejected" style="font-size:0.7rem; padding: 4px 8px;"><i class="fa-solid fa-circle-xmark"></i> Rejected</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <a href="preview-offer.php?id=<?php echo $off['id']; ?>" class="btn btn-sm btn-outline-custom hover-lift">
                                            Review
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No offer letters generated yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Candidates -->
        <div class="card-custom p-4">
            <h5 class="text-white mb-3"><i class="fa-solid fa-users text-primary me-2"></i> Recent Candidates</h5>
            <div class="table-responsive">
                <table class="table table-custom mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Position Applied</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($recent_candidates) > 0): ?>
                            <?php foreach ($recent_candidates as $rc): ?>
                                <tr>
                                    <td><div class="fw-semibold text-white"><?php echo htmlspecialchars($rc['name']); ?></div></td>
                                    <td><span class="text-secondary"><?php echo htmlspecialchars($rc['email']); ?></span></td>
                                    <td><?php echo htmlspecialchars($rc['designation'] ?: 'N/A'); ?></td>
                                    <td class="text-end">
                                        <a href="generate-offer.php?candidate_id=<?php echo $rc['id']; ?>" class="btn btn-sm btn-outline-custom hover-lift text-primary-light">
                                            <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Offer
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">No candidates registered yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Quick Actions Panel (Right Column) -->
    <div class="col-xl-4">
        <div class="card-custom p-4">
            <h5 class="text-white mb-4"><i class="fa-solid fa-bolt text-primary me-2"></i> Quick Actions</h5>
            
            <div class="d-grid gap-3">
                <a href="generate-offer.php" class="btn btn-glow hover-lift text-start py-3 px-4 d-flex align-items-center">
                    <i class="fa-solid fa-wand-magic-sparkles me-3 fa-lg"></i>
                    <div>
                        <div class="fw-bold">Create Offer Letter</div>
                        <small class="text-white-50" style="font-size:0.75rem;">Generate contract with AI writing assistant</small>
                    </div>
                </a>

                <a href="candidates.php" class="btn btn-outline-custom hover-lift text-start py-3 px-4 d-flex align-items-center">
                    <i class="fa-solid fa-user-plus text-primary-light me-3 fa-lg"></i>
                    <div>
                        <div class="fw-bold">Manage Candidates</div>
                        <small class="text-muted" style="font-size:0.75rem;">Add profile records or view profiles</small>
                    </div>
                </a>

                <a href="templates.php" class="btn btn-outline-custom hover-lift text-start py-3 px-4 d-flex align-items-center">
                    <i class="fa-solid fa-cubes text-info me-3 fa-lg"></i>
                    <div>
                        <div class="fw-bold">Edit Offer Templates</div>
                        <small class="text-muted" style="font-size:0.75rem;">Define boilerplate clauses and outlines</small>
                    </div>
                </a>

                <a href="reports.php" class="btn btn-outline-custom hover-lift text-start py-3 px-4 d-flex align-items-center">
                    <i class="fa-solid fa-file-invoice text-warning me-3 fa-lg"></i>
                    <div>
                        <div class="fw-bold">Review History logs</div>
                        <small class="text-muted" style="font-size:0.75rem;">Audit filter sets and database statistics</small>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
