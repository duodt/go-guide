<?php ob_start();
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
require_once __DIR__ . '/includes/config.php';

$user_token=$_COOKIE['tkn'];

if($user_token==''){header("location:login.php");}


$result402=mysqli_query($db, "SELECT * FROM session_tokens where session_token='$user_token'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result402);										 
$user_logged_in =$row ['user_id']; 


$result302=mysqli_query($db, "SELECT * FROM users where id='$user_logged_in'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result302);										 
$first_name =$row ['first_name'];  
$last_name =$row ['last_name']; 
$picture =$row ['picture'];
$email =$row ['email'];
$mobile =$row ['mobile'];
$password =$row ['password'];
$hometown =$row ['hometown'];
$dob =$row ['dob'];
$gender =$row ['gender'];
$referred_code =$row ['referred_code'];
$profile_pic_approved=$row['profile_pic_approved'];
if($picture==''){$picture='https://local-tourist.co.uk/app2/assets/images/avatar/avatar.jpg';} else {
if($profile_pic_approved==0){$picture='https://local-tourist.co.uk/app2/assets/images/avatar/avatar.jpg';} }


$result302 = mysqli_query($db, "SELECT * FROM user_profile_pics WHERE user_id='$user_logged_in' and image_deleted is null ORDER BY id DESC") or die('Error' . mysqli_error());     
$row = mysqli_fetch_array($result302);										 
$picture = $row['file_url'];
$approved = $row ['approved'];

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Create Walking Route</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
   <link
  rel="stylesheet"
  href="https://api.mapbox.com/mapbox-gl-js/plugins/mapbox-gl-geocoder/v4.7.2/mapbox-gl-geocoder.css"
/>
<script src="https://api.mapbox.com/mapbox-gl-js/plugins/mapbox-gl-geocoder/v4.7.2/mapbox-gl-geocoder.min.js"></script>
  
    
    
    <script>
  // Prevent any accidental form submission or focus-triggered navigation
  window.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('button').forEach(btn => {
      if (!btn.hasAttribute('type')) {
        btn.setAttribute('type', 'button');
      }
    });

    document.addEventListener("submit", function(e) {
      e.preventDefault();
      console.log("Blocked form submission");
    });

    window.history.replaceState({}, document.title, window.location.href);
  });
</script>

    
    <style>
    body, html { margin: 0; padding: 0; height: 100%; font-family: 'Segoe UI', sans-serif; }
    #map { position: absolute; top: 0; bottom: 0; width: 100%; z-index: 1; }

.floating-controls {
  position: fixed;
  bottom: 0;
  left: 50%;
  transform: translateX(-50%);
  width: 100%;
  max-width: 100vw;
  overflow-x: auto;
  white-space: nowrap;
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 10px;
  background: rgba(255, 255, 255, 0.95);
  padding: 12px 18px;
  box-shadow: 0 6px 16px rgba(0, 0, 0, 0.2);
  z-index: 5;
  height: auto;
  -webkit-overflow-scrolling: touch;
    padding-bottom:30px;
}


    .floating-controls button {
  white-space: nowrap;
  flex: 0 0 auto;
  background: white;
  color: black;
  border: 1px solid black;
  padding: 10px 14px;
  border-radius: 10px;
  font-size: 15px;
  font-weight: 500;
  cursor: pointer;
  transition: background 0.2s;
  height: 50px;
}


    .floating-controls button:hover {
      background: #f2f2f2;
    }

      .floating-controls::-webkit-scrollbar {
  display: none;
}
.floating-controls {
  -ms-overflow-style: none;  /* IE/Edge */
  scrollbar-width: none;     /* Firefox */
}
      
    .map-buttons {
      position: absolute;
      top: 15px;
      right: 15px;
      display: flex;
      flex-direction: column;
      gap: 10px;
      z-index: 5;
    }

    .map-buttons button {
      width: 44px;
      height: 44px;
      border-radius: 50%;
      background: white;
      color: black;
      border: 0px;
      font-size: 18px;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      box-shadow: 0 2px 6px rgba(0,0,0,0.2);
      transition: background 0.2s;
    }

    .map-buttons button:hover {
      background: #f0f0f0;
    }

    .modal {
      position: fixed;
      top: 0;
      left: 0;
      width: 90vw;
      height: 100vh;
      background: linear-gradient(to bottom right, #000000ee, #222222ee);
      color: white;
      display: flex;
      align-items: center;
      justify-content: center;
      flex-direction: column;
      padding: 30px 20px;
      z-index: 9999;
      text-align: center;
      animation: fadeIn 0.4s ease-in-out;
    }

    .modal-content {
      max-width: 90%;
    }

    .modal h2 {
      font-size: 28px;
      margin-bottom: 20px;
    }

    .modal p {
      font-size: 16px;
      line-height: 1.5;
      margin-bottom: 20px;
    }

    .modal ul {
      list-style: none;
      padding: 0;
      margin-bottom: 20px;
      font-size: 15px;
      text-align: left;
    }

    .modal ul li {
      margin: 10px 0;
      padding-left: 18px;
      position: relative;
    }

    .modal ul li::before {
      content: "\f00c";
      font-family: "Font Awesome 6 Free";
      font-weight: 900;
      position: absolute;
      left: 0;
    }

    .modal img {
      max-width: 100%;
      border-radius: 12px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.5);
      margin-bottom: 20px;
    }

    .modal button {
      padding: 12px 24px;
      border: none;
      background: white;
      color: black;
      border-radius: 8px;
      font-size: 16px;
      font-weight: bold;
      cursor: pointer;
    }

    @keyframes fadeIn {
      from { opacity: 0; }
      to { opacity: 1; }
    }
      .floating-controls button.active {
  background: black;
  color: white;
  border-color: black;
}
.toast-show {
  display: block !important;
  animation: fadeOut 3s forwards;
}

