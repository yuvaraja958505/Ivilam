<?php

ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/attendance_errors.log');

// Custom logging function
function logAttendanceEvent($message, $type = 'DEBUG') {
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] [$type] $message\n";
    file_put_contents(__DIR__ . '/attendance_errors.log', $logMessage, FILE_APPEND);
}

// Log script start
logAttendanceEvent("Script started", "INFO");

// Include necessary files and initialize session
$menu = "10";
include('../../config/config.inc.php');
$dynamic = '1';
$datatable = '1';
include('../../require/header.php');

// Debugging - log session and request data
error_log("Session data: " . print_r($_SESSION, true));
error_log("POST data: " . print_r($_POST, true));
error_log("FILES data: " . print_r($_FILES, true));

try {
    $db->query("SELECT 1"); // Simple test query
    logAttendanceEvent("DB Connected", "INFO");
} catch (PDOException $e) {
    logAttendanceEvent("DB Failed", "ERROR");
    die("Database connection failed: " . $e->getMessage());
}

// Display success message if set
if (isset($_SESSION['success_message'])) {
    echo "<script>alert('" . addslashes($_SESSION['success_message']) . "');</script>";
    unset($_SESSION['success_message']);
}

// Display error message if set
if (isset($_SESSION['error_message'])) {
    echo "<script>alert('" . addslashes($_SESSION['error_message']) . "');</script>";
    unset($_SESSION['error_message']);
}

// Initialize session variables if not already set
if (!isset($_SESSION['mobileno'])) {
    $_SESSION['mobileno'] = '';
}

if ($_SESSION['highrisk'] != 'unshow' && isset($_SESSION['doctorid'])) {
    $_SESSION['highrisk'] = 'show';
}

$suid = $_SESSION['usertypeid'];



// Debug the request method and parameters
logAttendanceEvent("Request method: " . $_SERVER['REQUEST_METHOD'], "DEBUG");
logAttendanceEvent("POST parameters: " . print_r($_POST, true), "DEBUG");
logAttendanceEvent("GET parameters: " . print_r($_GET, true), "DEBUG");
logAttendanceEvent("REQUEST parameters: " . print_r($_REQUEST, true), "DEBUG");

