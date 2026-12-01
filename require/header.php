<?php
session_start();
if ($dynamic == '') {
    include('config/config.inc.php');
}

if ($_SESSION['GRUID'] == '') {
    header("Location:" . $sitename . "pages/");
}

$actual_link = "https://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];

// Fetch current user details
$userType = $_SESSION['usertype'] ?? '';
$userName = getusers('name', $_SESSION['GRUID'] ?? '');
$baseURL  = $sitename ?? '';

// Common fullscreen button HTML
function fullscreenButton() {
    return '
        <li class="list-inline-item notification-list">
            <a class="nav-link waves-light waves-effect" href="#" id="btn-fullscreen">
                <i class="dripicons-expand noti-icon" style="color:#fff; font-size:20px;"></i>
            </a>
        </li>';
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="">
    <meta name="author" content="Coderthemes">
    <link rel="shortcut icon" href="<?php echo $fsitename; ?>img/adminlogo.png">
    <title>IVILAM HRM</title>

    <!-- DataTables -->
    <link href="<?php echo $sitename; ?>plugins/datatables/dataTables.bootstrap4.min.css" rel="stylesheet" type="text/css" />
    <link href="<?php echo $sitename; ?>plugins/datatables/buttons.bootstrap4.min.css" rel="stylesheet" type="text/css" />
    <!-- Responsive datatable examples -->
    <link href="<?php echo $sitename; ?>plugins/datatables/responsive.bootstrap4.min.css" rel="stylesheet" type="text/css" />
    <!-- Multi Item Selection examples -->
    <link href="<?php echo $sitename; ?>plugins/datatables/select.bootstrap4.min.css" rel="stylesheet" type="text/css" />
    <link href="<?php echo $sitename; ?>plugins/bootstrap-datepicker/css/bootstrap-datepicker.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css?family=Lato:300,400&display=swap" rel="stylesheet">

    <link href="<?php echo $sitename; ?>assets/css/bootstrap.min.css" rel="stylesheet" type="text/css" />
    <link href="<?php echo $sitename; ?>assets/css/icons.css" rel="stylesheet" type="text/css" />
    <link href="<?php echo $sitename; ?>assets/css/style.css" rel="stylesheet" type="text/css" />
    <link href="<?php echo $sitename; ?>plugins/timepicker/bootstrap-timepicker.min.css" rel="stylesheet">  
    <script src="<?php echo $sitename; ?>assets/js/modernizr.min.js"></script>

<style>
html, body {
    height: 100%;
    overflow: hidden;
    margin: 0;
    padding: 0;
}

#wrapper {
    min-height: 100%;
    overflow-y: scroll;
    -ms-overflow-style: none;
    scrollbar-width: none;
}

#wrapper::-webkit-scrollbar {
    display: none;
}

.dropdown-menu {
    min-width: 220px;
    padding: 10px 0;
    border-radius: 8px;
    box-shadow: 0 8px 16px rgba(0,0,0,0.15);
    background-color: #222;
}

.dropdown-menu .dropdown-item {
    padding: 12px 20px;
    color: #fff;
    font-size: 15px;
    transition: all 0.3s ease;
}

.dropdown-menu .dropdown-item:hover {
    background-color: #444;
    color: #f1c40f;
}

.nav-user.ltf {
    font-weight: bold;
    color: #fff;
    font-size: 16px;
}

.dropdown-toggle::after {
    display: none;
}

/* Mobile Optimizations */
@media only screen and (max-width: 600px) {
    body, html {
        margin: 0 !important;
        padding: 0 !important;
        height: 100%;
        overflow-x: hidden;
    }

    #wrapper {
        margin-top: 0 !important;
        padding-top: 0 !important;
    }

    .topbar {
        margin: 0 !important;
    }

    .navbar-custom {
        padding: 0 10px !important;
        height: 60px !important;
        margin: 0 !important;
    }

    .navbar-custom img {
        height: 40px !important;
    }

    #btn-fullscreen {
        display: none;
    }

    .text-center span {
        display: none;
    }
    
    .text-center {
        font-size: 16px !important;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 180px;
        margin-left: 0;
        text-align: left;
        flex-grow: 1;
        padding-left: 15px;
    }
    
    .nav-user.dropdown-toggle {
        padding: 0;
    }
    
    .nav-user.dropdown-toggle span {
        display: none;
    }
    
    .notification-list {
        margin-left: 0 !important;
    }
    
    .rounded-circle {
        width: 36px !important;
        height: 36px !important;
    }
}

