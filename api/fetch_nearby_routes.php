<?php

require_once __DIR__ . '/../includes/config.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');

// Connect to DB
$db = goguide_db();
if ($db->connect_error) {
    echo json_encode(['error' => 'DB connect failed: ' . $db->connect_error]);
    exit;
}

// Get params
$lat = isset($_GET['lat']) ? floatval($_GET['lat']) : null;
$lng = isset($_GET['lng']) ? floatval($_GET['lng']) : null;
$exclude = isset($_GET['exclude']) ? intval($_GET['exclude']) : 0;
$radius = 10; // km

if (!$lat || !$lng) {
    echo json_encode(['error' => 'Missing lat/lng']);
    exit;
}

$sql = "
SELECT 
    r.id, r.name, r.distance, r.difficulty, r.rating, r.short_description, r.preview_image,
    t.lat AS start_lat, t.lon AS start_lng,
    (6371 * acos(
        cos(radians(?)) * cos(radians(t.lat)) *
        cos(radians(t.lon) - radians(?)) +
        sin(radians(?)) * sin(radians(t.lat))
    )) AS distance_km
FROM routes r
JOIN (
    SELECT t1.route_id, t1.lat, t1.lon
    FROM tracks t1
    INNER JOIN (
        SELECT route_id, MIN(idx) AS min_idx
        FROM tracks
        GROUP BY route_id
    ) t2 ON t1.route_id = t2.route_id AND t1.idx = t2.min_idx
) t ON r.id = t.route_id
WHERE r.enabled = 1
ORDER BY distance_km ASC
";



$stmt = $db->prepare($sql);
if (!$stmt) {
    echo json_encode(['error' => 'Prepare failed: ' . $db->error]);
    exit;
}

$stmt->bind_param("ddd", $lat, $lng, $lat);
$stmt->execute();
$result = $stmt->get_result();

$routes = [];
while ($row = $result->fetch_assoc()) {
    if ($row['distance_km'] <= $radius && $row['id'] != $exclude) {
        $routes[] = [
    'id' => $row['id'],
    'name' => $row['name'],
    'distance' => is_numeric($row['distance']) ? round((float)$row['distance'], 1) : null,
    'difficulty' => $row['difficulty'],
    'rating' => $row['rating'],
    'preview_image' => $row['preview_image'],
    'distance_km' => round($row['distance_km'], 2),
    'startLat' => (float)$row['start_lat'],
    'startLng' => (float)$row['start_lng']
];
    }
}

echo json_encode(['routes' => array_slice($routes, 0, 10)]);
?>
