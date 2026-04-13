<?php
header('Content-Type: application/json');

// DB connection
require_once __DIR__ . '/../includes/config.php';

if ($db->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "DB connection failed"]);
    exit;
}

// Get user ID
$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($userId <= 0) {
    echo json_encode(["error" => "Invalid user ID"]);
    exit;
}

// Fetch all route activity
$result = $db->query("SELECT * FROM user_route_activity WHERE user_id = $userId");
if (!$result) {
    echo json_encode(["error" => "Query failed"]);
    exit;
}

$routes = [];
$totalSeconds = 0;
$totalDistance = 0;
$totalElevation = 0;

while ($row = $result->fetch_assoc()) {
    $routes[] = $row;

    // Time: HH:MM:SS
    if (preg_match('/^(\d+):(\d+):(\d+)$/', $row['time_taken'], $matches)) {
        $h = (int)$matches[1];
        $m = (int)$matches[2];
        $s = (int)$matches[3];
        $totalSeconds += ($h * 3600) + ($m * 60) + $s;
    }

    $totalDistance += (float)$row['distance_travelled'];
    $totalElevation += (float)$row['elevation_gain'];
}

// Format total time
$h = floor($totalSeconds / 3600);
$m = floor(($totalSeconds % 3600) / 60);
$s = $totalSeconds % 60;
$totalTimeFormatted = sprintf('%dh %02dm', $h, $m);

// Monthly arrays
$monthly_distance = array_fill(0, 12, 0);
$monthly_elevation = array_fill(0, 12, 0);
$monthly_routes = array_fill(0, 12, 0);
$monthly_time_hours = array_fill(0, 12, 0);

// Query monthly aggregates
$query = "
  SELECT 
    MONTH(start_time) AS month,
    SUM(TIME_TO_SEC(STR_TO_DATE(time_taken, '%H:%i:%s'))) AS seconds,
    SUM(distance_travelled) AS total_distance,
    SUM(elevation_gain) AS total_elevation,
    COUNT(*) AS completed
  FROM user_route_activity
  WHERE user_id = $userId AND start_time LIKE '2025-%'
  GROUP BY MONTH(start_time)
";

$res = $db->query($query);
while ($row = $res->fetch_assoc()) {
    $m = (int)$row['month'] - 1; // JS uses 0-based months
    $monthly_time_hours[$m] = round($row['seconds'] / 3600, 2);
    $monthly_distance[$m] = round($row['total_distance'], 1);
    $monthly_elevation[$m] = round($row['total_elevation']);
    $monthly_routes[$m] = (int)$row['completed'];
}

// Output
echo json_encode([
    "routes_walked" => count($routes),
    "total_distance" => round($totalDistance, 1),
    "total_elevation" => round($totalElevation),
    "total_time" => $totalTimeFormatted,
    "monthly" => [
        "distance" => $monthly_distance,
        "elevation" => $monthly_elevation,
        "routes" => $monthly_routes,
        "time" => $monthly_time_hours
    ]
]);
