<?php
$menu = "28";
include ('../../../config/config.inc.php');
include ('../../../require/header.php');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: viewCompanyDocuments.php");
    exit();
}

$id = $_GET['id'];

// Get document details
$stmt = $db->prepare("SELECT * FROM company_documents WHERE id = ?");
$stmt->execute([$id]);
$document = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$document) {
    $_SESSION['error'] = "Document not found!";
    header("Location: viewCompanyDocuments.php");
    exit();
}

// Get categories for dropdown
$stmt = $db->query("SELECT * FROM document_categories WHERE is_active = 1");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $title = $_POST['title'];
        $description = $_POST['description'];
        $category_id = $_POST['category_id'] ?: null;
        
        // If new file is uploaded
        if (!empty($_FILES['document']['name'])) {
            // Delete old file
            if (file_exists($document['file_path'])) {
                unlink($document['file_path']);
            }
            
            // Upload new file
            $uploadDir = '../../uploads/documents/';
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
            
            // Update with new file info
            $stmt = $db->prepare("UPDATE company_documents 
                                SET title = ?, description = ?, file_name = ?, file_path = ?, 
                                    file_type = ?, file_size = ?, category_id = ?, updated_at = NOW() 
                                WHERE id = ?");
            $stmt->execute([
                $title, $description, $fileName, $filePath, 
                $fileType, $fileSize, $category_id, $id
            ]);
        } else {
            // Update without changing file
            $stmt = $db->prepare("UPDATE company_documents 
                                SET title = ?, description = ?, category_id = ?, updated_at = NOW() 
                                WHERE id = ?");
            $stmt->execute([$title, $description, $category_id, $id]);
        }
        
        $_SESSION['success'] = "Document updated successfully!";
        header("Location: viewCompanyDocuments.php");
        exit();
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Helper function to get file icon
function getFileIcon($fileType) {
    $fileType = strtolower($fileType);
    if (in_array($fileType, ['pdf'])) return 'far fa-file-pdf';
    if (in_array($fileType, ['doc', 'docx'])) return 'far fa-file-word';
    if (in_array($fileType, ['xls', 'xlsx'])) return 'far fa-file-excel';
    if (in_array($fileType, ['ppt', 'pptx'])) return 'far fa-file-powerpoint';
    if (in_array($fileType, ['jpg', 'jpeg', 'png', 'gif'])) return 'far fa-file-image';
    return 'far fa-file';
}

// Helper function to format file size
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } elseif ($bytes > 1) {
        return $bytes . ' bytes';
    } elseif ($bytes == 1) {
        return '1 byte';
    } else {
        return '0 bytes';
    }
}
?>

<div class="content-page">
    <div class="content">
        <div class="page-title-box d-flex justify-content-between align-items-center">
            <div>
                <h4 class="page-title">Edit Document</h4>
                <ol class="breadcrumb">
                    <li><a href="<?php echo $sitename; ?>">Dashboard</a></li>
                    <li><a href="<?php echo $sitename; ?>pages/master/companydocs/viewCompanyDocuments.htm">Company Documents</a></li>
                    <li class="active">Edit Document</li>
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
                        <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($document['title']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($document['description']); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="category_id">Category</label>
                        <select class="form-control" id="category_id" name="category_id">
                            <option value="">-- Select Category --</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>" <?php echo ($category['id'] == $document['category_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Current File</label>
                        <div class="alert alert-light">
                            <i class="<?php echo getFileIcon($document['file_type']); ?> mr-2"></i>
                            <?php echo htmlspecialchars($document['file_name']); ?>
                            <small class="text-muted ml-2">(<?php echo formatFileSize($document['file_size']); ?>)</small>
                            <a href="<?php echo $document['file_path']; ?>" class="btn btn-sm btn-link" download>Download</a>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="document">Replace File (Leave blank to keep current file)</label>
                        <div class="custom-file">
                            <input type="file" class="custom-file-input" id="document" name="document">
                            <label class="custom-file-label" for="document"><?php echo htmlspecialchars($document['file_name']); ?></label>
                        </div>
                        <small class="form-text text-muted">Allowed file types: PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, JPEG, PNG (Max 10MB)</small>
                    </div>
                    
                    <div class="form-group text-center mt-4" style="padding: 15px; background: #f8f9fa; border-radius: 5px;">
                        <button type="submit" class="btn btn-primary">Update Document</button>
                        <a href="<?php echo $sitename; ?>pages/master/companydocs/viewCompanyDocuments.htm" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Show file name in custom file input
document.querySelector('.custom-file-input').addEventListener('change', function(e) {
    var fileName = document.getElementById("document").files[0]?.name || "<?php echo htmlspecialchars($document['file_name']); ?>";
    var nextSibling = e.target.nextElementSibling;
    nextSibling.innerText = fileName;
});
</script>

<?php include ('../../../require/footer.php'); ?>