<?php
function delmasteradmin($a) {
$b = str_replace(".", ",", $a);
$b = explode(",", $b);
foreach ($b as $c) {
global $db;

$get1 = $db->prepare("DELETE FROM users WHERE type=? AND typeid = ? ");
$get1->execute(array('admin',$c));


$get = $db->prepare("DELETE FROM masteradmin WHERE id = ? ");
$get->execute(array($c));
}
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i> Successfully Deleted!</h4></div>';
return $res;
}


function addmasteradmin($filename1, $filename2, $name, $emailid, $mobileno, $address, $username, $password, $status, $getid)
{
    global $db;

    try {
        // Check if signature column exists in the table
        $columnExists = false;
        try {
            $checkColumn = $db->query("SHOW COLUMNS FROM masteradmin LIKE 'signature'");
            $columnExists = ($checkColumn->rowCount() > 0);
        } catch (PDOException $e) {
            // Column check failed, assume it doesn't exist
            $columnExists = false;
        }

        if ($getid == '') {
            // Insert new record
            $link22 = FETCH_all("SELECT * FROM masteradmin WHERE name=?", $name);
            if ($link22['name'] == '') {
                if ($columnExists) {
                    // Insert with signature
                    $resa = $db->prepare("INSERT INTO masteradmin (logo, signature, name, emailid, mobileno, address, status, username, password) VALUES(?,?,?,?,?,?,?,?,?)");
                    $resa->execute(array($filename1, $filename2, $name, $emailid, $mobileno, $address, $status, $username, $password));
                } else {
                    // Insert without signature
                    $resa = $db->prepare("INSERT INTO masteradmin (logo, name, emailid, mobileno, address, status, username, password) VALUES(?,?,?,?,?,?,?,?)");
                    $resa->execute(array($filename1, $name, $emailid, $mobileno, $address, $status, $username, $password));
                }

                $lastid11 = $db->lastInsertId();
                
                // Create user
                $uresa = $db->prepare("INSERT INTO users (`type`,`typeid`, `name`, `val1`, `val2`, `val3`, `emailid`, `mobileno`, `orgpassword`, `status`) VALUES (?,?,?,?,?,?,?,?,?,?)");
                $uresa->execute(array('admin', $lastid11, $name, $username, md5($password), $status, $emailid, $mobileno, $password, $status));
                
                $res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';
            } else {
                $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Subadmin Name already exists!</h4></div>';
            }
        } else {
            // Update existing record
            $link22 = FETCH_all("SELECT * FROM masteradmin WHERE name=? AND id!=?", $name, $getid);
            if ($link22['staff_name'] == '') {
                if ($columnExists) {
                    // Update with signature
                    $resa = $db->prepare("UPDATE masteradmin SET logo=?, signature=?, username=?, password=?, name=?, emailid=?, mobileno=?, address=?, status=? WHERE id=?");
                    $resa->execute(array($filename1, $filename2, $username, $password, $name, $emailid, $mobileno, $address, $status, $getid));
                } else {
                    // Update without signature
                    $resa = $db->prepare("UPDATE masteradmin SET logo=?, username=?, password=?, name=?, emailid=?, mobileno=?, address=?, status=? WHERE id=?");
                    $resa->execute(array($filename1, $username, $password, $name, $emailid, $mobileno, $address, $status, $getid));
                }

                // Update user
                $uresa = $db->prepare("UPDATE users SET `name`=?, `val1`=?, `val2`=?, `val3`=?, `emailid`=?, `mobileno`=?, `orgpassword`=?, `status`=? WHERE `typeid`=? AND `type`=?");
                $uresa->execute(array($name, $username, md5($password), $status, $emailid, $mobileno, $password, $status, $getid, 'admin'));

                $res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';
            } else {
                $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Subadmin Name already exists!</h4></div>';
            }
        }
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Database error occurred. Please try again.</h4></div>';
    }
    
    return $res;
}



function getmasteradmin($a, $b) {
global $db;
$get1 = $db->prepare("SELECT * FROM masteradmin WHERE id=?");
$get1->execute(array($b));
$get = $get1->fetch(PDO::FETCH_ASSOC);
$res = $get[$a];
return $res;
}



function getparticular($a, $b) {
global $db;
$get1 = $db->prepare("SELECT * FROM particulars WHERE id=?");
$get1->execute(array($b));
$get = $get1->fetch(PDO::FETCH_ASSOC);
$res = $get[$a];
return $res;
}

function addpaticular($particular,$points,$status,$getid)
{
global $db;
if ($getid == '')
{
$link22 = FETCH_all("SELECT * FROM particulars WHERE particular=?", $particular);
if ($link22['particular'] == '')
{
$masterid=$_SESSION['usertypeid'];
$resa = $db->prepare("INSERT INTO particulars (masterid,particular,points,status) VALUES (?,?,?,?)");
$resa->execute(array($masterid,$particular,$points,$status));
$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';
}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>particular already exists!</h4></div>';
}
}
else
{
$link22 = FETCH_all("SELECT * FROM particulars WHERE particular=? AND id!=?", $particular,$getid);
if ($link22['particular'] == '')
{
$resa = $db->prepare("UPDATE particulars SET particular=?, points=?,status=? WHERE id=?");
$resa->execute(array(trim($particular),trim($points),trim($status), $getid));


$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';

}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Brand already exists!</h4></div>';
}
}
return $res;
}

function delparticular($a) {
$b = str_replace(".", ",", $a);
$b = explode(",", $b);
foreach ($b as $c) {
global $db;
$get = $db->prepare("DELETE FROM particulars WHERE id = ? ");
$get->execute(array($c));
}
}


function delsubadmin($a) {
$b = str_replace(".", ",", $a);
$b = explode(",", $b);
foreach ($b as $c) {
global $db;

$get1 = $db->prepare("DELETE FROM users WHERE type=? AND typeid = ? ");
$get1->execute(array('subadmin',$c));


$get = $db->prepare("DELETE FROM subadmin WHERE id = ? ");
$get->execute(array($c));
}
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i> Successfully Deleted!</h4></div>';
return $res;
}
function addsubadmin($name,$emailid,$mobileno,$address,$username,$password,$status,$getid)
{
global $db;


if ($getid == '')
{
$link22 = FETCH_all("SELECT * FROM subadmin WHERE name=? ", $name);
if ($link22['name'] == '')
{
$masterid=$_SESSION['usertypeid'];
$resa = $db->prepare("INSERT INTO subadmin (masterid,name,emailid,mobileno,address,status,username,password) VALUES (?,?,?,?,?,?,?,?)");
$resa->execute(array($masterid,$name,$emailid,$mobileno,$address,$status,$username,$password));

$lastid11=$db->lastInsertId();
//create user
$uresa = $db->prepare("INSERT INTO users (`type`,`typeid`, `name`, `val1`, `val2`, `val3`, `emailid`, `mobileno`, `orgpassword`, `status`) VALUES (?,?,?,?,?,?,?,?,?,?)" );
$uresa->execute(array('subadmin',$lastid11,$name,$username,md5($password),$status,$emailid,$mobileno,$password,$status));
//create user


$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';
}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Subadmin Name already exists!</h4></div>';
}
}
else
{
$link22 = FETCH_all("SELECT * FROM subadmin WHERE name=? AND id!=?", $name,$getid);
if ($link22['staff_name'] == '')
{
$resa = $db->prepare("UPDATE subadmin SET username=?,password=?,name=?,emailid=?,mobileno=?,address=?,status=? WHERE id=?");
$resa->execute(array($username,$password,$staff_name,$emailid,$mobileno,$address,$status,$getid));


//update user
$uresa = $db->prepare("UPDATE users SET `name`=?, `val1`=?, `val2`=?, `val3`=?, `emailid`=?, `mobileno`=?, `orgpassword`=?, `status`=? WHERE `typeid`=? AND `type`=? " );
$uresa->execute(array($name,$username,md5($password),$status,$emailid,$mobileno,$password,$status,$getid,'subadmin'));
//update user


$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';

}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Subadmin Name already exists!</h4></div>';
}
}
return $res;
}

function getsubadmin($a, $b) {
global $db;
$get1 = $db->prepare("SELECT * FROM subadmin WHERE id=?");
$get1->execute(array($b));
$get = $get1->fetch(PDO::FETCH_ASSOC);
$res = $get[$a];
return $res;
}
function delwork($a) {
$b = str_replace(".", ",", $a);
$b = explode(",", $b);
foreach ($b as $c) {
global $db;
$get = $db->prepare("DELETE FROM work WHERE id = ? ");
$get->execute(array($c));
}
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i> Successfully Deleted!</h4></div>';
return $res;
}

function addwork($work_name1,$work_staff1,$work_project1,$work_remark1)
{
global $db;

$work_name=explode(',',$work_name1);
$work_staff=explode(',',$work_staff1);
$work_project=explode(',',$work_project1);
$work_remark=explode(',',$work_remark1);

$i=0;
if($_SESSION['usertype']=='subuser') {
$usertype="subuser";	
$userid=getusers('typeid',$_SESSION['GRUID']);
} else if($_SESSION['usertype']=='subadmin') {
$usertype="subadmin";	
$userid=getusers('typeid',$_SESSION['GRUID']);
}
else
{
$usertype="admin";	
$userid=$_SESSION['GRUID'];	
}


foreach($work_name as $work_names)
{
if($work_names!='') {
$work_staffs=$work_staff[$i];
$work_projects=$work_project[$i];
$work_remarks=$work_remark[$i];

$resa = $db->prepare("INSERT INTO work (usertype,userid,work_name,work_staff,work_project,work_remark) VALUES(?,?,?,?,?,?)");
$resa->execute(array($usertype,$userid,$work_names,$work_staffs,$work_projects,$work_remarks));


$i++;	
}
}

$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';

return $res;
}

function delstaff($a) {
$b = str_replace(".", ",", $a);
$b = explode(",", $b);
foreach ($b as $c) {
global $db;

$get1 = $db->prepare("DELETE FROM users WHERE type=? AND typeid = ? ");
$get1->execute(array('subuser',$c));


$get = $db->prepare("DELETE FROM staffs WHERE id = ? ");
$get->execute(array($c));
}
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i> Successfully Deleted!</h4></div>';
return $res;
}



function getwork($a, $b) {
global $db;
$get1 = $db->prepare("SELECT * FROM work WHERE id=?");
$get1->execute(array($b));
$get = $get1->fetch(PDO::FETCH_ASSOC);
$res = $get[$a];
return $res;
}
function getstaff($a, $b) {
global $db;
$get1 = $db->prepare("SELECT * FROM staffs WHERE id=?");
$get1->execute(array($b));
$get = $get1->fetch(PDO::FETCH_ASSOC);
$res = $get[$a];
return $res;
}


function delexpense($a) {
$b = str_replace(".", ",", $a);
$b = explode(",", $b);
foreach ($b as $c) {
global $db;
$get = $db->prepare("DELETE FROM expense WHERE id = ? ");
$get->execute(array($c));
}
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i> Successfully Deleted!</h4></div>';
return $res;
}

