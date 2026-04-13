<?php

require_once __DIR__ . '/includes/config.php';

// --- CONFIG ---
$mapboxToken = MAPBOX_TOKEN;

// --- DB SETUP ---
$db = goguide_db();
if ($db->connect_error) {
    die("Unable to connect to database: " . $db->connect_error);
}

// --- Get route_token from URL ---
$route_token = isset($_GET['Token']) ? $_GET['Token'] : '';
if (!$route_token) {
    die("No route token provided.");
}

// --- Fetch coordinates with elevation ---
$stmt = $db->prepare("SELECT lat, lng, elevation FROM user_freewalk_tracking WHERE route_token = ? AND lat IS NOT NULL AND lng IS NOT NULL ORDER BY timestamp ASC");
$stmt->bind_param("s", $route_token);
$stmt->execute();
$result = $stmt->get_result();
$segments = [];
$minElevation = PHP_FLOAT_MAX;
$maxElevation = PHP_FLOAT_MIN;

$prevPoint = null;
$hasStartedElevation = false;

while ($row = $result->fetch_assoc()) {
    $lat = floatval($row['lat']);
    $lng = floatval($row['lng']);
    $elev = isset($row['elevation']) ? floatval($row['elevation']) : 0;

    // 🚫 Skip invalid elevation readings (0 or unrealistic)
    if ($elev <= 0 || $elev > 5000) {
        continue;
    }

    // Wait until the first valid elevation before starting
    if (!$hasStartedElevation) {
        $hasStartedElevation = true;
        $prevPoint = [$lng, $lat, $elev];
        $minElevation = $elev;
        $maxElevation = $elev;
        continue;
    }

    // --- Filter out crazy vertical spikes (>300m per km) ---
    $R = 6371000;
    $dLat = deg2rad($lat - $prevPoint[1]);
    $dLon = deg2rad($lng - $prevPoint[0]);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($prevPoint[1])) * cos(deg2rad($lat)) * sin($dLon / 2) ** 2;
    $distance = $R * 2 * atan2(sqrt($a), sqrt(1 - $a)); // meters
    if ($distance > 0) {
        $slope = abs($elev - $prevPoint[2]) / ($distance / 1000);
        if ($slope > 300) {
            // Skip unrealistic slope jumps
            continue;
        }
    }

    // ✅ Store valid segment
    $segments[] = [
        "type" => "Feature",
        "geometry" => [
            "type" => "LineString",
            "coordinates" => [
                [$prevPoint[0], $prevPoint[1]],
                [$lng, $lat]
            ]
        ],
        "properties" => [
            "elevation" => $elev
        ]
    ];

    // Update min/max elevation
    $minElevation = min($minElevation, $elev);
    $maxElevation = max($maxElevation, $elev);

    $prevPoint = [$lng, $lat, $elev];
}

$stmt->close();


$geojson = [
    "type" => "FeatureCollection",
    "features" => $segments
];

$geojsonJson = json_encode($geojson);
?>

<!DOCTYPE html>
<html>
<head>
  <title>User Route Map</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script src="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.js"></script>
  <link href="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.css" rel="stylesheet" />
  <style>
    body { margin: 0; padding: 0; }
    #map { position: absolute; top: 0; bottom: 0; width: 100%; }
  </style>
</head>
<body>
<div id="map"></div>
    
   <div style="
  position: absolute;
  bottom: 20px;
  left: 20px;
  background: white;
  padding: 8px 12px;
  border-radius: 8px;
  box-shadow: 0 0 5px rgba(0,0,0,0.2);
  font-size: 13px;
  font-family: sans-serif;
  z-index: 10;
  min-width: 180px;
">
  <div style="margin-bottom: 5px; font-weight: bold;">Elevation</div>
  <div style="display: flex; align-items: center;">
    <span style="margin-right: 6px;">Lower</span>
    <div style="
      flex-grow: 1;
      height: 12px;
      background: linear-gradient(to right, yellow, orange, red);
      border-radius: 6px;
      min-width: 100px;
    "></div>
    <span style="margin-left: 6px;">Higher</span>
  </div>
</div>


    
<script>
mapboxgl.accessToken = '<?= $mapboxToken ?>';
const geojson = <?= $geojsonJson ?>;

const map = new mapboxgl.Map({
  container: 'map',
  style: 'mapbox://styles/mapbox/outdoors-v12',
  center: geojson.features[0].geometry.coordinates[0],
  zoom: 14,
  dragPan: false
});

map.touchZoomRotate.enable();
map.touchZoomRotate.disableRotation();

map.on('load', () => {
  map.addSource('route', {
    type: 'geojson',
    data: geojson
  });

  map.addLayer({
    id: 'elevation-line',
    type: 'line',
    source: 'route',
    layout: { 'line-join': 'round', 'line-cap': 'round' },
    paint: {
      'line-width': 4,
      'line-color': [
        'interpolate', ['linear'], ['get', 'elevation'],
        <?= $minElevation ?>, 'yellow',
        <?= $maxElevation ?>, 'red'
      ]
    }
  });

  // Fit bounds
  const bounds = new mapboxgl.LngLatBounds();
  geojson.features.forEach(f => f.geometry.coordinates.forEach(c => bounds.extend(c)));
  map.fitBounds(bounds, { padding: 30 });

  // Start and End markers
  const startMarker = document.createElement('div');
  startMarker.style.cssText = 'width:18px;height:18px;border-radius:50%;background:green;border:2px solid white;';
  const endMarker = document.createElement('div');
  endMarker.style.cssText = 'width:18px;height:18px;border-radius:50%;background:red;border:2px solid white;';

  const firstCoord = geojson.features[0].geometry.coordinates[0];
  const lastFeature = geojson.features[geojson.features.length - 1];
  const lastCoord = lastFeature.geometry.coordinates[1];

  new mapboxgl.Marker(startMarker).setLngLat(firstCoord).addTo(map);
  new mapboxgl.Marker(endMarker).setLngLat(lastCoord).addTo(map);
});
</script>
</body>
</html>