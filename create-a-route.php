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
 <link href="https://api.mapbox.com/mapbox-gl-js/v3.2.0/mapbox-gl.css" rel="stylesheet">
<script src="https://api.mapbox.com/mapbox-gl-js/v3.2.0/mapbox-gl.js"></script>

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
   <link
  rel="stylesheet"
  href="https://api.mapbox.com/mapbox-gl-js/plugins/mapbox-gl-geocoder/v4.7.2/mapbox-gl-geocoder.css"
/>
<script src="https://api.mapbox.com/mapbox-gl-js/plugins/mapbox-gl-geocoder/v4.7.2/mapbox-gl-geocoder.min.js"></script>
  
    
    
   
    
    <style>
        
        html, body {
  touch-action: none;
  -ms-touch-action: none;
}
        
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
      z-index: 99999;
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
    color:black;
}

.fab img {
  width: 24px;
  height: 24px;
}

/* Blue FAB */
.fab-blue {
  position: absolute;
  bottom: 100px;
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
  bottom: 100px;
  left: 24px;
}

.fab-middle {
  position: absolute;
  bottom: 100px;
  left: 50%;
  transform: translateX(-28px);
}

/* Bottom right stack */
.fab-right-stack {
  position: absolute;
  bottom: 100px;
  right: 24px;
  display: flex;
  flex-direction: column; /* ✅ CHANGE THIS */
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
  width: 105% !important;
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
.tutorial-tip {
  position: fixed;
  background: black;
  color: white;
  padding: 8px 14px;
  font-size: 13px;
  border-radius: 6px;
  z-index: 99999;
  pointer-events: none;
  white-space: nowrap;
  box-shadow: 0 2px 8px rgba(0,0,0,0.3);
  max-width: 90vw;
  transform: translateY(0); /* disable translateX(-50%) */
  animation: fadeInOut 3s ease-in-out;
}

.mapboxgl-ctrl-geocoder--input {
  padding: 8px 14px 8px 36px !important;
  font-size: 16px;
}
        

@keyframes fadeInOut {
  0% { opacity: 0; transform: translateX(-50%) translateY(10px); }
  10% { opacity: 1; transform: translateX(-50%) translateY(0); }
  90% { opacity: 1; }
  100% { opacity: 0; transform: translateX(-50%) translateY(-10px); }
}

.tutorial-ring {
  position: fixed;
  border: 2px solid #007aff;
  border-radius: 50%;
  z-index: 99998;
  box-shadow: 0 0 10px #007aff;
  pointer-events: none;
  transition: all 0.2s ease;
}

.fab.tutorial-highlight {
  box-shadow: 0 0 10px 3px #007aff !important;
  z-index: 99998 !important;
}

.mapboxgl-ctrl-geocoder input:focus {
  outline: none !important;
  box-shadow: none !important;
  border: none !important;
}

.landmark-wrapper {
  display: flex;
  flex-direction: column;
  align-items: center;
  pointer-events: none;
}

.landmark-marker {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  background-size: cover;
  background-position: center;
  border: 2px solid white;
  background-color: #ccc; /* fallback if image fails */
  box-shadow: 0 0 4px rgba(0,0,0,0.3);
}

.landmark-label {
  background: white;
  padding: 4px 8px;
  font-size: 12px;
  font-weight: bold;
  border-radius: 10px;
  box-shadow: 0 1px 2px rgba(0,0,0,0.2);
  margin-top: 4px;
  white-space: nowrap;
}


/* Top row */
.stats-row {
  display: grid;
  grid-template-columns: repeat(3, 1fr) auto;
  align-items: center;
  padding: 12px 8px;
  text-align: center;
}

#statsChevron {
  background: none;
  border: none;
  font-size: 18px;
  padding: 6px 10px;
  cursor: pointer;
    display:none;
}



#liveStatsPanel.expanded #statsChevron i {
  transform: rotate(180deg);
}

#liveStatsPanel.expanded { 
     z-index: 9999;
        }

.stat-label {
  font-size: 12px;
  color: #666;
}

.stat-value {
  font-size: 16px;
  font-weight: 600;
}



/* =========================
   ELEVATION DRAWER — FINAL
   ========================= */
/* =========================
   STATS PANEL (SIMPLE)
   ========================= */

#liveStatsPanel {
  position: fixed;
  bottom: 0;
  left: 0;
  right: 0;
  background: white;
  border-top-left-radius: 16px;
  border-top-right-radius: 16px;
  box-shadow: 0 -4px 14px rgba(0,0,0,0.2);
  overflow: hidden;
  transition: height 0.25s ease;
  z-index: 6;
}

/* COLLAPSED STATE */
#liveStatsPanel.collapsed {
  height: 72px;              /* ✅ ONLY stats row */
}

/* EXPANDED STATE */
#liveStatsPanel.expanded {
  height: 300px;             /* ✅ YOU control this */
  z-index: 9999;             /* on top of FABs */
}

/* Top stats row */
.stats-row {
  display: grid;
  grid-template-columns: repeat(3, 1fr) auto;
  align-items: center;
  padding: 12px 10px;
  text-align: center;
}

/* Expandable content */
#elevationPanel {
  padding: 12px 14px;
}

/* Chart — fixed height */
#elevationChart {
  width: 100%;
  height: 120px;             /* ✅ predictable */
  display: block;
}

/* Save button */
#saveRouteBtn {
  width: 100%;
  margin-top: 12px;
  padding: 14px;
  border-radius: 12px;
  border: none;
  background: #000;
  color: #fff;
  font-size: 16px;
  font-weight: 600;
  cursor: pointer;
}

/* Chevron rotation */
#liveStatsPanel.expanded #statsChevron i {
  transform: rotate(180deg);
}
#elevationChartWrap {
  width: 100%;
  height: 140px;          /* 👈 your desired chart height */
}

#elevationChart {
  width: 100% !important;
  height: 100% !important;
  display: block;
}

@keyframes statPop {
  0%   { transform: scale(1); }
  40%  { transform: scale(1.08); }
  100% { transform: scale(1); }
}

.stat-value.animate {
  animation: statPop 0.25s ease-out;
}

</style>


</head>
<body>
 
    
    
    
    <!-- MAP (already working on your end) -->
  <div id="map"></div>

<div class="top-ui" style="margin-top:50px">

  <div class="search-bar-wrapper">
    
  <?php if($_GET['sheet']!=1){?>
    <button class="top-btn" onclick="confirmBack()">
      <i class="fa-light fa-chevron-left"></i>
    </button>
    <?php } ?>

    <div class="geocoder-holder"   <?php if($_GET['sheet']==1){echo"style='margin-left:50px'";}?>>
      <div id="geocoder" class="geocoder-container"></div>
        
        <!-- ✅ Add this fly-to-location button -->
  <button class="top-btn" id="flyToLocationBtn" title="My Location" >
    <i class="fa-light fa-location-crosshairs"></i>
  </button>
        
    </div>

   <button class="top-btn" id="undoButton" onclick="undoWaypoint()">
 <i class="fa-light fa-trash-undo"></i>
