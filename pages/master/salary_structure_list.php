<?php
// Start session and set security headers
session_start();
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

$menu = "4";
$thispageid = 20;
include ('../../config/config.inc.php');
include ('../../require/header.php');

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['edit_structure'])) {
            $db->beginTransaction();
            
            // Update structure
            $stmt = $db->prepare("UPDATE salary_structures SET 
                                name = :name, 
                                job_role = :job_role, 
                                status = :status 
                                WHERE id = :id");
            $stmt->execute([
                'name' => $_POST['structure_name'],
                'job_role' => $_POST['job_role'],
                'status' => isset($_POST['status']) ? 1 : 0,
                'id' => $_POST['structure_id']
            ]);
            
            // Delete existing components
            $db->prepare("DELETE FROM salary_components WHERE salary_structure_id = ?")
               ->execute([$_POST['structure_id']]);
            
            // Insert new components
            if (!empty($_POST['components'])) {
                $component_stmt = $db->prepare("INSERT INTO salary_components 
                                              (salary_structure_id, component_name, component_type, amount, is_enabled) 
                                              VALUES (?, ?, ?, ?, ?)");
                
                foreach ($_POST['components'] as $component) {
                    if (empty(trim($component['name']))) continue;
                    
                    $component_stmt->execute([
                        $_POST['structure_id'],
                        $component['name'],
                        $component['type'],
                        $component['amount'],
                        isset($component['enabled']) ? 1 : 0
                    ]);
                }
            }
            
            $db->commit();
            $_SESSION['success_msg'] = 'Salary structure updated successfully!';
            header("Location: salary_structure_list.htm");
            exit;
        }
        elseif (isset($_POST['delete_structure'])) {
            $db->beginTransaction();
            $db->prepare("DELETE FROM salary_components WHERE salary_structure_id=?")->execute([$_POST['id']]);
            $db->prepare("DELETE FROM salary_structures WHERE id=?")->execute([$_POST['id']]);
            $db->commit();
            $_SESSION['success_msg'] = 'Salary structure deleted successfully!';
            header("Location: salary_structure_list.htm");
            exit;
        }
    } catch (Exception $e) {
        $db->rollBack();
        $_SESSION['error_msg'] = 'Error: ' . $e->getMessage();
        header("Location: salary_structure_list.htm");
        exit;
    }
}

