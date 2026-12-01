<?php
session_start();
include('../../../config/config.inc.php');
$suid = $_SESSION['usertypeid'];
include('../../../require/header.php');
global $db;

// Validate Holiday Type
function isValidHolidayType($type) {
    $validTypes = ['Government', 'Public', 'Optional'];
    return in_array($type, $validTypes);
}

// Handle Add Holiday with Duplicate Check
if (isset($_POST['add_holiday'])) {
    $holidayDate = $_POST['holiday_date'];
    $holidayName = $_POST['holiday_name'];
    $holidayType = $_POST['holiday_type'];
    $year = $_POST['year'];
    $day = date('l', strtotime($holidayDate));

    if (!isValidHolidayType($holidayType)) {
        echo "<script>alert('Invalid holiday type selected. Please try again.'); window.location='holidaymaster.htm';</script>";
        exit;
    }

    // Check for duplicate
    $checkStmt = $db->prepare("SELECT COUNT(*) FROM holidays WHERE holiday_date = ? AND holiday_name = ?");
    $checkStmt->execute([$holidayDate, $holidayName]);
    $count = $checkStmt->fetchColumn();

    if ($count > 0) {
        echo "<script>alert('Holiday already exists with the same name and date.'); window.location='holidaymaster.htm';</script>";
    } else {
        $stmt = $db->prepare("INSERT INTO holidays (holiday_date, holiday_name, holiday_type, year, day) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$holidayDate, $holidayName, $holidayType, $year, $day]);

        echo "<script>alert('Holiday added successfully.'); window.location='holidaymaster.htm';</script>";
    }
}

// Handle Edit Holiday
if (isset($_POST['edit_holiday'])) {
    $holidayId = $_POST['holiday_id'];
    $holidayDate = $_POST['holiday_date'];
    $holidayName = $_POST['holiday_name'];
    $holidayType = $_POST['holiday_type'];
    $year = $_POST['year'];
    $day = date('l', strtotime($holidayDate));

    if (!isValidHolidayType($holidayType)) {
        echo "<script>alert('Invalid holiday type selected. Please try again.'); window.location='holidaymaster.htm';</script>";
        exit;
    }

    $stmt = $db->prepare("UPDATE holidays SET holiday_date=?, holiday_name=?, holiday_type=?, year=?, day=? WHERE id=?");
    $stmt->execute([$holidayDate, $holidayName, $holidayType, $year, $day, $holidayId]);

    echo "<script>alert('Holiday updated successfully.'); window.location='holidaymaster.htm';</script>";
}

// Handle Delete Holiday
if (isset($_GET['delete'])) {
    $holidayId = $_GET['delete'];
    $stmt = $db->prepare("DELETE FROM holidays WHERE id=?");
    $stmt->execute([$holidayId]);

    echo "<script>alert('Holiday deleted successfully.'); window.location='holidaymaster.htm';</script>";
}

// Fetch holidays from the database
$holidaysQuery = $db->prepare("SELECT * FROM holidays ORDER BY holiday_date DESC");
$holidaysQuery->execute();
$holidays = $holidaysQuery->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="content-page">
    <div class="content">
        <div class="container-fluid">
            <h4 class="page-title">Holiday Management</h4>

            <!-- Form to Add Holiday -->
            <form method="POST" action="">
                <div class="row">
                    <div class="col-md-3">
                        <label>Holiday Date</label>
                        <input type="date" name="holiday_date" required class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label>Holiday Name</label>
                        <input type="text" name="holiday_name" required placeholder="Holiday Name" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label>Holiday Type</label>
                        <select name="holiday_type" class="form-control" required>
                            <option value="Government">Government</option>
                            <option value="Public">Public</option>
                            <option value="Optional">Optional</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label>Year</label>
                        <input type="number" name="year" required placeholder="Year (e.g., 2025)" class="form-control" min="2024" max="2100">
                    </div>
                    <div class="col-md-1 mt-4">
                        <button type="submit" name="add_holiday" class="btn btn-success">Add Holiday</button>
                    </div>
                </div>
            </form>

            <!-- Display Holiday List -->
            <h3>Upcoming Holidays</h3>
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Holiday Date</th>
                            <th>Holiday Name</th>
                            <th>Holiday Type</th>
                            <th>Year</th>
                            <th>Day</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($holidays as $holiday) { ?>
                            <tr>
                                <td><?php echo date("d-M-Y", strtotime($holiday['holiday_date'])); ?></td>
                                <td><?php echo htmlspecialchars($holiday['holiday_name']); ?></td>
                                <td><?php echo !empty($holiday['holiday_type']) ? htmlspecialchars($holiday['holiday_type']) : 'N/A'; ?></td>
                                <td><?php echo htmlspecialchars($holiday['year']); ?></td>
                                <td><?php echo htmlspecialchars($holiday['day']); ?></td>
                                <td>
                                    <!-- Edit Button -->
                                    <button class="btn btn-warning btn-sm" onclick="openEditPopup(<?php echo $holiday['id']; ?>, '<?php echo $holiday['holiday_date']; ?>', '<?php echo htmlspecialchars($holiday['holiday_name']); ?>', '<?php echo htmlspecialchars($holiday['holiday_type']); ?>', '<?php echo $holiday['year']; ?>')">Edit</button>

                                    <!-- Delete Button -->
                                    <a href="?delete=<?php echo $holiday['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this holiday?')">Delete</a>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Edit Popup Modal -->
<div id="editModal" class="modal" style="display:none; position: fixed; top: 20%; left: 35%; width: 30%; height:60%; background-color: white; padding: 20px; border-radius: 8px; border: 1px solid #ccc; z-index: 9999;">
    <h4>Edit Holiday</h4>
    <form method="POST" action="">
        <input type="hidden" name="holiday_id" id="edit_holiday_id">
        <label>Holiday Date</label>
        <input type="date" name="holiday_date" id="edit_holiday_date" class="form-control" required>
        <label>Holiday Name</label>
        <input type="text" name="holiday_name" id="edit_holiday_name" class="form-control" required>
        <label>Holiday Type</label>
        <select name="holiday_type" id="edit_holiday_type" class="form-control" required>
            <option value="Government">Government</option>
            <option value="Public">Public</option>
            <option value="Optional">Optional</option>
        </select>
        <label>Year</label>
        <input type="number" name="year" id="edit_holiday_year" class="form-control" min="2024" max="2100" required>
        <button type="submit" name="edit_holiday" class="btn btn-primary mt-2">Save Changes</button>
        <button type="button" class="btn btn-secondary mt-2" onclick="closeEditPopup()">Cancel</button>
    </form>
</div>

<script>
function openEditPopup(id, date, name, type, year) {
    document.getElementById('edit_holiday_id').value = id;
    document.getElementById('edit_holiday_date').value = date;
    document.getElementById('edit_holiday_name').value = name;
    document.getElementById('edit_holiday_year').value = year;
    document.getElementById('edit_holiday_type').value = type;
    document.getElementById('editModal').style.display = 'block';
}

function closeEditPopup() {
    document.getElementById('editModal').style.display = 'none';
}
</script>

<?php include('../../../require/footer.php'); ?>
