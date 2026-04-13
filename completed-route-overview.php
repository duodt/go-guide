<?php 

require_once __DIR__ . '/includes/config.php';

$conn = goguide_db();
if ($conn->connect_error) {
    http_response_code(500);
    echo "Database connection failed";
    exit;
}


$route_id    = (int)($_GET['id'] ?? 0);
$activity_id = (int)($_GET['activity'] ?? 0);

$isPreview = isset($_GET['preview']) && $_GET['preview'] == 1;

$showBackButton = isset($_GET['options']) && $_GET['options'] == 1;
$user_token = $_COOKIE['tkn'] ?? '';

$user_logged_in = null;
if (!empty($user_token)) {
   $result402 = mysqli_query($conn, "SELECT user_id FROM session_tokens WHERE session_token='$user_token'");
    $row = mysqli_fetch_array($result402);
    if ($row && isset($row['user_id'])) {
        $user_logged_in = $row['user_id'];
    }
}


$result302=mysqli_query($conn, "SELECT * FROM users where id='$user_logged_in'")or die('Error' . mysqli_error());
$row = mysqli_fetch_array($result302);
$first_name =$row ['first_name'];
$last_name =$row ['last_name'];
$picture =$row ['picture'];
$premium = $row ['premium'];
$units = $row ['units'];
if($picture==''){$picture='https://local-tourist.co.uk/app2/assets/images/avatar/avatar.jpg';}
$ID=$_GET['id'];




$routeOwnerName = 'Your';
$isOwnActivity = true;

if ($activity_id) {

    $resOwner = mysqli_query($conn, "
        SELECT u.id, u.first_name
        FROM (
            SELECT user_id FROM user_route_activity WHERE id = $activity_id
            UNION ALL
            SELECT user_id FROM user_freewalk_activity WHERE id = $activity_id
        ) a
        JOIN users u ON u.id = a.user_id
        LIMIT 1
    ");

    if ($rowOwner = mysqli_fetch_assoc($resOwner)) {

        if ((int)$rowOwner['id'] !== (int)$user_logged_in) {
            $isOwnActivity = false;
            $routeOwnerName = explode(' ', trim($rowOwner['first_name']))[0];
        }

    } else {
        // If we can't find the owner, assume NOT yours (safer default)
        $isOwnActivity = false;
    }
}



?>


<script>
console.log("frame?", window.self !== window.top);
console.log("webkit?", !!window.webkit);
console.log("handlers?", !!window.webkit?.messageHandlers);
console.log("openRoute?", !!window.webkit?.messageHandlers?.openRoute);
console.log("routeDownloader?", !!window.webkit?.messageHandlers?.routeDownloader);
</script>

<script>
window.addEventListener("DOMContentLoaded", function () {
  const debug = document.getElementById("debug");
  const lines = [
    "frame? " + (window.self !== window.top),
    "webkit? " + (!!window.webkit),
    "handlers? " + (!!window.webkit?.messageHandlers),
    "openRoute? " + (!!window.webkit?.messageHandlers?.openRoute),
    "routeDownloader? " + (!!window.webkit?.messageHandlers?.routeDownloader),
  ];

  console.log(lines.join(" | "));
  if (debug) debug.innerHTML = lines.join("<br>");
});
</script>
<script>
window.parent.postMessage({ action: "routeOverview" }, "*");
</script>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Route Viewer</title>
  <link href="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.css" rel="stylesheet" />
<script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
 <style>
     html, body {
      padding: 0;
      margin: 0;
      height: 100%;
      font-family: sans-serif;
      background: #fff;
    }
    #map {
      width: 100%;
      height:65vh;
    }
    .info-panel {
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      background: white;
      border-top-left-radius: 20px;
      border-top-right-radius: 20px;
      padding: 16px;
      min-height: 300px;
      box-shadow: 0 -2px 12px rgba(0,0,0,0.1);
      z-index: 10;
    }
    .chart-container {
      width: 100%;
      height: 130px;
      position: relative;
      z-index: 5;
      padding-bottom: 40px;
    }
    canvas#elevationChart {
      pointer-events: auto;
      touch-action: auto;
    }
    .route-name {
      font-weight: bold;
      font-size: 18px;
      margin-bottom: 5px;
    }
    .route-meta {
      font-size: 14px;
      color: #555;
      margin-bottom: 10px;
    }
    .footer-bar {
      position: fixed;
      bottom: 0;
      left: 0;
      right: 0;
      padding: 12px 16px 30px;
      background: white;
      box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
      z-index: 9999;
      
      justify-content: center;
      pointer-events: none;
    }
    .footer-bar button {
      pointer-events: auto;
      width: 100%;
      max-width: 500px;
      padding: 14px;
      font-size: 16px;
      border: none;
      border-radius: 8px;
      background: #333;
      color: white;
    }
   .elevation-tooltip {
  position: fixed;  /* must match JS */
  background: white;
  border-radius: 4px;
  font-size: 12px;
  pointer-events: none;
  display: none;  /* hide initially */
  opacity: 0;
  transition: opacity 0.2s ease;
  z-index: 10000; /* ensure tooltip is above other elements */
}

    .landmark-overlay {
      position: fixed;
      bottom: 0;
      left: 0;
      right: 0;
      background: white;
      border-top-left-radius: 20px;
      border-top-right-radius: 20px;
      box-shadow: 0 -2px 10px rgba(0,0,0,0.15);
      z-index: 10000;
      padding: 16px 16px 50px;
      display: none;
      flex-direction: column;
      align-items: center;
    }
    .landmark-overlay.show {
      display: flex;
    }
    #landmarkImage {
      position: relative;
      width: 90%;
      aspect-ratio: 1 / 1;
      object-fit: cover;
      border-radius: 12px;
      margin-top: 12px;
      background-color: #f0f0f0;
    }
    .pagination-overlay {
      position: absolute;
      bottom: 40px;
      left: 50%;
      transform: translateX(-50%);
      background: white;
      border-radius: 999px;
      display: flex;
      align-items: center;
      padding: 6px 16px;
      box-shadow: 0 2px 6px rgba(0,0,0,0.15);
      font-size: 16px;
      z-index: 10;
    }
    .pagination-overlay button {
      background: none;
      border: none;
      font-size: 18px;
      padding: 6px 10px;
      cursor: pointer;
    }
     #ThreeDButton {
  position: absolute;
  top: 66px;
  right: 20px;
  background: white;
  border: none;
  border-radius: 10px;
  height: 40px;
  box-shadow: 0 1px 4px rgba(0,0,0,0.2);
  z-index: 9999;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
