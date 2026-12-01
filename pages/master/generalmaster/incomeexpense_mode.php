<?php
include('../../../config/config.inc.php');


// Check if user is logged in (removed for testing)
if (!isset($_SESSION['usertype'])) {
    // die("Access denied. Please log in first.");
}

// Check database connection
if (!isset($db) || !($db instanceof PDO)) {
    die("Database connection error");
}

// Function to check if mode exists (by key)
function modeExists($db, $key, $exclude_id = null) {
    $sql = "SELECT COUNT(*) FROM transaction_modes WHERE mode_key = :key";
    $params = [':key' => $key];
    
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
    $mode_key = trim($_POST['mode_key']);
    $label = trim($_POST['label']);
    $update_id = isset($_POST['update_id']) ? (int)$_POST['update_id'] : null;
    
    // Validate inputs
    $errors = [];
    
    if (empty($mode_key)) {
        $errors[] = "Mode key is required";
    }
    
    if (empty($label)) {
        $errors[] = "Label is required";
    }
    
    // Check if mode already exists
    if (empty($errors) && modeExists($db, $mode_key, $update_id)) {
        $errors[] = "A mode with this key already exists";
    }
    
    // If no errors, proceed with save
    if (empty($errors)) {
        if ($update_id) {
            $stmt = $db->prepare("UPDATE transaction_modes SET mode_key=:mode_key, label=:label WHERE id=:id");
            $stmt->execute([
                ':mode_key' => $mode_key,
                ':label' => $label,
                ':id' => $update_id
            ]);
            $_SESSION['success_message'] = "Mode updated successfully";
        } else {
            $stmt = $db->prepare("INSERT INTO transaction_modes (mode_key, label) VALUES (:mode_key, :label)");
            $stmt->execute([
                ':mode_key' => $mode_key,
                ':label' => $label
            ]);
            $_SESSION['success_message'] = "Mode added successfully";
        }
        header("Location: incomeexpense_mode.htm");
        exit;
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM transaction_modes WHERE id = :id");
    $stmt->execute([':id' => $delete_id]);
    $_SESSION['success_message'] = "Mode deleted successfully";
    header("Location: incomeexpense_mode.htm");
    exit;
}

// Fetch all modes
$modes = [];
try {
    $stmt = $db->query("SELECT * FROM transaction_modes ORDER BY id DESC");
    $modes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errors[] = "Error fetching modes: " . $e->getMessage();
}

$edit_data = ['id' => '', 'mode_key' => '', 'label' => ''];
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $db->prepare("SELECT * FROM transaction_modes WHERE id = :id");
    $stmt->execute([':id' => $edit_id]);
    $edit_data = $stmt->fetch(PDO::FETCH_ASSOC) ?: $edit_data;
}
?>
<?php include('../../../require/header.php'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Transaction Modes</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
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
                
                <h2 class="mb-4">Manage Transaction Modes</h2>

                <!-- Add / Edit Form -->
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <?= $edit_data['id'] ? 'Edit Mode' : 'Add New Mode' ?>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="update_id" value="<?= $edit_data['id'] ?>">
                            <div class="mb-3">
                                <label class="form-label">Mode Key</label>
                                <input type="text" name="mode_key" class="form-control" required 
                                       value="<?= htmlspecialchars($edit_data['mode_key']) ?>" placeholder="e.g., online">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Label</label>
                                <input type="text" name="label" class="form-control" required 
                                       value="<?= htmlspecialchars($edit_data['label']) ?>" placeholder="e.g., Online Payment">
                            </div>
                            <button type="submit" class="btn btn-success"><?= $edit_data['id'] ? 'Update' : 'Add' ?> Mode</button>
                            <?php if ($edit_data['id']): ?>
                                <a href="incomeexpense_mode.htm" class="btn btn-secondary">Cancel</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <!-- Table -->
                <div class="card shadow-sm">
                    <div class="card-header bg-dark text-white">All Modes</div>
                    <div class="card-body table-responsive">
                        <table class="table table-bordered table-striped align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Mode Key</th>
                                    <th>Label</th>
                                    <th style="width: 120px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($modes)): ?>
                                    <?php foreach ($modes as $row): ?>
                                    <tr>
                                        <td><?= $row['id'] ?></td>
                                        <td><?= htmlspecialchars($row['mode_key']) ?></td>
                                        <td><?= htmlspecialchars($row['label']) ?></td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <a href="?edit=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                                <a href="?delete=<?= $row['id'] ?>" 
                                                   class="btn btn-sm btn-outline-danger" 
                                                   onclick="return confirm('Are you sure you want to delete this mode?')">
                                                    Delete
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="text-center text-muted">No modes found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php include('../../require/footer.php'); ?>
</body>
</html>
