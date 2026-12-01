<?php
// public_form.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

 

try {
    // Include configuration files
    $configFile = realpath('../../config/config.inc.php');
    
    if (!file_exists($configFile)) {
        throw new Exception("Configuration file not found");
    }
    
    require_once($configFile);
    
    // Check if token exists
    if (!isset($_GET['token'])) {
        die("Invalid access. No token provided.");
    }
    
    $token = htmlspecialchars($_GET['token']);
    
    // Verify token
    $stmt = $db->prepare("SELECT user_id, expiry_date FROM form_links WHERE token = ? AND expiry_date > NOW() AND used = 0");
    $stmt->execute([$token]);
    $linkData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$linkData) {
        die("Invalid or expired link. Please request a new link.");
    }
    
    $userId = $linkData['user_id'];
    
    // Get user's vehicles for dropdown
    $stmt = $db->prepare("SELECT id, vehicle_name, vehicle_number FROM vehicle_master WHERE created_by = ? ORDER BY vehicle_name ASC");
    $stmt->execute([$userId]);
    $vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Process form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Validate and sanitize input
        $data = [
            'date' => isset($_POST['date']) ? htmlspecialchars($_POST['date']) : '',
            'vehicle_id' => isset($_POST['vehicle_id']) ? (int)$_POST['vehicle_id'] : 0,
            'start_km' => !empty($_POST['start_km']) ? (int)$_POST['start_km'] : null,
            'end_km' => !empty($_POST['end_km']) ? (int)$_POST['end_km'] : null,
            'start_time' => isset($_POST['start_time']) ? htmlspecialchars($_POST['start_time']) : null,
            'end_time' => isset($_POST['end_time']) ? htmlspecialchars($_POST['end_time']) : null,
            'expense' => isset($_POST['expense']) ? htmlspecialchars($_POST['expense']) : null,
            'amount' => !empty($_POST['amount']) ? (float)$_POST['amount'] : null,
            'driver_name' => isset($_POST['driver_name']) ? htmlspecialchars($_POST['driver_name']) : null,
            'driver_mobile' => isset($_POST['driver_mobile']) ? htmlspecialchars($_POST['driver_mobile']) : null,
            'purpose' => isset($_POST['purpose']) ? htmlspecialchars($_POST['purpose']) : null,
            'remark' => isset($_POST['remark']) ? htmlspecialchars($_POST['remark']) : null,
            'created_by' => $userId
        ];
        
        // Validate required fields
        if (empty($data['date']) || empty($data['vehicle_id'])) {
            $error = "Date and Vehicle are required fields";
        } else {
            // Insert record
            $stmt = $db->prepare("INSERT INTO travel_application 
                (date, vehicle_id, start_km, end_km, start_time, end_time, 
                expense, amount, driver_name, driver_mobile, purpose, remark, created_by) 
                VALUES 
                (:date, :vehicle_id, :start_km, :end_km, :start_time, :end_time, 
                :expense, :amount, :driver_name, :driver_mobile, :purpose, :remark, :created_by)");
            
            if ($stmt->execute($data)) {
                // Mark token as used
                $updateStmt = $db->prepare("UPDATE form_links SET used = 1, used_at = NOW() WHERE token = ?");
                $updateStmt->execute([$token]);
                
                $success = "Travel application submitted successfully! Thank you.";
                $submitted = true;
            } else {
                $error = "Failed to submit application. Please try again.";
            }
        }
    }
    
} catch (Exception $e) {
    die("System error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Travel Application Form</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .required:after {
            content: " *";
            color: red;
        }
        body {
            background-color: #f8f9fa;
        }
        .form-container {
            max-width: 800px;
            margin: 40px auto;
            padding: 30px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        .logo h2 {
            color: #0d6efd;
        }
        .expiry-notice {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <div class="logo">
            <h2><i class="fas fa-car me-2"></i> Travel Application Form</h2>
            <p class="text-muted">Please fill out the travel application form below</p>
        </div>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success text-center">
                <h4><i class="fas fa-check-circle me-2"></i> Success!</h4>
                <p><?= $success ?></p>
                <p class="mt-3">
                    <a href="public_form.php?token=<?= $token ?>" class="btn btn-primary">
                        <i class="fas fa-plus me-1"></i> Submit Another Application
                    </a>
                </p>
            </div>
        <?php elseif (!isset($submitted)): ?>
            
            <div class="expiry-notice">
                <i class="fas fa-clock me-2"></i>
                This link expires on: <strong><?= date('M d, Y h:i A', strtotime($linkData['expiry_date'])) ?></strong>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i> <?= $error ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" id="travelForm">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label required">Date</label>
                        <input type="date" name="date" class="form-control" 
                               value="<?= date('Y-m-d') ?>" required max="<?= date('Y-m-d') ?>">
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label required">Vehicle</label>
                        <select name="vehicle_id" class="form-select" required>
                            <option value="">Select Vehicle</option>
                            <?php foreach ($vehicles as $v): ?>
                                <option value="<?= $v['id'] ?>">
                                    <?= htmlspecialchars($v['vehicle_name']) ?> - <?= htmlspecialchars($v['vehicle_number']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label">Start KM</label>
                        <input type="number" name="start_km" class="form-control" min="0">
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label">End KM</label>
                        <input type="number" name="end_km" class="form-control" min="0">
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label">Start Time</label>
                        <input type="time" name="start_time" class="form-control">
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label">End Time</label>
                        <input type="time" name="end_time" class="form-control">
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label">Expense Type</label>
                        <input type="text" name="expense" class="form-control" placeholder="e.g., Fuel, Maintenance">
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label">Amount (₹)</label>
                        <input type="number" step="0.01" name="amount" class="form-control" min="0">
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label">Driver Name</label>
                        <input type="text" name="driver_name" class="form-control">
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label">Driver Mobile</label>
                        <input type="tel" name="driver_mobile" class="form-control" pattern="[0-9]{10}">
                    </div>
                    
                    <div class="col-12">
                        <label class="form-label">Purpose of Journey</label>
                        <textarea name="purpose" class="form-control" rows="3" placeholder="Describe the purpose of the journey"></textarea>
                    </div>
                    
                    <div class="col-12">
                        <label class="form-label">Remarks</label>
                        <textarea name="remark" class="form-control" rows="2" placeholder="Any additional remarks"></textarea>
                    </div>
                </div>
                
                <div class="text-center mt-4">
                    <button type="submit" class="btn btn-success btn-lg">
                        <i class="fas fa-paper-plane me-2"></i> Submit Application
                    </button>
                </div>
            </form>
            
        <?php endif; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set today's date as default
        document.addEventListener('DOMContentLoaded', function() {
            const dateInput = document.querySelector('input[name="date"]');
            if (dateInput && !dateInput.value) {
                dateInput.value = '<?= date("Y-m-d") ?>';
            }
        });
    </script>
</body>
</html>