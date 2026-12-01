<?php
include('../../config/config.inc.php'); 
include('../../require/header.php');

$successMsg = '';
$errorMsg = '';

$userId = $_SESSION['usertypeid'] ?? 0;
$usertype = $_SESSION['usertype'] ?? '';
$createdbyname = '';
$masteradminId = null;

// Set masteradminId based on usertype
if ($usertype === 'subuser') {
    $stmt = $db->prepare("SELECT subadmin FROM staffs WHERE id = ?");
    $stmt->execute([$userId]);
    $subadminId = $stmt->fetchColumn();

    $stmt = $db->prepare("SELECT masterid FROM subadmin WHERE id = ?");
    $stmt->execute([$subadminId]);
    $masteradminId = $stmt->fetchColumn();
} elseif ($usertype === 'subadmin') {
    $stmt = $db->prepare("SELECT masterid FROM subadmin WHERE id = ?");
    $stmt->execute([$userId]);
    $masteradminId = $stmt->fetchColumn();
} elseif ($usertype === 'admin') {
    $masteradminId = $userId;
}

// POST submission: Save transaction
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $transaction_date = $_POST['transaction_date'] ?? date('Y-m-d');
    $transaction_type = $_POST['transaction_type'] ?? 'income';
    $transaction_mode = $_POST['transaction_mode'] ?? 'cash';
    $customer_name = $_POST['customer_name'] ?? '';
    $customer_phone = $_POST['customer_phone'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $amount = $_POST['amount'] ?? 0;
    $created_by = $userId;
    $work_status_id = $_POST['work_status'] ?? 1;
    $category_id = $_POST['category_id'] ?? null;
    $chit_id = ($category_id == 5 && !empty($_POST['chit_id'])) ? $_POST['chit_id'] : null;
    $renewal_date = !empty($_POST['renewal_date']) ? $_POST['renewal_date'] : null;

    // Set creator name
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

    // Validation
    if ($description === '') {
        $errorMsg = "Description is required.";
    } elseif (!is_numeric($amount) || floatval($amount) <= 0) {
        $errorMsg = "Please enter a valid amount greater than zero.";
    } elseif (empty($category_id)) {
        $errorMsg = "Please select a category.";
    } elseif ($renewal_date && $renewal_date < $transaction_date) {
        $errorMsg = "Renewal date cannot be before transaction date.";
    } else {
        try {
            $stmt = $db->prepare("INSERT INTO incomeexpense 
                (transaction_date, transaction_type, transaction_mode, customer_name, customer_phone, description, amount, created_by, createdbyname, work_status_id, category_id, chit_id, renewal_date) 
                VALUES 
                (:transaction_date, :transaction_type, :transaction_mode, :customer_name, :customer_phone, :description, :amount, :created_by, :createdbyname, :work_status_id, :category_id, :chit_id, :renewal_date)");

            $stmt->bindParam(':transaction_date', $transaction_date);
            $stmt->bindParam(':transaction_type', $transaction_type);
            $stmt->bindParam(':transaction_mode', $transaction_mode);
            $stmt->bindParam(':customer_name', $customer_name);
            $stmt->bindParam(':customer_phone', $customer_phone);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':amount', $amount);
            $stmt->bindParam(':created_by', $created_by);
            $stmt->bindParam(':createdbyname', $createdbyname);
            $stmt->bindParam(':work_status_id', $work_status_id);
            $stmt->bindParam(':category_id', $category_id);
            $stmt->bindParam(':chit_id', $chit_id);
            $stmt->bindParam(':renewal_date', $renewal_date);

            if ($stmt->execute()) {
                $transactionId = $db->lastInsertId();
                $_SESSION['successMsg'] = "Transaction saved successfully.";
                $_SESSION['lastTransactionId'] = $transactionId;
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
            } else {
                $errorMsg = "Failed to save transaction.";
            }
        } catch (PDOException $e) {
            $errorMsg = "Error: " . $e->getMessage();
        }
    }
}

