<?php
session_start();
$menu = "4";
$thispageid = 21;
include ('../../config/config.inc.php');
include ('../../require/header.php');

// Predefined job roles with salary templates
$job_roles = [
    'Software Developer' => ['basic' => 50000, 'hra_percent' => 40, 'da_percent' => 20],
    'Junior Software Developer' => ['basic' => 35000, 'hra_percent' => 40, 'da_percent' => 15],
    'Associate Developer' => ['basic' => 40000, 'hra_percent' => 40, 'da_percent' => 18],
    'Senior Software Developer' => ['basic' => 70000, 'hra_percent' => 50, 'da_percent' => 25],
    'Tech Lead' => ['basic' => 90000, 'hra_percent' => 50, 'da_percent' => 30],
    'Project Manager' => ['basic' => 100000, 'hra_percent' => 50, 'da_percent' => 35],
    'QA Engineer' => ['basic' => 45000, 'hra_percent' => 40, 'da_percent' => 18],
    'UI/UX Designer' => ['basic' => 55000, 'hra_percent' => 40, 'da_percent' => 20],
    'DevOps Engineer' => ['basic' => 80000, 'hra_percent' => 50, 'da_percent' => 25],
    'System Architect' => ['basic' => 120000, 'hra_percent' => 50, 'da_percent' => 40]
];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $db->beginTransaction();
        
        $structure_data = [
            'name' => $_POST['structure_name'],
            'job_role' => $_POST['job_role'],
            'status' => isset($_POST['status']) ? 1 : 0
        ];
        
        if (!empty($_POST['structure_id'])) {
            // Update existing structure
            $stmt = $db->prepare("UPDATE salary_structures SET 
                                name = :name, 
                                job_role = :job_role, 
                                status = :status 
                                WHERE id = :id");
            $structure_data['id'] = $_POST['structure_id'];
            $stmt->execute($structure_data);
            $structure_id = $_POST['structure_id'];
            
            // Delete existing components
            $db->prepare("DELETE FROM salary_components WHERE salary_structure_id = ?")
               ->execute([$structure_id]);
        } else {
            // Insert new structure
            $stmt = $db->prepare("INSERT INTO salary_structures (name, job_role, status) 
                                 VALUES (:name, :job_role, :status)");
            $stmt->execute($structure_data);
            $structure_id = $db->lastInsertId();
        }
        
        // Process components
        if (!empty($_POST['components'])) {
            $component_stmt = $db->prepare("INSERT INTO salary_components 
                                          (salary_structure_id, component_name, component_type, amount, is_enabled) 
                                          VALUES (?, ?, ?, ?, ?)");
            
            foreach ($_POST['components'] as $component_id => $component) {
                if (empty(trim($component['name']))) continue;
                
                $component_stmt->execute([
                    $structure_id,
                    $component['name'],
                    $component['type'],
                    $component['amount'],
                    isset($component['enabled']) ? 1 : 0
                ]);
            }
        }
        
        $db->commit();
        $_SESSION['success_msg'] = "Salary structure saved successfully!";
        header("Location: salary_structure_list.htm");
        exit;
        
    } catch (Exception $e) {
        $db->rollBack();
        $msg = "<div class='alert alert-danger'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}

// Display success message from session
if (isset($_SESSION['success_msg'])) {
    $msg = "<div class='alert alert-success'>".$_SESSION['success_msg']."</div>";
    unset($_SESSION['success_msg']);
}

// Load data for editing
$structure = [];
$components = [];
if (isset($_GET['edit_id']) && is_numeric($_GET['edit_id'])) {
    try {
        // Load structure
        $stmt = $db->prepare("SELECT * FROM salary_structures WHERE id = ?");
        $stmt->execute([$_GET['edit_id']]);
        $structure = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Load components
        if ($structure) {
            $stmt = $db->prepare("SELECT * FROM salary_components WHERE salary_structure_id = ?");
            $stmt->execute([$_GET['edit_id']]);
            $components = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Exception $e) {
        $msg = "<div class='alert alert-danger'>Error loading data: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($structure['id']) ? 'Edit' : 'Add' ?> Salary Structure</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .component-disabled { opacity: 0.6; background-color: #f8f9fa; }
        .total-row { font-weight: bold; background-color: #f1f1f1; }
    </style>
</head>
<body>
<div class="content-page">
    <div class="content">
        <div class="container-fluid">
            <?php if (!empty($msg)) echo $msg; ?>
            
            <div class="row">
                <div class="col-12">
                    <div class="page-title-box d-flex align-items-center justify-content-between">
                        <h4 class="mb-0"><?= isset($structure['id']) ? 'Edit' : 'Add' ?> Salary Structure</h4>
                        <div class="page-title-right">
                            <a href="salary_structure_list.htm" class="btn btn-secondary">Back to List</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                                <input type="hidden" name="structure_id" value="<?= $structure['id'] ?? '' ?>">
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Structure Name</label>
                                        <input type="text" class="form-control" name="structure_name" 
                                               value="<?= htmlspecialchars($structure['name'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Job Role</label>
                                        <select class="form-control" name="job_role" id="job_role" required>
                                            <option value="">Select Job Role</option>
                                            <?php foreach ($job_roles as $role => $template): ?>
                                                <option value="<?= htmlspecialchars($role) ?>"
                                                    <?= (isset($structure['job_role']) && $structure['job_role'] == $role) ? 'selected' : '' ?>
                                                    data-basic="<?= $template['basic'] ?>"
                                                    data-hra="<?= $template['hra_percent'] ?>"
                                                    data-da="<?= $template['da_percent'] ?>">
                                                    <?= htmlspecialchars($role) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" id="status" name="status" value="1"
                                                <?= (isset($structure['status']) && $structure['status']) ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="status">Active</label>
                                        </div>
                                    </div>
                                </div>
                                
                                <hr>
                                
                                <h5 class="mb-3">Salary Components</h5>
                                
                                <div class="table-responsive mb-3">
                                    <table class="table table-bordered" id="components-table">
                                        <thead class="table-light">
                                            <tr>
                                                <th width="30%">Component</th>
                                                <th width="15%">Type</th>
                                                <th width="20%">Amount</th>
                                                <th width="15%">Enabled</th>
                                                <th width="20%">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (!empty($components)): ?>
                                                <?php foreach ($components as $comp): ?>
                                                    <tr class="<?= $comp['is_enabled'] ? '' : 'component-disabled' ?>">
                                                        <td>
                                                            <input type="text" class="form-control" 
                                                                   name="components[<?= $comp['id'] ?>][name]" 
                                                                   value="<?= htmlspecialchars($comp['component_name']) ?>" required>
                                                        </td>
                                                        <td>
                                                            <select class="form-control" name="components[<?= $comp['id'] ?>][type]" required>
                                                                <option value="Earning" <?= $comp['component_type'] == 'Earning' ? 'selected' : '' ?>>Earning</option>
                                                                <option value="Deduction" <?= $comp['component_type'] == 'Deduction' ? 'selected' : '' ?>>Deduction</option>
                                                            </select>
                                                        </td>
                                                        <td>
                                                            <input type="number" class="form-control component-amount" 
                                                                   name="components[<?= $comp['id'] ?>][amount]" 
                                                                   value="<?= htmlspecialchars($comp['amount']) ?>" step="0.01" required>
                                                        </td>
                                                        <td class="text-center">
                                                            <input type="checkbox" class="form-check-input component-toggle" 
                                                                   name="components[<?= $comp['id'] ?>][enabled]" value="1"
                                                                   <?= $comp['is_enabled'] ? 'checked' : '' ?>>
                                                        </td>
                                                        <td class="text-center">
                                                            <button type="button" class="btn btn-sm btn-danger remove-component">
                                                                <i class="mdi mdi-delete"></i> Remove
                                                            </button>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <div class="mb-3">
                                    <button type="button" class="btn btn-primary me-2" id="add-earning">
                                        <i class="mdi mdi-plus"></i> Add Earning
                                    </button>
                                    <button type="button" class="btn btn-info" id="add-deduction">
                                        <i class="mdi mdi-plus"></i> Add Deduction
                                    </button>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 offset-md-6">
                                        <table class="table table-bordered">
                                            <tr>
                                                <th>Total Earnings</th>
                                                <td id="total-earnings">0.00</td>
                                            </tr>
                                            <tr>
                                                <th>Total Deductions</th>
                                                <td id="total-deductions">0.00</td>
                                            </tr>
                                            <tr class="table-active">
                                                <th>Net Salary</th>
                                                <td id="net-salary">0.00</td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                                
                                <div class="text-end mt-3">
                                    <button type="submit" class="btn btn-success me-2">
                                        <i class="mdi mdi-content-save"></i> Save Structure
                                    </button>
                                    <a href="salary_structure_list.htm" class="btn btn-secondary">
                                        <i class="mdi mdi-close"></i> Cancel
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
<script>
$(document).ready(function() {
    // Add earning component
    $('#add-earning').click(function() {
        addComponent('New Earning', 'Earning', 0, true);
    });
    
    // Add deduction component
    $('#add-deduction').click(function() {
        addComponent('New Deduction', 'Deduction', 0, true);
    });
    
    // Remove component
    $(document).on('click', '.remove-component', function() {
        if (confirm('Are you sure you want to remove this component?')) {
            $(this).closest('tr').remove();
            calculateTotals();
        }
    });
    
    // Toggle component status
    $(document).on('change', '.component-toggle', function() {
        $(this).closest('tr').toggleClass('component-disabled');
        calculateTotals();
    });
    
    // Recalculate when amounts change
    $(document).on('change', '.component-amount', calculateTotals);
    
    // Apply template when job role changes
    $('#job_role').change(function() {
        if ($(this).val() && confirm('Apply standard template for this role?')) {
            var basic = parseFloat($(this).find(':selected').data('basic')) || 0;
            var hraPercent = parseFloat($(this).find(':selected').data('hra')) || 0;
            var daPercent = parseFloat($(this).find(':selected').data('da')) || 0;
            
            $('#components-table tbody').empty();
            
            // Add standard components
            addComponent('Basic Salary', 'Earning', basic, true);
            addComponent('HRA', 'Earning', basic * (hraPercent / 100), true);
            addComponent('DA', 'Earning', basic * (daPercent / 100), true);
            addComponent('Conveyance Allowance', 'Earning', 1600, true);
            addComponent('Medical Allowance', 'Earning', 1250, true);
            addComponent('Professional Tax', 'Deduction', 200, true);
            addComponent('PF', 'Deduction', basic * 0.12, true);
            
            calculateTotals();
        }
    });
    
    // Initial calculation
    calculateTotals();
    
    // Helper function to add new component
    function addComponent(name, type, amount, enabled) {
        var id = 'new_' + Date.now() + Math.floor(Math.random() * 1000);
        var row = `
            <tr class="${enabled ? '' : 'component-disabled'}">
                <td>
                    <input type="text" class="form-control" name="components[${id}][name]" value="${name}" required>
                </td>
                <td>
                    <select class="form-control" name="components[${id}][type]" required>
                        <option value="Earning" ${type === 'Earning' ? 'selected' : ''}>Earning</option>
                        <option value="Deduction" ${type === 'Deduction' ? 'selected' : ''}>Deduction</option>
                    </select>
                </td>
                <td>
                    <input type="number" class="form-control component-amount" 
                           name="components[${id}][amount]" value="${amount}" step="0.01" required>
                </td>
                <td class="text-center">
                    <input type="checkbox" class="form-check-input component-toggle" 
                           name="components[${id}][enabled]" value="1" ${enabled ? 'checked' : ''}>
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-danger remove-component">
                        <i class="mdi mdi-delete"></i> Remove
                    </button>
                </td>
            </tr>
        `;
        $('#components-table tbody').append(row);
    }
    
    // Calculate totals
    function calculateTotals() {
        var earnings = 0;
        var deductions = 0;
        
        $('#components-table tbody tr').each(function() {
            if (!$(this).hasClass('component-disabled')) {
                var amount = parseFloat($(this).find('.component-amount').val()) || 0;
                var type = $(this).find('select').val();
                
                if (type === 'Earning') {
                    earnings += amount;
                } else {
                    deductions += amount;
                }
            }
        });
        
        $('#total-earnings').text(earnings.toFixed(2));
        $('#total-deductions').text(deductions.toFixed(2));
        $('#net-salary').text((earnings - deductions).toFixed(2));
    }
});
</script>
</body>
</html>