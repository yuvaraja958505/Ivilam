<?php
include('../../config/config.inc.php'); 
include('../../require/header.php');

$successMsg = '';
$errorMsg = '';

$userId = $_SESSION['usertypeid'] ?? 0;
$usertype = $_SESSION['usertype'] ?? '';
$createdbyname = '';
$masteradminId = null;

// Set masteradminId based on usertype
if ($usertype === 'subuser') {
    $stmt = $db->prepare("SELECT subadmin FROM staffs WHERE id = ?");
    $stmt->execute([$userId]);
    $subadminId = $stmt->fetchColumn();

    $stmt = $db->prepare("SELECT masterid FROM subadmin WHERE id = ?");
    $stmt->execute([$subadminId]);
    $masteradminId = $stmt->fetchColumn();
} elseif ($usertype === 'subadmin') {
    $stmt = $db->prepare("SELECT masterid FROM subadmin WHERE id = ?");
    $stmt->execute([$userId]);
    $masteradminId = $stmt->fetchColumn();
} elseif ($usertype === 'admin') {
    $masteradminId = $userId;
}

// Handle delete action
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    
    try {
        // Check if user has permission to delete this transaction
        $checkStmt = $db->prepare("SELECT created_by FROM self_transfer WHERE id = ?");
        $checkStmt->execute([$delete_id]);
        $created_by = $checkStmt->fetchColumn();
        
        if ($created_by == $userId || $usertype === 'admin' || $usertype === 'subadmin') {
            $deleteStmt = $db->prepare("DELETE FROM self_transfer WHERE id = ?");
            if ($deleteStmt->execute([$delete_id])) {
                $_SESSION['successMsg'] = "Transaction deleted successfully.";
            } else {
                $_SESSION['errorMsg'] = "Failed to delete transaction.";
            }
        } else {
            $_SESSION['errorMsg'] = "You don't have permission to delete this transaction.";
        }
        
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } catch (PDOException $e) {
        $_SESSION['errorMsg'] = "Error deleting transaction: " . $e->getMessage();
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Fetch all names from self_transfer table for dropdowns
$allNames = [];
try {
    $nameQuery = "SELECT DISTINCT from_name as name FROM self_transfer WHERE created_by = ?
                 UNION 
                 SELECT DISTINCT to_name as name FROM self_transfer WHERE created_by = ?
                 ORDER BY name";
    $stmt = $db->prepare($nameQuery);
    $stmt->execute([$userId, $userId]);
    $allNames = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // If no names exist, add some default options
    if (empty($allNames)) {
        $allNames = [
            ['name' => 'Cash'],
            ['name' => 'Bank Account'],
            ['name' => 'Digital Wallet'],
            ['name' => 'Savings'],
            ['name' => 'Investment']
        ];
    }
} catch (PDOException $e) {
    $errorMsg = "Error fetching names: " . $e->getMessage();
    // Fallback names if query fails
    $allNames = [
        ['name' => 'Cash'],
        ['name' => 'Bank Account'],
        ['name' => 'Digital Wallet']
    ];
}

// Get user summary data
$userSummary = [];
try {
    // Build where clause based on user type
    $whereClause = "";
    $params = [];
    
    if ($usertype === 'admin') {
        // Admin can see all transactions under their master account
        $whereClause = "WHERE i.created_by = ? OR EXISTS (
            SELECT 1 FROM subadmin s WHERE s.masterid = ? AND s.id = i.created_by
        ) OR EXISTS (
            SELECT 1 FROM staffs st 
            INNER JOIN subadmin sa ON st.subadmin = sa.id 
            WHERE sa.masterid = ? AND st.id = i.created_by
        )";
        $params = [$userId, $userId, $userId];
    } elseif ($usertype === 'subadmin') {
        // Subadmin can see their own transactions and their staff's transactions
        $whereClause = "WHERE i.created_by = ? OR EXISTS (
            SELECT 1 FROM staffs st WHERE st.subadmin = ? AND st.id = i.created_by
        )";
        $params = [$userId, $userId];
    } else {
        // Regular users can only see their own transactions
        $whereClause = "WHERE i.created_by = ?";
        $params = [$userId];
    }

    $userQuery = "
        SELECT 
            i.created_by,
            COALESCE(m.name, s.name, st.staff_name) as user_name,
            SUM(CASE WHEN i.transaction_type = 'income' THEN i.amount ELSE 0 END) as total_income,
            SUM(CASE WHEN i.transaction_type = 'expense' THEN i.amount ELSE 0 END) as total_expense,
            COUNT(CASE WHEN i.transaction_type = 'income' THEN 1 ELSE NULL END) as income_count,
            COUNT(CASE WHEN i.transaction_type = 'expense' THEN 1 ELSE NULL END) as expense_count,
            (SUM(CASE WHEN i.transaction_type = 'income' THEN i.amount ELSE 0 END) - 
             SUM(CASE WHEN i.transaction_type = 'expense' THEN i.amount ELSE 0 END)) as net_balance
        FROM incomeexpense i
        LEFT JOIN masteradmin m ON m.id = i.created_by
        LEFT JOIN subadmin s ON s.id = i.created_by
        LEFT JOIN staffs st ON st.id = i.created_by
        $whereClause
        GROUP BY i.created_by, user_name
        ORDER BY total_income DESC
    ";
    
    $userStmt = $db->prepare($userQuery);
    $userStmt->execute($params);
    $userSummary = $userStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errorMsg = "Error fetching user summary: " . $e->getMessage();
}

