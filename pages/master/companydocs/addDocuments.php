<?php
$menu = "28";
include ('../../../config/config.inc.php');
include ('../../../require/header.php');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get categories for dropdown
$stmt = $db->query("SELECT * FROM document_categories WHERE is_active = 1");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $title = $_POST['title'];
        $description = $_POST['description'];
        $category_id = $_POST['category_id'] ?: null;
        
        // File upload handling
        $uploadDir = '../../uploads/documents/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $fileName = $_FILES['document']['name'];
        $fileTmp = $_FILES['document']['tmp_name'];
        $fileSize = $_FILES['document']['size'];
        $fileType = pathinfo($fileName, PATHINFO_EXTENSION);
        
        // Generate unique filename
        $newFileName = uniqid() . '.' . $fileType;
        $filePath = $uploadDir . $newFileName;
        
        // Validate file type
        $allowedTypes = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png'];
        if (!in_array(strtolower($fileType), $allowedTypes)) {
            throw new Exception('Only PDF, Word, Excel, PowerPoint, and image files are allowed.');
        }
        
        // Validate file size (10MB max)
        if ($fileSize > 10485760) {
            throw new Exception('File size must be less than 10MB.');
        }
        
        // Move uploaded file
        if (!move_uploaded_file($fileTmp, $filePath)) {
            throw new Exception('Failed to upload file.');
        }
        
        // Insert into database
        $stmt = $db->prepare("INSERT INTO company_documents 
                             (title, description, file_name, file_path, file_type, file_size, category_id, created_by) 
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $title, 
            $description, 
            $fileName,
            $filePath,
            $fileType,
            $fileSize,
            $category_id,
            $_SESSION['user_id']
        ]);
        
        $_SESSION['success'] = "Document uploaded successfully!";
        header("Location: viewCompanyDocuments.htm");
        exit();
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<div class="content-page">
    <div class="content">
        <div class="page-title-box d-flex justify-content-between align-items-center">
            <div>
                <h4 class="page-title">Add New Document</h4>
                <ol class="breadcrumb">
                    <li><a href="<?php echo $sitename; ?>">Dashboard</a></li>
                    <li><a href="<?php echo $sitename; ?>pages/master/companydocs/viewCompanyDocuments.php">Company Documents</a></li>
                    <li class="active">Add New Document</li>
                </ol>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="post" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="title">Document Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="title" name="title" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="category_id">Category</label>
                        <select class="form-control" id="category_id" name="category_id">
                            <option value="">-- Select Category --</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="document">Document File <span class="text-danger">*</span></label>
                        <div class="custom-file">
                            <input type="file" class="custom-file-input" id="document" name="document" required>
                            <label class="custom-file-label" for="document">Choose file</label>
                        </div>
                        <small class="form-text text-muted">Allowed file types: PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, JPEG, PNG (Max 10MB)</small>
                    </div>
                    
                    <div class="form-group text-center mt-4">
                        <button type="submit" class="btn btn-primary">Upload Document</button>
                        <a href="<?php echo $sitename; ?>pages/master/companydocs/viewCompanyDocuments.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Show file name in custom file input
document.querySelector('.custom-file-input').addEventListener('change', function(e) {
    var fileName = document.getElementById("document").files[0].name;
    var nextSibling = e.target.nextElementSibling;
    nextSibling.innerText = fileName;
});
</script>

<?php include ('../../../require/footer.php'); ?>