// Handle login form submission
if (isset($_REQUEST['login'])) {
    
            logAttendanceEvent("Came to initiate Login process.", "DEBUG");

    // Start transaction for atomic operations
    $db->beginTransaction();
    
    try {
        logAttendanceEvent("Login process initiated", "DEBUG");
        
        // Validate file upload
        if (!isset($_FILES["image"]) || $_FILES["image"]["error"] != UPLOAD_ERR_OK) {
            $errorCode = $_FILES["image"]["error"] ?? 'No file uploaded';
            $errorMsg = "File upload failed with error code: $errorCode";
            logAttendanceEvent($errorMsg, "ERROR");
            throw new Exception("Please upload a valid photo for login.");
        }

        // Process file upload
        $filename1 = time() . '_' . basename($_FILES["image"]["name"]);
        $uploadDir = "../../images/attendence/";
        $targetPath = $uploadDir . $filename1;
        
        // Verify directory exists and is writable
        if (!is_dir($uploadDir) || !is_writable($uploadDir)) {
            throw new Exception("Upload directory not accessible");
        }

        if (!move_uploaded_file($_FILES["image"]["tmp_name"], $targetPath)) {
            throw new Exception("Failed to move uploaded file");
        }
        
        logAttendanceEvent("File uploaded successfully: $filename1", "DEBUG");

        // Get and validate location data
        $login_latitude = $_POST['login_latitude'] ?? '0';
        $login_longitude = $_POST['login_longitude'] ?? '0';
        
        if (!is_numeric($login_latitude) || !is_numeric($login_longitude)) {
            logAttendanceEvent("Invalid coordinates received - Using defaults", "WARNING");
            $login_latitude = '0';
            $login_longitude = '0';
        }

        // Check for existing attendance record
        $checkExisting = $db->prepare("SELECT id FROM attendence WHERE date(date) = ? AND staffid = ?");
        $checkExisting->execute([date('Y-m-d'), $suid]);
        $existing = $checkExisting->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            // Update existing record
            $updateLogin = $db->prepare("UPDATE attendence SET 
                login = ?, 
                login_photo = ?, 
                login_latitude = ?, 
                login_longitude = ?,
                updated_at = NOW()
                WHERE id = ?");
                
            $result = $updateLogin->execute([
                date('h:i a'),
                $filename1, 
                $login_latitude, 
                $login_longitude, 
                $existing['id']
            ]);
            
            logAttendanceEvent("Updating existing attendance record", "DEBUG");
        } else {
            // Insert new record
            $resa = $db->prepare("INSERT INTO attendence 
                (staffid, login, login_photo, login_latitude, login_longitude, date) 
                VALUES (?, ?, ?, ?, ?, ?)");
                
            $result = $resa->execute([
                $suid, 
                date('h:i a'),
                $filename1, 
                $login_latitude, 
                $login_longitude, 
                date('Y-m-d H:i:s')
            ]);
            
            logAttendanceEvent("Creating new attendance record", "DEBUG");
            
            // Log the last inserted ID for debugging
            $lastId = $db->lastInsertId();
            logAttendanceEvent("New record created with ID: $lastId", "DEBUG");
        }

        if (!$result) {
            $errorInfo = $db->errorInfo();
            logAttendanceEvent("Database operation failed: " . print_r($errorInfo, true), "ERROR");
            throw new Exception("Failed to save attendance record");
        }

        // Commit transaction if everything succeeded
        $db->commit();
        
        $_SESSION['success_message'] = 'Login recorded successfully.';
        logAttendanceEvent("Login process completed successfully", "INFO");
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $db->rollBack();
        
        // Log the error
        $errorMsg = "Login failed: " . $e->getMessage();
        logAttendanceEvent($errorMsg, "ERROR");
        
        // Set error message for user display
        $_SESSION['error_message'] = $errorMsg;
        
        // If file was uploaded but DB operation failed, try to clean up
        if (isset($targetPath) && file_exists($targetPath)) {
            @unlink($targetPath);
            logAttendanceEvent("Cleaned up uploaded file after failure", "DEBUG");
        }
    }
    
    header("Location: sattendance.php");
    exit;
}




// Handle logout form submission
if (isset($_REQUEST['logout'])) {
    @extract($_REQUEST);
    global $db;

    // Validate and process image upload
    if (!isset($_FILES["image1"]) || $_FILES["image1"]["error"] != 0) {
        $_SESSION['error_message'] = 'Please upload a valid photo for logout.';
        header("Location: sattendance.php");
        exit;
    }

    $filename1 = time() . $_FILES["image1"]["name"];
    $uploadSuccess = move_uploaded_file($_FILES["image1"]["tmp_name"], "../../images/attendence/" . $filename1);
    
    if (!$uploadSuccess) {
        $_SESSION['error_message'] = 'Failed to upload logout photo.';
        header("Location: sattendance.php");
        exit;
    }

    // Get location coordinates with defaults
    $logout_latitude = $_POST['logout_latitude'] ?? '0';
    $logout_longitude = $_POST['logout_longitude'] ?? '0';

    try {
        $resa = $db->prepare("UPDATE attendence SET `logout`=?, `logout_photo`=?, logout_latitude=?, logout_longitude=? WHERE date(`date`)=? AND `staffid`=?");
        $result = $resa->execute([date('h:i a'), $filename1, $logout_latitude, $logout_longitude, date('Y-m-d'), $suid]);
        
        if (!$result) {
            throw new Exception("Failed to update logout record");
        }
        
        $_SESSION['success_message'] = 'Logout recorded successfully.';
    } catch (Exception $e) {
        error_log("Logout error: " . $e->getMessage());
        $_SESSION['error_message'] = 'Error recording logout: ' . $e->getMessage();
    }
    
    header("Location: sattendance.php");
    exit;
}

// Handle Break Start (No Image Required)
if (isset($_POST['break_start'])) {
    try {
        // Check if a record for today exists
        $checkRecord = $db->prepare("SELECT id FROM attendence WHERE date(date) = ? AND staffid = ?");
        $checkRecord->execute([date('Y-m-d'), $suid]);
        $recordExists = $checkRecord->fetch(PDO::FETCH_ASSOC);
        
        if ($recordExists) {
            // Update existing record with break start time
            $breakStartTime = date('H:i:s');
            $stmt = $db->prepare("UPDATE attendence SET break_start = ? WHERE date(date) = ? AND staffid = ?");
            $result = $stmt->execute([$breakStartTime, date('Y-m-d'), $suid]);
            
            if ($result) {
                $_SESSION['success_message'] = 'Break started successfully.';
            } else {
                throw new Exception("Failed to update break start time");
            }
        } else {
            throw new Exception("You must login first before starting a break.");
        }
    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
    }
    
    header("Location: sattendance.php");
    exit;
}

// Handle Break End (No Image Required)
if (isset($_POST['break_end'])) {
    try {
        // Check if the user has started a break and hasn't already ended it
        $checkBreak = $db->prepare("SELECT id, break_start, break_end FROM attendence WHERE date(date) = ? AND staffid = ?");
        $checkBreak->execute([date('Y-m-d'), $suid]);
        $breakData = $checkBreak->fetch(PDO::FETCH_ASSOC);

        if ($breakData && !empty($breakData['break_start']) && empty($breakData['break_end'])) {
            $breakEndTime = date('H:i:s');
            
            // Calculate break duration properly
            $startTime = new DateTime($breakData['break_start']);
            $endTime = new DateTime($breakEndTime);
            $interval = $startTime->diff($endTime);
            $breakDuration = $interval->format('%H:%I:%S');

            $stmt = $db->prepare("UPDATE attendence SET break_end = ?, break_duration = ? WHERE date(date) = ? AND staffid = ?");
            $result = $stmt->execute([$breakEndTime, $breakDuration, date('Y-m-d'), $suid]);
            
            if ($result) {
                $_SESSION['success_message'] = "Break ended successfully. Duration: $breakDuration";
            } else {
                throw new Exception("Failed to update break end time");
            }
        } else {
            throw new Exception("You have not started a break or have already ended it.");
        }
    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
    }
    
    header("Location: sattendance.php");
    exit;
}

// Fetch today's attendance record
$link22 = $db->prepare("SELECT * FROM attendence WHERE date(date) = ? AND staffid = ?");
$link22->execute([date('Y-m-d'), $suid]);
$link22 = $link22->fetch(PDO::FETCH_ASSOC);

// Set default date range (if not provided)
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-d', strtotime('-30 days'));
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');
$status_filter = isset($_GET['status_filter']) ? $_GET['status_filter'] : '';



// Fetch all attendance records within date range
$allHistoryQuery = "SELECT 
    id, staffid, login, logout, login_photo, logout_photo, 
    break_start, break_end, break_duration, date, approved,
    login_latitude, login_longitude, logout_latitude, logout_longitude
    FROM attendence 
    WHERE staffid = ? 
    AND date(date) BETWEEN ? AND ?";


// Add status filter condition if selected
if (!empty($status_filter)) {
    if ($status_filter == 'Present') {
        $allHistoryQuery .= " AND login IS NOT NULL AND logout IS NOT NULL";
    } elseif ($status_filter == 'Absent') {
        $allHistoryQuery .= " AND (login IS NULL OR logout IS NULL)";
    }
}

$allHistoryQuery .= " ORDER BY date DESC";

$allHistory = $db->prepare($allHistoryQuery);
$allHistory->execute([$suid, $from_date, $to_date]);
$allRecords = $allHistory->fetchAll(PDO::FETCH_ASSOC);

// Split records into approved and not approved
$approvedRecords = [];
$notApprovedRecords = [];

foreach ($allRecords as $record) {
    if ($record['approved'] == 'yes') {
        $approvedRecords[] = $record;
    } else {
        $notApprovedRecords[] = $record;
    }
}

// Also log sample records
logAttendanceEvent("Sample approved record: " . print_r($approvedRecords[0] ?? 'None', true), "DEBUG");
logAttendanceEvent("Sample not-approved record: " . print_r($notApprovedRecords[0] ?? 'None', true), "DEBUG");


$allDates = getAllDatesBetween($from_date, $to_date);
$holidays = getHolidays();

$approvedTableData = [];
$notApprovedTableData = [];

foreach ($allDates as $date) {
    $status = getAttendanceStatus($date, $allRecords, $holidays);
    $currentDate = date('Y-m-d', strtotime($date));
    $approvedRecord = null;
    foreach ($approvedRecords as $record) {
        $recordDate = date('Y-m-d', strtotime($record['date']));
        if ($recordDate == $currentDate) {
            $approvedRecord = $record;
            break;
        }
    }
    
    if ($approvedRecord) {
        $approvedTableData[] = [
            'date' => $date,
            'login' => $approvedRecord['login'] ?? '',
            'logout' => $approvedRecord['logout'] ?? '',
            'login_photo' => $approvedRecord['login_photo'] ?? '',
            'logout_photo' => $approvedRecord['logout_photo'] ?? '',
            'break_start' => $approvedRecord['break_start'] ?? '',
            'break_end' => $approvedRecord['break_end'] ?? '',
            'break_duration' => $approvedRecord['break_duration'] ?? '',
            'total_work_duration' => calculateWorkDuration($approvedRecord['login'] ?? '', $approvedRecord['logout'] ?? '', $approvedRecord['break_duration'] ?? ''),
            'approved' => 'yes',
            'status' => $status
        ];
    } else {
        $notApprovedRecord = null;
        foreach ($notApprovedRecords as $record) {
            $recordDate = date('Y-m-d', strtotime($record['date']));
            if ($recordDate == $currentDate) {
                $notApprovedRecord = $record;
                break;
            }
        }
        
        if ($notApprovedRecord) {
            $notApprovedTableData[] = [
                'date' => $currentDate, // Use the formatted date
                'id' => $notApprovedRecord['id'],
                'login' => $notApprovedRecord['login'] ?? '',
                'logout' => $notApprovedRecord['logout'] ?? '',
                'login_photo' => $notApprovedRecord['login_photo'] ?? '',
                'logout_photo' => $notApprovedRecord['logout_photo'] ?? '',
                'login_latitude' => $notApprovedRecord['login_latitude'] ?? '',
                'login_longitude' => $notApprovedRecord['login_longitude'] ?? '',
                'logout_latitude' => $notApprovedRecord['logout_latitude'] ?? '',
                'logout_longitude' => $notApprovedRecord['logout_longitude'] ?? '',
                'break_start' => $notApprovedRecord['break_start'] ?? '',
                'break_end' => $notApprovedRecord['break_end'] ?? '',
                'break_duration' => $notApprovedRecord['break_duration'] ?? '',
                'total_work_duration' => calculateWorkDuration(
                    $notApprovedRecord['login'] ?? '', 
                    $notApprovedRecord['logout'] ?? '', 
                    $notApprovedRecord['break_duration'] ?? ''
                ),
                'approved' => $notApprovedRecord['approved'] ?? 'no',
                'status' => $status
            ];
        } else {
            $notApprovedTableData[] = [
                'date' => $currentDate,
                'login' => '',
                'logout' => '',
                'login_photo' => '',
                'logout_photo' => '',
                'login_latitude' => '',
                'login_longitude' => '',
                'logout_latitude' =>'',
                'logout_longitude' => '',
                'break_start' => '',
                'break_end' => '',
                'break_duration' => '',
                'total_work_duration' => '',
                'approved' => 'no',
                'status' => $status
            ];
        }
    }
}



// Function to calculate total work duration excluding break hours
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

// Function to get all dates between from_date and to_date
function getAllDatesBetween($from_date, $to_date) {
    $startDate = new DateTime($from_date);
    $endDate = new DateTime($to_date);
    $endDate->modify('+1 day');
    
    $dates = [];
    $interval = new DateInterval('P1D');
    $dateRange = new DatePeriod($startDate, $interval, $endDate);

    foreach($dateRange as $date) {
        $dates[] = $date->format('Y-m-d');
    }

    return $dates;
}

// Function to get holidays
function getHolidays() {
    return [
        '2024-12-25',
        '2025-01-01',
    ];
}

// Function to get attendance status
function getAttendanceStatus($date, $attendanceHistory, $holidays) {
    if (in_array($date, $holidays)) {
        return 'Holiday';
    }

    if (date('N', strtotime($date)) == 7) {
        return 'Sunday';
    }

    foreach ($attendanceHistory as $attendance) {
        $attendanceDate = date('Y-m-d', strtotime($attendance['date']));
        if ($attendanceDate == $date) {
            return (!empty($attendance['login']) && !empty($attendance['logout'])) ? 'Present' : 'Absent';
        }
    }

    return 'Absent';
}

// Get all dates in the selected range
$allDates = getAllDatesBetween($from_date, $to_date);

// Get holidays
$holidays = getHolidays();

// Prepare data for the table
$tableData = [];
foreach ($allDates as $date) {
    $status = getAttendanceStatus($date, $attendanceHistory, $holidays);
    $tableRow = [
        'date' => $date,
        'login' => '',
        'logout' => '',
        'login_photo' => '',
        'logout_photo' => '',
        'break_start' => '',
        'break_end' => '',
        'break_duration' => '',
        'total_work_duration' => '',
        'approved' => '',
        'status' => $status
    ];

    // Find matching attendance record
    foreach ($attendanceHistory as $attendance) {
        $attendanceDate = date('Y-m-d', strtotime($attendance['date']));
        if ($attendanceDate == $date) {
            foreach ($attendance as $key => $value) {
                if (isset($tableRow[$key])) {
                    $tableRow[$key] = $value;
                }
            }
            $tableRow['status'] = $status;
            $tableRow['total_work_duration'] = calculateWorkDuration($attendance['login'], $attendance['logout'], $attendance['break_duration']);
            break;
        }
    }
    
    $tableData[] = $tableRow;
}

// Sort the table data by date in descending order
usort($tableData, function($a, $b) {
    return strtotime($b['date']) - strtotime($a['date']);
});

// Handle PDF Export
if (isset($_POST['export_pdf'])) {
    error_log("PDF export request received - starting PDF generation");

    // Enable full error reporting
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    
    // Check if TCPDF exists
    $tcpdf_path = '../../assets/plugins/TCPD/tcpdf.php';
    if (!file_exists($tcpdf_path)) {
        die("TCPDF library not found at: $tcpdf_path");
    }
    require_once($tcpdf_path);
    
    // Create new PDF document
    $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
    
    // Set document information
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('Your Organization');
    $pdf->SetTitle('Attendance Report');
    $pdf->SetSubject('Attendance Details');
    
    // Remove default header/footer
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    
    // Set margins
    $pdf->SetMargins(10, 10, 10);
    
    // Add a page
    $pdf->AddPage();
    
    // Set font
    $pdf->SetFont('helvetica', 'B', 16);
    $pdf->Cell(0, 10, 'Attendance Report', 0, 1, 'C');
    $pdf->SetFont('helvetica', '', 10);
    
    // Add date range
    $pdf->Cell(0, 8, 'From: ' . date('d-M-Y', strtotime($from_date)) . ' To: ' . date('d-M-Y', strtotime($to_date)), 0, 1);
    $pdf->Ln(5);
    
    // Create table header
    $header = array('Date', 'Login', 'Break Start', 'Break End', 'Duration', 'Logout', 'Work Hours', 'Status');
    
    // Set column widths
    $w = array(25, 20, 20, 20, 20, 20, 20, 25);
    
    // Set header style
    $pdf->SetFillColor(52, 58, 64);
    $pdf->SetTextColor(255);
    $pdf->SetFont('', 'B');
    
    // Header
    for($i = 0; $i < count($header); $i++) {
        $pdf->Cell($w[$i], 7, $header[$i], 1, 0, 'C', true);
    }
    $pdf->Ln();
    
    // Data
    foreach($tableData as $row) {
        // Format data
        $date = date("d-M-Y", strtotime($row['date']));
        $login = !empty($row['login']) ? date("h:i A", strtotime($row['login'])) : '-';
        $break_start = !empty($row['break_start']) ? date("h:i A", strtotime($row['break_start'])) : '-';
        $break_end = !empty($row['break_end']) ? date("h:i A", strtotime($row['break_end'])) : '-';
        $break_duration = !empty($row['break_duration']) ? $row['break_duration'] : '-';
        $logout = !empty($row['logout']) ? date("h:i A", strtotime($row['logout'])) : '-';
        $work_duration = $row['total_work_duration'];
        $status = $row['status'];
        
        // Set row color based on status
        switch($status) {
            case 'Present':
                $pdf->SetFillColor(212, 237, 218);
                $pdf->SetTextColor(21, 87, 36);
                break;
            case 'Absent':
                $pdf->SetFillColor(248, 215, 218);
                $pdf->SetTextColor(114, 28, 36);
                break;
            case 'Holiday':
                $pdf->SetFillColor(255, 243, 205);
                $pdf->SetTextColor(133, 100, 4);
                break;
            case 'Sunday':
                $pdf->SetFillColor(255, 235, 218);
                $pdf->SetTextColor(128, 64, 0);
                break;
            default:
                $pdf->SetFillColor(255);
                $pdf->SetTextColor(0);
        }
        
        // Add row
        $pdf->Cell($w[0], 6, $date, 'LRB', 0, 'L', true);
        $pdf->Cell($w[1], 6, $login, 'LRB', 0, 'C', true);
        $pdf->Cell($w[2], 6, $break_start, 'LRB', 0, 'C', true);
        $pdf->Cell($w[3], 6, $break_end, 'LRB', 0, 'C', true);
        $pdf->Cell($w[4], 6, $break_duration, 'LRB', 0, 'C', true);
        $pdf->Cell($w[5], 6, $logout, 'LRB', 0, 'C', true);
        $pdf->Cell($w[6], 6, $work_duration, 'LRB', 0, 'C', true);
        $pdf->Cell($w[7], 6, $status, 'LRB', 0, 'C', true);
        $pdf->Ln();
    }
    
    // Close and output PDF document
    $pdf->Output('Attendance_Report_' . date('Y-m-d') . '.pdf', 'D');
    exit;
}

// Handle approval status update
if (isset($_POST['approval_status']) && isset($_POST['attendance_id']) && $_SESSION['usertype'] == 'hr') {
    $attendance_id = $_POST['attendance_id'];
    $approval_status = $_POST['approval_status'];
    
    $update = $db->prepare("UPDATE attendence SET approved = ? WHERE id = ?");
    $update->execute([$approval_status, $attendance_id]);
    
    // Refresh the page to show updated status
    header("Location: sattendance.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .container-fluid { padding: 20px; }
        .row { margin-bottom: 15px; }
        .col-md-4, .col-md-3, .col-md-2 { padding: 10px; }
        .btn-success { margin-top: 10px; }
        .alert { margin-top: 20px; }
        
        /* Table styling */
        #attendance-table th { 
            background-color: #343a40 !important; 
            color: white !important; 
        }
        .table-responsive { 
            border-radius: 5px; 
            overflow: hidden; 
            box-shadow: 0 0 10px rgba(0,0,0,0.1); 
        }
        
        /* Status column colors */
        .status-present {
            background-color: #d4edda !important;
            color: #155724 !important;
            font-weight: bold;
        }
        .status-absent {
            background-color: #f8d7da !important;
            color: #721c24 !important;
            font-weight: bold;
        }
        .status-holiday {
            background-color: #fff3cd !important;
            color: #856404 !important;
            font-weight: bold;
        }
        .status-sunday {
            background-color: #ffebda !important;
            color: #804000 !important;
            font-weight: bold;
        }
        
        /* Button styling */
        .btn-login { background-color: #28a745; border-color: #28a745; }
        .btn-logout { background-color: #dc3545; border-color: #dc3545; }
        .btn-break { background-color: #ffc107; border-color: #ffc107; color: #212529; }
        .btn-break-end { background-color: #17a2b8; border-color: #17a2b8; }
        
        /* Form elements */
        .form-control, .form-select { border-radius: 4px; }
        
        /* Time display styling */
        #timeDisplay {
            position: fixed;
            top: 10px;
            right: 10px;
            background: #343a40;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            z-index: 1000;
            font-family: monospace;
        }
        
        /* Approved status indicator */
        .approved-yes { color: #28a745; font-weight: bold; }
        .approved-no { color: #dc3545; }
        
        /* Fixed row height and image sizing */
        #attendance-table tbody tr {
            height: 60px; /* Fixed row height */
        }
        
        #attendance-table tbody td {
            vertical-align: middle !important;
        }
        
        #attendance-table .img-thumbnail {
            max-width: 60px;
            max-height: 60px;
            width: auto;
            height: auto;
            object-fit: contain;
            display: block;
            margin: 0 auto;
        }
        
        /* Responsive adjustments */
        @media (max-width: 767.98px) {
            .table-responsive {
                border: 1px solid #dee2e6;
            }
            #attendance-table th, #attendance-table td {
                font-size: 12px;
                padding: 8px;
            }
            #attendance-table tbody tr {
                height: 60px; /* Smaller fixed height for mobile */
            }
            #attendance-table .img-thumbnail {
                max-width: 40px;
                max-height: 40px;
            }
            .btn {
                padding: 5px 10px;
                font-size: 12px;
            }
            #timeDisplay {
                top: 5px;
                right: 5px;
                font-size: 12px;
                padding: 3px 6px;
            }
        }
    </style>