// Create account names for dropdown from user summary
$accountNames = [];
foreach ($userSummary as $summary) {
    $accountNames[] = ['name' => $summary['user_name']];
}

// If no account names from summary, use allNames
if (empty($accountNames)) {
    $accountNames = $allNames;
}

// Check if we're editing an existing transaction
$editMode = false;
$editId = null;
$transactionToEdit = null;

if (isset($_GET['edit_id'])) {
    $editId = intval($_GET['edit_id']);
    
    try {
        // Check if user has permission to edit this transaction
        $checkStmt = $db->prepare("SELECT * FROM self_transfer WHERE id = ?");
        $checkStmt->execute([$editId]);
        $transactionToEdit = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($transactionToEdit && ($transactionToEdit['created_by'] == $userId || $usertype === 'admin' || $usertype === 'subadmin')) {
            $editMode = true;
        } else {
            $errorMsg = "You don't have permission to edit this transaction.";
        }
    } catch (PDOException $e) {
        $errorMsg = "Error fetching transaction: " . $e->getMessage();
    }
}

// Fetch all self-transfer transactions
$transactions = [];
try {
    // Build where clause based on user type
    $whereClause = "WHERE st.created_by = ?";
    $params = [$userId];
    
    if ($usertype === 'admin') {
        // Admin can see all transactions under their master account
        $whereClause = "WHERE st.created_by = ? OR EXISTS (
            SELECT 1 FROM subadmin s WHERE s.masterid = ? AND s.id = st.created_by
        ) OR EXISTS (
            SELECT 1 FROM staffs stf 
            INNER JOIN subadmin sa ON stf.subadmin = sa.id 
            WHERE sa.masterid = ? AND stf.id = st.created_by
        )";
        $params = [$userId, $userId, $userId];
    } elseif ($usertype === 'subadmin') {
        // Subadmin can see their own transactions and their staff's transactions
        $whereClause = "WHERE st.created_by = ? OR EXISTS (
            SELECT 1 FROM staffs stf WHERE stf.subadmin = ? AND stf.id = st.created_by
        )";
        $params = [$userId, $userId];
    }

    $transactionQuery = "
        SELECT 
            st.*,
            COALESCE(m.name, s.name, stf.staff_name) as creator_name
        FROM self_transfer st
        LEFT JOIN masteradmin m ON m.id = st.created_by
        LEFT JOIN subadmin s ON s.id = st.created_by
        LEFT JOIN staffs stf ON stf.id = st.created_by
        $whereClause
        ORDER BY st.transaction_date DESC, st.id DESC
    ";
    
    $transactionStmt = $db->prepare($transactionQuery);
    $transactionStmt->execute($params);
    $transactions = $transactionStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errorMsg = "Error fetching transactions: " . $e->getMessage();
}

