<?php
/**
 * OfferAI HR - AJAX API Endpoint for AI Offer Generation
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Enforce login and approval status
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

// Check approval status
$stmt = $pdo->prepare("SELECT is_approved FROM `users` WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user_status = $stmt->fetch();
if (!$user_status || intval($user_status['is_approved']) !== 1) {
    destroy_user_session();
    echo json_encode(['success' => false, 'message' => 'Your account is pending administrator approval or has been revoked.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$candidate_id = isset($_POST['candidate_id']) ? intval($_POST['candidate_id']) : 0;
$department = isset($_POST['department']) ? trim($_POST['department']) : '';
$designation = isset($_POST['designation']) ? trim($_POST['designation']) : '';
$employment_type = isset($_POST['employment_type']) ? trim($_POST['employment_type']) : 'Full Time';
$joining_date = isset($_POST['joining_date']) ? trim($_POST['joining_date']) : '';
$work_location = isset($_POST['work_location']) ? trim($_POST['work_location']) : '';
$reporting_manager = isset($_POST['reporting_manager']) ? trim($_POST['reporting_manager']) : '';
$salary = isset($_POST['salary']) ? floatval($_POST['salary']) : 0.00;
$basic_pay = isset($_POST['basic_pay']) ? floatval($_POST['basic_pay']) : 0.00;
$hra = isset($_POST['hra']) ? floatval($_POST['hra']) : 0.00;
$allowances = isset($_POST['allowances']) ? floatval($_POST['allowances']) : 0.00;
$bonus = isset($_POST['bonus']) ? floatval($_POST['bonus']) : 0.00;
$ai_tone = isset($_POST['ai_tone']) ? trim($_POST['ai_tone']) : 'Formal';
$template_id = isset($_POST['template_id']) ? intval($_POST['template_id']) : 0;

if ($candidate_id <= 0 || empty($designation) || empty($joining_date) || $salary <= 0) {
    echo json_encode(['success' => false, 'message' => 'Please fill in all required fields (Candidate, Designation, Joining Date, CTC).']);
    exit;
}

// Fetch Candidate Details
$stmt = $pdo->prepare("SELECT * FROM `candidates` WHERE id = ?");
$stmt->execute([$candidate_id]);
$candidate = $stmt->fetch();

if (!$candidate) {
    echo json_encode(['success' => false, 'message' => 'Candidate record not found.']);
    exit;
}

$settings = get_company_settings();

// Structure Prompt
$company_name = $settings['company_name'];
$candidate_name = $candidate['name'];

// Auto calculation fallback for empty parts
if ($basic_pay <= 0 || $hra <= 0) {
    $calc = calculate_salary_breakdown($salary);
    $basic_pay = $calc['basic'];
    $hra = $calc['hra'];
    $allowances = $calc['allowances'];
    $bonus = $calc['bonus'];
}

$formatted_salary = '$' . number_format($salary, 2);
$formatted_basic = '$' . number_format($basic_pay, 2);
$formatted_hra = '$' . number_format($hra, 2);
$formatted_allowances = '$' . number_format($allowances, 2);
$formatted_bonus = '$' . number_format($bonus, 2);

$monthly_ctc = $salary / 12;
$monthly_basic = $basic_pay / 12;
$monthly_hra = $hra / 12;
$monthly_allowances = $allowances / 12;

$formatted_monthly_ctc = '$' . number_format($monthly_ctc, 2);
$formatted_monthly_basic = '$' . number_format($monthly_basic, 2);
$formatted_monthly_hra = '$' . number_format($monthly_hra, 2);
$formatted_monthly_allowances = '$' . number_format($monthly_allowances, 2);

$offer_letter_content = "";
$ai_used = false;

// If a template is chosen, fetch it
$template_body = "";
if ($template_id > 0) {
    $t_stmt = $pdo->prepare("SELECT template_content FROM `templates` WHERE id = ?");
    $t_stmt->execute([$template_id]);
    $t_row = $t_stmt->fetch();
    if ($t_row) {
        $template_body = $t_row['template_content'];
        
        // Pre-replace template placeholders before sending to AI
        $placeholders = [
            '{CompanyName}' => $company_name,
            '{CandidateName}' => $candidate_name,
            '{Designation}' => $designation,
            '{Department}' => $department,
            '{EmploymentType}' => $employment_type,
            '{Salary}' => $formatted_salary,
            '{JoiningDate}' => date('F d, Y', strtotime($joining_date)),
            '{WorkLocation}' => $work_location,
            '{ReportingManager}' => $reporting_manager,
            '{HRName}' => $settings['hr_name'],
            '{HRRole}' => 'HR Representative'
        ];
        $template_body = str_replace(array_keys($placeholders), array_values($placeholders), $template_body);
    }
}

// Build Prompt
$system_instruction = "You are a professional HR legal advisor and copywriter. You draft precise, clean employment contract letters in HTML.";

if (!empty($template_body)) {
    // Refining an existing template
    $prompt = "Please refine and style the following pre-formatted offer letter draft using HTML. 
Adjust the tone to be: {$ai_tone}.
Make sure it maintains this salary breakdown table:
- Basic Pay: {$formatted_basic} annual ({$formatted_monthly_basic} monthly)
- HRA: {$formatted_hra} annual ({$formatted_monthly_hra} monthly)
- Allowances: {$formatted_allowances} annual ({$formatted_monthly_allowances} monthly)
- Performance Bonus: {$formatted_bonus} annual
- Total CTC: {$formatted_salary} annual ({$formatted_monthly_ctc} monthly)

Add standard professional clauses for termination (1 month notice), probation (3 months), confidentiality, and governance if not already present.
Output ONLY the clean raw HTML content (use inline styles if needed for standard tables). Avoid markdown wrapping or ```html markers.";
    $prompt .= "\n\nDraft Content:\n" . $template_body;
} else {
    // Generate from scratch
    $prompt = "Draft a comprehensive employment offer letter in HTML for:
- Company Name: {$company_name}
- Candidate Name: {$candidate_name}
- Designation: {$designation}
- Department: {$department}
- Employment Type: {$employment_type} (Full Time / Internship / Contract)
- Joining Date: " . date('F d, Y', strtotime($joining_date)) . "
- Work Location: {$work_location}
- Reporting Manager: {$reporting_manager}
- Selected Tone: {$ai_tone}

Financial Breakdown to Include in a Table:
- Basic Pay: {$formatted_basic} annual ({$formatted_monthly_basic} monthly)
- HRA: {$formatted_hra} annual ({$formatted_monthly_hra} monthly)
- Allowances: {$formatted_allowances} annual ({$formatted_monthly_allowances} monthly)
- Performance Bonus: {$formatted_bonus} annual
- Total CTC: {$formatted_salary} annual ({$formatted_monthly_ctc} monthly)

Include clauses:
1. Roles and Responsibilities
2. Probation & Confirmation Period (3 months)
3. Notice Period (30 days by either party)
4. Confidentiality & Non-Disclosure
5. Medical insurance and leaves eligibility (24 days annual leaves)
6. Digital Signature & Acceptance statement

Return only raw HTML. Do not include markdown tags like ```html or ```.";
}

// Check if OpenAI Key is configured and call API
$ai_response = call_openai_api($prompt, $system_instruction);

if ($ai_response && !$ai_response['error']) {
    $offer_letter_content = $ai_response['content'];
    $ai_used = true;
} else {
    // Fallback: Generate simulation
    $offer_letter_content = get_mocked_ai_offer_letter(
        $company_name, 
        $candidate_name, 
        $designation, 
        $department, 
        $employment_type, 
        $salary, 
        $joining_date, 
        $work_location, 
        $reporting_manager, 
        $ai_tone
    );
}

// Generate offer variables
$offer_number = generate_offer_number();
$security_token = generate_security_token();

try {
    // Insert Offer Letter
    $stmt = $pdo->prepare("INSERT INTO `offer_letters` (
        candidate_id, offer_number, designation, department, employment_type, 
        salary, bonus, allowances, joining_date, work_location, 
        reporting_manager, offer_content, status, security_token
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', ?)");
    
    $stmt->execute([
        $candidate_id, $offer_number, $designation, $department, $employment_type,
        $salary, $bonus, $allowances, $joining_date, $work_location,
        $reporting_manager, $offer_letter_content, $security_token
    ]);
    
    $offer_id = $pdo->lastInsertId();
    
    // Generate initial PDF file immediately
    $pdf_path = generate_offer_pdf($offer_id);
    
    echo json_encode([
        'success' => true, 
        'offer_id' => $offer_id, 
        'offer_number' => $offer_number,
        'ai_used' => $ai_used,
        'pdf_path' => $pdf_path
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database Insertion Error: ' . $e->getMessage()]);
}
?>
