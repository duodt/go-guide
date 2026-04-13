<?php
$showBackButton = isset($_GET['options']) && $_GET['options'] == 1;
//Establish a database connection using PDO
 $dsn = 'mysql:host=127.0.0.1;dbname=localtourist-313235c0cd';
 $username = 'localtourist-313235c0cd';
 $password = '-hBn@3[]vz|I';


try {
    $pdo = new PDO($dsn, $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Get the ID from the URL parameter
$id = isset($_GET['id']) ? $_GET['id'] : 1;

if ($id === null) {
    die("ID parameter is missing.");
}




// Prepare and execute the SQL query
$sql = "SELECT lon, lat FROM tracks WHERE route_id = :id AND lat IS NOT NULL AND lon IS NOT NULL";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':id', $id, PDO::PARAM_INT);

try {
    $stmt->execute();
    $route = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Query failed: " . $e->getMessage());
}

if (empty($route)) {
    die("No data found for the given ID.");
}

// Build the routes array
$routes = ['target' => [], 'camera' => []];
foreach ($route as $track) {
    $routes['target'][] = [$track['lon'], $track['lat']];
    $routes['camera'][] = [$track['lon'], $track['lat']];
}

// Encode the data to JSON
$jsonRoutes = json_encode($routes);


// Database configuration 
$dbHost     = "127.0.0.1"; 
$dbUsername = "localtourist-313235c0cd"; 
$dbPassword = "-hBn@3[]vz|I"; 
$dbName     = "localtourist-313235c0cd";  
 
// Create connection and select DB 
$db = new mysqli($dbHost, $dbUsername, $dbPassword, $dbName); 
 
if ($db->connect_error) { 
    die("Unable to connect database: " . $db->connect_error); 
} 

$ID=$_GET['id'];

$result4022=mysqli_query($db, "SELECT * FROM routes where id='$ID'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result4022);										 
$routename =$row ['name']; 
$routedistance =$row ['distance']; 
$difficulty=$row['difficulty'];
$RouteType=$row['routeType'];

$StartL=mysqli_query($db, "SELECT * FROM tracks where route_id='$ID' order by idx asc limit 1")or die('Error!' . mysqli_error());
$row = mysqli_fetch_array($StartL);										 
$startEle =$row ['ele'];



$user_token=$_COOKIE['tkn'];



$result402=mysqli_query($db, "SELECT * FROM session_tokens where session_token='$user_token'")or die('Error' . mysqli_error());
$row = mysqli_fetch_array($result402);
$user_logged_in =$row ['user_id'];


$result302=mysqli_query($db, "SELECT * FROM users where id='$user_logged_in'")or die('Error' . mysqli_error());
$row = mysqli_fetch_array($result302);
$first_name =$row ['first_name'];
$last_name =$row ['last_name'];
$picture =$row ['picture'];
$premium = $row ['premium'];
$units = $row['units'];
if($picture==''){$picture='https://local-tourist.co.uk/app2/assets/images/avatar/avatar.jpg';}

?>


<script>
var geojson = <?php echo json_encode([
    'type' => 'FeatureCollection',
    'features' => [[
        'type' => 'Feature',
        'geometry' => [
            'type' => 'LineString',
            'coordinates' => array_map(function($pt) {
                return [(float)$pt['lon'], (float)$pt['lat']];
            }, $route)
        ]
    ]]
], JSON_UNESCAPED_UNICODE); ?>;
</script>






<!DOCTYPE html>
<html lang="en">
<head>
	<!-- Meta -->
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, minimum-scale=1, minimal-ui, viewport-fit=cover">

	
    <!-- Favicons Icon -->
	<link rel="shortcut icon" type="image/x-icon" href="assets/images/favicon.png" />
    
    <!-- Title -->
	<title>Route</title>
	
	<!-- PWA Version -->
	<link rel="manifest" href="manifest.json">
    
    <!-- Stylesheets -->
	<link rel="stylesheet" href="assets/vendor/bootstrap-touchspin/dist/jquery.bootstrap-touchspin.min.css">
    <link rel="stylesheet" href="assets/vendor/swiper/swiper-bundle.min.css">
    <link rel="stylesheet" type="text/css" href="assets/css/style.css?v=1.1">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@100;300;400;700;900&family=Roboto+Slab:wght@100;300;500;600;800&display=swap" rel="stylesheet">
 <script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
     <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
    <script src="set-theme.js"></script>

  <meta charset='utf-8' />
<!--  <title>Animate the camera along a path</title>-->
  <meta name='viewport' content='initial-scale=1,maximum-scale=1,user-scalable=no' />
  <style>
body { 
    margin: 0; padding: 0; 
}
#map { position: absolute; top: 0; bottom: 0; width: 100%; height:100vh }
.marker {
  background-size: cover;
  width: 20px;
  height: 20px;
  border-radius: 50%;
  cursor: pointer;
}

.flex-container {
  display: flex;
  justify-content: center;
}

.controls {
    top: 5px;
    background: white;
    padding: 10px;
    border-radius: 4px;
    z-index: 1;
}
input {
    text-align: center;
}
  

.btn-primary:active, .btn-primary:focus, .btn-primary:hover {
    border-color: #ed5f1e;
    background-color: #ed5f1e !important;
    box-shadow: none;
}
</style>

   

  <script src="https://unpkg.com/@turf/turf@6/turf.min.js"></script>
  <link href="https://api.mapbox.com/mapbox-gl-js/v3.4.0/mapbox-gl.css" rel="stylesheet">
<script src="https://api.mapbox.com/mapbox-gl-js/v3.4.0/mapbox-gl.js"></script>
</head>   
<body class="bg-white">
    
    
    
    <?php if ($showBackButton): ?>
  <button
    id="backBtn"
    style="
      position: fixed;
      top: 60px;
      left: 16px;
      z-index: 999999;
      background: #fff;
      border: none;
      border-radius: 50%;
      width: 42px;
      height: 42px;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 2px 6px rgba(0,0,0,0.25);
      cursor: pointer;
    "
    aria-label="Back"
  >
    <i class="fa fa-chevron-left" style="color:#000"></i>
  </button>
<?php endif; ?>
<script>
document.addEventListener("DOMContentLoaded", () => {
  const backBtn = document.getElementById("backBtn");
  if (!backBtn) return;

  backBtn.addEventListener("click", (e) => {
    e.preventDefault();

    // Inside a sheet
    if (window.parent && typeof window.parent.closeTopSheet === "function") {
      window.parent.closeTopSheet();
      return;
    }

    // Normal page
    window.history.back();
  });
});
</script>

    


    
  <div style="background-color: white;margin-top:60px;margin-left:240px;border:0px;
    border-radius: 10px;
    text-align: left;
    padding: 10px;
    color:black;
    padding-top: 8px;
    z-index: 9999999;font-size:18px;
    position:absolute;z-index:9;font-size:14px;" >
Distance: &nbsp;<span id="length" style='font-weight:bold' data-meters="0">0.0</span>
&nbsp;<span id="unitDistance">km</span><br>
Elevation: &nbsp;<span id="altitude" style='font-weight:bold' data-meters="0">0</span>
&nbsp;<span id="unitElevation">m</span>

    </div>
    
<center> 
<style>
    #controlPanel {
  transition: opacity 0.4s ease;
}
#controlPanel.hidden {
  opacity: 0;
  pointer-events: none;
}
    </style>
 
    
       <div id="controlPanel"  style="margin:10px;width:95%;background-color: white;margin-top:80vh;border:0px;
    border-radius: 20px;
    text-align: left;
    padding: 20px;
    color:black;
    padding-top: 8px;
    z-index: 9999999;font-size:18px;
    position:absolute;z-index:9; <?php if($_GET['Full']==1){?>margin-top:600px;<?php } ?>" >

        
    <div class='row' style="padding:10px;margin:0px'">
    <div class='col-md-10 col-10' style='margin:0px;font-size:14px;font-weight:bold'><?php echo $routename ?><br>
        <!--<small><span id="real_distance"><?php echo $routedistance*0.6214 ?></span>km  <span style='color:#ec5e1e'>&nbsp; • &nbsp;</span>  <?php echo $difficulty ?>  <span style='color:#ec5e1e'>&nbsp; • &nbsp;</span>  <?php echo $RouteType ?><br>
         </small>-->
        </div>    
        <div class='col-md-2 col-2' style='margin:0px; '><i style='margin-top:10px' id="btn_pause" class='fa-light fa-pause fa-lg'></i></div>
      
    </div>  
        
        
        
        
