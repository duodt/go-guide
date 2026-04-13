<?php

require_once __DIR__ . '/includes/config.php';

header('Content-Type: application/json');

// Log incoming data
file_put_contents("debug_log.txt", "TRACK: " . file_get_contents("php://input") . PHP_EOL, FILE_APPEND);

$data = json_decode(file_get_contents("php://input"), true);

$user_id        = $data['user_id'] ?? null;
$route_token    = $data['token'] ?? null;
$lat            = $data['lat'] ?? null;
$lng            = $data['lng'] ?? null;
$elevation      = $data['ele'] ?? null;
$battery        = $data['battery_level'] ?? null;
$signal         = $data['signal_strength'] ?? null;
$time_elapsed   = $data['time_elapsed'] ?? null;
$distance_mi    = $data['distance_mi'] ?? null;
$estimated_end  = $data['estimated_end'] ?? null;
$timestamp      = $data['timestamp'] ?? date('Y-m-d H:i:s');

if (!$user_id || !$route_token || !$lat || !$lng) {
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
    exit;
}

// DB connection
$conn = goguide_db();
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'error' => 'DB connection failed']);
    exit;
}

// Insert into user_freewalk_tracking
$stmt = $conn->prepare("INSERT INTO user_freewalk_tracking (
    user_id, route_id, route_token,
    lat, lng, elevation,
    battery_level, signal_strength,
    time_elapsed, distance_mi, estimated_end, timestamp
) VALUES (?, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

if (!$stmt) {
    file_put_contents("debug_log.txt", "ERROR: Prepare failed: " . $conn->error . PHP_EOL, FILE_APPEND);
    echo json_encode(['success' => false, 'error' => 'Prepare failed']);
    exit;
}

$stmt->bind_param(
    "isssssssids",
    $user_id,
    $route_token,
    $lat,
    $lng,
    $elevation,
    $battery,
    $signal,
    $time_elapsed,
    $distance_mi,
    $estimated_end,
    $timestamp
);

$success = $stmt->execute();

file_put_contents("debug_log.txt", "TRACK_INSERT: " . ($success ? "OK" : "FAIL") . PHP_EOL, FILE_APPEND);
if (!$success) {
    file_put_contents("debug_log.txt", "ERROR: " . $stmt->error . PHP_EOL, FILE_APPEND);
}

echo json_encode(['success' => $success]);

$stmt->close();
$conn->close();
