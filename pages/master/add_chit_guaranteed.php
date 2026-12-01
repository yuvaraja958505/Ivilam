<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include('../../config/config.inc.php');
include('../../require/header.php');

// Initialize variables
$selected_chit = isset($_POST['chits']) ? mysqli_real_escape_string($connection_string, $_POST['chits']) : '';
$selected_member = isset($_POST['member']) ? mysqli_real_escape_string($connection_string, $_POST['member']) : '';
$members = array();
$all_chits = array();
$message = '';
$error = '';
$current_guarantors = array();
$all_guaranteed = array();

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save'])) {
        // Check if we have member data
        if (!empty($selected_member)) {
            // Delete existing guarantors for this member
            $delete_query = "DELETE FROM chit_member_guarantors WHERE member_id = '$selected_member'";
            $delete_result = mysqli_query($connection_string, $delete_query);
            
            if (!$delete_result) {
                $error = "Error clearing existing guarantors: " . mysqli_error($connection_string);
            } else {
                // Insert new guarantors
                $success = true;
                for ($i = 1; $i <= 3; $i++) {
                    if (!empty($_POST['guarantor'.$i])) {
                        $guarantor_id = mysqli_real_escape_string($connection_string, $_POST['guarantor'.$i]);
                        
                        $insert_query = "INSERT INTO chit_member_guarantors (member_id, guarantor_id, position) 
                                        VALUES ('$selected_member', '$guarantor_id', '$i')";
                        $insert_result = mysqli_query($connection_string, $insert_query);
                        
                        if (!$insert_result) {
                            $error = "Error adding guarantor: " . mysqli_error($connection_string);
                            $success = false;
                            break;
                        }
                    }
                }
                
                if ($success) {
                    $message = "Guarantors updated successfully at " . date('d M Y H:i:s');
                }
            }
        } else {
            $error = "No member selected";
        }
    }
}

// Fetch all chit amounts
$chit_query = "SELECT id, chit_name, chit_amount FROM chit_master ORDER BY chit_amount";
$chit_result = mysqli_query($connection_string, $chit_query);
$chit_options = array();
while($row = mysqli_fetch_assoc($chit_result)) {
    $chit_options[] = $row;
}

// Fetch all chits for guarantor selection
$all_chits_query = "SELECT id, chit_name, chit_amount FROM chit_master ORDER BY chit_amount";
$all_chits_result = mysqli_query($connection_string, $all_chits_query);
while($row = mysqli_fetch_assoc($all_chits_result)) {
    $all_chits[] = $row;
}

// Fetch members for selected chit
if (!empty($selected_chit)) {
    $member_query = "SELECT id, name FROM chit_members 
                     WHERE chit_id = '$selected_chit' 
                     ORDER BY name";
    $member_result = mysqli_query($connection_string, $member_query);
    while($row = mysqli_fetch_assoc($member_result)) {
        $members[] = $row;
    }
    
    // If a member is selected, get their current guarantors
    if (!empty($selected_member)) {
        // Get current guarantors with their chit info
        $guarantor_query = "SELECT cm.id, cm.name, cm.chit_id, cmg.position, cm2.chit_name, cm2.chit_amount
                            FROM chit_member_guarantors cmg
                            JOIN chit_members cm ON cmg.guarantor_id = cm.id
                            JOIN chit_master cm2 ON cm.chit_id = cm2.id
                            WHERE cmg.member_id = '$selected_member'
                            ORDER BY cmg.position";
        $guarantor_result = mysqli_query($connection_string, $guarantor_query);
        while($row = mysqli_fetch_assoc($guarantor_result)) {
            $current_guarantors[$row['position']] = $row;
        }
    }
}

// Fetch ALL guaranteed relationships from ALL chits
$all_guaranteed_query = "SELECT 
                            cm.id AS member_id, 
                            cm.name AS member_name, 
                            cm2.chit_name,
                            cm2.chit_amount,
                            cm2.id AS chit_id,
                            GROUP_CONCAT(CONCAT(gm.name, ' (', gm2.chit_amount, ')') ORDER BY cmg.position SEPARATOR ', ') AS guaranteed_names
                         FROM chit_members cm
                         JOIN chit_master cm2 ON cm.chit_id = cm2.id
                         LEFT JOIN chit_member_guarantors cmg ON cm.id = cmg.member_id
                         LEFT JOIN chit_members gm ON cmg.guarantor_id = gm.id
                         LEFT JOIN chit_master gm2 ON gm.chit_id = gm2.id
                         GROUP BY cm.id, cm.name, cm2.chit_name, cm2.chit_amount, cm2.id
                         ORDER BY cm2.chit_amount DESC, cm.name";
