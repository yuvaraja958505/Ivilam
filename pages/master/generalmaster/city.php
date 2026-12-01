<?php
include('../../../config/config.inc.php');

// Function to check if city exists (by name within a state)
function cityExists($db, $name, $state_id, $exclude_id = null) {
    $sql = "SELECT COUNT(*) FROM cities WHERE name = :name AND state_id = :state_id";
    $params = [':name' => $name, ':state_id' => $state_id];
    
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
    $name = trim($_POST['name']);
    $state_id = (int)$_POST['state_id'];
    $update_id = isset($_POST['update_id']) ? (int)$_POST['update_id'] : null;
    
    // Validate inputs
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "City name is required";
    }
    
    if ($state_id <= 0) {
        $errors[] = "Please select a state";
    }
    
    // Check if city already exists in this state
    if (empty($errors) && cityExists($db, $name, $state_id, $update_id)) {
        $errors[] = "A city with this name already exists in the selected state";
    }
    
    // If no errors, proceed with save
    if (empty($errors)) {
        if ($update_id) {
            $stmt = $db->prepare("UPDATE cities SET name=:name, state_id=:state_id WHERE id=:id");
            $stmt->execute([
                ':name' => $name,
                ':state_id' => $state_id,
                ':id' => $update_id
            ]);
            $_SESSION['success_message'] = "City updated successfully";
        } else {
            $stmt = $db->prepare("INSERT INTO cities (name, state_id) VALUES (:name, :state_id)");
            $stmt->execute([
                ':name' => $name,
                ':state_id' => $state_id
            ]);
            $_SESSION['success_message'] = "City added successfully";
        }
        header("Location: city.htm");
        exit;
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM cities WHERE id = :id");
    $stmt->execute([':id' => $delete_id]);
    $_SESSION['success_message'] = "City deleted successfully";
    header("Location: city.htm");
    exit;
}

// Fetch all cities with state and country names
$stmt = $db->query("
    SELECT c.*, s.name as state_name, s.code as state_code, 
           co.name as country_name, co.code as country_code 
    FROM cities c
    JOIN states s ON c.state_id = s.id
    JOIN countries co ON s.country_id = co.id
    ORDER BY c.id DESC
");
$cities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all states for dropdown
$states = $db->query("
    SELECT s.*, c.name as country_name 
    FROM states s
    JOIN countries c ON s.country_id = c.id
    ORDER BY c.name, s.name
")->fetchAll(PDO::FETCH_ASSOC);

$edit_data = ['id' => '', 'name' => '', 'state_id' => ''];
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $db->prepare("SELECT * FROM cities WHERE id = :id");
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
                
                <h2 class="mb-4">Manage Cities</h2>

                <!-- Add / Edit Form -->
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <?= $edit_data['id'] ? 'Edit City' : 'Add New City' ?>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="update_id" value="<?= $edit_data['id'] ?>">
                            <div class="mb-3">
                                <label class="form-label">State</label>
                                <select name="state_id" class="form-select select2" required>
                                    <option value="">Select State</option>
                                    <?php foreach ($states as $state): ?>
                                        <option value="<?= $state['id'] ?>" 
                                            <?= ($state['id'] == $edit_data['state_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($state['country_name']) ?> - 
                                            <?= htmlspecialchars($state['name']) ?> (<?= htmlspecialchars($state['code']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">City Name</label>
                                <input type="text" name="name" class="form-control" required 
                                       value="<?= htmlspecialchars($edit_data['name']) ?>">
                            </div>
                            <button type="submit" class="btn btn-success"><?= $edit_data['id'] ? 'Update' : 'Add' ?> City</button>
                            <?php if ($edit_data['id']): ?>
                                <a href="city.htm" class="btn btn-secondary">Cancel</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <!-- Table -->
                <div class="card shadow-sm">
                    <div class="card-header bg-dark text-white">All Cities</div>
                    <div class="card-body table-responsive">
                        <table class="table table-bordered table-striped align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>City Name</th>
                                    <th>State</th>
                                    <th>Country</th>
                                    <th style="width: 120px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($cities)): ?>
                                    <?php foreach ($cities as $row): ?>
                                    <tr>
                                        <td><?= $row['id'] ?></td>
                                        <td><?= htmlspecialchars($row['name']) ?></td>
                                        <td><?= htmlspecialchars($row['state_name']) ?> (<?= htmlspecialchars($row['state_code']) ?>)</td>
                                        <td><?= htmlspecialchars($row['country_name']) ?> (<?= htmlspecialchars($row['country_code']) ?>)</td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <a href="?edit=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                                <a href="?delete=<?= $row['id'] ?>" 
                                                   class="btn btn-sm btn-outline-danger" 
                                                   onclick="return confirm('Are you sure you want to delete this city?')">
                                                    Delete
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center text-muted">No cities found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Include Select2 CSS and JS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    // Initialize Select2 for state dropdown
    $('.select2').select2({
        placeholder: "Select a state",
        width: '100%'
    });
});
</script>

<?php include('../../../require/footer.php'); ?>