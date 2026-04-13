<?php

require_once __DIR__ . '/includes/config.php';

ob_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// DB Config
$db = goguide_db(); 
if ($db->connect_error) {
    die("Unable to connect to database: " . $db->connect_error); 
}

$user_token = $_COOKIE['tkn'];
if (!$user_token) {
    header("Location: login.php");
    exit;
}

$result402 = mysqli_query($db, "SELECT * FROM session_tokens WHERE session_token='$user_token'") or die('Error: ' . mysqli_error($db));             
$row = mysqli_fetch_array($result402);										 
$user_logged_in = $row['user_id']; 

$result302 = mysqli_query($db, "SELECT * FROM users WHERE id='$user_logged_in'") or die('Error: ' . mysqli_error($db));             
$row = mysqli_fetch_array($result302);										 
$first_name = $row['first_name'];  
$last_name  = $row['last_name']; 
$picture    = $row['picture'] ?: 'https://local-tourist.co.uk/app2/assets/images/avatar/avatar.jpg';

$Route   = $_POST['route_id'];
$Comment = mysqli_real_escape_string($db, $_POST['comment']);

// Handle media upload
$uploadDir = "uploads/route_comment_media/";
$uploadedFiles = [];

if (!empty($_FILES['media_files']['name'][0])) {
    foreach ($_FILES['media_files']['tmp_name'] as $key => $tmp_name) {
        $fileTmp  = $_FILES['media_files']['tmp_name'][$key];
        $fileName = time() . "_" . basename($_FILES['media_files']['name'][$key]);
        $targetFilePath = $uploadDir . $fileName;

        $fileType = strtolower(pathinfo($targetFilePath, PATHINFO_EXTENSION));
        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'mp4', 'mov', 'webm'];

        if (in_array($fileType, $allowedTypes)) {
            if (move_uploaded_file($fileTmp, $targetFilePath)) {
                $uploadedFiles[] = $fileName;
            }
        }
    }
}

$mediaString = implode(",", $uploadedFiles); // Save as comma-separated if multiple

// Insert into DB
$sql = "INSERT INTO walking_route_comments (route_id, user_id, comment, media, media_approved)
        VALUES ('$Route', '$user_logged_in', '$Comment', 'https://app.local-tourist.co.uk/new/uploads/route_comment_media/$mediaString', 0)";

if ($db->query($sql) === TRUE) {
    echo "Posted!";
} else {
    echo "<b>Error - </b>" . $sql . "<br>" . $db->error;
}

header("Location: beta-route.php?ID=$Route&Comment=1#Comments");
exit;
?>
