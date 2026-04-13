<?php

require_once __DIR__ . '/includes/config.php';

// Database config
$db = goguide_db(); 
if ($db->connect_error) { 
    die("Unable to connect database: " . $db->connect_error); 
}

session_start();
$follower_id = $_SESSION['user_id'] ?? 0;
$followed_id = $_POST['followed_id'] ?? 0;

if ($follower_id && $followed_id && $follower_id != $followed_id) {
    $stmt = $db->prepare("INSERT IGNORE INTO user_follows (follower_id, followed_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $follower_id, $followed_id);
    $stmt->execute();
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["error" => "Invalid input."]);
}
