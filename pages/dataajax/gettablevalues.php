<?php date_default_timezone_set('Asia/Kolkata');
include ('../../config/config.inc.php');
date_default_timezone_set('Asia/Kolkata');


//error_reporting(1);
//ini_set('display_errors','1');
//error_reporting(E_ALL);


function mres($value) {
    $search = array("\\", "\x00", "\n", "\r", "'", '"', "\x1a");
    $replace = array("\\\\", "\\0", "\\n", "\\r", "\'", '\"', "\\Z");
    return str_replace($search, $replace, $value);
}
if ($_REQUEST['types'] == 'particulartable') {
$aColumns = array('id', 'particular','points','status');
$sIndexColumn = "id";
//$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
$sTable = "particulars";
}
if ($_REQUEST['types'] == 'stafftable') {
$aColumns = array('id', 'date','username','staff_name','mobileno','status');
$sIndexColumn = "id";
//$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
$sTable = "staffs";
}
if ($_REQUEST['types'] == 'subadminstafftable') {
$aColumns = array('id', 'date','staff_name','mobileno','address');
$sIndexColumn = "id";
//$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
$sTable = "staffs";
}
if ($_REQUEST['types'] == 'masteradmintable') {
$aColumns = array('id', 'username','mobileno','status');
$sIndexColumn = "id";
//$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
$sTable = "masteradmin";
}
if ($_REQUEST['types'] == 'subadmintable') {
$aColumns = array('id', 'username','mobileno','status');
$sIndexColumn = "id";
//$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
$sTable = "subadmin";
}
if ($_REQUEST['types'] == 'worktable') {
$aColumns = array('id', 'work_name','work_staff','work_project','work_remark');
$sIndexColumn = "id";
//$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
$sTable = "work";
}
if ($_REQUEST['types'] == 'worktable1') {
$aColumns = array('id', 'work_name','work_staff','work_project','work_remark');
$sIndexColumn = "id";
//$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
$sTable = "work";
}
if ($_REQUEST['types'] == 'incometable') {
$aColumns = array('id', 'income_date','particular','usertype','userid','amount');
$sIndexColumn = "id";
//$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
$sTable = "income";
}
if ($_REQUEST['types'] == 'expensetable1') {
$aColumns = array('id', 'expense_date','particular','usertype','userid','amount');
$sIndexColumn = "id";
//$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
$sTable = "expense";
}
if ($_REQUEST['types'] == 'expensetypetable') {
$aColumns = array('id', 'expense_type','status');
$sIndexColumn = "id";
//$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
$sTable = "expense_type";
}
if ($_REQUEST['types'] == 'helptable') {
$aColumns = array('id', 'question','answer','status');
$sIndexColumn = "id";
//$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
$sTable = "faq";
}

if ($_REQUEST['types'] == 'pendingordertable') {
    $aColumns = array('id','date', 'customer_id','grand_total','deliver_status');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";
    $sTable = "orders";
}
if ($_REQUEST['types'] == 'activeordertable') {
    $aColumns = array('id','date', 'customer_id','grand_total','deliver_status');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";
    $sTable = "orders";
}
if ($_REQUEST['types'] == 'completedordertable') {
    $aColumns = array('id','deliver_date', 'customer_id','grand_total','deliver_status');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";
    $sTable = "orders";
}
if ($_REQUEST['types'] == 'cancelledordertable') {
    $aColumns = array('id','cancel_date', 'customer_id','grand_total','deliver_status');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";
    $sTable = "orders";
}
if ($_REQUEST['types'] == 'typetable') {
    $aColumns = array('id','type','order');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";
    $sTable = "types";
}
if ($_REQUEST['types'] == 'unittable') {
    $aColumns = array('id','unit','order');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";
    $sTable = "units";
}
if ($_REQUEST['types'] == 'subcategorytable') {
    $aColumns = array('id','category','subcategory','order');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";
    $sTable = "subcategory";
}
if ($_REQUEST['types'] == 'assignedordertable') {
    $aColumns = array('id','date','driver_id','customer_id');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";
    $sTable = "orders";
}

if ($_REQUEST['types'] == 'enquirytable') {
    $aColumns = array('id','date', 'name','emailid','mobileno','message');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";
    $sTable = "enquiry";
}
if ($_REQUEST['types'] == 'drivertable') {
    $aColumns = array('id','name','status');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";
    $sTable = "driver";
}

if ($_REQUEST['types'] == 'deliveryboytable') {
    $aColumns = array('id', 'name','status');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable servicestable
    $sTable = "deliveryboy";
}
if ($_REQUEST['types'] == 'vendortable') {
    $aColumns = array('id', 'name','status');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable servicestable
    $sTable = "vendor";
}

