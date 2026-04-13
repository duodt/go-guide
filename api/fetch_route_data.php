<?php
// At the very top, before any output:
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$allowed = ['https://goguide.co.uk', 'https://www.goguide.co.uk']; // add others if needed

if (in_array($origin, $allowed, true)) {
    header("Access-Control-Allow-Origin: $origin");
    header("Access-Control-Allow-Credentials: true");
} else {
    // optionally allow public, no-credentials access
    header("Access-Control-Allow-Origin: https://goguide.co.uk");
}

header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Vary: Origin");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../includes/config.php';

if ($db->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'DB connection failed']);
    exit;
}

$routeId = (int)($_GET['id'] ?? 0);
$routeRes = $db->query("SELECT * FROM routes WHERE id = $routeId LIMIT 1");
if (!$routeRes || $routeRes->num_rows === 0) {
    http_response_code(404);
    echo json_encode(['error' => 'Route not found']);
    exit;
}
$route = $routeRes->fetch_assoc();

$trackRes = $db->query("SELECT fileId, idx, lat, lon, ele FROM tracks WHERE route_id = $routeId ORDER BY idx ASC");
if (!$trackRes || $trackRes->num_rows === 0) {
    http_response_code(404);
    echo json_encode(['error' => 'Track data not found']);
    exit;
}

$trackPoints = [];
while ($row = $trackRes->fetch_assoc()) {
    $trackPoints[] = [
        'lat' => (float)$row['lat'],
        'lon' => (float)$row['lon'],
        'ele' => (float)$row['ele'],
        'fileId' => (int)$row['fileId'],
        'idx' => (int)$row['idx']
    ];
}

function haversine($lat1, $lon1, $lat2, $lon2) {
    $R = 6371;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) ** 2 +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon / 2) ** 2;
    return $R * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

$totalDistance = 0;
$elevationGain = 0;
$prev = null;

foreach ($trackPoints as $i => $point) {
    if ($prev) {
        $segment = haversine($prev['lat'], $prev['lon'], $point['lat'], $point['lon']);
        $totalDistance += $segment;

        $delta = $point['ele'] - $prev['ele'];
        if ($delta > 0) {
            $elevationGain += $delta;
        }
    }

    $trackPoints[$i]['dist'] = $totalDistance;
    $prev = $point;
}

$landmarks = [];
$landmarkRes = $db->query("SELECT * FROM landmarks WHERE approved = 1");
if ($landmarkRes) {
    while ($row = $landmarkRes->fetch_assoc()) {
        $latL = (float)$row['latitude'];
        $lonL = (float)$row['longitude'];
        foreach ($trackPoints as $pt) {
            if (haversine($latL, $lonL, $pt['lat'], $pt['lon']) < 0.25) {
                $landmarks[] = [
                    'name' => $row['name'],
                    'lat' => $latL,
                    'lon' => $lonL,
                    'image' => $row['image_path'],
                    'type' => $row['landmark_type'],
                    'wainwright' => $row['wainwright']
                ];
                break;
            }
        }
    }
}

$route['distance'] = round($totalDistance, 2);
$route['google_elevation_gain'] = round($elevationGain);

$timeHours = ($totalDistance / 5) + ($elevationGain / 600);
$hours = floor($timeHours);
$mins = round(($timeHours - $hours) * 60);
$estimatedTime = ($hours ? "{$hours}h " : '') . "{$mins}m";

echo json_encode([
    'route' => [
        'name' => $route['name'],
        'description' => $route['description'],
        'difficulty' => $route['difficulty'],
        'routeImageURL' => $route['preview_image'],
        'rating' => $route['rating'],
        'distance' => $route['distance'],
        'elevation_gain' => (int)$route['google_elevation_gain'],
        'estimated_time' => $estimatedTime
    ],
    'track' => $trackPoints,
    'landmarks' => $landmarks
]);
