<?php
$menu = "2";
include ('../../config/config.inc.php');
$dynamic = '1';
$datatable = '1';

include ('../../require/header.php');

// Get date range from request or use current month
$from_date = isset($_REQUEST['from_date']) ? $_REQUEST['from_date'] : date('Y-m-01');
$to_date = isset($_REQUEST['to_date']) ? $_REQUEST['to_date'] : date('Y-m-t');
$selected_staff = isset($_REQUEST['staff']) ? intval($_REQUEST['staff']) : 0;

// Validate date range
if (strtotime($from_date) > strtotime($to_date)) {
    $_SESSION['msg'] = '<div class="alert alert-danger">Invalid date range - "From" date must be before "To" date!</div>';
    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}

// Handle export requests
if (isset($_GET['export'])) {
    $export_type = $_GET['export'];
    $filter_staff = $selected_staff;
    
    $report_data = generateAttendanceReport($db, $from_date, $to_date, $filter_staff, $_SESSION);
    
    if ($export_type == 'excel') {
        exportToExcel($report_data);
    }
    exit();
}

// Function to generate attendance report data
function generateAttendanceReport($db, $from_date, $to_date, $staff_id = 0, $session) {
    // Get date range details
    $start = new DateTime($from_date);
    $end = new DateTime($to_date);
    $interval = new DateInterval('P1D');
    $date_range = new DatePeriod($start, $interval, $end->modify('+1 day'));
    
    $all_dates = [];
    foreach ($date_range as $date) {
        $all_dates[] = $date->format('Y-m-d');
    }
    
    // Get holidays in the date range
    $holidays = [];
    $holidayQuery = $db->prepare("SELECT holiday_date FROM holidays 
                                 WHERE holiday_date BETWEEN ? AND ?");
    $holidayQuery->execute([$from_date, $to_date]);
    while($h = $holidayQuery->fetch(PDO::FETCH_ASSOC)) {
        $holidays[] = $h['holiday_date'];
    }
    
    // Get staff members based on filters
    $staffQuery = "SELECT s.* FROM `staffs` s WHERE s.`status`=1";
    
    if($session['usertype'] == 'admin') {
        // Get all subadmins under this admin
        $subadminQuery = "SELECT id FROM subadmin WHERE masterid = ?";
        $stmt = $db->prepare($subadminQuery);
        $stmt->execute([$session['usertypeid']]);
        $subadmins = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($subadmins)) {
            // Get all subusers under these subadmins
            $staffQuery .= " AND (s.subadmin IN (".implode(',', $subadmins)."))";
        } else {
            // If no subadmins found, ensure no results are returned
            $staffQuery .= " AND 1 = 0";
        }
    } elseif($session['usertype'] == 'subadmin') {
        // Show only staffs under this subadmin
        $staffQuery .= " AND s.subadmin = " . intval($session['usertypeid']);
    } elseif($session['usertype'] == 'subuser') {
        $staffQuery .= " AND s.id = ".$session['usertypeid'];
    }
    
    if ($staff_id > 0) {
        $staffQuery .= " AND s.`id` = $staff_id";
    }
    
    $staffs = $db->query($staffQuery);
    
    $report = [
        'from_date' => $from_date,
        'to_date' => $to_date,
        'all_dates' => $all_dates,
        'holidays' => $holidays,
        'staff_data' => []
    ];
    
    while($staff = $staffs->fetch(PDO::FETCH_ASSOC)) {
        // Get attendance records for this staff member
        $attendanceQuery = $db->prepare("SELECT 
                                        DATE(date) as attendance_date,
                                        login,
                                        logout,
                                        approval_requested,
                                        approved
                                       FROM attendence 
                                       WHERE staffid = ? 
                                       AND DATE(date) BETWEEN ? AND ?
                                       ORDER BY date");
        $attendanceQuery->execute([$staff['id'], $from_date, $to_date]);
        
        // Organize attendance by date
        $attendance = [];
        while($a = $attendanceQuery->fetch(PDO::FETCH_ASSOC)) {
            $date = $a['attendance_date'];
            
            // Determine status based on login/logout
            $status = 'A'; // Default to absent
            
            if (!empty($a['login'])) {
                if (!empty($a['logout'])) {
                    // Both login and logout present
                    $status = 'P';
                } elseif ($a['approval_requested'] == 1 && $a['approved'] == 'yes') {
                    // Only login but approved
                    $status = 'P';
                } elseif ($a['approval_requested'] == 1) {
                    // Only login and pending approval
                    $status = 'P?';
                } else {
                    // Only login without approval
                    $status = 'L'; // Only logged in
                }
            }
            
            $attendance[$date] = $status;
        }
        
        // Calculate totals
        $totalWorking = 0;
        $totalPresent = 0;
        $totalAbsent = 0;
        $totalHolidays = 0;
        $totalPartial = 0; // For cases with only login
        
        $daily_status = [];
        foreach ($all_dates as $date) {
            $dayOfWeek = date('D', strtotime($date));
            $isHoliday = in_array($date, $holidays) || $dayOfWeek == 'Sun';
            
            if($isHoliday) {
                $totalHolidays++;
                $daily_status[$date] = 'H';
            } else {
                $totalWorking++;
                if(isset($attendance[$date])) {
                    $status = $attendance[$date];
                    $daily_status[$date] = $status;
                    
                    if($status == 'P' || $status == 'P?') {
                        $totalPresent++;
                    } elseif($status == 'L') {
                        $totalPartial++;
                    } else {
                        $totalAbsent++;
                    }
                } else {
                    // No record exists - mark as absent
                    $totalAbsent++;
                    $daily_status[$date] = 'A';
                }
            }
        }
        
        $report['staff_data'][] = [
            'id' => $staff['id'],
            'staff_id' => $staff['employee_id'] ?? 'IVILAM' . date('Y') . str_pad($staff['id'], 4, '0', STR_PAD_LEFT),
            'staff_name' => $staff['staff_name'],
            'daily_status' => $daily_status,
            'total_working' => $totalWorking,
            'total_present' => $totalPresent,
            'total_absent' => $totalAbsent,
            'total_holidays' => $totalHolidays,
            'total_partial' => $totalPartial,
            'total_payable' => $totalPresent + $totalHolidays + ($totalPartial * 0.5) // Count partial days as half
        ];
    }
    
    return $report;
}

// Function to export to Excel
function exportToExcel($report_data) {
    header('Content-Type: application/vnd.ms-excel');
    $filename = "attendance_report_".date('Y_m_d', strtotime($report_data['from_date']))
               ."_to_".date('Y_m_d', strtotime($report_data['to_date'])).".xls";
    header('Content-Disposition: attachment;filename="'.$filename.'"');
    header('Cache-Control: max-age=0');
    
    echo '<table border="1">
        <tr>
            <th colspan="'.(count($report_data['all_dates']) + 8).'" style="text-align:center;font-size:16px;">
                ATTENDANCE REPORT FROM '.date('d/m/Y', strtotime($report_data['from_date'])).' TO '.date('d/m/Y', strtotime($report_data['to_date'])).'
            </th>
        </tr>
        <tr>
            <th>Employee ID</th>
            <th>Employee Name</th>';
    
    // Add date headers
    foreach ($report_data['all_dates'] as $date) {
        $dayOfWeek = date('D', strtotime($date));
        $isHoliday = in_array($date, $report_data['holidays']) || $dayOfWeek == 'Sun';
        $bgcolor = $isHoliday ? 'background-color:#fff3cd;' : '';
        echo '<th style="'.$bgcolor.'">'.$dayOfWeek.'<br>'.date('d', strtotime($date)).'</th>';
    }
    
    echo '<th>Working</th>
          <th>Present</th>
          <th>Partial</th>
          <th>Absent</th>
          <th>Holidays</th>
          <th>Payable</th>
        </tr>';
    
    // Add staff data
    foreach($report_data['staff_data'] as $staff) {
        echo '<tr>
            <td>'.$staff['staff_id'].'</td>
            <td>'.$staff['staff_name'].'</td>';
        
        // Add daily status
        foreach ($report_data['all_dates'] as $date) {
            $status = $staff['daily_status'][$date];
            $dayOfWeek = date('D', strtotime($date));
            $isHoliday = in_array($date, $report_data['holidays']) || $dayOfWeek == 'Sun';
            
            $bgcolor = '';
            if($status == 'P') $bgcolor = 'background-color:#d4edda;';
            elseif($status == 'P?') $bgcolor = 'background-color:#d1ecf1;';
            elseif($status == 'L') $bgcolor = 'background-color:#ffeeba;';
            elseif($status == 'A') $bgcolor = 'background-color:#f8d7da;';
            elseif($status == 'H') $bgcolor = 'background-color:#fff3cd;';
            
            echo '<td style="'.$bgcolor.'">'.$status.'</td>';
        }
        
        echo '<td>'.$staff['total_working'].'</td>
             <td>'.$staff['total_present'].'</td>
             <td>'.$staff['total_partial'].'</td>
             <td>'.$staff['total_absent'].'</td>
             <td>'.$staff['total_holidays'].'</td>
             <td>'.$staff['total_payable'].'</td>
          </tr>';
    }
    
    echo '</table>';
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Report</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.3/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/bootstrap.min.css">
    
    <style>
        .attendance-sheet {
            width: 100%;
            border-collapse: collapse;
        }
        .attendance-sheet th, .attendance-sheet td {
            border: 1px solid #ddd;
            padding: 5px;
            text-align: center;
            font-size: 12px;
        }
        .attendance-sheet th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        .present {
            background-color: #d4edda;
            color: #155724;
        }
        .pending-approval {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        .partial {
            background-color: #ffeeba;
            color: #856404;
        }
        .absent {
            background-color: #f8d7da;
            color: #721c24;
        }
        .holiday {
            background-color: #fff3cd;
            color: #856404;
        }
        .header-title {
            text-align: center;
            margin-bottom: 20px;
        }
        .date-range-selector {
            margin-bottom: 20px;
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
        }
        .export-buttons {
            margin-bottom: 20px;
            text-align: right;
        }
        .form-control {
            height: calc(1.5em + 0.75rem + 2px);
        }
        .date-picker {
            max-width: 150px;
            display: inline-block;
        }
        .dataTables_filter input {
            width: 200px !important;
        }
        .legend {
            margin-bottom: 20px;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 5px;
        }
        .legend-item {
            display: inline-block;
            margin-right: 15px;
        }
        .legend-color {
            display: inline-block;
            width: 15px;
            height: 15px;
            margin-right: 5px;
            vertical-align: middle;
        }
        .employee-id-link {
            color: #007bff;
            text-decoration: underline;
            cursor: pointer;
        }
        .employee-id-link:hover {
            color: #0056b3;
            text-decoration: underline;
        }
    </style>
</head>
<body>
<div class="content-page">
    <div class="content">
        <div class="container-fluid">
            <!-- Display messages -->
            <?php if(isset($_SESSION['msg'])): ?>
                <div class="alert alert-dismissible fade show alert-<?= strpos($_SESSION['msg'], 'alert-success') ? 'success' : 'danger' ?>">
                    <?= $_SESSION['msg'] ?>
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
                <?php unset($_SESSION['msg']); ?>
            <?php endif; ?>

            <div class="row">
                <div class="col-12">
                    <div class="card-box">
                        <!-- Date Range Selector -->
                        <div class="date-range-selector">
                            <form method="get" class="form-inline justify-content-center">
                                <div class="form-group mx-2">
                                    <label class="mr-2">From:</label>
                                    <input type="date" name="from_date" class="form-control date-picker" 
                                           value="<?= $from_date ?>" max="<?= date('Y-m-d') ?>">
                                </div>
                                
                                <div class="form-group mx-2">
                                    <label class="mr-2">To:</label>
                                    <input type="date" name="to_date" class="form-control date-picker" 
                                           value="<?= $to_date ?>" max="<?= date('Y-m-d') ?>">
                                </div>
                                
                                <!-- Staff Filter -->
                                <div class="form-group mx-2">
                                    <select name="staff" class="form-control">
                                        <option value="0">All Staff</option>
                                        <?php
                                        // Updated staff query with the new hierarchy logic
                                        $staffQuery = "SELECT s.id, s.staff_name FROM staffs s WHERE s.status = 1";
                                        
                                        if($_SESSION['usertype'] == 'admin') {
                                            // Get all subadmins under this admin
                                            $subadminQuery = "SELECT id FROM subadmin WHERE masterid = ?";
                                            $stmt = $db->prepare($subadminQuery);
                                            $stmt->execute([$_SESSION['usertypeid']]);
                                            $subadmins = $stmt->fetchAll(PDO::FETCH_COLUMN);

                                            if (!empty($subadmins)) {
                                                // Get all subusers under these subadmins
                                                $staffQuery .= " AND (s.subadmin IN (".implode(',', $subadmins)."))";
                                            } else {
                                                // If no subadmins found, ensure no results are returned
                                                $staffQuery .= " AND 1 = 0";
                                            }
                                        } elseif($_SESSION['usertype'] == 'subadmin') {
                                            $staffQuery .= " AND s.subadmin = " . intval($_SESSION['usertypeid']);
                                        } elseif($_SESSION['usertype'] == 'subuser') {
                                            $staffQuery .= " AND s.id = ".$_SESSION['usertypeid'];
                                        }
                                        
                                        $staffQuery .= " ORDER BY s.staff_name";
                                        $staffs = $db->query($staffQuery);
                                        
                                        while($staff = $staffs->fetch(PDO::FETCH_ASSOC)): ?>
                                            <option value="<?= $staff['id'] ?>" <?= $staff['id'] == $selected_staff ? 'selected' : '' ?>>
                                                <?= $staff['staff_name'] ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                
                                <button type="submit" class="btn btn-primary mx-2">
                                    <i class="fas fa-search"></i> Show Report
                                </button>
                            </form>
                        </div>

                        <!-- Legend -->
                        <div class="legend">
                            <div class="legend-item"><span class="legend-color present"></span> Present (P) - Both login and logout</div>
                            <div class="legend-item"><span class="legend-color pending-approval"></span> Pending Approval (P?) - Only login with approval requested</div>
                            <div class="legend-item"><span class="legend-color partial"></span> Partial (L) - Only login without approval</div>
                            <div class="legend-item"><span class="legend-color absent"></span> Absent (A) - No record</div>
                            <div class="legend-item"><span class="legend-color holiday"></span> Holiday (H) - Sunday or holiday</div>
                        </div>

                        <!-- Export Buttons -->
                        <div class="export-buttons">
                            <?php
                            $export_params = [
                                'from_date' => $from_date,
                                'to_date' => $to_date,
                                'staff' => $selected_staff
                            ];
                            ?>

                            <a href="?<?= http_build_query(array_merge($export_params, ['export' => 'excel'])) ?>" class="btn btn-success">
                                <i class="fas fa-file-excel"></i> Export Excel
                            </a>
                        </div>

                        <h4 class="header-title">
                            ATTENDANCE REPORT FROM <?= date('d/m/Y', strtotime($from_date)) ?> 
                            TO <?= date('d/m/Y', strtotime($to_date)) ?>
                        </h4>
                        
                        <?php
                        $report_data = generateAttendanceReport($db, $from_date, $to_date, $selected_staff, $_SESSION);
                        
                        if (empty($report_data['staff_data'])) {
                            echo '<div class="alert alert-info">No attendance records found for the selected criteria.</div>';
                        } else {
                        ?>
                        <div class="table-responsive">
                            <table id="attendanceTable" class="attendance-sheet">
                                <thead>
                                    <tr>
                                        <th>Employee ID</th>
                                        <th>Employee Name</th>
                                        <?php foreach ($report_data['all_dates'] as $date): 
                                            $dayOfWeek = date('D', strtotime($date));
                                            $isHoliday = in_array($date, $report_data['holidays']) || $dayOfWeek == 'Sun';
                                        ?>
                                            <th <?= $isHoliday ? 'class="holiday"' : '' ?>>
                                                <?= $dayOfWeek ?><br><?= date('d', strtotime($date)) ?>
                                            </th>
                                        <?php endforeach; ?>
                                        <th>Working</th>
                                        <th>Present</th>
                                        <th>Partial</th>
                                        <th>Absent</th>
                                        <th>Holidays</th>
                                        <th>Payable</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($report_data['staff_data'] as $staff): ?>
                                    <tr>
                                        <td>
                                            <a href="staff_salary_details.htm?staff_id=<?= $staff['id'] ?>&from_date=<?= $from_date ?>&to_date=<?= $to_date ?>" 
                                               class="employee-id-link" 
                                               title="Click to view salary details">
                                                <?= $staff['staff_id'] ?>
                                            </a>
                                        </td>
                                        <td><?= $staff['staff_name'] ?></td>
                                        <?php foreach ($report_data['all_dates'] as $date): 
                                            $dayOfWeek = date('D', strtotime($date));
                                            $isHoliday = in_array($date, $report_data['holidays']) || $dayOfWeek == 'Sun';
                                            $status = $staff['daily_status'][$date];
                                            
                                            $class = '';
                                            if($isHoliday) $class = 'holiday';
                                            elseif($status == 'P') $class = 'present';
                                            elseif($status == 'P?') $class = 'pending-approval';
                                            elseif($status == 'L') $class = 'partial';
                                            elseif($status == 'A') $class = 'absent';
                                        ?>
                                            <td class="<?= $class ?>">
                                                <?= $status ?>
                                            </td>
                                        <?php endforeach; ?>
                                        
                                        <td><?= $staff['total_working'] ?></td>
                                        <td><?= $staff['total_present'] ?></td>
                                        <td><?= $staff['total_partial'] ?></td>
                                        <td><?= $staff['total_absent'] ?></td>
                                        <td><?= $staff['total_holidays'] ?></td>
                                        <td><?= number_format($staff['total_payable'], 1) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (!isset($_GET['export'])): ?>
<!-- Only include JavaScript when not exporting -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.11.3/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.0.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.0.1/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.0.1/js/buttons.print.min.js"></script>
<script src="../../assets/js/bootstrap.bundle.min.js"></script>

<script>
$(document).ready(function() {
    $('#attendanceTable').DataTable({
        dom: 'Bfrtip',
        buttons: [
            'copy', 'csv', 'excel', 'print'
        ],
        scrollX: true,
        paging: false,
        searching: true,
        info: false,
        ordering: true,
        fixedColumns: {
            left: 2 // Fix first two columns (Employee ID and Name)
        }
    });

    // Close button for alerts
    $('.alert .close').on('click', function() {
        $(this).parent().fadeOut();
    });
});
</script>
<?php endif; ?>

<?php include ('../../require/footer.php'); ?>
</body>
</html>