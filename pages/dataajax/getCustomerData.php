<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Verify config file path
$configPath = realpath(dirname(__FILE__) . '/../../config/config.inc.php');
if (!$configPath || !file_exists($configPath)) {
    header('Content-Type: application/json');
    die(json_encode([
        "error" => "Configuration file not found",
        "path" => dirname(__FILE__) . '/../../config/config.inc.php'
    ]));
}

include($configPath);

header('Content-Type: application/json');

try {
    // Verify database connection
    if (!$db) {
        throw new Exception("Database connection failed");
    }
    
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Validate required parameters
    if (!isset($_POST['draw']) || !isset($_POST['start']) || !isset($_POST['length'])) {
        throw new Exception("Missing required DataTables parameters");
    }
    
    $draw = intval($_POST['draw']);
    $start = intval($_POST['start']);
    $length = intval($_POST['length']);
    $searchValue = $_POST['search']['value'] ?? '';
    $orderColumn = $_POST['order'][0]['column'] ?? 1;
    $orderDir = $_POST['order'][0]['dir'] ?? 'desc';
    
    // Column mapping
    $columns = [
        0 => 'id',
        1 => 'created_at',
        2 => 'customer_id',
        3 => 'name',
        4 => 'mobile_no',
        5 => 'status'
    ];
    
    $orderBy = isset($columns[$orderColumn]) 
        ? $columns[$orderColumn] . ' ' . $orderDir 
        : 'created_at DESC';
    
    // Base query
    $query = "SELECT SQL_CALC_FOUND_ROWS 
             id, 
             DATE_FORMAT(created_at, '%d-%m-%Y') as date,
             customer_id,
             CONCAT(name, ' ', COALESCE(father_name, '')) as name,
             mobile_no,
             status
             FROM customer 
             WHERE 1=1";
    
    // Search filter
    if (!empty($searchValue)) {
        $query .= " AND (name LIKE :search 
                  OR father_name LIKE :search 
                  OR mobile_no LIKE :search 
                  OR customer_id LIKE :search
                  OR DATE_FORMAT(created_at, '%d-%m-%Y') LIKE :search)";
    }
    
    // Complete query
    $query .= " ORDER BY $orderBy LIMIT :start, :length";
    
    $stmt = $db->prepare($query);
    
    // Bind parameters
    if (!empty($searchValue)) {
        $searchParam = "%$searchValue%";
        $stmt->bindParam(':search', $searchParam, PDO::PARAM_STR);
    }
    
    $stmt->bindValue(':start', $start, PDO::PARAM_INT);
    $stmt->bindValue(':length', $length, PDO::PARAM_INT);
    
    if (!$stmt->execute()) {
        throw new Exception("Query execution failed");
    }
    
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get total records
    $totalRecords = $db->query("SELECT COUNT(*) FROM customer")->fetchColumn();
    $filteredRecords = $db->query("SELECT FOUND_ROWS()")->fetchColumn();
    
    // Prepare response
    $response = [
        "draw" => $draw,
        "recordsTotal" => $totalRecords,
        "recordsFiltered" => $filteredRecords,
        "data" => $data
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    error_log("Error in getCustomerData: " . $e->getMessage());
    echo json_encode([
        "error" => "An error occurred",
        "message" => $e->getMessage(),
        "draw" => $_POST['draw'] ?? 0,
        "recordsTotal" => 0,
        "recordsFiltered" => 0,
        "data" => []
    ]);
}