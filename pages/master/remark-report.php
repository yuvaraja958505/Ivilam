<?php
$menu = "2";
include ('../../config/config.inc.php');
$dynamic = '1';
//$datepicker = '1';
$datatable = '1';

include ('../../require/header.php');

if (isset($_REQUEST['delete']) || isset($_REQUEST['delete_x'])) {
    $chk = $_REQUEST['chk'];
    $chk = implode('.', $chk);
   
    $msg = delcustomer($chk);
}
if(isset($_REQUEST['export']))
{
@extract($_REQUEST);
$url=$sitename.'pages/master/export.php?type=remark&fromdate='.$_REQUEST['fromdate'].'&todate='.$_REQUEST['todate'].'&remark='.$_REQUEST['remark'];
echo "<script>window.open('".$url."', '_blank');</script>";
}
?>
<link rel="stylesheet" href="https://cdn.datatables.net/rowreorder/1.2.7/css/rowReorder.dataTables.min.css" />
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.2.4/css/responsive.dataTables.min.css" />
<script type="text/javascript" >
    function validcheck(name)
    {
        var chObj = document.getElementsByName(name);
        var result = false;
        for (var i = 0; i < chObj.length; i++) {
            if (chObj[i].checked) {
                result = true;
                break;
            }
        }
        if (!result) {
            return false;
        } else {
            return true;
        }
    }

    function checkdelete(name)
    {
        if (validcheck(name) == true)
        {
            if (confirm("Please confirm you want to Delete this User(s)"))
            {
                return true;
            }
            else
            {
                return false;
            }
        }
        else if (validcheck(name) == false)
        {
            alert("Select the check box whom you want to delete.");
            return false;
        }
    }

</script>
<script type="text/javascript">
    function checkall(objForm) {
        len = objForm.elements.length;
        var i = 0;
        for (i = 0; i < len; i++) {
            if (objForm.elements[i].type == 'checkbox') {
                objForm.elements[i].checked = objForm.check_all.checked;
            }
        }
    }
</script>

<style type="text/css">
    .row { margin:0;}
    #normalexamples tbody tr td:nth-child(1),tbody tr td:nth-child(3), tbody tr td:nth-child(4),tbody tr td:nth-child(5),tbody tr td:nth-child(6),tbody tr td:nth-child(7) {
        text-align:center;
    }
</style>

<!-- Content Wrapper. Contains page content -->
<div class="content-page">
    <!-- Start content -->
    <div class="content">
        
        <div class="row">
            <div class="container-fluid">
                <!-- Page-Title -->
                <div class="row">
                <div class="col-sm-12">
<div class="btn-group pull-right m-t-15">
                        <!--<a href="<?php //echo $sitename; ?>master/addcustomer.htm"><button type="button" class="btn btn-default">Add New</button></a>  -->                      
                    </div>
                    
                 
                  <h4 class="page-title">Remark Report</h4>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="<?php echo $sitename; ?>"><?php echo getusers('name',$_SESSION['GRUID']); ?></a></li>
                        <li class="breadcrumb-item active">Remark Report List</li>
                    </ol>
                </div>
</div>

                <!-- /.box-header -->
            <div class="row">
                    <div class="col-12">
                      
                        <div class="card-box table-responsive">
                            <h4 class="m-t-0 header-title">List of Report</h4>
                            <p class="text-muted font-14 m-b-30">
                             
                                <!--  Responsive is an extension for DataTables that resolves that problem by optimising the table's layout for different screen sizes through the dynamic insertion and removal of columns from the table. -->
                            </p>

              <span id="hideDiv">             
<?php if($msg !='') { echo $msg; } 
if($_SESSION['msg']!='') { echo $_SESSION['msg']; $_SESSION['msg']=''; }
?>
     </span>
                               <div class="row">