function addexpense($expense_date1,$expense_particular1,$expense_amt1)
{
global $db;
$expense_date=explode(',',$expense_date1);
$expense_particular=explode(',',$expense_particular1);
$expense_amt=explode(',',$expense_amt1);

if($_SESSION['usertype']=='subuser') {
$usertype="subuser";	
$userid=getusers('typeid',$_SESSION['GRUID']);
}
else if($_SESSION['usertype']=='subadmin') {
$usertype="subadmin";	
$userid=getusers('typeid',$_SESSION['GRUID']);
}
else
{
$usertype="admin";	
$userid=$_SESSION['GRUID'];	
}


$i=0;
foreach($expense_particular as $expense_particulars)
{
	if($expense_particulars!='') { 
$expense_amts=$expense_amt[$i];
$expense_dates=$expense_date[$i];
$resa = $db->prepare("INSERT INTO expense (usertype,userid,expense_date,particular,amount) VALUES(?,?,?,?,?)");
$resa->execute(array($usertype,$userid,$expense_dates,$expense_particulars,$expense_amts));
	}
	
$i++;	
}

$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';

return $res;
}
function delincome($a) {
$b = str_replace(".", ",", $a);
$b = explode(",", $b);
foreach ($b as $c) {
global $db;
$get = $db->prepare("DELETE FROM income WHERE id = ? ");
$get->execute(array($c));
}
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i> Successfully Deleted!</h4></div>';
return $res;
}

function addincome($income_date1,$income_particular1,$income_amt1)
{
global $db;
$income_date=explode(',',$income_date1);
$income_particular=explode(',',$income_particular1);
$income_amt=explode(',',$income_amt1);

$i=0;

if($_SESSION['usertype']=='subuser') {
$usertype="subuser";	
$userid=getusers('typeid',$_SESSION['GRUID']);
}
else if($_SESSION['usertype']=='subadmin') {
$usertype="subadmin";	
$userid=getusers('typeid',$_SESSION['GRUID']);
}
else
{
$usertype="admin";	
$userid=$_SESSION['GRUID'];	
}

foreach($income_particular as $income_particulars)
{
	if($income_particulars!='') {
$income_amts=$income_amt[$i];
$income_dates=$income_date[$i];
$resa = $db->prepare("INSERT INTO income (usertype,userid,income_date,particular,amount) VALUES(?,?,?,?,?)");
$resa->execute(array($usertype,$userid,$income_dates,$income_particulars,$income_amts));


$i++;	
	}
	
}

$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';

return $res;
}




function adddeliverycharge($kmid1,$kmfrom1,$kmto1,$amount1)
{
global $db;

$createid=getusers('vendor',$_SESSION['GRUID']);
$kmid=explode(',',$kmid1);
$kmfrom=explode(',',$kmfrom1);
$kmto=explode(',',$kmto1);
$amount=explode(',',$amount1);
$i=0;
foreach($kmfrom as $kmfroms)
{
$kmidd=$kmid[$i];
$kmtod=$kmto[$i];
$amountd=$amount[$i];
if($kmidd==''){
$resa = $db->prepare("INSERT INTO delivery_charge (subadmin,from_km,to_km,amount) VALUES(?,?,?,?)");
$resa->execute(array($createid,$kmfroms,$kmtod,$amountd));
}
else
{
$resa = $db->prepare("UPDATE delivery_charge SET subadmin=?,from_km=?,to_km=?,amount=? WHERE id=?");
$resa->execute(array($createid,$kmfroms,$kmtod,$amountd,$kmidd));
	
}

$i++;	
}

$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';

return $res;
}

function getexpense($a, $b) {
global $db;
$get1 = $db->prepare("SELECT * FROM expense WHERE id=?");
$get1->execute(array($b));
$get = $get1->fetch(PDO::FETCH_ASSOC);
$res = $get[$a];
return $res;
}


function delexpensetype($a) {
$b = str_replace(".", ",", $a);
$b = explode(",", $b);
foreach ($b as $c) {
global $db;
$get = $db->prepare("DELETE FROM expense_type WHERE id = ? ");
$get->execute(array($c));
}
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i> Successfully Deleted!</h4></div>';
return $res;
}
function addexpensetype($expense_type,$status,$getid)
{
global $db;

 if($_SESSION['usertype']=='subadmin')
{
$createid=getusers('vendor',$_SESSION['GRUID']);
$createby="subadmin";
}	
else
{
$createid=$_SESSION['GRUID'];
$createby="admin";	
}

if ($getid == '')
{
$link22 = FETCH_all("SELECT * FROM expense_type WHERE expense_type=? AND createid=? AND createby=?", $expense_type,$createid,$createby);
if ($link22['expense_type'] == '')
{
if($_SESSION['usertype']=='subadmin')
{
$createid=getusers('vendor',$_SESSION['GRUID']);
$createby="subadmin";
}	
else
{
$createid=$_SESSION['GRUID'];
$createby="admin";	
}

$resa = $db->prepare("INSERT INTO expense_type (createid,createby,expense_type,status) VALUES(?,?,?,?)");
$resa->execute(array($createid,$createby,$expense_type,$status));
$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';
}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Expense Type already exists!</h4></div>';
}
}
else
{
$link22 = FETCH_all("SELECT * FROM expense_type WHERE expense_type=? AND createid=? AND createby=? AND id!=?", $expense_type,$createid,$createby,$getid);
if ($link22['expense_type'] == '')
{
$resa = $db->prepare("UPDATE expense_type SET expense_type=?,status=? WHERE id=?");
$resa->execute(array(trim($expense_type),trim($status), $getid));

$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';

}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Expense Type already exists!</h4></div>';
}
}
return $res;
}
function getexpensetype($a, $b) {
global $db;
$get1 = $db->prepare("SELECT * FROM expense_type WHERE id=?");
$get1->execute(array($b));
$get = $get1->fetch(PDO::FETCH_ASSOC);
$res = $get[$a];
return $res;
}


function delhelp($a) {
$b = str_replace(".", ",", $a);
$b = explode(",", $b);
foreach ($b as $c) {
global $db;
$get = $db->prepare("DELETE FROM faq WHERE id = ? ");
$get->execute(array($c));
}
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i> Successfully Deleted!</h4></div>';
return $res;
}


function addhelp($question,$answer,$status,$getid)
{
global $db;
if ($getid == '')
{
$link22 = FETCH_all("SELECT * FROM faq WHERE question=?", $question);
if ($link22['question'] == '')
{

$resa = $db->prepare("INSERT INTO faq ( question,answer,status) VALUES(?,?,?)");
$resa->execute(array($question,$answer,$status));
$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';
}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Question already exists!</h4></div>';
}
}
else
{
$link22 = FETCH_all("SELECT * FROM faq WHERE question=? AND id!=?", $question,$getid);
if ($link22['question'] == '')
{
$resa = $db->prepare("UPDATE faq SET question=?,answer=?,status=? WHERE id=?");
$resa->execute(array(trim($question),trim($answer),trim($status), $getid));


$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';

}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Question already exists!</h4></div>';
}
}
return $res;
}
function gethelp($a, $b) {
global $db;
$get1 = $db->prepare("SELECT * FROM faq WHERE id=?");
$get1->execute(array($b));
$get = $get1->fetch(PDO::FETCH_ASSOC);
$res = $get[$a];
return $res;
}

function addoffersetting($usertype,$adminid,$offer_name,$offer_on,$offer_in,$min_order,$max_discount,$offer_details,$status,$getid)
{
global $db;
if ($getid == '')
{
$link22 = FETCH_all("SELECT * FROM offers WHERE offer_name=? AND vendor=?", $offer_name,getusers('vendor',$_SESSION['GRUID']));
if ($link22['offer_name'] == '')
{

$token=md5(uniqid(rand()));

$resa = $db->prepare("INSERT INTO offers (`usertype`,`adminid`,
`offer_name`,`offer_on`,offer_in,min_order,max_discount,offer_details,status) VALUES (?,?,?,?,?,?,?,?,?)" );
$resa->execute(array($usertype,$adminid,$offer_name,$offer_on,$offer_in,$min_order,$max_discount,$offer_details,$status));


$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';
}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Offer Name already exists!</h4></div>';
}
}
else
{
$link22 = FETCH_all("SELECT * FROM offers WHERE offer_name=? AND vendor=? AND id!=?", $offer_name,getusers('vendor',$_SESSION['GRUID']),$getid);
if ($link22['offer_name'] == '')
{
$resa = $db->prepare("UPDATE offers SET usertype=?,adminid=?,offer_name=?,offer_on=?,offer_in=?,min_order=?,max_discount=?,offer_details=?,status=? WHERE id=?");
$resa->execute(array($usertype,$adminid,$offer_name,$offer_on,$offer_in,$min_order,$max_discount,$offer_details,$status,$getid));


$resalog = $db->prepare("INSERT INTO offers_log (`usertype`,`adminid`,
`offer_name`,`offer_on`,offer_in,min_order,max_discount,offer_details,status) VALUES (?,?,?,?,?,?,?,?,?)" );
$resalog->execute(array($usertype,$adminid,$offer_name,$offer_on,$offer_in,$min_order,$max_discount,$offer_details,$status));


$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';

}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Offer Name or Username already exists!</h4></div>';
}
}
return $res;
}



//////Offers//////
function getoffer($a, $b) {
global $db;
$get1 = $db->prepare("SELECT * FROM offers WHERE id=?");
$get1->execute(array($b));
$get = $get1->fetch(PDO::FETCH_ASSOC);
$res = $get[$a];
return $res;
}
function getaddresslocation($a, $b) {
    global $db;
    $get1 = $db->prepare("SELECT * FROM `customer_location` WHERE `id`=?");
    $get1->execute(array($b));
    $get = $get1->fetch(PDO::FETCH_ASSOC);
    $res = $get[$a];
    return $res;
}
function getaddon($a, $b) {
    global $db;
    $get1 = $db->prepare("SELECT * FROM `addonprice` WHERE `id`=?");
    $get1->execute(array($b));
    $get = $get1->fetch(PDO::FETCH_ASSOC);
    $res = $get[$a];
    return $res;
}

function addoffer($offer_name,$offer_on,$offer_in,$min_order,$max_discount,$offer_details,$status,$getid)
{
global $db;
if ($getid == '')
{
$link22 = FETCH_all("SELECT * FROM offers WHERE offer_name=? AND vendor=?", $offer_name,getusers('vendor',$_SESSION['GRUID']));
if ($link22['offer_name'] == '')
{

$token=md5(uniqid(rand()));

$resa = $db->prepare("INSERT INTO offers (`vendor`,`offer_name`,`offer_on`,offer_in,min_order,max_discount,offer_details,status) VALUES (?,?,?,?,?,?,?,?)" );
$resa->execute(array(getusers('vendor',$_SESSION['GRUID']),$offer_name,$offer_on,$offer_in,$min_order,$max_discount,$offer_details,$status));


$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';
}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Offer Name already exists!</h4></div>';
}
}
else
{
$link22 = FETCH_all("SELECT * FROM offers WHERE offer_name=? AND vendor=? AND id!=?", $offer_name,getusers('vendor',$_SESSION['GRUID']),$getid);
if ($link22['offer_name'] == '')
{
$resa = $db->prepare("UPDATE offers SET offer_name=?,offer_on=?,offer_in=?,min_order=?,max_discount=?,offer_details=?,status=? WHERE id=?");
$resa->execute(array($offer_name,$offer_on,$offer_in,$min_order,$max_discount,$offer_details,$status,$getid));



$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';

}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Offer Name or Username already exists!</h4></div>';
}
}
return $res;
}
function deloffer($a) {
$b = str_replace(".", ",", $a);
$b = explode(",", $b);
foreach ($b as $c) {
global $db;
$get = $db->prepare("DELETE FROM offers WHERE id = ? ");
$get->execute(array($c));
}
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i> Successfully Deleted!</h4></div>';
return $res;
}


