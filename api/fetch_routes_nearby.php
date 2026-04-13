<?php

require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");

$db = goguide_db();
if ($db->connect_error) {
    die(json_encode(['error' => 'Database connection failed']));
}

$lat = $_GET['lat'];
$lng = $_GET['lng'];
$maxDistance = $_GET['maxDistance'] ?? 30;

if (!is_numeric($lat) || !is_numeric($lng)) {
    echo json_encode(['error' => 'Invalid coordinates']);
    exit;
}

$distance_calc = "IFNULL((6371 * acos(
    cos(radians($lat)) * cos(radians(CAST(r.startLat AS DECIMAL(10,7)))) *
    cos(radians(CAST(r.startLng AS DECIMAL(10,7))) - radians($lng)) +
    sin(radians($lat)) * sin(radians(CAST(r.startLat AS DECIMAL(10,7))))
)), 99999)";

$sql = "SELECT r.id, r.name, r.startLat, r.startLng, r.difficulty, r.distance,
               r.rating, r.routeType, r.activities, r.preview_image, r.elevation_gain,
               $distance_calc AS distanceAway
        FROM routes r
        WHERE r.enabled = 1
        HAVING distanceAway <= $maxDistance
        ORDER BY distanceAway ASC
        LIMIT 10";

$result = $db->query($sql);
$routes = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $routes[] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'startLat' => floatval($row['startLat']),
            'startLng' => floatval($row['startLng']),
            'difficulty' => $row['difficulty'],
            'distance' => floatval($row['distance']),
            'rating' => floatval($row['rating']),
            'routeType' => $row['routeType'],
            'activity' => $row['activities'],
            'preview_image' => $row['preview_image'],
            'elevation_gain' => intval($row['elevation_gain']),
            'distanceAway' => round($row['distanceAway'], 2)
        ];
    }
}

echo json_encode(['routes' => $routes]);
