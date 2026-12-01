<?php
$loginaccess2 = $db->prepare("SELECT * FROM `users` WHERE `orgpassword` = ? AND `id`=? ");
$loginaccess2->execute(array($_SESSION['Gpassword'], $_SESSION['GRUID']));
$loginaccess2 = $loginaccess2->fetch();
if ($loginaccess2['id'] == '') {
    logout();
    session_destroy();
    session_unset();
    header("location:" . $sitename . "pages");
}
?>

<!-- Light Theme Desktop Sidebar -->
<div class="left side-menu">
    <div class="sidebar-inner slimscrollleft">
        <div id="sidebar-menu" <?php if(getusers('mainadmin',$_SESSION['GRUID'])=='0') { ?> style="padding-bottom:0px;" <?php } ?>>

            <ul>
                <li class="has_sub">
                    <a href="<?php echo $sitename; ?>" class="waves-effect subdrop" <?php if($menu==1) { ?>style="font-weight:bold;color:#4e73df;" <?php } ?>>
                        <i class="fas fa-home" <?php if($menu==1) { ?>style="font-weight:bold;color:#4e73df;" <?php } ?>></i> <span> Dashboard</span> </a>
                </li>
                
                <?php if ($_SESSION['usertype']=='admin') { ?>
                    <li class="has_sub">
                        <a href="<?php echo $sitename; ?>master/subusers.htm" class="waves-effect subdrop" <?php if($menu==116) { ?>style="font-weight:bold;color:#4e73df;" <?php } ?>>
                            <i class="fas fa-user-cog"></i><span> Subadmins</span> </a>
                    </li>
                     <!-- Office Staffs Menu -->
                    <li class="has_sub">
                        <a href="<?php echo $sitename; ?>master/view_admin_staff.htm" class="waves-effect subdrop" <?php if($menu==117) { ?>style="font-weight:bold;color:#4e73df;" <?php } ?>>
                            <i class="fas fa-users-cog"></i><span> Office Staffs</span> </a>
                    </li>
                <?php } elseif ($_SESSION['usertype']=='subadmin') { ?>
                    <li class="has_sub">
                        <a href="<?php echo $sitename; ?>master/viewstaffs.htm" class="waves-effect subdrop" <?php if($menu==115) { ?>style="font-weight:bold;color:#4e73df;" <?php } ?>>
                            <i class="fas fa-users"></i><span> Staffs</span> </a>
                    </li>
                    <li class="has_sub">
                        <a href="#" class="waves-effect subdrop">
                            <i class="fas fa-cogs"></i><span> Service List</span> <span class="menu-arrow"></span></a>
                        <ul class="list-unstyled">
                            <li class="has_sub">
                                <a href="<?php echo $sitename; ?>master/income.htm" class="waves-effect subdrop" <?php if($menu==2) { ?>style="font-weight:bold;color:#4e73df;" <?php } ?>><i class="fas fa-money-bill-wave"></i> Income</a>
                            </li>
                            <li class="has_sub">
                                <a href="<?php echo $sitename; ?>master/staff_income.htm" class="waves-effect subdrop" <?php if($menu==2) { ?>style="font-weight:bold;color:#4e73df;" <?php } ?>><i class="fas fa-hand-holding-usd"></i> Staff Income</a>
                            </li>
                            <li class="has_sub">
                                <a href="<?php echo $sitename; ?>master/expenses.htm" class="waves-effect subdrop" <?php if($menu==2) { ?>style="font-weight:bold;color:#4e73df;" <?php } ?>><i class="fas fa-receipt"></i> Expenses</a>
                            </li>
                            <li class="has_sub">
                                <a href="<?php echo $sitename; ?>master/swork.htm" class="waves-effect subdrop" <?php if($menu==2) { ?>style="font-weight:bold;color:#4e73df;" <?php } ?>><i class="fas fa-tasks"></i> Work To Do</a>
                            </li>
                        </ul>
                    </li>
                <?php } ?>
                
                <li class="has_sub">
                    <a href="<?php echo $sitename; ?>logout.php" class="waves-effect subdrop" <?php if($menu==15) { ?>style="font-weight:bold;color:#4e73df;" <?php } ?>>
                        <i class="fas fa-sign-out-alt"></i><span> Logout</span> </a>
                </li>
            </ul>
            <div class="clearfix"></div>
        </div>
        <div class="clearfix"></div>
    </div>
