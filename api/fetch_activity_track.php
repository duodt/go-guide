<?php

require_once __DIR__ . '/../includes/config.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

$conn = goguide_db();
if ($conn->connect_error) {
  http_response_code(500);
  echo json_encode(['error' => 'DB connection failed']);
  exit;
}

$activity_id = (int)($_GET['activity'] ?? 0);
if (!$activity_id) {
  echo json_encode(['track' => []]);
  exit;
}

/* 1️⃣ Get route_id + route_token from activity */
$stmt = $conn->prepare("
  SELECT route_id, route_token
  FROM user_route_activity
  WHERE id = ?
");
$stmt->bind_param('i', $activity_id);
$stmt->execute();
$res = $stmt->get_result();
$activity = $res->fetch_assoc();

if (!$activity || !$activity['route_token']) {
  echo json_encode(['track' => []]);
  exit;
}

$route_id    = (int)$activity['route_id'];
$route_token = $activity['route_token'];

/* 2️⃣ Fetch tracking points */
$stmt = $conn->prepare("
  SELECT lat, lng, elevation
  FROM user_route_tracking
  WHERE route_id = ?
    AND route_token = ?
  ORDER BY timestamp ASC
");
$stmt->bind_param('is', $route_id, $route_token);
$stmt->execute();
$res = $stmt->get_result();

$track = [];
while ($row = $res->fetch_assoc()) {
  if ($row['lat'] !== null && $row['lng'] !== null) {
    $track[] = [
      'lat' => (float)$row['lat'],
      'lon' => (float)$row['lng'],
        'ele' => (float)$row['elevation']
    ];
  }
}

echo json_encode(['track' => $track]);
