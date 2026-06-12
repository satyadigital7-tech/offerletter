<?php
/**
 * OfferAI HR Core Functions
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

// Load Composer Autoloader
if (file_exists(BASE_DIR . 'vendor/autoload.php')) {
    require_once BASE_DIR . 'vendor/autoload.php';
}

use Dompdf\Dompdf;
use Dompdf\Options;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailerException;

/**
 * Retrieves the company settings (row 1)
 */
function get_company_settings() {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM `company_settings` WHERE id = 1");
    $stmt->execute();
    $settings = $stmt->fetch();
    if (!$settings) {
        // Fallback default
        return [
            'company_name' => 'OfferAI HR Solutions',
            'logo' => null,
            'address' => '101 Innovation Boulevard, Tech Park, Silicon Valley, CA 94025',
            'website' => 'https://offerai.hr',
            'phone' => '+1 (555) 019-2834',
            'hr_name' => 'Jane Doe',
            'hr_email' => 'hr@offerai.com',
            'hr_signature' => null,
            'openai_key' => null,
            'smtp_host' => null,
            'smtp_port' => 587,
            'smtp_user' => null,
            'smtp_pass' => null,
            'smtp_enc' => 'tls'
        ];
    }
    return $settings;
}

/**
 * Generates a unique offer number (e.g. OFF-202606-1025)
 */
function generate_offer_number() {
    global $pdo;
    $prefix = "OFF-" . date('Ym') . "-";
    
    // Find the latest offer number for this month
    $stmt = $pdo->prepare("SELECT offer_number FROM `offer_letters` WHERE offer_number LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$prefix . "%"]);
    $row = $stmt->fetch();
    
    if ($row) {
        $last_num = intval(substr($row['offer_number'], -4));
        $next_num = $last_num + 1;
    } else {
        $next_num = 1001;
    }
    
    return $prefix . sprintf('%04d', $next_num);
}

/**
 * Generates a unique security token
 */
function generate_security_token($length = 16) {
    return bin2hex(random_bytes($length));
}

/**
 * Generates a mathematical salary breakdown based on Annual CTC
 */
function calculate_salary_breakdown($ctc) {
    $ctc = floatval($ctc);
    $monthly_ctc = $ctc / 12;
    
    // Standard Indian salary structure approximation
    $basic = $ctc * 0.50;           // 50% Basic Pay
    $hra = $basic * 0.40;            // 40% of Basic for HRA
    $bonus = $ctc * 0.10;            // 10% Annual Performance Bonus
    $allowances = $ctc - ($basic + $hra + $bonus); // Rest under general allowances
    
    return [
        'annual_ctc' => $ctc,
        'monthly_ctc' => $monthly_ctc,
        'basic' => $basic,
        'basic_monthly' => $basic / 12,
        'hra' => $hra,
        'hra_monthly' => $hra / 12,
        'allowances' => $allowances,
        'allowances_monthly' => $allowances / 12,
        'bonus' => $bonus,
        'bonus_monthly' => $bonus / 12
    ];
}

/**
 * Queries the OpenAI Chat Completions API.
 * Falls back to local mockup if API Key is not set or request fails.
 */
function call_openai_api($prompt, $system_instruction = "You are a professional HR assistant.") {
    $settings = get_company_settings();
    $api_key = !empty($settings['openai_key']) ? $settings['openai_key'] : getenv('OPENAI_API_KEY');

    if (empty($api_key)) {
        return ['error' => true, 'message' => 'API Key not configured'];
    }

    $url = 'https://api.openai.com/v1/chat/completions';
    
    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $api_key
    ];
    
    $post_fields = [
        'model' => 'gpt-4o-mini',
        'messages' => [
            ['role' => 'system', 'content' => $system_instruction],
            ['role' => 'user', 'content' => $prompt]
        ],
        'temperature' => 0.7
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($post_fields));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // For local XAMPP compatibility

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($curl_error) {
        return ['error' => true, 'message' => 'CURL Error: ' . $curl_error];
    }

    $result = json_decode($response, true);
    if ($http_code !== 200) {
        $error_msg = isset($result['error']['message']) ? $result['error']['message'] : 'HTTP Code ' . $http_code;
        return ['error' => true, 'message' => 'OpenAI API Error: ' . $error_msg];
    }

    if (isset($result['choices'][0]['message']['content'])) {
        return ['error' => false, 'content' => $result['choices'][0]['message']['content']];
    }

    return ['error' => true, 'message' => 'Unexpected API Response structure'];
}

