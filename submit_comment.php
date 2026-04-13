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
$comment = trim($_POST['comment'] ?? '');

if (!$activity_id || $comment === '') {
    exit(json_encode(["error" => "Missing comment or activity ID"]));
}

$stmt = $db->prepare("INSERT INTO route_comments (user_id, activity_id, comment) VALUES (?, ?, ?)");
$stmt->bind_param("iis", $user_id, $activity_id, $comment);
$stmt->execute();

echo json_encode(["success" => true]);