</head>
<body class="widescreen fixed-left-void" style="color:#000;">

    <div class="content-page">
        <div class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-sm-12">
                        <h4 class="page-title">Attendance</h4>
                        <p class="text-muted page-title-alt">Login / Logout / Break Time</p>
                    </div>
                </div>

                <!-- Login Form -->
                <form method="post" autocomplete="off" enctype="multipart/form-data" action="sattendance.php">
                    <input type="hidden" name="login" value="1">  
                    <input type="hidden" name="login_latitude" id="login_latitude">
                    <input type="hidden" name="login_longitude" id="login_longitude">
                    <div class="row">
                        <?php if ($link22 && $link22['login'] != '') { ?>
                            <div class="col-md-4">
                                <strong>Login: </strong> <?php echo date('h:i a', strtotime($link22['login'])); ?>
                                <img src="<?php echo $sitename; ?>images/attendence/<?php echo $link22['login_photo']; ?>" width="60" class="img-thumbnail">
                                
                            </div>
                        <?php } else { ?>
                            <div class="col-md-2"><strong>Upload Photo</strong></div>
                            <div class="col-md-3"><input type="file" name="image" class="form-control" required></div>
                            <div class="col-md-4">
                                <button type="submit" name="login" id="login" class="btn btn-login">
                                    <i class="fas fa-sign-in-alt"></i> Login
                                </button>
                            </div>
                        <?php } ?>
                    </div>
                </form>
                <br>

                <!-- Break Start Form -->
                <?php if ($link22 && $link22['login'] != '' && $link22['logout'] == '') { ?>
                    <form method="post" autocomplete="off" action="sattendance.php">
                        <div class="row">
                            <div class="col-md-3">
                                <button type="submit" name="break_start" class="btn btn-break"
                                    <?php if (!empty($link22['break_start']) && empty($link22['break_end'])) echo 'disabled'; ?>>
                                    <i class="fas fa-coffee"></i> Start Break
                                </button>
                            </div>
                        </div>
                    </form>
                    <br>
                <?php } ?>

                <!-- Break End Form -->
                <?php if ($link22 && !empty($link22['break_start']) && empty($link22['break_end']) && $link22['logout'] == '') { ?>
                    <form method="post" autocomplete="off" action="sattendance.php">
                        <div class="row">
                            <div class="col-md-3">
                                <button type="submit" name="break_end" class="btn btn-break-end">
                                    <i class="fas fa-clock"></i> End Break
                                </button>
                            </div>
                        </div>
                    </form>
                    <br>
                <?php } ?>

                <!-- Logout Form -->
                <form method="post" autocomplete="off" enctype="multipart/form-data" action="sattendance.php">
                    <input type="hidden" name="logout" value="1">  
                    <input type="hidden" name="logout_latitude" id="logout_latitude">
                    <input type="hidden" name="logout_longitude" id="logout_longitude">
                    <div class="row">
                        <?php if ($link22 && $link22['logout'] != '') { ?>
                            <div class="col-md-4">
                                <strong>Logout: </strong> <?php echo date('h:i a', strtotime($link22['logout'])); ?>
                                <img src="<?php echo $sitename; ?>images/attendence/<?php echo $link22['logout_photo']; ?>" width="60" class="img-thumbnail">
                                
                            </div>
                        <?php } else { if ($link22 && $link22['login'] != '') { ?>
                            <div class="col-md-2"><strong>Upload Photo</strong></div>
                            <div class="col-md-3"><input type="file" name="image1" class="form-control" required></div>
                            <div class="col-md-4">
                                <button type="submit" name="logout" id="logout" class="btn btn-logout">
                                    <i class="fas fa-sign-out-alt"></i> Logout
                                </button>
                            </div>
                        <?php } } ?>
                    </div>
                </form>
            </div>

            <!-- Date Range Filter -->
            <div class="container-fluid mt-4">
                <form method="get" action="sattendance.php">
                    <div class="row">
                        <div class="col-md-3">
                            <label for="from_date">From Date:</label>
                            <input type="date" id="from_date" name="from_date" value="<?php echo $from_date; ?>" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label for="to_date">To Date:</label>
                            <input type="date" id="to_date" name="to_date" value="<?php echo $to_date; ?>" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label for="status_filter">Status:</label>
                            <select name="status_filter" id="status_filter" class="form-control">
                                <option value="">All</option>
                                <option value="Present" <?php echo $status_filter == 'Present' ? 'selected' : ''; ?>>Present</option>
                                <option value="Absent" <?php echo $status_filter == 'Absent' ? 'selected' : ''; ?>>Absent</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary mt-4">
                                <i class="fas fa-filter"></i> Filter
                            </button>
                            <button type="button" onclick="window.location.href='sattendance.php'" class="btn btn-secondary mt-4">
                                <i class="fas fa-sync-alt"></i> Reset
                            </button>
                        </div>
                    </div>
                </form>

                <!-- PDF Export Button Form -->
                <form method="post" action="" class="mt-3" id="pdfForm">
                    <input type="hidden" name="from_date" value="<?php echo $from_date; ?>">
                    <input type="hidden" name="to_date" value="<?php echo $to_date; ?>">
                    <input type="hidden" name="status_filter" value="<?php echo $status_filter; ?>">
                    <button type="submit" name="export_pdf" class="btn btn-danger">
                        <i class="fas fa-file-pdf"></i> Export to PDF
                    </button>
                </form>
            </div>