$all_guaranteed_result = mysqli_query($connection_string, $all_guaranteed_query);
while($row = mysqli_fetch_assoc($all_guaranteed_result)) {
    $all_guaranteed[] = $row;
}

// Handle AJAX request for guarantor members
if (isset($_GET['ajax']) && $_GET['ajax'] == 'get_guarantors') {
    $chit_id = isset($_GET['chit_id']) ? mysqli_real_escape_string($connection_string, $_GET['chit_id']) : '';
    $member_id = isset($_GET['member_id']) ? mysqli_real_escape_string($connection_string, $_GET['member_id']) : '';
    $position = isset($_GET['position']) ? intval($_GET['position']) : 0;
    $include_self = isset($_GET['include_self']) ? $_GET['include_self'] : false;

    $options = '<option value="">-- Select Guarantor --</option>';

    if (!empty($chit_id) && !empty($member_id)) {
        $query = "SELECT id, name FROM chit_members WHERE chit_id = '$chit_id'";
        
        // Only exclude the member themselves if include_self is not true
        if (!$include_self) {
            $current_chit_query = "SELECT chit_id FROM chit_members WHERE id = '$member_id'";
            $current_chit_result = mysqli_query($connection_string, $current_chit_query);
            $current_chit_row = mysqli_fetch_assoc($current_chit_result);
            
            if ($current_chit_row && $current_chit_row['chit_id'] == $chit_id) {
                $query .= " AND id != '$member_id'";
            }
        }
        
        $query .= " ORDER BY name";
        $result = mysqli_query($connection_string, $query);
        
        while ($row = mysqli_fetch_assoc($result)) {
            $selected = '';
            $self_class = '';
            
            if (isset($current_guarantors[$position]) && $current_guarantors[$position]['id'] == $row['id']) {
                $selected = 'selected';
            }
            
            if ($row['id'] == $member_id) {
                $self_class = 'text-danger fw-bold';
            }
            
            $options .= '<option value="'.$row['id'].'" '.$selected.' class="'.$self_class.'">'.htmlspecialchars($row['name']).'</option>';
        }
    }

    echo $options;
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Chit Guarantors</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --success-color: #4cc9f0;
            --danger-color: #f72585;
            --light-bg: #f8f9ff;
            --border-radius: 0.375rem;
        }
        
        body {
            background-color: #f5f7fb;
            font-size: 0.875rem;
        }
        
        /* Main Layout Adjustments */
        .content-page {
            padding: 1rem;
        }
        
        /* Header Alignment */
        .page-header {
            margin-bottom: 1.5rem;
            padding: 0.5rem 0;
            border-bottom: 1px solid #e0e0e0;
        }
        
        /* Card Adjustments */
        .dashboard-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: none;
            margin-bottom: 1.5rem;
            overflow: hidden; /* Ensures border-radius applies to child elements */
        }
        
        .card-header {
            background-color: var(--primary-color);
            color: white;
            padding: 0.75rem 1.25rem;
            border-bottom: none;
        }
        
        .card-body {
            padding: 1.25rem;
        }
        
        /* Form Control Alignment */
        .form-control, .form-select {
            font-size: 0.825rem;
            padding: 0.375rem 0.75rem;
            border: 1px solid #e0e0e0;
            border-radius: var(--border-radius);
        }
        
        /* Button Alignment */
        .btn {
            padding: 0.375rem 0.75rem;
            font-size: 0.825rem;
            border-radius: var(--border-radius);
        }
        
        /* Guarantor Panel Alignment */
        .guarantor-panel {
            background-color: var(--light-bg);
            border-radius: var(--border-radius);
            padding: 1rem;
            margin: 1rem 0;
        }
        
        /* Member List Grid Alignment */
        .member-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1rem;
            margin-top: 0.5rem;
        }
        
        .member-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 1rem;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
            transition: all 0.2s;
            border-left: 3px solid var(--primary-color);
        }
        
        /* Status Indicators */
        .guarantor-status {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 0.5rem;
            flex-shrink: 0;
        }
        
        /* Responsive Adjustments */
        @media (max-width: 992px) {
            .col-lg-5, .col-lg-7 {
                width: 100%;
                max-width: 100%;
                flex: 0 0 100%;
            }
            
            .member-list {
                grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            }
        }
        
        @media (max-width: 768px) {
            .member-list {
                grid-template-columns: 1fr;
            }
            
            .card-body {
                padding: 1rem;
            }
        }
        
        /* Specific Alignment Fixes */
        .form-label {
            margin-bottom: 0.25rem;
            font-weight: 500;
            font-size: 0.825rem;
        }
        
        .member-name {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 0.25rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .chit-amount {
            font-size: 0.75rem;
            color: #666;
            margin-bottom: 0.5rem;
        }
        
        .guarantor-item {
            display: flex;
            align-items: center;
            padding: 0.125rem 0;
            font-size: 0.75rem;
        }
        
        /* Filter Controls */
        .filter-group {
            min-width: 180px;
            max-width: 250px;
        }
        
        /* Badge Alignment */
        .guarantor-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
            border-radius: 1rem;
            margin-right: 0.25rem;
            margin-bottom: 0.25rem;
            background-color: var(--primary-color);
            color: white;
        }
        
        /* Highlighted Member Card */
        .member-card.highlighted {
            background-color: #eef2ff;
            border-left: 3px solid var(--danger-color);
        }
        
        /* Form Row Spacing */
        .form-row-spacing {
            margin-bottom: 0.75rem;
        }
    </style>
