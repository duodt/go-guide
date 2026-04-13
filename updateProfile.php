<?php

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

ob_start();

// --------------------
// DATABASE CONNECTION
// --------------------
$db = goguide_db();
if ($db->connect_error) {
    die("Database connection failed: " . $db->connect_error);
}

// --------------------
// SESSION VALIDATION
// --------------------
$user_token = $_COOKIE['tkn'] ?? '';

if (!$user_token) {
    header("Location: login.php");
    exit;
}

$stmt = $db->prepare("SELECT user_id FROM session_tokens WHERE session_token = ?");
$stmt->bind_param("s", $user_token);
$stmt->execute();
$stmt->bind_result($user_logged_in);
$stmt->fetch();
$stmt->close();

if (!$user_logged_in) {
    header("Location: login.php");
    exit;
}

// --------------------
// GET POST DATA
// --------------------
$fname     = trim($_POST['fname'] ?? '');
$sname     = trim($_POST['sname'] ?? '');
$email     = trim($_POST['email'] ?? '');
$mobile    = trim($_POST['mobile'] ?? '');
$gender    = trim($_POST['gender'] ?? '');
$dob       = trim($_POST['dob'] ?? '');
$hometown  = trim($_POST['hometown'] ?? '');
$newPass   = trim($_POST['pw'] ?? '');   // only used if changing password
$completeFlow = ($_POST['complete_flow'] ?? '') === '1';

$mobile = goguide_normalize_phone($mobile);

// Basic validation
if (!$fname || !$sname || !$email || !$mobile) {
    die("Missing required fields.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("Invalid email address.");
}

// --------------------
// UPDATE USER
// --------------------
if (!empty($newPass)) {

    // OPTIONAL: hash password properly (recommended)
    $hashed = password_hash($newPass, PASSWORD_DEFAULT);

    $stmt = $db->prepare("
        UPDATE users SET
            first_name = ?,
            last_name  = ?,
            email      = ?,
            mobile     = ?,
            gender     = ?,
            dob        = ?,
            hometown   = ?,
            password   = ?
        WHERE id = ?
    ");

    $stmt->bind_param(
        "ssssssssi",
        $fname,
        $sname,
        $email,
        $mobile,
        $gender,
        $dob,
        $hometown,
        $hashed,
        $user_logged_in
    );

} else {

    $stmt = $db->prepare("
        UPDATE users SET
            first_name = ?,
            last_name  = ?,
            email      = ?,
            mobile     = ?,
            gender     = ?,
            dob        = ?,
            hometown   = ?
        WHERE id = ?
    ");

    $stmt->bind_param(
        "sssssssi",
        $fname,
        $sname,
        $email,
        $mobile,
        $gender,
        $dob,
        $hometown,
        $user_logged_in
    );
}

$stmt->execute();
$stmt->close();

$db->close();

// --------------------
// REDIRECT WITH CACHE BUSTER
// --------------------
$cacheBuster = time();

if ($completeFlow) {
    header("Location: routeMap.php?profile_completed=1&v=$cacheBuster");
    exit;
}

header("Location: edit-profile.php?Update=True&v=$cacheBuster");
exit;
?>