<div id="progressBarContainer" style="width: 100%; height: 6px; background: #ccc; border-radius: 4px; margin-top: 6px; position: relative;">
  <div id="progressBar" style="height: 100%; width: 0%; background: #2c88ff; border-radius: 4px;"></div>
  <div id="progressThumb" style="
      width: 14px;
      height: 14px;
      background: white;
      border: 2px solid #2c88ff;
      border-radius: 50%;
      position: absolute;
      top: 50%;
      left: 0%;
      transform: translate(-50%, -50%);
      cursor: pointer;
      z-index: 2;
    "></div>
</div>


        
    </div>

    

</center>
    
 
    

    
    
    
    
   
    <div class="offcanvas offcanvas-bottom" tabindex="-1" id="options">
        <div class="container" style="min-height: 40vh">
            <div class="offcanvas-body small text-left" style="overflow:scroll;padding:0px"><br><br>
             <div style='width:100%;background-color:transparent;position:fixed;padding-top:40px;margin-top:-90px;margin-left:340px;padding-bottom:0px'>
                <br>&nbsp;&nbsp;&nbsp;
                 <button class='' style='margin-top:-20px;background-color:transparent;color:black;margin-left:-28px;border:0px'><i class='fa-light fa-times fa-2x' style="" data-bs-toggle="offcanvas" data-bs-target="#options"></i></button><br>
                </div>