@keyframes fadeOut {
  0% { opacity: 1; }
  80% { opacity: 1; }
  100% { opacity: 0; display: none; }
} 
@keyframes bounceHelper {
  0%, 100% { transform: translateX(-50%) translateY(0); }
  25%      { transform: translateX(-50%) translateY(-10px); }
  50%      { transform: translateX(-50%) translateY(0); }
  75%      { transform: translateX(-50%) translateY(-6px); }
}

.bounce {
  animation: bounceHelper 0.8s ease-in-out;
}
      
.map-buttons button.active {
  background: black;
  color: white;
}
   
      
/* Base setup */
body {
  margin: 0;
  font-family: system-ui, sans-serif;
  height: 100vh;
  overflow: hidden;
  position: relative;
}

/* Map container */
#map {
  position: absolute;
  top: 0; left: 0; right: 0; bottom: 0;
  width: 100%;
  height: 100%;
}

/* Top UI */
.top-ui {
  position: absolute;
  top: 16px;
  left: 16px;
  right: 16px;
  z-index: 10;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.search-bar {
  display: flex;
  align-items: center;
  background: white;
  border-radius: 28px;
  padding: 8px 12px;
 
}

.menu-icon {
  font-size: 20px;
  margin-right: 10px;
}

.search-bar input {
  border: none;
  outline: none;
  flex: 1;
  font-size: 16px;
}

.activity-pill {
  background: white;
  padding: 8px 16px;
  border-radius: 28px;
  font-size: 14px;
  box-shadow: 0 2px 5px rgba(0,0,0,0.15);
}

/* FABs (floating action buttons) */
.fab {
  width: 56px;
  height: 56px;
  border-radius: 50%;
  background: white;
  border: none;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.25);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0;
  z-index: 10;
font-size:18px;
}

.fab img {
  width: 24px;
  height: 24px;
}

/* Blue FAB */
.fab-blue {
  position: absolute;
  bottom: 24px;
  left: 50%;
  transform: translateX(40px);
    width:40px;
    height:40px;
}

.fab-blue img {
  filter: brightness(0) invert(1);
}

/* Bottom center FABs */
.fab-left {
  position: absolute;
  bottom: 24px;
  left: 24px;
}

.fab-middle {
  position: absolute;
  bottom: 24px;
  left: 50%;
  transform: translateX(-28px);
}

/* Bottom right stack */
.fab-right-stack {
  position: absolute;
  bottom: 24px;
  right: 24px;
  display: flex;
  flex-direction: column-reverse;
  gap: 12px;
}
        
.fab.active {
  background-color: #007aff;
  color: white;
}
    
        
        .mapboxgl-ctrl-top-right {display: none;}     
        

 
        .mapboxgl-ctrl-geocoder, .mapboxgl-ctrl-geocoder .suggestions{
            box-shadow: none;
        }   
        
.search-bar-wrapper {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}

.geocoder-holder {
  flex: 1;
  background: white;
  border-radius: 28px;
  padding: 6px 12px;
  box-shadow: 0 2px 5px rgba(0,0,0,0.15);
  display: flex;
  align-items: center;
}

.geocoder-container {
  flex: 1;
}

.top-btn {
  background: white;
  border: none;
  font-size: 18px;
  color: black;
  width: 44px;
  height: 44px;
  border-radius: 50%;
  box-shadow: 0 2px 5px rgba(0,0,0,0.1);
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}
/* Geocoder container stretches */
.geocoder-container .mapboxgl-ctrl-geocoder {
  width: 100% !important;
  min-width: 0 !important;
  flex-grow: 1 !important;
  flex-shrink: 1 !important;
  flex-basis: 0 !important;
  display: flex;
}

/* Input inside actually stretches */
.mapboxgl-ctrl-geocoder--input {
  width: 100% !important;
  padding: 6px 40px !important;
  font-size: 16px !important;
  min-width: 0 !important;
  flex: 1 !important;
}

</style>
</head>
<body>
 
    
    
    
    <!-- MAP (already working on your end) -->
  <div id="map"></div>

<div class="top-ui">
  <div class="search-bar-wrapper">
    <button class="top-btn" onclick="confirmBack()">
      <i class="fa-light fa-chevron-left"></i>
    </button>

    <div class="geocoder-holder">
      <div id="geocoder" class="geocoder-container"></div>
    </div>

    <button class="top-btn" id="saveButton" style="display: none;" onclick="document.getElementById('saveModal').style.display='flex'">
  <i class="fa-light fa-floppy-disk"></i>
</button>
  </div>
</div>



  <!-- Bottom center cluster -->
  <div class="bottom-bar">
    <button type='button' class="fab fab-left" onclick="undoWaypoint()" ><i class='fa-light fa-trash-undo'></i></button>
    
      
      <button type="button" onclick="toggleManualEdit()" class="fab fab-middle" id="manualToggle">
  <i class='fa-light fa-pencil'></i>
</button>

      
      
    <button type='button' class="fab fab-blue" onclick="toggleTerrain()" id="toggleTerrainBtn"><i class='fa-light fa-mountain'></i></button>
  </div>

  <!-- Bottom right vertical stack -->
  <div class="fab-right-stack">
    <button type='button' class="fab"  onclick="toggleMapStyle()"><i class='fa-light fa-map'></i></button>
    <button type='button' class="fab" onclick="flyToMyLocation()"><i class='fa-light fa-location-arrow'></i></button>

  </div>

    
    <div id="toast" style="position:fixed; bottom:100px; margin-left:20px; margin-right:20px;background:#333; color:white; padding:12px 20px; border-radius:8px; display:none; font-size:14px; z-index:9999;">
  We've adjusted the end point to a nearby walkable path.