//////Delivery Person//////
function getdeliveryboy($a, $b) {
global $db;
$get1 = $db->prepare("SELECT * FROM deliveryboy WHERE id=?");
$get1->execute(array($b));
$get = $get1->fetch(PDO::FETCH_ASSOC);
$res = $get[$a];
return $res;
}

function adddeliveryboy($subadmin,$name,$emailid,$mobileno,$address,$status,$getid)
{
global $db;
if ($getid == '')
{
$link22 = FETCH_all("SELECT * FROM deliveryboy WHERE name=? AND subadmin=?", $name,$subadmin);
if ($link22['name'] == '')
{

$token=md5(uniqid(rand()));

$resa = $db->prepare("INSERT INTO deliveryboy (`subadmin`,`name`,emailid,mobileno,address,status) VALUES (?,?,?,?,?,?)" );
$resa->execute(array($subadmin,$name,$emailid,$mobileno,$address,$status));


$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';
}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Delivery Person Name already exists!</h4></div>';
}
}
else
{
$link22 = FETCH_all("SELECT * FROM deliveryboy WHERE name=? AND subadmin=? AND id!=?", $name,$subadmin,$getid);
if ($link22['name'] == '')
{
$resa = $db->prepare("UPDATE deliveryboy SET subadmin=?,name=?,emailid=?,mobileno=?,address=?,status=? WHERE id=?");
$resa->execute(array($subadmin,$name,$emailid,$mobileno,$address,$status,$getid));



$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';

}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Delivery Person Name or Username already exists!</h4></div>';
}
}
return $res;
}
function deldeliveryboy($a) {
$b = str_replace(".", ",", $a);
$b = explode(",", $b);
foreach ($b as $c) {
global $db;
$get = $db->prepare("DELETE FROM deliveryboy WHERE id = ? ");
$get->execute(array($c));
}
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i> Successfully Deleted!</h4></div>';
return $res;
}



//////Units//////
function delunit($a) {
$b = str_replace(".", ",", $a);
$b = explode(",", $b);
foreach ($b as $c) {
global $db;
$get = $db->prepare("DELETE FROM units WHERE id = ? ");
$get->execute(array($c));
}
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i> Successfully Deleted!</h4></div>';
return $res;
}


function addunit($unit,$status,$getid)
{
global $db;
if ($getid == '')
{
$link22 = FETCH_all("SELECT * FROM units WHERE unit=?", $unit);
if ($link22['unit'] == '')
{

 $getorderno = FETCH_all("SELECT * FROM `units` WHERE `id`!=? ORDER BY `order` DESC", 0);
        $ordno=$getorderno['order']+1;
		
$resa = $db->prepare("INSERT INTO units (`order`,unit,status) VALUES (?,?,?)" );
$resa->execute(array($ordno,$unit,$status));
$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';
}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Unit already exists!</h4></div>';
}
}
else
{
$link22 = FETCH_all("SELECT * FROM units WHERE unit=? AND id!=?", $type,$getid);
if ($link22['unit'] == '')
{
$resa = $db->prepare("UPDATE units SET unit=?,status=? WHERE id=?");
$resa->execute(array(trim($unit),trim($status), $getid));


$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';

}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Unit already exists!</h4></div>';
}
}
return $res;
}
function getunits($a, $b) {
global $db;
$get1 = $db->prepare("SELECT * FROM units WHERE id=?");
$get1->execute(array($b));
$get = $get1->fetch(PDO::FETCH_ASSOC);
$res = $get[$a];
return $res;
}

//////Vendor//////
function getvendor($a, $b) {
global $db;
$get1 = $db->prepare("SELECT * FROM vendor WHERE id=?");
$get1->execute(array($b));
$get = $get1->fetch(PDO::FETCH_ASSOC);
$res = $get[$a];
return $res;
}

function addvendor($subadmin,$popular,$package_charge,$filename1,$types,$gst,$fbreakfast,$tbreakfast,$flunch,$tlunch,$fsnacks,$tsnacks,$fdinner,$tdinner,$name,$contact_person,$emailid,$mobileno,$address,$username,$password,$lat,$lngt,$status,$getid)
{
global $db;
if ($getid == '')
{
$link22 = FETCH_all("SELECT * FROM vendor WHERE name=? AND username=? AND `subadmin`=?", $name,$username,$subadmin);
if ($link22['name'] == '')
{

$token=md5(uniqid(rand()));

$resa = $db->prepare("INSERT INTO vendor (`subadmin`,`popular`,`package_charge`,`image`,`types`,`token`,`gst`,`fbreakfast`, `tbreakfast`, `flunch`, `tlunch`, `fsnacks`, `tsnacks`, `fdinner`, `tdinner`,`name`,contact_person,emailid,mobileno,address,username,password,lat,lngt,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)" );
$resa->execute(array($subadmin,$popular,$package_charge,$filename1,$types,$token,$gst,$fbreakfast,$tbreakfast,$flunch,$tlunch,$fsnacks,$tsnacks,$fdinner,$tdinner,$name,$contact_person,$emailid,$mobileno,$address,$username,$password,$lat,$lngt,$status));
$lastid11=$db->lastInsertId();
//create user
$uresa = $db->prepare("INSERT INTO users (`type`,`vendor`, `name`, `appupdate`, `delivery_charge`, `owner_status`, `val1`, `val2`, `val3`, `emailid`, `mobileno`, `orgpassword`, `status`) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)" );
$uresa->execute(array('vendor',$lastid11,$name,'','','',$username,md5($password),$status,$emailid,$mobileno,$password,$status));
//create user
$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';
}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Shop Name or Username already exists!</h4></div>';
}
}
else
{
$link22 = FETCH_all("SELECT * FROM vendor WHERE name=? AND `username`=? AND `subadmin`=? AND id!=?", $name,$username,$subadmin,$getid);
if ($link22['name'] == '')
{
$resa = $db->prepare("UPDATE vendor SET `subadmin`=?,`popular`=?,`package_charge`=?,`image`=?,`types`=?,`gst`=?, `fbreakfast`=?, `tbreakfast`=?, `flunch`=?, `tlunch`=?, `fsnacks`=?, `tsnacks`=?, `fdinner`=?, `tdinner`=?,name=?,contact_person=?,emailid=?,mobileno=?,address=?,username=?,password=?,lat=?,lngt=?,status=? WHERE id=?");
$resa->execute(array($subadmin,$popular,$package_charge,$filename1,$types,$gst,$fbreakfast,$tbreakfast,$flunch,$tlunch,$fsnacks,$tsnacks,$fdinner,$tdinner,$name,$contact_person,$emailid,$mobileno,$address,$username,$password,$lat,$lngt,$status,$getid));


//update user
$uresa = $db->prepare("UPDATE users SET `name`=?, `val1`=?, `val2`=?, `val3`=?, `emailid`=?, `mobileno`=?, `orgpassword`=?, `status`=? WHERE `vendor`=? AND `type`=? " );
$uresa->execute(array($name,$username,md5($password),$status,$emailid,$mobileno,$password,$status,$getid,'vendor'));
//update user

$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';

}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Shop Name or Username already exists!</h4></div>';
}
}
return $res;
}
function delvendor($a) {
$b = str_replace(".", ",", $a);
$b = explode(",", $b);
foreach ($b as $c) {
global $db;

$get1 = $db->prepare("DELETE FROM users WHERE vendor = ? AND `type`=?");
$get1->execute(array($c,'vendor'));


$get = $db->prepare("DELETE FROM vendor WHERE id = ? ");
$get->execute(array($c));
}
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i> Successfully Deleted!</h4></div>';
return $res;
}


//////Types//////
function deltype($a) {
$b = str_replace(".", ",", $a);
$b = explode(",", $b);
foreach ($b as $c) {
global $db;
$get = $db->prepare("DELETE FROM types WHERE id = ? ");
$get->execute(array($c));
}
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i> Successfully Deleted!</h4></div>';
return $res;
}


function addtype($type,$filename1,$status,$getid)
{
global $db;
if ($getid == '')
{
$link22 = FETCH_all("SELECT * FROM types WHERE type=?", $type);
if ($link22['type'] == '')
{

 $getorderno = FETCH_all("SELECT * FROM `types` WHERE `id`!=? ORDER BY `order` DESC", 0);
        $ordno=$getorderno['order']+1;
		
$resa = $db->prepare("INSERT INTO types (`order`,type,image,status) VALUES (?,?,?,?)" );
$resa->execute(array($ordno,$type,$filename1,$status));
$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';
}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Type already exists!</h4></div>';
}
}
else
{
$link22 = FETCH_all("SELECT * FROM types WHERE type=? AND id!=?", $type,$getid);
if ($link22['type'] == '')
{
$resa = $db->prepare("UPDATE types SET type=?,image=?,status=? WHERE id=?");
$resa->execute(array(trim($type),trim($filename1),trim($status), $getid));


$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';

}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Type already exists!</h4></div>';
}
}
return $res;
}
function gettypes($a, $b) {
global $db;
$get1 = $db->prepare("SELECT * FROM types WHERE id=?");
$get1->execute(array($b));
$get = $get1->fetch(PDO::FETCH_ASSOC);
$res = $get[$a];
return $res;
}

//////category bANNER//////
function delcategorybanner($a) {
$b = str_replace(".", ",", $a);
$b = explode(",", $b);
foreach ($b as $c) {
global $db;
$get = $db->prepare("DELETE FROM categorybanner WHERE id = ? ");
$get->execute(array($c));
}
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i> Successfully Deleted!</h4></div>';
return $res;
}


function addcategorybanner($name,$filename1,$status,$getid)
{
global $db;
if ($getid == '')
{
$link22 = FETCH_all("SELECT * FROM categorybanner WHERE banner_name=?", $name);
if ($link22['name'] == '')
{

$resa = $db->prepare("INSERT INTO categorybanner ( banner_name,image,status) VALUES(?,?,?)");
$resa->execute(array($name,$filename1,$status));
$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';
}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Offer already exists!</h4></div>';
}
}
else
{
$link22 = FETCH_all("SELECT * FROM categorybanner WHERE banner_name=? AND id!=?", $name,$getid);
if ($link22['name'] == '')
{
$resa = $db->prepare("UPDATE categorybanner SET banner_name=?,image=?,status=? WHERE id=?");
$resa->execute(array(trim($name),trim($filename1),trim($status), $getid));


$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';

}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Brand already exists!</h4></div>';
}
}
return $res;
}
function getcategorybanner($a, $b) {
global $db;
$get1 = $db->prepare("SELECT * FROM categorybanner WHERE id=?");
$get1->execute(array($b));
$get = $get1->fetch(PDO::FETCH_ASSOC);
$res = $get[$a];
return $res;
}
function totalcustomerorders($a) {
global $db;	
$get1 = $db->prepare("SELECT COUNT(*) AS `totorders` FROM orders WHERE customer_id=?");
$get1->execute(array($a));
$get = $get1->fetch(PDO::FETCH_ASSOC);
$res = $get['totorders'];
return $res;
}


//////////Sub Category///////////////
function getsubcategory($a, $b) {
    global $db;
    $get1 = $db->prepare("SELECT * FROM `subcategory` WHERE `id`=?");
    $get1->execute(array($b));
    $get = $get1->fetch(PDO::FETCH_ASSOC);
    $res = $get[$a];
    return $res;
}

