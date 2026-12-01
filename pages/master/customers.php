<?php
// Enable error reporting at the very top
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Handle Excel Export FIRST - before any other output
if (isset($_GET['action']) && ($_GET['action'] === 'export_all_excel' || $_GET['action'] === 'export_custom_excel')) {
    // Database configuration
    $configFile = __DIR__ . '/../../config/config.inc.php';
    
    if (!file_exists($configFile)) {
        die("Configuration file not found");
    }
    
    require_once($configFile);
    
    try {
        // Clear any output buffers
        while (ob_get_level()) {
            ob_end_clean();
        }
        
        // Base query for unique mobile numbers - ONLY TABLE COLUMNS
        $query = "SELECT 
                 MAX(customer.id) as id, 
                 DATE_FORMAT(MAX(customer.created_at), '%d-%m-%Y') as date,
                 MAX(customer.id) as customer_id,
                 MAX(customer.name) as name,
                 customer.mobile_no,
                 MAX(customer.status) as status,
                 MAX(s.staff_name) as staff_name
                 FROM customer 
                 LEFT JOIN staffs s ON customer.admin_id = s.id
                 WHERE 1=1";
        
        // For custom export, apply filters
        if ($_GET['action'] === 'export_custom_excel') {
            $filters = [];
            
            if (!empty($_POST['date_from'])) {
                $dateFrom = date('Y-m-d', strtotime($_POST['date_from']));
                $filters[] = "DATE(created_at) >= '$dateFrom'";
            }
            
            if (!empty($_POST['date_to'])) {
                $dateTo = date('Y-m-d', strtotime($_POST['date_to']));
                $filters[] = "DATE(created_at) <= '$dateTo'";
            }
            
            if (!empty($_POST['status']) && $_POST['status'] !== 'all') {
                $status = intval($_POST['status']);
                $filters[] = "status = $status";
            }
            
            if (!empty($_POST['search'])) {
                $search = trim($_POST['search']);
                $filters[] = "(name LIKE '%$search%' OR mobile_no LIKE '%$search%' OR id LIKE '%$search%')";
            }
            
            if (!empty($filters)) {
                $query .= " AND " . implode(" AND ", $filters);
            }
        }
        
        // Group by mobile number and order
        $query .= " GROUP BY mobile_no ORDER BY MAX(created_at) DESC";
        
        $stmt = $db->prepare($query);
        $stmt->execute();
        $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Set headers for Excel file download
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="customers_' . date('Y-m-d_H-i-s') . '.xls"');
        header('Content-Transfer-Encoding: binary');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        // Start Excel output - ONLY TABLE COLUMNS
        echo "Sr No.\tDate\tCustomer ID\tCreated By\tName\tMobile\tStatus\n";
        
        $counter = 1;
        foreach ($customers as $customer) {
            $status = $customer['status'] == 1 ? 'Active' : 'Inactive';
            $customerId = $customer['customer_id'] ?? $customer['id'];
            $date = $customer['date'] ?? '';
            $staffName = $customer['staff_name'] ?? '';
            $name = $customer['name'] ?? '';
            $mobile = $customer['mobile_no'] ?? '';
            
            // Escape fields for Excel
            $name = str_replace(["\t", "\n", "\r"], ' ', $name);
            $name = trim($name);
            $staffName = str_replace(["\t", "\n", "\r"], ' ', $staffName);
            $staffName = trim($staffName);
            
            echo "$counter\t$date\t$customerId\t$staffName\t$name\t$mobile\t$status\n";
            $counter++;
        }
        exit; // IMPORTANT: Stop script execution here
        
    } catch (Exception $e) {
        die("Export failed: " . $e->getMessage());
    }
}

// Continue with normal page load for non-export requests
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

// Initialize messages
$success = '';
$error = '';