/**
 * Returns a simulated, professionally-formatted offer letter based on parameters
 */
function get_mocked_ai_offer_letter($company_name, $candidate_name, $designation, $department, $employment_type, $ctc, $joining_date, $location, $reporting_manager, $tone = 'Formal') {
    $breakdown = calculate_salary_breakdown($ctc);
    
    $formatted_ctc = '$' . number_format($ctc, 2);
    $formatted_basic = '$' . number_format($breakdown['basic'], 2);
    $formatted_hra = '$' . number_format($breakdown['hra'], 2);
    $formatted_allowances = '$' . number_format($breakdown['allowances'], 2);
    $formatted_bonus = '$' . number_format($breakdown['bonus'], 2);
    
    $formatted_monthly_ctc = '$' . number_format($breakdown['monthly_ctc'], 2);
    $formatted_monthly_basic = '$' . number_format($breakdown['basic_monthly'], 2);
    $formatted_monthly_hra = '$' . number_format($breakdown['hra_monthly'], 2);
    $formatted_monthly_allowances = '$' . number_format($breakdown['allowances_monthly'], 2);
    
    $date = date('F d, Y');
    
    if ($tone === 'Startup') {
        return "<h3>OFFER OF EMPLOYMENT (STARTUP STYLE)</h3>
<p>Date: {$date}</p>
<p>Hey <strong>{$candidate_name}</strong>,</p>
<p>We've been incredibly impressed with your background and the energy you bring! On behalf of <strong>{$company_name}</strong>, we are thrilled to offer you the position of <strong>{$designation}</strong> in our <strong>{$department}</strong> squad.</p>
<p>We are building something special, and we think you will play a pivotal role in this journey. Here is a breakdown of your offer:</p>
<ul>
    <li><strong>Role:</strong> {$designation} ({$employment_type})</li>
    <li><strong>Squad/Dept:</strong> {$department}</li>
    <li><strong>Reporting to:</strong> {$reporting_manager}</li>
    <li><strong>Work Location:</strong> {$location}</li>
    <li><strong>Target Start Date:</strong> " . date('F d, Y', strtotime($joining_date)) . "</li>
</ul>

<h4>Compensation Breakdown (Annualized)</h4>
<table style='width: 100%; border-collapse: collapse; margin: 15px 0;'>
    <tr style='background: #f8fafc; border-bottom: 2px solid #e2e8f0;'>
        <th style='padding: 8px; text-align: left;'>Component</th>
        <th style='padding: 8px; text-align: right;'>Monthly</th>
        <th style='padding: 8px; text-align: right;'>Annual</th>
    </tr>
    <tr style='border-bottom: 1px solid #e2e8f0;'>
        <td style='padding: 8px;'>Basic Pay</td>
        <td style='padding: 8px; text-align: right;'>{$formatted_monthly_basic}</td>
        <td style='padding: 8px; text-align: right;'>{$formatted_basic}</td>
    </tr>
    <tr style='border-bottom: 1px solid #e2e8f0;'>
        <td style='padding: 8px;'>House Rent Allowance (HRA)</td>
        <td style='padding: 8px; text-align: right;'>{$formatted_monthly_hra}</td>
        <td style='padding: 8px; text-align: right;'>{$formatted_hra}</td>
    </tr>
    <tr style='border-bottom: 1px solid #e2e8f0;'>
        <td style='padding: 8px;'>Special Allowances</td>
        <td style='padding: 8px; text-align: right;'>{$formatted_monthly_allowances}</td>
        <td style='padding: 8px; text-align: right;'>{$formatted_allowances}</td>
    </tr>
    <tr style='border-bottom: 1px solid #e2e8f0;'>
        <td style='padding: 8px;'>Performance Bonus</td>
        <td style='padding: 8px; text-align: right;'>-</td>
        <td style='padding: 8px; text-align: right;'>{$formatted_bonus}</td>
    </tr>
    <tr style='font-weight: bold; background: #f1f5f9;'>
        <td style='padding: 8px;'>Total Cost to Company (CTC)</td>
        <td style='padding: 8px; text-align: right;'>{$formatted_monthly_ctc}</td>
        <td style='padding: 8px; text-align: right;'>{$formatted_ctc}</td>
    </tr>
</table>

<h4>Benefits & Perks</h4>
<p>You'll enjoy flexible working hours, health insurance coverage, comprehensive learning budgets, and a vibrant collaborative workspace. More than that, you will work alongside builders and creators passionate about solving real-world challenges.</p>

<h4>Terms & Acceptance</h4>
<p>This offer is contingent upon verifying references and credentials. Please accept this offer by signing below and submitting it through our portal before " . date('F d, Y', strtotime($joining_date)) . ". Welcome to the crew!</p>
<p>Cheers,</p>
<p><strong>Jane Doe</strong><br>HR Lead<br>{$company_name}</p>";
    } elseif ($tone === 'Corporate') {
        return "<h3>CONFIDENTIAL MEMORANDUM OF EMPLOYMENT</h3>
<p>Date: {$date}</p>
<p>To: <strong>{$candidate_name}</strong></p>
<p><strong>{$company_name}</strong> is pleased to extend this formal offer of employment for the position of <strong>{$designation}</strong> in our <strong>{$department}</strong> department, in accordance with the terms set forth herein:</p>

<ol>
    <li><strong>Position & Classification:</strong> You will be designated as {$designation}, classified as a {$employment_type} employee.</li>
    <li><strong>Duties & Responsibility:</strong> Your initial duties will be delegated by your reporting manager, {$reporting_manager}. You are expected to perform all tasks diligently.</li>
    <li><strong>Work Location:</strong> Your principal office will be located at {$location}.</li>
    <li><strong>Commencement Date:</strong> Your employment will begin on " . date('F d, Y', strtotime($joining_date)) . ".</li>
</ol>

<h4>Schedule A: Compensation & Allocation</h4>
<table style='width: 100%; border-collapse: collapse; margin: 15px 0; border: 1px solid #cbd5e1;'>
    <tr style='background: #f1f5f9; border-bottom: 1px solid #cbd5e1;'>
        <th style='padding: 10px; text-align: left; border-right: 1px solid #cbd5e1;'>Component</th>
        <th style='padding: 10px; text-align: right; border-right: 1px solid #cbd5e1;'>Monthly (USD)</th>
        <th style='padding: 10px; text-align: right;'>Annual (USD)</th>
    </tr>
    <tr style='border-bottom: 1px solid #cbd5e1;'>
        <td style='padding: 10px; border-right: 1px solid #cbd5e1;'>Basic Pay</td>
        <td style='padding: 10px; text-align: right; border-right: 1px solid #cbd5e1;'>{$formatted_monthly_basic}</td>
        <td style='padding: 10px; text-align: right;'>{$formatted_basic}</td>
    </tr>
    <tr style='border-bottom: 1px solid #cbd5e1;'>
        <td style='padding: 10px; border-right: 1px solid #cbd5e1;'>House Rent Allowance (HRA)</td>
        <td style='padding: 10px; text-align: right; border-right: 1px solid #cbd5e1;'>{$formatted_monthly_hra}</td>
        <td style='padding: 10px; text-align: right;'>{$formatted_hra}</td>
    </tr>
    <tr style='border-bottom: 1px solid #cbd5e1;'>
        <td style='padding: 10px; border-right: 1px solid #cbd5e1;'>Special Allowance</td>
        <td style='padding: 10px; text-align: right; border-right: 1px solid #cbd5e1;'>{$formatted_monthly_allowances}</td>
        <td style='padding: 10px; text-align: right;'>{$formatted_allowances}</td>
    </tr>
    <tr style='border-bottom: 1px solid #cbd5e1;'>
        <td style='padding: 10px; border-right: 1px solid #cbd5e1;'>Variable Allowance (Bonus)</td>
        <td style='padding: 10px; text-align: right; border-right: 1px solid #cbd5e1;'>-</td>
        <td style='padding: 10px; text-align: right;'>{$formatted_bonus}</td>
    </tr>
    <tr style='font-weight: bold; background: #e2e8f0;'>
        <td style='padding: 10px; border-right: 1px solid #cbd5e1;'>Total Cost to Company (CTC)</td>
        <td style='padding: 10px; text-align: right; border-right: 1px solid #cbd5e1;'>{$formatted_monthly_ctc}</td>
        <td style='padding: 10px; text-align: right;'>{$formatted_ctc}</td>
    </tr>
</table>

<h4>Employee Benefits & Policies</h4>
<p>You shall participate in our Group Health Insurance, Professional Indemnity, and standard Corporate Leave Policies. Your compliance with {$company_name}'s Code of Business Conduct and Ethics is mandatory throughout your employment tenure.</p>

<h4>Acceptance Procedures</h4>
<p>This offer letter constitutes the entire agreement. To execute this agreement, sign the acceptance portal digitally on or before " . date('F d, Y', strtotime($joining_date)) . ".</p>
<p>Sincerely,</p>
<p><strong>Jane Doe</strong><br>VP Human Resources<br>{$company_name}</p>";
    } else {
        // Standard Formal HR Style
        return "<h3>OFFER OF EMPLOYMENT</h3>
<p>Date: {$date}</p>
<p>Dear <strong>{$candidate_name}</strong>,</p>
<p>On behalf of <strong>{$company_name}</strong>, we are pleased to offer you the position of <strong>{$designation}</strong> in our <strong>{$department}</strong> department. We were highly impressed with your qualifications and experience during the evaluation process.</p>
<p>We are confident that you will make a valuable contribution to our team. Below are the key terms and details of your employment:</p>

<ul>
    <li><strong>Job Title:</strong> {$designation}</li>
    <li><strong>Department:</strong> {$department}</li>
    <li><strong>Employment Classification:</strong> {$employment_type}</li>
    <li><strong>Reporting Manager:</strong> {$reporting_manager}</li>
    <li><strong>Primary Work Location:</strong> {$location}</li>
    <li><strong>Anticipated Start Date:</strong> " . date('F d, Y', strtotime($joining_date)) . "</li>
</ul>

<h4>Compensation Structure</h4>
<table style='width: 100%; border-collapse: collapse; margin: 15px 0;'>
    <tr style='background: #f8fafc; border-bottom: 2px solid #cbd5e1;'>
        <th style='padding: 8px; text-align: left;'>Component</th>
        <th style='padding: 8px; text-align: right;'>Monthly Rate</th>
        <th style='padding: 8px; text-align: right;'>Annual Rate</th>
    </tr>
    <tr style='border-bottom: 1px solid #f1f5f9;'>
        <td style='padding: 8px;'>Basic Salary</td>
        <td style='padding: 8px; text-align: right;'>{$formatted_monthly_basic}</td>
        <td style='padding: 8px; text-align: right;'>{$formatted_basic}</td>
    </tr>
    <tr style='border-bottom: 1px solid #f1f5f9;'>
        <td style='padding: 8px;'>House Rent Allowance (HRA)</td>
        <td style='padding: 8px; text-align: right;'>{$formatted_monthly_hra}</td>
        <td style='padding: 8px; text-align: right;'>{$formatted_hra}</td>
    </tr>
    <tr style='border-bottom: 1px solid #f1f5f9;'>
        <td style='padding: 8px;'>Flexible Allowances</td>
        <td style='padding: 8px; text-align: right;'>{$formatted_monthly_allowances}</td>
        <td style='padding: 8px; text-align: right;'>{$formatted_allowances}</td>
    </tr>
    <tr style='border-bottom: 1px solid #f1f5f9;'>
        <td style='padding: 8px;'>Annual Performance Bonus</td>
        <td style='padding: 8px; text-align: right;'>-</td>
        <td style='padding: 8px; text-align: right;'>{$formatted_bonus}</td>
    </tr>
    <tr style='font-weight: bold; background: #f8fafc; border-top: 1px solid #cbd5e1;'>
        <td style='padding: 8px;'>Total CTC (Cost to Company)</td>
        <td style='padding: 8px; text-align: right;'>{$formatted_monthly_ctc}</td>
        <td style='padding: 8px; text-align: right;'>{$formatted_ctc}</td>
    </tr>
</table>

<h4>Benefits and Policies</h4>
<p>You will be entitled to medical cover, corporate wellness benefits, and 24 days of paid leaves per financial year, prorated based on your start date. Your employment is governed by {$company_name}'s employment policies, confidentiality agreements, and HR guidelines.</p>

<h4>Acceptance of Offer</h4>
<p>Please review and confirm your acceptance of this offer by signing digitally through the secure link on or before " . date('F d, Y', strtotime($joining_date)) . ", after which this offer shall expire.</p>
<p>Sincerely,</p>
<p><strong>Jane Doe</strong><br>Human Resources Manager<br>{$company_name}</p>";
    }
}