</div>
    
 


    
   

<div id="welcomeModal" class="modal">
    <div class="modal-content">
        <h4 style="font-size:20px;font-weight:normal">Loading</h4>
        <i class='fa fa-spinner fa-spin fa-3x'></i>
    </div>
  </div>

  <div id="manualModal" class="modal" style="display:none;">
    <div class="modal-content">
      <h2>Manual Mode</h2>
      <img src="images/manual.png"  style="width:200px" alt="Auto mode">
      <p>Tap on the map to add each point. Great for drawing custom routes step by step.</p>
      <button type='button' onclick="document.getElementById('manualModal').style.display='none'; startManualRoute();"  style="width:100%">Start </button>
    </div>
  </div>

  <div id="autoModal" class="modal" style="display:none;">
    <div class="modal-content">
      <h2>Auto Mode</h2>
      <img src="images/auto.png"  style="width:200px" alt="Auto mode">
      <p>Tap once to start, then again to finish. We’ll generate the walking route between them automatically.</p>
      <button onclick="document.getElementById('autoModal').style.display='none'; startAutoRoute();"  style="width:100%">Start</button>
    </div>
  </div>

  <script src="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.js"></script>
  <script>
    mapboxgl.accessToken = '<?= MAPBOX_TOKEN ?>';
const map = new mapboxgl.Map({
  container: 'map',
  style: 'mapbox://styles/mapbox/streets-v11',
  center: [-2.95, 54.45],
  zoom: 12,
  pitch: 0,
  maxPitch: 85
});


      const geocoder = new MapboxGeocoder({
  accessToken: mapboxgl.accessToken,
  mapboxgl: mapboxgl,
  placeholder: "Search for a place...",
  countries: 'gb', // Limit to UK only
  marker: false,
  zoom: 14
});

document.getElementById('geocoder').appendChild(geocoder.onAdd(map));

let searchResultMarker = null;

geocoder.on('result', e => {
  const coords = e.result.center;

  // Fly to location
  map.flyTo({ center: coords, zoom: 16 });

  // Remove previous marker
  if (searchResultMarker) {
    searchResultMarker.remove();
  }

  // Add new marker
  searchResultMarker = new mapboxgl.Marker({ color: '#007aff' })
    .setLngLat(coords)
    .addTo(map);
});

      
      const geolocate = new mapboxgl.GeolocateControl({
  positionOptions: {
    enableHighAccuracy: true
  },
  trackUserLocation: true,
  showUserHeading: true
});
map.addControl(geolocate, 'top-right');

      
      
      
      map.on('load', () => {
  geolocate.trigger(); // Automatically fly to user's location and show puck
});

      
      let currentStyle = 'outdoors';
      
    let mode = null;
    let waypoints = [];
    let routeLine = null;
    let markers = [];
    let segmentIds = [];
      let isLoopedBack = false;
let loopReturnCoords = [];
const segmentData = {};
      
map.on('click', (e) => {
 

  const { lng, lat } = e.lngLat;

  if (mode === 'manual') {
    addWaypoint(lng, lat);
  } else if (mode === 'auto') {
    if (waypoints.length === 0) {
      addWaypoint(lng, lat);
    } else if (waypoints.length === 1) {
      // WAIT until snapped before calling getWalkingRoute
      snapToPath([lng, lat]).then(snapped => {
        if (!snapped) {
          alert("There's no road or path there");
          return;
        }

        createMarker(snapped);
        waypoints.push(snapped);
        getWalkingRoute();
      });
    }
  }
});


      
      
      function toggleMapStyle() {
  if (currentStyle === 'outdoors') {
    map.setStyle('mapbox://styles/mapbox/satellite-streets-v12');
    currentStyle = 'satellite';
  } else {
    map.setStyle('mapbox://styles/mapbox/outdoors-v11');
    currentStyle = 'outdoors';
  }

  map.once('style.load', () => {
    // Re-add main route
    if (waypoints.length > 1) {
      map.addSource('route', {
        type: 'geojson',
        data: {
          type: 'Feature',
          geometry: { type: 'LineString', coordinates: waypoints }
        }
      });

      map.addLayer({
        id: 'route',
        type: 'line',
        source: 'route',
        layout: { 'line-cap': 'round', 'line-join': 'round' },
        paint: { 'line-color': '#007aff', 'line-width': 4 }
      });
    }

    // Re-add loop back
    if (isLoopedBack && loopReturnCoords.length > 1) {
      map.addSource('route-return', {
        type: 'geojson',
        data: {
          type: 'Feature',
          geometry: { type: 'LineString', coordinates: loopReturnCoords }
        }
      });

      map.addLayer({
        id: 'route-return',
        type: 'line',
        source: 'route-return',
        layout: { 'line-cap': 'round', 'line-join': 'round' },
        paint: {
          'line-color': '#888',
          'line-width': 4,
          'line-dasharray': [2, 2]
        }
      });
    }

    // Re-add manual segments
    segmentIds.forEach(id => {
      const coords = segmentData[id];
      if (coords && coords.length > 1) {
        map.addSource(id, {
          type: 'geojson',
          data: {
            type: 'Feature',
            geometry: {
              type: 'LineString',
              coordinates: coords
            }
          }
        });

        map.addLayer({
          id,
          type: 'line',
          source: id,
          layout: { 'line-cap': 'round', 'line-join': 'round' },
          paint: { 'line-color': '#007aff', 'line-width': 4 }
        });
      }
    });
  });
}

      

    function showManualModal() {
      document.getElementById('manualModal').style.display = 'flex';
    }

    function showAutoModal() {
      document.getElementById('autoModal').style.display = 'flex';
    }