padding:10px;
}
  
     #backButton {
  position: absolute;
  top: 66px;
  left: 20px;
  background: white;
  border: none;
  border-radius: 50%;
  width: 40px;
  height: 40px;
  box-shadow: 0 1px 4px rgba(0,0,0,0.2);
  font-size: 18px;
  z-index: 9999;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}
    .btn-download {
      width:49%;
      background: #ed5f1e;
      color: #fff;
      padding: 14px;
      font-weight: 600;
      border: none;
      border-radius: 12px;
      font-size: 14px;
        border:1px solid #ed5f1e;
    } 
     #mapLegend {
     display: none;     
  position: absolute;
  bottom: calc(35vh + 46px); /* sits just above the card */
  left: 16px;
  background: white;
  border-radius: 14px;
  padding: 12px 14px;
  box-shadow: 0 4px 12px rgba(0,0,0,0.15);
  font-size: 11px;
  z-index: 20;
}

.legend-row {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 6px;
}

.legend-row:last-child {
  margin-bottom: 0;
}

.legend-line {
  width: 36px;
  height: 6px;
  border-radius: 3px;
  display: inline-block;
}

/* Orange activity line (dashed look) */
.legend-line.actual {
  background: #ec5e1e;
}

/* Blue planned route */
.legend-line.planned {
  background: #2c88ff;
}

    </style></head>
<body>
  
 
<?php $token = bin2hex(random_bytes(16)); ?>
<div id="map"></div>

    
    <div id="mapLegend">
  <div class="legend-row">
    <span class="legend-line actual"></span>
   <span>
  <?= $isOwnActivity ? 'Your route' : htmlspecialchars($routeOwnerName) . "'s route" ?>
</span>
  </div>
  <div class="legend-row">
    <span class="legend-line planned"></span>
    <span>Planned route</span>
  </div>
        <small>Tap route line on the map to select</small>
</div>

    
<?php if ($showBackButton): ?>
<button id="backButton" aria-label="Back">
  <i class="fa-solid fa-chevron-left" style="color:black"></i>
</button>
<?php endif; ?>

    
<script>
const isPreview = <?= $isPreview ? 'true' : 'false' ?>;
const routeOwnerName = "<?= htmlspecialchars($routeOwnerName) ?>";
const isOwnActivity = <?= $isOwnActivity ? 'true' : 'false' ?>;
</script>   

<script>
let plannedTrack = [];
let activityTrack = [];
let activeTrack = [];
let activeMode = 'planned'; // 'planned' | 'activity'
let activityStats = null;
let routeDisplayName = '';
    
    
document.addEventListener("DOMContentLoaded", () => {
  const btn = document.getElementById("backButton");
  if (!btn) return;

  btn.addEventListener("click", (e) => {
    e.preventDefault();

    // Inside sheet
    if (window.parent && typeof window.parent.closeTopSheet === "function") {
      window.parent.closeTopSheet();
      return;
    }

    // Standalone
    window.history.back();
  });
});

    
    
async function loadActivityTrack() {
  const activityId = <?= (int)$activity_id ?>;
  if (!activityId) return;

  const res = await fetch(
    `api/fetch_activity_track.php?activity=${activityId}`
  );

  const data = await res.json();
  activityTrack = buildActivityTrack(data.track || []);
}


    
    
    function goBackToRoute() {
    window.parent.postMessage({
        action: "returnFromOverview",
        routeId: "<?php echo $ID; ?>"
    }, "*");
}
</script>

    
   <?php if ($premium == 1) { ?>
<button id="ThreeDButton" style="color:black"
  onclick="
    if (window.parent && typeof window.parent.openSheet === 'function') {
      window.parent.openSheet(
        '3d-2_original.php?id=<?php echo $ID ?>&Rand=<?php echo $token ?>&Embed=1'
      );
    } else {
      window.location.href =
        '3d-2_original.php?id=<?php echo $ID ?>&Rand=<?php echo $token ?>&Embed=1';
    }
  ">
  <i class="fa-regular fa-map"></i> &nbsp; 3D Preview
</button>
<?php } else { ?>
<button id="ThreeDButton" style="color:black"
  onclick="
    if (window.parent && typeof window.parent.openSheet === 'function') {
      window.parent.openSheet(
        'new-upgrade.php?Rand=<?php echo $token ?>'
      );
    } else {
      window.location.href =
        'new-upgrade.php?Rand=<?php echo $token ?>';
    }
  ">
  <i class="fa-regular fa-map"></i> &nbsp; 3D Preview
</button>
<?php } ?>

     
<div class="info-panel">
  <div class="route-name" id="route-name">Loading route...</div>
  <div class="route-meta" id="route-meta"></div>
  
    
    
  <div class="chart-container">
  <canvas id="elevationChart"></canvas>
      
      
  <div style="display: none; align-items: center; margin-top: 10px; gap: 8px;">
    <button id="playPauseBtn" style="
      width: 36px;
      height: 36px;
      font-size: 18px;
      border: 1px solid black;
      background: transparent;
      color: black;
      border-radius: 50%;
      cursor: pointer;
      padding: 0;
      display: flex;
      align-items: center;
      justify-content: center;
    ">
      <i class="fa-regular fa-play"></i>
    </button>
    <input type="range" id="positionSlider" style="flex-grow: 1;">
      
  </div>
      
  <div class="elevation-tooltip" id="tooltip"></div>
</div>


<div class="footer-bar">
  <div style="display: flex; gap: 20px; width: 100%; max-width: 500px; align-items: center;" v>

   
    <div style="flex: 1;">
     <button class="btn-download" onclick="downloadForOffline()" id="downloadButton" style="background: #ed5f1e;
      color: #fff;
      padding: 14px;
      font-weight: 600;
      border: none;
      border-radius: 12px;
      font-size: 14px;
        border:1px solid #ed5f1e;"><i class="fa-regular fa-circle-arrow-down" aria-hidden="true"></i>&nbsp;&nbsp; Download</button>
  
    </div>
<?php $ID=$_GET['id']; ?>
    <div style="flex: 1;">
     <!--<a href="initiate-route.php?ID=<?php echo $_GET['id'];?>&Rand=<?php echo $token ?>" style="display: block; width: 100%;">-->
       <button id="startRouteButton" class="btn btn-primary" style=" flex: 1;
      background: #fff;
      color: #000;
      padding: 14px;
      font-weight: 600;
      border: 1px solid #000;
      border-radius: 12px;
      font-size: 14px;">
  <i class="fa-regular fa-person-hiking" aria-hidden="true"></i> &nbsp; Start Route
