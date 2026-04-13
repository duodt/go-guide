<?php
header('Content-Type: application/json');
ini_set('display_errors', 1);
error_reporting(E_ALL);

$data = json_decode(file_get_contents('php://input'), true);
$waypoints = $data['waypoints'] ?? [];
$prefs = $data['preferences'] ?? [];

if (!is_array($waypoints) || count($waypoints) < 2) {
  echo json_encode(['success' => false, 'message' => 'Invalid input']);
  exit;
}

$start = $waypoints[0];
$end = $waypoints[count($waypoints) - 1];
$accessToken = MAPBOX_TOKEN; // 🔁 REPLACE with your token

$distancePref = $prefs['distance'] ?? 'same';
$elevationPref = $prefs['elevation'] ?? 'same';
$scenicPref    = $prefs['scenic'] ?? 'off';
$shapePref     = $prefs['shape'] ?? 'any';

// --- STEP 1: handle distance & shape
if ($distancePref === 'shorter') {
  // Get shortest walking route
  $url = "https://api.mapbox.com/directions/v5/mapbox/walking/" .
         implode(',', $start) . ";" . implode(',', $end) .
         "?geometries=geojson&overview=full&access_token=$accessToken";

  $response = file_get_contents($url);
  $json = json_decode($response, true);

  if (!isset($json['routes'][0]['geometry']['coordinates'])) {
    echo json_encode(['success' => false, 'message' => 'No route found']);
    exit;
  }

  echo json_encode([
    'success' => true,
    'route' => $json['routes'][0]['geometry']['coordinates'],
    'note' => 'shortest walking route'
  ]);
  exit;
}

if ($distancePref === 'longer' || $shapePref === 'circular') {
  // Add midpoints to generate a detour or circular arc
  function offset($lng, $lat, $dLng, $dLat) {
    return [$lng + $dLng, $lat + $dLat];
  }

  $offset = 0.01;
  if ($distancePref === 'longer') $offset = 0.015;

  $mid1 = offset($start[0], $start[1],  $offset, 0);
  $mid2 = offset($end[0],   $end[1],    0, -$offset);

  $routePoints = [$start, $mid1, $mid2, $end];
  $coordsStr = implode(';', array_map(fn($pt) => implode(',', $pt), $routePoints));

  $url = "https://api.mapbox.com/directions/v5/mapbox/walking/$coordsStr?geometries=geojson&overview=full&access_token=$accessToken";
  $response = file_get_contents($url);
  $json = json_decode($response, true);

  if (!isset($json['routes'][0]['geometry']['coordinates'])) {
    echo json_encode(['success' => false, 'message' => 'Failed to build longer/circular route']);
    exit;
  }

  echo json_encode([
    'success' => true,
    'route' => $json['routes'][0]['geometry']['coordinates'],
    'note' => 'detour loop generated'
  ]);
  exit;
}

// --- STEP 2: If no change, return original (and log other prefs for future use)

echo json_encode([
  'success' => true,
  'route' => $waypoints,
  'elevation' => $elevationPref,
  'scenic' => $scenicPref,
  'note' => 'no route modification applied'
]);