// Get all structures for listing
try {
    $structures = $db->query("
        SELECT s.*, 
               COALESCE((
                   SELECT SUM(amount) 
                   FROM salary_components sc 
                   WHERE sc.salary_structure_id = s.id 
                   AND sc.component_type = 'Earning' 
                   AND sc.is_enabled = 1
               ), 0) as total_earnings,
               COALESCE((
                   SELECT SUM(amount) 
                   FROM salary_components sc 
                   WHERE sc.salary_structure_id = s.id 
                   AND sc.component_type = 'Deduction' 
                   AND sc.is_enabled = 1
               ), 0) as total_deductions
        FROM salary_structures s
        ORDER BY s.name
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($structures as &$structure) {
        $structure['total_monthly'] = $structure['total_earnings'] - $structure['total_deductions'];
    }
    unset($structure);
    
} catch (Exception $e) {
    die("<div class='alert alert-danger'>Error loading structures: ".htmlspecialchars($e->getMessage())."</div>");
}

// Get structure data for editing if ID is provided
$edit_structure = null;
$edit_components = [];
if (isset($_GET['edit_id'])) {
    try {
        $stmt = $db->prepare("SELECT * FROM salary_structures WHERE id = ?");
        $stmt->execute([$_GET['edit_id']]);
        $edit_structure = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($edit_structure) {
            $stmt = $db->prepare("SELECT * FROM salary_components WHERE salary_structure_id = ?");
            $stmt->execute([$_GET['edit_id']]);
            $edit_components = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Exception $e) {
        $_SESSION['error_msg'] = 'Error loading structure: ' . $e->getMessage();
        header("Location: salary_structure_list.htm");
        exit;
    }
}
?>

<div class="content-page">
    <div class="content">
        <div class="container-fluid">
            <!-- Display messages -->
            <?php if (isset($_SESSION['success_msg'])): ?>
                <div class='alert alert-success'><?= htmlspecialchars($_SESSION['success_msg']) ?></div>
                <?php unset($_SESSION['success_msg']); ?>
            <?php endif; ?>
            <?php if (isset($_SESSION['error_msg'])): ?>
                <div class='alert alert-danger'><?= htmlspecialchars($_SESSION['error_msg']) ?></div>
                <?php unset($_SESSION['error_msg']); ?>
            <?php endif; ?>
            
            <div class="row">
                <div class="col-sm-12">
                    <div class="btn-group pull-right m-t-15">
                        <a href="salary_structure_master.htm" class="btn btn-primary">
                            <i class="fa fa-plus"></i> Add New Structure
                        </a>
                    </div>
                    <h4 class="page-title">Salary Structure List</h4>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item">Payroll</li>
                        <li class="breadcrumb-item active">Salary Structures</li>
                    </ol>
                </div>
            </div>
            
            <div class="row">
                <div class="col-sm-12">
                    <div class="card-box">
                        <table class="table table-striped table-bordered dt-responsive nowrap" id="datatable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Structure Name</th>
                                    <th>Job Role</th>
                                    <th>Total Earnings</th>
                                    <th>Total Deductions</th>
                                    <th>Net Salary</th>
                                    <th>Status</th>
                                    <th>Created At</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($structures as $structure): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($structure['id']) ?></td>
                                        <td><?= htmlspecialchars($structure['name']) ?></td>
                                        <td><?= htmlspecialchars($structure['job_role']) ?></td>
                                        <td><?= number_format($structure['total_earnings'], 2) ?></td>
                                        <td><?= number_format($structure['total_deductions'], 2) ?></td>
                                        <td><?= number_format($structure['total_monthly'], 2) ?></td>
                                        <td>
                                            <span class="badge badge-<?= $structure['status'] ? 'success' : 'danger' ?>">
                                                <?= $structure['status'] ? 'Active' : 'Inactive' ?>
                                            </span>
                                        </td>
                                        <td><?= date('d M Y', strtotime($structure['created_at'])) ?></td>
                                        <td>
                                            <a href="salary_structure_list.htm?edit_id=<?= $structure['id'] ?>" class="btn btn-primary btn-sm">
                                                <i class="fa fa-edit"></i>
                                            </a>
                                            <button onclick="confirmDelete(<?= $structure['id'] ?>)" class="btn btn-danger btn-sm">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Structure Modal -->
<?php if ($edit_structure): ?>
<div class="modal fade show" id="editModal" tabindex="-1" role="dialog" aria-hidden="true" style="display: block; padding-right: 17px;">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit Salary Structure</h4>
                <a href="salary_structure_list.htm" class="close" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </a>
            </div>
            <div class="modal-body">
                <form method="post" id="editForm" action="salary_structure_list.htm">
                    <input type="hidden" name="structure_id" value="<?= $edit_structure['id'] ?>">
                    <input type="hidden" name="edit_structure" value="1">
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Structure Name</label>
                            <input type="text" class="form-control" name="structure_name" 
                                   value="<?= htmlspecialchars($edit_structure['name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Job Role</label>
                            <input type="text" class="form-control" name="job_role" 
                                   value="<?= htmlspecialchars($edit_structure['job_role']) ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-check mb-3">
                        <input type="checkbox" class="form-check-input" id="status" name="status" value="1"
                            <?= $edit_structure['status'] == 1 ? 'checked' : '' ?>>
                        <label class="form-check-label" for="status">Active</label>
                    </div>
                    
                    <h5>Salary Components</h5>
                    <div class="table-responsive mb-3">
                        <table class="table table-bordered" id="edit-components-table">
                            <thead>
                                <tr>
                                    <th>Component</th>
                                    <th>Type</th>
                                    <th>Amount</th>
                                    <th>Enabled</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $componentIndex = 0;
                                if (!empty($edit_components)): 
                                    foreach ($edit_components as $component): ?>
                                        <tr>
                                            <td>
                                                <input type="text" class="form-control" 
                                                       name="components[<?= $componentIndex ?>][name]" 
                                                       value="<?= htmlspecialchars($component['component_name']) ?>" required>
                                            </td>
                                            <td>
                                                <select class="form-control" name="components[<?= $componentIndex ?>][type]" required>
                                                    <option value="Earning" <?= $component['component_type'] === 'Earning' ? 'selected' : '' ?>>Earning</option>
                                                    <option value="Deduction" <?= $component['component_type'] === 'Deduction' ? 'selected' : '' ?>>Deduction</option>
                                                </select>
                                            </td>
                                            <td>
                                                <input type="number" class="form-control" 
                                                       name="components[<?= $componentIndex ?>][amount]" 
                                                       value="<?= $component['amount'] ?>" step="0.01" required>
                                            </td>
                                            <td class="text-center">
                                                <input type="checkbox" class="form-check-input" 
                                                       name="components[<?= $componentIndex ?>][enabled]" value="1"
                                                       <?= $component['is_enabled'] == 1 ? 'checked' : '' ?>>
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-sm btn-danger remove-component">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        <?php $componentIndex++; ?>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td>
                                            <input type="text" class="form-control" 
                                                   name="components[0][name]" required>
                                        </td>
                                        <td>
                                            <select class="form-control" name="components[0][type]" required>
                                                <option value="Earning">Earning</option>
                                                <option value="Deduction">Deduction</option>
                                            </select>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control" 
                                                   name="components[0][amount]" value="0" step="0.01" required>
                                        </td>
                                        <td class="text-center">
                                            <input type="checkbox" class="form-check-input" 
                                                   name="components[0][enabled]" value="1" checked>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-danger remove-component">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="mb-3">
                        <button type="button" class="btn btn-info" onclick="addComponentRow()">
                            <i class="fa fa-plus"></i> Add Component
                        </button>
                    </div>
                    
                    <div class="text-end">
                        <button type="submit" class="btn btn-success me-2">
                            <i class="fa fa-save"></i> Save Changes
                        </button>
                        <a href="salary_structure_list.htm" class="btn btn-secondary">
                            <i class="fa fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<div class="modal-backdrop fade show"></div>
<?php endif; ?>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Confirm Delete</h4>
                <button type="button" class="close" data-dismiss="modal" aria-hidden="true">×</button>
            </div>
            <form method="post" id="deleteForm" action="salary_structure_list.htm">
                <input type="hidden" name="id" id="deleteId">
                <input type="hidden" name="delete_structure" value="1">
                <div class="modal-body">
                    <p>Are you sure you want to delete this salary structure?</p>
                    <p class="text-danger"><strong>Warning:</strong> This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
<script>
// Global variable to track component rows
var componentIndex = <?= $componentIndex ?? 1 ?>;

// Add new component row
function addComponentRow() {
    var newRow = `
        <tr>
            <td>
                <input type="text" class="form-control" 
                       name="components[${componentIndex}][name]" required>
            </td>
            <td>
                <select class="form-control" name="components[${componentIndex}][type]" required>
                    <option value="Earning">Earning</option>
                    <option value="Deduction">Deduction</option>
                </select>
            </td>
            <td>
                <input type="number" class="form-control" 
                       name="components[${componentIndex}][amount]" value="0" step="0.01" required>
            </td>
            <td class="text-center">
                <input type="checkbox" class="form-check-input" 
                       name="components[${componentIndex}][enabled]" value="1" checked>
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-danger remove-component">
                    <i class="fa fa-trash"></i>
                </button>
            </td>
        </tr>`;
    
    $('#edit-components-table tbody').append(newRow);
    componentIndex++;
}

// Remove component row
$(document).on('click', '.remove-component', function() {
    if ($('#edit-components-table tbody tr').length > 1) {
        $(this).closest('tr').remove();
    } else {
        alert('At least one component is required.');
    }
});

// Delete confirmation
function confirmDelete(id) {
    $('#deleteId').val(id);
    $('#deleteModal').modal('show');
}

// Initialize datatables
$(document).ready(function() {
    $('#datatable').DataTable({
        responsive: true,
        order: [[0, 'desc']],
        language: {
            emptyTable: "No salary structures found",
            info: "Showing _START_ to _END_ of _TOTAL_ structures",
            infoEmpty: "Showing 0 to 0 of 0 structures",
            search: "Search:",
            paginate: {
                first: "First",
                last: "Last",
                next: "Next",
                previous: "Previous"
            }
        }
    });
    
    // Show modal if there's an edit ID
    <?php if (isset($_GET['edit_id'])): ?>
        $('#editModal').modal('show');
    <?php endif; ?>
});

// Close modal when clicking backdrop
$(document).on('click', '.modal-backdrop', function() {
    window.location.href = 'salary_structure_list.htm';
});

// Refresh page after form submissions to show updated data
$(document).on('submit', '#editForm, #deleteForm', function() {
    setTimeout(function() {
        window.location.href = 'salary_structure_list.htm';
    }, 1000);
});
</script>

<?php include ('../../require/footer.php'); ?>