if ($_REQUEST['types'] == 'districttable') {
    $aColumns = array('id', 'district_name');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";
    $sTable = "village";
}
if ($_REQUEST['types'] == 'educationtable') {
    $aColumns = array('id', 'education','status');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable servicestable
    $sTable = "education";
}

if ($_REQUEST['types'] == 'servicestable') {
    $aColumns = array('id', 'type','name');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable servicestable
    $sTable = "services";
}

if ($_REQUEST['types'] == 'brandstable') {
    $aColumns = array('id', 'brand_name','status');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
    $sTable = "brand";
}

if ($_REQUEST['types'] == 'offerstable') {
$aColumns = array('id', 'name','status');
$sIndexColumn = "id";
//$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
$sTable = "sales_offers";
}

if ($_REQUEST['types'] == 'categorybannertable') {
$aColumns = array('id', 'banner_name','status');
$sIndexColumn = "id";
//$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
$sTable = "categorybanner";
}
if ($_REQUEST['types'] == 'bannertable') {
$aColumns = array('id', 'banner_name','status');
$sIndexColumn = "id";
//$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
$sTable = "banner";
}

if ($_REQUEST['types'] == 'serviceadstable') {
    $aColumns = array('id', 'name','image','status');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
    $sTable = "service_ads";
}

if ($_REQUEST['types'] == 'serviceofferstable') {
    $aColumns = array('id', 'name','image','status');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
    $sTable = "service_offers";
}


if ($_REQUEST['types'] == 'types_bannertable') {
    $aColumns = array('id', 'name','image','status');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
    $sTable = "types_banner";
}

if ($_REQUEST['types'] == 'producttable') {
    $aColumns = array('id','category','subcategory','productname','order');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
    $sTable = "products";
}


if ($_REQUEST['types'] == 'settingtable') {
    $aColumns = array('id','mobile','email');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
    $sTable = "setting";
}

if ($_REQUEST['types'] == 'complainttable') {
    $aColumns = array('id', 'type');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
    $sTable = "complaint";
}
if ($_REQUEST['types'] == 'offersettingtable') {
    $aColumns = array('id','date','offer_name','offer_in','min_order','max_discount','offer_details');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
    $sTable = "offers";
}
if ($_REQUEST['types'] == 'offertable') {
    $aColumns = array('id', 'offer_name','status');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
    $sTable = "offers";
}
if ($_REQUEST['types'] == 'categorytable') {
    $aColumns = array('id', 'category','order');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
    $sTable = "category";
}

if ($_REQUEST['types'] == 'modelstable') 
{
    $aColumns = array('id', 'model_name','status');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
    $sTable = "models";
}

if ($_REQUEST['types'] == 'registersstable') 
{

    $aColumns = array('id','address_name','address_mobileno','address_email');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
    $sTable = "register";
}



if ($_REQUEST['types'] == 'complaintstable') 
{
    $aColumns = array('id', 'type','name');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";brandstable modelstable
    $sTable = "complaints";
}

if ($_REQUEST['types'] == 'jobtable') {
    $aColumns = array('id', 'job','status');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner"; complaintstable
    $sTable = "job";
}


if ($_REQUEST['types'] == 'experiencetable') {
    $aColumns = array('id', 'experience','status');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";
    $sTable = "experience";
}


if ($_REQUEST['types'] == 'employeetable') {
    $aColumns = array('id','manager','name', 'mobileno', 'username', 'password','status');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";
    $sTable = "employee";
}
if ($_REQUEST['types'] == 'supervisortable') {
    $aColumns = array('id', 'name', 'mobileno', 'username', 'password','status');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";
    $sTable = "supervisor";
}
if ($_REQUEST['types'] == 'managertable') {
    $aColumns = array('id','supervisor', 'name', 'mobileno', 'username', 'password','status');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";
    $sTable = "manager";
}


if ($_REQUEST['types'] == 'panchayattable') {
    $aColumns = array('id', 'district_name','block_name','panchayat_name');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";
    $sTable = "village";
}
if ($_REQUEST['types'] == 'blocktable') {
    $aColumns = array('id', 'district_name','block_name');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";
    $sTable = "village";
}


if ($_REQUEST['types'] == 'registertable') {
    $aColumns = array('id', 'date','name','mobileno');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";
    $sTable = "customer";
}
if ($_REQUEST['types'] == 'formtable') {
    $aColumns = array('id', 'date','type','userid','mobileno','mailid');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";
    $sTable = "forms";
}

if ($_REQUEST['types'] == 'employeeformtable') {
    $aColumns = array('id', 'date','manager','type','userid','mobileno','mailid');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";
    $sTable = "forms";
}

if ($_REQUEST['types'] == 'managerformtable') {
    $aColumns = array('id', 'date','manager','type','userid','mobileno','mailid');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";
    $sTable = "forms";
}