/* Desktop Styles */
@media only screen and (min-width: 601px) {
    .text-center {
        flex-grow: 1;
        text-align: center;
        padding-left: 0;
    }
}

body {
    font-family:'Lato', sans-serif;
}
.alert-success {
    background-color: #194376;
    border-color: #3191e9;
    color: #fff;
}
.panel-info {
    border-color: #194376;
}
.panel-info>.panel-heading {
    color: #fff;
    background-color: #194376;
    border-color: #bce8f1;
}
.btn-default, .btn-default:hover, .btn-default:focus, .btn-default:active, .btn-default.active, .btn-default.focus, .btn-default:active, .btn-default:focus, .btn-default:hover, .open>.dropdown-toggle.btn-default {
    background-color: #194376 !important;
    border: 1px solid #194376 !important;
}
a {
    color: #194376;
    text-decoration: none;
    background-color: transparent;
    font-weight:600;
    -webkit-text-decoration-skip: objects;
}
.text-custom {
    color: #194376 !important;
}
.btn-primary, .btn-primary:hover, .btn-primary:focus, .btn-primary:active, .btn-primary.active, .btn-primary.focus, .btn-primary:active, .btn-primary:focus, .btn-primary:hover, .open>.dropdown-toggle.btn-primary {
    background-color: #194376 !important;
    border: 1px solid #194376 !important;
}
.btn-primary, .btn-success, .btn-default, .btn-info, .btn-warning, .btn-danger, .btn-inverse, .btn-purple, .btn-pink {
    color: #ffffff !important;
}
.btn-success, .btn-success:hover, .btn-success:focus, .btn-success:active, .btn-success.active, .btn-success.focus, .btn-success:active, .btn-success:focus, .btn-success:hover, .open>.dropdown-toggle.btn-success {
    background-color: #194376 !important;
    border: 1px solid #194376 !important;
}
.pagination>.active>a, .pagination>.active>span, .pagination>.active>a:hover, .pagination>.active>span:hover, .pagination>.active>a:focus, .pagination>.active>span:focus, .page-item.active .page-link {
    background-color: #194376;
    border-color: #194376;
}
body select option { 
    zoom: 1.2;
}    
</style>
</head>

