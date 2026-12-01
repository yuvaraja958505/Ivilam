<?php
$config_path = 'config/config.inc.php';
$tcpdf_path = 'assets/plugins/TCPD/tcpdf.php';

if (!file_exists($config_path)) die("Error: Config not found.");
require_once($config_path);

if (empty($_SESSION['usertypeid'])) {
    header('HTTP/1.1 401 Unauthorized');
    die("Error: Login required.");
}

// Get staff ID from URL parameter (?id=) passed by the Profile button
// Fall back to ?banid= for backwards compatibility
$staff_id = $_REQUEST['id'] ?? $_REQUEST['banid'] ?? null;
if (!$staff_id || !is_numeric($staff_id)) die("Error: Invalid staff ID.");
$staff_id = intval($staff_id);

// Security: if logged in as subadmin, only allow viewing their own staff
if (!empty($_SESSION['usertype']) && $_SESSION['usertype'] == 'subadmin') {
    $subadmin_id = $_SESSION['usertypeid'];
    $staff = FETCH_all("SELECT * FROM staffs WHERE id = ? AND subadmin = ?", $staff_id, $subadmin_id);
} else {
    $staff = FETCH_all("SELECT * FROM staffs WHERE id = ?", $staff_id);
}
if (empty($staff)) die("Error: No staff found.");
$staff = $staff;

if (!file_exists($tcpdf_path)) die("Error: TCPDF not found.");
require_once($tcpdf_path);

// PDF Init
$pdf = new TCPDF('P', PDF_UNIT, 'A4', true, 'UTF-8', false);
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetTitle('Staff Profile - ' . $staff['staff_name']);
$pdf->SetMargins(10, 10, 10); // Adjusted margins for better spacing
$pdf->SetAutoPageBreak(TRUE, 15); // Increased bottom margin
$pdf->AddPage();
$pdf->SetFont('helvetica', '', 9);

// Utility Functions
function getValue($value) {
    return !empty($value) ? $value : 'N/A';
}
function yesNo($v) {
    return ($v == '1' || strtolower($v) == 'yes') ? 'Yes' : 'No';
}
function sectionHeader($pdf, $title) {
    $pdf->SetFillColor(230, 230, 230);
    $pdf->SetTextColor(0);
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(0, 8, $title, 0, 1, 'L', true);
    $pdf->Ln(2); // Slightly more space after header
}
function infoRow($pdf, $leftLabel, $leftValue, $rightLabel = '', $rightValue = '') {
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell(35, 6, $leftLabel, 0, 0); // Increased label width
    $pdf->SetFont('helvetica', '', 9);
    
    // Left value with multi-cell for wrapping
    $pdf->MultiCell(50, 6, getValue($leftValue), 0, 'L', false, 0);
    
    if ($rightLabel) {
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->Cell(35, 6, $rightLabel, 0, 0); // Increased label width
        $pdf->SetFont('helvetica', '', 9);
        $pdf->MultiCell(0, 6, getValue($rightValue), 0, 'L');
    } else {
        $pdf->Cell(0, 6, '', 0, 1);
    }
}
function fullRow($pdf, $label, $value) {
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell(35, 6, $label, 0, 0); // Increased label width
    $pdf->SetFont('helvetica', '', 9);
    $pdf->MultiCell(0, 6, getValue($value), 0, 'L');
}

// Header
$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 12, 'Employee Profile', 0, 1, 'C');
$pdf->Ln(2);

// Profile Image - moved down to prevent header overlap
if (!empty($staff['photo'])) {
    $image_path = $base_dir . '/images/staff/' . $staff['photo'];
    if (file_exists($image_path)) {
        $pdf->Image($image_path, 160, 15, 35, 35, '', '', '', true, 300); // Adjusted position and size
    }
}

