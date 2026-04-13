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
$stmt = $db->prepare("SELECT lat, lng FROM user_freewalk_tracking WHERE route_token = ? AND lat IS NOT NULL AND lng IS NOT NULL ORDER BY timestamp ASC");
$stmt->bind_param("s", $route_token);
$stmt->execute();
$result = $stmt->get_result();

$coordinates = [];
$skipCount = 0; // 👈 new line
while ($row = $result->fetch_assoc()) {
    // ⛔ Skip the first 3 tracking points
    if ($skipCount < 3) {
        $skipCount++;
        continue;
    }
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

function isOutAndBack(coords) {
  const tolerance = 0.0001;
  const len = coords.length;
  if (len < 10 || len % 2 !== 0) return false;

  const midpoint = Math.floor(len / 2);
  let mismatch = 0;

  for (let i = 0; i < midpoint; i++) {
    const out = coords[i];
    const back = coords[len - 1 - i];
    const dx = Math.abs(out[0] - back[0]);
    const dy = Math.abs(out[1] - back[1]);
    if (dx > tolerance || dy > tolerance) mismatch++;
  }

  return mismatch / midpoint < 0.1;
}

function haversineDistance(a, b) {
  const toRad = deg => deg * Math.PI / 180;
  const R = 6371000;
  const dLat = toRad(b[1] - a[1]);
  const dLng = toRad(b[0] - a[0]);
  const lat1 = toRad(a[1]);
  const lat2 = toRad(b[1]);
  const aVal = Math.sin(dLat/2)**2 + Math.cos(lat1)*Math.cos(lat2)*Math.sin(dLng/2)**2;
  return R * 2 * Math.atan2(Math.sqrt(aVal), Math.sqrt(1 - aVal));
}

function findFurthestPointIndex(coords) {
  const start = coords[0];
  let maxDist = 0;
  let index = 0;
  for (let i = 1; i < coords.length; i++) {
    const dist = haversineDistance(start, coords[i]);
    if (dist > maxDist) {
      maxDist = dist;
      index = i;
    }
  }
  return index;
}

const turnaroundIndex = findFurthestPointIndex(fullCoords);
const outCoords = fullCoords.slice(0, turnaroundIndex + 1);
const backCoords = fullCoords.slice(turnaroundIndex + 1);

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
  map.addSource('route', {
    type: 'geojson',
    data: { type: 'Feature', geometry: { type: 'LineString', coordinates: [] }}
  });

  map.addLayer({
    id: 'route-line',
    type: 'line',
    source: 'route',
    layout: { 'line-join': 'round', 'line-cap': 'round' },
    paint: { 'line-color': '#2c88ff', 'line-width': 4 }
  });

  const bounds = new mapboxgl.LngLatBounds();
  fullCoords.forEach(coord => bounds.extend(coord));
  map.fitBounds(bounds, { padding: 30 });

  const start = fullCoords[0];
  const end = fullCoords[fullCoords.length - 1];

  const startMarker = document.createElement('div');
  startMarker.style.cssText = 'width:18px;height:18px;border-radius:50%;background:green;border:2px solid white;';
  const endMarker = document.createElement('div');
  endMarker.style.cssText = 'width:18px;height:18px;border-radius:50%;background:red;border:2px solid white;';

  new mapboxgl.Marker(startMarker).setLngLat(start).addTo(map);

  const source = map.getSource('route');
  let index = 1;

  function animateRoute() {
    if (index <= fullCoords.length) {
      const slice = fullCoords.slice(0, index);
      source.setData({
        type: 'Feature',
        geometry: { type: 'LineString', coordinates: slice }
      });
      index++;
      requestAnimationFrame(animateRoute);
    } else {
      new mapboxgl.Marker(endMarker).setLngLat(end).addTo(map);
    }
  }

  animateRoute();
});
</script>
</body>
</html>
