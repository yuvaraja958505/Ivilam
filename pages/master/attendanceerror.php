<?php
// Enable all error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include your config file
require_once('../../config/config.inc.php');

// Start session
session_start();

// Set page title
$title = "Attendance System Error Logs";

// Function to read log file
function readLogFile($filePath) {
    if (file_exists($filePath)) {
        $content = file_get_contents($filePath);
        if (empty(trim($content))) {
            return "No errors logged yet.";
        }
        return nl2br(htmlspecialchars($content));
    }
    return "No log file found at: " . htmlspecialchars($filePath);
}

// Define log file path
$logFilePath = __DIR__ . '/attendance_errors.log';

// Clear logs if requested
if (isset($_GET['clear'])) {
    if (file_exists($logFilePath)) {
        file_put_contents($logFilePath, '');
        $_SESSION['message'] = "Logs cleared successfully";
    }
    header("Location: attendanceerror.php");
    exit;
}

// Include header
include('../../require/header.php');
?>

<style>
    .log-container {
        background-color: #1a1a1a;
        color: #e0e0e0;
        border: 1px solid #333;
        border-radius: 8px;
        padding: 25px;
        margin-top: 20px;
        max-height: 70vh;
        overflow-y: auto;
        font-family: 'Fira Code', 'Courier New', monospace;
        white-space: pre-wrap;
        box-shadow: inset 0 2px 10px rgba(0,0,0,0.5);
        line-height: 1.6;
    }
    .timestamp {
        color: #ffd700;
        font-weight: bold;
    }
    .error {
        color: #ff5f56;
    }
    .debug {
        color: #00a8e8;
    }
    .success {
        color: #27c93f;
    }
    .page-title-box {
        padding: 20px 0;
        border-bottom: 1px solid #eee;
        margin-bottom: 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
</style>

<div class="content-page">
    <div class="content">
        <div class="container-fluid">
            <div class="page-title-box">
                <div>
                    <h4 class="page-title"><?php echo $title; ?></h4>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="<?php echo $sitename; ?>">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="sattendance.php">Attendance</a></li>
                        <li class="breadcrumb-item active">Error Logs</li>
                    </ol>
                </div>
                <div class="d-flex gap-2">
                    <a href="attendanceerror.php?clear=1" class="btn btn-danger waves-effect waves-light" onclick="return confirm('Are you sure you want to clear all logs?')">
                        <i class="fa fa-trash me-1"></i> Clear Logs
                    </a>
                    <a href="sattendance.php" class="btn btn-primary waves-effect waves-light">
                        <i class="fa fa-arrow-left me-1"></i> Back to Attendance
                    </a>
                </div>
            </div>

            <?php if (isset($_SESSION['message'])): ?>
                <div id="hideDiv" class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                    <h4><i class="icon fa fa-check"></i> <?php echo $_SESSION['message']; unset($_SESSION['message']); ?></h4>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-12">
                    <div class="card-box">
                        <h4 class="m-t-0 header-title">System Activity & Error Output</h4>
                        <p class="text-muted m-b-30 font-13">
                            Latest events captured by the attendance system synchronization and processing engine.
                        </p>
                        
                        <div class="log-container">
                            <?php echo readLogFile($logFilePath); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include('../../require/footer.php'); ?>