<?php include ('../../config/config.inc.php');
//name Report
if($_REQUEST['type']=='name') {
$filename = "name_report.csv";
$fp = fopen('php://output', 'w');

$header=array("Date","Work Name","Staff Name","Project",'Remark');

header('Content-type: application/csv');
header('Content-Disposition: attachment; filename='.$filename);
fputcsv($fp, $header);

 if($_REQUEST['fromdate']!='' && $_REQUEST['todate']!='') {
$s1[]="(date(`date`)>='".date('Y-m-d',strtotime($_REQUEST['fromdate']))."'  AND date(`date`)<='".date('Y-m-d',strtotime($_REQUEST['todate']))."')";
}
if($_REQUEST['work_name']!='')
{
$s1[]="`work_name` LIKE '%".$_REQUEST['work_name']."%' ";
}

if(count($s1)>0) {
$s=implode('  AND  ',$s1);
}

$sno=1;
if($s!='') { 

 $message1 = $db->prepare("SELECT * FROM `work` WHERE `id`!='0' AND $s ORDER BY `date` DESC");
}
else{
$message1 = $db->prepare("SELECT * FROM `work` WHERE `id`!='0' ORDER BY `date` DESC");	
}


$message1->execute();
while($message = $message1->fetch(PDO::FETCH_ASSOC)) 
{
$chksts=0;
if($message['usertype']='subadmin') { 
if($message['userid']==$_SESSION['usertypeid'])
{
$chksts=1;	
}
}
if($message['usertype']='subuser') { 
if(getstaff('subadmin',$message['userid'])==$_SESSION['usertypeid'])
{
$chksts=1;	
}
}
if($chksts=='1') {

if($message['work_remark']=='1') {
					$remark="Pending";
				}if($message['work_remark']=='2') {
					$remark="Done";
				}if($message['work_remark']=='1') {
					$remark="Done";
				}if($message['work_remark']=='3') {
					$remark="Bad Indemate";
				}if($message['work_remark']=='4') {
					$remark="Stop Doing";
				}if($message['work_remark']=='5') {
					$remark="High Interested";
				}
				
if($message['date']!='')
{
$date=date('d-m-Y h:i:s',strtotime($message['date']));  
}
else
{
$date='-';  
}   

if($message['work_name']!='') {
$work_name=$message['work_name'];
}
else
{
$work_name='-';	
}

if($message['work_staff']!='') {
$work_staff=getstaff('staff_name',$message['work_staff']);
}
else
{
$work_staff='-';	
}

if($message['work_project']!='') {
$work_project=$message['work_project'];
}
else
{
$work_project='-';	
}
if($remark!='') {
$remark1=$remark;
}
else
{
$remark1='-';	
}

      $res=array($date,$work_name,$work_staff,$work_project,$remark1);  
     fputcsv($fp, $res);
} }
exit;	
}

//project Report
if($_REQUEST['type']=='project') {
$filename = "project_report.csv";
$fp = fopen('php://output', 'w');

$header=array("Date","Work Name","Staff Name","Project",'Remark');

header('Content-type: application/csv');
header('Content-Disposition: attachment; filename='.$filename);
fputcsv($fp, $header);

 if($_REQUEST['fromdate']!='' && $_REQUEST['todate']!='') {
$s1[]="(date(`date`)>='".date('Y-m-d',strtotime($_REQUEST['fromdate']))."'  AND date(`date`)<='".date('Y-m-d',strtotime($_REQUEST['todate']))."')";
}
if($_REQUEST['work_project']!='')
{
$s1[]="`work_project` ='".$_REQUEST['work_project']."' ";
}

if(count($s1)>0) {
$s=implode('  AND  ',$s1);
}

$sno=1;
if($s!='') { 

 $message1 = $db->prepare("SELECT * FROM `work` WHERE `id`!='0' AND $s ORDER BY `date` DESC");
}
else{
$message1 = $db->prepare("SELECT * FROM `work` WHERE `id`!='0' ORDER BY `date` DESC");	
}


$message1->execute();
while($message = $message1->fetch(PDO::FETCH_ASSOC)) 
{

$chksts=0;
if($message['usertype']='subadmin') { 
if($message['userid']==$_SESSION['usertypeid'])
{
$chksts=1;	
}
}
if($message['usertype']='subuser') { 
if(getstaff('subadmin',$message['userid'])==$_SESSION['usertypeid'])
{
$chksts=1;	
}
}
if($chksts=='1') {
if($message['work_remark']=='1') {
					$remark="Pending";
				}if($message['work_remark']=='2') {
					$remark="Done";
				}if($message['work_remark']=='1') {
					$remark="Done";
				}if($message['work_remark']=='3') {
					$remark="Bad Indemate";
				}if($message['work_remark']=='4') {
					$remark="Stop Doing";
				}if($message['work_remark']=='5') {
					$remark="High Interested";
				}
				
if($message['date']!='')
{
$date=date('d-m-Y h:i:s',strtotime($message['date']));  
}
else
{
$date='-';  
}   

if($message['work_name']!='') {
$work_name=$message['work_name'];
}
else
{
$work_name='-';	
}

if($message['work_staff']!='') {
$work_staff=getstaff('staff_name',$message['work_staff']);
}
else
{
$work_staff='-';	
}

if($message['work_project']!='') {
$work_project=$message['work_project'];
}
else
{
$work_project='-';	
}
if($remark!='') {
$remark1=$remark;
}
else
{
$remark1='-';	
}

      $res=array($date,$work_name,$work_staff,$work_project,$remark1);  
     fputcsv($fp, $res);
}  }
exit;	
}