if ($_REQUEST['types'] == 'nmanagerformtable') {
    $aColumns = array('id', 'date','type','userid','mobileno','mailid');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";
    $sTable = "forms";
}


if ($_REQUEST['types'] == 'formtable1') {
    $aColumns = array('id', 'date','userid');
    $sIndexColumn = "id";
    //$editpage = ($_REQUEST['db_table_for'] == 'live') ? "editbanner" : "editbanner";
    $sTable = "forms";
}
/* Declaration table name start here */



$aColumns1 = $aColumns;

function fatal_error($sErrorMessage = '') {
    header($_SERVER['SERVER_PROTOCOL'] . ' 500 Internal Server Error');
    die($sErrorMessage);
}

$sLimit = "";

if (isset($_GET['iDisplayStart']) && $_GET['iDisplayLength'] != '-1') {
    $sLimit = "LIMIT " . intval($_GET['iDisplayStart']) . ", " . intval($_GET['iDisplayLength']);
}
 if ($_REQUEST['types'] == 'categorytable' || $_REQUEST['types'] == 'producttable' || $_REQUEST['types'] == 'subcategorytable' || $_REQUEST['types'] == 'typetable') {
   $sOrder = "ORDER BY `order` ASC ";
    }
    else
    {
    $sOrder = "ORDER BY `$sIndexColumn` DESC";
    }
    

if (isset($_GET['iSortCol_0'])) {
    $sOrder = "ORDER BY  ";
    if (in_array("order", $aColumns)) {
        $sOrder .= "`order` asc, ";
    } else if (in_array("Order", $aColumns)) {
        $sOrder .= "`Order` asc, ";
    }
    for ($i = 0; $i < intval($_GET['iSortingCols']); $i++) {
        if ($_GET['bSortable_' . intval($_GET['iSortCol_' . $i])] == "true") {
            $sOrder .= "`" . $aColumns[intval($_GET['iSortCol_' . $i])] . "` " . ($_GET['sSortDir_' . $i] === 'asc' ? 'asc' : 'desc') . ", ";
        }
        $sOrder = substr_replace($sOrder, "", -2);
        if ($sOrder == "ORDER BY ") {
            $sOrder = " ";
        }
    }
}

$sWhere = "";


