<?php

require_once __DIR__ . '/../includes/config.php';

$db = goguide_db(); 
if ($db->connect_error) {
    die("DB Error: " . $db->connect_error);
}

$userId = $_GET['id'] ?? 0;
$stmt = $db->prepare("SELECT id, image, caption FROM community_posts WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

$posts = [];
while ($row = $result->fetch_assoc()) {
    $posts[] = $row;
}
echo json_encode($posts);