//remark Report
if($_REQUEST['type']=='remark') {
$filename = "remark_report.csv";
$fp = fopen('php://output', 'w');

$header=array("Date","Work Name","Staff Name","Project",'Remark');

header('Content-type: application/csv');
header('Content-Disposition: attachment; filename='.$filename);
fputcsv($fp, $header);

 if($_REQUEST['fromdate']!='' && $_REQUEST['todate']!='') {
$s1[]="(date(`date`)>='".date('Y-m-d',strtotime($_REQUEST['fromdate']))."'  AND date(`date`)<='".date('Y-m-d',strtotime($_REQUEST['todate']))."')";
}
if($_REQUEST['remark']!='')
{
$s1[]="`work_remark` ='".$_REQUEST['remark']."' ";
}

if(count($s1)>0) {
$s=implode('  AND  ',$s1);
}

$sno=1;
if($s!='') { 

 $message1 = $db->prepare("SELECT * FROM `work` WHERE `id`!='0' AND $s ORDER BY `date` DESC");
}
else{
$message1 = $db->prepare("SELECT * FROM `work` WHERE `id`!='0' ORDER BY `date` DESC");	
}


$message1->execute();
while($message = $message1->fetch(PDO::FETCH_ASSOC)) 
{

$chksts=0;
if($message['usertype']='subadmin') { 
if($message['userid']==$_SESSION['usertypeid'])
{
$chksts=1;	
}
}
if($message['usertype']='subuser') { 
if(getstaff('subadmin',$message['userid'])==$_SESSION['usertypeid'])
{
$chksts=1;	
}
}
if($chksts=='1') {
if($message['work_remark']=='1') {
					$remark="Pending";
				}if($message['work_remark']=='2') {
					$remark="Done";
				}if($message['work_remark']=='1') {
					$remark="Done";
				}if($message['work_remark']=='3') {
					$remark="Bad Indemate";
				}if($message['work_remark']=='4') {
					$remark="Stop Doing";
				}if($message['work_remark']=='5') {
					$remark="High Interested";
				}
				
if($message['date']!='')
{
$date=date('d-m-Y h:i:s',strtotime($message['date']));  
}
else
{
$date='-';  
}   

if($message['work_name']!='') {
$work_name=$message['work_name'];
}
else
{
$work_name='-';	
}

if($message['work_staff']!='') {
$work_staff=getstaff('staff_name',$message['work_staff']);
}
else
{
$work_staff='-';	
}

if($message['work_project']!='') {
$work_project=$message['work_project'];
}
else
{
$work_project='-';	
}
if($remark!='') {
$remark1=$remark;
}
else
{
$remark1='-';	
}

      $res=array($date,$work_name,$work_staff,$work_project,$remark1);  
     fputcsv($fp, $res);
} }
exit;	
}

