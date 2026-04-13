<?php

require_once __DIR__ . '/../includes/config.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Connect to DB
$db = goguide_db();
if ($db->connect_error) {
    die("Unable to connect to database: " . $db->connect_error);
}

// Get incoming JSON
$data = json_decode(file_get_contents('php://input'), true);

$name = $data['name'] ?? '';
$user_id = intval($data['user_id'] ?? 0);
$distance_km = floatval($data['distance'] ?? 0);
$elevation_gain = intval($data['elevation_gain'] ?? 0);
$waypoints = $data['waypoints'] ?? [];

if (!$name || !$user_id || count($waypoints) < 2) {
    http_response_code(400);
    echo "Missing data";
    exit;
}

// Start & End points
$start = $waypoints[0];
$end = $waypoints[count($waypoints) - 1];

$startLat = $start[1];
$startLng = $start[0];
$destLat = $end[1];
$destLng = $end[0];

// Format distance as "X.XX km"
$distance_str = number_format($distance_km, 2);

// Insert into `routes` table
$stmt = $db->prepare("
    INSERT INTO routes (
        name, startLat, startLng, destLat, destLng,
        distance, google_elevation_gain,
        created_by, user_drawn, user_created, enabled
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, 1, 0)
");

if (!$stmt) {
    die("Prepare failed: " . $db->error);
}

$stmt->bind_param(
    "ssssssii",
    $name,
    $startLat, $startLng,
    $destLat, $destLng,
    $distance_str,
    $elevation_gain,
    $user_id
);


if (!$stmt->execute()) {
    die("Route insert failed: " . $stmt->error);
}

$route_id = $stmt->insert_id;
$stmt->close();

// Insert waypoints into `tracks`
foreach ($waypoints as $index => $pt) {
    $lon = floatval($pt[0]);
    $lat = floatval($pt[1]);
    $ele = isset($pt[2]) ? floatval($pt[2]) : 0;
    $idx = $index;

    $stmt = $db->prepare("
        INSERT INTO tracks (idx, lat, lon, ele, route_id)
        VALUES (?, ?, ?, ?, ?)
    ");
    if (!$stmt) {
        die("Track prepare failed: " . $db->error);
    }

    $stmt->bind_param("idddi", $idx, $lat, $lon, $ele, $route_id);
    if (!$stmt->execute()) {
        die("Track insert failed: " . $stmt->error);
    }

    $stmt->close();
}

echo $route_id;