</button>

  <!-- </a>-->
        
        
         
    </div>

  </div>
    
    <div id="downloadProgressContainer" style="display: none; width: 100%; background: #eee; height: 8px; border-radius: 4px; overflow: hidden; margin-top: 10px;">
  <div id="downloadProgressBar" style="width: 0%; height: 100%; background: #5cb85c; transition: width 0.2s ease;"></div>
</div>
</div>
    
    

</div>
    
   
  
<script>
const unitSystem = "<?= $units ?>";

document.getElementById("startRouteButton").addEventListener("click", function () {
  const payload = {
    routeId: "<?= $ID ?>",
    userId: "<?= $user_logged_in ?>",
    isPremium: <?= $premium ? 'true' : 'false' ?>,
    unitSystem: unitSystem
  };

  if (window.webkit && window.webkit.messageHandlers && window.webkit.messageHandlers.openRoute) {
    window.webkit.messageHandlers.openRoute.postMessage(payload);
  }
});
</script>
<script>
const routeId = "<?= htmlspecialchars($_GET['id'] ?? '') ?>";
const userId = "<?= htmlspecialchars($user_logged_in ?? '') ?>";

function downloadForOffline() {
  const downloadButton = document.getElementById("downloadButton");
  const progressContainer = document.getElementById("downloadProgressContainer");
  const bar = document.getElementById("downloadProgressBar");

  // Reset UI
  bar.style.width = "0%";
  progressContainer.style.display = "block";
  downloadButton.innerHTML = '<i class="fa fa-spinner fa-spin"></i>&nbsp;';

  // Fire the real Swift download (even though we don’t track progress)
  if (window.webkit?.messageHandlers?.routeDownloader) {
    window.webkit.messageHandlers.routeDownloader.postMessage({
      type: "downloadRoute",
      routeId: routeId,
      userId: userId
    });
  }

  // 🌟 Fake UI Progress — smooth animation
  let percent = 0;
  const interval = setInterval(() => {
    percent += 5; // speed of the bar
    if (percent > 100) percent = 100;

    bar.style.width = percent + "%";

    // When complete: stop spinner, show success
    if (percent === 100) {
      clearInterval(interval);
      setTimeout(() => {
        downloadButton.innerHTML = '<i class="fa fa-check"></i> Route Downloaded';
        downloadButton.disabled = true;
      }, 300);

      // Hide progress container
      setTimeout(() => {
        progressContainer.style.display = "none";
      }, 1500);
    }
  }, 120); // controls duration (~2 seconds total)
}

window.onRouteSavedSuccessfully = function(routeId) {
  console.log("✅ Route JSON saved: " + routeId);
  if (window.webkit?.messageHandlers?.routeDownloader) {
    window.webkit.messageHandlers.routeDownloader.postMessage({
      type: "downloadTilesForRoute",
      routeId: routeId
    });
  }
};

window.updateDownloadProgress = function(percent) {
  const bar = document.getElementById("downloadProgressBar");
  const container = document.getElementById("downloadProgressContainer");
  const downloadButton = document.getElementById("downloadButton");

  if (bar) bar.style.width = percent + '%';

  if (percent === 100 && downloadButton) {
    downloadButton.innerHTML = '<i class="fa fa-check"></i> Downloaded';
    downloadButton.disabled = true;
    downloadButton.style.opacity = "0.8";
    downloadButton.style.cursor = "not-allowed";

    setTimeout(() => {
      if (container) container.style.display = 'none';
    }, 2000);
  }
};

window.onRouteAlreadySaved = function(routeId) {
  const btn = document.getElementById("downloadButton");
  if (btn) {
    btn.innerHTML = '<i class="fa fa-check"></i> Downloaded';
    btn.disabled = true;
  }
  document.getElementById("downloadProgressContainer").style.display = "none";
};

window.onDownloadFailed = function(message) {
  alert("Download failed: " + message);
  const btn = document.getElementById("downloadButton");
  if (btn) {
    btn.innerHTML = '<i class="fa fa-exclamation"></i> Failed';
  }
};

window.checkIfRouteDownloaded = function(routeId) {
  if (window.webkit?.messageHandlers?.routeDownloader) {
    window.webkit.messageHandlers.routeDownloader.postMessage({
      type: "checkRouteDownloaded",
      routeId: routeId
    });
  }
};

document.addEventListener("DOMContentLoaded", function () {
  if (routeId) {
    window.checkIfRouteDownloaded(routeId);
  }
});
</script>


    
    
<div class="landmark-overlay" id="landmarkOverlay">  
  <div class="landmark-header">
    <div>
      <div id="landmarkName" class="landmark-title">Bridge</div>
     <div class="landmark-subtitle" id="landmarkType"></div>
    </div>
    <button id="closeOverlayBtn" class="landmark-close" style='color:black'>×</button>
  </div>

  <div class="landmark-metrics">
      <div><span class="landmark-value"><span id="distVal">3.4</span><small>km</small></span><br><span><small style='font-size:13px;color:grey'>From starting point</small></span></div>
      <div><span class="landmark-value"><span id="eleVal">610</span><small>m</small></span><br><span><small style='font-size:13px;color:grey'>Elevation gain</small></span></div>
</div>


  <img id="landmarkImage" src="" alt="Image failed to load" />

  <div class="pagination-overlay">
    <button id="prevLm" style='color:black'>←</button>
    <span id="lmIndex">0 / 0</span>
    <button id="nextLm" style='color:black'>→</button>
  </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.js"></script>

   <style>
    .landmark-overlay {
  border-top-left-radius: 20px;
  border-top-right-radius: 20px;
  box-shadow: 0 -2px 10px rgba(0,0,0,0.15);
  z-index: 10000;
  padding: 20px 16px 60px;
  background: white;
  display: none;
  flex-direction: column;
  align-items: center;
}

.landmark-header {
  display: flex;
  justify-content: space-between;
  width: 100%;
}

.landmark-title {
  font-size: 22px;
  font-weight: 600;
  margin-bottom: 2px;
}

.landmark-subtitle {
  font-size: 14px;
  color: #888;
  margin-bottom: 12px;
}

.landmark-close {
  font-size: 20px;
  border: none;
  background: #f2f2f2;
  border-radius: 50%;
  width: 32px;
  height: 32px;
  cursor: pointer;
}

.landmark-metrics {
  display: flex;
  justify-content: space-between;
  width: 100%;
  margin-bottom: 16px;
}

.landmark-metrics div {
  text-align: left;
  flex: 1;
}

.landmark-metrics strong {
  font-size: 22px;
  display: block;
}

