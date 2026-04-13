<?php


require_once __DIR__ . '/../includes/config.php';

$conn = goguide_db();
if ($conn->connect_error) {
    http_response_code(500);
    echo "Database connection failed";
    exit;
}



$activityId = (int)($_GET['activity'] ?? 0);

if (!$activityId) {
  echo json_encode(['error' => 'Missing activity id']);
  exit;
}

$res = mysqli_query($conn, "
  SELECT
    time_taken,
    distance_travelled,
    elevation_gain,
    average_speed
  FROM user_route_activity
  WHERE id = $activityId
  LIMIT 1
");

$row = mysqli_fetch_assoc($res);

echo json_encode([
  'time_taken' => $row['time_taken'],
  'distance' => (float)$row['distance_travelled'],
  'elevation_gain' => (float)$row['elevation_gain'],
  'average_speed' => $row['average_speed']
]);
