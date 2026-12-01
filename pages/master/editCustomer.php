<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ob_start();

// Include configuration files
require_once('../../config/config.inc.php');
require_once('../../require/header.php');

// Check if customer ID is provided - accept both 'banid' and 'id' parameters
if (isset($_REQUEST['banid']) && is_numeric($_REQUEST['banid'])) {
    $customerId = intval($_REQUEST['banid']);
} elseif (isset($_REQUEST['id']) && is_numeric($_REQUEST['id'])) {
    $customerId = intval($_REQUEST['id']);
} else {
    die('<div class="alert alert-danger">Invalid customer ID</div>');
}

// Handle form submission
if (isset($_REQUEST['submit'])) {
    try {
        // Initialize variables
        $signature = getcustomer('signature', $customerId);
        $msg = '';
        
        // Handle signature upload
        if (isset($_FILES["signature"]) && $_FILES["signature"]["error"] == UPLOAD_ERR_OK) {
            $allowed = ["jpg" => "image/jpeg", "jpeg" => "image/jpeg", "png" => "image/png"];
            $signature = $_FILES["signature"]["name"];
            $filetype = $_FILES["signature"]["type"];
            $filesize = $_FILES["signature"]["size"];
            $ext = strtolower(pathinfo($signature, PATHINFO_EXTENSION));
            
            if (!array_key_exists($ext, $allowed)) {
                throw new Exception("Only JPG, JPEG, PNG files are allowed for signature.");
            }
            
            $maxsize = 5 * 1024 * 1024;
            if ($filesize > $maxsize) {
                throw new Exception("Signature image size exceeds 5MB limit.");
            }
            
            $upload_dir = "../../images/customers/signatures/";
            if (!is_dir($upload_dir)) {
                if (!mkdir($upload_dir, 0755, true)) {
                    throw new Exception("Failed to create signatures directory.");
                }
            }
            
            $target_file = $upload_dir . basename($signature);
            if (!move_uploaded_file($_FILES["signature"]["tmp_name"], $target_file)) {
                throw new Exception("Failed to upload signature.");
            }
        }
        
        // Process loan types if they exist
        $loan_types = isset($_REQUEST['loan_type']) ? implode(',', $_REQUEST['loan_type']) : '';
        
        // Update customer data
        $msg = addcustomertodb(
            $_REQUEST['name'], $_REQUEST['father_name'], $_REQUEST['mother_name'], $_REQUEST['sex'], 
            $_REQUEST['dob'], $_REQUEST['age'], $_REQUEST['mailed'], $_REQUEST['marital-status'],
            $_REQUEST['education'], $_REQUEST['job'], $_REQUEST['experience'], $_REQUEST['mother_tongue'], 
            $_REQUEST['state'], $_REQUEST['district'], $_REQUEST['block'],
            $_REQUEST['panchayat'], $_REQUEST['village'], $_REQUEST['door_number'], $_REQUEST['pin_code'], 
            $_REQUEST['mobile_no'], $_REQUEST['address'],
            $_REQUEST['aadhar_card'], $_REQUEST['aadhar_number'], $_REQUEST['pan_card'], $_REQUEST['pan_number'],
            $_REQUEST['native_certificate'], $_REQUEST['native_certificate_number'], $_REQUEST['voter_id'], 
            $_REQUEST['voter_id_number'],
            $_REQUEST['oap'], $_REQUEST['widow'], $_REQUEST['checking'], $_REQUEST['cm_insurance'], 
            $_REQUEST['cm_insurance_number'],
            $_REQUEST['medical_condition'], $_REQUEST['medical_details'], $loan_types, $_REQUEST['insurance'],
            $signature, $customerId
        );
        
    } catch (Exception $e) {
        $msg = errorAlert($e->getMessage());
        error_log("Customer Edit Error: " . $e->getMessage() . "\n" . $e->getTraceAsString());
    }
}

