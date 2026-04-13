<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/repositories/users.php';

$auth = goguide_auth_user('login2.php');
$db = goguide_db();
$user_id = (int)$auth['user_id'];
$user = $auth['user'];

$firstName = $user['first_name'] ?? '';
$lastName = $user['last_name'] ?? '';
$email = trim((string)($user['email'] ?? ''));
$needsBasicProfile = $firstName === '' || $lastName === '' || $email === '';
$fullName = trim($firstName . ' ' . $lastName);
$username = $user['username'] ?? $fullName;
$premium = (int)($user['premium'] ?? 0);

$profilePicData = goguide_user_latest_profile_picture(
    $user_id,
    goguide_user_display_picture($user)
);
$profilePic = $profilePicData['file_url'];

$followCounts = goguide_user_follow_counts($user_id);
$followers = (int)$followCounts['followers'];
$following = (int)$followCounts['following'];
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,viewport-fit=cover" />
  <title>Routes</title>

  <link href="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.css" rel="stylesheet">
  <script src="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.js"></script>
<link rel="stylesheet" href="https://kit.fontawesome.com/cb63abcb90.css">
  <link rel="stylesheet" href="assets/css/routes-map.css?v=286s4377777" />
</head>
<style>
    .sheet-full { margin-top:-10px;}
    .modal-title {font-size:28px;}
    .rec-badge{
  position:absolute;
  top:12px;
  left:12px;
  background:#ec5e1e;
  color:#fff;
  font-weight:800;
  font-size:12px;
  padding:7px 10px;
  border-radius:999px;
  box-shadow:0 6px 16px rgba(0,0,0,.25);
}
.route-card {
  display: flex;
  flex-direction: column;
  gap: 0;
  align-items: stretch;
  background: transparent;
  border-radius: 0;
  padding: 0;
  margin-bottom: 40px;
  cursor: pointer;
  box-shadow: none;
  border: none;
}

.route-card-image-wrap {
  position: relative;
}

.route-card-image {
  width: 100%;
  aspect-ratio: 1.42 / 1;
  background-size: cover;
  background-position: center;
  background-repeat: no-repeat;
  border-radius: 20px;
  overflow: hidden;
}

.route-card-content {
  padding: 22px 6px 0 6px;
}

.route-card-title {
  font-size: 16px;
  font-weight: 600;
  color: #0c0c0c;
  letter-spacing: -0.02em;
  line-height: 1.2;
  margin-bottom: 10px;
}

.route-card-date {
  font-size: 13px;
  line-height: 1.35;
  color: #8f95ad;
  font-weight: 400;
  margin-bottom: 18px;
}

.route-card-stats {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 14px;
  align-items: start;
}

.route-card-stat .label {
  font-size: 14px;
  line-height: 1.2;
  color: #8f95ad;
  font-weight: 500;
  margin-bottom: 10px;
}

.route-card-stat .value {
  font-size: 13px;
  line-height: 1.1;
  font-weight: 500;
  color: #0c0c0c;
  letter-spacing: -0.02em;
}

.rec-badge {
  position: absolute;
  top: 12px;
  left: 12px;
  background: #ec5e1e;
  color: #fff;
  font-weight: 800;
  font-size: 12px;
  padding: 7px 10px;
  border-radius: 999px;
  box-shadow: 0 6px 16px rgba(0,0,0,.25);
  z-index: 2;
}

@media (max-width: 480px) {
  .route-card-title {
    font-size: 16px;
    margin-top:-10px;
  }

  .route-card-stat .label,
  .route-card-stat .value {
    font-size: 13px;
  }
}

    </style>
<body>
  <div id="map"></div>
    
    <button id="mapStyleBtn" class="locate-btn">
  <i class="fa-solid fa-layer-group"></i>
</button>

    
<button id="locateBtn" class="map-locate-btn">
  <i class="fa-solid fa-location-crosshairs"></i>
</button>
    
  <!-- TOP: search pill -->
  <div class="top-bar" style="margin-top:50px">
    <div class="search-pill">
      <div class="search-icon" aria-hidden="true"><i class='fa fa-solid fa-search'></i></div>
      <input id="searchInput" type="text" placeholder="Search..." autocomplete="off" />
      <button id="searchClear" class="search-clear" type="button" aria-label="Clear search" title="Clear">✕</button>
      <div class="divider"></div>
      <button id="filtersChip" class="plan-new" type="button" style="font-weight:700;font-size:14px">
        <i class='fa-light fa-filter'></i> 
      </button>
    </div>