.landmark-metrics span {
  font-size: 22px;
  color: #000;
  line-height: 1.2;
}

#landmarkImage {
  width: 100%;
  border-radius: 12px;
  aspect-ratio: 1 / 1;
  object-fit: cover;
  background-color: #f0f0f0;
  margin: 12px 0;
}

.pagination-overlay {
  margin-top: 12px;
  background: #fff;
  border-radius: 999px;
  display: flex;
  align-items: center;
  padding: 6px 20px;
  box-shadow: 0 2px 6px rgba(0,0,0,0.15);
  font-size: 16px;
}

.pagination-overlay button {
  background: none;
  border: none;
  font-size: 20px;
  padding: 6px 10px;
  cursor: pointer;
}
.landmark-value {
  display: inline-flex;
  align-items: baseline;
  font-size: 26px;
  font-weight: bold;
  gap: 4px;
}

.landmark-value small {
  font-size: 16px;
  font-weight: normal;
  color: #444;
  margin-left: 2px;
}

#tooltip {
  display: none;
  opacity: 0;
  pointer-events: none;
  position: fixed;
  transition: opacity 0.2s ease;
  z-index: 10000;
}

    </style> 
    
 <script>
let chart;
let marker;
let track = [];

mapboxgl.accessToken = '<?= MAPBOX_TOKEN ?>';

const map = new mapboxgl.Map({
  container: 'map',
  style: 'mapbox://styles/mapbox/outdoors-v12',
  center: [-2.97, 54.38],
  zoom: 12
});

     map.on('load', () => {
  console.log('🗺️ Map fully loaded');
  loadEverything();
});
 //const routeId = "<?php echo $_GET['id'] ?? ''; ?>";
let currentLandmark = 0;
let landmarks = [];
let originalView = {};

function showLandmark(index) {
  const lm = landmarks[index];
  if (!lm) return;

  document.getElementById('landmarkName').textContent = lm.name;
 document.getElementById('distVal').textContent = unitSystem === "Imperial"
  ? (lm.dist / 1.609).toFixed(2)
  : lm.dist.toFixed(1);

document.getElementById('eleVal').textContent = unitSystem === "Imperial"
  ? Math.round(lm.ele * 3.28084)
  : Math.round(lm.ele);

// Also update units beside values
document.querySelector('#distVal').nextElementSibling.textContent = unitSystem === "Imperial" ? 'mi' : 'km';
document.querySelector('#eleVal').nextElementSibling.textContent = unitSystem === "Imperial" ? 'ft' : 'm';

  document.getElementById('eleVal').textContent = Math.round(lm.ele);


    const imageUrl = lm.image && lm.image.trim() !== ''
  ? lm.image.trim().replace('/thumbs', '')
  : 'https://t4.ftcdn.net/jpg/04/70/29/97/360_F_470299797_UD0eoVMMSUbHCcNJCdv2t8B2g1GVqYgs.jpg';

document.getElementById('landmarkImage').src = imageUrl;
document.getElementById('lmIndex').textContent = `${index + 1} / ${landmarks.length}`;
  document.getElementById('landmarkOverlay').classList.add('show');

  map.flyTo({
    center: [lm.lon, lm.lat],
    zoom: 15,
    speed: 0.8,
    curve: 1,
    essential: true
  });

  document.getElementById('prevLm').style.visibility = index === 0 ? 'hidden' : 'visible';
  document.getElementById('nextLm').style.visibility = index === landmarks.length - 1 ? 'hidden' : 'visible';
}

document.getElementById('closeOverlayBtn').addEventListener('click', () => {
  document.getElementById('landmarkOverlay').classList.remove('show');
  if (originalView.center && originalView.zoom) {
    map.flyTo({
      center: originalView.center,
      zoom: originalView.zoom,
      speed: 0.8,
      curve: 1,
      essential: true
    });
  }
});

