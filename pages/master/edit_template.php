<?php
// Start session and include config
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/config.inc.php';

// Check ID parameter
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error_message'] = "Invalid template ID";
    header("Location: " . $sitename . "pages/master/template.php");
    exit();
}

$id = (int)$_GET['id'];
$fields = ['name', 'emailid', 'mobile']; // Placeholder fields

// Fetch template data
try {
    $stmt = $db->prepare("SELECT * FROM templates WHERE id = ?");
    $stmt->execute([$id]);
    $template = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$template) {
        $_SESSION['error_message'] = "Template not found";
        header("Location: " . $sitename . "pages/master/template.php");
        exit();
    }
} catch (PDOException $e) {
    $_SESSION['error_message'] = "Database error: " . $e->getMessage();
    header("Location: " . $sitename . "pages/master/template.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST['template_name']) || empty($_POST['subject']) || empty($_POST['content'])) {
        $_SESSION['error_message'] = "All fields are required!";
    } else {
        try {
            $stmt = $db->prepare("UPDATE templates SET template_name = ?, subject = ?, content = ? WHERE id = ?");
            $stmt->execute([
                $_POST['template_name'],
                $_POST['subject'],
                $_POST['content'],
                $id
            ]);
            
            $_SESSION['success_message'] = "Template updated successfully!";
            // Redirect to template listing page to show success message
            header("Location: " . $sitename . "pages/master/template.php");
            exit();
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Error updating template: " . $e->getMessage();
        }
    }
}
?>
<?php include __DIR__ . '/../../require/header.php'; ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Template</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.ckeditor.com/4.25.1/standard/ckeditor.js"></script>
</head>
<body>
<div class="container mt-5 mb-5">
    <!-- Only show error messages here, success messages will show on template.php -->
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= $_SESSION['error_message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Edit Template</h2>
    </div>

    <form method="POST">
        <div class="mb-3">
            <label for="template_name" class="form-label">Template Name</label>
            <input type="text" name="template_name" id="template_name" class="form-control" 
                   value="<?= htmlspecialchars($template['template_name']) ?>" required>
        </div>

        <div class="mb-3">
            <label for="subject" class="form-label">Subject</label>
            <input type="text" name="subject" id="subject" class="form-control" 
                   value="<?= htmlspecialchars($template['subject']) ?>" required>
        </div>

        <div class="mb-3">
            <label for="content" class="form-label">Content</label>
            <textarea name="content" id="content" class="form-control" required>
                <?= htmlspecialchars($template['content']) ?>
            </textarea>
        </div>

        <div class="d-flex justify-content-between">
            <button type="submit" class="btn btn-primary">
                  Update Template
            </button>
        </div>
    </form>
</div>

<script>
    CKEDITOR.replace('content', {
        toolbar: [
            { name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', 'RemoveFormat'] },
            { name: 'paragraph', items: ['NumberedList', 'BulletedList', '-', 'Blockquote'] },
            { name: 'links', items: ['Link', 'Unlink'] },
            { name: 'insert', items: ['Image', 'Table'] },
            { name: 'document', items: ['Source'] }
        ]
    });

    document.addEventListener('DOMContentLoaded', function() {
        const fieldDropdown = document.createElement('select');
        fieldDropdown.id = 'field-dropdown';
        fieldDropdown.className = 'form-select mb-3';
        
        const defaultOption = document.createElement('option');
        defaultOption.value = '';
        defaultOption.textContent = 'Insert Placeholder';
        fieldDropdown.appendChild(defaultOption);
        
        <?php foreach ($fields as $field): ?>
            const option = document.createElement('option');
            option.value = '<?= '$' . $field ?>';
            option.textContent = '<?= $field ?>';
            fieldDropdown.appendChild(option);
        <?php endforeach; ?>
        
        fieldDropdown.addEventListener('change', function() {
            if (this.value) {
                const subjectInput = document.getElementById('subject');
                subjectInput.value += ' ' + this.value;
                this.selectedIndex = 0;
            }
        });
        
        document.querySelector('label[for="content"]').after(fieldDropdown);
    });
</script>

<!-- Include Bootstrap JS for alert dismissal -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>