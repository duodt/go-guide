<?php

require_once __DIR__ . '/includes/config.php';

// --- CONFIG ---
$mapboxToken = MAPBOX_TOKEN;

// --- DB SETUP ---
$db = goguide_db();
if ($db->connect_error) {
    die("Unable to connect to database: " . $db->connect_error);
}

$route_token = $_GET['Token'] ?? '';
if (!$route_token) {
    die("No route token provided.");
}

$stmt = $db->prepare("
  SELECT lat, lng, elevation
  FROM user_route_tracking
  WHERE route_token = ?
    AND lat IS NOT NULL
    AND lng IS NOT NULL
  ORDER BY timestamp ASC
");
$stmt->bind_param("s", $route_token);
$stmt->execute();
$result = $stmt->get_result();

$segments = [];
$allCoords = [];

$minElevation = null;
$maxElevation = null;

$prevPoint = null;
$lastValidElevation = null;

while ($row = $result->fetch_assoc()) {

    $lat = (float)$row['lat'];
    $lng = (float)$row['lng'];
    $elevRaw = isset($row['elevation']) ? (float)$row['elevation'] : 0;

    $allCoords[] = [$lng, $lat];

    // Use valid elevation, otherwise reuse last valid value
    if ($elevRaw > 0 && $elevRaw <= 5000) {
        $elev = $elevRaw;
        $lastValidElevation = $elevRaw;
    } else {
        if ($lastValidElevation === null) {
            continue; // skip until first valid elevation
        }
        $elev = $lastValidElevation;
    }

    if ($minElevation === null) {
        $minElevation = $elev;
        $maxElevation = $elev;
    } else {
        $minElevation = min($minElevation, $elev);
        $maxElevation = max($maxElevation, $elev);
    }

    if ($prevPoint === null) {
        $prevPoint = [$lng, $lat, $elev];
        continue;
    }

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

    $prevPoint = [$lng, $lat, $elev];
}

$stmt->close();
$db->close();

if (count($allCoords) < 2 || count($segments) < 1) {
    die("Not enough valid route data.");
}

$geojson = [
    "type" => "FeatureCollection",
    "features" => $segments
];

$geojsonJson = json_encode($geojson);
$allCoordsJson = json_encode($allCoords);

$minElevation = $minElevation ?? 0;
$maxElevation = $maxElevation ?? 1;
?>
<!DOCTYPE html>
<html>
<head>
  <title>User Route Map (Elevation)</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script src="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.js"></script>
  <link href="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.css" rel="stylesheet" />
  <style>
    body { margin:0; padding:0; }
    #map { position:absolute; top:0; bottom:0; width:100%; }
  </style>
</head>
<body>
<div id="map"></div>

<!-- Legend -->
<div style="
  position:absolute;
  bottom:20px;
  left:20px;
  background:white;
  padding:10px 14px;
  border-radius:12px;
  box-shadow:0 4px 12px rgba(0,0,0,0.15);
  font-size:13px;
  font-family:sans-serif;
  z-index:10;
  min-width:200px;
">
  <div style="margin-bottom:6px;font-weight:700;">Elevation</div>
  <div style="display:flex;align-items:center;gap:8px;">
    <span>Lower</span>
    <div style="flex:1;height:12px;background:linear-gradient(to right, yellow, orange, red);border-radius:999px;"></div>
    <span>Higher</span>
  </div>
</div>

<script>
mapboxgl.accessToken = '<?= $mapboxToken ?>';

const geojson = <?= $geojsonJson ?>;
const allCoords = <?= $allCoordsJson ?>;

const start = allCoords[0];
const end   = allCoords[allCoords.length - 1];

const map = new mapboxgl.Map({
  container: 'map',
  style: 'mapbox://styles/mapbox/outdoors-v12',
  center: start,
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
    layout: {
      'line-join': 'round',
      'line-cap': 'round'
    },
    paint: {
      'line-width': 5,
      'line-color': [
        'interpolate', ['linear'], ['get', 'elevation'],
        <?= (float)$minElevation ?>, 'yellow',
        <?= (float)$maxElevation ?>, 'red'
      ]
    }
  });

  // Fit bounds to full route
  const bounds = new mapboxgl.LngLatBounds();
  allCoords.forEach(c => bounds.extend(c));
  map.fitBounds(bounds, { padding: 30 });

  // Start marker
  const startMarker = document.createElement('div');
  startMarker.style.cssText = 'width:18px;height:18px;border-radius:50%;background:green;border:2px solid white;';
  new mapboxgl.Marker(startMarker).setLngLat(start).addTo(map);

  // End marker
  const endMarker = document.createElement('div');
  endMarker.style.cssText = 'width:18px;height:18px;border-radius:50%;background:red;border:2px solid white;';
  new mapboxgl.Marker(endMarker).setLngLat(end).addTo(map);

});
</script>
</body>
</html>