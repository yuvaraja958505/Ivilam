<?php
include('../../../config/config.inc.php');

// Handle Add or Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if (isset($_POST['update_id']) && $_POST['update_id'] != '') {
        $update_id = (int)$_POST['update_id'];
        $stmt = $db->prepare("UPDATE document_categories SET name=:name, description=:description, is_active=:is_active WHERE id=:id");
        $stmt->execute([
            ':name' => $name,
            ':description' => $description,
            ':is_active' => $is_active,
            ':id' => $update_id
        ]);
    } else {
        $stmt = $db->prepare("INSERT INTO document_categories (name, description, is_active) VALUES (:name, :description, :is_active)");
        $stmt->execute([
            ':name' => $name,
            ':description' => $description,
            ':is_active' => $is_active
        ]);
    }
    header("Location: documentCat.htm");
    exit;
}

// Handle Delete
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM document_categories WHERE id = :id");
    $stmt->execute([':id' => $delete_id]);
    header("Location: documentCat.htm");
    exit;
}

// Fetch all categories
$stmt = $db->query("SELECT * FROM document_categories ORDER BY id DESC");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

$edit_data = ['id' => '', 'name' => '', 'description' => '', 'is_active' => 1];
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $db->prepare("SELECT * FROM document_categories WHERE id = :id");
    $stmt->execute([':id' => $edit_id]);
    $edit_data = $stmt->fetch(PDO::FETCH_ASSOC) ?: $edit_data;
}
?>

<?php include('../../../require/header.php'); ?>
<div class="content-page">
    <div class="content">
        <div class="container-fluid">
            <!-- Bootstrap Container -->
            <div class="container py-4">
                <h2 class="mb-4">Manage Document Categories</h2>

                <!-- Add / Edit Form -->
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <?= $edit_data['id'] ? 'Edit Category' : 'Add New Category' ?>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="update_id" value="<?= $edit_data['id'] ?>">
                            <div class="mb-3">
                                <label class="form-label">Category Name</label>
                                <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($edit_data['name']) ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control"><?= htmlspecialchars($edit_data['description']) ?></textarea>
                            </div>
                            <div class="form-check mb-3">
                                <input type="checkbox" name="is_active" class="form-check-input" id="activeCheck" <?= $edit_data['is_active'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="activeCheck">Active</label>
                            </div>
                            <button type="submit" class="btn btn-success"><?= $edit_data['id'] ? 'Update' : 'Add' ?> Category</button>
                            <?php if ($edit_data['id']): ?>
                                <a href="documentCat.htm" class="btn btn-secondary">Cancel</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <!-- Table -->
                <div class="card shadow-sm">
                    <div class="card-header bg-dark text-white">All Categories</div>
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
                                        <td><?= $row['id'] ?></td>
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
        <a href="?delete=<?= $row['id'] ?>" 
           class="btn btn-sm btn-outline-danger" 
           onclick="return confirm('Are you sure you want to delete this category?')">
            Delete
        </a>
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