</button>

  </div>
</div>



  <!-- Bottom center cluster -->
  <div class="bottom-bar">
   
    
      
      
      
     </div>

    
<style>
.beta-badge {
  display: inline-block;
  background: linear-gradient(90deg, #ff4e00, #ec9f05);
  color: white;
  font-size: 11px;
  font-weight: bold;
  padding: 2px 6px;
  border-radius: 6px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  margin-left: 6px;
  animation: bounceBeta 2s infinite ease-in-out, shine 2.5s infinite ease-in-out;
  position: relative;
  box-shadow: 0 1px 3px rgba(0,0,0,0.2);
}

@keyframes bounceBeta {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(-2px); }
}

@keyframes shine {
  0%   { opacity: 1; }
  50%  { opacity: 0.7; }
  100% { opacity: 1; }
}
</style>

  <div id="smartAdjustModal" class="modal" style="
  display: none;
  background: #fff;
  color: #000;
  padding: 10px;
  position: fixed;
  top: 0; left: 0;
  width: 95vw;
  height: 100vh;
  z-index: 99999;
  overflow-y: auto;
  animation: fadeIn 0.3s ease-in-out;
">
  <h2 style="font-size: 22px; font-weight: bold; margin-bottom: 0px;"><i class="fa-light fa-wand-magic-sparkles"></i> Smart Adjust</h2>
    <span class="beta-badge">BETA</span>  
    <br><br><br>

  <div style="margin-bottom: 18px;width:90%;text-align:left">
    <label for="adjustDistance" style="font-weight: 600;">📏 Distance</label><br>
    <select id="adjustDistance" style="width: 100%; padding: 12px; margin-top: 8px; border-radius: 8px; border: 1px solid #ccc;">
      <option value="same">Same</option>
      <option value="shorter">Shorter</option>
      <option value="longer">Longer</option>
    </select>
  </div>

  <div style="margin-bottom: 18px;width:90%;text-align:left">
    <label for="adjustElevation" style="font-weight: 600;">🏔️ Elevation</label><br>
    <select id="adjustElevation" style="width: 100%; padding: 12px; margin-top: 8px; border-radius: 8px; border: 1px solid #ccc;">
      <option value="same">Same</option>
      <option value="less">Flatter</option>
      <option value="more">More Climb</option>
    </select>
  </div>

  <div style="margin-bottom: 18px;width:90%;text-align:left">
    <label for="adjustScenic" style="font-weight: 600;">🌄 Scenic</label><br>
    <select id="adjustScenic" style="width: 100%; padding: 12px; margin-top: 8px; border-radius: 8px; border: 1px solid #ccc;">
      <option value="off">No preference</option>
      <option value="prefer">Prefer scenic</option>
      <option value="max">Max scenic</option>
    </select>
  </div>

  <div style="margin-bottom: 28px;width:90%;text-align:left;display:none">
    <label for="adjustShape" style="font-weight: 600;">🔁 Route Type</label><br>
    <select id="adjustShape" style="width: 100%; padding: 12px; margin-top: 8px; border-radius: 8px; border: 1px solid #ccc;">
      <option value="any">Any</option>
      <option value="circular">Circular</option>
      <option value="outback">Out and Back</option>
    </select>
  </div>

  <button onclick="applySmartAdjust()" style="
    width: 100%;
    padding: 14px;
    background: black;
    color: white;
    border: none;
    border-radius: 10px;
    font-size: 16px;
    font-weight: bold;
  ">
    Apply Adjustments
  </button>

  <button onclick="closeSmartAdjustModal()" style="
    margin-top: 18px;
    width: 100%;
    background: none;
    border: none;
    text-align: center;
    color: #999;
    text-decoration: underline;
    font-size: 15px;
  ">
    Cancel
  </button>
</div>

<style>
@keyframes fadeIn {
  from { opacity: 0; transform: translateY(30px); }
  to   { opacity: 1; transform: translateY(0); }
}
</style>

<style>
@keyframes slideUp {
  from { transform: translateY(100%); opacity: 0; }
  to { transform: translateY(0); opacity: 1; }
}
/* Menu container */
.fab-menu {
  display: flex;
  flex-direction: column;
  gap: 12px;
  margin-bottom: 12px;
  opacity: 0;
  transform: translateY(10px);
  pointer-events: none;
  transition: all 0.25s ease;
     position: relative;   /* ✅ REQUIRED */
  z-index: 20;          /* ✅ ABOVE MAP */
}

/* Open state */
.fab-menu.open {
  opacity: 1;
  transform: translateY(0);
  pointer-events: auto;
}

/* Optional: rotate dots icon */
.fab-menu-toggle i {
  transition: transform 0.25s ease;
}

.fab-menu-toggle.open i {
  transform: rotate(90deg);
}
    
</style>


    
 <div class="fab-right-stack">

  <!-- EXTRA BUTTONS (hidden by default) -->
  <div class="fab-menu" id="fabMenu">
      
     
      
       
      
      
       <button class="fab"  onclick="clearRoute()">
      <i class="fa-light fa-trash-can"></i>
    </button>
      
      
    <!--<button class="fab" id="smartAdjustButton" onclick="openSmartAdjustModal()">
      <i class="fa-light fa-wand-magic-sparkles"></i>
    </button>-->
      
      <button class="fab" onclick="toggleTerrain()" id="toggleTerrainBtn">
  <i class="fa-light fa-mountain"></i>
</button>


    <button class="fab" onclick="toggleMapStyle()" id="mapButton">
      <i class="fa-light fa-map"></i>
    </button>

    <button class="fab" onclick="loopBackRoute()" id="loopButton">
      <i class="fa-solid fa-person-walking-arrow-loop-left"></i>
    </button>
  </div>
<style>
.draw-toggle {
  position: fixed;
  bottom: 100px;
  left: 34%;
  transform: translateX(-50%);
  width: 220px;
  height: 38px;
  background: rgba(0,0,0,0.12);
  border-radius: 999px;
  display: flex;
  align-items: center;
  padding: 4px;
  z-index: 20;
  backdrop-filter: blur(10px);
}

.draw-toggle-bg {
  position: absolute;
  top: 4px;
  left: 4px;
  width: 108px;
  height: 36px;
  background: white;
  border-radius: 999px;
  transition: transform 0.25s cubic-bezier(.4,0,.2,1);
  box-shadow: 0 3px 10px rgba(0,0,0,0.25);
}