// Handle AJAX requests for DataTables
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'get_customers') {
    // Clear any buffered output
    if (ob_get_length()) ob_end_clean();
    
    // Set JSON header
    header('Content-Type: application/json');
    
    try {
        // Validate and sanitize input
        $draw = isset($_POST['draw']) ? intval($_POST['draw']) : 0;
        $start = isset($_POST['start']) ? intval($_POST['start']) : 0;
        $length = isset($_POST['length']) ? intval($_POST['length']) : 10;
        $searchValue = isset($_POST['search']['value']) ? trim($_POST['search']['value']) : '';
        
        // Ordering parameters
        $orderColumnIndex = isset($_POST['order'][0]['column']) ? intval($_POST['order'][0]['column']) : 1;
        $orderDirection = isset($_POST['order'][0]['dir']) ? $_POST['order'][0]['dir'] : 'DESC';
        
        // Column mapping for ordering
        $columns = array(
            0 => 'customer.id', // # column (we'll handle this differently)
            1 => 'customer.created_at', // Date
            2 => 'customer.id', // Customer ID
            3 => 's.staff_name', // Created By
            4 => 'customer.name', // Name
            5 => 'customer.mobile_no', // Mobile
            6 => 'customer.status', // Status
            // 7 is actions column, not orderable
        );
        
        // Ensure the order column index is valid
        if (!isset($columns[$orderColumnIndex])) {
            $orderColumnIndex = 1; // Default to created_at
        }
        
        $orderColumn = $columns[$orderColumnIndex];
        
        // Base query with GROUP BY for unique mobile numbers
        $query = "SELECT SQL_CALC_FOUND_ROWS 
                 MAX(customer.id) as id, 
                 DATE_FORMAT(MAX(customer.created_at), '%d-%m-%Y') as date,
                 MAX(customer.id) as customer_id,
                 MAX(customer.name) as name,
                 customer.mobile_no,
                 MAX(customer.status) as status,
                 MAX(s.staff_name) as staff_name
                 FROM customer 
                 LEFT JOIN staffs s ON customer.admin_id = s.id
                 WHERE 1=1";
        
        // Search filter
        if (!empty($searchValue)) {
            $query .= " AND (name LIKE :search 
                      OR mobile_no LIKE :search 
                      OR id LIKE :search
                      OR DATE_FORMAT(created_at, '%d-%m-%Y') LIKE :search)";
        }
        
        // Group by mobile number to get unique records
        $query .= " GROUP BY mobile_no";
        
        // Ordering - default to DESC order
        $query .= " ORDER BY $orderColumn $orderDirection";
        
        // Complete query with pagination
        $query .= " LIMIT :start, :length";
        
        $stmt = $db->prepare($query);
        
        // Bind parameters
        if (!empty($searchValue)) {
            $searchParam = "%$searchValue%";
            $stmt->bindParam(':search', $searchParam, PDO::PARAM_STR);
        }
        
        $stmt->bindValue(':start', $start, PDO::PARAM_INT);
        $stmt->bindValue(':length', $length, PDO::PARAM_INT);
        $stmt->execute();
        
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get total unique mobile numbers
        $totalRecordsQuery = "SELECT COUNT(DISTINCT mobile_no) FROM customer";
        $totalRecords = $db->query($totalRecordsQuery)->fetchColumn();
        
        // Get filtered records count
        if (!empty($searchValue)) {
            $countQuery = "SELECT COUNT(DISTINCT customer.mobile_no) FROM customer 
                          LEFT JOIN staffs s ON customer.admin_id = s.id
                          WHERE 
                          (customer.name LIKE :search 
                           OR customer.mobile_no LIKE :search 
                           OR customer.id LIKE :search
                           OR DATE_FORMAT(customer.created_at, '%d-%m-%Y') LIKE :search
                           OR s.staff_name LIKE :search)";
            $countStmt = $db->prepare($countQuery);
            $countStmt->bindParam(':search', $searchParam, PDO::PARAM_STR);
            $countStmt->execute();
            $filteredRecords = $countStmt->fetchColumn();
        } else {
            $filteredRecords = $totalRecords;
        }
        
        echo json_encode([
            "draw" => $draw,
            "recordsTotal" => $totalRecords,
            "recordsFiltered" => $filteredRecords,
            "data" => $data
        ]);
        exit;
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        exit;
    }
}