<div class="col-md-12">
<form name="search" method="post">
<div class="panel panel-info">
    <div class="panel-heading">Search</div>
    <div class="panel-body">
	<div class="row">
	<div class="col-md-4">
	  <label>From Date</label>
   <input type="date" name="fromdate" value="<?php echo $_REQUEST['fromdate']; ?>" placeholder="Customer Name" class="form-control">
	 </div>
	 <div class="col-md-4">
	  <label>To Date</label>
   <input type="date" name="todate" value="<?php echo $_REQUEST['todate']; ?>"   placeholder="Mobile Number" class="form-control"  >
	 </div>
      <div class="col-md-3">
      <label>User</label>
   <select name="work_staff" class="form-control">
   <option value="">Select</option>
<?php   
if($_SESSION['usertype']=='admin') {

   $adid=$_SESSION['usertypeid'];
   
     $stmt = pFETCH("SELECT * FROM `staffs` WHERE `status`=? AND `masterid`=? ", 1,$adid);
 }
 if($_SESSION['usertype']=='subadmin') {
     $adid=$_SESSION['usertypeid'];
      $stmt = pFETCH("SELECT * FROM `staffs` WHERE `status`=? AND `subadmin`=?", 1,$adid);
      $s1[]="`usertype`='subadmin' AND `userid`='".$adid."' ";
 }
if($_SESSION['usertype']=='subuser') {
    $adid=$_SESSION['usertypeid'];
     $stmt = pFETCH("SELECT * FROM `staffs` WHERE `status`=? AND `id`=?", 1,$adid);
     $s1[]="`usertype`='subuser' AND `userid`='".$adid."' ";
 }

                             while ($row = $stmt->fetch()) {
                                
                                 
                           ?>
                           <option value="<?php echo $row['id'];  ?>" <?php if($row['id']==$_REQUEST['work_staff']) { ?> selected="selected" <?php } ?>>
                            <?php echo $row['staff_name']; ?></option>
                                 <?php } ?>
                         
</select> 
     </div>
 </div>
 <div class="row">
	  <div class="col-md-4">
	  <label>Remark</label>
   <select name="remark" class="form-control">
<option value="">Select</option>
<option value="1" <?php if($_REQUEST['remark']=='1') { ?> selected <?php } ?>>Pending</option>
<option value="2" <?php if($_REQUEST['remark']=='2') { ?> selected <?php } ?>>Done</option>
<option value="3" <?php if($_REQUEST['remark']=='3') { ?> selected <?php } ?>>Bad Indemate</option>
<option value="4" <?php if($_REQUEST['remark']=='4') { ?> selected <?php } ?>>Stop Doing</option>
<option value="5" <?php if($_REQUEST['remark']=='5') { ?> selected <?php } ?>>High Interested</option>
</select>
	 </div>
	  <div class="col-md-4">
	  <br>
	  <input type="submit" name="search" value="Search" class="btn btn-success">&nbsp;&nbsp;
	  <input type="submit" class="btn btn-success" name="export" value="Export Excel">
	  </div>
	</div>
	</div>
  </div>
</form>
</div>
</div>
 <br>
 
								         <form name="listoform" id="isform" method="post" action="">
                                <div class="table-responsive">
                                   <table id="normalexamples" class="table table-bordered display nowrap dataTable dtr-inline" style="width: 100%; position: relative;" role="grid" aria-describedby="normalexamples_info">
                                       <thead class="thead-default">
                                <tr align="center">
                                    <th style="width:5%;">S.No</th>
                                    <th style="width:15%;" align="left">Date</th>
                                    <th style="width:20%;" align="left">Name</th>
									 <th style="width:20%;" align="left">Staff</th>
									  <th style="width:20%;" align="left">Project</th>
									   <th style="width:20%;" align="left">Remark</th>
                                </tr>
                            </thead>  
