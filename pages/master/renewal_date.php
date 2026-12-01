<?php

// Include the files
require_once('../../config/config.inc.php');
require_once('../../require/header.php');

// Initialize variables
$errors = [];
$transactions = [];
$categories = [];
$showHidden = isset($_GET['show_hidden']) && $_GET['show_hidden'] == '1';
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
    
    // Renewal filter
    if (!empty($_GET['renewal_filter'])) {
        $today = date('Y-m-d');
        switch ($_GET['renewal_filter']) {
            case 'current_month':
                $where[] = "MONTH(renewal_date) = MONTH(CURDATE()) AND YEAR(renewal_date) = YEAR(CURDATE())";
                break;
            case 'next_month':
                $where[] = "MONTH(renewal_date) = MONTH(CURDATE() + INTERVAL 1 MONTH) AND YEAR(renewal_date) = YEAR(CURDATE() + INTERVAL 1 MONTH)";
                break;
            case 'due_soon':
                $where[] = "renewal_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
                break;
            case 'overdue':
                $where[] = "renewal_date < CURDATE()";
                break;
            case 'no_renewal':
                $where[] = "renewal_date IS NULL";
                break;
        }
    }

    // Is hidden filter
    $is_hidden = isset($_GET['show_hidden']) && $_GET['show_hidden'] == '1' ? 1 : 0;
    $where[] = "is_hidden = :is_hidden";
    $params[':is_hidden'] = $is_hidden;
    $paramTypes[':is_hidden'] = PDO::PARAM_INT;
}

// --- Renewal Date Sorting Logic ---
function getRenewalOrderBy() {
    $currentMonth = date('n'); // Current month (1-12)
    $currentYear = date('Y');
    
    return "CASE 
        WHEN MONTH(renewal_date) = $currentMonth AND YEAR(renewal_date) = $currentYear THEN 1
        WHEN MONTH(renewal_date) = $currentMonth + 1 AND YEAR(renewal_date) = $currentYear THEN 2
        WHEN MONTH(renewal_date) = $currentMonth - 1 AND YEAR(renewal_date) = $currentYear THEN 3
        WHEN renewal_date IS NULL THEN 4
        ELSE 5
    END, 
    ABS(DATEDIFF(renewal_date, CURDATE())), 
    transaction_date DESC, 
    id DESC";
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
            
            // Use renewal date sorting
            $renewalOrderBy = getRenewalOrderBy();
            $query = "SELECT *, 
                CASE 
                    WHEN MONTH(renewal_date) = MONTH(CURDATE()) AND YEAR(renewal_date) = YEAR(CURDATE()) THEN 'current-month'
                    WHEN MONTH(renewal_date) = MONTH(CURDATE() + INTERVAL 1 MONTH) AND YEAR(renewal_date) = YEAR(CURDATE() + INTERVAL 1 MONTH) THEN 'next-month'
                    WHEN renewal_date IS NULL THEN 'no-renewal'
                    ELSE 'other'
                END as renewal_priority
                FROM incomeexpense $whereClause 
                ORDER BY $renewalOrderBy 
                LIMIT :limit OFFSET :offset";
            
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
            $totalStmt = $db->prepare("SELECT COUNT(*) as total FROM incomeexpense WHERE is_hidden = :is_hidden");
            $totalStmt->bindValue(':is_hidden', $is_hidden, PDO::PARAM_INT);
            $totalStmt->execute();
            $totalAll = $totalStmt->fetchColumn();
            
            echo json_encode([
                'success' => true,
                'transactions' => $transactions,
                'currentPage' => $page,
                'totalPages' => $totalPages,
                'filteredCount' => $totalFiltered,
                'totalCount' => $totalAll,
                'limit' => $limit,
                'showHidden' => $showHidden
            ]);
            exit;
        }

        // Handle AJAX Hide Request (Soft Delete)
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
            $deleteId = (int)$_POST['delete_id'];
            
            if ($deleteId <= 0) {
                throw new Exception('Invalid transaction ID');
            }

            $stmt = $db->prepare("UPDATE incomeexpense SET is_hidden = 1 WHERE id = :id");
            $stmt->bindParam(':id', $deleteId, PDO::PARAM_INT);
            $stmt->execute();

            echo json_encode(['success' => $stmt->rowCount() > 0]);
            exit;
        }

        // Handle AJAX Restore Request
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restore_id'])) {
            $restoreId = (int)$_POST['restore_id'];
            
            if ($restoreId <= 0) {
                throw new Exception('Invalid transaction ID');
            }

            $stmt = $db->prepare("UPDATE incomeexpense SET is_hidden = 0 WHERE id = :id");
            $stmt->bindParam(':id', $restoreId, PDO::PARAM_INT);
            $stmt->execute();

            echo json_encode(['success' => $stmt->rowCount() > 0]);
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
                
                $where[] = "(" . implode(" OR ", $searchWhere) . ")";
            }
        }

        $whereClause = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';
        $renewalOrderBy = getRenewalOrderBy();
        $query = "SELECT * FROM incomeexpense $whereClause ORDER BY $renewalOrderBy";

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
        echo '<th>Renewal Date</th>';
        echo '<th>Created By</th>';
        echo '<th>Created At</th>';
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
                echo '<td>' . (!empty($row['renewal_date']) ? date('Y-m-d', strtotime($row['renewal_date'])) : 'N/A') . '</td>';
                echo '<td>' . ($row['createdbyname'] ?? 'N/A') . '</td>';
                echo '<td>' . (!empty($row['created_at']) ? date('M j, Y h:i A', strtotime($row['created_at'])) : 'N/A') . '</td>';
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

