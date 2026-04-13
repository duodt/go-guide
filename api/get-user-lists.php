<?php

require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json; charset=utf-8');

$route_id = isset($_GET['route_id']) ? (int)$_GET['route_id'] : 0;
if ($route_id <= 0) {
  echo json_encode(['success'=>false,'error'=>'Missing route_id']);
  exit;
}

$user_token = $_COOKIE['tkn'] ?? '';
if ($user_token === '') {
  echo json_encode(['success'=>false,'error'=>'Not logged in']);
  exit;
}

$db = goguide_db();
if ($db->connect_error) {
  echo json_encode(['success'=>false,'error'=>'DB connection failed']);
  exit;
}
$db->set_charset("utf8mb4");

$stmt = $db->prepare("SELECT user_id FROM session_tokens WHERE session_token = ? LIMIT 1");
$stmt->bind_param("s", $user_token);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
$user_id = (int)($row['user_id'] ?? 0);
if ($user_id <= 0) {
  echo json_encode(['success'=>false,'error'=>'Invalid session']);
  exit;
}

$sql = "
  SELECT
    l.id,
    l.name,
    EXISTS(
      SELECT 1 FROM user_list_routes lr
      WHERE lr.list_id = l.id AND lr.route_id = ?
    ) AS contains_route
  FROM user_lists l
  WHERE l.user_id = ?
  ORDER BY l.created_at DESC, l.id DESC
";

$stmt = $db->prepare($sql);
$stmt->bind_param("ii", $route_id, $user_id);
$stmt->execute();
$lists = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

echo json_encode(['success'=>true,'lists'=>$lists]);
