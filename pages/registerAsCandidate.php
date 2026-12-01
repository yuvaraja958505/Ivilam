<link rel="shortcut icon" href="<?php echo $fsitename; ?>img/adminlogo.png">

<?php
include '../config/config.inc.php';
if ($_SESSION['GRUID'] != '') {
    header("location:../submission.htm");
    exit;
}
$msg = '';
if (isset($_REQUEST['logsubmit'])) {
    @extract($_REQUEST);
    $ip = $_SERVER['REMOTE_ADDR'];
    $msg = addJobApplicant(
        $name, $dob, $emailid, $mobile, $address, $_FILES['resume'], $experience,
        $current_ctc, $expected_ctc, $notice_period, $qualification, $passing_year,
        $marks_10, $marks_12, $marks_diploma, $marks_college, $skills,
        $linkedin, $portfolio, $cover_letter, $ip
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IVILAM | Job Application</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #7c3aed;
            --primary-dark: #6d28d9;
            --secondary: #f9fafb;
            --dark: #1f2937;
            --light: #f3f4f6;
            --gray: #9ca3af;
            --success: #10b981;
            --error: #ef4444;
            --header-bg: #ffffff;
            --button-bg: #0c2c50;
            --button-text: #ffffff;
            --header-text: #1f2937;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

     body {
    display: flex;
    justify-content: center;
    align-items: flex-start; /* ← key change */
    min-height: 100vh;
    padding-top: 20px;
}


        .container {
            width: 100%;
            max-width: 800px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .header {
            background: var(--header-bg);
            color: var(--button-text);
            padding: 0;
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .header-image {
            width: 100%;
            height: auto;
            display: block;
        }

        .header-content {
            padding: 30px;
            width: 100%;
            text-align: center;
        }

        .header-title {
            flex-grow: 1;
            text-align: center;
        }

        .header h1 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--header-text);
        }

        .header p {
            font-size: 15px;
            opacity: 0.9;
            font-weight: 400;
            color: var(--header-text);
        }

        .header::after {
            content: '';
            position: absolute;
            bottom: -20px;
            left: 0;
            right: 0;
            height: 20px;
            background: white;
            border-radius: 16px 16px 0 0;
        }

        .form-container {
            padding: 30px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group.full-width {
            grid-column: span 2;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 500;
            color: var(--dark);
        }

        .required::after {
            content: ' *';
            color: var(--error);
        }

        input, select, textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s ease;
            background-color: var(--light);
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.1);
            background-color: white;
        }

        input[type="file"] {
            padding: 10px;
            background: white;
        }

        textarea {
            min-height: 100px;
            resize: vertical;
        }

        .btn {
            background: var(--button-bg);
            color: var(--button-text);
            border: 1px solid var(--button-bg);
            padding: 14px 24px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
        }

        .btn:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(124, 58, 237, 0.2);
            border-color: var(--primary);
        }

        .btn i {
            margin-right: 8px;
        }

        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
        }

        .message.success {
            background-color: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.2);
        }

        .message.error {
            background-color: rgba(239, 68, 68, 0.1);
            color: var(--error);
            border: 1px solid rgba(239, 68, 68, 0.2);
        }

        .footer {
            text-align: center;
            padding: 20px;
            background: var(--light);
            color: var(--gray);
            font-size: 13px;
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-group.full-width {
                grid-column: span 1;
            }
            
            .header h1 {
                font-size: 24px;
            }
            
            .header-content {
                padding: 20px;
            }
        }

        /* Custom file input */
        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
            width: 100%;
        }

        .file-input-button {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 12px 15px;
            background: var(--light);
            border: 1px dashed var(--gray);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .file-input-button:hover {
            border-color: var(--primary);
            background: rgba(124, 58, 237, 0.05);
        }

        .file-input-button i {
            margin-right: 8px;
            color: var(--primary);
        }

        .file-input-text {
            font-size: 14px;
            color: var(--dark);
        }

        .file-input {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <img src="<?php echo $fsitename; ?>images/header.jpeg" alt="IVILAM Header Image" class="header-image">
        <div class="header-content">
            <div class="header-title">
                <h1>Join Our Team</h1>
                <p>Fill out the form below to apply for the position</p>
            </div>
        </div>
    </div>

    <div class="form-container">
        <?php if($msg): ?>
            <div class="message <?php echo strpos($msg, 'successfully') !== false ? 'success' : 'error'; ?>">
                <i class="fas <?php echo strpos($msg, 'successfully') !== false ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                <span><?php echo $msg; ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="form-group">
                    <label for="name" class="required">Full Name</label>
                    <input type="text" id="name" name="name" placeholder="John Doe" required>
                </div>

                <div class="form-group">
                    <label for="dob" class="required">Date of Birth</label>
                    <input type="date" id="dob" name="dob" required>
                </div>

                <div class="form-group">
                    <label for="emailid" class="required">Email Address</label>
                    <input type="email" id="emailid" name="emailid" placeholder="john@example.com" required>
                </div>

                <div class="form-group">
                    <label for="mobile" class="required">Phone Number</label>
                    <input type="text" id="mobile" name="mobile" placeholder="+91 9876543210" required>
                </div>

                <div class="form-group full-width">
                    <label for="address" class="required">Full Address</label>
                    <textarea id="address" name="address" placeholder="123 Main St, City, State, Country" required></textarea>
                </div>

                <div class="form-group full-width">
                    <label class="required">Upload Resume</label>
                    <div class="file-input-wrapper">
                        <div class="file-input-button">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <span class="file-input-text">Click to upload resume (PDF/DOC/JPG/PNG)</span>
                        </div>
                        <input type="file" id="resume" name="resume" class="file-input" accept=".pdf,.doc,.docx" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="experience" class="required">Work Experience (Years)</label>
                    <input type="number" id="experience" name="experience" placeholder="2" min="0" step="0.5" required>
                </div>

                <div class="form-group">
                    <label for="current_ctc" class="required">Current CTC (LPA)</label>
                    <input type="text" id="current_ctc" name="current_ctc" placeholder="6.5" required>
                </div>

                <div class="form-group">
                    <label for="expected_ctc" class="required">Expected CTC (LPA)</label>
                    <input type="text" id="expected_ctc" name="expected_ctc" placeholder="8.5" required>
                </div>

                <div class="form-group">
                    <label for="notice_period" class="required">Notice Period</label>
                    <select id="notice_period" name="notice_period" required>
                        <option value="">Select notice period</option>
                        <option value="Immediate">Immediate</option>
                        <option value="15 Days">15 Days</option>
                        <option value="30 Days">30 Days</option>
                        <option value="60 Days">60 Days</option>
                        <option value="90 Days">90 Days</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="qualification" class="required">Highest Qualification</label>
                    <input type="text" id="qualification" name="qualification" placeholder="Bachelor of Engineering" required>
                </div>

                <div class="form-group">
                    <label for="passing_year" class="required">Year of Passing</label>
                    <input type="number" id="passing_year" name="passing_year" placeholder="2020" min="1900" max="2099" required>
                </div>

                <div class="form-group">
                    <label for="marks_10" class="required">10th Grade Marks (%)</label>
                    <input type="text" id="marks_10" name="marks_10" placeholder="85" required>
                </div>

                <div class="form-group">
                    <label for="marks_12" class="required">12th Grade Marks (%)</label>
                    <input type="text" id="marks_12" name="marks_12" placeholder="75" required>
                </div>

                <div class="form-group">
                    <label for="marks_diploma">Diploma Marks (%)</label>
                    <input type="text" id="marks_diploma" name="marks_diploma" placeholder="80">
                </div>

                <div class="form-group">
                    <label for="marks_college" class="required">College Marks / CGPA</label>
                    <input type="text" id="marks_college" name="marks_college" placeholder="8.5" required>
                </div>

                <div class="form-group full-width">
                    <label for="skills" class="required">Technical Skills</label>
                    <textarea id="skills" name="skills" placeholder="JavaScript, PHP, MySQL, React, Node.js" required></textarea>
                </div>

                <div class="form-group">
                    <label for="linkedin">LinkedIn Profile</label>
                    <input type="url" id="linkedin" name="linkedin" placeholder="https://linkedin.com/in/username">
                </div>

                <div class="form-group">
                    <label for="portfolio">Portfolio/Website</label>
                    <input type="url" id="portfolio" name="portfolio" placeholder="https://yourportfolio.com">
                </div>

                <div class="form-group full-width">
                    <label for="cover_letter">Cover Letter</label>
                    <textarea id="cover_letter" name="cover_letter" placeholder="Tell us why you'd be a great fit for this position..."></textarea>
                </div>
            </div>

            <button type="submit" name="logsubmit" class="btn">
                <i class="fas fa-paper-plane"></i> Submit Application
            </button>
        </form>
    </div>

    <div class="footer">
        <p>© 2025 IVILAM. All rights reserved.</p>
    </div>
</div>
</body>
</html>