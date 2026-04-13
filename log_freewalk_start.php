<?php

require_once __DIR__ . '/includes/config.php';

header('Content-Type: application/json');

// Log the POST
file_put_contents("debug_log.txt", "START: " . json_encode($_POST) . PHP_EOL, FILE_APPEND);

// DB config
$conn = goguide_db();

if ($conn->connect_error) {
    file_put_contents("debug_log.txt", "ERROR: DB connection failed" . PHP_EOL, FILE_APPEND);
    echo json_encode(['success' => false, 'error' => 'DB connection failed']);
    exit;
}

$user_id = $_POST['user_id'] ?? null;
if (!$user_id || !is_numeric($user_id)) {
    file_put_contents("debug_log.txt", "ERROR: Missing or invalid user_id" . PHP_EOL, FILE_APPEND);
    echo json_encode(['success' => false, 'error' => 'Missing or invalid user_id']);
    exit;
}

// Generate route_token
$route_token = bin2hex(random_bytes(8));

// Insert into user_freewalk_activity
$stmt = $conn->prepare("INSERT INTO user_freewalk_activity (user_id, route_id, start_time, route_token) VALUES (?, 0, NOW(), ?)");
if (!$stmt) {
    file_put_contents("debug_log.txt", "ERROR: Prepare failed: " . $conn->error . PHP_EOL, FILE_APPEND);
    echo json_encode(['success' => false, 'error' => 'Prepare failed']);
    exit;
}

$stmt->bind_param("is", $user_id, $route_token);
$success = $stmt->execute();

if ($success) {
    file_put_contents("debug_log.txt", "SUCCESS: route_token = $route_token" . PHP_EOL, FILE_APPEND);
    echo json_encode(['success' => true, 'token' => $route_token]);
} else {
    file_put_contents("debug_log.txt", "ERROR: Insert failed: " . $stmt->error . PHP_EOL, FILE_APPEND);
    echo json_encode(['success' => false, 'error' => 'Insert failed']);
}

$stmt->close();
$conn->close();
