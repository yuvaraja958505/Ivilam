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

// Get filter parameters
$from_date = $_GET['from_date'] ?? date('Y-m-01');
$to_date = $_GET['to_date'] ?? date('Y-m-d');
$category_id = $_GET['category_id'] ?? null;
$transaction_type = $_GET['transaction_type'] ?? null;

// Validate dates
if (!DateTime::createFromFormat('Y-m-d', $from_date)) {
    $from_date = date('Y-m-01');
}
if (!DateTime::createFromFormat('Y-m-d', $to_date)) {
    $to_date = date('Y-m-d');
}

// Build query based on user type filters
$where = [];
$params = [];

// User type filters (your existing code here)
if ($_SESSION['usertype'] === 'subuser') {
    $where[] = "i.created_by = ?";
    $params[] = $_SESSION['usertypeid'];
} elseif ($_SESSION['usertype'] === 'subadmin') {
    $staffStmt = $db->prepare("SELECT id FROM staffs WHERE subadmin = :subadmin");
    $staffStmt->execute([':subadmin' => $_SESSION['usertypeid']]);
    $staffIds = $staffStmt->fetchAll(PDO::FETCH_COLUMN);
    $allIds = array_merge([$_SESSION['usertypeid']], $staffIds);
    $inClause = implode(',', array_fill(0, count($allIds), '?'));
    $where[] = "i.created_by IN ($inClause)";
    $params = array_values($allIds);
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
    $where[] = "i.created_by IN ($inClause)";
    $params = array_values($allIds);
}

// Date filters
if (!empty($from_date)) {
    $where[] = "i.transaction_date BETWEEN ? AND ?";
    $params[] = $from_date;
    $params[] = $to_date;
}

// Additional filters
if (!empty($category_id)) {
    $where[] = "i.category_id = ?";
    $params[] = $category_id;
}

if (!empty($transaction_type)) {
    $where[] = "i.transaction_type = ?";
    $params[] = $transaction_type;
}