function startManualRoute() {
    mode = "manual";
  removeAutoRoute();
  clearRoute();
    
    // Highlight the pencil (fab-middle) and unhighlight others
  document.querySelectorAll('.fab').forEach(btn => btn.classList.remove('active'));
  document.querySelector('.fab-middle').classList.add('active');
  
}

      
      
let manualEditEnabled = false;

function toggleManualEdit() {
  const btn = document.getElementById('manualToggle');

  if (!manualEditEnabled) {
    // Enable manual mode
    removeAutoRoute(); // clear auto mode but keep drawn segments
    mode = "manual";
    btn.classList.add('active');
  } else {
    // Disable manual mode (but keep route)
    mode = null;
    btn.classList.remove('active');
  }

  manualEditEnabled = !manualEditEnabled;
}

      
      
function startAutoRoute() {
  removeAutoRoute();
  clearRoute();
  mode = 'auto';
  highlightModeButton('auto');
  
document.getElementById('startHelper').style.display = 'none';
}
      
      
function removeAutoRoute() {
  try {
    if (map.getLayer('route')) {
      map.removeLayer('route');
    }
    if (map.getSource('route')) {
      map.removeSource('route');
    }
    routeLine = null;
  } catch (e) {
    console.warn("Could not remove auto route:", e);
  }
}


      
      


let terrainEnabled = false;

function toggleTerrain() {
  const btn = document.getElementById('toggleTerrainBtn');

  if (!terrainEnabled) {
    // Add DEM source if not already present
    if (!map.getSource('mapbox-dem')) {
      map.addSource('mapbox-dem', {
        type: 'raster-dem',
        url: 'mapbox://mapbox.terrain-rgb',
        tileSize: 512,
        maxzoom: 14
      });
    }

    map.setTerrain({ source: 'mapbox-dem', exaggeration: 1.4 });

    // Compute sun position based on time of day
    const now = new Date();
    const hour = now.getHours();
    const azimuth = (hour / 24) * 360; // sun moves across sky
    const altitude = 45; // fixed moderate height

    // Add sky layer for better 3D effect
    if (!map.getLayer('sky')) {
      map.addLayer({
        id: 'sky',
        type: 'sky',
        paint: {
          'sky-type': 'atmosphere',
          'sky-atmosphere-sun': [azimuth, altitude],
          'sky-atmosphere-sun-intensity': 20,
          'sky-atmosphere-color': '#87ceeb'
        }
      });
    }

    // Tilt the map to show terrain
    map.easeTo({ pitch: 60, bearing: 0, duration: 1000 });

    btn.classList.add('active');
    terrainEnabled = true;
  } else {
    // Disable terrain and reset pitch
    map.setTerrain(null);
    if (map.getLayer('sky')) map.removeLayer('sky');
    map.easeTo({ pitch: 0, bearing: 0, duration: 800 });

    btn.classList.remove('active');
    terrainEnabled = false;
  }
}

      
      



function getSegmentRoute(start, end) {
  const id = `segment-${Date.now()}`;
  segmentIds.push(id); // Track this segment so we can undo it

  const url = `https://api.mapbox.com/directions/v5/mapbox/walking/${start[0]},${start[1]};${end[0]},${end[1]}?geometries=geojson&access_token=${mapboxgl.accessToken}`;

  fetch(url)
    .then(res => res.json())
    .then(data => {
      const route = data.routes[0].geometry.coordinates;
segmentData[id] = route;
      
      map.addSource(id, {
        type: 'geojson',
        data: {
          type: 'Feature',
          geometry: {
            type: 'LineString',
            coordinates: route
          }
        }
      });

      map.addLayer({
        id: id,
        type: 'line',
        source: id,
        layout: { 'line-cap': 'round', 'line-join': 'round' },
        paint: { 'line-color': '#007aff', 'line-width': 4 }
      });
    });
}
      
      
      
