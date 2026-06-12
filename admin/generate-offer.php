<?php
/**
 * OfferAI HR - AI Offer Letter Generator Form
 */

$page_title = "AI Offer Letter Generator";
require_once __DIR__ . '/../includes/admin_header.php';

// Fetch candidates list for dropdown
$stmt = $pdo->query("SELECT id, name, designation, department FROM `candidates` ORDER BY name ASC");
$candidates = $stmt->fetchAll();

// Check if candidate_id is pre-selected via query string
$pre_selected_id = isset($_GET['candidate_id']) ? intval($_GET['candidate_id']) : 0;
$pre_cand = null;

if ($pre_selected_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM `candidates` WHERE id = ?");
    $stmt->execute([$pre_selected_id]);
    $pre_cand = $stmt->fetch();
}
?>

<div class="row justify-content-center">
    <div class="col-xl-10">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="text-white mb-1"><i class="fa-solid fa-wand-magic-sparkles text-primary me-2"></i> Create Offer Letter</h2>
                <p class="text-secondary mb-0">Harness AI to compose premium and compliant contracts</p>
            </div>
            <a href="candidates.php" class="btn btn-outline-custom hover-lift">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Candidates
            </a>
        </div>

        <form id="generateOfferForm" class="card-custom p-4 p-md-5 mb-5">
            <!-- Hidden inputs -->
            <input type="hidden" name="action" value="generate">

            <!-- Candidate Profile Info -->
            <h4 class="text-primary-light border-bottom border-secondary pb-2 mb-4">
                <i class="fa-regular fa-id-card me-2"></i> Candidate Profile
            </h4>
            
            <div class="row mb-4">
                <div class="col-md-6 mb-3">
                    <label class="form-label form-label-custom">Select Candidate</label>
                    <select id="candidate_id" name="candidate_id" class="form-control form-control-custom" required>
                        <option value="">-- Choose a Candidate --</option>
                        <?php foreach ($candidates as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo $pre_selected_id == $c['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['name']); ?> (<?php echo htmlspecialchars($c['designation'] ?: 'No Role'); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label form-label-custom">Department</label>
                    <input type="text" id="department" name="department" class="form-control form-control-custom" placeholder="e.g. Engineering" value="<?php echo $pre_cand ? htmlspecialchars($pre_cand['department']) : ''; ?>" required>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label form-label-custom">Position / Designation</label>
                    <input type="text" id="designation" name="designation" class="form-control form-control-custom" placeholder="e.g. Senior Software Engineer" value="<?php echo $pre_cand ? htmlspecialchars($pre_cand['designation']) : ''; ?>" required>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label form-label-custom">Employment Type</label>
                    <select name="employment_type" class="form-control form-control-custom" required>
                        <option value="Full Time">Full Time</option>
                        <option value="Internship">Internship</option>
                        <option value="Contract">Contract</option>
                    </select>
                </div>
            </div>

            <!-- Position Parameters -->
            <h4 class="text-primary-light border-bottom border-secondary pb-2 mb-4">
                <i class="fa-solid fa-briefcase me-2"></i> Employment Details
            </h4>
            
            <div class="row mb-4">
                <div class="col-md-4 mb-3">
                    <label class="form-label form-label-custom">Joining Date</label>
                    <input type="date" name="joining_date" class="form-control form-control-custom" value="<?php echo date('Y-m-d', strtotime('+14 days')); ?>" required>
                </div>
                
                <div class="col-md-4 mb-3">
                    <label class="form-label form-label-custom">Work Location</label>
                    <input type="text" name="work_location" class="form-control form-control-custom" placeholder="e.g. San Francisco Office or Remote" value="Remote" required>
                </div>
                
                <div class="col-md-4 mb-3">
                    <label class="form-label form-label-custom">Reporting Manager</label>
                    <input type="text" name="reporting_manager" class="form-control form-control-custom" placeholder="e.g. John Smith (VP Engineering)" required>
                </div>
            </div>

            <!-- Financial Details -->
            <h4 class="text-primary-light border-bottom border-secondary pb-2 mb-4 d-flex justify-content-between align-items-center">
                <span><i class="fa-solid fa-coins me-2"></i> Compensation Details</span>
                <button type="button" id="autoBreakdownBtn" class="btn btn-sm btn-outline-custom hover-lift py-1 px-3">
                    <i class="fa-solid fa-calculator me-1"></i> Auto-Breakdown CTC
                </button>
            </h4>
            
            <div class="row mb-4">
                <div class="col-md-6 mb-3">
                    <label class="form-label form-label-custom">Annual Cost to Company (CTC)</label>
                    <div class="input-group">
                        <span class="input-group-text border-secondary bg-dark text-secondary">$</span>
                        <input type="number" id="annual_ctc" name="salary" class="form-control form-control-custom" placeholder="e.g. 120000" required>
                    </div>
                    <small class="text-muted">Enter target gross annual salary amount.</small>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label form-label-custom">Basic Annual Pay (Approx. 50%)</label>
                    <div class="input-group">
                        <span class="input-group-text border-secondary bg-dark text-secondary">$</span>
                        <input type="number" id="basic_pay" name="basic_pay" class="form-control form-control-custom" placeholder="0">
                    </div>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label form-label-custom">HRA (Approx. 20%)</label>
                    <div class="input-group">
                        <span class="input-group-text border-secondary bg-dark text-secondary">$</span>
                        <input type="number" id="hra" name="hra" class="form-control form-control-custom" placeholder="0">
                    </div>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label form-label-custom">Flexible Allowances (Approx. 20%)</label>
                    <div class="input-group">
                        <span class="input-group-text border-secondary bg-dark text-secondary">$</span>
                        <input type="number" id="allowances" name="allowances" class="form-control form-control-custom" placeholder="0">
                    </div>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label form-label-custom">Performance Bonus (Approx. 10%)</label>
                    <div class="input-group">
                        <span class="input-group-text border-secondary bg-dark text-secondary">$</span>
                        <input type="number" id="bonus" name="bonus" class="form-control form-control-custom" placeholder="0">
                    </div>
                </div>
            </div>

            <!-- AI Settings -->
            <h4 class="text-primary-light border-bottom border-secondary pb-2 mb-4">
                <i class="fa-solid fa-sliders me-2"></i> AI Wording Wording & Tone
            </h4>
            
            <div class="row mb-5">
                <div class="col-md-6 mb-3">
                    <label class="form-label form-label-custom">AI Content Wording Tone</label>
                    <select name="ai_tone" class="form-control form-control-custom">
                        <option value="Formal">Formal HR Wording (Polite, Detailed, Corporate)</option>
                        <option value="Startup">Startup Wording (Modern, Excited, Culture-oriented)</option>
                        <option value="Corporate">Corporate Wording (Legal, Detailed, Standard Clauses)</option>
                    </select>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label form-label-custom">Drafting Template Override</label>
                    <select name="template_id" class="form-control form-control-custom">
                        <option value="0">AI Standard (Fully AI-Generated Content)</option>
                        <?php
                        // Fetch custom template structures
                        $t_stmt = $pdo->query("SELECT id, template_name FROM `templates` ORDER BY template_name ASC");
                        while ($t = $t_stmt->fetch()) {
                            echo "<option value='{$t['id']}'>" . htmlspecialchars($t['template_name']) . "</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>

            <button type="submit" class="btn btn-glow w-100 py-3 hover-lift shadow pulse-primary">
                <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Generate AI Offer Letter
            </button>
        </form>
    </div>
</div>

<!-- Modal Overlay: AI Generation Loading Spinner -->
<div id="loadingOverlay" style="display:none; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(9, 13, 22, 0.9); z-index: 9999; align-items: center; justify-content: center; flex-direction: column;">
    <div class="spinner-border text-primary mb-4" role="status" style="width: 4rem; height: 4rem;"></div>
    <h3 class="text-white mb-2" id="loadingTitle">Consulting OfferAI Engine</h3>
    <p class="text-secondary" id="loadingSubtitle">Drafting terms & clauses...</p>
</div>

<!-- JS Mechanics -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const candidates = <?php
        // Prepare list of candidates for Javascript dynamic autofill
        $cand_stmt = $pdo->query("SELECT id, designation, department FROM `candidates`");
        $cand_list = [];
        while ($c = $cand_stmt->fetch()) {
            $cand_list[$c['id']] = $c;
        }
        echo json_encode($cand_list);
    ?>;

    const candSelect = document.getElementById('candidate_id');
    const deptInput = document.getElementById('department');
    const desigInput = document.getElementById('designation');
    
    // Auto populate details when candidate changes
    candSelect.addEventListener('change', function() {
        const val = this.value;
        if (val && candidates[val]) {
            deptInput.value = candidates[val].department || '';
            desigInput.value = candidates[val].designation || '';
        }
    });

    // Auto-calculate Salary Breakdown
    const ctcInput = document.getElementById('annual_ctc');
    const basicInput = document.getElementById('basic_pay');
    const hraInput = document.getElementById('hra');
    const allowancesInput = document.getElementById('allowances');
    const bonusInput = document.getElementById('bonus');
    const autoBreakdownBtn = document.getElementById('autoBreakdownBtn');

    function executeBreakdown() {
        const ctc = parseFloat(ctcInput.value) || 0;
        if (ctc > 0) {
            // Apply standard 50 / 20 / 20 / 10 percentages
            basicInput.value = Math.round(ctc * 0.50);
            hraInput.value = Math.round(ctc * 0.20);
            allowancesInput.value = Math.round(ctc * 0.20);
            bonusInput.value = Math.round(ctc * 0.10);
        }
    }

    autoBreakdownBtn.addEventListener('click', executeBreakdown);
    ctcInput.addEventListener('input', executeBreakdown);

    // Form submission via AJAX to show premium loader
    const form = document.getElementById('generateOfferForm');
    const loader = document.getElementById('loadingOverlay');
    const loadTitle = document.getElementById('loadingTitle');
    const loadSub = document.getElementById('loadingSubtitle');

    const loadingStages = [
        { title: "Analyzing Profile", subtitle: "Parsing candidate variables and location details..." },
        { title: "Assembling Financials", subtitle: "Structuring CTC allowances and basic salary rates..." },
        { title: "Querying OpenAI Model", subtitle: "Wording letter in selected drafting tone..." },
        { title: "Running Compliance Checks", subtitle: "Inspecting contract for salary anomalies and missing clauses..." },
        { title: "Completing Draft", subtitle: "Writing record entries and preparing preview editor..." }
    ];

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Show overlay
        loader.style.display = 'flex';
        
        // Loop through status indicators dynamically
        let stage = 0;
        const intervalId = setInterval(() => {
            if (stage < loadingStages.length) {
                loadTitle.innerText = loadingStages[stage].title;
                loadSub.innerText = loadingStages[stage].subtitle;
                stage++;
            }
        }, 1500);

        // Serialize and POST data
        const formData = new FormData(form);
        
        fetch('<?php echo SITE_URL; ?>api/ai-generate.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            clearInterval(intervalId);
            if (data.success) {
                loadTitle.innerText = "Success!";
                loadSub.innerText = "Redirecting to preview...";
                setTimeout(() => {
                    window.location.href = 'preview-offer.php?id=' + data.offer_id;
                }, 500);
            } else {
                loader.style.display = 'none';
                alert('Generation failed: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            clearInterval(intervalId);
            loader.style.display = 'none';
            console.error('Error:', error);
            alert('An unexpected network error occurred.');
        });
    });
});
</script>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
