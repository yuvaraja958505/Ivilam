<?php
include('../../config/config.inc.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['date'])) {
    $date = $_POST['date'];
    
    // Get all active staff based on user permissions
    $staffQuery = "SELECT s.id, s.staff_name 
                   FROM staffs s
                   WHERE s.status = 1";
    
    
if ($_SESSION['usertype'] == 'admin') {
    // Get subadmins under this admin
    $subadminQuery = "SELECT id FROM subadmin WHERE masterid = ?";
    $stmt = $db->prepare($subadminQuery);
    $stmt->execute([$_SESSION['usertypeid']]);
    $subadmins = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!empty($subadmins)) {
        // Convert to comma-separated values
        $subadminIds = implode(',', $subadmins);
        $staffQuery .= " AND s.subadmin IN ($subadminIds)";
    } else {
        // If no subadmins found, ensure no results are returned
        $staffQuery .= " AND 1 = 0";
    }

} elseif ($_SESSION['usertype'] == 'subadmin') {
    // Show only staffs under this subadmin
    $staffQuery .= " AND s.subadmin = " . intval($_SESSION['usertypeid']);
}elseif($_SESSION['usertype'] == 'subuser') {
        $staffQuery .= " AND s.id = ".$_SESSION['usertypeid'];
    }
    
    $staffQuery .= " ORDER BY s.staff_name";
    $staffs = $db->query($staffQuery);
    
    // Get attendance data for the selected date
    $attendanceData = [];
    $attendanceQuery = $db->query("SELECT staffid, login, logout FROM attendence WHERE DATE(date) = '".$date."'");
    while ($row = $attendanceQuery->fetch(PDO::FETCH_ASSOC)) {
        $attendanceData[$row['staffid']] = $row;
    }
    
    // Generate HTML for staff list
    echo '<div class="staff-list">';
    while ($staff = $staffs->fetch(PDO::FETCH_ASSOC)) {
        $hasAttendance = isset($attendanceData[$staff['id']]);
        $loginTime = $hasAttendance ? $attendanceData[$staff['id']]['login'] : '09:00';
        $logoutTime = $hasAttendance ? $attendanceData[$staff['id']]['logout'] : '18:00';
        $isDisabled = $hasAttendance ? 'disabled' : '';
        
        echo '<div class="staff-row'.($hasAttendance ? ' has-attendance' : '').'">';
        echo '<input type="checkbox" class="staff-checkbox" name="staff_ids[]" value="'.$staff['id'].'" checked '.$isDisabled.'>';
        echo '<span>'.$staff['staff_name'].'</span>';
        
        echo '<div class="float-right">';
        echo 'In Time: <input type="time" class="form-control time-input" name="in_time['.$staff['id'].']" value="'.$loginTime.'" '.$isDisabled.'>';
        echo ' Out Time: <input type="time" class="form-control time-input" name="out_time['.$staff['id'].']" value="'.$logoutTime.'" '.$isDisabled.'>';
        echo '</div>';
        
        echo '</div>';
    }
    echo '</div>';
}
?>