if ($sWhere != '') {

     $sWhere = "WHERE `$sIndexColumn`!='' $sWhere";    
  
}
else
{ 
if ($_REQUEST['types'] == 'stafftable') {
    if($_SESSION['usertype']=='subadmin') {
    	 $sWhere = "WHERE `subadmin`='".getusers('typeid',$_SESSION['GRUID'])."' ";  
	 }
     elseif (isset($_REQUEST['subadmin_id']) && $_REQUEST['subadmin_id'] != '') {
         $sWhere = "WHERE `subadmin`='" . $_REQUEST['subadmin_id'] . "' ";
    }
}
    	if ($_REQUEST['types'] == 'incometable') {
    	    if($_SESSION['usertype']=='subuser') {
    	 $sWhere = "WHERE `usertype`='subuser' AND `userid`='".getusers('typeid',$_SESSION['GRUID'])."' ";  	    
    	    }
    	   if($_SESSION['usertype']=='subadmin') {
    	 $sWhere = "WHERE `usertype`='subadmin' AND `userid`='".getusers('typeid',$_SESSION['GRUID'])."' ";  	    
    	    }
    	}
    	
		if ($_REQUEST['types'] == 'expensetable1') {
    	    if($_SESSION['usertype']=='subuser') {
    	 $sWhere = "WHERE `usertype`='subuser' AND `userid`='".getusers('typeid',$_SESSION['GRUID'])."' ";  	    
    	    }
    	    if($_SESSION['usertype']=='subadmin') {
    	 $sWhere = "WHERE `usertype`='subadmin' AND `userid`='".getusers('typeid',$_SESSION['GRUID'])."' ";  	    
    	    }
    	}
		
		if ($_REQUEST['types'] == 'worktable') {
    	    if($_SESSION['usertype']=='subuser') {
    	 $sWhere = "WHERE `usertype`='subuser' AND `userid`='".getusers('typeid',$_SESSION['GRUID'])."' ";  	    
    	    }
    	    if($_SESSION['usertype']=='subadmin') {
    	 $sWhere = "WHERE `usertype`='subadmin' AND `userid`='".getusers('typeid',$_SESSION['GRUID'])."' ";  	    
    	    }
    	}
		
		
    	if ($_REQUEST['types'] == 'managerformtable') {
    	    if($_SESSION['usertype']=='supervisor') {
    	 $sWhere = "WHERE `supervisor`='".$_SESSION['usertypeid']."' AND `type`='manager' ";  	    
    	    }
    	     if($_SESSION['usertype']=='manager') {
    	 $sWhere = "WHERE `manager`='".$_SESSION['usertypeid']."' AND `type`='manager'";  	    
    	    }
    	  
    	}
    		if ($_REQUEST['types'] == 'nmanagerformtable') {
    	    if($_SESSION['usertype']=='supervisor') {
    	 $sWhere = "WHERE `supervisor`='".$_SESSION['usertypeid']."' AND `type`='manager' ";  	    
    	    }
    	     if($_SESSION['usertype']=='manager') {
    	 $sWhere = "WHERE `manager`='".$_SESSION['usertypeid']."' AND `type`='manager'";  	    
    	    }
    	  
    	}
    	
    	
    	
    
}
  if ($_REQUEST['types'] == 'subadmintable') {
   $sWhere = " WHERE `masterid`='".$_SESSION['usertypeid']."' "; 
    }
   if ($_REQUEST['types'] == 'pendingordertable') {
   $sWhere = " WHERE `deliver_status`='Order Placed' "; 
    }
   
   if ($_REQUEST['types'] == 'activeordertable') {
   $sWhere = " WHERE (`deliver_status`!='Order Placed' AND `deliver_status`!='Delivered' AND `deliver_status`='Cancelled') "; 
    }
	
	
    if ($_REQUEST['types'] == 'assignedordertable') {
   $sWhere = " WHERE `final_amount` IS NULL AND `driver_id`!='0' "; 
    }
	if ($_REQUEST['types'] == 'completedordertable') {
   $sWhere = " WHERE `deliver_status`='Delivered' "; 
    }
	if ($_REQUEST['types'] == 'cancelledordertable') {
   $sWhere = " WHERE `deliver_status`='Cancelled' "; 
    }
	if ($_REQUEST['types'] == 'offersettingtable') {
		if($_SESSION['GRUID']=='1') { 
   $sWhere = " WHERE `id`='".$_SESSION['GRUID']."' "; 
		}
		else
		{
		$sWhere = " WHERE `id`='2' "; 	
		}
		
    }
	
	if ($_REQUEST['types'] == 'categorytable' || $_REQUEST['types'] == 'subcategorytable' || $_REQUEST['types'] == 'producttable' || $_REQUEST['types'] == 'offertable') {
   $sWhere = " WHERE `vendor`='".getusers('vendor',$_SESSION['GRUID'])."' "; 
    }
	if ($_REQUEST['types'] == 'vendortable' || $_REQUEST['types'] == 'deliveryboytable') {
    if($_SESSION['usertype']=='subadmin') {
	$sWhere = " WHERE `subadmin`='".getusers('vendor',$_SESSION['GRUID'])."' "; 
	}
	
    }
	
	if ($_REQUEST['types'] == 'expensetypetable') {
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

	$sWhere = " WHERE `createid`='".$createid."' AND `createby`='".$createby."' "; 
	
    }
	
	
	

    if ($_REQUEST['types'] == 'subadminstafftable') {
   $sWhere = " WHERE `subadmin`='".$_REQUEST['subid']."' "; 
    }

	
    if ($_REQUEST['types'] == 'formtable1') {
   $sWhere = " WHERE `userid`='".$_SESSION['GRUID']."' AND `type`='".$_SESSION['usertype']."' "; 
    }
   $sQuery = "SELECT SQL_CALC_FOUND_ROWS `" . str_replace(",", "`,`", implode(",", $aColumns)) . "` FROM $sTable $sWhere $sOrder $sLimit ";



$rResult = $db->prepare($sQuery);
$rResult->execute();

 $sQuery = "SELECT FOUND_ROWS()";

$rResultFilterTotal = $db->prepare($sQuery);
$rResultFilterTotal->execute();

$aResultFilterTotal = $rResultFilterTotal->fetch();
$iFilteredTotal = $aResultFilterTotal[0];

$sQuery = "SELECT COUNT(" . $sIndexColumn . ") FROM $sTable";
$rResultTotal = $db->prepare($sQuery);
$rResultTotal->execute();

$aResultTotal = $rResultTotal->fetch();
$iTotal = $aResultTotal[0];

$output = array(
    "sEcho" => intval($_GET['sEcho']),
    "iTotalRecords" => $iTotal,
    "iTotalDisplayRecords" => $iFilteredTotal,
    "aaData" => array()
);

$ij = 1;
$k = $_GET['iDisplayStart'];