<tbody>
<?php 
	 if($_REQUEST['fromdate']!='' && $_REQUEST['todate']!='') {
$s1[]="(date(`date`)>='".date('Y-m-d',strtotime($_REQUEST['fromdate']))."'  AND date(`date`)<='".date('Y-m-d',strtotime($_REQUEST['todate']))."')";
}
if($_REQUEST['remark']!='')
{
$s1[]="`work_remark`='".$_REQUEST['remark']."' ";
}
if($_REQUEST['work_staff']!='')
{
$s1[]="`usertype`='subuser' AND `userid`='".$_REQUEST['work_staff']."' ";
}

if(is_countable($s1) && count($s1)>0) {
$s=implode('  AND  ',$s1);
}

$sno=1;
if($s!='') { 

$message1 = $db->prepare("SELECT * FROM `work` WHERE `id`!='0' AND $s ORDER BY `date` DESC");
}
else{
$message1 = $db->prepare("SELECT * FROM `work` WHERE `id`='0' ORDER BY `date` DESC");	
}

 $message1->execute();
while($commsilist = $message1->fetch(PDO::FETCH_ASSOC)) {


if($commsilist['work_remark']=='1') {
				
$remark="<button type='button' class='btn' style='background-color:#ff6b68;'>Pending</button>";
					
				}if($commsilist['work_remark']=='2') {
					
$remark="<button type='button' class='btn' style='background-color:#32c787;'>Done</button>";
					
				}if($commsilist['work_remark']=='3') {
					
$remark="<button type='button' class='btn' style='background-color:#FFEB3B;'>Bad Indemate</button>";
					
				}if($commsilist['work_remark']=='4') {
					$remark="<button type='button' class='btn' style='background-color:#000000; color:#fff;'>Stop Doing</button>";
					
				}if($commsilist['work_remark']=='5') {				
					$remark="<button type='button' class='btn' style='background-color:#2196F3;'>High Interested</button>";
				}
$chksts=0;
if($commsilist['usertype']='subadmin') { 
if($commsilist['userid']==$_SESSION['usertypeid'])
{
$chksts=1;	
}
}
if($commsilist['usertype']='subuser') { 
if(getstaff('subadmin',$commsilist['userid'])==$_SESSION['usertypeid'])
{
$chksts=1;	
}
}
if($chksts=='1') {				
?>

     <tr>
	 <td style="width:5%;"> <a style="color:#000; font-weight:500;"><?php echo $sno; ?></a></td>
	 <td><?php echo date('d-M-Y',strtotime($commsilist['date'])); ?></td>
  <td><?php echo $commsilist['work_name']; ?></td>
	<td><?php echo getstaff('staff_name',$commsilist['work_staff']); ?></td>
	 <td><?php echo $commsilist['work_project']; ?></td>
	  <td><?php echo $remark; ?></td>
									</tr>
<?php  $sno++; } } ?>

</tbody>							
                            <tfoot>
                                <tr>

                                    <th colspan="6">&nbsp;</th>
									
                               </tr>
                            </tfoot>
                                    </table>
                                </div>
                            </form>
        
                             
                          
            </div><!-- /.box-body -->
        </div><!-- /.box -->

        </div>
            </div>
        </div>
    </div><!-- /.content -->
</div><!-- /.content-wrapper -->

<script type="text/javascript">
    function viewthis(a)
    {
        var did = a;
        window.location.href = '<?php echo $sitename; ?>master/' + a + '/viewcustomer.htm';
    }     
</script>
<?php
include ('../../require/footer.php');
?>

<script src="https://cdn.datatables.net/rowreorder/1.2.7/js/dataTables.rowReorder.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.2.4/js/dataTables.responsive.min.js"></script>

<script type="text/javascript">
    $('#normalexamples').dataTable({
         rowReorder: {
            selector: 'td:nth-child(2)'
        },
        responsive: true ,
        "bProcessing": true,
        "bServerSide": false,
        //"scrollX": true,
        "searching": true,
        //"sAjaxSource": "<?php echo $sitename; ?>pages/dataajax/gettablevalues.php?types=registertable"
    });
</script>