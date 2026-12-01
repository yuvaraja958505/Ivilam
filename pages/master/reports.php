<?php
$menu = "10";
include ('../../config/config.inc.php');
$dynamic = '1';
//$datepicker = '1';
$datatable = '1';

include ('../../require/header.php');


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
    #normalexamples tbody tr td:nth-child(6)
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
                       
					   <!--<a href="<?php echo $sitename; ?>master/addwork.htm"><button type="button" class="btn btn-default">Add New</button></a>-->                      
                    </div>
                  <h4 class="page-title">Reports</h4>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="<?php echo $sitename; ?>"><?php echo getusers('name', $_SESSION['GRUID']); ?></a></li>
                        <li class="breadcrumb-item active"> Reports</li>
                    </ol>
                </div>
</div>
                <!-- /.box-header -->
            <div class="row">
                    <div class="col-12">
                      
                        <div class="card-box table-responsive">
                            
                         
<?php if($msg !='') { echo $msg; } 
?>
     	<div class="row">
       <div class="col-md-4 col-lg-4 col-xl-4">
             <a href="<?php echo $sitename; ?>master/income-report.htm">
                   <div class="widget-bg-color-icon card-box">
                        <div class="bg-icon bg-warning pull-left">
                            <i class="fa fa-money text-white"></i>
                        </div>
                        <div class="text-right" style="padding-top:15px;">
                                    
                            <h4 class="text-muted mb-0"><strong>Income Report</strong></h4>
                        </div>
                        <div class="clearfix"></div>
                    </div>
             </a>
			 
                </div>
          <div class="col-md-4 col-lg-4 col-xl-4">
              <a href="<?php echo $sitename; ?>master/expense-report.htm">
                    <div class="widget-bg-color-icon card-box">
                        <div class="bg-icon bg-info pull-left">
                            <i class="fa fa-usd text-white"></i>
                        </div>
                        <div class="text-right" style="padding-top:15px;">
                                    
                            <h4 class="text-muted mb-0"><strong>Expense Report</strong></h4>
                        </div>
                        <div class="clearfix"></div>
                    </div>
              </a>
			  
                </div>
 <div class="col-md-4 col-lg-4 col-xl-4">
 <a href="<?php echo $sitename; ?>master/staff-report.htm">
                    <div class="widget-bg-color-icon card-box">
                        <div class="bg-icon bg-purple pull-left">
                            <i class="fa fa-users text-white"></i>
                        </div>
                        <div class="text-right" style="padding-top:15px;">
                                   
                            <h4 class="text-muted mb-0"><strong>Staff Report</strong></h4>
                        </div>
                        <div class="clearfix"></div>
                    </div>
            </a>    
                </div>
          
</div>
<br>
	<div class="row">
       <div class="col-md-4 col-lg-4 col-xl-4">
             <a href="<?php echo $sitename; ?>master/project-report.htm">
                   <div class="widget-bg-color-icon card-box">
                        <div class="bg-icon bg-default pull-left" style="background:#5FBEAA;">
                            <i class="fa fa-tasks text-white"></i>
                        </div>
                        <div class="text-right" style="padding-top:15px;">
                                  
                            <h4 class="text-muted mb-0"><strong>Project Report</strong></h4>
                        </div>
                        <div class="clearfix"></div>
                    </div>
             </a>
			 
                </div>
          <div class="col-md-4 col-lg-4 col-xl-4">
              <a href="<?php echo $sitename; ?>master/remark-report.htm">
                    <div class="widget-bg-color-icon card-box">
                        <div class="bg-icon  pull-left" style="background:#81C868;">
                            <i class="fa fa-id-badge text-white"></i>
                        </div>
                        <div class="text-right" style="padding-top:15px;">
                                   
                            <h4 class="text-muted mb-0"><strong>Remarks Report</strong></h4>
                        </div>
                        <div class="clearfix"></div>
                    </div>
              </a>
			  
                </div>
 <div class="col-md-4 col-lg-4 col-xl-4">
 <a href="<?php echo $sitename; ?>master/name-report.htm">
                    <div class="widget-bg-color-icon card-box">
                        <div class="bg-icon pull-left" style="background:#fb6d9d;">
                            <i class="fa fa-user-plus text-white"></i>
                        </div>
                        <div class="text-right" style="padding-top:15px;">
                                  
                            <h4 class="text-muted mb-0"><strong>Name Report</strong></h4>
                        </div>
                        <div class="clearfix"></div>
                    </div>
            </a>    
                </div>
          
</div>
<br>                                   
				
              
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
        "searching": true
    });
</script>
