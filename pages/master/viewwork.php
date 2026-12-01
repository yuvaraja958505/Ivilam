		<?php
$menu = "10";
if (isset($_REQUEST['coid'])) {
    $thispageeditid = 47;
} else {
    $thispageaddid = 47;
}
$franchisee = 'yes';
include ('../../config/config.inc.php');
$dynamic = '1';
//ini_set('display_errors','1');
//error_reporting(E_ALL);
include ('../../require/header.php');
if (isset($_REQUEST['delete']) || isset($_REQUEST['delete_x'])) {
    $chk = $apid;
   
    $msg = delcustomer($chk);
     $_SESSION['msg']= $msg;
        header('Location:../regsiteruser.htm');
}

if(isset($_REQUEST['statusupdate'])){
	global $db;
	$getid=$_REQUEST['id'];
$resa = $db->prepare("UPDATE work SET work_remark=? WHERE id=?");
$resa->execute(array(trim($_REQUEST['work_remark']),$getid));
	
$msg = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';

}

?>
<script type="text/javascript" >
   function checkdelete(name)
    {
        if (confirm("Do you want to delete the User"))
            {
                return true;
            }
            else
            {
                return false;
            }
   }
</script>
<div class="content-page">
    <!-- Start content -->
    <div class="content">
        <div class="container-fluid">
            <!-- Page-Title -->
            <div class="row">
                <div class="col-sm-12">
                
                     
                    <div class="btn-group pull-right m-t-15">
                       
                        <a href="<?php echo $sitename; ?>master/swork.htm"><button type="button" class="btn btn-default">Back</button>
                        </a>        
                    </div> 
                    <h4 class="page-title"><?php
                        if (isset($_REQUEST['id'])) {
                            echo "View";
                        } else {
                            echo "Add";
                        }
                        ?> Details </h4>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="<?php echo $sitename; ?>"><?php echo getusers('name',$_SESSION['GRUID']); ?></a></li>
                       <li class="breadcrumb-item active"><?php
                            if (isset($_REQUEST['id'])) {
                                echo "View";
                            } else {
                                echo "Add";
                            }
                            ?> Details </li>
                    </ol>
                    <br>
                </div>
            </div>
            <div class="row">
                <div class="col-sm-12">
                    <div class="card-box">

<!-- <p class="text-muted m-b-30 font-13">
    Use the button classes on an <code>&lt;a&gt;</code>, <code>&lt;button&gt;</code>, or <code>&lt;input&gt;</code> element.
</p> -->
                        <div class="row">
                            <div class="col-md-12">
							<?php echo $msg; ?>
                                <form name="department" id="department" action="#" method="post" enctype="multipart/form-data" autocomplete="off" >
                                    <div class="box box-info">
                                        <div class="box-body">
                                            
                                          <div class="row">
                                
                                   <div class="col-md-3">
                                       <label><strong>Name :</strong></label>
                                </div>
                                <div class="col-md-3">
                                   <?php echo getwork('work_name',$_REQUEST['id']); ?>
                                </div>
                                   <div class="col-md-3">
                                       <label><strong>Staff :</strong></label>
                                </div>
                                <div class="col-md-3">
                                   <?php echo getstaff('staff_name',getwork('work_staff',$_REQUEST['id'])); ?>
                                </div> 
                            </div>
                            <br />
                            
                                   <div class="row">
                                
                                   <div class="col-md-3">
                                       <label><strong>Project :</strong></label>
                                </div>
                                <div class="col-md-3">
                                   <?php echo getwork('work_project',$_REQUEST['id']); ?>
                                </div>
								
                                   <div class="col-md-3">
                                       <label><strong>Remark :</strong></label>
                                </div>
                                <div class="col-md-3">
                                  <select name="work_remark" class="form-control">
<option value="">Select</option>
<option value="1" <?php if(getwork('work_remark',$_REQUEST['id'])=='1') { ?> selected <?php } ?>>Pending</option>
<option value="2" <?php if(getwork('work_remark',$_REQUEST['id'])=='2') { ?> selected <?php } ?>>Done</option>
<option value="3" <?php if(getwork('work_remark',$_REQUEST['id'])=='3') { ?> selected <?php } ?>>Bad Indemate</option>
<option value="4" <?php if(getwork('work_remark',$_REQUEST['id'])=='4') { ?> selected <?php } ?>>Stop Doing</option>
<option value="5" <?php if(getwork('work_remark',$_REQUEST['id'])=='5') { ?> selected <?php } ?>>High Interested</option>
</select>
                                </div> 
                            </div>
                                 
                                            
                                           
                                        </div><!-- /.box-body -->

                                        <div class="box-footer">
										<br>
                                            <div class="row">
                                                <div class="col-md-6">
												  <button type="submit" name="statusupdate" id="statusupdate" class="btn btn-success" style="float:left;">Update Status</button>
<!--                                                    <a href="<?php //echo $sitename.'master/registeruser.htm'; ?>">Back</a>-->
                                                </div>
                                                                                                  <div class="col-md-6">
           <!--   <button type="submit" name="statusupdate" id="statusupdate" class="btn btn-success" style="float:right;">Update Status</button>
              -->                                                                                      </div>
                                            </div>
                                        </div>
                                    </div>
                                </form>               
                            </div>
                        </div>
                    </div>
                </div>
            </div>                                  
        </div> <!-- container -->
    </div> <!-- content -->


</div>
<?php include ('../../require/footer.php'); ?>

<script>
    function click1()
    {

        $('#demo').css("display", "block");

    }
</script>