</div>

<!-- Mobile Bottom Navigation (Light Theme) -->
<div class="mobile-bottom-nav">
    <div class="mobile-nav-item <?= $menu==1 ? 'active' : '' ?>">
        <a href="<?= $sitename ?>">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
        </a>
    </div>
    
    <?php if ($_SESSION['usertype']=='admin') { ?>
        <div class="mobile-nav-item <?= $menu==116 ? 'active' : '' ?>">
            <a href="<?= $sitename ?>master/subusers.htm">
                <i class="fas fa-user-cog"></i>
                <span>Subadmins</span>
            </a>
        </div>
          <!-- Office Staffs Mobile Menu -->
        <div class="mobile-nav-item <?= $menu==117 ? 'active' : '' ?>">
            <a href="<?= $sitename ?>master/view_admin_staff.htm">
                <i class="fas fa-users-cog"></i>
                <span>Office Staffs</span>
            </a>
        </div>
        
    <?php } elseif ($_SESSION['usertype']=='subadmin') { ?>
        <div class="mobile-nav-item <?= $menu==115 ? 'active' : '' ?>">
            <a href="<?= $sitename ?>master/viewstaffs.htm">
                <i class="fas fa-users"></i>
                <span>Staffs</span>
            </a>
        </div>
        
        <div class="mobile-nav-item service-menu <?= in_array($menu, [2]) ? 'active' : '' ?>">
            <a href="javascript:void(0)">
                <i class="fas fa-cogs"></i>
                <span>Services</span>
            </a>
            <div class="service-dropdown">
                <a href="<?= $sitename ?>master/income.htm" class="<?= $menu==2 ? 'active' : '' ?>"><i class="fas fa-money-bill-wave"></i> Income</a>
                <a href="<?= $sitename ?>master/staff_income.htm" class="<?= $menu==2 ? 'active' : '' ?>"><i class="fas fa-hand-holding-usd"></i> Staff Income</a>
                <a href="<?= $sitename ?>master/expenses.htm" class="<?= $menu==2 ? 'active' : '' ?>"><i class="fas fa-receipt"></i> Expenses</a>
                <a href="<?= $sitename ?>master/swork.htm" class="<?= $menu==2 ? 'active' : '' ?>"><i class="fas fa-tasks"></i> Work To Do</a>
            </div>
        </div>
    <?php } ?>
    
    <div class="mobile-nav-item">
        <a href="<?= $sitename ?>logout.php">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</div>

<style>
/* Ensure Font Awesome is loaded */
@import url('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css');

/* Light Theme Desktop Sidebar Styles */
.left.side-menu {
    width: 250px;
    background: #ffffff;
    position: fixed;
    height: 100%;
    z-index: 1000;
    box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
    transition: all 0.3s;
}

.sidebar-inner {
    height: 100%;
    padding: 20px 0;
}

.sidebar-header {
    padding: 0 20px 20px;
    border-bottom: 1px solid #f1f1f1;
    margin-bottom: 10px;
}

.sidebar-header h4 {
    color: #4e73df;
    font-weight: 600;
}

#sidebar-menu ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

#sidebar-menu li a {
    padding: 12px 20px;
    display: block;
    color: #6c757d;
    text-decoration: none;
    font-size: 14px;
    transition: all 0.3s;
    border-left: 3px solid transparent;
}

#sidebar-menu li a:hover {
    color: #4e73df;
    background: #f8f9fa;
    border-left: 3px solid #4e73df;
}

#sidebar-menu li a i {
    margin-right: 10px;
    width: 20px;
    text-align: center;
    color: #adb5bd;
}

#sidebar-menu li a:hover i,
#sidebar-menu li a.active i {
    color: #4e73df;
}

#sidebar-menu ul ul {
    background: #f8f9fa;
}

#sidebar-menu ul ul li a {
    padding: 10px 20px 10px 50px;
    font-size: 13px;
}

#sidebar-menu ul ul li a i {
    margin-right: 8px;
    font-size: 12px;
}