/**
 * Generate PDF and save it.
 * Returns the relative PDF path if successful.
 */
function generate_offer_pdf($offer_id) {
    global $pdo;
    
    // Fetch offer letter details
    $stmt = $pdo->prepare("SELECT ol.*, c.name as candidate_name, c.email as candidate_email, c.phone as candidate_phone 
                            FROM `offer_letters` ol 
                            JOIN `candidates` c ON ol.candidate_id = c.id 
                            WHERE ol.id = ?");
    $stmt->execute([$offer_id]);
    $offer = $stmt->fetch();
    
    if (!$offer) {
        return false;
    }
    
    $settings = get_company_settings();
    
    // Construct HTML template for PDF
    $logo_html = "";
    if (!empty($settings['logo']) && file_exists(LOGO_UPLOAD_DIR . $settings['logo'])) {
        $logo_path = LOGO_UPLOAD_DIR . $settings['logo'];
        $logo_data = base64_encode(file_get_contents($logo_path));
        $logo_html = "<img src='data:image/" . pathinfo($logo_path, PATHINFO_EXTENSION) . ";base64," . $logo_data . "' style='max-height: 70px;' />";
    }
    
    $sig_html = "";
    if (!empty($settings['hr_signature']) && file_exists(SIGNATURE_UPLOAD_DIR . $settings['hr_signature'])) {
        $sig_path = SIGNATURE_UPLOAD_DIR . $settings['hr_signature'];
        $sig_data = base64_encode(file_get_contents($sig_path));
        $sig_html = "<div style='margin-top: 15px;'><img src='data:image/" . pathinfo($sig_path, PATHINFO_EXTENSION) . ";base64," . $sig_data . "' style='max-height: 50px;' /></div>";
    }
    
    $cand_sig_html = "";
    if (!empty($offer['candidate_signature'])) {
        $cand_sig_html = "<div style='margin-top: 10px;'><img src='" . $offer['candidate_signature'] . "' style='max-height: 50px; border-bottom: 1px solid #ddd;' /><br><small>Signed on: " . date('Y-m-d H:i', strtotime($offer['acceptance_date'])) . "</small></div>";
    }
    
    $html = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='utf-8'>
        <style>
            body { font-family: Helvetica, Arial, sans-serif; font-size: 11pt; color: #333; line-height: 1.5; padding: 20px; }
            .header-table { width: 100%; border-bottom: 2px solid #6366f1; padding-bottom: 20px; margin-bottom: 30px; }
            .header-left { width: 60%; }
            .header-right { width: 40%; text-align: right; font-size: 9pt; color: #666; }
            .company-name { font-size: 16pt; font-weight: bold; color: #1e1b4b; margin-bottom: 5px; }
            .section-title { font-size: 13pt; font-weight: bold; color: #4f46e5; border-bottom: 1px solid #eee; padding-bottom: 5px; margin-top: 25px; margin-bottom: 15px; }
            .content { margin-bottom: 30px; }
            .footer-table { width: 100%; margin-top: 40px; border-top: 1px solid #eee; padding-top: 20px; }
            .footer-column { width: 50%; vertical-align: top; }
            table { width: 100%; border-collapse: collapse; margin-top: 10px; margin-bottom: 10px; }
            th { background: #f8fafc; border-bottom: 2px solid #cbd5e1; padding: 8px; text-align: left; font-size: 10pt; }
            td { padding: 8px; border-bottom: 1px solid #f1f5f9; font-size: 10pt; }
        </style>
    </head>
    <body>
        <table class='header-table'>
            <tr>
                <td class='header-left' style='border:none; padding:0;'>
                    " . ($logo_html ? $logo_html : "<div class='company-name'>" . htmlspecialchars($settings['company_name']) . "</div>") . "
                </td>
                <td class='header-right' style='border:none; padding:0; text-align:right;'>
                    <strong>" . htmlspecialchars($settings['company_name']) . "</strong><br>
                    " . nl2br(htmlspecialchars($settings['address'])) . "<br>
                    Website: " . htmlspecialchars($settings['website']) . "<br>
                    Phone: " . htmlspecialchars($settings['phone']) . "
                </td>
            </tr>
        </table>
        
        <div style='margin-bottom: 15px; font-size: 10pt;'>
            <strong>Offer Reference:</strong> " . htmlspecialchars($offer['offer_number']) . "<br>
            <strong>Date:</strong> " . date('F d, Y', strtotime($offer['created_at'])) . "<br>
            <strong>Status:</strong> " . htmlspecialchars($offer['status']) . "
        </div>

        <div class='content'>
            " . $offer['offer_content'] . "
        </div>

        <table class='footer-table'>
            <tr>
                <td class='footer-column' style='border:none; padding:0;'>
                    <strong>For " . htmlspecialchars($settings['company_name']) . "</strong><br>
                    " . $sig_html . "
                    <div style='margin-top: 10px;'>
                        <strong>" . htmlspecialchars($settings['hr_name']) . "</strong><br>
                        " . htmlspecialchars($settings['hr_email']) . "
                    </div>
                </td>
                <td class='footer-column' style='border:none; padding:0; text-align: right;'>
                    <strong>Candidate Acceptance</strong><br>
                    " . ($cand_sig_html ? $cand_sig_html : "<div style='margin-top:30px; border-bottom:1px dashed #999; width:200px; display:inline-block;'></div><br><small>Awaiting Digital Signature</small>") . "
                    <div style='margin-top: 10px;'>
                        <strong>" . htmlspecialchars($offer['candidate_name']) . "</strong><br>
                        " . htmlspecialchars($offer['candidate_email']) . "
                    </div>
                </td>
            </tr>
        </table>
    </body>
    </html>
    ";

    // Setup Dompdf options
    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', true);
    
    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    
    $filename = "offer_" . $offer['offer_number'] . "_" . time() . ".pdf";
    $relative_path = "uploads/pdfs/" . $filename;
    $filepath = PDF_UPLOAD_DIR . $filename;
    
    if (file_put_contents($filepath, $dompdf->output())) {
        // Update database with PDF path
        $stmt = $pdo->prepare("UPDATE `offer_letters` SET pdf_path = ? WHERE id = ?");
        $stmt->execute([$relative_path, $offer_id]);
        return $relative_path;
    }
    
    return false;
}

/**
 * Dispatch Offer Email via PHPMailer.
 * Falls back to saving a mock copy to uploads/emails if SMTP fails or is not configured.
 */
function send_offer_email($offer_id) {
    global $pdo;
    
    // Fetch offer details
    $stmt = $pdo->prepare("SELECT ol.*, c.name as candidate_name, c.email as candidate_email, c.phone as candidate_phone 
                            FROM `offer_letters` ol 
                            JOIN `candidates` c ON ol.candidate_id = c.id 
                            WHERE ol.id = ?");
    $stmt->execute([$offer_id]);
    $offer = $stmt->fetch();
    
    if (!$offer) {
        return false;
    }
    
    $settings = get_company_settings();
    $offer_link = SITE_URL . "candidate/offer-view.php?code=" . $offer['security_token'];
    
    // Ensure PDF exists
    $pdf_relative = $offer['pdf_path'];
    if (empty($pdf_relative) || !file_exists(BASE_DIR . $pdf_relative)) {
        $pdf_relative = generate_offer_pdf($offer_id);
    }
    
    $pdf_absolute = BASE_DIR . $pdf_relative;
    
    $subject = "Employment Offer: " . htmlspecialchars($offer['designation']) . " at " . htmlspecialchars($settings['company_name']);
    
    $body = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; padding: 20px; border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; color: #334155;'>
        <h2 style='color: #4f46e5; margin-bottom: 20px;'>Congratulations " . htmlspecialchars($offer['candidate_name']) . "!</h2>
        <p>We are absolutely delighted to extend an offer of employment to you for the position of <strong>" . htmlspecialchars($offer['designation']) . "</strong> at <strong>" . htmlspecialchars($settings['company_name']) . "</strong>.</p>
        <p>A formal offer letter detailing the terms of employment, including compensation details and benefits, has been generated for you.</p>
        <p>Please review and sign the offer letter online by clicking the link below:</p>
        <div style='text-align: center; margin: 30px 0;'>
            <a href='" . $offer_link . "' style='background: #6366f1; color: white; padding: 12px 25px; border-radius: 8px; text-decoration: none; font-weight: bold; display: inline-block;'>Review & Accept Offer</a>
        </div>
        <p>We've also attached the PDF version of your offer letter to this email for your reference.</p>
        <p>If you have any questions or require clarifications, feel free to reply directly to this email or contact us.</p>
        <hr style='border: none; border-top: 1px solid #e2e8f0; margin: 30px 0;' />
        <p style='font-size: 11px; color: #94a3b8;'>
            Sincerely,<br>
            <strong>" . htmlspecialchars($settings['hr_name']) . "</strong><br>
            HR Representative<br>
            " . htmlspecialchars($settings['company_name']) . "
        </p>
    </div>
    ";
    
    // Check if SMTP is configured
    if (!empty($settings['smtp_host']) && !empty($settings['smtp_user'])) {
        $mail = new PHPMailer(true);
        try {
            // Server settings
            $mail->isSMTP();
            $mail->Host       = $settings['smtp_host'];
            $mail->SMTPAuth   = true;
            $mail->Username   = $settings['smtp_user'];
            $mail->Password   = $settings['smtp_pass'];
            $mail->SMTPSecure = ($settings['smtp_enc'] === 'ssl') ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = $settings['smtp_port'];
            
            // Recipients
            $mail->setFrom($settings['hr_email'] ?: 'hr@offerai.com', $settings['company_name']);
            $mail->addAddress($offer['candidate_email'], $offer['candidate_name']);
            $mail->addReplyTo($settings['hr_email'] ?: 'hr@offerai.com', $settings['hr_name']);
            
            // Attachments
            if (file_exists($pdf_absolute)) {
                $mail->addAttachment($pdf_absolute, "OfferLetter_" . $offer['offer_number'] . ".pdf");
            }
            
            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $body;
            $mail->AltBody = strip_tags($body);
            
            $mail->send();
            return ['success' => true, 'mode' => 'smtp'];
        } catch (MailerException $e) {
            // SMTP failed, record log and proceed to fallback
            $log_error = $mail->ErrorInfo;
        }
    }
    
    // Fallback: Write HTML file log representing the email
    $log_filename = "email_" . $offer['candidate_id'] . "_" . time() . ".html";
    $log_filepath = EMAIL_LOG_DIR . $log_filename;
    
    $full_log_content = "
    <!-- 
      OfferAI Simulated Email Output
      Date: " . date('Y-m-d H:i:s') . "
      To: " . htmlspecialchars($offer['candidate_name']) . " <" . htmlspecialchars($offer['candidate_email']) . ">
      Subject: " . htmlspecialchars($subject) . "
      Attached PDF Path: " . htmlspecialchars($pdf_relative) . "
    -->
    " . $body;
    
    file_put_contents($log_filepath, $full_log_content);
    return ['success' => true, 'mode' => 'fallback', 'log_file' => 'uploads/emails/' . $log_filename];
}

/**
 * Generate a 6-digit OTP, store it in the database for the user, and send via email.
 * OTP expires after 10 minutes.
 * Returns array: ['success' => bool, 'mode' => 'smtp'|'fallback', ...]
 */
function send_otp_email($user_id, $user_email, $user_name) {
    global $pdo;

    // Generate secure 6-digit OTP
    $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $expiry = date('Y-m-d H:i:s', time() + 600); // 10 minutes from now

    // Store OTP in database
    $stmt = $pdo->prepare("UPDATE `users` SET otp_code = ?, otp_expiry = ? WHERE id = ?");
    $stmt->execute([$otp, $expiry, $user_id]);

    $settings = get_company_settings();

    $subject = "OfferAI HR — Your Login Verification Code";

    $body = "
    <div style='font-family: Outfit, Arial, sans-serif; max-width: 480px; margin: 40px auto; background: #0f172a; border: 1px solid rgba(255,255,255,0.08); border-radius: 20px; overflow: hidden; color: #f8fafc;'>
        <div style='background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); padding: 30px; text-align: center;'>
            <div style='font-size: 28px; font-weight: 700; letter-spacing: -0.5px;'>OfferAI HR</div>
            <div style='font-size: 14px; color: rgba(255,255,255,0.8); margin-top: 5px;'>System Administrator Verification</div>
        </div>
        <div style='padding: 36px 32px;'>
            <p style='color: #94a3b8; font-size: 15px; margin-bottom: 24px;'>Hi <strong style='color:#f8fafc;'>{$user_name}</strong>,</p>
            <p style='color: #cbd5e1; font-size: 15px; line-height: 1.6; margin-bottom: 28px;'>
                You are signing in to <strong>OfferAI HR</strong> as a <strong>System Administrator</strong>.
                Use the one-time verification code below to complete your login.
            </p>
            <div style='background: rgba(99,102,241,0.12); border: 1px solid rgba(99,102,241,0.3); border-radius: 14px; padding: 28px; text-align: center; margin-bottom: 28px;'>
                <div style='font-size: 11px; text-transform: uppercase; letter-spacing: 2px; color: #818cf8; margin-bottom: 12px;'>One-Time Verification Code</div>
                <div style='font-size: 42px; font-weight: 700; letter-spacing: 10px; color: #a5b4fc; font-family: monospace;'>{$otp}</div>
                <div style='font-size: 12px; color: #64748b; margin-top: 12px;'>⏱ Valid for 10 minutes only</div>
            </div>
            <p style='color: #64748b; font-size: 13px; line-height: 1.6;'>
                If you did not request this code, your account password may be compromised. 
                Please change your password immediately or contact your system administrator.
            </p>
        </div>
        <div style='border-top: 1px solid rgba(255,255,255,0.06); padding: 20px 32px; text-align: center;'>
            <p style='color: #475569; font-size: 12px; margin: 0;'>
                Sent by <strong style='color:#818cf8;'>" . htmlspecialchars($settings['company_name']) . "</strong> &mdash; OfferAI HR Security System
            </p>
        </div>
    </div>
    ";

    // Try SMTP if configured
    if (!empty($settings['smtp_host']) && !empty($settings['smtp_user'])) {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $settings['smtp_host'];
            $mail->SMTPAuth   = true;
            $mail->Username   = $settings['smtp_user'];
            $mail->Password   = $settings['smtp_pass'];
            $mail->SMTPSecure = ($settings['smtp_enc'] === 'ssl') ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = $settings['smtp_port'];
            $mail->setFrom($settings['hr_email'] ?: 'noreply@offerai.hr', $settings['company_name']);
            $mail->addAddress($user_email, $user_name);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $body;
            $mail->AltBody = "OfferAI HR Login OTP: {$otp}\nThis code expires in 10 minutes.";
            $mail->send();
            return ['success' => true, 'mode' => 'smtp'];
        } catch (MailerException $e) {
            // Fall through to log fallback
        }
    }

    // Fallback: save OTP email to log directory
    $log_filename = "otp_" . $user_id . "_" . time() . ".html";
    $log_filepath = EMAIL_LOG_DIR . $log_filename;
    $log_content = "<!-- OTP Email to: {$user_email} | OTP: {$otp} | Expiry: {$expiry} -->" . $body;
    file_put_contents($log_filepath, $log_content);

    return ['success' => true, 'mode' => 'fallback', 'otp_plaintext' => $otp, 'log_file' => 'uploads/emails/' . $log_filename];
}

/**
 * Returns a styled WhatsApp Share API URL
 */
function get_whatsapp_share_link($offer_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT ol.security_token, ol.designation, c.name, c.phone 
                            FROM `offer_letters` ol 
                            JOIN `candidates` c ON ol.candidate_id = c.id 
                            WHERE ol.id = ?");
    $stmt->execute([$offer_id]);
    $offer = $stmt->fetch();
    
    if (!$offer) return '#';
    
    $settings = get_company_settings();
    $offer_link = SITE_URL . "candidate/offer-view.php?code=" . $offer['security_token'];
    
    $text = "Hi " . $offer['name'] . ",\n\nWe are pleased to share your employment offer for the position of " . $offer['designation'] . " at " . $settings['company_name'] . ".\n\nYou can review and digitally sign your offer letter here: " . $offer_link . "\n\nCongratulations!";
    
    $clean_phone = preg_replace('/[^0-9]/', '', $offer['phone']);
    
    return "https://wa.me/" . $clean_phone . "?text=" . urlencode($text);
}
?>
