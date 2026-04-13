<?php

require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

// 1. Get routeID from query string
$routeId = isset($_GET['routeID']) ? (int)$_GET['routeID'] : 0;

if ($routeId === 0) {
  echo json_encode(['error' => 'Missing or invalid routeID']);
  exit;
}

// 2. Connect to your database
$db = goguide_db();
if ($db->connect_error) {
  echo json_encode(['error' => 'Database connection failed']);
  exit;
}

// 3. Count total points for this route
$countRes = $db->query("SELECT COUNT(*) as total FROM tracks WHERE route_id = $routeId");
$row = $countRes->fetch_assoc();
$total = (int)$row['total'];

if ($total === 0) {
  echo json_encode([]);
  exit;
}

// 4. Calculate step size to pick ~10 points
$step = max(1, floor($total / 10));

// 5. Get 10 evenly spaced lat/lon points
$query = "
  SELECT lat, lon 
  FROM tracks 
  WHERE route_id = $routeId AND MOD(idx, $step) = 0 
  ORDER BY idx ASC 
";
$result = $db->query($query);

$points = [];
while ($point = $result->fetch_assoc()) {
  $points[] = [
    'lat' => (float)$point['lat'],
    'lon' => (float)$point['lon']
  ];
}

echo json_encode($points);