</head>
<body>
<div class="content-page">
    
    <?php if (!empty($message)): ?>
        <div class="alert alert-success alert-dismissible fade show py-2 mb-3">
            <div class="d-flex align-items-center">
                <i class="fas fa-check-circle me-2"></i>
                <div><?php echo $message; ?></div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show py-2 mb-3">
            <div class="d-flex align-items-center">
                <i class="fas fa-exclamation-circle me-2"></i>
                <div><?php echo $error; ?></div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    <?php endif; ?>
    
    <div class="page-header">
        <div class="d-flex justify-content-between align-items-center">
            <h4 class="mb-0">
            </h4>
            <button onclick="window.location.href='chitList.htm'" class="btn btn-sm btn-outline-secondary">
            </button>
        </div>
    </div>

    <div class="row g-3">
        <!-- Guarantor Assignment Panel -->
        <div class="col-lg-5">
            <div class="dashboard-card h-100">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-edit me-2"></i>Assign Guarantors
                        <?php if (!empty($selected_chit)): 
                            $index = array_search($selected_chit, array_column($chit_options, 'id'));
                            if ($index !== false) echo " - " . htmlspecialchars($chit_options[$index]['chit_name']);
                        endif; ?>
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" id="chitForm">
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Chit Scheme</label>
                                <select id="chits" name="chits" class="form-select" required>
                                    <option value="">-- Select Chit --</option>
                                    <?php foreach($chit_options as $chit): ?>
                                        <option value="<?php echo $chit['id']; ?>" 
                                            <?php echo ($selected_chit == $chit['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($chit['chit_name']); ?> (₹<?php echo number_format($chit['chit_amount'], 2); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <?php if (!empty($selected_chit)): ?>
                            <div class="col-md-6">
                                <label class="form-label">Member</label>
                                <select id="member" name="member" class="form-select" required>
                                    <option value="">-- Select Member --</option>
                                    <?php foreach($members as $member): ?>
                                        <option value="<?php echo $member['id']; ?>" 
                                            <?php echo ($selected_member == $member['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($member['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <?php if (!empty($selected_member)): ?>
                            <div class="guarantor-panel">
                                <?php if (!empty($current_guarantors)): ?>
                                    <div class="mb-2">
                                        <label class="form-label">Current Guarantors:</label>
                                        <div class="d-flex flex-wrap">
                                            <?php foreach($current_guarantors as $position => $guarantor): ?>
                                                <span class="guarantor-badge">
                                                    <i class="fas fa-user-shield me-1"></i>
                                                    <?php echo htmlspecialchars($guarantor['name']); ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <label class="form-label">Select Guarantors:</label>
                                <?php for ($i = 1; $i <= 3; $i++): ?>
                                    <div class="row g-2 mb-2">
                                        <div class="col-md-6">
                                            <select id="guarantor_chit_<?php echo $i; ?>" 
                                                    class="form-select guarantor-chit-select"
                                                    data-position="<?php echo $i; ?>">
                                                <option value="">-- Select Chit --</option>
                                                <?php foreach($all_chits as $chit): ?>
                                                    <?php 
                                                        $selected = false;
                                                        if (isset($current_guarantors[$i]) && 
                                                            $current_guarantors[$i]['chit_id'] == $chit['id']) {
                                                            $selected = true;
                                                        }
                                                    ?>
                                                    <option value="<?php echo $chit['id']; ?>"
                                                        <?php echo $selected ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($chit['chit_name']); ?> (₹<?php echo number_format($chit['chit_amount'], 2); ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <select id="guarantor<?php echo $i; ?>" 
                                                    name="guarantor<?php echo $i; ?>" 
                                                    class="form-select guarantor-select">
                                                <option value="">-- Select Guarantor --</option>
                                                <?php 
                                                    if (isset($current_guarantors[$i])) {
                                                        $current_guarantor = $current_guarantors[$i];
                                                        $self_class = ($current_guarantor['id'] == $selected_member) ? 'text-danger fw-bold' : '';
                                                        echo '<option value="'.$current_guarantor['id'].'" selected class="'.$self_class.'">'
                                                            .htmlspecialchars($current_guarantor['name'])
                                                            .'</option>';
                                                    }
                                                ?>
                                            </select>
                                        </div>
                                    </div>
                                <?php endfor; ?>
                                
                                <div class="d-flex justify-content-end mt-2">
                                    <button type="submit" name="save" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i> Save Guarantors
                                    </button>
                                </div>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Member Guarantors List -->
        <div class="col-lg-7">
            <div class="dashboard-card h-100">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-users me-2"></i>Member Guarantors
                        </h5>
                        <div class="filter-group">
                            <select id="filterChit" class="form-select">
                                <option value="">All Chits</option>
                                <?php foreach($chit_options as $chit): ?>
                                    <option value="<?php echo $chit['id']; ?>">
                                        <?php echo htmlspecialchars($chit['chit_name']); ?> (₹<?php echo number_format($chit['chit_amount'], 2); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="member-list">
                        <?php foreach($all_guaranteed as $member): 
                            $guarantor_count = !empty($member['guaranteed_names']) ? count(explode(', ', $member['guaranteed_names'])) : 0;
                            $is_complete = $guarantor_count >= 3;
                        ?>
                            <div class="member-card <?php echo ($selected_member == $member['member_id']) ? 'highlighted' : ''; ?>" 
                                 data-chit="<?php echo $member['chit_id']; ?>">
                                <div class="member-name">
                                    <span><?php echo htmlspecialchars($member['member_name']); ?></span>
                                    <span class="badge bg-<?php echo $is_complete ? 'success' : 'danger'; ?>">
                                        <?php echo $guarantor_count; ?>/3
                                    </span>
                                </div>
                                <div class="chit-amount">
                                    <?php echo htmlspecialchars($member['chit_name'] ?? ''); ?> (₹<?php echo number_format($member['chit_amount'], 2); ?>) Chit
                                </div>
                                
                                <div class="guarantor-list">
                                    <div class="d-flex align-items-center mb-1">
                                        <div class="guarantor-status status-<?php echo $is_complete ? 'complete' : 'incomplete'; ?>"></div>
                                        <small class="text-muted">Guaranteed by:</small>
                                    </div>
                                    
                                    <?php if (!empty($member['guaranteed_names'])): ?>
                                        <?php 
                                            $guarantors = explode(', ', $member['guaranteed_names']);
                                            foreach($guarantors as $guarantor): 
                                        ?>
                                            <div class="guarantor-item">
                                                <i class="fas fa-user-circle me-2 text-muted" style="font-size: 0.65rem;"></i>
                                                <small><?php echo htmlspecialchars($guarantor); ?></small>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="text-muted small">No guarantors assigned</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include('../../../require/footer.php'); ?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(document).ready(function() {
    // Auto-submit form when member's chit is selected
    $('#chits').change(function() {
        $('#chitForm').submit();
    });
    
    // Auto-submit form when member is selected
    $('#member').change(function() {
        $('#chitForm').submit();
    });
    
    // Load guarantors when guarantor chit is selected
    $(document).on('change', '.guarantor-chit-select', function() {
        var position = $(this).data('position');
        var chitId = $(this).val();
        var memberId = $('#member').val();
        var $guarantorSelect = $('#guarantor'+position);
        
        if (chitId && memberId) {
            $.ajax({
                url: window.location.href,
                type: 'GET',
                data: {
                    ajax: 'get_guarantors',
                    chit_id: chitId,
                    member_id: memberId,
                    position: position,
                    include_self: true
                },
                success: function(response) {
                    $guarantorSelect.html(response);
                    $guarantorSelect.find('option').each(function() {
                        if ($(this).val() == memberId) {
                            $(this).addClass('text-danger fw-bold');
                        }
                    });
                },
                error: function() {
                    alert('Error loading guarantors');
                    $guarantorSelect.html('<option value="">-- Select --</option>');
                }
            });
        } else {
            $guarantorSelect.html('<option value="">-- Select --</option>');
        }
    });
    
    // Filter members by chit amount
    $('#filterChit').change(function() {
        var chitId = $(this).val();
        if (chitId) {
            $('.member-card').hide();
            $('.member-card[data-chit="'+chitId+'"]').show();
        } else {
            $('.member-card').show();
        }
    });
    
    // Initialize guarantor selects if current guarantors exist
    <?php foreach($current_guarantors as $position => $guarantor): ?>
        $('#guarantor_chit_<?php echo $position; ?>').trigger('change');
    <?php endforeach; ?>
});
</script>
</body>
</html>