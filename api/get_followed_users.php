<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/config.php';

if ($db->connect_error) {
    echo json_encode(["error" => "DB connection failed"]);
    exit;
}

$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) {
    echo json_encode(["error" => "Not logged in"]);
    exit;
}

$res = $db->query("SELECT user_id FROM session_tokens WHERE session_token = '$user_token'");
$row = $res->fetch_assoc();
$user_id = (int)($row['user_id'] ?? 0);

$sql = "
  SELECT u.id, u.first_name, u.last_name, u.picture, u.hometown
  FROM user_follows f
  JOIN users u ON u.id = f.followed_id
  WHERE f.follower_id = $user_id
  ORDER BY u.first_name
";

$result = $db->query($sql);
$friends = [];

while ($row = $result->fetch_assoc()) {
    $friends[] = [
        "id" => $row['id'],
        "first_name" => $row['first_name'],
        "last_name" => $row['last_name'],
        "picture" => $row['picture'] ?: 'https://app.local-tourist.co.uk/new/uploads/default-profile.png',
        "hometown" => $row['hometown'] ?? ''
    ];
}

echo json_encode($friends);
