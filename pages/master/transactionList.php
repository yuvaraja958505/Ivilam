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

// Fetch statuses
try {
    $stmtStatus = $db->query("SELECT id, name FROM work_status ORDER BY name ASC");
    $statuses = $stmtStatus->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (PDOException $e) {
    $errors[] = "Error fetching statuses: " . $e->getMessage();
}

// Fetch users who have created transactions
$createdByUsers = [];
try {
    $userQuery = "SELECT DISTINCT created_by, createdbyname 
                  FROM incomeexpense 
                  WHERE createdbyname IS NOT NULL 
                  ORDER BY createdbyname ASC";
    $stmtUsers = $db->query($userQuery);
    $createdByUsers = $stmtUsers->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (PDOException $e) {
    $errors[] = "Error fetching users: " . $e->getMessage();
}

// --- Server-side Pagination ---
$limit = 25; // Number of records per page
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max(1, $page); // Ensure page is at least 1
$offset = ($page - 1) * $limit;

// --- Function to build query with filters ---
function buildFilterQuery(&$where, &$params, &$paramTypes, $db) {
    global $_SESSION;
    
    // User type filters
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

    // Status filter
    if (!empty($_GET['status'])) {
        $where[] = "work_status_id = :status";
        $params[':status'] = (int)$_GET['status'];
        $paramTypes[':status'] = PDO::PARAM_INT;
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

    // Created by filter
    if (!empty($_GET['created_by'])) {
        $where[] = "created_by = :created_by";
        $params[':created_by'] = (int)$_GET['created_by'];
        $paramTypes[':created_by'] = PDO::PARAM_INT;
    }
}

// --- AJAX Request Handling ---
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    ob_clean();
    header('Content-Type: application/json');
    
    try {
        // --- AJAX Real-time Search Handling ---
        if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
            $where = [];
            $params = [];
            $paramTypes = [];
            
            // Build filters using the function
            buildFilterQuery($where, $params, $paramTypes, $db);
            
            // Add real-time search condition if provided
            if (!empty($_GET['realTimeSearch'])) {
                $searchTerm = trim($_GET['realTimeSearch']);
                if (!empty($searchTerm)) {
                    $searchWhere = [];
                    $searchColumns = [
                        'transaction_date',
                        'transaction_type',
                        'transaction_mode',
                        'customer_name',
                        'customer_phone',
                        'description',
                        'amount',
                        'createdbyname'
                    ];
                    
                    // Create unique parameter names for each column
                    foreach ($searchColumns as $index => $column) {
                        $paramName = ":search_" . $index;
                        $searchWhere[] = "$column LIKE $paramName";
                        $params[$paramName] = '%' . $searchTerm . '%';
                    }
                    
                    // Also search in category name via join
                    $paramName = ":search_cat";
                    $searchWhere[] = "category_id IN (SELECT id FROM category WHERE name LIKE $paramName)";
                    $params[$paramName] = '%' . $searchTerm . '%';
                    
                    // Also search in status name via join
                    $paramName = ":search_status";
                    $searchWhere[] = "work_status_id IN (SELECT id FROM work_status WHERE name LIKE $paramName)";
                    $params[$paramName] = '%' . $searchTerm . '%';
                    
                    $where[] = "(" . implode(" OR ", $searchWhere) . ")";
                }
            }
            
            // Build where clause
            $whereClause = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';
            
            // Get total count
            $countQuery = "SELECT COUNT(*) as total FROM incomeexpense $whereClause";
            $stmtCount = $db->prepare($countQuery);
            
            foreach ($params as $key => $value) {
                $type = $paramTypes[$key] ?? PDO::PARAM_STR;
                $stmtCount->bindValue($key, $value, $type);
            }
            
            $stmtCount->execute();
            $totalResult = $stmtCount->fetch(PDO::FETCH_ASSOC);
            $totalFiltered = $totalResult['total'];
            
            // Get data with pagination
            $limit = 25;
            $page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
            $page = max(1, $page);
            $offset = ($page - 1) * $limit;
            $totalPages = ceil($totalFiltered / $limit);
            
            $query = "SELECT * FROM incomeexpense $whereClause ORDER BY transaction_date DESC, id DESC LIMIT :limit OFFSET :offset";
            $stmt = $db->prepare($query);
            
            foreach ($params as $key => $value) {
                $type = $paramTypes[$key] ?? PDO::PARAM_STR;
                $stmt->bindValue($key, $value, $type);
            }
            
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get total without filters for comparison
            $totalStmt = $db->query("SELECT COUNT(*) as total FROM incomeexpense");
            $totalAll = $totalStmt->fetchColumn();
            
            echo json_encode([
                'success' => true,
                'transactions' => $transactions,
                'currentPage' => $page,
                'totalPages' => $totalPages,
                'filteredCount' => $totalFiltered,
                'totalCount' => $totalAll,
                'limit' => $limit
            ]);
            exit;
        }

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
        // Clear any previous output
        ob_clean();
        
        // Rebuild the query with the same filters as the main page
        $where = [];
        $params = [];
        $paramTypes = [];

        // Build filters (same as main query)
        buildFilterQuery($where, $params, $paramTypes, $db);

        // Add real-time search condition if provided
        if (!empty($_GET['realTimeSearch'])) {
            $searchTerm = trim($_GET['realTimeSearch']);
            if (!empty($searchTerm)) {
                $searchWhere = [];
                $searchColumns = [
                    'transaction_date',
                    'transaction_type',
                    'transaction_mode',
                    'customer_name',
                    'customer_phone',
                    'description',
                    'amount',
                    'createdbyname'
                ];
                
                // Create unique parameter names for each column
                foreach ($searchColumns as $index => $column) {
                    $paramName = ":search_" . $index;
                    $searchWhere[] = "$column LIKE $paramName";
                    $params[$paramName] = '%' . $searchTerm . '%';
                }
                
                // Also search in category name via join
                $paramName = ":search_cat";
                $searchWhere[] = "category_id IN (SELECT id FROM category WHERE name LIKE $paramName)";
                $params[$paramName] = '%' . $searchTerm . '%';
                
                // Also search in status name via join
                $paramName = ":search_status";
                $searchWhere[] = "work_status_id IN (SELECT id FROM work_status WHERE name LIKE $paramName)";
                $params[$paramName] = '%' . $searchTerm . '%';
                
                $where[] = "(" . implode(" OR ", $searchWhere) . ")";
            }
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
        
        // Calculate totals
        $totalIncome = 0;
        $totalExpense = 0;
        foreach ($transactions as $row) {
            if ($row['transaction_type'] === 'income') {
                $totalIncome += $row['amount'];
            } else {
                $totalExpense += $row['amount'];
            }
        }
        
        // Generate Excel file
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="transactions_' . date('Y-m-d_H-i-s') . '.xls"');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        // Start Excel output
        echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
        echo '<head>';
        echo '<meta charset="UTF-8">';
        echo '<!--[if gte mso 9]>';
        echo '<xml>';
        echo '<x:ExcelWorkbook>';
        echo '<x:ExcelWorksheets>';
        echo '<x:ExcelWorksheet>';
        echo '<x:Name>Transactions</x:Name>';
        echo '<x:WorksheetOptions>';
        echo '<x:DisplayGridlines/>';
        echo '</x:WorksheetOptions>';
        echo '</x:ExcelWorksheet>';
        echo '</x:ExcelWorksheets>';
        echo '</x:ExcelWorkbook>';
        echo '</xml>';
        echo '<![endif]-->';
        echo '</head>';
        echo '<body>';
        
        // Main table
        echo '<table border="1">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>#</th>';
        echo '<th>Date</th>';
        echo '<th>Type</th>';
        echo '<th>Mode</th>';
        echo '<th>Customer</th>';
        echo '<th>Mobile</th>';
        echo '<th>Description</th>';
        echo '<th>Amount</th>';
        echo '<th>Category</th>';
        echo '<th>Created By</th>';
        echo '<th>Created At</th>';
        echo '<th>Status</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        if (empty($transactions)) {
            echo '<tr><td colspan="12" style="text-align: center;">No transactions found</td></tr>';
        } else {
            foreach ($transactions as $index => $row) {
                echo '<tr>';
                echo '<td>' . ($index + 1) . '</td>';
                echo '<td>' . $row['transaction_date'] . '</td>';
                echo '<td>' . ucfirst($row['transaction_type']) . '</td>';
                echo '<td>' . ucfirst($row['transaction_mode']) . '</td>';
                echo '<td>' . $row['customer_name'] . '</td>';
                echo '<td>' . $row['customer_phone'] . '</td>';
                echo '<td>' . $row['description'] . '</td>';
                echo '<td>' . number_format($row['amount'], 2) . '</td>';
                echo '<td>' . ($categories[$row['category_id']] ?? 'N/A') . '</td>';
                echo '<td>' . ($row['createdbyname'] ?? 'N/A') . '</td>';
                echo '<td>' . (!empty($row['created_at']) ? date('M j, Y h:i A', strtotime($row['created_at'])) : 'N/A') . '</td>';
                echo '<td>' . ($statuses[$row['work_status_id']] ?? 'N/A') . '</td>';
                echo '</tr>';
            }
        }
        
        echo '</tbody>';
        echo '</table>';
        
        echo '</body>';
        echo '</html>';
        exit;
    } catch (Exception $e) {
        // If there's an error, show it
        die("Error generating Excel file: " . $e->getMessage());
    }
}

// --- Normal Page Rendering Below ---
// Build query based on filters
$where = [];
$params = [];
$paramTypes = [];

// Build filters using the function
buildFilterQuery($where, $params, $paramTypes, $db);

// Add real-time search condition if provided
if (!empty($_GET['realTimeSearch'])) {
    $searchTerm = trim($_GET['realTimeSearch']);
    if (!empty($searchTerm)) {
        $searchWhere = [];
        $searchColumns = [
            'transaction_date',
            'transaction_type',
            'transaction_mode',
            'customer_name',
            'customer_phone',
            'description',
            'amount',
            'createdbyname'
        ];
        
        // Create unique parameter names for each column
        foreach ($searchColumns as $index => $column) {
            $paramName = ":search_" . $index;
            $searchWhere[] = "$column LIKE $paramName";
            $params[$paramName] = '%' . $searchTerm . '%';
        }
        
        // Also search in category name via join
        $paramName = ":search_cat";
        $searchWhere[] = "category_id IN (SELECT id FROM category WHERE name LIKE $paramName)";
        $params[$paramName] = '%' . $searchTerm . '%';
        
        // Also search in status name via join
        $paramName = ":search_status";
        $searchWhere[] = "work_status_id IN (SELECT id FROM work_status WHERE name LIKE $paramName)";
        $params[$paramName] = '%' . $searchTerm . '%';
        
        $where[] = "(" . implode(" OR ", $searchWhere) . ")";
    }
}

// Fetch total count for pagination
$whereClause = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';
$countQuery = "SELECT COUNT(*) as total FROM incomeexpense $whereClause";

try {
    $stmtCount = $db->prepare($countQuery);
    
    // Bind parameters with their types
    foreach ($params as $key => $value) {
        $type = $paramTypes[$key] ?? PDO::PARAM_STR;
        $stmtCount->bindValue($key, $value, $type);
    }
    
    $stmtCount->execute();
    $totalResult = $stmtCount->fetch(PDO::FETCH_ASSOC);
    $totalTransactions = $totalResult['total'];
    $totalPages = ceil($totalTransactions / $limit);
} catch (PDOException $e) {
    $errors[] = "Count query error: " . $e->getMessage();
    $totalTransactions = 0;
    $totalPages = 1;
}

// Fetch transactions with pagination
$query = "SELECT * FROM incomeexpense $whereClause ORDER BY transaction_date DESC, id DESC LIMIT :limit OFFSET :offset";

try {
    $stmt = $db->prepare($query);
    
    // Bind parameters with their types
    foreach ($params as $key => $value) {
        $type = $paramTypes[$key] ?? PDO::PARAM_STR;
        $stmt->bindValue($key, $value, $type);
    }
    
    // Bind pagination parameters
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errors[] = "Database error: " . $e->getMessage();
}

// Build pagination URL
function buildPaginationUrl($page) {
    $queryParams = $_GET;
    $queryParams['page'] = $page;
    return '?' . http_build_query($queryParams);
}

// Build export URL with current filters
$exportAllUrl = '?export=1';
$exportFilteredUrl = '';
if (!empty($_GET)) {
    $exportParams = $_GET;
    unset($exportParams['page']); // Remove page parameter for export
    $exportParams['export'] = 1;
    $exportFilteredUrl = '?' . http_build_query($exportParams);
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions</title>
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
        
        /* Loading Overlay Styles */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.9);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            flex-direction: column;
            backdrop-filter: blur(2px);
        }
        
        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid #3498db;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-bottom: 15px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .page-loading {
            opacity: 0.6;
            pointer-events: none;
        }
        
        /* Pagination Styles */
        .pagination {
            margin-top: 20px;
        }
        
        .page-item.active .page-link {
            background-color: #0d6efd;
            border-color: #0d6efd;
        }
        
        .page-link {
            color: #0d6efd;
        }
        
        .page-info {
            text-align: center;
            margin-top: 10px;
            color: #6c757d;
            font-size: 0.9em;
        }
        
        .export-buttons .btn {
            margin-right: 10px;
        }
        
        .summary-card {
            background: #e9f7ef;
            border-left: 4px solid #28a745;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .summary-card h6 {
            color: #28a745;
            margin-bottom: 10px;
        }
        
        /* Search section styling */
        .search-info {
            margin-top: 10px;
            padding: 10px;
            border-radius: 5px;
        }
        
        /* Highlight search results */
        .highlight {
            background-color: #fff3cd;
            font-weight: bold;
        }
        
        /* Real-time search input */
        #realTimeSearchContainer {
            position: relative;
        }
        
        .search-loading:after {
            content: '';
            position: absolute;
            right: 50px;
            top: 50%;
            transform: translateY(-50%);
            width: 16px;
            height: 16px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid #3498db;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        .real-time-search-count {
            font-size: 0.8em;
            color: #6c757d;
            margin-top: 5px;
        }
        
        /* Animation for table updates */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .table-update {
            animation: fadeIn 0.3s ease-in-out;
        }
    </style>
