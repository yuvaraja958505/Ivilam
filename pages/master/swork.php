<?php
$menu = "10";
include ('../../config/config.inc.php');
$dynamic = '1';
//$datepicker = '1';
$datatable = '1';

include ('../../require/header.php');

if (isset($_REQUEST['delete']) || isset($_REQUEST['delete_x'])) {
    $chk = $_REQUEST['chk'];
    $chk = implode('.', $chk);
   
    $msg = delwork($chk);
}
if (isset($_REQUEST['send'])) {
  $query = "UPDATE `work` SET
                    `work_staff`='".$_REQUEST['work_staff']."' WHERE id='".$_REQUEST['historyid']."'";

$stmt = $db->prepare($query);
$stmt->execute();  
 echo '<script>window.location.href="' . $sitename . 'master/swork.htm"</script>';
}

?>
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
            if (confirm("Please confirm you want to Delete this Model(s)"))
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
    .row { margin:0;
    }
    #normalexamples tbody tr td:nth-child(6),tbody tr td:nth-child(5)
    {
        text-align:center;
    }
    input#chk\[\] {
    margin-left: 29px;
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
                       <!--  <a href="<?php echo $sitename; ?>master/userforms.htm"><button type="button" class="btn btn-default">Download Excel</button></a>  -->
                       
					   <a href="<?php echo $sitename; ?>master/addswork.htm"><button type="button" class="btn btn-default">Add New</button></a>                      
                    </div>
                  <h4 class="page-title">Work To Do</h4>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="<?php echo $sitename; ?>"><?php echo getusers('name', $_SESSION['GRUID']); ?></a></li>
                        <li class="breadcrumb-item active"> Work To Do</li>
                    </ol>
                </div>
</div>
                <!-- /.box-header -->
            <div class="row">
                    <div class="col-12">
                      
                        <div class="card-box table-responsive">
                            
                         
<?php if($msg !='') { echo $msg; } 
?>
     
              
                 <form name="form1" method="post" action="">
                                <div class="table-responsive">
                                    <table id="normalexamples" class="table table-bordered table-striped" width="100%">
                                         <thead>
                               <tr align="center">
								<th style="width:5%;">S.No</th>
                                    <th align="left">Work Name</th>
				      <th align="left">Staff</th>
					  <th align="left">Project</th>
					  <th align="left">Assign</th>	
					  <th align="left">Remarks</th>	
					  	  <th align="left">View</th>	