//Staff Report
if($_REQUEST['type']=='staff') {
$filename = "staff_report.csv";
$fp = fopen('php://output', 'w');

$header=array("Date","Staff Name","Contact No");

header('Content-type: application/csv');
header('Content-Disposition: attachment; filename='.$filename);
fputcsv($fp, $header);


if($_REQUEST['sname']!='')
{
$s1[]="`staff_name` LIKE '%".$_REQUEST['sname']."%' ";
}
if($_REQUEST['mobileno']!='')
{
$s1[]="`mobileno` ='".$_REQUEST['mobileno']."' ";
}	

if(count($s1)>0) {
$s=implode('  AND  ',$s1);
}

$sno=1;
if($s!='') { 

 $message1 = $db->prepare("SELECT * FROM `staffs` WHERE `id`!='0' AND `subadmin`='".$_SESSION['usertypeid']."' AND $s ORDER BY `date` DESC");
}
else{
$message1 = $db->prepare("SELECT * FROM `staffs` WHERE `id`!='0' AND `subadmin`='".$_SESSION['usertypeid']."' ORDER BY `date` DESC");	
}

$message1->execute();
while($message = $message1->fetch(PDO::FETCH_ASSOC)) 
{
									 
if($message['date']!='')
{
$date=date('d-m-Y h:i:s',strtotime($message['date']));  
}
else
{
$date='-';  
}   

if($message['staff_name']!='') {
$cusname=$message['staff_name'];
}
else
{
$cusname='-';	
}

if($message['mobileno']!='') {
$mobileno=$message['mobileno'];
}
else
{
$mobileno='-';	
}
      $res=array($date,$cusname,$mobileno);  
     fputcsv($fp, $res);
} 
exit;	
}

//Expense Report
if($_REQUEST['type']=='expense') {
$filename = "expense_report.csv";
$fp = fopen('php://output', 'w');

$header=array("Staff Name","Date","Particular","Amount");

header('Content-type: application/csv');
header('Content-Disposition: attachment; filename='.$filename);
fputcsv($fp, $header);

 if($_REQUEST['fromdate']!='' && $_REQUEST['todate']!='') {
$s1[]="(date(`expense_date`)>='".date('Y-m-d',strtotime($_REQUEST['fromdate']))."'  AND date(`expense_date`)<='".date('Y-m-d',strtotime($_REQUEST['todate']))."')";
}

if($_REQUEST['work_staff']=='admin') {
$s1[]="`usertype`='subadmin' AND `userid`=".$_SESSION['usertypeid'];
}
if($_REQUEST['work_staff']!='admin' && $_REQUEST['work_staff']!='') {
$s1[]="`usertype`='subuser' AND `userid`='".$_REQUEST['work_staff']."' ";
}

if(count($s1)>0) {
$s=implode('  AND  ',$s1);
}

$sno=1;
if($s!='') { 

 $message1 = $db->prepare("SELECT * FROM `expense` WHERE `id`!='0' AND $s ORDER BY `date` DESC");
}
else{
$message1 = $db->prepare("SELECT * FROM `expense` WHERE `id`!='0' ORDER BY `date` DESC");	
}

$message1->execute();
while($message = $message1->fetch(PDO::FETCH_ASSOC)) 
{
									 
if($message['date']!='')
{
$date=date('d-m-Y h:i:s',strtotime($message['date']));  
}
else
{
$date='-';  
}   
 if($message['usertype']=='subadmin')
{
$staffname=getsubadmin('name',$_SESSION['usertypeid']); 
}
else {
$staffname=getstaff('staff_name',$message['userid']); 
}


if($message['particular']!='') {
$cusname=$message['particular'];
}
else
{
$cusname='-';	
}

if($message['amount']!='') {
$amount=$message['amount'];
}
else
{
$amount='-';	
}
      $res=array($staffname,$date,$cusname,$amount);  
     fputcsv($fp, $res);
} 
exit;	
}