function addStartEndMarkers() {
  if (window.startMarker) window.startMarker.remove();
  if (window.endMarker && window.endMarker !== window.startMarker) window.endMarker.remove();

  const start = track[0];
  const end = track[track.length - 1];

  if (start.lon === end.lon && start.lat === end.lat) {
    const combinedEl = document.createElement('div');
    combinedEl.style.width = '14px';
    combinedEl.style.height = '14px';
    combinedEl.style.borderRadius = '50%';
    combinedEl.style.border = '2px solid white';
    combinedEl.style.background = 'linear-gradient(45deg, green 50%, red 50%)';
    combinedEl.style.boxShadow = '0 0 5px rgba(0,0,0,0.3)';
    combinedEl.style.boxSizing = 'border-box';
    combinedEl.title = 'Start & End';

    window.startMarker = new mapboxgl.Marker(combinedEl)
      .setLngLat([start.lon, start.lat])
      .addTo(map);

    window.endMarker = window.startMarker;
  } else {
    const startEl = document.createElement('div');
    startEl.style.width = '14px';
    startEl.style.height = '14px';
    startEl.style.backgroundColor = 'green';
    startEl.style.borderRadius = '50%';
    startEl.style.border = '3px solid white';
    startEl.style.boxShadow = '0 0 5px rgba(0,0,0,0.3)';
    startEl.style.boxSizing = 'border-box';
    startEl.title = 'Start';

    window.startMarker = new mapboxgl.Marker(startEl)
      .setLngLat([start.lon, start.lat])
      .addTo(map);

    const endEl = document.createElement('div');
    endEl.style.width = '14px';
    endEl.style.height = '14px';
    endEl.style.backgroundColor = 'red';
    endEl.style.borderRadius = '50%';
    endEl.style.border = '3px solid white';
    endEl.style.boxShadow = '0 0 5px rgba(0,0,0,0.3)';
    endEl.style.boxSizing = 'border-box';
    endEl.title = 'End';

    window.endMarker = new mapboxgl.Marker(endEl)
      .setLngLat([end.lon, end.lat])
      .addTo(map);
  }
} 






  function rebuildFromTrack(newTrack) {
  if (!newTrack || !newTrack.length) return;

  // replace global track
  track = newTrack;

  // update labels/meta first
  updateStats();

  // chart might not exist yet
  if (!chart) {
    console.warn('⚠️ chart not ready yet in rebuildFromTrack');
    return;
  }

  chart.data.datasets[0].data = track.map(p => ({ x: p.dist, y: p.ele }));
  chart.options.scales.x.max = track[track.length - 1].dist;
  chart.update();

  if (marker) {
    marker.setLngLat([track[0].lon, track[0].lat]);
  }

  const slider = document.getElementById('positionSlider');
  if (slider) {
    slider.min = 0;
    slider.max = track[track.length - 1].dist;
    slider.value = 0;
  }

  console.log('📊 Rebuilt UI from', activeMode, 'track');
}
     
     
function setActiveRoute(mode) {
  activeMode = mode;

  if (mode === 'activity' && activityTrack.length) {
    track = activityTrack;
  } else {
    track = plannedTrack;
  }

  if (mode === 'activity') {
    document.getElementById('route-name').textContent =
      isOwnActivity ? 'Your route' : routeOwnerName + "'s route";
  } else {
    document.getElementById('route-name').textContent = 'Planned route';
  }

  updateStats();
  rebuildFromTrack(track);
}
     
     
function updateStats() {
  const isImperial = unitSystem === "Imperial";

  if (activeMode === 'planned') {
   const totalDist = plannedTrack[plannedTrack.length - 1].dist;
    const eleGain =
      Math.max(...plannedTrack.map(p => p.ele)) -
      Math.min(...plannedTrack.map(p => p.ele));

    document.getElementById('route-name').textContent = 'Planned route';

    document.getElementById('route-meta').innerHTML = `
      ${isImperial
        ? (totalDist / 1.609).toFixed(2) + ' mi'
        : totalDist.toFixed(1) + ' km'}
      •
      ${isImperial
        ? Math.round(eleGain * 3.28084) + ' ft'
        : Math.round(eleGain) + ' m'} gain
    `;
  }

  if (activeMode === 'activity' && activityStats) {

    // 🔥 Correct ownership logic
    document.getElementById('route-name').textContent =
      isOwnActivity
        ? 'Your route'
        : routeOwnerName + "'s route";

    const dist = isImperial
      ? (activityStats.distance / 1.609).toFixed(2) + ' mi'
      : activityStats.distance.toFixed(1) + ' km';

    const ele = isImperial
      ? Math.round(activityStats.elevation_gain * 3.28084) + ' ft'
      : Math.round(activityStats.elevation_gain) + ' m';

    document.getElementById('route-meta').innerHTML = `
      ${dist} • ${ele} gain • ${activityStats.time_taken}
    `;
  }
}

     
     
     function buildActivityTrack(rawTrack) {
  let dist = 0;
  const R = 6371; // km

  function haversine(a, b) {
    const toRad = d => d * Math.PI / 180;
    const dLat = toRad(b.lat - a.lat);
    const dLon = toRad(b.lon - a.lon);
    const lat1 = toRad(a.lat);
    const lat2 = toRad(b.lat);

    const h =
      Math.sin(dLat / 2) ** 2 +
      Math.cos(lat1) * Math.cos(lat2) *
      Math.sin(dLon / 2) ** 2;

    return 2 * R * Math.asin(Math.sqrt(h));
  }

  return rawTrack.map((p, i) => {
    if (i > 0) dist += haversine(rawTrack[i - 1], p);
    return { ...p, dist };
  });
}

     
     
function updateChart() {
  if (!chart) return;

  const source =
    activeMode === 'activity'
      ? activityTrack
      : plannedTrack;

  if (!source.length) return;

  chart.data.datasets[0].data =
    source.map(p => ({ x: p.dist, y: p.ele }));

  chart.data.datasets[0].borderColor =
    activeMode === 'activity' ? '#ec5e1e' : '#2c88ff';

  chart.options.scales.x.max = source[source.length - 1].dist;

  chart.update();
}


     
     
     
     function distanceMeters(a, b) {
  const R = 6371000; // metres
  const toRad = d => d * Math.PI / 180;

  const dLat = toRad(b.lat - a.lat);
  const dLon = toRad(b.lon - a.lon);

  const lat1 = toRad(a.lat);
  const lat2 = toRad(b.lat);

  const h =
    Math.sin(dLat / 2) ** 2 +
    Math.cos(lat1) * Math.cos(lat2) *
    Math.sin(dLon / 2) ** 2;

  return 2 * R * Math.asin(Math.sqrt(h));
}

function isActivitySameAsPlanned(planned, activity) {
  if (!planned.length || !activity.length) return false;

  let closePoints = 0;

  activity.forEach(ap => {
    let minDist = Infinity;

    planned.forEach(pp => {
      const d = distanceMeters(ap, pp);
      if (d < minDist) minDist = d;
    });

    if (minDist <= 40) closePoints++; // metres
  });

  const matchRatio = closePoints / activity.length;
  console.log('📏 Route similarity:', Math.round(matchRatio * 100) + '%');

  return matchRatio >= 0.85;
}

     

