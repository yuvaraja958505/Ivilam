<?php
include('../../../config/config.inc.php');
include('../../../require/header.php');

// Check if user is logged in
if (!isset($_SESSION['usertypeid'])) {
    header("Location: /login.php");
    exit;
}

$current_user_id = $_SESSION['usertypeid'];

// Add or Update Objective
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $objective_name = trim($_POST['objective_name']);
        $objective_code = trim($_POST['objective_code']);

        // Basic validation
        if (empty($objective_name) || empty($objective_code)) {
            throw new Exception("Objective name and code are required");
        }

        if (!empty($_POST['update_id'])) {
            $update_id = (int)$_POST['update_id'];
            // Verify objective belongs to current user before updating
            $stmt = $db->prepare("UPDATE objective_master SET objective_name = ?, objective_code = ? 
                                WHERE id = ? AND created_by = ?");
            $stmt->execute([$objective_name, $objective_code, $update_id, $current_user_id]);
            
            $_SESSION['message'] = "Objective updated successfully";
        } else {
            $stmt = $db->prepare("INSERT INTO objective_master (objective_name, objective_code, created_by) 
                                VALUES (?, ?, ?)");
            $stmt->execute([$objective_name, $objective_code, $current_user_id]);
            
            $_SESSION['message'] = "Objective added successfully";
        }

        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    } catch (Exception $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Delete Objective
if (isset($_GET['delete'])) {
    try {
        $delete_id = (int)$_GET['delete'];
        // Verify objective belongs to current user before deleting
        $stmt = $db->prepare("DELETE FROM objective_master WHERE id = ? AND created_by = ?");
        $stmt->execute([$delete_id, $current_user_id]);
        
        $_SESSION['message'] = "Objective deleted successfully";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Fetch all objectives for current user
try {
    $stmt = $db->prepare("SELECT * FROM objective_master WHERE created_by = ? ORDER BY id DESC");
    $stmt->execute([$current_user_id]);
    $objectives = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $objectives = [];
    $_SESSION['error'] = "Failed to load objectives: " . $e->getMessage();
}

// Edit form data
$edit_data = ['id' => '', 'objective_name' => '', 'objective_code' => ''];
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    try {
        $stmt = $db->prepare("SELECT * FROM objective_master WHERE id = ? AND created_by = ?");
        $stmt->execute([$edit_id, $current_user_id]);
        $edit_data = $stmt->fetch(PDO::FETCH_ASSOC) ?: $edit_data;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Failed to load objective: " . $e->getMessage();
    }
}
?>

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
                
                <h2 class="mb-4">Manage Objectives</h2>

                <!-- Objective Form -->
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <?= $edit_data['id'] ? 'Edit Objective' : 'Add New Objective' ?>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="objectiveForm">
                            <input type="hidden" name="update_id" value="<?= htmlspecialchars($edit_data['id']) ?>">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Objective Name <span class="text-danger">*</span></label>
                                    <input type="text" name="objective_name" class="form-control" required
                                           value="<?= htmlspecialchars($edit_data['objective_name']) ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Objective Code <span class="text-danger">*</span></label>
                                    <input type="text" name="objective_code" class="form-control" required
                                           value="<?= htmlspecialchars($edit_data['objective_code']) ?>">
                                </div>
                            </div>
                            <div class="d-flex justify-content-between">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-save me-1"></i>
                                    <?= $edit_data['id'] ? 'Update' : 'Add' ?> Objective
                                </button>
                                <?php if ($edit_data['id']): ?>
                                    <a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn btn-outline-secondary">
                                        <i class="fas fa-times me-1"></i> Cancel
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Objective List -->
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <span>My Objectives</span>
                        <span class="badge bg-light text-dark"><?= count($objectives) ?> records</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th width="50">#</th>
                                        <th>Objective Name</th>
                                        <th>Objective Code</th>
                                        <th width="120">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($objectives)): ?>
                                        <?php foreach ($objectives as $index => $row): ?>
                                            <tr>
                                                <td><?= $index + 1 ?></td>
                                                <td><?= htmlspecialchars($row['objective_name']) ?></td>
                                                <td><?= htmlspecialchars($row['objective_code']) ?></td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="?edit=<?= $row['id'] ?>" class="btn btn-primary" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="?delete=<?= $row['id'] ?>" class="btn btn-danger" title="Delete"
                                                           onclick="return confirm('Are you sure you want to delete this objective?')">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-3">No objectives found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.0/font/bootstrap-icons.css" rel="stylesheet">
<!-- Font Awesome -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

<?php include('../../../require/footer.php'); ?>