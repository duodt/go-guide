<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/config.php';

$db->set_charset("utf8mb4");

$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) {
    echo json_encode(['success'=>false]);
    exit;
}

$res = $db->query("SELECT user_id FROM session_tokens WHERE session_token='$user_token'");
$row = $res->fetch_assoc();
$userId = $row['user_id'] ?? 0;

if (!$userId) {
    echo json_encode(['success'=>false]);
    exit;
}

$reportedUserId = intval($_POST['reported_user_id']);
$type           = $db->real_escape_string($_POST['issue_type']);
$message        = $db->real_escape_string($_POST['message'] ?? '');
$email          = $db->real_escape_string($_POST['email'] ?? '');

$db->query("
  INSERT INTO user_issues
  (reported_user_id, reported_by, issue_type, message, email, created_at)
  VALUES
  ('$reportedUserId', '$userId', '$type', '$message', '$email', NOW())
");

echo json_encode(['success'=>true]);
