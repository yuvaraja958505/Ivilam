<?php
$menu = "2";
include('../../config/config.inc.php');
$dynamic = '1';
$datatable = '1';

include('../../require/header.php');

function getStaffName($db, $staffId) {
    $query = "SELECT staff_name FROM staffs WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$staffId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result ? $result['staff_name'] : 'Unknown';
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_manual_attendance'])) {
    try {
        $date = $_POST['attendance_date'];
        $staffIds = $_POST['staff_ids'];
        $inTimes = $_POST['in_time'];
        $outTimes = $_POST['out_time'];

        foreach ($staffIds as $staffId) {
            $checkQuery = "SELECT id FROM attendence WHERE staffid = ? AND DATE(date) = ?";
            $stmt = $db->prepare($checkQuery);
            $stmt->execute([$staffId, $date]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $updateQuery = "UPDATE attendence SET 
                                login = ?,
                                logout = ?,
                                approved = 'yes',
                                approved_date = NOW()
                                WHERE id = ?";
                $stmt = $db->prepare($updateQuery);
                $stmt->execute([
                    $inTimes[$staffId],
                    $outTimes[$staffId],
                    $existing['id']
                ]);
            } else {
                $insertQuery = "INSERT INTO attendence (
                                staffid, login, logout, date, approved, approved_date
                                ) VALUES (?, ?, ?, ?, 'yes', NOW())";
                $stmt = $db->prepare($insertQuery);
                $stmt->execute([
                    $staffId,
                    $inTimes[$staffId],
                    $outTimes[$staffId],
                    $date
                ]);
            }
        }

        $_SESSION['msg'] = '<div class="alert alert-success">Attendance records updated successfully!</div>';
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } catch (PDOException $e) {
        $_SESSION['msg'] = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manual Attendance</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/css/bootstrap-datepicker.min.css">
    <style>
        .staff-checkbox {
            margin-right: 10px;
        }
        .time-input {
            width: 100px;
            display: inline-block;
        }
        .staff-row {
            margin-bottom: 10px;
            padding: 10px;
            border-bottom: 1px solid #eee;
        }
        .staff-row.has-attendance {
            background-color: #f8f9fa;
            opacity: 0.8;
        }
        .datepicker {
            z-index: 9999 !important;
        }
    </style>
</head>
<body>
<div class="content-page">
    <div class="content">
        <div class="container-fluid">
            <?php if (isset($_SESSION['msg'])): ?>
                <?= $_SESSION['msg'] ?>
                <?php unset($_SESSION['msg']); ?>
            <?php endif; ?>

            <div class="row">
                <div class="col-12">
                    <div class="card-box">
                        <h4 class="header-title">Manual Attendance Entry</h4>

                        <form method="post" id="manualAttendanceForm">
                            <div class="row">
                                <div class="form-group col-md-4">
                                    <label>Attendance Date</label>
                                    <input type="text" name="attendance_date" class="form-control datepicker" required 
                                           value="<?= isset($_POST['attendance_date']) ? $_POST['attendance_date'] : date('Y-m-d') ?>">
                                </div>

                                <div class="form-group col-md-4">
                                    <label>&nbsp;</label><br>
                                    <button type="button" id="loadStaffBtn" class="btn btn-primary">Load Staff</button>
                                </div>
                            </div>

                            <div id="staffSelectionArea" style="display: none;">
                                <h5>Select Staff and Enter Times</h5>
                                <div class="form-group">
                                    <button type="button" id="selectAllBtn" class="btn btn-sm btn-secondary mb-2">Select All</button>
                                    <button type="button" id="deselectAllBtn" class="btn btn-sm btn-secondary mb-2">Deselect All</button>
                                </div>

                                <div id="staffListContainer">
                                    <!-- Staff list will be loaded here -->
                                </div>

                                <div class="form-group">
                                    <button type="submit" name="submit_manual_attendance" class="btn btn-success">Save Attendance</button>
                                </div>
                            </div>
                        </form>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include('../../require/footer.php'); ?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/js/bootstrap-datepicker.min.js"></script>
<script>
$(document).ready(function () {
    $('.datepicker').datepicker({
        format: 'yyyy-mm-dd',
        autoclose: true,
        todayHighlight: true,
        container: 'body',
        zIndexOffset: 9999
    });

    $('#loadStaffBtn').click(function () {
        var date = $('input[name="attendance_date"]').val();
        if (!date) {
            alert('Please select a date first');
            return;
        }

        $.ajax({
            url: 'ajax_get_staff.htm',
            type: 'POST',
            data: { date: date },
            success: function (response) {
                $('#staffListContainer').html(response);
                $('#staffSelectionArea').show();
            },
            error: function () {
                alert('Error loading staff list');
            }
        });
    });

    $('#selectAllBtn').click(function () {
        $('.staff-checkbox').prop('checked', true);
    });

    $('#deselectAllBtn').click(function () {
        $('.staff-checkbox').prop('checked', false);
    });
});
</script>
</body>
</html>