function updateSaveButtonVisibility() {
  const saveButton = document.getElementById('saveButton');
  if (waypoints.length >= 2) {
    saveButton.style.display = 'flex';
  } else {
    saveButton.style.display = 'none';
  }
}

      
      
      
function addWaypoint(lng, lat) {
  snapToPath([lng, lat]).then(snapped => {
    if (!snapped) {
      alert("There's no road or path there");
      return;
    }

    createMarker(snapped);

   if (waypoints.length > 0) {
  const prev = waypoints[waypoints.length - 1];
  const segmentUrl = `https://api.mapbox.com/directions/v5/mapbox/walking/${prev[0]},${prev[1]};${snapped[0]},${snapped[1]}?geometries=geojson&access_token=${mapboxgl.accessToken}`;

  fetch(segmentUrl)
    .then(res => res.json())
  .then(data => {
  const segment = data.routes[0].geometry.coordinates;

  const id = `segment-${Date.now()}`;
  segmentIds.push(id);
  map.addSource(id, {
    type: 'geojson',
    data: {
      type: 'Feature',
      geometry: { type: 'LineString', coordinates: segment }
    }
  });
  map.addLayer({
    id,
    type: 'line',
    source: id,
    layout: { 'line-cap': 'round', 'line-join': 'round' },
    paint: { 'line-color': '#007aff', 'line-width': 4 }
  });

  // Add to waypoints properly
  if (waypoints.length === 1) {
    waypoints.push(...segment);
  } else {
    const newCoords = segment.slice(1);
    waypoints.push(...newCoords);
  }

  updateStatsBar();
   // ✅ Force it after new points
})
} else {
  // First point: just add it
  waypoints.push(snapped);
  updateStatsBar();
}
      updateStatsBar();
      updateSaveButtonVisibility();
  });
}

      

      
function snapToPath(coord) {
  const offset = 0.0001;
  const url = `https://api.mapbox.com/directions/v5/mapbox/walking/${coord[0]},${coord[1]};${coord[0] + offset},${coord[1] + offset}?access_token=${mapboxgl.accessToken}&geometries=geojson`;

  return fetch(url)
    .then(res => res.json())
    .then(data => {
      if (data && data.waypoints && data.waypoints[0] && data.waypoints[0].location) {
        const snapped = data.waypoints[0].location;
        const dist = getDistance(coord, snapped);

        // Optional: limit snap distance to 75m max
        if (dist > 75) return null;

        // Only notify if the point has moved significantly
        if (dist > 5) {
          showToast("We've snapped your point to a nearby walkable path.");
        }

        return snapped;
      } else {
        return null;
      }
    })
    .catch(() => null);
}

    function drawLine() {
      if (routeLine) {
        map.removeLayer('route');
        map.removeSource('route');
      }
      if (waypoints.length < 2) return;
      map.addSource('route', {
        type: 'geojson',
        data: {
          type: 'Feature',
          geometry: {
            type: 'LineString',
            coordinates: waypoints
          }
        }
      });
      map.addLayer({
        id: 'route',
        type: 'line',
        source: 'route',
        layout: { 'line-cap': 'round', 'line-join': 'round' },
        paint: { 'line-color': '#007aff', 'line-width': 4 }
      });
      routeLine = true;
    }

function getWalkingRoute() {
  const coords = waypoints;
  const url = `https://api.mapbox.com/directions/v5/mapbox/walking/${coords[0][0]},${coords[0][1]};${coords[1][0]},${coords[1][1]}?geometries=geojson&overview=full&access_token=${mapboxgl.accessToken}`;

  fetch(url)
    .then(res => res.json())
    .then(data => {
      if (!data.routes || !data.routes[0] || !data.routes[0].geometry) {
        alert("Could not find a walking route between those points.");
        return;
      }

      const route = data.routes[0].geometry.coordinates;
      console.log("Full route:", route.length, "points");

      const routeStart = route[0];
      const routeEnd = route[route.length - 1];

      const originalStart = coords[0];
      const originalEnd = coords[1];

      const startDist = getDistance(routeStart, originalStart);
      const endDist = getDistance(routeEnd, originalEnd);

      let moved = false;

      if (startDist > 30) {
        const firstMarker = markers[0];
        if (firstMarker) firstMarker.remove();
        createMarker(routeStart);
        markers[0] = markers.pop();
        waypoints[0] = routeStart;
        moved = true;
      }

      if (endDist > 30) {
        const lastMarker = markers[1];
        if (lastMarker) lastMarker.remove();
        createMarker(routeEnd);
        markers[1] = markers.pop();
        waypoints[1] = routeEnd;
        moved = true;
      }

      if (moved) {
  showToast("We've adjusted the start or end point to a walkable location.");
}

// Always overwrite with route — not just 2 points
waypoints = [...route]; // ensure it’s a copy, not a reference


      waypoints = route; // the full list of coordinates
      drawAutoRoute(route);
      updateStatsBar();
      

    })
    .catch(error => {
      console.error("Error fetching route:", error);
      alert("There was a problem getting the walking route.");
    });
}

      
      function createMarker(coord) {
  const el = document.createElement('div');
  el.style.width = '16px';
  el.style.height = '16px';
  el.style.borderRadius = '50%';
  el.style.backgroundColor = 'black';

  const marker = new mapboxgl.Marker(el).setLngLat(coord).addTo(map);
  markers.push(marker);
}

      
      function getDistance(a, b) {
  const R = 6371000; // Earth radius in meters
  const toRad = (x) => x * Math.PI / 180;

  const dLat = toRad(b[1] - a[1]);
  const dLng = toRad(b[0] - a[0]);
  const lat1 = toRad(a[1]);
  const lat2 = toRad(b[1]);

  const x = dLng * Math.cos((lat1 + lat2) / 2);
  const y = dLat;
  return Math.sqrt(x * x + y * y) * R;
}

      
    function drawAutoRoute(coords) {
  if (routeLine) {
    map.removeLayer('route');
    map.removeSource('route');
  }
  map.addSource('route', {
    type: 'geojson',
    data: {
      type: 'Feature',
      geometry: {
        type: 'LineString',
        coordinates: coords
      }
    }
  });
  map.addLayer({
    id: 'route',
    type: 'line',
    source: 'route',
    layout: { 'line-cap': 'round', 'line-join': 'round' },
    paint: { 'line-color': '#007aff', 'line-width': 4 }
  });
  routeLine = true;

  updateStatsBar();
}


  
      
      function clearRoute() {
  waypoints = [];

  // Remove auto-generated route line (if exists)
  if (map.getLayer('route')) {
    map.removeLayer('route');
  }
  if (map.getSource('route')) {
    map.removeSource('route');
  }
  routeLine = null;

  // Remove all custom drawn segments (manual mode)
  if (segmentIds && segmentIds.length > 0) {
    segmentIds.forEach(id => {
      if (map.getLayer(id)) map.removeLayer(id);
      if (map.getSource(id)) map.removeSource(id);
    });
    segmentIds = [];
  }

  // Remove markers
  markers.forEach(m => m.remove());
  markers = [];

  // Remove loop-back line if it exists
  if (map.getLayer('route-return')) map.removeLayer('route-return');
  if (map.getSource('route-return')) map.removeSource('route-return');
  loopReturnCoords = [];
  isLoopedBack = false;
 // document.getElementById('loopButton').textContent = 'Return to Start';

  
  document.getElementById('statsBar').style.display = 'none';
          updateSaveButtonVisibility();
}

      
      

   function saveRoute() {
  if (waypoints.length === 0) {
    alert("No route to save");
    return;
  }

  const distanceKm = getTotalDistance() / 1000;
  document.getElementById('overviewDistance').value = distanceKm.toFixed(2) + ' km';

  showOverlay("Preparing to save...");
  calculateElevationGain(waypoints).then(gain => {
    document.getElementById('overviewElevation').value = Math.round(gain) + ' m';
    document.getElementById('saveModal').style.display = 'flex';
    hideOverlay();
  });
}

      
      
      

