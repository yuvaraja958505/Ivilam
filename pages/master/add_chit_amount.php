<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include('../../config/config.inc.php');
include('../../require/header.php');

// Initialize variables
$userId = $_SESSION['usertypeid'] ?? 0;
$usertype = $_SESSION['usertype'] ?? '';
$createdbyname = '';

if ($usertype === 'subuser') {
    $stmt = $db->prepare("SELECT staff_name FROM staffs WHERE id = ?");
    $stmt->execute([$userId]);
    $createdbyname = $stmt->fetchColumn();
} elseif ($usertype === 'subadmin') {
    $stmt = $db->prepare("SELECT name FROM subadmin WHERE id = ?");
    $stmt->execute([$userId]);
    $createdbyname = $stmt->fetchColumn();
} elseif ($usertype === 'admin') {
    $stmt = $db->prepare("SELECT name FROM masteradmin WHERE id = ?");
    $stmt->execute([$userId]);
    $createdbyname = $stmt->fetchColumn();
}

$selected_chit = '';
$selected_member = '';
$members = array();
$months = array();
$message = '';
$error = '';
$filter_chit = '';
$filter_member = '';
$filter_month = '';
$filter_status = '';
$filter_start_date = '';
$filter_end_date = '';

// WhatsApp variables
$whatsapp_number = '';
$whatsapp_sent = false;

// Print variables
$print_data = array();
$print_message = '';

// Check if this is a fresh page load (not a form submission)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_POST = array(); // Clear any POST data
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save'])) {
        // Validate and sanitize inputs
        $month_id = isset($_POST['month']) ? mysqli_real_escape_string($connection_string, $_POST['month']) : '';
        $amount = isset($_POST['amount']) ? mysqli_real_escape_string($connection_string, $_POST['amount']) : '';
        $member_id = isset($_POST['member']) ? mysqli_real_escape_string($connection_string, $_POST['member']) : '';
        $chit_id = isset($_POST['chits']) ? mysqli_real_escape_string($connection_string, $_POST['chits']) : '';
        
        // Server-side validation
        $error = '';
        if (empty($chit_id)) {
            $error = "Chit Amount is required!";
        } elseif (empty($member_id) && !empty($members)) {
            $error = "Member Name is required!";
        } elseif (empty($month_id) && !empty($months)) {
            $error = "Month is required!";
        } elseif (empty($amount) && !empty($months)) {
            $error = "Amount is required!";
        } elseif (!empty($amount) && !is_numeric($amount)) {
            $error = "Amount must be a valid number!";
        }
        
        if (empty($error)) {
            // Get the default month value for validation
            $month_query = "SELECT month_value2 FROM monthly_chit_master WHERE id = '$month_id'";
            $month_result = mysqli_query($connection_string, $month_query);
            
            if (!$month_result || mysqli_num_rows($month_result) == 0) {
                $error = "Invalid month selection!";
            } else {
                $month_row = mysqli_fetch_assoc($month_result);
                $month_value = $month_row['month_value2'];
                
                if ($amount > $month_value) {
                    $error = "Amount cannot be greater than the month amount (".number_format($month_value, 2).")!";
                } elseif ($amount < 0) {
                    $error = "Amount cannot be negative!";
                } else {
                    // Check if payment already exists in chit_payments
                    $check_query = "SELECT id FROM chit_payments 
                                   WHERE member_id = '$member_id' 
                                   AND month_id = '$month_id'
                                   AND chit_id = '$chit_id'";
                    $check_result = mysqli_query($connection_string, $check_query);
                    
                    if (mysqli_num_rows($check_result) > 0) {
                        // Update existing payment amount
                        $update_query = "UPDATE chit_payments 
                                        SET amount = '$amount',
                                            created_by = '$userId',
                                            createdbyname = '".mysqli_real_escape_string($connection_string, $createdbyname)."',
                                            updated_at = NOW()
                                        WHERE member_id = '$member_id' 
                                        AND month_id = '$month_id'
                                        AND chit_id = '$chit_id'";
                    } else {
                        // Get month_year from monthly_chit_master
                        $month_year_query = "SELECT month_date FROM monthly_chit_master WHERE id = '$month_id'";
                        $month_year_result = mysqli_query($connection_string, $month_year_query);
                        $month_year_row = mysqli_fetch_assoc($month_year_result);
                        $month_year = $month_year_row['month_date'];
                        
                        // Insert new payment record
                        $update_query = "INSERT INTO chit_payments 
                                        (chit_id, month_id, member_id, month_year, amount, created_by, createdbyname, created_at, updated_at)
                                        VALUES 
                                        ('$chit_id', '$month_id', '$member_id', '$month_year', '$amount', '$userId', '".mysqli_real_escape_string($connection_string, $createdbyname)."', NOW(), NOW())";
                    }
                    
                    $update_result = mysqli_query($connection_string, $update_query);
                    
                    if ($update_result) {
                        $message = "Member's chit amount updated successfully at " . date('d M Y H:i:s');
                        
                        // Fetch member and chit details for WhatsApp message
                        $member_details_query = "SELECT name, contact FROM chit_members WHERE id = '$member_id'";
                        $member_details_result = mysqli_query($connection_string, $member_details_query);
                        $member_details = mysqli_fetch_assoc($member_details_result);
                        
                        $chit_details_query = "SELECT chit_amount FROM chit_master WHERE id = '$chit_id'";
                        $chit_details_result = mysqli_query($connection_string, $chit_details_query);
                        $chit_details = mysqli_fetch_assoc($chit_details_result);
                        
                        $month_details_query = "SELECT month_name FROM monthly_chit_master WHERE id = '$month_id'";
                        $month_details_result = mysqli_query($connection_string, $month_details_query);
                        $month_details = mysqli_fetch_assoc($month_details_result);
                        
                        // Store details in session for WhatsApp button
                        $_SESSION['whatsapp_details'] = [
                            'member_name' => $member_details['name'],
                            'member_mobile' => $member_details['contact'],
                            'chit_amount' => number_format($chit_details['chit_amount'], 2),
                            'month_name' => $month_details['month_name'],
                            'paid_amount' => number_format($amount, 2),
                            'payment_date' => date('d M Y H:i:s'),
                            'month_id' => $month_id,
                            'member_id' => $member_id,
                            'chit_id' => $chit_id
                        ];
                        
                    } else {
                        $error = "Error updating chit amount at " . date('d M Y H:i:s') . ": " . mysqli_error($connection_string);
                    }
                }
            }
        }
        
        // Set selected values after successful save
        $selected_chit = $chit_id;
        $selected_member = $member_id;
    } elseif (isset($_POST['refresh'])) {
        // Clear all selections
        $selected_chit = '';
        $selected_member = '';
        $members = array();
        $months = array();
        $filter_chit = '';
        $filter_member = '';
        $filter_month = '';
        $filter_status = '';
        $filter_start_date = '';
        $filter_end_date = '';
        
        // Clear WhatsApp session data
        unset($_SESSION['whatsapp_details']);
        
        // Redirect to clear POST data
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    } elseif (isset($_POST['filter'])) {
        // Handle filter submission
        $selected_chit = isset($_POST['chits']) ? $_POST['chits'] : '';
        $selected_member = isset($_POST['member']) ? $_POST['member'] : '';
        $filter_chit = isset($_POST['filter_chit']) ? $_POST['filter_chit'] : '';
        $filter_member = isset($_POST['filter_member']) ? $_POST['filter_member'] : '';
        $filter_month = isset($_POST['filter_month']) ? $_POST['filter_month'] : '';
        $filter_status = isset($_POST['filter_status']) ? $_POST['filter_status'] : '';
        $filter_start_date = isset($_POST['filter_start_date']) ? $_POST['filter_start_date'] : '';
        $filter_end_date = isset($_POST['filter_end_date']) ? $_POST['filter_end_date'] : '';
    } elseif (isset($_POST['whatsapp'])) {
        // Handle WhatsApp number validation and redirection
        $whatsapp_number = isset($_POST['whatsapp_number']) ? trim($_POST['whatsapp_number']) : '';
        $whatsapp_message = isset($_POST['whatsapp_message']) ? $_POST['whatsapp_message'] : '';
        $country_code = isset($_POST['country_code']) ? $_POST['country_code'] : '91';
        
        if (empty($whatsapp_number)) {
            $error = "WhatsApp number is required!";
        } else {
            // Clean the number - remove all non-numeric characters
            $clean_number = preg_replace('/[^0-9]/', '', $whatsapp_number);
            
            // Validate number length (should be 10 digits for India)
            if (strlen($clean_number) < 10) {
                $error = "Please enter a valid 10-digit WhatsApp number";
            } else {
                // If number starts with 0, remove it
                if (substr($clean_number, 0, 1) === '0') {
                    $clean_number = substr($clean_number, 1);
                }
                
                // Ensure it's exactly 10 digits for India
                if (strlen($clean_number) === 10) {
                    $clean_number = $country_code . $clean_number;
                }
                
                // Clean the number again to ensure only digits
                $clean_number = preg_replace('/[^0-9]/', '', $clean_number);
                
                // Create WhatsApp URL
                $encoded_message = urlencode($whatsapp_message);
                $whatsapp_url = "https://wa.me/{$clean_number}?text={$encoded_message}";
                
                // Store the WhatsApp number for display
                $_SESSION['whatsapp_sent_number'] = $whatsapp_number;
                $_SESSION['whatsapp_sent'] = true;
                
                // Keep success message
                if (isset($_SESSION['whatsapp_details'])) {
                    $message = "WhatsApp receipt sent to $whatsapp_number at " . date('d M Y H:i:s');
                    $whatsapp_sent = true;
                }
                
                // Redirect to WhatsApp in new tab
                echo "<script>
                    window.open('{$whatsapp_url}', '_blank');
                    window.location.href = window.location.href + '?whatsapp_sent=1';
                </script>";
                exit();
            }
        }
    } elseif (isset($_POST['print'])) {
        // Handle print request
        $print_chit_id = isset($_POST['print_chit_id']) ? $_POST['print_chit_id'] : '';
        $print_member_id = isset($_POST['print_member_id']) ? $_POST['print_member_id'] : '';
        $print_month_id = isset($_POST['print_month_id']) ? $_POST['print_month_id'] : '';
        $print_amount = isset($_POST['print_amount']) ? $_POST['print_amount'] : '';
        
        if (!empty($print_chit_id) && !empty($print_member_id) && !empty($print_month_id)) {
            // Fetch details for printing
            $print_query = "SELECT 
                p.amount,
                p.created_at,
                m.month_name,
                m.month_date,
                cm.name AS member_name,
                cm.contact AS member_mobile,
                c.chit_amount
            FROM chit_payments p
            JOIN monthly_chit_master m ON p.month_id = m.id
            JOIN chit_members cm ON p.member_id = cm.id
            JOIN chit_master c ON p.chit_id = c.id
            WHERE p.chit_id = '$print_chit_id' 
            AND p.member_id = '$print_member_id' 
            AND p.month_id = '$print_month_id'";
            
            $print_result = mysqli_query($connection_string, $print_query);
            
            if ($print_result && mysqli_num_rows($print_result) > 0) {
                $print_data = mysqli_fetch_assoc($print_result);
                $print_message = "Receipt ready for printing!";
            } else {
                $error = "No payment data found for printing!";
            }
        } else {
            $error = "Invalid print request!";
        }
    } else {
        // For other POST requests, set the selected chit
        $selected_chit = isset($_POST['chits']) ? $_POST['chits'] : '';
        $selected_member = isset($_POST['member']) ? $_POST['member'] : '';
    }
}

