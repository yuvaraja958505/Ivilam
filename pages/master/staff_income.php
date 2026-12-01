<?php
$menu = "10";
include ('../../config/config.inc.php');
$dynamic = '1';
//$datepicker = '1';
$datatable = '1';

include ('../../require/header.php');


if(isset($_REQUEST['submit']))
{
global $db;
@extract($_REQUEST);

$point=getparticular('points',$particular);
$avgpoint=$amount/$point;


$resa = $db->prepare("UPDATE `income` SET `point`=?,`app_status`=? WHERE `id`=? ");
$resa->execute(array($avgpoint,'1',$incomeid));

 $msg = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Approved Successfully</h4></div>';
        
}



if (isset($_REQUEST['delete']) || isset($_REQUEST['delete_x'])) {
    $chk = $_REQUEST['chk'];
    $chk = implode('.', $chk);


    $msgss = delincome($chk);
}
if($_SESSION['usertype']=='subuser') {
$userid=getusers('typeid',$_SESSION['GRUID']);
$link22 = FETCH_all("SELECT SUM(`amount`) AS totamt FROM income WHERE id!=? AND `usertype`=? AND `userid`=?", 0,'subuser',$userid);
}
elseif($_SESSION['usertype']=='subadmin') {
	  $userid=getusers('typeid',$_SESSION['GRUID']);
$link22 = FETCH_all("SELECT SUM(`amount`) AS totamt FROM income WHERE id!=? AND `usertype`=? AND `userid`=?", 0,'subadmin',$userid);
}
else
{
$link22 = FETCH_all("SELECT SUM(`amount`) AS totamt FROM income WHERE id!=?", 0);	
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
            if (confirm("Please confirm you want to Delete this Income(s)"))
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
    #normalexamples tbody tr td:nth-child(6)
    {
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
                       <!--  <a href="<?php echo $sitename; ?>master/userforms.htm"><button type="button" class="btn btn-default">Download Excel</button></a>  -->
                       
					   <!-- <a href="<?php echo $sitename; ?>master/addincome.htm"><button type="button" class="btn btn-default">Add New</button></a>                       -->
                    </div>
                  <h4 class="page-title">Staff Income</h4>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="<?php echo $sitename; ?>"><?php echo getusers('name', $_SESSION['GRUID']); ?></a></li>
                        <li class="breadcrumb-item active">Staff Income</li>
                    </ol>
                </div>
</div>
                <!-- /.box-header -->
            <div class="row">
                    <div class="col-12">
                      
                        <div class="card-box table-responsive">
                            
                         
<?php if($msg !='') { echo $msg; } 
if($msgss !='') { echo $msgss; } 

?>
 
                 
                                <div class="table-responsive">
                                      <form name="form1" method="post" onsubmit="return confirm('Do you really want to confirm?');">
                                    <table id="normalexamples" class="table table-bordered table-striped" width="100%">
                                         <thead>
                               <tr align="center">
								<th style="width:5%;">S.No</th>
                                    <th align="left">Date</th>
				      <th align="left">Particular</th>
					  
					  <th align="left">Created By</th>
					  <th align="left">Created User</th>
                      <?php if($_SESSION['usertype']=='subuser') { ?>
					  <th align="left">Point</th>
					  <?php } else { ?>
                          <th align="left">Amount</th>
                      <?php } ?>
                       <?php if($_SESSION['usertype']=='subadmin') { ?>
                        <th align="left">Approval</th>
                       <?php } ?>

					<th data-sortable="false" align="center" style="text-align: center; padding-right:0; padding-left: 0; width: 10%;"><input name="check_all" id="check_all" value="1" onclick="javascript:checkall(this.form)" type="checkbox" /></th>
					</thead>
                             <tbody>
							 <?php
                                $o = '1';
                               $sa=getusers('typeid',$_SESSION['GRUID']);
           $ord1 = pFETCH("SELECT * FROM `staffs` WHERE `subadmin`=? ", $sa);      
                              while ($ford1 = $ord1->fetch(PDO::FETCH_ASSOC)) {

 $ord = pFETCH("SELECT * FROM `income` WHERE `usertype`=? AND `userid`='".$ford1['id']."' ", 'subuser'); 
                                while ($ford = $ord->fetch(PDO::FETCH_ASSOC)) {
                                  
                                   ?>
                                   <tr>
                                    <td><?php echo $o; ?></td>
                                    <td><?php echo date('d-m-Y',strtotime($ford['income_date'])); ?></td>
                                    <td><?php echo getparticular('particular',$ford['particular']); ?></td>
                                     <td><?php echo $ford['usertype']; ?></td>
                                      <td>
                                          <?php if($ford['usertype']=='subuser') {
                 echo getstaff('staff_name',$ford['userid']);
             }
             else
             {
                 echo getusers('name',$_SESSION['GRUID']); 
             }
             ?>

                                      </td>
                                      <td><?php if($_SESSION['usertype']=='subuser') {
                 echo $ford['point'];
             }
             else
             {
                 echo $ford['amount']; 
             } ?></td>
                                        <?php if($_SESSION['usertype']=='subadmin') { 
                                             if($ford['app_status']=='1') {?>
                        <td align="left">Approved</td>
                       <td>&nbsp;</td>
                       <?php } else { ?>
                         <td>
                      
                         <input type="hidden" name="incomeid" value="<?php echo $ford['id']; ?>">
                         <input type="hidden" name="particular" value="<?php echo $ford['particular']; ?>">
                         <input type="hidden" name="amount" value="<?php echo $ford['amount']; ?>">
                         <input type="submit" name="submit" class="btn btn-success" value="Click here to Approve">
                      
                      
                    </td>
                    <td><input type="checkbox" name="chk[]" id="chk[]" value="<?php echo $ford['id']; ?>"></td>
                   <?php } }  ?>  

                      
                                   </tr>
                                <?php $o++; } } ?>
                            </tbody>
                                <tfoot>
                                    <tr>
                                   
                                         <th colspan="7">&nbsp;</th>
                                    
										
                                        <th style="margin:0px auto;" align="right"><button type="submit" class="btn btn-danger" name="delete" id="delete" value="Delete" onclick="return checkdelete('chk[]');"> DELETE </button></th>
                                    </tr>
                                </tfoot>

                                    </table>
                                    </form>
                                </div>
                          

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
		 window.open("<?php echo $sitename; ?>master/' + a + '/viewuser.htm","_blank");
		 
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
		//"sAjaxSource": "<?php echo $sitename; ?>pages/dataajax/gettablevalues.php?types=incometable"
    });
</script>