<h5 style="margin-bottom:6px;margin-top:-20px">Animation Speed</h5> 
   
<button id="btn_slow_1" class='btn-primary btn-sm btn' style='margin-right:3px;width:64px'>-2</button>
<button id="btn_slow_2" class='btn-primary btn-sm btn' style='margin-right:3px;width:64px'>-1</button>
<button id="btn_average" class='btn-primary btn-sm btn' style='margin-right:3px;width:64px'>Normal</button>
<button id="btn_fast_1" class='btn-primary btn-sm btn' style='margin-right:3px;width:64px'>x1</button>
<button id="btn_fast_2" class='btn-primary btn-sm btn' style='margin-right:3px;width:64px'>x2</button>
<input type="hidden" id="duration" name="duration" min="5" max="50" value="30" style='width:50px' readonly />

                               
<br><br><br>           
                
<h5 style="margin-bottom:2px;">Map Type</h5>  
<div class='row'>
<div class='col-md-6 col-4'>
<div style='border-radius:6px;padding:5px' id="outdoor_map">
<img src='OutdoorsMap.png' style="width:100px;border-radius:6px"><br>
<p style='font-size:18px'>Terrain</p></div>    
</div>   
    

<div class='col-md-6 col-4'>
<div style='border-radius:6px;padding:5px' id="satellite_map">
<img src='SatelliteMap.png' style="width:100px;border-radius:6px"><br>
    <p style='font-size:18px'>Satellite</p></div>    
</div>                
</div>                
              
            </div>
         </div>
    </div>
    
<div class="flex-container" style="margin-top:60px;display:none">
    <div class="controls" style="margin-left:-100px;border-radius:20px;margin-top:80vh !important">
        <center>
        <label for="duration">Animation 
            Speed</label><br>
        <button id="decrement" class='btn btn-primary btn-sm' style='width:50px'><i class='fa fa-minus'></i></button>
        <input type="number" id="duration1" name="duration" min="5" max="50" value="10" style='width:50px' readonly />
        <button id="increment" class='btn btn-primary btn-sm' style='width:50px'><i class='fa fa-plus'></i></button>

<small>Note: changing the speed will restart the route</small>
        </center>
    </div>
</div>
   
    
<div id="map"></div>

<script>
  const unitSystem = "<?= $units ?>"; // From your PHP variable
