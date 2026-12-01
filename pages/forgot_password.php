<?php include '../config/config.inc.php'; ?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <link rel="shortcut icon" href="<?php echo $fsitename; ?>img/adminlogo.png">
    <link href="<?php echo $sitename; ?>assets/css/bootstrap.min.css" rel="stylesheet" />
    <link href="<?php echo $sitename; ?>assets/css/icons.css" rel="stylesheet" />
    <link href="<?php echo $sitename; ?>assets/css/style.css" rel="stylesheet" />
    <script src="<?php echo $sitename; ?>assets/js/modernizr.min.js"></script>
</head>

<body>
<div class="wrapper-page">
    <div class="card-box">
        <div class="panel-heading">
            <h4 class="text-center">Forgot Password</h4>
            <br>
            <p align="center">
                <img src="<?php echo $sitename; ?>images/logo.jpeg" style="height:100px;">
            </p>
        </div>

        <div class="p-10">
            <form class="form-horizontal m-t-20" method="POST" action="process_forgot_password.php">
                <div class="form-group">
                    <div class="col-12">
                        <label for="email">Enter your registered email address</label>
                        <input class="form-control" type="email" name="email" id="email" placeholder="Email" required>
                    </div>
                </div>

                <div class="form-group text-center m-t-40">
                    <div class="col-12">
                        <button class="btn btn-primary btn-block text-uppercase waves-effect waves-light" type="submit">
                            Send Reset Link
                        </button>
                    </div>
                </div>

                <div class="form-group text-center">
                    <a href="login.php" class="text-decoration-none text-primary">Back to Login</a>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>
