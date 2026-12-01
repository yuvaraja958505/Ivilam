<?php
$menu = "2";
include('../../config/config.inc.php');
$dynamic = '1';
$datatable = '1';

include('../../require/header.php');

// Function to calculate work duration
function calculateWorkDuration($login, $logout, $breakDuration) {
    if (empty($login) || empty($logout)) {
        return '-';
    }

    // Convert login and logout times to 24-hour format
    $loginTime = DateTime::createFromFormat('h:i a', $login);
    $logoutTime = DateTime::createFromFormat('h:i a', $logout);

    if (!$loginTime || !$logoutTime) {
        return '-';
    }

    // Calculate total work duration in seconds
    $totalDuration = $logoutTime->getTimestamp() - $loginTime->getTimestamp();

    // Subtract break duration if available
    if (!empty($breakDuration)) {
        list($hours, $minutes, $seconds) = explode(':', $breakDuration);
        $breakDurationSeconds = ($hours * 3600) + ($minutes * 60) + $seconds;
        $totalDuration -= $breakDurationSeconds;
    }

    // Handle negative durations
    if ($totalDuration < 0) {
        return '-';
    }

    // Convert total duration back to H:i:s format
    return gmdate('H:i:s', $totalDuration);
}

// Function to get approver name based on user type
function getApproverName($db, $approvedBy) {
    if (empty($approvedBy)) {
        return '--';
    }
    
    try {
        // Fetch from users table using the approved_by ID
        $query = "SELECT name FROM `users` WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$approvedBy]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result ? $result['name'] : '--';
    } catch (PDOException $e) {
        error_log("Error fetching approver name: " . $e->getMessage());
        return '--';
    }
}

