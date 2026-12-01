<?php
$menu = "4";
$thispageid = 17;
$franchisee = 'yes';
include('../../config/config.inc.php');
include('../../require/header.php');

// Function to get dynamic data
function getCountries() {
    return FETCH_all("SELECT * FROM countries ORDER BY name ASC", array());
}

function getStates($country_id) {
    return FETCH_all("SELECT * FROM states WHERE country_id = ? ORDER BY name ASC", array($country_id));
}

function getDistricts($state_id) {
    return FETCH_all("SELECT * FROM cities WHERE state_id = ? ORDER BY name ASC", array($state_id));
}

function getPincodes($district_id) {
    return FETCH_all("SELECT * FROM pincodes WHERE city_id = ? ORDER BY pincode ASC", array($district_id));
}

if (isset($_REQUEST['submit'])) {
    try {
        @extract($_REQUEST);
        $getid = $_REQUEST['banid'] ?? '';
        $ip = $_SERVER['REMOTE_ADDR'];
        
        // Initialize variables
        $filename1 = getstaff('photo', $getid);
        $signature = getstaff('signature', $getid);
        $msg = '';
        
        // Handle profile image upload
        if (isset($_FILES["image"]) && $_FILES["image"]["error"] == UPLOAD_ERR_OK) {
            $allowed = ["jpg" => "image/jpeg", "jpeg" => "image/jpeg", "png" => "image/png"];
            $filename1 = $_FILES["image"]["name"];
            $filetype = $_FILES["image"]["type"];
            $filesize = $_FILES["image"]["size"];
            $ext = strtolower(pathinfo($filename1, PATHINFO_EXTENSION));
            
            if (!array_key_exists($ext, $allowed)) {
                throw new Exception("Only JPG, JPEG, PNG files are allowed for profile image.");
            }
            
            $maxsize = 5 * 1024 * 1024;
            if ($filesize > $maxsize) {
                throw new Exception("Profile image size exceeds 5MB limit.");
            }
            
            $upload_dir = "../../images/staff/";
            if (!is_dir($upload_dir)) {
                if (!mkdir($upload_dir, 0755, true)) {
                    throw new Exception("Failed to create upload directory.");
                }
            }
            
            $target_file = $upload_dir . basename($filename1);
            if (!move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                throw new Exception("Failed to upload profile image.");
            }
        }
        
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
            
            if ($filesize > $maxsize) {
                throw new Exception("Signature image size exceeds 5MB limit.");
            }
            
            $upload_dir = "../../images/staff/signatures/";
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
        
        // Get state and district names from IDs
        $state_name = FETCH_single("SELECT name FROM states WHERE id = ?", array($state));
        $district_name = FETCH_single("SELECT name FROM cities WHERE id = ?", array($district));
        
        // Call the function with all fields
        $msg = addstafftodb(
            $username, $password, $staff_name, $emailid, $mobileno, $filename1, $address, $status, $getid,
            $name, $father_name, $mother_name, $sex, $dob, $age, $mailed, $_REQUEST['marital-status'],
            $education, $job, $experience, $mother_tongue, $state_name, $district_name, $_REQUEST['block'],
            $panchayat, $village, $door_number, $pin_code,
            $_REQUEST['aadhar_card'], $aadhar_number, $_REQUEST['pan_card'], $pan_number,
            $_REQUEST['native_certificate'], $native_certificate_number, $_REQUEST['voter_id'], $voter_id_number,
            $_REQUEST['oap'], $_REQUEST['widow'], $_REQUEST['checking'], $_REQUEST['cm_insurance'], $cm_insurance_number,
            $_REQUEST['medical_condition'], $medical_details, implode(',', $_REQUEST['loan_type'] ?? []), $_REQUEST['insurance'],
            $basic_salary, $hra, $da, $conveyance_allowance, $medical_allowance, $professional_tax, $pf, $new_deduction,
            $pf_number, $esi_number, $bank_name, $account_number, $ifsc_code,
            $signature
        );
        
    } catch (Exception $e) {
        $msg = errorAlert($e->getMessage());
        
        // For debugging - log the full error
        error_log("Staff Form Error: " . $e->getMessage() . "\n" . $e->getTraceAsString());
        
        // Display the error immediately if you want to see it during development
        if (ini_get('display_errors')) {
            echo errorAlert("DEBUG: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
        }
    }
}

if (isset($_REQUEST['banid']) && $_REQUEST['banid'] != '') {
    $stfid = getstaff('username', $_REQUEST['banid']);
} else {
    $link22 = FETCH_all("SELECT * FROM staffs WHERE id!=? ORDER BY `id` DESC", array(0));
    $stfid = 'STF' . (floatval($link22['id']) + 1);
}

// Get current values for edit mode
$current_state_id = '';
$current_district_id = '';
if (isset($_REQUEST['banid']) && $_REQUEST['banid'] != '') {
    $current_state = getstaff('state', $_REQUEST['banid']);
    $current_district = getstaff('district', $_REQUEST['banid']);
    
    if ($current_state) {
        $current_state_id = FETCH_single("SELECT id FROM states WHERE name = ?", array($current_state));
    }
    
    if ($current_district) {
        $current_district_id = FETCH_single("SELECT id FROM cities WHERE name = ?", array($current_district));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Management</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #3f80ea;
            --secondary-color: #6c757d;
            --success-color: #28a745;
            --danger-color: #dc3545;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
        }
        
        .content-page {
            padding: 20px;
        }
        
        .card-box {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.05);
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .page-title {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 20px;
        }
        
        .form-section {
            margin-bottom: 30px;
            padding: 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.03);
            border-left: 4px solid var(--primary-color);
        }
        
        .form-section h4 {
            color: var(--primary-color);
            padding-bottom: 10px;
            margin-bottom: 20px;
            font-weight: 600;
            display: flex;
            align-items: center;
        }
        
        .form-section h4 i {
            margin-right: 10px;
        }
        
        .required-field::after {
            content: " *";
            color: var(--danger-color);
        }
        
        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
            gap: 10px;
        }
        
        .step {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
        }
        
        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e9ecef;
            color: var(--secondary-color);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            margin-bottom: 5px;
            transition: all 0.3s;
        }
        
        .step.active .step-number {
            background: var(--primary-color);
            color: white;
        }
        
        .step.completed .step-number {
            background: var(--success-color);
            color: white;
        }
        
        .step-label {
            font-size: 14px;
            color: var(--secondary-color);
            text-align: center;
        }
        
        .step.active .step-label {
            color: var(--primary-color);
            font-weight: 500;
        }
        
        .form-page {
            display: none;
        }
        
        .form-page.active {
            display: block;
            animation: fadeIn 0.5s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .navigation-buttons {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
        }
        
        .btn-custom {
            padding: 8px 25px;
            border-radius: 5px;
            font-weight: 500;
            min-width: 120px;
        }
        
        .btn-next {
            background: var(--primary-color);
            color: white;
        }
        
        .btn-prev {
            background: var(--secondary-color);
            color: white;
        }
        
        .btn-submit {
            background: var(--success-color);
            color: white;
        }
        
        .image-preview {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 5px;
            border: 1px solid #ddd;
            margin-bottom: 10px;
        }
        
        .document-toggle {
            margin-bottom: 15px;
        }
        
        .document-details {
            margin-top: 10px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
            border-left: 4px solid var(--primary-color);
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
        
        .radio-group {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .radio-item {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .form-check-input {
            width: 18px;
            height: 18px;
            margin: 0;
            vertical-align: middle;
        }
        
        .form-check-label {
            margin: 0;
            font-size: 14px;
        }
        
        .form-check-input:focus {
            outline: none;
            box-shadow: none;
        }
        
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(0,0,0,.1);
            border-radius: 50%;
            border-top-color: #007bff;
            animation: spin 1s ease-in-out infinite;
            margin-left: 10px;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Content Wrapper -->
    <div class="content-page">
        <div class="content">
            <div class="container-fluid">
                <!-- Page Header -->
                <div class="row">
                    <div class="col-12">
                        <div class="page-title-box d-flex align-items-center justify-content-between">
                            <h4 class="mb-0">
                                <?php echo isset($_REQUEST['banid']) ? "Edit" : "Add"; ?> Staff
                            </h4>
                            <div class="page-title-right">
                                <a href="<?php echo $sitename; ?>master/viewstaffs.htm" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-1"></i> Back to List
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Main Content -->
                <div class="row">
                    <div class="col-12">
                        <div class="card-box">
                            <?php if(isset($msg)): ?>
                                <div class="alert alert-info alert-dismissible fade show" role="alert">
                                    <?php echo $msg; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Progress Steps -->
                            <div class="step-indicator">
                                <div class="step active" data-page="1">
                                    <div class="step-number">1</div>
                                    <div class="step-label">Personal</div>
                                </div>
                                <div class="step" data-page="2">
                                    <div class="step-number">2</div>
                                    <div class="step-label">Documents</div>
                                </div>
                                <div class="step" data-page="3">
                                    <div class="step-number">3</div>
                                    <div class="step-label">Medical & Loan</div>
                                </div>
                                <div class="step" data-page="4">
                                    <div class="step-number">4</div>
                                    <div class="step-label">Salary</div>
                                </div>
                            </div>
                            
                            <form method="post" autocomplete="off" enctype="multipart/form-data" action="">
                                <!-- Page 1 - Personal Details -->
                                <div class="form-page active" id="page-1">
                                    <div class="form-section">
                                        <h4><i class="fas fa-user-circle"></i>Account Information</h4>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label required-field">Staff Name</label>
                                                <input type="text" required name="staff_name" class="form-control" value="<?php echo getstaff('staff_name',$_REQUEST['banid']); ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Email</label>
                                                <input type="email" name="emailid" class="form-control" value="<?php echo getstaff('emailid',$_REQUEST['banid']); ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label required-field">Username</label>
                                                <input type="text" name="username" class="form-control" value="<?php echo $stfid; ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Password</label>
                                                <input type="text" name="password" class="form-control" value="<?php echo getstaff('password',$_REQUEST['banid']); ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label required-field">Mobile No</label>
                                                <input type="number" required name="mobileno" class="form-control" value="<?php echo getstaff('mobileno',$_REQUEST['banid']); ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label required-field">Address</label>
                                                <textarea name="address" class="form-control" required><?php echo getstaff('address',$_REQUEST['banid']); ?></textarea>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Profile Image</label>
                                                <input type="file" name="image" class="form-control" onchange="previewImage(this)">
                                                <small class="text-muted">Recommended Size: 1349x500 Pixels</small>
                                                <div class="mt-2" id="imagePreview">
                                                    <?php if (getstaff('photo', $_REQUEST['banid']) != ''): ?>
                                                        <img src="<?php echo $fsitename; ?>images/staff/<?php echo getstaff('photo', $_REQUEST['banid']); ?>" class="image-preview">
                                                        <button type="button" class="btn btn-sm btn-danger" onclick="deleteimage('<?php echo getstaff('photo', $_REQUEST['banid']); ?>', '<?php echo $_REQUEST['banid']; ?>', 'staffs', '../../images/staff/', 'photo', 'id')">
                                                            <i class="fas fa-trash me-1"></i> Delete Image
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <!-- Signature Upload Field -->
                                            <div class="col-md-6">
                                                <label class="form-label">Signature</label>
                                                <input type="file" name="signature" class="form-control" onchange="previewSignature(this)">
                                                <small class="text-muted">Recommended Size: 300x100 Pixels</small>
                                                <div class="mt-2" id="signaturePreview">
                                                    <?php if (getstaff('signature', $_REQUEST['banid']) != ''): ?>
                                                        <img src="<?php echo $fsitename; ?>images/staff/signatures/<?php echo getstaff('signature', $_REQUEST['banid']); ?>" class="image-preview">
                                                        <button type="button" class="btn btn-sm btn-danger" onclick="deleteimage('<?php echo getstaff('signature', $_REQUEST['banid']); ?>', '<?php echo $_REQUEST['banid']; ?>', 'staffs', '../../images/staff/signatures/', 'signature', 'id')">
                                                            <i class="fas fa-trash me-1"></i> Delete Signature
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label">Status</label>
                                                <select name="status" class="form-select">
                                                    <option value="1" <?php if(getstaff('status',$_REQUEST['banid'])=='1') echo 'selected'; ?>>Active</option>
                                                    <option value="0" <?php if(getstaff('status',$_REQUEST['banid'])=='0') echo 'selected'; ?>>Inactive</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-section">
                                        <h4><i class="fas fa-id-card"></i>Personal Information</h4>
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <label class="form-label required-field">Name</label>
                                                <input type="text" required name="name" class="form-control" value="<?php echo getstaff('name',$_REQUEST['banid']); ?>">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label required-field">Father's / Husband's Name</label>
                                                <input type="text" required name="father_name" class="form-control" value="<?php echo getstaff('father_name',$_REQUEST['banid']); ?>">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Mother's Name</label>
                                                <input type="text" required name="mother_name" class="form-control" value="<?php echo getstaff('mother_name',$_REQUEST['banid']); ?>">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label required-field">Sex</label>
                                                <select name="sex" class="form-select" required>
                                                    <option value="">Select</option>
                                                    <option value="Male" <?php if(getstaff('sex',$_REQUEST['banid'])=='Male') echo 'selected'; ?>>Male</option>
                                                    <option value="Female" <?php if(getstaff('sex',$_REQUEST['banid'])=='Female') echo 'selected'; ?>>Female</option>
                                                    <option value="Other" <?php if(getstaff('sex',$_REQUEST['banid'])=='Other') echo 'selected'; ?>>Other</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label required-field">Date of Birth</label>
                                                <input type="date" required name="dob" class="form-control" id="dob" value="<?php echo getstaff('dob',$_REQUEST['banid']); ?>" onchange="calculateAge()">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Age</label>
                                                <input type="number" name="age" class="form-control" id="age" value="<?php echo getstaff('age',$_REQUEST['banid']); ?>" readonly>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Mail id</label>
                                                <input type="text" name="mailed" class="form-control" value="<?php echo getstaff('mailed',$_REQUEST['banid']); ?>">
                                            </div>
                                            <div class="col-md-8">
                                                <label class="form-label">Marital Status</label>
                                                <div class="d-flex gap-4 align-items-center">
                                                    <div class="radio-group">
                                                        <div class="radio-item">
                                                            <input type="radio" class="form-check-input" id="married" name="marital-status" value="Married" <?php if(getstaff('marital-status',$_REQUEST['banid'])=='Married') echo 'checked'; ?>>
                                                            <label class="form-check-label" for="married">Married</label>
                                                        </div>
                                                        <div class="radio-item">
                                                            <input type="radio" class="form-check-input" id="unmarried" name="marital-status" value="Unmarried" <?php if(getstaff('marital-status',$_REQUEST['banid'])=='Unmarried') echo 'checked'; ?>>
                                                            <label class="form-check-label" for="unmarried">Unmarried</label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-section">
                                        <h4><i class="fas fa-briefcase"></i>Professional Information</h4>
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <label class="form-label">Education</label>
                                                <select name="education" class="form-select">
                                                    <option value="">Select</option>
                                                    <option value="High School" <?php if(getstaff('education',$_REQUEST['banid'])=='High School') echo 'selected'; ?>>High School</option>
                                                    <option value="Bachelor" <?php if(getstaff('education',$_REQUEST['banid'])=='Bachelor') echo 'selected'; ?>>Bachelor</option>
                                                    <option value="Master" <?php if(getstaff('education',$_REQUEST['banid'])=='Master') echo 'selected'; ?>>Master</option>
                                                    <option value="PhD" <?php if(getstaff('education',$_REQUEST['banid'])=='PhD') echo 'selected'; ?>>PhD</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Job</label>
                                                <select name="job" class="form-select">
                                                    <option value="">Select</option>
                                                    <option value="Government" <?php if(getstaff('job',$_REQUEST['banid'])=='Government') echo 'selected'; ?>>Government</option>
                                                    <option value="Private" <?php if(getstaff('job',$_REQUEST['banid'])=='Private') echo 'selected'; ?>>Private</option>
                                                    <option value="Business" <?php if(getstaff('job',$_REQUEST['banid'])=='Business') echo 'selected'; ?>>Business</option>
                                                    <option value="Other" <?php if(getstaff('job',$_REQUEST['banid'])=='Other') echo 'selected'; ?>>Other</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Experience</label>
                                                <select name="experience" class="form-select">
                                                    <option value="">Select</option>
                                                    <option value="0-1" <?php if(getstaff('experience',$_REQUEST['banid'])=='0-1') echo 'selected'; ?>>0-1 years</option>
                                                    <option value="1-3" <?php if(getstaff('experience',$_REQUEST['banid'])=='1-3') echo 'selected'; ?>>1-3 years</option>
                                                    <option value="3-5" <?php if(getstaff('experience',$_REQUEST['banid'])=='3-5') echo 'selected'; ?>>3-5 years</option>
                                                    <option value="5+" <?php if(getstaff('experience',$_REQUEST['banid'])=='5+') echo 'selected'; ?>>5+ years</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-section">
                                        <h4><i class="fas fa-users"></i>Community Information</h4>
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <label class="form-label">Mother Tongue</label>
                                                <select name="mother_tongue" class="form-select">
                                                    <option value="">Select</option>
                                                    <option value="Tamil" <?php if(getstaff('mother_tongue',$_REQUEST['banid'])=='Tamil') echo 'selected'; ?>>Tamil</option>
                                                    <option value="Hindi" <?php if(getstaff('mother_tongue',$_REQUEST['banid'])=='Hindi') echo 'selected'; ?>>Hindi</option>
                                                    <option value="English" <?php if(getstaff('mother_tongue',$_REQUEST['banid'])=='English') echo 'selected'; ?>>English</option>
                                                    <option value="Other" <?php if(getstaff('mother_tongue',$_REQUEST['banid'])=='Other') echo 'selected'; ?>>Other</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">State</label>
                                                <select name="state" id="state" class="form-select" onchange="loadDistricts(this.value)">
                                                    <option value="">Select State</option>
                                                    <?php 
                                                    $states = getStates(1); // 1 for India
                                                    foreach ($states as $state) {
                                                        $selected = ($current_state_id == $state['id']) ? 'selected' : '';
                                                        echo "<option value='{$state['id']}' $selected>{$state['name']}</option>";
                                                    }
                                                    ?>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">District</label>
                                                <select name="district" id="district" class="form-select" onchange="loadPincodes(this.value)">
                                                    <option value="">Select District</option>
                                                    <?php 
                                                    if ($current_state_id) {
                                                        $districts = getDistricts($current_state_id);
                                                        foreach ($districts as $district) {
                                                            $selected = ($current_district_id == $district['id']) ? 'selected' : '';
                                                            echo "<option value='{$district['id']}' $selected>{$district['name']}</option>";
                                                        }
                                                    }
                                                    ?>
                                                </select>
                                            </div>
                                            <div class="col-md-12">
                                                <label class="form-label">Block</label>
                                                <div class="radio-group">
                                                    <div class="radio-item">
                                                        <input class="form-check-input" type="radio" name="block" id="block1" value="Block1" <?php if(getstaff('block',$_REQUEST['banid'])=='Block1') echo 'checked'; ?>>
                                                        <label class="form-check-label" for="block1">Block 1</label>
                                                    </div>
                                                    <div class="radio-item">
                                                        <input class="form-check-input" type="radio" name="block" id="block2" value="Block2" <?php if(getstaff('block',$_REQUEST['banid'])=='Block2') echo 'checked'; ?>>
                                                        <label class="form-check-label" for="block2">Block 2</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-section">
                                        <h4><i class="fas fa-home"></i>Address Information</h4>
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <label class="form-label">Panchayat</label>
                                                <select name="panchayat" class="form-select">
                                                    <option value="">Select</option>
                                                    <option value="Panchayat1" <?php if(getstaff('panchayat',$_REQUEST['banid'])=='Panchayat1') echo 'selected'; ?>>Panchayat 1</option>
                                                    <option value="Panchayat2" <?php if(getstaff('panchayat',$_REQUEST['banid'])=='Panchayat2') echo 'selected'; ?>>Panchayat 2</option>
                                                    <option value="Panchayat3" <?php if(getstaff('panchayat',$_REQUEST['banid'])=='Panchayat3') echo 'selected'; ?>>Panchayat 3</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Village</label>
                                                <select name="village" class="form-select">
                                                    <option value="">Select</option>
                                                    <option value="Village1" <?php if(getstaff('village',$_REQUEST['banid'])=='Village1') echo 'selected'; ?>>Village 1</option>
                                                    <option value="Village2" <?php if(getstaff('village',$_REQUEST['banid'])=='Village2') echo 'selected'; ?>>Village 2</option>
                                                    <option value="Village3" <?php if(getstaff('village',$_REQUEST['banid'])=='Village3') echo 'selected'; ?>>Village 3</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Door Number</label>
                                                <input type="text" name="door_number" class="form-control" value="<?php echo getstaff('door_number',$_REQUEST['banid']); ?>">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Pin Code</label>
                                                <select name="pin_code" id="pincode" class="form-select">
                                                    <option value="">Select Pincode</option>
                                                    <?php 
                                                    if ($current_district_id) {
                                                        $pincodes = getPincodes($current_district_id);
                                                        foreach ($pincodes as $pincode) {
                                                            $selected = (getstaff('pin_code',$_REQUEST['banid']) == $pincode['pincode']) ? 'selected' : '';
                                                            echo "<option value='{$pincode['pincode']}' $selected>{$pincode['pincode']}</option>";
                                                        }
                                                    }
                                                    ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="navigation-buttons">
                                        <div></div>
                                        <button type="button" class="btn btn-next next-page-btn" data-current="1">
                                            Next <i class="fas fa-arrow-right ms-1"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <!-- Page 2 - Document Details -->
                                <div class="form-page" id="page-2">
                                    <div class="form-section">
                                        <h4><i class="fas fa-id-card"></i>Document Details</h4>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <div class="document-toggle">
                                                    <label class="form-label">Aadhar Card</label>
                                                    <div class="radio-group">
                                                        <div class="radio-item">
                                                            <input class="form-check-input aadhar-radio" type="radio" name="aadhar_card" id="aadhar_yes" value="Yes" <?php if(getstaff('aadhar_card',$_REQUEST['banid'])=='Yes') echo 'checked'; ?>>
                                                            <label class="form-check-label" for="aadhar_yes">Yes</label>
                                                        </div>
                                                        <div class="radio-item">
                                                            <input class="form-check-input aadhar-radio" type="radio" name="aadhar_card" id="aadhar_no" value="No" <?php if(getstaff('aadhar_card',$_REQUEST['banid'])=='No') echo 'checked'; ?>>
                                                            <label class="form-check-label" for="aadhar_no">No</label>
                                                        </div>
                                                    </div>
                                                    <div class="aadhar-details document-details" style="display:<?php echo (getstaff('aadhar_card',$_REQUEST['banid'])=='Yes') ? 'block' : 'none'; ?>">
                                                        <label class="form-label">Aadhar Card Number</label>
                                                        <input type="text" name="aadhar_number" class="form-control" value="<?php echo getstaff('aadhar_number',$_REQUEST['banid']); ?>">
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <div class="document-toggle">
                                                    <label class="form-label">PAN Card</label>
                                                    <div class="radio-group">
                                                        <div class="radio-item">
                                                            <input class="form-check-input pan-radio" type="radio" name="pan_card" id="pan_yes" value="Yes" <?php if(getstaff('pan_card',$_REQUEST['banid'])=='Yes') echo 'checked'; ?>>
                                                            <label class="form-check-label" for="pan_yes">Yes</label>
                                                        </div>
                                                        <div class="radio-item">
                                                            <input class="form-check-input pan-radio" type="radio" name="pan_card" id="pan_no" value="No" <?php if(getstaff('pan_card',$_REQUEST['banid'])=='No') echo 'checked'; ?>>
                                                            <label class="form-check-label" for="pan_no">No</label>
                                                        </div>
                                                    </div>
                                                    <div class="pan-details document-details" style="display:<?php echo (getstaff('pan_card',$_REQUEST['banid'])=='Yes') ? 'block' : 'none'; ?>">
                                                        <label class="form-label">PAN Card Number</label>
                                                        <input type="text" name="pan_number" class="form-control" value="<?php echo getstaff('pan_number',$_REQUEST['banid']); ?>">
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <div class="document-toggle">
                                                    <label class="form-label">Native Certificate</label>
                                                    <div class="radio-group">
                                                        <div class="radio-item">
                                                            <input class="form-check-input native-radio" type="radio" name="native_certificate" id="native_yes" value="Yes" <?php if(getstaff('native_certificate',$_REQUEST['banid'])=='Yes') echo 'checked'; ?>>
                                                            <label class="form-check-label" for="native_yes">Yes</label>
                                                        </div>
                                                        <div class="radio-item">
                                                            <input class="form-check-input native-radio" type="radio" name="native_certificate" id="native_no" value="No" <?php if(getstaff('native_certificate',$_REQUEST['banid'])=='No') echo 'checked'; ?>>
                                                            <label class="form-check-label" for="native_no">No</label>
                                                        </div>
                                                    </div>
                                                    <div class="native-details document-details" style="display:<?php echo (getstaff('native_certificate',$_REQUEST['banid'])=='Yes') ? 'block' : 'none'; ?>">
                                                        <label class="form-label">Native Certificate Number</label>
                                                        <input type="text" name="native_certificate_number" class="form-control" value="<?php echo getstaff('native_certificate_number',$_REQUEST['banid']); ?>">
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <div class="document-toggle">
                                                    <label class="form-label">Voter ID</label>
                                                    <div class="radio-group">
                                                        <div class="radio-item">
                                                            <input class="form-check-input voter-radio" type="radio" name="voter_id" id="voter_yes" value="Yes" <?php if(getstaff('voter_id',$_REQUEST['banid'])=='Yes') echo 'checked'; ?>>
                                                            <label class="form-check-label" for="voter_yes">Yes</label>
                                                        </div>
                                                        <div class="radio-item">
                                                            <input class="form-check-input voter-radio" type="radio" name="voter_id" id="voter_no" value="No" <?php if(getstaff('voter_id',$_REQUEST['banid'])=='No') echo 'checked'; ?>>
                                                            <label class="form-check-label" for="voter_no">No</label>
                                                        </div>
                                                    </div>
                                                    <div class="voter-details document-details" style="display:<?php echo (getstaff('voter_id',$_REQUEST['banid'])=='Yes') ? 'block' : 'none'; ?>">
                                                        <label class="form-label">Voter ID Number</label>
                                                        <input type="text" name="voter_id_number" class="form-control" value="<?php echo getstaff('voter_id_number',$_REQUEST['banid']); ?>">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-section">
                                        <h4><i class="fas fa-info-circle"></i>Additional Information</h4>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label">OAP</label>
                                                <div class="radio-group">
                                                    <div class="radio-item">
                                                        <input class="form-check-input" type="radio" name="oap" id="oap_yes" value="Yes" <?php if(getstaff('oap',$_REQUEST['banid'])=='Yes') echo 'checked'; ?>>
                                                        <label class="form-check-label" for="oap_yes">Yes</label>
                                                    </div>
                                                    <div class="radio-item">
                                                        <input class="form-check-input" type="radio" name="oap" id="oap_no" value="No" <?php if(getstaff('oap',$_REQUEST['banid'])=='No') echo 'checked'; ?>>
                                                        <label class="form-check-label" for="oap_no">No</label>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <label class="form-label">Widow</label>
                                                <div class="radio-group">
                                                    <div class="radio-item">
                                                        <input class="form-check-input" type="radio" name="widow" id="widow_yes" value="Yes" <?php if(getstaff('widow',$_REQUEST['banid'])=='Yes') echo 'checked'; ?>>
                                                        <label class="form-check-label" for="widow_yes">Yes</label>
                                                    </div>
                                                    <div class="radio-item">
                                                        <input class="form-check-input" type="radio" name="widow" id="widow_no" value="No" <?php if(getstaff('widow',$_REQUEST['banid'])=='No') echo 'checked'; ?>>
                                                        <label class="form-check-label" for="widow_no">No</label>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <label class="form-label">Checking</label>
                                                <div class="radio-group">
                                                    <div class="radio-item">
                                                        <input class="form-check-input" type="radio" name="checking" id="checking_yes" value="Yes" <?php if(getstaff('checking',$_REQUEST['banid'])=='Yes') echo 'checked'; ?>>
                                                        <label class="form-check-label" for="checking_yes">Yes</label>
                                                    </div>
                                                    <div class="radio-item">
                                                        <input class="form-check-input" type="radio" name="checking" id="checking_no" value="No" <?php if(getstaff('checking',$_REQUEST['banid'])=='No') echo 'checked'; ?>>
                                                        <label class="form-check-label" for="checking_no">No</label>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <div class="document-toggle">
                                                    <label class="form-label">CM INSURANCE</label>
                                                    <div class="radio-group">
                                                        <div class="radio-item">
                                                            <input class="form-check-input cminsurance-radio" type="radio" name="cm_insurance" id="cminsurance_yes" value="Yes" <?php if(getstaff('cm_insurance',$_REQUEST['banid'])=='Yes') echo 'checked'; ?>>
                                                            <label class="form-check-label" for="cminsurance_yes">Yes</label>
                                                        </div>
                                                        <div class="radio-item">
                                                            <input class="form-check-input cminsurance-radio" type="radio" name="cm_insurance" id="cminsurance_no" value="No" <?php if(getstaff('cm_insurance',$_REQUEST['banid'])=='No') echo 'checked'; ?>>
                                                            <label class="form-check-label" for="cminsurance_no">No</label>
                                                        </div>
                                                    </div>
                                                    <div class="cminsurance-details document-details" style="display:<?php echo (getstaff('cm_insurance',$_REQUEST['banid'])=='Yes') ? 'block' : 'none'; ?>">
                                                        <label class="form-label">CM Insurance Number</label>
                                                        <input type="text" name="cm_insurance_number" class="form-control" value="<?php echo getstaff('cm_insurance_number',$_REQUEST['banid']); ?>">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="navigation-buttons">
                                        <button type="button" class="btn btn-prev prev-page-btn" data-current="2">
                                            <i class="fas fa-arrow-left me-1"></i> Previous
                                        </button>
                                        <button type="button" class="btn btn-next next-page-btn" data-current="2">
                                            Next <i class="fas fa-arrow-right ms-1"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <!-- Page 3 - Medical & Loan Details -->
                                <div class="form-page" id="page-3">
                                    <div class="form-section">
                                        <h4><i class="fas fa-heartbeat"></i>Medical Information</h4>
                                        <div class="row g-3">
                                            <div class="col-md-12">
                                                <div class="document-toggle">
                                                    <label class="form-label">Medical Condition</label>
                                                    <div class="radio-group">
                                                        <div class="radio-item">
                                                            <input class="form-check-input medical-radio" type="radio" name="medical_condition" id="medical_yes" value="Yes" <?php if(getstaff('medical_condition',$_REQUEST['banid'])=='Yes') echo 'checked'; ?>>
                                                            <label class="form-check-label" for="medical_yes">Yes</label>
                                                        </div>
                                                        <div class="radio-item">
                                                            <input class="form-check-input medical-radio" type="radio" name="medical_condition" id="medical_no" value="No" <?php if(getstaff('medical_condition',$_REQUEST['banid'])=='No') echo 'checked'; ?>>
                                                            <label class="form-check-label" for="medical_no">No</label>
                                                        </div>
                                                    </div>
                                                    <div class="medical-details document-details" style="display:<?php echo (getstaff('medical_condition',$_REQUEST['banid'])=='Yes') ? 'block' : 'none'; ?>">
                                                        <label class="form-label">Medical Details</label>
                                                        <textarea name="medical_details" class="form-control" placeholder="Medical Details"><?php echo getstaff('medical_details',$_REQUEST['banid']); ?></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-section">
                                        <h4><i class="fas fa-hand-holding-usd"></i>Loan Information</h4>
                                        <div class="row g-3">
                                            <div class="col-md-12">
                                                <label class="form-label">Loan Type</label>
                                                <div class="checkbox-group">
                                                    <div class="checkbox-item">
                                                        <input class="form-check-input" type="checkbox" name="loan_type[]" id="credit_card" value="Credit Card" <?php if(strpos(getstaff('loan_type',$_REQUEST['banid']), 'Credit Card') !== false) echo 'checked'; ?>>
                                                        <label class="form-check-label" for="credit_card">Credit Card</label>
                                                    </div>
                                                    <div class="checkbox-item">p
                                                        <input class="form-check-input" type="checkbox" name="loan_type[]" id="housing_loan" value="Housing Loan" <?php if(strpos(getstaff('loan_type',$_REQUEST['banid']), 'Housing Loan') !== false) echo 'checked'; ?>>
                                                        <label class="form-check-label" for="housing_loan">Housing Loan</label>
                                                    </div>
                                                    <div class="checkbox-item">
                                                        <input class="form-check-input" type="checkbox" name="loan_type[]" id="business_loan" value="Business Loan" <?php if(strpos(getstaff('loan_type',$_REQUEST['banid']), 'Business Loan') !== false) echo 'checked'; ?>>
                                                        <label class="form-check-label" for="business_loan">Business Loan</label>
                                                    </div>
                                                    <div class="checkbox-item">
                                                        <input class="form-check-input" type="checkbox" name="loan_type[]" id="chit" value="Chit" <?php if(strpos(getstaff('loan_type',$_REQUEST['banid']), 'Chit') !== false) echo 'checked'; ?>>
                                                        <label class="form-check-label" for="chit">Chit</label>
                                                    </div>
                                                    <div class="checkbox-item">
                                                        <input class="form-check-input" type="checkbox" name="loan_type[]" id="jewel_loan" value="Jewel Loan" <?php if(strpos(getstaff('loan_type',$_REQUEST['banid']), 'Jewel Loan') !== false) echo 'checked'; ?>>
                                                        <label class="form-check-label" for="jewel_loan">Jewel Loan</label>
                                                    </div>
                                                    <div class="checkbox-item">
                                                        <input class="form-check-input" type="checkbox" name="loan_type[]" id="cibil_check" value="CIBIL Check" <?php if(strpos(getstaff('loan_type',$_REQUEST['banid']), 'CIBIL Check') !== false) echo 'checked'; ?>>
                                                        <label class="form-check-label" for="cibil_check">CIBIL Check</label>
                                                    </div>
                                                    <div class="checkbox-item">
                                                        <input class="form-check-input" type="checkbox" name="loan_type[]" id="bank_account" value="Bank Account Opening" <?php if(strpos(getstaff('loan_type',$_REQUEST['banid']), 'Bank Account Opening') !== false) echo 'checked'; ?>>
                                                        <label class="form-check-label" for="bank_account">Bank Account Opening</label>
                                                    </div>
                                                    <div class="checkbox-item">
                                                        <input class="form-check-input" type="checkbox" name="loan_type[]" id="emi_collection" value="EMI Loan Collection" <?php if(strpos(getstaff('loan_type',$_REQUEST['banid']), 'EMI Loan Collection') !== false) echo 'checked'; ?>>
                                                        <label class="form-check-label" for="emi_collection">EMI Loan Collection</label>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-12">
                                                <label class="form-label">Insurance</label>
                                                <div class="checkbox-group">
                                                    <div class="checkbox-item">
                                                        <input class="form-check-input" type="checkbox" name="insurance" id="insurance_yes" value="Yes" <?php if(getstaff('insurance',$_REQUEST['banid'])=='Yes') echo 'checked'; ?>>
                                                        <label class="form-check-label" for="insurance_yes">Yes</label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="navigation-buttons">
                                        <button type="button" class="btn btn-prev prev-page-btn" data-current="3">
                                            <i class="fas fa-arrow-left me-1"></i> Previous
                                        </button>
                                        <button type="button" class="btn btn-next next-page-btn" data-current="3">
                                            Next <i class="fas fa-arrow-right ms-1"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <!-- Page 4 - Salary & Business Details -->
                                <div class="form-page" id="page-4">
                                    <div class="form-section">
                                        <h4><i class="fas fa-money-bill-wave"></i>Salary Information</h4>
                                        <div class="row g-3">
                                            <?php
                                            // Salary components with labels and field names
                                            $salary_components = [
                                                'Basic Salary' => 'basic_salary',
                                                'HRA' => 'hra',
                                                'DA' => 'da',
                                                'Conveyance Allowance' => 'conveyance_allowance',
                                                'Medical Allowance' => 'medical_allowance',
                                                'Professional Tax' => 'professional_tax',
                                                'PF' => 'pf',
                                                'New Deduction' => 'new_deduction',
                                                'PF Number' => 'pf_number',
                                                'ESI Number' => 'esi_number',
                                                'Bank Name' => 'bank_name',
                                                'Account Number' => 'account_number',
                                                'IFSC Code' => 'ifsc_code'
                                            ];

                                            $count = 0; // Counter for managing columns

                                            foreach ($salary_components as $label => $field) {
                                                $value = getstaff($field, $_REQUEST['banid']);

                                                // Open a new row every 2 items
                                                if ($count % 2 == 0) {
                                                    echo "<div class='row g-3'>";
                                                }

                                                echo "<div class='col-md-6'>";
                                                echo "<label class='form-label'>{$label}</label>";
                                                echo "<input type='text' name='{$field}' class='form-control' value='{$value}'>";
                                                echo "</div>";

                                                // Close the row every 2 items
                                                if ($count % 2 == 1) {
                                                    echo "</div>";
                                                }

                                                $count++;
                                            }

                                            // Ensure the last row is closed properly if items are odd
                                            if ($count % 2 == 1) {
                                                echo "</div>";
                                            }
                                            ?>
                                        </div>
                                    </div>
                                    
                                    <div class="navigation-buttons">
                                        <button type="button" class="btn btn-prev prev-page-btn" data-current="4">
                                            <i class="fas fa-arrow-left me-1"></i> Previous
                                        </button>
                                        <button type="submit" name="submit" id="submit" class="btn btn-submit">
                                            <?php echo isset($_REQUEST['banid']) ? '<i class="fas fa-save me-1"></i> UPDATE' : '<i class="fas fa-paper-plane me-1"></i> SUBMIT'; ?>
                                        </button>
                                    </div>
                                </div>
                                
                                <?php if(isset($_REQUEST['banid'])): ?>
                                    <input type="hidden" name="banid" value="<?php echo $_REQUEST['banid']; ?>">
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- jQuery and Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script>
        // Image preview function
        function previewImage(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    $('#imagePreview').html('<img src="' + e.target.result + '" class="image-preview">');
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        // Delete image function
        function deleteimage(a, b, c, d, e, f) {
            $.ajax({
                type: "POST",
                url: "<?php echo $sitename; ?>config/functions_ajax.php",
                data: {image: a, id: b, table: c, path: d, images: e, pid: f},
                success: function (data) {
                    $('#imagePreview').html(data);
                }
            });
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

        // Load districts based on state selection
        function loadDistricts(stateId) {
            if (!stateId) {
                $('#district').html('<option value="">Select District</option>');
                $('#pincode').html('<option value="">Select Pincode</option>');
                return;
            }
            
            // Show loading indicator
            $('#district').html('<option value="">Loading districts...</option>');
            $('#district').prop('disabled', true);
            
            $.ajax({
                url: '<?php echo $sitename; ?>config/functions_ajax.php',
                type: 'POST',
                data: {
                    action: 'get_districts',
                    state_id: stateId
                },
                success: function(response) {
                    $('#district').html('<option value="">Select District</option>' + response);
                    $('#district').prop('disabled', false);
                    
                    // If in edit mode and we have a district to select
                    <?php if (isset($_REQUEST['banid']) && $current_district_id): ?>
                        $('#district').val('<?php echo $current_district_id; ?>');
                        loadPincodes('<?php echo $current_district_id; ?>');
                    <?php endif; ?>
                },
                error: function(xhr, status, error) {
                    console.error('Error loading districts:', error);
                    $('#district').html('<option value="">Error loading districts</option>');
                    $('#district').prop('disabled', false);
                }
            });
        }

        // Load pincodes based on district selection
        function loadPincodes(districtId) {
            if (!districtId) {
                $('#pincode').html('<option value="">Select Pincode</option>');
                return;
            }
            
            // Show loading indicator
            $('#pincode').html('<option value="">Loading pincodes...</option>');
            $('#pincode').prop('disabled', true);
            
            $.ajax({
                url: '<?php echo $sitename; ?>config/functions_ajax.php',
                type: 'POST',
                data: {
                    action: 'get_pincodes',
                    district_id: districtId
                },
                success: function(response) {
                    $('#pincode').html('<option value="">Select Pincode</option>' + response);
                    $('#pincode').prop('disabled', false);
                    
                    // If in edit mode and we have a pincode to select
                    <?php if (isset($_REQUEST['banid']) && getstaff('pin_code',$_REQUEST['banid'])): ?>
                        $('#pincode').val('<?php echo getstaff('pin_code',$_REQUEST['banid']); ?>');
                    <?php endif; ?>
                },
                error: function(xhr, status, error) {
                    console.error('Error loading pincodes:', error);
                    $('#pincode').html('<option value="">Error loading pincodes</option>');
                    $('#pincode').prop('disabled', false);
                }
            });
        }

        // Document ready function
        $(document).ready(function() {
            // Initialize page visibility
            $('.form-page').removeClass('active');
            $('#page-1').addClass('active');
            updateStepProgress(1);
            
            // Function to update step progress
            function updateStepProgress(currentPage) {
                $('.step').removeClass('active completed');
                
                $('.step').each(function(index) {
                    var stepPage = parseInt($(this).data('page'));
                    if (stepPage < currentPage) {
                        $(this).addClass('completed');
                    } else if (stepPage === currentPage) {
                        $(this).addClass('active');
                    }
                });
            }
            
            // Step click handler
            $('.step').click(function() {
                var page = $(this).data('page');
                showPage(page);
            });
            
            // Next button click handler
            $('.next-page-btn').click(function() {
                var currentPage = parseInt($(this).data('current'));
                if (validatePage(currentPage)) {
                    showPage(currentPage + 1);
                }
            });
            
            // Previous button click handler
            $('.prev-page-btn').click(function() {
                var currentPage = parseInt($(this).data('current'));
                showPage(currentPage - 1);
            });
            
            // Function to show a specific page
            function showPage(page) {
                // Validate page number
                if (page < 1 || page > 4) return;
                
                // Hide all pages
                $('.form-page').removeClass('active');
                
                // Show selected page
                $('#page-' + page).addClass('active');
                
                // Update step progress
                updateStepProgress(page);
                
                // Scroll to top of form
                $('html, body').animate({
                    scrollTop: $(".content-page").offset().top
                }, 200);
            }
            
            // Function to validate page before proceeding
            function validatePage(page) {
                var isValid = true;
                
                // Add validation logic for each page if needed
                if (page === 1) {
                    // Validate required fields on page 1
                    $('#page-1').find('[required]').each(function() {
                        if (!$(this).val()) {
                            $(this).addClass('is-invalid');
                            isValid = false;
                        } else {
                            $(this).removeClass('is-invalid');
                        }
                    });
                }
                
                return isValid;
            }
            
            // Toggle functions for radio buttons
            $('.aadhar-radio').change(function() {
                $('.aadhar-details').toggle($(this).val() === 'Yes');
            });
            
            $('.pan-radio').change(function() {
                $('.pan-details').toggle($(this).val() === 'Yes');
            });
            
            $('.native-radio').change(function() {
                $('.native-details').toggle($(this).val() === 'Yes');
            });
            
            $('.voter-radio').change(function() {
                $('.voter-details').toggle($(this).val() === 'Yes');
            });
            
            $('.cminsurance-radio').change(function() {
                $('.cminsurance-details').toggle($(this).val() === 'Yes');
            });
            
            $('.medical-radio').change(function() {
                $('.medical-details').toggle($(this).val() === 'Yes');
            });
            
            // Initialize toggle states based on current values
            if ($('#aadhar_yes').is(':checked')) $('.aadhar-details').show();
            if ($('#pan_yes').is(':checked')) $('.pan-details').show();
            if ($('#native_yes').is(':checked')) $('.native-details').show();
            if ($('#voter_yes').is(':checked')) $('.voter-details').show();
            if ($('#cminsurance_yes').is(':checked')) $('.cminsurance-details').show();
            if ($('#medical_yes').is(':checked')) $('.medical-details').show();
            
            // If in edit mode and state is selected, load districts
            <?php if (isset($_REQUEST['banid']) && $current_state_id): ?>
                loadDistricts('<?php echo $current_state_id; ?>');
            <?php endif; ?>
        });
    </script>
</body>
</html>

<?php include('../../require/footer.php'); ?>