<!-- Approved Attendance History Table -->
<div class="container-fluid mt-4">
    <h3><i class="fas fa-check-circle text-success"></i> Approved Attendance</h3>
    <?php if (!empty($approvedTableData)): ?>
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Login Time</th>
                        <th>Break Start</th>
                        <th>Break End</th>
                        <th>Break Duration</th>
                        <th>Logout Time</th>
                        <th>Total Work Duration</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($approvedTableData as $row): ?>
                        <tr>
                            <td><?php echo date("d-M-Y", strtotime($row['date'])); ?></td>
                            <td><?php echo !empty($row['login']) ? date("h:i A", strtotime($row['login'])) : '-'; ?></td>
                            <td><?php echo !empty($row['break_start']) ? date("h:i A", strtotime($row['break_start'])) : '-'; ?></td>
                            <td><?php echo !empty($row['break_end']) ? date("h:i A", strtotime($row['break_end'])) : '-'; ?></td>
                            <td><?php echo !empty($row['break_duration']) ? $row['break_duration'] : '-'; ?></td>
                            <td><?php echo !empty($row['logout']) ? date("h:i A", strtotime($row['logout'])) : '-'; ?></td>
                            <td><?php echo $row['total_work_duration']; ?></td>
                            <td class="status-<?php echo strtolower($row['status']); ?>">
                                <?php echo $row['status']; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="alert alert-info">No approved attendance records found for this period.</div>
    <?php endif; ?>
