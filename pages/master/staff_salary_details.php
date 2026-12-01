<?php
$menu = "2";
include ('../../config/config.inc.php');
include ('../../require/header.php');

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Verify database connection
if (!$db) {
    die('<div class="alert alert-danger">Database connection failed</div>');
}

// Get parameters from URL
$staff_id = isset($_GET['staff_id']) ? intval($_GET['staff_id']) : 0;
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-01');
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-t');

// Validate staff ID
if ($staff_id <= 0) {
    $_SESSION['msg'] = '<div class="alert alert-danger">Invalid staff ID!</div>';
    header("Location: attendance_report.php");
    exit();
}

try {
    // Get staff details
    $staffQuery = $db->prepare("SELECT * FROM staffs WHERE id = ?");
    $staffQuery->execute([$staff_id]);
    $staff = $staffQuery->fetch(PDO::FETCH_ASSOC);

    if (!$staff) {
        $_SESSION['msg'] = '<div class="alert alert-danger">Staff not found!</div>';
        header("Location: attendance_report.php");
        exit();
    }

    // Get attendance data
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
    $attendanceQuery->execute([$staff_id, $from_date, $to_date]);

    $attendance_records = [];
    while($a = $attendanceQuery->fetch(PDO::FETCH_ASSOC)) {
        $attendance_records[$a['attendance_date']] = $a;
    }

    // Get holidays
    $holidays = [];
    $holidayQuery = $db->prepare("SELECT holiday_date, holiday_name FROM holidays 
                                 WHERE holiday_date BETWEEN ? AND ?");
    $holidayQuery->execute([$from_date, $to_date]);
    while($h = $holidayQuery->fetch(PDO::FETCH_ASSOC)) {
        $holidays[$h['holiday_date']] = $h['holiday_name'];
    }

    // Calculate salary components
    $basic_salary = $staff['basic_salary'] ?? 0;
    $daily_rate = $basic_salary / 30;

    // Initialize counters
    $totalWorking = 0;
    $totalPresent = 0;
    $totalAbsent = 0;
    $totalHolidays = 0;
    $totalPartial = 0;
    $totalPayableDays = 0;

    // Process date range
    $start = new DateTime($from_date);
    $end = new DateTime($to_date);
    $interval = new DateInterval('P1D');
    $date_range = new DatePeriod($start, $interval, $end->modify('+1 day'));

    $daily_data = [];
    foreach ($date_range as $date) {
        $date_str = $date->format('Y-m-d');
        $dayOfWeek = $date->format('D');
        $isHoliday = isset($holidays[$date_str]) || $dayOfWeek == 'Sun';
        
        $status = '';
        $amount = 0;
        $notes = '';
        
        if ($isHoliday) {
            $status = 'Holiday';
            $amount = $daily_rate;
            $notes = $dayOfWeek == 'Sun' ? 'Sunday' : $holidays[$date_str];
            $totalHolidays++;
            $totalPayableDays++;
        } else {
            $totalWorking++;
            
            if (isset($attendance_records[$date_str])) {
                $record = $attendance_records[$date_str];
                
                if (!empty($record['login']) && !empty($record['logout'])) {
                    $status = 'Present';
                    $amount = $daily_rate;
                    $totalPresent++;
                    $totalPayableDays++;
                } elseif ($record['approval_requested'] == 1 && $record['approved'] == 'yes') {
                    $status = 'Present (Approved)';
                    $amount = $daily_rate;
                    $totalPresent++;
                    $totalPayableDays++;
                    $notes = 'Approved by manager';
                } elseif ($record['approval_requested'] == 1) {
                    $status = 'Pending Approval';
                    $amount = 0;
                    $totalPartial++;
                    $notes = 'Waiting for approval';
                } else {
                    $status = 'Partial (Only Login)';
                    $amount = $daily_rate * 0.5;
                    $totalPartial++;
                    $totalPayableDays += 0.5;
                    $notes = 'Only login recorded';
                }
            } else {
                $status = 'Absent';
                $amount = 0;
                $totalAbsent++;
            }
        }
        
        $daily_data[] = [
            'date' => $date_str,
            'day' => $dayOfWeek,
            'status' => $status,
            'amount' => $amount,
            'notes' => $notes
        ];
    }

    $totalSalary = $totalPayableDays * $daily_rate;

    // Get deductions with error handling
    $deductions = [];
    try {
        $deductionQuery = $db->prepare("SELECT * FROM staff_deductions 
                                      WHERE staff_id = ? 
                                      AND (date BETWEEN ? AND ? OR is_recurring = 1)");
        $deductionQuery->execute([$staff_id, $from_date, $to_date]);
        while($d = $deductionQuery->fetch(PDO::FETCH_ASSOC)) {
            $deductions[] = $d;
        }
    } catch (PDOException $e) {
        error_log("Deduction query error: " . $e->getMessage());
    }

    // Get allowances with error handling
    $allowances = [];
    try {
        $allowanceQuery = $db->prepare("SELECT * FROM staff_allowances 
                                      WHERE staff_id = ? 
                                      AND (date BETWEEN ? AND ? OR is_recurring = 1)");
        $allowanceQuery->execute([$staff_id, $from_date, $to_date]);
        while($a = $allowanceQuery->fetch(PDO::FETCH_ASSOC)) {
            $allowances[] = $a;
        }
    } catch (PDOException $e) {
        error_log("Allowance query error: " . $e->getMessage());
    }

    // Calculate totals
    $totalDeductions = array_sum(array_column($deductions, 'amount'));
    $totalAllowances = array_sum(array_column($allowances, 'amount'));
    $netSalary = $totalSalary + $totalAllowances - $totalDeductions;

} catch (PDOException $e) {
    die('<div class="alert alert-danger">Database error: ' . $e->getMessage() . '</div>');
} catch (Exception $e) {
    die('<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salary Details</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/bootstrap.min.css">
    <style>
        .salary-sheet { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .salary-sheet th, .salary-sheet td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .salary-sheet th { background-color: #f2f2f2; font-weight: bold; }
        .summary-card { border: 1px solid #ddd; border-radius: 5px; padding: 15px; margin-bottom: 20px; background-color: #f8f9fa; }
        .summary-title { font-weight: bold; margin-bottom: 10px; border-bottom: 1px solid #ddd; padding-bottom: 5px; }
        .summary-value { font-size: 18px; font-weight: bold; }
        .present { background-color: #d4edda; }
        .absent { background-color: #f8d7da; }
        .holiday { background-color: #fff3cd; }
        .partial { background-color: #ffeeba; }
        .pending { background-color: #d1ecf1; }
        .back-button { margin-bottom: 20px; }
        @media print {
            .no-print { display: none; }
            body { padding: 20px; }
        }
    </style>
</head>
<body>
<div class="content-page">
    <div class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="card-box">
                        <a href="staff_monthly_payslip.htm?from_date=<?= $from_date ?>&to_date=<?= $to_date ?>" 
                           class="btn btn-secondary back-button no-print">
                            <i class="fas fa-arrow-left"></i> Back to Attendance Report
                        </a>
                        
                        <h4 class="header-title">
                            SALARY DETAILS FOR <?= strtoupper($staff['staff_name']) ?> 
                            (<?= date('d/m/Y', strtotime($from_date)) ?> TO <?= date('d/m/Y', strtotime($to_date)) ?>)
                        </h4>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="summary-card">
                                    <div class="summary-title">Employee Information</div>
                                    <div><strong>ID:</strong> <?= $staff['employee_id'] ?? 'N/A' ?></div>
                                    <div><strong>Name:</strong> <?= $staff['staff_name'] ?></div>
                                    <div><strong>Designation:</strong> <?= $staff['designation'] ?? 'N/A' ?></div>
                                    <div><strong>Department:</strong> <?= $staff['department'] ?? 'N/A' ?></div>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="summary-card">
                                    <div class="summary-title">Attendance Summary</div>
                                    <div><strong>Working Days:</strong> <?= $totalWorking ?></div>
                                    <div><strong>Present Days:</strong> <?= $totalPresent ?></div>
                                    <div><strong>Partial Days:</strong> <?= $totalPartial ?></div>
                                    <div><strong>Absent Days:</strong> <?= $totalAbsent ?></div>
                                    <div><strong>Holidays:</strong> <?= $totalHolidays ?></div>
                                    <div><strong>Payable Days:</strong> <?= number_format($totalPayableDays, 1) ?></div>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="summary-card">
                                    <div class="summary-title">Salary Summary</div>
                                    <div><strong>Basic Salary:</strong> ₹<?= number_format($basic_salary, 2) ?></div>
                                    <div><strong>Daily Rate:</strong> ₹<?= number_format($daily_rate, 2) ?></div>
                                    <div><strong>Total Salary:</strong> ₹<?= number_format($totalSalary, 2) ?></div>
                                    <div><strong>Total Allowances:</strong> ₹<?= number_format($totalAllowances, 2) ?></div>
                                    <div><strong>Total Deductions:</strong> ₹<?= number_format($totalDeductions, 2) ?></div>
                                    <div class="summary-value">Net Salary: ₹<?= number_format($netSalary, 1) ?></div>
                                </div>
                            </div>
                        </div>
                        
                        <h5>Daily Attendance Details</h5>
                        <div class="table-responsive">
                            <table class="salary-sheet">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Day</th>
                                        <th>Status</th>
                                        <th>Amount</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($daily_data as $day): 
                                        $class = '';
                                        if($day['status'] == 'Present' || $day['status'] == 'Present (Approved)') $class = 'present';
                                        elseif($day['status'] == 'Absent') $class = 'absent';
                                        elseif($day['status'] == 'Holiday') $class = 'holiday';
                                        elseif(strpos($day['status'], 'Partial') !== false) $class = 'partial';
                                        elseif($day['status'] == 'Pending Approval') $class = 'pending';
                                    ?>
                                    <tr class="<?= $class ?>">
                                        <td><?= date('d/m/Y', strtotime($day['date'])) ?></td>
                                        <td><?= $day['day'] ?></td>
                                        <td><?= $day['status'] ?></td>
                                        <td>₹<?= number_format($day['amount'], 2) ?></td>
                                        <td><?= $day['notes'] ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <h5>Allowances</h5>
                                <table class="salary-sheet">
                                    <thead>
                                        <tr>
                                            <th>Description</th>
                                            <th>Amount</th>
                                            <th>Type</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($allowances)): ?>
                                        <tr>
                                            <td colspan="3" class="text-center">No allowances found</td>
                                        </tr>
                                        <?php else: ?>
                                            <?php foreach ($allowances as $allowance): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($allowance['description']) ?></td>
                                                <td>₹<?= number_format($allowance['amount'], 2) ?></td>
                                                <td><?= $allowance['is_recurring'] ? 'Recurring' : 'One-time' ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="col-md-6">
                                <h5>Deductions</h5>
                                <table class="salary-sheet">
                                    <thead>
                                        <tr>
                                            <th>Description</th>
                                            <th>Amount</th>
                                            <th>Type</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($deductions)): ?>
                                        <tr>
                                            <td colspan="3" class="text-center">No deductions found</td>
                                        </tr>
                                        <?php else: ?>
                                            <?php foreach ($deductions as $deduction): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($deduction['description']) ?></td>
                                                <td>₹<?= number_format($deduction['amount'], 2) ?></td>
                                                <td><?= $deduction['is_recurring'] ? 'Recurring' : 'One-time' ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <div class="text-center mt-4 no-print">
                            <button class="btn btn-primary" onclick="window.print()">
                                <i class="fas fa-print"></i> Print Salary Slip
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="../../assets/js/jquery.min.js"></script>
<script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>