async function loadRoute() {
  const debug = document.getElementById("debug");

  try {
    const url = 'api/fetch_route_data.php?id=' + <?= json_encode($_GET['id'] ?? '') ?>;
    console.log("📡 Loading route from:", url);

    const response = await fetch(url, { credentials: 'same-origin' });
    const rawText = await response.text();

    console.log("📦 Raw route response:", rawText);

    let data;
    try {
      data = JSON.parse(rawText);
    } catch (jsonErr) {
      console.error("❌ Route JSON parse failed:", jsonErr);
      if (debug) debug.textContent = "❌ api/fetch_route_data.php did not return valid JSON";
      return;
    }

    console.log("✅ Parsed route data:", data);

    if (!data || !Array.isArray(data.track)) {
      console.error("❌ Missing track array in route data", data);
      if (debug) debug.textContent = "❌ Route data missing track array";
      return;
    }

    if (!data.track.length) {
      console.error("❌ Track array is empty", data);
      if (debug) debug.textContent = "❌ Route track is empty for route ID <?= htmlspecialchars($_GET['id'] ?? '') ?>";
      return;
    }

    if (!data.route) {
      console.error("❌ Route metadata missing", data);
      if (debug) debug.textContent = "❌ Route metadata missing";
      return;
    }

    plannedTrack = data.track;
    track = plannedTrack;
    activeTrack = plannedTrack;

    const safeLandmarks = Array.isArray(data.landmarks) ? data.landmarks : [];

    landmarks = safeLandmarks.map(lm => {
      const nearest = track.reduce((a, b) =>
        Math.abs(b.lat - lm.lat) + Math.abs(b.lon - lm.lon) <
        Math.abs(a.lat - lm.lat) + Math.abs(a.lon - lm.lon) ? b : a
      );
      return { ...lm, dist: nearest.dist, ele: nearest.ele };
    }).sort((a, b) => a.dist - b.dist);

    const bounds = new mapboxgl.LngLatBounds();
    track.forEach(p => bounds.extend([p.lon, p.lat]));

    const routeName = data.route.name || 'Planned route';
    routeDisplayName = routeName;

    map.fitBounds(bounds, {
      padding: 70,
      duration: 300,
      easing: t => t,
      maxZoom: 13
    });

    map.once('moveend', () => {
      originalView.center = map.getCenter();
      originalView.zoom = map.getZoom();
    });

    function addRouteAndMarkers() {
      if (map.getSource('route')) return;

      map.addSource('route', {
        type: 'geojson',
        data: {
          type: 'Feature',
          geometry: {
            type: 'LineString',
            coordinates: track.map(p => [p.lon, p.lat])
          }
        }
      });

      map.addLayer({
        id: 'route-line',
        type: 'line',
        source: 'route',
        paint: {
          'line-color': '#2c88ff',
          'line-width': 4
        }
      });

      map.on('click', 'route-line', () => {
        setActiveRoute('planned');
      });

      function isTooClose(lm, placed, minPx = 50) {
        const p1 = map.project([lm.lon, lm.lat]);
        return placed.some(other => {
          const p2 = map.project([other.lon, other.lat]);
          const dx = p1.x - p2.x;
          const dy = p1.y - p2.y;
          return Math.sqrt(dx * dx + dy * dy) < minPx;
        });
      }

      landmarks.sort((a, b) => {
        const hasImgA = a.image && a.image.trim() !== '';
        const hasImgB = b.image && b.image.trim() !== '';
        if (hasImgA && !hasImgB) return -1;
        if (!hasImgA && hasImgB) return 1;
        return 0;
      });

      const placed = [];

      landmarks.forEach((lm, i) => {
        let markerEl;

        if (isTooClose(lm, placed, 50)) {
          markerEl = document.createElement('div');
          markerEl.style.width = '8px';
          markerEl.style.height = '8px';
          markerEl.style.backgroundColor = '#ec5e1e';
          markerEl.style.borderRadius = '50%';
          markerEl.style.border = '2px solid white';
          markerEl.style.boxShadow = '0 0 3px rgba(0,0,0,0.25)';
        } else {
          markerEl = document.createElement('div');
          markerEl.style.width = '34px';
          markerEl.style.height = '34px';
          markerEl.style.borderRadius = '50%';
          markerEl.style.border = '2px solid white';
          markerEl.style.backgroundSize = 'cover';
          markerEl.style.backgroundPosition = 'center';
          markerEl.style.boxShadow = '0 0 5px rgba(0,0,0,0.3)';

          const imageUrl = lm.image && lm.image.trim() !== ''
            ? lm.image.trim().replace('/thumbs', '')
            : 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSkRcV1bUL9JdoH4cLfqj4sgVjF0-ZJM8NnCQ&s';

          markerEl.style.backgroundImage = `url(${imageUrl})`;
        }

        markerEl.addEventListener('click', () => {
          currentLandmark = i;
          showLandmark(i);
        });

        new mapboxgl.Marker(markerEl)
          .setLngLat([lm.lon, lm.lat])
          .addTo(map);

        placed.push(lm);
      });
    }

    if (map.isStyleLoaded()) {
      addRouteAndMarkers();
    } else {
      map.on('load', addRouteAndMarkers);
    }

    document.getElementById('prevLm').onclick = () => {
      if (currentLandmark > 0) currentLandmark--;
      showLandmark(currentLandmark);
    };

    document.getElementById('nextLm').onclick = () => {
      if (currentLandmark < landmarks.length - 1) currentLandmark++;
      showLandmark(currentLandmark);
    };

    const isImperial = unitSystem === "Imperial";
    const distDisplay = isImperial
      ? (data.route.distance / 1.609).toFixed(2) + " mi"
      : data.route.distance.toFixed(1) + " km";

    const eleDisplay = isImperial
      ? Math.round(data.route.elevation_gain * 3.28084) + " ft"
      : Math.round(data.route.elevation_gain) + " m";

    document.getElementById('route-name').textContent = routeName;
    document.getElementById('route-meta').innerHTML = `
      ${distDisplay} • ${eleDisplay} gain • Est. ${data.route.estimated_time}
    `;

    const ctx = document.getElementById('elevationChart').getContext('2d');
    const tooltipEl = document.getElementById('tooltip');

    tooltipEl.style.opacity = 0;
    tooltipEl.style.display = 'none';

    const dot = document.createElement('div');
    dot.style.width = '14px';
    dot.style.height = '14px';
    dot.style.background = '#2c88ff';
    dot.style.borderRadius = '50%';
    dot.style.border = '3px solid white';
    dot.style.boxShadow = '0 0 5px rgba(0,0,0,0.3)';
    dot.style.boxSizing = 'border-box';

    if (track.length) {
      marker = new mapboxgl.Marker(dot)
        .setLngLat([track[0].lon, track[0].lat])
        .addTo(map);
    }

    addStartEndMarkers();
    
    function externalTooltipHandler(context) {
  const tooltipEl = document.getElementById('tooltip');
  const tooltipModel = context.tooltip;

  if (!tooltipModel.opacity) {
    tooltipEl.style.opacity = 0;
    tooltipEl.style.display = 'none';
    return;
  }

  const i = tooltipModel.dataPoints?.[0]?.dataIndex;
  if (i === undefined) return;

  const point = track[i];

  const isImperial = unitSystem === "Imperial";
  const dist = isImperial ? (point.dist / 1.609).toFixed(2) + " mi" : point.dist.toFixed(1) + " km";
  const ele = isImperial ? Math.round(point.ele * 3.28084) + " ft" : Math.round(point.ele) + " m";

  tooltipEl.innerHTML = `
    <div style="
      background: rgba(0,0,0,0.85);
      color: white;
      padding: 8px 12px;
      border-radius: 8px;
      font-size: 12px;
      font-weight: 600;
      white-space: nowrap;
      box-shadow: 0 2px 8px rgba(0,0,0,0.3);
    ">
      Dist. ${dist}<br>
      Elev. ${ele}
    </div>
  `;

  const canvasRect = context.chart.canvas.getBoundingClientRect();
  const tooltipWidth = tooltipEl.offsetWidth;
  const caretX = canvasRect.left + tooltipModel.caretX;
  let left = caretX - tooltipWidth / 2;

  tooltipEl.style.position = 'fixed';
  tooltipEl.style.left = `${left}px`;

  const middleY = canvasRect.top + canvasRect.height / 2 - tooltipEl.offsetHeight / 2 - 10;
  tooltipEl.style.top = `${middleY}px`;

  tooltipEl.style.opacity = 1;
  tooltipEl.style.display = 'block';
  tooltipEl.style.pointerEvents = 'none';
}

const verticalLinePlugin = {
  id: 'verticalLine',
  afterDraw: chart => {
    if (chart.tooltip._active && chart.tooltip._active.length) {
      const ctx = chart.ctx;
      const tooltipEl = document.getElementById('tooltip');
      const tooltipRect = tooltipEl.getBoundingClientRect();
      const canvasRect = chart.canvas.getBoundingClientRect();

      const tooltipBottomCenterX = tooltipRect.left + tooltipRect.width / 2 - canvasRect.left;
      const tooltipBottomCenterY = tooltipRect.bottom - canvasRect.top;
      const yBottom = chart.scales.y.bottom;

      ctx.save();
      ctx.beginPath();
      ctx.moveTo(tooltipBottomCenterX, tooltipBottomCenterY);
      ctx.lineTo(tooltipBottomCenterX, yBottom);
      ctx.lineWidth = 3;
      ctx.strokeStyle = 'black';
      ctx.stroke();
      ctx.restore();
    }
  }
};

chart = new Chart(ctx, {
  type: 'line',
  data: {
    datasets: [
      {
        label: 'Elevation',
        data: track.map(p => ({ x: p.dist, y: p.ele })),
        fill: false,
        borderColor: '#000',
        borderWidth: 2,
        pointRadius: 0,
        tension: 0.6,
      },
      {
        label: 'Cursor Point',
        data: [],
        pointRadius: 8,
        pointBackgroundColor: '#2c88ff',
        pointBorderColor: '#fff',
        pointBorderWidth: 2,
        showLine: false,
      }
    ]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    interaction: { mode: 'nearest', intersect: false, axis: 'x' },
    plugins: {
      legend: { display: false },
      tooltip: {
        enabled: false,
        external: externalTooltipHandler,
      },
    },
    scales: {
      x: {
        type: 'linear',
        position: 'bottom',
        min: 0,
        max: track[track.length - 1].dist,
        grid: { display: false },
        ticks: {
          callback: v => unitSystem === "Imperial" ? (v / 1.609).toFixed(1) + ' mi' : v.toFixed(1) + ' km',
          maxTicksLimit: 6,
          stepSize: 1,
          color: '#333'
        },
        border: { display: true, color: '#ccc' }
      },
      y: {
        beginAtZero: false,
        position: 'right',
        grid: { display: false },
        ticks: {
          color: '#333',
          callback: v => unitSystem === "Imperial" ? Math.round(v * 3.28084) + ' ft' : v + ' m',
          maxTicksLimit: 5
        },
        border: { display: true, color: '#ccc' }
      }
    },
  },
  plugins: [verticalLinePlugin]
});

   document.getElementById('elevationChart').addEventListener('mousemove', function(e) {
  const rect = e.target.getBoundingClientRect();
  const x = e.clientX - rect.left;
  const xValue = chart.scales.x.getValueForPixel(x);

  let closestIndex = 0;
  let minDist = Infinity;
  chart.data.datasets[0].data.forEach((p, i) => {
    const dist = Math.abs(p.x - xValue);
    if (dist < minDist) {
      minDist = dist;
      closestIndex = i;
    }
  });

  const point = { datasetIndex: 0, index: closestIndex };
  chart.setActiveElements([point]);
  chart.tooltip.setActiveElements([point], { x: closestIndex });
  chart.data.datasets[1].data = [chart.data.datasets[0].data[closestIndex]];
  chart.update('none');

  marker.setLngLat([track[closestIndex].lon, track[closestIndex].lat]);

  externalTooltipHandler({
    chart: chart,
    tooltip: {
      dataPoints: [{
        datasetIndex: 0,
        dataIndex: closestIndex,
        parsed: chart.data.datasets[0].data[closestIndex]
      }],
      caretX: chart.scales.x.getPixelForValue(chart.data.datasets[0].data[closestIndex].x),
      caretY: chart.scales.y.getPixelForValue(chart.data.datasets[0].data[closestIndex].y),
      opacity: 1,
    }
  });
});

const slider = document.getElementById('positionSlider');
slider.min = 0;
slider.max = track[track.length - 1].dist;
slider.step = 0.01;
slider.value = 0;

function findClosestIndex(dist) {
  let closestIndex = 0;
  let minDist = Infinity;
  for (let i = 0; i < track.length; i++) {
    const d = Math.abs(track[i].dist - dist);
    if (d < minDist) {
      minDist = d;
      closestIndex = i;
    }
  }
  return closestIndex;
}

slider.addEventListener('input', e => {
  const idx = findClosestIndex(parseFloat(e.target.value));
  const point = track[idx];

  chart.data.datasets[1].data = [{ x: point.dist, y: point.ele }];
  chart.setActiveElements([{ datasetIndex: 0, index: idx }]);
  chart.tooltip.setActiveElements([{ datasetIndex: 0, index: idx }], { x: idx });
  chart.update('none');

  marker.setLngLat([point.lon, point.lat]);

  externalTooltipHandler({
    chart: chart,
    tooltip: {
      dataPoints: [{
        datasetIndex: 0,
        dataIndex: idx,
        parsed: { x: point.dist, y: point.ele }
      }],
      caretX: chart.scales.x.getPixelForValue(point.dist),
      caretY: chart.scales.y.getPixelForValue(point.ele),
      opacity: 1,
    }
  });
});

document.getElementById('elevationChart').addEventListener('touchmove', function(e) {
  e.preventDefault();
  const touch = e.touches[0];
  const rect = e.target.getBoundingClientRect();
  const x = touch.clientX - rect.left;

  const xValue = chart.scales.x.getValueForPixel(x);

  let closestIndex = 0;
  let minDist = Infinity;
  chart.data.datasets[0].data.forEach((p, i) => {
    const dist = Math.abs(p.x - xValue);
    if (dist < minDist) {
      minDist = dist;
      closestIndex = i;
    }
  });

  const point = { datasetIndex: 0, index: closestIndex };
  chart.setActiveElements([point]);
  chart.tooltip.setActiveElements([point], { x: closestIndex });
  chart.data.datasets[1].data = [chart.data.datasets[0].data[closestIndex]];
  chart.update('none');

  const data = track[closestIndex];
  marker.setLngLat([data.lon, data.lat]);

  slider.value = data.dist;
});

slider.value = 0;
slider.dispatchEvent(new Event('input'));

tooltipEl.style.opacity = 0;
tooltipEl.style.display = 'none';
chart.setActiveElements([]);
chart.tooltip.setActiveElements([]);
chart.update('none');

    if (debug) debug.textContent = "✅ Route loaded OK";
  } catch (err) {
    console.error("❌ loadRoute failed:", err);
    const debug = document.getElementById("debug");
    if (debug) debug.textContent = "❌ loadRoute failed: " + err.message;
  }
}