</div>

<!-- Not Approved Attendance History Table -->
<div class="container-fluid mt-4">
    <h3><i class="fas fa-clock text-warning"></i> Pending Approval</h3>
    <div class="table-responsive">
        <table class="table table-bordered table-hover">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Login Time</th>
                    <th>Login Location</th>
                    <th>Login Photo</th>
                    <th>Break Start</th>
                    <th>Break End</th>
                    <th>Break Duration</th>
                    <th>Logout Time</th>
                    <th>Logout Location</th>
                    <th>Logout Photo</th>
                    <th>Total Work Duration</th>
                    <th>Action</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($notApprovedTableData as $row): ?>
                    <tr>
                        <td><?php echo date("Y-m-d", strtotime($row['date'])); ?></td>
                        <td><?php echo !empty($row['login']) ? date("h:i A", strtotime($row['login'])) : '-'; ?></td>
                        <td>
    <?php if (!empty($row['login_latitude']) && !empty($row['login_longitude'])): ?>
        <a href="https://www.google.com/maps?q=<?php echo $row['login_latitude']; ?>,<?php echo $row['login_longitude']; ?>" target="_blank">
            View Location
        </a>
    <?php else: ?>
        -
    <?php endif; ?>
</td>

                        <td>
                            <?php if (!empty($row['login_photo'])): ?>
                                <div class="fixed-img-box">
                                    <img src="<?php echo $sitename; ?>images/attendence/<?php echo $row['login_photo']; ?>" alt="Login Photo">
                                </div>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><?php echo !empty($row['break_start']) ? date("h:i A", strtotime($row['break_start'])) : '-'; ?></td>
                        <td><?php echo !empty($row['break_end']) ? date("h:i A", strtotime($row['break_end'])) : '-'; ?></td>
                        <td><?php echo !empty($row['break_duration']) ? $row['break_duration'] : '-'; ?></td>
                        <td><?php echo !empty($row['logout']) ? date("h:i A", strtotime($row['logout'])) : '-'; ?></td>
                        <td>
    <?php if (!empty($row['logout_latitude']) && !empty($row['logout_longitude'])): ?>
        <a href="https://www.google.com/maps?q=<?php echo $row['logout_latitude']; ?>,<?php echo $row['logout_longitude']; ?>" target="_blank">
            View Location
        </a>
    <?php else: ?>
        -
    <?php endif; ?>
