<?php
include ('../../../config/config.inc.php');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "Invalid document ID!";
    header("Location: documents.php");
    exit();
}

$id = $_GET['id'];

try {
    // Get document details first to delete the file
    $stmt = $db->prepare("SELECT file_path FROM company_documents WHERE id = ?");
    $stmt->execute([$id]);
    $document = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$document) {
        $_SESSION['error'] = "Document not found!";
        header("Location: documents.php");
        exit();
    }
    
    // Delete the file
    if (file_exists($document['file_path'])) {
        unlink($document['file_path']);
    }
    
    // Delete from database
    $stmt = $db->prepare("DELETE FROM company_documents WHERE id = ?");
    $stmt->execute([$id]);
    
    $_SESSION['success'] = "Document deleted successfully!";
} catch (Exception $e) {
    $_SESSION['error'] = "Error deleting document: " . $e->getMessage();
}

header("Location: viewCompanyDocuments.htm");
exit();
?>