// Fetch customer data
try {
    $stmt = $db->prepare("SELECT * FROM customer WHERE id = ?");
    $stmt->execute([$customerId]);
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$customer) {
        die('<div class="alert alert-danger">Customer not found</div>');
    }
} catch (PDOException $e) {
    die('<div class="alert alert-danger">Database error: ' . $e->getMessage() . '</div>');
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Customer - <?= htmlspecialchars($customer['name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #3f80ea;
            --secondary-color: #6c757d;
            --success-color: #28a745;
            --danger-color: #dc3545;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
        }
        
        .card-box {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.05);
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .form-section {
            margin-bottom: 30px;
            padding: 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.03);
            border-left: 4px solid var(--primary-color);
        }
        
        .required-field::after {
            content: " *";
            color: var(--danger-color);
        }
        
        .image-preview {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 5px;
            border: 1px solid #ddd;
            margin-bottom: 10px;
        }
        
        .document-status {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: 500;
        }
        
        .document-yes {
            background-color: #d4edda;
            color: #155724;
        }
        
        .document-no {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .checkbox-group {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .checkbox-item {
            background: #f8f9fa;
            padding: 10px 15px;
            border-radius: 5px;
            border: 1px solid #ddd;
        }
    </style>
</head>
<body>
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Edit Customer</h2>
            <a href="customer_management.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Back to List
            </a>
        </div>

        <?php if(isset($msg)) echo $msg; ?>

        <div class="card card-box">
            <div class="card-body">
                <form method="post" autocomplete="off" enctype="multipart/form-data">
                    <!-- Personal Information -->
                    <div class="form-section">
                        <h4><i class="fas fa-user-circle"></i> Personal Information</h4>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label required-field">Name</label>
                                <input type="text" required name="name" class="form-control" value="<?= htmlspecialchars($customer['name']) ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label required-field">Father's Name</label>
                                <input type="text" required name="father_name" class="form-control" value="<?= htmlspecialchars($customer['father_name']) ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Mother's Name</label>
                                <input type="text" name="mother_name" class="form-control" value="<?= htmlspecialchars($customer['mother_name'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label required-field">Gender</label>
                                <select name="sex" class="form-select" required>
                                    <option value="">Select</option>
                                    <option value="Male" <?= $customer['sex'] == 'Male' ? 'selected' : '' ?>>Male</option>
                                    <option value="Female" <?= $customer['sex'] == 'Female' ? 'selected' : '' ?>>Female</option>
                                    <option value="Other" <?= $customer['sex'] == 'Other' ? 'selected' : '' ?>>Other</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label required-field">Date of Birth</label>
                                <input type="date" required name="dob" class="form-control" id="dob" value="<?= $customer['dob'] ?>" onchange="calculateAge()">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Age</label>
                                <input type="number" name="age" class="form-control" id="age" value="<?= $customer['age'] ?>" readonly>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Email</label>
                                <input type="email" name="mailed" class="form-control" value="<?= htmlspecialchars($customer['mailed'] ?? '') ?>">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label">Marital Status</label>
                                <div class="d-flex gap-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="marital-status" id="married" value="Married" <?= $customer['marital_status'] == 'Married' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="married">Married</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="marital-status" id="unmarried" value="Unmarried" <?= $customer['marital_status'] == 'Unmarried' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="unmarried">Unmarried</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Professional Information -->
                    <div class="form-section">
                        <h4><i class="fas fa-briefcase"></i> Professional Information</h4>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Education</label>
                                <select name="education" class="form-select">
                                    <option value="">Select</option>
                                    <option value="High School" <?= $customer['education'] == 'High School' ? 'selected' : '' ?>>High School</option>
                                    <option value="Bachelor" <?= $customer['education'] == 'Bachelor' ? 'selected' : '' ?>>Bachelor</option>
                                    <option value="Master" <?= $customer['education'] == 'Master' ? 'selected' : '' ?>>Master</option>
                                    <option value="PhD" <?= $customer['education'] == 'PhD' ? 'selected' : '' ?>>PhD</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Occupation</label>
                                <select name="job" class="form-select">
                                    <option value="">Select</option>
                                    <option value="Government" <?= $customer['job'] == 'Government' ? 'selected' : '' ?>>Government</option>
                                    <option value="Private" <?= $customer['job'] == 'Private' ? 'selected' : '' ?>>Private</option>
                                    <option value="Business" <?= $customer['job'] == 'Business' ? 'selected' : '' ?>>Business</option>
                                    <option value="Other" <?= $customer['job'] == 'Other' ? 'selected' : '' ?>>Other</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Experience</label>
                                <select name="experience" class="form-select">
                                    <option value="">Select</option>
                                    <option value="0-1" <?= $customer['experience'] == '0-1' ? 'selected' : '' ?>>0-1 years</option>
                                    <option value="1-3" <?= $customer['experience'] == '1-3' ? 'selected' : '' ?>>1-3 years</option>
                                    <option value="3-5" <?= $customer['experience'] == '3-5' ? 'selected' : '' ?>>3-5 years</option>
                                    <option value="5+" <?= $customer['experience'] == '5+' ? 'selected' : '' ?>>5+ years</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Mother Tongue</label>
                                <select name="mother_tongue" class="form-select">
                                    <option value="">Select</option>
                                    <option value="Tamil" <?= $customer['mother_tongue'] == 'Tamil' ? 'selected' : '' ?>>Tamil</option>
                                    <option value="Hindi" <?= $customer['mother_tongue'] == 'Hindi' ? 'selected' : '' ?>>Hindi</option>
                                    <option value="English" <?= $customer['mother_tongue'] == 'English' ? 'selected' : '' ?>>English</option>
                                    <option value="Other" <?= $customer['mother_tongue'] == 'Other' ? 'selected' : '' ?>>Other</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Address Information -->
                    <div class="form-section">
                        <h4><i class="fas fa-home"></i> Address Information</h4>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">State</label>
                                <select name="state" class="form-select">
                                    <option value="">Select</option>
                                    <option value="Tamil Nadu" <?= $customer['state'] == 'Tamil Nadu' ? 'selected' : '' ?>>Tamil Nadu</option>
                                    <option value="Kerala" <?= $customer['state'] == 'Kerala' ? 'selected' : '' ?>>Kerala</option>
                                    <option value="Karnataka" <?= $customer['state'] == 'Karnataka' ? 'selected' : '' ?>>Karnataka</option>
                                    <option value="Other" <?= $customer['state'] == 'Other' ? 'selected' : '' ?>>Other</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">District</label>
                                <select name="district" class="form-select">
                                    <option value="">Select</option>
                                    <option value="Chennai" <?= $customer['district'] == 'Chennai' ? 'selected' : '' ?>>Chennai</option>
                                    <option value="Coimbatore" <?= $customer['district'] == 'Coimbatore' ? 'selected' : '' ?>>Coimbatore</option>
                                    <option value="Madurai" <?= $customer['district'] == 'Madurai' ? 'selected' : '' ?>>Madurai</option>
                                    <option value="Other" <?= $customer['district'] == 'Other' ? 'selected' : '' ?>>Other</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Block</label>
                                <input type="text" name="block" class="form-control" value="<?= htmlspecialchars($customer['block'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Panchayat</label>
                                <input type="text" name="panchayat" class="form-control" value="<?= htmlspecialchars($customer['panchayat'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Village</label>
                                <input type="text" name="village" class="form-control" value="<?= htmlspecialchars($customer['village'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Door Number</label>
                                <input type="text" name="door_number" class="form-control" value="<?= htmlspecialchars($customer['door_number'] ?? '') ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label required-field">PIN Code</label>
                                <input type="text" required name="pin_code" class="form-control" value="<?= htmlspecialchars($customer['pin_code']) ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label required-field">Mobile No</label>
                                <input type="text" required name="mobile_no" class="form-control" value="<?= htmlspecialchars($customer['mobile_no']) ?>">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label required-field">Address</label>
                                <textarea name="address" class="form-control" required><?= htmlspecialchars($customer['address']) ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Document Information -->
                    <div class="form-section">
                        <h4><i class="fas fa-id-card"></i> Document Information</h4>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Aadhar Card</label>
                                <div class="mb-3">
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input aadhar-radio" type="radio" name="aadhar_card" id="aadhar_yes" value="Yes" <?= $customer['aadhar_card'] == 'Yes' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="aadhar_yes">Yes</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input aadhar-radio" type="radio" name="aadhar_card" id="aadhar_no" value="No" <?= $customer['aadhar_card'] == 'No' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="aadhar_no">No</label>
                                    </div>
                                </div>
                                <div class="aadhar-details" style="display: <?= $customer['aadhar_card'] == 'Yes' ? 'block' : 'none' ?>;">
                                    <label class="form-label">Aadhar Number</label>
                                    <input type="text" name="aadhar_number" class="form-control" value="<?= htmlspecialchars($customer['aadhar_number'] ?? '') ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">PAN Card</label>
                                <div class="mb-3">
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input pan-radio" type="radio" name="pan_card" id="pan_yes" value="Yes" <?= $customer['pan_card'] == 'Yes' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="pan_yes">Yes</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input pan-radio" type="radio" name="pan_card" id="pan_no" value="No" <?= $customer['pan_card'] == 'No' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="pan_no">No</label>
                                    </div>
                                </div>
                                <div class="pan-details" style="display: <?= $customer['pan_card'] == 'Yes' ? 'block' : 'none' ?>;">
                                    <label class="form-label">PAN Number</label>
                                    <input type="text" name="pan_number" class="form-control" value="<?= htmlspecialchars($customer['pan_number'] ?? '') ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Voter ID</label>
                                <div class="mb-3">
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input voter-radio" type="radio" name="voter_id" id="voter_yes" value="Yes" <?= $customer['voter_id'] == 'Yes' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="voter_yes">Yes</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input voter-radio" type="radio" name="voter_id" id="voter_no" value="No" <?= $customer['voter_id'] == 'No' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="voter_no">No</label>
                                    </div>
                                </div>
                                <div class="voter-details" style="display: <?= $customer['voter_id'] == 'Yes' ? 'block' : 'none' ?>;">
                                    <label class="form-label">Voter ID Number</label>
                                    <input type="text" name="voter_id_number" class="form-control" value="<?= htmlspecialchars($customer['voter_id_number'] ?? '') ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Native Certificate</label>
                                <div class="mb-3">
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input native-radio" type="radio" name="native_certificate" id="native_yes" value="Yes" <?= $customer['native_certificate'] == 'Yes' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="native_yes">Yes</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input native-radio" type="radio" name="native_certificate" id="native_no" value="No" <?= $customer['native_certificate'] == 'No' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="native_no">No</label>
                                    </div>
                                </div>
                                <div class="native-details" style="display: <?= $customer['native_certificate'] == 'Yes' ? 'block' : 'none' ?>;">
                                    <label class="form-label">Certificate Number</label>
                                    <input type="text" name="native_certificate_number" class="form-control" value="<?= htmlspecialchars($customer['native_certificate_number'] ?? '') ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Additional Information -->
                    <div class="form-section">
                        <h4><i class="fas fa-info-circle"></i> Additional Information</h4>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Old Age Pension</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="oap" id="oap_yes" value="Yes" <?= $customer['oap'] == 'Yes' ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="oap_yes">Yes</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="oap" id="oap_no" value="No" <?= $customer['oap'] == 'No' ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="oap_no">No</label>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label">Widow Pension</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="widow" id="widow_yes" value="Yes" <?= $customer['widow'] == 'Yes' ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="widow_yes">Yes</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="widow" id="widow_no" value="No" <?= $customer['widow'] == 'No' ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="widow_no">No</label>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label">Checking</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="checking" id="checking_yes" value="Yes" <?= $customer['checking'] == 'Yes' ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="checking_yes">Yes</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="checking" id="checking_no" value="No" <?= $customer['checking'] == 'No' ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="checking_no">No</label>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">CM Insurance</label>
                                <div class="mb-3">
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input cminsurance-radio" type="radio" name="cm_insurance" id="cminsurance_yes" value="Yes" <?= $customer['cm_insurance'] == 'Yes' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="cminsurance_yes">Yes</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input cminsurance-radio" type="radio" name="cm_insurance" id="cminsurance_no" value="No" <?= $customer['cm_insurance'] == 'No' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="cminsurance_no">No</label>
                                    </div>
                                </div>
                                <div class="cminsurance-details" style="display: <?= $customer['cm_insurance'] == 'Yes' ? 'block' : 'none' ?>;">
                                    <label class="form-label">Insurance Number</label>
                                    <input type="text" name="cm_insurance_number" class="form-control" value="<?= htmlspecialchars($customer['cm_insurance_number'] ?? '') ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Medical Condition</label>
                                <div class="mb-3">
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input medical-radio" type="radio" name="medical_condition" id="medical_yes" value="Yes" <?= $customer['medical_condition'] == 'Yes' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="medical_yes">Yes</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input medical-radio" type="radio" name="medical_condition" id="medical_no" value="No" <?= $customer['medical_condition'] == 'No' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="medical_no">No</label>
                                    </div>
                                </div>
                                <div class="medical-details" style="display: <?= $customer['medical_condition'] == 'Yes' ? 'block' : 'none' ?>;">
                                    <label class="form-label">Medical Details</label>
                                    <textarea name="medical_details" class="form-control"><?= htmlspecialchars($customer['medical_details'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Loan Information -->
                    <div class="form-section">
                        <h4><i class="fas fa-hand-holding-usd"></i> Loan Information</h4>
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label class="form-label">Loan Type</label>
                                <div class="checkbox-group">
                                    <?php 
                                    $loanTypes = explode(',', $customer['loan_type']);
                                    $allLoanTypes = [
                                        'Credit Card', 'Housing Loan', 'Business Loan', 
                                        'Chit', 'Jewel Loan', 'CIBIL Check', 
                                        'Bank Account Opening', 'EMI Loan Collection'
                                    ];
                                    
                                    foreach ($allLoanTypes as $type): ?>
                                        <div class="checkbox-item">
                                            <input class="form-check-input" type="checkbox" name="loan_type[]" 
                                                id="<?= strtolower(str_replace(' ', '_', $type)) ?>" 
                                                value="<?= $type ?>"
                                                <?= in_array($type, $loanTypes) ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="<?= strtolower(str_replace(' ', '_', $type)) ?>"><?= $type ?></label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Insurance</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="insurance" id="insurance_yes" value="Yes" <?= $customer['insurance'] == 'Yes' ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="insurance_yes">Yes</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Signature and Status -->
                    <div class="form-section">
                        <h4><i class="fas fa-signature"></i> Signature & Status</h4>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Signature</label>
                                <input type="file" name="signature" class="form-control" onchange="previewSignature(this)">
                                <small class="text-muted">Recommended Size: 300x100 Pixels</small>
                                <div class="mt-2" id="signaturePreview">
                                    <?php if (!empty($customer['signature'])): ?>
                                        <img src="<?= $fsitename ?>images/customers/signatures/<?= htmlspecialchars($customer['signature']) ?>" class="image-preview">
                                        <button type="button" class="btn btn-sm btn-danger" onclick="deleteimage('<?= htmlspecialchars($customer['signature']) ?>', '<?= $customerId ?>', 'customer', '../../images/customers/signatures/', 'signature', 'id')">
                                            <i class="fas fa-trash me-1"></i> Delete Signature
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select">
                                    <option value="1" <?= $customer['status'] == 1 ? 'selected' : '' ?>>Active</option>
                                    <option value="0" <?= $customer['status'] == 0 ? 'selected' : '' ?>>Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end mt-4">
                        <input type="hidden" name="banid" value="<?= $customerId ?>">
                        <button type="submit" name="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Update Customer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function calculateAge() {
            let dob = document.getElementById("dob").value;
            if (dob) {
                let dobDate = new Date(dob);
                let today = new Date();
                let age = today.getFullYear() - dobDate.getFullYear();
                let monthDiff = today.getMonth() - dobDate.getMonth();
                if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dobDate.getDate())) {
                    age--;
                }
                document.getElementById("age").value = age;
            }
        }

        function previewSignature(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('signaturePreview').innerHTML = '<img src="' + e.target.result + '" class="image-preview">';
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        function deleteimage(a, b, c, d, e, f) {
            $.ajax({
                type: "POST",
                url: "<?php echo $sitename; ?>config/functions_ajax.php",
                data: {image: a, id: b, table: c, path: d, images: e, pid: f},
                success: function (data) {
                    $('#signaturePreview').html(data);
                }
            });
        }

        // Document ready function
        $(document).ready(function() {
            // Toggle document details based on radio button selection
            $('.aadhar-radio').change(function() {
                $('.aadhar-details').toggle($(this).val() === 'Yes');
            });
            
            $('.pan-radio').change(function() {
                $('.pan-details').toggle($(this).val() === 'Yes');
            });
            
            $('.voter-radio').change(function() {
                $('.voter-details').toggle($(this).val() === 'Yes');
            });
            
            $('.native-radio').change(function() {
                $('.native-details').toggle($(this).val() === 'Yes');
            });
            
            $('.cminsurance-radio').change(function() {
                $('.cminsurance-details').toggle($(this).val() === 'Yes');
            });
            
            $('.medical-radio').change(function() {
                $('.medical-details').toggle($(this).val() === 'Yes');
            });
        });
    </script>
</body>
</html>
<?php include('../../require/footer.php'); ?>