<?php
$menu = "28";
include ('../../config/config.inc.php');
$dynamic = '1';
$datatable = '1';
include ('../../require/header.php');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>

<!-- Content Wrapper. Contains page content -->
<div class="content-page">
    <!-- Start content -->
    <div class="content">

        <!-- Page Title & Breadcrumb -->
        <div class="page-title-box d-flex justify-content-between align-items-center">
            <div>
                <h4 class="page-title">Job Applicants</h4>
                <ol class="breadcrumb">
                    <li><a href="<?php echo $sitename; ?>">Dashboard</a></li>
                    <li class="active">Job Applicants</li>
                </ol>
            </div>
            <div>
                <a href="<?php echo $sitename; ?>pages/master/template.php" class="btn btn-primary">Template</a>
            </div>
        </div>

        <!-- Main content -->
        <div class="row">
            <div class="col-12">
                <div class="card-box">

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4 class="header-title mb-0">All Applicants</h4>
                        <div class="d-flex">
                            <!-- Status Filter Dropdown -->
                            <div class="mr-2">
                                <select id="statusFilter" class="form-control">
                                    <option value="">All Statuses</option>
                                    <option value="new">New</option>
                                    <option value="selected">Selected</option>
                                    <option value="rejected">Rejected</option>
                                    <option value="reviewed">Reviewed</option>
                                    <option value="shortlisted">Shortlisted</option>
                                </select>
                            </div>
                            <!-- Search Box -->
                            <div class="input-group" style="width: 300px;">
                                <input type="text" id="table_search" class="form-control" placeholder="Search applicants...">
                                <div class="input-group-append">
                                    <button class="btn btn-primary" type="button"><i class="fa fa-search"></i></button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table id="applicantsTable" class="table table-bordered table-hover dt-responsive nowrap">
                            <thead class="thead-light">
                                <tr>
                                    <th>S.No</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Experience</th>
                                    <th>Expected CTC</th>
                                    <th>Applied On</th>
                                    <th>Status</th>
                                    <th>Notes</th>
                                    <th>Email History</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
        <?php
        try {
            // Modify your SQL query to join with email history
            $sql = "SELECT ja.*, 
                    (SELECT COUNT(*) FROM applicant_email_history aeh WHERE aeh.applicant_id = ja.id) as email_count,
                    (SELECT MAX(sent_at) FROM applicant_email_history aeh WHERE aeh.applicant_id = ja.id) as last_email_date
                    FROM job_applicants ja 
                    ORDER BY ja.application_date DESC";
            $stmt = $db->prepare($sql);
            $stmt->execute();
            $applicants = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $total = count($applicants);

            if ($total > 0) {   
                foreach ($applicants as $applicant) {
                    echo '<tr>
                        <td>' . $total-- . '</td>
                        <td>' . htmlspecialchars($applicant['name']) . '</td>
                        <td>' . htmlspecialchars($applicant['emailid']) . '</td>
                        <td>' . htmlspecialchars($applicant['mobile']) . '</td>
                        <td>' . htmlspecialchars($applicant['experience']) . ' years</td>
                        <td>' . htmlspecialchars($applicant['expected_ctc']) . ' LPA</td>
                        <td>' . date('d M Y', strtotime($applicant['application_date'])) . '</td>
                        <td>
                            <select class="form-control status-dropdown" data-id="' . $applicant['id'] . '" style="min-width: 120px;">
                                <option value="new"' . ($applicant['status'] == 'New' ? ' selected' : '') . '>New</option>
                                <option value="selected"' . ($applicant['status'] == 'Selected' ? ' selected' : '') . '>Selected</option>
                                <option value="rejected"' . ($applicant['status'] == 'Rejected' ? ' selected' : '') . '>Rejected</option>
                                <option value="reviewed"' . ($applicant['status'] == 'Reviewed' ? ' selected' : '') . '>Reviewed</option>
                                <option value="shortlisted"' . ($applicant['status'] == 'Shortlisted' ? ' selected' : '') . '>Shortlisted</option>
                            </select>
                        </td>
                        <td>';
                    if (!empty($applicant['message'])) {
                        echo '<span class="badge badge-info" data-toggle="tooltip" title="' . htmlspecialchars($applicant['message']) . '">
                            <i class="fa fa-comment"></i> Note
                        </span>';
                    } else {
                        echo '-';
                    }
                    echo '</td>
                        <td>';
                    
                    // Display email history info
                    if ($applicant['email_count'] > 0) {
                        echo '<span class="badge badge-primary" data-toggle="popover" title="Email History" 
                              data-content="Last sent: ' . date('d M Y H:i', strtotime($applicant['last_email_date'])) . '" 
                              data-trigger="hover" data-html="true" data-id="' . $applicant['id'] . '">
                              <i class="fa fa-envelope"></i> ' . $applicant['email_count'] . '
                              </span>';
                    } else {
                        echo '-';
                    }
                    
                    echo '</td>
                        <td>
                            <div class="btn-group">
                                <button type="button" class="btn btn-sm btn-info view-applicant" data-id="' . $applicant['id'] . '" title="View">
                                    <i class="fa fa-eye"></i>
                                </button>
                                <a href="' . $applicant['resume_path'] . '" class="btn btn-sm btn-primary" title="Download Resume" target="_blank">
                                    <i class="fa fa-download"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-success send-email" data-id="' . $applicant['id'] . '" title="Send Email">
                                    <i class="fa fa-envelope"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-danger delete-applicant" data-id="' . $applicant['id'] . '" title="Delete">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>';
                }
            } else {
                echo '<tr><td colspan="12" class="text-center">No applicants found</td></tr>';
            }
        } catch (PDOException $e) {
            echo '<tr><td colspan="12" class="text-center text-danger">Error loading data: '.$e->getMessage().'</td></tr>';
        }
        ?>
    </tbody>
                        </table>
                    </div>

                </div><!-- /.card-box -->
            </div><!-- /.col-12 -->
        </div><!-- /.row -->

    </div><!-- content -->