// Check if WhatsApp was just sent
if (isset($_GET['whatsapp_sent']) && $_GET['whatsapp_sent'] == 1) {
    if (isset($_SESSION['whatsapp_sent_number'])) {
        $message = "WhatsApp receipt sent to " . $_SESSION['whatsapp_sent_number'] . " at " . date('d M Y H:i:s');
        $whatsapp_sent = true;
        $whatsapp_number = $_SESSION['whatsapp_sent_number'];
        unset($_SESSION['whatsapp_sent_number']);
        unset($_SESSION['whatsapp_sent']);
    }
}

// Fetch chit details from database
$chit_query = "SELECT id, chit_name, chit_amount FROM chit_master ORDER BY chit_amount";
$chit_result = mysqli_query($connection_string, $chit_query);

// Store results in an array for later use
$chit_options = array();
while($row = mysqli_fetch_assoc($chit_result)) {
    $chit_options[] = $row;
}

// Fetch all members for filter dropdown
$all_members_query = "SELECT id, name FROM chit_members ORDER BY name";
$all_members_result = mysqli_query($connection_string, $all_members_query);
$all_members = array();
while($row = mysqli_fetch_assoc($all_members_result)) {
    $all_members[] = $row;
}

// Fetch members and months when a chit is selected
$members = array();
$months = array();

// Build the base query for payment history
$history_query = "SELECT p.amount, p.created_at, p.updated_at, p.createdbyname,
                 m.month_name, m.month_date, m.month_value2 AS month_value,
                 cm.name AS member_name, cm.id AS member_id,
                 c.chit_name, c.chit_amount, c.id AS chit_id,
                 m.id AS month_id
          FROM chit_payments p
          JOIN monthly_chit_master m ON p.month_id = m.id
          JOIN chit_members cm ON p.member_id = cm.id
          JOIN chit_master c ON p.chit_id = c.id";

// Add WHERE conditions based on filters
$where_conditions = array();

if(!empty($filter_chit)) {
    $where_conditions[] = "c.id = '".mysqli_real_escape_string($connection_string, $filter_chit)."'";
}

if(!empty($filter_member)) {
    $where_conditions[] = "cm.id = '".mysqli_real_escape_string($connection_string, $filter_member)."'";
}

if(!empty($filter_month)) {
    $where_conditions[] = "m.month_name LIKE '%".mysqli_real_escape_string($connection_string, $filter_month)."%'";
}

if(!empty($filter_status)) {
    if($filter_status == 'paid') {
        $where_conditions[] = "p.amount >= m.month_value2";
    } elseif($filter_status == 'partial') {
        $where_conditions[] = "p.amount < m.month_value2";
    }
}

if(!empty($filter_start_date) && !empty($filter_end_date)) {
    $where_conditions[] = "m.month_date BETWEEN '".mysqli_real_escape_string($connection_string, $filter_start_date)."' 
                          AND '".mysqli_real_escape_string($connection_string, $filter_end_date)."'";
} elseif (!empty($filter_start_date)) {
    $where_conditions[] = "m.month_date >= '".mysqli_real_escape_string($connection_string, $filter_start_date)."'";
} elseif (!empty($filter_end_date)) {
    $where_conditions[] = "m.month_date <= '".mysqli_real_escape_string($connection_string, $filter_end_date)."'";
}

// If specific chit/member is selected but no filters are set
if(!empty($selected_chit) && empty($filter_chit)) {
    $where_conditions[] = "c.id = '".mysqli_real_escape_string($connection_string, $selected_chit)."'";
}

if(!empty($selected_member) && empty($filter_member)) {
    $where_conditions[] = "cm.id = '".mysqli_real_escape_string($connection_string, $selected_member)."'";
}

// Combine WHERE conditions
if(!empty($where_conditions)) {
    $history_query .= " WHERE " . implode(" AND ", $where_conditions);
}

// Add ORDER BY
$history_query .= " ORDER BY c.chit_amount, cm.name, m.month_date DESC";

// Execute the query
$history_result = mysqli_query($connection_string, $history_query);
$payment_history = array();
while($row = mysqli_fetch_assoc($history_result)) {
    $payment_history[] = $row;
}

// If a specific chit is selected, fetch members and months
if(!empty($selected_chit)) {
    $chit_id = mysqli_real_escape_string($connection_string, $selected_chit);
    
    // Fetch members for selected chit
    $member_query = "SELECT id, name FROM chit_members WHERE chit_id = '$chit_id' ORDER BY name";
    $member_result = mysqli_query($connection_string, $member_query);
    while($row = mysqli_fetch_assoc($member_result)) {
        $members[] = $row;
    }
    
    // Fetch months for this chit (only if member is selected)
    if(!empty($selected_member)) {
        $month_query = "SELECT m.id, m.month_name, m.month_date, m.month_value2, 
                               COALESCE(p.amount, m.month_value2) AS display_amount
                        FROM monthly_chit_master m
                        LEFT JOIN chit_payments p ON p.month_id = m.id 
                            AND p.member_id = '$selected_member'
                            AND p.chit_id = '$chit_id'
                        WHERE m.chit_master_id = '$chit_id'
                        ORDER BY m.month_date";
        $month_result = mysqli_query($connection_string, $month_query);
        while($row = mysqli_fetch_assoc($month_result)) {
            $months[] = $row;
        }
    }
}