.has_sub .menu-arrow {
    float: right;
    transition: transform 0.3s;
}

.has_sub.active .menu-arrow {
    transform: rotate(90deg);
}

/* Mobile Bottom Navigation Styles */
.mobile-bottom-nav {
    display: flex;
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    height: 60px;
    background: #ffffff;
    box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.1);
    z-index: 1000;
    justify-content: space-around;
    align-items: center;
}

.mobile-nav-item {
    flex: 1;
    text-align: center;
    position: relative;
    height: 100%;
}

.mobile-nav-item a {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    height: 100%;
    color: #666666;
    text-decoration: none;
    font-size: 12px;
    padding: 5px;
    transition: all 0.3s ease;
}

.mobile-nav-item.active a,
.mobile-nav-item a.active {
    color: #4e73df;
}

.mobile-nav-item i {
    font-size: 18px;
    margin-bottom: 3px;
    display: inline-block !important; /* Force display */
    width: 100% !important; /* Ensure full width */
    text-align: center !important; /* Center icon */
}

.service-dropdown {
    position: absolute;
    bottom: 60px;
    left: 50%;
    transform: translateX(-50%);
    background: #ffffff;
    width: 160px;
    border-radius: 5px;
    box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
    padding: 5px 0;
    display: none;
    flex-direction: column;
    z-index: 1001;
}

.service-dropdown a {
    padding: 10px 15px;
    color: #666666;
    font-size: 13px;
    text-align: left;
    display: flex;
    align-items: center;
}

.service-dropdown a i {
    margin-right: 8px;
    font-size: 14px;
    margin-bottom: 0;
    width: auto !important;
    text-align: left !important;
}

.service-dropdown a:hover,
.service-dropdown a.active {
    background: #f5f5f5;
    color: #4e73df;
}

.service-menu:hover .service-dropdown,
.service-menu:focus-within .service-dropdown {
    display: flex;
}

/* Responsive adjustments */
@media only screen and (max-width: 767px) {
    /* Hide desktop sidebar on mobile */
    .left.side-menu {
        display: none;
    }
    
    /* Add padding to prevent content hiding */
    body {
        padding-bottom: 60px !important;
    }
}

@media only screen and (min-width: 768px) {
    /* Hide mobile nav on tablet and desktop */
    .mobile-bottom-nav {
        display: none !important;
    }
    
    body {
        padding-bottom: 0 !important;
    }
}
</style>

<script>
// Ensure Font Awesome is loaded
if (typeof FontAwesome === 'undefined') {
    var faCSS = document.createElement('link');
    faCSS.rel = 'stylesheet';
    faCSS.href = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css';
    document.head.appendChild(faCSS);
}

document.addEventListener('DOMContentLoaded', function() {
    // Toggle service dropdown on mobile
    const serviceMenu = document.querySelector('.service-menu');
    if (serviceMenu) {
        serviceMenu.addEventListener('click', function(e) {
            if (window.innerWidth <= 767) {
                e.preventDefault();
                const dropdown = this.querySelector('.service-dropdown');
                dropdown.style.display = dropdown.style.display === 'flex' ? 'none' : 'flex';
            }
        });
    }

    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 767) {
            const dropdowns = document.querySelectorAll('.service-dropdown');
            dropdowns.forEach(dropdown => {
                if (!dropdown.parentElement.contains(e.target)) {
                    dropdown.style.display = 'none';
                }
            });
        }
    });
    
    // Toggle submenus in desktop sidebar
    const hasSubMenus = document.querySelectorAll('.has_sub > a');
    hasSubMenus.forEach(menu => {
        if (menu.nextElementSibling && menu.nextElementSibling.tagName === 'UL') {
            menu.addEventListener('click', function(e) {
                if (window.innerWidth > 767) {
                    e.preventDefault();
                    const parent = this.parentElement;
                    const submenu = this.nextElementSibling;
                    
                    if (submenu.style.display === 'block') {
                        submenu.style.display = 'none';
                        parent.classList.remove('active');
                    } else {
                        submenu.style.display = 'block';
                        parent.classList.add('active');
                    }
                }
            });
        }
    });
});
</script>