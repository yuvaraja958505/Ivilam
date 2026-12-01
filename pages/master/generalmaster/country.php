<?php
include('../../../config/config.inc.php');

// Function to check if country exists (by code or name)
function countryExists($db, $code, $name, $exclude_id = null) {
    $sql = "SELECT COUNT(*) FROM countries WHERE (code = :code OR name = :name)";
    $params = [':code' => $code, ':name' => $name];
    
    if ($exclude_id) {
        $sql .= " AND id != :id";
        $params[':id'] = $exclude_id;
    }
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn() > 0;
}

// Handle Add or Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code']);
    $name = trim($_POST['name']);
    $update_id = isset($_POST['update_id']) ? (int)$_POST['update_id'] : null;
    
    // Validate inputs
    $errors = [];
    
    if (empty($code)) {
        $errors[] = "Country code is required";
    }
    
    if (empty($name)) {
        $errors[] = "Country name is required";
    }
    
    // Check if country already exists
    if (empty($errors) && countryExists($db, $code, $name, $update_id)) {
        $errors[] = "A country with this code or name already exists";
    }
    
    // If no errors, proceed with save
    if (empty($errors)) {
        if ($update_id) {
            $stmt = $db->prepare("UPDATE countries SET code=:code, name=:name WHERE id=:id");
            $stmt->execute([
                ':code' => $code,
                ':name' => $name,
                ':id' => $update_id
            ]);
            $_SESSION['success_message'] = "Country updated successfully";
        } else {
            $stmt = $db->prepare("INSERT INTO countries (code, name) VALUES (:code, :name)");
            $stmt->execute([
                ':code' => $code,
                ':name' => $name
            ]);
            $_SESSION['success_message'] = "Country added successfully";
        }
        header("Location: country.htm");
        exit;
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM countries WHERE id = :id");
    $stmt->execute([':id' => $delete_id]);
    $_SESSION['success_message'] = "Country deleted successfully";
    header("Location: country.htm");
    exit;
}

// Fetch all countries
$stmt = $db->query("SELECT * FROM countries ORDER BY id DESC");
$countries = $stmt->fetchAll(PDO::FETCH_ASSOC);

$edit_data = ['id' => '', 'code' => '', 'name' => ''];
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $db->prepare("SELECT * FROM countries WHERE id = :id");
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
                <!-- Display success message if exists -->
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= $_SESSION['success_message'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['success_message']); ?>
                <?php endif; ?>
                
                <!-- Display error messages if any -->
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <h2 class="mb-4">Manage Countries</h2>

                <!-- Add / Edit Form -->
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <?= $edit_data['id'] ? 'Edit Country' : 'Add New Country' ?>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="update_id" value="<?= $edit_data['id'] ?>">
                            <div class="mb-3">
                                <label class="form-label">Country Code</label>
                                <input type="text" name="code" class="form-control" required 
                                       value="<?= htmlspecialchars($edit_data['code']) ?>"
                                       maxlength="10">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Country Name</label>
                                <input type="text" name="name" class="form-control" required 
                                       value="<?= htmlspecialchars($edit_data['name']) ?>">
                            </div>
                            <button type="submit" class="btn btn-success"><?= $edit_data['id'] ? 'Update' : 'Add' ?> Country</button>
                            <?php if ($edit_data['id']): ?>
                                <a href="country.htm" class="btn btn-secondary">Cancel</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <!-- Table -->
                <div class="card shadow-sm">
                    <div class="card-header bg-dark text-white">All Countries</div>
                    <div class="card-body table-responsive">
                        <table class="table table-bordered table-striped align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th style="width: 120px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($countries)): ?>
                                    <?php foreach ($countries as $row): ?>
                                    <tr>
                                        <td><?= $row['id'] ?></td>
                                        <td><?= htmlspecialchars($row['code']) ?></td>
                                        <td><?= htmlspecialchars($row['name']) ?></td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <a href="?edit=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                                <a href="?delete=<?= $row['id'] ?>" 
                                                   class="btn btn-sm btn-outline-danger" 
                                                   onclick="return confirm('Are you sure you want to delete this country?')">
                                                    Delete
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="text-center text-muted">No countries found.</td></tr>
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