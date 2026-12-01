<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set default timezone
date_default_timezone_set('Asia/Kolkata');

// Handle AJAX requests first
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Initialize without including headers
        $configPath = realpath(__DIR__ . '/../../config/config.inc.php');
        if (!file_exists($configPath)) {
            throw new Exception("Configuration file missing");
        }
        
        require_once($configPath);
        
        // Start session if needed
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['usertypeid'])) {
            throw new Exception("Unauthorized access");
        }
        
        header('Content-Type: application/json');
        
        // Handle member saving
        if (isset($_POST['action']) && $_POST['action'] === 'save_member') {
            $member_id = isset($_POST['member_id']) ? (int)$_POST['member_id'] : 0;
            $member_name = trim($_POST['member_name'] ?? '');
            $row_index = (int)$_POST['row_index'];
            $chit_id = (int)$_POST['chit_id'];
            
            if (empty($member_name)) {
                throw new Exception("Member name cannot be empty");
            }
            
            if (!$db) {
                throw new Exception("Database connection failed");
            }
            
            $db->beginTransaction();
            
            if ($member_id > 0) {
                $stmt = $db->prepare("UPDATE chit_members SET name = ? WHERE id = ? AND chit_id = ?");
                if (!$stmt->execute([$member_name, $member_id, $chit_id])) {
                    throw new Exception("Failed to update member");
                }
            } else {
                $stmt = $db->prepare("INSERT INTO chit_members (chit_id, name) VALUES (?, ?)");
                if (!$stmt->execute([$chit_id, $member_name])) {
                    throw new Exception("Failed to add member");
                }
                $member_id = $db->lastInsertId();
            }
            
            // Get monthly amount for response
            $stmt = $db->prepare("SELECT chit_amount/no_of_members as monthly_amount FROM chit_master WHERE id = ?");
            $stmt->execute([$chit_id]);
            $chit = $stmt->fetch();
            
            $db->commit();
            
            echo json_encode([
                'success' => true,
                'member_id' => $member_id,
                'member_name' => $member_name,
                'row_index' => $row_index,
                'monthly_amount' => $chit['monthly_amount']
            ]);
            exit;
        }
        
        // Handle payment saving
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Invalid JSON data");
        }
        
        if (!isset($data['chit_id']) || !isset($data['payments']) || !is_array($data['payments'])) {
            throw new Exception("Invalid payment data");
        }
        
        $chit_id = (int)$data['chit_id'];
        
        if (!$db) {
            throw new Exception("Database connection failed");
        }
        
        $db->beginTransaction();
        
        foreach ($data['payments'] as $payment) {
            if (!isset($payment['member_id']) || !isset($payment['month_year']) || !isset($payment['amount'])) {
                continue;
            }
            
            $amount = (float)$payment['amount'];
            if ($amount < 0) {
                continue;
            }
            
            // Get month date from monthly_chit_master
            $stmt = $db->prepare("SELECT month_date FROM monthly_chit_master WHERE chit_master_id = ? AND month_name = ?");
            $stmt->execute([$chit_id, $payment['month_year']]);
            $month_data = $stmt->fetch();
            
            if (!$month_data) {
                continue;
            }
            
            $db_month_format = $month_data['month_date'];
                
            $stmt = $db->prepare("SELECT id FROM chit_payments WHERE chit_id = ? AND member_id = ? AND month_year = ?");
            $stmt->execute([$chit_id, $payment['member_id'], $db_month_format]);
            $existing = $stmt->fetch();
            
            if ($existing) {
                $stmt = $db->prepare("UPDATE chit_payments SET amount = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$amount, $existing['id']]);
            } else {
                $stmt = $db->prepare("INSERT INTO chit_payments (chit_id, member_id, month_year, amount, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())");
                $stmt->execute([$chit_id, $payment['member_id'], $db_month_format, $amount]);
            }
        }
        
        $db->commit();
        
        echo json_encode(['success' => true, 'message' => 'Payments saved successfully']);
        exit;
        
    } catch (Exception $e) {
        if (isset($db) && $db->inTransaction()) {
            $db->rollBack();
        }
        
        header('Content-Type: application/json');
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// Regular page load handling
$configPath = realpath(__DIR__ . '/../../config/config.inc.php');
$headerPath = realpath(__DIR__ . '/../../require/header.php');

if (!file_exists($configPath) || !file_exists($headerPath)) {
    die("Required files are missing");
}

require_once($configPath);
require_once($headerPath);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usertypeid'])) {
    header("Location: login.php");
    exit;
}