console.log('<?php echo $user_logged_in ?>');
console.log('<?php echo $units ?>');
let lastCameraUpdatePoint = null;
const bearingUpdateMinDistance = 0.0003;
let animationProgress = 0; // between 0 and 1
let isDragging = false;
let zoomedOutForDrag = false;
let originalZoom = 15; // adjust if your zoom is different

    

    
let isPaused = false;

    
    function smoothBearing(prev, target, step) {
    let delta = ((target - prev + 540) % 360) - 180;
    return (prev + delta * step + 360) % 360;
}
    
    const routes = JSON.parse('<?php echo $jsonRoutes; ?>');
    mapboxgl.accessToken = 'pk.eyJ1IjoiZHVvZHQiLCJhIjoiY2xnejBpamxxMGV6cDNscXhwZm9tYjVoZyJ9.sdvFK95_ptD097uyHcGCfw';
    (async () => {
        let routhLength = 1;
        if (routes.target.length < 10) {
            routhLength = routes.target.length;
        } else {
            routhLength = 10;
        }
        const initBearing = calculateBearing(routes.target[0], routes.target[routhLength]);
        const map = new mapboxgl.Map({
            container: 'map',
            zoom: 13,
            center: [routes.target[0][0], routes.target[0][1]],
            pitch: 10,
            bearing: initBearing,
            style: 'mapbox://styles/mapbox/satellite-streets-v12',
            interactive: true,
            hash: false,
            sprite: "mapbox://sprites/mapbox/bright-v8",
        });

        const targetRoute = routes.target;
        const cameraRoute = routes.camera;
        
        

        function addRouteLayer() {
            map.setFog({
                'range': [-0.5, 2],
                'color': '#eee',
                'high-color': '#ddd',
                'space-color': '#def'
            });

            map.addSource('mapbox-dem', {
                'type': 'raster-dem',
                'url': 'mapbox://mapbox.terrain-rgb',
                'tileSize': 512,
                'maxzoom': 13
            });
            map.setTerrain({ 
                'source': 'mapbox-dem', 
                'exaggeration': 1.5
            });
            

            map.addSource('route', {
                type: 'geojson',
                lineMetrics: true,
                data: {
                    'type' : 'FeatureCollection',
                    'features': [{
                        'geometry': {
                            'type': 'LineString',
                            'coordinates': targetRoute
                        },
                        'properties': {},
                        'type': 'Feature'
                    }]
                }
            });

            map.addLayer({
                id: 'route',
                type: 'line',
                source: 'route',
                paint: {
                    'line-color': '#2c88ff',
                    'line-width': 5
                }
            });
            
             map.loadImage(
                './arrowhead.png',
                function (error, image) {
                    if (error) throw error;
                    map.addImage('arrow', image);

                    // Add a symbol layer with arrows along the route
                    map.addLayer({
                        'id': 'route-arrows',
                        'type': 'symbol',
                        'source': 'route',
                        'layout': {
                            'symbol-placement': 'line',
                            'symbol-spacing': 80,
                            'icon-image': 'arrow',
                            'icon-size': 0.2,
                            'icon-rotate': 90,
                            'icon-rotation-alignment': 'map',
                        }
                    });
                }
            );
            
        }
        
        map.on('style.load', () => {
            
            addRouteLayer();
        });

        const computeCameraPosition = (
            pitch,
            bearing,
            targetPosition,
            altitude,
            smooth = false
            ) => {
            let bearingInRadian = bearing / 57.29;
            let pitchInRadian = (90 - pitch) / 57.29;
            
            let lngDiff = ((altitude / Math.tan(pitchInRadian)) * Math.sin(-bearingInRadian)) / 70000; // ~70km/degree longitude
            let latDiff = ((altitude / Math.tan(pitchInRadian)) * Math.cos(-bearingInRadian)) / 110000; // 110km/degree latitude
            
            let correctedLng = parseFloat(targetPosition.lng) + lngDiff;
            let correctedLat = parseFloat(targetPosition.lat) - latDiff;
            
            const newCameraPosition = {
                lng: correctedLng,
                lat: correctedLat
            };
            
            return newCameraPosition;
        };

        var el = document.createElement('div');
            el.className = 'marker';
            el.style.backgroundImage = 'url(./LiveMarker.png)';
            el.style.width = '15px';
            el.style.height = '15px';
        
        const popup = new mapboxgl.Popup({ closeButton: false, offset: 10 });
        const marker = new mapboxgl.Marker(el).setLngLat(targetRoute[0])
            .setPopup(popup)
            .addTo(map)
            .togglePopup();

        map.setPitch(1);

        function calculateBearing(start, end) {
            const startLat = start[1] * Math.PI / 180;
            const startLng = start[0] * Math.PI / 180;
            const endLat = end[1] * Math.PI / 180;
            const endLng = end[0] * Math.PI / 180;
            

            const y = Math.sin(endLng - startLng) * Math.cos(endLat);
            const x = Math.cos(startLat) * Math.sin(endLat) - Math.sin(startLat) * Math.cos(endLat) * Math.cos(endLng - startLng);
            const bearing = Math.atan2(y, x) * 180 / Math.PI;

            return (bearing + 360) % 360; // Normalize to 0-360
        }

        function calculateCameraPosition(point, bearing, distance) {
            const radBearing = bearing * Math.PI / 180;
            const radLat = point.lat * Math.PI / 180;
            const radLng = point.lng * Math.PI / 180;

            const newLat = Math.asin(Math.sin(radLat) * Math.cos(distance) + Math.cos(radLat) * Math.sin(distance) * Math.cos(radBearing));
            const newLng = radLng + Math.atan2(Math.sin(radBearing) * Math.sin(distance) * Math.cos(radLat), Math.cos(distance) - Math.sin(radLat) * Math.sin(newLat));

            return {
                lat: newLat * 180 / Math.PI,
                lng: newLng * 180 / Math.PI
            };
        }

        function interpolate(start, end, t) {
            return start * (1 - t) + end * t;
        }
        
        

        function getAltitudeFromZoom(zoom, latitude = 0) {
            const tileSize = 512; // Tile size in pixels
            const earthCircumference = 40075016.686; // Earth's circumference in meters
            const mapWidthAtEquator = tileSize * Math.pow(2, zoom); // Map width in pixels at the equator

            // Convert map width in pixels to meters at the equator
            const metersPerPixelAtEquator = earthCircumference / mapWidthAtEquator;

            // Adjust for latitude
            const metersPerPixel = metersPerPixelAtEquator / Math.cos(latitude * Math.PI / 180);

            // Approximate altitude
            const altitude = metersPerPixel * window.innerHeight / 2 / Math.tan(45 * Math.PI / 180 / 2);
            
            return altitude;
        }
        
      function calculateDistance(start, end) {
    function toRadians(degrees) {
        return degrees * Math.PI / 180;
    }

    const R = 6371; // Earth radius in km
    const φ1 = toRadians(start[1]);
    const φ2 = toRadians(end[1]);
    const Δφ = toRadians(end[1] - start[1]);
    const Δλ = toRadians(end[0] - start[0]); // ✅ FIXED HERE

    const a = Math.sin(Δφ / 2) * Math.sin(Δφ / 2) +
              Math.cos(φ1) * Math.cos(φ2) *
              Math.sin(Δλ / 2) * Math.sin(Δλ / 2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));

    return R * c;
}

        
        
        let dist = 0.0;
        for (let i = 1; i < targetRoute.length; i++ ) {
            dist += calculateDistance(targetRoute[i-1], targetRoute[i]);
        }
       // document.getElementById('real_distance').textContent = dist.toFixed(1);
        await map.once('idle');
        
        
        
        
const container = document.getElementById("progressBarContainer");
const progressBar = document.getElementById("progressBar");
const progressThumb = document.getElementById("progressThumb");

let isDragging = false;

progressThumb.addEventListener("mousedown", (e) => {
  isDragging = true;
  isPaused = true;
  e.preventDefault();
  cancelAnimationFrame(animationFrameId);

  // Zoom out to fit full route
  map.fitBounds(turf.bbox(path), { padding: 50, duration: 500 });
  zoomedOutForDrag = true;
});



document.addEventListener("mousemove", (e) => {
  if (!isDragging) return;

  const rect = container.getBoundingClientRect();
  const offsetX = Math.max(0, Math.min(e.clientX - rect.left, rect.width));
  const percent = offsetX / rect.width;

  progressBar.style.width = percent * 100 + "%";
  progressThumb.style.left = percent * 100 + "%";

  animationProgress = percent;

  const coord = turf.along(path, pathDistance * animationProgress).geometry.coordinates;
  marker.setLngLat([coord[0], coord[1]]);
});



        
document.addEventListener("touchmove", (e) => {
  if (!isDragging) return;

  const touch = e.touches[0];
  const rect = container.getBoundingClientRect();
  const offsetX = Math.max(0, Math.min(touch.clientX - rect.left, rect.width));
  const percent = offsetX / rect.width;

  progressBar.style.width = percent * 100 + "%";
  progressThumb.style.left = percent * 100 + "%";

  animationProgress = percent;

  const coord = turf.along(path, pathDistance * animationProgress).geometry.coordinates;
  marker.setLngLat([coord[0], coord[1]]);
});

        
document.addEventListener("mouseup", () => {
  if (isDragging) {
    isDragging = false;
isPaused = false;
    const coord = turf.along(path, pathDistance * animationProgress).geometry.coordinates;
    d_startPoint = coord;
    d_endPoint = coord;
    distance = pathDistance * animationProgress;

    if (zoomedOutForDrag) {
      map.flyTo({
        zoom: originalZoom,
        center: coord,
        bearing: previousBearing,
        speed: 1.2,
        essential: true
      });
      zoomedOutForDrag = false;
    }

    cancelAnimationFrame(animationFrameId);
    animationFrameId = requestAnimationFrame(frame);
  }
});

        
        
document.addEventListener("touchend", () => {
  if (isDragging) {
    isDragging = false;
isPaused = false;
    const coord = turf.along(path, pathDistance * animationProgress).geometry.coordinates;
    d_startPoint = coord;
    d_endPoint = coord;
    distance = pathDistance * animationProgress;

    if (zoomedOutForDrag) {
      map.flyTo({
        zoom: originalZoom,
        center: coord,
        bearing: previousBearing,
        speed: 1.2,
        essential: true
      });
      zoomedOutForDrag = false;
    }

    cancelAnimationFrame(animationFrameId);
    animationFrameId = requestAnimationFrame(frame);
  }
});





progressThumb.addEventListener("touchstart", (e) => {
  isDragging = true;
  isPaused = true;
  e.preventDefault();
  cancelAnimationFrame(animationFrameId);

  map.fitBounds(turf.bbox(path), { padding: 50, duration: 500 });
  zoomedOutForDrag = true;
});




        
        
container.addEventListener("click", (e) => {
  const rect = container.getBoundingClientRect();
  const clickX = e.clientX - rect.left;
  const percentage = clickX / rect.width;

  animationProgress = percentage;
  distance = 0; // ✅ reset walked distance
  d_startPoint = turf.along(path, pathDistance * animationProgress).geometry.coordinates; // ✅ reset tracking
  cancelAnimationFrame(animationFrameId);
  animationFrameId = requestAnimationFrame(frame);
});


        
        const numberInput = document.getElementById("duration");
        
        let duration = parseInt(numberInput.value);
        let cameraAltitude = 0;
        let zoom = 12;
        let map_style = 'mapbox://styles/duodt/cmcdf2oxs04jb01smggfs63ps2';
        let animationFrameId;
const path = turf.lineString(targetRoute);
const pathDistance = turf.lineDistance(path); // in km


        // --- variable speed depending on distance ---
const framesPerSecond = 30;

function getSpeedForDistance(km) {
  if (km <= 5) return 350;   
  if (km <= 15) return 500;  
  return 1200;                
}

let speedKmPerHour = getSpeedForDistance(pathDistance);
let metersPerFrame = (speedKmPerHour * 1000) / (60 * 60 * framesPerSecond);
let stepSize = metersPerFrame / (pathDistance * 1000); // increment of animationProgress

        
        let startPoint = targetRoute[0];
        let previousPoint = targetRoute[0];
        let previousBearing = initBearing;
        let currentIndex = 0;
        let bearing = initBearing;
        let start = 30;
        
        let d_startPoint = targetRoute[0];
        let d_endPoint = targetRoute[0];
        let distance = 0.0;
        let animating = true;
        let animateStarted = false;


        const distanceSpan = document.getElementById("length");
        
         setTimeout(() => {
            animationFrameId = window.requestAnimationFrame(frame);
             animateStarted = true;
         }, 1000);
        
        
function frame() {
    if (isPaused) return;
    
  // Move forward by fixed step
  animationProgress += stepSize;
  if (animationProgress > 1) animationProgress = 1;

  // Update UI bar
  if (!isDragging) {
    const percent = Math.min(animationProgress * 100, 100);
    progressBar.style.width = percent + "%";
    progressThumb.style.left = percent + "%";
  }

  // Where we are
  const alongPath = turf.along(path, pathDistance * animationProgress).geometry.coordinates;
  const lngLat = { lng: alongPath[0], lat: alongPath[1] };
  d_endPoint = [lngLat.lng, lngLat.lat];

  // Smooth bearing
  const currentPoint = [lngLat.lng, lngLat.lat];
  if (!lastCameraUpdatePoint || calculateDistance(lastCameraUpdatePoint, currentPoint) > bearingUpdateMinDistance) {
    const rawBearing = calculateBearing(previousPoint, currentPoint);
    previousBearing = smoothBearing(previousBearing, rawBearing, 0.005); // or 0.005
    lastCameraUpdatePoint = currentPoint;
  }
  const interpolatedBearing = previousBearing;
  previousPoint = currentPoint;

  // Distance (relative only)
if (!isDragging) {
  distance = pathDistance * animationProgress; // km travelled so far
}


  // Zoom logic (optional)
  zoom = 15; // ✅ LOCK zoom

  // Camera movement
  cameraAltitude = getAltitudeFromZoom(zoom, lngLat.lat);
  const position = computeCameraPosition(10, interpolatedBearing, lngLat, cameraAltitude);

  const camera = map.getFreeCameraOptions();
const cameraPosition = computeCameraPosition(45, interpolatedBearing, lngLat, cameraAltitude);

camera.position = mapboxgl.MercatorCoordinate.fromLngLat(cameraPosition, cameraAltitude);
camera.bearing = interpolatedBearing;
camera.lookAtPoint(lngLat); // let this control pitch
map.setFreeCameraOptions(camera);


  // Marker and elevation
  const elevation = Math.floor(map.queryTerrainElevation(lngLat, { exaggerated: false }));
  //$("#altitude").text(elevation);
  marker.setLngLat(lngLat);

  // Route paint progress
  map.setPaintProperty('route', 'line-gradient', [
    'step',
    ['line-progress'],
    '#51d47a',
    animationProgress,
    '#2c88ff'
  ]);

if (animationProgress >= 1) {
  setTimeout(() => {
    animationProgress = 0;
    distance = 0;
    previousBearing = initBearing;
    previousPoint = targetRoute[0];
    d_startPoint = targetRoute[0];
    d_endPoint = targetRoute[0];
    lastCameraUpdatePoint = null;
    animationFrameId = requestAnimationFrame(frame);
  }, 2000);
} else {
  animationFrameId = requestAnimationFrame(frame);
}
    
    
    
    const lengthEl = document.getElementById("length");
const altEl = document.getElementById("altitude");

// Calculate current values
const distanceMeters = distance * 1000;
const elevationMeters = Math.floor(map.queryTerrainElevation(lngLat, { exaggerated: false }));

// Store raw values
lengthEl.dataset.meters = distanceMeters.toFixed(1);
altEl.dataset.meters = elevationMeters;

// Update display using preferred units
applyUnitSystem(unitSystem);

// Update marker
marker.setLngLat(lngLat);


}


        document.getElementById('duration').addEventListener('input', function() {
            if(this.value > 50) this.value = 50;
            duration = parseInt(this.value);
            numberInput.value = parseInt(this.value);
            init();
        });

        document.getElementById("decrement").addEventListener("click", () => {
            if(numberInput.value < 6) numberInput.value = 6;
            numberInput.value = parseInt(numberInput.value) - 1;
            duration = numberInput.value;
            init();
        });

        document.getElementById("increment").addEventListener("click", () => {
            if(numberInput.value > 49) numberInput.value = 49;
            numberInput.value = parseInt(numberInput.value) + 1;
            duration = numberInput.value;
            init();
            
        });

        document.getElementById('btn_slow_1').addEventListener('click', function() {
            numberInput.value = 50;
            duration = 50;
            init();
        });
        document.getElementById('btn_slow_2').addEventListener('click', function() {
            numberInput.value = 40;
            duration = 40;
            init();
        });
        document.getElementById('btn_average').addEventListener('click', function() {
            numberInput.value = 30;
            duration = 30;
            init();
        });
        document.getElementById('btn_fast_1').addEventListener('click', function() {
            numberInput.value = 20;
            duration = 20;
            init();
        });
        document.getElementById('btn_fast_2').addEventListener('click', function() {
            numberInput.value = 10;
            duration = 10;
            init();
        });
        const btn_pause = document.getElementById('btn_pause');
        
   btn_pause.addEventListener('click', () => {
  if (isPaused) {
    // Resume
    isPaused = false;
    btn_pause.classList.remove('fa-play');
    btn_pause.classList.add('fa-pause');
    animationFrameId = requestAnimationFrame(frame);
  } else {
    // Pause
    isPaused = true;
    btn_pause.classList.remove('fa-pause');
    btn_pause.classList.add('fa-play');
    cancelAnimationFrame(animationFrameId);
  }
});


        
        map.on("click", () => {
  const panel = document.getElementById("controlPanel");
  panel.classList.remove("hidden");
  scheduleFadeOut(); // restart auto-hide
});
        
        if (<?php echo ($_GET['Embed']==7 ? 'true' : 'false'); ?>) {
  document.addEventListener("mousemove", () => {
    const panel = document.getElementById("controlPanel");
    panel.classList.remove("hidden");
    scheduleFadeOut(); // restart fade timer
  });
} else {
  document.addEventListener("click", () => {
    const panel = document.getElementById("controlPanel");
    if (panel.classList.contains("hidden")) {
      panel.classList.remove("hidden");
    }
    scheduleFadeOut(); // restart fade timer
  });
}

        
        document.getElementById('satellite_map').addEventListener('click', function() {
            if (map_style == 'mapbox://styles/mapbox/outdoors-v12' && animateStarted) {
                map_style = 'mapbox://styles/mapbox/satellite-streets-v12';
                
                changeStyle(map_style);
                
                
            }
            
        });
        
        document.getElementById('outdoor_map').addEventListener('click', function() {
            if (map_style == 'mapbox://styles/mapbox/satellite-streets-v12' && animateStarted) {
                map_style = 'mapbox://styles/mapbox/outdoors-v12';

                changeStyle(map_style);
               
            }
        });
        
        function changeStyle(newStyle) {
            window.cancelAnimationFrame(animationFrameId);
            animateStarted = false;
            
            map.setTerrain(null);
           
            if (animationFrameId) {
                start = 0.0;
                currentIndex = 1;
                distance = 0.0;
//                zoom = 12;
                startPoint = targetRoute[0];
                animationFrameId = null;
                d_startPoint = targetRoute[0];
                d_endPoint = targetRoute[0];
            }
            
            const layers = map.getStyle().layers;
            
           
            layers.forEach((layer) => {
                
                if (layer.source === 'route') {
                     map.removeLayer(layer.id);
                    
                }
                
            });
            
            if (map.getSource('route')) {
                map.removeSource('route');
            }
            
            if (map.getSource('mapbox-dem')) {
                map.removeSource('mapbox-dem');   
            }
            
            map.setStyle(newStyle);
            
            map.on('style.load', function() {
                addRouteLayer();
            });

            setTimeout(() => {
                
                startAnimation();
                animateStarted = true;
            }, 2000);
        }

        function startAnimation() {
            
            animationFrameId = window.requestAnimationFrame(frame);
        }
        
        function init() {
            start = 0.0;
            currentIndex = 0;
            distance = 0.0;
            startPoint = targetRoute[0];
            d_startPoint = targetRoute[0];
            d_endPoint = targetRoute[0];
        }
        

    })();

    
    
    let hideTimeout;