</div><!-- content-page -->

<?php include ('../../require/footer.php'); ?>

<!-- Applicant Details Modal -->
<div class="modal fade" id="applicantModal" tabindex="-1" role="dialog" aria-labelledby="applicantModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary">
                <h5 class="modal-title text-white" id="applicantModalLabel">Applicant Details</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="applicantDetails">
                <!-- Content loaded via AJAX -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Status Change Modal -->
<div class="modal fade" id="statusChangeModal" tabindex="-1" role="dialog" aria-labelledby="statusChangeModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary">
                <h5 class="modal-title text-white" id="statusChangeModalLabel">Update Status</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="statusSelect">Status</label>
                    <select class="form-control" id="statusSelect">
                        <option value="new">New</option>
                        <option value="selected">Selected</option>
                        <option value="rejected">Rejected</option>
                        <option value="reviewed">Reviewed</option>
                        <option value="shortlisted">Shortlisted</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="statusMessage">Notes (Required for status changes)</label>
                    <textarea class="form-control" id="statusMessage" rows="3" placeholder="Please add notes about this status change..." required></textarea>
                </div>
                <input type="hidden" id="statusApplicantId">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="confirmStatusChange"><i class="fa fa-save"></i> Update Status</button>
            </div>
        </div>
    </div>
</div>

<!-- Email Modal -->
<div class="modal fade" id="emailModal" tabindex="-1" role="dialog" aria-labelledby="emailModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <form id="sendEmailForm">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="emailModalLabel">Send Email</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>

        <div class="modal-body">
          <input type="hidden" id="applicantId" name="id">
<div class="form-group">
    <label for="emailTemplate">Select Template</label>
    <select class="form-control" id="emailTemplate" name="emailTemplate">
        <option value="">-- Select a template --</option>
        <?php
        try {
            // Check if database connection exists
            if (!isset($db)) {
                throw new Exception("Database connection not established");
            }
            
            // Fetch email templates from database
            $sql = "SELECT id, template_name, subject, content FROM templates ORDER BY template_name";
            $stmt = $db->prepare($sql);
            
            if (!$stmt) {
                throw new Exception("Failed to prepare SQL statement");
            }
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to execute SQL query");
            }
            
            $templates = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($templates)) {
                echo '<option value="">No templates found</option>';
            } else {
                foreach ($templates as $template) {
                    echo '<option value="' . htmlspecialchars($template['id']) . '" 
                          data-subject="' . htmlspecialchars($template['subject']) . '"
                          data-message="' . htmlspecialchars($template['content']) . '">' 
                          . htmlspecialchars($template['template_name']) . '</option>';
                }
            }
        } catch (Exception $e) {
            error_log("Email Template Error: " . $e->getMessage());
            echo '<option value="">Error loading templates - check logs</option>';
        }
        ?>
    </select>
</div>
          <div class="form-group">
            <label for="subject">Subject</label>
            <input type="text" class="form-control" id="subject" name="subject" required>
          </div>

          <div class="form-group">
            <label for="message">Message</label>
            <textarea class="form-control" id="message" name="message" rows="5" required></textarea>
          </div>
        </div>

        <div class="modal-footer">
          <button type="submit" class="btn btn-primary">Send Email</button>
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger">
                <h5 class="modal-title text-white">Confirm Delete</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this applicant? This action cannot be undone.</p>
                <input type="hidden" id="deleteApplicantId">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDelete"><i class="fa fa-trash"></i> Delete</button>
            </div>
        </div>
    </div>