</head>
<body>
<div class="content-page">
    <div class="content container-fluid" style="min-height: 85vh;">
        <div class="row mt-4">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">All Transactions</h5>
                        <a href="incomeexpense.htm" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> Add Transaction
                        </a>
                    </div>
                    <div class="card-body">
                        <!-- Summary Card -->
                        <?php if (!empty($transactions)): 
                            $totalIncome = 0;
                            $totalExpense = 0;
                            
                            foreach ($transactions as $row) {
                                if ($row['transaction_type'] === 'income') {
                                    $totalIncome += $row['amount'];
                                } else {
                                    $totalExpense += $row['amount'];
                                }
                            }
                        ?>
                        <div class="summary-card">
                            <h6><i class="fas fa-chart-bar me-2"></i>Current View Summary</h6>
                            <div class="row">
                                <div class="col-md-3">
                                    <strong>Total Records:</strong> <span id="totalRecords"><?= count($transactions) ?></span>
                                </div>
                                <div class="col-md-3 text-success">
                                    <strong>Total Income:</strong> ₹<span id="totalIncome"><?= number_format($totalIncome, 2) ?></span>
                                </div>
                                <div class="col-md-3 text-danger">
                                    <strong>Total Expense:</strong> ₹<span id="totalExpense"><?= number_format($totalExpense, 2) ?></span>
                                </div>
                                <div class="col-md-3 <?= ($totalIncome - $totalExpense) >= 0 ? 'text-success' : 'text-danger' ?>">
                                    <strong>Net Amount:</strong> ₹<span id="netAmount"><?= number_format($totalIncome - $totalExpense, 2) ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Export Buttons -->
                        <div class="export-buttons">
                            <a href="<?= $exportAllUrl ?>" class="btn btn-success btn-sm export-link">
                                <i class="fas fa-file-excel"></i> Export All Data
                            </a>
                            <?php if (!empty($_GET) && !empty($exportFilteredUrl)): ?>
                                <a href="<?= $exportFilteredUrl ?>" class="btn btn-info btn-sm export-link">
                                    <i class="fas fa-file-excel"></i> Export Filtered Data (<?= $totalTransactions ?> records)
                                </a>
                            <?php endif; ?>
                        </div>

                        <!-- Real-time Search Section -->
                        <div class="filter-section">
                            <div class="row filter-row">
                                <div class="col-md-12">
                                    <div class="input-group" id="realTimeSearchContainer">
                                        <span class="input-group-text">
                                            <i class="fas fa-search"></i>
                                        </span>
                                        <input type="text" class="form-control" id="realTimeSearch" 
                                               name="realTimeSearch" 
                                               value="<?= htmlspecialchars($_GET['realTimeSearch'] ?? '') ?>" 
                                               placeholder="Search in all columns (Type to filter)...">
                                        <button class="btn btn-outline-secondary" type="button" id="clearSearchBtn">
                                            <i class="fas fa-times"></i> Clear
                                        </button>
                                    </div>
                                    <div class="real-time-search-count mt-1" id="searchInfo">
                                        <small class="text-muted">Search in: Date, Type, Customer, Mobile, Description, Amount, Category, Status, Created By</small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Filter Form -->
                            <form method="GET" id="filterForm">
                                <input type="hidden" name="page" value="1">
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
                                        <label for="status" class="form-label">Status</label>
                                        <select class="form-select" id="status" name="status">
                                            <option value="">All Statuses</option>
                                            <?php foreach ($statuses as $id => $name): ?>
                                                <option value="<?= $id ?>" <?= isset($_GET['status']) && $_GET['status'] == $id ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($name) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="transaction_type" class="form-label">Transaction Type</label>
                                        <select class="form-select" id="transaction_type" name="transaction_type">
                                            <option value="">All Types</option>
                                            <option value="income" <?= isset($_GET['transaction_type']) && $_GET['transaction_type'] == 'income' ? 'selected' : '' ?>>Income</option>
                                            <option value="expense" <?= isset($_GET['transaction_type']) && $_GET['transaction_type'] == 'expense' ? 'selected' : '' ?>>Expense</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="row filter-row">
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
                                    <div class="col-md-3">
                                        <label for="customer_name" class="form-label">Customer Name</label>
                                        <input type="text" class="form-control" id="customer_name" name="customer_name" 
                                               value="<?= htmlspecialchars($_GET['customer_name'] ?? '') ?>" placeholder="Search by name">
                                    </div>
                                    <div class="col-md-3">
                                        <label for="mobile" class="form-label">Mobile Number</label>
                                        <input type="text" class="form-control" id="mobile" name="mobile" 
                                               value="<?= htmlspecialchars($_GET['mobile'] ?? '') ?>" placeholder="Search by mobile">
                                    </div>
                                    <div class="col-md-3">
                                        <label for="created_by" class="form-label">Created By</label>
                                        <select class="form-select" id="created_by" name="created_by">
                                            <option value="">All Users</option>
                                            <?php foreach ($createdByUsers as $id => $name): ?>
                                                <option value="<?= $id ?>" <?= isset($_GET['created_by']) && $_GET['created_by'] == $id ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($name) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="row filter-row">
                                    <div class="col-md-12 d-flex justify-content-end">
                                        <div class="btn-group">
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
                        </div>

                        <!-- Error Messages -->
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <?php foreach ($errors as $error): ?>
                                    <p class="mb-0"><?= htmlspecialchars($error) ?></p>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Search Results Info -->
                        <div id="searchResultsInfo" class="alert alert-info d-none">
                            <i class="fas fa-info-circle me-2"></i>
                            <span id="searchResultsText"></span>
                        </div>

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
                                        <th>Created At</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="transactionTableBody">
                                    <?php 
                                    $startNumber = ($page - 1) * $limit + 1;
                                    foreach ($transactions as $index => $row): 
                                    ?>
                                    <tr id="row-<?= htmlspecialchars($row['id']) ?>">
                                        <td><?= $startNumber + $index ?></td>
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
                                            <?php if (!empty($row['created_at'])): ?>
                                                <?= date('M j, Y h:i A', strtotime($row['created_at'])) ?>
                                            <?php else: ?>
                                                N/A
                                            <?php endif; ?>
                                        </td>
                                        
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
                                                <button class="btn btn-sm btn-info print-btn" data-id="<?= htmlspecialchars($row['id']) ?>">
                                                    <i class="fas fa-print"></i>
                                                </button>
                                            <?php else: ?>
                                                <span class="text-muted">N/A</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    
                                    <?php if (empty($transactions)): ?>
                                    <tr>
                                        <td colspan="13" class="text-center py-4">
                                            <div class="text-muted">
                                                <i class="fas fa-inbox fa-2x mb-3"></i>
                                                <p>No transactions found</p>
                                                <?php if (!empty($_GET)): ?>
                                                    <p class="small">Try changing your filter criteria</p>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <?php if ($totalPages > 1): ?>
                        <nav aria-label="Page navigation">
                            <ul class="pagination justify-content-center">
                                <!-- First & Previous -->
                                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="<?= buildPaginationUrl(1) ?>" aria-label="First">
                                        <i class="fas fa-angle-double-left"></i>
                                    </a>
                                </li>
                                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="<?= $page > 1 ? buildPaginationUrl($page - 1) : '#' ?>" aria-label="Previous">
                                        <i class="fas fa-angle-left"></i>
                                    </a>
                                </li>
                                
                                <!-- Page Numbers -->
                                <?php
                                $startPage = max(1, $page - 2);
                                $endPage = min($totalPages, $startPage + 4);
                                
                                if ($endPage - $startPage < 4) {
                                    $startPage = max(1, $endPage - 4);
                                }
                                
                                for ($i = $startPage; $i <= $endPage; $i++):
                                ?>
                                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= buildPaginationUrl($i) ?>"><?= $i ?></a>
                                </li>
                                <?php endfor; ?>
                                
                                <!-- Next & Last -->
                                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="<?= $page < $totalPages ? buildPaginationUrl($page + 1) : '#' ?>" aria-label="Next">
                                        <i class="fas fa-angle-right"></i>
                                    </a>
                                </li>
                                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="<?= buildPaginationUrl($totalPages) ?>" aria-label="Last">
                                        <i class="fas fa-angle-double-right"></i>
                                    </a>
                                </li>
                            </ul>
                            
                            <!-- Page Info -->
                            <div class="text-center mt-2 text-muted">
                                Showing <?= min($startNumber, $totalTransactions) ?> to <?= min($startNumber + count($transactions) - 1, $totalTransactions) ?> of <?= $totalTransactions ?> entries
                                <?php if (!empty($_GET) && !empty($exportFilteredUrl)): ?>
                                    <br><small>(Filtered results - <a href="<?= $exportFilteredUrl ?>" class="export-link">Export these <?= $totalTransactions ?> records</a>)</small>
                                <?php endif; ?>
                            </div>
                        </nav>
                        <?php endif; ?>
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
                <button type="button" class="btn btn-secondary" onclick="window.location.reload();">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Loading Overlay -->
