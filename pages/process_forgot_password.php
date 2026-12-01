<?php
include '../config/config.inc.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Verify PDO connection
if (!isset($db)) {
    http_response_code(500);
    die('Database connection not available');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    $email = $_POST['email'];

    try {
        // Fetch user by email
        $stmt = $db->prepare("SELECT id, name, emailid FROM users WHERE emailid = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $token = bin2hex(random_bytes(16));
            
            // Update token in users table
            $updateUser = $db->prepare("UPDATE users SET reset_token = ? WHERE id = ?");
            $updateUser->execute([$token, $user['id']]);
            
            // Also update token in staffs table if there's a matching record
            $updateStaff = $db->prepare("UPDATE staffs SET reset_token = ? WHERE emailid = ?");
            $updateStaff->execute([$token, $user['emailid']]);

            $resetLink = $sitename . "pages/reset_password.php?id=" . urlencode($user['id']) . "&token=" . $token;

            $subject = "Password Reset Request";
            $message = "Hello " . htmlspecialchars($user['name']) . ",\n\n";
            $message .= "Click the link below to reset your password:\n$resetLink\n\n";
            $message .= "If you did not request this, you can ignore this email.";

            $headers = "From: hr@ivilam.com\r\n";
            $headers .= "Reply-To: hr@ivilam.com\r\n";
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

            if (mail($user['emailid'], $subject, $message, $headers)) {
                echo 'success 😊';
            } else {
                http_response_code(500);
                echo 'Failed to send email 😔';
            }
        } else {
            http_response_code(404);
            echo 'Email address not found';
        }

    } catch (PDOException $e) {
        http_response_code(500);
        echo 'Database error: ' . $e->getMessage();
    }
} else {
    http_response_code(400);
    echo 'Invalid request';
}
?>