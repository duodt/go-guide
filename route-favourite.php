<?php

require_once __DIR__ . '/includes/config.php';

session_start();

// Database configuration 
// Create connection
$db = goguide_db(); 
if ($db->connect_error) {
    die(json_encode(['success' => false, 'message' => 'Database connection failed']));
}

// Get user from token
$user_token = $_COOKIE['tkn'] ?? null;
if (!$user_token) {
    echo json_encode(['success' => false, 'message' => 'No session token']);
    exit;
}

$result402 = mysqli_query($db, "SELECT * FROM session_tokens WHERE session_token = '$user_token'");
if (!$result402 || mysqli_num_rows($result402) == 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid session']);
    exit;
}
$row = mysqli_fetch_array($result402);
$user_id = $row['user_id'] ?? null;

$route_id = $_POST['route_id'] ?? null;
if (!$user_id || !$route_id) {
    echo json_encode(['success' => false, 'message' => 'Missing user or route ID']);
    exit;
}

// Check if already favourited
$check = $db->prepare("SELECT id FROM user_favourites WHERE user_id = ? AND company_id = ? AND ftype = 'Route'");
$check->bind_param("is", $user_id, $route_id); // GOOD: user is int, route is string
$check->execute();
$check->store_result();
$already_favourited = $check->num_rows > 0;
$check->close();

if ($already_favourited) {
    // Remove from favourites
    $delete = $db->prepare("DELETE FROM user_favourites WHERE user_id = ? AND company_id = ? AND ftype = 'Route'");
    $delete->bind_param("is", $user_id, $route_id);
    $delete->execute();
    $delete->close();
    echo json_encode(['success' => true, 'favourited' => false]);
} else {
    // Add to favourites
    $insert = $db->prepare("INSERT INTO user_favourites (user_id, company_id, ftype) VALUES (?, ?, 'Route')");
    $insert->bind_param("is", $user_id, $route_id);
    $insert->execute();
    $insert->close();
    echo json_encode(['success' => true, 'favourited' => true]);
}
file_put_contents('debug_log.txt', "User: $user_id, Route: $route_id\n", FILE_APPEND);

?>
