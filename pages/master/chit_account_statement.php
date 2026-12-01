<?php
include('../../config/config.inc.php');
include('../../require/header.php');

$chit_id = $_REQUEST['chit_id'] ?? null;

// Load all chits for the selector
try {
    $stmtChits = $db->query("SELECT id, chit_name, chit_amount FROM chit_master ORDER BY id DESC");
    $allChits = $stmtChits->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $allChits = [];
}

$chitData = null;
$transactions = [];
$stats = [
    'total_income' => 0,
    'total_expense' => 0,
    'member_payments' => 0,
    'other_income' => 0,
    'balance' => 0
];

if ($chit_id) {
    // 1. Fetch Chit Details
    try {
        $stmt = $db->prepare("SELECT * FROM chit_master WHERE id = ?");
        $stmt->execute([$chit_id]);
        $chitData = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = $e->getMessage();
    }

    if ($chitData) {
        // 2. Fetch Member Payments from chit_payments
        try {
            // Need to join with chit_members to get names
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
            $transactions = $stmtTrans->fetchAll(PDO::FETCH_ASSOC);

            // 3. Calculate Stats
            foreach ($transactions as $t) {
                if ($t['t_type'] == 'income') {
                    $stats['total_income'] += $t['amount'];
                    if ($t['category'] == 'Member Payment') {
                        $stats['member_payments'] += $t['amount'];
                    } else {
                        $stats['other_income'] += $t['amount'];
                    }
                } else {
                    $stats['total_expense'] += $t['amount'];
                }
            }
            $stats['balance'] = $stats['total_income'] - $stats['total_expense'];

        } catch (PDOException $e) {
            $error = $e->getMessage();
        }
    }
}
?>
<style>
    :root {
        --primary-color: #4e73df;
        --success-color: #1cc88a;
        --info-color: #36b9cc;
        --warning-color: #f6c23e;
        --danger-color: #e74a3b;
        --dark-color: #5a5c69;
        --light-color: #f8f9fc;
    }

    .content-page {
        background-color: #f4f7fc;
        min-height: 100vh;
    }

    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #e3e6f0;
    }

    .page-title {
        color: var(--primary-color);
        font-weight: 800;
        margin: 0;
        font-size: 1.5rem;
    }

    .card-stat {
        border-radius: 12px;
        border: none;
        box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
        transition: transform 0.2s;
        overflow: hidden;
    }

    .card-stat:hover {
        transform: translateY(-3px);
    }

    .stat-icon {
        font-size: 2rem;
        opacity: 0.3;
        position: absolute;
        right: 1.5rem;
        top: 50%;
        transform: translateY(-50%);
    }

    .statement-card {
        border-radius: 12px;
        border: none;
        box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
        background: #fff;
        width: 100%;
    }

    .statement-table {
        width: 100%;
        margin-bottom: 0;
    }

    .statement-table thead th {
        background-color: #f8f9fc;
        border-bottom: 2px solid #e3e6f0;
        color: var(--primary-color);
        font-weight: 700;
        text-transform: uppercase;
        font-size: 0.75rem;
        letter-spacing: 0.05em;
        padding: 1.25rem 1rem;
    }

    .statement-table tbody td {
        padding: 1.25rem 1rem;
        vertical-align: middle;
        font-size: 0.85rem;
        border-bottom: 1px solid #eff2f7;
        color: #5a5c69;
    }

    .statement-table tfoot td {
        background-color: #f8f9fc;
        font-weight: 700;
        padding: 1.25rem 1rem;
        border-top: 2px solid #e3e6f0;
    }

    .btn-primary {
        background-color: var(--primary-color);
        border: none;
        border-radius: 8px;
        padding: 0.6rem 1.25rem;
        font-weight: 600;
    }

    .btn-outline-secondary {
        border-radius: 8px;
        padding: 0.6rem 1.25rem;
        font-weight: 600;
    }

    .form-select-lg {
        border-radius: 10px;
        border: 1px solid #d1d3e2;
        font-weight: 600;
        color: var(--primary-color);
    }

    .badge-income {
        background-color: rgba(28, 200, 138, 0.1);
        color: var(--success-color);
        padding: 0.4rem 0.8rem;
        border-radius: 6px;
        font-weight: 700;
        font-size: 0.75rem;
    }

    .badge-expense {
        background-color: rgba(231, 74, 59, 0.1);
        color: var(--danger-color);
        padding: 0.4rem 0.8rem;
        border-radius: 6px;
        font-weight: 700;
        font-size: 0.75rem;
    }

    @media print {
        .no-print {
            display: none !important;
        }
        body {
            background-color: #fff;
        }
        .statement-card {
            box-shadow: none;
            border: 1px solid #ddd;
        }
        .content-page {
            margin: 0 !important;
            padding: 0 !important;
        }
    }