<style>
  html, body {
  width: 100%;
  max-width: 100%;
  overflow-x: hidden;
    font-family: system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
}

      .chip-row {
  display: flex;
  gap: 10px;
  flex-wrap: nowrap;      /* 👈 prevent wrapping */
  align-items: center;
}
.chip {
  white-space: nowrap;    /* 👈 keep text on one line */
  flex-shrink: 0;         /* 👈 prevent squashing */
}
    
    </style>
    <div class="chip-row">
        
         <button id="planNewBtn" class="chip plan-new" type="button" style='font-size:14px;background-color:#ec5e1e;color:white'>
        <span> <i class='fa fa-plus-circle'></i> Plan New</span>
        
      </button>
        
      <button class="chip" id="radiusChip" type="button" style='font-size:14px'>
        <span id="radiusChipText"> Within 30 miles</span>
        <span class="chev" aria-hidden="true"><i class='fa-light fa-chevron-down'></i></span>
      </button>
<div id="radiusDropdown" class="radius-dropdown" style="margin-left: 135px;">

    <div class="radius-option" data-mi="2">Within 2 miles</div>
  <div class="radius-option" data-mi="5">Within 5 miles</div>
  <div class="radius-option" data-mi="10">Within 10 miles</div>
  <div class="radius-option" data-mi="15">Within 15 miles</div>
  <div class="radius-option" data-mi="30">Within 30 miles</div>
  <div class="radius-option" data-mi="50">Within 50 miles</div>
</div>
<button id="recommendBtn" style='color:black;border-radius:50%;background-color:white;width:40px;height:40px;border:0px;font-size:14px'><i class='fa fa-wand-sparkles'></i></button>
     
     
        
       
        
    </div>
  </div>

  <!-- Route preview card (appears when selecting a marker/list item) -->
  <div class="route-preview" id="routePreview" aria-hidden="true"></div>

  <!-- BOTTOM: routes sheet -->
  <div class="bottom-sheet" id="bottomSheet" data-snap="mid" aria-label="Routes list">
    <div class="sheet-handle-area" id="sheetHandle" role="button" aria-label="Drag list">
      <div class="sheet-handle"></div>
    </div>

      
   


     
      
    <div class="sheet-header">
      <div class="sheet-count">
        <span id="totalCount">0</span> routes in map area
      </div>
      <button class="sheet-full" id="sheetFullBtn" type="button" aria-label="Toggle full screen list" title="Full screen" style="display:none">
      <i class="fa-light fa-chevron-up" style="color:black"></i>
      </button>
    </div>

    
  
      
    <div class="sheet-content" id="sheetContent">
      <!-- cards injected -->
    </div>
  </div>

  <!-- Filters modal sheet -->
  <div class="modal" id="filtersModal" aria-hidden="true">
    <div class="backdrop" id="filtersBackdrop"></div>

    <div class="modal-sheet">
      <div class="modal-top" style="padding-top:60px">
        <div class="modal-title">Filters</div>
        <button class="modal-close" id="filtersClose" type="button"><i class='fa-light fa-times' style="color:black"></i></button>
      </div>

      <div class="modal-body">
        <div class="section">
          <div class="section-title">Difficulty</div>
          <div class="segmented" id="difficultySeg">
            <button data-value="" class="seg on" style='color:black'>Any</button>
            <button data-value="Easy" class="seg" style='color:black'>Easy</button>
            <button data-value="Moderate" class="seg" style='color:black'>Moderate</button>
            <button data-value="Hard" class="seg" style='color:black'>Hard</button>
          </div>
        </div>

        <div class="section">
          <div class="section-title">Route Type</div>
          <select id="routeTypeSelect" class="select">
            <option value="">Any</option>
            <option value="Circular">Circular</option>
            <option value="Out and Back">Out and Back</option>
            <option value="Point to Point">Point to Point</option>
          </select>
        </div>

       

        <div class="section">
          <div class="section-title">Route Distance (mi)</div>
          <div class="two-col">
            <div>
              <label class="label">Min</label>
              <input id="lengthMin" class="input" type="number" min="0" step="0.1" placeholder="0">
            </div>
            <div>
              <label class="label">Max</label>
              <input id="lengthMax" class="input" type="number" min="0" step="0.1" placeholder="60">
            </div>
          </div>
          <!--<div class="hint">Uses your route <strong>distance</strong> field (numeric cast).</div>-->
        </div>

          
       <div class="section">
          <div class="section-title">Activity </div>
           <select id="activitySelect" class="select">>
  <option value="">Any</option>
  <option value="Hiking">Hiking</option>
  <option value="Walking">Walking</option>
  <option value="Running">Running</option>
  <option value="Camping">Camping</option>
</select>
          </div>
        
          
          
        
         <div class="section">
          <div class="section-title">Attraction </div>
         <select id="attractionsSelect" class="select" multiple>
  <option value="">Any</option>
  <?php
  $res = mysqli_query($db, "SELECT name FROM filter_route_attractions WHERE enabled = 1 ORDER BY name ASC");
  while ($row = mysqli_fetch_assoc($res)) {
      $name = htmlspecialchars($row['name']);
      echo "<option value=\"{$name}\">{$name}</option>";
  }
  ?>
