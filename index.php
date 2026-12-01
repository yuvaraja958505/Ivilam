<?php
$dynamic = '1';
$menu = '1';
$index='1';
include ('config/config.inc.php');


include ('require/header.php');
//print_r($_SESSION);
$_SESSION['mobileno']='';
unset($_SESSION['mobileno']);

if($_SESSION['highrisk']!='unshow' && isset($_SESSION['doctorid']))
{
  $_SESSION['highrisk']='show';  
}
$suid=$_SESSION['usertypeid'];
if(isset($_REQUEST['login']))
{
@extract($_REQUEST);
global $db;
 if(isset($_FILES["image"]) && $_FILES["image"]["error"] == 0)
    {
        $allowed = array("jpg" => "image/jpg", "jpeg" => "image/jpeg", "gif" => "image/gif", "png" => "image/png");
        $filetype = $_FILES["image"]["type"];
        $filesize = $_FILES["image"]["size"];
        $ext = pathinfo($filename1, PATHINFO_EXTENSION);
        if(!array_key_exists($ext, $allowed)) die("Error: Please select a valid file format.");
        $maxsize = 5 * 1024 * 1024;
        if($filesize > $maxsize) die("Error: File size is larger than the allowed limit.");
        if(in_array($filetype, $allowed))
        {
                move_uploaded_file($_FILES["image"]["tmp_name"], $filename1 . "../../images/attendence/" . $filename1);
                echo "Your file was uploaded successfully.";

    
        } 
        else
        {
            echo "Error: There was a problem uploading your file. Please try again."; 
        }
    } 
    else {
        $filename1 = $pimage;
    }
    


$resa = $db->prepare("INSERT INTO attendence (staffid,login,login_photo) VALUES(?,?,?)");
$resa->execute(array($suid,date('h:i a'),$filename1));
$msgs = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Login Successfully</h4></div>';
}
if(isset($_REQUEST['logout']))
{
@extract($_REQUEST);
global $db;

 if(isset($_FILES["image1"]) && $_FILES["image"]["error"] == 0)
    {
        $allowed = array("jpg" => "image/jpg", "jpeg" => "image/jpeg", "gif" => "image/gif", "png" => "image/png");
        $filename1 = time().$_FILES["image1"]["name"];
        $filetype = $_FILES["image1"]["type"];
        $filesize = $_FILES["image1"]["size"];
        $ext = pathinfo($filename1, PATHINFO_EXTENSION);
        if(!array_key_exists($ext, $allowed)) die("Error: Please select a valid file format.");
        $maxsize = 5 * 1024 * 1024;
        if($filesize > $maxsize) die("Error: File size is larger than the allowed limit.");
        if(in_array($filetype, $allowed))
        {
                move_uploaded_file($_FILES["image1"]["tmp_name"], $filename1 . "../../images/attendence/" . $filename1);
                echo "Your file was uploaded successfully.";
    
        } 
        else
        {
            echo "Error: There was a problem uploading your file. Please try again."; 
        }
    } 
    else {
        $filename1 = $pimage;
    }
    
    
$resa = $db->prepare("UPDATE attendence SET `logout`=?,`logout_photo`=? WHERE date(`date`)=? AND `staffid`=? ");
$resa->execute(array(date('h:i a'),$filename1,date('Y-m-d'),$suid));
$msgs = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Logout Successfully</h4></div>';
}
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style type="text/css">
    .widget-bg-color-icon .bg-icon {
         height: 50px;
    width: 50px;
    }
    .widget-bg-color-icon .bg-icon i
    {
        line-height: 55px;
    }
    .content-page>.content {
    margin-bottom: 60px;
    margin-top: 70px;
    min-height: 300px;
    padding: 20px 10px 0 29px;
}
</style>
<style>
    .ib-h {
        color: #fff;
    }

    .outer-cont {
        background-color: #ffbbbb;
    }

    .outer-cont-2 {
        background-color: #ddd !important;
    }

    .outer-cont-3 {
        background-color: rgb(129, 250, 250) !important;
    }

    .inner-cont {
      //  background-color: #ffbbbb !important;
    }

    .inner-cont-2 {
        background-color: #ddd !important;
    }

    .inner-cont-3 {
        background-color: rgb(129, 250, 250) !important;
    }



    .outer-box {
       width: 40%;
        /*  height: 200px; */
        background-color: #ffbbbb;
        /* Background color for the outer box */
            /* border: 1px solid #ddd; */
        /* Border for the outer box */
        border-radius: 10px;
        /* Rounded corners */
        padding: 10px 25px;
        box-shadow: 0 0 10px 2px black;
        /* Black shadow for the outer box */
        margin: 20px;
        position: relative;
        /* Position relative to create a context for the inner box */
    }

    .inner-box {
        background-color: #333;
        border-radius: 10px;
        box-shadow: 0 0 10px black;
        position: absolute;
        top: -10px;
        left: -30px;
        margin: -10px;
        min-width: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 50px;
    }