</style>

<div class="content-page">
    <div class="content">
        <div class="container-fluid py-4">
            <!-- Page Header -->
            <div class="page-header no-print">
                <h2 class="page-title">
                    <i class="fas fa-file-invoice-dollar me-2"></i> Chit Account Statement
                </h2>
                <div class="d-flex gap-2">
                    <a href="chitList.htm" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Back to Chits
                    </a>
                    <?php if ($chit_id && $chitData): ?>
                        <button onclick="window.print()" class="btn btn-primary">
                            <i class="fas fa-print me-1"></i> Print Statement
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Selection & Stats Section -->
            <div class="row mb-4 no-print">
                <div class="col-xl-4 col-lg-5 mb-4">
                    <div class="card card-stat h-100 border-start border-primary border-4">
                        <div class="card-body">
                            <label class="form-label fw-bold text-primary mb-3">SELECT CHIT SCHEME</label>
                            <form action="" method="GET" id="chitSelectorForm">
                                <select name="chit_id" class="form-select form-select-lg shadow-none" onchange="this.form.submit()">
                                    <option value="">-- Choose a Chit Scheme --</option>
                                    <?php foreach ($allChits as $c): ?>
                                        <option value="<?= $c['id'] ?>" <?= ($chit_id == $c['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($c['chit_name'] ?: 'Chit #'.$c['id']) ?> (₹<?= number_format($c['chit_amount'], 2) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </div>
                    </div>
                </div>

                <?php if ($chitData): ?>
                <div class="col-xl-8 col-lg-7 mb-4">
                    <div class="row g-3">
                        <div class="col-sm-4">
                            <div class="card card-stat h-100 bg-success text-white border-0">
                                <div class="card-body position-relative">
                                    <div class="text-uppercase small fw-bold opacity-75 mb-1">Total Income</div>
                                    <h3 class="fw-bold mb-0">₹<?= number_format($stats['total_income'], 2) ?></h3>
                                    <i class="fas fa-arrow-down stat-icon"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="card card-stat h-100 bg-danger text-white border-0">
                                <div class="card-body position-relative">
                                    <div class="text-uppercase small fw-bold opacity-75 mb-1">Total Expense</div>
                                    <h3 class="fw-bold mb-0">₹<?= number_format($stats['total_expense'], 2) ?></h3>
                                    <i class="fas fa-arrow-up stat-icon"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="card card-stat h-100 bg-primary text-white border-0">
                                <div class="card-body position-relative">
                                    <div class="text-uppercase small fw-bold opacity-75 mb-1">Net Balance</div>
                                    <h3 class="fw-bold mb-0">₹<?= number_format($stats['balance'], 2) ?></h3>
                                    <i class="fas fa-wallet stat-icon"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Main Statement Section -->
            <?php if ($chitData): ?>
                <div class="statement-card">
                    <div class="card-header bg-white py-4 d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="fw-bold text-dark mb-1"><?= htmlspecialchars($chitData['chit_name'] ?: 'Chit Detail') ?></h4>
                            <div class="d-flex align-items-center gap-3">
                                <span class="text-muted small"><i class="fas fa-layer-group me-1"></i> Scheme: ₹<?= number_format($chitData['chit_amount'], 2) ?></span>
                                <span class="text-muted small"><i class="fas fa-calendar-alt me-1"></i> As of <?= date('d M Y') ?></span>
                            </div>
                        </div>
                        <div class="text-end d-none d-md-block">
                            <div class="small text-uppercase text-muted fw-bold mb-1">Ledger Status</div>
                            <span class="badge <?= ($stats['balance'] >= 0) ? 'bg-success' : 'bg-danger' ?> px-3 py-2">
                                <?= ($stats['balance'] >= 0) ? 'CREDIT BALANCE' : 'DEBIT BALANCE' ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table statement-table">
                            <thead>
                                <tr>
                                    <th class="ps-4">Date</th>
                                    <th>Particulars / Description</th>
                                    <th>Category</th>
                                    <th class="text-end">Income (In)</th>
                                    <th class="text-end">Expense (Out)</th>
                                    <th class="text-end pe-4">Balance</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $runningBalance = 0;
                                if (empty($transactions)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-5">
                                            <div class="text-muted mb-2"><i class="fas fa-folder-open fa-3x opacity-25"></i></div>
                                            <h5 class="text-muted">No transactions recorded yet</h5>
                                        </td>
                                    </tr>
                                <?php else: 
                                    foreach ($transactions as $t): 
                                        if ($t['t_type'] == 'income') {
                                            $runningBalance += $t['amount'];
                                        } else {
                                            $runningBalance -= $t['amount'];
                                        }
                                ?>
                                    <tr>
                                        <td class="ps-4 text-muted"><?= date('d/m/Y', strtotime($t['t_date'])) ?></td>
                                        <td>
                                            <div class="fw-bold text-dark mb-1"><?= htmlspecialchars($t['particular']) ?></div>
                                            <?php if ($t['category'] == 'Member Payment'): ?>
                                                <small class="text-primary fw-bold"><i class="fas fa-user-circle me-1"></i> Member Collection</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-secondary border"><?= htmlspecialchars($t['category']) ?></span>
                                        </td>
                                        <td class="text-end">
                                            <?php if($t['t_type'] == 'income'): ?>
                                                <span class="badge-income">₹<?= number_format($t['amount'], 2) ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <?php if($t['t_type'] == 'expense'): ?>
                                                <span class="badge-expense">₹<?= number_format($t['amount'], 2) ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end pe-4 fw-bold <?= ($runningBalance < 0) ? 'text-danger' : 'text-primary' ?>">
                                            ₹<?= number_format($runningBalance, 2) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="ps-4 text-uppercase">Summary Totals</td>
                                    <td class="text-end text-success">₹<?= number_format($stats['total_income'], 2) ?></td>
                                    <td class="text-end text-danger">₹<?= number_format($stats['total_expense'], 2) ?></td>
                                    <td class="text-end pe-4 text-primary h5 fw-bold">₹<?= number_format($stats['balance'], 2) ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            <?php elseif ($chit_id): ?>
                <div class="alert alert-warning border-0 shadow-sm d-flex align-items-center">
                    <i class="fas fa-exclamation-triangle me-3 fa-2x"></i>
                    <div>
                        <h5 class="alert-heading mb-1">Chit Data Not Found</h5>
                        <p class="mb-0">The selected chit scheme could not be retrieved or has no active data.</p>
                    </div>
                </div>
            <?php else: ?>
                <div class="card border-0 shadow-sm rounded-4 text-center py-5 mt-5">
                    <div class="card-body">
                        <div class="mb-4">
                            <i class="fas fa-search-dollar fa-5x text-primary opacity-25"></i>
                        </div>
                        <h3 class="fw-bold text-dark">Welcome to Account Statements</h3>
                        <p class="text-muted mx-auto" style="max-width: 500px;">Please select a chit scheme from the dropdown above to generate and view the complete financial ledger and transaction history.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include('../../require/footer.php'); ?>
