<?php
include('../../../config/config.inc.php');
include('../../../require/header.php');

// Check if user is logged in
if (!isset($_SESSION['usertypeid'])) {
    header("Location: /login.php");
    exit;
}

$current_user_id = $_SESSION['usertypeid'];

// Add or Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        // Basic validation
        if (empty($name)) {
            throw new Exception("Status name is required");
        }

        if (!empty($_POST['update_id'])) {
            $update_id = (int)$_POST['update_id'];
            $stmt = $db->prepare("UPDATE work_status SET name=:name, description=:description, 
                                is_active=:is_active WHERE id=:id AND created_by=:user_id");
            $stmt->execute([
                ':name' => $name,
                ':description' => $description,
                ':is_active' => $is_active,
                ':id' => $update_id,
                ':user_id' => $current_user_id
            ]);
            
            $_SESSION['message'] = "Work status updated successfully";
        } else {
            $stmt = $db->prepare("INSERT INTO work_status (name, description, is_active, created_by) 
                                VALUES (:name, :description, :is_active, :created_by)");
            $stmt->execute([
                ':name' => $name,
                ':description' => $description,
                ':is_active' => $is_active,
                ':created_by' => $current_user_id
            ]);
            
            $_SESSION['message'] = "Work status added successfully";
        }

        header("Location: work_status.htm");
        exit;
    } catch (Exception $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
        header("Location: work_status.htm");
        exit;
    }
}

// Delete
if (isset($_GET['delete'])) {
    try {
        $delete_id = (int)$_GET['delete'];
        $stmt = $db->prepare("DELETE FROM work_status WHERE id = :id AND created_by = :user_id");
        $stmt->execute([':id' => $delete_id, ':user_id' => $current_user_id]);
        
        $_SESSION['message'] = "Work status deleted successfully";
        header("Location: work_status.htm");
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
        header("Location: work_status.htm");
        exit;
    }
}

// Fetch all statuses for current user
try {
    $stmt = $db->prepare("SELECT * FROM work_status WHERE created_by = :user_id ORDER BY id DESC");
    $stmt->execute([':user_id' => $current_user_id]);
    $statuses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $statuses = [];
    $_SESSION['error'] = "Failed to load work statuses: " . $e->getMessage();
}

// Edit form data
$edit_data = ['id' => '', 'name' => '', 'description' => '', 'is_active' => 1];
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    try {
        $stmt = $db->prepare("SELECT * FROM work_status WHERE id = :id AND created_by = :user_id");
        $stmt->execute([':id' => $edit_id, ':user_id' => $current_user_id]);
        $edit_data = $stmt->fetch(PDO::FETCH_ASSOC) ?: $edit_data;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Failed to load work status: " . $e->getMessage();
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
                
                <h2 class="mb-4">Manage Work Statuses</h2>

                <!-- Form -->
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <?= $edit_data['id'] ? 'Edit Work Status' : 'Add New Work Status' ?>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="update_id" value="<?= htmlspecialchars($edit_data['id']) ?>">
                            <div class="mb-3">
                                <label class="form-label">Status Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" required 
                                       value="<?= htmlspecialchars($edit_data['name']) ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($edit_data['description']) ?></textarea>
                            </div>
                            <div class="form-check form-switch mb-3">
                                <input type="checkbox" name="is_active" class="form-check-input" id="activeCheck" 
                                       <?= $edit_data['is_active'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="activeCheck">Active Status</label>
                            </div>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save me-1"></i>
                                <?= $edit_data['id'] ? 'Update' : 'Add' ?> Status
                            </button>
                            <?php if ($edit_data['id']): ?>
                                <a href="work_status.htm" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i> Cancel
                                </a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <!-- Table -->
                <div class="card shadow-sm">
                    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                        <span>My Work Statuses</span>
                        <span class="badge bg-light text-dark"><?= count($statuses) ?> records</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th width="5%">#</th>
                                        <th width="25%">Name</th>
                                        <th width="45%">Description</th>
                                        <th width="15%">Status</th>
                                        <th width="10%">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($statuses)): ?>
                                        <?php foreach ($statuses as $index => $row): ?>
                                            <tr>
                                                <td><?= $index + 1 ?></td>
                                                <td><?= htmlspecialchars($row['name']) ?></td>
                                                <td><?= htmlspecialchars($row['description']) ?></td>
                                                <td>
                                                    <span class="badge rounded-pill bg-<?= $row['is_active'] ? 'success' : 'secondary' ?>">
                                                        <?= $row['is_active'] ? 'Active' : 'Inactive' ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="?edit=<?= $row['id'] ?>" class="btn btn-primary" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="?delete=<?= $row['id'] ?>" class="btn btn-danger" title="Delete"
                                                           onclick="return confirm('Are you sure you want to delete this status?')">
                                                            <i class="fas fa-trash-alt"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-4 text-muted">
                                                No work statuses found. Add your first status above.
                                            </td>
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

<!-- Font Awesome -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

<?php include('../../../require/footer.php'); ?>