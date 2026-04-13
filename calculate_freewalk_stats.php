<?php

require_once __DIR__ . '/includes/config.php';

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Configuration
$googleApiKey = GOOGLE_ELEVATION_API_KEY;

// Get route token from query string
$routeToken = $_GET['Token'] ?? '';
if (empty($routeToken)) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing route token']);
    exit;
}

// Connect to database
$db = goguide_pdo();

// Fetch tracking points
$stmt = $db->prepare("SELECT lat, lng FROM user_freewalk_tracking WHERE route_token = ? ORDER BY timestamp ASC");
$stmt->execute([$routeToken]);
$points = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($points) < 2) {
    http_response_code(400);
    echo json_encode(['error' => 'Not enough points to calculate']);
    exit;
}

// Fetch elevations using Google API in chunks
function fetchElevations($coords, $googleApiKey) {
    $results = [];
    $chunks = array_chunk($coords, 512); // Max 512 locations per request
    foreach ($chunks as $chunk) {
        $latlngs = implode('|', array_map(fn($p) => "{$p['lat']},{$p['lng']}", $chunk));
        $url = "https://maps.googleapis.com/maps/api/elevation/json?locations=$latlngs&key=$googleApiKey";

        $response = @file_get_contents($url);
        if (!$response) return false;

        $data = json_decode($response, true);
        if (!$data || $data['status'] !== 'OK') return false;

        $results = array_merge($results, $data['results']);
    }
    return $results;
}

// Calculate distance between two points using haversine formula
function haversine($lat1, $lon1, $lat2, $lon2) {
    $R = 6371000; // metres
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $lat1 = deg2rad($lat1);
    $lat2 = deg2rad($lat2);

    $a = sin($dLat / 2) ** 2 +
         cos($lat1) * cos($lat2) *
         sin($dLon / 2) ** 2;
    return $R * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

// Get elevations
$elevations = fetchElevations($points, $googleApiKey);
if (!$elevations || count($elevations) !== count($points)) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to fetch elevation data']);
    exit;
}

// Compute total distance and elevation gain
$totalDistance = 0;
$totalGain = 0;

for ($i = 1; $i < count($points); $i++) {
    $p1 = $points[$i - 1];
    $p2 = $points[$i];
    $totalDistance += haversine($p1['lat'], $p1['lng'], $p2['lat'], $p2['lng']);

    $e1 = $elevations[$i - 1]['elevation'];
    $e2 = $elevations[$i]['elevation'];
    $diff = $e2 - $e1;
    if ($diff > 1) { // avoid small noise
        $totalGain += $diff;
    }
}

// Format results
$distanceKm = round($totalDistance / 1000, 2);
$distanceMi = round($totalDistance / 1609.34, 2);
$totalGainM = round($totalGain, 1);
$totalGainFt = round($totalGainM * 3.28084, 1);

// Output as JSON
header('Content-Type: application/json');
echo json_encode([
    'distance_km' => $distanceKm,
    'gain_m' => $totalGainM,
]);
exit;
