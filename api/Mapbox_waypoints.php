<head>
  <script src='https://api.mapbox.com/mapbox-gl-js/v2.3.1/mapbox-gl.js'></script>
  <link href='https://api.mapbox.com/mapbox-gl-js/v2.3.1/mapbox-gl.css' rel='stylesheet' />
</head>

<body>

<?php
require_once __DIR__ . '/../includes/config.php';

    $RouteID=$_GET['RouteID'];
// Create connection and select DB 
$db = goguide_db(); 
 
if ($db->connect_error) { 
    die("Unable to connect database: " . $db->connect_error); 
} 



// Retrieve the waypoints from the database
$sql = "SELECT lat, lon FROM tracks where route_id=$RouteID";
$result = $db->query($sql);

// Store the waypoints in a PHP array
$waypoints = array();
if ($result->num_rows > 0) {
  while($row = $result->fetch_assoc()) {
    $waypoints[] = array($row["lon"], $row["lat"]);
  }
}

// Close the database connection
$db->close();
?>

<div id='map' style='width: 100%; height: 500px;'></div>

<script>

  mapboxgl.accessToken = '<?= MAPBOX_TOKEN ?>';
  var map = new mapboxgl.Map({
    container: 'map',
    style: 'mapbox://styles/mapbox/streets-v11',
    center: [<?php echo $waypoints[0][0]; ?>, <?php echo $waypoints[0][1]; ?>],
    zoom: 12
  });

  
  var marker = new mapboxgl.Marker()
  .setLngLat([<?php echo $waypoints[0][0]; ?>, <?php echo $waypoints[0][1]; ?>])
  .setPopup(new mapboxgl.Popup().setHTML("<h3>Hello world!</h3>"))
  .addTo(map);
  
  // Add a navigation control to the map
  map.addControl(new mapboxgl.NavigationControl());

  // Create a GeoJSON object from the waypoints
  var geojson = {
    'type': 'FeatureCollection',
    'features': [{
      'type': 'Feature',
      'geometry': {
        'type': 'LineString',
        'coordinates': [<?php foreach ($waypoints as $waypoint) { echo "[".$waypoint[0].", ".$waypoint[1]."],"; } ?>]
      }
    }]
  };
  
  // Add the GeoJSON object to the map as a layer
  map.on('load', function() {
    map.addLayer({
      'id': 'route',
      'type': 'line',
      'source': {
        'type': 'geojson',
        'data': geojson
      },
      'layout': {
        'line-join': 'round',
        'line-cap': 'round'
      },
      'paint': {
        'line-color': '#000',
        'line-width': 8
      }
    });
  });
</script>
</body>