// Fade out after 2 seconds
function scheduleFadeOut() {
  clearTimeout(hideTimeout);
  hideTimeout = setTimeout(() => {
    document.getElementById("controlPanel").classList.add("hidden");
  }, 3500);
}

// Show on tap
document.addEventListener("click", () => {
  const panel = document.getElementById("controlPanel");
  if (panel.classList.contains("hidden")) {
    panel.classList.remove("hidden");
  }
  scheduleFadeOut(); // restart fade timer
});

// Start initial fade timer on load
scheduleFadeOut();

    
</script>
    
    
    </body>
</html>

<!--**********************************
    Scripts
***********************************-->
<script src="assets/js/jquery.js"></script>
<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/dz.carousel.js"></script><!-- Swiper -->
<script src="assets/vendor/swiper/swiper-bundle.min.js"></script><!-- Swiper -->
<script src="assets/vendor/bootstrap-touchspin/dist/jquery.bootstrap-touchspin.min.js"></script><!-- Swiper -->
<script src="assets/js/settings.js"></script>
<script src="assets/js/custom.js"></script>
<script>
    $(".stepper").TouchSpin();
</script>


<script>
function applyUnitSystem(unit) {
  const lengthEl = document.getElementById("length");
  const altEl = document.getElementById("altitude");

  const distMeters = parseFloat(lengthEl.dataset.meters || 0);
  const elevMeters = parseFloat(altEl.dataset.meters || 0);

  console.log("unit:", unit);
  console.log("distMeters:", distMeters);
  console.log("elevMeters:", elevMeters);

  if (unit === "Imperial") {
    console.log("Converting to mi/ft");
    lengthEl.textContent = (distMeters / 1609.34).toFixed(2);
    altEl.textContent = Math.round(elevMeters * 3.28084);
    document.getElementById("unitDistance").textContent = "mi";
    document.getElementById("unitElevation").textContent = "ft";
  } else {
    console.log("Converting to km/m");
    lengthEl.textContent = (distMeters / 1000).toFixed(2);
    altEl.textContent = Math.round(elevMeters);
    document.getElementById("unitDistance").textContent = "km";
    document.getElementById("unitElevation").textContent = "m";
  }
}

    
    
    
document.addEventListener("DOMContentLoaded", () => {
  // Ensure initial render is correct
  applyUnitSystem(unitSystem);
});
    
</script>

