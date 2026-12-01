<?php
$menu = "4";
$thispageid = 17;
$franchisee = 'yes';
include ('../../config/config.inc.php');
include ('../../require/header.php');
// error_reporting(1);
// ini_set('display_errors','1');
// error_reporting(E_ALL);

if (isset($_REQUEST['submit'])) {
    @extract($_REQUEST);
    $getid = $_REQUEST['banid'];
    $ip = $_SERVER['REMOTE_ADDR'];
    $work_name1=implode(',',$work_name);
	$work_staff1=implode(',',$work_staff);
	$work_project1=implode(',',$work_project);
	$work_remark1=implode(',',$work_remark);
  $msg = addwork($work_name1,$work_staff1,$work_project1,$work_remark1);
}

?>
<script type="text/javascript">
 
    function deleteimage(a, b, c, d, e, f) {

        $.ajax({
            type: "POST",
            url: "<?php echo $sitename; ?>config/functions_ajax.php",
            data: {image: a, id: b, table: c, path: d, images: e, pid: f},
            success: function (data) {
               // alert(data);   
                $('#delimage').html(data);
            }

        });

    }
</script>


<!-- Content Wrapper. Contains page content -->
<div class="content-page">
    <!-- Start content -->
    <div class="content">
        <div class="container-fluid">

            <!-- Page-Title -->
            <div class="row">
                <div class="col-sm-12">
                    <div class="btn-group pull-right m-t-15">
                        <a href="<?php echo $sitename; ?>master/swork.htm"><button type="button" class="btn btn-default">Back to Listings Page</button>
                        </a>

                    </div>

                    <h4 class="page-title"><?php
                        if (isset($_REQUEST['banid'])) {
                            echo "Edit";
                        } else {
                            echo "Add";
                        }
                        ?> Work</h4>
                    <ol class="breadcrumb">
                      
                        <li class="breadcrumb-item">Work</li>
                        <li class="breadcrumb-item active"><?php
                            if (isset($_REQUEST['banid'])) {
                                echo "Edit";
                            } else {
                                echo "Add";
                            }
                            ?> Work</li>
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

                                <form method="post" autocomplete="off" enctype="multipart/form-data" action="">
                                    <div class="box box-info">
                                        <div class="box-header with-border">

  <span style="float:right; font-size:13px; color: #333333; text-align: right; padding: 8px;"><span style="color:#FF0000;">*</span> Marked Fields are Mandatory<br></span> 
  <br>
                                        </div>
                                        <div class="box-body">
                                            <br>
                                        <?php //echo $msg; ?>
              
		   <div class="row">
                                                <div class="col-md-12"> 
												<div class="panel panel-info">
                                                        <div class="panel-heading">
                                                            <div class="panel-title">Works To Do</div>
                                                        </div>
                                                        <div class="panel-body">
                                                            <div class="row">   
                                                                <div class="col-md-12">
                                                                    <div class="table-responsive">
                                                                        <table width="100%" class="table table-bordered" id="task_table2" cellpadding="0"  cellspacing="0">
                                                                            <thead>
                                                                                <tr>
                                                    <th>Name</th>
                                                    <th>Staff</th>
													 <th>Project</th>
													 <th>Remarks</th>
													<th>Delete</th>
                                                                                </tr>
                                                                            </thead>
                                      
                                      <tbody>

<tr id="firsttasktr2">

<td> 
<input type="hidden" name="work_id[]" value="">
<input type="text" name="work_name[]" class="form-control"/>
</td>

<td>
<select name="work_staff[]" class="form-control">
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
</td>
<td> 
<select name="work_project[]" class="form-control">
<option value="">Select</option>
<option value="PAN">PAN</option>
<option value="Adhar">Adhar</option>
<option value="Voter">Voter</option>
<option value="PDS">PDS</option>
</select> 

</td>

<td> 
<select name="work_remark[]" class="form-control">
<option value="">Select</option>
<option value="1">Pending</option>
<option value="2">Done</option>
<option value="3">Bad Indemate</option>
<option value="4">Stop Doing</option>
<option value="5">High Interested</option>
</select>
</td>
</tr>


                                                                            </tbody>
                                                                            <tfoot>

                                                                                <tr><td colspan="5"></td></tr>
                                                                                <tr>
                                                                                    <td style="border:0;"  colspan="2"><button type="button" class="btn btn-info" id="add_task2">Add Another</button></td>

                                                                                </tr>
                                                                            </tfoot>
                                                                        </table>

                                                                    </div>                                   
                                                                </div>
                                                            </div>

                                                        </div></div>
                                                </div>    
                                            </div>
  <br>
                  </div>
                  <br>  
                        
                    <div class="row">
                        
                      <div class="col-md-6">
                          <br>
                            <button type="submit" name="submit" id="submit" class="btn btn-success" style="float:left;"><?php
                                if ($_REQUEST['banid'] != '') {
                                    echo 'UPDATE';
                                } else {
                                    echo 'SUBMIT';
                                }
                                ?></button>
                        </div>
              
                    </div>
                                            <br>
                         
               
                </div><!-- /.box-body -->
                <br><br>
                <div class="box-footer">
                    <div class="row">
                        <div class="col-md-6">
                            <a href="<?php echo $sitename; ?>master/swork.htm">Back to Listings page</a>
                        </div>
                       
                    </div>
                </div>
                    
                                    </div>  </form>
                            </div> 
                        </div> 
                    </div> 
                </div> 
            </div> 
        </div> 
    </div> 


    <!-- /.box -->
</div>
<!-- /.content -->
<!-- /.content-wrapper -->

<?php include ('../../require/footer.php'); ?>

<script>
    function getmanager(a)
    {
        $.ajax({
            url: "<?php echo $sitename; ?>ajaxfunction.php",
            data: {supervisor: a},
            success: function (data) {
              $("#manager").html(data);
            }
        });
    }
   
</script>  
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
                $(this).find('input[name="work_name[]"]').val('');
                $(this).find('input[name="work_staff[]"]').val('');
                $(this).find('input[name="work_project[]"]').val('');
				$(this).find('input[name="work_remark[]"]').val('');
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
                $(this).find('input[name="work_name[]"]').val('');
                $(this).find('input[name="work_staff[]"]').val('');
                $(this).find('input[name="work_project[]"]').val('');
				$(this).find('input[name="work_remark[]"]').val('');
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
   