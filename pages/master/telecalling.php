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
require_once($headerFile);

// Handle AJAX requests for objective assignments (Keep this so they can still assign objectives from here if needed)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_request'])) {
    ob_clean(); // Clear any previous output
    header('Content-Type: application/json');

    try {
        if (isset($_POST['customer_id']) && isset($_POST['objective_id']) && isset($_POST['action'])) {
            $customerId = (int) $_POST['customer_id'];
            $objectiveId = (int) $_POST['objective_id'];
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

// Handle AJAX details request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['get_customer_details'])) {
    ob_clean();
    header('Content-Type: application/json');
    $custId = (int) $_POST['cust_id'];

    try {
        $customer = FETCH_all("
            SELECT c.*, 
                   COALESCE(s.staff_name, sa.name, u.name, 'Admin') as created_by_name
            FROM customer c 
            LEFT JOIN staffs s ON c.subuser_id = s.id
            LEFT JOIN subadmin sa ON c.subadmin_id = sa.id
            LEFT JOIN users u ON c.admin_id = u.id AND u.type = 'admin'
            WHERE c.id = ?
        ", [$custId]);

        // Fetch assigned objectives
        $stmt = $db->prepare("
            SELECT om.objective_name 
            FROM objective_master om
            INNER JOIN customer_objective co ON om.id = co.object_id
            WHERE co.cust_id = ?
        ");
        $stmt->execute([$custId]);
        $assignedObjectives = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Fetch status
        $status = FETCH_all("SELECT * FROM customer_objective_status WHERE cust_id = ?", [$custId]);

        echo json_encode([
            'success' => true,
            'customer' => $customer,
            'objectives' => $assignedObjectives,
            'status' => $status
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Handle status updates
        if (isset($_POST['update_status'])) {
            if (isset($_POST['status'])) {
                foreach ($_POST['status'] as $customerId => $statusData) {
                    $customerId = (int) $customerId;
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
                header("Location: " . $_SERVER['REQUEST_URI']);
                exit();
            }
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Fetch all objectives
$objectives = $db->query("SELECT id, objective_name FROM objective_master ORDER BY objective_name")->fetchAll(PDO::FETCH_ASSOC);

// Pagination and search for customers
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$perPage = isset($_GET['limit']) ? (int) $_GET['limit'] : 10;
$searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
$statusFilter = isset($_GET['status']) ? trim($_GET['status']) : 'All';
$categoryFilter = isset($_GET['category']) ? (int) $_GET['category'] : 0;

// Calculate offset
$offset = ($page - 1) * $perPage;

// Build customer query with search and filters
$customerQuery = "SELECT SQL_CALC_FOUND_ROWS c.id, c.name, c.mobile_no, c.created_at, cos.status, 
                    GROUP_CONCAT(om.objective_name SEPARATOR ', ') as category,
					(SELECT customer_name FROM incomeexpense WHERE customer_phone = c.mobile_no ORDER BY id DESC LIMIT 1) as ie_name,
                    COALESCE(s.staff_name, sa.name, u.name, 'Admin') as created_by_name
                 FROM customer c 
                 INNER JOIN customer_telecalling ct ON c.id = ct.cust_id
                 LEFT JOIN customer_objective_status cos ON c.id = cos.cust_id
                 LEFT JOIN customer_objective co ON c.id = co.cust_id
                 LEFT JOIN objective_master om ON co.object_id = om.id
                 LEFT JOIN staffs s ON c.subuser_id = s.id
                 LEFT JOIN subadmin sa ON c.subadmin_id = sa.id
                 LEFT JOIN users u ON c.admin_id = u.id AND u.type = 'admin'
                 WHERE 1=1";

$params = [];

if (!empty($searchTerm)) {
    $customerQuery .= " AND (c.name LIKE :search OR c.mobile_no LIKE :search)";
    $params[':search'] = "%$searchTerm%";
}

if ($statusFilter !== 'All') {
    $customerQuery .= " AND COALESCE(cos.status, 'Pending') = :status";
    $params[':status'] = $statusFilter;
}

if ($categoryFilter > 0) {
    $customerQuery .= " AND co.object_id = :category";
    $params[':category'] = $categoryFilter;
}

// Group by customer ID to avoid duplicates if they have multiple objectives (the image shows one category per lead)
$customerQuery .= " GROUP BY c.id";

$countQuery = "SELECT COUNT(DISTINCT c.id) " . strstr($customerQuery, 'FROM');
$countQuery = strtok($countQuery, ' GROUP BY'); // Remove GROUP BY for count if needed, but DISTINCT should handle it

$customerQuery .= " ORDER BY c.name LIMIT :limit OFFSET :offset";

// Prepare and execute customer query
$customerStmt = $db->prepare($customerQuery);

foreach ($params as $key => $val) {
    $customerStmt->bindValue($key, $val);
}

$customerStmt->bindValue(':limit', (int) $perPage, PDO::PARAM_INT);
$customerStmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
$customerStmt->execute();

$customers = $customerStmt->fetchAll(PDO::FETCH_ASSOC);

// Get total number of customers
$totalCustomers = $db->query("SELECT FOUND_ROWS()")->fetchColumn();

// Calculate total pages
$totalPages = ceil($totalCustomers / $perPage);

// Fetch assignments
$customerObjectives = [];
$assignmentStmt = $db->query("SELECT cust_id, object_id FROM customer_objective");
while ($row = $assignmentStmt->fetch(PDO::FETCH_ASSOC)) {
    $customerObjectives[$row['cust_id']][$row['object_id']] = true;
}

// Fetch status data
$customerStatus = [];
$statusStmt = $db->query("SELECT cust_id, status, complete, target, remark FROM customer_objective_status");
while ($row = $statusStmt->fetch(PDO::FETCH_ASSOC)) {
    $customerStatus[$row['cust_id']] = $row;
}

// Fetch status counts for widgets
$statusCounts = ['Pending' => 0, 'Completed' => 0, 'Missed' => 0, 'Follow-up' => 0];
$countQuery = "SELECT COALESCE(cos.status, 'Pending') as status_name, COUNT(DISTINCT c.id) as count 
               FROM customer c 
               INNER JOIN customer_telecalling ct ON c.id = ct.cust_id
               LEFT JOIN customer_objective_status cos ON c.id = cos.cust_id
               GROUP BY COALESCE(cos.status, 'Pending')";
$countStmt = $db->query($countQuery);
while ($row = $countStmt->fetch(PDO::FETCH_ASSOC)) {
    if (isset($statusCounts[$row['status_name']])) {
        $statusCounts[$row['status_name']] = $row['count'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Telecalling List</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <style>
        :root {
            --primary-blue: #00a8e8;
            --secondary-blue: #0077b6;
            --light-bg: #f8f9fa;
            --border-color: #e0e0e0;
            --text-dark: #333;
            --text-muted: #666;
            --success-green: #28a745;
            --missed-red: #dc3545;
            --missed-bg: #f8d7da;
            --completed-blue: #cfe2ff;
            --completed-text: #084298;
        }

        body {
            background-color: #f4f7f6;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: var(--text-dark);
        }

        .content-page {
            padding: 20px;
        }

        /* Filter Section Styling */
        .filter-section {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.05);
            margin-bottom: 24px;
        }

        .filter-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 16px;
            color: #444;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            align-items: end;
        }

        .filter-item label {
            display: block;
            font-size: 0.85rem;
            font-weight: 500;
            margin-bottom: 6px;
            color: var(--text-muted);
        }

        .form-select,
        .form-control {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 0.95rem;
            transition: all 0.2s;
        }

        .form-select:focus,
        .form-control:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(0, 168, 232, 0.1);
            outline: none;
        }

        .missed-rule-note {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: 12px;
        }

        /* Calls Table Styling */
        .calls-table-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }

        .table-header-main {
            background-color: var(--primary-blue);
            color: white;
            padding: 12px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0;
        }

        .table-subtitle {
            font-size: 0.85rem;
            opacity: 0.9;
        }

        .list-header {
            display: grid;
            grid-template-columns: 1fr 1fr;
            padding: 10px 24px;
            background: var(--primary-blue);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .lead-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 24px;
            border-bottom: 1px solid var(--border-color);
            transition: background-color 0.2s;
        }

        .lead-item:hover {
            background-color: #fafafa;
        }

        .lead-info {
            flex: 1;
        }

        .lead-name {
            font-size: 1.05rem;
            font-weight: 700;
            margin-bottom: 4px;
            color: var(--text-dark);
            text-transform: capitalize;
        }

        .lead-phone {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #d63384;
            /* Pinkish color for phone icons in the image */
            font-size: 0.95rem;
            margin-bottom: 4px;
        }

        .lead-category {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-bottom: 8px;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: capitalize;
        }

        .badge-missed {
            background-color: var(--missed-bg);
            color: var(--missed-red);
        }

        .badge-completed {
            background-color: var(--completed-blue);
            color: var(--completed-text);
        }

        .badge-pending {
            background-color: #eee;
            color: #666;
        }

        /* Action Buttons */
        .action-group {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .btn-call {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background-color: #7dffb3;
            /* Light green from image */
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            border: none;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .btn-call:hover {
            transform: scale(1.1);
            background-color: #66e09d;
        }

        .btn-outline-action {
            border: 1px solid var(--primary-blue);
            color: var(--primary-blue);
            background: white;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s;
        }

        .btn-outline-action:hover {
            background: var(--primary-blue);
            color: white;
        }

        .btn-view-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background-color: #e1f5fe;
            color: var(--primary-blue);
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #b3e5fc;
            text-decoration: none;
        }

        .btn-view-icon:hover {
            background-color: #b3e5fc;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .lead-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 16px;
            }

            .action-group {
                width: 100%;
                justify-content: flex-end;
            }
        }

        /* Dashboard Widget Styles */
        .ib-h {
            color: #fff;
        }

        .outer-box {
            background-color: #ffbbbb;
            border-radius: 10px;
            padding: 10px 25px;
            box-shadow: 0 0 10px 2px black;
            position: relative;
            margin-bottom: 20px;
        }

        .inner-box {
            background-color: #333;
            border-radius: 10px;
            box-shadow: 0 0 10px black;
            position: absolute;
            top: -10px;
            left: -30px;
            margin: -10px;
            min-width: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 50px;
        }

        .ob-h {
            margin: 0;
        }

        @media (max-width: 768px) {
            .inner-box {
                top: -5px;
                left: -15px;
                min-width: 50px;
                min-height: 40px;
            }

            .inner-box h2 {
                font-size: 20px;
            }
        }

        /* Modern Status Card Styles */
        .status-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            text-decoration: none;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid rgba(0, 0, 0, 0.05);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            position: relative;
            overflow: hidden;
            height: 100%;
        }

        .status-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        .status-icon-wrapper {
            width: 54px;
            height: 54px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            transition: all 0.3s;
        }

        .status-info {
            flex: 1;
        }

        .status-count {
            display: block;
            font-size: 1.5rem;
            font-weight: 800;
            line-height: 1;
            margin-bottom: 4px;
            color: #111827;
        }

        .status-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        /* Status Colors */
        .card-pending { border-left: 5px solid #3b82f6; }
        .card-pending .status-icon-wrapper { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .card-pending:hover { border-left-width: 8px; }

        .card-completed { border-left: 5px solid #10b981; }
        .card-completed .status-icon-wrapper { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .card-completed:hover { border-left-width: 8px; }

        .card-missed { border-left: 5px solid #ef4444; }
        .card-missed .status-icon-wrapper { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
        .card-missed:hover { border-left-width: 8px; }

        .card-follow-up { border-left: 5px solid #f59e0b; }
        .card-follow-up .status-icon-wrapper { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
        .card-follow-up:hover { border-left-width: 8px; }

        /* Subtle Background Gradients on Hover */
        .card-pending:hover { background: linear-gradient(to right, #ffffff, #f0f7ff); }
        .card-completed:hover { background: linear-gradient(to right, #ffffff, #ecfdf5); }
        .card-missed:hover { background: linear-gradient(to right, #ffffff, #fef2f2); }
        .card-follow-up:hover { background: linear-gradient(to right, #ffffff, #fffbeb); }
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

            <!-- Dashboard Summary Widgets -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="outer-box outer-cont" style="background:#0d6efd; margin-top: 30px;">
                        <a href="<?php echo $sitename; ?>master/customers.htm" style="text-decoration: none;">
                            <h2 class="ob-h" style="font-size:24px; color: white;">Customers</h2>
                        </a>
                        <div class="inner-box inner-cont" style="background-color:#0d6efd;">
                            <h2 class="ib-h" style="color: white; font-size: 24px;">1</h2>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="outer-box outer-cont" style="background:#237619; margin-top: 30px;">
                        <a href="<?php echo $sitename; ?>master/worktodo.htm" style="text-decoration: none;">
                            <h2 class="ob-h" style="font-size:24px; color: white;">Work To Do</h2>
                        </a>
                        <div class="inner-box inner-cont" style="background-color:#237619;">
                            <h2 class="ib-h" style="color: white; font-size: 24px;">2</h2>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Status Filter Widgets -->
            <div class="row mb-4 g-4">
                <div class="col-md-3">
                    <a href="?status=Pending" class="status-card card-pending">
                        <div class="status-icon-wrapper">
                            <i class="bi bi-clock-history"></i>
                        </div>
                        <div class="status-info">
                            <span class="status-count"><?= $statusCounts['Pending'] ?></span>
                            <span class="status-label">Pending</span>
                        </div>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="?status=Completed" class="status-card card-completed">
                        <div class="status-icon-wrapper">
                            <i class="bi bi-check2-circle"></i>
                        </div>
                        <div class="status-info">
                            <span class="status-count"><?= $statusCounts['Completed'] ?></span>
                            <span class="status-label">Completed</span>
                        </div>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="?status=Missed" class="status-card card-missed">
                        <div class="status-icon-wrapper">
                            <i class="bi bi-telephone-x"></i>
                        </div>
                        <div class="status-info">
                            <span class="status-count"><?= $statusCounts['Missed'] ?></span>
                            <span class="status-label">Missed</span>
                        </div>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="?status=Follow-up" class="status-card card-follow-up">
                        <div class="status-icon-wrapper">
                            <i class="bi bi-arrow-repeat"></i>
                        </div>
                        <div class="status-info">
                            <span class="status-count"><?= $statusCounts['Follow-up'] ?></span>
                            <span class="status-label">Follow-up</span>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Filters Section -->
            <div class="filter-section">
                <h3 class="filter-title">Filters</h3>
                <form method="GET" id="filterForm">
                    <div class="filter-grid">
                        <div class="filter-item">
                            <label>Status</label>
                            <select name="status" class="form-select" onchange="this.form.submit()">
                                <option value="All" <?= $statusFilter === 'All' ? 'selected' : '' ?>>All</option>
                                <option value="Pending" <?= $statusFilter === 'Pending' ? 'selected' : '' ?>>Pending
                                </option>
                                <option value="Completed" <?= $statusFilter === 'Completed' ? 'selected' : '' ?>>Completed
                                </option>
                                <option value="Missed" <?= $statusFilter === 'Missed' ? 'selected' : '' ?>>Missed</option>
                                <option value="Follow-up" <?= $statusFilter === 'Follow-up' ? 'selected' : '' ?>>Follow-up
                                </option>
                            </select>
                        </div>
                        <div class="filter-item">
                            <label>Category</label>
                            <select name="category" class="form-select" onchange="this.form.submit()">
                                <option value="0">All</option>
                                <?php foreach ($objectives as $obj): ?>
                                    <option value="<?= $obj['id'] ?>" <?= $categoryFilter == $obj['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($obj['objective_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-item" style="flex: 2;">
                            <label>Search</label>
                            <input type="text" name="search" class="form-control"
                                placeholder="Phone / client / place..." value="<?= htmlspecialchars($searchTerm) ?>">
                        </div>
                        <div class="filter-item">
                            <label>Limit</label>
                            <select name="limit" class="form-select" onchange="this.form.submit()">
                                <option value="10" <?= $perPage == 10 ? 'selected' : '' ?>>10</option>
                                <option value="50" <?= $perPage == 50 ? 'selected' : '' ?>>50</option>
                                <option value="100" <?= $perPage == 100 ? 'selected' : '' ?>>100</option>
                                <option value="200" <?= $perPage == 200 ? 'selected' : '' ?>>200</option>
                            </select>
                        </div>
                    </div>
                </form>
                <p class="missed-rule-note">Auto-missed rule runs on every refresh: if Next Call time has passed and
                    status is Pending/Follow-up &rarr; moved to Missed.</p>
            </div>

            <!-- Calls Table Section -->
            <div class="calls-table-container">
                <div class="table-header-main">
                    <div>
                        <h3 class="table-title">Calls Table</h3>
                        <span class="table-subtitle">Click a row to select &bull; Quick action: Complete</span>
                    </div>
                    <div class="action-group">
                        <a href="export.htm?type=telecalling&status=<?= $statusFilter ?>&category=<?= $categoryFilter ?>&search=<?= urlencode($searchTerm) ?>"
                            class="btn btn-light btn-sm shadow-sm"
                            style="border-radius: 20px; font-weight: 600; padding: 6px 16px;">
                            <i class="bi bi-download me-1"></i> Export
                        </a>
                    </div>
                </div>

                <div class="list-header">
                    <div>Customer Name</div>
                    <div class="text-end" style="padding-right: 40px;">Quick</div>
                </div>

                <div class="leads-list">
                    <?php if (count($customers) > 0): ?>
                        <?php foreach ($customers as $cust):
                            $status = $cust['status'] ?? 'Pending';
                            $badgeClass = 'badge-pending';
                            if ($status === 'Missed')
                                $badgeClass = 'badge-missed';
                            if ($status === 'Completed')
                                $badgeClass = 'badge-completed';
                            ?>
                            <div class="lead-item" data-customer-id="<?= $cust['id'] ?>">
                                <div class="lead-info">
                                    <div class="lead-name">
                                        <?= htmlspecialchars($cust['name'] ?: ($cust['ie_name'] ?: 'No Name')) ?>
                                        <small class="text-muted ms-2"
                                            style="font-size: 0.75rem; font-weight: normal;">(<?= htmlspecialchars($cust['id']) ?>)</small>
                                    </div>
                                    <div class="lead-phone">
                                        <i class="bi bi-telephone-fill"></i>
                                        <?= htmlspecialchars($cust['mobile_no']) ?>
                                    </div>
                                    <div class="lead-category">
                                        <i class="bi bi-tag-fill"></i>
                                        <?= htmlspecialchars($cust['category']) ?>
                                    </div>
                                    <div class="lead-meta mt-2"
                                        style="font-size: 0.7rem; color: #6c757d; display: flex; flex-direction: column; gap: 2px;">
                                        <span><i class="bi bi-calendar-check me-1"></i> Add Date:
                                            <?= $cust['created_at'] ? date('d-m-Y H:i', strtotime($cust['created_at'])) : 'N/A' ?></span>
                                        <span><i class="bi bi-person-fill me-1"></i> Created By:
                                            <?= htmlspecialchars($cust['created_by_name']) ?></span>
                                    </div>
                                    <span class="status-badge <?= $badgeClass ?>"><?= htmlspecialchars($status) ?></span>
                                </div>

                                <div class="action-group">
                                    <!-- Call Action -->
                                    <button class="btn-call" title="Call">
                                        <i class="bi bi-telephone-outbound-fill"></i>
                                    </button>

                                    <!-- Complete Action -->
                                    <button class="btn-outline-action quick-complete" data-id="<?= $cust['id'] ?>">
                                        Complete
                                    </button>

                                    <!-- Edit Action -->
                                    <button class="btn-outline-action edit-lead" data-id="<?= $cust['id'] ?>"
                                        data-name="<?= htmlspecialchars($cust['name'] ?: ($cust['ie_name'] ?: 'No Name')) ?>"
                                        data-status="<?= htmlspecialchars($status) ?>"
                                        data-complete="<?= isset($customerStatus[$cust['id']]['complete']) ? htmlspecialchars($customerStatus[$cust['id']]['complete']) : '' ?>"
                                        data-target="<?= isset($customerStatus[$cust['id']]['target']) ? htmlspecialchars($customerStatus[$cust['id']]['target']) : '' ?>"
                                        data-remark="<?= isset($customerStatus[$cust['id']]['remark']) ? htmlspecialchars($customerStatus[$cust['id']]['remark']) : '' ?>">
                                        Edit
                                    </button>

                                    <!-- View Details -->
                                    <button class="btn-outline-action view-details" title="View Details"
                                        data-id="<?= $cust['id'] ?>"
                                        data-name="<?= htmlspecialchars($cust['name'] ?: ($cust['ie_name'] ?: 'No Name')) ?>">
                                        <i class="bi bi-eye-fill"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="p-4 text-center text-muted">No leads found matching current filters.</div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="mt-4">
                    <nav>
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link"
                                    href="?page=<?= $page - 1 ?>&status=<?= $statusFilter ?>&category=<?= $categoryFilter ?>&search=<?= urlencode($searchTerm) ?>&limit=<?= $perPage ?>">Previous</a>
                            </li>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                    <a class="page-link"
                                        href="?page=<?= $i ?>&status=<?= $statusFilter ?>&category=<?= $categoryFilter ?>&search=<?= urlencode($searchTerm) ?>&limit=<?= $perPage ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link"
                                    href="?page=<?= $page + 1 ?>&status=<?= $statusFilter ?>&category=<?= $categoryFilter ?>&search=<?= urlencode($searchTerm) ?>&limit=<?= $perPage ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>

            <!-- Edit Modal -->
            <div class="modal fade" id="editModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="editModalLabel">Edit Lead Details</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <form id="editForm">
                            <div class="modal-body">
                                <input type="hidden" name="customer_id" id="edit_cust_id">
                                <div class="mb-3">
                                    <label class="form-label">Status</label>
                                    <select name="status" id="edit_status" class="form-select">
                                        <option value="Pending">Pending</option>
                                        <option value="Completed">Completed</option>
                                        <option value="Missed">Missed</option>
                                        <option value="Follow-up">Follow-up</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Complete Date</label>
                                    <input type="date" name="complete_date" id="edit_complete" class="form-control">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Target Date</label>
                                    <input type="date" name="target_date" id="edit_target" class="form-control"
                                        required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Remarks</label>
                                    <textarea name="remark" id="edit_remark" class="form-control" rows="3"></textarea>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary">Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Details Modal -->
        <div class="modal fade" id="detailsModal" tabindex="-1" aria-labelledby="detailsModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header bg-light">
                        <h5 class="modal-title" id="detailsModalLabel">Customer Details</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" id="detailsBody">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status"></div>
                            <p class="mt-2 text-muted">Loading details...</p>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                // Handle Search Input (Submit on Enter)
                const searchInput = document.querySelector('input[name="search"]');
                if (searchInput) {
                    searchInput.addEventListener('keypress', function (e) {
                        if (e.key === 'Enter') {
                            e.preventDefault();
                            this.form.submit();
                        }
                    });
                }

                // Modal elements
                const editModal = new bootstrap.Modal(document.getElementById('editModal'));
                const detailsModal = new bootstrap.Modal(document.getElementById('detailsModal'));
                const editForm = document.getElementById('editForm');
                const detailsBody = document.getElementById('detailsBody');

                // Handle View Details Click
                document.querySelectorAll('.view-details').forEach(button => {
                    button.addEventListener('click', function () {
                        const custId = this.dataset.id;
                        const custName = this.dataset.name;
                        document.getElementById('detailsModalLabel').textContent = 'Details: ' + custName;

                        detailsBody.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"></div><p class="mt-2 text-muted">Loading details...</p></div>';
                        detailsModal.show();

                        const formData = new FormData();
                        formData.append('get_customer_details', '1');
                        formData.append('cust_id', custId);

                        fetch(window.location.href, {
                            method: 'POST',
                            body: formData
                        })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    const c = data.customer;
                                    const s = data.status || {};
                                    const o = data.objectives || [];

                                    let html = `
                        <div class="row g-3">
                            <div class="col-md-6">
                                <h6 class="border-bottom pb-2 mb-3"><i class="bi bi-person-circle me-1"></i> Profile Information</h6>
                                <p class="mb-1"><strong>Name:</strong> ${c.name || 'N/A'}</p>
                                <p class="mb-1"><strong>Mobile:</strong> ${c.mobile_no || 'N/A'}</p>
                                <p class="mb-1"><strong>Father:</strong> ${c.father_name || 'N/A'}</p>
                                <p class="mb-1"><strong>Address:</strong> ${c.address || 'N/A'}</p>
                                <p class="mb-1"><strong>PIN:</strong> ${c.pin_code || 'N/A'}</p>
                                <p class="mb-1"><strong>Aadhar:</strong> ${c.aadhar_number || 'N/A'}</p>
                            </div>
                            <div class="col-md-6">
                                <h6 class="border-bottom pb-2 mb-3"><i class="bi bi-clipboard-check me-1"></i> Work Status</h6>
                                <p class="mb-1"><strong>Assigned Objectives:</strong> ${o.length > 0 ? o.join(', ') : '<span class="text-muted">None</span>'}</p>
                                <p class="mb-1"><strong>Current Status:</strong> <span class="badge ${s.status === 'Completed' ? 'bg-success' : (s.status === 'Missed' ? 'bg-danger' : 'bg-warning')}">${s.status || 'Pending'}</span></p>
                                <p class="mb-1"><strong>Target Date:</strong> ${s.target || 'N/A'}</p>
                                <p class="mb-1"><strong>Complete Date:</strong> ${s.complete || 'N/A'}</p>
                                <p class="mb-0"><strong>Remark:</strong> ${s.remark || 'N/A'}</p>
                            </div>
                            <div class="col-12 mt-3">
                                <div class="alert alert-info py-2 small mb-0">
                                    <i class="bi bi-info-circle me-1"></i> Record added by <strong>${c.created_by_name}</strong> on <strong>${c.created_at || 'N/A'}</strong>
                                </div>
                            </div>
                        </div>`;
                                    detailsBody.innerHTML = html;
                                } else {
                                    detailsBody.innerHTML = '<div class="alert alert-danger">Error loading details.</div>';
                                }
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                detailsBody.innerHTML = '<div class="alert alert-danger">Connection error.</div>';
                            });
                    });
                });

                // Handle Edit Button Click
                document.querySelectorAll('.edit-lead').forEach(button => {
                    button.addEventListener('click', function () {
                        document.getElementById('edit_cust_id').value = this.dataset.id;
                        document.getElementById('editModalLabel').textContent = 'Edit Details: ' + this.dataset.name;
                        document.getElementById('edit_status').value = this.dataset.status;
                        document.getElementById('edit_complete').value = this.dataset.complete;
                        document.getElementById('edit_target').value = this.dataset.target;
                        document.getElementById('edit_remark').value = this.dataset.remark;
                        editModal.show();
                    });
                });

                // Handle Edit Form Submission
                editForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    const submitBtn = this.querySelector('button[type="submit"]');
                    const originalText = submitBtn.innerHTML;

                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Saving...';

                    const formData = new FormData(this);
                    formData.append('update_status', '1');

                    // Match the expected PHP format status[id][field]
                    const custId = formData.get('customer_id');
                    const status = formData.get('status');
                    const completeDate = formData.get('complete_date');
                    const targetDate = formData.get('target_date');
                    const remark = formData.get('remark');

                    const finalData = new FormData();
                    finalData.append('update_status', '1');
                    finalData.append(`status[${custId}][status]`, status);
                    finalData.append(`status[${custId}][complete_date]`, completeDate);
                    finalData.append(`status[${custId}][target_date]`, targetDate);
                    finalData.append(`status[${custId}][remark]`, remark);

                    fetch(window.location.href, {
                        method: 'POST',
                        body: finalData
                    })
                        .then(response => {
                            if (response.ok) {
                                window.location.reload();
                            } else {
                                alert('Error updating lead');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('Error connecting to server');
                        })
                        .finally(() => {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = originalText;
                        });
                });

                // Quick Complete Action
                document.querySelectorAll('.quick-complete').forEach(button => {
                    button.addEventListener('click', function () {
                        const customerId = this.dataset.id;
                        const item = this.closest('.lead-item');

                        if (!confirm('Mark this lead as Completed?')) return;

                        // Show loading state
                        this.disabled = true;
                        this.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

                        const formData = new FormData();
                        formData.append('update_status', '1');
                        formData.append(`status[${customerId}][status]`, 'Completed');
                        formData.append(`status[${customerId}][target_date]`, new Date().toISOString().split('T')[0]);
                        formData.append(`status[${customerId}][complete_date]`, new Date().toISOString().split('T')[0]);
                        formData.append(`status[${customerId}][remark]`, 'Quick completed from list');

                        fetch(window.location.href, {
                            method: 'POST',
                            body: formData
                        })
                            .then(response => {
                                if (response.ok) {
                                    item.querySelector('.status-badge').className = 'status-badge badge-completed';
                                    item.querySelector('.status-badge').textContent = 'Completed';
                                    this.remove();
                                } else {
                                    alert('Error updating status');
                                }
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                alert('Error connecting to server');
                            })
                            .finally(() => {
                                this.disabled = false;
                                this.innerHTML = 'Complete';
                            });
                    });
                });
            });
        </script>
</body>

</html>