@media (max-width: 768px) {
    .outer-box {
        width: 100%;
        margin: 10px 0;
    }

    .inner-box {
        top: -5px; /* Slightly adjust position */
        left: -15px; /* Keep it aligned but reduce offset */
        min-width: 50px; /* Maintain visibility */
        min-height: 40px; /* Reduce height for mobile */
    }

    .inner-box h2 {
        font-size: 20px; /* Slightly reduce font size for better fit */
    }
}


    #wrapper.enlarged .content-page {
    margin-left: 100px;
}
</style>


<!-- ============================================================== -->
<!-- Start right Content here -->
<!-- ============================================================== -->
<div class="content-page">
    <!-- Start content -->
    <div class="content">
         <form method="post" autocomplete="off" enctype="multipart/form-data" action="">
                    
        <div class="container-fluid">
            <!-- Page-Title -->
      
            <div class="row">
                <div class="col-sm-12">
                <h4 class="page-title">Dashboard</h4>
                    <p class="text-muted page-title-alt">Welcome to <?php echo getusers('name',$_SESSION['GRUID']); ?>!</p>
                </div>
            </div>
            <?php echo $msgs; ?>

              </div>

            <br>
<?php
if($_SESSION['usertype']=='superadmin') {  ?>
    <div class="row">
        <div class="col-md-12">
            <div class="outer-box outer-cont" style="background:#de3c15;">
                <a href="<?php echo $sitename; ?>master/masteradmin.htm">
                    <h2 class="ob-h" style="font-size:24px; color: white;">Master Admins</h2>
                </a>
                <div class="inner-box inner-cont" style="background-color:#de3c15;">
                    <h2 class="ib-h" style=" color: white; font-size: 24px;">1</h2>
                </div>
            </div>
        </div>

        <div class="col-md-12">
            <div class="outer-box outer-cont" style="background:#de3c15;">
                <a href="<?php echo $sitename; ?>master/companydocs/viewCompanyDocuments.htm">
                    <h2 class="ob-h" style="font-size:24px; color: white;">Company Documents</h2>
                </a>
                <div class="inner-box inner-cont" style="background-color:#de3c15;">
                    <h2 class="ib-h" style=" color: white; font-size: 24px;">2</h2>
                </div>
            </div>
        </div>
        
        <div class="col-md-12">
            <div class="outer-box outer-cont" style="background:#de3c15;">
                <a href="<?php echo $sitename; ?>master/viewJobApplications.htm">
                    <h2 class="ob-h" style="font-size:24px; color: white;">Job Applicants</h2>
                </a>
                <div class="inner-box inner-cont" style="background-color:#de3c15;">
                    <h2 class="ib-h" style=" color: white; font-size: 24px;">3</h2>
                </div>
            </div>
        </div>
        
   


        
        
    </div>
<?php } ?>