//Income Report
if($_REQUEST['type']=='income') {
$filename = "income_report.csv";
$fp = fopen('php://output', 'w');

$header=array("Staff Name","Date","Particular","Amount");

header('Content-type: application/csv');
header('Content-Disposition: attachment; filename='.$filename);
fputcsv($fp, $header);

 if($_REQUEST['fromdate']!='' && $_REQUEST['todate']!='') {
$s1[]="(date(`income_date`)>='".date('Y-m-d',strtotime($_REQUEST['fromdate']))."'  AND date(`income_date`)<='".date('Y-m-d',strtotime($_REQUEST['todate']))."')";
}

if($_REQUEST['work_staff']=='admin') {
$s1[]="`usertype`='subadmin' AND `userid`=".$_SESSION['usertypeid'];
}
if($_REQUEST['work_staff']!='admin' && $_REQUEST['work_staff']!='') {
$s1[]="`usertype`='subuser' AND `userid`='".$_REQUEST['work_staff']."' ";
}

if(count($s1)>0) {
$s=implode('  AND  ',$s1);
}

$sno=1;
if($s!='') { 

 $message1 = $db->prepare("SELECT * FROM `income` WHERE `id`!='0' AND $s ORDER BY `date` DESC");
}
else{
$message1 = $db->prepare("SELECT * FROM `income` WHERE `id`!='0' ORDER BY `date` DESC");	
}

$message1->execute();
while($message = $message1->fetch(PDO::FETCH_ASSOC)) 
{
									 
if($message['income_date']!='')
{
$date=date('d-m-Y h:i:s',strtotime($message['income_date']));  
}
else
{
$date='-';  
}   

 if($message['usertype']=='subadmin')
{
$staffname=getsubadmin('name',$_SESSION['usertypeid']); 
}
else {
$staffname=getstaff('staff_name',$message['userid']); }
									 
if($message['particular']!='') {
$cusname=$message['particular'];
}
else
{
$cusname='-';	
}

if($message['amount']!='') {
$amount=$message['amount'];
}
else
{
$amount='-';	
}
      $res=array($staffname,$date,$cusname,$amount);  
     fputcsv($fp, $res);
} 
exit;	
}
//Order Report
if($_REQUEST['type']=='order') {
$filename = "customer_report.csv";
$fp = fopen('php://output', 'w');

$header=array("Orderid","User Name","Store","User Mobileno","Order On","Status","Total","Items");

header('Content-type: application/csv');
header('Content-Disposition: attachment; filename='.$filename);
fputcsv($fp, $header);


$s='';

 if($_REQUEST['fromdate']!='' && $_REQUEST['todate']!='') {
$s1[]="(date(`date`)>='".date('Y-m-d',strtotime($_REQUEST['fromdate']))."'  AND date(`date`)<='".date('Y-m-d',strtotime($_REQUEST['todate']))."')";
}
if($_REQUEST['subadmin']!='')
{
$s1[]="`subadmin`='".$_REQUEST['subadmin']."'";
}
if($_REQUEST['vendorid']!='')
{
$s1[]="`vendor_id`='".$_REQUEST['vendorid']."'";
}
if($_REQUEST['customerid']!='')
{
$s1[]="`customer_id`='".$_REQUEST['customerid']."'";
}

if($_REQUEST['payment_mode']!='')
{
$s1[]="`payment_mode`='".$_REQUEST['payment_mode']."'";
}


if(count($s1)>0) {
$s=implode('  AND  ',$s1);
}

$sno=1;
if($s!='') { 
 $message1 = $db->prepare("SELECT * FROM `orders` WHERE `id`!='0' AND $s ORDER BY `date` DESC");
}
else{
$message1 = $db->prepare("SELECT * FROM `orders` WHERE `id`!='0' ORDER BY `date` DESC");	
}

 $message1->execute();
while($fdepart = $message1->fetch(PDO::FETCH_ASSOC)) {

$items = $db->prepare("SELECT * FROM `norder` WHERE `order_id`='".$fdepart['id']."'");
$items->execute();
$itemscount = $items->rowCount();
													 
  
if(getcustomer('name',$fdepart['customer_id'])!=''){
	$cusname=getcustomer('name',$fdepart['customer_id']);
}
else
{
	$cusname='-';
}
if(getvendor('name',$fdepart['vendor_id'])!=''){
	$vendor=getvendor('name',$fdepart['vendor_id']);
}
else
{
	$vendor='-';
}

if(getcustomer('mobileno',$fdepart['customer_id'])!=''){
	$cusmobile=getcustomer('mobileno',$fdepart['customer_id']);
}
else
{
	$cusmobile='-';
}

if($fdepart['date']!=''){
	$cudate=date('D, M d, Y h:i A',strtotime($fdepart['date']));
}
else
{
	$cudate='-';
}

if($fdepart['deliver_status']!=''){
	$deliver_status=$fdepart['deliver_status'];
}
else
{
	$deliver_status='-';
}
if($fdepart['grand_total']!=''){
	$grand_total='Rs.'.$fdepart['grand_total'];
}
else
{
	$grand_total='-';
}
$orid=$fdepart['id'];
 $res=array($orid,$cusname,$vendor,$cusmobile,$cudate,$deliver_status,$grand_total,$itemscount);  
 
     fputcsv($fp, $res);
} 
exit;	
}
//Commission Report
if($_REQUEST['type']=='commission') {
$filename = "commission_report.csv";
$fp = fopen('php://output', 'w');

$header=array("Date","Orderid","Subadmin","Vendor","Payment Mode","Amount","Admin Commission","Subadmin Commission","Vendor Amount","Status");

header('Content-type: application/csv');
header('Content-Disposition: attachment; filename='.$filename);
fputcsv($fp, $header);

$s='';

 if($_REQUEST['fromdate']!='' && $_REQUEST['todate']!='') {
$s1[]="(date(`date`)>='".date('Y-m-d',strtotime($_REQUEST['fromdate']))."'  AND date(`date`)<='".date('Y-m-d',strtotime($_REQUEST['todate']))."')";
}

if($_REQUEST['status']!='')
{
$s1[]="`commission_status`='".$_REQUEST['status']."'";
}


if(count($s1)>0) {
$s=implode('  AND  ',$s1);
}

$sno=1;
if($s!='') { 
 $message1 = $db->prepare("SELECT * FROM `orders` WHERE `id`!='0' AND $s ORDER BY `date` DESC");
}
else{
$message1 = $db->prepare("SELECT * FROM `orders` WHERE `id`!='0' ORDER BY `date` DESC");	
}

 $message1->execute();
while($commsilist = $message1->fetch(PDO::FETCH_ASSOC)) {


if($commsilist['date']!=''){
	$cudate=date('d-m-Y',strtotime($commsilist['date']));
}
else
{
	$cudate='-';
}
if($commsilist['id']!=''){
	$orderid="#CORD".$commsilist['id'];
}
else
{
	$orderid='-';
}

if(getsubadmin('name',getvendor('subadmin',$commsilist['vendor_id']))!=''){
	$subadmin=getsubadmin('name',getvendor('subadmin',$commsilist['vendor_id']));
}
else
{
	$subadmin='-';
}

if(getvendor('name',$commsilist['vendor_id'])!=''){
	$vendor=getvendor('name',$commsilist['vendor_id']);
}
else
{
	$vendor='-';
}

if($commsilist['payment_mode']!=''){
	if($commsilist['payment_mode']=='2') {  $paymentmode="Credit/Debit Card"; } if($commsilist['payment_mode']=='3') {  $paymentmode="UPI Payment"; }  if($commsilist['payment_mode']=='1') {  $paymentmode="Cash On Delivery"; }
}
else
{
	$paymentmode='-';
}

if($commsilist['grand_total']!='') {
	$grand_total=$commsilist['grand_total'];
}
else
{
	$grand_total='';
}

if($commsilist['grand_total']!='') {
	$grand_total=$commsilist['grand_total'];
}
else
{
	$grand_total='';
}

$admincomm=getusers('commission_amt',$_SESSION['GRUID']);
$admin_amt=$commsilist['grand_total']*($admincomm/100);
$ssubadmincomm=getsubadmin('commission_amt',getvendor('subadmin',$commsilist['vendor_id']));
$subadmin_amt=$commsilist['grand_total']*($ssubadmincomm/100);									
$admin_commission=$commsilist['grand_total']-$admin_amt;
$subadmin_commission=$admin_commission-$subadmin_amt;
	
if($commsilist['commission_status']=='1') { $cmstatus="Paid"; }
									else { $cmstatus="Un Paid";}
									
 $res=array($cudate,$orderid,$subadmin,$vendor,$paymentmode,$grand_total,$admin_amt,$subadmin_amt,$subadmin_commission,$cmstatus);  
 
     fputcsv($fp, $res);
} 
exit;	
}
//Telecalling Report
if($_REQUEST['type']=='telecalling') {
    $filename = "telecalling_report_" . date('Y-m-d') . ".csv";
    $fp = fopen('php://output', 'w');

    $header = array("ID", "Customer Name", "Mobile No", "Category", "Status", "Target Date", "Complete Date", "Remark", "Add Date", "Created By", "IE Name");

    header('Content-type: application/csv');
    header('Content-Disposition: attachment; filename='.$filename);
    fputcsv($fp, $header);

    $searchTerm = isset($_REQUEST['search']) ? trim($_REQUEST['search']) : '';
    $statusFilter = isset($_REQUEST['status']) ? trim($_REQUEST['status']) : 'All';
    $categoryFilter = isset($_REQUEST['category']) ? (int)$_REQUEST['category'] : 0;

    $customerQuery = "SELECT c.id, c.name, c.mobile_no, c.created_at, cos.status, cos.target, cos.complete, cos.remark, 
                        GROUP_CONCAT(om.objective_name SEPARATOR ', ') as category,
                        (SELECT customer_name FROM incomeexpense WHERE customer_phone = c.mobile_no ORDER BY id DESC LIMIT 1) as ie_name,
                        COALESCE(s.staff_name, sa.name, u.name, 'Admin') as created_by_name
                     FROM customer c 
                     INNER JOIN customer_telecalling ct ON c.id = ct.cust_id
                     LEFT JOIN customer_objective_status cos ON c.id = cos.cust_id
                     LEFT JOIN customer_objective co ON c.id = co.cust_id
                     LEFT JOIN objective_master om ON co.object_id = om.id
                     LEFT JOIN staffs s ON c.subuser_id = s.id
                     LEFT JOIN subadmin sa ON c.subadmin_id = sa.id
                     LEFT JOIN users u ON c.admin_id = u.id AND u.type = 'admin'
                     WHERE 1=1";

    $params = [];

    if (!empty($searchTerm)) {
        $customerQuery .= " AND (c.name LIKE :search OR c.mobile_no LIKE :search)";
        $params[':search'] = "%$searchTerm%";
    }

    if ($statusFilter !== 'All') {
        $customerQuery .= " AND cos.status = :status";
        $params[':status'] = $statusFilter;
    }

    if ($categoryFilter > 0) {
        $customerQuery .= " AND co.object_id = :category";
        $params[':category'] = $categoryFilter;
    }

    $customerQuery .= " GROUP BY c.id ORDER BY c.name";

    $customerStmt = $db->prepare($customerQuery);
    foreach ($params as $key => $val) {
        $customerStmt->bindValue($key, $val);
    }
    $customerStmt->execute();

    while ($cust = $customerStmt->fetch(PDO::FETCH_ASSOC)) {
        $res = array(
            $cust['id'],
            $cust['name'] ?: ($cust['ie_name'] ?: 'No Name'),
            $cust['mobile_no'],
            $cust['category'] ?: 'None',
            $cust['status'] ?: 'Pending',
            $cust['target'] ?: '-',
            $cust['complete'] ?: '-',
            $cust['remark'] ?: '-',
            $cust['created_at'] ? date('d-m-Y H:i', strtotime($cust['created_at'])) : '-',
            $cust['created_by_name'],
            $cust['ie_name'] ?: '-'
        );
        fputcsv($fp, $res);
    }
    fclose($fp);
    exit;
}