// Handle bulk approval
if (isset($_POST['bulk_approve'])) {
    if (!empty($_POST['attendance_ids'])) {
        $ids = implode(',', array_map('intval', $_POST['attendance_ids']));
        $approverId = $_SESSION['GRUID'];
        $currentDateTime = date('Y-m-d H:i:s'); // Current date and time
        
        try {
            $db->beginTransaction();
            
            // Update attendance records with current date and time
            $update = $db->prepare("UPDATE `attendence` 
                                  SET approved = 'yes', 
                                      approved_by = ?, 
                                      approved_date = ? 
                                  WHERE id IN ($ids) AND approved = 'no'");
            $update->execute([$approverId, $currentDateTime]);
            
            // Log the bulk approval
            $log = $db->prepare("INSERT INTO `activity_logs` 
                                (`user_id`, `activity_type`, `description`, `ip_address`, `created_at`) 
                                VALUES (?, ?, ?, ?, NOW())");
            $log->execute([
                $approverId,
                'bulk_attendance_approval',
                'Bulk approved attendance records: ' . $ids,
                $_SERVER['REMOTE_ADDR']
            ]);
            
            $db->commit();
            $_SESSION['msg'] = '<div class="alert alert-success">Successfully approved selected attendance records!</div>';
        } catch (PDOException $e) {
            $db->rollBack();
            $_SESSION['msg'] = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
        }
    } else {
        $_SESSION['msg'] = '<div class="alert alert-warning">No attendance records selected for approval!</div>';
    }
    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}

// Handle single approval (if separate endpoint needed)
if (isset($_POST['approve_single'])) {
    $attendanceId = (int)$_POST['attendance_id'];
    $approverId = $_SESSION['GRUID'];
    $currentDateTime = date('Y-m-d H:i:s');
    
    try {
        $db->beginTransaction();
        
        $update = $db->prepare("UPDATE `attendence` 
                              SET approved = 'yes', 
                                  approved_by = ?, 
                                  approved_date = ? 
                              WHERE id = ? AND approved = 'no'");
        $update->execute([$approverId, $currentDateTime, $attendanceId]);
        
        // Log the approval
        $log = $db->prepare("INSERT INTO `activity_logs` 
                            (`user_id`, `activity_type`, `description`, `ip_address`, `created_at`) 
                            VALUES (?, ?, ?, ?, NOW())");
        $log->execute([
            $approverId,
            'attendance_approval',
            'Approved attendance record: ' . $attendanceId,
            $_SERVER['REMOTE_ADDR']
        ]);
        
        $db->commit();
        $_SESSION['msg'] = '<div class="alert alert-success">Attendance record approved successfully!</div>';
    } catch (PDOException $e) {
        $db->rollBack();
        $_SESSION['msg'] = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
    }
    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}

// Pagination variables
$recordsPerPage = 10;
$pendingCurrentPage = isset($_GET['pending_page']) ? (int)$_GET['pending_page'] : 1;
$approvedCurrentPage = isset($_GET['approved_page']) ? (int)$_GET['approved_page'] : 1;

// Build base query with filters
$where = [];
$params = [];

// Apply user-type restrictions to the query
if ($_SESSION['usertype'] == 'admin') {
    // Get subadmins under this admin
    $subadminQuery = "SELECT id FROM subadmin WHERE masterid = ?";
    $stmt = $db->prepare($subadminQuery);
    $stmt->execute([$_SESSION['usertypeid']]);
    $subadmins = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!empty($subadmins)) {
        // Prepare placeholders and add to WHERE clause
        $placeholders = implode(',', array_fill(0, count($subadmins), '?'));
        $where[] = "s.subadmin IN ($placeholders)";
        foreach ($subadmins as $id) {
            $params[] = $id;
        }
    } else {
        // No subadmins found, make sure no result is returned
        $where[] = "1 = 0";
    }

} elseif($_SESSION['usertype'] == 'subadmin') {
    $where[] = "s.`subadmin` = ?";
    $params[] = $_SESSION['usertypeid'];
} elseif($_SESSION['usertype'] == 'subuser') {
    $where[] = "a.`staffid` = ?";
    $params[] = $_SESSION['usertypeid'];
}

// Add date filters if they exist
if(!empty($_REQUEST['fromdate'])) {
    $where[] = "date(a.`date`) >= ?";
    $params[] = date('Y-m-d', strtotime($_REQUEST['fromdate']));
}

if(!empty($_REQUEST['todate'])) {
    $where[] = "date(a.`date`) <= ?";
    $params[] = date('Y-m-d', strtotime($_REQUEST['todate']));
}

// Add staff filter if selected
if(!empty($_REQUEST['staff'])) {
    $where[] = "a.`staffid` = ?";
    $params[] = $_REQUEST['staff'];
}

$baseQuery = "FROM `attendence` a
             JOIN `staffs` s ON a.staffid = s.id";

if(!empty($where)) {
    $baseQuery .= " WHERE " . implode(" AND ", $where);
}

// Store original params for pending and approved queries
$pendingParams = $params;
$approvedParams = $params;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_attendance'])) {
    $deleteId = (int) $_POST['delete_attendance'];
    $userId = $_SESSION['GRUID'];

    try {
        $stmt = $db->prepare("DELETE FROM attendence WHERE id = ?");
        $stmt->execute([$deleteId]);

        // Optional logging
        $log = $db->prepare("INSERT INTO `activity_logs` 
            (`user_id`, `activity_type`, `description`, `ip_address`, `created_at`) 
            VALUES (?, 'attendance_delete', ?, ?, NOW())");
        $log->execute([
            $userId,
            "Deleted attendance record ID: $deleteId",
            $_SERVER['REMOTE_ADDR']
        ]);

        $_SESSION['msg'] = '<div class="alert alert-success">Attendance record deleted successfully!</div>';
    } catch (PDOException $e) {
        $_SESSION['msg'] = '<div class="alert alert-danger">Error deleting attendance: ' . $e->getMessage() . '</div>';
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Get pending records count
$pendingCountQuery = "SELECT COUNT(*) as total $baseQuery AND a.approved = 'no'";
$pendingCountStmt = $db->prepare($pendingCountQuery);
$pendingCountStmt->execute($pendingParams);
$pendingTotalRecords = $pendingCountStmt->fetch(PDO::FETCH_ASSOC)['total'];
$pendingTotalPages = ceil($pendingTotalRecords / $recordsPerPage);

// Get pending records for current page
$pendingQuery = "SELECT a.*, s.staff_name $baseQuery AND a.approved = 'no' ORDER BY a.date DESC LIMIT " . 
                (($pendingCurrentPage - 1) * $recordsPerPage) . ", $recordsPerPage";
$pendingStmt = $db->prepare($pendingQuery);
$pendingStmt->execute($pendingParams);
$pendingRecords = $pendingStmt->fetchAll(PDO::FETCH_ASSOC);

// Get approved records count
$approvedCountQuery = "SELECT COUNT(*) as total $baseQuery AND a.approved = 'yes'";
$approvedCountStmt = $db->prepare($approvedCountQuery);
$approvedCountStmt->execute($approvedParams);
$approvedTotalRecords = $approvedCountStmt->fetch(PDO::FETCH_ASSOC)['total'];
$approvedTotalPages = ceil($approvedTotalRecords / $recordsPerPage);

// Get approved records for current page
$approvedQuery = "SELECT a.*, s.staff_name, u.name as approver_name
                  FROM `attendence` a
                  JOIN `staffs` s ON a.staffid = s.id
                  LEFT JOIN `users` u ON a.approved_by = u.id
                  WHERE " . (!empty($where) ? implode(" AND ", $where) . " AND " : "") . "a.approved = 'yes' 
                  ORDER BY a.date DESC, a.approved_date DESC LIMIT " . 
                  (($approvedCurrentPage - 1) * $recordsPerPage) . ", $recordsPerPage";

$approvedStmt = $db->prepare($approvedQuery);
$approvedStmt->execute($approvedParams);
$approvedRecords = $approvedStmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Report</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.3/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/rowreorder/1.2.7/css/rowReorder.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.2.4/css/responsive.dataTables.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">

    <style>
        .status-badge {
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 12px;
        }
        .approved { background-color: #d4edda; color: #155724; }
        .pending { background-color: #fff3cd; color: #856404; }
        .checkbox-column { width: 30px; }
        .action-column { width: 100px; }
        .dataTables_wrapper .dataTables_info {
            clear: none;
            float: left;
            padding-top: 0.755em;
        }
        .dataTables_wrapper .dataTables_paginate {
            float: right;
            padding-top: 0.25em;
        }
        .img-thumbnail {
            max-width: 50px;
            max-height: 50px;
            width: auto;
            height: auto;
            object-fit: contain;
            cursor: pointer;
            transition: transform 0.2s;
        }
        .img-thumbnail:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .time-column {
            min-width: 80px;
        }
        .photo-column {
            min-width: 70px;
        }
        .duration-column {
            min-width: 90px;
        }
        .table-responsive {
            overflow-x: auto;
        }
        .alert-dismissible .close {
            position: absolute;
            top: 0;
            right: 0;
            padding: 0.75rem 1.25rem;
            color: inherit;
        }
        .section-title {
            border-bottom: 2px solid #dee2e6;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .approved-section {
            margin-top: 40px;
        }
        .pagination .page-item.active .page-link {
            background-color: #007bff;
            border-color: #007bff;
        }
        .pagination .page-link {
            color: #007bff;
        }
        .missing-image {
            width: 50px;
            height: 50px;
            background-color: #f8f9fa;
            display: inline-block;
            text-align: center;
            line-height: 50px;
            color: #6c757d;
        }
        /* Ensure consistent row height */
        #pendingTable tbody tr, #approvedTable tbody tr {
            height: 70px; /* Fixed row height */
        }
        #pendingTable td, #approvedTable td {
            vertical-align: middle !important; /* Center content vertically */
        }
        /* Image container to ensure consistent sizing */
        .image-container {
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            cursor: pointer;
        }
        .image-container img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        .approve-btn {
            margin-bottom: 2px;
        }
        .delete-btn {
            margin-top: 2px;
        }
        /* Modal Image Styling */
        .modal-image {
            max-width: 100%;
            max-height: 80vh;
            object-fit: contain;
        }
        .modal-header .btn-close {
            padding: 0.5rem;
            margin: -0.5rem -0.5rem -0.5rem auto;
        }
        .modal-title {
            font-size: 1.1rem;
            font-weight: 500;
        }
        .image-info {
            background-color: #f8f9fa;
            padding: 10px;
            border-radius: 4px;
            margin-top: 10px;
            font-size: 0.9rem;
        }
        .image-info-item {
            margin-bottom: 5px;
        }
        .image-info-label {
            font-weight: 600;
            color: #495057;
        }
        .image-info-value {
            color: #212529;
        }
        /* Close button styling */
        .close-modal-btn {
            position: absolute;
            top: 15px;
            right: 15px;
            z-index: 1060;
            background: rgba(0, 0, 0, 0.7);
            color: white;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .close-modal-btn:hover {
            background: rgba(0, 0, 0, 0.9);
            transform: scale(1.1);
        }
        /* Modal backdrop styling */
        .modal-backdrop {
            background-color: rgba(0, 0, 0, 0.8);
        }
        /* ESC key hint */
        .esc-hint {
            position: absolute;
            bottom: 20px;
            left: 0;
            right: 0;
            text-align: center;
            color: rgba(255, 255, 255, 0.7);
            font-size: 12px;
            z-index: 1050;
        }
    </style>
</head>
<body>
<div class="content-page">
    <div class="content">
        <div class="container-fluid">
            <!-- Image Preview Modal -->
            <div class="modal fade" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-xl modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="imageModalLabel">Attendance Photo</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" onclick="closeImageModal()"></button>
                        </div>
                        <div class="modal-body text-center position-relative">
                            <!-- Close button inside modal -->
                            <!--<button type="button" class="close-modal-btn" onclick="closeImageModal()" title="Close (ESC)">-->
                            <!--    <i class="fas fa-times"></i>-->
                            <!--</button>-->
                            
                            <img id="modalImage" src="" alt="Attendance Photo" class="modal-image">
                            <div id="imageInfo" class="image-info">
                                <div class="image-info-item">
                                    <span class="image-info-label">Staff:</span>
                                    <span id="infoStaff" class="image-info-value"></span>
                                </div>
                                <div class="image-info-item">
                                    <span class="image-info-label">Date:</span>
                                    <span id="infoDate" class="image-info-value"></span>
                                </div>
                                <div class="image-info-item">
                                    <span class="image-info-label">Time:</span>
                                    <span id="infoTime" class="image-info-value"></span>
                                </div>
                                <div class="image-info-item">
                                    <span class="image-info-label">Type:</span>
                                    <span id="infoType" class="image-info-value"></span>
                                </div>
                            </div>
                            <!-- ESC key hint -->
                            <div class="esc-hint">Press ESC to close</div>
                        </div>
                        <div class="modal-footer">
                            <a id="downloadLink" href="#" class="btn btn-primary" download>
                                <i class="fas fa-download"></i> Download
                            </a>
                            <button type="button" class="btn btn-secondary" onclick="closeImageModal()">
                                <i class="fas fa-times"></i> Close
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Display messages -->
            <?php if(isset($_SESSION['msg'])): ?>
                <div class="alert alert-dismissible fade show alert-<?= strpos($_SESSION['msg'], 'alert-success') ? 'success' : 'danger' ?>">
                    <?= $_SESSION['msg'] ?>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close" onclick="closeAlert(this)">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <?php unset($_SESSION['msg']); ?>
            <?php endif; ?>

            <div class="row">
                <div class="col-12">
                    <div class="card-box">
                        <h4 class="header-title">Attendance Report</h4>
                        
                        <!-- Search Form -->
                        <form method="get" class="mb-3">
                            <input type="hidden" name="menu" value="2">
                            <div class="form-row">
                                <div class="form-group col-md-3">
                                    <label>From Date</label>
                                    <input type="date" name="fromdate" value="<?= $_REQUEST['fromdate'] ?? '' ?>" class="form-control">
                                </div>
                                <div class="form-group col-md-3">
                                    <label>To Date</label>
                                    <input type="date" name="todate" value="<?= $_REQUEST['todate'] ?? '' ?>" class="form-control">
                                </div>
                                <div class="form-group col-md-3">
                                    <label>Staff</label>
                                    <select name="staff" class="form-control">
                                        <option value="">All Staff</option>
                                        <?php
                                        $staffQuery = "SELECT * FROM `staffs` WHERE `status`=1";
                                        if($_SESSION['usertype'] == 'admin') {
                                            $staffQuery .= " AND `masterid`=".$_SESSION['usertypeid'];
                                        } elseif($_SESSION['usertype'] == 'subadmin') {
                                            $staffQuery .= " AND `subadmin`=".$_SESSION['usertypeid'];
                                        } elseif($_SESSION['usertype'] == 'subuser') {
                                            $staffQuery .= " AND `id`=".$_SESSION['usertypeid'];
                                        }
                                        
                                        $staffs = $db->query($staffQuery);
                                        while ($staff = $staffs->fetch(PDO::FETCH_ASSOC)) {
                                            echo '<option value="'.$staff['id'].'" '.($_REQUEST['staff'] == $staff['id'] ? 'selected' : '').'>'.$staff['staff_name'].'</option>';
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="form-group col-md-3" style="padding-top: 29px;">
                                    <button type="submit" name="search" class="btn btn-primary">
                                        <i class="fas fa-search"></i> Search
                                    </button>
                                    <a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn btn-secondary">
                                        <i class="fas fa-sync-alt"></i> Reset
                                    </a>
                                </div>
                            </div>
                        </form>
                        
                        <!-- Pending Approval Section -->
                        <div class="mb-4">
                            <h5 class="section-title text-warning"><i class="fas fa-clock"></i> Pending Approval</h5>
                            
                            <!-- Bulk Actions for Pending Records -->
                            <form method="post" id="bulkForm" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                                <div class="mb-3">
                                    <button type="submit" name="bulk_approve" class="btn btn-success btn-sm" id="bulkApproveBtn">
                                        <i class="fas fa-check-circle"></i> Approve Selected
                                    </button>
                                    <div class="custom-control custom-checkbox d-inline-block ml-2">
                                        <input type="checkbox" class="custom-control-input" id="selectAllPending">
                                        <label class="custom-control-label" for="selectAllPending">Select All (Current Page)</label>
                                    </div>
                                </div>
                                
                                <!-- Pending Attendance Table -->
                                <div class="table-responsive">
                                    <table id="pendingTable" class="table table-bordered table-hover">
                                        <thead class="thead-light">
                                            <tr>
                                                <th class="checkbox-column"><input type="checkbox" id="selectAllPendingCheckbox"></th>
                                                <th>Date</th>
                                                <th>Staff Name</th>
                                                <th>Login Time</th>
                                                <th>Login Location</th>
                                                <th class="photo-column">Login Photo</th>
                                                <th class="time-column">Break Start</th>
                                                <th class="time-column">Break End</th>
                                                <th class="duration-column">Break Duration</th>
                                                <th class="time-column">Logout Time</th>
                                                <th>Logout Location</th>
                                                <th class="photo-column">Logout Photo</th>
                                                <th class="duration-column">Work Duration</th>
                                                <th>Status</th>
                                                <th class="action-column">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            foreach ($pendingRecords as $row) {
                                                $workDuration = calculateWorkDuration($row['login'], $row['logout'], $row['break_duration']);
                                                
                                                $loginTimeDisplay = $row['login'] ? date('h:i A', strtotime($row['login'])) : '--';
                                                $logoutTimeDisplay = $row['logout'] ? date('h:i A', strtotime($row['logout'])) : '--';
                                                $breakStartDisplay = !empty($row['break_start']) ? date('h:i A', strtotime($row['break_start'])) : '--';
                                                $breakEndDisplay = !empty($row['break_end']) ? date('h:i A', strtotime($row['break_end'])) : '--';
                                                $dateDisplay = date('d-M-Y', strtotime($row['date']));
                                                
                                                echo '<tr data-id="'.$row['id'].'">';
                                                echo '<td><input type="checkbox" name="attendance_ids[]" value="'.$row['id'].'" class="attendance-checkbox"></td>';
                                                echo '<td>'.$dateDisplay.'</td>';
                                                echo '<td>'.$row['staff_name'].'</td>';
                                                echo '<td>'.$loginTimeDisplay.'</td>';

                                                // Login Location
                                                if (!empty($row['login_latitude']) && !empty($row['login_longitude'])) {
                                                    $mapLink = 'https://www.google.com/maps?q=' . $row['login_latitude'] . ',' . $row['login_longitude'];
                                                    echo '<td><a href="' . $mapLink . '" target="_blank">View Location</a></td>';
                                                } else {
                                                    echo '<td>-</td>';
                                                }

                                                // Login Photo
                                                echo '<td>';
                                                if (!empty($row['login_photo'])) {
                                                    $imagePath = '../../images/attendence/'.$row['login_photo'];
                                                    $fullImageUrl = $sitename.'images/attendence/'.$row['login_photo'];
                                                    
                                                    if (file_exists($imagePath)) {
                                                        echo '<div class="image-container" onclick="showImageModal(\''.$fullImageUrl.'\', \''.$row['staff_name'].'\', \''.$dateDisplay.'\', \''.$loginTimeDisplay.'\', \'Login\')">';
                                                        echo '<img src="'.$fullImageUrl.'" class="img-thumbnail" alt="Login Photo">';
                                                        echo '</div>';
                                                    } else {
                                                        echo '<div class="missing-image" title="Image not found"><i class="fas fa-image"></i></div>';
                                                    }
                                                } else {
                                                    echo '--';
                                                }
                                                echo '</td>';

                                                // Break Start
                                                echo '<td>'.$breakStartDisplay.'</td>';

                                                // Break End
                                                echo '<td>'.$breakEndDisplay.'</td>';

                                                // Break Duration
                                                echo '<td>'.(!empty($row['break_duration']) ? $row['break_duration'] : '--').'</td>';

                                                // Logout Time
                                                echo '<td>'.$logoutTimeDisplay.'</td>';

                                                // Logout Location
                                                if (!empty($row['logout_latitude']) && !empty($row['logout_longitude'])) {
                                                    $logoutMapLink = 'https://www.google.com/maps?q=' . $row['logout_latitude'] . ',' . $row['logout_longitude'];
                                                    echo '<td><a href="' . $logoutMapLink . '" target="_blank">View Location</a></td>';
                                                } else {
                                                    echo '<td>-</td>';
                                                }

                                                // Logout Photo
                                                echo '<td>';
                                                if (!empty($row['logout_photo'])) {
                                                    $imagePath = '../../images/attendence/'.$row['logout_photo'];
                                                    $fullImageUrl = $sitename.'images/attendence/'.$row['logout_photo'];
                                                    
                                                    if (file_exists($imagePath)) {
                                                        echo '<div class="image-container" onclick="showImageModal(\''.$fullImageUrl.'\', \''.$row['staff_name'].'\', \''.$dateDisplay.'\', \''.$logoutTimeDisplay.'\', \'Logout\')">';
                                                        echo '<img src="'.$fullImageUrl.'" class="img-thumbnail" alt="Logout Photo">';
                                                        echo '</div>';
                                                    } else {
                                                        echo '<div class="missing-image" title="Image not found"><i class="fas fa-image"></i></div>';
                                                    }
                                                } else {
                                                    echo '--';
                                                }
                                                echo '</td>';

                                                // Work Duration
                                                echo '<td>'.$workDuration.'</td>';

                                                // Status
                                                echo '<td><span class="status-badge pending">Pending</span></td>';

                                                // Action
                                                echo '<td>';
                                                echo '<button type="button" onclick="approveSingle('.$row['id'].')" class="btn btn-primary btn-sm approve-btn">';
                                                echo '<i class="fas fa-check"></i> Approve';
                                                echo '</button><br>';
                                                echo '<button type="button" onclick="deleteSingle('.$row['id'].')" class="btn btn-sm btn-danger delete-btn">';
                                                echo '<i class="fas fa-trash-alt"></i> Delete</button>';
                                                echo '</td>';

                                                echo '</tr>';
                                            }

                                            if (empty($pendingRecords)) {
                                                echo '<tr><td colspan="15" class="text-center">No pending records found</td></tr>';
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <!-- Pagination for pending records -->
                                <?php if($pendingTotalPages > 1): ?>
                                <nav aria-label="Pending records pagination">
                                    <ul class="pagination justify-content-center">
                                        <?php if($pendingCurrentPage > 1): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?<?php 
                                                    echo http_build_query(array_merge($_GET, ['pending_page' => 1]));
                                                ?>">First</a>
                                            </li>
                                            <li class="page-item">
                                                <a class="page-link" href="?<?php 
                                                    echo http_build_query(array_merge($_GET, ['pending_page' => $pendingCurrentPage - 1]));
                                                ?>">Previous</a>
                                            </li>
                                        <?php endif; ?>
                                        
                                        <?php
                                        // Show page numbers
                                        $startPage = max(1, $pendingCurrentPage - 2);
                                        $endPage = min($pendingTotalPages, $pendingCurrentPage + 2);
                                        
                                        for($i = $startPage; $i <= $endPage; $i++): ?>
                                            <li class="page-item <?= $i == $pendingCurrentPage ? 'active' : '' ?>">
                                                <a class="page-link" href="?<?php 
                                                    echo http_build_query(array_merge($_GET, ['pending_page' => $i]));
                                                ?>"><?= $i ?></a>
                                            </li>
                                        <?php endfor; ?>
                                        
                                        <?php if($pendingCurrentPage < $pendingTotalPages): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?<?php 
                                                    echo http_build_query(array_merge($_GET, ['pending_page' => $pendingCurrentPage + 1]));
                                                ?>">Next</a>
                                            </li>
                                            <li class="page-item">
                                                <a class="page-link" href="?<?php 
                                                    echo http_build_query(array_merge($_GET, ['pending_page' => $pendingTotalPages]));
                                                ?>">Last</a>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                </nav>
                                <div class="text-center">
                                    <small>Showing <?= (($pendingCurrentPage - 1) * $recordsPerPage) + 1 ?> to <?= 
                                        min($pendingCurrentPage * $recordsPerPage, $pendingTotalRecords) ?> of <?= 
                                        $pendingTotalRecords ?> records</small>
                                </div>
                                <?php endif; ?>
                            </form>
                        </div>
                        
                        <!-- Approved Section -->
                        <div class="approved-section">
                            <h5 class="section-title text-success"><i class="fas fa-check-circle"></i> Approved Records</h5>
                            
                            <!-- Approved Attendance Table -->
                            <div class="table-responsive">
                                <table id="approvedTable" class="table table-bordered table-hover">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>Date</th>
                                            <th>Staff Name</th>
                                            <th>Login Time</th>
                                            <th class="time-column">Break Start</th>
                                            <th class="time-column">Break End</th>
                                            <th class="duration-column">Break Duration</th>
                                            <th class="time-column">Logout Time</th>
                                            <th class="duration-column">Work Duration</th>
                                            <th>Approved By</th>
                                            <th>Approved Date & Time</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        foreach($approvedRecords as $row) {
                                            $workDuration = calculateWorkDuration($row['login'], $row['logout'], $row['break_duration']);
                                            
                                            $loginTimeDisplay = $row['login'] ? date('h:i A', strtotime($row['login'])) : '--';
                                            $logoutTimeDisplay = $row['logout'] ? date('h:i A', strtotime($row['logout'])) : '--';
                                            $breakStartDisplay = !empty($row['break_start']) ? date('h:i A', strtotime($row['break_start'])) : '--';
                                            $breakEndDisplay = !empty($row['break_end']) ? date('h:i A', strtotime($row['break_end'])) : '--';
                                            $dateDisplay = date('d-M-Y', strtotime($row['date']));
                                            
                                            echo '<tr>';
                                            echo '<td>'.$dateDisplay.'</td>';
                                            echo '<td>'.$row['staff_name'].'</td>';
                                            echo '<td>'.$loginTimeDisplay.'</td>';
                                            
                                            // Break Start
                                            echo '<td>'.$breakStartDisplay.'</td>';
                                            
                                            // Break End
                                            echo '<td>'.$breakEndDisplay.'</td>';
                                            
                                            // Break Duration
                                            echo '<td>'.(!empty($row['break_duration']) ? $row['break_duration'] : '--').'</td>';
                                            
                                            // Logout Time
                                            echo '<td>'.$logoutTimeDisplay.'</td>';
                                            
                                            // Work Duration
                                            echo '<td>'.$workDuration.'</td>';
                                            
                                            // Approved By
                                            echo '<td>'.(!empty($row['approver_name']) ? $row['approver_name'] : '--').'</td>';
                                            
                                            // Approved Date & Time - Now showing date and time properly
                                            if (!empty($row['approved_date'])) {
                                                // Format: "15-Jan-2024 02:30 PM"
                                                echo '<td>'.date('d-M-Y h:i A', strtotime($row['approved_date'])).'</td>';
                                            } else {
                                                echo '<td>--</td>';
                                            }
                                            
                                            echo '</tr>';
                                        }
                                        
                                        if(empty($approvedRecords)) {
                                            echo '<tr><td colspan="10" class="text-center">No approved records found</td></tr>';
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Pagination for approved records -->
                            <?php if($approvedTotalPages > 1): ?>
                            <nav aria-label="Approved records pagination">
                                <ul class="pagination justify-content-center">
                                    <?php if($approvedCurrentPage > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?<?php 
                                                echo http_build_query(array_merge($_GET, ['approved_page' => 1]));
                                            ?>">First</a>
                                        </li>
                                        <li class="page-item">
                                            <a class="page-link" href="?<?php 
                                                echo http_build_query(array_merge($_GET, ['approved_page' => $approvedCurrentPage - 1]));
                                            ?>">Previous</a>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <?php
                                    // Show page numbers
                                    $startPage = max(1, $approvedCurrentPage - 2);
                                    $endPage = min($approvedTotalPages, $approvedCurrentPage + 2);
                                    
                                    for($i = $startPage; $i <= $endPage; $i++): ?>
                                        <li class="page-item <?= $i == $approvedCurrentPage ? 'active' : '' ?>">
                                            <a class="page-link" href="?<?php 
                                                echo http_build_query(array_merge($_GET, ['approved_page' => $i]));
                                            ?>"><?= $i ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <?php if($approvedCurrentPage < $approvedTotalPages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?<?php 
                                                echo http_build_query(array_merge($_GET, ['approved_page' => $approvedCurrentPage + 1]));
                                            ?>">Next</a>
                                        </li>
                                        <li class="page-item">
                                            <a class="page-link" href="?<?php 
                                                echo http_build_query(array_merge($_GET, ['approved_page' => $approvedTotalPages]));
                                            ?>">Last</a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                            <div class="text-center">
                                <small>Showing <?= (($approvedCurrentPage - 1) * $recordsPerPage) + 1 ?> to <?= 
                                    min($approvedCurrentPage * $recordsPerPage, $approvedTotalRecords) ?> of <?= 
                                    $approvedTotalRecords ?> records</small>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.11.3/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/rowreorder/1.2.7/js/dataTables.rowReorder.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.2.4/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Global variable to store modal instance
var imageModalInstance = null;

$(document).ready(function() {
    // Initialize DataTables with basic client-side features
    $('#pendingTable').DataTable({
        responsive: true,
        rowReorder: true,
        searching: false, // Disable DataTables search since we have our own
        paging: false,   // Disable DataTables pagination since we have our own
        info: false,     // Disable DataTables info since we have our own
        "columnDefs": [
            { "orderable": false, "targets": [0, 12] } // Make checkbox and action columns non-orderable
        ]
    });
    
    $('#approvedTable').DataTable({
        responsive: true,
        rowReorder: true,
        searching: false, // Disable DataTables search since we have our own
        paging: false,   // Disable DataTables pagination since we have our own
        info: false      // Disable DataTables info since we have our own
    });
    
    // Select all checkbox for pending records (current page only)
    $('#selectAllPendingCheckbox, #selectAllPending').on('click', function() {
        var isChecked = $(this).prop('checked');
        $('.attendance-checkbox').prop('checked', isChecked);
        $('#selectAllPendingCheckbox').prop('checked', isChecked);
        $('#selectAllPending').prop('checked', isChecked);
    });
    
    // Close button for alerts
    $('.alert .close').on('click', function() {
        $(this).closest('.alert').alert('close');
    });
    
    // Initialize Bootstrap modal
    var modalElement = document.getElementById('imageModal');
    imageModalInstance = new bootstrap.Modal(modalElement);
    
    // Add ESC key listener to close modal
    $(document).on('keydown', function(e) {
        if (e.key === 'Escape' || e.key === 'Esc' || e.keyCode === 27) {
            closeImageModal();
        }
    });
    
    // Close modal when clicking on backdrop
    $('#imageModal').on('click', function(e) {
        if (e.target === this) {
            closeImageModal();
        }
    });
});

// Function to close image modal
function closeImageModal() {
    if (imageModalInstance) {
        imageModalInstance.hide();
    }
}

// Function to close alert
function closeAlert(element) {
    $(element).closest('.alert').alert('close');
}

// Function to show image in modal
function showImageModal(imageUrl, staffName, date, time, type) {
    // Set modal image
    document.getElementById('modalImage').src = imageUrl;
    
    // Set image info
    document.getElementById('infoStaff').textContent = staffName;
    document.getElementById('infoDate').textContent = date;
    document.getElementById('infoTime').textContent = time;
    document.getElementById('infoType').textContent = type;
    
    // Set download link
    document.getElementById('downloadLink').href = imageUrl;
    document.getElementById('downloadLink').download = staffName + '_' + type + '_' + date.replace(/ /g, '_') + '.jpg';
    
    // Set modal title
    document.getElementById('imageModalLabel').textContent = type + ' Photo - ' + staffName;
    
    // Show modal
    if (imageModalInstance) {
        imageModalInstance.show();
    }
}

function approveSingle(id) {
    if (confirm('Are you sure you want to approve this attendance record?')) {
        // Create a temporary form
        var form = $('<form>', {
            'method': 'post',
            'action': window.location.href
        }).append(
            $('<input>', {
                'type': 'hidden',
                'name': 'attendance_ids[]',
                'value': id
            }),
            $('<input>', {
                'type': 'hidden',
                'name': 'bulk_approve',
                'value': '1'
            })
        );
        
        $('body').append(form);
        form.submit();
    }
}

function deleteSingle(id) {
    if (confirm('Are you sure you want to delete this attendance record?')) {
        // Create a temporary form for deletion
        var form = $('<form>', {
            'method': 'post',
            'action': window.location.href
        }).append(
            $('<input>', {
                'type': 'hidden',
                'name': 'delete_attendance',
                'value': id
            })
        );
        
        $('body').append(form);
        form.submit();
    }
}
</script>

<?php include('../../require/footer.php'); ?>