<?php

require_once __DIR__ . '/includes/config.php';

header('Content-Type: application/json');

$db = goguide_db();
if ($db->connect_error) {
    echo json_encode(["error" => "DB connection failed"]);
    exit;
}

$db->set_charset("utf8mb4");

/* =========================
   AUTH
========================= */

$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) {
    echo json_encode(["error" => "Not logged in"]);
    exit;
}

$stmt = $db->prepare("
    SELECT user_id 
    FROM session_tokens 
    WHERE session_token = ?
    LIMIT 1
");
$stmt->bind_param("s", $user_token);
$stmt->execute();
$stmt->bind_result($follower_id);
$stmt->fetch();
$stmt->close();

$follower_id = (int)$follower_id;
$followed_id = isset($_POST['followed_id']) ? (int)$_POST['followed_id'] : 0;

if (!$follower_id || !$followed_id || $follower_id === $followed_id) {
    echo json_encode(["error" => "Invalid action"]);
    exit;
}

/* =========================
   CHECK IF ALREADY FOLLOWING
========================= */

$check = $db->prepare("
    SELECT id 
    FROM user_follows 
    WHERE follower_id = ? AND followed_id = ?
    LIMIT 1
");
$check->bind_param("ii", $follower_id, $followed_id);
$check->execute();
$check->store_result();
$isFollowing = $check->num_rows > 0;
$check->close();

/* =========================
   UNFOLLOW
========================= */

if ($isFollowing) {

    $delete = $db->prepare("
        DELETE FROM user_follows 
        WHERE follower_id = ? AND followed_id = ?
    ");
    $delete->bind_param("ii", $follower_id, $followed_id);

    if ($delete->execute()) {
        echo json_encode([
            "success" => true,
            "status"  => "unfollowed"
        ]);
    } else {
        echo json_encode([
            "error" => "Delete failed",
            "sql_error" => $delete->error
        ]);
    }

    $delete->close();
    exit;
}

/* =========================
   FOLLOW
========================= */

$insert = $db->prepare("
    INSERT INTO user_follows (follower_id, followed_id) 
    VALUES (?, ?)
");
$insert->bind_param("ii", $follower_id, $followed_id);

if ($insert->execute()) {

    /* =========================
       CREATE NOTIFICATION
    ========================= */

    $notify = $db->prepare("
        INSERT INTO user_notifications (user_id, actor_id, type)
        VALUES (?, ?, 'follow')
    ");
    $notify->bind_param("ii", $followed_id, $follower_id);
    $notify->execute();
    $notify->close();

    echo json_encode([
        "success" => true,
        "status"  => "followed"
    ]);

} else {
    echo json_encode([
        "error" => "Insert failed",
        "sql_error" => $insert->error
    ]);
}

$insert->close();