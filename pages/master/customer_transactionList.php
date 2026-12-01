<?php

// Include the files
require_once('../../config/config.inc.php');
require_once('../../require/header.php');

// Initialize variables
$errors = [];
$transactions = [];
$categories = [];
$statuses = [];
$modes = ['cash' => 'Cash', 'upi' => 'UPI', 'card' => 'Card'];

// Database connection check
if (!isset($db) || !($db instanceof PDO)) {
    die("Database connection error");
}

// Fetch categories
try {
    $stmtCat = $db->prepare("SELECT id, name FROM category ORDER BY name ASC");
    $stmtCat->execute();
    $categories = $stmtCat->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (PDOException $e) {
    $errors[] = "Error fetching categories: " . $e->getMessage();
}

// Fetch statuses and identify pending status
try {
    $stmtStatus = $db->query("SELECT id, name FROM work_status ORDER BY name ASC");
    $statuses = $stmtStatus->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Find the pending status ID
    $pendingStatusId = null;
    foreach ($statuses as $id => $name) {
        if (strtolower($name) === 'pending') {
            $pendingStatusId = $id;
            break;
        }
    }
    
    if ($pendingStatusId === null) {
        throw new Exception("Pending status not found in work_status table");
    }
} catch (PDOException $e) {
    $errors[] = "Error fetching statuses: " . $e->getMessage();
}

// --- AJAX Request Handling ---
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    ob_clean();
    header('Content-Type: application/json');
    
    try {
        // Handle AJAX Delete Request
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $deleteId = (int)$_POST['delete_id'];
            
            if ($deleteId <= 0) {
                throw new Exception('Invalid transaction ID');
            }

            $stmt = $db->prepare("DELETE FROM incomeexpense WHERE id = :id");
            $stmt->bindParam(':id', $deleteId, PDO::PARAM_INT);
            $stmt->execute();

            echo json_encode(['success' => $stmt->rowCount() > 0]);
            exit;
        }

        // Handle AJAX Get Transaction for Edit
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])) {
            $editId = (int)$_POST['edit_id'];
            
            if ($editId <= 0) {
                throw new Exception('Invalid transaction ID');
            }
            
            $stmt = $db->prepare("SELECT * FROM incomeexpense WHERE id = :id");
            $stmt->bindParam(':id', $editId, PDO::PARAM_INT);
            $stmt->execute();
            $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$transaction) {
                throw new Exception('Transaction not found');
            }
            
            $catStmt = $db->prepare("SELECT id, name FROM category ORDER BY name ASC");
            $catStmt->execute();
            $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true, 
                'data' => $transaction,
                'categories' => $categories,
                'statuses' => $statuses
            ]);
            exit;
        }

        // Handle AJAX Update Transaction
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_id'])) {
            $updateId = (int)$_POST['update_id'];
            
            if ($updateId <= 0) {
                throw new Exception('Invalid transaction ID');
            }

            // Validate required fields
            $required = ['transaction_date', 'transaction_type', 'amount', 'customer_name'];
            foreach ($required as $field) {
                if (empty($_POST[$field])) {
                    throw new Exception("Missing required field: $field");
                }
            }

            // Validate amount is numeric
            if (!is_numeric($_POST['amount'])) {
                throw new Exception("Amount must be a number");
            }

            $stmt = $db->prepare("UPDATE incomeexpense SET
                transaction_date = :transaction_date,
                transaction_type = :transaction_type,
                transaction_mode = :transaction_mode,
                customer_name = :customer_name,
                customer_phone = :customer_phone,
                description = :description,
                amount = :amount,
                work_status_id = :work_status_id,
                category_id = :category_id
                WHERE id = :id
            ");
            
            $transactionDate = $_POST['transaction_date'];
            $transactionType = $_POST['transaction_type'];
            $transactionMode = $_POST['transaction_mode'] ?? 'cash';
            $customerName = $_POST['customer_name'] ?? '';
            $customerPhone = $_POST['customer_phone'] ?? '';
            $description = $_POST['description'] ?? '';
            $amount = (float)$_POST['amount'];
            $workStatusId = !empty($_POST['work_status_id']) ? (int)$_POST['work_status_id'] : 1;
            $categoryId = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
            
            $stmt->bindParam(':transaction_date', $transactionDate);
            $stmt->bindParam(':transaction_type', $transactionType);
            $stmt->bindParam(':transaction_mode', $transactionMode);
            $stmt->bindParam(':customer_name', $customerName);
            $stmt->bindParam(':customer_phone', $customerPhone);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':amount', $amount);
            $stmt->bindParam(':work_status_id', $workStatusId, PDO::PARAM_INT);
            $stmt->bindParam(':category_id', $categoryId, PDO::PARAM_INT);
            $stmt->bindParam(':id', $updateId, PDO::PARAM_INT);
            
            $success = $stmt->execute();

            if ($success) {
                // Fetch updated record to return
                $stmt = $db->prepare("SELECT * FROM incomeexpense WHERE id = :id");
                $stmt->bindParam(':id', $updateId, PDO::PARAM_INT);
                $stmt->execute();
                $updatedTransaction = $stmt->fetch(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Transaction updated successfully',
                    'data' => $updatedTransaction
                ]);
            } else {
                throw new Exception("Failed to update transaction");
            }
            exit;
        }

        // Handle AJAX Work Status Update
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['transaction_id'], $_POST['id'])) {
            $stmt = $db->prepare("UPDATE incomeexpense SET work_status_id = :status_id WHERE id = :transaction_id");
            $stmt->bindParam(':status_id', $_POST['id'], PDO::PARAM_INT);
            $stmt->bindParam(':transaction_id', $_POST['transaction_id'], PDO::PARAM_INT);
            $success = $stmt->execute();
            
            if ($success) {
                $stmt2 = $db->prepare("SELECT name FROM work_status WHERE id = :id");
                $stmt2->bindParam(':id', $_POST['id'], PDO::PARAM_INT);
                $stmt2->execute();
                $statusName = $stmt2->fetchColumn();
                
                echo json_encode(['success' => true, 'name' => $statusName]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Update failed']);
            }
            exit;
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// --- Excel Export Handling ---
if (isset($_GET['export'])) {
    try {
        // Rebuild the query with the same filters as the main page
        $where = ["work_status_id = :pending_status"];
        $params = [':pending_status' => $pendingStatusId];
        $paramTypes = [':pending_status' => PDO::PARAM_INT];

        // User type filters - updated with named parameters
        if ($_SESSION['usertype'] === 'subuser') {
            $where[] = "created_by = :created_by";
            $params[':created_by'] = $_SESSION['usertypeid'];
            $paramTypes[':created_by'] = PDO::PARAM_INT;
        } elseif ($_SESSION['usertype'] === 'subadmin') {
            $staffStmt = $db->prepare("SELECT id FROM staffs WHERE subadmin = :subadmin");
            $staffStmt->bindParam(':subadmin', $_SESSION['usertypeid'], PDO::PARAM_INT);
            $staffStmt->execute();
            $staffIds = $staffStmt->fetchAll(PDO::FETCH_COLUMN);
            $allIds = array_merge([$_SESSION['usertypeid']], $staffIds);
            
            // Create named parameters for each ID
            $inParams = [];
            foreach ($allIds as $i => $id) {
                $param = ":id_$i";
                $inParams[] = $param;
                $params[$param] = $id;
                $paramTypes[$param] = PDO::PARAM_INT;
            }
            $where[] = "created_by IN (" . implode(',', $inParams) . ")";
        } elseif ($_SESSION['usertype'] === 'admin') {
            $subadminStmt = $db->prepare("SELECT id FROM subadmin WHERE masterid = :admin_id");
            $subadminStmt->bindParam(':admin_id', $_SESSION['usertypeid'], PDO::PARAM_INT);
            $subadminStmt->execute();
            $subadminIds = $subadminStmt->fetchAll(PDO::FETCH_COLUMN);

            $staffIds = [];
            if (!empty($subadminIds)) {
                $staffStmt = $db->prepare("SELECT id FROM staffs WHERE subadmin IN (" . 
                    implode(',', array_fill(0, count($subadminIds), '?')) . ")");
                $staffStmt->execute($subadminIds);
                $staffIds = $staffStmt->fetchAll(PDO::FETCH_COLUMN);
            }

            $allIds = array_merge([$_SESSION['usertypeid']], $subadminIds, $staffIds);
            
            // Create named parameters for each ID
            $inParams = [];
            foreach ($allIds as $i => $id) {
                $param = ":admin_id_$i";
                $inParams[] = $param;
                $params[$param] = $id;
                $paramTypes[$param] = PDO::PARAM_INT;
            }
            $where[] = "created_by IN (" . implode(',', $inParams) . ")";
        }

        // Date filters
        if (!empty($_GET['from_date'])) {
            $from_date = $_GET['from_date'];
            if (DateTime::createFromFormat('Y-m-d', $from_date)) {
                $to_date = !empty($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');
                if (DateTime::createFromFormat('Y-m-d', $to_date)) {
                    $where[] = "transaction_date BETWEEN :from_date AND :to_date";
                    $params[':from_date'] = $from_date;
                    $params[':to_date'] = $to_date;
                }
            }
        }

        // Customer name filter
        if (!empty($_GET['customer_name'])) {
            $where[] = "customer_name LIKE :customer_name";
            $params[':customer_name'] = '%' . $_GET['customer_name'] . '%';
        }

        // Mobile number filter
        if (!empty($_GET['mobile'])) {
            $where[] = "customer_phone LIKE :mobile";
            $params[':mobile'] = '%' . $_GET['mobile'] . '%';
        }

        // Category filter
        if (!empty($_GET['category'])) {
            $where[] = "category_id = :category";
            $params[':category'] = (int)$_GET['category'];
            $paramTypes[':category'] = PDO::PARAM_INT;
        }

        // Transaction type filter
        if (!empty($_GET['transaction_type'])) {
            $where[] = "transaction_type = :transaction_type";
            $params[':transaction_type'] = $_GET['transaction_type'];
        }

        $whereClause = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';
        $query = "SELECT * FROM incomeexpense $whereClause ORDER BY transaction_date DESC, id DESC";

        $stmt = $db->prepare($query);
        
        // Bind parameters with their types
        foreach ($params as $key => $value) {
            $type = $paramTypes[$key] ?? PDO::PARAM_STR;
            $stmt->bindValue($key, $value, $type);
        }
        
        $stmt->execute();
        $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Generate Excel file
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="pending_transactions_' . date('Y-m-d') . '.xls"');
        
        echo "<table border='1'>";
        echo "<tr>
                <th>#</th>
                <th>Date</th>
                <th>Type</th>
                <th>Mode</th>
                <th>Customer</th>
                <th>Mobile</th>
                <th>Description</th>
                <th>Amount</th>
                <th>Category</th>
                <th>Created By</th>
                <th>Status</th>
              </tr>";
        
        foreach ($transactions as $index => $row) {
            echo "<tr>";
            echo "<td>" . ($index + 1) . "</td>";
            echo "<td>" . htmlspecialchars($row['transaction_date']) . "</td>";
            echo "<td>" . ucfirst($row['transaction_type']) . "</td>";
            echo "<td>" . ucfirst($row['transaction_mode']) . "</td>";
            echo "<td>" . htmlspecialchars($row['customer_name']) . "</td>";
            echo "<td>" . htmlspecialchars($row['customer_phone']) . "</td>";
            echo "<td>" . htmlspecialchars($row['description']) . "</td>";
            echo "<td>" . number_format($row['amount'], 2) . "</td>";
            echo "<td>" . htmlspecialchars($categories[$row['category_id']] ?? 'N/A') . "</td>";
            echo "<td>" . htmlspecialchars($row['createdbyname'] ?? 'N/A') . "</td>";
            echo "<td>" . htmlspecialchars($statuses[$row['work_status_id']] ?? 'N/A') . "</td>";
            echo "</tr>";
        }
        
        echo "</table>";
        exit;
    } catch (Exception $e) {
        die("Error generating Excel file: " . $e->getMessage());
    }
}

// --- Normal Page Rendering Below ---
// Build query to show only pending transactions
$where = ["work_status_id = :pending_status"];
$params = [':pending_status' => $pendingStatusId];
$paramTypes = [':pending_status' => PDO::PARAM_INT];

// User type filters (updated with named parameters)
if ($_SESSION['usertype'] === 'subuser') {
    $where[] = "created_by = :created_by";
    $params[':created_by'] = $_SESSION['usertypeid'];
    $paramTypes[':created_by'] = PDO::PARAM_INT;
} elseif ($_SESSION['usertype'] === 'subadmin') {
    $staffStmt = $db->prepare("SELECT id FROM staffs WHERE subadmin = :subadmin");
    $staffStmt->bindParam(':subadmin', $_SESSION['usertypeid'], PDO::PARAM_INT);
    $staffStmt->execute();
    $staffIds = $staffStmt->fetchAll(PDO::FETCH_COLUMN);
    $allIds = array_merge([$_SESSION['usertypeid']], $staffIds);
    
    // Create named parameters for each ID
    $inParams = [];
    foreach ($allIds as $i => $id) {
        $param = ":id_$i";
        $inParams[] = $param;
        $params[$param] = $id;
        $paramTypes[$param] = PDO::PARAM_INT;
    }
    $where[] = "created_by IN (" . implode(',', $inParams) . ")";
} elseif ($_SESSION['usertype'] === 'admin') {
    $subadminStmt = $db->prepare("SELECT id FROM subadmin WHERE masterid = :admin_id");
    $subadminStmt->bindParam(':admin_id', $_SESSION['usertypeid'], PDO::PARAM_INT);
    $subadminStmt->execute();
    $subadminIds = $subadminStmt->fetchAll(PDO::FETCH_COLUMN);

    $staffIds = [];
    if (!empty($subadminIds)) {
        $staffStmt = $db->prepare("SELECT id FROM staffs WHERE subadmin IN (" . 
            implode(',', array_fill(0, count($subadminIds), '?')) . ")");
        $staffStmt->execute($subadminIds);
        $staffIds = $staffStmt->fetchAll(PDO::FETCH_COLUMN);
    }

    $allIds = array_merge([$_SESSION['usertypeid']], $subadminIds, $staffIds);
    
    // Create named parameters for each ID
    $inParams = [];
    foreach ($allIds as $i => $id) {
        $param = ":admin_id_$i";
        $inParams[] = $param;
        $params[$param] = $id;
        $paramTypes[$param] = PDO::PARAM_INT;
    }
    $where[] = "created_by IN (" . implode(',', $inParams) . ")";
}

// Date filters
if (!empty($_GET['from_date'])) {
    $from_date = $_GET['from_date'];
    if (DateTime::createFromFormat('Y-m-d', $from_date)) {
        $to_date = !empty($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');
        if (DateTime::createFromFormat('Y-m-d', $to_date)) {
            $where[] = "transaction_date BETWEEN :from_date AND :to_date";
            $params[':from_date'] = $from_date;
            $params[':to_date'] = $to_date;
        }
    }
}

// Customer name filter
if (!empty($_GET['customer_name'])) {
    $where[] = "customer_name LIKE :customer_name";
    $params[':customer_name'] = '%' . $_GET['customer_name'] . '%';
}

// Mobile number filter
if (!empty($_GET['mobile'])) {
    $where[] = "customer_phone LIKE :mobile";
    $params[':mobile'] = '%' . $_GET['mobile'] . '%';
}

// Category filter
if (!empty($_GET['category'])) {
    $where[] = "category_id = :category";
    $params[':category'] = (int)$_GET['category'];
    $paramTypes[':category'] = PDO::PARAM_INT;
}

// Transaction type filter
if (!empty($_GET['transaction_type'])) {
    $where[] = "transaction_type = :transaction_type";
    $params[':transaction_type'] = $_GET['transaction_type'];
}

// Fetch transactions
$whereClause = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';
$query = "SELECT * FROM incomeexpense $whereClause ORDER BY transaction_date DESC, id DESC";

try {
    $stmt = $db->prepare($query);
    
    // Bind parameters with their types
    foreach ($params as $key => $value) {
        $type = $paramTypes[$key] ?? PDO::PARAM_STR;
        $stmt->bindValue($key, $value, $type);
    }
    
    $stmt->execute();
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errors[] = "Database error: " . $e->getMessage();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Transactions</title>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <style>
        .badge-income { background-color: #28a745; }
        .badge-expense { background-color: #dc3545; }
        .text-income { color: #28a745; }
        .text-expense { color: #dc3545; }
        .filter-section { background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .filter-row { margin-bottom: 10px; }
        .export-buttons { margin-bottom: 15px; }
        .table-responsive { overflow-x: auto; }
        .badge { font-size: 0.9em; padding: 0.35em 0.65em; }
    </style>
</head>
<body>
<div class="content-page">
    <div class="content container-fluid" style="min-height: 85vh;">
        <div class="row mt-4">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Pending Transactions</h5>
                        <a href="incomeexpense.htm" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> Add Transaction
                        </a>
                    </div>
                    <div class="card-body">
                        <!-- Export Buttons -->
                        <div class="export-buttons">
                            <a href="?export=1" class="btn btn-success btn-sm">
                                <i class="fas fa-file-excel"></i> Export All Data
                            </a>
                            <?php if (!empty($_GET)): ?>
                                <a href="?<?= http_build_query($_GET) ?>&export=1" class="btn btn-info btn-sm">
                                    <i class="fas fa-file-excel"></i> Export Filtered Data
                                </a>
                            <?php endif; ?>
                        </div>

                        <!-- Filter Form -->
                        <form method="GET" class="filter-section">
                            <div class="row filter-row">
                                <div class="col-md-3">
                                    <label for="from_date" class="form-label">From Date</label>
                                    <input type="date" class="form-control" id="from_date" name="from_date" 
                                           value="<?= htmlspecialchars($_GET['from_date'] ?? '') ?>">
                                </div>
                                <div class="col-md-3">
                                    <label for="to_date" class="form-label">To Date</label>
                                    <input type="date" class="form-control" id="to_date" name="to_date" 
                                           value="<?= htmlspecialchars($_GET['to_date'] ?? '') ?>">
                                </div>
                                <div class="col-md-3">
                                    <label for="transaction_type" class="form-label">Transaction Type</label>
                                    <select class="form-select" id="transaction_type" name="transaction_type">
                                        <option value="">All Types</option>
                                        <option value="income" <?= isset($_GET['transaction_type']) && $_GET['transaction_type'] == 'income' ? 'selected' : '' ?>>Income</option>
                                        <option value="expense" <?= isset($_GET['transaction_type']) && $_GET['transaction_type'] == 'expense' ? 'selected' : '' ?>>Expense</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="category" class="form-label">Category</label>
                                    <select class="form-select" id="category" name="category">
                                        <option value="">All Categories</option>
                                        <?php foreach ($categories as $id => $name): ?>
                                            <option value="<?= $id ?>" <?= isset($_GET['category']) && $_GET['category'] == $id ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($name) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row filter-row">
                                <div class="col-md-4">
                                    <label for="customer_name" class="form-label">Customer Name</label>
                                    <input type="text" class="form-control" id="customer_name" name="customer_name" 
                                           value="<?= htmlspecialchars($_GET['customer_name'] ?? '') ?>" placeholder="Search by name">
                                </div>
                                <div class="col-md-4">
                                    <label for="mobile" class="form-label">Mobile Number</label>
                                    <input type="text" class="form-control" id="mobile" name="mobile" 
                                           value="<?= htmlspecialchars($_GET['mobile'] ?? '') ?>" placeholder="Search by mobile">
                                </div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <div class="btn-group w-100">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-filter"></i> Apply Filters
                                        </button>
                                        <a href="?" class="btn btn-outline-secondary">
                                            <i class="fas fa-sync-alt"></i> Reset
                                        </a>
                                    </div>
                                </div>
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

                        <!-- Transaction Table -->
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" id="transactionTable">
                                <thead class="table-dark">
                                    <tr>
                                        <th>#</th>
                                        <th>Date</th>
                                        <th>Type</th>
                                        <th>Mode</th>
                                        <th>Customer</th>
                                        <th>Mobile</th>
                                        <th>Description</th>
                                        <th>Amount</th>
                                        <th>Category</th>
                                        <th>Created By</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($transactions as $index => $row): ?>
                                    <tr id="row-<?= htmlspecialchars($row['id']) ?>">
                                        <td><?= $index + 1 ?></td>
                                        <td><?= htmlspecialchars($row['transaction_date']) ?></td>
                                        <td>
                                            <span class="badge rounded-pill bg-<?= $row['transaction_type'] === 'income' ? 'success' : 'danger' ?>">
                                                <?= ucfirst($row['transaction_type']) ?>
                                            </span>
                                        </td>
                                        <td><?= ucfirst($row['transaction_mode']) ?></td>
                                        <td><?= htmlspecialchars($row['customer_name']) ?></td>
                                        <td><?= htmlspecialchars($row['customer_phone']) ?></td>
                                        <td><?= htmlspecialchars($row['description']) ?></td>
                                        <td class="text-<?= $row['transaction_type'] === 'income' ? 'success' : 'danger' ?>">
                                            ₹<?= number_format($row['amount'], 2) ?>
                                        </td>
                                        <td><?= htmlspecialchars($categories[$row['category_id']] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($row['createdbyname'] ?? 'N/A') ?></td>
                                        <td>
                                            <select class="form-select form-select-sm work-status-dropdown" data-id="<?= htmlspecialchars($row['id']) ?>">
                                                <?php foreach ($statuses as $id => $name): ?>
                                                    <option value="<?= $id ?>" <?= ($row['work_status_id'] == $id) ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($name) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td>
                                            <?php if ($_SESSION['usertype'] == 'admin'): ?>
                                                <button class="btn btn-sm btn-primary edit-btn" data-id="<?= htmlspecialchars($row['id']) ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-danger delete-btn" data-id="<?= htmlspecialchars($row['id']) ?>">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php else: ?>
                                                <span class="text-muted">N/A</span>
                                            <?php endif; ?>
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
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editTransactionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="editTransactionForm" class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Edit Transaction</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="update_id" name="update_id">
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="edit_transaction_date" class="form-label">Date*</label>
                        <input type="date" class="form-control" id="edit_transaction_date" name="transaction_date" required>
                    </div>
                    <div class="col-md-6">
                        <label for="edit_transaction_type" class="form-label">Type*</label>
                        <select class="form-select" id="edit_transaction_type" name="transaction_type" required>
                            <option value="income">Income</option>
                            <option value="expense">Expense</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="edit_transaction_mode" class="form-label">Mode*</label>
                        <select class="form-select" id="edit_transaction_mode" name="transaction_mode" required>
                            <?php foreach ($modes as $value => $label): ?>
                                <option value="<?= $value ?>"><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="edit_category_id" class="form-label">Category*</label>
                        <select class="form-select" id="edit_category_id" name="category_id" required>
                            <!-- Dynamically loaded -->
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="edit_customer_name" class="form-label">Customer Name*</label>
                        <input type="text" class="form-control" id="edit_customer_name" name="customer_name" required>
                    </div>
                    <div class="col-md-6">
                        <label for="edit_customer_phone" class="form-label">Customer Phone</label>
                        <input type="text" class="form-control" id="edit_customer_phone" name="customer_phone">
                    </div>
                    <div class="col-12">
                        <label for="edit_description" class="form-label">Description</label>
                        <textarea class="form-control" id="edit_description" name="description" rows="2"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label for="edit_amount" class="form-label">Amount*</label>
                        <input type="number" step="0.01" min="0" class="form-control" id="edit_amount" name="amount" required>
                    </div>
                    <div class="col-md-6">
                        <label for="edit_work_status_id" class="form-label">Status*</label>
                        <select class="form-select" id="edit_work_status_id" name="work_status_id" required>
                            <?php foreach ($statuses as $id => $name): ?>
                                <option value="<?= $id ?>"><?= htmlspecialchars($name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>

<script>
$(document).ready(function() {
    // Initialize DataTable
    var table = $('#transactionTable').DataTable({
        pageLength: 25,
        order: [[1, 'desc']],
        responsive: true,
        language: {
            emptyTable: "No pending transactions found",
            zeroRecords: "No matching pending transactions found"
        },
        columnDefs: [
            {
                targets: [11],
                visible: <?= $_SESSION['usertype'] == 'admin' ? 'true' : 'false' ?>,
                orderable: false,
                searchable: false
            }
        ]
    });

    var editModal = new bootstrap.Modal(document.getElementById('editTransactionModal'));

    // Delete transaction
    $('#transactionTable').on('click', '.delete-btn', function() {
        var id = $(this).data('id');
        if (confirm('Are you sure you want to delete this transaction?')) {
            $.ajax({
                url: window.location.href,
                type: 'POST',
                data: { delete_id: id },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        table.row('#row-' + id).remove().draw();
                        showAlert('Transaction deleted successfully', 'success');
                    } else {
                        showAlert(response.message || 'Failed to delete transaction', 'danger');
                    }
                },
                error: function(xhr) {
                    var errorMsg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : xhr.statusText;
                    showAlert('Error: ' + errorMsg, 'danger');
                    console.error('Delete error:', xhr.responseText);
                }
            });
        }
    });

    // Edit transaction - load data
    $('#transactionTable').on('click', '.edit-btn', function() {
        var id = $(this).data('id');
        console.log('Edit button clicked for ID:', id);
                
        $.ajax({
            url: window.location.href,
            type: 'POST',
            data: { edit_id: id },
            dataType: 'json',
            success: function(response) {
                console.log('Edit response:', response);
                if (response && response.success) {
                    // Fill form
                    var data = response.data;
                    $('#update_id').val(data.id);
                    $('#edit_transaction_date').val(data.transaction_date);
                    $('#edit_transaction_type').val(data.transaction_type);
                    $('#edit_transaction_mode').val(data.transaction_mode);
                    $('#edit_customer_name').val(data.customer_name);
                    $('#edit_customer_phone').val(data.customer_phone);
                    $('#edit_description').val(data.description);
                    $('#edit_amount').val(parseFloat(data.amount).toFixed(2));
                    $('#edit_work_status_id').val(data.work_status_id);
                                    
                    // Fill categories
                    var $categorySelect = $('#edit_category_id').empty();
                    if (response.categories && response.categories.length) {
                        response.categories.forEach(function(cat) {
                            $categorySelect.append(
                                $('<option>', {
                                    value: cat.id,
                                    text: cat.name,
                                    selected: cat.id == data.category_id
                                })
                            );
                        });
                    } else {
                        console.error('No categories received in response');
                    }
                                    
                    editModal.show();
                } else {
                    var errorMsg = response && response.message ? response.message : 'Invalid server response';
                    showAlert(errorMsg, 'danger');
                    console.error('Edit error:', response);
                }
            },
            error: function(xhr) {
                var errorMsg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : xhr.statusText;
                showAlert('Error: ' + errorMsg, 'danger');
                console.error('Edit AJAX error:', xhr.responseText);
            }
        });
    });

    // Update transaction
    $('#editTransactionForm').submit(function(e) {
        e.preventDefault();
        var formData = $(this).serialize();
        console.log('Form data:', formData);
                
        $.ajax({
            url: window.location.href,
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                console.log('Update response:', response);
                if (response && response.success) {
                    editModal.hide();
                    showAlert('Transaction updated successfully', 'success');
                    setTimeout(function() {
                        location.reload();
                    }, 1000);
                } else {
                    var errorMsg = response && response.message ? response.message : 'Failed to update transaction';
                    showAlert(errorMsg, 'danger');
                }
            },
            error: function(xhr) {
                var errorMsg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : xhr.statusText;
                showAlert('Error: ' + errorMsg, 'danger');
                console.error('Update error:', xhr.responseText);
            }
        });
    });

    // Update work status
    $('#transactionTable').on('change', '.work-status-dropdown', function() {
        var transactionId = $(this).data('id');
        var statusId = $(this).val();
        var $dropdown = $(this);
        console.log('Status change:', transactionId, statusId);
                
        $.ajax({
            url: window.location.href,
            type: 'POST',
            data: {
                transaction_id: transactionId,
                id: statusId
            },
            dataType: 'json',
            success: function(response) {
                console.log('Status update response:', response);
                if(response && response.success) {
                    if(response.name) {
                        $dropdown.find('option:selected').text(response.name);
                    }
                    showAlert('Status updated successfully', 'success');
                    
                    // If status is no longer pending, remove the row from the table
                    if (statusId != <?= $pendingStatusId ?>) {
                        table.row('#row-' + transactionId).remove().draw();
                    }
                } else {
                    var errorMsg = response && response.message ? response.message : 'Status update failed';
                    showAlert(errorMsg, 'warning');
                }
            },
            error: function(xhr) {
                var errorMsg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : xhr.statusText;
                showAlert('Error: ' + errorMsg, 'danger');
                console.error('Status update error:', xhr.responseText);
            }
        });
    });            
                   
    // Helper function to show alerts
    function showAlert(message, type) {
        var $alert = $('<div class="alert alert-' + type + ' alert-dismissible fade show" role="alert">' +
            message +
            '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>' +
            '</div>');
                
        $('.card-body').prepend($alert);
        setTimeout(function() {
            $alert.alert('close');
        }, 5000);      
    }              
});            
</script>      
</body>        
</html>
<?php include('../../require/footer.php'); ?>