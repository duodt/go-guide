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

// Get logged-in user
$res = $db->query("SELECT user_id FROM session_tokens WHERE session_token = '$user_token'");
$row = $res->fetch_assoc();
$user_id = (int)($row['user_id'] ?? 0);

// Get posts from users this person follows
$sql = "
  SELECT 
    p.id,
    p.user_id,
    p.caption,
    p.image,
    p.created_at,
    u.first_name,
    u.last_name,
    u.picture
  FROM community_posts p
  JOIN user_follows f ON f.followed_id = p.user_id
  JOIN users u ON u.id = p.user_id
  WHERE f.follower_id = ?
  ORDER BY p.created_at DESC
";

$stmt = $db->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$posts = [];
while ($row = $result->fetch_assoc()) {
    $posts[] = [
        "user_name" => $row['first_name'] . ' ' . $row['last_name'],
        "user_pic" => $row['picture'] ?: 'https://app.local-tourist.co.uk/new/uploads/default-profile.png',
        "image" => $row['image'],
        "caption" => $row['caption'],
        "created_at" => date("M j, H:i", strtotime($row['created_at'])),
        "likes" => 0, // optional: fetch from post_likes table
        "comments" => 0 // optional: fetch from post_comments table
    ];
}

echo json_encode($posts);
