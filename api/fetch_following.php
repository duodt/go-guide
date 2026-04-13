<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/config.php';

if ($db->connect_error) exit(json_encode(["error" => "DB error"]));

$user_token = $_COOKIE['tkn'] ?? '';
$res = $db->query("SELECT user_id FROM session_tokens WHERE session_token = '$user_token'");
$row = $res->fetch_assoc();
$user_id = (int)($row['user_id'] ?? 0);

$sql = "
  SELECT u.id, u.first_name, u.last_name, u.hometown, u.picture
  FROM users u
  JOIN user_follows f ON f.followed_id = u.id
  WHERE f.follower_id = $user_id
";
$result = $db->query($sql);

$users = [];
while ($row = $result->fetch_assoc()) {
  $users[] = $row;
}
echo json_encode($users);