// Generate WhatsApp message if details exist
$whatsapp_message = '';
if (isset($_SESSION['whatsapp_details'])) {
    $details = $_SESSION['whatsapp_details'];
    $whatsapp_message = "*Chit Fund Payment Receipt*\n\n" .
                       "*Member Name:* " . $details['member_name'] . "\n" .
                       "*Chit Amount:* ₹" . $details['chit_amount'] . "\n" .
                       "*Month:* " . $details['month_name'] . "\n" .
                       "*Amount Paid:* ₹" . $details['paid_amount'] . "\n" .
                       "*Payment Date:* " . $details['payment_date'] . "\n\n" .
                       "--------------------------------\n" .
                       "*Thank you for your payment!*\n" .
                       "*This is an automated receipt.*";
}

// Fetch recent 10 transactions for the right panel
$recent_query = "SELECT p.amount, p.updated_at, p.createdbyname, 
                        m.month_name,
                        cm.name AS member_name,
                        c.chit_name, c.chit_amount
                 FROM chit_payments p
                 JOIN monthly_chit_master m ON p.month_id = m.id
                 JOIN chit_members cm ON p.member_id = cm.id
                 JOIN chit_master c ON p.chit_id = c.id
                 ORDER BY p.updated_at DESC
                 LIMIT 10";
