<?php
// Start session and ensure it works
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include configuration with error handling
$configPath = 'config/config.inc.php';
if (!file_exists($configPath)) {
    die("Configuration file not found");
}
require_once $configPath;

// Verify required variables are set
if (!isset($sitename)) {
    $sitename = '/'; // Default value if not set
}

// Check authentication
if (empty($_SESSION['GRUID'])) {
    header("Location: " . $sitename . "pages/");
    exit();
}

// Initialize variables safely
$message = "";
$userType = $_SESSION['usertype'] ?? '';
$userId = $_SESSION['usertypeid'] ?? '';
$userName = '';

// Process password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change'])) {
    $newPass = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    if (empty($newPass)) {
        $message = "<p style='color:red;'>New password is required.</p>";
    } elseif (strlen($newPass) < 8) {
        $message = "<p style='color:red;'>Password must be at least 8 characters long.</p>";
    } elseif ($newPass !== $confirmPass) {
        $message = "<p style='color:red;'>New passwords do not match.</p>";
    } else {
        try {
            // Verify database connection
            if (!isset($db) || !($db instanceof PDO)) {
                throw new Exception("Database connection not established");
            }

            // Update password in users table for all user types
            $update = $db->prepare("UPDATE users SET orgpassword = ?, val2 = ? WHERE type = ? AND typeid = ?");
            $update->execute([$newPass, md5($newPass), $userType, $userId]);
            
            if ($update->rowCount() > 0) {
                $message = "<p style='color:green;'>Password changed successfully.</p>";
            } else {
                $message = "<p style='color:red;'>Failed to update password. User not found.</p>";
            }
        } catch (PDOException $e) {
            error_log("Database error: " . $e->getMessage()); 
            $message = "<p style='color:red;'>A system error occurred. Please try again later.</p>";
        } catch (Exception $e) {
            error_log("General error: " . $e->getMessage());
            $message = "<p style='color:red;'>An error occurred. Please try again.</p>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password</title>
    <style>
        body {
            background: #f3f3f3;
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
        }
        .reset-container {
            width: 90%;
            max-width: 400px;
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
            transition: background 0.3s;
        }
        .reset-container button:hover {
            background: #083963;
        }
        .message {
            margin-top: 15px;
            font-weight: 600;
        }
        .password-strength {
            margin-top: 5px;
            font-size: 12px;
            color: #666;
        }
        @media (max-width: 480px) {
            .reset-container {
                width: 95%;
                padding: 20px;
            }
        }
    </style>
    <script>
        function checkPasswordStrength() {
            const password = document.querySelector('input[name="new_password"]').value;
            const strengthText = document.getElementById('password-strength');
            
            if (password.length === 0) {
                strengthText.textContent = '';
                return;
            }
            
            if (password.length < 8) {
                strengthText.textContent = 'Weak (minimum 8 characters)';
                strengthText.style.color = 'red';
            } else if (!/[A-Z]/.test(password) || !/[0-9]/.test(password) || !/[^A-Za-z0-9]/.test(password)) {
                strengthText.textContent = 'Medium (add uppercase, numbers, or symbols)';
                strengthText.style.color = 'orange';
            } else {
                strengthText.textContent = 'Strong';
                strengthText.style.color = 'green';
            }
        }
    </script>
</head>
<body>
    <div class="reset-container">
        <p align="center"><img src="<?php echo $sitename; ?>images/logo.jpeg" style="height:100px;"></p>
        <h2>Change Password</h2>
        
        <?php if (!empty($message)) echo "<div class='message'>{$message}</div>"; ?>

        <form method="POST" action="">
            <input type="password" name="new_password" placeholder="New Password (min 8 characters)" required 
                   onkeyup="checkPasswordStrength()">
            <div id="password-strength" class="password-strength"></div>
            <input type="password" name="confirm_password" placeholder="Confirm New Password" required>
            <button type="submit" name="change">Change Password</button>
        </form>
    </div>
</body>
</html>