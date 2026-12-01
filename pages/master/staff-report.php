<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Initialize session and include configuration
session_start();
$menu = "2";
include('../../config/config.inc.php');
$dynamic = '1';
$datatable = '1';
include('../../require/header.php');

// Function to get staff name
if (!function_exists('getStaffName')) {
    function getStaffName($id) {
        global $db;
        $stmt = $db->prepare("SELECT staff_name FROM staffs WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetchColumn();
    }
}

// Handle attendance approval/rejection
if (isset($_POST['process_attendance']) && $_SESSION['usertype'] == 'hr') {
    $attendance_id = (int)$_POST['attendance_id'];
    $status = in_array($_POST['status'], ['approved', 'rejected']) ? $_POST['status'] : 'pending';
    $comments = $_POST['comments'] ?? '';
    
    try {
        // First check if the columns exist
        $columns_exist = false;
        try {
            $check = $db->query("SELECT approved_by FROM attendence LIMIT 1");
            $columns_exist = true;
        } catch (PDOException $e) {
            // Columns don't exist, we'll need to add them
        }
        
        if (!$columns_exist) {
            // Add the missing columns
            $db->exec("ALTER TABLE attendence 
                      ADD COLUMN approved_by INT NULL AFTER approved,
                      ADD COLUMN approval_date DATETIME NULL AFTER approved_by,
                      ADD COLUMN approval_comments TEXT NULL AFTER approval_date");
        }
        
        // Now perform the update
        $update = $db->prepare("UPDATE attendence SET 
                              approved = ?, 
                              approved_by = ?, 
                              approval_date = NOW(),
                              approval_comments = ?
                              WHERE id = ?");
        $update->execute([$status, $_SESSION['usertypeid'], $comments, $attendance_id]);
        
        $_SESSION['msg'] = '<div class="alert alert-success">Attendance status updated successfully!</div>';
    } catch (PDOException $e) {
        $_SESSION['msg'] = '<div class="alert alert-danger">Error: '.$e->getMessage().'</div>';
    }
    header("Location: staff_report.php");
    exit;
}

// Handle export request
if (isset($_REQUEST['export'])) {
    $sname = isset($_REQUEST['sname']) ? $_REQUEST['sname'] : '';
    $mobileno = isset($_REQUEST['mobileno']) ? $_REQUEST['mobileno'] : '';
    $status = isset($_REQUEST['status_filter']) ? $_REQUEST['status_filter'] : '';
    
    $url = $sitename.'pages/master/export.php?type=staff_report&sname='.urlencode($sname).'&mobileno='.urlencode($mobileno).'&status='.urlencode($status);
    echo "<script>window.open('".htmlspecialchars($url)."', '_blank');</script>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Report</title>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/rowreorder/1.2.8/css/rowReorder.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.2.9/css/responsive.dataTables.min.css">
    <style>
        .card { margin-bottom: 20px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        .badge-pending { background-color: #ffc107; color: #212529; }
        .badge-approved { background-color: #28a745; }
        .badge-rejected { background-color: #dc3545; }
        .approval-form { display: inline-flex; gap: 5px; }
        .approval-form select, .approval-form input { height: 30px; font-size: 14px; }
        .approval-form button { padding: 0 10px; }
        .attendance-details { font-size: 12px; line-height: 1.4; }
        .table th { background-color: #f8f9fa; }
        .approve-btn { margin-right: 5px; }
        .action-buttons { white-space: nowrap; }
    </style>
</head>
<body>
<div class="content-page">
    <div class="content">
        <div class="container-fluid">
            <!-- Page Header -->
            <div class="row">
                <div class="col-sm-12">
                    <h4 class="page-title">Staff Report</h4>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="<?php echo $sitename; ?>">Dashboard</a></li>
                        <li class="breadcrumb-item active">Staff Report</li>
                    </ol>
                </div>
            </div>

            <!-- Messages -->
            <?php if (!empty($_SESSION['msg'])): ?>
                <div class="row">
                    <div class="col-12">
                        <?php echo $_SESSION['msg']; unset($_SESSION['msg']); ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Search Panel -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <form method="get" class="form-inline">
                                <div class="form-group mr-2">
                                    <label for="sname" class="mr-2">Staff Name:</label>
                                    <input type="text" id="sname" name="sname" class="form-control" 
                                           value="<?php echo htmlspecialchars($_GET['sname'] ?? ''); ?>">
                                </div>
                                <div class="form-group mr-2">
                                    <label for="mobileno" class="mr-2">Mobile No:</label>
                                    <input type="text" id="mobileno" name="mobileno" class="form-control" 
                                           value="<?php echo htmlspecialchars($_GET['mobileno'] ?? ''); ?>">
                                </div>
                                <div class="form-group mr-2">
                                    <label for="status_filter" class="mr-2">Status:</label>
                                    <select id="status_filter" name="status_filter" class="form-control">
                                        <option value="">All</option>
                                        <option value="pending" <?php echo ($_GET['status_filter'] ?? '') == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="approved" <?php echo ($_GET['status_filter'] ?? '') == 'approved' ? 'selected' : ''; ?>>Approved</option>
                                        <option value="rejected" <?php echo ($_GET['status_filter'] ?? '') == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-primary mr-2">Search</button>
                                <button type="submit" name="export" value="1" class="btn btn-success">Export</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Staff Report Table -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="staffReportTable" class="table table-bordered table-hover" style="width:100%">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Staff Name</th>
                                            <th>Mobile No</th>
                                            <th>Date</th>
                                            <th>Attendance Details</th>
                                            <th>Status</th>
                                            <?php if ($_SESSION['usertype'] == 'hr'): ?>
                                                <th>Action</th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        try {
                                            // First check if the approval columns exist
                                            $columns_exist = false;
                                            try {
                                                $check = $db->query("SELECT approved_by FROM attendence LIMIT 1");
                                                $columns_exist = true;
                                            } catch (PDOException $e) {
                                                // Columns don't exist yet
                                            }
                                            
                                            // Build query based on whether columns exist
                                            if ($columns_exist) {
                                                $query = "SELECT s.id as staff_id, s.staff_name, s.mobileno, 
                                                         a.id as attendance_id, a.login, a.logout, a.approved, 
                                                         a.date, a.break_duration, a.approval_comments,
                                                         u.name as approved_by
                                                         FROM staffs s
                                                         LEFT JOIN attendence a ON s.id = a.staffid
                                                         LEFT JOIN users u ON a.approved_by = u.id
                                                         WHERE 1=1";
                                            } else {
                                                $query = "SELECT s.id as staff_id, s.staff_name, s.mobileno, 
                                                         a.id as attendance_id, a.login, a.logout, a.approved, 
                                                         a.date, a.break_duration,
                                                         NULL as approved_by,
                                                         NULL as approval_comments
                                                         FROM staffs s
                                                         LEFT JOIN attendence a ON s.id = a.staffid
                                                         WHERE 1=1";
                                            }
                                            
                                            $params = [];
                                            
                                            // Apply filters
                                            if (!empty($_GET['sname'])) {
                                                $query .= " AND s.staff_name LIKE ?";
                                                $params[] = '%'.$_GET['sname'].'%';
                                            }
                                            
                                            if (!empty($_GET['mobileno'])) {
                                                $query .= " AND s.mobileno LIKE ?";
                                                $params[] = '%'.$_GET['mobileno'].'%';
                                            }
                                            
                                            if (!empty($_GET['status_filter'])) {
                                                if ($_GET['status_filter'] == 'pending') {
                                                    $query .= " AND (a.approved IS NULL OR a.approved = 'no')";
                                                } else {
                                                    $query .= " AND a.approved = ?";
                                                    $params[] = $_GET['status_filter'];
                                                }
                                            }
                                            
                                            // User type restrictions
                                            if ($_SESSION['usertype'] == 'admin') {
                                                $query .= " AND s.masterid = ?";
                                                $params[] = $_SESSION['usertypeid'];
                                            } elseif ($_SESSION['usertype'] == 'subadmin') {
                                                $query .= " AND s.subadmin = ?";
                                                $params[] = $_SESSION['usertypeid'];
                                            } elseif ($_SESSION['usertype'] == 'subuser') {
                                                $master_id = getstaff('masterid', $_SESSION['usertypeid']);
                                                $query .= " AND s.masterid = ?";
                                                $params[] = $master_id;
                                            }
                                            
                                            $query .= " ORDER BY a.date DESC, s.staff_name ASC";
                                            
                                            $stmt = $db->prepare($query);
                                            $stmt->execute($params);
                                            $count = 1;
                                            
                                            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                                $attendance_details = '';
                                                $status_badge = '';
                                                $action_buttons = '';
                                                
                                                // Build attendance details
                                                if (!empty($row['login'])) {
                                                    $attendance_details .= "<strong>Login:</strong> ".date('h:i A', strtotime($row['login']))."<br>";
                                                }
                                                if (!empty($row['logout'])) {
                                                    $attendance_details .= "<strong>Logout:</strong> ".date('h:i A', strtotime($row['logout']))."<br>";
                                                }
                                                if (!empty($row['break_duration'])) {
                                                    $attendance_details .= "<strong>Break:</strong> ".$row['break_duration']."<br>";
                                                }
                                                if (empty($attendance_details)) {
                                                    $attendance_details = 'No attendance record';
                                                }
                                                
                                                // Build status badge
                                                if (empty($row['approved']) || $row['approved'] == 'no') {
                                                    $status_badge = '<span class="badge badge-pending">Pending Approval</span>';
                                                } elseif ($row['approved'] == 'approved') {
                                                    $approved_by = !empty($row['approved_by']) ? " by ".$row['approved_by'] : '';
                                                    $status_badge = '<span class="badge badge-approved">Approved'.$approved_by.'</span>';
                                                } elseif ($row['approved'] == 'rejected') {
                                                    $approved_by = !empty($row['approved_by']) ? " by ".$row['approved_by'] : '';
                                                    $status_badge = '<span class="badge badge-rejected">Rejected'.$approved_by.'</span>';
                                                }
                                                
                                                // Build action buttons for HR
                                                if ($_SESSION['usertype'] == 'hr') {
                                                    if (empty($row['approved']) || $row['approved'] == 'no') {
                                                        $action_buttons = '
                                                        <div class="action-buttons">
                                                            <form method="post" style="display:inline;">
                                                                <input type="hidden" name="attendance_id" value="'.$row['attendance_id'].'">
                                                                <input type="hidden" name="status" value="approved">
                                                                <button type="submit" name="process_attendance" class="btn btn-sm btn-success approve-btn">Approve</button>
                                                            </form>
                                                            <form method="post" style="display:inline;">
                                                                <input type="hidden" name="attendance_id" value="'.$row['attendance_id'].'">
                                                                <input type="hidden" name="status" value="rejected">
                                                                <button type="submit" name="process_attendance" class="btn btn-sm btn-danger">Reject</button>
                                                            </form>
                                                        </div>';
                                                    } else {
                                                        $action_buttons = '<span class="text-muted">Processed</span>';
                                                    }
                                                }
                                                
                                                echo '<tr>';
                                                echo '<td>'.$count++.'</td>';
                                                echo '<td>'.htmlspecialchars($row['staff_name']).'</td>';
                                                echo '<td>'.htmlspecialchars($row['mobileno']).'</td>';
                                                echo '<td>'.(!empty($row['date']) ? date('d-M-Y', strtotime($row['date'])) : 'N/A').'</td>';
                                                echo '<td class="attendance-details">'.$attendance_details.'</td>';
                                                echo '<td>'.$status_badge.'</td>';
                                                if ($_SESSION['usertype'] == 'hr') {
                                                    echo '<td>'.$action_buttons.'</td>';
                                                }
                                                echo '</tr>';
                                            }
                                        } catch (PDOException $e) {
                                            echo '<tr><td colspan="'.($_SESSION['usertype'] == 'hr' ? 7 : 6).'" class="text-danger">Error loading data: '.htmlspecialchars($e->getMessage()).'</td></tr>';
                                        }
                                        ?>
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

<?php include('../../require/footer.php'); ?>

<!-- JavaScript Libraries -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/rowreorder/1.2.8/js/dataTables.rowReorder.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.2.9/js/dataTables.responsive.min.js"></script>

<script>
$(document).ready(function() {
    $('#staffReportTable').DataTable({
        dom: 'Bfrtip',
        buttons: [
            'copy', 'csv', 'excel', 'pdf', 'print'
        ],
        rowReorder: {
            selector: 'td:nth-child(2)'
        },
        responsive: true,
        pageLength: 25,
        order: [[3, 'desc']] // Sort by date descending by default
    });
});
</script>
</body>
</html>