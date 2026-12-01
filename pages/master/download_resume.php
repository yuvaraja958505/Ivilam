<?php
include('../../config/config.inc.php');

// 1. Validate input
if (!isset($_GET['file']) || empty($_GET['file'])) {
    header("HTTP/1.0 400 Bad Request");
    die('No file specified');
}

// 2. Extract ONLY the filename (critical security step)
$filename = basename(urldecode($_GET['file']));

// 3. Validate filename pattern (adjust this regex to match your filenames)
if (!preg_match('/^resume_\d+_[a-f0-9]+\.pdf$/i', $filename)) {
    header("HTTP/1.0 400 Bad Request");
    die('Invalid filename format');
}

// 4. Set the ABSOLUTE path to your uploads folder
// This MUST match the path that works in direct access
$baseDir = $_SERVER['DOCUMENT_ROOT'].'/uploads/resumes/';
$filePath = $baseDir.$filename;

// 5. Verify the file exists and is within the allowed directory
if (!file_exists($filePath)) {
    header("HTTP/1.0 404 Not Found");
    die('File not found at: '.htmlspecialchars($filePath));
}

// 6. Security check - prevent directory traversal
if (strpos(realpath($filePath), realpath($baseDir)) !== 0) {
    header("HTTP/1.0 403 Forbidden");
    die('Access denied');
}

// 7. Serve the file with proper headers
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="'.$filename.'"');
header('Content-Length: '.filesize($filePath));
readfile($filePath);
exit;
?>