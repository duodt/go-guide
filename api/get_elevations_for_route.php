<?php

require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

// 🔐 DB & API config
$googleApiKey = GOOGLE_ELEVATION_API_KEY;

$routeId = $_GET['id'] ?? null;
if (!$routeId || !is_numeric($routeId)) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing or invalid route ID']);
    exit;
}

$db = goguide_pdo();

// 📍 Fetch points
$stmt = $db->prepare("SELECT lat, lon FROM tracks WHERE route_id = ? ORDER BY idx ASC");
$stmt->execute([$routeId]);
$points = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($points) < 2) {
    http_response_code(400);
    echo json_encode(['error' => 'Not enough track points', 'count' => count($points)]);
    exit;
}

// ⛰️ Fetch elevations (URL-safe batching)
function fetchElevations($coords, $apiKey) {
    $results = [];
    $batch = [];
    $length = 0;
    $maxLength = 1800;

    foreach ($coords as $point) {
        $pair = "{$point['lat']},{$point['lon']}";
        $added = strlen($pair) + 1;

        if ($length + $added > $maxLength) {
            $chunkResult = fetchOneBatch($batch, $apiKey);
            if (!is_array($chunkResult)) return $chunkResult;
            $results = array_merge($results, $chunkResult);
            $batch = [];
            $length = 0;
        }

        $batch[] = $point;
        $length += $added;
    }

    if (!empty($batch)) {
        $chunkResult = fetchOneBatch($batch, $apiKey);
        if (!is_array($chunkResult)) return $chunkResult;
        $results = array_merge($results, $chunkResult);
    }

    return $results;
}

function fetchOneBatch($chunk, $apiKey) {
    $latlngs = implode('|', array_map(fn($p) => "{$p['lat']},{$p['lon']}", $chunk));
    $url = "https://maps.googleapis.com/maps/api/elevation/json?locations=$latlngs&key=$apiKey";

    $response = file_get_contents($url);
    if ($response === false) {
        error_log("❌ Failed to fetch URL: $url");
        return ['error' => 'Google request failed', 'url' => $url];
    }

    $data = json_decode($response, true);
    if (!$data || $data['status'] !== 'OK') {
        error_log("❌ Google Elevation API error: " . json_encode($data));
        return [
            'error' => 'Google API error',
            'status' => $data['status'] ?? 'UNKNOWN',
            'message' => $data['error_message'] ?? null,
            'url' => $url
        ];
    }

    return array_column($data['results'], 'elevation');
}

$elevations = fetchElevations($points, $googleApiKey);

if (!is_array($elevations)) {
    http_response_code(502);
    echo json_encode($elevations); // contains 'error', 'status', etc.
    exit;
}
function calculateGain($elevations) {
    $gain = 0.0;
    for ($i = 1; $i < count($elevations); $i++) {
        $delta = $elevations[$i] - $elevations[$i - 1];
        if ($delta > 0) {
            $gain += $delta;
        }
    }
    return round($gain, 1);
}

echo json_encode([
    'elevations' => $elevations,
    'count' => count($elevations),
    'gain_m' => calculateGain($elevations),
    'gain_ft' => round(calculateGain($elevations) * 3.28084)
]);

exit;