while ($aRow = $rResult->fetch(PDO::FETCH_ASSOC)) {
    $k++;
    $row = array();
    $row1 = '';
    for ($i = 0; $i < count($aColumns1); $i++) {
        if ($_REQUEST['types'] == 'registertable') {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            }  elseif ($aColumns1[$i] == 'date') {
                $row[] = date('d-m-Y', strtotime($aRow[$aColumns1[$i]]));
            } elseif ($aColumns1[$i] == 'mobileno') {
                $row[] = $aRow[$aColumns1[$i]];
				$row[] = totalcustomerorders($aRow['id']);
            }else {
                $row[] = $aRow[$aColumns1[$i]];
            }
        }
		else  if ($_REQUEST['types'] == 'worktable' || $_REQUEST['types'] == 'worktable1') {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            }  elseif ($aColumns1[$i] == 'date') {
                $row[] = date('d-m-Y', strtotime($aRow[$aColumns1[$i]]));
            } elseif ($aColumns1[$i] == 'work_staff') {
                $row[] = getstaff('staff_name',$aRow['work_staff']);
            }elseif ($aColumns1[$i] == 'work_remark') {
				
if($aRow['work_remark']=='1') {
				
$remark="<button type='button' class='btn' style='background-color:#ff6b68;'>Pending</button>";
					
				}if($aRow['work_remark']=='2') {
					
$remark="<button type='button' class='btn' style='background-color:#32c787;'>Done</button>";
					
				}if($aRow['work_remark']=='3') {
					
$remark="<button type='button' class='btn' style='background-color:#FFEB3B;'>Bad Indemate</button>";
					
				}if($aRow['work_remark']=='4') {
					$remark="<button type='button' class='btn' style='background-color:#000000; color:#fff'>Stop Doing</button>";
					
				}if($aRow['work_remark']=='5') {				
					$remark="<button type='button' class='btn' style='background-color:#2196F3;'>High Interested</button>";
				}
				
		
                $row[] = $remark;
            }else {
                $row[] = $aRow[$aColumns1[$i]];
            }
        }
        else if ($_REQUEST['types'] == 'offersettingtable') {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            } 
			 elseif ($aColumns1[$i] == 'date') {
                $row[] = date('d-M-Y', strtotime($aRow[$aColumns1[$i]]));
            }
			else
			{
				$row[] = $aRow[$aColumns1[$i]];
			}
			
	  }
        else if ($_REQUEST['types'] == 'managerformtable') {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            }  elseif ($aColumns1[$i] == 'date') {
                $row[] = date('d-M-Y', strtotime($aRow[$aColumns1[$i]]));
            }
            elseif($aColumns1[$i] == 'mobileno')
                {
                  $row[] = "000".$aRow[id];
                  $row[] = $aRow[$aColumns1[$i]];
                }
            elseif ($aColumns1[$i] == 'userid') {
                if(getusers('type',$aRow[$aColumns1[$i]])=='supervisor')
                {
                   $row[] = getsupervisor('name',getusers('typeid',$aRow[$aColumns1[$i]])); 
                }
                elseif(getusers('type',$aRow[$aColumns1[$i]])=='manager')
                {
                   $row[] = getmanager('name',getusers('typeid',$aRow[$aColumns1[$i]])); 
                }
                else
                {
                    $row[] = getemployee('name',getusers('typeid',$aRow[$aColumns1[$i]]));  
                }
                
            }else {
                $row[] = $aRow[$aColumns1[$i]];
            }
        }  
        else if ($_REQUEST['types'] == 'vendortable') {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            } elseif ($aColumns1[$i] == 'status') {
                $row[] = $aRow[$aColumns1[$i]] ? "Active" : "Inactive";
            }else {
                $row[] = $aRow[$aColumns1[$i]];
            }
        }
         else if ($_REQUEST['types'] == 'enquirytable') {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            }
            elseif ($aColumns1[$i] == 'date') {
                $row[] = date('d-M-Y', strtotime($aRow[$aColumns1[$i]]));
            }else {
                $row[] = $aRow[$aColumns1[$i]];
            }
        }
         else if ($_REQUEST['types'] == 'nmanagerformtable') {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            }  elseif ($aColumns1[$i] == 'date') {
                $row[] = date('d-M-Y', strtotime($aRow[$aColumns1[$i]]));
            }
            elseif($aColumns1[$i] == 'mobileno')
                {
                  $row[] = "000".$aRow[id];
                  $row[] = $aRow[$aColumns1[$i]];
                }
            elseif ($aColumns1[$i] == 'userid') {
                if(getusers('type',$aRow[$aColumns1[$i]])=='supervisor')
                {
                   $row[] = getsupervisor('name',getusers('typeid',$aRow[$aColumns1[$i]])); 
                }
                elseif(getusers('type',$aRow[$aColumns1[$i]])=='manager')
                {
                   $row[] = getmanager('name',getusers('typeid',$aRow[$aColumns1[$i]])); 
                }
                else
                {
                    $row[] = getemployee('name',getusers('typeid',$aRow[$aColumns1[$i]]));  
                }
                
            }else {
                $row[] = $aRow[$aColumns1[$i]];
            }
        }
        else if ($_REQUEST['types'] == 'formtable') {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            }  elseif ($aColumns1[$i] == 'date') {
                $row[] = date('d-M-Y', strtotime($aRow[$aColumns1[$i]]));
            } elseif($aColumns1[$i] == 'mobileno')
                {
                  $row[] = "000".$aRow[id];
                  $row[] = $aRow[$aColumns1[$i]];
                }elseif ($aColumns1[$i] == 'userid') {
                if(getusers('type',$aRow[$aColumns1[$i]])=='supervisor')
                {
                   $row[] = getsupervisor('name',getusers('typeid',$aRow[$aColumns1[$i]])); 
                }
                elseif(getusers('type',$aRow[$aColumns1[$i]])=='manager')
                {
                   $row[] = getmanager('name',getusers('typeid',$aRow[$aColumns1[$i]])); 
                }
                else
                {
                    $row[] = getemployee('name',getusers('typeid',$aRow[$aColumns1[$i]]));  
                }
                
            }else {
                $row[] = $aRow[$aColumns1[$i]];
            }
        }
        
        else if ($_REQUEST['types'] == 'formtable1') {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            }  elseif ($aColumns1[$i] == 'date') {
                $row[] = date('d-M-Y', strtotime($aRow[$aColumns1[$i]]));
            }elseif($aColumns1[$i] == 'mobileno')
                {
                  $row[] = "000".$aRow[id];
                  $row[] = $aRow[$aColumns1[$i]];
                }elseif ($aColumns1[$i] == 'userid') {

                $row[] = getusers('name',$aRow[$aColumns1[$i]]);
            }else {
                $row[] = $aRow[$aColumns1[$i]];
            }
        }else if ($_REQUEST['types'] == 'districttable') {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            }  elseif ($aColumns1[$i] == 'status') {
                $row[] = $aRow[$aColumns1[$i]] ? "Active" : "Inactive";
            }else {
                $row[] = $aRow[$aColumns1[$i]];
            }
        }else if ($_REQUEST['types'] == 'supervisortable') {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            }  elseif ($aColumns1[$i] == 'status') {
                $row[] = $aRow[$aColumns1[$i]] ? "Active" : "Inactive";
            }else {
                $row[] = $aRow[$aColumns1[$i]];
            }
        }
		else if ($_REQUEST['types'] == 'subcategorytable') {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            }elseif ($aColumns1[$i] == 'order') {
				$orderval = '<select name="order" id="order" class="form-control" onChange="changeorder(this.value,'.$aRow[id].')">';

				$category=pFETCH("SELECT * FROM `subcategory` WHERE `vendor`!=? ORDER BY `order` ASC",getusers('vendor',$_SESSION['GRUID']));
				while ($categorylist = $category->fetch(PDO::FETCH_ASSOC))
				{
					if($aRow[$aColumns1[$i]]==$categorylist['order']) { $sele='selected="selected"'; } else { $sele=''; }
                 $orderval.='<option value="'.$categorylist['order'].'" '. $sele.'>'.$categorylist['order'].'</option>';					
				}		
                $orderval.='</select>';
				
                $row[] = $orderval;
            }   elseif ($aColumns1[$i] == 'category') {
                $row[] = getcategory('category',$aRow[$aColumns1[$i]]);
            }else {
                $row[] = $aRow[$aColumns1[$i]];
            }
        }else if ($_REQUEST['types'] == 'unittable') {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            }elseif ($aColumns1[$i] == 'order') {
				$orderval = '<select name="order" id="order" class="form-control" onChange="changeorder(this.value,'.$aRow[id].')">';

				$category=pFETCH("SELECT * FROM `units` WHERE `id`!=? ORDER BY `order` ASC",0);
				while ($categorylist = $category->fetch(PDO::FETCH_ASSOC))
				{
					if($aRow[$aColumns1[$i]]==$categorylist['order']) { $sele='selected="selected"'; } else { $sele=''; }
                 $orderval.='<option value="'.$categorylist['order'].'" '. $sele.'>'.$categorylist['order'].'</option>';					
				}		
                $orderval.='</select>';
				
                $row[] = $orderval;
            }    else {
                $row[] = $aRow[$aColumns1[$i]];
            }
        }
		
		else if ($_REQUEST['types'] == 'typetable') {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            }elseif ($aColumns1[$i] == 'order') {
				$orderval = '<select name="order" id="order" class="form-control" onChange="changeorder(this.value,'.$aRow[id].')">';

				$category=pFETCH("SELECT * FROM `types` WHERE `id`!=? ORDER BY `order` ASC",0);
				while ($categorylist = $category->fetch(PDO::FETCH_ASSOC))
				{
					if($aRow[$aColumns1[$i]]==$categorylist['order']) { $sele='selected="selected"'; } else { $sele=''; }
                 $orderval.='<option value="'.$categorylist['order'].'" '. $sele.'>'.$categorylist['order'].'</option>';					
				}		
                $orderval.='</select>';
				
                $row[] = $orderval;
            }    else {
                $row[] = $aRow[$aColumns1[$i]];
            }
        }
		else if ($_REQUEST['types'] == 'producttable') {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            } elseif ($aColumns1[$i] == 'category') {
                $row[] = getcategory('category',$aRow[$aColumns1[$i]]);
            }
			 elseif ($aColumns1[$i] == 'subcategory') {
                $row[] = getsubcategory('subcategory',$aRow[$aColumns1[$i]]);
            }
			elseif ($aColumns1[$i] == 'order') {
				$orderval = '<select name="order" id="order" class="form-control" onChange="changeorder(this.value,'.$aRow[id].')">';

				$category=pFETCH("SELECT * FROM `products` WHERE `id`!=? ORDER BY `order` ASC",0);
				while ($categorylist = $category->fetch(PDO::FETCH_ASSOC))
				{
					if($aRow[$aColumns1[$i]]==$categorylist['order']) { $sele='selected="selected"'; } else { $sele=''; }
                 $orderval.='<option value="'.$categorylist['order'].'" '. $sele.'>'.$categorylist['order'].'</option>';					
				}		
                $orderval.='</select>';
				
                $row[] = $orderval;
            }  else {
                $row[] = $aRow[$aColumns1[$i]];
            }
        }
		else if ($_REQUEST['types'] == 'categorytable') {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            }elseif ($aColumns1[$i] == 'order') {
				$orderval = '<select name="order" id="order" class="form-control" onChange="changeorder(this.value,'.$aRow[id].')">';

				$category=pFETCH("SELECT * FROM `category` WHERE `vendor`=? ORDER BY `order` ASC",getusers('vendor',$_SESSION['GRUID']));
				while ($categorylist = $category->fetch(PDO::FETCH_ASSOC))
				{
					if($aRow[$aColumns1[$i]]==$categorylist['order']) { $sele='selected="selected"'; } else { $sele=''; }
                 $orderval.='<option value="'.$categorylist['order'].'" '. $sele.'>'.$categorylist['order'].'</option>';					
				}		
                $orderval.='</select>';
		        $row[] = $orderval;
            }  else {
                $row[] = $aRow[$aColumns1[$i]];
            }
        }
		 else if ($_REQUEST['types'] == 'pendingordertable' || $_REQUEST['types'] == 'activeordertable' || $_REQUEST['types'] == 'completedordertable' || $_REQUEST['types'] == 'cancelledordertable' ) {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            }  elseif ($aColumns1[$i] == 'date') {
                $row[] = date('d-m-Y g:i a',strtotime($aRow[$aColumns1[$i]]));
		 } elseif ($aColumns1[$i] == 'grand_total') {
                $row[] = 'Rs. '.$aRow[$aColumns1[$i]];
		 } elseif ($aColumns1[$i] == 'customer_id') {
                $row[] = getcustomer('name',$aRow[$aColumns1[$i]]);
				$row[] = getcustomer('mobileno',$aRow[$aColumns1[$i]]);
            }else {
                $row[] = $aRow[$aColumns1[$i]];
            }
        }
		
		else if ($_REQUEST['types'] == 'incometable' || $_REQUEST['types'] == 'expensetable1') {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            }   elseif ($aColumns1[$i] == 'income_date') {
                $row[] = date('d-m-Y',strtotime($aRow[$aColumns1[$i]]));
		 } elseif ($aColumns1[$i] == 'particular') {
                $row[] = getparticular('particular',$aRow[$aColumns1[$i]]);
         } elseif ($aColumns1[$i] == 'amount') {
                $row[] = 'Rs.'.$aRow[$aColumns1[$i]];
		 }  elseif ($aColumns1[$i] == 'expense_date') {
                $row[] = date('d-m-Y',strtotime($aRow[$aColumns1[$i]]));
		 }elseif ($aColumns1[$i] == 'userid') {
			 if($aRow['usertype']=='subuser') {
				 $row[] = getstaff('staff_name',$aRow['userid']);
			 }
			 else
			 {
				 $row[] = getusers('name',$_SESSION['GRUID']); 
			 }
		 } else {
                $row[] = $aRow[$aColumns1[$i]];
            }
        }
		
		
		else if ($_REQUEST['types'] == 'stafftable' || $_REQUEST['types'] == 'subadmintable' || $_REQUEST['types'] == 'masteradmintable') {
    if ($aColumns1[$i] == $sIndexColumn) {
        $row[] = $k;
    }  elseif ($aColumns1[$i] == 'date') {
        $row[] = date('d-m-Y',strtotime($aRow[$aColumns1[$i]]));
    } elseif ($aColumns1[$i] == 'status') {
        $row[] = $aRow[$aColumns1[$i]] ? "Active" : "Inactive";
    } else {
        $row[] = $aRow[$aColumns1[$i]];
    }
}

          else if ($_REQUEST['types'] == 'subadminstafftable') {

            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            }  elseif ($aColumns1[$i] == 'date') {
                $row[] = date('d-m-Y',strtotime($aRow[$aColumns1[$i]]));
         } 
         else {
                $row[] = $aRow[$aColumns1[$i]];
            }


          }

        else if ($_REQUEST['types'] == 'assignedordertable') {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            }  elseif ($aColumns1[$i] == 'date') {
                $row[] = date('d-m-Y',strtotime($aRow[$aColumns1[$i]]));
		 } elseif ($aColumns1[$i] == 'customer_id') {
                $row[] = getcustomer('name',$aRow[$aColumns1[$i]]);
		 } elseif ($aColumns1[$i] == 'driver_id') {
                $row[] = getdriver('name',$aRow[$aColumns1[$i]]);
		 }else {
                $row[] = $aRow[$aColumns1[$i]];
            }
        }
         else if ($_REQUEST['types'] == 'jobtable') {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            }  elseif ($aColumns1[$i] == 'status') {
                $row[] = $aRow[$aColumns1[$i]] ? "Active" : "Inactive";
            }else {
                $row[] = $aRow[$aColumns1[$i]];
            }
        }
         else if ($_REQUEST['types'] == 'experiencetable') {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            }  elseif ($aColumns1[$i] == 'status') {
                $row[] = $aRow[$aColumns1[$i]] ? "Active" : "Inactive";
            }else {
                $row[] = $aRow[$aColumns1[$i]];
            }
        }
        else if ($_REQUEST['types'] == 'employeetable') {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            }  elseif ($aColumns1[$i] == 'manager') {
                $row[] = getmanager('name',$aRow[$aColumns1[$i]]);
            } elseif ($aColumns1[$i] == 'status') {
                $row[] = $aRow[$aColumns1[$i]] ? "Active" : "Inactive";
            }else {
                $row[] = $aRow[$aColumns1[$i]];
            }
        }
        else if ($_REQUEST['types'] == 'managertable') {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            } elseif ($aColumns1[$i] == 'supervisor') {
                $row[] = getsupervisor('name',$aRow[$aColumns1[$i]]);
            } elseif ($aColumns1[$i] == 'status') {
                $row[] = $aRow[$aColumns1[$i]] ? "Active" : "Inactive";
            }else {
                $row[] = $aRow[$aColumns1[$i]];
            }
        }
        else if ($_REQUEST['types'] == 'blocktable') {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            } 
            else {
                $row[] = $aRow[$aColumns1[$i]];
            }
        }
   	else {
            if ($aColumns1[$i] == $sIndexColumn) {
                $row[] = $k;
            } elseif ($aColumns1[$i] == 'Status') {
                $row[] = $aRow[$aColumns1[$i]] ? "Active" : "Inactive";
            } elseif ($aColumns1[$i] == 'status') {
                $row[] = $aRow[$aColumns1[$i]] ? "Active" : "Inactive";
            } else {
                $row[] = $aRow[$aColumns1[$i]];
            }
        }
    }

    /* Edit page  change start here */
  
   // Add the Edit, ID Card and Profile links
