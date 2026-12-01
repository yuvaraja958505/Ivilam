<?php

// Include config file
require_once __DIR__ . '/../../config/config.inc.php';
include ('../../require/header.php');

// Check database connection
if (!isset($db) && !isset($connection_string)) {
    die("<div class='alert alert-danger'>Database connection not established!</div>");
}

// Fetch columns from job_applicants table
$fields = ['name', 'emailid', 'mobile'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate inputs
    if (empty($_POST['template_name']) || empty($_POST['subject']) || empty($_POST['content'])) {
        $_SESSION['error_message'] = "All fields are required!";
    } else {
        try {
            $template_name = htmlspecialchars($_POST['template_name']);
            $subject = htmlspecialchars($_POST['subject']);
            $content = $_POST['content']; // CKEditor content doesn't need htmlspecialchars
            
            $stmt = $db->prepare("INSERT INTO templates (template_name, subject, content) VALUES (?, ?, ?)");
            $stmt->execute([$template_name, $subject, $content]);
            
            $_SESSION['success_message'] = "Template saved successfully!";
            
            // JavaScript redirect to prevent header issues
            echo "<script>window.location.href = window.location.href;</script>";
            exit();
            
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Error saving template: " . htmlspecialchars($e->getMessage());
        }
    }
}
ob_end_flush(); // End output buffering and send content
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Template</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.ckeditor.com/4.25.1/standard/ckeditor.js"></script>
    <style>
        .ck-editor__editable { min-height: 300px; }
        .form-container { max-width: 800px; margin: 0 auto; }
    </style>
</head>
<body>
<div class="content-page">
    <!-- Start content -->
    <div class="content">
        <div class="container-fluid">
        
        <?php
    // Display messages
    if (isset($_SESSION['success_message'])) {
        echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                '.htmlspecialchars($_SESSION['success_message']).'
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>';
        unset($_SESSION['success_message']);
    }
    
    if (isset($_SESSION['error_message'])) {
        echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                '.htmlspecialchars($_SESSION['error_message']).'
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>';
        unset($_SESSION['error_message']);
    }
    ?>

    <h2 class="mb-4">Create Email Template</h2>
    <form method="POST" id="templateForm">
        <div class="mb-3">
            <label for="template_name" class="form-label">Template Name <span class="text-danger">*</span></label>
            <input type="text" name="template_name" id="template_name" class="form-control" required
                   value="<?= isset($_POST['template_name']) ? htmlspecialchars($_POST['template_name']) : '' ?>">
        </div>

        <div class="mb-3">
            <label for="subject" class="form-label">Subject <span class="text-danger">*</span></label>
            <div class="input-group">
                <input type="text" name="subject" id="subject" class="form-control" 
                       placeholder="e.g., Hi $name, your email is $emailid" required
                       value="<?= isset($_POST['subject']) ? htmlspecialchars($_POST['subject']) : '' ?>">
                
            </div>
        </div>

        <div class="mb-3">
            <label for="content" class="form-label">Content <span class="text-danger">*</span></label>
            <textarea name="content" id="content" rows="6" class="form-control" required><?= 
                isset($_POST['content']) ? $_POST['content'] : '' 
            ?></textarea>
        </div>

        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
            <button type="submit" class="btn btn-primary me-md-2">
                <i class="bi bi-save"></i> Save Template
            </button>
            <button type="reset" class="btn btn-outline-secondary">Reset</button>
        </div>
    </form>
</div>

<!-- Placeholders Modal -->
<div class="modal fade" id="placeholdersModal" tabindex="-1" aria-labelledby="placeholdersModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="placeholdersModalLabel">Available Placeholders</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Click on any placeholder to insert it into your subject or content.</p>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($fields as $field): ?>
                        <button type="button" class="btn btn-sm btn-outline-primary insert-placeholder" 
                                data-placeholder="<?= '$'.$field ?>">
                            <?= $field ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Initialize CKEditor
    CKEDITOR.replace('content', {
        toolbar: [
            { name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', 'RemoveFormat'] },
            { name: 'paragraph', items: ['NumberedList', 'BulletedList', '-', 'Blockquote'] },
            { name: 'links', items: ['Link', 'Unlink'] },
            { name: 'insert', items: ['Image', 'Table'] },
            { name: 'document', items: ['Source'] }
        ],
        removePlugins: 'elementspath',
        resize_enabled: false
    });

    // Handle placeholder insertion
    document.addEventListener('DOMContentLoaded', function() {
        const insertButtons = document.querySelectorAll('.insert-placeholder');
        const subjectInput = document.getElementById('subject');
        let activeField = null;
        
        // Track which field has focus
        subjectInput.addEventListener('focus', () => activeField = subjectInput);
        CKEDITOR.instances.content.on('focus', () => activeField = 'editor');
        
        insertButtons.forEach(button => {
            button.addEventListener('click', function() {
                const placeholder = this.getAttribute('data-placeholder');
                
                if (activeField === subjectInput) {
                    const currentValue = subjectInput.value;
                    const cursorPos = subjectInput.selectionStart;
                    subjectInput.value = currentValue.substring(0, cursorPos) + placeholder + 
                                         currentValue.substring(cursorPos);
                    subjectInput.focus();
                } else if (activeField === 'editor') {
                    CKEDITOR.instances.content.insertText(placeholder);
                } else {
                    // Default to subject if nothing is focused
                    subjectInput.value += ' ' + placeholder;
                    subjectInput.focus();
                }
                
                // Close modal after insertion
                bootstrap.Modal.getInstance(document.getElementById('placeholdersModal')).hide();
            });
        });
    });
</script>
</body>
</html>