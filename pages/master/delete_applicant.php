<?php
// delete_applicant.htm

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include configuration
require_once('../../config/config.inc.php');

// Set proper headers for JSON response
header('Content-Type: application/json');

// Initialize response
$response = [
    'success' => false,
    'message' => 'Invalid request'
];

try {
    // Check if it's a POST request and has ID
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
        throw new Exception('Invalid request method or missing ID');
    }
    
    $applicantId = (int)$_POST['id'];
    
    // Validate ID
    if ($applicantId <= 0) {
        throw new Exception('Invalid applicant ID');
    }
    
    // First get the resume path
    $sql = "SELECT resume_path FROM job_applicants WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$applicantId]);
    $applicant = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$applicant) {
        throw new Exception('Applicant not found');
    }
    
    // Start transaction
    $db->beginTransaction();
    
    try {
        // Delete from database
        $sql = "DELETE FROM job_applicants WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute([$applicantId]);
        
        // Delete the resume file if exists
        if (!empty($applicant['resume_path']) && file_exists($applicant['resume_path'])) {
            @unlink($applicant['resume_path']);
        }
        
        $db->commit();
        
        $response = [
            'success' => true,
            'message' => 'Applicant deleted successfully'
        ];
    } catch (Exception $e) {
        $db->rollBack();
        throw $e;
    }
} catch (PDOException $e) {
    $response['message'] = 'Database error: ' . $e->getMessage();
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

// Ensure no output before this
echo json_encode($response);
exit;
?>