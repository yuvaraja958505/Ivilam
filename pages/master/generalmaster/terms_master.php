<?php
$menu = "4";
$thispageid = 17;
include('../../../config/config.inc.php');
include('../../../require/header.php');

$message = "";
$error = "";

// Handle form submission
if (isset($_POST['save_terms'])) {
    $content = $_POST['content'];
    $status = $_POST['status'];
    
    try {
        if (isset($_POST['id']) && !empty($_POST['id'])) {
            $stmt = $db->prepare("UPDATE terms_and_conditions SET content = ?, status = ? WHERE id = ?");
            $stmt->execute([$content, $status, $_POST['id']]);
            $message = "Terms & Conditions updated successfully.";
        } else {
            $stmt = $db->prepare("INSERT INTO terms_and_conditions (content, status) VALUES (?, ?)");
            $stmt->execute([$content, $status]);
            $message = "Terms & Conditions added successfully.";
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Fetch current terms
$stmt = $db->query("SELECT * FROM terms_and_conditions ORDER BY id DESC LIMIT 1");
$current_terms = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$current_terms) {
    $current_terms = ['id' => '', 'content' => '', 'status' => 'active'];
}
?>

<div class="content-page">
    <div class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-12">
                    <div class="page-title-box">
                        <h4 class="page-title">Manage Terms & Conditions</h4>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="general_master.htm">General Master</a></li>
                            <li class="breadcrumb-item active">Terms & Conditions</li>
                        </ol>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <div class="card-box">
                        <?php if ($message): ?>
                            <div class="alert alert-success"><?php echo $message; ?></div>
                        <?php endif; ?>
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <form method="POST">
                            <input type="hidden" name="id" value="<?php echo $current_terms['id']; ?>">
                            
                            <div class="form-group">
                                <label>Terms and Conditions Content</label>
                                <textarea name="content" class="form-control" rows="15" required><?php echo htmlspecialchars($current_terms['content']); ?></textarea>
                                <small class="text-muted">You can use HTML tags for formatting.</small>
                            </div>

                            <div class="form-group">
                                <label>Status</label>
                                <select name="status" class="form-control" style="max-width: 200px;">
                                    <option value="active" <?php echo $current_terms['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo $current_terms['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>

                            <div class="form-group m-b-0">
                                <button type="submit" name="save_terms" class="btn btn-primary waves-effect waves-light">
                                    <i class="fa fa-save m-r-5"></i> Save Terms & Conditions
                                </button>
                                <a href="general_master.htm" class="btn btn-secondary waves-effect m-l-5">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include('../../../require/footer.php'); ?>
