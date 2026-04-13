<?php 


require_once __DIR__ . '/includes/config.php';

$db = goguide_db();
if ($db->connect_error) die("Unable to connect database");

function generateRandomString($length = 64) {
    return bin2hex(random_bytes($length/2));
}

$PicID = generateRandomString();

/* AUTH */
$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) die("No session");

$result402 = mysqli_query($db, "SELECT user_id FROM session_tokens WHERE session_token='$user_token'");
$row = mysqli_fetch_assoc($result402);
$user_logged_in = $row['user_id'] ?? 0;

if (!$user_logged_in) die("Invalid session");

/* FILE KEY SUPPORT (both names) */
$fileKey = null;
if (!empty($_FILES['RoutePic']['name'])) {
    $fileKey = 'RoutePic';
} elseif (!empty($_FILES['fileToUpload']['name'])) {
    $fileKey = 'fileToUpload';
} else {
    die("No file uploaded");
}

/* CHECK UPLOAD ERROR */
if ($_FILES[$fileKey]['error'] !== 0) {
    die("Upload error code: " . $_FILES[$fileKey]['error']);
}

/* TARGET DIRECTORY */
$target_dir = "../new/uploads/profile_pics/";
if (!is_dir($target_dir)) {
    mkdir($target_dir, 0755, true);
}

/* GET EXTENSION */
$extension = strtolower(pathinfo($_FILES[$fileKey]["name"], PATHINFO_EXTENSION));
if ($extension == '') {
    $extension = 'jpg'; // fallback
}

$FillerCert = $target_dir . $PicID . '.' . $extension;

/* MOVE FILE */
if (!move_uploaded_file($_FILES[$fileKey]["tmp_name"], $FillerCert)) {
    die("Upload failed");
}

/* UPDATE USER */
mysqli_query($db, "UPDATE users 
    SET picture='$FillerCert', profile_pic_approved='0' 
    WHERE id='$user_logged_in'");

/* INSERT RECORD */
mysqli_query($db, "INSERT INTO user_profile_pics 
    SET user_id='$user_logged_in', 
        file_url='$FillerCert', 
        approved=0, 
        moderated=0");

header("Location: edit-profile.php?ProfPic=True&v=" . time());
exit;
?>