.draw-toggle-btn {
  flex: 1;
  background: none;
  border: none;
  font-size: 15px;
  font-weight: 600;
  z-index: 1;
  cursor: pointer;
  color: rgba(0,0,0,0.45);
  transition: color 0.2s ease;
}

.draw-toggle-btn.active {
  color: #000;
}

/* STATES */
.draw-toggle.tap .draw-toggle-bg {
  transform: translateX(0);
}

.draw-toggle.draw .draw-toggle-bg {
  transform: translateX(108px);
}

     </style>
  <div id="drawToggle" class="draw-toggle tap">

  <div class="draw-toggle-bg"></div>

 <button class="draw-toggle-btn active" data-mode="tap" onclick="toggleManualEdit()">

    Tap
  </button>

  <button class="draw-toggle-btn" data-mode="draw">
    Draw
  </button>
</div>


<script>
   let isDrawingEnabled = false;
  const drawToggle = document.getElementById('drawToggle');
const toggleButtons = drawToggle.querySelectorAll('.draw-toggle-btn');

toggleButtons.forEach(btn => {
  btn.addEventListener('click', () => {
    const mode = btn.dataset.mode;

    drawToggle.classList.remove('tap', 'draw');
    drawToggle.classList.add(mode);

    toggleButtons.forEach(b =>
      b.classList.toggle('active', b === btn)
    );

    if (mode === 'draw' && !isDrawingEnabled) {
      toggleDrawMode();
      window.mode = null;        // 👈 ADD
    }

    if (mode === 'tap') {
      if (isDrawingEnabled) toggleDrawMode();
      window.mode = 'manual';    // 👈 ADD
    }
  });
});

     </script>

  <!-- MENU TOGGLE -->
  <button class="fab fab-menu-toggle" onclick="toggleFabMenu()">
    <i class="fa-solid fa-ellipsis"></i>
  </button>

</div>

    
    <div id="toast" style="position:fixed; bottom:160px; margin-left:20px; margin-right:20px;background:#333; color:white; padding:12px 20px; border-radius:8px; display:none; font-size:14px; z-index:9999; width:50vw;">
  We've adjusted the end point to a nearby walkable path.
</div>
    
 
<script>
window.addEventListener('DOMContentLoaded', () => {
  const tapBtn = document.querySelector('.draw-toggle-btn[data-mode="tap"]');
  if (tapBtn) {
    tapBtn.click();
  }
});
</script>


    
<script>
function toggleFabMenu() {
  const menu = document.getElementById('fabMenu');
  const toggle = document.querySelector('.fab-menu-toggle');

  menu.classList.toggle('open');
  toggle.classList.toggle('open');
}
</script>

<!--
 <div id="welcomeModal" class="modal">
    <div class="modal-content">
        <h4 style="font-size:20px;font-weight:normal">Loading drawing tools...</h4>
        <i class='fa fa-spinner fa-spin fa-3x'></i>
    </div>
  </div>
-->
    
    <script>
        //alert(window.location.href);
 function getQueryParam(key) {
    const url = new URL(window.location.href);
    return url.searchParams.get(key);
}
        window.addEventListener('DOMContentLoaded', () => {
    setTimeout(() => {
      const modal = document.getElementById('welcomeModal');
      if (modal) modal.style.display = 'none';
    }, 1000); // 1000 ms = 1 second
  });

 
let drawing = false;
let freehandCoords = [];
const freehandPreviewId = 'freehand-preview';
        
        
        
function openSmartAdjustModal() {
  document.getElementById('smartAdjustModal').style.display = 'flex';
}
function closeSmartAdjustModal() {
  document.getElementById('smartAdjustModal').style.display = 'none';
}
        
        

function toggleDrawMode() {
  // Turn off manual mode if active
  if (manualEditEnabled) {
    manualEditEnabled = false;
    mode = null;
  }

  isDrawingEnabled = !isDrawingEnabled;

  if (isDrawingEnabled) {
    enableDrawPointerCapture();   // ✅ THIS IS THE FIX

    map.dragPan.disable();
    map.touchZoomRotate.disable();
    map.scrollZoom.disable();
    map.doubleClickZoom.disable();

   if (waypoints.length > 0) {
  const last = waypoints[waypoints.length - 1];
  map.easeTo({
    center: last,
    zoom: 17,
    duration: 600
  });
} else {
  map.easeTo({
    zoom: 17,
    duration: 600
  });
}

  } else {
    disableDrawPointerCapture();  // ✅ AND THIS

    map.dragPan.enable();
    map.touchZoomRotate.enable();
    map.scrollZoom.enable();
    map.doubleClickZoom.enable();
  }
}


</script>

    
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


  <script>
      
     
      let controlPoints = [];
let segmentData = []; 
      let editHistory = [];
      let actionHistory = [];
let landmarkMarkers = [];
      
      
      
      
    mapboxgl.accessToken = '<?= MAPBOX_TOKEN ?>';
// Read params
function getQueryParam(key) {
    const url = new URL(window.location.href);
    return url.searchParams.get(key);
}

let urlLat = NaN;
let urlLng = NaN;

// 1) Try standard ?lat=...&lng=... first (for compatibility)
const latParam = getQueryParam('lat');
const lngParam = getQueryParam('lng');

if (latParam && lngParam) {
    urlLat = parseFloat(latParam);
    urlLng = parseFloat(lngParam);
} else {
    // 2) Fallback: parse ?R=random/lat/lng
    const rawR = getQueryParam('R');
    if (rawR) {
        const parts = rawR.split('/');
        // expected: [random, lat, lng]
        if (parts.length >= 3) {
            urlLat = parseFloat(parts[1]);
            urlLng = parseFloat(parts[2]);
        }
    }
}

let initialCenter;
let initialZoom = 12;

// If BOTH lat & lng exist → use them
if (!isNaN(urlLat) && !isNaN(urlLng)) {
    initialCenter = [urlLng, urlLat];
    initialZoom = 15;
} else {
    // Otherwise → fallback to Cumbria
    initialCenter = [-2.9068, 54.3807];
}


const map = new mapboxgl.Map({
  container: 'map',
style: 'mapbox://styles/mapbox/outdoors-v12',
  center: initialCenter,   // ✅ now correct
  zoom: initialZoom,       // ✅ now correct
  pitch: 30,
  maxPitch: 85
});






      
      
      // ✅ Safe way to trigger geolocation after user interaction
let hasTriggeredFly = false;



      
      