// Play/pause animation logic
let playInterval = null;
let currentIndex = 0;

const playPauseBtn = document.getElementById('playPauseBtn');

function updatePosition(index) {
  if (index < 0) index = 0;
  if (index >= track.length) index = track.length - 1;

  currentIndex = index;

  const point = { datasetIndex: 0, index: currentIndex };
  chart.setActiveElements([point]);
  chart.tooltip.setActiveElements([point], { x: currentIndex });
  chart.data.datasets[1].data = [{
    x: track[currentIndex].dist,
    y: track[currentIndex].ele
  }];
  chart.update('none');

  const data = track[currentIndex];
  marker.setLngLat([data.lon, data.lat]);

  const slider = document.getElementById('positionSlider');
  if (slider) slider.value = track[currentIndex].dist;

  chart.tooltip.update();
  chart.draw();
}

playPauseBtn.addEventListener('click', () => {
  if (playInterval) {
    clearInterval(playInterval);
    playInterval = null;
    playPauseBtn.innerHTML = '<i class="fa-solid fa-play"></i>';
  } else {
    playPauseBtn.innerHTML = '<i class="fa-solid fa-pause"></i>';

    const totalAnimationDuration = 10000;
    const intervalDelay = Math.max(20, totalAnimationDuration / track.length);

    playInterval = setInterval(() => {
      currentIndex++;
      if (currentIndex >= track.length) {
        clearInterval(playInterval);
        playInterval = null;
        playPauseBtn.innerHTML = '<i class="fa-solid fa-play"></i>';
        currentIndex = 0;
        updatePosition(currentIndex);
        return;
      }
      updatePosition(currentIndex);
    }, intervalDelay);
  }
});


     
     function addActivityLine() {
  if (!activityTrack.length) {
    console.log('⚠️ No activityTrack points');
    return;
  }


  if (map.getSource('activity-route')) return;

  map.addSource('activity-route', {
    type: 'geojson',
    data: {
      type: 'Feature',
      geometry: {
        type: 'LineString',
        coordinates: activityTrack.map(p => [p.lon, p.lat])
      }
    }
  });

  map.addLayer({
  id: 'activity-line',
  type: 'line',
  source: 'activity-route',
  paint: {
    'line-color': '#ec5e1e',
    'line-width': 4,      // 👈 fainter
  }
});

map.on('click', 'activity-line', () => {
  setActiveRoute('activity');
});

         
  console.log('✅ Activity line added:', activityTrack.length, 'points');
}
     
     
     async function loadActivityStats() {
  const activityId = <?= (int)$activity_id ?>;
  if (!activityId) return;

  const res = await fetch(
    `api/fetch_activity_stats.php?activity=${activityId}`
  );

  activityStats = await res.json();
  console.log('📦 Activity stats loaded', activityStats);
}


     
async function loadEverything() {
  await loadRoute();
  await loadActivityTrack();
  await loadActivityStats();

  const sameRoute = isActivitySameAsPlanned(plannedTrack, activityTrack);
  const legend = document.getElementById('mapLegend');

  if (!sameRoute && activityTrack.length) {
    addActivityLine();
    legend.style.display = 'block';
  }

  if (chart) {
    if (isPreview && activityTrack.length) {
      setActiveRoute('activity');
    } else {
      setActiveRoute('planned');
    }
  }
}