function closeSaveForm() {
  document.getElementById('saveModal').style.display = 'none';
}
      
      function getTotalDistance() {
  let total = 0;
  for (let i = 1; i < waypoints.length; i++) {
    total += getDistance(waypoints[i - 1], waypoints[i]);
  }
  return total;
}



      
      
function undoWaypoint() {
  if (mode !== 'manual' || waypoints.length === 0) return;

  // Remove last marker
  const lastMarker = markers.pop();
  if (lastMarker) lastMarker.remove();

  // Remove last segment (line) from map
  const lastSegmentId = segmentIds.pop();
  if (lastSegmentId && map.getLayer(lastSegmentId)) {
    map.removeLayer(lastSegmentId);
  }
  if (lastSegmentId && map.getSource(lastSegmentId)) {
    map.removeSource(lastSegmentId);
  }

  // Set waypoints back to last marker only
  if (markers.length === 0) {
    waypoints = [];
  } else {
    const lastCoord = markers[markers.length - 1].getLngLat();
    waypoints = [[lastCoord.lng, lastCoord.lat]];
  }

  // If route is now too short, remove loop-back line
  if (waypoints.length < 2 && isLoopedBack) {
    if (map.getLayer('route-return')) map.removeLayer('route-return');
    if (map.getSource('route-return')) map.removeSource('route-return');
    loopReturnCoords = [];
    isLoopedBack = false;
    //document.getElementById('loopButton').textContent = 'Return to Start';
  }

  updateStatsBar();
  
}


      
      
      function confirmBack() {
  if (confirm("Are you sure you want to go back? Unsaved changes will be lost.")) {
    window.history.back(); // Or redirect if needed
  }
}
      

 function loopBackRoute() {
  if (!isLoopedBack) {
    if (waypoints.length < 2) {
      alert("You need at least two points to loop back.");
      return;
    }

    // Calculate reverse path
    loopReturnCoords = [...waypoints].slice(0, -1).reverse();

    // Add dashed return line
    map.addSource('route-return', {
      type: 'geojson',
      data: {
        type: 'Feature',
        geometry: { type: 'LineString', coordinates: loopReturnCoords }
      }
    });

    map.addLayer({
      id: 'route-return',
      type: 'line',
      source: 'route-return',
      layout: { 'line-cap': 'round', 'line-join': 'round' },
      paint: {
        'line-color': '#888',
        'line-width': 4,
        'line-dasharray': [2, 2]
      }
    });

    isLoopedBack = true;
    //document.getElementById('loopButton').textContent = 'Remove loop';
  } else {
    // Remove return path
    if (map.getLayer('route-return')) map.removeLayer('route-return');
    if (map.getSource('route-return')) map.removeSource('route-return');
    loopReturnCoords = [];
    isLoopedBack = false;
   // document.getElementById('loopButton').textContent = 'Return to Start';
  }

  updateStatsBar();
  
}

function showToast(message) {
  const toast = document.getElementById('toast');
  toast.textContent = message;
  toast.classList.add('toast-show');

  setTimeout(() => {
    toast.classList.remove('toast-show');
    toast.style.display = 'none';
  }, 5000);
}
    
 
   
        
        function updateStatsBar() {
  
}

        
        
async function calculateElevationGain(coords) {
  const accessToken = mapboxgl.accessToken;
  const elevations = [];

  for (const coord of coords) {
    const url = `https://api.mapbox.com/v4/mapbox.terrain-rgb/${lngLatToTile(coord[0], coord[1], 14).z}/${lngLatToTile(coord[0], coord[1], 14).x}/${lngLatToTile(coord[0], coord[1], 14).y}@2x.pngraw?access_token=${accessToken}`;

    try {
      const res = await fetch(url);
      const blob = await res.blob();
      const imageBitmap = await createImageBitmap(blob);
      const canvas = new OffscreenCanvas(1, 1);
      const ctx = canvas.getContext('2d');
      ctx.drawImage(imageBitmap, 0, 0);
      const imgData = ctx.getImageData(0, 0, 1, 1).data;
      const elevation = -10000 + ((imgData[0] * 256 * 256 + imgData[1] * 256 + imgData[2]) * 0.1);
      elevations.push(elevation);
    } catch (err) {
      elevations.push(0);
    }
  }

  let gain = 0;
  for (let i = 1; i < elevations.length; i++) {
    const diff = elevations[i] - elevations[i - 1];
    if (diff > 1) gain += diff; // Filter small fluctuations
  }

  return gain;
}

        
        
        async function addElevationToWaypoints(coords) {
  const accessToken = mapboxgl.accessToken;
  const waypointsWithElevation = [];

  for (const coord of coords) {
    const [lng, lat] = coord;

    const tile = lngLatToTile(lng, lat, 14);
    const url = `https://api.mapbox.com/v4/mapbox.terrain-rgb/${tile.z}/${tile.x}/${tile.y}@2x.pngraw?access_token=${accessToken}`;

    try {
      const res = await fetch(url);
      const blob = await res.blob();
      const imageBitmap = await createImageBitmap(blob);
      const canvas = new OffscreenCanvas(1, 1);
      const ctx = canvas.getContext('2d');
      ctx.drawImage(imageBitmap, 0, 0);
      const imgData = ctx.getImageData(0, 0, 1, 1).data;
      const elevation = -10000 + ((imgData[0] * 256 * 256 + imgData[1] * 256 + imgData[2]) * 0.1);
      waypointsWithElevation.push([lng, lat, Math.round(elevation)]);
    } catch (e) {
      waypointsWithElevation.push([lng, lat, 0]);
    }
  }

  return waypointsWithElevation;
}

        
        
