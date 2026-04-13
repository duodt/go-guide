<?php
header('Content-Type: application/json');

// Connect to DB
require_once __DIR__ . '/../includes/config.php';

if ($db->connect_error) {
    echo json_encode(["error" => "DB connection failed"]);
    exit;
}

// Get token from cookie
$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) {
    echo json_encode(["error" => "Not logged in"]);
    exit;
}

// Who is logged in
$res = $db->query("SELECT user_id FROM session_tokens WHERE session_token = '$user_token'");
$row = $res->fetch_assoc();
$loggedInUserId = isset($row['user_id']) ? (int)$row['user_id'] : 0;

// Whose profile is being viewed
$profileId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$profileId) {
    echo json_encode(["error" => "Missing profile ID"]);
    exit;
}

// Fetch profile data including public_profile
$stmt = $db->prepare("SELECT id, first_name, last_name, email, gender, dob, hometown, picture, created, public_profile FROM users WHERE id = ?");
$stmt->bind_param("i", $profileId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(["error" => "User not found"]);
    exit;
}

$user = $result->fetch_assoc();
$user['public_profile'] = (int)$user['public_profile'];
echo json_encode($user);
