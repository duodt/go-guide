<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/config.php';

if ($db->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "DB connection failed"]);
    exit;
}

$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) {
    echo json_encode([]);
    exit;
}

$result = $db->query("SELECT user_id FROM session_tokens WHERE session_token = '" . $db->real_escape_string($user_token) . "'");
if (!$result || $result->num_rows === 0) {
    echo json_encode([]);
    exit;
}

$row = $result->fetch_assoc();
$loggedInId = (int)($row['user_id'] ?? 0);

$followers = [];

$query = $db->query("
    SELECT u.id, u.first_name, u.last_name, u.hometown, u.picture
    FROM user_follows f
    JOIN users u ON u.id = f.follower_id
    WHERE f.followed_id = $loggedInId
");

while ($user = $query->fetch_assoc()) {
    $user['picture'] = $user['picture'] ?: 'https://app.local-tourist.co.uk/new/uploads/default-profile.png';
    $followers[] = $user;
}

echo json_encode($followers);
