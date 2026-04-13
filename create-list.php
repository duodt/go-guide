<?php

require_once __DIR__ . '/includes/config.php';

header('Content-Type: application/json; charset=utf-8');

$user_token = $_COOKIE['tkn'] ?? '';
if ($user_token === '') {
  echo json_encode(['success'=>false,'error'=>'Not logged in']);
  exit;
}

$name = trim($_POST['name'] ?? '');
if ($name === '' || mb_strlen($name) > 60) {
  echo json_encode(['success'=>false,'error'=>'Invalid list name']);
  exit;
}

$db = goguide_db();
if ($db->connect_error) {
  echo json_encode(['success'=>false,'error'=>'DB connection failed']);
  exit;
}
$db->set_charset("utf8mb4");

// auth
$stmt = $db->prepare("SELECT user_id FROM session_tokens WHERE session_token = ? LIMIT 1");
$stmt->bind_param("s", $user_token);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
$stmt->close();

$user_id = (int)($row['user_id'] ?? 0);
if ($user_id <= 0) {
  echo json_encode(['success'=>false,'error'=>'Invalid session']);
  exit;
}

// create list
$stmt = $db->prepare("INSERT INTO user_lists (user_id, name, created_at) VALUES (?, ?, NOW())");
$stmt->bind_param("is", $user_id, $name);

if (!$stmt->execute()) {
  $stmt->close();
  echo json_encode(['success'=>false,'error'=>'Could not create list']);
  exit;
}

$list_id = $stmt->insert_id;
$stmt->close();

echo json_encode(['success'=>true,'list_id'=>$list_id]);