<?php

             if($_SESSION['usertype']=='admin') {  ?>
					 	<div class="row">
       <div class="col-md-12">
            <div class="outer-box outer-cont" style="background:#de3c15;">
        <a href="<?php echo $sitename; ?>master/subusers.htm"><h2 class="ob-h" style="font-size:24px; color: white;">Subadmins</h2></a>
        <div class="inner-box inner-cont" style="background-color:#de3c15;">
            <h2 class="ib-h" style=" color: white; font-size: 24px;">1</h2>
        </div>
    </div>


 
         <div class="outer-box outer-cont" style="background:#0d6efd;margin-top: 30px;">
            <a href="<?php echo $sitename; ?>master/generalmaster/general_master.htm">
                <h2 class="ob-h" style="font-size:24px; color: white;">General Master</h2>
            </a>
            <div class="inner-box inner-cont" style="background-color:#0d6efd;">
                <h2 class="ib-h" style="color: white; font-size: 24px;">2</h2>
            </div>
        </div>
             
        <div class="outer-box outer-cont" style="background:#237619;margin-top: 30px;">
            <a href="<?php echo $sitename; ?>master/accountsmaster.htm">
                <h2 class="ob-h" style="font-size:24px; color: white;">Accounts</h2>
            </a>
            <div class="inner-box inner-cont" style="background-color:#237619;">
                <h2 class="ib-h" style="color: white; font-size: 24px;">3</h2>
            </div>
        </div>
         <div class="outer-box outer-cont" style="background:#611390;margin-top: 30px;">
            <a href="<?php echo $sitename; ?>master/attendancemaster.htm">
                <h2 class="ob-h" style="font-size:24px; color: white;">Attendance Masters</h2>
            </a>
            <div class="inner-box inner-cont" style="background-color:#611390;">
                <h2 class="ib-h" style="color: white; font-size: 24px;">4</h2>
            </div>
        </div>
        
        <div class="outer-box outer-cont" style="background:#625670;margin-top: 30px;">
            <a href="<?php echo $sitename; ?>master/travel_application.htm">
                <h2 class="ob-h" style="font-size:24px; color: white;">Travel Application</h2>
            </a>
            <div class="inner-box inner-cont" style="background-color:#625670;">
                <h2 class="ib-h" style="color: white; font-size: 24px;">5</h2>
            </div>
        </div>

        <div class="outer-box outer-cont" style="background:#0d6efd;margin-top: 30px;">

            <a href="<?php echo $sitename; ?>master/customers.htm">
                <h2 class="ob-h" style="font-size:24px; color: white;">Customers</h2>
            </a>
            <div class="inner-box inner-cont" style="background-color:#0d6efd;">
                <h2 class="ib-h" style="color: white; font-size: 24px;">6</h2>
            </div>
        </div>
        
        <div class="outer-box outer-cont" style="background:#237619;margin-top: 30px;">
            <a href="<?php echo $sitename; ?>master/worktodo.htm">
                <h2 class="ob-h" style="font-size:24px; color: white;">Work To Do</h2>
            </a>
            <div class="inner-box inner-cont" style="background-color:#237619;">
                <h2 class="ib-h" style="color: white; font-size: 24px;">7</h2>
            </div>
        </div>
        <div class="outer-box outer-cont" style="background:#fd7e14;margin-top: 30px;">
            <a href="<?php echo $sitename; ?>master/telecalling.htm">
                <h2 class="ob-h" style="font-size:24px; color: white;">Telecalling</h2>
            </a>
            <div class="inner-box inner-cont" style="background-color:#fd7e14;">
                <h2 class="ib-h" style="color: white; font-size: 24px;">8</h2>
            </div>
        </div>
        
        
          <div class="outer-box outer-cont" style="background:#0d6efd;margin-top: 30px;">
            <a href="<?php echo $sitename; ?>master/chitList.htm">
                <h2 class="ob-h" style="font-size:24px; color: white;">Chit Data</h2>
            </a>
            <div class="inner-box inner-cont" style="background-color:#0d6efd;">
                <h2 class="ib-h" style="color: white; font-size: 24px;">9</h2>
            </div>
        </div>
        <div class="outer-box outer-cont" style="background:#132257; margin-top: 30px; border: 1px solid #FFD700;">
            <a href="https://gold-marten-380480.hostingersite.com/" target="_blank" rel="noopener noreferrer">
                <h2 class="ob-h" style="font-size:24px; color: #FFD700;"><i class="fa fa-download"></i> File Download</h2>
            </a>
            <div class="inner-box inner-cont" style="background-color:#FFD700;">
                <h2 class="ib-h" style="color: #132257; font-size: 24px;">10</h2>
            </div>
        </div>
        
</div>    
       
       


</div>
		
	<?php } if($_SESSION['usertype']=='subadmin') {  ?>


               
                                <div class="row">
       <div class="col-md-12">
        
        <div class="outer-box outer-cont" style="background:#0d6efd;margin-top: 30px;">
            <a href="<?php echo $sitename; ?>master/attendancemaster.htm">
                <h2 class="ob-h" style="font-size:24px; color: white;">Attendance Masters</h2>
            </a>
            <div class="inner-box inner-cont" style="background-color:#0b5ed7;">
                <h2 class="ib-h" style="color: white; font-size: 24px;">1</h2>
            </div>
        </div>


         <div class="outer-box outer-cont" style="background:#237619;margin-top: 30px;">
            <a href="<?php echo $sitename; ?>master/accountsmaster.htm">
                <h2 class="ob-h" style="font-size:24px; color: white;">Accounts</h2>
            </a>
            <div class="inner-box inner-cont" style="background-color:#237619;">
                <h2 class="ib-h" style="color: white; font-size: 24px;">2</h2>
            </div>
        </div>
        
         <div class="outer-box outer-cont" style="background:#0d6efd;margin-top: 30px;">

            <a href="<?php echo $sitename; ?>master/customers.htm">
                <h2 class="ob-h" style="font-size:24px; color: white;">Customers</h2>
            </a>
            <div class="inner-box inner-cont" style="background-color:#0d6efd;">
                <h2 class="ib-h" style="color: white; font-size: 24px;">3</h2>
            </div>
        </div>
         <div class="outer-box outer-cont" style="background:#625670;margin-top: 30px;">
            <a href="<?php echo $sitename; ?>master/travel_application.htm">
                <h2 class="ob-h" style="font-size:24px; color: white;">Travel Application</h2>
            </a>
            <div class="inner-box inner-cont" style="background-color:#625670;">
                <h2 class="ib-h" style="color: white; font-size: 24px;">5</h2>
            </div>
        </div>
        <div class="outer-box outer-cont" style="background:#0d6efd;margin-top: 30px;">
            <a href="<?php echo $sitename; ?>master/chitList.htm">
                <h2 class="ob-h" style="font-size:24px; color: white;">Chit Data</h2>
            </a>
            <div class="inner-box inner-cont" style="background-color:#0d6efd;">
                <h2 class="ib-h" style="color: white; font-size: 24px;">4</h2>
            </div>
        </div>
        
        <div class="outer-box outer-cont" style="background:#237619;margin-top: 30px;">
            <a href="<?php echo $sitename; ?>master/worktodo.htm">
                <h2 class="ob-h" style="font-size:24px; color: white;">Work To Do</h2>
            </a>
            <div class="inner-box inner-cont" style="background-color:#237619;">
                <h2 class="ib-h" style="color: white; font-size: 24px;">5</h2>
            </div>
        </div>
</div>




<?php } if($_SESSION['usertype']=='subuser')  { 
$usid=$_SESSION['usertypeid'];
$link1 = FETCH_all("SELECT SUM(point) AS totsale FROM income WHERE usertype='subuser' AND userid=?", $usid);
$tocount=" - ".$link1['totsale']." Points";
?>

<div class="row">
    <div class="col-md-12">

        <div class="outer-box outer-cont" style="background:#0d6efd;margin-top: 30px;">
            <a href="<?php echo $sitename; ?>master/sattendance.htm">
                <h2 class="ob-h" style="font-size:24px; color: white;">Attendance</h2>
            </a>
            <div class="inner-box inner-cont" style="background-color:#0b5ed7;">
                <h2 class="ib-h" style="color: white; font-size: 24px;">1</h2>
            </div>
        </div>
        
          <div class="outer-box outer-cont" style="background:#0d6efd;margin-top: 30px;">

            <a href="<?php echo $sitename; ?>master/customers.htm">
                <h2 class="ob-h" style="font-size:24px; color: white;">Customers</h2>
            </a>
            <div class="inner-box inner-cont" style="background-color:#0d6efd;">
                <h2 class="ib-h" style="color: white; font-size: 24px;">2</h2>
            </div>
        </div>
        
         <div class="outer-box outer-cont" style="background:#237619;margin-top: 30px;">
            <a href="<?php echo $sitename; ?>master/accountsmaster.htm">
                <h2 class="ob-h" style="font-size:24px; color: white;">Accounts</h2>
            </a>
            <div class="inner-box inner-cont" style="background-color:#237619;">
                <h2 class="ib-h" style="color: white; font-size: 24px;">3</h2>
            </div>
        </div>
        <div class="outer-box outer-cont" style="background:#0d6efd;margin-top: 30px;">
            <a href="<?php echo $sitename; ?>master/chitList.htm">
                <h2 class="ob-h" style="font-size:24px; color: white;">Chit Data</h2>
            </a>
            <div class="inner-box inner-cont" style="background-color:#0d6efd;">
                <h2 class="ib-h" style="color: white; font-size: 24px;">4</h2>
            </div>
        </div>

        <div class="outer-box outer-cont" style="background:#237619;margin-top: 30px;">
            <a href="<?php echo $sitename; ?>master/worktodo.htm">
                <h2 class="ob-h" style="font-size:24px; color: white;">Work To Do</h2>
            </a>
            <div class="inner-box inner-cont" style="background-color:#237619;">
                <h2 class="ib-h" style="color: white; font-size: 24px;">5</h2>
            </div>
        </div>
    
    </div>
</div>

<?php } ?>
</div>

		
	</form>
