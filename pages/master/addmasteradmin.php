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
    
    // Handle logo upload
    $pimage = getmasteradmin('logo', $_REQUEST['banid']);
    $filename1 = $pimage; // default to existing image
    if(isset($_FILES["image"]) && $_FILES["image"]["error"] == 0) {
        $allowed = array("jpg" => "image/jpg", "jpeg" => "image/jpeg", "gif" => "image/gif", "png" => "image/png");
        $filename1 = $_FILES["image"]["name"];
        $filetype = $_FILES["image"]["type"];
        $filesize = $_FILES["image"]["size"];
        $ext = pathinfo($filename1, PATHINFO_EXTENSION);
        if(!array_key_exists($ext, $allowed)) die("Error: Please select a valid file format for logo.");
        $maxsize = 5 * 1024 * 1024;
        if($filesize > $maxsize) die("Error: Logo file size is larger than the allowed limit.");
        if(in_array($filetype, $allowed)) {
            move_uploaded_file($_FILES["image"]["tmp_name"], "../../images/masterlogo/" . $filename1);
        } else {
            echo "Error: There was a problem uploading your logo file. Please try again."; 
        }
    }

    // Handle signature upload
    $psignature = getmasteradmin('signature', $_REQUEST['banid']);
    $filename2 = $psignature; // default to existing signature
    if(isset($_FILES["signature"]) && $_FILES["signature"]["error"] == 0) {
        $allowed = array("jpg" => "image/jpg", "jpeg" => "image/jpeg", "gif" => "image/gif", "png" => "image/png");
        $filename2 = $_FILES["signature"]["name"];
        $filetype = $_FILES["signature"]["type"];
        $filesize = $_FILES["signature"]["size"];
        $ext = pathinfo($filename2, PATHINFO_EXTENSION);
        if(!array_key_exists($ext, $allowed)) die("Error: Please select a valid file format for signature.");
        $maxsize = 5 * 1024 * 1024;
        if($filesize > $maxsize) die("Error: Signature file size is larger than the allowed limit.");
        if(in_array($filetype, $allowed)) {
            move_uploaded_file($_FILES["signature"]["tmp_name"], "../../images/mastersignature/" . $filename2);
        } else {
            echo "Error: There was a problem uploading your signature file. Please try again."; 
        }
    }

    $msg = addmasteradmin($filename1, $filename2, $name, $emailid, $mobileno, $address, $username, $password, $status, $getid);
}
?>

