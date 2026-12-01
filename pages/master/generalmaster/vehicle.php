<?php
include('../../../config/config.inc.php');
include('../../../require/header.php');

// Check if user is logged in
if (!isset($_SESSION['usertypeid'])) {
    header("Location: /login.php");
    exit;
}

$current_user_id = $_SESSION['usertypeid'];

// Add or Update Vehicle
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $vehicle_name = trim($_POST['vehicle_name']);
        $vehicle_number = trim($_POST['vehicle_number']);

        // Basic validation
        if (empty($vehicle_name) || empty($vehicle_number)) {
            throw new Exception("Vehicle name and number are required");
        }

        if (!empty($_POST['update_id'])) {
            $update_id = (int)$_POST['update_id'];
            // Verify vehicle belongs to current user before updating
            $stmt = $db->prepare("UPDATE vehicle_master SET vehicle_name = ?, vehicle_number = ? 
                                WHERE id = ? AND created_by = ?");
            $stmt->execute([$vehicle_name, $vehicle_number, $update_id, $current_user_id]);
            
            $_SESSION['message'] = "Vehicle updated successfully";
        } else {
            $stmt = $db->prepare("INSERT INTO vehicle_master (vehicle_name, vehicle_number, created_by) 
                                VALUES (?, ?, ?)");
            $stmt->execute([$vehicle_name, $vehicle_number, $current_user_id]);
            
            $_SESSION['message'] = "Vehicle added successfully";
        }

        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    } catch (Exception $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Delete Vehicle
if (isset($_GET['delete'])) {
    try {
        $delete_id = (int)$_GET['delete'];
        // Verify vehicle belongs to current user before deleting
        $stmt = $db->prepare("DELETE FROM vehicle_master WHERE id = ? AND created_by = ?");
        $stmt->execute([$delete_id, $current_user_id]);
        
        $_SESSION['message'] = "Vehicle deleted successfully";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Fetch all vehicles for current user
try {
    $stmt = $db->prepare("SELECT * FROM vehicle_master WHERE created_by = ? ORDER BY id DESC");
    $stmt->execute([$current_user_id]);
    $vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $vehicles = [];
    $_SESSION['error'] = "Failed to load vehicles: " . $e->getMessage();
}

// Edit form data
$edit_data = ['id' => '', 'vehicle_name' => '', 'vehicle_number' => ''];
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    try {
        $stmt = $db->prepare("SELECT * FROM vehicle_master WHERE id = ? AND created_by = ?");
        $stmt->execute([$edit_id, $current_user_id]);
        $edit_data = $stmt->fetch(PDO::FETCH_ASSOC) ?: $edit_data;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Failed to load vehicle: " . $e->getMessage();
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
                
                <h2 class="mb-4">Manage Vehicles</h2>

                <!-- Vehicle Form -->
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <?= $edit_data['id'] ? 'Edit Vehicle' : 'Add New Vehicle' ?>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="vehicleForm">
                            <input type="hidden" name="update_id" value="<?= htmlspecialchars($edit_data['id']) ?>">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Vehicle Name <span class="text-danger">*</span></label>
                                    <input type="text" name="vehicle_name" class="form-control" required
                                           value="<?= htmlspecialchars($edit_data['vehicle_name']) ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Vehicle Number <span class="text-danger">*</span></label>
                                    <input type="text" name="vehicle_number" class="form-control" required
                                           value="<?= htmlspecialchars($edit_data['vehicle_number']) ?>">
                                </div>
                            </div>
                            <div class="d-flex justify-content-between">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-save me-1"></i>
                                    <?= $edit_data['id'] ? 'Update' : 'Add' ?> Vehicle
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

                <!-- Vehicle List -->
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <span>My Vehicles</span>
                        <span class="badge bg-light text-dark"><?= count($vehicles) ?> records</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th width="50">#</th>
                                        <th>Vehicle Name</th>
                                        <th>Vehicle Number</th>
                                        <th width="120">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($vehicles)): ?>
                                        <?php foreach ($vehicles as $index => $row): ?>
                                            <tr>
                                                <td><?= $index + 1 ?></td>
                                                <td><?= htmlspecialchars($row['vehicle_name']) ?></td>
                                                <td><?= htmlspecialchars($row['vehicle_number']) ?></td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="?edit=<?= $row['id'] ?>" class="btn btn-primary" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="?delete=<?= $row['id'] ?>" class="btn btn-danger" title="Delete"
                                                           onclick="return confirm('Are you sure you want to delete this vehicle?')">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-3">No vehicles found.</td>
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