</td>

                        <td>
                            <?php if (!empty($row['logout_photo'])): ?>
                                <div class="fixed-img-box">
                                    <img src="<?php echo $sitename; ?>images/attendence/<?php echo $row['logout_photo']; ?>" alt="Logout Photo">
                                </div>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td><?php echo $row['total_work_duration']; ?></td>
                        <td>
                            <?php if ($_SESSION['usertype'] == 'hr' && !empty($row['login'])): ?>
                                <form method="post" action="sattendance.php">
                                    <input type="hidden" name="attendance_id" value="<?php echo $row['id'] ?? ''; ?>">
                                    <select name="approval_status" onchange="this.form.submit()" class="form-select form-select-sm">
                                        <option value="no" <?php echo ($row['approved'] ?? 'no') == 'no' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="yes">Approve</option>
                                    </select>
                                </form>
                            <?php else: ?>
                                <?php echo ($row['approved'] ?? 'no') == 'no' ? 'Pending' : 'Approved'; ?>
                            <?php endif; ?>
                        </td>
                        <td class="status-<?php echo strtolower($row['status']); ?>">
                            <?php echo $row['status']; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>  
  
  
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
    // Function to get location and submit form
        
function getLocationAndSubmit(form, latField, lngField) {
    // Set default values in case geolocation fails
    document.getElementById(latField).value = '0';
    document.getElementById(lngField).value = '0';
    
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            function(position) {
                document.getElementById(latField).value = position.coords.latitude;
                document.getElementById(lngField).value = position.coords.longitude;
                form.submit();
            },
            function(error) {
                // Still submit the form even if location fails
                console.error('Geolocation error:', error);
                form.submit();
            },
            {
                enableHighAccuracy: true,
                timeout: 5000,
                maximumAge: 0
            }
        );
    } else {
        // Browser doesn't support geolocation - submit anyway
        form.submit();
    }
}
   // Login form handler
