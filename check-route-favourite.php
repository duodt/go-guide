<?php

require_once __DIR__ . '/includes/config.php';

session_start();

// Your database config
// Connect to DB
$db = goguide_db(); 
if ($db->connect_error) {
    echo json_encode(['favourited' => false, 'error' => 'DB connection failed']);
    exit;
}

// Get token and route ID
$user_token = $_COOKIE['tkn'] ?? null;
$route_id = $_GET['route_id'] ?? null;

if (!$user_token || !$route_id) {
    echo json_encode(['favourited' => false, 'error' => 'Missing token or route ID']);
    exit;
}

// Get user from token
$result = mysqli_query($db, "SELECT user_id FROM session_tokens WHERE session_token = '$user_token'");
$row = mysqli_fetch_assoc($result);
$user_id = $row['user_id'] ?? null;

if (!$user_id) {
    echo json_encode(['favourited' => false, 'error' => 'Invalid user']);
    exit;
}

// Check favourite
$check = $db->prepare("SELECT id FROM user_favourites WHERE user_id = ? AND company_id = ? AND ftype = 'Route'");
$check->bind_param("is", $user_id, $route_id);
$check->execute();
$check->store_result();
$is_fav = $check->num_rows > 0;
$check->close();

echo json_encode(['favourited' => $is_fav]);
?>