if ($_REQUEST['type'] == 'chit_statement') {
    $chit_id = $_REQUEST['chit_id'];
    
    // Fetch Chit Name for filename
    $stmt = $db->prepare("SELECT chit_name FROM chit_master WHERE id = ?");
    $stmt->execute([$chit_id]);
    $chitName = $stmt->fetchColumn() ?: "Chit_" . $chit_id;
    $filename = str_replace(' ', '_', $chitName) . "_Statement_" . date('Ymd_His') . ".csv";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);
    $fp = fopen('php://output', 'w');

    // Header Row
    fputcsv($fp, array('Date', 'Particulars / Description', 'Category', 'Income (In)', 'Expense (Out)', 'Running Balance'));

    // Fetch All Transactions (Same logic as in chit_account_statement.php)
    $sqlPayments = "SELECT cp.payment_date as t_date, cm.name as particular, cp.amount, 'income' as t_type, 'Member Payment' as category
                   FROM chit_payments cp
                   JOIN chit_members cm ON cp.member_id = cm.id
                   WHERE cp.chit_id = ?
                   UNION ALL
                   SELECT transaction_date as t_date, description as particular, amount, transaction_type as t_type, 
                          (SELECT name FROM category WHERE id = ie.category_id) as category
                   FROM incomeexpense ie
                   WHERE chit_id = ?
                   ORDER BY t_date ASC, t_type DESC";
    
    $stmtTrans = $db->prepare($sqlPayments);
    $stmtTrans->execute([$chit_id, $chit_id]);
    
    $runningBalance = 0;
    while ($t = $stmtTrans->fetch(PDO::FETCH_ASSOC)) {
        if ($t['t_type'] == 'income') {
            $runningBalance += $t['amount'];
            $income = number_format($t['amount'], 2, '.', '');
            $expense = '0.00';
        } else {
            $runningBalance -= $t['amount'];
            $income = '0.00';
            $expense = number_format($t['amount'], 2, '.', '');
        }

        fputcsv($fp, array(
            date('d-m-Y', strtotime($t['t_date'])),
            $t['particular'],
            $t['category'],
            $income,
            $expense,
            number_format($runningBalance, 2, '.', '')
        ));
    }

    fclose($fp);
    exit;
}
?>