// Success message after redirect
if (isset($_SESSION['successMsg'])) {
    $successMsg = $_SESSION['successMsg'];
    unset($_SESSION['successMsg']);
}

// Fetch last transaction details for printing
$lastTransaction = null;
if (isset($_SESSION['lastTransactionId'])) {
    $transactionId = $_SESSION['lastTransactionId'];
    unset($_SESSION['lastTransactionId']);
    
    try {
        $stmt = $db->prepare("SELECT ie.*, c.name as category_name, ws.name as work_status_name 
                             FROM incomeexpense ie 
                             LEFT JOIN category c ON ie.category_id = c.id 
                             LEFT JOIN work_status ws ON ie.work_status_id = ws.id 
                             WHERE ie.id = ? AND ie.created_by = ?");
        $stmt->execute([$transactionId, $userId]);
        $lastTransaction = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Ignore error
    }
}

// Check for renewal data from session storage
$renewalData = [];
if (isset($_SESSION['renewal_data'])) {
    $renewalData = $_SESSION['renewal_data'];
    unset($_SESSION['renewal_data']);
}

// Form data setup
$formData = ($successMsg && empty($renewalData)) ? [
    'transaction_date' => date('Y-m-d'),
    'transaction_type' => 'income',
    'transaction_mode' => 'cash',
    'customer_name' => '',
    'customer_phone' => '',
    'description' => '',
    'amount' => '0.00',
    'work_status' => '',
    'category_id' => '',
    'renewal_date' => ''
] : [
    'transaction_date' => $renewalData['transaction_date'] ?? $_POST['transaction_date'] ?? date('Y-m-d'),
    'transaction_type' => $renewalData['transaction_type'] ?? $_POST['transaction_type'] ?? 'income',
    'transaction_mode' => $renewalData['transaction_mode'] ?? $_POST['transaction_mode'] ?? 'cash',
    'customer_name' => $renewalData['customer_name'] ?? $_POST['customer_name'] ?? '',
    'customer_phone' => $renewalData['customer_phone'] ?? $_POST['customer_phone'] ?? '',
    'description' => $renewalData['description'] ?? $_POST['description'] ?? '',
    'amount' => $renewalData['amount'] ?? $_POST['amount'] ?? '0.00',
    'work_status' => $renewalData['work_status'] ?? $_POST['work_status'] ?? '',
    'category_id' => $renewalData['category_id'] ?? $_POST['category_id'] ?? '',
    'chit_id' => $renewalData['chit_id'] ?? $_POST['chit_id'] ?? '',
    'renewal_date' => $renewalData['renewal_date'] ?? $_POST['renewal_date'] ?? ''
];

// Load categories
try {
    $stmtCategory = $db->prepare("SELECT id, name FROM category WHERE created_by = ? ORDER BY name ASC");
    $stmtCategory->execute([$masteradminId]);
    $categories = $stmtCategory->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categories = [];
}

// Load Chits
try {
    $stmtChit = $db->prepare("SELECT id, chit_name, chit_amount FROM chit_master ORDER BY id DESC");
    $stmtChit->execute();
    $chits = $stmtChit->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $chits = [];
}

// Load work status options
try {
    $stmtWorkStatus = $db->prepare("SELECT id, name FROM work_status WHERE created_by = ? ORDER BY name ASC");
    $stmtWorkStatus->execute([$masteradminId]);
    $workStatusOptions = $stmtWorkStatus->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $workStatusOptions = [];
}

// Load recent transactions
try {
    $stmtRecent = $db->prepare("SELECT transaction_date, description, transaction_type, amount 
                               FROM incomeexpense 
                               WHERE created_by = ? 
                               ORDER BY transaction_date DESC, id DESC 
                               LIMIT 5");
    $stmtRecent->execute([$userId]);
    $recentTransactions = $stmtRecent->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recentTransactions = [];
}

// Calculate balance
try {
    $stmtBalance = $db->prepare("SELECT 
        SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END) AS total_income,
        SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END) AS total_expense
        FROM incomeexpense
        WHERE created_by = ?");
    $stmtBalance->execute([$userId]);
    $balanceData = $stmtBalance->fetch(PDO::FETCH_ASSOC);
    $currentBalance = ($balanceData['total_income'] ?? 0) - ($balanceData['total_expense'] ?? 0);
} catch (PDOException $e) {
    $currentBalance = 0;
}

// Today's income & expense
$today = date('Y-m-d');
try {
    $stmtToday = $db->prepare("SELECT 
        SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END) AS today_income,
        SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END) AS today_expense
        FROM incomeexpense
        WHERE created_by = ? AND transaction_date = ?");
    $stmtToday->execute([$userId, $today]);
    $todayData = $stmtToday->fetch(PDO::FETCH_ASSOC);
    $todayIncome = $todayData['today_income'] ?? 0;
    $todayExpense = $todayData['today_expense'] ?? 0;
} catch (PDOException $e) {
    $todayIncome = 0;
    $todayExpense = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Transaction</title>
    <style>
        .renewal-badge {
            background: #ffc107;
            color: #000;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 12px;
            margin-left: 5px;
        }
        .renewal-soon {
            background: #fd7e14;
            color: white;
        }
        .renewal-overdue {
            background: #dc3545;
            color: white;
        }
    </style>
</head>
<body>
<!-- Main Content -->
<div class="content-page">
    <div class="content container-fluid" style="min-height: 85vh;">
        <div class="row mt-4">
            <div class="col-lg-8">
                <div class="card shadow">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Add New Transaction</h5>
                        <div>
                             
                            <a href="transactionList.htm" class="btn btn-outline-secondary btn-sm">← Back to List</a>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if ($successMsg): ?>
                            <div class="alert alert-success d-flex justify-content-between align-items-center">
                                <span><?= htmlspecialchars($successMsg) ?></span>
                                <?php if ($lastTransaction): ?>
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="printTransaction()">
                                        <i class="fas fa-print"></i> Print Receipt
                                    </button>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($errorMsg): ?>
                            <div class="alert alert-danger"><?= htmlspecialchars($errorMsg) ?></div>
                        <?php endif; ?>

                        <form action="" method="POST" id="transactionForm">
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label class="form-label">Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" name="transaction_date" value="<?= htmlspecialchars($formData['transaction_date']) ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label d-block">Type <span class="text-danger">*</span></label>
                                    <div class="btn-group w-100">
                                        <input type="radio" class="btn-check" name="transaction_type" id="income" value="income" <?= ($formData['transaction_type'] === 'income') ? 'checked' : '' ?> required>
                                        <label class="btn btn-outline-success" for="income">Income</label>
                                        <input type="radio" class="btn-check" name="transaction_type" id="expense" value="expense" <?= ($formData['transaction_type'] === 'expense') ? 'checked' : '' ?>>
                                        <label class="btn btn-outline-danger" for="expense">Expense</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Mode <span class="text-danger">*</span></label>
                                    <select class="form-select" name="transaction_mode" required>
                                        <?php
                                        // Load transaction modes from DB only.
                                        try {
                                            $stmtModes = $db->prepare("SELECT mode_key, label FROM transaction_modes ORDER BY id ASC");
                                            $stmtModes->execute();
                                            $modesFromDb = $stmtModes->fetchAll(PDO::FETCH_ASSOC);
                                            // If table exists but is empty, fall back to default list
                                            if (empty($modesFromDb)) {
                                                $modesFromDb = [
                                                    ['mode_key' => 'cash', 'label' => 'Cash'],
                                                    ['mode_key' => 'upi', 'label' => 'UPI'],
                                                    ['mode_key' => 'card', 'label' => 'Card'],
                                                    ['mode_key' => 'bank_transfer', 'label' => 'Bank Transfer']
                                                ];
                                            }
                                        } catch (PDOException $e) {
                                            // Fallback list if DB table is missing or query fails
                                            $modesFromDb = [
                                                ['mode_key' => 'cash', 'label' => 'Cash'],
                                                ['mode_key' => 'upi', 'label' => 'UPI'],
                                                ['mode_key' => 'card', 'label' => 'Card'],
                                                ['mode_key' => 'bank_transfer', 'label' => 'Bank Transfer']
                                            ];
                                        }

                                        foreach ($modesFromDb as $m) {
                                            $key = htmlspecialchars($m['mode_key']);
                                            $label = htmlspecialchars($m['label']);
                                            $sel = ($key === $formData['transaction_mode']) ? 'selected' : '';
                                            echo "<option value=\"$key\" $sel>$label</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Customer Phone</label>
                                    <input type="tel" class="form-control" name="customer_phone" id="customer_phone" 
                                           value="<?= htmlspecialchars($formData['customer_phone']) ?>" 
                                           onblur="fetchCustomerName(this.value)"
                                           placeholder="Enter phone number">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Customer Name</label>
                                    <input type="text" class="form-control" name="customer_name" id="customer_name" 
                                           value="<?= htmlspecialchars($formData['customer_name']) ?>"
                                           placeholder="Customer name">
                                </div>
                            </div>

                            <!-- Category -->
                            <div class="mb-3">
                                <label class="form-label">Category <span class="text-danger">*</span></label>
                                <select class="form-select" name="category_id" required>
                                    <option value="">-- Select Category --</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['id'] ?>" <?= ($formData['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cat['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Description <span class="text-danger">*</span></label>
                                <textarea class="form-control" name="description" rows="3" required placeholder="Enter transaction description"><?= htmlspecialchars($formData['description']) ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Amount <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">₹</span>
                                    <input type="number" step="0.01" min="0.01" class="form-control" name="amount" value="<?= htmlspecialchars($formData['amount']) ?>" required placeholder="0.00">
                                </div>
                            </div>

                            <!-- Work Status -->
                            <div class="row">
                            <div class="mb-3 col-md-8">
                                <label class="form-label">Work Status</label>
                                <select class="form-select" name="work_status" id="work_status" onchange="toggleRenewalDate()">
                                    <option value="">-- Select Status --</option>
                                    <?php foreach ($workStatusOptions as $status): ?>
                                        <option value="<?= $status['id'] ?>" <?= ($formData['work_status'] == $status['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($status['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <!-- Renewal Date Field -->
                            
                            <div class="mb-3 col-md-4" id="renewal_date_field">
                                <label class="form-label">Renewal Date</label>
                                <input type="date" class="form-control" name="renewal_date" id="renewal_date" 
                                       value="<?= htmlspecialchars($formData['renewal_date']) ?>"
                                       placeholder="Select renewal date">
                                <div class="form-text">Set a renewal date for recurring transactions</div>
                            </div>
                           
                            
                             </div>

                            

                            <div class="d-flex justify-content-between align-items-center">
                                <button type="reset" class="btn btn-light">Reset Form</button>
                                <div>
                                    <!--<button type="submit" name="save_and_new" value="1" class="btn btn-success me-2">-->
                                    <!--    Save & Add New-->
                                    <!--</button>-->
                                    <button type="submit" class="btn btn-primary">Save Transaction</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Right Sidebar -->
            <div class="col-lg-4">
                <div class="card shadow mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6>Recent Transactions</h6>
                        <a href="transactionList.php" class="btn btn-outline-primary btn-sm">View All</a>
                    </div>
                    <div class="list-group list-group-flush">
                        <?php if (!empty($recentTransactions)): ?>
                            <?php foreach ($recentTransactions as $tran): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <div class="flex-grow-1">
                                        <strong><?= htmlspecialchars($tran['description']) ?></strong><br>
                                        <small class="text-muted"><?= date('M d, Y', strtotime($tran['transaction_date'])) ?></small>
                                    </div>
                                    <span class="badge <?= ($tran['transaction_type'] === 'income') ? 'bg-success' : 'bg-danger' ?>">
                                        <?= ($tran['transaction_type'] === 'income') ? '+' : '-' ?>₹<?= number_format($tran['amount'], 2) ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="list-group-item text-center text-muted py-3">No recent transactions</div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card shadow">
                    <div class="card-header">
                        <h6 class="mb-0">Quick Stats</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-2 d-flex justify-content-between">
                            <strong>Current Balance:</strong>
                            <span class="fw-bold text-<?= $currentBalance >= 0 ? 'success' : 'danger' ?>">
                                ₹<?= number_format($currentBalance, 2) ?>
                            </span>
                        </div>
                        <div class="mb-2 d-flex justify-content-between">
                            <strong>Today's Income:</strong>
                            <span class="text-success">₹<?= number_format($todayIncome, 2) ?></span>
                        </div>
                        <div class="mb-2 d-flex justify-content-between">
                            <strong>Today's Expenses:</strong>
                            <span class="text-danger">₹<?= number_format($todayExpense, 2) ?></span>
                        </div>
                        <hr>
                        <?php
                        // Upcoming renewals count
                        try {
                            $upcomingDate = date('Y-m-d', strtotime('+7 days'));
                            $stmtRenewals = $db->prepare("SELECT COUNT(*) as upcoming_count 
                                                         FROM incomeexpense 
                                                         WHERE created_by = ? 
                                                         AND renewal_date IS NOT NULL 
                                                         AND renewal_date BETWEEN ? AND ?");
                            $stmtRenewals->execute([$userId, date('Y-m-d'), $upcomingDate]);
                            $upcomingCount = $stmtRenewals->fetchColumn();
                        } catch (PDOException $e) {
                            $upcomingCount = 0;
                        }
                        ?>
                        <div class="d-flex justify-content-between align-items-center">
                            <strong>Upcoming Renewals (7 days):</strong>
                            <?php if ($upcomingCount > 0): ?>
                                <span class="badge bg-warning text-dark"><?= $upcomingCount ?> pending</span>
                            <?php else: ?>
                                <span class="text-muted">None</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleRenewalDate() {
    const workStatusSelect = document.getElementById('work_status');
    const renewalDateField = document.getElementById('renewal_date_field');
    const selectedOption = workStatusSelect.options[workStatusSelect.selectedIndex];
    const statusName = selectedOption.text.toLowerCase();
    
    // Show renewal date field for specific statuses
    const showForStatuses = ['renewal', 'pending', 'active', 'ongoing', 'subscription', 'monthly', 'yearly'];
    
    // Also show if it's an income transaction (common for renewals)
    const transactionType = document.querySelector('input[name="transaction_type"]:checked').value;
    
    if (showForStatuses.some(status => statusName.includes(status)) || transactionType === 'income') {
        renewalDateField.style.display = 'block';
        
        // Set default renewal date to 30 days from transaction date if empty
        const renewalDateInput = document.getElementById('renewal_date');
        if (!renewalDateInput.value) {
            const transactionDate = document.querySelector('input[name="transaction_date"]').value;
            if (transactionDate) {
                const nextMonth = new Date(transactionDate);
                nextMonth.setMonth(nextMonth.getMonth() + 1);
                renewalDateInput.value = nextMonth.toISOString().split('T')[0];
            }
        }
    } else {
        renewalDateField.style.display = 'none';
        document.getElementById('renewal_date').value = '';
    }
}

function toggleChitSelection() {
    const categorySelect = document.querySelector('select[name="category_id"]');
    const chitIdField = document.getElementById('chit_id_field');
    const chitIdSelect = document.getElementById('chit_id');
    
    // In your system, Chit category ID is 5
    if (categorySelect.value == '5') {
        chitIdField.style.display = 'block';
        chitIdSelect.setAttribute('required', 'required');
    } else {
        chitIdField.style.display = 'none';
        chitIdSelect.removeAttribute('required');
        chitIdSelect.value = '';
    }
}

// Initialize on page load and when category changes
document.addEventListener('DOMContentLoaded', function() {
    toggleRenewalDate();
    toggleChitSelection();
    
    // Add event listener for category change
    document.querySelector('select[name="category_id"]').addEventListener('change', toggleChitSelection);
    
    // Add event listener for transaction type change
    document.querySelectorAll('input[name="transaction_type"]').forEach(radio => {
        radio.addEventListener('change', toggleRenewalDate);
    });
    
    // Add event listener for transaction date change
    document.querySelector('input[name="transaction_date"]').addEventListener('change', function() {
        const renewalDate = document.getElementById('renewal_date').value;
        if (renewalDate && renewalDate < this.value) {
            document.getElementById('renewal_date').value = '';
        }
    });
});

// Form validation
document.getElementById('transactionForm').addEventListener('submit', function(e) {
    const transactionDate = document.querySelector('input[name="transaction_date"]').value;
    const renewalDate = document.getElementById('renewal_date').value;
    
    if (renewalDate && renewalDate < transactionDate) {
        e.preventDefault();
        alert('❌ Renewal date cannot be before transaction date!');
        document.getElementById('renewal_date').focus();
        return false;
    }
    
    const amount = document.querySelector('input[name="amount"]').value;
    if (parseFloat(amount) <= 0) {
        e.preventDefault();
        alert('❌ Please enter a valid amount greater than zero!');
        document.querySelector('input[name="amount"]').focus();
        return false;
    }
});

// Prevent non-numeric input in phone field
document.getElementById('customer_phone').addEventListener('input', function(e) {
    this.value = this.value.replace(/[^0-9+]/g, '');
});

function fetchCustomerName(phone) {
    // First validate it's a proper phone number
    if (!/^[\d+]+$/.test(phone) || phone.trim() === '') {
        document.getElementById('customer_name').value = "";
        return;
    }
    
    const nameField = document.getElementById('customer_name');
    nameField.value = "Searching...";
    
    fetch('get_customer_name.php?phone=' + encodeURIComponent(phone))
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok: ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            console.log('Response data:', data);
            if (data.success && data.customer_name) {
                nameField.value = data.customer_name;
            } else {
                nameField.value = "";
                console.log('No customer found or error in response');
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            nameField.value = "";
        });
}

// Auto-fill form if renewal data exists in URL parameters
function checkUrlParams() {
    const urlParams = new URLSearchParams(window.location.search);
    const customerName = urlParams.get('customer_name');
    const amount = urlParams.get('amount');
    const description = urlParams.get('description');
    
    if (customerName) {
        document.getElementById('customer_name').value = customerName;
    }
    if (amount) {
        document.querySelector('input[name="amount"]').value = amount;
    }
    if (description) {
        document.querySelector('textarea[name="description"]').value = description;
    }
}

// Call on page load
checkUrlParams();
</script>

<?php include('../../require/footer.php'); ?>

<!-- Printable Transaction Receipt -->
<div id="printableReceipt" style="display: none;">
    <div class="receipt-container">
        <div class="receipt-header" style="text-align: center; margin-bottom: 20px; border-bottom: 2px solid #000; padding-bottom: 15px;">
            <h3 style="margin: 0; font-weight: bold; font-size: 14px;">IVILAM CORPORATE PVT LTD</h3>
            <p style="margin: 5px 0; font-size: 12px;">369, MAIN BAZAAR, UDHAGAMANDALAM,<br>THE NILGIRIS – 643001</p>
            <p style="margin: 5px 0; font-size: 11px;">CIN NO: U53200TN2025PTC179267</p>
        </div>
        <h2 class="receipt-title">Transaction Receipt</h2>
        <?php if ($lastTransaction): ?>
            <table class="receipt-table">
                <tr>
                    <td class="receipt-label">Date:</td>
                    <td class="receipt-value right"><?= date('d/m/Y', strtotime($lastTransaction['transaction_date'])) ?></td>
                </tr>
                <tr>
                    <td class="receipt-label">Type:</td>
                    <td class="receipt-value right"><?= ucfirst($lastTransaction['transaction_type']) ?></td>
                </tr>
                <tr>
                    <td class="receipt-label">Mode:</td>
                    <td class="receipt-value right"><?= ucfirst(str_replace('_', ' ', $lastTransaction['transaction_mode'])) ?></td>
                </tr>
                <?php if (!empty($lastTransaction['customer_name'])): ?>
                <tr>
                    <td class="receipt-label">Customer:</td>
                    <td class="receipt-value right"><?= htmlspecialchars($lastTransaction['customer_name']) ?></td>
                </tr>
                <?php endif; ?>
                <?php if (!empty($lastTransaction['customer_phone'])): ?>
                <tr>
                    <td class="receipt-label">Phone:</td>
                    <td class="receipt-value right"><?= htmlspecialchars($lastTransaction['customer_phone']) ?></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <td class="receipt-label">Category:</td>
                    <td class="receipt-value right"><?= htmlspecialchars($lastTransaction['category_name']) ?></td>
                </tr>
                <tr>
                    <td class="receipt-label">Description:</td>
                    <td class="receipt-value right"><?= htmlspecialchars($lastTransaction['description']) ?></td>
                </tr>
                <tr>
                    <td class="receipt-label">Amount:</td>
                    <td class="receipt-value right amount">₹<?= number_format($lastTransaction['amount'], 2) ?></td>
                </tr>
                <?php if (!empty($lastTransaction['work_status_name'])): ?>
                <tr>
                    <td class="receipt-label">Work Status:</td>
                    <td class="receipt-value right"><?= htmlspecialchars($lastTransaction['work_status_name']) ?></td>
                </tr>
                <?php endif; ?>
                <?php if (!empty($lastTransaction['renewal_date'])): ?>
                <tr>
                    <td class="receipt-label">Renewal Date:</td>
                    <td class="receipt-value right"><?= date('d/m/Y', strtotime($lastTransaction['renewal_date'])) ?></td>
                </tr>
                <?php endif; ?>
            </table>
            <div class="receipt-footer">
                <small>Transaction ID: #<?= $lastTransaction['id'] ?> | Created by: <?= htmlspecialchars($lastTransaction['createdbyname']) ?></small>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function printTransaction() {
    const printWindow = window.open('', '_blank', 'width=600,height=800');
    const printContent = document.getElementById('printableReceipt').innerHTML;
    
    printWindow.document.write(`
        <html>
        <head>
            <title>Transaction Receipt</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                .receipt-container { max-width: 400px; margin: 0 auto; padding: 20px; border: 1px solid #ccc; }
                .receipt-header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #000; padding-bottom: 15px; }
                .receipt-header h3 { margin: 0; font-weight: bold; font-size: 14px; }
                .receipt-header p { margin: 5px 0; font-size: 12px; }
                .receipt-title { text-align: center; margin-bottom: 20px; }
                .receipt-table { width: 100%; border-collapse: collapse; }
                .receipt-label { padding: 8px 0; border-bottom: 1px solid #eee; font-weight: bold; }
                .receipt-value { padding: 8px 0; border-bottom: 1px solid #eee; }
                .right { text-align: right; }
                .amount { font-weight: bold; font-size: 18px; }
                .receipt-footer { text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #ccc; }
            </style>
        </head>
        <body>
            ${printContent}
        </body>
        </html>
    `);
    
    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
    printWindow.close();
}
</script>

</body>
</html>