if (($_REQUEST['types'] == 'worktable1') || ($_REQUEST['types'] == 'pendingordertable') || ($_REQUEST['types'] == 'activeordertable') || ($_REQUEST['types'] == 'completedordertable') || ($_REQUEST['types'] == 'cancelledordertable')  || ($_REQUEST['types'] == 'formtable1') ) {
    $row[] = "<i class='fa fa-eye' onclick='javascript:viewthis(" . $aRow[$sIndexColumn] . ");' style='cursor:pointer;'> </i>";
} else {
    if($_REQUEST['types'] != 'incometable' && $_REQUEST['types'] != 'expensetable1' && $_REQUEST['types'] != 'worktable' && $_REQUEST['types'] != 'worktable1') {
        $row[] = "<i class='fa fa-edit' onclick='javascript:editthis(" . $aRow[$sIndexColumn] . ");' style='cursor:pointer;'> Edit </i>";
        // ID Card and Profile buttons only for staff table
        if ($_REQUEST['types'] == 'stafftable') {
            $row[] = "<button class='btn btn-primary btn-sm' onclick='viewIdCard(" . $aRow[$sIndexColumn] . ")'><i class='fa fa-id-card'></i> ID Card</button>";
            $row[] = "<button class='btn btn-info btn-sm' onclick='viewProfile(" . $aRow[$sIndexColumn] . ")'><i class='fa fa-user'></i> Profile</button>";
        }
    }
}

$row[] = '<input type="checkbox" name="chk[]" id="chk[]" value="' . $aRow[$sIndexColumn] . '" />';

    

    $output['aaData'][] = $row;
    $ij++;
}

echo json_encode($output);
?>
 
