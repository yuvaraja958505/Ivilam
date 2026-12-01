<?php
$menu = "28";
include ('../../../config/config.inc.php');
$dynamic = '1';
$datatable = '1';
include ('../../../require/header.php');
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get all documents
$stmt = $db->prepare("SELECT cd.*, dc.name as category_name 
                      FROM company_documents cd
                      LEFT JOIN document_categories dc ON cd.category_id = dc.id
                      ORDER BY cd.created_at DESC");
$stmt->execute();
$documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
    /* Ensure horizontal scrolling for tables on mobile */
    .table-responsive {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch; /* Smooth scrolling on iOS */
        margin-bottom: 20px;
    }
    
    /* Optional: Make sure the table doesn't break words in cells */
    .table-responsive table td {
        white-space: nowrap;
    }
    
    /* For very small screens */
    @media (max-width: 576px) {
        .table-responsive {
            margin-left: -15px;
            margin-right: -15px;
        }
        .table-responsive table {
            width: auto !important;
        }
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
            margin-bottom: 3px;
        }
    }
    
    /* Fix for DataTables responsive on mobile */
    .dt-responsive.nowrap td {
        white-space: normal !important;
    }
</style>

<div class="content-page">
    <div class="content">
        <div class="page-title-box d-flex justify-content-between align-items-center">
            <div>
                <h4 class="page-title">Company Documents</h4>
                <ol class="breadcrumb">
                    <li><a href="<?php echo $sitename; ?>">Dashboard</a></li>
                    <li class="active">Company Documents</li>
                </ol>
            </div>
            <div>
                <a href="<?php echo $sitename; ?>pages/master/companydocs/addDocuments.htm" class="btn btn-primary">Add Documents</a>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table id="documentsTable" class="table table-striped table-bordered dt-responsive nowrap" style="border-collapse: collapse; border-spacing: 0; width: 100%;">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Category</th>
                                <th>File Type</th>
                                <th>Uploaded On</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($documents as $document): ?>
                            <tr>
                                <td><?php echo $document['id']; ?></td>
                                <td><?php echo htmlspecialchars($document['title']); ?></td>
                                <td><?php echo $document['category_name'] ?? 'Uncategorized'; ?></td>
                                <td><?php echo strtoupper($document['file_type']); ?></td>
                                <td><?php echo date('M d, Y h:i A', strtotime($document['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="<?php echo $sitename; ?>pages/master/companydocs/editDocument.php?id=<?php echo $document['id']; ?>" class="btn btn-primary" title="Edit">Edit</a>
                                        <a href="<?php echo $sitename; ?>pages/master/companydocs/deleteDocument.php?id=<?php echo $document['id']; ?>" class="btn btn-danger" title="Delete" onclick="return confirm('Are you sure you want to delete this document?');">Delete</a>
                                        <a href="<?php echo $document['file_path']; ?>" class="btn btn-success" title="Open in browser" target="_blank">View</a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#documentsTable').DataTable({
        responsive: true,
        scrollX: true,
        columnDefs: [
            { responsivePriority: 1, targets: 0 }, // ID column
            { responsivePriority: 2, targets: 1 }, // Title column
            { responsivePriority: 3, targets: -1 }, // Actions column
            { responsivePriority: 4, targets: 2 }, // Category column
            { responsivePriority: 5, targets: 3 }, // File Type column
            { responsivePriority: 6, targets: 4 }  // Uploaded On column
        ],
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search documents...",
            lengthMenu: "Show _MENU_ documents per page",
            zeroRecords: "No documents found",
            info: "Showing _START_ to _END_ of _TOTAL_ documents",
            infoEmpty: "No documents available",
            infoFiltered: "(filtered from _MAX_ total documents)"
        }
    });
});
</script>

<?php include ('../../../require/footer.php'); ?>