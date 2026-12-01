<?php
include ('../../config/config.inc.php');

if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('<div class="alert alert-danger">Invalid applicant ID</div>');
}

$id = $_GET['id'];
$sql = "SELECT * FROM job_applicants WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->execute([$id]);
$applicant = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$applicant) {
    die('<div class="alert alert-danger">Applicant not found</div>');
}
?>

<div class="row">
    <div class="col-md-6">
        <h4>Personal Information</h4>
        <table class="table table-bordered">
            <tr><th>Full Name</th><td><?php echo htmlspecialchars($applicant['name']); ?></td></tr>
            <tr><th>Date of Birth</th><td><?php echo htmlspecialchars($applicant['dob']); ?></td></tr>
            <tr><th>Email ID</th><td><?php echo htmlspecialchars($applicant['emailid']); ?></td></tr>
            <tr><th>Mobile</th><td><?php echo htmlspecialchars($applicant['mobile']); ?></td></tr>
            <tr><th>Address</th><td><?php echo nl2br(htmlspecialchars($applicant['address'])); ?></td></tr>
            <tr><th>Application Date</th><td><?php echo htmlspecialchars($applicant['application_date']); ?></td></tr>
            <tr><th>Status</th><td><?php echo htmlspecialchars($applicant['status']); ?></td></tr>
        </table>

        <h4>Professional Information</h4>
        <table class="table table-bordered">
            <tr><th>Experience (Years)</th><td><?php echo htmlspecialchars($applicant['experience']); ?></td></tr>
            <tr><th>Current CTC</th><td><?php echo htmlspecialchars($applicant['current_ctc']); ?></td></tr>
            <tr><th>Expected CTC</th><td><?php echo htmlspecialchars($applicant['expected_ctc']); ?></td></tr>
            <tr><th>Notice Period</th><td><?php echo htmlspecialchars($applicant['notice_period']); ?></td></tr>
            <tr><th>Skills</th><td><?php echo nl2br(htmlspecialchars($applicant['skills'])); ?></td></tr>
            <tr><th>LinkedIn</th><td><?php echo $applicant['linkedin'] ? "<a href='".htmlspecialchars($applicant['linkedin'])."' target='_blank'>View Profile</a>" : '-'; ?></td></tr>
            <tr><th>Portfolio</th><td><?php echo $applicant['portfolio'] ? "<a href='".htmlspecialchars($applicant['portfolio'])."' target='_blank'>View Portfolio</a>" : '-'; ?></td></tr>
        </table>
    </div>

    <div class="col-md-6">
        <h4>Education Details</h4>
        <table class="table table-bordered">
            <tr><th>Qualification</th><td><?php echo htmlspecialchars($applicant['qualification']); ?></td></tr>
            <tr><th>Passing Year</th><td><?php echo htmlspecialchars($applicant['passing_year']); ?></td></tr>
            <tr><th>Marks 10th</th><td><?php echo htmlspecialchars($applicant['marks_10']); ?></td></tr>
            <tr><th>Marks 12th</th><td><?php echo htmlspecialchars($applicant['marks_12']); ?></td></tr>
            <tr><th>Marks Diploma</th><td><?php echo htmlspecialchars($applicant['marks_diploma']); ?></td></tr>
            <tr><th>Marks College</th><td><?php echo htmlspecialchars($applicant['marks_college']); ?></td></tr>
        </table>

        <h4>Additional Information</h4>
        <table class="table table-bordered">
            <tr><th>Cover Letter</th><td><?php echo nl2br(htmlspecialchars($applicant['cover_letter'])); ?></td></tr>
        </table>

        <h4>Resume</h4>
        <table class="table table-bordered">
            <tr>
                <th>Resume</th>
                <td>
                    <?php if(!empty($applicant['resume_path'])): ?>
                        <a href="download_resume.php?file=<?php echo urlencode($applicant['resume_path']); ?>" class="btn btn-primary btn-sm">
                            <i class="fa fa-download"></i> Download Resume
                        </a>
                    <?php else: ?>
                        No Resume Uploaded
                    <?php endif; ?>
                </td>
            </tr>
        </table>
    </div>
</div>

<div class="text-center mt-3">
    <a href="mailto:<?php echo htmlspecialchars($applicant['emailid']); ?>" class="btn btn-info">
        <i class="fa fa-envelope"></i> Email Candidate
    </a>
</div>
