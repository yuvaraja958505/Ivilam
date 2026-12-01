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
	$expense_date1=implode(',',$expense_date);
     $expense_particular1=implode(',',$expense_particular);
	$expense_amt1=implode(',',$expense_amt);
  $msg = addexpense($expense_date1,$expense_particular1,$expense_amt1);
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
                        <a href="<?php echo $sitename; ?>master/expenses.htm"><button type="button" class="btn btn-default">Back to Listings Page</button>
                        </a>

                    </div>

                    <h4 class="page-title"><?php
                        if (isset($_REQUEST['banid'])) {
                            echo "Edit";
                        } else {
                            echo "Add";
                        }
                        ?> Expenses</h4>
                    <ol class="breadcrumb">
                      
                        <li class="breadcrumb-item">Expenses</li>
                        <li class="breadcrumb-item active"><?php
                            if (isset($_REQUEST['banid'])) {
                                echo "Edit";
                            } else {
                                echo "Add";
                            }
                            ?> Expenses</li>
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
                                                            <div class="panel-title">Expenses Details</div>
                                                        </div>
                                                        <div class="panel-body">
                                                            <div class="row">   
                                                                <div class="col-md-12">
                                                                    <div class="table-responsive">
                                                                        <table width="100%" class="table table-bordered" id="task_table1" cellpadding="0"  cellspacing="0">
                                                                            <thead>
                                                                                <tr> <th>Select Date</th>
                                                    <th>Particular</th>
                                                    <th>Rs</th>
													<th>Delete</th>
                                                                                </tr>
                                                                            </thead>
                                      
                                      <tbody>

<tr id="firsttasktr1">

<td> 
<input type="date" name="expense_date[]" class="form-control"/>
</td>
<td> 
<input type="hidden" name="income_id[]" value="">
<select name="expense_particular[]" class="form-control">
<option value="">Select</option>
<?php
$idss = rand(3, 6) . time();

if($_SESSION['usertype']=='subadmin') {
    $adid=getsubadmin('masterid',$_SESSION['usertypeid']);
$sel = pFETCH("SELECT * FROM `particulars` WHERE `status`=? AND `masterid`=?", 1,$adid);
}
else if($_SESSION['usertype']=='subuser') {
    $adid=getsubadmin('masterid',getstaff('subadmin',$_SESSION['usertypeid']));
$sel = pFETCH("SELECT * FROM `particulars` WHERE `status`=? AND `masterid`=?", 1,$adid);
}
else
{
    $sel = pFETCH("SELECT * FROM `particulars` WHERE `status`=?", 1);
}
while ($fdepart = $sel->fetch(PDO::FETCH_ASSOC)) {

?>
<option value="<?php echo $fdepart['id']; ?>"><?php echo $fdepart['particular']; ?></option>
<?php } ?>

</select>

</td>

<td> 
<input type="text" name="expense_amt[]" class="form-control"/>
</td>

</tr>


                                                                            </tbody>
                                                                            <tfoot>

                                                                                <tr><td colspan="4"></td></tr>
                                                                                <tr>
                                                                                    <td style="border:0;"  colspan="2"><button type="button" class="btn btn-info" id="add_task1">Add Another</button></td>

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
                            <a href="<?php echo $sitename; ?>master/expenses.htm">Back to Listings page</a>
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
				 $(this).find('input[name="expense_date[]"]').val('');
                $(this).find('input[name="expense_particular[]"]').val('');
                $(this).find('input[name="expense_amt[]"]').val('');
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
   