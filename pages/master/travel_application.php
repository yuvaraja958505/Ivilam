<?php
// Enable error reporting at the top
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    // Include configuration files with error handling
    $configFile = realpath('../../config/config.inc.php');
    $headerFile = realpath('../../require/header.php');
    
    if (!file_exists($configFile)) {
        throw new Exception("Configuration file not found at: " . $configFile);
    }
    if (!file_exists($headerFile)) {
        throw new Exception("Header file not found at: " . $headerFile);
    }
    
    require_once($configFile);
    require_once($headerFile);
    
    // Check if user is logged in
    if (!isset($_SESSION['usertypeid'])) {
        throw new Exception("Access denied - please log in");
    }

    $current_user_id = $_SESSION['usertypeid'];
    $current_user_type = $_SESSION['usertype'] ?? '';
    $isAdminOrSubadmin = ($current_user_type == 'admin' || $current_user_type == 'subadmin');

    // Initialize variables with default values
    $perPage = 10;
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $offset = ($page - 1) * $perPage;

    // Initialize filters with proper sanitization
    $startDateFilter = isset($_GET['start_date']) ? htmlspecialchars($_GET['start_date']) : '';
    $endDateFilter = isset($_GET['end_date']) ? htmlspecialchars($_GET['end_date']) : '';
    $vehicleFilter = isset($_GET['vehicle_filter']) ? (int)$_GET['vehicle_filter'] : 0;
    $driverFilter = isset($_GET['driver_filter']) ? htmlspecialchars($_GET['driver_filter']) : '';
    $autoFilter = isset($_GET['auto_filter']) ? (bool)$_GET['auto_filter'] : true;

    // AUTOMATIC MONTH-TO-DATE FILTER
    $autoFilterEnabled = false;
    if ($autoFilter && empty($startDateFilter) && empty($endDateFilter)) {
        // Set automatic month-to-date filter
        $startDateFilter = date('Y-m-01'); // First day of current month
        $endDateFilter = date('Y-m-d');   // Current date
        $autoFilterEnabled = true;
    }

    // Database function to get vehicles for current user only
    function getVehicles($db, $isAdmin = false, $user_id = 0) {
        try {
            $sql = "SELECT id, vehicle_name, vehicle_number FROM vehicle_master";
            $params = [];
            if (!$isAdmin) {
                $sql .= " WHERE created_by = :user_id";
                $params[':user_id'] = $user_id;
            }
            $sql .= " ORDER BY vehicle_name ASC";
            
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Failed to fetch vehicles: " . $e->getMessage());
        }
    }

    // Get travel applications with filters
    function getTravelApplications($db, $offset, $perPage, $isAdmin = false, $user_id = 0, $startDateFilter = '', $endDateFilter = '', $vehicleFilter = 0, $driverFilter = '') {
        try {
            $sql = "SELECT * FROM travel_application WHERE 1=1";
            $params = [];
            
            if (!$isAdmin) {
                $sql .= " AND created_by = ?";
                $params[] = $user_id;
            }
            
            if (!empty($startDateFilter)) {
                $sql .= " AND date >= ?";
                $params[] = $startDateFilter;
            }
            
            if (!empty($endDateFilter)) {
                $sql .= " AND date <= ?";
                $params[] = $endDateFilter;
            }
            
            if ($vehicleFilter > 0) {
                $sql .= " AND vehicle_id = ?";
                $params[] = $vehicleFilter;
            }
            
            if (!empty($driverFilter)) {
                $sql .= " AND driver_name LIKE ?";
                $params[] = '%' . $driverFilter . '%';
            }
            
            $sql .= " ORDER BY date DESC, id DESC LIMIT ?, ?";
            $params[] = $offset;
            $params[] = $perPage;
            
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Failed to fetch travel applications: " . $e->getMessage());
        }
    }

    // Count travel applications with filters
    function countTravelApplications($db, $isAdmin = false, $user_id = 0, $startDateFilter = '', $endDateFilter = '', $vehicleFilter = 0, $driverFilter = '') {
        try {
            $sql = "SELECT COUNT(*) FROM travel_application WHERE 1=1";
            $params = [];
            
            if (!$isAdmin) {
                $sql .= " AND created_by = ?";
                $params[] = $user_id;
            }
            
            if (!empty($startDateFilter)) {
                $sql .= " AND date >= ?";
                $params[] = $startDateFilter;
            }
            
            if (!empty($endDateFilter)) {
                $sql .= " AND date <= ?";
                $params[] = $endDateFilter;
            }
            
            if ($vehicleFilter > 0) {
                $sql .= " AND vehicle_id = ?";
                $params[] = $vehicleFilter;
            }
            
            if (!empty($driverFilter)) {
                $sql .= " AND driver_name LIKE ?";
                $params[] = '%' . $driverFilter . '%';
            }
            
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            throw new Exception("Failed to count travel applications: " . $e->getMessage());
        }
    }

    // Get total amount for filtered records
    function getTotalAmount($db, $isAdmin = false, $user_id = 0, $startDateFilter = '', $endDateFilter = '', $vehicleFilter = 0, $driverFilter = '') {
        try {
            $sql = "SELECT COALESCE(SUM(amount), 0) FROM travel_application WHERE 1=1";
            $params = [];
            
            if (!$isAdmin) {
                $sql .= " AND created_by = ?";
                $params[] = $user_id;
            }
            
            if (!empty($startDateFilter)) {
                $sql .= " AND date >= ?";
                $params[] = $startDateFilter;
            }
            
            if (!empty($endDateFilter)) {
                $sql .= " AND date <= ?";
                $params[] = $endDateFilter;
            }
            
            if ($vehicleFilter > 0) {
                $sql .= " AND vehicle_id = ?";
                $params[] = $vehicleFilter;
            }
            
            if (!empty($driverFilter)) {
                $sql .= " AND driver_name LIKE ?";
                $params[] = '%' . $driverFilter . '%';
            }
            
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            throw new Exception("Failed to calculate total amount: " . $e->getMessage());
        }
    }

    // Get total kilometers for filtered records
    function getTotalKilometers($db, $isAdmin = false, $user_id = 0, $startDateFilter = '', $endDateFilter = '', $vehicleFilter = 0, $driverFilter = '') {
        try {
            $sql = "SELECT COALESCE(SUM(end_km - start_km), 0) FROM travel_application 
                   WHERE 1=1 AND start_km IS NOT NULL AND end_km IS NOT NULL";
            $params = [];
            
            if (!$isAdmin) {
                $sql .= " AND created_by = ?";
                $params[] = $user_id;
            }
            
            if (!empty($startDateFilter)) {
                $sql .= " AND date >= ?";
                $params[] = $startDateFilter;
            }
            
            if (!empty($endDateFilter)) {
                $sql .= " AND date <= ?";
                $params[] = $endDateFilter;
            }
            
            if ($vehicleFilter > 0) {
                $sql .= " AND vehicle_id = ?";
                $params[] = $vehicleFilter;
            }
            
            if (!empty($driverFilter)) {
                $sql .= " AND driver_name LIKE ?";
                $params[] = '%' . $driverFilter . '%';
            }
            
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            throw new Exception("Failed to calculate total kilometers: " . $e->getMessage());
        }
    }

    // Get total time for filtered records (in seconds)
    function getTotalTimeInSeconds($db, $isAdmin = false, $user_id = 0, $startDateFilter = '', $endDateFilter = '', $vehicleFilter = 0, $driverFilter = '') {
        try {
            $sql = "SELECT start_time, end_time FROM travel_application 
                   WHERE 1=1 AND start_time IS NOT NULL AND end_time IS NOT NULL";
            $params = [];
            
            if (!$isAdmin) {
                $sql .= " AND created_by = ?";
                $params[] = $user_id;
            }
            
            if (!empty($startDateFilter)) {
                $sql .= " AND date >= ?";
                $params[] = $startDateFilter;
            }
            
            if (!empty($endDateFilter)) {
                $sql .= " AND date <= ?";
                $params[] = $endDateFilter;
            }
            
            if ($vehicleFilter > 0) {
                $sql .= " AND vehicle_id = ?";
                $params[] = $vehicleFilter;
            }
            
            if (!empty($driverFilter)) {
                $sql .= " AND driver_name LIKE ?";
                $params[] = '%' . $driverFilter . '%';
            }
            
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $totalSeconds = 0;
            foreach ($records as $record) {
                try {
                    $startTime = new DateTime($record['start_time']);
                    $endTime = new DateTime($record['end_time']);
                    
                    if ($startTime > $endTime) {
                        $endTime->modify('+1 day');
                    }
                    
                    $interval = $startTime->diff($endTime);
                    $totalSeconds += $interval->h * 3600 + $interval->i * 60 + $interval->s;
                } catch (Exception $e) {
                    // Skip invalid time records
                    continue;
                }
            }
            
            return $totalSeconds;
        } catch (PDOException $e) {
            throw new Exception("Failed to calculate total time: " . $e->getMessage());
        }
    }

    // Helper function to format seconds to HH:MM:SS
    function formatSecondsToTime($seconds) {
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $seconds = $seconds % 60;
        
        return sprintf("%02d:%02d:%02d", $hours, $minutes, $seconds);
    }

    // Get unique driver names for filter dropdown
    function getDriverNames($db, $isAdmin = false, $user_id = 0) {
        try {
            $sql = "SELECT DISTINCT driver_name FROM travel_application 
                                 WHERE driver_name IS NOT NULL AND driver_name != ''";
            
            if (!$isAdmin) {
                $sql .= " AND created_by = ?";
                $stmt = $db->prepare($sql . " ORDER BY driver_name ASC");
                $stmt->execute([$user_id]);
            } else {
                $stmt = $db->prepare($sql . " ORDER BY driver_name ASC");
                $stmt->execute();
            }
            return $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
        } catch (PDOException $e) {
            throw new Exception("Failed to fetch driver names: " . $e->getMessage());
        }
    }

    // Get application by ID for current user only
    function getApplicationById($db, $id, $isAdmin = false, $user_id = 0) {
        try {
            $sql = "SELECT * FROM travel_application WHERE id = ?";
            if (!$isAdmin) {
                $sql .= " AND created_by = ?";
                $stmt = $db->prepare($sql);
                $stmt->execute([$id, $user_id]);
            } else {
                $stmt = $db->prepare($sql);
                $stmt->execute([$id]);
            }
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$result) {
                throw new Exception("Record not found or access denied");
            }
            return $result;
        } catch (PDOException $e) {
            throw new Exception("Failed to fetch application: " . $e->getMessage());
        }
    }

    // Calculate total hours between two times
    function calculateTotalHours($start, $end) {
        if (empty($start) || empty($end)) return 'N/A';
        
        try {
            $startTime = new DateTime($start);
            $endTime = new DateTime($end);
            
            if ($startTime > $endTime) {
                $endTime->modify('+1 day');
            }
            
            $interval = $startTime->diff($endTime);
            return $interval->format('%H:%I');
        } catch (Exception $e) {
            return 'Error';
        }
    }

    // Generate unique form link
    function generateFormLink($baseUrl, $userId) {
        $token = bin2hex(random_bytes(16));
        $expiry = date('Y-m-d H:i:s', strtotime('+7 days'));
        
        return [
            'token' => $token,
            'link' => $baseUrl . 'public_form.php?token=' . $token,
            'expiry' => $expiry
        ];
    }

    // Save form link to database
    function saveFormLink($db, $userId, $token, $expiry) {
        try {
            $stmt = $db->prepare("INSERT INTO form_links (user_id, token, expiry_date, created_at) 
                                 VALUES (?, ?, ?, NOW())");
            return $stmt->execute([$userId, $token, $expiry]);
        } catch (PDOException $e) {
            throw new Exception("Failed to save form link: " . $e->getMessage());
        }
    }

    // Process Excel export with totals
    if (isset($_GET['export'])) {
        try {
            // Get all filtered records without pagination
            $exportData = getTravelApplications($db, 0, PHP_INT_MAX, $isAdminOrSubadmin, $current_user_id, 
                $startDateFilter, $endDateFilter, $vehicleFilter, $driverFilter);
            
            // Get vehicles for mapping IDs to names
            $exportVehicles = getVehicles($db, $isAdminOrSubadmin, $current_user_id);
            $exportVehicleMap = [];
            foreach ($exportVehicles as $v) {
                $exportVehicleMap[$v['id']] = htmlspecialchars($v['vehicle_name'] . ' - ' . $v['vehicle_number']);
            }
            
            // Calculate totals for export
            $exportTotalAmount = 0;
            $exportTotalKilometers = 0;
            $exportTotalTimeSeconds = 0;
            
            foreach ($exportData as $row) {
                // Sum amounts
                if (!empty($row['amount'])) {
                    $exportTotalAmount += $row['amount'];
                }
                
                // Sum kilometers
                if (!empty($row['start_km']) && !empty($row['end_km'])) {
                    $exportTotalKilometers += ($row['end_km'] - $row['start_km']);
                }
                
                // Sum time
                if (!empty($row['start_time']) && !empty($row['end_time'])) {
                    try {
                        $startTime = new DateTime($row['start_time']);
                        $endTime = new DateTime($row['end_time']);
                        
                        if ($startTime > $endTime) {
                            $endTime->modify('+1 day');
                        }
                        
                        $interval = $startTime->diff($endTime);
                        $exportTotalTimeSeconds += $interval->h * 3600 + $interval->i * 60 + $interval->s;
                    } catch (Exception $e) {
                        // Skip invalid time records
                    }
                }
            }
            
            // Format total time
            $exportTotalTimeFormatted = formatSecondsToTime($exportTotalTimeSeconds);
            
            // Clear any previous output
            while (ob_get_level()) {
                ob_end_clean();
            }
            
            // Set headers for Excel download
            header('Content-Type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename="travel_applications_'.date('Ymd_His').'.xls"');
            header('Pragma: no-cache');
            header('Expires: 0');
            
            // Start output
            echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">
                <head>
                    <!--[if gte mso 9]>
                    <xml>
                        <x:ExcelWorkbook>
                            <x:ExcelWorksheets>
                                <x:ExcelWorksheet>
                                    <x:Name>Travel Applications</x:Name>
                                    <x:WorksheetOptions>
                                        <x:DisplayGridlines/>
                                    </x:WorksheetOptions>
                                </x:ExcelWorksheet>
                            </x:ExcelWorksheets>
                        </x:ExcelWorkbook>
                    </xml>
                    <![endif]-->
                    <meta http-equiv="content-type" content="text/plain; charset=UTF-8"/>
                </head>
                <body>';
            
            echo "<table border='1'>";
            echo "<tr>
                    <th>#</th>
                    <th>Date</th>
                    <th>Vehicle</th>
                    <th>Start KM</th>
                    <th>End KM</th>
                    <th>Total KM</th>
                    <th>Start Time</th>
                    <th>End Time</th>
                    <th>Total Hours</th>
                    <th>Driver Name</th>
                    <th>Driver Mobile</th>
                    <th>Purpose</th>
                    <th>Expense</th>
                    <th>Amount</th>
                    <th>Remarks</th>
                  </tr>";
            
            // Display data rows
            foreach ($exportData as $i => $row) {
                $totalKm = (!empty($row['start_km']) && !empty($row['end_km'])) ? ($row['end_km'] - $row['start_km']) : 'N/A';
                $totalHours = calculateTotalHours($row['start_time'], $row['end_time']);
                $vehicleName = isset($exportVehicleMap[$row['vehicle_id']]) ? $exportVehicleMap[$row['vehicle_id']] : 'N/A';
                
                echo "<tr>
                        <td>".($i+1)."</td>
                        <td>{$row['date']}</td>
                        <td>{$vehicleName}</td>
                        <td>{$row['start_km']}</td>
                        <td>{$row['end_km']}</td>
                        <td>{$totalKm}</td>
                        <td>{$row['start_time']}</td>
                        <td>{$row['end_time']}</td>
                        <td>{$totalHours}</td>
                        <td>{$row['driver_name']}</td>
                        <td>{$row['driver_mobile']}</td>
                        <td>{$row['purpose']}</td>
                        <td>{$row['expense']}</td>
                        <td>".number_format($row['amount'], 2)."</td>
                        <td>{$row['remark']}</td>
                      </tr>";
            }
            
            // Add totals row
            echo "<tr style='font-weight:bold;background-color:#f2f2f2;'>
                    <td colspan='5' style='text-align:right;'>TOTALS:</td>
                    <td>{$exportTotalKilometers} km</td>
                    <td colspan='2'></td>
                    <td>{$exportTotalTimeFormatted}</td>
                    <td colspan='3'></td>
                    <td>".number_format($exportTotalAmount, 2)."</td>
                    <td></td>
                  </tr>";
            
            echo "</table>";
            echo "</body></html>";
            exit;
            
        } catch (Exception $e) {
            $_SESSION['message'] = ['type' => 'danger', 'text' => 'Export error: ' . $e->getMessage()];
            header("Location: travel_application.htm");
            exit;
        }
    }

    // Process Send Link action
    if (isset($_GET['send_link'])) {
        try {
            // Generate unique token and link
            $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . dirname($_SERVER['PHP_SELF']) . "/";
            $linkData = generateFormLink($baseUrl, $current_user_id);
            
            // Save link to database
            saveFormLink($db, $current_user_id, $linkData['token'], $linkData['expiry']);
            
            // Create WhatsApp message
            $whatsappMessage = "Hello! Please submit your travel application using this link:\n\n" . 
                              $linkData['link'] . "\n\n" .
                              "This link is valid until: " . date('M d, Y h:i A', strtotime($linkData['expiry'])) . "\n\n" .
                              "Thank you!";
            
            // URL encode the message for WhatsApp
            $whatsappUrl = "https://wa.me/?text=" . urlencode($whatsappMessage);
            
            // Redirect to WhatsApp
            header("Location: $whatsappUrl");
            exit;
            
        } catch (Exception $e) {
            $_SESSION['message'] = ['type' => 'danger', 'text' => 'Failed to generate link: ' . $e->getMessage()];
            header("Location: travel_application.htm");
            exit;
        }
    }

    // Process actions
    try {
        // Delete action - only allowed for user's own records
        if (isset($_GET['delete'])) {
            $id = (int)$_GET['delete'];
            $sql = "DELETE FROM travel_application WHERE id = ?";
            if (!$isAdminOrSubadmin) {
                $sql .= " AND created_by = ?";
                $stmt = $db->prepare($sql);
                $stmt->execute([$id, $current_user_id]);
            } else {
                $stmt = $db->prepare($sql);
                $stmt->execute([$id]);
            }
            
            if ($stmt->rowCount() > 0) {
                $_SESSION['message'] = ['type' => 'success', 'text' => 'Record deleted successfully'];
            } else {
                $_SESSION['message'] = ['type' => 'danger', 'text' => 'Record not found or access denied'];
            }
            
            header("Location: travel_application.htm?page=$page&auto_filter=" . ($autoFilter ? '1' : '0'));
            exit;
        }

        // Form submission
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Validate and sanitize input data
            $data = [
                'date' => isset($_POST['date']) ? htmlspecialchars($_POST['date']) : '',
                'vehicle_id' => isset($_POST['vehicle_id']) ? (int)$_POST['vehicle_id'] : 0,
                'start_km' => !empty($_POST['start_km']) ? (int)$_POST['start_km'] : null,
                'end_km' => !empty($_POST['end_km']) ? (int)$_POST['end_km'] : null,
                'start_time' => isset($_POST['start_time']) ? htmlspecialchars($_POST['start_time']) : null,
                'end_time' => isset($_POST['end_time']) ? htmlspecialchars($_POST['end_time']) : null,
                'expense' => isset($_POST['expense']) ? htmlspecialchars($_POST['expense']) : null,
                'amount' => !empty($_POST['amount']) ? (float)$_POST['amount'] : null,
                'driver_name' => isset($_POST['driver_name']) ? htmlspecialchars($_POST['driver_name']) : null,
                'driver_mobile' => isset($_POST['driver_mobile']) ? htmlspecialchars($_POST['driver_mobile']) : null,
                'purpose' => isset($_POST['purpose']) ? htmlspecialchars($_POST['purpose']) : null,
                'remark' => isset($_POST['remark']) ? htmlspecialchars($_POST['remark']) : null,
                'created_by' => $current_user_id
            ];

            // Validate required fields
            if (empty($data['date']) || empty($data['vehicle_id'])) {
                throw new Exception("Date and Vehicle are required fields");
            }

            if (!empty($_POST['id'])) {
                // Update existing record - only if user owns it
                $sql = "UPDATE travel_application SET 
                    date = :date, vehicle_id = :vehicle_id, start_km = :start_km, 
                    end_km = :end_km, start_time = :start_time, end_time = :end_time, 
                    expense = :expense, amount = :amount, driver_name = :driver_name, 
                    driver_mobile = :driver_mobile, purpose = :purpose, remark = :remark 
                    WHERE id = :id";
                
                if (!$isAdminOrSubadmin) {
                    $sql .= " AND created_by = :current_user_id";
                    $data['current_user_id'] = $current_user_id;
                }
                
                $stmt = $db->prepare($sql);
                $data['id'] = (int)$_POST['id'];
                unset($data['created_by']); // Don't overwrite created_by on update
                $stmt->execute($data);
                
                if ($stmt->rowCount() > 0) {
                    $_SESSION['message'] = ['type' => 'success', 'text' => 'Record updated successfully'];
                } else {
                    $_SESSION['message'] = ['type' => 'danger', 'text' => 'Record not found or access denied'];
                }
            } else {
                // Insert new record
                $stmt = $db->prepare("INSERT INTO travel_application 
                    (date, vehicle_id, start_km, end_km, start_time, end_time, 
                    expense, amount, driver_name, driver_mobile, purpose, remark, created_by) 
                    VALUES 
                    (:date, :vehicle_id, :start_km, :end_km, :start_time, :end_time, 
                    :expense, :amount, :driver_name, :driver_mobile, :purpose, :remark, :created_by)");
                
                $stmt->execute($data);
                $_SESSION['message'] = ['type' => 'success', 'text' => 'Record added successfully'];
            }
            
            header("Location: travel_application.htm?page=$page&auto_filter=" . ($autoFilter ? '1' : '0'));
            exit;
        }
    } catch (Exception $e) {
        $_SESSION['message'] = ['type' => 'danger', 'text' => 'Error: ' . $e->getMessage()];
        header("Location: travel_application.htm?page=$page&auto_filter=" . ($autoFilter ? '1' : '0'));
        exit;
    }

    // Get data for display
    try {
        $vehicles = getVehicles($db, $isAdminOrSubadmin, $current_user_id);
        $drivers = getDriverNames($db, $isAdminOrSubadmin, $current_user_id);
        $totalRecords = countTravelApplications($db, $isAdminOrSubadmin, $current_user_id, $startDateFilter, $endDateFilter, $vehicleFilter, $driverFilter);
        $totalAmount = getTotalAmount($db, $isAdminOrSubadmin, $current_user_id, $startDateFilter, $endDateFilter, $vehicleFilter, $driverFilter);
        $totalKilometers = getTotalKilometers($db, $isAdminOrSubadmin, $current_user_id, $startDateFilter, $endDateFilter, $vehicleFilter, $driverFilter);
        $totalTimeSeconds = getTotalTimeInSeconds($db, $isAdminOrSubadmin, $current_user_id, $startDateFilter, $endDateFilter, $vehicleFilter, $driverFilter);
        $totalTimeFormatted = formatSecondsToTime($totalTimeSeconds);
        $totalPages = ceil($totalRecords / $perPage);
        $applications = getTravelApplications($db, $offset, $perPage, $isAdminOrSubadmin, $current_user_id, $startDateFilter, $endDateFilter, $vehicleFilter, $driverFilter);

        // Create vehicle map for display
        $vehicleMap = [];
        foreach ($vehicles as $v) {
            $vehicleMap[$v['id']] = htmlspecialchars($v['vehicle_name'] . ' - ' . $v['vehicle_number']);
        }

        // Edit mode - initialize with empty data
        $editData = [
            'id' => '', 'date' => '', 'vehicle_id' => '', 'start_km' => '', 
            'end_km' => '', 'start_time' => '', 'end_time' => '', 'expense' => '', 
            'amount' => '', 'driver_name' => '', 'driver_mobile' => '', 
            'purpose' => '', 'remark' => ''
        ];

        if (isset($_GET['edit'])) {
            $editData = getApplicationById($db, (int)$_GET['edit'], $isAdminOrSubadmin, $current_user_id);
        }
    } catch (Exception $e) {
        die("Error loading data: " . $e->getMessage());
    }

} catch (Exception $e) {
    die("System error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Travel Application Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .required:after {
            content: " *";
            color: red;
        }
        .table-responsive {
            overflow-x: auto;
        }
        .badge-page-info {
            font-size: 0.9rem;
        }
        .pagination {
            margin-top: 20px;
        }
        .table th, .table td {
            vertical-align: middle;
        }
        .km-column, .time-column {
            white-space: nowrap;
        }
        .total-amount {
            background-color: #f8f9fa;
            font-weight: bold;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
        }
        .filter-section {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .alert {
            transition: opacity 0.5s;
        }
        .auto-filter-info {
            background-color: #e7f3ff;
            border-left: 4px solid #0d6efd;
        }
        .form-check-input:checked {
            background-color: #0d6efd;
            border-color: #0d6efd;
        }
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .form-card {
            display: <?= isset($_GET['edit']) || (isset($_GET['show_form']) && $_GET['show_form'] == '1') ? 'block' : 'none' ?>;
        }
        .collapsed {
            display: none;
        }
    </style>
</head>
<body>
    <div class="content-page">
        <div class="content container-fluid">
            <div class="row mt-4">
                <div class="col-md-10 offset-md-1">
                    <!-- Message Display -->
                    <?php if (isset($_SESSION['message'])): ?>
                        <div class="alert alert-<?= $_SESSION['message']['type'] ?>">
                            <?= $_SESSION['message']['text'] ?>
                        </div>
                        <?php unset($_SESSION['message']); ?>
                    <?php endif; ?>

                    <!-- Auto Filter Info -->
                    <?php if ($autoFilterEnabled): ?>
                        <div class="alert alert-info auto-filter-info d-flex justify-content-between align-items-center">
                            <div>
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Auto Filter Active:</strong> Showing records from 
                                <strong><?= date('M j', strtotime($startDateFilter)) ?></strong> to 
                                <strong><?= date('M j, Y', strtotime($endDateFilter)) ?></strong>
                            </div>
                            <a href="travel_application.htm?auto_filter=0" class="btn btn-sm btn-outline-primary">
                                Show All Records
                            </a>
                        </div>
                    <?php endif; ?>

                    <!-- Action Buttons -->
                    <div class="action-buttons">
                        <a href="?show_form=1&auto_filter=<?= $autoFilter ? '1' : '0' ?>" class="btn btn-primary" id="addBtn">
                            <i class="fas fa-plus me-1"></i> Add Travel Application
                        </a>
                        <a href="?send_link=1&auto_filter=<?= $autoFilter ? '1' : '0' ?>" class="btn btn-success">
                            <i class="fab fa-whatsapp me-1"></i> Send Link in WhatsApp
                        </a>
                    </div>

                    <!-- Form Card -->
                    <div class="card shadow-sm mb-4 form-card" id="formCard">
                        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><?= $editData['id'] ? 'Edit' : 'Add' ?> Travel Application</h5>
                            <a href="?auto_filter=<?= $autoFilter ? '1' : '0' ?>" class="btn btn-sm btn-light">
                                <i class="fas fa-times"></i>
                            </a>
                        </div>
                        <div class="card-body">
                            <form method="POST" id="travelForm">
                                <input type="hidden" name="id" value="<?= htmlspecialchars($editData['id']) ?>">
                                
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label required">Date</label>
                                        <input type="date" name="date" class="form-control" 
                                               value="<?= htmlspecialchars($editData['date']) ?>" required>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label required">Vehicle</label>
                                        <select name="vehicle_id" class="form-select" required>
                                            <option value="">Select Vehicle</option>
                                            <?php foreach ($vehicles as $v): ?>
                                                <option value="<?= $v['id'] ?>" 
                                                    <?= ($editData['vehicle_id'] == $v['id']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($v['vehicle_name']) ?> - <?= htmlspecialchars($v['vehicle_number']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Start KM</label>
                                        <input type="number" name="start_km" class="form-control" 
                                               value="<?= htmlspecialchars($editData['start_km']) ?>">
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">End KM</label>
                                        <input type="number" name="end_km" class="form-control" 
                                               value="<?= htmlspecialchars($editData['end_km']) ?>">
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Start Time</label>
                                        <input type="time" name="start_time" class="form-control" 
                                               value="<?= htmlspecialchars($editData['start_time']) ?>">
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">End Time</label>
                                        <input type="time" name="end_time" class="form-control" 
                                               value="<?= htmlspecialchars($editData['end_time']) ?>">
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Expense</label>
                                        <input type="text" name="expense" class="form-control" 
                                               value="<?= htmlspecialchars($editData['expense']) ?>">
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Amount (₹)</label>
                                        <input type="number" step="0.01" name="amount" class="form-control" 
                                               value="<?= htmlspecialchars($editData['amount']) ?>">
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Driver Name</label>
                                        <input type="text" name="driver_name" class="form-control" 
                                               value="<?= htmlspecialchars($editData['driver_name']) ?>">
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Driver Mobile</label>
                                        <input type="text" name="driver_mobile" class="form-control" 
                                               value="<?= htmlspecialchars($editData['driver_mobile']) ?>">
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Purpose of Journey</label>
                                        <textarea name="purpose" class="form-control" rows="2"><?= htmlspecialchars($editData['purpose']) ?></textarea>
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Remarks</label>
                                        <textarea name="remark" class="form-control" rows="2"><?= htmlspecialchars($editData['remark']) ?></textarea>
                                    </div>
                                </div>
                                
                                <div class="text-end mt-3">
                                    <button type="submit" class="btn btn-success">
                                        <i class="fas fa-save me-1"></i> <?= $editData['id'] ? 'Update' : 'Save' ?>
                                    </button>
                                    <a href="?auto_filter=<?= $autoFilter ? '1' : '0' ?>" class="btn btn-outline-secondary">
                                        <i class="fas fa-times me-1"></i> Cancel
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Applications Table -->
                    <div class="card shadow-sm">
                        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">My Travel Applications</h5>
                            <span class="badge bg-light text-dark badge-page-info">
                                Page <?= $page ?> of <?= $totalPages ?> (<?= $totalRecords ?> records)
                            </span>
                        </div>
                        <div class="card-body">
                            
                            <!-- Filter Form -->
                            <div class="filter-section">
                                <!-- Auto Filter Toggle -->
                                <div class="row mb-3">
                                    <div class="col-md-12">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="autoFilterToggle" name="auto_filter" value="1" 
                                                <?= $autoFilter ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="autoFilterToggle">
                                                <strong>Auto Filter: Current Month (<?= date('F Y') ?>)</strong>
                                                <?php if ($autoFilterEnabled): ?>
                                                    <span class="badge bg-success ms-2">Active</span>
                                                <?php endif; ?>
                                            </label>
                                        </div>
                                        <?php if ($autoFilterEnabled): ?>
                                            <small class="text-muted">Automatically showing records from <?= date('M j', strtotime($startDateFilter)) ?> to <?= date('M j, Y', strtotime($endDateFilter)) ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <form method="GET" class="row g-2 align-items-end" id="filterForm">
                                    <input type="hidden" name="page" value="1">
                                    <input type="hidden" name="auto_filter" value="<?= $autoFilter ? '1' : '0' ?>" id="autoFilterHidden">
                                    
                                    <div class="col-md-3">
                                        <label for="start_date" class="form-label">From Date</label>
                                        <input type="date" name="start_date" id="start_date" class="form-control" 
                                               value="<?= htmlspecialchars($startDateFilter) ?>" 
                                               <?= $autoFilterEnabled ? 'readonly' : '' ?>>
                                    </div>
                                    
                                    <div class="col-md-3">
                                        <label for="end_date" class="form-label">To Date</label>
                                        <input type="date" name="end_date" id="end_date" class="form-control" 
                                               value="<?= htmlspecialchars($endDateFilter) ?>" 
                                               <?= $autoFilterEnabled ? 'readonly' : '' ?>>
                                    </div>
                                    
                                    <div class="col-md-2">
                                        <label for="vehicle_filter" class="form-label">Vehicle</label>
                                        <select name="vehicle_filter" id="vehicle_filter" class="form-select">
                                            <option value="0">All Vehicles</option>
                                            <?php foreach ($vehicles as $v): ?>
                                                <option value="<?= $v['id'] ?>" 
                                                    <?= ($vehicleFilter == $v['id']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($v['vehicle_name']) ?> - <?= htmlspecialchars($v['vehicle_number']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-2">
                                        <label for="driver_filter" class="form-label">Driver</label>
                                        <select name="driver_filter" id="driver_filter" class="form-select">
                                            <option value="">All Drivers</option>
                                            <?php foreach ($drivers as $driver): ?>
                                                <option value="<?= htmlspecialchars($driver) ?>" 
                                                    <?= ($driverFilter == $driver) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($driver) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-2 d-flex align-items-end">
                                        <button type="submit" class="btn btn-primary me-2">
                                            <i class="fas fa-filter me-1"></i> Filter
                                        </button>
                                        <a href="travel_application.htm?auto_filter=<?= $autoFilter ? '1' : '0' ?>" class="btn btn-outline-secondary">
                                            <i class="fas fa-times me-1"></i> Reset
                                        </a>
                                    </div>
                                </form>
                            </div>
                            
                            <!-- Export Button -->
                            <div class="mb-3 text-end">
                                <a href="?export=1&start_date=<?= urlencode($startDateFilter) ?>&end_date=<?= urlencode($endDateFilter) ?>&vehicle_filter=<?= $vehicleFilter ?>&driver_filter=<?= urlencode($driverFilter) ?>&auto_filter=<?= $autoFilter ? '1' : '0' ?>" 
                                   class="btn btn-success">
                                    <i class="fas fa-file-excel me-1"></i> Export to Excel
                                </a>
                            </div>
                            
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th rowspan="2" class="text-center" width="50">#</th>
                                            <th rowspan="2" class="text-center">Date</th>
                                            <th rowspan="2" class="text-center">Vehicle</th>
                                            <th colspan="3" class="text-center">Kilometer<br>Total: <?= $totalKilometers ?> km</th>
                                            <th colspan="3" class="text-center">Time<br>Total: <?= $totalTimeFormatted ?></th>
                                            <th rowspan="2" class="text-center">Driver</th>
                                            <th rowspan="2" class="text-center">Purpose</th>
                                            <th rowspan="2" class="text-center">Amount<br>₹<?= number_format($totalAmount, 2) ?></th>
                                            <th rowspan="2" class="text-center"width="100">Actions</th>
                                        </tr>
                                        <tr>
                                            <th class="text-center km-column">Start</th>
                                            <th class="text-center km-column">End</th>
                                            <th class="text-center km-column">Total</th>
                                            <th class="text-center time-column">Start</th>
                                            <th class="text-center time-column">End</th>
                                            <th class="text-center time-column">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($applications)): ?>
                                            <?php foreach ($applications as $i => $app): ?>
                                                <tr>
                                                    <td><?= $offset + $i + 1 ?></td>
                                                    <td><?= htmlspecialchars($app['date']) ?></td>
                                                    <td><?= $vehicleMap[$app['vehicle_id']] ?? 'N/A' ?></td>
                                                    
                                                    <!-- Kilometer Columns -->
                                                    <td class="km-column"><?= $app['start_km'] ?? 'N/A' ?></td>
                                                    <td class="km-column"><?= $app['end_km'] ?? 'N/A' ?></td>
                                                    <td class="km-column">
                                                        <?php 
                                                        if (!empty($app['start_km']) && !empty($app['end_km'])) {
                                                            echo ($app['end_km'] - $app['start_km']);
                                                        } else {
                                                            echo 'N/A';
                                                        }
                                                        ?>
                                                    </td>
                                                    
                                                    <!-- Time Columns -->
                                                    <td class="time-column"><?= $app['start_time'] ?? 'N/A' ?></td>
                                                    <td class="time-column"><?= $app['end_time'] ?? 'N/A' ?></td>
                                                    <td class="time-column"><?= calculateTotalHours($app['start_time'], $app['end_time']) ?></td>
                                                    
                                                    <td>
                                                        <?= $app['driver_name'] ? htmlspecialchars($app['driver_name']) : 'N/A' ?>
                                                        <?php if ($app['driver_mobile']): ?>
                                                            <br><small><?= htmlspecialchars($app['driver_mobile']) ?></small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?= $app['purpose'] ? htmlspecialchars(substr($app['purpose'], 0, 20)) . (strlen($app['purpose']) > 20 ? '...' : '') : 'N/A' ?></td>
                                                    <td>₹<?= $app['amount'] ? number_format($app['amount'], 2) : '0.00' ?></td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm">
                                                            <a href="?edit=<?= $app['id'] ?>&page=<?= $page ?>&auto_filter=<?= $autoFilter ? '1' : '0' ?>" class="btn btn-primary" title="Edit">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                            <a href="?delete=<?= $app['id'] ?>&page=<?= $page ?>&auto_filter=<?= $autoFilter ? '1' : '0' ?>" class="btn btn-danger" title="Delete"
                                                               onclick="return confirm('Are you sure you want to delete this record?')">
                                                                <i class="fas fa-trash"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="14" class="text-center text-muted py-3">No travel applications found.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Pagination -->
                            <?php if ($totalPages > 1): ?>
                                <div class="d-flex justify-content-center">
                                    <nav aria-label="Page navigation">
                                        <ul class="pagination">
                                            <?php if ($page > 1): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?page=1&start_date=<?= urlencode($startDateFilter) ?>&end_date=<?= urlencode($endDateFilter) ?>&vehicle_filter=<?= $vehicleFilter ?>&driver_filter=<?= urlencode($driverFilter) ?>&auto_filter=<?= $autoFilter ? '1' : '0' ?>" aria-label="First">
                                                        <i class="fas fa-angle-double-left"></i>
                                                    </a>
                                                </li>
                                                <li class="page-item">
                                                    <a class="page-link" href="?page=<?= $page - 1 ?>&start_date=<?= urlencode($startDateFilter) ?>&end_date=<?= urlencode($endDateFilter) ?>&vehicle_filter=<?= $vehicleFilter ?>&driver_filter=<?= urlencode($driverFilter) ?>&auto_filter=<?= $autoFilter ? '1' : '0' ?>" aria-label="Previous">
                                                        <i class="fas fa-angle-left"></i>
                                                    </a>
                                                </li>
                                            <?php endif; ?>
                                            
                                            <?php 
                                            // Show page numbers
                                            $startPage = max(1, $page - 2);
                                            $endPage = min($totalPages, $page + 2);
                                            
                                            for ($i = $startPage; $i <= $endPage; $i++): ?>
                                                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                                    <a class="page-link" href="?page=<?= $i ?>&start_date=<?= urlencode($startDateFilter) ?>&end_date=<?= urlencode($endDateFilter) ?>&vehicle_filter=<?= $vehicleFilter ?>&driver_filter=<?= urlencode($driverFilter) ?>&auto_filter=<?= $autoFilter ? '1' : '0' ?>">
                                                        <?= $i ?>
                                                    </a>
                                                </li>
                                            <?php endfor; ?>
                                            
                                            <?php if ($page < $totalPages): ?>
                                                <li class="page-item">
                                                    <a class="page-link" href="?page=<?= $page + 1 ?>&start_date=<?= urlencode($startDateFilter) ?>&end_date=<?= urlencode($endDateFilter) ?>&vehicle_filter=<?= $vehicleFilter ?>&driver_filter=<?= urlencode($driverFilter) ?>&auto_filter=<?= $autoFilter ? '1' : '0' ?>" aria-label="Next">
                                                        <i class="fas fa-angle-right"></i>
                                                    </a>
                                                </li>
                                                <li class="page-item">
                                                    <a class="page-link" href="?page=<?= $totalPages ?>&start_date=<?= urlencode($startDateFilter) ?>&end_date=<?= urlencode($endDateFilter) ?>&vehicle_filter=<?= $vehicleFilter ?>&driver_filter=<?= urlencode($driverFilter) ?>&auto_filter=<?= $autoFilter ? '1' : '0' ?>" aria-label="Last">
                                                        <i class="fas fa-angle-double-right"></i>
                                                    </a>
                                                </li>
                                            <?php endif; ?>
                                        </ul>
                                    </nav>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);

        // Handle auto filter toggle
        document.addEventListener('DOMContentLoaded', function() {
            const autoFilterToggle = document.getElementById('autoFilterToggle');
            const autoFilterHidden = document.getElementById('autoFilterHidden');
            const startDateInput = document.getElementById('start_date');
            const endDateInput = document.getElementById('end_date');
            const filterForm = document.getElementById('filterForm');
            
            if (autoFilterToggle) {
                autoFilterToggle.addEventListener('change', function() {
                    autoFilterHidden.value = this.checked ? '1' : '0';
                    
                    // Enable/disable date inputs based on auto filter
                    if (this.checked) {
                        startDateInput.setAttribute('readonly', 'readonly');
                        endDateInput.setAttribute('readonly', 'readonly');
                        // Clear date values when auto filter is enabled
                        startDateInput.value = '';
                        endDateInput.value = '';
                    } else {
                        startDateInput.removeAttribute('readonly');
                        endDateInput.removeAttribute('readonly');
                    }
                    
                    // Submit form when toggle changes
                    filterForm.submit();
                });
            }
            
            // Initialize date input states
            if (autoFilterToggle && autoFilterToggle.checked) {
                startDateInput.setAttribute('readonly', 'readonly');
                endDateInput.setAttribute('readonly', 'readonly');
            }
        });
    </script>
</body>
</html>