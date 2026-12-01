<?php
include('../../../config/config.inc.php');

// Function to check if pincode exists
function pincodeExists($db, $pincode, $post_name, $city_id, $exclude_id = null) {
    $sql = "SELECT COUNT(*) FROM pincodes WHERE (pincode = :pincode OR post_name = :post_name) AND city_id = :city_id";
    $params = [
        ':pincode' => $pincode,
        ':post_name' => $post_name,
        ':city_id' => $city_id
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
    $pincode = trim($_POST['pincode']);
    $post_name = trim($_POST['post_name']);
    $city_id = (int)$_POST['city_id'];
    $update_id = isset($_POST['update_id']) ? (int)$_POST['update_id'] : null;
    
    // Validate inputs
    $errors = [];
    
    if (empty($pincode)) {
        $errors[] = "Pincode is required";
    } elseif (!preg_match('/^\d{6}$/', $pincode)) {
        $errors[] = "Pincode must be 6 digits";
    }
    
    if (empty($post_name)) {
        $errors[] = "Post office name is required";
    }
    
    if ($city_id <= 0) {
        $errors[] = "Please select a city";
    }
    
    // Check if pincode or post name already exists for this city
    if (empty($errors) && pincodeExists($db, $pincode,  $city_id, $update_id)) {
        $errors[] = "This pincode or post office name already exists for the selected city";
    }
    
    // If no errors, proceed with save
    if (empty($errors)) {
        if ($update_id) {
            $stmt = $db->prepare("UPDATE pincodes SET pincode=:pincode, post_name=:post_name, city_id=:city_id WHERE id=:id");
            $stmt->execute([
                ':pincode' => $pincode,
                ':post_name' => $post_name,
                ':city_id' => $city_id,
                ':id' => $update_id
            ]);
            $_SESSION['success_message'] = "Pincode updated successfully";
        } else {
            $stmt = $db->prepare("INSERT INTO pincodes (pincode, post_name, city_id) VALUES (:pincode, :post_name, :city_id)");
            $stmt->execute([
                ':pincode' => $pincode,
                ':post_name' => $post_name,
                ':city_id' => $city_id
            ]);
            $_SESSION['success_message'] = "Pincode added successfully";
        }
        header("Location: pincode.htm");
        exit;
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM pincodes WHERE id = :id");
    $stmt->execute([':id' => $delete_id]);
    $_SESSION['success_message'] = "Pincode deleted successfully";
    header("Location: pincode.htm");
    exit;
}

// Fetch all pincodes with city, state and country info
$stmt = $db->query("
    SELECT p.*, ci.name as city_name, 
           s.name as state_name, s.code as state_code,
           co.name as country_name, co.code as country_code
    FROM pincodes p
    JOIN cities ci ON p.city_id = ci.id
    JOIN states s ON ci.state_id = s.id
    JOIN countries co ON s.country_id = co.id
    ORDER BY p.id DESC
");
$pincodes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all cities for dropdown
$cities = $db->query("
    SELECT c.*, s.name as state_name, co.name as country_name 
    FROM cities c
    JOIN states s ON c.state_id = s.id
    JOIN countries co ON s.country_id = co.id
    ORDER BY co.name, s.name, c.name
")->fetchAll(PDO::FETCH_ASSOC);

$edit_data = ['id' => '', 'pincode' => '', 'post_name' => '', 'city_id' => ''];
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $db->prepare("SELECT * FROM pincodes WHERE id = :id");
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
                
                <h2 class="mb-4">Manage Pincodes</h2>

                <!-- Add / Edit Form -->
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <?= $edit_data['id'] ? 'Edit Pincode' : 'Add New Pincode' ?>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="update_id" value="<?= $edit_data['id'] ?>">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Pincode (6 digits)</label>
                                    <input type="text" name="pincode" class="form-control" required 
                                           value="<?= htmlspecialchars($edit_data['pincode']) ?>" 
                                           maxlength="6" pattern="\d{6}" 
                                           title="6 digit pincode">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Post Office Name</label>
                                    <input type="text" name="post_name" class="form-control" required 
                                           value="<?= htmlspecialchars($edit_data['post_name']) ?>">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">City</label>
                                <select name="city_id" class="form-select select2" required>
                                    <option value="">Select City</option>
                                    <?php foreach ($cities as $city): ?>
                                        <option value="<?= $city['id'] ?>" 
                                            <?= ($city['id'] == $edit_data['city_id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($city['country_name']) ?> - 
                                            <?= htmlspecialchars($city['state_name']) ?> - 
                                            <?= htmlspecialchars($city['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-success"><?= $edit_data['id'] ? 'Update' : 'Add' ?> Pincode</button>
                            <?php if ($edit_data['id']): ?>
                                <a href="pincode.htm" class="btn btn-secondary">Cancel</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <!-- Table -->
                <div class="card shadow-sm">
                    <div class="card-header bg-dark text-white">All Pincodes</div>
                    <div class="card-body table-responsive">
                        <table class="table table-bordered table-striped align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Pincode</th>
                                    <th>Post Office</th>
                                    <th>City</th>
                                    <th>State</th>
                                    <th>Country</th>
                                    <th style="width: 120px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($pincodes)): ?>
                                    <?php foreach ($pincodes as $row): ?>
                                    <tr>
                                        <td><?= $row['id'] ?></td>
                                        <td><?= htmlspecialchars($row['pincode']) ?></td>
                                        <td><?= htmlspecialchars($row['post_name']) ?></td>
                                        <td><?= htmlspecialchars($row['city_name']) ?></td>
                                        <td><?= htmlspecialchars($row['state_name']) ?></td>
                                        <td><?= htmlspecialchars($row['country_name']) ?></td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <a href="?edit=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                                <a href="?delete=<?= $row['id'] ?>" 
                                                   class="btn btn-sm btn-outline-danger" 
                                                   onclick="return confirm('Are you sure you want to delete this pincode?')">
                                                    Delete
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="7" class="text-center text-muted">No pincodes found.</td></tr>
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
    // Initialize Select2 for city dropdown
    $('.select2').select2({
        placeholder: "Select a city",
        width: '100%'
    });

    // Auto-validate pincode input
    $('input[name="pincode"]').on('input', function() {
        this.value = this.value.replace(/\D/g, '').substring(0, 6);
    });
});
</script>

<?php include('../../../require/footer.php'); ?>