const loginBtn = document.querySelector('button[name="login"]');
if (loginBtn) {
    loginBtn.addEventListener('click', function(e) {
        e.preventDefault();
        const form = this.closest('form');
        
        // Validate file was selected
        const fileInput = form.querySelector('input[type="file"]');
        if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
            alert('Please upload a photo for login.');
            return;
        }
        
        // Set default location values first
        document.getElementById('login_latitude').value = '0';
        document.getElementById('login_longitude').value = '0';
        
        // Try to get location
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    document.getElementById('login_latitude').value = position.coords.latitude;
                    document.getElementById('login_longitude').value = position.coords.longitude;
                    form.submit();
                },
                function(error) {
                    // Submit even if location fails
                    console.log('Geolocation error:', error);
                    form.submit();
                },
                { enableHighAccuracy: true, timeout: 5000 }
            );
        } else {
            // Browser doesn't support geolocation - submit anyway
            form.submit();
        }
    });
}

    // Logout form handler
    const logoutBtn = document.querySelector('button[name="logout"]');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function(e) {
            e.preventDefault();
            const form = this.closest('form');
            
            // Validate file was selected
            const fileInput = form.querySelector('input[type="file"]');
            if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
                alert('Please upload a photo for logout.');
                return;
            }
            
            getLocationAndSubmit(form, 'logout_latitude', 'logout_longitude');
        });
    }

   
});
    </script>
    
<style>
.fixed-img-box {
    width: 80px;
    height: 80px;
    overflow: hidden;
    border: 1px solid #ddd;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f9f9f9;
}

.fixed-img-box img {
    max-width: 100%;
    max-height: 100%;
    object-fit: cover;
}
</style>

</body>
</html>