// Get summary data
try {
    $whereClause = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';
    
    $summaryStmt = $db->prepare("
        SELECT 
            i.transaction_type,
            SUM(i.amount) as total
        FROM incomeexpense i
        $whereClause
        GROUP BY i.transaction_type
    ");
    $summaryStmt->execute($params);
    $summaryData = $summaryStmt->fetchAll(PDO::FETCH_ASSOC);
    
    $totalIncome = 0;
    $totalExpense = 0;
    
    foreach ($summaryData as $row) {
        if ($row['transaction_type'] == 'income') {
            $totalIncome = $row['total'];
        } else {
            $totalExpense = $row['total'];
        }
    }
    
    $netProfit = $totalIncome - $totalExpense;
    
    // Category breakdown
    $categoryStmt = $db->prepare("
        SELECT 
            c.id as category_id,
            c.name as category_name,
            COALESCE(SUM(CASE WHEN i.transaction_type = 'income' THEN i.amount ELSE 0 END), 0) as total_income,
            COALESCE(SUM(CASE WHEN i.transaction_type = 'expense' THEN i.amount ELSE 0 END), 0) as total_expense
        FROM category c
        LEFT JOIN incomeexpense i ON c.id = i.category_id $whereClause
        GROUP BY c.id, c.name
        HAVING (COALESCE(SUM(CASE WHEN i.transaction_type = 'income' THEN i.amount ELSE 0 END), 0) + COALESCE(SUM(CASE WHEN i.transaction_type = 'expense' THEN i.amount ELSE 0 END), 0)) != 0
        ORDER BY (COALESCE(SUM(CASE WHEN i.transaction_type = 'income' THEN i.amount ELSE 0 END), 0) - COALESCE(SUM(CASE WHEN i.transaction_type = 'expense' THEN i.amount ELSE 0 END), 0)) DESC
    ");
    $categoryStmt->execute($params);
    $categoryData = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $errors[] = "Database error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Category Breakdown Report</title>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" />
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.3.6/css/buttons.bootstrap5.min.css" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        .text-balance-positive {
            color: #28a745 !important;
            font-weight: bold;
        }
        .text-balance-negative {
            color: #dc3545 !important;
            font-weight: bold;
        }
        .text-balance-zero {
            color: #6c757d !important;
            font-weight: bold;
        }
        .summary-table th {
            white-space: nowrap;
            background-color: #f8f9fa;
        }
        /* Ensure the color applies to table cells */
        .table td.text-balance-positive,
        .table td.text-balance-negative,
        .table td.text-balance-zero {
            font-weight: bold;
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
                        <h5 class="mb-0">Category Breakdown Report</h5>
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
                                <div class="card">
                                    <div class="card-body text-center">
                                        <h6 class="card-title text-muted">Total Income</h6>
                                        <h3 class="text-success">₹<?= number_format($totalIncome, 2) ?></h3>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <h6 class="card-title text-muted">Total Expense</h6>
                                        <h3 class="text-danger">₹<?= number_format($totalExpense, 2) ?></h3>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <h6 class="card-title text-muted">Net Balance</h6>
                                        <h3 class="<?= $netProfit >= 0 ? 'text-success' : 'text-danger' ?>">
                                            ₹<?= number_format($netProfit, 2) ?>
                                        </h3>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Category Breakdown Table -->
                        <div class="row">
                            <div class="col-12">
                                <div class="card shadow">
                                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0">Detailed Category Breakdown</h6>
                                        <button id="exportCategoryBreakdown" class="btn btn-success btn-sm">Export to Excel</button>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-hover summary-table" id="categoryTable">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Category</th>
                                                        <th>Income</th>
                                                        <th>Category</th>
                                                        <th>Expense</th>
                                                        <th>Balance</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php 
                                                    $totalCalculatedIncome = 0;
                                                    $totalCalculatedExpense = 0;
                                                    $totalCalculatedBalance = 0;
                                                    
                                                    foreach ($categoryData as $category): 
                                                        $income = floatval($category['total_income']);
                                                        $expense = floatval($category['total_expense']);
                                                        $balance = $income - $expense;
                                                        
                                                        $totalCalculatedIncome += $income;
                                                        $totalCalculatedExpense += $expense;
                                                        $totalCalculatedBalance += $balance;
                                                        
                                                        // Debug output - remove this in production
                                                        // echo "<!-- Income: $income, Expense: $expense, Balance: $balance -->";
                                                        
                                                        $balanceClass = $balance > 0 ? 'text-balance-positive' : 
                                                                       ($balance < 0 ? 'text-balance-negative' : 'text-balance-zero');
                                                    ?>
                                                    <tr>
                                                        <td><strong><?= htmlspecialchars($category['category_name']) ?></strong></td>
                                                        <td>₹<?= number_format($income, 2) ?></td>
                                                        <td align="left"><strong><?= htmlspecialchars($category['category_name']) ?></strong></td>

                                                        <td>₹<?= number_format($expense, 2) ?></td>
                                                        <td class="<?= $balanceClass ?>">₹<?= number_format($balance, 2) ?></td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                                <tfoot>
                                                    <tr class="table-dark">
                                                        <td><strong>Grand Total</strong></td>
                                                        <td><strong>₹<?= number_format($totalCalculatedIncome, 2) ?></strong></td>
                                                        <td></td>
                                                        <td><strong>₹<?= number_format($totalCalculatedExpense, 2) ?></strong></td>
                                                        <td class="<?= $totalCalculatedBalance >= 0 ? 'text-balance-positive' : 'text-balance-negative' ?>">
                                                            <strong>₹<?= number_format($totalCalculatedBalance, 2) ?></strong>
                                                        </td>
                                                    </tr>
                                                </tfoot>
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

<script>
$(document).ready(function() {
    $('#categoryTable').DataTable({
        pageLength: 25,
        order: [[3, 'desc']],
        responsive: true,
        dom: '<"top"Bf>rt<"bottom"lip><"clear">',
        buttons: [
            {
                extend: 'excel',
                text: 'Export to Excel',
                className: 'btn btn-success btn-sm',
                title: 'Category Breakdown Report',
                filename: 'category_breakdown_<?= date('Y-m-d') ?>',
                exportOptions: {
                    columns: ':visible'
                }
            }
        ],
        language: {
            emptyTable: "No transactions found for selected filters",
            zeroRecords: "No matching transactions found",
            search: "Search categories:",
            paginate: {
                first: "First",
                last: "Last",
                next: "Next",
                previous: "Previous"
            },
            info: "Showing _START_ to _END_ of _TOTAL_ categories",
            infoEmpty: "Showing 0 to 0 of 0 categories",
            lengthMenu: "Show _MENU_ categories"
        },
        columnDefs: [
            {
                targets: [1, 2, 3],
                className: 'text-end'
            }
        ]
    });

    $('#exportCategoryBreakdown').click(function() {
        $('#categoryTable').DataTable().button('.buttons-excel').trigger();
    });
});
</script>
</body>
</html>