// Handle other AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Clear any buffered output
    if (ob_get_length()) ob_end_clean();
    
    // Set JSON header
    header('Content-Type: application/json');
    
    try {
        switch ($_POST['action']) {                
            case 'delete_customer':
                if (empty($_POST['id'])) {
                    throw new Exception("No customer ID provided");
                }
                
                $id = intval($_POST['id']);
                
                // Start transaction
                $db->beginTransaction();
                
                try {
                    $stmt = $db->prepare("DELETE FROM customer WHERE id = :id");
                    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                    $stmt->execute();
                    
                    $db->commit();
                    echo json_encode(['success' => true]);
                } catch (Exception $e) {
                    $db->rollBack();
                    throw $e;
                }
                exit;
                
            default:
                throw new Exception("Invalid action");
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        exit;
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Handle status updates or other form submissions if needed
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Fetch all customers for initial display (without pagination for non-AJAX requests)
$customers = $db->query("
    SELECT MAX(id) as id, MAX(name) as name, mobile_no 
    FROM customer 
    GROUP BY mobile_no 
    ORDER BY MAX(id) DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .status-active { color: #28a745; }
        .status-inactive { color: #dc3545; }
        .action-btns .btn { margin-right: 5px; }
        .action-btns .btn:last-child { margin-right: 0; }
        
        /* Ensure proper table layout */
        table.dataTable {
            border-collapse: collapse !important;
            width: 100% !important;
            margin-top: 15px !important;
        }
        
        /* Fix for pagination controls */
        .dataTables_wrapper .dataTables_paginate {
            margin-top: 15px !important;
            margin-bottom: 15px !important;
        }
        
        /* Card body styling */
        .card-body {
            padding: 20px;
        }
        
        /* Make sure the table doesn't overflow */
        .table-responsive {
            overflow-x: auto;
        }
        
        /* Header styling */
        .card-header {
            background-color: #f8f9fa;
            padding: 15px 20px;
            border-bottom: 1px solid #e3e6f0;
        }
        
        /* Content area styling */
        .content {
            padding: 20px;
        }
        
        /* Alert message styling */
        .alert {
            margin-bottom: 20px;
        }
        
        /* Search box styling */
        .dataTables_filter {
            margin-bottom: 15px;
        }
        
        /* Loading overlay */
        .loading-overlay {
            display: none;
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.8);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        
        /* Highlight unique mobile numbers */
        .mobile-unique {
            font-weight: bold;
            color: #0d6efd;
        }
        
        /* Export button styling */
        .btn-success {
            background-color: #198754;
            border-color: #198754;
        }

        .btn-success:hover {
            background-color: #157347;
            border-color: #146c43;
        }

        /* Modal styling */
        .export-modal .modal-body {
            max-height: 400px;
            overflow-y: auto;
        }

        /* Form styling in modal */
        .form-label {
            font-weight: 500;
            margin-bottom: 5px;
        }
        
        /* Button group spacing */
        .btn-group-spacing .btn {
            margin-right: 8px;
        }
        
        .btn-group-spacing .btn:last-child {
            margin-right: 0;
        }
    </style>
</head>
<body>
<div class="content-page">
    <div class="content">
        <h2>Customer Management - Unique Mobile Numbers</h2>
        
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

        <div class="card mt-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Customer List (Unique Mobile Numbers)</h4>
                <div class="btn-group-spacing">

                    <a href="?action=export_all_excel" class="btn btn-success me-2" onclick="return confirm('Export all customers to Excel?')">
                        <i class="bi bi-file-earmark-excel"></i> Export All
                    </a>
                    <a href="addCustomer.htm" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Add Customer
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div id="messageDiv" style="display: none;"></div>
                <div class="table-responsive">
                    <table id="customerTable" class="table table-striped table-hover" style="width:100%">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Customer ID</th>
                                <th>Created By</th>
                                <th>Name</th>
                                <th>Mobile</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Data loaded via AJAX -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

    <!-- Export Modal -->
    <div class="modal fade" id="exportModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Custom Export</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="exportForm" method="POST" action="?action=export_custom_excel">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="date_from" class="form-label">Date From</label>
                            <input type="date" class="form-control" id="date_from" name="date_from">
                        </div>
                        <div class="mb-3">
                            <label for="date_to" class="form-label">Date To</label>
                            <input type="date" class="form-control" id="date_to" name="date_to">
                        </div>
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="all">All Status</option>
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="search" class="form-label">Search Term</label>
                            <input type="text" class="form-control" id="search" name="search" placeholder="Search by name, mobile, or customer ID">
                        </div>
                        <div class="alert alert-info">
                            <small><i class="bi bi-info-circle"></i> Exports only table data: Sr No., Date, Customer ID, Name, Mobile, Status</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-download"></i> Export to Excel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this customer? This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDelete">Delete</button>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
    $(document).ready(function() {
        // Initialize message div
        var $messageDiv = $('#messageDiv');
        
        // Show message function
        function showMessage(type, message, timeout = 5000) {
            $messageDiv.html('<div class="alert alert-' + type + ' alert-dismissible fade show">' + 
                message + 
                '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>').fadeIn();
            if (timeout > 0) {
                setTimeout(function() {
                    $messageDiv.fadeOut();
                }, timeout);
            }
        }

        function showError(message) {
            showMessage('danger', message);
        }

        function showSuccess(message) {
            showMessage('success', message);
        }

        // Export functionality
        // Set default dates for export modal
        $('#exportModal').on('show.bs.modal', function() {
            var today = new Date();
            var oneWeekAgo = new Date();
            oneWeekAgo.setDate(today.getDate() - 7);
            
            $('#date_to').val(today.toISOString().split('T')[0]);
            $('#date_from').val(oneWeekAgo.toISOString().split('T')[0]);
        });

        // Handle export form submission
        $('#exportForm').on('submit', function(e) {
            // You can add validation here if needed
            var dateFrom = $('#date_from').val();
            var dateTo = $('#date_to').val();
            
            if (dateFrom && dateTo && new Date(dateFrom) > new Date(dateTo)) {
                e.preventDefault();
                showError('Date From cannot be greater than Date To');
                return false;
            }
            
            // Show loading state
            var submitBtn = $(this).find('button[type="submit"]');
            var originalText = submitBtn.html();
            submitBtn.html('<i class="bi bi-hourglass-split"></i> Exporting...').prop('disabled', true);
            
            // Re-enable button after 3 seconds in case of error
            setTimeout(function() {
                submitBtn.html(originalText).prop('disabled', false);
            }, 3000);
        });

        // Initialize DataTable with proper server-side processing
        var table = $('#customerTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: window.location.href,
                type: 'POST',
                data: function(d) {
                    d.action = 'get_customers';
                    // Add any additional data you need to send to the server
                },
                error: function(xhr, error, thrown) {
                    var errorMsg = 'Error loading data. ';
                    if (xhr.responseText) {
                        try {
                            var res = JSON.parse(xhr.responseText);
                            errorMsg += res.error || 'Server error occurred';
                        } catch(e) {
                            errorMsg += xhr.responseText;
                        }
                    } else {
                        errorMsg += 'No response from server';
                    }
                    showError(errorMsg);
                    console.error('DataTables error:', error, thrown);
                }
            },
            columns: [
                { 
                    data: null, 
                    render: function(data, type, row, meta) {
                        return meta.settings._iDisplayStart + meta.row + 1;
                    },
                    orderable: false,
                    searchable: false
                },
                { data: 'date', name: 'customer.created_at' },
                { data: 'customer_id', name: 'customer.id' },
                { data: 'staff_name', name: 's.staff_name', defaultContent: '<i>N/A</i>' },
                { data: 'name', name: 'customer.name' },
                { 
                    data: 'mobile_no',
                    render: function(data) {
                        return '<span class="mobile-unique">' + data + '</span>';
                    }
                },
                { 
                    data: 'status',
                    render: function(data) {
                        return data == 1 
                            ? '<span class="status-active"><i class="bi bi-check-circle"></i> Active</span>' 
                            : '<span class="status-inactive"><i class="bi bi-x-circle"></i> Inactive</span>';
                    }
                },
                {
                    data: 'customer_id',
                    className: 'action-btns',
                    render: function(data) {
                        return `
                            <button class="btn btn-sm btn-info view-btn" data-id="${data}" title="View">
                                <i class="bi bi-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-warning edit-btn" data-id="${data}" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="btn btn-sm btn-danger delete-btn" data-id="${data}" title="Delete">
                                <i class="bi bi-trash"></i>
                            </button>
                        `;
                    },
                    orderable: false,
                    searchable: false
                }
            ],
            responsive: true,
            ordering: true,
            paging: true,
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            language: {
                emptyTable: "No customers found",
                info: "Showing _START_ to _END_ of _TOTAL_ unique customers",
                infoEmpty: "Showing 0 to 0 of 0 customers",
                infoFiltered: "(filtered from _MAX_ total unique customers)",
                lengthMenu: "Show _MENU_ customers",
                loadingRecords: "Loading...",
                processing: "Processing...",
                search: "_INPUT_",
                searchPlaceholder: "Search customers...",
                zeroRecords: "No matching customers found",
                paginate: {
                    first: "First",
                    last: "Last",
                    next: "Next",
                    previous: "Previous"
                }
            },
            initComplete: function() {
                // Add any initialization complete logic if needed
                console.log('DataTable initialized successfully');
            }
        });

        // Delete confirmation modal
        var deleteId = null;
        $(document).on('click', '.delete-btn', function() {
            deleteId = $(this).data('id');
            $('#deleteModal').modal('show');
        });

        $('#confirmDelete').click(function() {
            if (!deleteId) return;
            
            $.ajax({
                url: window.location.href,
                type: 'POST',
                data: { 
                    action: 'delete_customer', 
                    id: deleteId 
                },
                success: function(response) {
                    if (response.success) {
                        showSuccess('Customer deleted successfully');
                        table.ajax.reload(null, false);
                    } else {
                        showError(response.error || 'Failed to delete customer');
                    }
                },
                error: function(xhr) {
                    var errorMsg = 'Error deleting customer. ';
                    if (xhr.responseText) {
                        try {
                            var res = JSON.parse(xhr.responseText);
                            errorMsg += res.error || 'Server error occurred';
                        } catch(e) {
                            errorMsg += xhr.responseText;
                        }
                    } else {
                        errorMsg += 'No response from server';
                    }
                    showError(errorMsg);
                },
                complete: function() {
                    $('#deleteModal').modal('hide');
                    deleteId = null;
                }
            });
        });

        // View button handler
        $(document).on('click', '.view-btn', function() {
            var id = $(this).data('id');
            window.location.href = 'viewCustomer.htm?id=' + id;
        });

        // Edit button handler
        $(document).on('click', '.edit-btn', function() {
            var id = $(this).data('id');
            window.location.href = 'editCustomer.htm?id=' + id;
        });
        
        // Refresh table button (if you want to add one)
        $('#refreshTable').click(function() {
            table.ajax.reload();
        });
    });
    </script>
</body>
</html>