function delsubcategory($a) {
    $b = str_replace(".", ",", $a);
    $b = explode(",", $b);
    foreach ($b as $c) {
        global $db;
		$getorderno = FETCH_all("SELECT * FROM `subcategory` WHERE `id`=?", $c);


      $get11 = $db->prepare("UPDATE `subcategory` SET `order`=`order`-1 WHERE `order`>'".$getorderno['order']."' ");
        $get11->execute(array());
		
		  $get1 = $db->prepare("DELETE FROM `products` WHERE `subcategory` = ? ");
        $get1->execute(array($c));
		
        $get = $db->prepare("DELETE FROM `subcategory` WHERE `id` = ? ");
        $get->execute(array($c));
    }
    $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i> Successfully Deleted!</h4></div>';
    return $res;
}

function addsubcategory($category,$subcategory,$filename1,$status,$getid) 
{
    global $db;
    if ($getid == '')
    {
             $link22 = FETCH_all("SELECT * FROM `subcategory` WHERE `category`=? AND `subcategory`=? AND `vendor`=?", $category, $subcategory,getusers('vendor',$_SESSION['GRUID']));
             if ($link22['id'] == '') 
             {
$getorderno = FETCH_all("SELECT * FROM `subcategory` WHERE `id`!=? AND `vendor`=? ORDER BY `order` DESC", 0,$_SESSION['GRUID']);
        $ordno=$getorderno['order']+1;
		
		
            $resa = $db->prepare("INSERT INTO `subcategory` (`vendor`,`order`,`image`,`category`,`subcategory`,`status`) VALUES (?,?,?,?,?,?)");

            $resa->execute(array(getusers('vendor',$_SESSION['GRUID']),$ordno,$filename1,$category,$subcategory,$status));
            $res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';
             }
             else
             {
                  $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Sub Category Name already exists!</h4></div>';
             }
      
    } 
    else 
    {
       
        $link22 = FETCH_all("SELECT * FROM `subcategory` WHERE `category`=? AND `subcategory`=?  AND `vendor`=? AND `id`!=?", $category,$subcategory,getusers('vendor',$_SESSION['GRUID']),$getid);
             if ($link22['id'] == '') 
             {
           $resa = $db->prepare("UPDATE `subcategory` SET `image`=?,`category`=?,`subcategory`=?,`status`=? WHERE `id`=?");
           $resa->execute(array(trim($filename1),trim($category),trim($subcategory),trim($status),$getid));
           
            $res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';
             }
             else
             {
                  $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Model Name already exists!</h4></div>';
             }
        
    }
    return $res;
}


//////bANNER//////
function deldriver($a) {
$b = str_replace(".", ",", $a);
$b = explode(",", $b);
foreach ($b as $c) {
global $db;
$get = $db->prepare("DELETE FROM driver WHERE id = ? ");
$get->execute(array($c));
}
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i> Successfully Deleted!</h4></div>';
return $res;
}


function adddriver($name,$emailid,$mobileno,$address,$username,$password,$status,$getid)
{
global $db;
if ($getid == '')
{
$link22 = FETCH_all("SELECT * FROM driver WHERE name=?", $name);
if ($link22['name'] == '')
{

$resa = $db->prepare("INSERT INTO driver ( name,emailid,mobileno,username,password,address,status) VALUES(?,?,?,?,?,?,?)");
$resa->execute(array($name,$emailid,$mobileno,$username,$password,$address,$status));
$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';
}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Driver Name already exists!</h4></div>';
}
}
else
{
$link22 = FETCH_all("SELECT * FROM driver WHERE name=? AND id!=?", $name,$getid);
if ($link22['name'] == '')
{
$resa = $db->prepare("UPDATE driver SET name=?,emailid=?,mobileno=?,address=?,username=?,password=?,status=? WHERE id=?");
$resa->execute(array(trim($name),trim($emailid),trim($mobileno),trim($address),trim($username),trim($password),trim($status), $getid));


$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';

}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Driver Name already exists!</h4></div>';
}
}
return $res;
}
function getunit($a, $b) {
global $db;
$get1 = $db->prepare("SELECT * FROM unitprice WHERE id=?");
$get1->execute(array($b));
$get = $get1->fetch(PDO::FETCH_ASSOC);
$res = $get[$a];
return $res;
}
function getorder($a, $b) {
global $db;
$get1 = $db->prepare("SELECT * FROM orders WHERE id=?");
$get1->execute(array($b));
$get = $get1->fetch(PDO::FETCH_ASSOC);
$res = $get[$a];
return $res;
}

//////bANNER//////
function delbanner($a) {
$b = str_replace(".", ",", $a);
$b = explode(",", $b);
foreach ($b as $c) {
global $db;
$get = $db->prepare("DELETE FROM banner WHERE id = ? ");
$get->execute(array($c));
}
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i> Successfully Deleted!</h4></div>';
return $res;
}


function addbanner($name,$filename1,$status,$getid)
{
global $db;
if ($getid == '')
{
$link22 = FETCH_all("SELECT * FROM banner WHERE banner_name=?", $name);
if ($link22['name'] == '')
{

$resa = $db->prepare("INSERT INTO banner ( banner_name,image,status) VALUES(?,?,?)");
$resa->execute(array($name,$filename1,$status));
$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';
}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Offer already exists!</h4></div>';
}
}
else
{
$link22 = FETCH_all("SELECT * FROM banner WHERE banner_name=? AND id!=?", $name,$getid);
if ($link22['name'] == '')
{
$resa = $db->prepare("UPDATE banner SET banner_name=?,image=?,status=? WHERE id=?");
$resa->execute(array(trim($name),trim($filename1),trim($status), $getid));


$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';

}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Brand already exists!</h4></div>';
}
}
return $res;
}
function getbanner($a, $b) {
global $db;
$get1 = $db->prepare("SELECT * FROM banner WHERE id=?");
$get1->execute(array($b));
$get = $get1->fetch(PDO::FETCH_ASSOC);
$res = $get[$a];
return $res;
}


///////////////Register//////////////
function getcustomer($a, $b) {
    global $db;
    $get1 = $db->prepare("SELECT * FROM `customer` WHERE `id`=?");
    $get1->execute(array($b));
    $get = $get1->fetch(PDO::FETCH_ASSOC);
    $res = $get[$a];
    return $res;
}

function delcustomer($a) {
    $b = str_replace(".", ",", $a);
    $b = explode(",", $b);
    foreach ($b as $c) {
        global $db;
        $get = $db->prepare("DELETE FROM `customer` WHERE `id` = ? ");
        $get->execute(array($c));
    }
    $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i> Successfully Deleted!</h4></div>';
    return $res;
}

function addregister($name,$mobileno,$email,$address,$token,$device_key,$password,$new_password,$country,$state,$district,$status,$getid) 
{
    global $db;
    if ($getid == '')
    {
             $link22 = FETCH_all("SELECT * FROM `register` WHERE `name`=? AND `address`=? ", $name,$address);
             if ($link22['id'] == '') 
             {

            $resa = $db->prepare("INSERT INTO `register` ( `name`,`mobileno`,`email`,`address`,`token`,`device_key`,`password`,`new_password`,`country`,`state`,`district`,`status`) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)");

            $resa->execute(array($name,$mobileno,$email,$address,$token,$device_key,$password,$new_password,$country,$state,$district,$status));
            $res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';
             }
             else
             {
                  $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Model Name already exists!</h4></div>';
             }
      
    } 
    else 
    {
       
        $link22 = FETCH_all("SELECT * FROM `register` WHERE `name`=? AND `address`=? AND `id`!=?", $name,$address,$getid);
             if ($link22['id'] == '') 
             {
           $resa = $db->prepare("UPDATE `register` SET `name`=?,`mobileno`=?,`email`=?,`address`=?,`token`=?,`device_key`=?,`password`=?,`new_password`=?,`country`=?,`state`=?,`district`=?,`status`=?,`date`=? WHERE `id`=?");
           $resa->execute(array(trim($name),trim($mobileno),trim($email),trim($address),trim($token),trim($device_key),trim($password),trim($new_password),trim($country),trim($state),trim($district),trim($status),trim($date),$getid));
           
            $res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';
             }
             else
             {
                  $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Model Name already exists!</h4></div>';
             }
        
    }
    return $res;
}

/////////////End//////////////////////

////////////Product//////////////////
function getproduct($a, $b) {
    global $db;
    $get1 = $db->prepare("SELECT * FROM `products` WHERE `id`=?");
    $get1->execute(array($b));
    $get = $get1->fetch(PDO::FETCH_ASSOC);
    $res = $get[$a];
    return $res;
}

function delproduct($a) {
    $b = str_replace(".", ",", $a);
    $b = explode(",", $b);
    foreach ($b as $c) {
        global $db;
		$getorderno = FETCH_all("SELECT * FROM `products` WHERE `id`=?", $c);


      $get11 = $db->prepare("UPDATE `products` SET `order`=`order`-1 WHERE `order`>'".$getorderno['order']."' ");
        $get11->execute(array());
		
        $get = $db->prepare("DELETE FROM `products` WHERE `id` = ? ");
        $get->execute(array($c));
    }
    $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i> Successfully Deleted!</h4></div>';
    return $res;
}

