<?php
include('../../config/config.inc.php');
include('../../require/header.php');

header('Content-Type: text/html; charset=utf-8');

// Fetch categories for filters
$categories = [];
try {
    $stmtCat = $db->prepare("SELECT id, name FROM category");
    $stmtCat->execute();
    $categories = $stmtCat->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (PDOException $e) {
    $errors[] = "Error fetching categories: " . $e->getMessage();
}

// Fetch statuses for filters
$statuses = [];
try {
    $stmt = $db->query("SELECT id, name FROM work_status ORDER BY name");
    $statuses = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (PDOException $e) {
    $errors[] = "Error fetching statuses: " . $e->getMessage();
}

// Get filter parameters
$from_date = $_GET['from_date'] ?? date('Y-m-01'); // Default to start of current month
$to_date = $_GET['to_date'] ?? date('Y-m-d');
$category_id = $_GET['category_id'] ?? null;
$transaction_type = $_GET['transaction_type'] ?? null;
$status_id = $_GET['status_id'] ?? null;

// Validate dates
if (!DateTime::createFromFormat('Y-m-d', $from_date)) {
    $from_date = date('Y-m-01');
}
if (!DateTime::createFromFormat('Y-m-d', $to_date)) {
    $to_date = date('Y-m-d');
}

// Build query based on user type filters
$userWhere = [];
$userParams = [];

// User type filters
if ($_SESSION['usertype'] === 'subuser') {
    $userWhere[] = "i.created_by = ?";
    $userParams[] = $_SESSION['usertypeid'];
} elseif ($_SESSION['usertype'] === 'subadmin') {
    $staffStmt = $db->prepare("SELECT id FROM staffs WHERE subadmin = :subadmin");
    $staffStmt->execute([':subadmin' => $_SESSION['usertypeid']]);
    $staffIds = $staffStmt->fetchAll(PDO::FETCH_COLUMN);
    $allIds = array_merge([$_SESSION['usertypeid']], $staffIds);
    $inClause = implode(',', array_fill(0, count($allIds), '?'));
    $userWhere[] = "i.created_by IN ($inClause)";
    $userParams = array_values($allIds);
} elseif ($_SESSION['usertype'] === 'admin') {
    $subadminStmt = $db->prepare("SELECT id FROM subadmin WHERE masterid = :admin_id");
    $subadminStmt->execute([':admin_id' => $_SESSION['usertypeid']]);
    $subadminIds = $subadminStmt->fetchAll(PDO::FETCH_COLUMN);

    $staffIds = [];
    if (!empty($subadminIds)) {
        $placeholders = implode(',', array_fill(0, count($subadminIds), '?'));
        $staffStmt = $db->prepare("SELECT id FROM staffs WHERE subadmin IN ($placeholders)");
        $staffStmt->execute($subadminIds);
        $staffIds = $staffStmt->fetchAll(PDO::FETCH_COLUMN);
    }

    $allIds = array_merge([$_SESSION['usertypeid']], $subadminIds, $staffIds);
    $inClause = implode(',', array_fill(0, count($allIds), '?'));
    $userWhere[] = "i.created_by IN ($inClause)";
    $userParams = array_values($allIds);
}

// Common filters (date, category, transaction_type, status)
$commonWhere = [];
$commonParams = [];

if (!empty($from_date)) {
    $commonWhere[] = "i.transaction_date BETWEEN ? AND ?";
    $commonParams[] = $from_date;
    $commonParams[] = $to_date;
}

if (!empty($category_id)) {
    $commonWhere[] = "i.category_id = ?";
    $commonParams[] = $category_id;
}

if (!empty($transaction_type)) {
    $commonWhere[] = "i.transaction_type = ?";
    $commonParams[] = $transaction_type;
}

if (!empty($status_id)) {
    $commonWhere[] = "i.work_status_id = ?";
    $commonParams[] = $status_id;
}

// Main query WHERE and params
$where = array_merge($userWhere, $commonWhere);
$params = array_merge($userParams, $commonParams);

// Get summary data for the entire organization
try {
    // Prepare where clause for summary queries
    $whereClause = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';
    
    // Total income and expense
    $summaryStmt = $db->prepare("
        SELECT 
            i.transaction_type,
            SUM(i.amount) as total,
            COUNT(*) as count
        FROM incomeexpense i
        $whereClause
        GROUP BY i.transaction_type
    ");
    $summaryStmt->execute($params);
    $summaryData = $summaryStmt->fetchAll(PDO::FETCH_ASSOC);
    
    $totalIncome = 0;
    $totalExpense = 0;
    $incomeCount = 0;
    $expenseCount = 0;
    
    foreach ($summaryData as $row) {
        if ($row['transaction_type'] == 'income') {
            $totalIncome = $row['total'];
            $incomeCount = $row['count'];
        } else {
            $totalExpense = $row['total'];
            $expenseCount = $row['count'];
        }
    }
    
    $netProfit = $totalIncome - $totalExpense;
    
    // Category breakdown
    $categoryStmt = $db->prepare("
        SELECT 
            c.name as category_name,
            i.transaction_type,
            SUM(i.amount) as total,
            COUNT(*) as count
        FROM incomeexpense i
        LEFT JOIN category c ON i.category_id = c.id
        $whereClause
        GROUP BY c.name, i.transaction_type
        ORDER BY i.transaction_type, total DESC
    ");
    $categoryStmt->execute($params);
    $categoryData = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Monthly trend data for chart
    $trendCommonWhere = [];
    $trendCommonParams = [];

    if (!empty($from_date)) {
        $trendCommonWhere[] = "i.transaction_date BETWEEN DATE_SUB(?, INTERVAL 11 MONTH) AND ?";
        $trendCommonParams[] = $to_date;
        $trendCommonParams[] = $to_date;
    }

    if (!empty($category_id)) {
        $trendCommonWhere[] = "i.category_id = ?";
        $trendCommonParams[] = $category_id;
    }

    if (!empty($transaction_type)) {
        $trendCommonWhere[] = "i.transaction_type = ?";
        $trendCommonParams[] = $transaction_type;
    }

    if (!empty($status_id)) {
        $trendCommonWhere[] = "i.work_status_id = ?";
        $trendCommonParams[] = $status_id;
    }

    $trendWhere = array_merge($userWhere, $trendCommonWhere);
    $trendParams = array_merge($userParams, $trendCommonParams);
    $trendWhereClause = count($trendWhere) > 0 ? 'WHERE ' . implode(' AND ', $trendWhere) : '';

    $trendStmt = $db->prepare("
        SELECT 
            DATE_FORMAT(i.transaction_date, '%Y-%m') as month,
            SUM(CASE WHEN i.transaction_type = 'income' THEN i.amount ELSE 0 END) as income,
            SUM(CASE WHEN i.transaction_type = 'expense' THEN i.amount ELSE 0 END) as expense
        FROM incomeexpense i
        $trendWhereClause
        GROUP BY DATE_FORMAT(i.transaction_date, '%Y-%m')
        ORDER BY month ASC
    ");
    $trendStmt->execute($trendParams);
    $trendData = $trendStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Subadmin performance (only for admin users)
    $subadminPerformance = [];
    if ($_SESSION['usertype'] === 'admin') {
        $subadminOnConditions = array_merge(["i.created_by = s.id"], $commonWhere);
        $subadminOnClause = implode(' AND ', $subadminOnConditions);

        $subadminStmt = $db->prepare("
            SELECT 
                s.id,
                s.name,
                SUM(CASE WHEN i.transaction_type = 'income' THEN i.amount ELSE 0 END) as income,
                SUM(CASE WHEN i.transaction_type = 'expense' THEN i.amount ELSE 0 END) as expense,
                COUNT(CASE WHEN i.transaction_type = 'income' THEN 1 ELSE NULL END) as income_count,
                COUNT(CASE WHEN i.transaction_type = 'expense' THEN 1 ELSE NULL END) as expense_count
            FROM subadmin s
            LEFT JOIN incomeexpense i ON $subadminOnClause
            GROUP BY s.id, s.name
            ORDER BY income DESC
        ");
        $subadminStmt->execute($commonParams);
        $subadminPerformance = $subadminStmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // User-wise summary (group by created_by) - CORRECTED QUERY
    $userSummary = [];
    $userQuery = "
        SELECT 
            i.created_by,
            COALESCE(m.name, s.name, st.staff_name) as user_name,
            SUM(CASE WHEN i.transaction_type = 'income' THEN i.amount ELSE 0 END) as total_income,
            SUM(CASE WHEN i.transaction_type = 'expense' THEN i.amount ELSE 0 END) as total_expense,
            COUNT(CASE WHEN i.transaction_type = 'income' THEN 1 ELSE NULL END) as income_count,
            COUNT(CASE WHEN i.transaction_type = 'expense' THEN 1 ELSE NULL END) as expense_count
        FROM incomeexpense i
        LEFT JOIN masteradmin m ON m.id = i.created_by
        LEFT JOIN subadmin s ON s.id = i.created_by
        LEFT JOIN staffs st ON st.id = i.created_by
        $whereClause
        GROUP BY i.created_by
        ORDER BY total_income DESC
    ";
    
    $userStmt = $db->prepare($userQuery);
    $userStmt->execute($params);
    $userSummary = $userStmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $errors[] = "Database error: " . $e->getMessage();
}

// Fetch transactions for detailed view
$transactions = [];
$whereClause = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';
$query = "SELECT i.* FROM incomeexpense i $whereClause ORDER BY i.transaction_date DESC, i.id DESC";

try {
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errors[] = "Database error: " . $e->getMessage();
}

// Fetch all self transfer transactions for the period
$selfTransfers = [];
try {
    $selfWhere = "WHERE transaction_date BETWEEN ? AND ?";
    $selfParams = [$from_date, $to_date];
    
    $stmt = $db->prepare("SELECT * FROM self_transfer $selfWhere ORDER BY transaction_date, id");
    $stmt->execute($selfParams);
    $selfTransfers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errors[] = "Error fetching self transfers: " . $e->getMessage();
}

// Calculate self transfer adjustments for user summary
$selfTransferAdjustments = [];
foreach ($selfTransfers as $transfer) {
    $fromName = $transfer['from_name'];
    $toName = $transfer['to_name'];
    $amount = floatval($transfer['self_amount']);
    
    // Track adjustments for each user
    if (!isset($selfTransferAdjustments[$fromName])) {
        $selfTransferAdjustments[$fromName] = ['income' => 0, 'expense' => 0];
    }
    // Deduct from income for the "from_name" user
    $selfTransferAdjustments[$fromName]['income'] -= $amount;
    
    if (!isset($selfTransferAdjustments[$toName])) {
        $selfTransferAdjustments[$toName] = ['income' => 0, 'expense' => 0];
    }
    // Add to income for the "to_name" user
    $selfTransferAdjustments[$toName]['income'] += $amount;
}

// Apply self transfer adjustments to user summary
$adjustedUserSummary = [];
foreach ($userSummary as $user) {
    $userName = $user['user_name'] ?? 'Unknown User';
    $adjustedIncome = $user['total_income'];
    $adjustedExpense = $user['total_expense'];
    
    // Apply self transfer adjustments if any
    if (isset($selfTransferAdjustments[$userName])) {
        $adjustment = $selfTransferAdjustments[$userName];
        $adjustedIncome += $adjustment['income'];
        $adjustedExpense += $adjustment['expense'];
    }
    
    $adjustedUserSummary[] = [
        'created_by' => $user['created_by'],
        'user_name' => $userName,
        'total_income' => $adjustedIncome,
        'total_expense' => $adjustedExpense,
        'income_count' => $user['income_count'],
        'expense_count' => $user['expense_count']
    ];
}

// Calculate account balances from self transfers only
$accountBalances = [];
foreach ($selfTransfers as $transfer) {
    $fromName = $transfer['from_name'];
    $toName = $transfer['to_name'];
    $amount = floatval($transfer['self_amount']);
    
    // Decrease from_name balance
    if (!isset($accountBalances[$fromName])) {
        $accountBalances[$fromName] = 0;
    }
    $accountBalances[$fromName] -= $amount;
    
    // Increase to_name balance
    if (!isset($accountBalances[$toName])) {
        $accountBalances[$toName] = 0;
    }
    $accountBalances[$toName] += $amount;
}

// Sort accounts alphabetically
ksort($accountBalances);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financial Summary Report</title>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" />
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.3.6/css/buttons.bootstrap5.min.css" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/chart.js@3.7.1/dist/chart.min.css" />
    <style>
        .card-summary {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
        }
        .card-summary:hover {
            transform: translateY(-5px);
        }
        .income-card {
            border-left: 5px solid #28a745;
        }
        .expense-card {
            border-left: 5px solid #dc3545;
        }
        .profit-card {
            border-left: 5px solid #007bff;
        }
        .chart-container {
            position: relative;
            height: 300px;
            margin-bottom: 20px;
        }
        .badge-income {
            background-color: #28a745;
        }
        .badge-expense {
            background-color: #dc3545;
        }
        .text-income {
            color: #28a745;
        }
        .text-expense {
            color: #dc3545;
        }
        .summary-table th {
            white-space: nowrap;
        }
        .transaction-details {
            display: none;
        }
        .show-details .transaction-details {
            display: table-row;
        }
        .details-row {
            background-color: #f8f9fa;
        }
        .details-cell {
            padding: 0 !important;
        }
        .details-content {
            padding: 8px;
        }
        .dt-buttons .btn {
            margin-left: 10px;
        }
        .dt-buttons {
            float: right;
            margin-left: 10px;
        }
        .dataTables_wrapper .dt-buttons {
            float:right;
        }
    </style>
</head>
<body>
<div class="content-page">
    <div class="content container-fluid" style="min-height: 85vh;">
        <div class="row mt-4">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Financial Summary Report</h5>
                    </div>
                    <div class="card-body">
                        <!-- Filter Form -->
                        <form method="GET" class="row g-3 align-items-end mb-4">
                            <div class="col-md-3">
                                <label for="from_date" class="form-label">From Date</label>
                                <input type="date" class="form-control" id="from_date" name="from_date" value="<?= htmlspecialchars($from_date) ?>">
                            </div>
                            <div class="col-md-3">
                                <label for="to_date" class="form-label">To Date</label>
                                <input type="date" class="form-control" id="to_date" name="to_date" value="<?= htmlspecialchars($to_date) ?>">
                            </div>
                            <div class="col-md-2">
                                <label for="transaction_type" class="form-label">Type</label>
                                <select class="form-select" id="transaction_type" name="transaction_type">
                                    <option value="">All Types</option>
                                    <option value="income" <?= $transaction_type == 'income' ? 'selected' : '' ?>>Income</option>
                                    <option value="expense" <?= $transaction_type == 'expense' ? 'selected' : '' ?>>Expense</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="category_id" class="form-label">Category</label>
                                <select class="form-select" id="category_id" name="category_id">
                                    <option value="">All Categories</option>
                                    <?php foreach ($categories as $id => $name): ?>
                                        <option value="<?= $id ?>" <?= $category_id == $id ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($name) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
                            </div>
                        </form>

                        <!-- Error Messages -->
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <?php foreach ($errors as $error): ?>
                                    <p class="mb-0"><?= htmlspecialchars($error) ?></p>
                                <?php endforeach; ?>
                                </div>
                        <?php endif; ?>

                        <!-- Summary Cards -->
                        <div class="row mb-4">
                            <div class="col-md-4">
                                <div class="card card-summary income-card h-100">
                                    <div class="card-body">
                                        <h5 class="card-title text-income">Total Income</h5>
                                        <h2 class="mb-1">₹<?= number_format($totalIncome, 2) ?></h2>
                                        <p class="text-muted mb-0"><?= $incomeCount ?> transactions</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card card-summary expense-card h-100">
                                    <div class="card-body">
                                        <h5 class="card-title text-expense">Total Expense</h5>
                                        <h2 class="mb-1">₹<?= number_format($totalExpense, 2) ?></h2>
                                        <p class="text-muted mb-0"><?= $expenseCount ?> transactions</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card card-summary profit-card h-100">
                                    <div class="card-body">
                                        <h5 class="card-title">Net Profit</h5>
                                        <h2 class="mb-1 <?= $netProfit >= 0 ? 'text-income' : 'text-expense' ?>">
                                            ₹<?= number_format(abs($netProfit), 2) ?>
                                        </h2>
                                        <p class="text-muted mb-0"><?= ($incomeCount + $expenseCount) ?> total transactions</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Charts Section -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="card shadow h-100">
                                    <div class="card-header bg-light">
                                        <h6 class="mb-0">Monthly Trend (Last 12 Months)</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="chart-container">
                                            <canvas id="monthlyTrendChart"></canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card shadow h-100">
                                    <div class="card-header bg-light">
                                        <h6 class="mb-0">Category Breakdown</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="chart-container">
                                            <canvas id="categoryBreakdownChart"></canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Subadmin Performance (Admin only) -->
                        <!-- <?php if ($_SESSION['usertype'] === 'admin' && !empty($subadminPerformance)): ?>
                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="card shadow">
                                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0">Subadmin Performance</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-bordered summary-table" id="subadminPerformanceTable">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Subadmin</th>
                                                        <th>Income</th>
                                                        <th># Transactions</th>
                                                        <th>Expense</th>
                                                        <th># Transactions</th>
                                                        <th>Net</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($subadminPerformance as $subadmin): ?>
                                                    <tr>
                                                        <td><?= htmlspecialchars($subadmin['name']) ?></td>
                                                        <td class="text-income">₹<?= number_format($subadmin['income'], 2) ?></td>
                                                        <td><?= $subadmin['income_count'] ?></td>
                                                        <td class="text-expense">₹<?= number_format($subadmin['expense'], 2) ?></td>
                                                        <td><?= $subadmin['expense_count'] ?></td>
                                                        <td class="<?= ($subadmin['income'] - $subadmin['expense']) >= 0 ? 'text-income' : 'text-expense' ?>">
                                                            ₹<?= number_format($subadmin['income'] - $subadmin['expense'], 2) ?>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?> -->

                        

                        <!-- User-wise Summary Table -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="card shadow">
                                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0">User-wise Summary</h6>
                                        <button id="exportUserSummary" class="btn btn-success btn-sm">Export to Excel</button>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-bordered summary-table" id="userSummaryTable">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>User</th>
                                                        <th>Total Income</th>
                                                        <th># Income</th>
                                                        <th>Total Expense</th>
                                                        <th># Expense</th>
                                                        <th>Net</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($adjustedUserSummary as $user): 
                                                        $net = $user['total_income'] - $user['total_expense'];
                                                    ?>
                                                    <tr>
                                                        <td><?= htmlspecialchars($user['user_name']) ?></td>
                                                        <td class="text-income">₹<?= number_format($user['total_income'], 2) ?></td>
                                                        <td><?= $user['income_count'] ?></td>
                                                        <td class="text-expense">₹<?= number_format($user['total_expense'], 2) ?></td>
                                                        <td><?= $user['expense_count'] ?></td>
                                                        <td class="<?= $net >= 0 ? 'text-income' : 'text-expense' ?>">
                                                            ₹<?= number_format(abs($net), 2) ?>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Category Breakdown Table -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="card shadow">
                                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0">Detailed Category Breakdown</h6>
                                        <button id="exportCategoryBreakdown" class="btn btn-success btn-sm">Export to Excel</button>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-bordered summary-table" id="categoryTable">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Category</th>
                                                        <th>Type</th>
                                                        <th>Amount</th>
                                                        <th># Transactions</th>
                                                        <th>% of Total</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($categoryData as $category): 
                                                        $totalForType = $category['transaction_type'] == 'income' ? $totalIncome : $totalExpense;
                                                        $percentage = $totalForType > 0 ? ($category['total'] / $totalForType) * 100 : 0;
                                                    ?>
                                                    <tr>
                                                        <td><?= htmlspecialchars($category['category_name'] ?? 'Uncategorized') ?></td>
                                                        <td>
                                                            <span class="badge badge-<?= $category['transaction_type'] ?>">
                                                                <?= ucfirst($category['transaction_type']) ?>
                                                            </span>
                                                        </td>
                                                        <td class="<?= $category['transaction_type'] == 'income' ? 'text-income' : 'text-expense' ?>">
                                                            ₹<?= number_format($category['total'], 2) ?>
                                                        </td>
                                                        <td><?= $category['count'] ?></td>
                                                        <td><?= number_format($percentage, 1) ?>%</td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Transaction Details Table -->
                        <div class="row">
                            <div class="col-12">
                                <div class="card shadow">
                                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0">Transaction Details</h6>
                                        <div>
                                            <button id="exportTransactionDetails" class="btn btn-success btn-sm">Export to Excel</button>
                                            <button class="btn btn-sm btn-primary" id="toggleDetails">
                                                Show Details
                                            </button>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-bordered" id="transactionTable">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Date</th>
                                                        <th>Type</th>
                                                        <th>Category</th>
                                                        <th>Amount</th>
                                                        <th>Description</th>
                                                        <th>Created By</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($transactions as $transaction): ?>
                                                    <tr class="transaction-row" data-details="<?= htmlspecialchars(json_encode([
                                                        'reference_number' => $transaction['reference_number'],
                                                        'payment_method' => $transaction['payment_method'],
                                                        'status' => $statuses[$transaction['work_status_id']] ?? ''
                                                    ])) ?>">
                                                        <td><?= htmlspecialchars($transaction['transaction_date']) ?></td>
                                                        <td>
                                                            <span class="badge badge-<?= $transaction['transaction_type'] ?>">
                                                                <?= ucfirst($transaction['transaction_type']) ?>
                                                            </span>
                                                        </td>
                                                        <td><?= htmlspecialchars($categories[$transaction['category_id']] ?? 'Uncategorized') ?></td>
                                                        <td class="<?= $transaction['transaction_type'] == 'income' ? 'text-income' : 'text-expense' ?>">
                                                            ₹<?= number_format($transaction['amount'], 2) ?>
                                                        </td>
                                                        <td><?= htmlspecialchars($transaction['description']) ?></td>
                                                        <td><?= htmlspecialchars($transaction['created_by']) ?></td>
                                                    </tr>
                                                    <?php endforeach; ?>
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
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.html5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.1/dist/chart.min.js"></script>

<script>
$(document).ready(function() {
    // Initialize DataTables with Excel export
    $('#categoryTable').DataTable({
        pageLength: 10,
        order: [[2, 'desc']],
        responsive: true,
        dom: '<"top"Bf>rt<"bottom"lip><"clear">',
        buttons: [
            {
                extend: 'excel',
                text: 'Export to Excel',
                className: 'btn btn-success btn-sm',
                title: 'Category Breakdown',
                exportOptions: {
                    columns: ':visible'
                }
            }
        ],
        language: {
            emptyTable: "No transactions found for selected filters",
            zeroRecords: "No matching transactions found"
        }
    });

    $('#userSummaryTable').DataTable({
        pageLength: 10,
        order: [[1, 'desc']],
        responsive: true,
        dom: '<"top"Bf>rt<"bottom"lip><"clear">',
        buttons: [
            {
                extend: 'excel',
                text: 'Export to Excel',
                className: 'btn btn-success btn-sm',
                title: 'User-wise Summary',
                exportOptions: {
                    columns: ':visible'
                }
            }
        ],
        language: {
            emptyTable: "No user data found for selected filters",
            zeroRecords: "No matching user data found"
        }
    });

    <?php if ($_SESSION['usertype'] === 'admin' && !empty($subadminPerformance)): ?>
    $('#subadminPerformanceTable').DataTable({
        pageLength: 10,
        order: [[1, 'desc']],
        responsive: true,
        dom: '<"top"Bf>rt<"bottom"lip><"clear">',
        buttons: [
            {
                extend: 'excel',
                text: 'Export to Excel',
                className: 'btn btn-success btn-sm',
                title: 'Subadmin Performance',
                exportOptions: {
                    columns: ':visible'
                }
            }
        ],
        language: {
            emptyTable: "No subadmin data found for selected filters",
            zeroRecords: "No matching subadmin data found"
        }
    });
    <?php endif; ?>

    var transactionTable = $('#transactionTable').DataTable({
        pageLength: 10,
        order: [[0, 'desc']],
        responsive: true,
        dom: '<"top"Bf>rt<"bottom"lip><"clear">',
        buttons: [
            {
                extend: 'excel',
                text: 'Export to Excel',
                className: 'btn btn-success btn-sm',
                title: 'Transaction Details',
                exportOptions: {
                    columns: ':visible'
                }
            }
        ],
        language: {
            emptyTable: "No transactions found for selected filters",
            zeroRecords: "No matching transactions found"
        },
        createdRow: function(row, data, dataIndex) {
            $(row).attr('data-details', data.details);
        }
    });

    // Toggle transaction details
    $('#toggleDetails').click(function(e) {
        e.preventDefault();
        
        if ($(this).text() === "Show Details") {
            // Add details rows
            $('#transactionTable tbody tr').each(function() {
                var details = $(this).data('details');
                if (details && !$(this).next().hasClass('details-row')) {
                    var detailsHtml = `
                        <tr class="details-row">
                            <td colspan="6" class="details-cell">
                                <div class="details-content bg-light">
                                    <strong>Additional Details:</strong><br>
                                    ${details.reference_number ? `<div><strong>Reference:</strong> ${details.reference_number}</div>` : ''}
                                    ${details.payment_method ? `<div><strong>Payment Method:</strong> ${details.payment_method}</div>` : ''}
                                    ${details.status ? `<div><strong>Status:</strong> ${details.status}</div>` : ''}
                                </div>
                            </td>
                        </tr>
                    `;
                    $(this).after(detailsHtml);
                }
            });
            $(this).text("Hide Details");
        } else {
            // Remove details rows
            $('.details-row').remove();
            $(this).text("Show Details");
        }
    });

    // Monthly Trend Chart
    const trendCtx = document.getElementById('monthlyTrendChart').getContext('2d');
    const monthlyTrendChart = new Chart(trendCtx, {
        type: 'line',
        data: {
            labels: <?= json_encode(array_column($trendData, 'month')) ?>,
            datasets: [
                {
                    label: 'Income',
                    data: <?= json_encode(array_column($trendData, 'income')) ?>,
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    tension: 0.3,
                    fill: true
                },
                {
                    label: 'Expense',
                    data: <?= json_encode(array_column($trendData, 'expense')) ?>,
                    borderColor: '#dc3545',
                    backgroundColor: 'rgba(220, 53, 69, 0.1)',
                    tension: 0.3,
                    fill: true
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': ₹' + context.raw.toLocaleString('en-IN');
                        }
                    }
                },
                legend: {
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '₹' + value.toLocaleString('en-IN');
                        }
                    }
                }
            }
        }
    });

    // Category Breakdown Chart
    const categoryCtx = document.getElementById('categoryBreakdownChart').getContext('2d');
    
    // Prepare data for chart
    const categoryLabels = [];
    const incomeData = [];
    const expenseData = [];
    
    <?php 
    $categoryChartData = [];
    foreach ($categoryData as $cat) {
        $name = $cat['category_name'] ?? 'Uncategorized';
        if (!isset($categoryChartData[$name])) {
            $categoryChartData[$name] = ['income' => 0, 'expense' => 0];
        }
        $categoryChartData[$name][$cat['transaction_type']] = $cat['total'];
    }
    
    foreach ($categoryChartData as $name => $values) {
        echo "categoryLabels.push('" . addslashes($name) . "');";
        echo "incomeData.push(" . $values['income'] . ");";
        echo "expenseData.push(" . $values['expense'] . ");";
    }
    ?>
    
    const categoryBreakdownChart = new Chart(categoryCtx, {
        type: 'bar',
        data: {
            labels: categoryLabels,
            datasets: [
                {
                    label: 'Income',
                    data: incomeData,
                    backgroundColor: 'rgba(40, 167, 69, 0.7)',
                    borderColor: 'rgba(40, 167, 69, 1)',
                    borderWidth: 1
                },
                {
                    label: 'Expense',
                    data: expenseData,
                    backgroundColor: 'rgba(220, 53, 69, 0.7)',
                    borderColor: 'rgba(220, 53, 69, 1)',
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': ₹' + context.raw.toLocaleString('en-IN');
                        }
                    }
                },
                legend: {
                    position: 'top',
                }
            },
            scales: {
                x: {
                    stacked: true,
                },
                y: {
                    stacked: false,
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '₹' + value.toLocaleString('en-IN');
                        }
                    }
                }
            }
        }
    });
    
    // Export buttons
    $('#exportUserSummary').click(function() {
        $('#userSummaryTable').DataTable().button('.buttons-excel').trigger();
    });
    
    $('#exportCategoryBreakdown').click(function() {
        $('#categoryTable').DataTable().button('.buttons-excel').trigger();
    });
    
    $('#exportTransactionDetails').click(function() {
        transactionTable.button('.buttons-excel').trigger();
    });
    
    <?php if ($_SESSION['usertype'] === 'admin' && !empty($subadminPerformance)): ?>
    $('#exportSubadminPerformance').click(function() {
        $('#subadminPerformanceTable').DataTable().button('.buttons-excel').trigger();
    });
    <?php endif; ?>
});
</script>
</body>
</html>