<?php
// Enable error reporting at the very top
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$configFile = __DIR__ . '/../../config/config.inc.php';
$headerFile = __DIR__ . '/../../require/header.php';

if (!file_exists($configFile)) {
    die(json_encode(['success' => false, 'message' => "Configuration file not found: " . $configFile]));
}
if (!file_exists($headerFile)) {
    die(json_encode(['success' => false, 'message' => "Header file not found: " . $headerFile]));
}

require_once($configFile);

// Handle Excel Export before including header
if (isset($_GET['export_excel'])) {
    try {
        // Fetch all objectives first
        $objectives = $db->query("SELECT id, objective_name FROM objective_master ORDER BY objective_name")->fetchAll(PDO::FETCH_ASSOC);
        
        // Fetch all customers for export (without pagination or search filter)
        $exportCustomerQuery = "SELECT id, name, mobile_no FROM customer ORDER BY name";
        
        $exportStmt = $db->prepare($exportCustomerQuery);
        $exportStmt->execute();
        $exportCustomers = $exportStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Fetch assignments and status for export
        $exportAssignments = [];
        $exportAssignmentStmt = $db->query("SELECT cust_id, object_id FROM customer_objective");
        while ($row = $exportAssignmentStmt->fetch(PDO::FETCH_ASSOC)) {
            $exportAssignments[$row['cust_id']][$row['object_id']] = 'Yes';
        }
        
        $exportStatus = [];
        $exportStatusStmt = $db->query("SELECT cust_id, status, complete, target, remark FROM customer_objective_status");
        while ($row = $exportStatusStmt->fetch(PDO::FETCH_ASSOC)) {
            $exportStatus[$row['cust_id']] = $row;
        }
        
        // Set headers for CSV download
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment;filename="customer_objectives_' . date('Y-m-d') . '.csv"');
        header('Cache-Control: max-age=0');
        
        // Open output stream
        $output = fopen('php://output', 'w');
        
        // Header row
        $headerRow = ['Customer Name', 'Customer ID', 'Mobile No'];
        foreach ($objectives as $obj) {
            $headerRow[] = $obj['objective_name'];
        }
        $headerRow = array_merge($headerRow, ['Status', 'Complete Date', 'Target Date', 'Remarks']);
        fputcsv($output, $headerRow);
        
        // Data rows
        foreach ($exportCustomers as $cust) {
            $row = [
                $cust['name'],
                $cust['id'],
                $cust['mobile_no']
            ];
            
            // Objective assignments
            foreach ($objectives as $obj) {
                $assigned = isset($exportAssignments[$cust['id']][$obj['id']]) ? 'Yes' : 'No';
                $row[] = $assigned;
            }
            
            // Status information
            $statusInfo = $exportStatus[$cust['id']] ?? [];
            $row = array_merge($row, [
                $statusInfo['status'] ?? '',
                $statusInfo['complete'] ?? '',
                $statusInfo['target'] ?? '',
                $statusInfo['remark'] ?? ''
            ]);
            
            fputcsv($output, $row);
        }
        
        fclose($output);
        exit();
        
    } catch (Exception $e) {
        die("Error generating CSV file: " . $e->getMessage());
    }
}

require_once($headerFile);