</div>

<style>
.status-dropdown {
    cursor: pointer;
    padding: 3px 6px;
    height: auto;
    border-radius: 4px;
    border-width: 1px;
    transition: all 0.3s;
}

.status-dropdown:focus {
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

/* Color coding for status */
.status-dropdown[data-value="new"] { background-color: #d1ecf1; border-color: #bee5eb; }
.status-dropdown[data-value="selected"] { background-color: #d4edda; border-color: #c3e6cb; }
.status-dropdown[data-value="rejected"] { background-color: #f8d7da; border-color: #f5c6cb; }
.status-dropdown[data-value="reviewed"] { background-color: #fff3cd; border-color: #ffeeba; }
.status-dropdown[data-value="shortlisted"] { background-color: #cce5ff; border-color: #b8daff; }
</style>

<!-- Toastr Notifications -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

<script>
    // Initialize popovers for email history
$(document).on('mouseenter', '[data-toggle="popover"]', function() {
    var $element = $(this);
    var applicantId = $element.data('id');
    
    // Only load content if not already loaded
    if (!$element.data('bs.popover') || !$element.data('bs.popover').config.content) {
        $.ajax({
            url: 'get_email_history.htm',
            type: 'GET',
            data: { id: applicantId },
            success: function(response) {
                $element.attr('data-content', response);
                $element.popover('show');
            },
            error: function() {
                $element.attr('data-content', 'Error loading email history');
                $element.popover('show');
            }
        });
    } else {
        $element.popover('show');
    }
});

// Initialize popovers
$('[data-toggle="popover"]').popover({
    container: 'body',
    placement: 'left',
    trigger: 'manual'
}).on('mouseleave', function() {
    $(this).popover('hide');
});


$(document).ready(function() {
    // Initialize tooltips
    $('[data-toggle="tooltip"]').tooltip();
    
    // Toastr configuration
    toastr.options = {
        "closeButton": true,
        "progressBar": true,
        "positionClass": "toast-top-right",
        "timeOut": "3000"
    };

    // Initialize DataTable
    var table = $('#applicantsTable').DataTable({
        responsive: true,
        dom: "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>>" +
             "<'row'<'col-sm-12'tr>>" +
             "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
        language: {
            paginate: {
                previous: "<i class='fa fa-chevron-left'></i>",
                next: "<i class='fa fa-chevron-right'></i>"
            }
        },
        order: [], // Disable initial sorting
        columnDefs: [
            { orderable: false, targets: [9] } // Disable sorting for Actions column
        ]
    });

    // Search functionality
    $('#table_search').on('keyup', function() {
        table.search(this.value).draw();
    });

    // Status filter functionality
    $('#statusFilter').change(function() {
        var status = $(this).val();
        if (status === '') {
            table.columns(7).search('').draw(); // Changed column index to 7 for status
        } else {
            table.columns(7).search(status).draw(); // Changed column index to 7 for status
        }
    });

    // View applicant details
    $(document).on('click', '.view-applicant', function() {
        var applicantId = $(this).data('id');
        $('#applicantModal').modal('show');
        
        $.ajax({
            url: 'get_applicant_details.htm',
            type: 'GET',
            data: { id: applicantId },
            beforeSend: function() {
                $('#applicantDetails').html('<div class="text-center py-4"><i class="fa fa-spinner fa-spin fa-3x"></i><p>Loading details...</p></div>');
            },
            success: function(response) {
                $('#applicantDetails').html(response);
            },
            error: function(xhr, status, error) {
                console.error(xhr.responseText);
                $('#applicantDetails').html(
                    '<div class="alert alert-danger">' +
                    '<strong>Error:</strong> Could not load details. ' +
                    'Technical details: ' + error + 
                    '</div>'
                );
            }
        });
    });

    // Status change handler - opens modal
    $(document).on('change', '.status-dropdown', function() {
        var applicantId = $(this).data('id');
        var newStatus = $(this).val();
        var previousStatus = $(this).data('previous-value') || $(this).val();
        
        // Store in modal fields
        $('#statusApplicantId').val(applicantId);
        $('#statusSelect').val(newStatus);
        $('#statusMessage').val(''); // Clear previous notes
        
        // Show modal
        $('#statusChangeModal').modal('show');
        
        // Revert dropdown to previous value until confirmed
        $(this).val(previousStatus);
    });

    // Confirm status change
    $('#confirmStatusChange').click(function() {
        var applicantId = $('#statusApplicantId').val();
        var newStatus = $('#statusSelect').val();
        var message = $('#statusMessage').val();
        var $button = $(this);
        var $modal = $('#statusChangeModal');
        var $dropdown = $('.status-dropdown[data-id="' + applicantId + '"]');
        var $row = $dropdown.closest('tr');
        
        // Validate notes
        if (!message || message.trim() === '') {
            toastr.error('Please add notes about this status change');
            $('#statusMessage').focus();
            return;
        }
        
        // Store previous value
        var previousStatus = $dropdown.data('previous-value') || $dropdown.val();
        
        // Visual feedback
        $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Updating...');
        
        $.ajax({
            url: 'update_applicant_status.htm',
            type: 'POST',
            data: {
                id: applicantId,
                status: newStatus,
                message: message
            },
            dataType: 'json',
            success: function(response) {
                if(response && response.success) {
                    toastr.success('Status updated successfully');
                    // Update dropdown attributes
                    $dropdown.val(newStatus);
                    $dropdown.attr('data-value', newStatus);
                    $dropdown.data('previous-value', newStatus);
                    
                    // Update the row in DataTables
                    table.row($row).invalidate().draw(false);
                    
                    // Close modal
                    $modal.modal('hide');
                    // Clear message for next use
                    $('#statusMessage').val('');
                } else {
                    toastr.error(response.message || 'Error updating status');
                    // Revert dropdown to previous value
                    $dropdown.val(previousStatus);
                }
            },
            error: function(xhr, status, error) {
                console.error(xhr.responseText);
                toastr.error('Error communicating with server: ' + error);
                // Revert dropdown to previous value
                $dropdown.val(previousStatus);
            },
            complete: function() {
                $button.prop('disabled', false).html('<i class="fa fa-save"></i> Update Status');
            }
        });
    });

    // Delete applicant
    $(document).on('click', '.delete-applicant', function() {
        var applicantId = $(this).data('id');
        $('#deleteApplicantId').val(applicantId);
        $('#deleteModal').modal('show');
    });

    // Confirm delete action
    $('#confirmDelete').click(function() {
        var applicantId = $('#deleteApplicantId').val();
        var $button = $(this);
        var $modal = $('#deleteModal');
        
        // Show loading state
        $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Deleting...');
        
        $.ajax({
            url: 'delete_applicant.htm',
            type: 'POST',
            data: { id: applicantId },
            dataType: 'json',
            success: function(response) {
                if(response && response.success) {
                    toastr.success(response.message || 'Applicant deleted successfully');
                    $modal.modal('hide');
                    setTimeout(function() {
                        location.reload();
                    }, 1000);
                } else {
                    var errorMsg = response ? (response.message || 'Failed to delete applicant') : 'No response from server';
                    toastr.error(errorMsg);
                    $button.prop('disabled', false).html('<i class="fa fa-trash"></i> Delete');
                }
            },
            error: function(xhr, status, error) {
                console.error('Delete error:', xhr.responseText, status, error);
                toastr.error('Error deleting applicant: ' + error);
                $button.prop('disabled', false).html('<i class="fa fa-trash"></i> Delete');
            }
        });
    });

    // Email functionality
    $(document).on('click', '.send-email', function() {
        var applicantId = $(this).data('id');
        $('#applicantId').val(applicantId);
        $('#emailModal').modal('show');
    });

    $('#sendEmailForm').on('submit', function(e) {
        e.preventDefault();

        var formData = $(this).serialize();

        $.ajax({
            url: '../../pages/master/send_email.php',
            method: 'POST',
            data: formData,
            dataType: 'text',
            success: function(response) {
                if (response.trim() === 'success') {
                    toastr.success('Email sent successfully!');
                    $('#emailModal').modal('hide');
                    $('#sendEmailForm')[0].reset();
                } else {
                    toastr.error('Error: ' + response);
                }
            },
            error: function(xhr, status, error) {
                toastr.error('Failed to send email. Please try again.');
                console.error('AJAX Error:', status, error);
            }
        });
    });

    // Initialize dropdown colors based on their values
    $('.status-dropdown').each(function() {
        $(this).attr('data-value', $(this).val());
        $(this).data('previous-value', $(this).val());
    });
});


// email
$(document).ready(function() {
  // When template selection changes
  $('#emailTemplate').change(function() {
    var selectedTemplate = $(this).find('option:selected');
    var subject = selectedTemplate.data('subject');
    var message = selectedTemplate.data('message');
    
    // Populate the subject and message fields
    $('#subject').val(subject);
    $('#message').val(message);
  });
});
</script>