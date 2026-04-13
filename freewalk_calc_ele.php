<?php

require_once __DIR__ . '/includes/config.php';

// DB connection
$googleApiKey = GOOGLE_ELEVATION_API_KEY;

$routeToken = $_GET['Token']; // Replace with dynamic value if needed

$db = goguide_pdo();

// Fetch route points
$stmt = $db->prepare("SELECT lat, lng FROM user_freewalk_tracking WHERE route_token = ? ORDER BY timestamp ASC");
$stmt->execute([$routeToken]);
$points = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($points) < 2) {
    exit("Not enough points to calculate distance and elevation.");
}

// Prepare elevation requests in batches (Google allows max 512 per call)
function fetchElevations($coords, $googleApiKey) {
    $results = [];
    $chunks = array_chunk($coords, 512);
    foreach ($chunks as $chunk) {
        $latlngs = implode('|', array_map(fn($p) => "{$p['lat']},{$p['lng']}", $chunk));
        $url = "https://maps.googleapis.com/maps/api/elevation/json?locations=$latlngs&key=$googleApiKey";

        $response = file_get_contents($url);
        $data = json_decode($response, true);
        if (!$data || $data['status'] !== 'OK') {
            exit("Elevation API error: " . ($data['status'] ?? 'Unknown'));
        }

        $results = array_merge($results, $data['results']);
    }
    return $results;
}

$elevations = fetchElevations($points, $googleApiKey);

// Distance calculator
function haversine($lat1, $lon1, $lat2, $lon2) {
    $R = 6371000;
    $lat1 = deg2rad($lat1); $lon1 = deg2rad($lon1);
    $lat2 = deg2rad($lat2); $lon2 = deg2rad($lon2);
    $dLat = $lat2 - $lat1;
    $dLon = $lon2 - $lon1;
    $a = sin($dLat/2)**2 + cos($lat1) * cos($lat2) * sin($dLon/2)**2;
    return $R * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

$totalDistance = 0;
$totalGain = 0;

for ($i = 1; $i < count($points); $i++) {
    $p1 = $points[$i - 1];
    $p2 = $points[$i];
    $totalDistance += haversine($p1['lat'], $p1['lng'], $p2['lat'], $p2['lng']);

    $e1 = $elevations[$i - 1]['elevation'];
    $e2 = $elevations[$i]['elevation'];
    if ($e2 > $e1) {
        $totalGain += ($e2 - $e1);
    }
}
$totalGain=$totalGain;

$totalGain = round($totalGain, 1);
$totalGainFt = round($totalGain * 3.28084, 1);

$distanceKm = round($totalDistance / 1000, 2);
$distanceMi = round($totalDistance / 1609.34, 2);

header('Content-Type: application/json');
echo json_encode([
    'distance_km' => $distanceKm,
    'gain_m' => $totalGain,
]);
exit;

?>