// POST submission: Save or Update transaction
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_transaction']) || isset($_POST['update_transaction'])) {
        $transaction_date = $_POST['transaction_date'] ?? date('Y-m-d');
        $transaction_mode = $_POST['transaction_mode'] ?? 'cash';
        $from_name = $_POST['from_name'] ?? '';
        $to_name = $_POST['to_name'] ?? '';
        $description = trim($_POST['description'] ?? '');
        $amount = $_POST['self_amount'] ?? 0;
        $created_by = $userId;
        $update_id = $_POST['update_id'] ?? null;

        // Get creator name from users table
        try {
            $stmt = $db->prepare("SELECT name FROM users WHERE typeid = ? AND type = ?");
            $stmt->execute([$userId, $usertype]);
            $createdbyname = $stmt->fetchColumn();
            
            // If not found, try to get from the specific table as fallback
            if (!$createdbyname) {
                if ($usertype === 'subuser') {
                    $stmt = $db->prepare("SELECT staff_name FROM staffs WHERE id = ?");
                    $stmt->execute([$userId]);
                    $createdbyname = $stmt->fetchColumn();
                } elseif ($usertype === 'subadmin') {
                    $stmt = $db->prepare("SELECT name FROM subadmin WHERE id = ?");
                    $stmt->execute([$userId]);
                    $createdbyname = $stmt->fetchColumn();
                } elseif ($usertype === 'admin') {
                    $stmt = $db->prepare("SELECT name FROM masteradmin WHERE id = ?");
                    $stmt->execute([$userId]);
                    $createdbyname = $stmt->fetchColumn();
                }
            }
        } catch (PDOException $e) {
            $errorMsg = "Error fetching creator name: " . $e->getMessage();
        }

        // Validation
        if (empty($from_name)) {
            $errorMsg = "From Name is required.";
        } elseif (empty($to_name)) {
            $errorMsg = "To Name is required.";
        } elseif ($from_name === $to_name) {
            $errorMsg = "From Name and To Name cannot be the same.";
        } elseif ($description === '') {
            $errorMsg = "Description is required.";
        } elseif (!is_numeric($amount) || floatval($amount) <= 0) {
            $errorMsg = "Please enter a valid amount greater than zero.";
        } else {
            try {
                // Determine transaction type based on context
                $transaction_type = 'transfer'; // Default
                
                if (isset($_POST['update_transaction']) && $update_id) {
                    // Update existing transaction
                    $stmt = $db->prepare("UPDATE self_transfer 
                        SET transaction_date = :transaction_date, 
                            mode = :mode, 
                            from_name = :from_name, 
                            to_name = :to_name, 
                            description = :description, 
                            self_amount = :self_amount, 
                            transaction_type = :transaction_type
                        WHERE id = :id AND created_by = :created_by");
                    
                    $stmt->bindParam(':id', $update_id);
                    $stmt->bindParam(':transaction_date', $transaction_date);
                    $stmt->bindParam(':mode', $transaction_mode);
                    $stmt->bindParam(':from_name', $from_name);
                    $stmt->bindParam(':to_name', $to_name);
                    $stmt->bindParam(':description', $description);
                    $stmt->bindParam(':self_amount', $amount);
                    $stmt->bindParam(':transaction_type', $transaction_type);
                    $stmt->bindParam(':created_by', $created_by);
                    
                    if ($stmt->execute()) {
                        $_SESSION['successMsg'] = "Transaction updated successfully.";
                        header("Location: " . $_SERVER['PHP_SELF']);
                        exit();
                    } else {
                        $errorMsg = "Failed to update transaction.";
                    }
                } else {
                    // Insert new transaction
                    $stmt = $db->prepare("INSERT INTO self_transfer 
                        (transaction_date, mode, from_name, to_name, description, self_amount, transaction_type, created_by) 
                        VALUES 
                        (:transaction_date, :mode, :from_name, :to_name, :description, :self_amount, :transaction_type, :created_by)");

                    $stmt->bindParam(':transaction_date', $transaction_date);
                    $stmt->bindParam(':mode', $transaction_mode);
                    $stmt->bindParam(':from_name', $from_name);
                    $stmt->bindParam(':to_name', $to_name);
                    $stmt->bindParam(':description', $description);
                    $stmt->bindParam(':self_amount', $amount);
                    $stmt->bindParam(':transaction_type', $transaction_type);
                    $stmt->bindParam(':created_by', $created_by);
                    

                    if ($stmt->execute()) {
                        $_SESSION['successMsg'] = "Transaction saved successfully.";
                        header("Location: " . $_SERVER['PHP_SELF']);
                        exit();
                    } else {
                        $errorMsg = "Failed to save transaction.";
                    }
                }
            } catch (PDOException $e) {
                $errorMsg = "Error: " . $e->getMessage();
            }
        }
    }
}

