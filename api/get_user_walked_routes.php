<?php
header('Content-Type: application/json');

// Database connection
require_once __DIR__ . '/../includes/config.php';

if ($db->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Database connection failed."]);
    exit;
}

// Logged-in user (for is_liked check)
$user_token = $_COOKIE['tkn'] ?? '';
$loggedInUserId = 0;
if ($user_token) {
    $res = $db->query("SELECT user_id FROM session_tokens WHERE session_token = '$user_token'");
    $row = $res->fetch_assoc();
    $loggedInUserId = (int)($row['user_id'] ?? 0);
}

// Target profile user ID
$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($userId <= 0) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid user ID."]);
    exit;
}

$sql = "
  SELECT 
    ua.id AS activity_id,
    ua.route_id,
    r.name,
    r.preview_image AS image,
    ua.distance_travelled,
    ua.time_taken,
    ua.datetime,
    (
      SELECT COUNT(*) FROM route_likes WHERE activity_id = ua.id
    ) AS like_count,
    (
      SELECT COUNT(*) FROM route_comments WHERE activity_id = ua.id
    ) AS comment_count,
    (
      SELECT 1 FROM route_likes WHERE activity_id = ua.id AND user_id = ?
      LIMIT 1
    ) AS is_liked
  FROM user_route_activity ua
  JOIN routes r ON ua.route_id = r.id
  WHERE ua.user_id = ?
  ORDER BY ua.datetime DESC
";

$stmt = $db->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(["error" => "Prepare failed: " . $db->error]);
    exit;
}

$stmt->bind_param("ii", $loggedInUserId, $userId);
$stmt->execute();
$result = $stmt->get_result();

$routes = [];
while ($row = $result->fetch_assoc()) {
    $routes[] = [
        'activity_id'   => (int)$row['activity_id'],
        'route_id'      => (int)$row['route_id'],
        'name'          => $row['name'],
        'image'         => $row['image'] ?: '',
        'distance'      => $row['distance_travelled'] !== null ? round((float)$row['distance_travelled'], 2) : '—',
        'time_taken'    => $row['time_taken'] ?: '—',
        'completed_at'  => $row['datetime'] ? date("M j, Y", strtotime($row['datetime'])) : '—',
        'like_count'    => (int)$row['like_count'],
        'comment_count' => (int)$row['comment_count'],
        'is_liked'      => !empty($row['is_liked'])
    ];
}

echo json_encode($routes);
