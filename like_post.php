<?php
header('Content-Type: application/json');

require_once __DIR__ . '/includes/config.php';

if ($db->connect_error) exit(json_encode(["error" => "DB error"]));

$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) exit(json_encode(["error" => "Not logged in"]));

$res = $db->query("SELECT user_id FROM session_tokens WHERE session_token = '$user_token'");
$user = $res->fetch_assoc();
$user_id = (int)($user['user_id'] ?? 0);

$activity_id = (int)($_POST['activity_id'] ?? 0);
if (!$activity_id) exit(json_encode(["error" => "Missing activity ID"]));

$check = $db->prepare("SELECT id FROM route_likes WHERE user_id = ? AND activity_id = ?");
$check->bind_param("ii", $user_id, $activity_id);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    $db->query("DELETE FROM route_likes WHERE user_id = $user_id AND activity_id = $activity_id");
    $status = "unliked";
} else {
    $insert = $db->prepare("INSERT INTO route_likes (user_id, activity_id, route_id) VALUES (?, ?, 0)");
    $insert->bind_param("ii", $user_id, $activity_id);
    $insert->execute();
    $status = "liked";
}

$countRes = $db->query("SELECT COUNT(*) AS total FROM route_likes WHERE activity_id = $activity_id");
$count = $countRes->fetch_assoc()['total'] ?? 0;

echo json_encode(["success" => true, "likes" => (int)$count, "status" => $status]);
