<?php
// File: chit_master_view.php
include('../../config/config.inc.php');
include('../../require/header.php');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usertypeid'])) {
    header("Location: /login.php");
    exit;
}

$current_user_id = $_SESSION['usertypeid'];

// Fetch chits
try {
    $stmt = $db->prepare("SELECT * FROM chit_master WHERE created_by = ? ORDER BY id DESC");
    $stmt->execute([$current_user_id]);
    $chits = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $chits = [];
    $_SESSION['error'] = "Failed to load chits: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chit Master</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3f37c9;
            --light: #f8f9fa;
        }
        
        body {
            background-color: #f5f7fb;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .card {
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: none;
            transition: transform 0.2s ease;
        }
        
        .card:hover {
            transform: translateY(-3px);
        }
        
        .clickable-card {
    cursor: pointer;
    transition: transform 0.2s;
}
.clickable-card:hover {
    transform: scale(1.02);
}
        
        .stat-card {
            background: linear-gradient(135deg, #4361ee, #3a0ca3);
            color: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
        }
        
        .stat-card i {
            font-size: 2rem;
            opacity: 0.8;
        }
        
        .stat-card .number {
            font-size: 1.8rem;
            font-weight: 700;
            margin: 10px 0;
        }
        
        .stat-card .label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .chit-card {
            border-left: 4px solid var(--primary);
        }
        
        .chit-amount {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        .progress {
            height: 8px;
            border-radius: 4px;
        }
        
        .empty-state {
            background-color: #f8f9fa;
            border-radius: 12px;
            padding: 40px 20px;
            text-align: center;
        }
    </style>
</head>
<body>
<div class="content-page">
    <div class="content">
        <div class="container-fluid">
            <div class="container py-4">
                <!-- Display messages/errors -->
                <?php if (isset($_SESSION['message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?= htmlspecialchars($_SESSION['message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['message']); ?>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?= htmlspecialchars($_SESSION['error']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
                
              <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">My Chits</h2>
    <div>
        <span class="badge bg-light text-dark fs-6 p-2 me-2">Total: <?= count($chits) ?></span>
        <a href="add_chit_amount.htm" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i> Add Amount
        </a>
         <a href="add_chit_guaranteed.htm" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i> Add Guaranteed
        </a>
        <a href="chit_account_statement.htm" class="btn btn-info">
            <i class="fas fa-file-invoice-dollar me-1"></i> Chit Statement
        </a>
    </div>
</div>
                <!-- Stats Summary -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="stat-card text-center">
                            <i class="fas fa-wallet"></i>
<div class="number"><?= count($chits) ?></div>
                                <div class="label">Total Chit</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card text-center">
                            <i class="fas fa-users"></i>
                            <div class="number"><?= array_sum(array_column($chits, 'no_of_members')) ?></div>
                            <div class="label">Total Members</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card text-center">
                            <i class="fas fa-calendar-alt"></i>
                            <div class="number"><?= array_sum(array_column($chits, 'no_of_months')) ?></div>
                            <div class="label">Total Months</div>
                        </div>
                    </div>
                </div>

                <!-- Chit Cards -->
                <div class="row">
                    <div class="col-12">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white border-0">
                                <h5 class="mb-0"><i class="fas fa-list me-2"></i>My Chit Schemes</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($chits)): ?>
                                    <div class="row g-4">
                                        <?php foreach ($chits as $row): 
                                            $start = date('M Y', strtotime($row['start_month']));
                                            $end = date('M Y', strtotime($row['end_month']));
                                            $months_diff = (int)$row['no_of_months'];
                                            
                                            // Calculate progress
                                            $startDt = new DateTime($row['start_month']);
                                            $today = new DateTime();
                                            $todayFirst = new DateTime($today->format('Y-m-01'));
                                            
                                            if ($todayFirst < $startDt) {
                                                $months_passed = 0;
                                            } else {
                                                $interval = $startDt->diff($todayFirst);
                                                $months_passed = $interval->y * 12 + $interval->m;
                                                if ($months_passed > $months_diff) {
                                                    $months_passed = $months_diff;
                                                }
                                            }
                                            $progress = $months_diff > 0 ? min(100, round(($months_passed / $months_diff) * 100)) : 0;
                                        ?>
                                        <div class="col-md-6 col-lg-4">
                                            <div class="card h-100 chit-card clickable-card" onclick="window.location.href='viewChitData.htm?chit_id=<?= $row['id'] ?>'">
                                                <div class="card-body">
                                                    <div class="text-center mb-3">
                                                        <div class="h5 fw-bold mb-1"><?= htmlspecialchars($row['chit_name']) ?></div>
                                                        <div class="chit-amount">₹<?= number_format($row['chit_amount'], 2) ?></div>
                                                        <div class="text-muted small">Chit #<?= $row['id'] ?></div>
                                                    </div>
                                                    
                                                    <div class="d-flex justify-content-around text-center mb-3">
                                                        <div>
                                                            <div class="h5 mb-1"><?= $row['no_of_members'] ?></div>
                                                            <div class="text-muted small">Members</div>
                                                        </div>
                                                        <div>
                                                            <div class="h5 mb-1"><?= $row['no_of_months'] ?></div>
                                                            <div class="text-muted small">Months</div>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="d-flex justify-content-between small text-muted mb-2">
                                                        <span><i class="far fa-calendar-alt me-1"></i> <?= $start ?></span>
                                                        <span><i class="far fa-calendar-alt me-1"></i> <?= $end ?></span>
                                                    </div>
                                                    
                                                    <div class="progress mb-2">
                                                        <div class="progress-bar bg-primary" 
                                                            role="progressbar" style="width: <?= $progress ?>%" 
                                                            aria-valuenow="<?= $progress ?>" aria-valuemin="0" aria-valuemax="100">
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="d-flex justify-content-between small text-muted">
                                                        <span><?= $progress ?>% Complete</span>
                                                        <span><?= $months_passed ?>/<?= $months_diff ?> months</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="empty-state">
                                        <i class="fas fa-info-circle fa-3x text-light mb-3"></i>
                                        <h4 class="text-muted">No chit schemes found</h4>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include('../../../require/footer.php'); ?>