// Success message after redirect
if (isset($_SESSION['successMsg'])) {
    $successMsg = $_SESSION['successMsg'];
    unset($_SESSION['successMsg']);
}

// Error message after redirect
if (isset($_SESSION['errorMsg'])) {
    $errorMsg = $_SESSION['errorMsg'];
    unset($_SESSION['errorMsg']);
}

// Form data setup
if ($editMode && $transactionToEdit) {
    $formData = [
        'transaction_date' => $transactionToEdit['transaction_date'],
        'transaction_mode' => $transactionToEdit['mode'],
        'from_name' => $transactionToEdit['from_name'],
        'to_name' => $transactionToEdit['to_name'],
        'description' => $transactionToEdit['description'],
        'self_amount' => $transactionToEdit['self_amount'],
        'update_id' => $transactionToEdit['id']
    ];
} else {
    $formData = ($successMsg) ? [
        'transaction_date' => date('Y-m-d'),
        'transaction_mode' => 'cash',
        'from_name' => '',
        'to_name' => '',
        'description' => '',
        'self_amount' => '0.00',
        'update_id' => null
    ] : [
        'transaction_date' => $_POST['transaction_date'] ?? date('Y-m-d'),
        'transaction_mode' => $_POST['transaction_mode'] ?? 'cash',
        'from_name' => $_POST['from_name'] ?? '',
        'to_name' => $_POST['to_name'] ?? '',
        'description' => $_POST['description'] ?? '',
        'self_amount' => $_POST['self_amount'] ?? '0.00',
        'update_id' => $_POST['update_id'] ?? null
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .card {
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .card-header {
            background: linear-gradient(45deg, #4e73df, #224abe);
            color: white;
            border-radius: 10px 10px 0 0 !important;
        }
        .btn-primary {
            background: linear-gradient(45deg, #4e73df, #224abe);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(45deg, #224abe, #4e73df);
        }
        .btn-warning {
            background: linear-gradient(45deg, #f6c23e, #dda20a);
            border: none;
        }
        .btn-warning:hover {
            background: linear-gradient(45deg, #dda20a, #f6c23e);
        }
        .table th {
            background-color: #4e73df;
            color: white;
        }
        .badge-income {
            background-color: #1cc88a;
        }
        .badge-expense {
            background-color: #e74a3b;
        }
        .summary-card {
            border-left: 5px solid;
            transition: transform 0.3s;
        }
        .summary-card:hover {
            transform: translateY(-5px);
        }
        .summary-income {
            border-left-color: #1cc88a;
        }
        .summary-expense {
            border-left-color: #e74a3b;
        }
        .summary-balance {
            border-left-color: #4e73df;
        }
        .form-control:focus, .form-select:focus {
            border-color: #4e73df;
            box-shadow: 0 0 0 0.25rem rgba(78, 115, 223, 0.25);
        }
        .transaction-form {
            background-color: #f8f9fc;
            padding: 20px;
            border-radius: 10px;
        }
        .stats-icon {
            font-size: 2rem;
            opacity: 0.7;
        }
        .account-summary {
            background: linear-gradient(45deg, #f8f9fc, #e9ecef);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 5px solid #4e73df;
        }
        .account-summary h6 {
            color: #4e73df;
            border-bottom: 1px solid #dee2e6;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        .summary-label {
            font-weight: 500;
        }
        .summary-value {
            font-weight: 600;
        }
        .income-value {
            color: #1cc88a;
        }
        .expense-value {
            color: #e74a3b;
        }
        .balance-value {
            color: #4e73df;
            font-size: 1.1em;
        }
        .transaction-table {
            margin-top: 30px;
        }
        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
        }
        .badge-transfer {
            background-color: #6f42c1;
        }
        .action-buttons {
            white-space: nowrap;
        }
        .action-buttons .btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        .delete-confirm {
            display: inline-block;
        }
    </style>
</head>
<body>
<div class="content-page">
    <div class="content container-fluid" style="min-height: 85vh;">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">Transaction Report</h1>
            <div class="breadcrumb">
                <span class="me-1"><i class="fas fa-home"></i></span>
                <span>Dashboard</span> > <span>Transactions</span>
            </div>
        </div>

        <!-- Alerts for success/error messages -->
        <?php if ($successMsg): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?= $successMsg ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($errorMsg): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?= $errorMsg ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <!-- Summary Cards -->
        <div class="row">
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card summary-card summary-income h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                    Total Income</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">
                                    ₹<?= number_format(array_sum(array_column($userSummary, 'total_income')), 2) ?>
                                </div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-dollar-sign stats-icon text-success"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card summary-card summary-expense h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                    Total Expense</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">
                                    ₹<?= number_format(array_sum(array_column($userSummary, 'total_expense')), 2) ?>
                                </div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-wallet stats-icon text-danger"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card summary-card summary-balance h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                    Net Balance</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">
                                    ₹<?= number_format(
                                        array_sum(array_column($userSummary, 'total_income')) - 
                                        array_sum(array_column($userSummary, 'total_expense')), 
                                        2
                                    ) ?>
                                </div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-balance-scale stats-icon text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card summary-card h-100 py-2" style="border-left-color: #f6c23e;">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                    Total Users</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">
                                    <?= count($userSummary) ?>
                                </div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-users stats-icon text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <div class="col-lg-8">
                <!-- Add/Edit Transaction Form -->
                <div class="card shadow">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas <?= $editMode ? 'fa-edit' : 'fa-plus-circle' ?> me-2"></i>
                            <?= $editMode ? 'Edit Transaction' : 'Add New Transaction' ?>
                            <?php if ($editMode): ?>
                                <a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn btn-sm btn-outline-light float-end">
                                    <i class="fas fa-times me-1"></i> Cancel Edit
                                </a>
                            <?php endif; ?>
                        </h5>
                    </div>
                    <div class="card-body transaction-form">
                        <form method="POST" id="transactionForm">
                            <?php if ($editMode): ?>
                                <input type="hidden" name="update_transaction" value="1">
                                <input type="hidden" name="update_id" value="<?= $formData['update_id'] ?>">
                            <?php else: ?>
                                <input type="hidden" name="save_transaction" value="1">
                            <?php endif; ?>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Transaction Date</label>
                                    <input type="date" class="form-control" name="transaction_date" 
                                           value="<?= $formData['transaction_date'] ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Mode</label>
                                    <select class="form-select" name="transaction_mode" required>
                                        <option value="cash" <?= $formData['transaction_mode'] === 'cash' ? 'selected' : '' ?>>Cash</option>
                                        <option value="bank" <?= $formData['transaction_mode'] === 'bank' ? 'selected' : '' ?>>Bank Transfer</option>
                                        <option value="upi" <?= $formData['transaction_mode'] === 'upi' ? 'selected' : '' ?>>UPI</option>
                                        <option value="card" <?= $formData['transaction_mode'] === 'card' ? 'selected' : '' ?>>Card</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">From Name</label>
                                    <select class="form-select" name="from_name" id="from_name" required>
                                        <option value="">Select From Name</option>
                                        <?php foreach ($accountNames as $account): ?>
                                            <option value="<?= htmlspecialchars($account['name']) ?>" 
                                                <?= $formData['from_name'] == $account['name'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($account['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">To Name</label>
                                    <select class="form-select" name="to_name" id="to_name" required>
                                        <option value="">Select To Name</option>
                                        <?php foreach ($accountNames as $account): ?>
                                            <option value="<?= htmlspecialchars($account['name']) ?>" 
                                                <?= $formData['to_name'] == $account['name'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($account['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Amount (₹)</label>
                                    <input type="number" class="form-control" name="self_amount" 
                                           step="0.01" min="0.01" value="<?= $formData['self_amount'] ?>" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" rows="3" required><?= $formData['description'] ?></textarea>
                            </div>
                            
                            <div class="text-center">
                                <button type="submit" class="btn <?= $editMode ? 'btn-warning' : 'btn-primary' ?> px-4 py-2">
                                    <i class="fas <?= $editMode ? 'fa-sync' : 'fa-save' ?> me-2"></i>
                                    <?= $editMode ? 'Update Transaction' : 'Save Transaction' ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Transaction Table -->
                <div class="card shadow transaction-table">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Transaction History</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>From</th>
                                        <th>To</th>
                                        <th>Amount</th>
                                        <th>Mode</th>
                                        <th>Description</th>
                                        <th>Created By</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($transactions)): ?>
                                        <?php foreach ($transactions as $transaction): ?>
                                            <tr>
                                                <td><?= date('d M Y', strtotime($transaction['transaction_date'])) ?></td>
                                                <td><?= htmlspecialchars($transaction['from_name']) ?></td>
                                                <td><?= htmlspecialchars($transaction['to_name']) ?></td>
                                                <td>₹<?= number_format($transaction['self_amount'], 2) ?></td>
                                                <td>
                                                    <span class="badge bg-info text-capitalize">
                                                        <?= htmlspecialchars($transaction['mode']) ?>
                                                    </span>
                                                </td>
                                                <td><?= htmlspecialchars($transaction['description']) ?></td>
                                                <td><?= htmlspecialchars($transaction['creator_name'] ?? 'Unknown') ?></td>
                                                <td class="action-buttons">
                                                    <a href="?edit_id=<?= $transaction['id'] ?>" class="btn btn-sm btn-warning" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="#" class="btn btn-sm btn-danger delete-btn" 
                                                       data-id="<?= $transaction['id'] ?>" title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center">No transactions found</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right Side Column for Account Summary -->
            <div class="col-lg-4">
                <div class="card shadow">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Account Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="account-summary" id="fromAccountSummary">
                            <h6>From Account: <span id="fromAccountName">None selected</span></h6>
                            <div class="summary-item">
                                <span class="summary-label">Total Income:</span>
                                <span class="summary-value income-value" id="fromIncome">₹0.00</span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Total Expense:</span>
                                <span class="summary-value expense-value" id="fromExpense">₹0.00</span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Balance:</span>
                                <span class="summary-value balance-value" id="fromBalance">₹0.00</span>
                            </div>
                        </div>
                        
                        <div class="account-summary" id="toAccountSummary">
                            <h6>To Account: <span id="toAccountName">None selected</span></h6>
                            <div class="summary-item">
                                <span class="summary-label">Total Income:</span>
                                <span class="summary-value income-value" id="toIncome">₹0.00</span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Total Expense:</span>
                                <span class="summary-value expense-value" id="toExpense">₹0.00</span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Balance:</span>
                                <span class="summary-value balance-value" id="toBalance">₹0.00</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalLabel">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to delete this transaction? This action cannot be undone.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="confirmDelete" class="btn btn-danger">Delete</a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Create a mapping of account names to their summary data
    const accountData = {
        <?php foreach ($userSummary as $summary): ?>
            "<?= addslashes($summary['user_name']) ?>": {
                income: <?= $summary['total_income'] ?>,
                expense: <?= $summary['total_expense'] ?>,
                balance: <?= $summary['net_balance'] ?>
            },
        <?php endforeach; ?>
    };

    // Function to update account summary
    function updateAccountSummary(accountName, prefix) {
        const summaryElement = document.getElementById(prefix + 'AccountSummary');
        const nameElement = document.getElementById(prefix + 'AccountName');
        const incomeElement = document.getElementById(prefix + 'Income');
        const expenseElement = document.getElementById(prefix + 'Expense');
        const balanceElement = document.getElementById(prefix + 'Balance');
        
        if (accountName && accountData[accountName]) {
            const data = accountData[accountName];
            nameElement.textContent = accountName;
            incomeElement.textContent = '₹' + data.income.toFixed(2);
            expenseElement.textContent = '₹' + data.expense.toFixed(2);
            balanceElement.textContent = '₹' + data.balance.toFixed(2);
            summaryElement.style.display = 'block';
        } else {
            nameElement.textContent = 'None selected';
            incomeElement.textContent = '₹0.00';
            expenseElement.textContent = '₹0.00';
            balanceElement.textContent = '₹0.00';
            
            // Hide the summary if no account is selected
            if (!accountName) {
                summaryElement.style.display = 'none';
            } else {
                // Account name exists but no data (like Cash, Bank, etc.)
                nameElement.textContent = accountName;
                incomeElement.textContent = '₹0.00';
                expenseElement.textContent = '₹0.00';
                balanceElement.textContent = '₹0.00';
                summaryElement.style.display = 'block';
            }
        }
    }

    // Add event listeners to the dropdowns
    document.getElementById('from_name').addEventListener('change', function() {
        updateAccountSummary(this.value, 'from');
    });

    document.getElementById('to_name').addEventListener('change', function() {
        updateAccountSummary(this.value, 'to');
    });

    // Initialize with current values if any
    document.addEventListener('DOMContentLoaded', function() {
        const fromValue = document.getElementById('from_name').value;
        const toValue = document.getElementById('to_name').value;
        
        if (fromValue) updateAccountSummary(fromValue, 'from');
        if (toValue) updateAccountSummary(toValue, 'to');
        
        // Set up delete confirmation modal
        const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
        const deleteButtons = document.querySelectorAll('.delete-btn');
        const confirmDelete = document.getElementById('confirmDelete');
        
        deleteButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const id = this.getAttribute('data-id');
                confirmDelete.href = '?delete_id=' + id;
                deleteModal.show();
            });
        });
    });

    // Form validation
    document.getElementById('transactionForm').addEventListener('submit', function(e) {
        const amount = document.querySelector('input[name="self_amount"]');
        const fromName = document.getElementById('from_name');
        const toName = document.getElementById('to_name');
        
        if (parseFloat(amount.value) <= 0) {
            e.preventDefault();
            alert('Please enter a valid amount greater than zero.');
            amount.focus();
            return;
        }
        
        if (fromName.value === toName.value) {
            e.preventDefault();
            alert('From Name and To Name cannot be the same.');
            fromName.focus();
            return;
        }
    });
    
    // Add animation to summary cards
    document.querySelectorAll('.summary-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.boxShadow = '0 0 15px rgba(0,0,0,0.2)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.boxShadow = '';
        });
    });
</script>
</body>
</html>

<?php include('../../require/footer.php'); ?>