map.on('load', () => {

  if (!isNaN(urlLat) && !isNaN(urlLng)) {
    // ✅ We *do* have coords from the URL (R=random/lat/lng)
    // Map is already centered via initialCenter, but we can enforce it:
    map.setCenter([urlLng, urlLat]);
    map.setZoom(15);

    // 🔵 Add marker at that location
    new mapboxgl.Marker({ color: '#007aff' })
      .setLngLat([urlLng, urlLat])
      .addTo(map);

  } else {
    // ❌ No coords in URL → fallback to geolocation
    if (navigator.geolocation) {
      navigator.geolocation.getCurrentPosition(
        (pos) => {
          const { latitude, longitude } = pos.coords;

          map.setCenter([longitude, latitude]);
          map.setZoom(15);

          new mapboxgl.Marker({ color: '#007aff' })
            .setLngLat([longitude, latitude])
            .addTo(map);
        },
        (err) => console.error("Geolocation failed", err),
        { enableHighAccuracy: true }
      );
    }
  }

  // Load the preview layer (your existing code)
  map.addSource('freehand-preview', {
    type: 'geojson',
    data: {
      type: 'Feature',
      geometry: { type:'LineString', coordinates: [] }
    }
  });

  map.addLayer({
    id:'freehand-preview',
    type:'line',
    source:'freehand-preview',
    layout:{ 'line-cap':'round', 'line-join':'round' },
    paint:{ 'line-color':'#007aff', 'line-width':3, 'line-opacity':0.6 }
  });

  loadLandmarksOnMap();
  map.on('zoom', updateLandmarkVisibility);
});

      let landmarkCache = [];
      
      
      
      async function updateLandmarkCache(query) {
  if (query.length < 2) {
    landmarkCache = [];
    return;
  }

  try {
    const res = await fetch(`api/search_landmarks.php?q=${encodeURIComponent(query)}`);
    const data = await res.json();

    if (!Array.isArray(data)) {
      landmarkCache = [];
      return;
    }

    landmarkCache = data.map(lm => ({
      type: 'Feature',
      geometry: {
        type: 'Point',
        coordinates: [lm.lng, lm.lat]
      },
      place_name: lm.name,
      place_type: ['landmark'],
      properties: lm
    }));
  } catch {
    landmarkCache = [];
  }
}

      const geocoder = new MapboxGeocoder({
  accessToken: mapboxgl.accessToken,
  mapboxgl,
  placeholder: "Search places...",
  countries: 'gb',
  marker: false,
  zoom: 14,
  types: 'poi,place',

  localGeocoder: (query) => {
    updateLandmarkCache(query); // async happens here
    return landmarkCache;       // ALWAYS an array
  }
});

      
      geocoder.on('error', e => {
  console.warn('Mapbox geocoder error (ignored):', e);
});

document.getElementById('geocoder').appendChild(geocoder.onAdd(map));

let searchResultMarker = null;

geocoder.on('result', e => {
  const coords =
    e.result.center ||
    e.result.geometry?.coordinates;

  if (!coords) return;

  map.flyTo({ center: coords, zoom: 16 });

  if (searchResultMarker) searchResultMarker.remove();

  searchResultMarker = new mapboxgl.Marker({ color: '#007aff' })
    .setLngLat(coords)
    .addTo(map);
});


    
      
      
     
      
      let currentStyle = 'outdoors';
      
    let mode = null;
    let waypoints = [];
    let routeLine = null;
    let markers = [];
    let segmentIds = [];
      let isLoopedBack = false;
let loopReturnCoords = [];

      
      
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


      // --- Freehand Drawing Logic ---



map.on('mousedown', startDrawing);
map.on('touchstart', startDrawing);

map.on('mousemove', drawIfActive);
map.on('touchmove', drawIfActive);

map.on('mouseup', finishDrawing);
map.on('touchend', finishDrawing);

function startDrawing(e) {
  if (!isDrawingEnabled) return;
  drawing = true;
  freehandCoords = [getLngLat(e)];
}


function drawIfActive(e) {
  if (!drawing || !isDrawingEnabled) return;
  freehandCoords.push(getLngLat(e));

  map.getSource('freehand-preview').setData({
    type: 'Feature',
    geometry: { type: 'LineString', coordinates: freehandCoords }
  });
}



      
      
      
      function fetchSegment(from, to) {
  const url = `https://api.mapbox.com/directions/v5/mapbox/walking/${from[0]},${from[1]};${to[0]},${to[1]}?geometries=geojson&access_token=${mapboxgl.accessToken}`;
  return fetch(url)
    .then(res => res.json())
    .then(data => data.routes[0]?.geometry?.coordinates || []);
}
          
          
   function redrawRoute() {
  if (map.getLayer('route')) map.removeLayer('route');
  if (map.getSource('route')) map.removeSource('route');

  // Combine all segments into one route
  let stitched = [];
  segmentData.forEach((segment, i) => {
    if (i > 0) segment = segment.slice(1); // avoid duplicate join
    stitched.push(...segment);
  });

  waypoints = [...stitched];      // needed for save/stats
  liveCoords = [...stitched];     // for elevation, distance

  map.addSource('route', {
    type: 'geojson',
    data: {
      type: 'Feature',
      geometry: { type: 'LineString', coordinates: stitched }
    }
  });

  map.addLayer({
    id: 'route',
    type: 'line',
    source: 'route',
    layout: { 'line-cap': 'round', 'line-join': 'round' },
    paint: { 'line-color': '#007aff', 'line-width': 4 }
  });

  updateLiveStats();
          refreshElevationUI();
          updateChevronVisibility();
}

      
      
function finishDrawing() {
  if (!drawing || !isDrawingEnabled || freehandCoords.length < 2) return;
  drawing = false;

  // Clear preview line
  map.getSource('freehand-preview').setData({
    type: 'Feature',
    geometry: { type: 'LineString', coordinates: [] }
  });

  const simplified = simplifyPath(freehandCoords, 0.0002);
  buildRouteFromFreehand(simplified);

  updateSaveButtonVisibility();

  // ✅ AUTO SWITCH BACK TO TAP
  if (isDrawingEnabled) {
    toggleDrawMode(); // turn draw OFF (back to tap)

    // Sync the toggle UI
    drawToggle.classList.remove('draw');
    drawToggle.classList.add('tap');

    toggleButtons.forEach(b =>
      b.classList.toggle('active', b.dataset.mode === 'tap')
    );
  }
  toggleManualEdit(); 
  isDrawingEnabled = false;
}



function enableDrawPointerCapture() {
  map.getCanvas().style.touchAction = 'none';
}

function disableDrawPointerCapture() {
  map.getCanvas().style.touchAction = '';
}


      
      function getLngLat(e) {
  if (e.lngLat) return [e.lngLat.lng, e.lngLat.lat];
  const touch = e.originalEvent.touches[0];
  const point = map.unproject([touch.clientX, touch.clientY]);
  return [point.lng, point.lat];
}

