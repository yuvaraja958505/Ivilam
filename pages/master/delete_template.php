<?php
 
// Start session and include config
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/config.inc.php';

// Validate ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error_message'] = "Invalid template ID";
    header("Location: " . $sitename . "pages/master/template.php");
    exit();
}

$id = (int)$_GET['id'];

try {
    // Verify template exists first
    $check = $db->prepare("SELECT id FROM templates WHERE id = ?");
    $check->execute([$id]);
    
    if ($check->rowCount() === 0) {
        $_SESSION['error_message'] = "Template not found";
    } else {
        // Delete template
        $stmt = $db->prepare("DELETE FROM templates WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['success_message'] = "Template deleted successfully";
    }
} catch (PDOException $e) {
    error_log("Delete Template Error: " . $e->getMessage());
    $_SESSION['error_message'] = "Database error occurred";
}

// Redirect back
header("Location: " . $sitename . "pages/master/template.php");
exit();
?>