<br>

<?php include 'require/footer.php'; ?>   
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
                                            
<script type="text/javascript">

    function delrec(elem, id) {
        if (confirm("Are you sure want to delete this Details?")) {
            $(elem).parent().remove();
            window.location.href = "<?php echo $sitename; ?>master/<?php echo $_REQUEST['pid']; ?>/editproduct.htm?delid=" + id;
        }
    }

    function delrec1(elem, id) {
        if (confirm("Are you sure want to delete this Details?")) {
            $(elem).parent().remove();
            window.location.href = "<?php echo $sitename; ?>master/<?php echo $_REQUEST['pid']; ?>/editproduct.htm?delid1=" + id;
        }
    }
   function delrec2(elem, id) {
        if (confirm("Are you sure want to delete this Details?")) {
            $(elem).parent().remove();
            window.location.href = "<?php echo $sitename; ?>master/<?php echo $_REQUEST['pid']; ?>/editproduct.htm?delid1=" + id;
        }
    }

    $(document).ready(function (e) {

        $('#add_task').click(function () {


            var data = $('#firsttasktr').clone();
            var rem_td = $('<td />').html('<i class="fa fa-trash fa-2x" style="color:#F00;cursor:pointer;"></i>').click(function () {
                if (confirm("Do you want to delete the Details?")) {
                    $(this).parent().remove();
                    re_assing_serial();

                }
            });
            $(data).attr('id', '').show().append(rem_td);
            $(data).find('td').each(function (e) {
                $(this).find('input[name="unit[]"]').val('');
                $(this).find('input[name="price[]"]').val('');
                $(this).find('input[name="sprice[]"]').val('');
            });
            data = $(data);
            $('#task_table tbody').append(data);
             var tbl = $('#task_table tbody');
              tbl.find('tr').each(function () {
        $(this).find('input[type=text]').bind("keyup", function () {
            calculateSum();
        });
            
 });
            re_assing_serial();

        });

     $('#add_task1').click(function () {


            var data = $('#firsttasktr1').clone();
            var rem_td = $('<td />').html('<i class="fa fa-trash fa-2x" style="color:#F00;cursor:pointer;"></i>').click(function () {
                if (confirm("Do you want to delete the Details?")) {
                    $(this).parent().remove();
                    re_assing_serial1();

                }
            });
            $(data).attr('id', '').show().append(rem_td);
            $(data).find('td').each(function (e) {
                $(this).find('input[name="addon[]"]').val('');
                $(this).find('input[name="addonprice[]"]').val('');
            });
            data = $(data);
            $('#task_table1 tbody').append(data);
             var tbl = $('#task_table1 tbody');
              tbl.find('tr').each(function () {
        $(this).find('input[type=text]').bind("keyup", function () {
            calculateSum();
        });
            
 });
            re_assing_serial1();

        });

 $('#add_task2').click(function () {


            var data = $('#firsttasktr2').clone();
            var rem_td = $('<td />').html('<i class="fa fa-trash fa-2x" style="color:#F00;cursor:pointer;"></i>').click(function () {
                if (confirm("Do you want to delete the Details?")) {
                    $(this).parent().remove();
                    re_assing_serial1();

                }
            });
            $(data).attr('id', '').show().append(rem_td);
            $(data).find('td').each(function (e) {
                $(this).find('input[name="addon[]"]').val('');
                $(this).find('input[name="addonprice[]"]').val('');
            });
            data = $(data);
            $('#task_table2 tbody').append(data);
             var tbl = $('#task_table2 tbody');
              tbl.find('tr').each(function () {
        $(this).find('input[type=text]').bind("keyup", function () {
            calculateSum();
        });
            
 });
            re_assing_serial2();

        });



    });

 
    function del_addi(elem) {
        if (confirm("Are you sure want to remove this?")) {
            elem.parent().parent().remove();
            additionalprice();
        }
    }

 function del_addi1(elem) {
        if (confirm("Are you sure want to remove this?")) {
            elem.parent().parent().remove();
            additionalprice();
        }
    }
	
	 function del_addi2(elem) {
        if (confirm("Are you sure want to remove this?")) {
            elem.parent().parent().remove();
            additionalprice();
        }
    }
    function re_assing_serial() {
        $("#task_table tbody tr").not('#firsttasktr').each(function (i, e) {
            //$(this).find('td').eq(0).html(i + 1+1);
        });
        $("#worker_table tbody tr").not('#firstworkertr').each(function (i, e) {
            $(this).find('td').eq(0).html(i + 1);
        });
    }

 function re_assing_serial1() {
        $("#task_table1 tbody tr").not('#firsttasktr1').each(function (i, e) {
            //$(this).find('td').eq(0).html(i + 1+1);
        });
        $("#worker_table1 tbody tr").not('#firstworkertr1').each(function (i, e) {
            $(this).find('td').eq(0).html(i + 1);
        });
    }
	 function re_assing_serial2() {
        $("#task_table2 tbody tr").not('#firsttasktr2').each(function (i, e) {
            //$(this).find('td').eq(0).html(i + 1+1);
        });
        $("#worker_table2 tbody tr").not('#firstworkertr2').each(function (i, e) {
            $(this).find('td').eq(0).html(i + 1);
        });
    }
	
</script>