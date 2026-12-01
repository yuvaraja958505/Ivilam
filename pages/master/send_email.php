<?php
include ('../../config/config.inc.php');

// Verify database connection
if (!isset($db)) {
    http_response_code(500);
    die('Database connection not available');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $applicantId = $_POST['id'];
    $subject = $_POST['subject'];
    $message = $_POST['message'];
    $sentBy = 'HR'; // You can modify this to get the actual sender from session

    try {
        // Begin transaction
        $db->beginTransaction();

        // Get applicant's email and name from database
        $statement = $db->prepare("SELECT emailid, name FROM job_applicants WHERE id = ?");
        $statement->execute([$applicantId]);
        $applicant = $statement->fetch(PDO::FETCH_ASSOC);

        if ($applicant) {
            $to = $applicant['emailid'];
            $applicantName = $applicant['name'];
            
            // Replace $name placeholder in subject and message
            $processedSubject = str_replace('$name', $applicantName, $subject);
            $processedMessage = str_replace('$name', $applicantName, $message);
            
            $headers = "From: HR Ivilam <hr@ivilam.com>\r\n";    
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

            if (mail($to, $processedSubject, $processedMessage, $headers)) {
                // Store email in history
                $insertStmt = $db->prepare("INSERT INTO applicant_email_history 
                                          (applicant_id, applicant_name, applicant_email, email_subject, email_content, sent_by) 
                                          VALUES (?, ?, ?, ?, ?, ?)");
                $insertStmt->execute([
                    $applicantId,
                    $applicantName,
                    $to,
                    $processedSubject,
                    $processedMessage,
                    $sentBy
                ]);
                
                $db->commit();
                echo 'success';
            } else {
                $db->rollBack();
                http_response_code(500);
                echo 'Failed to send email';
            }
        } else {
            http_response_code(404);
            echo 'Applicant not found';
        }
    } catch (PDOException $e) {
        $db->rollBack();
        http_response_code(500);
        echo 'Database error: ' . $e->getMessage();
    }
}
?>