function simplifyPath(coords, tolerance = 0.0002) {
  // Simplify path by skipping some points (basic, adjustable)
  return coords.filter((pt, i) => i % 5 === 0 || i === coords.length - 1);
}

function buildRouteFromFreehand(coords) {
  const segments = [];

  for (let i = 0; i < coords.length - 1; i++) {
    segments.push(`${coords[i][0]},${coords[i][1]};${coords[i + 1][0]},${coords[i + 1][1]}`);
  }

  const promises = segments.map(segment =>
    fetch(`https://api.mapbox.com/directions/v5/mapbox/walking/${segment}?geometries=geojson&access_token=${mapboxgl.accessToken}`)
      .then(res => res.json())
      .then(data => data.routes[0]?.geometry?.coordinates || [])
  );

Promise.all(promises).then(allCoords => {
  const snapped = allCoords.flat().filter(pt => pt.length === 2);

  // Save this segment so we can undo later
  freehandSegments.push(snapped);
actionHistory.push({ type: "freehand", segment: snapped });
  // Add to waypoints
  if (waypoints.length > 0) {
    waypoints.push(...snapped);
  } else {
    waypoints = [...snapped];
  }

  liveCoords = [...waypoints];        // ⬅️ Add this
  updateLiveStats();                  // ⬅️ And this

  drawAutoRoute(waypoints);
  updateStatsBar();
  updateSaveButtonVisibility();
    refreshElevationUI();
    updateChevronVisibility();
    
});


}

            
            
      
      function toggleMapStyle() {
  if (currentStyle === 'outdoors') {
    map.setStyle('mapbox://styles/mapbox/satellite-streets-v12');
    currentStyle = 'satellite';
  } else {
    map.setStyle('mapbox://styles/mapbox/outdoors-v12');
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
    mode = "manual";
    btn.classList.add('active');

    if (isDrawingEnabled) {
      isDrawingEnabled = false;
      map.dragPan.enable();
      map.touchZoomRotate.enable();
      map.scrollZoom.enable();
      map.doubleClickZoom.enable();
      const drawBtn = document.getElementById('drawButton');
      if (drawBtn) drawBtn.classList.remove('active');
    }
  } else {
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
    map.easeTo({ pitch: 30, bearing: 0, duration: 800 });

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

  // Show if we have enough points in manual mode
  if (segmentIds.length >= 1 || segmentData.length >= 1 || controlPoints.length >= 2 || waypoints.length >= 2) {
  //  saveButton.style.display = 'flex';
  } else {
  //  saveButton.style.display = 'none';
  }
}


function updateSmartAdjustButtonState() {
  const btn = document.getElementById('smartAdjustButton');
  if (!btn) return;

  if (waypoints.length >= 2) {
    btn.disabled = false;
    btn.style.opacity = '1';
    btn.style.pointerEvents = 'auto';
  } else {
    btn.disabled = true;
    btn.style.opacity = '0.4';
    btn.style.pointerEvents = 'none';
  }
}

      
      
      
function applySmartAdjust() {
  if (!waypoints || waypoints.length < 2) {
    alert("You need at least 2 points before adjusting the route.");
    return;
  }

  const prefs = {
    distance: document.getElementById('adjustDistance').value,
    elevation: document.getElementById('adjustElevation').value,
    scenic: document.getElementById('adjustScenic').value,
    shape: document.getElementById('adjustShape').value
  };

  showOverlay("Adjusting your route...");

  fetch('ai_adjust_route.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      waypoints: waypoints,
      preferences: prefs
    })
  })
    .then(res => res.json())
    .then(data => {
  hideOverlay();
  closeSmartAdjustModal();

  if (!data.success || !data.route || data.route.length < 2) {
    alert("AI couldn't adjust the route. Try different settings.");
    return;
  }

  // Remove all old markers
  markers.forEach(m => m.remove());
  markers = [];

  // Replace route
  waypoints = [...data.route];
      liveCoords = [...data.route];
  drawAutoRoute(waypoints);

  // Add start + end markers again
  if (waypoints.length > 0) createMarker(waypoints[0]); // Start (green)
  if (waypoints.length > 1) createMarker(waypoints[waypoints.length - 1]); // End (black)

  updateSaveButtonVisibility();
  updateLiveStats();
  showToast("Smart route adjusted!");
})

    .catch(() => {
      hideOverlay();
      alert("Something went wrong adjusting the route.");
    });
}

      
      
      
function addWaypoint(lng, lat) {
  snapToPath([lng, lat]).then(snapped => {
    if (!snapped) {
      alert("Couldn't find a walkable path there.");
      return;
    }

    controlPoints.push(snapped);
    createMarker(snapped);
    actionHistory.push({ type: "add", index: controlPoints.length - 1 });

    if (controlPoints.length > 1) {
      const prev = controlPoints[controlPoints.length - 2];
      fetchSegment(prev, snapped).then(segment => {
        segmentData.push(segment);
        redrawRoute();
        updateSaveButtonVisibility(); // ✅ added
          updateSmartAdjustButtonState();
      });
    } else {
      redrawRoute();
      updateSaveButtonVisibility(); // ✅ added
        updateSmartAdjustButtonState();
    }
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
      updateChevronVisibility();
      

    })
    .catch(error => {
      console.error("Error fetching route:", error);
      alert("There was a problem getting the walking route.");
    });
}

      
   function createMarker(coord) {
  const el = document.createElement('div');
  el.style.width = '13px';
  el.style.height = '13px';
  el.style.borderRadius = '50%';

  if (markers.length === 0) {
    el.style.backgroundColor = '#90EE90';       // Light green
    el.style.border = '2px solid black';        // Black border
  } else {
    el.style.backgroundColor = 'black';         // Other markers
    el.style.border = 'none';
  }


  const marker = new mapboxgl.Marker({ element: el, draggable: true })
    .setLngLat(coord)
    .addTo(map);

  markers.push(marker);

  marker.on('dragstart', () => {
    showToast("Drag to reposition waypoint...");
  });

marker.on('dragend', () => {
  const lngLat = marker.getLngLat();
  const index = markers.indexOf(marker);
  if (index === -1) return;

  snapToPath([lngLat.lng, lngLat.lat]).then(snapped => {
    if (!snapped) {
      showToast("Could not snap to a walkable path.");
      marker.setLngLat(controlPoints[index]);
      return;
    }

    marker.setLngLat(snapped);
   
      actionHistory.push({
  type: "drag",
  index,
  from: [...controlPoints[index]],
  to: [...snapped]
});
controlPoints[index] = snapped;

      
controlPoints[index] = snapped;


    const updates = [];

    if (index > 0) {
      updates.push(
        fetchSegment(controlPoints[index - 1], controlPoints[index])
          .then(segment => segmentData[index - 1] = segment)
      );
    }

    if (index < controlPoints.length - 1) {
      updates.push(
        fetchSegment(controlPoints[index], controlPoints[index + 1])
          .then(segment => segmentData[index] = segment)
      );
    }

    Promise.all(updates).then(() => {
      redrawRoute();
    });
  });
});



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

      
      let liveCoords = [];

function updateLiveStats() {
  if (liveCoords.length < 2) return;

  const totalDistance = getTotalDistanceFromCoords(liveCoords) / 1000;

    animateNumber(
  document.getElementById('liveDistance'),
  parseFloat(document.getElementById('liveDistance').dataset.val || 0),
  totalDistance,
  ' km'
);
document.getElementById('liveDistance').dataset.val = totalDistance;

    
updateEstimatedTime(totalDistance);

getMapboxElevationGain(liveCoords).then(gain => {
  animateNumber(
  document.getElementById('liveElevation'),
  parseFloat(document.getElementById('liveElevation').dataset.val || 0),
  gain,
  ' m'
);
document.getElementById('liveElevation').dataset.val = gain;

});


  document.getElementById('liveStatsPanel').classList.add('visible');

    refreshElevationUI();
    updateChevronVisibility();
}

function getTotalDistanceFromCoords(coords) {
  let total = 0;
  for (let i = 1; i < coords.length; i++) {
    total += getDistance(coords[i - 1], coords[i]);
  }
  return total;
}

async function getMapboxElevationGain(coords) {
  const accessToken = mapboxgl.accessToken;
  const zoom = 14;
  let elevations = [];


  for (const [lng, lat] of coords) {
    // Convert to tile coordinates
    const tileX = (lng + 180) / 360 * Math.pow(2, zoom);
    const tileY = (1 - Math.log(Math.tan(lat * Math.PI / 180) + 1 / Math.cos(lat * Math.PI / 180)) / Math.PI) / 2 * Math.pow(2, zoom);

    const xTile = Math.floor(tileX);
    const yTile = Math.floor(tileY);

    // Pixel within the tile (0–511 for @2x tiles)
    const pixelX = Math.floor((tileX - xTile) * 512);
    const pixelY = Math.floor((tileY - yTile) * 512);

    const url = `https://api.mapbox.com/v4/mapbox.terrain-rgb/${zoom}/${xTile}/${yTile}@2x.pngraw?access_token=${accessToken}`;

    try {
      const res = await fetch(url);
      const blob = await res.blob();
      const imageBitmap = await createImageBitmap(blob);
      const canvas = new OffscreenCanvas(512, 512);
      const ctx = canvas.getContext('2d');
      ctx.drawImage(imageBitmap, 0, 0);
      const data = ctx.getImageData(pixelX, pixelY, 1, 1).data;

      // Decode RGB → metres
      const elevation = -10000 + ((data[0] * 256 * 256 + data[1] * 256 + data[2]) * 0.1);
      elevations.push(elevation);
    } catch {
      elevations.push(0);
    }
  }

  let gain = 0;
  for (let i = 1; i < elevations.length; i++) {
    const diff = elevations[i] - elevations[i - 1];
    if (diff > 1) gain += diff;
  }

  return gain;
}


      
function downsampleForChart(coords, everyN = 10) {
  if (coords.length <= everyN) return coords;
  return coords.filter((_, i) => i % everyN === 0 || i === coords.length - 1);
}      
function drawAutoRoute(coords) {
  if (map.getLayer('route')) map.removeLayer('route');
  if (map.getSource('route')) map.removeSource('route');

  map.addSource('route', {
    type: 'geojson',
    data: {
      type: 'Feature',
      geometry: { type: 'LineString', coordinates: coords }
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
    refreshElevationUI();
    updateChevronVisibility();
}



  
      
function clearRoute() {
  if (!confirm("Clear everything and start again?")) return;

  // Clear map layers and sources
  if (map.getLayer('route')) map.removeLayer('route');
  if (map.getSource('route')) map.removeSource('route');

  if (map.getLayer('route-return')) map.removeLayer('route-return');
  if (map.getSource('route-return')) map.removeSource('route-return');

  if (map.getLayer('freehand-preview')) map.removeLayer('freehand-preview');
  if (map.getSource('freehand-preview')) map.removeSource('freehand-preview');

  segmentIds.forEach(id => {
    if (map.getLayer(id)) map.removeLayer(id);
    if (map.getSource(id)) map.removeSource(id);
  });

  // Remove all markers
  markers.forEach(m => m.remove());

  // Reset all variables
  waypoints = [];
  controlPoints = [];
  segmentData = [];
  markers = [];
  segmentIds = [];
  actionHistory = [];
  freehandCoords = [];
  freehandSegments = [];
  liveCoords = [];
  isLoopedBack = false;
  loopReturnCoords = [];
  routeLine = null;

  // Reset UI
document.getElementById('liveStatsPanel').classList.remove('visible');

  document.getElementById('statsBar').style.display = 'none';
  updateSaveButtonVisibility();
updateSmartAdjustButtonState();
  showToast("Route cleared. Start fresh!");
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
  if (actionHistory.length === 0) {
    showToast("Nothing to undo.");
    return;
  }

  const last = actionHistory.pop();

  if (last.type === "add") {
    // Remove marker and point
    const m = markers[last.index];
    if (m) m.remove();
    markers.splice(last.index, 1);
    controlPoints.splice(last.index, 1);
    segmentData.splice(last.index - 1, 1); // remove trailing segment
  }

  else if (last.type === "drag") {
    // Revert marker + update affected segments
    controlPoints[last.index] = last.from;
    markers[last.index].setLngLat(last.from);

    const updates = [];

    if (last.index > 0) {
      updates.push(fetchSegment(controlPoints[last.index - 1], controlPoints[last.index])
        .then(seg => segmentData[last.index - 1] = seg));
    }

    if (last.index < controlPoints.length - 1) {
      updates.push(fetchSegment(controlPoints[last.index], controlPoints[last.index + 1])
        .then(seg => segmentData[last.index] = seg));
    }

    Promise.all(updates).then(redrawRoute);
    return; // prevent redraw below from happening immediately
  }

else if (last.type === "freehand") {
  // Remove the last segment from the list
  freehandSegments.pop();

  // Rebuild waypoints from all remaining segments
  waypoints = [];
  freehandSegments.forEach(segment => {
    waypoints.push(...segment);
  });

  // Update liveCoords and redraw
  liveCoords = [...waypoints];
  drawAutoRoute(waypoints);
  updateLiveStats();
  updateSaveButtonVisibility();
  updateSmartAdjustButtonState();
  //showToast("Removed last freehand segment.");
  return;
}



  redrawRoute();
  updateSaveButtonVisibility();
    updateSmartAdjustButtonState();
    refreshElevationUI();
    updateChevronVisibility();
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

    // Calculate reverse path (excluding final point to avoid duplicate)
    loopReturnCoords = [...waypoints].slice(0, -1).reverse();

    // Add dashed return line visually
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

    // 📌 Append the return route to liveCoords for stats
    liveCoords = [...waypoints, ...loopReturnCoords];

  } else {
    // Remove return path
    if (map.getLayer('route-return')) map.removeLayer('route-return');
    if (map.getSource('route-return')) map.removeSource('route-return');

    isLoopedBack = false;
    loopReturnCoords = [];

    // 📌 Restore liveCoords to original
    liveCoords = [...waypoints];
  }

  updateLiveStats();
     refreshElevationUI();
     updateChevronVisibility();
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
  gain = Number.isFinite(gain) ? Math.round(gain) : 0;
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
          window.location.href = 'home-route.php?options=1&ID=' + routeId;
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
        
        
function showOverlay(message = "Loading Route Drawer...") {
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
let freehandSegments = [];
      
      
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
    pitch: 30,
    bearing: 0,
    duration: 800
  });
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
  <div id="overlayMessage">Loading Route Drawer...</div>
</div>

    
    
    
<div id="tutorialOverlay" style="
  display: none;
  position: fixed;
  top: 0; left: 0; width: 100vw; height: 100vh;
  background: rgba(0, 0, 0, 0.7);
  z-index: 99990;
  pointer-events: none;
"></div>
    
    
    
    
<button id="skipTutorialBtn" onclick="endTutorial()" style="
  position: fixed;
  top: 140px;
  left: 50%;
  transform: translateX(-50%);
  background: white;
  color: black;
  border: none;
  border-radius: 6px;
  padding: 8px 14px;
  font-size: 14px;
  font-weight: bold;
  z-index: 99999;
  box-shadow: 0 2px 6px rgba(0,0,0,0.2);
  display: none;
">Skip Tutorial</button>

<div id="liveStatsPanel" class="collapsed">

  <div class="stats-row">
    <div class="stat">
      <div class="stat-label"><i class='fa fa-route'></i> Distance</div>
      <div class="stat-value" id="liveDistance">—</div>
    </div>

    <div class="stat">
      <div class="stat-label"><i class='fa fa-mountain'></i> Elevation</div>
      <div class="stat-value" id="liveElevation">—</div>
    </div>

    <div class="stat">
      <div class="stat-label"><i class='fa fa-clock'></i> Time</div>
      <div class="stat-value" id="liveTime">—</div>
    </div>

    <button id="statsChevron" onclick="toggleStatsExpand()">
      <i class="fa-light fa-chevron-up"></i>
    </button>
  </div>

  <!-- EXPANDABLE CONTENT -->
  <div id="elevationPanel">
<div id="elevationChartWrap">
  <canvas id="elevationChart"></canvas>
</div>

<button id="saveRouteBtn" onclick="saveRoute()">
  Save Route
</button>

 
</div>
    
    
</div>


    
</body>
</html>


<script>
function loadLandmarksOnMap() {
  fetch('api/fetch_landmarks.php')
    .then(res => res.json())
    .then(landmarks => {
      if (!Array.isArray(landmarks)) return;

      landmarks.forEach(lm => {
const container = document.createElement('div');
container.className = 'landmark-wrapper';

const image = document.createElement('div');
image.className = 'landmark-marker';
image.style.backgroundImage = `url('${lm.image}')`;

const label = document.createElement('div');
label.className = 'landmark-label';
label.innerText = lm.name;

container.appendChild(image);
container.appendChild(label);

const marker = new mapboxgl.Marker({
  element: container,
  anchor: 'bottom'
})
.setLngLat([lm.lng, lm.lat])
.addTo(map);








        landmarkMarkers.push({ marker, element: container });
      });

      updateLandmarkVisibility(); // initial visibility check
    });
}

    
    
    function updateLandmarkVisibility() {
  const currentZoom = map.getZoom();
  const visible = currentZoom >= 14; // adjust threshold if needed

  landmarkMarkers.forEach(({ element }) => {
    element.style.display = visible ? 'block' : 'none';
  });
}

    
const buttonTips = [
  { selector: '.fab-middle', text: '✏️ Tap here to start creating your route.' },
  { selector: '#drawButton', text: '🖊️ Free-draw your own route with your finger.' },
  { selector: '#mapButton', text: '🗺️ Switch map style.' },
  { selector: '.fab-blue', text: '🏔️ Toggle 3D terrain view.' },
  { selector: '#clearButton', text: '↩️ Undo your last point.' },
  { selector: '#loopButton', text: '🔁 Loop route back to start.' },
  { selector: '#smartAdjustButton', text: '✨ Use Smart Adjust to modify your route.' },
  { selector: '.fab-left', text: '🗑️ Clear your route and start again.' }
];


let tutorialActive = true;

function showTipsSequentially(index = 0) {
  if (!tutorialActive) return;

  const overlay = document.getElementById('tutorialOverlay');
  const skipBtn = document.getElementById('skipTutorialBtn');
  if (!overlay || !skipBtn) return;

  // If we've finished all tips, end tutorial
  if (index >= buttonTips.length) {
    endTutorial();
    return;
  }

  const { selector, text } = buttonTips[index];
  const button = document.querySelector(selector);

  // If button not found, skip to next
  if (!button) {
    showTipsSequentially(index + 1);
    return;
  }

  // Show overlay and skip button
  overlay.style.display = 'block';
  skipBtn.style.display = 'block';

  // Remove previous highlights and tips
  document.querySelectorAll('.tutorial-tip').forEach(el => el.remove());
  document.querySelectorAll('.tutorial-highlight').forEach(el => el.classList.remove('tutorial-highlight'));

  // Highlight current button
  button.classList.add('tutorial-highlight');

  // Create centered tooltip
  const tip = document.createElement('div');
  tip.className = 'tutorial-tip';
  tip.innerText = text;
  tip.style.top = 'calc(50% + 250px)';
  tip.style.left = '50%';
  tip.style.transform = 'translate(-50%, -50%)';
  document.body.appendChild(tip);

  // Move to next step after delay (unless tutorial was skipped)
  setTimeout(() => {
    if (!tutorialActive) return;
   
      tip.remove();
button.classList.remove('tutorial-highlight');

// If we force-shown a button, hide it again
if (button.dataset.forceShown === 'true') {
  button.style.display = 'none';
  delete button.dataset.forceShown;
}

      
    showTipsSequentially(index + 1);
  }, 2500);
}


function endTutorial() {
  tutorialActive = false; // 🛑 prevent any further steps
 document.querySelectorAll('.tutorial-tip').forEach(el => el.remove());
document.querySelectorAll('.tutorial-highlight').forEach(el => el.classList.remove('tutorial-highlight'));

// Hide anything that was force-shown
document.querySelectorAll('[data-force-shown="true"]').forEach(el => {
  el.style.display = 'none';
  el.removeAttribute('data-force-shown');
});

  document.getElementById('tutorialOverlay').style.display = 'none';
  document.getElementById('skipTutorialBtn').style.display = 'none';
}
    
    
window.addEventListener('DOMContentLoaded', () => {
  updateSmartAdjustButtonState(); // 🟢 Disable button if no route yet
//  setTimeout(() => showTipsSequentially(), 800);
});

    
  document.addEventListener('DOMContentLoaded', () => {
  const flyBtn = document.getElementById('flyToLocationBtn');
  if (!flyBtn) return;

  flyBtn.addEventListener('click', () => {
    // ✅ First: try URL lat/lng
    if (!isNaN(urlLat) && !isNaN(urlLng)) {
      map.flyTo({
        center: [urlLng, urlLat],
        zoom: 15,
        speed: 1.5
      });

      new mapboxgl.Marker({ color: "#007aff" })
        .setLngLat([urlLng, urlLat])
        .addTo(map);

      return;
    }

    // 🔁 Fallback: device geolocation if no URL coords were provided
    if (!navigator.geolocation) {
      alert("Geolocation is not supported by your device.");
      return;
    }

    navigator.geolocation.getCurrentPosition(
      (pos) => {
        const { latitude, longitude } = pos.coords;

        map.flyTo({
          center: [longitude, latitude],
          zoom: 14,
          speed: 1.5
        });

        new mapboxgl.Marker({ color: "#007aff" })
          .setLngLat([longitude, latitude])
          .addTo(map);
      },
      (err) => {
        console.error("Geolocation error:", err);
        alert("Could not get your location.");
      },
      { enableHighAccuracy: true }
    );
  });
});

    
function updateEstimatedTime(distanceKm) {
  // Average walking speed ~5 km/h
  const minutes = Math.round((distanceKm / 5) * 60);
  animateNumber(
  document.getElementById('liveTime'),
  parseFloat(document.getElementById('liveTime').dataset.val || 0),
  minutes,
  ' min'
);
document.getElementById('liveTime').dataset.val = minutes;

}

    
function toggleStatsExpand() {
  const panel = document.getElementById('liveStatsPanel');

  if (panel.classList.contains('collapsed')) {
    panel.classList.remove('collapsed');
    panel.classList.add('expanded');
  } else {
    panel.classList.remove('expanded');
    panel.classList.add('collapsed');
  }
}


</script>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


<script>
let elevationChart;

function updateElevationChart(coords) {

  if (elevationChart) {
  elevationChart.destroy();
  elevationChart = null;
}
  if (!coords || coords.length < 2) return;

  const distances = [0];
  let elevations = [];
  let total = 0;

  for (let i = 0; i < coords.length; i++) {
    if (i > 0) {
      total += getDistance(coords[i - 1], coords[i]) / 1000;
      distances.push(Number(total.toFixed(2)));
    }
    // coords MUST be [lng, lat, elevation]
    elevations.push(coords[i][2] ?? null);
  }
   const maxDistance = distances[distances.length - 1];

  // 🟢 APPLY SMOOTHING HERE (this is the correct spot)
  elevations = smoothElevations(elevations, 4);
  elevations = clampElevationGradient(elevations, distances.map(Number));

  const ctx = document.getElementById('elevationChart');

  if (!elevationChart) {
    elevationChart = new Chart(ctx, {
      type: 'line',
      data: {
        labels: distances,
        datasets: [{
          data: elevations,
          fill: true,
          tension: 0.45,
          pointRadius: 0,
          borderWidth: 2,
          borderColor: '#5fa8ff',
          backgroundColor: 'rgba(95,168,255,0.35)'
        }]
      },
     options: {
  responsive: true,
  maintainAspectRatio: false,
  layout: {
    padding: {
      bottom: 12   // 👈 CRITICAL
    }
  },
  plugins: { legend: { display: false } },
  scales: {
    x: {
  type: 'linear',
  min: 0,
  max: maxDistance,   // 👈 THIS IS THE FIX
  grid: { display: false },
  ticks: {
    maxTicksLimit: 5,
    callback: v => `${v} km`,
    font: { size: 11 }
  }
},

    y: {
      ticks: {
        callback: v => `${Math.round(v)} m`,
        font: { size: 11 }
      }
    }
  }
}

    });
  } else {
    elevationChart.data.labels = distances;
    elevationChart.data.datasets[0].data = elevations;
    elevationChart.update();
  }
}
 
    
function refreshElevationUI() {
  if (!liveCoords || liveCoords.length < 2) return;

  addElevationToWaypoints(liveCoords).then(enriched => {
    updateElevationChart(enriched);
  });
}

    
function smoothElevations(elevations, windowSize = 5) {
  const smoothed = [];

  for (let i = 0; i < elevations.length; i++) {
    let sum = 0;
    let count = 0;

    for (let j = i - windowSize; j <= i + windowSize; j++) {
      if (j >= 0 && j < elevations.length) {
        sum += elevations[j];
        count++;
      }
    }

    smoothed.push(sum / count);
  }

  return smoothed;
}

    
    function clampElevationGradient(elevations, distances, maxSlope = 0.25) {
  const clamped = [...elevations];

  for (let i = 1; i < elevations.length; i++) {
    const deltaElev = clamped[i] - clamped[i - 1];
    const deltaDist = distances[i] - distances[i - 1]; // km

    if (deltaDist <= 0) continue;

    const slope = deltaElev / (deltaDist * 1000);

    if (Math.abs(slope) > maxSlope) {
      clamped[i] =
        clamped[i - 1] +
        Math.sign(deltaElev) * maxSlope * deltaDist * 1000;
    }
  }

  return clamped;
}
function updateChevronVisibility() {
  const chevron = document.getElementById('statsChevron');
  if (!chevron) return;

  chevron.style.display = liveCoords.length >= 2 ? 'block' : 'none';
}
    
function animateNumber(el, from, to, suffix = '', duration = 300) {
  if (!el) return;

  el.classList.remove('animate');
  void el.offsetWidth; // reset animation
  el.classList.add('animate');

  const start = performance.now();

  function tick(now) {
    const progress = Math.min((now - start) / duration, 1);
    const value = from + (to - from) * progress;

    el.textContent =
      suffix === ' km'
        ? value.toFixed(2) + suffix
        : Math.round(value) + suffix;

    if (progress < 1) requestAnimationFrame(tick);
  }

  requestAnimationFrame(tick);
}

    
    
</script>
