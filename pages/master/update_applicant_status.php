<?php
require_once('../../config/config.inc.php');

header('Content-Type: application/json');

try {
    // Validate input
    if (!isset($_POST['id']) || !isset($_POST['status']) || !isset($_POST['message'])) {
        throw new Exception('Missing required parameters');
    }

    $id = (int)$_POST['id'];
    $status = ucfirst($_POST['status']); // Convert to capitalized status
    $message = trim($_POST['message']);

    // Validate message
    if (empty($message)) {
        throw new Exception('Notes are required for status changes');
    }

    // Update database
    $sql = "UPDATE job_applicants SET status = :status, message = :message WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':status', $status, PDO::PARAM_STR);
    $stmt->bindParam(':message', $message, PDO::PARAM_STR);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    echo json_encode([
        'success' => true,
        'message' => 'Status updated successfully'
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>