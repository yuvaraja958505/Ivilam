<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require 'config/config.inc.php';

// Check if user is logged in
if (empty($_SESSION['usertypeid'])) die("User not logged in");

// Get the staff ID from the URL parameter (passed when clicking ID Card button)
$staff_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($staff_id <= 0) die("Invalid or missing staff ID.");

// Fetch the selected staff member's details from the staffs table
// If logged in as subadmin, verify the staff belongs to this subadmin
$subadmin_id = ($_SESSION['usertype'] == 'subadmin') ? $_SESSION['usertypeid'] : null;

if ($subadmin_id !== null) {
    $user = FETCH_all("
        SELECT 
            u.staff_name, 
            d.name AS designation, 
            u.username, 
            u.photo, 
            u.emailid,
            u.mobileno
        FROM staffs u
        LEFT JOIN designation d ON u.designation_id = d.id
        WHERE u.id = ? AND u.subadmin = ?",
        $staff_id, $subadmin_id
    );
} else {
    $user = FETCH_all("
        SELECT 
            u.staff_name, 
            d.name AS designation, 
            u.username, 
            u.photo, 
            u.emailid,
            u.mobileno
        FROM staffs u
        LEFT JOIN designation d ON u.designation_id = d.id
        WHERE u.id = ?",
        $staff_id
    );
}

if (!$user) die("Staff member not found or access denied.");

// Assign variables
$name = strtoupper($user['staff_name'] ?? '');
$designation = strtoupper($user['designation'] ?? '');
$id_number = "ID No: " . strtoupper($user['username'] ?? '');
$profile_img_path = __DIR__ . "/images/staff/" . ($user['photo'] ?? '');
$email = $user['emailid'] ?? '';
$phone = $user['mobileno'] ?? '';

// Check if GD library is installed
if (!extension_loaded('gd')) die("GD library not installed");

// Font files
$font_name = __DIR__ . '/fonts/times-bold.ttf';
$font_designation = __DIR__ . '/fonts/arial-bold.ttf';
$font_id = __DIR__ . '/fonts/times.ttf';

if (!file_exists($font_name) || !file_exists($font_designation) || !file_exists($font_id)) {
    die("Font files missing");
}

// Load the ID card template (combined front and back)
$master_path = __DIR__ . '/images/idtemplate/idcard.png';
if (!file_exists($master_path)) die("Template image file missing: " . $master_path);
$master_template = imagecreatefrompng($master_path);
if (!$master_template) die("Failed to load template image");

$master_width = imagesx($master_template);
$master_height = imagesy($master_template);
$card_width = $master_width / 2;
$card_height = $master_height;

// Create front and back templates by cropping the master
$template_front = imagecreatetruecolor($card_width, $card_height);
imagecopy($template_front, $master_template, 0, 0, 0, 0, $card_width, $card_height);

$template_back = imagecreatetruecolor($card_width, $card_height);
imagecopy($template_back, $master_template, 0, 0, $card_width, 0, $card_width, $card_height);

imagedestroy($master_template);

// Define colors
$black = imagecolorallocate($template_front, 0, 0, 0);
$white = imagecolorallocate($template_front, 255, 255, 255);
$custom_dark_blue = imagecolorallocate($template_front, 25, 54, 88); // #193658
$grey = imagecolorallocate($template_front, 220, 220, 220);
$dark_blue = imagecolorallocate($template_front, 0, 51, 102);

// Function to center text dynamically
function getCenteredX($template, $font, $size, $text) {
    $text_box = imagettfbbox($size, 0, $font, $text);
    $text_width = $text_box[2] - $text_box[0];
    $image_width = imagesx($template);
    return ($image_width - $text_width) / 2;
}

// Place the Name
$x_name = 400; 
imagettftext($template_front, 24, 0, $x_name, 620, $dark_blue, $font_name, $name);

// Place the Designation
$x_designation = 470; 
imagettftext($template_front, 20, 0, $x_designation, 660, $custom_dark_blue, $font_designation, $designation);

// Place the ID Number
$x_id_number = 400;
imagettftext($template_front, 18, 0, $x_id_number, 700, $custom_dark_blue, $font_id, $id_number);

// Place the Email
if (!empty($user['emailid'])) {
    $email_text = $user['emailid']; 
    $x_email = 370;
    imagettftext($template_front, 16, 0, $x_email, 740, $custom_dark_blue, $font_id, $email_text);
}

