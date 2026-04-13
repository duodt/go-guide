<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/config.php';

if ($db->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "DB connection failed"]);
    exit;
}

// Get user being viewed
$profileId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$profileId) {
    http_response_code(400);
    echo json_encode(["error" => "Missing user ID"]);
    exit;
}

// Get logged-in user
$user_token = $_COOKIE['tkn'] ?? '';
$viewerId = 0;
if ($user_token) {
    $stmt = $db->prepare("SELECT user_id FROM session_tokens WHERE session_token = ?");
    $stmt->bind_param("s", $user_token);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $viewerId = (int)$row['user_id'];
    }
    $stmt->close();
}

/* =============================
   GET PRIVACY SETTINGS
============================= */

$stmtP = $db->prepare("
    SELECT show_followers_count, show_following_count
    FROM users
    WHERE id = ?
");
$stmtP->bind_param("i", $profileId);
$stmtP->execute();
$privacy = $stmtP->get_result()->fetch_assoc();
$stmtP->close();

// Default safety
$privacy = $privacy ?: [
    'show_followers_count' => 1,
    'show_following_count' => 1
];

/* =============================
   GET COUNTS
============================= */

$stmt1 = $db->prepare("SELECT COUNT(*) FROM user_follows WHERE followed_id = ?");
$stmt1->bind_param("i", $profileId);
$stmt1->execute();
$stmt1->bind_result($followers);
$stmt1->fetch();
$stmt1->close();

$stmt2 = $db->prepare("SELECT COUNT(*) FROM user_follows WHERE follower_id = ?");
$stmt2->bind_param("i", $profileId);
$stmt2->execute();
$stmt2->bind_result($following);
$stmt2->fetch();
$stmt2->close();

/* =============================
   APPLY PRIVACY
============================= */

// If NOT owner, enforce privacy
if ($viewerId !== $profileId) {

    if (!$privacy['show_followers_count']) {
        $followers = null;
    }

    if (!$privacy['show_following_count']) {
        $following = null;
    }
}

/* =============================
   FOLLOW STATE
============================= */

$isFollowing = false;
if ($viewerId && $viewerId !== $profileId) {
    $stmt3 = $db->prepare("SELECT 1 FROM user_follows WHERE follower_id = ? AND followed_id = ? LIMIT 1");
    $stmt3->bind_param("ii", $viewerId, $profileId);
    $stmt3->execute();
    $stmt3->store_result();
    $isFollowing = $stmt3->num_rows > 0;
    $stmt3->close();
}

echo json_encode([
    "followers" => $followers,
    "following" => $following,
    "isFollowing" => $isFollowing
]);
