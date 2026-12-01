<?php
include('../../../config/config.inc.php');

// Function to check if state exists (by name or code within a country)
function stateExists($db, $name, $code, $country_id, $exclude_id = null) {
    $sql = "SELECT COUNT(*) FROM states WHERE (name = :name OR code = :code) AND country_id = :country_id";
    $params = [
        ':name' => $name,
        ':code' => $code,
        ':country_id' => $country_id
    ];
    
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
    $code = trim($_POST['code']);
    $country_id = (int)$_POST['country_id'];
    $update_id = isset($_POST['update_id']) ? (int)$_POST['update_id'] : null;
    
    // Validate inputs
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "State name is required";
    }
    
    if (empty($code)) {
        $errors[] = "State code is required";
    } elseif (!preg_match('/^[A-Z]{2,3}$/', $code)) {
        $errors[] = "State code must be 2-3 uppercase letters";
    }
    
    if ($country_id <= 0) {
        $errors[] = "Please select a country";
    }
    
    // Check if state already exists in this country
    if (empty($errors) && stateExists($db, $name, $code, $country_id, $update_id)) {
        $errors[] = "A state with this name or code already exists in the selected country";
    }
    
    // If no errors, proceed with save
    if (empty($errors)) {
        if ($update_id) {
            $stmt = $db->prepare("UPDATE states SET name=:name, code=:code, country_id=:country_id WHERE id=:id");
            $stmt->execute([
                ':name' => $name,
                ':code' => $code,
                ':country_id' => $country_id,
                ':id' => $update_id
            ]);
            $_SESSION['success_message'] = "State updated successfully";
        } else {
            $stmt = $db->prepare("INSERT INTO states (name, code, country_id) VALUES (:name, :code, :country_id)");
            $stmt->execute([
                ':name' => $name,
                ':code' => $code,
                ':country_id' => $country_id
            ]);
            $_SESSION['success_message'] = "State added successfully";
        }
        header("Location: state.htm");
        exit;
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM states WHERE id = :id");
    $stmt->execute([':id' => $delete_id]);
    $_SESSION['success_message'] = "State deleted successfully";
    header("Location: state.htm");
    exit;
}

// Fetch all states with country names
$stmt = $db->query("
    SELECT s.*, c.name as country_name, c.code as country_code 
    FROM states s
    JOIN countries c ON s.country_id = c.id
    ORDER BY s.id DESC
");
$states = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all countries for dropdown
$countries = $db->query("SELECT * FROM countries ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

$edit_data = ['id' => '', 'name' => '', 'code' => '', 'country_id' => ''];
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $db->prepare("SELECT * FROM states WHERE id = :id");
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
                
                <h2 class="mb-4">Manage States</h2>

                <!-- Add / Edit Form -->
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <?= $edit_data['id'] ? 'Edit State' : 'Add New State' ?>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="update_id" value="<?= $edit_data['id'] ?>">
                            <div class="mb-3">
                                <label class="form-label">Country</label>
                                <select name="country_id" class="form-select select2" required>
                                    <option value="">Select Country</option>
                                    <?php foreach ($countries as $country): ?>
                                        <option value="<?= $country['id'] ?>" 
                                            <?= ($country['id'] == $edit_data['country_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($country['name']) ?> (<?= htmlspecialchars($country['code']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">State Code (2-3 letters)</label>
                                <input type="text" name="code" class="form-control text-uppercase" required 
                                       value="<?= htmlspecialchars($edit_data['code']) ?>" 
                                       maxlength="3" pattern="[A-Z]{2,3}" 
                                       title="2-3 uppercase letters">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">State Name</label>
                                <input type="text" name="name" class="form-control" required 
                                       value="<?= htmlspecialchars($edit_data['name']) ?>">
                            </div>

                            <button type="submit" class="btn btn-success"><?= $edit_data['id'] ? 'Update' : 'Add' ?> State</button>
                            <?php if ($edit_data['id']): ?>
                                <a href="state.htm" class="btn btn-secondary">Cancel</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <!-- Table -->
                <div class="card shadow-sm">
                    <div class="card-header bg-dark text-white">All States</div>
                    <div class="card-body table-responsive">
                        <table class="table table-bordered table-striped align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>State Name</th>
                                    <th>State Code</th>
                                    <th>Country</th>
                                    <th style="width: 120px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($states)): ?>
                                    <?php foreach ($states as $row): ?>
                                    <tr>
                                        <td><?= $row['id'] ?></td>
                                        <td><?= htmlspecialchars($row['name']) ?></td>
                                        <td><?= htmlspecialchars($row['code']) ?></td>
                                        <td><?= htmlspecialchars($row['country_name']) ?></td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <a href="?edit=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                                <a href="?delete=<?= $row['id'] ?>" 
                                                   class="btn btn-sm btn-outline-danger" 
                                                   onclick="return confirm('Are you sure you want to delete this state?')">
                                                    Delete
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center text-muted">No states found.</td></tr>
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
    // Initialize Select2 for country dropdown
    $('.select2').select2({
        placeholder: "Select a country",
        width: '100%'
    });

    // Auto-uppercase state code input
    $('input[name="code"]').on('input', function() {
        this.value = this.value.toUpperCase();
    });
});
</script>

<?php include('../../../require/footer.php'); ?>