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

        if (!empty($_POST['update_id'])) {
            $update_id = (int)$_POST['update_id'];
            // Verify the category belongs to current user before updating
            $stmt = $db->prepare("UPDATE category SET name=:name, description=:description, is_active=:is_active 
                                WHERE id=:id AND created_by=:user_id");
            $stmt->execute([
                ':name' => $name,
                ':description' => $description,
                ':is_active' => $is_active,
                ':id' => $update_id,
                ':user_id' => $current_user_id
            ]);
        } else {
            $stmt = $db->prepare("INSERT INTO category (name, description, is_active, created_by) 
                                VALUES (:name, :description, :is_active, :created_by)");
            $stmt->execute([
                ':name' => $name,
                ':description' => $description,
                ':is_active' => $is_active,
                ':created_by' => $current_user_id
            ]);
        }

        $_SESSION['message'] = "Category " . (!empty($_POST['update_id']) ? "updated" : "added") . " successfully";
        header("Location: category.htm");
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
        header("Location: category.htm");
        exit;
    }
}

// Delete
if (isset($_GET['delete'])) {
    try {
        $delete_id = (int)$_GET['delete'];
        // Verify the category belongs to current user before deleting
        $stmt = $db->prepare("DELETE FROM category WHERE id = :id AND created_by = :user_id");
        $stmt->execute([':id' => $delete_id, ':user_id' => $current_user_id]);
        
        $_SESSION['message'] = "Category deleted successfully";
        header("Location: category.htm");
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
        header("Location: category.htm");
        exit;
    }
}

// Fetch all categories for current user
try {
    $stmt = $db->prepare("SELECT * FROM category WHERE created_by = :user_id ORDER BY id DESC");
    $stmt->execute([':user_id' => $current_user_id]);
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categories = [];
    $_SESSION['error'] = "Failed to load categories: " . $e->getMessage();
}

// Edit form data
$edit_data = ['id' => '', 'name' => '', 'description' => '', 'is_active' => 1];
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    try {
        $stmt = $db->prepare("SELECT * FROM category WHERE id = :id AND created_by = :user_id");
        $stmt->execute([':id' => $edit_id, ':user_id' => $current_user_id]);
        $edit_data = $stmt->fetch(PDO::FETCH_ASSOC) ?: $edit_data;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Failed to load category: " . $e->getMessage();
    }
}
?>

<div class="content-page">
    <div class="content">
        <div class="container-fluid">
            <div class="container py-4">
                <?php if (isset($_SESSION['message'])): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($_SESSION['message']) ?></div>
                    <?php unset($_SESSION['message']); ?>
                <?php endif; ?>
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['error']) ?></div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
                
                <h2 class="mb-4">Manage Categories</h2>

                <!-- Form -->
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <?= $edit_data['id'] ? 'Edit Category' : 'Add New Category' ?>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="update_id" value="<?= htmlspecialchars($edit_data['id']) ?>">
                            <div class="mb-3">
                                <label class="form-label">Category Name</label>
                                <input type="text" name="name" class="form-control" required 
                                       value="<?= htmlspecialchars($edit_data['name']) ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control"><?= htmlspecialchars($edit_data['description']) ?></textarea>
                            </div>
                            <div class="form-check mb-3">
                                <input type="checkbox" name="is_active" class="form-check-input" id="activeCheck" 
                                       <?= $edit_data['is_active'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="activeCheck">Active</label>
                            </div>
                            <button type="submit" class="btn btn-success">
                                <?= $edit_data['id'] ? 'Update' : 'Add' ?> Category
                            </button>
                            <?php if ($edit_data['id']): ?>
                                <a href="category.htm" class="btn btn-secondary">Cancel</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <!-- Table -->
                <div class="card shadow-sm">
                    <div class="card-header bg-dark text-white">My Categories</div>
                    <div class="card-body table-responsive">
                        <table class="table table-bordered table-striped align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Description</th>
                                    <th>Status</th>
                                    <th style="width: 120px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($categories)): ?>
                                    <?php foreach ($categories as $row): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['id']) ?></td>
                                            <td><?= htmlspecialchars($row['name']) ?></td>
                                            <td><?= htmlspecialchars($row['description']) ?></td>
                                            <td>
                                                <span class="badge bg-<?= $row['is_active'] ? 'success' : 'secondary' ?>">
                                                    <?= $row['is_active'] ? 'Active' : 'Inactive' ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex gap-2">
                                                    <a href="?edit=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                                    <a href="?delete=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger" 
                                                       onclick="return confirm('Are you sure you want to delete this category?')">Delete</a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center text-muted">No categories found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include('../../../require/footer.php'); ?>