</select>

        </div>
      

          
         <div class="section">
          <div class="section-title">Suitability </div>
           <select id="suitabilitySelect" class="select" multiple>
  <option value="">Any</option>
  <?php
  $res = mysqli_query($db, "SELECT name FROM filter_route_suitability WHERE enabled = 1 ORDER BY name ASC");
  while ($row = mysqli_fetch_assoc($res)) {
      $name = htmlspecialchars($row['name']);
      echo "<option value=\"{$name}\">{$name}</option>";
  }
  ?>
</select>

        </div>
      
          
          
          
<div class="section" style="display:none">
  <div class="section-title">Wainwright</div>

  <select id="wainwrightSelect" class="select">
    <option value="">Any</option>

    <?php
    $result = $db->query("SELECT name FROM peak_routes ORDER BY name ASC");
    while ($row = $result->fetch_assoc()) {
        $name = htmlspecialchars($row['name']);
        echo "<option value=\"{$name}\">{$name}</option>";
    }
    ?>
  </select>
</div>


          
          
 <div class="section">
          <div class="section-title">Minimum rating</div>
          <select id="minRatingSelect" class="select">
            <option value="">Any</option>
            <option value="3.5">3.5+</option>
            <option value="4.0">4.0+</option>
            <option value="4.5">4.5+</option>
          </select>
        </div>
          
        <div class="section" style="display:none">
          <div class="section-title">Within radius</div>
          <div class="hint">Distance from your current location</div>
          <input id="radiusSlider" type="range" min="1" max="100" step="1" value="50" class="slider">
          <div class="slider-row">
            <span>1mi</span>
            <span id='radiusValue'>50 mi</span>
            <span >100 mi</span>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button class="btn-clear" id="filtersClear" type="button" style="color:black">Clear</button>
        <button class="btn-apply" id="filtersApply" type="button">Apply</button>
      </div>
    </div>
  </div>
    <?php include('Footer.php'); ?>

  <script src="assets/js/routes-map.js?v=87671011"></script>
    
    <div id="sheetStack"></div>
    
    
    <button id="mapToggleBtn" class="map-toggle-btn">
  <i class='fa fa-map'></i> Map
</button>
    
</body>
</html>

<script>
function appNav(action) {
  if (
    window.webkit &&
    window.webkit.messageHandlers &&
    window.webkit.messageHandlers.appNavigation
  ) {
    window.webkit.messageHandlers.appNavigation.postMessage({
      action: action
    });
  }
}
</script>

<script>
window.OPEN_SHEET_CONFIG = {
    firstDirection: "right",
    nestedDirection: "bottom",
    hideTabBar: true,
    closeIconColor: "black"
};
</script>
<script src="assets/js/functions/open-sheet.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    if (<?= $needsBasicProfile ? 'true' : 'false' ?>) {
        if (window.GoGuideSheets) {
            window.GoGuideSheets.configure({ hideTabBar: false });
        }
        openSheet("complete_basic_profile.php?embedded=1&v=" + Date.now());
        if (window.GoGuideSheets) {
            window.GoGuideSheets.configure({ hideTabBar: true });
        }
    }
});
</script>
<script>
document.addEventListener("DOMContentLoaded", function(){

    const btn = document.getElementById("recommendBtn");

    if(btn){
        btn.addEventListener("click", function(){
          openSheet("recommended-routes.php?v=" + Date.now());
        });
    }

});
</script>
<script>
window.closeAllSheetsAndStartRoute = function(payload) {
  function finish() {
    if (window.webkit && window.webkit.messageHandlers && window.webkit.messageHandlers.openRoute) {
      window.webkit.messageHandlers.openRoute.postMessage(payload);
    } else {
      console.log("openRoute bridge not available in parent");
    }
  }

  if (window.GoGuideSheets) {
    window.GoGuideSheets.closeAllSheets({ afterClose: finish });
    return;
  }

  finish();
};

window.addEventListener("focus", function () {
  if (window.GoGuideSheets && window.GoGuideSheets.getEntries().length === 0) {
    appNav("showTabBar");
  }
});
</script>

<script>
document.addEventListener("DOMContentLoaded", function () {
    if (
        window.webkit &&
        window.webkit.messageHandlers &&
        window.webkit.messageHandlers.userContext
    ) {
        window.webkit.messageHandlers.userContext.postMessage({
            user_id: <?= json_encode((string)$user_id) ?>,
            name: <?= json_encode($fullName) ?>,
            username: <?= json_encode($username) ?>,
            followers: <?= (int)$followers ?>,
            following: <?= (int)$following ?>,
            profile_pic: <?= json_encode($profilePic) ?>,
            premium: <?= (int)$premium ?>
        });

        console.log("Sent userContext to iOS app");
    } else {
        console.log("userContext bridge not available");
    }
});
</script>


1