<script type="text/javascript">
    function deleteimage(a, b, c, d, e, f) {
        $.ajax({
            type: "POST",
            url: "<?php echo $sitename; ?>config/functions_ajax.php",
            data: {image: a, id: b, table: c, path: d, images: e, pid: f},
            success: function (data) {
                $('#delimage').html(data);
            }
        });
    }
    
    function deletesignature(a, b, c, d, e, f) {
        $.ajax({
            type: "POST",
            url: "<?php echo $sitename; ?>config/functions_ajax.php",
            data: {image: a, id: b, table: c, path: d, images: e, pid: f},
            success: function (data) {
                $('#delsignature').html(data);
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
                        <a href="<?php echo $sitename; ?>master/masteradmin.htm"><button type="button" class="btn btn-default">Back to Listings Page</button></a>
                    </div>
                    <h4 class="page-title"><?php
                        if (isset($_REQUEST['banid'])) {
                            echo "Edit";
                        } else {
                            echo "Add";
                        }
                        ?> Master Admin</h4>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item">Master</li>
                        <li class="breadcrumb-item active"><?php
                            if (isset($_REQUEST['banid'])) {
                                echo "Edit";
                            } else {
                                echo "Add";
                            }
                            ?> Master</li>
                    </ol>
                    <br>
                </div>
            </div>
            <div class="row">
                <div class="col-sm-12">
                    <div class="card-box">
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
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <label>Name<span style="color:#FF0000;"> *</span></label>
                                                    <input type="text" required="required" name="name" placeholder="Enter Name" id="brand_name" class="form-control" value="<?php echo getmasteradmin('name',$_REQUEST['banid']); ?>">
                                                </div>
                                                <div class="col-md-6">
                                                    <label>Emailid</label>
                                                    <input type="email" name="emailid" placeholder="Enter Emailid" id="brand_name" class="form-control" value="<?php echo getmasteradmin('emailid',$_REQUEST['banid']); ?>">
                                                </div>
                                            </div>
                                            <br>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <label>Username<span style="color:#FF0000;"> *</span></label>
                                                    <input type="text" required="required" name="username" placeholder="Enter Username" id="brand_name" class="form-control" value="<?php echo getmasteradmin('username',$_REQUEST['banid']); ?>">
                                                </div>
                                                <div class="col-md-6">
                                                    <label>Password<span style="color:#FF0000;"> *</span></label>
                                                    <input type="text" required="required" name="password" placeholder="Enter Password" id="brand_name" class="form-control" value="<?php echo getmasteradmin('password',$_REQUEST['banid']); ?>">
                                                </div>
                                            </div>
                                            <br>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <label>Logo <span style="color:#FF0000;"> *(Recommended Size 1349 Pixels Width and 500 Pixels Height)</span></label>
                                                    <input type="file" value="<?php echo getmasteradmin('logo', $_REQUEST['banid']); ?>" name="image" class="form-control">
                                                </div>
                                                <?php if (getmasteradmin('logo', $_REQUEST['banid']) != '') { ?>
                                                <div class="col-md-6 col-sm-6 col-xs-12" id="delimage">
                                                    <label> </label>
                                                    <img src="<?php echo $fsitename; ?>images/masterlogo/<?php echo getmasteradmin('logo', $_REQUEST['banid']); ?>" style="padding-bottom:10px;" height="100" />
                                                    <button type="button" style="cursor:pointer;" class="btn btn-danger" name="del" id="del" onclick="javascript:deleteimage('<?php echo getmasteradmin('logo', $_REQUEST['banid']); ?>', '<?php echo $_REQUEST['banid']; ?>', 'masteradmin', '../../images/masterlogo/', 'logo', 'id');"><i class="fa fa-close">&nbsp;Delete Logo</i></button>
                                                </div>
                                                <?php } ?>
                                            </div>
                                            <br>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <label>Signature <span style="color:#FF0000;"> *(Recommended Size 300 Pixels Width and 100 Pixels Height)</span></label>
                                                    <input type="file" value="<?php echo getmasteradmin('signature', $_REQUEST['banid']); ?>" name="signature" class="form-control">
                                                </div>
                                                <?php if (getmasteradmin('signature', $_REQUEST['banid']) != '') { ?>
                                                <div class="col-md-6 col-sm-6 col-xs-12" id="delsignature">
                                                    <label> </label>
                                                    <img src="<?php echo $fsitename; ?>images/mastersignature/<?php echo getmasteradmin('signature', $_REQUEST['banid']); ?>" style="padding-bottom:10px;" height="100" />
                                                    <button type="button" style="cursor:pointer;" class="btn btn-danger" name="del" id="del" onclick="javascript:deletesignature('<?php echo getmasteradmin('signature', $_REQUEST['banid']); ?>', '<?php echo $_REQUEST['banid']; ?>', 'masteradmin', '../../images/mastersignature/', 'signature', 'id');"><i class="fa fa-close">&nbsp;Delete Signature</i></button>
                                                </div>
                                                <?php } ?>
                                            </div>
                                            <br>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="row">
                                                        <div class="col-md-12">
                                                            <label>Mobileno<span style="color:#FF0000;"> *</span></label>
                                                            <input type="number" required="required" name="mobileno" placeholder="Enter Mobileno" id="brand_name" class="form-control" value="<?php echo getmasteradmin('mobileno',$_REQUEST['banid']); ?>">
                                                        </div>
                                                    </div>
                                                    <br>
                                                    <div class="row">
                                                        <div class="col-md-12">
                                                            <label>Status</label>
                                                            <select name="status" class="form-control">
                                                                <option value="1" <?php if(getmasteradmin('status',$_REQUEST['banid'])=='1') { ?> selected="selected" <?php } ?>>Active</option>      
                                                                <option value="0" <?php if(getmasteradmin('status',$_REQUEST['banid'])=='0') { ?> selected="selected" <?php } ?>>Inactive</option>      
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <label>Address<span style="color:#FF0000;"> *</span></label>
                                                    <textarea name="address" class="form-control" required="required"><?php echo getmasteradmin('address',$_REQUEST['banid']); ?></textarea>                          
                                                </div>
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
                                                    <a href="<?php echo $sitename; ?>master/masteradmin.htm">Back to Listings page</a>
                                                </div>
                                            </div>
                                        </div>
                                        <br>
                                    </div>
                                </form>
                            </div> 
                        </div> 
                    </div> 
                </div> 
            </div> 
        </div> 
    </div> 
</div>

<?php include ('../../require/footer.php'); ?>

<script>
    function getmanager(a) {
        $.ajax({
            url: "<?php echo $sitename; ?>ajaxfunction.php",
            data: {supervisor: a},
            success: function (data) {
                $("#manager").html(data);
            }
        });
    }
</script>  
<script type="text/javascript">
    $('#normalexamples').dataTable({
        "bProcessing": true,
        "bServerSide": false,
        //"scrollX": true,
        "searching": true,
        "sAjaxSource": "<?php echo $sitename; ?>pages/dataajax/gettablevalues.php?types=subadminstafftable&subid=<?php echo $_REQUEST['banid']; ?>"
    });
</script>