<!--<th data-sortable="false" align="center" style="text-align: center; padding-right:0; padding-left: 0; width: 10%;"><input name="check_all" id="check_all" value="1" onclick="javascript:checkall(this.form)" type="checkbox" /></th>-->					  
					</thead>
					<tbody>
                              <?php
                                $o = '1';
                               
							  $ord = pFETCH("SELECT * FROM `work` WHERE `id`!=? ORDER BY `id` DESC", 0);
                                while ($ford = $ord->fetch(PDO::FETCH_ASSOC)) {
                                  
								   $chkstts=0;
								   if($_SESSION['usertype']=='subadmin') {
									   if($ford['userid']== getusers('typeid',$_SESSION['GRUID'])) {
										 $chkstts=1;  
									   }
									}
								   if($_SESSION['usertype']=='subuser') {
									   if($ford['work_staff']== getusers('typeid',$_SESSION['GRUID'])) {
										 $chkstts=1;  
									   }
									}
								   if($chkstts==1) {
                                    ?>
                                <tr>
                                    <td><?php echo $o; ?></td> 
                                    <td><?php echo	$ford['work_name']; ?></td>
                                     <td><?php echo getstaff('staff_name',$ford['work_staff']); ?></td> 
									 <td><?php echo $ford['work_project']; ?></td>
                        <td>
									  <?php if($ford['work_remark']!='2') { ?>
                                          <a data-toggle="modal" data-target="#question<?php echo $ford['id']; ?>" style="color:#62A3FF;cursor:pointer;">Forward to Other Staff</a>
                                         
										 
                                           <div id="question<?php echo $ford['id']; ?>" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true" style="display: none;">
                                        <div class="modal-dialog">
                                            <form name="modalform" id="modalform" method="post">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h4 class="modal-title">Forward to Other Staff</h4>
                                                    <button type="button" class="close" data-dismiss="modal" aria-hidden="true">x</button>
                                                </div>
                                                <div class="modal-body">
                                                     <div class="row">
                                                         <div class="col-md-6" align="left">
														 <label>Work Name</label>
														 <?php echo $ford['work_name']; ?></div>
                                                     </div>   
                                                    <br>
													  <div class="row">
                                                         <div class="col-md-6" align="left">
														 <label>Work Project</label>
														 <?php echo $ford['work_project']; ?></div>
                                                     </div>   
                                                    <br>
                                                    <div class="row">
                                                        <div class="col-md-12" align="left">
                                                            <div class="form-group">
                                                                <label for="field-1" class="control-label">Select the Staff to Assign</label>
                                                                <input type="hidden" id="historyid" name="historyid" value="<?php echo $ford['id']; ?>">
																
																<select name="work_staff" class="form-control" required="required">
<option value=''>Select</option>
                            <?php 
							
							if(getusers('type',$_SESSION['GRUID'])=='subadmin') {
							$stmt = $db->query("SELECT * FROM staffs WHERE `subadmin`='".getusers('typeid',$_SESSION['GRUID'])."' ORDER BY `staff_name` ASC");
							$chkstatus1=1;
							}
							else
							{
								$stmt = $db->query("SELECT * FROM staffs ORDER BY `staff_name` ASC");
							}
							
                             while ($row = $stmt->fetch()) {
								 $chkstatus=0;
								 if($chkstatus1=='1') { $chkstatus=1; }
								 if($row['id']!=getusers('typeid',$_SESSION['GRUID']) && getusers('type',$_SESSION['GRUID'])=='subuser' && getstaff('subadmin',getusers('typeid',$_SESSION['GRUID']))==$row['subadmin']) { 
								 $chkstatus=1;
								 }
								 if($chkstatus==1) {
                           ?>
                           <option value="<?php echo $row['id'];  ?>">
                            <?php echo $row['staff_name']; ?></option>
								 <?php } } ?>
                         
</select> 



                                                            </div>
                                                        </div>
                                                      
                                                    </div>
                                                   
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary waves-effect" data-dismiss="modal">Close</button>
                                                    <button type="submit" class="btn btn-info waves-effect waves-light" name="send" id="send">Send</button>
                                                </div>
                                            </div>
                                        </form>
                                        </div>
                                    </div><!-- /.modal -->

									  <?php } ?>
                                       </td> 
                									 
									 <td>
									 <?php 
									 if($ford['work_remark']=='1') {
				
$remark="<button type='button' class='btn' style='background-color:#ff6b68;'>Pending</button>";
					
				}if($ford['work_remark']=='2') {
					
$remark="<button type='button' class='btn' style='background-color:#32c787;'>Done</button>";
					
				}if($ford['work_remark']=='3') {
					
$remark="<button type='button' class='btn' style='background-color:#FFEB3B;'>Bad Indemate</button>";
					
				}if($ford['work_remark']=='4') {
					$remark="<button type='button' class='btn' style='background-color:#000000; color:#fff'>Stop Doing</button>";
					
				}if($ford['work_remark']=='5') {				
					$remark="<button type='button' class='btn' style='background-color:#2196F3;'>High Interested</button>";
				}
				echo $remark;
									 ?>
									 </td>
									 <td><i class="fa fa-eye" onclick="javascript:viewthis(<?php echo $ford['id']; ?>);" style="cursor:pointer;"> </i></td>
                              </tr>
								   <?php $o++; } } ?>
                            </tbody>   
							
                    <tfoot>
                                    <tr>
                                        <th colspan="7">&nbsp;</th>
                 <!-- <th style="margin:0px auto;" align="right"><button type="submit" class="btn btn-danger" name="delete" id="delete" value="Delete" onclick="return checkdelete('chk[]');"> DELETE </button></th>-->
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
function getvendor(a)
    {
        $.ajax({
            url: "<?php echo $sitename; ?>ajaxfunction.php",
            data: {subadmin: a},
            success: function (data) {
              $("#vendor").html(data);
            }
        });
    }
	
    function viewthis(a)
    {
        var did = a;
	window.location.href = '<?php echo $sitename; ?>master/' + a + '/viewwork.htm';
   	 	 
    }     
</script>
<?php
include ('../../require/footer.php');
?>  
<script type="text/javascript">
      $('#normalexamples').dataTable({
        "bProcessing": true,
        "bServerSide": false,
        //"scrollX": true,
        "searching": true,
		//"sAjaxSource": "<?php echo $sitename; ?>pages/dataajax/gettablevalues.php?types=worktable1"
    });
</script>