$chit_id = isset($_GET['chit_id']) ? (int)$_GET['chit_id'] : 0;

// Fetch chit details
try {
    $stmt = $db->prepare("SELECT * FROM chit_master WHERE id = ? AND created_by = ?");
    if (!$stmt->execute([$chit_id, $_SESSION['usertypeid']])) {
        throw new Exception("Failed to fetch chit details");
    }
    $chit = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$chit) {
        throw new Exception("Chit not found or unauthorized access");
    }
    
    // Calculate monthly amount
    $chit['monthly_amount'] = $chit['chit_amount'] / $chit['no_of_members'];
    
    // Fetch members
    $stmt = $db->prepare("SELECT * FROM chit_members WHERE chit_id = ? ORDER BY id");
    if (!$stmt->execute([$chit_id])) {
        throw new Exception("Failed to fetch members");
    }
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $current_member_count = count($members);
    
    // Add empty slots if needed
    if ($current_member_count < $chit['no_of_members']) {
        $empty_slots = $chit['no_of_members'] - $current_member_count;
        for ($i = 0; $i < $empty_slots; $i++) {
            $members[] = ['name' => '', 'id' => null];
        }
    }
    
    // Allow for extra rows
    $table_rows = max($chit['no_of_members'], $current_member_count);
    if (count($members) < $table_rows) {
        $extra_rows = $table_rows - count($members);
        for ($i = 0; $i < $extra_rows; $i++) {
            $members[] = ['name' => '', 'id' => null];
        }
    }
    
    // Fetch payment data
    $stmt = $db->prepare("SELECT member_id, DATE_FORMAT(month_year, '%b %Y') as month_year, amount FROM chit_payments WHERE chit_id = ?");
    if (!$stmt->execute([$chit_id])) {
        throw new Exception("Failed to fetch payments");
    }
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $paymentMap = [];
    foreach ($payments as $payment) {
        $paymentMap[$payment['member_id']][$payment['month_year']] = $payment['amount'];
    }
    
    // Fetch months from monthly_chit_master - MODIFIED to include month_value2
    $stmt = $db->prepare("SELECT month_name, month_date, month_value, month_value2 FROM monthly_chit_master WHERE chit_master_id = ? ORDER BY month_date");
    if (!$stmt->execute([$chit_id])) {
        throw new Exception("Failed to fetch months");
    }
    $monthHeaders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $_SESSION['error'] = "Error: " . $e->getMessage();
    header("Location: chitList.htm");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chit Details - #<?= htmlspecialchars($chit['id']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        .table-responsive { overflow-x: auto; }
        .month-header { background-color: #f8f9fa; position: sticky; left: 0; }
        .member-name { position: sticky; left: 0; background-color: white; min-width: 150px; }
        .paid-amount { background-color: #e6f7e6; }
        .balance-amount { background-color: #ffe6e6; }
        .month-cell { min-width: 120px; }
        .save-message {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            display: none;
        }
        .edit-member-btn { cursor: pointer; margin-left: 5px; }
        .member-name-display {
            display: inline-block;
            max-width: 120px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            vertical-align: middle;
        }
        .member-name-input { display: none; width: 120px; }
        .not-assigned { color: #6c757d; font-style: italic; }
        .payment-inputs { display: flex; gap: 5px; }
        .payment-inputs input { width: 80px; }
        .extra-row { background-color: #f8f9fa; }
        .month-value { font-size: 0.8rem; color: #6c757d; }
    </style>
</head>
<body>
<div class="content-page">
    <div class="content">
        <div class="container-fluid">
            <div class="container py-4">
                <div id="saveMessage" class="save-message alert alert-dismissible fade show" role="alert">
                    <span id="saveMessageText"></span>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="mb-0"><?= htmlspecialchars($chit['chit_name']) ?></h2>
                        <small class="text-muted">Chit Details - #<?= htmlspecialchars($chit['id']) ?></small>
                    </div>
                    <a href="chitList.htm" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Back to Chits
                    </a>
                </div>
                
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h5 class="card-title">₹<?= number_format($chit['chit_amount'], 2) ?></h5>
                                <p class="card-text text-muted">Chit Amount</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h5 class="card-title"><?= htmlspecialchars($chit['no_of_members']) ?></h5>
                                <p class="card-text text-muted">Members</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h5 class="card-title"><?= count($monthHeaders) ?></h5>
                                <p class="card-text text-muted">Months</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Payment Details</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered" id="chitDetailsTable">
                                <thead>
                                    <tr>
                                        <th class="month-header">S.No</th>
                                        <th class="month-header">Member Name</th>
                                        <?php foreach ($monthHeaders as $header): ?>
                                            <th class="text-center month-cell">
                                                <?= htmlspecialchars($header['month_name']) ?><br>
                                                <small class="month-value">₹<?= number_format($header['month_value'], 2) ?></small>
                                            </th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($members as $index => $member): 
                                        $member_id = $member['id'] ?? null;
                                        $member_name = $member['name'] ?? '';
                                        $is_extra_row = $index >= $chit['no_of_members'];
                                    ?>
                                    <tr data-row-index="<?= $index ?>" <?= $is_extra_row ? 'class="extra-row"' : '' ?>>
                                        <td class="member-name"><?= $index + 1 ?></td>
                                        <td class="member-name">
                                            <div class="member-name-container">
                                                <span class="member-name-display <?= !$member_id ? 'not-assigned' : '' ?>">
                                                    <?= $member_id ? htmlspecialchars($member_name) : 'Not assigned' ?>
                                                </span>
                                                <input type="text" 
                                                       class="form-control form-control-sm member-name-input" 
                                                       value="<?= htmlspecialchars($member_name) ?>" 
                                                       placeholder="Member name">
                                                <i class="fas fa-edit edit-member-btn text-primary" 
                                                   title="Edit member"></i>
                                            </div>
                                            <input type="hidden" class="member-id" value="<?= $member_id ?>">
                                        </td>
                                        <?php foreach ($monthHeaders as $header): 
                                            $month = $header['month_name'];
                                            $month_value = $header['month_value2'] > 0 ? $header['month_value2'] : $header['month_value'];
                                            $is_paid = $member_id && isset($paymentMap[$member_id][$month]);
                                            $paid_amount = $is_paid ? $paymentMap[$member_id][$month] : 0;
                                            $balance_amount = $month_value - $paid_amount;
                                        ?>
                                            <td class="text-center month-cell">
                                                <?php if ($member_id || $is_extra_row): ?>
                                                    <div class="payment-inputs">
                                                        <input type="number" 
                                                               class="form-control form-control-sm paid-amount" 
                                                               value="<?= $is_paid ? $paid_amount : '' ?>" 
                                                               placeholder="Paid"
                                                               data-member="<?= $member_id ?: 'new_'.$index ?>"
                                                               data-month="<?= htmlspecialchars($month) ?>"
                                                               min="0" 
                                                               max="<?= $month_value ?>"
                                                               step="0.01"
                                                               <?= !$member_id ? 'disabled' : '' ?>>
                                                        <input type="number" 
                                                               class="form-control form-control-sm balance-amount" 
                                                               value="<?= $balance_amount ?>" 
                                                               placeholder="Balance"
                                                               readonly
                                                               <?= !$member_id ? 'disabled' : '' ?>>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <div class="d-flex justify-content-end mt-4">
                    <button class="btn btn-primary me-2" id="saveChanges">
                        <i class="fas fa-save me-1"></i> Save Changes
                    </button>
                    <button class="btn btn-outline-secondary" id="printReport">
                        <i class="fas fa-print me-1"></i> Print Report
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(document).ready(function() {
    // Update balance when paid amount changes
    $(document).on('input', '.paid-amount', function() {
        const paidInput = $(this);
        const balanceInput = paidInput.siblings('.balance-amount');
        const maxAmount = parseFloat(paidInput.attr('max')) || 0;
        const paidValue = parseFloat(paidInput.val()) || 0;
        
        if (paidValue > maxAmount) {
            paidInput.val(maxAmount);
            balanceInput.val(0);
        } else {
            balanceInput.val((maxAmount - paidValue).toFixed(2));
        }
    });
    
    // Member name editing functionality
    $(document).on('click', '.edit-member-btn', function(e) {
        e.stopPropagation();
        const container = $(this).closest('.member-name-container');
        const display = container.find('.member-name-display');
        const input = container.find('.member-name-input');
        const row = container.closest('tr');
        const memberIdInput = row.find('.member-id');
        
        if (input.is(':visible')) {
            const newName = input.val().trim();
            const memberId = memberIdInput.val() || 0;
            const rowIndex = row.data('row-index');
            
            if (newName === '') {
                showMessage('Member name cannot be empty', 'warning');
                input.focus();
                return;
            }
            
            const btn = $(this);
            btn.removeClass('fa-edit').addClass('fa-spinner fa-spin');
            
            $.ajax({
                url: window.location.href,
                method: 'POST',
                dataType: 'json',
                data: {
                    action: 'save_member',
                    member_id: memberId,
                    member_name: newName,
                    row_index: rowIndex,
                    chit_id: <?= $chit_id ?>
                },
                success: function(response) {
                    if (response.success) {
                        display.text(response.member_name).removeClass('not-assigned');
                        memberIdInput.val(response.member_id);
                        row.find('.paid-amount').prop('disabled', false)
                            .attr('data-member', response.member_id)
                            .siblings('.balance-amount')
                            .prop('disabled', false);
                        showMessage('Member saved successfully', 'success');
                    } else {
                        showMessage(response.message || 'Error saving member', 'danger');
                        input.val(display.text());
                    }
                },
                error: function(xhr) {
                    showMessage('Error saving member: ' + (xhr.responseJSON?.message || 'Server error'), 'danger');
                    input.val(display.text());
                },
                complete: function() {
                    btn.removeClass('fa-spinner fa-spin').addClass('fa-edit');
                    input.hide();
                    display.show();
                }
            });
        } else {
            display.hide();
            input.val('').show().focus();
        }
    });
    
    // Save payment changes
    $('#saveChanges').click(function() {
        const changes = [];
        let hasChanges = false;
        
        $('.paid-amount:not(:disabled)').each(function() {
            const paidInput = $(this);
            const memberId = paidInput.data('member');
            const month = paidInput.data('month');
            const amount = parseFloat(paidInput.val()) || 0;
            const originalValue = paidInput.data('original-value') || 0;
            
            if (memberId && month && amount >= 0 && amount !== originalValue) {
                changes.push({
                    member_id: memberId,
                    month_year: month,
                    amount: amount
                });
                hasChanges = true;
            }
        });
        
        if (!hasChanges) {
            showMessage('No changes to save', 'warning');
            return;
        }
        
        const saveBtn = $('#saveChanges');
        const originalText = saveBtn.html();
        saveBtn.prop('disabled', true);
        saveBtn.html('<i class="fas fa-spinner fa-spin me-1"></i> Saving...');
        
        $.ajax({
            url: window.location.href,
            method: 'POST',
            contentType: 'application/json',
            dataType: 'json',
            data: JSON.stringify({
                chit_id: <?= $chit_id ?>,
                payments: changes
            }),
            success: function(response) {
                if (response.success) {
                    showMessage(response.message || 'Payments saved successfully', 'success');
                    // Update original values
                    $('.paid-amount').each(function() {
                        $(this).data('original-value', parseFloat($(this).val()) || 0);
                    });
                } else {
                    showMessage(response.message || 'Error saving payments', 'danger');
                }
            },
            error: function(xhr) {
                showMessage('Error saving payments: ' + (xhr.responseJSON?.message || 'Server error'), 'danger');
            },
            complete: function() {
                saveBtn.prop('disabled', false);
                saveBtn.html(originalText);
            }
        });
    });
    
    // Initialize original values for payments
    $('.paid-amount').each(function() {
        $(this).data('original-value', parseFloat($(this).val()) || 0);
    });
    
    // Print report
    $('#printReport').click(function() {
        window.print();
    });
    
    // Show messages
    function showMessage(text, type) {
        const messageDiv = $('#saveMessage');
        messageDiv.removeClass('alert-success alert-warning alert-danger')
                 .addClass('alert-' + type);
        $('#saveMessageText').text(text);
        messageDiv.fadeIn();
        
        setTimeout(() => {
            messageDiv.fadeOut();
        }, 5000);
    }
});
</script>
</body>
</html>
<?php 
// Include footer if needed
$footerPath = realpath(dirname(__FILE__) . '/../../../require/footer.php');
if (file_exists($footerPath)) {
    include($footerPath);
}
?>