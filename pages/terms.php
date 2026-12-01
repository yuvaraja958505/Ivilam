<?php
include '../config/config.inc.php';

// Fetch the most recent active terms
try {
    $stmt = $db->query("SELECT * FROM terms_and_conditions WHERE status = 'active' ORDER BY id DESC LIMIT 1");
    $terms = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $terms = null;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms and Conditions</title>
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet" type="text/css" />
    <link href="../assets/css/style.css" rel="stylesheet" type="text/css" />
    <style>
        body {
            background-color: #f5f5f5;
            padding-top: 50px;
            padding-bottom: 50px;
        }
        .terms-container {
            max-width: 800px;
            margin: 0 auto;
            background: #fff;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        .terms-content {
            line-height: 1.8;
            color: #444;
            white-space: pre-wrap; /* Maintain formatting if no HTML is used */
        }
        .btn-back {
            margin-top: 30px;
            background-color: #194376;
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 4px;
            text-decoration: none;
            display: inline-block;
        }
        .btn-back:hover {
            opacity: 0.9;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="terms-container">
            <h2 class="text-center mb-4">Terms and Conditions</h2>
            <hr>
            <div class="terms-content">
                <?php if ($terms): ?>
                    <?php echo $terms['content']; ?>
                <?php else: ?>
                    <p class="text-center text-muted">No terms and conditions are currently available.</p>
                <?php endif; ?>
            </div>
            <div class="text-center">
                <a href="login.php" class="btn-back">Back to Login</a>
            </div>
        </div>
    </div>
</body>
</html>
