<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/config.php';

if ($db->connect_error) exit(json_encode(["error" => "DB error"]));

$activity_id = (int)($_GET['activity_id'] ?? 0);
if (!$activity_id) exit(json_encode(["error" => "Missing activity ID"]));

$res = $db->query("
  SELECT 
    c.comment, 
    c.created_at,
    u.first_name, 
    u.last_name,
    u.picture
  FROM route_comments c
  JOIN users u ON u.id = c.user_id
  WHERE c.activity_id = $activity_id
  ORDER BY c.id DESC
");

$comments = [];
while ($row = $res->fetch_assoc()) {
    $comments[] = [
        "name" => $row['first_name'] . ' ' . $row['last_name'],
        "picture" => $row['picture'] ?: 'https://app.local-tourist.co.uk/new/uploads/default-profile.png',
        "comment" => $row['comment'],
        "time" => date("M j, g:i A", strtotime($row['created_at']))
    ];
}

echo json_encode($comments);