$recent_result = mysqli_query($connection_string, $recent_query);
$recent_payments = array();
if ($recent_result) {
    while($row = mysqli_fetch_assoc($recent_result)) {
        $recent_payments[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Member Chit Amount</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        :root {
            --primary-color: #4e73df;
            --primary-dark: #224abe;
            --success-color: #1cc88a;
            --info-color: #36b9cc;
            --warning-color: #f6c23e;
            --danger-color: #e74a3b;
            --dark-color: #5a5c69;
            --light-color: #f8f9fc;
            --border-radius: 12px;
            --input-padding: 0.75rem 1.2rem;
            --shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
        }

        body {
            background-color: #f4f7fc;
            color: #5a5c69;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            overflow-x: hidden;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding: 1.5rem 0;
            border-bottom: 1px solid #e3e6f0;
        }
        
        .page-header h2 {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--primary-color);
            margin: 0;
        }

        .card-form {
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            border: none;
            overflow: hidden;
            background: #fff;
            transition: all 0.3s ease;
        }
        
        .card-header {
            background-color: #fff;
            border-bottom: 1px solid #e3e6f0;
            padding: 1.25rem 1.5rem;
        }
        
        .card-header h3 {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--primary-color);
            margin: 0;
        }

        .form-label {
            font-weight: 700;
            color: #4e73df;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.6rem;
        }
        
        .form-control, .form-select {
            border-radius: 10px;
            padding: var(--input-padding);
            border: 1px solid #d1d3e2;
            font-size: 0.95rem;
            transition: all 0.2s ease-in-out;
            background-color: #fff;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.15);
            background-color: #fff;
        }

        /* Segmented Control for Type */
        .segmented-control {
            display: flex;
            background-color: #f0f2f5;
            padding: 5px;
            border-radius: 12px;
            gap: 5px;
            width: 100%;
        }

        .segmented-control .btn-check {
            position: absolute;
            clip: rect(0, 0, 0, 0);
            pointer-events: none;
        }

        .segmented-control label {
            flex: 1;
            text-align: center;
            padding: 10px 15px;
            cursor: pointer;
            border-radius: 10px;
            font-weight: 700;
            font-size: 0.9rem;
            margin-bottom: 0;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            color: #6e707e;
            border: none;
        }

        .segmented-control #income:checked + label {
            background-color: var(--success-color);
            color: white;
            box-shadow: 0 4px 10px rgba(28, 200, 138, 0.2);
        }

        .segmented-control #expense:checked + label {
            background-color: var(--danger-color);
            color: white;
            box-shadow: 0 4px 10px rgba(231, 74, 59, 0.2);
        }

        .segmented-control label:hover:not(.active) {
            background-color: rgba(0,0,0,0.05);
        }

        /* Flexible Input Group for Chit/Member */
        .flexible-input-group {
            display: flex;
            gap: 0;
            border: 1px solid #d1d3e2;
            border-radius: 10px;
            overflow: hidden;
            transition: all 0.2s;
        }

        .flexible-input-group:focus-within {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.15);
        }

        .flexible-input-group .form-select {
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            padding: 0.75rem 1rem;
        }

        .flexible-input-group .select-chit {
            flex: 0 0 35%;
            background-color: #f8f9fc;
            border-right: 1px solid #d1d3e2 !important;
            font-weight: 600;
        }

        .flexible-input-group .select-member {
            flex: 1;
        }

        .amount-input-group {
            display: flex;
            background-color: #f8f9fc;
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid #d1d3e2;
        }

        .amount-input-group .expected-section {
            flex: 1;
            padding: 0;
            border-right: 1px solid #d1d3e2;
            display: flex;
            align-items: center;
        }

        .amount-input-group .pay-section {
            flex: 1;
            padding: 0;
            display: flex;
            align-items: center;
        }

        .amount-input-group .input-group-text {
            border: none;
            background: transparent;
            font-size: 0.8rem;
            color: #6e707e;
        }

        .amount-input-group .form-control {
            border: none !important;
            background: transparent !important;
            box-shadow: none !important;
            padding: 0.75rem 0.5rem;
            font-weight: 700;
            color: var(--primary-color);
        }

        .amount-input-group .pay-section .form-control {
            color: var(--success-color);
        }

        .input-group-text {
            background-color: #f8f9fc;
            border-radius: 10px 0 0 10px;
            color: var(--primary-color);
            font-weight: 700;
            border: 1px solid #d1d3e2;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 10px;
            font-weight: 700;
            letter-spacing: 0.5px;
            transition: all 0.3s;
            box-shadow: 0 4px 10px rgba(78, 115, 223, 0.2);
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(78, 115, 223, 0.3);
        }

        .history-card {
            margin-top: 2.5rem;
            border-radius: var(--border-radius);
            border: none;
            box-shadow: var(--shadow);
            width: 100%;
            overflow: hidden;
            background: white;
        }

        .filter-section {
            background-color: #f8f9fc;
            padding: 1.5rem !important;
            border-bottom: 1px solid #e3e6f0;
        }

        .history-table {
            width: 100% !important;
            margin-bottom: 0;
            border-collapse: separate;
            border-spacing: 0;
        }

        .history-table thead th {
            background-color: #fff;
            border-bottom: 2px solid #e3e6f0;
            color: var(--primary-color);
            font-weight: 800;
            text-transform: uppercase;
            font-size: 0.7rem;
            letter-spacing: 0.1em;
            padding: 1.2rem 1rem;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .history-table tbody td {
            padding: 1.2rem 1rem;
            vertical-align: middle;
            font-size: 0.9rem;
            border-bottom: 1px solid #eff2f7;
            color: #5a5c69;
            transition: background 0.2s;
        }

        .history-table tbody tr:hover td {
            background-color: #fcfdfe;
        }

        .amount-paid {
            font-weight: 700;
            color: var(--primary-color);
        }

        .amount-default {
            color: #b7b9cc;
            font-size: 0.8rem;
        }

        .badge-status {
            padding: 0.5rem 0.8rem;
            border-radius: 30px;
            font-weight: 700;
            font-size: 0.65rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        @media (max-width: 768px) {
            .flexible-input-group {
                flex-direction: column;
            }
            .flexible-input-group .select-chit {
                flex: none;
                width: 100%;
                border-right: none !important;
                border-bottom: 1px solid #d1d3e2 !important;
            }
        }

        /* Print Styles & Hidden Elements */
        .print-receipt {
            display: none;
        }

        @media print {
            body * {
                visibility: hidden;
            }
            .print-receipt, .print-receipt * {
                visibility: visible;
            }
            .print-receipt {
                position: absolute;
                left: 0;
                top: 0;
                display: block !important;
                width: 100%;
                background: white;
            }
            
            .receipt-template {
                width: 100%;
                max-width: 400px;
                margin: 0 auto;
                padding: 20px;
                font-family: 'Inter', sans-serif;
                color: #000;
            }

            .receipt-header-template {
                text-align: center;
                margin-bottom: 20px;
                border-bottom: 2px solid #000;
                padding-bottom: 15px;
            }

            .receipt-title {
                font-size: 1.2rem;
                font-weight: 800;
                text-transform: uppercase;
                margin-bottom: 5px;
            }

            .receipt-company {
                font-weight: 700;
                font-size: 1rem;
            }

            .receipt-address {
                font-size: 0.75rem;
                color: #333;
            }

            .receipt-row-template {
                display: flex;
                justify-content: space-between;
                margin-bottom: 8px;
                font-size: 0.9rem;
            }

            .receipt-label-template {
                font-weight: 700;
            }

            .receipt-amount-template {
                text-align: center;
                font-size: 2rem;
                font-weight: 900;
                border: 2px solid #000;
                padding: 15px;
                margin: 20px 0;
            }

            .receipt-footer-template {
                text-align: center;
                font-size: 0.8rem;
                margin-top: 20px;
                border-top: 1px dashed #000;
                padding-top: 10px;
            }

            .receipt-watermark {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%) rotate(-30deg);
                font-size: 5rem;
                font-weight: 900;
                color: rgba(0,0,0,0.05);
                z-index: -1;
                text-transform: uppercase;
            }
        }

        /* Recent Transactions Side Panel */
        .recent-card {
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            border: none;
            background: #fff;
            height: 100%;
        }

        .recent-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .recent-item {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #f0f2f5;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .recent-item:last-child {
            border-bottom: none;
        }

        .recent-item:hover {
            background-color: #f8f9fc;
        }

        .recent-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background-color: rgba(78, 115, 223, 0.1);
            color: var(--primary-color);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        .recent-info {
            flex: 1;
            min-width: 0;
        }

        .recent-member {
            font-weight: 700;
            color: #2e384d;
            margin-bottom: 2px;
            font-size: 0.95rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .recent-meta {
            font-size: 0.75rem;
            color: #858796;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .recent-amount {
            font-weight: 800;
            color: var(--success-color);
            font-size: 1rem;
            text-align: right;
        }

        .bg-primary-soft {
            background-color: rgba(78, 115, 223, 0.1);
            color: var(--primary-color);
        }

        .bg-success-soft {
            background-color: rgba(28, 200, 138, 0.1);
            color: var(--success-color);
        }
        
        .bg-warning-soft {
            background-color: rgba(246, 194, 62, 0.1);
            color: var(--warning-color);
        }

        .empty-recent {
            padding: 3rem 1.5rem;
            text-align: center;
            color: #b7b9cc;
        }

        .empty-recent i {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            display: block;
        }

    </style>
</head>
<body>

<div class="content-page">
    <div class="content">
        <div class="container-fluid">
            <div class="page-header">
                <h2 class="mb-0">Update Member Chit Amount</h2>
                <div>
                    <button type="button" onclick="window.location.href='chitList.htm'" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Back to Chits
                    </button>
                    <button type="submit" name="refresh" form="chitForm" class="btn btn-info ms-2">
                        <i class="fas fa-sync-alt me-1"></i> Refresh
                    </button>
                </div>
            </div>
            
            <?php if ($whatsapp_sent && !empty($whatsapp_number)): ?>
                <div class="alert alert-success whatsapp-success">
                    <i class="fab fa-whatsapp me-2"></i>
                    WhatsApp receipt successfully sent to 
                    <span class="whatsapp-number-display"><?php echo htmlspecialchars($whatsapp_number); ?></span> 
                    at <?php echo date('d M Y H:i:s'); ?>
                    <div class="timestamp"><?php echo date('d M Y H:i:s'); ?></div>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($message) && !$whatsapp_sent): ?>
                <div class="alert alert-success">
                    <?php echo $message; ?>
                    <div class="timestamp"><?php echo date('d M Y H:i:s'); ?></div>
                    
                    <?php if (isset($_SESSION['whatsapp_details'])): ?>
                        <div class="mt-3">
                            <button type="button" class="btn btn-success whatsapp-btn" data-bs-toggle="modal" data-bs-target="#whatsappModal">
                                <i class="fab fa-whatsapp whatsapp-icon"></i> Send Receipt via WhatsApp
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <?php echo $error; ?>
                    <div class="timestamp"><?php echo date('d M Y H:i:s'); ?></div>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($print_message)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-print me-2"></i>
                    <?php echo $print_message; ?>
                    <div class="mt-3">
                        <button type="button" class="btn btn-warning print-btn" onclick="printReceipt()">
                            <i class="fas fa-print print-icon"></i> Print Receipt
                        </button>
                        <button type="button" class="btn btn-success whatsapp-btn" onclick="shareViaWhatsApp()">
                            <i class="fab fa-whatsapp whatsapp-icon"></i> Share via WhatsApp
                        </button>
                    </div>
                    <div class="timestamp"><?php echo date('d M Y H:i:s'); ?></div>
                </div>
            <?php endif; ?>
            
            <div class="row">
                <div class="col-lg-7">
                    <div class="card card-form mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="mb-0">Add New Transaction</h3>
                    <a href="chitList.htm" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-arrow-left me-1"></i> Back to List
                    </a>
                </div>
                <div class="card-body p-4">
                    <form method="POST" id="chitForm">
                        <input type="hidden" name="save" value="1">
                        
                        <div class="row mb-4">
                            <div class="col-md-4">
                                <label class="form-label" for="transaction_date">Date <span class="text-danger">*</span></label>
                                <input type="text" id="transaction_date" name="transaction_date" class="form-control datepicker" 
                                    value="<?php echo date('d/m/Y'); ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label d-block">Type <span class="text-danger">*</span></label>
                                <div class="segmented-control">
                                    <input type="radio" class="btn-check" name="transaction_type" id="income" value="income" checked>
                                    <label for="income">INCOME</label>
                                    
                                    <input type="radio" class="btn-check" name="transaction_type" id="expense" value="expense">
                                    <label for="expense">EXPENSE</label>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="mode">Mode <span class="text-danger">*</span></label>
                                <select id="mode" name="mode" class="form-select" required>
                                    <option value="Cash" selected>Cash</option>
                                    <option value="UPI">UPI</option>
                                    <option value="Bank">Bank Transfer</option>
                                    <option value="Card">Card</option>
                                </select>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label class="form-label" for="customer_phone">Customer Phone</label>
                                <input type="tel" id="customer_phone" name="customer_phone" class="form-control" 
                                    placeholder="Enter phone number">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="member">Customer Name / Member <span class="text-danger">*</span></label>
                                <div class="flexible-input-group">
                                    <select id="chits" name="chits" class="form-select select-chit" required>
                                        <option value="">Chit...</option>
                                        <?php foreach($chit_options as $chit): ?>
                                            <option value="<?php echo $chit['id']; ?>" 
                                                <?php echo ($selected_chit == $chit['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($chit['chit_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select id="member" name="member" class="form-select select-member" 
                                        <?php echo empty($members) ? 'disabled' : ''; ?> required>
                                        <option value="">-- Select Member --</option>
                                        <?php foreach($members as $member): ?>
                                            <option value="<?php echo $member['id']; ?>" 
                                                <?php echo ($selected_member == $member['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($member['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label class="form-label" for="month">Month <span class="text-danger">*</span></label>
                                <select id="month" name="month" class="form-select" 
                                    <?php echo empty($months) ? 'disabled' : ''; ?> required>
                                    <option value="">-- Select Month --</option>
                                    <?php foreach($months as $month): ?>
                                        <option value="<?php echo $month['id']; ?>" 
                                            data-value="<?php echo $month['month_value2']; ?>"
                                            data-display="<?php echo $month['display_amount']; ?>"
                                            <?php echo (isset($_POST['month']) && $_POST['month'] == $month['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($month['month_name']); ?> 
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="category">Category <span class="text-danger">*</span></label>
                                <select id="category" name="category" class="form-select" required>
                                    <option value="">-- Select Category --</option>
                                    <option value="Chit Fund" selected>Chit Fund Payment</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label" for="description">Description <span class="text-danger">*</span></label>
                            <textarea id="description" name="description" class="form-control" rows="3" required
                                placeholder="Enter transaction description"></textarea>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label class="form-label" for="amount">Amount <span class="text-danger">*</span></label>
                                <div class="amount-input-group">
                                    <div class="expected-section">
                                        <span class="input-group-text">Expected: ₹</span>
                                        <input type="text" id="month_amount_display" class="form-control" readonly placeholder="0.00">
                                    </div>
                                    <div class="pay-section">
                                        <span class="input-group-text">Pay: ₹</span>
                                        <input type="number" id="amount" name="amount" class="form-control" 
                                            step="0.01" min="0" placeholder="0.00"
                                            <?php echo empty($months) ? 'disabled' : ''; ?> required>
                                    </div>
                                    <input type="hidden" id="month_amount">
                                </div>
                                <div id="amount-error" class="error-message text-danger small mt-1"></div>
                            </div>

                            <div class="col-md-6">
                                <div class="row">
                                    <div class="col-md-6">
                                        <label class="form-label" for="work_status">Work Status</label>
                                        <select id="work_status" name="work_status" class="form-select">
                                            <option value="">-- Select Status --</option>
                                            <option value="Paid">Paid</option>
                                            <option value="Pending">Pending</option>
                                            <option value="Partial">Partial</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="renewal_date">Renewal Date</label>
                                        <input type="text" id="renewal_date" name="renewal_date" class="form-control datepicker" 
                                            placeholder="Select renewal date">
                                        <div class="form-text small">Set a renewal date for recurring transactions</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between">
                            <button type="reset" class="btn btn-outline-secondary">
                                <i class="fas fa-undo me-1"></i> Reset Form
                            </button>
                            <button type="submit" name="save" class="btn btn-primary px-5">
                                <i class="fas fa-save me-1"></i> Save Transaction
                            </button>
                        </div>
                    </form>
                </div> <!-- Closes card-body -->
                </div> <!-- Closes card-form -->
                </div> <!-- Closes col-lg-7 -->

                <div class="col-lg-5">
                    <div class="card recent-card mb-4">
                        <div class="card-header py-3 d-flex justify-content-between align-items-center">
                            <h3 class="mb-0">Recent Transactions</h3>
                            <span class="badge bg-primary-soft text-primary small fw-bold">Latest 10</span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                                    <thead class="bg-light text-primary fw-bold" style="font-size: 0.7rem; text-transform: uppercase;">
                                        <tr>
                                            <th class="ps-3">Member</th>
                                            <th>Month & Created By</th>
                                            <th class="text-end pe-3">Paid</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($recent_payments)): ?>
                                            <?php foreach($recent_payments as $recent): ?>
                                                <tr>
                                                    <td class="ps-3">
                                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($recent['member_name']); ?></div>
                                                        <div class="text-muted" style="font-size: 0.7rem;"><?php echo htmlspecialchars($recent['chit_name']); ?></div>
                                                    </td>
                                                    <td>
                                                        <div><?php echo htmlspecialchars($recent['month_name']); ?></div>
                                                        <div class="text-muted" style="font-size: 0.7rem;"><?php echo date('h:i A', strtotime($recent['updated_at'])); ?></div>
                                                        <div class="text-primary" style="font-size: 0.65rem; font-weight: 500;">
                                                            <i class="fas fa-user-edit me-1"></i><?php echo htmlspecialchars($recent['createdbyname'] ?? 'N/A'); ?>
                                                        </div>
                                                    </td>
                                                    <td class="text-end pe-3">
                                                        <div class="fw-bold text-success">₹<?php echo number_format($recent['amount'], 2); ?></div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="3" class="text-center py-4 text-muted">
                                                    <i class="fas fa-history d-block mb-2 fs-4"></i>
                                                    No recent transactions
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div> <!-- Closes table-responsive -->
                        </div> <!-- Closes card-body -->
                        <div class="card-footer bg-white border-top-0 text-center py-3">
                            <a href="#filterForm" class="btn btn-link btn-sm text-decoration-none fw-bold">
                                View Full History <i class="fas fa-arrow-down ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div> <!-- End of Transaction Form Row -->

            <!-- Payment History Section - Full Width -->
            <div class="row">
                <div class="col-12">
                    <div class="history-card mt-5">
                        <div class="card-header bg-white border-bottom">
                            <h4 class="mb-0 text-primary fw-bold">
                                <?php if (!empty($selected_chit) && !empty($selected_member)): ?>
                                    Payment History for <?php echo htmlspecialchars($members[array_search($selected_member, array_column($members, 'id'))]['name']); ?>
                                <?php elseif (!empty($selected_chit)): 
                                    $index = array_search($selected_chit, array_column($chit_options, 'id'));
                                ?>
                                    Payment History for Chit: <?php echo htmlspecialchars($chit_options[$index]['chit_name']); ?>
                                <?php else: ?>
                                    All Payment History
                                <?php endif; ?>
                            </h4>
                        </div>
                        
                        <div class="filter-section p-4 bg-light">
                            <form method="POST" id="filterForm">
                                <input type="hidden" name="filter" value="1">
                                <input type="hidden" name="chits" value="<?php echo htmlspecialchars($selected_chit); ?>">
                                <input type="hidden" name="member" value="<?php echo htmlspecialchars($selected_member); ?>">
                                
                                <div class="row g-3 align-items-end">
                                    <div class="col-md-3">
                                        <label class="form-label small text-muted mb-1" for="filter_chit">Chit Scheme</label>
                                        <select id="filter_chit" name="filter_chit" class="form-select shadow-none">
                                            <option value="">-- All Chits --</option>
                                            <?php foreach($chit_options as $chit): ?>
                                                <option value="<?php echo $chit['id']; ?>" 
                                                    <?php echo ($filter_chit == $chit['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($chit['chit_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-3">
                                        <label class="form-label small text-muted mb-1" for="filter_member">Member Name</label>
                                        <select id="filter_member" name="filter_member" class="form-select shadow-none">
                                            <option value="">-- All Members --</option>
                                            <?php foreach($all_members as $member): ?>
                                                <option value="<?php echo $member['id']; ?>" 
                                                    <?php echo ($filter_member == $member['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($member['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-2">
                                        <label class="form-label small text-muted mb-1" for="filter_month">Month</label>
                                        <input type="text" id="filter_month" name="filter_month" class="form-control shadow-none" 
                                            placeholder="e.g. Jan 2024" value="<?php echo htmlspecialchars($filter_month); ?>">
                                    </div>
                                    
                                    <div class="col-md-2">
                                        <label class="form-label small text-muted mb-1" for="filter_status">Status</label>
                                        <select id="filter_status" name="filter_status" class="form-select shadow-none">
                                            <option value="">-- All --</option>
                                            <option value="paid" <?php echo ($filter_status == 'paid') ? 'selected' : ''; ?>>Paid</option>
                                            <option value="partial" <?php echo ($filter_status == 'partial') ? 'selected' : ''; ?>>Partial</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-2">
                                        <div class="btn-group w-100 shadow-sm">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-search"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-secondary" onclick="resetFilters()">
                                                <i class="fas fa-redo"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                            </form>
                        </div>
                        
                        <div class="card-body">
                            <?php if (!empty($payment_history)): ?>
                                <div class="table-responsive">
                                    <table class="history-table">
                                        <thead>
                                            <tr>
                                                <th>Chit Amount</th>
                                                <th>Scheme Name</th>
                                                <th>Month</th>
                                                <th>Expected</th>
                                                <th>Paid</th>
                                                <th>Status</th>
                                                <th>Created By</th>
                                                <th>Date & Time</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($payment_history as $payment): 
                                                $paid_amount = $payment['amount'];
                                                $default_amount = $payment['month_value'];
                                                $status = ($paid_amount >= $default_amount) ? 'Paid' : 'Partial';
                                            ?>
                                                <tr>
                                                    <td><i class="fas fa-coins me-2 text-primary opacity-50"></i>₹<?php echo number_format($payment['chit_amount'], 2); ?></td>
                                                    <td class="fw-bold text-dark"><?php echo htmlspecialchars($payment['chit_name'] ?? ''); ?></td>
                                                    <td><?php echo htmlspecialchars($payment['month_name']); ?></td>
                                                    <td class="amount-default">₹<?php echo number_format($default_amount, 2); ?></td>
                                                    <td class="amount-paid">₹<?php echo number_format($paid_amount, 2); ?></td>
                                                    <td>
                                                        <span class="badge-status <?php echo ($status == 'Paid') ? 'bg-success-soft' : 'bg-warning-soft'; ?>">
                                                            <i class="fas <?php echo ($status == 'Paid') ? 'fa-check-circle' : 'fa-clock'; ?> me-1"></i>
                                                            <?php echo strtoupper($status); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-light text-dark border-0 shadow-none px-0" style="font-size: 0.8rem;">
                                                            <i class="fas fa-user-circle me-1 text-primary opacity-50"></i>
                                                            <?php echo htmlspecialchars($payment['createdbyname'] ?? 'N/A'); ?>
                                                        </span>
                                                    </td>
                                                    <td class="small text-muted"><?php echo date('d M Y H:i', strtotime($payment['updated_at'])); ?></td>
                                                    <td>
                                                        <button type="button" class="btn btn-sm btn-info shadow-sm" style="border-radius: 8px;" onclick="viewReceipt(
                                                            '<?php echo htmlspecialchars($payment['member_name']); ?>',
                                                            '<?php echo number_format($payment['chit_amount'], 2); ?>',
                                                            '<?php echo htmlspecialchars($payment['month_name']); ?>',
                                                            '<?php echo number_format($paid_amount, 2); ?>',
                                                            '<?php echo date('d M Y H:i', strtotime($payment['updated_at'])); ?>'
                                                        )" title="View Receipt">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>

                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="no-history">
                                    <i class="fas fa-info-circle me-2"></i> No payment history found.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div> <!-- End of History Card -->
                </div> <!-- End of Col-12 -->
            </div> <!-- End of History Row -->
        </div> <!-- End of Container-fluid -->
    </div> <!-- End of Content -->


<!-- WhatsApp Receipt Modal -->
<div class="modal fade" id="whatsappModal" tabindex="-1" aria-labelledby="whatsappModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="whatsappModalLabel">
                    <i class="fab fa-whatsapp"></i> Send Receipt via WhatsApp
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="whatsappForm">
                <input type="hidden" name="whatsapp" value="1">
                <input type="hidden" name="chits" value="<?php echo htmlspecialchars($selected_chit); ?>">
                <input type="hidden" name="member" value="<?php echo htmlspecialchars($selected_member); ?>">
                <input type="hidden" name="whatsapp_message" id="whatsapp_message_hidden" value="<?php echo htmlspecialchars($whatsapp_message); ?>">
                
                <div class="modal-body">
                    <div class="receipt-content">
                        <div class="receipt-header">
                            <h4>Chit Fund Payment Receipt</h4>
                            <p class="text-muted">Send via WhatsApp</p>
                        </div>
                        
                        <?php if (isset($_SESSION['whatsapp_details'])): ?>
                            <div class="receipt-details">
                                <div class="receipt-row">
                                    <span class="receipt-label">Member Name:</span>
                                    <span class="receipt-value"><?php echo htmlspecialchars($_SESSION['whatsapp_details']['member_name']); ?></span>
                                </div>
                                <div class="receipt-row">
                                    <span class="receipt-label">Chit Amount:</span>
                                    <span class="receipt-value">₹<?php echo $_SESSION['whatsapp_details']['chit_amount']; ?></span>
                                </div>
                                <div class="receipt-row">
                                    <span class="receipt-label">Month:</span>
                                    <span class="receipt-value"><?php echo htmlspecialchars($_SESSION['whatsapp_details']['month_name']); ?></span>
                                </div>
                                <div class="receipt-row">
                                    <span class="receipt-label">Payment Date:</span>
                                    <span class="receipt-value"><?php echo $_SESSION['whatsapp_details']['payment_date']; ?></span>
                                </div>
                            </div>
                            
                            <div class="receipt-amount">
                                ₹<?php echo isset($_SESSION['whatsapp_details']) ? $_SESSION['whatsapp_details']['paid_amount'] : '0.00'; ?>
                            </div>
                            
                            <div class="whatsapp-preview">
                                <?php echo nl2br(htmlspecialchars($whatsapp_message)); ?>
                            </div>
                            
                            <div class="whatsapp-form">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="whatsapp_number" class="form-label"><strong>WhatsApp Number</strong></label>
                                            <div class="input-group">
                                                <span class="input-group-text country-code">+</span>
                                                <input type="tel" id="whatsapp_number" name="whatsapp_number" class="form-control" 
                                                    placeholder="Enter WhatsApp number"
                                                    value="<?php echo isset($_SESSION['whatsapp_details']) ? $_SESSION['whatsapp_details']['member_mobile'] : ''; ?>"
                                                    required>
                                            </div>
                                            <small class="text-muted">Enter the mobile number (10 digits without country code for India)</small>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="country_code" class="form-label"><strong>Country Code</strong></label>
                                            <select id="country_code" name="country_code" class="form-control">
                                                <option value="91">India (+91)</option>
                                                <option value="1">USA/Canada (+1)</option>
                                                <option value="44">UK (+44)</option>
                                                <option value="61">Australia (+61)</option>
                                                <option value="971">UAE (+971)</option>
                                                <option value="65">Singapore (+65)</option>
                                                <option value="60">Malaysia (+60)</option>
                                                <option value="92">Pakistan (+92)</option>
                                                <option value="94">Sri Lanka (+94)</option>
                                                <option value="880">Bangladesh (+880)</option>
                                                <option value="20">Egypt (+20)</option>
                                                <option value="27">South Africa (+27)</option>
                                                <option value="55">Brazil (+55)</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Note:</strong> Clicking "Send via WhatsApp" will open WhatsApp Web/App with this message. You need to confirm sending.
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                No payment details found. Please save a payment first.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <?php if (isset($_SESSION['whatsapp_details'])): ?>
                        <button type="submit" class="btn btn-success whatsapp-btn">
                            <i class="fab fa-whatsapp whatsapp-icon"></i> Send via WhatsApp
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Print Receipt Template (Hidden) -->
<div class="print-receipt" id="printReceiptTemplate">
    <div class="receipt-template">
        <div class="receipt-header-template">
            <div class="receipt-title">Transaction Receipt</div>
            <div class="receipt-company">IVILAM CORPORATE PVT LTD</div>
            <div class="receipt-address">369, MAIN BAZAAR, UDHAGAMANDALAM,</div>
            <div class="receipt-address">THE NILGIRIS – 643001</div>
            <div class="receipt-address">CIN NO: U53200TN2025PTC179267</div>
        </div>
        
        <div class="receipt-title text-center"># Transaction Receipt</div>
        
        <div class="receipt-details-template">
            <div class="receipt-row-template">
                <span class="receipt-label-template">ID:</span>
                <span id="receipt-id"><?php echo isset($print_data['amount']) ? 'CHIT-' . rand(1000, 9999) : '8080'; ?></span>
            </div>
            <div class="receipt-row-template">
                <span class="receipt-label-template">Date:</span>
                <span id="receipt-date"><?php echo isset($print_data['created_at']) ? date('Y-m-d', strtotime($print_data['created_at'])) : '2026-02-07'; ?></span>
            </div>
            <div class="receipt-row-template">
                <span class="receipt-label-template">Type:</span>
                <span id="receipt-type">Income</span>
            </div>
            <div class="receipt-row-template">
                <span class="receipt-label-template">Mode:</span>
                <span id="receipt-mode">Cash</span>
            </div>
            <div class="receipt-row-template">
                <span class="receipt-label-template">Customer:</span>
                <span id="receipt-customer"><?php echo isset($print_data['member_name']) ? htmlspecialchars($print_data['member_name']) : 'siva cabs otp'; ?></span>
            </div>
            <div class="receipt-row-template">
                <span class="receipt-label-template">Mobile:</span>
                <span id="receipt-mobile"><?php echo isset($print_data['member_mobile']) ? $print_data['member_mobile'] : 'N/A'; ?></span>
            </div>
            <div class="receipt-row-template">
                <span class="receipt-label-template">Description:</span>
                <span id="receipt-description"><?php echo isset($print_data['month_name']) ? 'Chit Payment - ' . htmlspecialchars($print_data['month_name']) : 'siva cabs otp'; ?></span>
            </div>
            <div class="receipt-row-template">
                <span class="receipt-label-template">Category:</span>
                <span id="receipt-category">Chit Fund Payment</span>
            </div>
            <div class="receipt-row-template">
                <span class="receipt-label-template">Created By:</span>
                <span id="receipt-created-by">IVILAM CORPORATE PVT LTD</span>
            </div>
            <div class="receipt-row-template">
                <span class="receipt-label-template">Created At:</span>
                <span id="receipt-created-at"><?php echo isset($print_data['created_at']) ? date('d/m/Y, H:i:s', strtotime($print_data['created_at'])) : '07/02/2026, 08:02:53'; ?></span>
            </div>
        </div>
        
        <div class="receipt-amount-template" id="receipt-amount">
            ₹<?php echo isset($print_data['amount']) ? number_format($print_data['amount'], 2) : '3000.00'; ?>
        </div>
        
        <div class="receipt-footer-template">
            <div>Thank you for your payment!</div>
            <div>This is a computer-generated receipt.</div>
            <div>No signature required.</div>
        </div>
        
        <div class="receipt-watermark">PAID</div>
    </div>
</div>

<?php include('../../../require/footer.php'); ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const monthSelect = document.getElementById('month');
    const amountInput = document.getElementById('amount');
    const monthAmountInput = document.getElementById('month_amount');
    const monthAmountDisplay = document.getElementById('month_amount_display');
    const form = document.getElementById('chitForm');
    const chitSelect = document.getElementById('chits');
    const memberSelect = document.getElementById('member');
    const descriptionTextarea = document.getElementById('description');
    const customerPhoneInput = document.getElementById('customer_phone');
    const whatsappForm = document.getElementById('whatsappForm');
    
    // Initialize date pickers
    flatpickr('.datepicker', {
        dateFormat: 'd/m/Y',
        allowInput: true,
        defaultDate: "today"
    });
    
    // Function to update amount field based on month selection
    function updateAmountField() {
        const selectedOption = monthSelect.options[monthSelect.selectedIndex];
        
        if (selectedOption && selectedOption.value) {
            const monthValue = selectedOption.getAttribute('data-value');
            const displayAmount = selectedOption.getAttribute('data-display');
            const monthName = selectedOption.text.trim();
            
            monthAmountInput.value = monthValue;
            if (monthAmountDisplay) monthAmountDisplay.value = monthValue;
            amountInput.value = displayAmount;
            amountInput.removeAttribute('disabled');
            amountInput.setAttribute('max', monthValue);
            
            // Auto-fill description
            if (descriptionTextarea && !descriptionTextarea.value) {
                descriptionTextarea.value = `Chit Payment - ${monthName}`;
            }
            
            // Clear any previous validation
            clearValidation();
        } else {
            monthAmountInput.value = '';
            if (monthAmountDisplay) monthAmountDisplay.value = '';
            amountInput.value = '';
            amountInput.setAttribute('disabled', 'disabled');
        }
    }
    
    // Function to fetch customer name by phone
    function fetchCustomerName(phone) {
        if (!phone || phone.length < 10) return;
        
        fetch(`get_customer_name.php?phone=${encodeURIComponent(phone)}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.customer_name) {
                    // Try to find member in dropdown
                    for (let i = 0; i < memberSelect.options.length; i++) {
                        if (memberSelect.options[i].text.toLowerCase().includes(data.customer_name.toLowerCase())) {
                            memberSelect.selectedIndex = i;
                            // Trigger change to refresh months if needed
                            // In this page, selection triggers form submit usually, but we'll let the user decide.
                            break;
                        }
                    }
                }
            })
            .catch(error => console.error('Error fetching customer name:', error));
    }

    if (customerPhoneInput) {
        customerPhoneInput.addEventListener('blur', function() {
            fetchCustomerName(this.value);
        });
    }
    
    // Function to clear validation errors
    function clearValidation() {
        amountInput.classList.remove('is-invalid');
        const errorElement = document.getElementById('amount-error');
        if (errorElement) errorElement.textContent = '';
    }
    
    // Function to show validation error
    function showError(message) {
        amountInput.classList.add('is-invalid');
        const errorElement = document.getElementById('amount-error');
        if (errorElement) errorElement.textContent = message;
        amountInput.focus();
    }
    
    // Event listener for month selection change
    if (monthSelect) {
        monthSelect.addEventListener('change', updateAmountField);
        
        // Initialize if month is already selected
        if (monthSelect.value) {
            updateAmountField();
        }
    }
    
    // Real-time validation as user types
    if (amountInput) {
        amountInput.addEventListener('input', function() {
            const monthAmount = parseFloat(monthAmountInput.value);
            const enteredAmount = parseFloat(this.value);
            
            clearValidation();
            
            if (this.value && !isNaN(enteredAmount)) {
                if (enteredAmount > monthAmount) {
                    showError(`Amount cannot exceed ₹${monthAmount.toFixed(2)}`);
                } else if (enteredAmount < 0) {
                    showError('Amount cannot be negative');
                }
            }
        });
    }
    
    // Form submission validation
    if (form) {
        form.addEventListener('submit', function(e) {
            // Only validate if this is a save operation
            if (e.submitter && e.submitter.name === 'save') {
                const monthAmount = parseFloat(monthAmountInput.value);
                const enteredAmount = parseFloat(amountInput.value);
                
                clearValidation();
                
                // Validate amount
                if (!amountInput.value && !amountInput.disabled) {
                    e.preventDefault();
                    showError('Please enter an amount');
                    return;
                }
                
                if (amountInput.value && isNaN(enteredAmount)) {
                    e.preventDefault();
                    showError('Please enter a valid number');
                    return;
                }
                
                if (amountInput.value && enteredAmount > monthAmount) {
                    e.preventDefault();
                    showError(`Amount cannot exceed ₹${monthAmount.toFixed(2)}`);
                    return;
                }
                
                if (amountInput.value && enteredAmount < 0) {
                    e.preventDefault();
                    showError('Amount cannot be negative');
                    return;
                }
            }
        });
    }
    
    // Handle chit selection change
    if (chitSelect) {
        chitSelect.addEventListener('change', function() {
            // Create a temporary form to submit the selection
            const tempForm = document.createElement('form');
            tempForm.method = 'POST';
            tempForm.style.display = 'none';
            
            const chitInput = document.createElement('input');
            chitInput.type = 'hidden';
            chitInput.name = 'chits';
            chitInput.value = this.value;
            tempForm.appendChild(chitInput);
            
            document.body.appendChild(tempForm);
            tempForm.submit();
        });
    }
    
    // Handle member selection change
    if (memberSelect) {
        memberSelect.addEventListener('change', function() {
            // Create a temporary form to submit the selection
            const tempForm = document.createElement('form');
            tempForm.method = 'POST';
            tempForm.style.display = 'none';
            
            const chitInput = document.createElement('input');
            chitInput.type = 'hidden';
            chitInput.name = 'chits';
            chitInput.value = chitSelect.value;
            tempForm.appendChild(chitInput);
            
            const memberInput = document.createElement('input');
            memberInput.type = 'hidden';
            memberInput.name = 'member';
            memberInput.value = this.value;
            tempForm.appendChild(memberInput);
            
            document.body.appendChild(tempForm);
            tempForm.submit();
        });
    }
    
    // Handle refresh button
    const refreshBtn = document.querySelector('button[name="refresh"]');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function(e) {
            e.preventDefault();
            // Submit the form with refresh parameter
            const tempForm = document.createElement('form');
            tempForm.method = 'POST';
            tempForm.action = window.location.href;
            tempForm.style.display = 'none';
            
            const refreshInput = document.createElement('input');
            refreshInput.type = 'hidden';
            refreshInput.name = 'refresh';
            refreshInput.value = '1';
            tempForm.appendChild(refreshInput);
            
            document.body.appendChild(tempForm);
            tempForm.submit();
        });
    }
    
    // WhatsApp form validation and processing
    if (whatsappForm) {
        whatsappForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const whatsappNumber = document.getElementById('whatsapp_number');
            const countryCode = document.getElementById('country_code');
            const whatsappMessage = document.getElementById('whatsapp_message_hidden');
            
            // Clean the number (remove all non-digits)
            let cleanNumber = whatsappNumber.value.replace(/\D/g, '');
            
            // Validate number
            if (!cleanNumber) {
                alert('Please enter a WhatsApp number');
                whatsappNumber.focus();
                return false;
            }
            
            // Validate length (at least 10 digits for most countries)
            if (cleanNumber.length < 10) {
                alert('Please enter a valid 10-digit phone number');
                whatsappNumber.focus();
                return false;
            }
            
            // Remove leading 0 if present
            if (cleanNumber.startsWith('0')) {
                cleanNumber = cleanNumber.substring(1);
            }
            
            // For India, ensure it's exactly 10 digits
            if (countryCode.value === '91' && cleanNumber.length !== 10) {
                alert('Indian numbers must be exactly 10 digits (without country code)');
                whatsappNumber.focus();
                return false;
            }
            
            // Combine country code and number for WhatsApp URL
            const fullNumber = countryCode.value + cleanNumber;
            
            // Create WhatsApp URL
            const encodedMessage = encodeURIComponent(whatsappMessage.value);
            const whatsappUrl = `https://wa.me/${fullNumber}?text=${encodedMessage}`;
            
            // Open WhatsApp in new tab
            window.open(whatsappUrl, '_blank');
            
            // Submit the form to update the server
            setTimeout(() => {
                whatsappForm.submit();
            }, 100);
            
            return true;
        });
    }
    
    // Prevent form submission on Enter key in input fields
    document.querySelectorAll('input').forEach(input => {
        input.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
            }
        });
    });
    
    // Function to reset all filters
    function resetFilters() {
        document.getElementById('filter_chit').value = '';
        document.getElementById('filter_member').value = '';
        document.getElementById('filter_month').value = '';
        document.getElementById('filter_status').value = '';
        document.getElementById('filter_start_date').value = '';
        document.getElementById('filter_end_date').value = '';
        
        // Submit the form to apply empty filters
        document.getElementById('filterForm').submit();
    }
    
    // Auto-close alerts after 5 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 5000);
    
    // Clear form if this is a fresh page load
    if (window.performance && window.performance.navigation.type === window.performance.navigation.TYPE_RELOAD) {
        // This is a page reload, clear the form
        if (chitSelect) chitSelect.value = '';
        if (memberSelect) memberSelect.value = '';
        if (monthSelect) monthSelect.value = '';
        if (monthAmountInput) monthAmountInput.value = '';
        if (amountInput) amountInput.value = '';
    }
    
    // Auto-focus on WhatsApp number input when modal opens
    const whatsappModal = document.getElementById('whatsappModal');
    if (whatsappModal) {
        whatsappModal.addEventListener('shown.bs.modal', function () {
            const whatsappInput = document.getElementById('whatsapp_number');
            if (whatsappInput) {
                whatsappInput.focus();
                // Select the text for easy editing
                whatsappInput.select();
            }
        });
    }
    
    // Format WhatsApp number input as user types
    const whatsappInput = document.getElementById('whatsapp_number');
    if (whatsappInput) {
        whatsappInput.addEventListener('input', function(e) {
            let value = this.value.replace(/\D/g, '');
            
            // Format as XXX XXX XXXX if it's 10 digits
            if (value.length <= 10) {
                value = value.replace(/(\d{3})(\d{3})(\d{4})/, '$1 $2 $3');
            }
            
            this.value = value.trim();
        });
    }
});

// Function to view receipt details
function viewReceipt(memberName, chitAmount, monthName, paidAmount, paymentDate) {
    const receiptData = {
        memberName: memberName,
        chitAmount: chitAmount,
        monthName: monthName,
        paidAmount: paidAmount,
        paymentDate: paymentDate
    };
    
    // Create a modal to show receipt preview
    const receiptHTML = `
        <div class="modal fade" id="receiptPreviewModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
                    <div class="modal-body p-0">
                        <div class="receipt-preview-container" style="background: #fdfdfd; padding: 40px; position: relative;">
                            <!-- Header -->
                            <div style="text-align: center; margin-bottom: 30px;">
                                <div style="display: inline-block; width: 60px; height: 60px; background: var(--primary-color); border-radius: 15px; margin-bottom: 15px; display: flex; align-items: center; justify-content: center; margin-left: auto; margin-right: auto;">
                                    <i class="fas fa-file-invoice-dollar" style="color: white; font-size: 24px;"></i>
                                </div>
                                <h4 style="font-weight: 800; color: #1a1a1a; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 5px;">Transaction Receipt</h4>
                                <div style="color: #666; font-size: 0.85rem; font-weight: 700;">IVILAM CORPORATE PVT LTD</div>
                                <div style="color: #999; font-size: 0.7rem; margin-top: 5px;">CIN: U53200TN2025PTC179267</div>
                            </div>


                            <!-- Details Table -->
                            <div style="background: white; border-radius: 15px; padding: 25px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); margin-bottom: 30px; border: 1px solid #f0f0f0;">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 0.9rem;">
                                    <span style="color: #888;">Receipt ID</span>
                                    <span style="font-weight: 700; color: #333;">#CHIT-${Math.floor(10000 + Math.random() * 90000)}</span>
                                </div>
                                <div style="display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 0.9rem;">
                                    <span style="color: #888;">Date</span>
                                    <span style="font-weight: 700; color: #333;">${paymentDate}</span>
                                </div>
                                <div style="border-top: 1px dashed #eee; margin: 15px 0;"></div>
                                <div style="display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 0.9rem;">
                                    <span style="color: #888;">Customer</span>
                                    <span style="font-weight: 700; color: #333; text-transform: uppercase;">${memberName}</span>
                                </div>
                                <div style="display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 0.9rem;">
                                    <span style="color: #888;">Description</span>
                                    <span style="font-weight: 700; color: #333;">Chit Payment - ${monthName}</span>
                                </div>
                                <div style="display: flex; justify-content: space-between; font-size: 0.9rem;">
                                    <span style="color: #888;">Chit Scheme</span>
                                    <span style="font-weight: 700; color: #333;">₹${chitAmount}</span>
                                </div>
                            </div>

                            <!-- Total Amount -->
                            <div style="text-align: center; background: #f8faff; border-radius: 15px; padding: 30px; border: 1px solid #eef2ff;">
                                <div style="color: var(--primary-color); font-weight: 700; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 10px;">Amount Paid</div>
                                <div style="font-size: 2.5rem; font-weight: 900; color: var(--primary-color);">₹${paidAmount}</div>
                            </div>

                            <!-- Footer -->
                            <div style="text-align: center; margin-top: 30px;">
                                <div style="color: #28a745; font-weight: 700; font-size: 0.8rem; text-transform: uppercase; display: flex; align-items: center; justify-content: center; gap: 8px;">
                                    <i class="fas fa-check-circle"></i> Payment Verified
                                </div>
                                <div style="color: #999; font-size: 0.75rem; margin-top: 10px;">Thank you for choosing Ivilam!</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-center border-0 bg-white p-4">
                        <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal" style="border-radius: 12px; font-weight: 600;">Close</button>
                        <button type="button" class="btn btn-primary px-4" onclick="printReceiptPreview()" style="border-radius: 12px; font-weight: 600;">
                            <i class="fas fa-print me-2"></i> Print Receipt
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Remove existing modal if any
    const existingModal = document.getElementById('receiptPreviewModal');
    if (existingModal) {
        existingModal.remove();
    }
    
    // Add the modal to the page
    document.body.insertAdjacentHTML('beforeend', receiptHTML);
    
    // Show the modal
    const modal = new bootstrap.Modal(document.getElementById('receiptPreviewModal'));
    modal.show();
}

// Function to print receipt
function printReceipt() {
    const printContent = document.getElementById('printReceiptTemplate').innerHTML;
    const originalContent = document.body.innerHTML;
    
    document.body.innerHTML = printContent;
    window.print();
    document.body.innerHTML = originalContent;
    window.location.reload();
}

// Function to print receipt preview
function printReceiptPreview() {
    const modal = document.getElementById('receiptPreviewModal');
    const container = modal.querySelector('.receipt-preview-container').cloneNode(true);
    const printWindow = window.open('', '_blank');
    
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Print Receipt</title>
            <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
            <style>
                body { font-family: 'Inter', sans-serif; padding: 20px; color: #000; }
                .receipt-preview-container {
                    width: 450px;
                    margin: 0 auto;
                    background: #fff;
                    padding: 40px;
                    border: 1px solid #eee;
                }
                @media print {
                    @page { margin: 0; }
                    body { margin: 1cm; }
                }
            </style>
        </head>
        <body>
            ${container.outerHTML}
        </body>
        </html>
    `);
    
    printWindow.document.close();
    printWindow.focus();
    setTimeout(() => {
        printWindow.print();
        printWindow.close();
    }, 500);
}

// Function to download receipt as image
function downloadReceiptAsImage() {
    const receiptElement = document.querySelector('#receiptPreviewModal .receipt-template');
    
    html2canvas(receiptElement).then(canvas => {
        const link = document.createElement('a');
        link.download = 'chit-receipt-' + new Date().getTime() + '.png';
        link.href = canvas.toDataURL('image/png');
        link.click();
    });
}

// Function to share via WhatsApp
function shareViaWhatsApp() {
    const memberName = "<?php echo isset($print_data['member_name']) ? $print_data['member_name'] : ''; ?>";
    const amount = "<?php echo isset($print_data['amount']) ? number_format($print_data['amount'], 2) : '0.00'; ?>";
    const monthName = "<?php echo isset($print_data['month_name']) ? $print_data['month_name'] : ''; ?>";
    const date = "<?php echo isset($print_data['created_at']) ? date('d M Y', strtotime($print_data['created_at'])) : date('d M Y'); ?>";
    
    const message = `*Chit Fund Payment Receipt*\n\n` +
                   `*Member Name:* ${memberName}\n` +
                   `*Amount Paid:* ₹${amount}\n` +
                   `*Month:* ${monthName}\n` +
                   `*Date:* ${date}\n\n` +
                   `*Thank you for your payment!*`;
    
    const encodedMessage = encodeURIComponent(message);
    const whatsappUrl = `https://wa.me/?text=${encodedMessage}`;
    
    window.open(whatsappUrl, '_blank');
}
</script>
</body>
</html>