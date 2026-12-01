<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include config file
require_once __DIR__ . '/../../config/config.inc.php';

// Include header file
require_once __DIR__ . '/../../require/header.php';

// Check if user is logged in (example)
/*
if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit();
}
*/
?>

<?php
// Fetch all templates using PDO
try {
    $stmt = $db->query("SELECT * FROM templates ORDER BY id DESC");
    $templates = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>Error fetching templates: " . htmlspecialchars($e->getMessage()) . "</div>";
    $templates = []; // Set empty array if query fails
}
?>
<!--<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">-->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<div class="container" style="margin-top:100px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Saved Templates</h3>
        <a href="<?php echo htmlspecialchars($sitename); ?>pages/master/add_template.php" class="btn btn-primary">
             Add Template
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-striped table-hover">
            <thead class="thead-dark">
                <tr>
                    <th width="5%">ID</th>
                    <th width="15%">Template Name</th>
                    <th width="25%">Subject</th>
                    <th width="30%">Content</th>
                    <th width="25%">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($templates)): ?>
                    <?php foreach ($templates as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['id']) ?></td>
                            <td><?= htmlspecialchars($row['template_name']) ?></td>
                            
                            <td><?= htmlspecialchars($row['subject']) ?></td>
                            <td><?= htmlspecialchars($row['content']) ?></td>
                            <td>
                                <div class="d-flex gap-2">
                                    <div>
                                       <a href="<?= $sitename ?>pages/master/edit_template.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-warning">
      Edit
</a>
                                    </div>
                                    <div>
                                        <a href="<?= $sitename ?>pages/master/delete_template.php?id=<?= $row['id'] ?>" 
   class="btn btn-sm btn-danger"
   onclick="return confirm('Are you sure?');">
      Delete
</a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="text-center text-muted py-4">No templates found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
// Include footer file if needed
// require_once __DIR__ . '/../../require/footer.php';
?>