// Place the Phone
if (!empty($user['mobileno'])) {
    $phone_text = $user['mobileno']; 
    $x_phone = 370;
    imagettftext($template_front, 16, 0, $x_phone, 785, $custom_dark_blue, $font_id, $phone_text);
}

// Load and process profile image
$profile_processed = false;
if (file_exists($profile_img_path)) {
    $ext = strtolower(pathinfo($profile_img_path, PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
        $profile_img = null;
        if ($ext == 'png') $profile_img = imagecreatefrompng($profile_img_path);
        elseif ($ext == 'webp') $profile_img = imagecreatefromwebp($profile_img_path);
        else $profile_img = imagecreatefromjpeg($profile_img_path);

        // Get original dimensions
        $orig_width = imagesx($profile_img);
        $orig_height = imagesy($profile_img);

        // Desired circular dimensions
        $oval_width = 200;
        $oval_height = 200;

        // Resize the image to fit the oval
        $profile_resized = imagecreatetruecolor($oval_width, $oval_height);
        imagealphablending($profile_resized, false);
        imagesavealpha($profile_resized, true);
        $transparent = imagecolorallocatealpha($profile_resized, 0, 0, 0, 127);
        imagefill($profile_resized, 0, 0, $transparent);
        imagecopyresampled($profile_resized, $profile_img, 0, 0, 0, 0, $oval_width, $oval_height, $orig_width, $orig_height);

        // Create an oval mask
        $mask = imagecreatetruecolor($oval_width, $oval_height);
        imagealphablending($mask, false);
        imagesavealpha($mask, true);
        $mask_transparent = imagecolorallocatealpha($mask, 0, 0, 0, 127);
        imagefill($mask, 0, 0, $mask_transparent);
        $white = imagecolorallocate($mask, 255, 255, 255);
        imagefilledellipse($mask, $oval_width / 2, $oval_height / 2, $oval_width, $oval_height, $white);

        // Apply the oval mask
        for ($x = 0; $x < $oval_width; $x++) {
            for ($y = 0; $y < $oval_height; $y++) {
                $mask_color = imagecolorat($mask, $x, $y);
                $rgba = imagecolorsforindex($mask, $mask_color);
                if ($rgba['red'] < 128) { // Outside the oval (black part of mask)
                    imagesetpixel($profile_resized, $x, $y, $transparent);
                }
            }
        }

        // Enable transparency
        imagealphablending($profile_resized, true);
        imagesavealpha($profile_resized, true);

        // Place the profile image inside the circle on the ID template
        $x_pos = 395; // Adjusted to center based on previous feedback
        $y_pos = 380; 
        imagecopy($template_front, $profile_resized, $x_pos, $y_pos, 0, 0, $oval_width, $oval_height);

        // Clean up
        imagedestroy($profile_img);
        imagedestroy($profile_resized);
        imagedestroy($mask);
        
        $profile_processed = true;
    }
}

if (!$profile_processed) {
    // Draw grey placeholder circle
    $oval_width = 200;
    $oval_height = 200;
    $x_pos = 395; // Match profile image position
    $y_pos = 380; // Match profile image position
    $x_center = $x_pos + ($oval_width / 2);
    $y_center = $y_pos + ($oval_height / 2); 
    imagefilledellipse($template_front, $x_center, $y_center, $oval_width, $oval_height, $grey);

    // Add "No Image" text inside the oval
    $text = "No Image";
    $font_size = 14;
    $text_box = imagettfbbox($font_size, 0, $font_id, $text);
    $text_width = $text_box[2] - $text_box[0];
    $text_x = $x_center - ($text_width / 2);
    $text_y = $y_center + 5; 
    imagettftext($template_front, $font_size, 0, $text_x, $text_y, $black, $font_id, $text);
}

// Signatures removed as per request

// Create a new image to hold both front and back
$combined_width = $card_width + $card_width;
$combined_height = $card_height;

$combined_image = imagecreatetruecolor($combined_width, $combined_height);
$white_bg = imagecolorallocate($combined_image, 255, 255, 255);
imagefill($combined_image, 0, 0, $white_bg);

// Copy front and back to the combined image
imagecopy($combined_image, $template_front, 0, 0, 0, 0, $card_width, $card_height);
imagecopy($combined_image, $template_back, $card_width, 0, 0, 0, $card_width, $card_height);

// Output final combined ID card
header('Content-Type: image/jpeg');
imagejpeg($combined_image, null, 90);

// Clean up
imagedestroy($template_front);
imagedestroy($template_back);
imagedestroy($combined_image);
?>