function lngLatToTile(lng, lat, zoom) {
  const x = Math.floor((lng + 180) / 360 * Math.pow(2, zoom));
  const y = Math.floor((1 - Math.log(Math.tan(lat * Math.PI / 180) + 1 / Math.cos(lat * Math.PI / 180)) / Math.PI) / 2 * Math.pow(2, zoom));
  return { x, y, z: zoom };
}


        
        
function submitRoute() {
  const name = document.getElementById('routeName').value.trim();
  if (!name) {
    alert("Please enter a name for your route.");
    return;
  }

  const userId = getUserId();
  const distance = parseFloat((getTotalDistance() / 1000).toFixed(2));

  showOverlay("Saving route, please wait...");

const fullRoute = isLoopedBack ? [...waypoints, ...loopReturnCoords] : waypoints;

addElevationToWaypoints(fullRoute).then(enrichedWaypoints => {
    calculateElevationGain(enrichedWaypoints).then(gain => {
      fetch('api/save_drawn_route.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          name,
          user_id: userId,
          distance,
          elevation_gain: gain,
          waypoints: enrichedWaypoints
        })
      })
      .then(res => res.text())
      .then(routeId => {
        hideOverlay();
        if (!isNaN(routeId)) {
          window.location.href = 'route.php?ID=' + routeId;
        } else {
          alert("Error saving route: " + routeId);
        }
      })
      .catch(() => {
        hideOverlay();
        alert("Something went wrong while saving your route.");
      });
    });
  });
}

        
function getUserId() {
return <?php echo $user_logged_in ?>; // Replace this with the logged-in user’s ID from session, cookie, or server-side injection
}
        
        
function showOverlay(message = "Loading...") {
  const overlay = document.getElementById('overlay');
  const messageBox = document.getElementById('overlayMessage');
  if (overlay && messageBox) {
    messageBox.textContent = message;
    overlay.style.display = 'flex';
  }
}

function hideOverlay() {
  const overlay = document.getElementById('overlay');
  if (overlay) overlay.style.display = 'none';
}


        
        
let lastBearing = 0;        
let animationMarker = null;
let animationFrame = null;
let trailCoords = [];
const trailSourceId = 'route-trail';
let terrainEnabledDuringPlayback = false;
let originalMarkers = [];

function playRoute() {
  if (!waypoints || waypoints.length < 2) {
    alert("Add at least 2 points to play the route.");
    return;
  }

  // Cancel previous
  if (animationFrame) cancelAnimationFrame(animationFrame);
  if (animationMarker) animationMarker.remove();
  if (map.getLayer(trailSourceId)) map.removeLayer(trailSourceId);
  if (map.getSource(trailSourceId)) map.removeSource(trailSourceId);

  // Hide existing markers
  originalMarkers = [...markers];
  markers.forEach(m => m.remove());
  markers = [];

  // Add terrain + pitch
  if (!map.getSource('mapbox-dem')) {
    map.addSource('mapbox-dem', {
      type: 'raster-dem',
      url: 'mapbox://mapbox.terrain-rgb',
      tileSize: 512,
      maxzoom: 14
    });
  }
  map.setTerrain({ source: 'mapbox-dem', exaggeration: 1.4 });
  map.easeTo({ pitch: 60, bearing: 0, duration: 800 });

 const coords = [...waypoints, ...loopReturnCoords]
  .filter(pt => Array.isArray(pt) && pt.length === 2 && typeof pt[0] === 'number' && typeof pt[1] === 'number');




  if (coords.length < 2) {
    alert("Not enough points yet");
    return;
  }

  const totalDuration = 10000; // 10s
  const startTime = performance.now();

  // Blue dot
  const el = document.createElement('div');
  el.style.width = '16px';
  el.style.height = '16px';
  el.style.borderRadius = '50%';
  el.style.backgroundColor = '#007aff';
  el.style.boxShadow = '0 0 8px #007aff';
  animationMarker = new mapboxgl.Marker(el).setLngLat(coords[0]).addTo(map);

  // Trail
  trailCoords = [coords[0]];
  map.addSource(trailSourceId, {
    type: 'geojson',
    data: {
      type: 'Feature',
      geometry: { type: 'LineString', coordinates: trailCoords }
    }
  });
  map.addLayer({
    id: trailSourceId,
    type: 'line',
    source: trailSourceId,
    layout: { 'line-cap': 'round', 'line-join': 'round' },
    paint: {
      'line-color': '#007aff',
      'line-width': 3,
      'line-opacity': 0.7
    }
  });

  const animate = (now) => {
    const elapsed = now - startTime;
   const t = Math.max(0, Math.min(elapsed / totalDuration, 1));

    const totalSegments = coords.length - 1;
    const segmentFloat = t * totalSegments;
    const idx = Math.floor(segmentFloat);

    if (idx >= coords.length - 1) {
      animationMarker.setLngLat(coords[coords.length - 1]);
      finishAnimation();
      return;
    }

   if (!coords[idx] || !coords[idx + 1]) {
  console.warn("Invalid segment:", idx, coords[idx], coords[idx + 1]);
  finishAnimation();
  return;
}
const p1 = coords[idx];
const p2 = coords[idx + 1];

      
    const pct = segmentFloat - idx;

    const lng = p1[0] + (p2[0] - p1[0]) * pct;
    const lat = p1[1] + (p2[1] - p1[1]) * pct;

  const newLngLat = [lng, lat];
animationMarker.setLngLat(newLngLat);



      
      
      // Calculate bearing in degrees
const deltaLng = p2[0] - p1[0];
const deltaLat = p2[1] - p1[1];
const rawBearing = Math.atan2(deltaLng, deltaLat) * (180 / Math.PI);
const bearing = lastBearing + (rawBearing - lastBearing) * 0.1; // smooth step
lastBearing = bearing;


// Offset camera behind the direction of travel
const behindFactor = 0.001;
const cameraLng = lng - deltaLng * behindFactor;
const cameraLat = lat - deltaLat * behindFactor;

map.easeTo({
  center: [cameraLng, cameraLat],
  duration: 300,
  pitch: 60,
  bearing: bearing,
  easing: t => t,
  essential: true
});



// Camera follows the marker
map.easeTo({
  center: newLngLat,
  pitch: 60,
  bearing: bearing,
  zoom: 15,
  duration: 300,
  easing: t => t,
  essential: true
});



    trailCoords.push([lng, lat]);
    map.getSource(trailSourceId).setData({
      type: 'Feature',
      geometry: { type: 'LineString', coordinates: trailCoords }
    });

    animationFrame = requestAnimationFrame(animate);
  };

  animationFrame = requestAnimationFrame(animate);
}