<body class="widescreen fixed-left-void" style="color:#000;" onload="startTime();">
    <div id="wrapper" class="forced enlarged">
        <!-- Top Bar Start -->
        <div class="topbar">
            <nav class="navbar-custom" style="background-color:#194376; display:flex; align-items:center; justify-content:space-between; padding: 0 20px; height:70px;">

                <!-- Left: Logo -->
                <div class="d-flex align-items-center">
                    <?php
                    if ($_SESSION['usertype'] == 'admin') { 
                        if (getmasteradmin('logo', $_SESSION['usertypeid']) != '') { ?>
                            <img src="<?php echo $sitename; ?>images/masterlogo/<?php echo getmasteradmin('logo', $_SESSION['usertypeid']); ?>" style="height:50px;">
                        <?php }
                    }
                    elseif ($_SESSION['usertype'] == 'subadmin') { 
                        if (getmasteradmin('logo', getsubadmin('masterid', $_SESSION['usertypeid'])) != '') { ?>
                            <img src="<?php echo $sitename; ?>images/masterlogo/<?php echo getmasteradmin('logo', getsubadmin('masterid', $_SESSION['usertypeid'])); ?>" style="height:50px;">
                        <?php }
                    }
                    elseif ($_SESSION['usertype'] == 'subuser') { 
                        $staff_photo = getstaff('photo', $_SESSION['usertypeid']);
                        if (!empty($staff_photo) && file_exists("images/staff/" . $staff_photo)) { ?>
                            <img src="<?php echo $sitename; ?>images/staff/<?php echo $staff_photo; ?>" style="height:50px;">
                        <?php }
                    }
                    ?>
                </div>

                <!-- Center: Title -->
                <div class="text-center" style="color:#fff; font-size:20px; font-weight:bold;">
                    <?php
                    if ($_SESSION['usertype'] == 'admin') {
                        $name = htmlspecialchars(getmasteradmin('name', $_SESSION['usertypeid']));
                        echo $name . "<br><span class='d-none d-md-inline' style='font-size:14px; font-weight:normal;'>" . htmlspecialchars(getmasteradmin('address', $_SESSION['usertypeid'])) . "</span>";
                    } elseif ($_SESSION['usertype'] == 'subadmin') {
                        $master_id = getsubadmin('masterid', $_SESSION['usertypeid']);
                        $name = htmlspecialchars(getmasteradmin('name', $master_id));
                        echo $name . "<br><span class='d-none d-md-inline' style='font-size:14px; font-weight:normal;'>" . htmlspecialchars(getmasteradmin('address', $master_id)) . "</span>";
                    } elseif ($_SESSION['usertype'] == 'subuser') {
                        $subadmin_id = getstaff('subadmin', $_SESSION['usertypeid']);
                        $master_id = getsubadmin('masterid', $subadmin_id);
                        $name = htmlspecialchars(getmasteradmin('name', $master_id));
                        echo $name . "<br><span class='d-none d-md-inline' style='font-size:14px; font-weight:normal;'>" . htmlspecialchars(getmasteradmin('address', $master_id)) . "</span>";
                    }
                    ?>
                </div>

                <!-- Right: User Menu -->
                <ul class="list-inline mb-0 d-flex align-items-center" style="margin:0;">
                    <?php if($_SERVER['HTTP_USER_AGENT'] && !preg_match('/(android|iphone|ipod|ipad)/i', $_SERVER['HTTP_USER_AGENT'])) {
                        echo fullscreenButton(); 
                    } ?>

                    <li class="list-inline-item dropdown notification-list">
                        <a class="nav-link dropdown-toggle waves-effect waves-light nav-user d-flex align-items-center" data-toggle="dropdown" href="#" role="button"
                           aria-haspopup="false" aria-expanded="false">
                            <span class="d-none d-md-inline"><?php echo htmlspecialchars($userName); ?></span>
                            <img src="<?php echo $baseURL; ?>uploads/profile_default.png" alt="user" class="rounded-circle"
                                 style="width:32px; height:32px; object-fit:cover;">
                        </a>
                        <div class="dropdown-menu dropdown-menu-right">
                            <?php if ($userType == 'subuser'): ?>
                                <a class="dropdown-item" href="<?php echo $baseURL; ?>download_profile.php" target="_blank">Download Profile</a>
                            <?php endif; ?>
                            <a class="dropdown-item" href="<?php echo $baseURL; ?>generate_id_card.php" target="_blank">Generate ID Card</a>
                            <a class="dropdown-item" href="<?php echo $baseURL; ?>change_password.php">Change Password</a>
                            <a class="dropdown-item" href="<?php echo $baseURL; ?>logout.php">Logout</a>
                        </div>
                    </li>
                </ul>
            </nav>
        </div>
        <!-- Top Bar End -->

        <?php include 'sidebar.php'; ?>
        
        <script>
            function startTime() {
                var today = new Date();
                var h = today.getHours();
                var m = today.getMinutes();
                var s = today.getSeconds();

                m = checkTime(m);
                s = checkTime(s);

                var ampm = h >= 12 ? 'PM' : 'AM';
                h = h % 12;
                h = h ? h : 12;
                m = m < 10 ? m : m;

                var dd = today.getDate();
                var mm = today.getMonth();
                var yyyy = today.getFullYear();

                if (dd < 10) {
                    dd = '0' + dd
                }

                var monthNames = [
                    "Jan", "Feb", "Mar",
                    "Apr", "May", "June", "Jul",
                    "Aug", "Sep", "Oct",
                    "Nov", "Dec"
                ];

                document.getElementById('txt').innerHTML =
                        h + ":" + m + ":" + s + ' ' + ampm + ' | ' + dd + ' - ' + monthNames[mm] + ' - ' + yyyy;
                var t = setTimeout(startTime, 500);
            }

            function checkTime(i) {
                if (i < 10) {
                    i = "0" + i
                }
                return i;
            }
        </script>
</body>
</html>