// Sections with better spacing
sectionHeader($pdf, 'Basic Information');
infoRow($pdf, 'Staff Name:', $staff['staff_name'], 'Username:', $staff['username']);
infoRow($pdf, 'Email:', $staff['emailid'], 'Mobile No:', $staff['mobileno']);
infoRow($pdf, 'Status:', ($staff['status'] == '1' ? 'Active' : 'Inactive'), 'DOB:', $staff['dob']);
infoRow($pdf, 'Gender:', $staff['sex'], 'Age:', $staff['age']);
infoRow($pdf, 'Marital Status:', $staff['marital_status'], 'Father/Husband:', $staff['father_name']);
infoRow($pdf, 'Mother\'s Name:', $staff['mother_name']);
fullRow($pdf, 'Address:', $staff['address']); // Address gets its own full row
$pdf->Ln(2); // Extra space between sections

sectionHeader($pdf, 'Professional Details');
infoRow($pdf, 'Education:', $staff['education'], 'Job:', $staff['job']);
infoRow($pdf, 'Experience:', $staff['experience'], 'CM Insurance:', yesNo($staff['cm_insurance']));
if ($staff['cm_insurance'] == 'Yes') {
    infoRow($pdf, 'CM Insurance No:', $staff['cm_insurance_number']);
}
$pdf->Ln(2);

sectionHeader($pdf, 'Community & Contact');
infoRow($pdf, 'Mother Tongue:', $staff['mother_tongue'], 'State:', $staff['state']);
infoRow($pdf, 'District:', $staff['district'], 'Block:', $staff['block']);
infoRow($pdf, 'Panchayat:', $staff['panchayat'], 'Village:', $staff['village']);
infoRow($pdf, 'Door No:', $staff['door_number'], 'Pin Code:', $staff['pin_code']);
$pdf->Ln(2);

sectionHeader($pdf, 'Bank & Salary Details');
infoRow($pdf, 'Bank Name:', $staff['bank_name'], 'Account No:', $staff['account_number']);
infoRow($pdf, 'IFSC Code:', $staff['ifsc_code'], 'PF No:', $staff['pf_number']);
infoRow($pdf, 'ESI No:', $staff['esi_number'], 'Basic Salary:', $staff['basic_salary']);
infoRow($pdf, 'HRA:', $staff['hra'], 'DA:', $staff['da']);
infoRow($pdf, 'Conveyance:', $staff['conveyance_allowance'], 'Medical Allowance:', $staff['medical_allowance']);
infoRow($pdf, 'Professional Tax:', $staff['professional_tax'], 'New Deduction:', $staff['new_deduction']);
$pdf->Ln(2);

sectionHeader($pdf, 'Document Availability');
$docs = ['Aadhar' => 'aadhar_card', 'PAN' => 'pan_card', 'Voter ID' => 'voter_id', 'Native Cert.' => 'native_certificate'];
foreach (array_chunk($docs, 2, true) as $chunk) {
    $keys = array_keys($chunk);
    infoRow($pdf, $keys[0] . ':', yesNo($staff[$chunk[$keys[0]]]), 
           (isset($keys[1]) ? $keys[1] . ':' : ''), 
           (isset($keys[1]) ? yesNo($staff[$chunk[$keys[1]]]) : ''));
}
$pdf->Ln(2);

sectionHeader($pdf, 'Loan & Other Details');
$loan_types = explode(',', $staff['loan_type']);
$loan_list = implode(' | ', array_filter($loan_types));
fullRow($pdf, 'Loan Types:', $loan_list ?: 'None');
infoRow($pdf, 'OAP:', yesNo($staff['oap']), 'Widow:', yesNo($staff['widow']));
infoRow($pdf, 'Medical Condition:', yesNo($staff['medical_condition']));
if ($staff['medical_condition'] == 'Yes') {
    fullRow($pdf, 'Medical Details:', $staff['medical_details']);
}
$pdf->Ln(5);

// Signature with position check
$y = $pdf->GetY();
if ($y > 250) { // If we're too close to bottom
    $pdf->AddPage(); // Add new page for signature
    $y = 20;
}

if (!empty($staff['signature'])) {
    $sig_path = $base_dir . '/images/staff/signatures/' . $staff['signature'];
    if (file_exists($sig_path)) {
        $pdf->Image($sig_path, 150, $y, 40, 15, '', '', '', false, 300);
    }
}

// Output PDF
ob_end_clean();
$pdf->Output('staff_profile_' . $staff_id . '.pdf', 'I');
exit;