function finishAnimation() {
  if (animationMarker) animationMarker.remove();
  if (map.getLayer(trailSourceId)) map.removeLayer(trailSourceId);
  if (map.getSource(trailSourceId)) map.removeSource(trailSourceId);
  trailCoords = [];

  // Restore original markers
  originalMarkers.forEach(m => m.addTo(map));
  markers = [...originalMarkers];

  // Reset map pitch and bearing
  map.easeTo({
    pitch: 0,
    bearing: 0,
    duration: 800
  });
}

function flyToMyLocation() {
  if (!navigator.geolocation) {
    alert("Geolocation is not supported by your browser.");
    return;
  }

  navigator.geolocation.getCurrentPosition(
    position => {
      const { latitude, longitude } = position.coords;
      map.flyTo({
        center: [longitude, latitude],
        zoom: 15,
        speed: 1.4,
        curve: 1,
        essential: true
      });
    },
    error => {
      alert("Unable to retrieve your location.");
      console.error(error);
    },
    {
      enableHighAccuracy: true,
      timeout: 10000
    }
  );
}

        
</script>
    
    <div id="statsBar" style="
  position: fixed;
  top: 60px;
  left: 50%;
  transform: translateX(-50%);
  background: white;
  border-radius: 12px;
  padding: 10px 16px;
  font-size: 14px;
  box-shadow: 0 2px 10px rgba(0,0,0,0.2);
  z-index: 10;
  display: none;
  font-weight: 500;
">
  Distance: <span id="distanceText">0.0 km</span> <br>
  Elevation Gain: <span id="elevationText">0 m</span>
</div>

    <div id="saveModal" class="modal" style="display: none;">
  <div class="modal-content">
    <h2>Save Your Route</h2>
    
<br>
    <label for="routeName" style="font-weight: bold; display: block; text-align: left; margin-top: 10px;margin-bottom:5px">Route Name:</label>
    <input type="text" required id="routeName" placeholder="Enter route name" style="height:30px;width: 100%; padding: 10px; font-size: 15px; margin-bottom: 25px; border-radius: 6px; border: none;">
<div style="display:none">
    <label style="font-weight: bold; display: block; text-align: left;margin-bottom:5px">Distance:</label>
    <input type="text" id="overviewDistance" disabled style="width: 100%; padding: 10px;height:30px; font-size: 15px; margin-bottom: 25px; border-radius: 6px; border: none; background: #f0f0f0;">

    <label style="font-weight: bold; display: block; text-align: left;margin-bottom:5px">Elevation Gain:</label>
    <input type="text" id="overviewElevation" disabled style="width: 100%; padding: 10px;height:30px; font-size: 15px; margin-bottom: 25px; border-radius: 6px; border: none; background: #f0f0f0;">
      </div>
      
    <button onclick="submitRoute()" style="padding: 12px 24px; border: none; background: white; color: black; border-radius: 8px; font-size: 16px; font-weight: bold; width: 100%; margin-bottom: 15px;">Save Route</button>

    <button onclick="closeSaveForm()" style="background: none; border: none; color: #ccc; text-decoration: underline;">Cancel</button>
  </div>
</div>


<div id="overlay" style="
  position: fixed;
  top: 0; left: 0;
  width: 100vw; height: 100vh;
  background: rgba(0, 0, 0, 0.7);
  color: white;
  display: none;
  align-items: center;
  justify-content: center;
  z-index: 99999;
  font-size: 20px;
  font-weight: bold;
  text-align: center;
">
  <div id="overlayMessage">Loading...</div>
</div>

    
    
</body>
</html>