<div class="loading-overlay" id="loadingOverlay">
    <div class="loading-spinner"></div>
    <div class="mt-3">Loading...</div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>

<script>
$(document).ready(function() {
    var loadingOverlay = $('#loadingOverlay');
    var searchTimeout;
    var isRealTimeSearch = false;
    var currentSearchTerm = '<?= htmlspecialchars($_GET['realTimeSearch'] ?? '') ?>';
    
    // Show loading when page changes
    $(document).on('click', '.pagination .page-link:not(.disabled)', function(e) {
        if (!$(this).parent().hasClass('disabled')) {
            loadingOverlay.fadeIn(200);
            $('.content').addClass('page-loading');
        }
    });
    
    // Show loading when submitting filter form
    $('#filterForm').on('submit', function() {
        loadingOverlay.fadeIn(200);
        $('.content').addClass('page-loading');
    });
    
    // Hide loading when page fully loads
    $(window).on('load', function() {
        loadingOverlay.fadeOut(200);
        $('.content').removeClass('page-loading');
    });
    
    // Auto-hide loading after 5 seconds (safety)
    setTimeout(function() {
        loadingOverlay.fadeOut(200);
        $('.content').removeClass('page-loading');
    }, 5000);

    // Handle export links - open in new window
    $(document).on('click', '.export-link', function(e) {
        e.preventDefault();
        var url = $(this).attr('href');
        loadingOverlay.fadeIn(200);
        
        // Open export in new window
        window.open(url, '_blank');
        
        // Hide loading overlay after delay
        setTimeout(function() {
            loadingOverlay.fadeOut(200);
        }, 2000);
    });

    var editModal = new bootstrap.Modal(document.getElementById('editTransactionModal'));
    // Attach handlers to server-rendered rows (edit/delete/status)
    reattachEventHandlers();

    // Real-time search functionality
    $('#realTimeSearch').on('input', function() {
        var searchTerm = $(this).val().trim();
        currentSearchTerm = searchTerm;
        
        // Add/remove loading class
        if (searchTerm.length > 0) {
            $('#realTimeSearchContainer').addClass('search-loading');
        } else {
            $('#realTimeSearchContainer').removeClass('search-loading');
        }
        
        // Clear previous timeout
        clearTimeout(searchTimeout);
        
        // If search is empty, show original results
        if (searchTerm === '') {
            // Reset to original form submission
            $('#filterForm').submit();
            return;
        }
        
        // Set new timeout for search
        searchTimeout = setTimeout(function() {
            performRealTimeSearch(searchTerm);
        }, 300); // 300ms delay
    });

    // Clear search button
    $('#clearSearchBtn').on('click', function() {
        $('#realTimeSearch').val('').trigger('input');
    });

    // Enter key to search
    $('#realTimeSearch').on('keypress', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            clearTimeout(searchTimeout);
            performRealTimeSearch($(this).val().trim());
        }
    });

    // Keyboard shortcuts
    $(document).on('keydown', function(e) {
        // Ctrl+F to focus search
        if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
            e.preventDefault();
            $('#realTimeSearch').focus().select();
        }
        
        // Escape to clear search
        if (e.key === 'Escape' && $('#realTimeSearch').is(':focus')) {
            $('#realTimeSearch').val('').trigger('input');
        }
    });

    // Function to perform real-time search
    function performRealTimeSearch(searchTerm) {
        isRealTimeSearch = true;
        loadingOverlay.fadeIn(200);
        
        // Prepare filter data from form
        var filterData = {
            ajax: '1',
            realTimeSearch: searchTerm,
            page: 1 // Always start from page 1 for new searches
        };
        
        // Add form filters
        $('#filterForm').serializeArray().forEach(function(item) {
            if (item.value && item.name !== 'page') {
                filterData[item.name] = item.value;
            }
        });
        
        // Send AJAX request
        $.ajax({
            url: window.location.href.split('?')[0],
            type: 'GET',
            data: filterData,
            dataType: 'json',
            success: function(response) {
                $('#realTimeSearchContainer').removeClass('search-loading');
                loadingOverlay.fadeOut(200);
                
                if (response && response.success) {
                    updateTable(response);
                    updateSearchInfo(searchTerm, response.filteredCount, response.totalCount);
                } else {
                    showAlert(response.message || 'Search failed', 'danger');
                }
            },
            error: function(xhr) {
                $('#realTimeSearchContainer').removeClass('search-loading');
                loadingOverlay.fadeOut(200);
                showAlert('Search error: ' + xhr.statusText, 'danger');
                console.error('Search error:', xhr.responseText);
            }
        });
    }

    // Function to update table with search results
    function updateTable(response) {
        var $tbody = $('#transactionTableBody');
        var transactions = response.transactions;
        var currentPage = response.currentPage;
        var totalPages = response.totalPages;
        var limit = response.limit;
        
        // Clear current table
        $tbody.empty();
        
        if (transactions.length === 0) {
            $tbody.html(`
                <tr>
                    <td colspan="13" class="text-center py-4">
                        <div class="text-muted">
                            <i class="fas fa-inbox fa-2x mb-3"></i>
                            <p>No transactions found</p>
                        </div>
                    </td>
                </tr>
            `);
        } else {
            var startNumber = ((currentPage - 1) * limit) + 1;
            
            transactions.forEach(function(row, index) {
                var rowHtml = `
                <tr id="row-${row.id}" class="table-update">
                    <td>${startNumber + index}</td>
                    <td>${escapeHtml(row.transaction_date)}</td>
                    <td>
                        <span class="badge rounded-pill bg-${row.transaction_type === 'income' ? 'success' : 'danger'}">
                            ${row.transaction_type.charAt(0).toUpperCase() + row.transaction_type.slice(1)}
                        </span>
                    </td>
                    <td>${row.transaction_mode ? row.transaction_mode.charAt(0).toUpperCase() + row.transaction_mode.slice(1) : 'N/A'}</td>
                    <td>${escapeHtml(row.customer_name || '')}</td>
                    <td>${escapeHtml(row.customer_phone || '')}</td>
                    <td>${escapeHtml(row.description || '')}</td>
                    <td class="text-${row.transaction_type === 'income' ? 'success' : 'danger'}">
                        ₹${parseFloat(row.amount).toFixed(2)}
                    </td>
                    <td>${escapeHtml(<?php echo json_encode($categories); ?>[row.category_id] || 'N/A')}</td>
                    <td>${escapeHtml(row.createdbyname || 'N/A')}</td>
                    <td>
                        ${row.created_at ? formatDate(row.created_at) : 'N/A'}
                    </td>
                    <td>
                        <select class="form-select form-select-sm work-status-dropdown" data-id="${row.id}">
                `;
                
                <?php foreach ($statuses as $id => $name): ?>
                    rowHtml += `<option value="<?= $id ?>" ${row.work_status_id == <?= $id ?> ? 'selected' : ''}>
                                <?= htmlspecialchars($name) ?>
                            </option>`;
                <?php endforeach; ?>
                
                rowHtml += `
                        </select>
                    </td>
                    <td>
                        <?php if ($_SESSION['usertype'] == 'admin'): ?>
                            <button class="btn btn-sm btn-primary edit-btn" data-id="${row.id}">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-danger delete-btn" data-id="${row.id}">
                                <i class="fas fa-trash"></i>
                            </button>
                            <button class="btn btn-sm btn-info print-btn" data-id="${row.id}">
                                <i class="fas fa-print"></i>
                            </button>
                        <?php else: ?>
                            <span class="text-muted">N/A</span>
                        <?php endif; ?>
                    </td>
                </tr>`;
                
                $tbody.append(rowHtml);
            });
        }
        
        // Update summary
        updateSummary(transactions);
        
        // Update pagination
        updatePagination(currentPage, totalPages, response.filteredCount, limit);
        
        // Re-attach event handlers
        reattachEventHandlers();
    }

    // Function to update search info
    function updateSearchInfo(searchTerm, filteredCount, totalCount) {
        var $searchInfo = $('#searchResultsInfo');
        var $searchText = $('#searchResultsText');
        
        if (searchTerm) {
            $searchText.html(`Showing ${filteredCount} of ${totalCount} records matching "<strong>${escapeHtml(searchTerm)}</strong>"`);
            $searchInfo.removeClass('d-none');
        } else {
            $searchInfo.addClass('d-none');
        }
    }

    // Function to update summary
    function updateSummary(transactions) {
        var totalIncome = 0;
        var totalExpense = 0;
        
        transactions.forEach(function(row) {
            if (row.transaction_type === 'income') {
                totalIncome += parseFloat(row.amount);
            } else {
                totalExpense += parseFloat(row.amount);
            }
        });
        
        var netAmount = totalIncome - totalExpense;
        
        $('#totalRecords').text(transactions.length);
        $('#totalIncome').text(totalIncome.toFixed(2));
        $('#totalExpense').text(totalExpense.toFixed(2));
        $('#netAmount').text(netAmount.toFixed(2));
        
        // Update net amount color
        var $netAmountCell = $('#netAmount').closest('.col-md-3');
        $netAmountCell.removeClass('text-success text-danger')
            .addClass(netAmount >= 0 ? 'text-success' : 'text-danger');
    }

    // Function to update pagination
    function updatePagination(currentPage, totalPages, totalItems, itemsPerPage) {
        // Remove existing pagination
        $('.pagination').remove();
        $('.page-info').remove();
        
        if (totalPages > 1) {
            var startPage = Math.max(1, currentPage - 2);
            var endPage = Math.min(totalPages, startPage + 4);
            
            if (endPage - startPage < 4) {
                startPage = Math.max(1, endPage - 4);
            }
            
            var paginationHtml = `
                <nav aria-label="Page navigation">
                    <ul class="pagination justify-content-center">
                        <li class="page-item ${currentPage <= 1 ? 'disabled' : ''}">
                            <a class="page-link pagination-link" href="#" data-page="1" aria-label="First">
                                <i class="fas fa-angle-double-left"></i>
                            </a>
                        </li>
                        <li class="page-item ${currentPage <= 1 ? 'disabled' : ''}">
                            <a class="page-link pagination-link" href="#" data-page="${currentPage - 1}" aria-label="Previous">
                                <i class="fas fa-angle-left"></i>
                            </a>
                        </li>
            `;
            
            for (var i = startPage; i <= endPage; i++) {
                paginationHtml += `
                    <li class="page-item ${i == currentPage ? 'active' : ''}">
                        <a class="page-link pagination-link" href="#" data-page="${i}">${i}</a>
                    </li>
                `;
            }
            
            paginationHtml += `
                        <li class="page-item ${currentPage >= totalPages ? 'disabled' : ''}">
                            <a class="page-link pagination-link" href="#" data-page="${currentPage + 1}" aria-label="Next">
                                <i class="fas fa-angle-right"></i>
                            </a>
                        </li>
                        <li class="page-item ${currentPage >= totalPages ? 'disabled' : ''}">
                            <a class="page-link pagination-link" href="#" data-page="${totalPages}" aria-label="Last">
                                <i class="fas fa-angle-double-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            `;
            
            $('.table-responsive').after(paginationHtml);
            
            // Add page info
            var startNumber = ((currentPage - 1) * itemsPerPage) + 1;
            var endNumber = Math.min(startNumber + itemsPerPage - 1, totalItems);
            
            var pageInfoHtml = `
                <div class="text-center mt-2 text-muted">
                    Showing ${startNumber} to ${endNumber} of ${totalItems} entries
                </div>
            `;
            
            $('.pagination').after(pageInfoHtml);
            
            // Attach pagination event handlers
            $('.pagination-link').on('click', function(e) {
                e.preventDefault();
                var page = $(this).data('page');
                if (page && !$(this).parent().hasClass('disabled')) {
                    handlePaginationClick(page);
                }
            });
        }
    }

    // Handle pagination click for real-time search
    function handlePaginationClick(page) {
        if (isRealTimeSearch && currentSearchTerm) {
            loadingOverlay.fadeIn(200);
            
            var filterData = {
                ajax: '1',
                realTimeSearch: currentSearchTerm,
                page: page
            };
            
            // Add form filters
            $('#filterForm').serializeArray().forEach(function(item) {
                if (item.value && item.name !== 'page') {
                    filterData[item.name] = item.value;
                }
            });
            
            $.ajax({
                url: window.location.href.split('?')[0],
                type: 'GET',
                data: filterData,
                dataType: 'json',
                success: function(response) {
                    loadingOverlay.fadeOut(200);
                    if (response && response.success) {
                        updateTable(response);
                    } else {
                        showAlert(response.message || 'Pagination failed', 'danger');
                    }
                },
                error: function(xhr) {
                    loadingOverlay.fadeOut(200);
                    showAlert('Pagination error: ' + xhr.statusText, 'danger');
                }
            });
        }
    }

    // Function to re-attach event handlers
    function reattachEventHandlers() {
        // Work status dropdown
        $('.work-status-dropdown').each(function() {
            $(this).data('previous-value', $(this).val());
        }).off('change').on('change', function() {
            var $dropdown = $(this);
            var transactionId = $dropdown.data('id');
            var statusId = $dropdown.val();
            var previousValue = $dropdown.data('previous-value');
            $dropdown.prop('disabled', true);
            
            $.ajax({
                url: window.location.href.split('?')[0],
                type: 'POST',
                data: {
                    transaction_id: transactionId,
                    id: statusId
                },
                dataType: 'json',
                success: function(response) {
                    $dropdown.prop('disabled', false);
                    if(response && response.success) {
                        $dropdown.data('previous-value', statusId);
                        showAlert('Status updated successfully', 'success');
                    } else {
                        var errorMsg = response && response.message ? response.message : 'Status update failed';
                        showAlert(errorMsg, 'warning');
                        $dropdown.val(previousValue);
                    }
                },
                error: function(xhr) {
                    $dropdown.prop('disabled', false);
                    var errorMsg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : xhr.statusText;
                    showAlert('Error: ' + errorMsg, 'danger');
                    $dropdown.val(previousValue);
                }
            });
        });
        
        // Edit buttons
        $('.edit-btn').off('click').on('click', function() {
            var id = $(this).data('id');
            loadingOverlay.fadeIn(200);
                    
            $.ajax({
                url: window.location.href.split('?')[0],
                type: 'POST',
                data: { edit_id: id },
                dataType: 'json',
                success: function(response) {
                    loadingOverlay.fadeOut(200);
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
                        }
                                        
                        editModal.show();
                    } else {
                        var errorMsg = response && response.message ? response.message : 'Invalid server response';
                        showAlert(errorMsg, 'danger');
                    }
                },
                error: function(xhr) {
                    loadingOverlay.fadeOut(200);
                    var errorMsg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : xhr.statusText;
                    showAlert('Error: ' + errorMsg, 'danger');
                    console.error('Edit AJAX error:', xhr.responseText);
                }
            });
        });
        
        // Delete buttons
        $('.delete-btn').off('click').on('click', function() {
            var id = $(this).data('id');
            var $row = $(this).closest('tr');
            
            if (confirm('Are you sure you want to delete this transaction?')) {
                loadingOverlay.fadeIn(200);
                
                $.ajax({
                    url: window.location.href.split('?')[0],
                    type: 'POST',
                    data: { delete_id: id },
                    dataType: 'json',
                    success: function(response) {
                        loadingOverlay.fadeOut(200);
                        if (response.success) {
                            $row.fadeOut(300, function() {
                                $(this).remove();
                                showAlert('Transaction deleted successfully', 'success');
                                // If in real-time search mode, refresh search results
                                if (isRealTimeSearch && currentSearchTerm) {
                                    performRealTimeSearch(currentSearchTerm);
                                }
                            });
                        } else {
                            showAlert(response.message || 'Failed to delete transaction', 'danger');
                        }
                    },
                    error: function(xhr) {
                        loadingOverlay.fadeOut(200);
                        var errorMsg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : xhr.statusText;
                        showAlert('Error: ' + errorMsg, 'danger');
                        console.error('Delete error:', xhr.responseText);
                    }
                });
            }
        });
        
        // Print buttons
        $('.print-btn').off('click').on('click', function() {
            var id = $(this).data('id');
            loadingOverlay.fadeIn(200);
            
            $.ajax({
                url: window.location.href.split('?')[0],
                type: 'POST',
                data: { edit_id: id }, // Reuse edit_id to get data
                dataType: 'json',
                success: function(response) {
                    loadingOverlay.fadeOut(200);
                    if (response && response.success) {
                        var data = response.data;
                        var categories = response.categories || {};
                        
                        // Open print window
                        var printWindow = window.open('', '_blank');
                        printWindow.document.write(`
                            <html>
                            <head>
                                <title>Transaction Receipt</title>
                                <style>
                                    body { font-family: Arial, sans-serif; margin: 20px; }
                                    .receipt { max-width: 400px; margin: 0 auto; border: 1px solid #ccc; padding: 20px; }
                                    .company-header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 15px; margin-bottom: 20px; }
                                    .company-header h3 { margin: 0; font-weight: bold; font-size: 14px; }
                                    .company-header p { margin: 5px 0; font-size: 12px; }
                                    .header { text-align: center; border-bottom: 1px solid #ccc; padding-bottom: 10px; margin-bottom: 20px; }
                                    .detail { margin-bottom: 10px; }
                                    .detail label { font-weight: bold; display: inline-block; width: 120px; }
                                    .amount { font-size: 18px; font-weight: bold; color: ${data.transaction_type === 'income' ? 'green' : 'red'}; }
                                    @media print { body { margin: 0; } }
                                </style>
                            </head>
                            <body>
                                <div class="receipt">
                                    <div class="company-header">
                                        <h3>IVILAM CORPORATE PVT LTD</h3>
                                        <p>369, MAIN BAZAAR, UDHAGAMANDALAM,<br>THE NILGIRIS – 643001</p>
                                        <p style="font-size: 11px;">CIN NO: U53200TN2025PTC179267</p>
                                    </div>
                                    <div class="header">
                                        <h2>Transaction Receipt</h2>
                                        <p>ID: ${data.id}</p>
                                    </div>
                                    <div class="detail">
                                        <label>Date:</label> ${data.transaction_date}
                                    </div>
                                    <div class="detail">
                                        <label>Type:</label> ${data.transaction_type.charAt(0).toUpperCase() + data.transaction_type.slice(1)}
                                    </div>
                                    <div class="detail">
                                        <label>Mode:</label> ${data.transaction_mode ? data.transaction_mode.charAt(0).toUpperCase() + data.transaction_mode.slice(1) : 'N/A'}
                                    </div>
                                    <div class="detail">
                                        <label>Customer:</label> ${data.customer_name || 'N/A'}
                                    </div>
                                    <div class="detail">
                                        <label>Mobile:</label> ${data.customer_phone || 'N/A'}
                                    </div>
                                    <div class="detail">
                                        <label>Description:</label> ${data.description || 'N/A'}
                                    </div>
                                    <div class="detail">
                                        <label>Category:</label> ${categories[data.category_id] || 'N/A'}
                                    </div>
                                    <div class="detail">
                                        <label>Amount:</label> <span class="amount">₹${parseFloat(data.amount).toFixed(2)}</span>
                                    </div>
                                    <div class="detail">
                                        <label>Created By:</label> ${data.createdbyname || 'N/A'}
                                    </div>
                                    <div class="detail">
                                        <label>Created At:</label> ${data.created_at ? new Date(data.created_at).toLocaleString() : 'N/A'}
                                    </div>
                                </div>
                            </body>
                            </html>
                        `);
                        printWindow.document.close();
                        printWindow.print();
                    } else {
                        showAlert('Failed to load transaction data', 'danger');
                    }
                },
                error: function(xhr) {
                    loadingOverlay.fadeOut(200);
                    showAlert('Error loading transaction data', 'danger');
                }
            });
        });
    }

    // Update transaction form submission
    $('#editTransactionForm').submit(function(e) {
        e.preventDefault();
        loadingOverlay.fadeIn(200);
                
        $.ajax({
            url: window.location.href.split('?')[0],
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                loadingOverlay.fadeOut(200);
                if (response && response.success) {
                    editModal.hide();
                    showAlert('Transaction updated successfully', 'success');
                    // If in real-time search mode, refresh search results
                    if (isRealTimeSearch && currentSearchTerm) {
                        performRealTimeSearch(currentSearchTerm);
                    } else {
                        // Otherwise reload the page
                        setTimeout(function() {
                            window.location.reload();
                        }, 1000);
                    }
                } else {
                    var errorMsg = response && response.message ? response.message : 'Failed to update transaction';
                    showAlert(errorMsg, 'danger');
                }
            },
            error: function(xhr) {
                loadingOverlay.fadeOut(200);
                var errorMsg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : xhr.statusText;
                showAlert('Error: ' + errorMsg, 'danger');
                console.error('Update error:', xhr.responseText);
            }
        });
    });

    // Helper functions
    function escapeHtml(text) {
        if (!text) return '';
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.toString().replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    function formatDate(dateString) {
        var date = new Date(dateString);
        var options = { 
            month: 'short', 
            day: 'numeric', 
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            hour12: true 
        };
        return date.toLocaleDateString('en-US', options);
    }
                   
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
    
    // Initialize real-time search if there's a search term
    if (currentSearchTerm) {
        $('#realTimeSearchContainer').addClass('search-loading');
        setTimeout(function() {
            performRealTimeSearch(currentSearchTerm);
        }, 500);
    }
});            
</script>      
</body>        
</html>
<?php include('../../require/footer.php'); ?>