<?php
include '../config/config.inc.php';

ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', '/path/to/php-error.log');

if (!isset($_GET['id']) || !isset($_GET['token'])) {
    die("Invalid link.");
}

$userId = $_GET['id'];
$token = $_GET['token'];
$isValidToken = false;

// Try checking staffs table
$stmtStaff = $db->prepare("SELECT * FROM staffs WHERE id = ? AND reset_token = ?");
$stmtStaff->execute([$userId, $token]);
$staff = $stmtStaff->fetch(PDO::FETCH_ASSOC);

// Try checking users table
$stmtUser = $db->prepare("SELECT * FROM users WHERE id = ? AND reset_token = ?");
$stmtUser->execute([$userId, $token]);
$user = $stmtUser->fetch(PDO::FETCH_ASSOC);



// If valid in either table
if ($user || $staff) {
    $isValidToken = true;
}

if (!$isValidToken) {
    die("Invalid or expired token.");
}

$message = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset'])) {
    $newPass = $_POST['new_password'];
    $confirmPass = $_POST['confirm_password'];

    if ($newPass !== $confirmPass) {
        $message = "<p style='color:red;'>Passwords do not match.</p>";
    } else {
        try {
            $hashedPassword = md5($newPass); // ⚠️ Consider switching to password_hash() for security

            $db->beginTransaction();

            // Update staffs table if match found
            if ($staff) {
                $updateStaff = $db->prepare("UPDATE staffs SET password = ?, reset_token = NULL WHERE id = ?");
                $updateStaff->execute([$newPass, $userId]);
            }

            // Update users table if match found
            if ($user) {
                $updateUser = $db->prepare("UPDATE users SET orgpassword = ?, val2 = ?, reset_token = NULL WHERE id = ?");
                $updateUser->execute([$newPass, $hashedPassword, $userId]);
            }

            $db->commit();
            $message = "<p style='color:green;'>Password updated successfully. <a href='login.php'>Click here to login</a></p>";
        } catch (PDOException $e) {
            $db->rollBack();
            $message = "<p style='color:red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }
}
?>




<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password</title>
    <style>
        body {
            background: #f3f3f3;
            font-family: Arial, sans-serif;
        }
        .reset-container {
            width: 400px;
            margin: 50px auto;
            padding: 30px;
            background: white;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            border-radius: 8px;
            text-align: center;
        }
        .reset-container img {
            width: 100px;
            margin-bottom: 20px;
        }
        .reset-container h2 {
            margin-bottom: 20px;
            color: #333;
        }
        .reset-container input[type="password"] {
            width: 90%;
            padding: 10px;
            margin: 10px 0;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .reset-container button {
            width: 95%;
            padding: 12px;
            background: #0d4d88;
            color: white;
            border: none;
            border-radius: 5px;
            font-weight: bold;
            cursor: pointer;
        }
        .reset-container button:hover {
            background: #083963;
        }
        .message {
            margin-top: 15px;
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <p align="center"><img src="<?php echo $sitename; ?>images/logo.jpeg" style="height:100px;"></p>
        <h2>Reset Password</h2>
        
        <?php if (!empty($message)) echo "<div class='message'>{$message}</div>"; ?>

        <form method="POST" action="">
            <input type="hidden" name="id" value="<?php echo htmlspecialchars($userId); ?>">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

            <input type="password" name="new_password" placeholder="New Password" required>
            <input type="password" name="confirm_password" placeholder="Confirm Password" required>

            <button type="submit" name="reset">Reset Password</button>
        </form>
    </div>
</body>
</html>