function addproduct($baseprice,$receipe_type,$unit_type,$qty,$package_charge,$available,$addonid1,$addon1,$addonprice1,$subcategory,$unitid1,$unit1,$price1,$sprice1,$name,$filename1,$category,$description,$status,$getid)
{
    global $db;
    if ($getid == '')
    {

             $link22 = FETCH_all("SELECT * FROM `products` WHERE `productname`=? AND `category`=? AND `subcategory`=? AND `vendor`=?", $name,$category,$subcategory,getusers('vendor',$_SESSION['GRUID']));
             if ($link22['id'] == '') 
             {
$getorderno = FETCH_all("SELECT * FROM `products` WHERE `id`!=? AND `vendor`=? ORDER BY `order` DESC", 0,getusers('vendor',$_SESSION['GRUID']));
        $ordno=$getorderno['order']+1;
		
            $resa = $db->prepare("INSERT INTO `products` (`price`,`vendor`,`order`,`receipe_type`,`unit_type`,`qty`,`package_charge`,`available`,`subcategory`,`productname`,`image`,`category`,`description`,`status`) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $resa->execute(array($baseprice,getusers('vendor',$_SESSION['GRUID']),$ordno,$receipe_type,$unit_type,$qty,$package_charge,$subcategory,implode(',',$available),$name,$filename1,$category,$description,$status));
            
			$lastid11=$db->lastInsertId();
			
			$unitid=explode(',',$unitid1);
			$unit=explode(',',$unit1);
			$price=explode(',',$price1);
			$sprice=explode(',',$sprice1);
			$i=0;
			foreach($unit as $unit11){
				if($unit11!='') {
					$price11=$price[$i];
					$sprice11=$sprice[$i];
			$resas = $db->prepare("INSERT INTO `unitprice` (`pid`,`unit`,`price`,`sprice`) VALUES(?,?,?,?)");
            $resas->execute(array($lastid11,$unit11,$price11,$sprice11));
            $i++;
				}
			}
			
			$addonid=explode(',',$addonid1);
			$addon=explode(',',$addon1);
			$addonprice=explode(',',$addonprice1);
			$i=0;
			
			
			foreach($addon as $addon11){
				if($addon11!='') {
					$price11=$addonprice[$i];
				
				
			$resas1 = $db->prepare("INSERT INTO `addonprice` (`pid`,`addon`,`price`) VALUES(?,?,?)");
            $resas1->execute(array($lastid11,$addon11,$price11));
            $i++;
				}
			}
			
			
			$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';
             }
             else
             {
                  $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Product Name already exists!</h4></div>';
             }
      
    } 
    else 
    {
        
       
        $link22 = FETCH_all("SELECT * FROM `products` WHERE `productname`=? AND `category`=? AND `subcategory`=? AND `vendor`=? AND `id`!=?", $name,$category,$subcategory,getusers('vendor',$_SESSION['GRUID']),$getid);
             if ($link22['id'] == '') 
             {
           $resa = $db->prepare("UPDATE `products` SET `price`=?,`receipe_type`=?,`unit_type`=?,`qty`=?,`package_charge`=?,`available`=?,`subcategory`=?,`productname`=?,`image`=?,`category`=?,`description`=?,`status`=? WHERE `id`=?");
    $resa->execute(array($baseprice,$receipe_type,$unit_type,$qty,$package_charge,implode(',',$available),$subcategory,$name,$filename1,$category,$description,$status,$getid));
           
		   
		   $unitid=explode(',',$unitid1);
			$unit=explode(',',$unit1);
			$price=explode(',',$price1);
			$sprice=explode(',',$sprice1);
			$i=0;
			foreach($unit as $unit11){
				$unitid11=$unitid[$i];
				if($unit11!='') {
					$price11=$price[$i];
					$sprice11=$sprice[$i];
					if($unitid11=='') { 
            
			$resas = $db->prepare("INSERT INTO `unitprice` (`pid`,`unit`,`price`,`sprice`) VALUES(?,?,?,?)");
            $resas->execute(array($getid,$unit11,$price11,$sprice11));
					}
					else{
					
			$resas = $db->prepare("UPDATE `unitprice` SET `unit`=?,`price`=?,`sprice`=? WHERE `id`=?");
            $resas->execute(array($unit11,$price11,$sprice11,$unitid11));			
					}
					
            $i++;
				}
			}
			
			$addonid=explode(',',$addonid1);
			$addon=explode(',',$addon1);
			$addonprice=explode(',',$addonprice1);
			$i=0;
			foreach($addon as $addon11){
				$addonid11=$addonid[$i];
				if($addon11!='') {
					$price11=$addonprice[$i];
					if($addonid11=='') { 
            
			$resas = $db->prepare("INSERT INTO `addonprice` (`pid`,`addon`,`price`) VALUES(?,?,?)");
            $resas->execute(array($getid,$addon11,$price11));
					}
					else{
					
			$resas = $db->prepare("UPDATE `addonprice` SET `addon`=?,`price`=? WHERE `id`=?");
            $resas->execute(array($addon11,$price11,$addonid11));			
					}
					
            $i++;
				}
			}
			
			
            $res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';
             }
             else
             {
                  $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Product Name already exists!</h4></div>';
             }
        
    }
    return $res;
}

function Imageuploadd($fileName, $Size, $maxW, $fullPath, $relPath, $colorR, $colorG, $colorB, $maxH, $file, $tmpname) {

    $folder = $relPath;
//$maxlimit = $maxSize;
    $allowed_ext = "jpg,jpeg,gif,png,bmp";
    $match = "";

    if ($Size > 0) {
        $filename = strtolower($fileName);
        $filename = preg_replace('/\s/', '_', $filename);
        if ($Size < 1) {
            $errorList[] = "File size is empty.";
        }
        /* if($filesize > $maxlimit){ 
          $errorList[] = "File size is too big.";
          } */
        if (count($errorList) < 1) {
            $file_ext = preg_split("/\./", $filename);
            $allowed_ext = preg_split("/\,/", $allowed_ext);
            foreach ($allowed_ext as $ext) {
                if ($ext == end($file_ext)) {
                    $match = "1"; // File is allowed
                    $NUM = time();
                    $front_name = substr($file_ext[0], 0, 15);
                    $newfilename = $file . "." . end($file_ext);
                    $filetype = end($file_ext);
                    $save = $folder . $newfilename;
                    if (!file_exists($save)) {
                        list($width_orig, $height_orig) = getimagesize($tmpname);
                        $width_orig . "-" . $height_orig;
                        if ($maxH == null) {
                            if ($width_orig < $maxW) {
                                $fwidth = $width_orig;
                            } else {
                                $fwidth = $maxW;
                            }
                            $ratio_orig = $width_orig / $height_orig;
                            $fheight = $fwidth / $ratio_orig;

                            $blank_height = $fheight;
                            $top_offset = 0;
                        } else {
                            if ($width_orig <= $maxW && $height_orig <= $maxH) {
                                $fheight = $height_orig;
                                $fwidth = $width_orig;
                            } else {
                                if ($width_orig > $maxW) {
                                    $ratio = ($width_orig / $maxW);
                                    $fwidth = $maxW;
                                    $fheight = ($height_orig / $ratio);
                                    if ($fheight > $maxH) {
                                        $ratio = ($fheight / $maxH);
                                        $fheight = $maxH;
                                        $fwidth = ($fwidth / $ratio);
                                    }
                                }
                                if ($height_orig > $maxH) {
                                    $ratio = ($height_orig / $maxH);
                                    $fheight = $maxH;
                                    $fwidth = ($width_orig / $ratio);
                                    if ($fwidth > $maxW) {
                                        $ratio = ($fwidth / $maxW);
                                        $fwidth = $maxW;
                                        $fheight = ($fheight / $ratio);
                                    }
                                }
                            }
                            if ($fheight == 0 || $fwidth == 0 || $height_orig == 0 || $width_orig == 0) {
                                die("FATAL ERROR REPORT ERROR CODE [add-pic-line-67-orig] to <a href='https://www.nbaysmart.com/'>NBAYSMART</a>");
                            }
                            if ($fheight < 45) {
                                $blank_height = 45;
                                $top_offset = round(($blank_height - $fheight) / 2);
                            } else {
                                $blank_height = $fheight;
                            }
                        }
                        $imaall_p = imagecreatetruecolor($fwidth, $blank_height);
                        $white = imagecolorallocate($imaall_p, $colorR, $colorG, $colorB);
                        imagefill($imaall_p, 0, 0, $white);
                        switch ($filetype) {
                            case "gif":
                                $image = @imagecreatefromgif($tmpname);
                                break;
                            case "jpg":
                                $image = @imagecreatefromjpeg($tmpname);
                                break;
                            case "jpeg":
                                $image = @imagecreatefromjpeg($tmpname);
                                break;
                            case "png":
                                $image = @imagecreatefrompng($tmpname);
                                break;
                        }
                        @imagecopyresampled($imaall_p, $image, 0, $top_offset, 0, 0, $fwidth, $fheight, $width_orig, $height_orig);
                        $black = imagecolorallocatealpha($imaall_p, 158, 155, 159, 70);
                        $font = '../monofont.ttf';
                        $font_size = 15;
                        imagettftext($imaall_p, $font_size, 0, 10, 90, $black, $font, $WaterMarkText);

                        switch ($filetype) {
                            case "gif":
                                if (!@imagegif($imaall_p, $save)) {
                                    $errorList[] = "PERMISSION DENIED [GIF]";
                                }
                                break;
                            case "jpg":
                                if (!@imagejpeg($imaall_p, $save, 100)) {
                                    $errorList[] = "PERMISSION DENIED [JPG]";
                                }
                                break;
                            case "jpeg":
                                if (!@imagejpeg($imaall_p, $save, 100)) {
                                    $errorList[] = "PERMISSION DENIED [JPEG]";
                                }
                                break;
                            case "png":
                                if (!@imagepng($imaall_p, $save, 0)) {
                                    $errorList[] = "PERMISSION DENIED [PNG]";
                                }
                                break;
                        }
                        @imagedestroy($filename);
                    } else {
                        $errorList[] = "CANNOT MAKE IMAGE IT ALREADY EXISTS";
                    }
                }
            }
        }
    } else {
        $errorList[] = "NO FILE SELECTED";
    }
    if (!$match) {
        $errorList[] = "File type isn't allowed: $filename";
    }
    if (sizeof($errorList) == 0) {
        return $fullPath . $newfilename;
    } else {
        $eMessage = array();
        for ($x = 0; $x < sizeof($errorList); $x++) {
            $eMessage[] = $errorList[$x];
        }
        return $eMessage;
    }
}




////////////End////////////////////



//////////End//////////////////////
////////////Complaint///////////////
function getcomplaint($a, $b) {
    global $db;
    $get1 = $db->prepare("SELECT * FROM `complaint` WHERE `id`=?");
    $get1->execute(array($b));
    $get = $get1->fetch(PDO::FETCH_ASSOC);
    $res = $get[$a];
    return $res;
}

function delcomplaint($a) {
    $b = str_replace(".", ",", $a);
    $b = explode(",", $b);
    foreach ($b as $c) {
        global $db;
        $get = $db->prepare("DELETE FROM `complaint` WHERE `id` = ? ");
        $get->execute(array($c));
    }
    $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i> Successfully Deleted!</h4></div>';
    return $res;
}

function addcomplaint($type,$image,$status,$getid) 
{
    global $db;
    if ($getid == '')
    {
             $link22 = FETCH_all("SELECT * FROM `complaint` WHERE `type`=?", $type);
             if ($link22['id'] == '') 
             {

            $resa = $db->prepare("INSERT INTO `complaint` (`type`,`image`,`status`) VALUES(?,?,?)");

            $resa->execute(array($type,$image,$status));
            $res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';
             }
             else
             {
                  $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Model Name already exists!</h4></div>';
             }
      
    } 
    else 
    {
       
        $link22 = FETCH_all("SELECT * FROM `complaint` WHERE `type`=? AND `status`=? AND `id`!=?", $type,$status,$getid);
             if ($link22['id'] == '') 
             {
           $resa = $db->prepare("UPDATE `complaint` SET `type`=?,`status`=? WHERE `id`=?");
           $resa->execute(array(trim($type),trim($image),trim($status),$getid));
           
            $res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';
             }
             else
             {
                  $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Model Name already exists!</h4></div>';
             }
        
    }
    return $res;
}


///////////End////////////////////

//////////Category///////////////
function getcategory($a, $b) {
    global $db;
    $get1 = $db->prepare("SELECT * FROM `category` WHERE `id`=?");
    $get1->execute(array($b));
    $get = $get1->fetch(PDO::FETCH_ASSOC);
    $res = $get[$a];
    return $res;
}

function delcategory($a) {
    $b = str_replace(".", ",", $a);
    $b = explode(",", $b);
    foreach ($b as $c) {
        global $db;
		
		 $getorderno = FETCH_all("SELECT * FROM `category` WHERE `id`=?", $c);


      $get11 = $db->prepare("UPDATE `category` SET `order`=`order`-1 WHERE `order`>'".$getorderno['order']."' ");
        $get11->execute(array());
        
		
		
		 $get1 = $db->prepare("DELETE FROM `subcategory` WHERE `category` = ? ");
        $get1->execute(array($c));
		
		 $get2 = $db->prepare("DELETE FROM `products` WHERE `category` = ? ");
        $get2->execute(array($c));
		
        $get = $db->prepare("DELETE FROM `category` WHERE `id` = ? ");
        $get->execute(array($c));
    }
    $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i> Successfully Deleted!</h4></div>';
    return $res;
}

function addcategory($category,$filename1,$status,$getid) 
{
    global $db;
    if ($getid == '')
    {
             $link22 = FETCH_all("SELECT * FROM `category` WHERE `category`=? AND `vendor`=?", $category,getusers('vendor',$_SESSION['GRUID']));
             if ($link22['id'] == '') 
             {
 $getorderno = FETCH_all("SELECT * FROM `category` WHERE `vendor`=? ORDER BY `order` DESC", getusers('vendor',$_SESSION['GRUID']));
        $ordno=$getorderno['order']+1;
		
            $resa = $db->prepare("INSERT INTO `category` (`vendor`,`order`,`image`,`category`,`status`) VALUES (?,?,?,?,?)");

            $resa->execute(array(getusers('vendor',$_SESSION['GRUID']),$ordno,$filename1,$category,$status));
            $res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';
             }
             else
             {
                  $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Category Name already exists!</h4></div>';
             }
      
    } 
    else 
    {
       
        $link22 = FETCH_all("SELECT * FROM `category` WHERE `category`=? AND `vendor`=? AND `id`!=?", $category,getusers('vendor',$_SESSION['GRUID']),$getid);
             if ($link22['id'] == '') 
             {
           $resa = $db->prepare("UPDATE `category` SET `image`=?,`category`=?,`status`=? WHERE `id`=?");
           $resa->execute(array(trim($filename1),trim($category),trim($status),$getid));
           
            $res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';
             }
             else
             {
                  $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Model Name already exists!</h4></div>';
             }
        
    }
    return $res;
}



/////////End///////////////////

//////////Setting////////////////
function getsetting($a, $b) {
    global $db;
    $get1 = $db->prepare("SELECT * FROM `users` WHERE `id`=?");
    $get1->execute(array($b));
    $get = $get1->fetch(PDO::FETCH_ASSOC);
    $res = $get[$a];
    return $res;
}

function delsetting($a) {
    $b = str_replace(".", ",", $a);
    $b = explode(",", $b);
    foreach ($b as $c) {
        global $db;
        $get = $db->prepare("DELETE FROM `setting` WHERE `id` = ? ");
        $get->execute(array($c));
    }
    $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i> Successfully Deleted!</h4></div>';
    return $res;
}

function addsetting($commission_amt,$delivery_charge_distance,$gst_on_items,$gst_on_delivery,$packing_amt_limit,$packing_charge,$mobileno,$emailid,$tax,$about,$getid) 
{
    global $db;

 $resa = $db->prepare("UPDATE `users` SET `commission_amt`=?,`delivery_charge_distance`=?,`gst_on_items`=?,`gst_on_delivery`=?,`emailid`=?,`mobileno`=?,`tax`=?,`about`=? WHERE `id`=?");
 $resa->execute(array($commission_amt,$delivery_charge_distance,$gst_on_items,$gst_on_delivery,$emailid,trim($mobileno),trim($tax),$about,$getid));
           
            $res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';
               
   return $res;
}


function addcommisionsetting($flat,$admin_flat,$subadmin_flat,$vendor_flat,$getid)
{
    global $db;

 $resa = $db->prepare("UPDATE `users` SET `flat`=?,`admin_flat`=?,`subadmin_flat`=?,`vendor_flat`=? WHERE `id`=?");
 $resa->execute(array($flat,trim($admin_flat),trim($subadmin_flat),$vendor_flat,$getid));
           
            $res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';
               
   return $res;
}

//////////End////////////////////

/////////////complaints - add - edit - delete

function addcomplaints($c_type,$status,$getid) 
{
    global $db;
    if ($getid == '')
    {
           $link22 = FETCH_all("SELECT * FROM `complaints` WHERE `type`=? ", $c_type);
             if ($link22['id'] == '') 
             {

            $resa = $db->prepare("INSERT INTO `complaints` (`type`,`status`) VALUES(?,?)");
            $resa->execute(array($c_name,$status));
           
           
            $res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';
             }
               else
             {
                  $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Complaint Name already exists!</h4></div>';
             }
      
    } 
    else 
    {
       
        $link22 = FETCH_all("SELECT * FROM `complaints` WHERE `type`=? AND `id`!=''", $c_type,$getid);
             if ($link22['id'] == '') 
             {
            $resa = $db->prepare("UPDATE `complaints` SET `type`=?,`status`=? WHERE `id`=?");
            $resa->execute(array(trim($c_type),trim($status), $getid));
            $res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';
             }
               else
             {
                  $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Complaint Name already exists!</h4></div>';
             }
        
    }
    return $res;
}
function getcomplaints($a, $b) {
    global $db;
    $get1 = $db->prepare("SELECT * FROM `complaints` WHERE `id`=?");
    $get1->execute(array($b));
    $get = $get1->fetch(PDO::FETCH_ASSOC);
    $res = $get[$a];
    return $res;
}
/////////////complaints - add - edit - delete


/////////////service - add - edit - delete
function addservices($s_type,$c_name,$status,$getid) 
{
    global $db;
    if ($getid == '')
    {
             $link22 = FETCH_all("SELECT * FROM `services` WHERE `type`=? AND `name`=? ", $s_type,$c_name);
             if ($link22['id'] == '') 
             {

            $resa = $db->prepare("INSERT INTO `services` ( `type`,`name`,`status`) VALUES(?,?,?)");
            $resa->execute(array($s_type,$c_name,$status));
            $res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';
             }
             else
             {
                  $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Service Name already exists!</h4></div>';
             }
      
    } 
    else 
    {
       
        $link22 = FETCH_all("SELECT * FROM `services` WHERE `type`=? AND `name`=? AND `id`!=?", $s_type,$c_name,$getid);
             if ($link22['id'] == '') 
             {
           $resa = $db->prepare("UPDATE `services` SET `type`=?,`name`=?,`status`=? WHERE `id`=?");
           $resa->execute(array(trim($s_type),trim($c_name),trim($status), $getid));
           
            $res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';
             }
             else
             {
                  $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Service Name already exists!</h4></div>';
             }
        
    }
    return $res;
}

function getservices($a, $b) {
    global $db;
    $get1 = $db->prepare("SELECT * FROM `services` WHERE `id`=?");
    $get1->execute(array($b));
    $get = $get1->fetch(PDO::FETCH_ASSOC);
    $res = $get[$a];
    return $res;
}
function delservices($a) {
    $b = str_replace(".", ",", $a);
    $b = explode(",", $b);
    foreach ($b as $c) {
        global $db;
        $get = $db->prepare("DELETE FROM `services` WHERE `id` = ? ");
        $get->execute(array($c));
    }
    $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i> Successfully Deleted!</h4></div>';
    return $res;
}

/////////////service - add - edit - delete

function generateRandomString($length = 6) {
    $characters = '0123456789';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}



function getusers($a, $b) {
    global $db;
    $get1 = $db->prepare("SELECT * FROM `users` WHERE `id`=?");
    $get1->execute(array($b));
    $get = $get1->fetch(PDO::FETCH_ASSOC);
    $res = $get[$a];
    return $res;
}

function LoginCheck($a = '', $b = '', $c = '', $d = '', $e = '') {

    global $db;
    if (($a == '') || ($b == '')) {
        $res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><i class="icon fa fa-close"></i>Email or Password was empty</div>';
    } else {
        if ($e == '') {
            $stmt = $db->prepare("SELECT * FROM `users` WHERE `val1`=? AND `val3`=?");
            $stmt->execute(array($a, 1));
            $ress = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($ress['id'] != '') {
                if ($ress['val2'] == md5($b)) {
                    $res = "Hurray! You will redirect into dashboard soon";
					
                    $_SESSION['GRUID'] = $ress['id'];
                    $_SESSION['Gpassword'] = $ress['orgpassword'];
                    $_SESSION['policestation'] = $ress['policestation'];
                    $_SESSION['type'] = 'admin';
                     $_SESSION['usertype'] = $ress['type'];
                     $_SESSION['usertypeid'] = $ress['typeid'];
                    @extract($ress);
                    if ($id != '') {
                        $e = date('Y-m-d H:i:s');
                        $sql = 'INSERT INTO `admin_history`(admin_uid,ip,checkintime) VALUES(?,?,?)';
                        $stmt1 = $db->prepare($sql);
                        $stmt1->execute(array($id, $c, $e));
                        $_SESSION['admhistoryid'] = $db->lastInsertId();
                        if ($d == '1') {
                            //if rememberme checkbox checked
                            setcookie('lemail', $a, time() + (60 * 60 * 24 * 10)); //Means 10 days change value of 10 to how many days as you want to remember the user details on user's computer
                            setcookie('lpass', $b, time() + (60 * 60 * 24 * 10));  //Here two coockies created with username and password as cookie names, $username,$password (login crediantials) as corresponding values
                        }
                    }
                } elseif ($ress['val3'] == 0) {
                    $res = '<div class="alert alert-danger alert-dismissible" id="hideDiv" style="font-size:14px;"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><i class="icon fa fa-close"></i> Your Account was deactivated by Admin</div>';
                } else {
                    $res = '<div class="alert alert-danger alert-dismissible" id="hideDiv" style="font-size:14px;"><i class="icon fa fa-close"></i> User name or Password was Incorrect</div>';
                }
            } 
            else
            {
               $res = '<div class="alert alert-danger alert-dismissible" id="hideDiv" style="font-size:14px;"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><i class="icon fa fa-close"></i> Your Account was deactivated by Admin</div>';  
            }
            return $res;
        }
    }
}



function logout() {
    global $db;
    $sql = $db->prepare("UPDATE `admin_history` SET `checkouttime`='" . date('Y-m-d H:i:s') . "' WHERE `id`=?");
    $sql->execute(array($_SESSION['admhistoryid']));
    // DB("UPDATE `admin_history` SET `checkouttime`='" . date('Y-m-d H:i:s') . "' WHERE `id`='" . $_SESSION['admhistoryid'] . "'");
}

function companylogos($a) {
    //$getlogo = mysql_fetch_array(mysql_query("SELECT `image` FROM `profile_area` WHERE `pid`='" . $a . "'"));
    global $db;
    $getlogo1 = $db->prepare("SELECT `image` FROM `profile_area` WHERE `pid`=?");
    $getlogo1->execute(array($a));
    $getlogo = $getlogo1->fetch(PDO::FETCH_ASSOC);
    if ($getlogo['image'] != '') {
        $res = $getlogo['image'];
    } else {
        $res = $sitename . 'data/profile/logo.png';
    }
    return $res;
}

function addprofile($tax,$title, $firstname, $lastname, $image, $cmpnyname, $recoveryemail, $phonenumber,$mail_option, $caddress, $abn, $ip,$bank_name,$branch_name,$account_name,$account_no,$ifsc_code,$swift_code,$branch_address, $id) {
    global $db;
    if ($id == '') {
        $resa = $db->prepare("INSERT INTO `manageprofile` (`tax`,`title`,`firstname`,`lastname`,`image`,`Company_name`,`recoveryemail`,`phonenumber`,`caddress`,`abn`,`ip`,`mail`,`bank_name`,`branch_name`,`account_name`,`account_no`,`ifsc_code`,`swift_code`,`branch_address`) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $resa->execute(array($tax,$title, $firstname, $lastname, $image, $cmpnyname, $recoveryemail, $phonenumber, $caddress, $abn, $ip,$mail_option,$bank_name,$branch_name,$account_name,$account_no,$ifsc_code,$swift_code,$branch_address));
        $res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';
    } else {
        
        $resa = $db->prepare("UPDATE `manageprofile` SET `tax`=?,`title`=?,`firstname`=?,`lastname`=?,`image`=?,`Company_name`=?,`recoveryemail`=?,`phonenumber`=?,`caddress`=?,`abn`=?,`ip`=?,`mail`=?,`bank_name`=?,`branch_name`=?,`account_name`=?,`account_no`=?,`ifsc_code`=?,`swift_code`=?,`branch_address`=? WHERE `pid`=?");
        $resa->execute(array($tax,$title, $firstname, $lastname, $image, $cmpnyname, $recoveryemail, $phonenumber, $caddress, $abn, $ip,$mail_option,$bank_name,$branch_name,$account_name,$account_no,$ifsc_code,$swift_code,$branch_address, $id));
        $res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><h4><i class="icon fa fa-check"></i> Successfully Updated</h4></div>';
    }

    return $res;
}

function getprofile($a, $b) {
    global $db;
    $get1 = $db->prepare("SELECT * FROM `manageprofile` WHERE `pid`=?");
    $get1->execute(array($b));
    $get = $get1->fetch(PDO::FETCH_ASSOC);
    $res = $get[$a];
    return $res;
}


function compress_image($destination_url, $quality) {

    $info = getimagesize($destination_url);

    if ($info['mime'] == 'image/jpeg')
        $image = imagecreatefromjpeg($destination_url);

    elseif ($info['mime'] == 'image/gif')
        $image = imagecreatefromgif($destination_url);

    elseif ($info['mime'] == 'image/png')
        $image = imagecreatefrompng($destination_url);

    imagejpeg($image, $destination_url, $quality);
    return $destination_url;
}

function addstaff($username,$password,$staff_name,$emailid,$mobileno,$filename1,$address,$status,$getid)
{
global $db;


if ($getid == '')
{
$link22 = FETCH_all("SELECT * FROM staffs WHERE staff_name=? ", $staff_name);
if ($link22['staff_name'] == '')
{
$subadmin=getusers('typeid',$_SESSION['GRUID']);
$resa = $db->prepare("INSERT INTO staffs (subadmin,staff_name,emailid,mobileno,photo,address,status,username,password) VALUES(?,?,?,?,?,?,?,?,?)");
$resa->execute(array($subadmin,$staff_name,$emailid,$mobileno,$filename1,$address,$status,$username,$password));

$lastid11=$db->lastInsertId();

//create user
$uresa = $db->prepare("INSERT INTO users (`type`,`typeid`, `name`, `val1`, `val2`, `val3`, `emailid`, `mobileno`, `orgpassword`, `status`) VALUES (?,?,?,?,?,?,?,?,?,?)" );
$uresa->execute(array('subuser',$lastid11,$staff_name,$username,md5($password),$status,$emailid,$mobileno,$password,$status));
//create user


$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-check"></i>Successfully Inserted</h4></div>';
}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Staff Name already exists!</h4></div>';
}
}
else
{
$link22 = FETCH_all("SELECT * FROM staffs WHERE staff_name=? AND id!=?", $staff_name,$getid);
if ($link22['staff_name'] == '')
{
$resa = $db->prepare("UPDATE staffs SET username=?,password=?,staff_name=?,emailid=?,mobileno=?,photo=?,address=?,status=? WHERE id=?");
$resa->execute(array($username,$password,$staff_name,$emailid,$mobileno,$filename1,$address,$status,$getid));


//update user
$uresa = $db->prepare("UPDATE users SET `name`=?, `val1`=?, `val2`=?, `val3`=?, `emailid`=?, `mobileno`=?, `orgpassword`=?, `status`=? WHERE `typeid`=? AND `type`=? " );
$uresa->execute(array($name,$username,md5($password),$status,$emailid,$mobileno,$password,$status,$getid,'subuser'));
//update user


$res = '<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button><h4><i class="icon fa fa-check"></i>Successfully Updated</h4></div>';

}
else
{
$res = '<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button><h4><i class="icon fa fa-close"></i>Staff Name already exists!</h4></div>';
}
}
return $res;
}

function editstaff($username, $password, $staff_name, $emailid, $mobileno, $filename1, $address, $status, $getid)
{
    global $db;

    if ($getid != '') {
        // Check if the new staff_name already exists for another record
        $link22 = FETCH_all("SELECT * FROM staffs WHERE staff_name=? AND id!=?", $staff_name, $getid);
        
        if ($link22['staff_name'] == '') {
            // Update staff table
            $resa = $db->prepare("UPDATE staffs SET username=?, password=?, staff_name=?, emailid=?, mobileno=?, photo=?, address=?, status=? WHERE id=?");
            $resa->execute(array($username, $password, $staff_name, $emailid, $mobileno, $filename1, $address, $status, $getid));

            // Update users table
            $uresa = $db->prepare("UPDATE users SET `name`=?, `val1`=?, `val2`=?, `val3`=?, `emailid`=?, `mobileno`=?, `orgpassword`=?, `status`=? WHERE `typeid`=? AND `type`=?");
            $uresa->execute(array($staff_name, $username, md5($password), $status, $emailid, $mobileno, $password, $status, $getid, 'subuser'));

            $res = '<div class="alert alert-success alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">X</button>
                        <h4><i class="icon fa fa-check"></i>Successfully Updated</h4>
                    </div>';
        } else {
            $res = '<div class="alert alert-danger alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button>
                        <h4><i class="icon fa fa-close"></i>Staff Name already exists!</h4>
                    </div>';
        }
    } else {
        $res = '<div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">x</button>
                    <h4><i class="icon fa fa-close"></i>Invalid Staff ID provided!</h4>
                </div>';
    }

    return $res;
}



function addstafftodb($username, $password, $staff_name, $emailid, $mobileno, $filename1, $address, $status, $getid,
    $name, $father_name, $mother_name, $sex, $dob, $age, $mailed, $marital_status,
    $education, $job, $experience, $mother_tongue, $state, $district, $block,
    $panchayat, $village, $door_number, $pin_code,
    $aadhar_card, $aadhar_number, $pan_card, $pan_number,
    $native_certificate, $native_certificate_number, $voter_id, $voter_id_number,
    $oap, $widow, $checking, $cm_insurance, $cm_insurance_number,
    $medical_condition, $medical_details, $loan_type, $insurance,
    $basic_salary, $hra, $da, $conveyance_allowance, $medical_allowance, $professional_tax, $pf, $new_deduction,
    $pf_number, $esi_number, $bank_name, $account_number, $ifsc_code,
    $signature) {
  
    global $db;
    
    try {
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->beginTransaction();
        
        
        if ($getid == '') {
            // Check if staff name already exists
            $link22 = FETCH_all("SELECT * FROM staffs WHERE staff_name=? ", $staff_name);
            if ($link22['staff_name'] != '') {
                throw new Exception("Staff Name already exists!");
            }
            
            $subadmin = getusers('typeid', $_SESSION['GRUID']);
            
            // Insert with all fields
            $resa = $db->prepare("INSERT INTO staffs (
                subadmin, staff_name, emailid, mobileno, photo, address, status, username, password,
                name, father_name, mother_name, sex, dob, age, mailed, marital_status,
                education, job, experience, mother_tongue, state, district, block,
                panchayat, village, door_number, pin_code,
                aadhar_card, aadhar_number, pan_card, pan_number,
                native_certificate, native_certificate_number, voter_id, voter_id_number,
                oap, widow, checking, cm_insurance, cm_insurance_number,
                medical_condition, medical_details, loan_type, insurance,
                basic_salary, hra, da, conveyance_allowance, medical_allowance, professional_tax, pf, new_deduction,
                pf_number, esi_number, bank_name, account_number, ifsc_code,
                signature
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            
            $insertResult = $resa->execute(array(
                $subadmin, $staff_name, $emailid, $mobileno, $filename1, $address, $status, $username, $password,
                $name, $father_name, $mother_name, $sex, $dob, $age, $mailed, $marital_status,
                $education, $job, $experience, $mother_tongue, $state, $district, $block,
                $panchayat, $village, $door_number, $pin_code,
                $aadhar_card, $aadhar_number, $pan_card, $pan_number,
                $native_certificate, $native_certificate_number, $voter_id, $voter_id_number,
                $oap, $widow, $checking, $cm_insurance, $cm_insurance_number,
                $medical_condition, $medical_details, $loan_type, $insurance,
                $basic_salary, $hra, $da, $conveyance_allowance, $medical_allowance, $professional_tax, $pf, $new_deduction,
                $pf_number, $esi_number, $bank_name, $account_number, $ifsc_code,
                $signature
            ));
            
            if (!$insertResult) {
                throw new Exception("Failed to insert staff record");
            }
            
            $lastid11 = $db->lastInsertId();
            
            // Create user
            $uresa = $db->prepare("INSERT INTO users (`type`,`typeid`, `name`, `val1`, `val2`, `val3`, `emailid`, `mobileno`, `orgpassword`, `status`) VALUES (?,?,?,?,?,?,?,?,?,?)");
            $userResult = $uresa->execute(array('subuser', $lastid11, $staff_name, $username, md5($password), $status, $emailid, $mobileno, $password, $status));
            
            if (!$userResult) {
                throw new Exception("Failed to create user account");
            }
            
            $db->commit();
            return successAlert("Staff member added successfully!");
            
        } else {
            // Update existing staff
            $link22 = FETCH_all("SELECT * FROM staffs WHERE staff_name=? AND id!=?", $staff_name, $getid);
            if ($link22['staff_name'] != '') {
                throw new Exception("Staff Name already exists!");
            }
            
            // Update with all fields
            $resa = $db->prepare("UPDATE staffs SET 
                username=?, password=?, staff_name=?, emailid=?, mobileno=?, photo=?, address=?, status=?,
                name=?, father_name=?, mother_name=?, sex=?, dob=?, age=?, mailed=?, marital_status=?,
                education=?, job=?, experience=?, mother_tongue=?, state=?, district=?, block=?,
                panchayat=?, village=?, door_number=?, pin_code=?,
                aadhar_card=?, aadhar_number=?, pan_card=?, pan_number=?,
                native_certificate=?, native_certificate_number=?, voter_id=?, voter_id_number=?,
                oap=?, widow=?, checking=?, cm_insurance=?, cm_insurance_number=?,
                medical_condition=?, medical_details=?, loan_type=?, insurance=?,
                basic_salary=?, hra=?, da=?, conveyance_allowance=?, medical_allowance=?, professional_tax=?, pf=?, new_deduction=?,
                pf_number=?, esi_number=?, bank_name=?, account_number=?, ifsc_code=?,
                signature=?
                WHERE id=?");
            
            $updateResult = $resa->execute(array(
                $username, $password, $staff_name, $emailid, $mobileno, $filename1, $address, $status,
                $name, $father_name, $mother_name, $sex, $dob, $age, $mailed, $marital_status,
                $education, $job, $experience, $mother_tongue, $state, $district, $block,
                $panchayat, $village, $door_number, $pin_code,
                $aadhar_card, $aadhar_number, $pan_card, $pan_number,
                $native_certificate, $native_certificate_number, $voter_id, $voter_id_number,
                $oap, $widow, $checking, $cm_insurance, $cm_insurance_number,
                $medical_condition, $medical_details, $loan_type, $insurance,
                $basic_salary, $hra, $da, $conveyance_allowance, $medical_allowance, $professional_tax, $pf, $new_deduction,
                $pf_number, $esi_number, $bank_name, $account_number, $ifsc_code,
                $signature,
                $getid
            ));
            
            if (!$updateResult) {
                throw new Exception("Failed to update staff record");
            }
            
            // Update user
            $uresa = $db->prepare("UPDATE users SET `name`=?, `val1`=?, `val2`=?, `val3`=?, `emailid`=?, `mobileno`=?, `orgpassword`=?, `status`=? WHERE `typeid`=? AND `type`=?");
            $userResult = $uresa->execute(array($staff_name, $username, md5($password), $status, $emailid, $mobileno, $password, $status, $getid, 'subuser'));
            
            if (!$userResult) {
                throw new Exception("Failed to update user account");
            }
            
            $db->commit();
            return successAlert("Staff member updated successfully!");
        }
        
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        
        // DEVELOPMENT MODE - Show full error details
        echo '<div class="alert alert-danger">';
        echo '<h4>Database Error Details</h4>';
        echo '<p><strong>Error Message:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>';
        
        // Show the SQL query that failed (if available)
        if (isset($resa)) {
            echo '<p><strong>Failed Query:</strong> ' . htmlspecialchars($resa->queryString) . '</p>';
            
            // Show the parameters that were bound to the query
            ob_start();
            debug_print_backtrace();
            $trace = ob_get_clean();
            echo '<p><strong>Debug Backtrace:</strong><pre>' . htmlspecialchars($trace) . '</pre></p>';
        }
        
        echo '</div>';
        
        // Still throw the original error
        throw $e;
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}

function addcustomertodb(
    $name, $father_name, $mother_name, $sex, $dob, $age, $mailed, $marital_status,
    $education, $job, $experience, $mother_tongue, $state, $district, $block,
    $panchayat, $village, $door_number, $pin_code, $mobile_no, $address,
    $aadhar_card, $aadhar_number, $pan_card, $pan_number,
    $native_certificate, $native_certificate_number, $voter_id, $voter_id_number,
    $oap, $widow, $checking, $cm_insurance, $cm_insurance_number,
    $medical_condition, $medical_details, $loan_type, $insurance,
    $signature, $getid
) {
    global $db;

    try {
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->beginTransaction();
$usertype = $_SESSION['usertype'] ?? 'admin'; // default to admin

// Initialize all IDs
$admin_id = null;
$subadmin_id = null;
$subuser_id = null;

if ($usertype === 'admin') {
    $admin_id = $_SESSION['GRUID'];
} elseif ($usertype === 'subadmin') {
    $subadmin_id = $_SESSION['GRUID'];
    $admin_id = getusers('typeid', $subadmin_id);
} elseif ($usertype === 'subuser') {
    $subuser_id = $_SESSION['SUBUSERID'];
    $subadmin_id = $_SESSION['GRUID'];
    $admin_id = getusers('typeid', $subadmin_id); // get subadmin's parent (admin)
}

// For filtering or queries, use:
$userid = $admin_id; // This will always point to root admin ID

        if ($getid == '') {
            // === INSERT ===
            $existing = FETCH_all("SELECT id FROM customer WHERE mobile_no = ?", [$mobile_no]);
            if ($existing) {
                throw new Exception("Customer with mobile number $mobile_no already exists!");
            }

            // Get the actual column names from the database
            $columns = $db->query("SHOW COLUMNS FROM customer")->fetchAll(PDO::FETCH_COLUMN);
            
            // Build the SQL dynamically based on actual columns
            $column_list = implode(', ', $columns);
            $placeholders = implode(', ', array_fill(0, count($columns), '?'));
            
            $sql = "INSERT INTO customer ($column_list) VALUES ($placeholders)";
            
            // Prepare all possible values in the correct order
            $all_values = array_fill(0, count($columns), null);
            
            // Map your parameters to the correct column positions
            $mapping = [
                'admin_id' => $admin_id,
                'subadmin_id' => $subadmin_id,
                'subuser_id' => $subuser_id,
                'name' => $name,
                'father_name' => $father_name,
                'mother_name' => $mother_name,
                'sex' => $sex,
                'dob' => $dob,
                'age' => $age,
                'mailed' => $mailed,
                'marital_status' => $marital_status,
                'education' => $education,
                'job' => $job,
                'experience' => $experience,
                'mother_tongue' => $mother_tongue,
                'state' => $state,
                'district' => $district,
                'block' => $block,
                'panchayat' => $panchayat,
                'village' => $village,
                'door_number' => $door_number,
                'pin_code' => $pin_code,
                'mobile_no' => $mobile_no,
                'address' => $address,
                'aadhar_card' => $aadhar_card,
                'aadhar_number' => $aadhar_number,
                'pan_card' => $pan_card,
                'pan_number' => $pan_number,
                'native_certificate' => $native_certificate,
                'native_certificate_number' => $native_certificate_number,
                'voter_id' => $voter_id,
                'voter_id_number' => $voter_id_number,
                'oap' => $oap,
                'widow' => $widow,
                'checking' => $checking,
                'cm_insurance' => $cm_insurance,
                'cm_insurance_number' => $cm_insurance_number,
                'medical_condition' => $medical_condition,
                'medical_details' => $medical_details,
                'loan_type' => $loan_type,
                'insurance' => $insurance,
                'signature' => $signature,
                'status' => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];

            // Populate the values array in column order
            foreach ($columns as $index => $column) {
                if (array_key_exists($column, $mapping)) {
                    $all_values[$index] = $mapping[$column];
                }
            }

            $stmt = $db->prepare($sql);
            $stmt->execute($all_values);

        } else {
            // === UPDATE ===
            $existing = FETCH_all("SELECT id FROM customer WHERE mobile_no = ? AND id != ?", [$mobile_no, $getid]);
            if ($existing) {
                throw new Exception("Another customer with mobile number $mobile_no already exists!");
            }

            $sql = "UPDATE customer SET 
                admin_id = ?, subadmin_id = ?, subuser_id = ?,
                name = ?, father_name = ?, mother_name = ?, sex = ?, dob = ?, age = ?, mailed = ?, marital_status = ?,
                education = ?, job = ?, experience = ?, mother_tongue = ?, state = ?, district = ?, block = ?,
                panchayat = ?, village = ?, door_number = ?, pin_code = ?, mobile_no = ?, address = ?,
                aadhar_card = ?, aadhar_number = ?, pan_card = ?, pan_number = ?,
                native_certificate = ?, native_certificate_number = ?, voter_id = ?, voter_id_number = ?,
                oap = ?, widow = ?, checking = ?, cm_insurance = ?, cm_insurance_number = ?,
                medical_condition = ?, medical_details = ?, loan_type = ?, insurance = ?,
                signature = ?, status = ?, updated_at = ?
                WHERE id = ?";

            $params = [
                $admin_id, $subadmin_id, $subuser_id,
                $name, $father_name, $mother_name, $sex, $dob, $age, $mailed, $marital_status,
                $education, $job, $experience, $mother_tongue, $state, $district, $block,
                $panchayat, $village, $door_number, $pin_code, $mobile_no, $address,
                $aadhar_card, $aadhar_number, $pan_card, $pan_number,
                $native_certificate, $native_certificate_number, $voter_id, $voter_id_number,
                $oap, $widow, $checking, $cm_insurance, $cm_insurance_number,
                $medical_condition, $medical_details, $loan_type, $insurance,
                $signature, 1, date('Y-m-d H:i:s'), $getid
            ];

            $stmt = $db->prepare($sql);
            $stmt->execute($params);
        }

        $db->commit();
        return successAlert($getid == '' ? "Customer added successfully!" : "Customer updated successfully!");

    } catch (PDOException $e) {
        $db->rollBack();
        
        // Detailed error logging
        $errorInfo = [
            'error' => $e->getMessage(),
            'code' => $e->getCode(),
            'sql' => $sql ?? 'No SQL',
            'params' => $params ?? $all_values ?? [],
            'trace' => $e->getTraceAsString()
        ];
        error_log("Database Error: " . print_r($errorInfo, true));
        
        return errorAlert($e->getMessage());
    } catch (Exception $e) {
        $db->rollBack();
        error_log("Application Error: " . $e->getMessage());
        return errorAlert($e->getMessage());
    }
}

function successAlert($message) {
    return '<div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <h4><i class="icon fa fa-check"></i> Success</h4>'.htmlspecialchars($message).'</div>';
}

function errorAlert($message) {
    return '<div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <h4><i class="icon fa fa-ban"></i> Error</h4>'.htmlspecialchars($message).'</div>';
}

function addJobApplicant(
    $name, $dob, $emailid, $mobile, $address, $resume_file, $experience,
    $current_ctc, $expected_ctc, $notice_period, $qualification, $passing_year,
    $marks_10, $marks_12, $marks_diploma, $marks_college, $skills,
    $linkedin, $portfolio, $cover_letter, $ip
) {
    global $db; // Assuming $db is your PDO connection
    
    // Validate email format
    if (!filter_var($emailid, FILTER_VALIDATE_EMAIL)) {
        return "Invalid email format";
    }
    
    // Validate mobile number (basic validation)
    if (!preg_match('/^[0-9]{10,15}$/', $mobile)) {
        return "Invalid mobile number";
    }
    
   // Handle file upload
$resume_path = '';
$allowed_types = [
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'image/jpeg',
    'image/png',
    'image/jpg',
    'image/webp'
];
$max_size = 5 * 1024 * 1024; // 5MB

if ($resume_file['error'] === UPLOAD_ERR_OK) {
    // Check file type and size
    if (!in_array($resume_file['type'], $allowed_types) || $resume_file['size'] > $max_size) {
        return "Please upload a valid PDF, DOC, or image file (JPEG, PNG, WEBP) not exceeding 5MB.";
    }
    
    // Create upload directory if it doesn't exist
    $upload_dir = '../uploads/resumes/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Generate unique filename
    $file_ext = pathinfo($resume_file['name'], PATHINFO_EXTENSION);
    $filename = 'resume_' . time() . '_' . uniqid() . '.' . $file_ext;
    $resume_path = $upload_dir . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($resume_file['tmp_name'], $resume_path)) {
        return "Failed to upload file";
    }
} else {
    return "File upload error: " . $resume_file['error'];
}

    
    try {
        // Prepare SQL statement
        $sql = "INSERT INTO job_applicants (
            name, dob, emailid, mobile, address, resume_path, experience,
            current_ctc, expected_ctc, notice_period, qualification, passing_year,
            marks_10, marks_12, marks_diploma, marks_college, skills,
            linkedin, portfolio, cover_letter, ip_address
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($sql);
        
        // Execute with parameters as an array
        $result = $stmt->execute([
            $name, $dob, $emailid, $mobile, $address, $resume_path, $experience,
            $current_ctc, $expected_ctc, $notice_period, $qualification, $passing_year,
            $marks_10, $marks_12, $marks_diploma, $marks_college, $skills,
            $linkedin, $portfolio, $cover_letter, $ip
        ]);
        
        if ($result) {
            return "Application submitted successfully! We'll get back to you soon.";
        } else {
            // Check for duplicate email
            $errorInfo = $stmt->errorInfo();
            if ($errorInfo[1] == 1062) { // MySQL duplicate key error code
                // Delete uploaded file since we won't be using it
                if (file_exists($resume_path)) {
                    unlink($resume_path);
                }
                return "This email address has already been used for an application";
            }
            return "Error submitting application: " . implode(" ", $errorInfo);
        }
    } catch (PDOException $e) {
        // Delete uploaded file if there was an error
        if (file_exists($resume_path)) {
            unlink($resume_path);
        }
        return "Application error: " . $e->getMessage();
    }
}

?>