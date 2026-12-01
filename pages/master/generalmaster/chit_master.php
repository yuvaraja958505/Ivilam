<?php
// File: chit_master.php
include('../../../config/config.inc.php');
include('../../../require/header.php');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if not logged in
if (!isset($_SESSION['usertypeid'])) {
    header("Location: /login.php");
    exit;
}

$current_user_id = $_SESSION['usertypeid'];

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// Add/Update Chit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Verify CSRF token
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            throw new Exception("Invalid CSRF token");
        }

        // Get and validate input data
        $chit_name = $_POST['chit_name'] ?? '';
        $chit_amount = (float)$_POST['chit_amount'];
        $no_of_members = (int)$_POST['no_of_members'];
        $no_of_months = (int)$_POST['no_of_months'];
        $start_month = $_POST['start_month'];
        $end_month = $_POST['end_month'];
        $month_values = $_POST['month_values'] ?? [];
        $month_values2 = $_POST['month_values2'] ?? [];
        $update_id = !empty($_POST['update_id']) ? (int)$_POST['update_id'] : null;

        // Validation
        if ($chit_amount <= 0 || $no_of_members <= 0 || $no_of_months <= 0) {
            throw new Exception("All values must be greater than zero");
        }
        if (empty($start_month) || empty($end_month)) {
            throw new Exception("Start and end dates are required");
        }

        // Convert dates to proper format
        $start_date = date('Y-m-d', strtotime($start_month . '-01'));
        $end_date = date('Y-m-d', strtotime($end_month . '-01'));

        // Validate date consistency
        $calculated_end = date('Y-m-d', strtotime($start_date . " + " . ($no_of_months - 1) . " months"));
        if ($end_date !== $calculated_end) {
            throw new Exception("End date does not match the number of months. Expected: " . date('M Y', strtotime($calculated_end)));
        }

        // Begin transaction
        $db->beginTransaction();

        try {
            if ($update_id) {
                // Update chit master
                $stmt = $db->prepare("UPDATE chit_master SET 
                                    chit_name = ?,
                                    chit_amount = ?, 
                                    no_of_members = ?, 
                                    no_of_months = ?, 
                                    start_month = ?, 
                                    end_month = ?
                                    WHERE id = ? AND created_by = ?");
                $stmt->execute([
                    $chit_name,
                    $chit_amount, 
                    $no_of_members, 
                    $no_of_months, 
                    $start_date, 
                    $end_date,
                    $update_id, 
                    $current_user_id
                ]);
                
                // Delete existing monthly records
                $db->prepare("DELETE FROM monthly_chit_master WHERE chit_master_id = ?")->execute([$update_id]);
            } else {
                // Insert chit master
                $stmt = $db->prepare("INSERT INTO chit_master 
                                    (chit_name, chit_amount, no_of_members, no_of_months, start_month, end_month, created_by) 
                                    VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $chit_name,
                    $chit_amount, 
                    $no_of_members, 
                    $no_of_months, 
                    $start_date, 
                    $end_date,
                    $current_user_id
                ]);
                $update_id = $db->lastInsertId();
            }

            // Insert monthly records with both values
            $current = new DateTime($start_date);
            $end = new DateTime($end_date);
            $monthStmt = $db->prepare("INSERT INTO monthly_chit_master 
                                      (chit_master_id, month_name, month_date, month_value, month_value2) 
                                      VALUES (?, ?, ?, ?, ?)");
            
            while ($current <= $end) {
                $monthName = $current->format('M Y');
                $monthDate = $current->format('Y-m-d');
                $monthValue = $month_values[$monthName] ?? 0;
                $monthValue2 = $month_values2[$monthName] ?? 0;
                
                $monthStmt->execute([
                    $update_id,
                    $monthName,
                    $monthDate,
                    $monthValue,
                    $monthValue2
                ]);
                
                $current->modify('+1 month');
            }

            // Commit transaction
            $db->commit();

            $_SESSION['message'] = "Chit " . ($update_id ? 'updated' : 'added') . " successfully";
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Delete Chit
if (isset($_GET['delete'])) {
    try {
        // Verify CSRF token
        if (!isset($_GET['csrf_token']) || $_GET['csrf_token'] !== $_SESSION['csrf_token']) {
            throw new Exception("Invalid CSRF token");
        }

        $delete_id = (int)$_GET['delete'];
        
        // Begin transaction
        $db->beginTransaction();
        
        try {
            // First delete related monthly records
            $db->prepare("DELETE FROM monthly_chit_master WHERE chit_master_id = ?")->execute([$delete_id]);
            
            // Then delete related member records
            $db->prepare("DELETE FROM chit_members WHERE chit_id = ?")->execute([$delete_id]);
            
            // Finally delete the chit master record
            $stmt = $db->prepare("DELETE FROM chit_master WHERE id = ? AND created_by = ?");
            $stmt->execute([$delete_id, $current_user_id]);
            
            // Commit transaction
            $db->commit();
            
            $_SESSION['message'] = "Chit deleted successfully";
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    } catch (Exception $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Fetch chits with their monthly data
try {
    $stmt = $db->prepare("SELECT cm.* FROM chit_master cm WHERE cm.created_by = ? ORDER BY cm.id DESC");
    $stmt->execute([$current_user_id]);
    $chits = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch monthly data for each chit
    foreach ($chits as &$chit) {
        $stmt = $db->prepare("SELECT * FROM monthly_chit_master WHERE chit_master_id = ? ORDER BY month_date");
        $stmt->execute([$chit['id']]);
        $chit['months'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate progress
        $startDt = new DateTime($chit['start_month']);
        $today = new DateTime();
        $todayFirst = new DateTime($today->format('Y-m-01'));
        
        if ($todayFirst < $startDt) {
            $months_passed = 0;
        } else {
            $interval = $startDt->diff($todayFirst);
            $months_passed = $interval->y * 12 + $interval->m;
            if ($months_passed > $chit['no_of_months']) {
                $months_passed = $chit['no_of_months'];
            }
        }
        $chit['progress'] = $chit['no_of_months'] > 0 ? min(100, round(($months_passed / $chit['no_of_months']) * 100)) : 0;
        $chit['months_passed'] = $months_passed;
    }
    unset($chit); // Break the reference
} catch (PDOException $e) {
    $chits = [];
    $_SESSION['error'] = "Failed to load chits: " . $e->getMessage();
}

// Edit data
$edit_data = [
    'id' => '', 
    'chit_name' => '',
    'chit_amount' => '', 
    'no_of_members' => '', 
    'no_of_months' => '', 
    'start_month' => '', 
    'end_month' => '',
    'months' => []
];
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    try {
        $stmt = $db->prepare("SELECT * FROM chit_master WHERE id = ? AND created_by = ?");
        $stmt->execute([$edit_id, $current_user_id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($data) {
            $edit_data = [
                'id' => $data['id'],
                'chit_name' => $data['chit_name'],
                'chit_amount' => $data['chit_amount'],
                'no_of_members' => $data['no_of_members'],
                'no_of_months' => $data['no_of_months'],
                'start_month' => date('Y-m', strtotime($data['start_month'])),
                'end_month' => date('Y-m', strtotime($data['end_month']))
            ];
            
            // Fetch monthly data for edit
            $stmt = $db->prepare("SELECT * FROM monthly_chit_master WHERE chit_master_id = ? ORDER BY month_date");
            $stmt->execute([$edit_id]);
            $edit_data['months'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Failed to load chit: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chit Master</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3f37c9;
            --success: #4cc9f0;
            --light: #f8f9fa;
            --dark: #212529;
        }
        
        body {
            background-color: #f5f7fb;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .card {
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: none;
            margin-bottom: 24px;
        }
        
        .card-header {
            border-radius: 12px 12px 0 0 !important;
            padding: 16px 24px;
            font-weight: 600;
        }
        
        .btn-primary {
            background-color: var(--primary);
            border-color: var(--primary);
        }
        
        .btn-primary:hover {
            background-color: var(--secondary);
            border-color: var(--secondary);
        }
        
        .btn-success {
            background-color: #06d6a0;
            border-color: #06d6a0;
        }
        
        .btn-outline-secondary {
            color: var(--dark);
            border-color: #ced4da;
        }
        
        .table thead th {
            background-color: #e9ecef;
            font-weight: 600;
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(67, 97, 238, 0.05);
        }
        
        .badge-light {
            background-color: #e9ecef;
            color: var(--dark);
            font-weight: 500;
        }
        
        .form-label {
            font-weight: 500;
            color: #495057;
        }
        
        .action-btns .btn {
            padding: 5px 10px;
            border-radius: 6px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #4361ee, #3a0ca3);
            color: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
        }
        
        .stat-card i {
            font-size: 2.5rem;
            opacity: 0.8;
        }
        
        .stat-card .number {
            font-size: 2rem;
            font-weight: 700;
            margin: 10px 0;
        }
        
        .stat-card .label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .progress {
            height: 8px;
            border-radius: 4px;
        }
        
        .chit-summary {
            background-color: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        
        .summary-item:last-child {
            border-bottom: none;
        }
        
        .summary-value {
            font-weight: 600;
            color: var(--primary);
        }

        .progress-row {
            background-color: #f8f9fa;
        }
        
        /* Month value input styles */
        .month-value-container {
            margin-top: 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            max-height: 300px;
            overflow-y: auto;
        }
        
        .month-value-header {
            display: flex;
            font-weight: 600;
            padding-bottom: 8px;
            border-bottom: 2px solid #dee2e6;
            margin-bottom: 8px;
            position: sticky;
            top: 0;
            background-color: #f8f9fa;
            z-index: 1;
        }
        
        .month-value-header .month-name {
            flex: 1;
            color: #495057;
        }
        
        .month-value-header .month-value-input {
            width: 120px;
            color: #495057;
            margin-left: 10px;
            text-align: center;
        }
        
        .month-value-row {
            display: flex;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #e9ecef;
        }
        
        .month-value-row:last-child {
            border-bottom: none;
        }
        
        .month-value-row .month-name {
            flex: 1;
            font-weight: 500;
        }
        
        .month-value-row .month-value-input {
            width: 120px;
            margin-left: 10px;
        }
        
        .month-value-row .month-value-input input {
            text-align: right;
            padding: 5px 10px;
            width: 100%;
        }
    </style>
</head>
<body>
<div class="content-page">
    <div class="content">
        <div class="container-fluid">
            <div class="container py-4">
                <!-- Display messages/errors -->
                <?php if (isset($_SESSION['message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?= htmlspecialchars($_SESSION['message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['message']); ?>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?= htmlspecialchars($_SESSION['error']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="mb-0">Chit Master</h2>
                    <div>
                        <span class="badge bg-light text-dark fs-6 p-2">Total Chits: <?= count($chits) ?></span>
                    </div>
                </div>

                <!-- Chit Form -->
                <div class="row">
                    <div class="col-lg-5">
                        <div class="card mb-4 shadow-sm">
                            <div class="card-header bg-primary text-white">
                                <i class="fas <?= $edit_data['id'] ? 'fa-edit' : 'fa-plus-circle' ?> me-2"></i>
                                <?= $edit_data['id'] ? 'Edit Chit' : 'Add New Chit' ?>
                            </div>
                            <div class="card-body">
                                <form method="POST" id="chitForm">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                    <input type="hidden" name="update_id" value="<?= htmlspecialchars($edit_data['id']) ?>">
                                    <div class="mb-3">
                                        <label class="form-label">Chit Name<span class="text-danger">*</span></label>
                                        <input type="text" name="chit_name" class="form-control form-control-lg" required placeholder="e.g. Monthly Savings B1"
                                            value="<?= htmlspecialchars($edit_data['chit_name']) ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Chit Amount (₹)<span class="text-danger">*</span></label>
                                        <input type="number" name="chit_amount" class="form-control form-control-lg" required min="1" step="0.01"
                                            value="<?= htmlspecialchars($edit_data['chit_amount']) ?>">
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">No. of Members<span class="text-danger">*</span></label>
                                            <input type="number" name="no_of_members" class="form-control" required min="1"
                                                value="<?= htmlspecialchars($edit_data['no_of_members']) ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">No. of Months<span class="text-danger">*</span></label>
                                            <input type="number" name="no_of_months" id="no_of_months" class="form-control" required min="1"
                                                value="<?= htmlspecialchars($edit_data['no_of_months']) ?>">
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Start Month<span class="text-danger">*</span></label>
                                            <input type="month" name="start_month" id="start_month" class="form-control" required
                                                value="<?= htmlspecialchars($edit_data['start_month']) ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">End Month<span class="text-danger">*</span></label>
                                            <input type="month" name="end_month" id="end_month" class="form-control" required readonly
                                                value="<?= htmlspecialchars($edit_data['end_month']) ?>">
                                        </div>
                                    </div>
                                    
                                    <!-- Month Values Section -->
                                    <div class="mb-3 month-value-container">
                                        <label class="form-label">Monthly Values</label>
                                        <div class="month-value-header">
                                            <span class="month-name">Month</span>
                                            <span class="month-value-input">Amount per month (₹)</span>
                                            <span class="month-value-input">Amount per person (₹)</span>
                                        </div>
                                        <div id="monthValuesContainer">
                                            <?php if ($edit_data['id']): ?>
                                                <?php foreach ($edit_data['months'] as $month): ?>
                                                    <div class="month-value-row">
                                                        <span class="month-name"><?= htmlspecialchars($month['month_name']) ?></span>
                                                        <div class="month-value-input">
                                                            <input type="number" name="month_values[<?= htmlspecialchars($month['month_name']) ?>]" 
                                                                   class="form-control form-control-sm" 
                                                                   value="<?= htmlspecialchars($month['month_value']) ?>">
                                                        </div>
                                                        <div class="month-value-input">
                                                            <input type="number" name="month_values2[<?= htmlspecialchars($month['month_name']) ?>]" 
                                                                   class="form-control form-control-sm" 
                                                                   value="<?= htmlspecialchars($month['month_value2'] ?? 0) ?>">
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between mt-4">
                                        <button type="submit" class="btn btn-success btn-lg">
                                            <i class="fas fa-save me-1"></i>
                                            <?= $edit_data['id'] ? 'Update' : 'Add' ?> Chit
                                        </button>
                                        <?php if ($edit_data['id']): ?>
                                            <a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn btn-outline-secondary btn-lg">
                                                <i class="fas fa-times me-1"></i> Cancel
                                            </a>
                                        <?php else: ?>
                                            <button type="reset" class="btn btn-outline-secondary btn-lg" id="resetFormBtn">
                                                <i class="fas fa-undo me-1"></i> Reset
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-7">
                        <!-- Chit List -->
                        <div class="card shadow-sm">
                            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-list me-2"></i>My Chits</span>
                                <span class="badge bg-light text-dark"><?= count($chits) ?> records</span>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th width="50">#</th>
                                                <th>Chit Name</th>
                                                <th>Amount (₹)</th>
                                                <th>Members</th>
                                                <th>Months</th>
                                                <th>Start Date</th>
                                                <th>End Date</th>
                                                <th width="120">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (!empty($chits)): ?>
                                                <?php foreach ($chits as $index => $row): 
                                                    $start = date('M Y', strtotime($row['start_month']));
                                                    $end = date('M Y', strtotime($row['end_month']));
                                                ?>
                                                    <tr>
                                                        <td><?= $index + 1 ?></td>
                                                        <td class="fw-bold"><?= htmlspecialchars($row['chit_name']) ?></td>
                                                        <td class="fw-bold">₹<?= number_format($row['chit_amount'], 2) ?></td>
                                                        <td><?= $row['no_of_members'] ?></td>
                                                        <td><?= $row['no_of_months'] ?></td>
                                                        <td><?= $start ?></td>
                                                        <td><?= $end ?></td>
                                                        <td class="action-btns">
                                                            <div class="btn-group btn-group-sm">
                                                                <a href="?edit=<?= $row['id'] ?>" class="btn btn-primary" title="Edit">
                                                                    <i class="fas fa-edit"></i>
                                                                </a>
                                                                <a href="?delete=<?= $row['id'] ?>&csrf_token=<?= $csrf_token ?>" class="btn btn-danger" title="Delete"
                                                                onclick="return confirm('Are you sure you want to delete this chit and all its associated members?')">
                                                                    <i class="fas fa-trash"></i>
                                                                </a>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="7" class="text-center text-muted py-4">
                                                        <i class="fas fa-info-circle fa-2x mb-3"></i>
                                                        <h5>No chits found</h5>
                                                        <p>Start by adding your first chit scheme</p>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const monthsInput = document.getElementById('no_of_months');
    const startMonthInput = document.getElementById('start_month');
    const endMonthInput = document.getElementById('end_month');
    const monthValuesContainer = document.getElementById('monthValuesContainer');
    const resetFormBtn = document.getElementById('resetFormBtn');
    
    // Store original month values when editing
    let originalMonthValues = {};
    let originalMonthValues2 = {};
    <?php if ($edit_data['id']): ?>
        <?php foreach ($edit_data['months'] as $month): ?>
            originalMonthValues['<?= $month['month_name'] ?>'] = <?= $month['month_value'] ?>;
            originalMonthValues2['<?= $month['month_name'] ?>'] = <?= $month['month_value2'] ?? 0 ?>;
        <?php endforeach; ?>
    <?php endif; ?>
    
    function calculateEndDate() {
        if (!startMonthInput.value || !monthsInput.value) {
            endMonthInput.value = '';
            return;
        }
        
        const startDate = new Date(startMonthInput.value + '-01');
        const months = parseInt(monthsInput.value);
        
        // Calculate end date
        const endDate = new Date(startDate);
        endDate.setMonth(endDate.getMonth() + months - 1);
        
        // Format end date for the input
        const endYear = endDate.getFullYear();
        const endMonth = (endDate.getMonth() + 1).toString().padStart(2, '0');
        endMonthInput.value = `${endYear}-${endMonth}`;
        
        return endDate;
    }
    
    function generateMonthInputs() {
        if (!startMonthInput.value || !monthsInput.value) {
            monthValuesContainer.innerHTML = '';
            return;
        }
        
        const endDate = calculateEndDate();
        const months = parseInt(monthsInput.value);
        
        // Generate month inputs
        monthValuesContainer.innerHTML = '';
        const current = new Date(startMonthInput.value + '-01');
        
        for (let i = 0; i < months; i++) {
            const monthName = current.toLocaleString('default', { month: 'short' });
            const year = current.getFullYear();
            const fullMonthName = `${monthName} ${year}`;
            
            // Use existing values if available, otherwise default to 0
            const monthValue = originalMonthValues[fullMonthName] !== undefined ? 
                              originalMonthValues[fullMonthName] : 0;
            const monthValue2 = originalMonthValues2[fullMonthName] !== undefined ? 
                              originalMonthValues2[fullMonthName] : 0;
            
            const row = document.createElement('div');
            row.className = 'month-value-row';
            row.innerHTML = `
                <span class="month-name">${fullMonthName}</span>
                <div class="month-value-input">
                    <input type="number" name="month_values[${fullMonthName}]" 
                           class="form-control form-control-sm" value="${monthValue}">
                </div>
                <div class="month-value-input">
                    <input type="number" name="month_values2[${fullMonthName}]" 
                           class="form-control form-control-sm" value="${monthValue2}">
                </div>
            `;
            
            monthValuesContainer.appendChild(row);
            
            // Move to next month
            current.setMonth(current.getMonth() + 1);
        }
    }
    
    // Add event listeners for end date calculation
    monthsInput.addEventListener('change', function() {
        calculateEndDate();
        generateMonthInputs();
    });
    
    monthsInput.addEventListener('input', function() {
        calculateEndDate();
        generateMonthInputs();
    });
    
    startMonthInput.addEventListener('change', function() {
        calculateEndDate();
        generateMonthInputs();
    });
    
    // Calculate on page load
    calculateEndDate();
    generateMonthInputs();
    
    // Reset form handler
    if (resetFormBtn) {
        resetFormBtn.addEventListener('click', function() {
            setTimeout(() => {
                monthValuesContainer.innerHTML = '';
                endMonthInput.value = '';
                originalMonthValues = {};
                originalMonthValues2 = {};
                calculateEndDate();
                generateMonthInputs();
            }, 0);
        });
    }
});
</script>

<?php include('../../../require/footer.php'); ?>