// Handle AJAX requests for objective assignments
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_request'])) {
    ob_clean(); // Clear any previous output
    header('Content-Type: application/json');
    
    try {
        if (isset($_POST['customer_id']) && isset($_POST['objective_id']) && isset($_POST['action'])) {
            $customerId = (int)$_POST['customer_id'];
            $objectiveId = (int)$_POST['objective_id'];
            $action = $_POST['action'];
            
            if ($action === 'assign') {
                // Check if assignment already exists
                $checkStmt = $db->prepare("SELECT COUNT(*) FROM customer_objective WHERE cust_id = ? AND object_id = ?");
                $checkStmt->execute([$customerId, $objectiveId]);
                
                if ($checkStmt->fetchColumn() == 0) {
                    $stmt = $db->prepare("INSERT INTO customer_objective (cust_id, object_id) VALUES (?, ?)");
                    $stmt->execute([$customerId, $objectiveId]);
                }
            } elseif ($action === 'unassign') {
                $stmt = $db->prepare("DELETE FROM customer_objective WHERE cust_id = ? AND object_id = ?");
                $stmt->execute([$customerId, $objectiveId]);
            }
            
            echo json_encode(['success' => true]);
            exit();
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit();
    }
    
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

// Handle AJAX requests for telecalling assignments
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['telecalling_action'])) {
    ob_clean(); // Clear any previous output
    header('Content-Type: application/json');

    try {
        if (isset($_POST['customer_id']) && isset($_POST['action'])) {
            $customerId = (int)$_POST['customer_id'];
            $action = $_POST['action']; // 'add' or 'remove'

            if ($action === 'add') {
                $stmt = $db->prepare("INSERT IGNORE INTO customer_telecalling (cust_id) VALUES (?)");
                $stmt->execute([$customerId]);
            } elseif ($action === 'remove') {
                $stmt = $db->prepare("DELETE FROM customer_telecalling WHERE cust_id = ?");
                $stmt->execute([$customerId]);
            }

            echo json_encode(['success' => true]);
            exit();
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit();
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Add new objective
        if (isset($_POST['add_objective'])) {
            $objective = trim($_POST['new_objective']);
            if (!empty($objective)) {
                $stmt = $db->prepare("INSERT INTO objective_master (objective_name) VALUES (?)");
                $stmt->execute([$objective]);
                $success = "Objective added successfully!";
                header("Location: ".$_SERVER['REQUEST_URI']);
                exit();
            }
        }
        
        // Handle status updates
        if (isset($_POST['update_status'])) {
            if (isset($_POST['status'])) {
                foreach ($_POST['status'] as $customerId => $statusData) {
                    $customerId = (int)$customerId;
                    $status = $statusData['status'] ?? null;
                    $completeDate = !empty($statusData['complete_date']) ? $statusData['complete_date'] : null;
                    $targetDate = $statusData['target_date'];
                    $remark = $statusData['remark'];
                    
                    if (empty($targetDate)) {
                        throw new Exception("Target date is required for all customers");
                    }

                    $checkStmt = $db->prepare("SELECT id FROM customer_objective_status WHERE cust_id = ?");
                    $checkStmt->execute([$customerId]);
                    
                    if ($checkStmt->rowCount() > 0) {
                        $updateStmt = $db->prepare("UPDATE customer_objective_status 
                                                  SET status = ?, complete = ?, target = ?, remark = ? 
                                                  WHERE cust_id = ?");
                        $updateStmt->execute([$status, $completeDate, $targetDate, $remark, $customerId]);
                    } else {
                        $insertStmt = $db->prepare("INSERT INTO customer_objective_status 
                                                  (cust_id, status, complete, target, remark) 
                                                  VALUES (?, ?, ?, ?, ?)");
                        $insertStmt->execute([$customerId, $status, $completeDate, $targetDate, $remark]);
                    }
                }
                $success = "Status updates saved successfully!";
                header("Location: ".$_SERVER['REQUEST_URI']);
                exit();
            }
        }
        
        // Handle customer deletion
        if (isset($_POST['delete_customer'])) {
            $customerId = (int)$_POST['customer_id'];
            
            try {
                // Start transaction
                $db->beginTransaction();
                
                // Delete from related tables first
                $db->prepare("DELETE FROM customer_objective WHERE cust_id = ?")->execute([$customerId]);
                $db->prepare("DELETE FROM customer_objective_status WHERE cust_id = ?")->execute([$customerId]);
                
                // Delete the customer
                $deleteStmt = $db->prepare("DELETE FROM customer WHERE id = ?");
                $deleteStmt->execute([$customerId]);
                
                if ($deleteStmt->rowCount() > 0) {
                    $db->commit();
                    $success = "Customer deleted successfully!";
                } else {
                    throw new Exception("Customer not found or already deleted.");
                }
            } catch (Exception $e) {
                $db->rollBack();
                $error = "Error deleting customer: " . $e->getMessage();
            }
            
            header("Location: ".$_SERVER['REQUEST_URI']);
            exit();
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Handle objective deletion
if (isset($_GET['delete_objective'])) {
    try {
        $objectiveId = (int)$_GET['delete_objective'];
        
        // Check if objective is assigned to any customers
        $checkStmt = $db->prepare("SELECT COUNT(*) FROM customer_objective WHERE object_id = ?");
        $checkStmt->execute([$objectiveId]);
        $count = $checkStmt->fetchColumn();
        
        if ($count > 0) {
            $error = "Cannot delete objective because it is assigned to one or more customers.";
        } else {
            $deleteStmt = $db->prepare("DELETE FROM objective_master WHERE id = ?");
            $deleteStmt->execute([$objectiveId]);
            
            if ($deleteStmt->rowCount() > 0) {
                $success = "Objective deleted successfully!";
                header("Location: ".strtok($_SERVER['REQUEST_URI'], '?'));
                exit();
            } else {
                $error = "Objective not found or already deleted.";
            }
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Fetch all objectives
$objectives = $db->query("SELECT id, objective_name FROM objective_master ORDER BY objective_name")->fetchAll(PDO::FETCH_ASSOC);

// Pagination and search for customers
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';

// Calculate offset
$offset = ($page - 1) * $perPage;

// Build customer query with search - Updated to include mobile_no
$customerQuery = "SELECT SQL_CALC_FOUND_ROWS id, name, mobile_no FROM customer";
$countQuery = "SELECT COUNT(*) FROM customer";

if (!empty($searchTerm)) {
    $customerQuery .= " WHERE name LIKE :search OR mobile_no LIKE :search";
    $countQuery .= " WHERE name LIKE :search OR mobile_no LIKE :search";
}

$customerQuery .= " ORDER BY name LIMIT :limit OFFSET :offset";

// Prepare and execute customer query
$customerStmt = $db->prepare($customerQuery);
$countStmt = $db->prepare($countQuery);

if (!empty($searchTerm)) {
    $searchParam = "%$searchTerm%";
    $customerStmt->bindValue(':search', $searchParam, PDO::PARAM_STR);
    $countStmt->bindValue(':search', $searchParam, PDO::PARAM_STR);
}

$customerStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$customerStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$customerStmt->execute();

$customers = $customerStmt->fetchAll(PDO::FETCH_ASSOC);

// Get total number of customers
if (!empty($searchTerm)) {
    $countStmt->execute();
    $totalCustomers = $countStmt->fetchColumn();
} else {
    $totalCustomers = $db->query("SELECT COUNT(*) FROM customer")->fetchColumn();
}

// Calculate total pages
$totalPages = ceil($totalCustomers / $perPage);

// Fetch assignments
$customerObjectives = [];
$assignmentStmt = $db->query("SELECT cust_id, object_id FROM customer_objective");
while ($row = $assignmentStmt->fetch(PDO::FETCH_ASSOC)) {
    $customerObjectives[$row['cust_id']][$row['object_id']] = true;
}

// Fetch telecalling status
$telecallingStatus = [];
$telecallingStmt = $db->query("SELECT cust_id FROM customer_telecalling");
while ($row = $telecallingStmt->fetch(PDO::FETCH_ASSOC)) {
    $telecallingStatus[$row['cust_id']] = true;
}

// Fetch status data
$customerStatus = [];
$statusStmt = $db->query("SELECT cust_id, status, complete, target, remark FROM customer_objective_status");
while ($row = $statusStmt->fetch(PDO::FETCH_ASSOC)) {
    $customerStatus[$row['cust_id']] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Objectives Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <style>
        .card {
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .card-header {
            background-color: #2c3e50;
            color: white;
            border-radius: 8px 8px 0 0 !important;
            padding: 15px 20px;
        }
        .table-responsive {
            overflow-x: auto;
        }
        .fixed-column {
            position: sticky;
            left: 0;
            background: white;
            z-index: 2;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
            min-width: 150px;
        }
        .fixed-column-2 {
            position: sticky;
            left: 150px; /* Adjust based on first column width */
            background: white;
            z-index: 2;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
            min-width: 100px;
        }
        .fixed-column-3 {
            position: sticky;
            left: 250px; /* Adjust based on first two columns width */
            background: white;
            z-index: 2;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
            min-width: 120px;
        }
        
        /* Mobile Responsive Adjustments */
        @media (max-width: 768px) {
            .fixed-column, 
            .fixed-column-2, 
            .fixed-column-3 {
                position: static !important;
                box-shadow: none !important;
                width: auto !important;
                min-width: auto !important;
            }
            .card-header {
                flex-direction: column;
                align-items: flex-start !important;
                gap: 10px;
            }
            .card-header div {
                width: 100%;
                display: flex;
                gap: 5px;
            }
            .btn-success {
                width: 100%;
            }
            .search-form {
                max-width: 100%;
            }
        }
        .objective-checkbox {
            display: block;
            width: 100%;
            height: 100%;
            min-height: 60px;
            position: relative;
        }
        .objective-checkbox input {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }
        .status-header {
            background-color: #2c3e50;
            color: white;
            min-width: 150px;
        }
        .customer-id-header, .mobile-header {
            background-color: white;
            color: #2c3e50;
            font-weight: 600;
            min-width: 120px;
            border-bottom: 2px solid #dee2e6;
        }
        .status-input {
            width: 100%;
            border: 1px solid #ddd;
            padding: 8px;
            border-radius: 4px;
        }
        .status-input:focus {
            outline: none;
            border-color: #86b7fe;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }
        .btn-save {
            min-width: 100px;
        }
        .loading-spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
            margin-right: 8px;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        .is-invalid {
            border-color: #dc3545;
        }
        .invalid-feedback {
            color: #dc3545;
            font-size: 0.875em;
        }
        .status-badge {
            font-size: 0.8rem;
            padding: 5px 8px;
            border-radius: 4px;
        }
        .status-not-started {
            background-color: #f8f9fa;
            color: #6c757d;
            border: 1px solid #dee2e6;
        }
        .status-in-progress {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }
        .status-completed {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .status-on-hold {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .pagination {
            margin: 20px 0;
        }
        .search-form {
            max-width: 300px;
            margin-bottom: 20px;
        }
        .table-container {
            max-height: 70vh;
            overflow-y: auto;
        }
        .customer-id-cell, .mobile-cell {
            font-weight: 500;
            background-color: #f8f9fa;
        }
    </style>
</head>
<body>
<div class="content-page">
    <div class="content container-fluid" style="min-height: 85vh;">
    <?php if (!empty($success)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h2 class="mb-0">Customer Objectives</h2>
            <div>
                <button type="button" class="btn btn-success me-2" id="exportExcelBtn">
                    <i class="bi bi-file-earmark-excel"></i> Export to Excel
                </button>
                <!--<button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addObjectiveModal">-->
                <!--    <i class="bi bi-plus-circle"></i> Add New Objective-->
                <!--</button>-->
            </div>
        </div>
        <div class="card-body">
            <!-- Search Form -->
            <form method="GET" class="search-form">
                <div class="input-group">
                    <input type="text" name="search" class="form-control" placeholder="Search customers or mobile..." 
                           value="<?= htmlspecialchars($searchTerm) ?>">
                    <button class="btn btn-outline-secondary" type="submit">
                        <i class="bi bi-search"></i>
                    </button>
                    <?php if (!empty($searchTerm)): ?>
                        <a href="?" class="btn btn-outline-danger">
                            <i class="bi bi-x-circle"></i> Clear
                        </a>
                    <?php endif; ?>
                </div>
            </form>

            <!-- Pagination Controls (Top) -->
            <?php if ($totalPages > 1): ?>
            <nav>
                <ul class="pagination justify-content-center flex-wrap">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $page-1 ?><?= !empty($searchTerm) ? '&search='.urlencode($searchTerm) : '' ?>">Previous</a>
                    </li>
                    
                    <?php
                    $delta = 2; // Number of pages to show before and after current page
                    $left = $page - $delta;
                    $right = $page + $delta + 1;
                    $range = [];
                    $rangeWithDots = [];
                    $l = null;

                    for ($i = 1; $i <= $totalPages; $i++) {
                        if ($i == 1 || $i == $totalPages || ($i >= $left && $i < $right)) {
                            $range[] = $i;
                        }
                    }

                    foreach ($range as $i) {
                        if ($l) {
                            if ($i - $l === 2) {
                                $rangeWithDots[] = $l + 1;
                            } elseif ($i - $l !== 1) {
                                $rangeWithDots[] = '...';
                            }
                        }
                        $rangeWithDots[] = $i;
                        $l = $i;
                    }

                    foreach ($rangeWithDots as $i): 
                        if ($i === '...'): ?>
                            <li class="page-item disabled"><span class="page-link">...</span></li>
                        <?php else: ?>
                            <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?><?= !empty($searchTerm) ? '&search='.urlencode($searchTerm) : '' ?>"><?= $i ?></a>
                            </li>
                        <?php endif;
                    endforeach; ?>
                    
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $page+1 ?><?= !empty($searchTerm) ? '&search='.urlencode($searchTerm) : '' ?>">Next</a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th class="fixed-column">Customer</th>
                            <th class="fixed-column-2 customer-id-header">Customer ID</th>
                            <th class="fixed-column-3 mobile-header">Mobile No</th>
                            <?php foreach ($objectives as $obj): ?>
                                <th>
                                    <?= htmlspecialchars($obj['objective_name']) ?>
                                    <!--<a href="?delete_objective=<?= $obj['id'] ?>" class="btn btn-sm btn-danger float-end" -->
                                    <!--   onclick="return confirm('Are you sure you want to delete this objective?')" -->
                                    <!--   title="Delete Objective">-->
                                    <!--    <i class="bi bi-trash"></i>-->
                                    <!--</a>-->
                                </th>
                            <?php endforeach; ?>
                            <th class="status-header">Status</th>
                            <th class="status-header">Complete Date</th>
                            <th class="status-header">Target Date</th>
                            <th class="status-header">Remarks</th>
                            <th class="status-header">Telecalling</th>
                            <th class="status-header">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($customers) > 0): ?>
                            <?php foreach ($customers as $cust): ?>
                                <?php 
                                    $currentStatus = $customerStatus[$cust['id']]['status'] ?? '';
                                    $statusClass = '';
                                    switch($currentStatus) {
                                        case 'Not Started': $statusClass = 'status-not-started'; break;
                                        case 'In Progress': $statusClass = 'status-in-progress'; break;
                                        case 'Completed': $statusClass = 'status-completed'; break;
                                        case 'On Hold': $statusClass = 'status-on-hold'; break;
                                        default: $statusClass = 'status-not-started';
                                    }
                                ?>
                                <tr>
                                    <td class="fixed-column fw-bold"><?= htmlspecialchars($cust['name']) ?></td>
                                    <td class="fixed-column-2 customer-id-cell"><?= htmlspecialchars($cust['id']) ?></td>
                                    <td class="fixed-column-3 mobile-cell"><?= htmlspecialchars($cust['mobile_no']) ?></td>
                                    <?php foreach ($objectives as $obj): ?>
                                        <td>
                                            <label class="objective-checkbox">
                                                <input type="checkbox" 
                                                       class="objective-assignment"
                                                       data-customer="<?= $cust['id'] ?>" 
                                                       data-objective="<?= $obj['id'] ?>"
                                                       <?= isset($customerObjectives[$cust['id']][$obj['id']]) ? 'checked' : '' ?>>
                                                <span class="loading-spinner"></span>
                                            </label>
                                        </td>
                                    <?php endforeach; ?>
                                    <td>
                                        <select class="status-input form-select <?= $statusClass ?>" 
                                                name="status[<?= $cust['id'] ?>][status]"
                                                onchange="this.className='status-input form-select ' + this.options[this.selectedIndex].className">
                                            <option value="Not Started" class="status-not-started" <?= $currentStatus === 'Not Started' ? 'selected' : '' ?>>Not Started</option>
                                            <option value="In Progress" class="status-in-progress" <?= $currentStatus === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                                            <option value="Completed" class="status-completed" <?= $currentStatus === 'Completed' ? 'selected' : '' ?>>Completed</option>
                                            <option value="On Hold" class="status-on-hold" <?= $currentStatus === 'On Hold' ? 'selected' : '' ?>>On Hold</option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="date" class="status-input" 
                                               name="status[<?= $cust['id'] ?>][complete_date]" 
                                               value="<?= isset($customerStatus[$cust['id']]['complete']) ? htmlspecialchars($customerStatus[$cust['id']]['complete']) : '' ?>">
                                    </td>
                                    <td>
                                        <input type="date" class="status-input" 
                                               name="status[<?= $cust['id'] ?>][target_date]" 
                                               value="<?= isset($customerStatus[$cust['id']]['target']) ? htmlspecialchars($customerStatus[$cust['id']]['target']) : '' ?>" 
                                               required>
                                        <div class="invalid-feedback">Target date is required</div>
                                    </td>
                                    <td>
                                        <input type="text" class="status-input" 
                                               name="status[<?= $cust['id'] ?>][remark]" 
                                               value="<?= isset($customerStatus[$cust['id']]['remark']) ? htmlspecialchars($customerStatus[$cust['id']]['remark']) : '' ?>">
                                    </td>
                                    <td>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input telecalling-checkbox" type="checkbox" 
                                                   id="telecalling_<?= $cust['id'] ?>" 
                                                   data-customer-id="<?= $cust['id'] ?>"
                                                   <?= isset($telecallingStatus[$cust['id']]) ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="telecalling_<?= $cust['id'] ?>"></label>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="btn-group" role="group">
                                            <button type="button" class="btn btn-primary btn-sm save-status" data-customer-id="<?= $cust['id'] ?>">
                                                <i class="bi bi-save"></i> Save
                                            </button>
                                            <button type="button" class="btn btn-danger btn-sm delete-customer" data-customer-id="<?= $cust['id'] ?>" data-customer-name="<?= htmlspecialchars($cust['name']) ?>">
                                                <i class="bi bi-trash"></i> Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?= count($objectives) + 8 ?>" class="text-center">
                                    No customers found <?= !empty($searchTerm) ? 'matching your search' : '' ?>.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Controls (Bottom) -->
            <?php if ($totalPages > 1): ?>
            <nav>
                <ul class="pagination justify-content-center flex-wrap">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $page-1 ?><?= !empty($searchTerm) ? '&search='.urlencode($searchTerm) : '' ?>">Previous</a>
                    </li>
                    
                    <?php
                    // Reuse the same range logic
                    foreach ($rangeWithDots as $i): 
                        if ($i === '...'): ?>
                            <li class="page-item disabled"><span class="page-link">...</span></li>
                        <?php else: ?>
                            <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?><?= !empty($searchTerm) ? '&search='.urlencode($searchTerm) : '' ?>"><?= $i ?></a>
                            </li>
                        <?php endif;
                    endforeach; ?>
                    
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="?page=<?= $page+1 ?><?= !empty($searchTerm) ? '&search='.urlencode($searchTerm) : '' ?>">Next</a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>

            <!-- Results info -->
            <div class="text-muted">
                Showing <?= count($customers) ?> of <?= $totalCustomers ?> customers
                <?php if (!empty($searchTerm)): ?>
                    matching "<?= htmlspecialchars($searchTerm) ?>"
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Add Objective Modal -->
<div class="modal fade" id="addObjectiveModal" tabindex="-1" aria-labelledby="addObjectiveModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addObjectiveModalLabel">Add New Objective</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="newObjective" class="form-label">Objective Name</label>
                        <input type="text" class="form-control" id="newObjective" name="new_objective" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" name="add_objective">Add Objective</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle Excel Export
    document.getElementById('exportExcelBtn').addEventListener('click', function() {
        const searchParams = new URLSearchParams(window.location.search);
        searchParams.set('export_excel', '1');
        
        // Show loading state
        const originalText = this.innerHTML;
        this.disabled = true;
        this.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Exporting...';
        
        // Trigger download
        window.location.href = '?' + searchParams.toString();
        
        // Reset button after a short delay
        setTimeout(() => {
            this.disabled = false;
            this.innerHTML = originalText;
        }, 3000);
    });

    // Handle checkbox assignments
    document.querySelectorAll('.objective-assignment').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const customerId = this.dataset.customer;
            const objectiveId = this.dataset.objective;
            const action = this.checked ? 'assign' : 'unassign';
            const spinner = this.nextElementSibling;
            
            // Show loading state
            this.disabled = true;
            spinner.style.display = 'inline-block';
            const originalState = this.checked;
            
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `ajax_request=1&customer_id=${customerId}&objective_id=${objectiveId}&action=${action}`
            })
            .then(response => {
                if (!response.ok) throw new Error('Network response was not ok');
                return response.json();
            })
            .then(data => {
                if (!data.success) throw new Error(data.message || 'Failed to update');
                console.log(`Objective ${action}ed successfully for customer ${customerId}`);
            })
            .catch(error => {
                console.error('Error:', error);
                this.checked = !originalState;
                alert('Error: ' + error.message);
            })
            .finally(() => {
                this.disabled = false;
                spinner.style.display = 'none';
            });
        });
    });

    // Handle telecalling checkbox
    document.querySelectorAll('.telecalling-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const customerId = this.getAttribute('data-customer-id');
            const action = this.checked ? 'add' : 'remove';
            
            this.disabled = true; // Disable while processing
            
            fetch(window.location.href, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `telecalling_action=1&customer_id=${customerId}&action=${action}`
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    alert('Error updating telecalling status: ' + (data.message || 'Unknown error'));
                    this.checked = !this.checked; // Revert
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Network error updating telecalling status');
                this.checked = !this.checked; // Revert
            })
            .finally(() => {
                this.disabled = false;
            });
        });
    });

    // Handle save button clicks for each row
    document.querySelectorAll('.save-status').forEach(button => {
        button.addEventListener('click', function() {
            const customerId = this.getAttribute('data-customer-id');
            const row = this.closest('tr');
            const statusSelect = row.querySelector('select[name$="[status]"]');
            const completeDate = row.querySelector('input[name$="[complete_date]"]');
            const targetDate = row.querySelector('input[name$="[target_date]"]');
            const remark = row.querySelector('input[name$="[remark]"]');
            
            // Validate required fields
            if (!targetDate.value) {
                targetDate.classList.add('is-invalid');
                return;
            }
            targetDate.classList.remove('is-invalid');
            
            // Show loading state
            const originalText = this.innerHTML;
            this.disabled = true;
            this.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...';
            
            // Prepare form data
            const formData = new FormData();
            formData.append('update_status', '1');
            formData.append(`status[${customerId}][status]`, statusSelect.value);
            formData.append(`status[${customerId}][complete_date]`, completeDate.value);
            formData.append(`status[${customerId}][target_date]`, targetDate.value);
            formData.append(`status[${customerId}][remark]`, remark.value);
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (response.redirected) {
                    window.location.href = response.url;
                } else {
                    return response.text();
                }
            })
            .then(data => {
                if (data) {
                    window.location.reload();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error saving status updates');
            })
            .finally(() => {
                this.disabled = false;
                this.innerHTML = originalText;
            });
        });
    });

    // Handle delete button clicks for each row
    document.querySelectorAll('.delete-customer').forEach(button => {
        button.addEventListener('click', function() {
            const customerId = this.getAttribute('data-customer-id');
            const customerName = this.getAttribute('data-customer-name');
            
            if (!confirm(`Are you sure you want to delete customer "${customerName}"? This action cannot be undone.`)) {
                return;
            }
            
            // Show loading state
            const originalText = this.innerHTML;
            this.disabled = true;
            this.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Deleting...';
            
            // Prepare form data
            const formData = new FormData();
            formData.append('delete_customer', '1');
            formData.append('customer_id', customerId);
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (response.redirected) {
                    window.location.href = response.url;
                } else {
                    return response.text();
                }
            })
            .then(data => {
                if (data) {
                    window.location.reload();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error deleting customer');
            })
            .finally(() => {
                this.disabled = false;
                this.innerHTML = originalText;
            });
        });
    });

    // Update status dropdown styling on change
    document.querySelectorAll('select[name$="[status]"]').forEach(select => {
        select.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            this.className = 'status-input form-select ' + selectedOption.className;
        });
    });
});
</script>
</body>
</html>