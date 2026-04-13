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

// --- Fetch coordinates ---
$stmt = $db->prepare("SELECT lat, lng FROM user_route_tracking WHERE route_token = ? AND lat IS NOT NULL AND lng IS NOT NULL ORDER BY timestamp ASC, id ASC");
$stmt->bind_param("s", $route_token);
$stmt->execute();
$result = $stmt->get_result();

$coordinates = [];
$skipCount = 0;
while ($row = $result->fetch_assoc()) {
    if ($skipCount < 3) { $skipCount++; continue; }

    $lat = floatval($row['lat']);
    $lng = floatval($row['lng']);
    $coordinates[] = [$lng, $lat];
}
$stmt->close();

// --- Fetch route pics ---
$imageStmt = $db->prepare("SELECT lat, longi, image_file FROM route_pics WHERE route_token = ? AND lat IS NOT NULL AND longi IS NOT NULL");
$imageStmt->bind_param("s", $route_token);
$imageStmt->execute();
$imageResult = $imageStmt->get_result();

$images = [];
while ($row = $imageResult->fetch_assoc()) {
    $images[] = [
        'lat' => floatval($row['lat']),
        'lng' => floatval($row['longi']),
        'image' => $row['image_file']
    ];
}
$imageStmt->close();
$db->close();

if (count($coordinates) < 2) {
    die("Not enough route points to display.");
}

$coordinatesJson = json_encode($coordinates);
$imagesJson = json_encode($images);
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

<script>
mapboxgl.accessToken = '<?= $mapboxToken ?>';

const fullCoords = <?= $coordinatesJson ?>;
const imageMarkers = <?= $imagesJson ?>;

const map = new mapboxgl.Map({
  container: 'map',
  style: 'mapbox://styles/mapbox/outdoors-v12',
  center: fullCoords[0],
  zoom: 14,
  dragPan: false
});

map.touchZoomRotate.enable();
map.touchZoomRotate.disableRotation();

map.on('load', () => {

  // ✅ route source is full coords immediately (no animation)
  map.addSource('route', {
    type: 'geojson',
    data: {
      type: 'Feature',
      geometry: { type: 'LineString', coordinates: fullCoords }
    }
  });

  map.addLayer({
    id: 'route-line',
    type: 'line',
    source: 'route',
    layout: { 'line-join': 'round', 'line-cap': 'round' },
    paint: { 'line-color': '#2c88ff', 'line-width': 4 }
  });

  // Fit to bounds
  const bounds = new mapboxgl.LngLatBounds();
  fullCoords.forEach(c => bounds.extend(c));
  map.fitBounds(bounds, { padding: 30 });

  // Start + End markers
  const start = fullCoords[0];
  const end = fullCoords[fullCoords.length - 1];

  const startMarker = document.createElement('div');
  startMarker.style.cssText = 'width:18px;height:18px;border-radius:50%;background:green;border:2px solid white;';
  new mapboxgl.Marker(startMarker).setLngLat(start).addTo(map);

  const endMarker = document.createElement('div');
  endMarker.style.cssText = 'width:18px;height:18px;border-radius:50%;background:red;border:2px solid white;';
  new mapboxgl.Marker(endMarker).setLngLat(end).addTo(map);

  // (Optional) if you want to show photo markers later, tell me and I’ll add them nicely
});
</script>
</body>
</html>