</script>

    
    <script>
  //  let playInterval = null;
//let currentIndex = 0;

//const playPauseBtn = document.getElementById('playPauseBtn');




function updatePosition(index) {
  // Clamp index
  if (index < 0) index = 0;
  if (index >= track.length) index = track.length - 1;

  currentIndex = index;

  // Update chart active point and tooltip
  const point = { datasetIndex: 0, index: currentIndex };
  chart.setActiveElements([point]);
  chart.tooltip.setActiveElements([point], { x: currentIndex });
  chart.data.datasets[1].data = [{
    x: track[currentIndex].dist,
    y: track[currentIndex].ele
  }];
  chart.update('none');

  // Update Map marker
  const data = track[currentIndex];
  marker.setLngLat([data.lon, data.lat]);
    
    
    
     const slider = document.getElementById('positionSlider');
  if (slider) {
    slider.value = track[currentIndex].dist;
  }
    
    chart.tooltip.update();
chart.draw();
}
playPauseBtn.addEventListener('click', () => {
  if (playInterval) {
    clearInterval(playInterval);
    playInterval = null;
    playPauseBtn.innerHTML = '<i class="fa-solid fa-play"></i>';
  } else {
    playPauseBtn.innerHTML = '<i class="fa-solid fa-pause"></i>';

    // Calculate interval delay dynamically based on track length
    const totalAnimationDuration = 10000; // 10 seconds total
    const intervalDelay = Math.max(20, totalAnimationDuration / track.length);

   playInterval = setInterval(() => {
  currentIndex++;
  if (currentIndex >= track.length) {
    clearInterval(playInterval);
    playInterval = null;
    playPauseBtn.innerHTML = '<i class="fa-solid fa-play"></i>';
    currentIndex = 0;  // reset index
    updatePosition(currentIndex); // show start point
    return;
  }
  updatePosition(currentIndex);
}, intervalDelay);

  }
});

    </script>

    
    
      
   
      <!-- 🔥 On-Screen Console Overlay -->
<div id="debugConsole"
     style="display:none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        max-height: 180px;
        overflow-y: auto;
        background: rgba(0,0,0,0.85);
        color: #0f0;
        font-family: monospace;
        font-size: 12px;
        padding: 8px;
        z-index: 99999999; margin-top:120px
     ">
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const logDiv = document.getElementById("debugConsole");

    // Make SURE the console exists
    if (!logDiv) return;

    const origLog = console.log;
    console.log = function(...args) {
        origLog.apply(console, args);
        appendToConsole(args, "log");
    };

    const origErr = console.error;
    console.error = function(...args) {
        origErr.apply(console, args);
        appendToConsole(args, "error");
    };

    function appendToConsole(args, type) {
        const msg = args.map(a =>
            typeof a === "object" ? JSON.stringify(a) : String(a)
        ).join(" ");

        const line = document.createElement("div");
        line.textContent = (type === "error" ? "❌ " : "") + msg;
        line.style.color = type === "error" ? "#f44" : "#0f0";

        logDiv.appendChild(line);
        logDiv.scrollTop = logDiv.scrollHeight;
    }
});
    
    

</script>

   
    
</body>
</html>
