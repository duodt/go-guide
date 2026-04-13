<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/config.php';

if ($db->connect_error) {
    echo json_encode(["error" => "DB error"]);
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
  SELECT 
    a.id,
    a.route_id,
    a.user_id,
    a.time_taken,
    a.distance_travelled,
    a.datetime,
    r.name AS route_name,
    r.preview_image,
    u.first_name,
    u.last_name,
    u.picture,
    COALESCE(l.likes, 0) AS like_count,
    COALESCE(c.comments, 0) AS comment_count,
    liked_routes.activity_id AS is_liked
  FROM user_route_activity a
  JOIN routes r ON a.route_id = r.id
  JOIN users u ON a.user_id = u.id
  JOIN user_follows f ON f.followed_id = a.user_id
  LEFT JOIN (
    SELECT activity_id, COUNT(*) AS likes
    FROM route_likes
    GROUP BY activity_id
  ) l ON l.activity_id = a.id
  LEFT JOIN (
    SELECT activity_id, COUNT(*) AS comments
    FROM route_comments
    GROUP BY activity_id
  ) c ON c.activity_id = a.id
  LEFT JOIN (
    SELECT activity_id
    FROM route_likes
    WHERE user_id = ?
  ) liked_routes ON liked_routes.activity_id = a.id
  WHERE f.follower_id = ?   AND u.public_profile = 1
  ORDER BY a.datetime DESC
";


$stmt = $db->prepare($sql);
if (!$stmt) {
    echo json_encode(["error" => "SQL prepare failed", "details" => $db->error]);
    exit;
}
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

$activities = [];
while ($row = $result->fetch_assoc()) {
$activities[] = [
    "activity_id" => (int)$row['id'], // <-- from user_route_activity.id
    "route_id" => (int)$row['route_id'],
  "user_id" => (int)$row['user_id'],
  "user_name" => $row['first_name'] . ' ' . $row['last_name'],
  "user_pic" => $row['picture'] ?: 'https://app.local-tourist.co.uk/new/uploads/default-profile.png',
  "route_name" => $row['route_name'],
  "image" => $row['preview_image'],
  "distance" => round((float)$row['distance_travelled'], 2),
  "time_taken" => $row['time_taken'],
  "date" => date("M j, H:i", strtotime($row['datetime'])),
  "like_count" => (int)$row['like_count'],
  "comment_count" => (int)$row['comment_count'],
  "is_liked" => !is_null($row['is_liked']) // this will be TRUE if the join matched
];
}

echo json_encode($activities);