// Fetch transactions with pagination using renewal date sorting
$renewalOrderBy = getRenewalOrderBy();
$query = "SELECT *, 
    CASE 
        WHEN MONTH(renewal_date) = MONTH(CURDATE()) AND YEAR(renewal_date) = YEAR(CURDATE()) THEN 'current-month'
        WHEN MONTH(renewal_date) = MONTH(CURDATE() + INTERVAL 1 MONTH) AND YEAR(renewal_date) = YEAR(CURDATE() + INTERVAL 1 MONTH) THEN 'next-month'
        WHEN renewal_date IS NULL THEN 'no-renewal'
        ELSE 'other'
    END as renewal_priority
    FROM incomeexpense $whereClause 
    ORDER BY $renewalOrderBy 
    LIMIT :limit OFFSET :offset";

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

// Calculate renewal statistics
$currentMonthRenewals = 0;
$nextMonthRenewals = 0;

foreach ($transactions as $row) {
    if (!empty($row['renewal_date'])) {
        $renewalDate = new DateTime($row['renewal_date']);
        $currentDate = new DateTime();
        
        if ($renewalDate->format('Y-m') == $currentDate->format('Y-m')) {
            $currentMonthRenewals++;
        }
        
        $nextMonth = clone $currentDate;
        $nextMonth->modify('+1 month');
        if ($renewalDate->format('Y-m') == $nextMonth->format('Y-m')) {
            $nextMonthRenewals++;
        }
    }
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
        
        /* Renewal status badges */
        .renewal-current { background-color: #ffc107 !important; color: #000 !important; }
        .renewal-next { background-color: #17a2b8 !important; }
        .renewal-due { background-color: #dc3545 !important; }
        .renewal-overdue { background-color: #343a40 !important; }
        .renewal-none { background-color: #e9ecef !important; color: #6c757d !important; }
    </style>
</head>
<body>
<div class="content-page">
    <div class="content container-fluid" style="min-height: 85vh;">
        <div class="row mt-4">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><?= $showHidden ? 'Hidden Transactions' : 'All Transactions' ?></h5>
                        <div class="btn-group">
                            <a href="?show_hidden=<?= $showHidden ? '0' : '1' ?>" class="btn btn-<?= $showHidden ? 'primary' : 'secondary' ?> btn-sm me-2">
                                <i class="fas fa-<?= $showHidden ? 'list' : 'eye-slash' ?>"></i> 
                                <?= $showHidden ? 'Show Active Data' : 'Show Hidden Data' ?>
                            </a>
                            <a href="incomeexpense.htm" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus"></i> Add Transaction
                            </a>
                        </div>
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
                                <div class="col-md-2">
                                    <strong>Total Records:</strong> <span id="totalRecords"><?= count($transactions) ?></span>
                                </div>
                                <div class="col-md-2 text-success">
                                    <strong>Total Income:</strong> ₹<span id="totalIncome"><?= number_format($totalIncome, 2) ?></span>
                                </div>
                                <div class="col-md-2 text-danger">
                                    <strong>Total Expense:</strong> ₹<span id="totalExpense"><?= number_format($totalExpense, 2) ?></span>
                                </div>
                                <div class="col-md-2 <?= ($totalIncome - $totalExpense) >= 0 ? 'text-success' : 'text-danger' ?>">
                                    <strong>Net Amount:</strong> ₹<span id="netAmount"><?= number_format($totalIncome - $totalExpense, 2) ?></span>
                                </div>
                                <div class="col-md-2 text-warning">
                                    <strong>Renewals This Month:</strong> 
                                    <span id="renewalsCurrentMonth" class="badge renewal-current">
                                        <?= $currentMonthRenewals ?>
                                    </span>
                                </div>
                                <div class="col-md-2 text-info">
                                    <strong>Renewals Next Month:</strong> 
                                    <span id="renewalsNextMonth" class="badge renewal-next">
                                        <?= $nextMonthRenewals ?>
                                    </span>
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
                                        <small class="text-muted">Search in: Date, Type, Customer, Mobile, Description, Amount, Category, Created By</small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Filter Form -->
                            <form method="GET" id="filterForm">
                                <input type="hidden" name="page" value="1">
                                <div class="row filter-row">
                                    <div class="col-md-2">
                                        <label for="from_date" class="form-label">From Date</label>
                                        <input type="date" class="form-control" id="from_date" name="from_date" 
                                               value="<?= htmlspecialchars($_GET['from_date'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-2">
                                        <label for="to_date" class="form-label">To Date</label>
                                        <input type="date" class="form-control" id="to_date" name="to_date" 
                                               value="<?= htmlspecialchars($_GET['to_date'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-2">
                                        <label for="transaction_type" class="form-label">Transaction Type</label>
                                        <select class="form-select" id="transaction_type" name="transaction_type">
                                            <option value="">All Types</option>
                                            <option value="income" <?= isset($_GET['transaction_type']) && $_GET['transaction_type'] == 'income' ? 'selected' : '' ?>>Income</option>
                                            <option value="expense" <?= isset($_GET['transaction_type']) && $_GET['transaction_type'] == 'expense' ? 'selected' : '' ?>>Expense</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label for="renewal_filter" class="form-label">Renewal Filter</label>
                                        <select class="form-select" id="renewal_filter" name="renewal_filter">
                                            <option value="">All Renewals</option>
                                            <option value="current_month" <?= isset($_GET['renewal_filter']) && $_GET['renewal_filter'] == 'current_month' ? 'selected' : '' ?>>Renews This Month</option>
                                            <option value="next_month" <?= isset($_GET['renewal_filter']) && $_GET['renewal_filter'] == 'next_month' ? 'selected' : '' ?>>Renews Next Month</option>
                                            <option value="due_soon" <?= isset($_GET['renewal_filter']) && $_GET['renewal_filter'] == 'due_soon' ? 'selected' : '' ?>>Due Soon (≤ 30 days)</option>
                                            <option value="overdue" <?= isset($_GET['renewal_filter']) && $_GET['renewal_filter'] == 'overdue' ? 'selected' : '' ?>>Overdue Renewals</option>
                                            <option value="no_renewal" <?= isset($_GET['renewal_filter']) && $_GET['renewal_filter'] == 'no_renewal' ? 'selected' : '' ?>>No Renewal Date</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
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
                                    <div class="col-md-3 d-flex align-items-end">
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
                                        <th>Renewal Date</th>
                                        <th>Created By</th>
                                        <th>Created At</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="transactionTableBody">
                                    <?php 
                                    $startNumber = ($page - 1) * $limit + 1;
                                    foreach ($transactions as $index => $row): 
                                        // Calculate renewal status
                                        $renewalBadgeClass = 'renewal-none';
                                        $renewalTooltip = 'No renewal date';
                                        $daysText = '';
                                        
                                        if (!empty($row['renewal_date'])) {
                                            $renewalDate = new DateTime($row['renewal_date']);
                                            $currentDate = new DateTime();
                                            $interval = $currentDate->diff($renewalDate);
                                            $daysDifference = $interval->days;
                                            $isPast = $interval->invert;
                                            
                                            // Same month
                                            if ($renewalDate->format('Y-m') == $currentDate->format('Y-m')) {
                                                $renewalBadgeClass = 'renewal-current';
                                                $renewalTooltip = 'Renews this month';
                                            }
                                            // Next month
                                            elseif ($renewalDate->format('Y-m') == $currentDate->modify('+1 month')->format('Y-m')) {
                                                $renewalBadgeClass = 'renewal-next';
                                                $renewalTooltip = 'Renews next month';
                                            }
                                            // Within 7 days and not past
                                            elseif ($daysDifference <= 7 && !$isPast) {
                                                $renewalBadgeClass = 'renewal-due';
                                                $renewalTooltip = 'Renewal due soon';
                                            }
                                            // Overdue
                                            elseif ($isPast) {
                                                $renewalBadgeClass = 'renewal-overdue';
                                                $renewalTooltip = 'Renewal overdue';
                                            }
                                            
                                            if ($daysDifference <= 30) {
                                                $daysText = $isPast ? 
                                                    "({$daysDifference} days ago)" : 
                                                    "(in {$daysDifference} days)";
                                            }
                                        }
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
                                        <td>
                                            <?php if (!empty($row['renewal_date'])): ?>
                                                <span class="badge <?= $renewalBadgeClass ?>" title="<?= $renewalTooltip ?>">
                                                    <?= date('M j, Y', strtotime($row['renewal_date'])) ?>
                                                    <?php if ($daysText): ?>
                                                        <small><?= $daysText ?></small>
                                                    <?php endif; ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge <?= $renewalBadgeClass ?>" title="<?= $renewalTooltip ?>">
                                                    No renewal
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($row['createdbyname'] ?? 'N/A') ?></td>
                                        <td>
                                            <?php if (!empty($row['created_at'])): ?>
                                                <?= date('M j, Y h:i A', strtotime($row['created_at'])) ?>
                                            <?php else: ?>
                                                N/A
                                            <?php endif; ?>
                                        </td>
                                        
                                        <td>
                                            <?php if ($_SESSION['usertype'] == 'admin'): ?>
                                                <?php if (!$showHidden): ?>
                                                    <button class="btn btn-sm btn-warning hide-btn" data-id="<?= htmlspecialchars($row['id']) ?>" title="Hide Record">
                                                        <i class="fas fa-eye-slash"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button class="btn btn-sm btn-success restore-btn" data-id="<?= htmlspecialchars($row['id']) ?>" title="Restore Record">
                                                        <i class="fas fa-undo"></i>
                                                    </button>
                                                <?php endif; ?>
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

    // Attach handlers to server-rendered rows (delete/print)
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

        // Add show_hidden from URL if present
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('show_hidden')) {
            filterData['show_hidden'] = urlParams.get('show_hidden');
        }
        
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
                var renewalHtml = '';
                if (row.renewal_date) {
                    var renewalDate = new Date(row.renewal_date);
                    var today = new Date();
                    var timeDiff = renewalDate.getTime() - today.getTime();
                    var daysDiff = Math.ceil(timeDiff / (1000 * 3600 * 24));
                    var isPast = timeDiff < 0;
                    
                    var renewalBadgeClass = 'renewal-none';
                    var tooltip = 'No renewal date';
                    var daysText = '';
                    
                    // Same month
                    if (renewalDate.getMonth() === today.getMonth() && 
                        renewalDate.getFullYear() === today.getFullYear()) {
                        renewalBadgeClass = 'renewal-current';
                        tooltip = 'Renews this month';
                    }
                    // Next month
                    else if (renewalDate.getMonth() === (today.getMonth() + 1) % 12 && 
                             renewalDate.getFullYear() === (today.getMonth() === 11 ? today.getFullYear() + 1 : today.getFullYear())) {
                        renewalBadgeClass = 'renewal-next';
                        tooltip = 'Renews next month';
                    }
                    // Within 7 days and not past
                    else if (Math.abs(daysDiff) <= 7 && !isPast) {
                        renewalBadgeClass = 'renewal-due';
                        tooltip = 'Renewal due soon';
                    }
                    // Overdue
                    else if (isPast) {
                        renewalBadgeClass = 'renewal-overdue';
                        tooltip = 'Renewal overdue';
                    }
                    
                    if (Math.abs(daysDiff) <= 30) {
                        daysText = isPast ? 
                            `(${Math.abs(daysDiff)} days ago)` : 
                            `(in ${daysDiff} days)`;
                    }
                    
                    var formattedDate = renewalDate.toLocaleDateString('en-US', { 
                        month: 'short', 
                        day: 'numeric', 
                        year: 'numeric' 
                    });
                    
                    renewalHtml = `<span class="badge ${renewalBadgeClass}" title="${tooltip}">${formattedDate} ${daysText}</span>`;
                } else {
                    renewalHtml = '<span class="badge renewal-none" title="No renewal date">No renewal</span>';
                }
                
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
                    <td>${renewalHtml}</td>
                    <td>${escapeHtml(row.createdbyname || 'N/A')}</td>
                    <td>
                        ${row.created_at ? formatDate(row.created_at) : 'N/A'}
                    </td>
                    <td>
                        <?php if ($_SESSION['usertype'] == 'admin'): ?>
                            ${!response.showHidden ? `
                                <button class="btn btn-sm btn-warning hide-btn" data-id="${row.id}" title="Hide Record">
                                    <i class="fas fa-eye-slash"></i>
                                </button>
                            ` : `
                                <button class="btn btn-sm btn-success restore-btn" data-id="${row.id}" title="Restore Record">
                                    <i class="fas fa-undo"></i>
                                </button>
                            `}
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
        var currentMonthRenewals = 0;
        var nextMonthRenewals = 0;
        var today = new Date();
        var currentMonth = today.getMonth();
        var currentYear = today.getFullYear();
        var nextMonthDate = new Date(today.getFullYear(), today.getMonth() + 1, 1);
        var nextMonth = nextMonthDate.getMonth();
        var nextMonthYear = nextMonthDate.getFullYear();
        
        transactions.forEach(function(row) {
            if (row.transaction_type === 'income') {
                totalIncome += parseFloat(row.amount);
            } else {
                totalExpense += parseFloat(row.amount);
            }
            
            if (row.renewal_date) {
                var renewalDate = new Date(row.renewal_date);
                if (renewalDate.getMonth() === currentMonth && renewalDate.getFullYear() === currentYear) {
                    currentMonthRenewals++;
                } else if (renewalDate.getMonth() === nextMonth && renewalDate.getFullYear() === nextMonthYear) {
                    nextMonthRenewals++;
                }
            }
        });
        
        var netAmount = totalIncome - totalExpense;
        
        $('#totalRecords').text(transactions.length);
        $('#totalIncome').text(totalIncome.toFixed(2));
        $('#totalExpense').text(totalExpense.toFixed(2));
        $('#netAmount').text(netAmount.toFixed(2));
        $('#renewalsCurrentMonth').text(currentMonthRenewals);
        $('#renewalsNextMonth').text(nextMonthRenewals);
        
        // Update net amount color
        var $netAmountCell = $('#netAmount').closest('.col-md-2');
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
        // Hide buttons
        $('.hide-btn').off('click').on('click', function() {
            var id = $(this).data('id');
            var $row = $(this).closest('tr');
            
            if (confirm('Are you sure you want to hide this transaction? It will not be visible in the main table.')) {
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
                                showAlert('Transaction hidden successfully', 'success');
                                // If in real-time search mode, refresh search results
                                if (isRealTimeSearch && currentSearchTerm) {
                                    performRealTimeSearch(currentSearchTerm);
                                }
                            });
                        } else {
                            showAlert(response.message || 'Failed to hide transaction', 'danger');
                        }
                    },
                    error: function(xhr) {
                        loadingOverlay.fadeOut(200);
                        var errorMsg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : xhr.statusText;
                        showAlert('Error: ' + errorMsg, 'danger');
                    }
                });
            }
        });

        // Restore buttons
        $('.restore-btn').off('click').on('click', function() {
            var id = $(this).data('id');
            var $row = $(this).closest('tr');
            
            if (confirm('Restore this transaction to active data?')) {
                loadingOverlay.fadeIn(200);
                
                $.ajax({
                    url: window.location.href.split('?')[0],
                    type: 'POST',
                    data: { restore_id: id },
                    dataType: 'json',
                    success: function(response) {
                        loadingOverlay.fadeOut(200);
                        if (response.success) {
                            $row.fadeOut(300, function() {
                                $(this).remove();
                                showAlert('Transaction restored successfully', 'success');
                                // If in real-time search mode, refresh search results
                                if (isRealTimeSearch && currentSearchTerm) {
                                    performRealTimeSearch(currentSearchTerm);
                                }
                            });
                        } else {
                            showAlert(response.message || 'Failed to restore transaction', 'danger');
                        }
                    },
                    error: function(xhr) {
                        loadingOverlay.fadeOut(200);
                        var errorMsg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : xhr.statusText;
                        showAlert('Error: ' + errorMsg, 'danger');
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
                                        <label>Renewal Date:</label> ${data.renewal_date || 'N/A'}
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