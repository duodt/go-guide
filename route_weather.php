<?php

require_once __DIR__ . '/includes/config.php';

declare(strict_types=1);

$showBackButton = isset($_GET['options']) && $_GET['options'] == 1;

// determine premium from session (same pattern as your other pages)
$premium = 0;
$userToken = $_COOKIE['tkn'] ?? '';
if ($userToken !== '') {
  $db = goguide_db();
  if (!$db->connect_error) {
    $db->set_charset("utf8mb4");
    $tok = $db->real_escape_string($userToken);
    $res = $db->query("SELECT u.premium 
                       FROM session_tokens st 
                       JOIN users u ON st.user_id=u.id 
                       WHERE st.session_token='{$tok}' LIMIT 1");
    if ($res && $row = $res->fetch_assoc()) $premium = (int)$row['premium'];
  }
}

$routeId = $_GET['id'] 
        ?? $_GET['ID'] 
        ?? '';
$rand    = $_GET['Rand'] ?? '';
?>


<script>
// Default from URL
let routeIdn = new URLSearchParams(window.location.search).get('ID') || "";


</script>


<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" />
  <title>Route Weather</title>

  <!-- Font Awesome for icons -->
  <script src="https://kit.fontawesome.com/92727ac460.js" crossorigin="anonymous"></script>

  <link href="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.css" rel="stylesheet">
  <script src="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.js"></script>

  <style>
    :root{
      --bg:#ffffff; --ink:#101114; --sub:#596072;
      --chip:#f5f6f8; --line:#eceef2; --brand:#12b281;
      --sheet-bg:#fff; --shadow:0 -14px 30px rgba(16,17,20,.18);
    }
    *{box-sizing:border-box}
    html,body{height:100%;margin:0;background:var(--bg);color:var(--ink);font-family:Inter,system-ui,Arial,sans-serif;}

    /* ====== Map area (fixed) ====== */
    #mapHeader{position:fixed; inset:0 0 auto 0; height:64vh;}
    #map{position:absolute; inset:0;}

    /* ===== merged legend + overlay chips ===== */
    #wxControl{
      position:absolute; left:12px; right:12px; bottom:122px; z-index:5;
      display:flex; flex-wrap:wrap; align-items:center; gap:10px;
      padding:10px 12px; border-radius:14px; color:#fff;
      background:rgba(16,17,20,.55); backdrop-filter:saturate(140%) blur(6px);
      box-shadow:0 0 0 1px rgba(255,255,255,.15) inset;
    }
    #wxControl .left{display:flex; align-items:center; gap:10px; flex:1 1 260px; min-width:240px;}
    #wxControl .lab{font-weight:700; font-size:13px;}
    #wxControl .grad{display:flex; align-items:center; gap:8px; min-width:0;}
    #wxControl .gradBar{
      width:clamp(140px, 100vw, 240px);
      height:10px; border-radius:999px; overflow:hidden;
      background:linear-gradient(90deg,
    #05224d 0%,   /* -40°C */
    #0c5da5 12%,
    #2c7bb6 25%,  /* -20 */
    #abd9e9 37%,
    #ffffbf 50%,  /* 0 */
    #fee090 62%,
    #fdae61 75%,  /* 20 */
    #f46d43 87%,
    #a50026 100%  /* 40 */
  );
      box-shadow: inset 0 0 0 1px rgba(255,255,255,.25);
    }
    #wxControl .scale{display:flex; align-items:center; gap:6px; font-size:12px; opacity:.9; white-space:nowrap}
    #wxControl .chips{display:flex; flex-wrap:wrap; gap:8px; margin-left:auto;}
    .chip{
      background:#fff; color:#111; border:1px solid #dfe3ea; border-radius:999px;
      padding:6px 10px; font-size:12px; cursor:pointer;
    }
    .chip.active{border-color:#fff; background:rgba(255,255,255,.92);}

    /* ====== Bottom sheet ====== */
    #wxSheet{
      position:fixed; left:0; right:0; bottom:0; z-index:6;
      height:80vh; background:var(--sheet-bg);
      border-radius:18px 18px 0 0; box-shadow:var(--shadow);
      transform:translateY(32vh); will-change:transform; touch-action:none;
      display:flex; flex-direction:column;
    }
    #dragHandle{width:46px; height:5px; border-radius:999px; background:#d8dde4; margin:10px auto 6px;}
    #sheetScroll{overflow:auto; -webkit-overflow-scrolling:touch; padding:12px 16px 28vh;}
    h3{margin:0 0 10px 0; font-size:18px;}
    .block{margin:40px 0 14px 0;}
    .grid{display:grid; grid-template-columns:1fr 1fr; gap:10px;}
    @media(min-width:800px){ .grid{grid-template-columns:repeat(3,1fr);} }
    .card{border:1px solid var(--line); border-radius:14px; padding:14px;}
    .k{color:var(--sub); font-size:12px; margin-bottom:6px;}
    .v{font-size:22px; font-weight:700; line-height:1.1;}
    .s{color:var(--sub); font-size:12px; margin-top:4px;}

    .titleRow{display:flex; justify-content:space-between; align-items:center; gap:12px; margin:6px 0 10px}
    .trailTitle{font-weight:800; font-size:18px;}
    .pills{display:flex; gap:8px; flex-wrap:wrap;}
    .pill{background:var(--chip); border-radius:8px; padding:6px 8px; font-size:12px;}
    .badge{display:inline-block; background:#e8fff6; color:#0a7a58; border:1px solid #baf0dd; border-radius:8px; padding:6px 8px; font-size:12px}

    /* hourly strip */
    .hourly{display:flex; overflow:auto; gap:10px; padding:2px 2px 6px;}
    .hr{min-width:62px; text-align:center; border:1px solid var(--line); border-radius:10px; padding:8px}
    .hr img{width:26px; height:26px; display:block; margin:2px auto}

    /* 7-day list */
    .seven .row{display:flex; align-items:center; gap:10px; padding:10px 0; border-bottom:1px solid #f0f2f6;}
    .bar{height:6px; background:#ebeff5; border-radius:6px; position:relative; overflow:hidden}
    .bar span{position:absolute; inset:0 auto 0 0; width:40%; background:linear-gradient(90deg,#4fc3f7,#fbc02d); border-radius:6px}
    .w-100{width:100%; min-width:0;}
    .muted{color:#8a93a6}

    .tempCell{white-space:nowrap; flex:0 0 auto; min-width:84px; text-align:right}
    @media (max-width:380px){ .tempCell{min-width:72px; font-size:14px} }

    /* route temp badges */
    .marker-label{
      background:#111; color:#fff; border-radius:10px; padding:4px 7px;
      font-size:12px; line-height:1; box-shadow:0 2px 10px rgba(0,0,0,.28);
    }

    /* simple top safe area on iOS */
    .safeTop{position:fixed; inset:0 0 auto 0; height:env(safe-area-inset-top); background:transparent; z-index:7}

    /* Map height */
    #map{ height:56vh; }

    /* ===== Summary Header ===== */
    #summaryHeader{ padding:12px 14px 18px; border-bottom:1px solid var(--line); }
    #summaryRow{ display:flex; align-items:center; gap:12px; margin-bottom:14px; }
    #summaryCurTemp{ font-size:42px; font-weight:800; line-height:1; }
    #summaryCondition{ font-size:20px; font-weight:600; line-height:1.1; white-space:nowrap; }
    #summaryHeader .summary-grid{ display:grid; grid-template-columns:repeat(2,1fr); gap:12px; }
    #summaryHeader .summary-card{ background:var(--chip); border-radius:12px; padding:10px; text-align:center; }
    #summaryHeader .summary-card .icon i{ font-size:18px; }
    #summaryHeader .summary-card .label{ font-size:12px; color:var(--sub); }
    #summaryHeader .summary-card .value{ font-size:16px; font-weight:600; margin-top:2px; }

    /* Air quality card */
    .aq-card{ background:#f3f7f5; border-radius:18px; padding:14px; }
    .aq-row{ display:flex; align-items:center; gap:14px; margin-bottom:8px; }
    #aqQualityText{ font-weight:700; font-size:18px; }
    .aq-scale{ position:relative; flex:1; height:10px; border-radius:999px; }
    .aq-grad{ position:absolute; inset:0; border-radius:999px;
      background:linear-gradient(90deg,#48d1c8,#95e06b,#ffd34d,#ff944d,#ff4d7a,#7a3df2);
      box-shadow: inset 0 0 0 1px rgba(0,0,0,.05); }
    .aq-tick{ position:absolute; top:50%; width:2px; height:18px; background:#2a2f36; border-radius:2px; transform:translate(-1px,-50%); left:50%; }

    /* Sun & moon card */
    .sun-card{ background:#0f1a28; color:#e1e7ee; border-radius:18px; padding:16px; }
    .sun-meta{ display:flex; justify-content:space-between; align-items:flex-start; margin-top:4px; color:#b9c3cf; }
    .sun-time{ font-size:18px; font-weight:700; color:#e1e7ee; }
    .sun-ico{ color:#b9c3cf; margin:0 6px; vertical-align:middle; }
    .sun-side{ display:flex; align-items:center; gap:8px; }
    .sun-daylight{ text-align:center; color:#b9c3cf; font-size:14px; margin-top:8px; }
    .moon-line{ margin-top:12px; padding-top:12px; border-top:1px solid rgba(255,255,255,.08); color:#b9c3cf; }

    /* Route conditions list */
.rc-list{ display:flex; flex-direction:column; gap:4px; }
.rc-row{
  display:flex; align-items:center; gap:12px;
  padding:12px 4px; border-bottom:1px solid #f0f2f6;
}
.rc-row:last-child{ border-bottom:none; }
.rc-ico{
  width:44px; height:44px; border-radius:12px;
  background:var(--chip); display:flex; align-items:center; justify-content:center;
  color:#2a313c;
}
.rc-ico i{ font-size:18px; }
.rc-label{ flex:1; color:var(--sub); font-size:14px; }
.rc-val{ font-weight:700; font-size:16px; white-space:nowrap; }

/* stack legend bar over ticks */
#wxControl .grad{
  display:inline-flex;
  flex-direction:column;     /* <-- was row */
  align-items:stretch;
  gap:6px;                   /* space between bar and labels */
  min-width:0;
}

/* keep a fixed, predictable width for both */
#wxControl .gradBar{
  width:clamp(160px, 42vw, 320px);
  height:10px;
  border-radius:999px;
  overflow:hidden;
  background:linear-gradient(90deg,
    #05224d 0%,
    #0c5da5 12%,
    #2c7bb6 25%,
    #abd9e9 37%,
    #ffffbf 50%,
    #fee090 62%,
    #fdae61 75%,
    #f46d43 87%,
    #a50026 100%
  );
  box-shadow: inset 0 0 0 1px rgba(255,255,255,.25);
}

/* ticks UNDER the bar */
#wxControl .scale{
  width:100%;
  display:grid;
  grid-template-columns:repeat(5, 1fr);  /* −40 −20 0 20 40 */
  font-size:12px;
  opacity:.95;
  font-variant-numeric:tabular-nums;
}
#wxControl .scale span{ justify-self:center; }

/* let the legend fill the control */
#wxControl .left{ flex:1 1 auto; min-width:0; }
#wxControl .grad{ display:flex; flex-direction:column; gap:6px; flex:1 1 auto; min-width:0; }
#wxControl .gradBar{ width:100%; height:10px; border-radius:999px; overflow:hidden; }
/* your gradient stays; update colors later if you want MapTiler’s exact ramp */
#wxControl .scale{ width:100%; display:grid; grid-template-columns:repeat(5,1fr); }
#wxControl .scale span{ justify-self:center; }

/* legend layout: full width */
#wxControl .left{ flex:1 1 auto; min-width:0; }
#wxControl .grad{ display:flex; flex-direction:column; gap:6px; flex:1 1 auto; min-width:0; }
#wxControl .gradBar{
  position:relative;         /* to position the pointer */
  width:100%;                /* full width */
  height:10px;
  border-radius:999px;
  overflow:hidden;
  /* OWM-like ramp (blue → teal/green → yellow/orange → red) */
  background:linear-gradient(90deg,
    #2c7bb6 0%,   /* cold blue  */
    #abd9e9 18%,
    #66c2a5 32%,  /* cyan/teal  */
    #1a9850 45%,  /* green      */
    #fee08b 60%,  /* yellow     */
    #fdae61 75%,  /* orange     */
    #d73027 100%  /* hot red    */
  );
  box-shadow: inset 0 0 0 1px rgba(255,255,255,.25);
}

/* ticks under the bar */
#wxControl .scale{ width:100%; display:grid; grid-template-columns:repeat(5,1fr); font-size:12px; opacity:.95; font-variant-numeric:tabular-nums; }
#wxControl .scale span{ justify-self:center; }

/* the white temperature pointer */
#tempTick{
  position:absolute; top:-2px; bottom:-2px;
  width:2px; background:#fff; border-radius:2px;
  left:50%; /* JS will update this */
  box-shadow:0 0 0 1px rgba(0,0,0,.35);
}
/* Back FAB: white circle on top-left over the map */
.back-fab{
  position:absolute;
  top:50px;
  left:12px;
  width:44px; height:44px;
  border:0; border-radius:999px;
  background:#fff; color:#111;
  display:flex; align-items:center; justify-content:center;
  box-shadow:0 6px 18px rgba(16,17,20,.18), 0 0 0 1px rgba(0,0,0,.06);
  z-index:15;              /* above Mapbox UI */
  cursor:pointer;
}

.back-fab i{ font-size:18px; line-height:1; }

.back-fab:focus{
  outline:none;
  box-shadow:0 0 0 3px rgba(18,178,129,.35), 0 6px 18px rgba(16,17,20,.18);
}

.back-fab:active{ transform:translateY(1px); }
   
      
/* ===== Rain legend (AllTrails-style) ===== */
#rainLegend{
  position:absolute; left:12px; right:12px; bottom:14px; z-index:6;
  padding:12px 14px; border-radius:16px;
  background:rgba(16,17,20,.85); color:#fff;
  box-shadow:0 10px 24px rgba(0,0,0,.28), 0 0 0 1px rgba(255,255,255,.08) inset;
  display:none; /* shown when layer is visible */
}
#rainLegend .bar{
  position:relative; height:12px; border-radius:999px; overflow:hidden;
  /* green→yellow→orange (rain) → magenta (mix) → blue→pink (snow) */
  background:linear-gradient(90deg,
    #e9e96a 0%, #e9e96a 20%, #f09a2f 38%,
    #c341a4 52%,                  /* wintry mix bridge */
    #5aa8ff 72%, #e89af7 100%     /* snow */
  );
  box-shadow:inset 0 0 0 1px rgba(255,255,255,.25);
}
#rainLegend .labels{
  display:flex; justify-content:space-between; align-items:center;
  font-size:12px; margin-top:8px; opacity:.95;
}
#rainLegend .labels span{white-space:nowrap; font-weight:600}
  
.legend[hidden]{display:none;}

.rainBar{
  width:100%; height:10px; border-radius:999px; overflow:hidden;
  background:linear-gradient(90deg,
    #f5f5b0 0%, #e9e96a 20%, #f09a2f 38%,   /* rain: green → yellow → orange */
    #c341a4 52%,                             /* wintry mix bridge (magenta)   */
    #5aa8ff 72%, #e89af7 100%               /* snow: blue → pink             */
  );
  box-shadow:inset 0 0 0 1px rgba(255,255,255,.25);
}
#wxControl .labels{display:flex; justify-content:space-between; font-size:12px; opacity:.95;}
    
/* Top-right FAB */
.overlay-fab{
  position:absolute; top:50px; right:12px;
  width:44px; height:44px; border:0; border-radius:999px;
  background:#fff; color:#111; display:flex; align-items:center; justify-content:center;
  box-shadow:0 6px 18px rgba(16,17,20,.18), 0 0 0 1px rgba(0,0,0,.06);
  z-index:15; cursor:pointer;
}
.overlay-fab i{ font-size:18px; }


      
.ov-panel{
  width:100%; background:#fff; border-radius:20px 20px 0 0;
  box-shadow:0 -14px 30px rgba(16,17,20,.18); padding:16px 16px 24px;padding-bottom:100px;
}
.ov-head{ display:flex; align-items:center; justify-content:space-between; margin-bottom:8px; }
.ov-title{ font-size:22px; font-weight:800; }
.ov-close{ border:0; background:transparent; font-size:20px; padding:8px; cursor:pointer; }

/* Option cards */
.ov-card{
  width:100%; display:flex; align-items:center; gap:14px;
  background:#fff; border:1px solid #d9e2d9; border-radius:22px;
  padding:14px; margin:14px 0 0 0; cursor:pointer; position:relative;
}
.ov-card.selected{ border-color:#111; box-shadow:0 1px 0 #e7eee7 inset; }
.ov-thumb{
  width:66px; height:66px; border-radius:16px; flex:0 0 66px; background:#eee;
}
.ov-thumb.precip{
  background: url('images/map-overlay-precipitation.png');
}
.ov-thumb.temp{
  background: url('images/map-overlay-temperature.png');
}
.ov-text{ flex:1; text-align:left; }
.ov-name{ font-weight:800; font-size:22px; color:#0d160e; }
.ov-sub{ color:#6f7b6f; font-size:12px; }
.ov-check{ color:#12b281; display:none; }
.ov-card.selected .ov-check{ display:block; position:absolute; right:16px; }

/* Legends swap */
.legend[hidden]{ display:none !important; }
.rainBar{
  height:10px; border-radius:999px; overflow:hidden;
  background:linear-gradient(90deg, #f5f5b0 0%, #e9e96a 20%, #f09a2f 38%, #c341a4 52%, #5aa8ff 72%, #e89af7 100%);
  box-shadow: inset 0 0 0 1px rgba(255,255,255,.25);
}
#rainLegendBar .labels{ display:flex; justify-content:space-between; font-size:12px; opacity:.95; margin-top:6px; }
/* hidden by default; only visible when .open is added */
.ov-modal{ display:none; }
.ov-modal.open{ display:flex; }             /* your existing styles apply */
    
.ov-modal{
  position:fixed; inset:0; z-index:30;
  background:rgba(0,0,0,.35);
  display:none;                      /* closed by default */
  align-items:flex-end; justify-content:center;
}
.ov-modal.open{ display:flex; } 
      
/* ===== Weather time player ===== */
/* replace your existing #wxPlayer rule */
#wxPlayer{
  position: fixed;                 /* key: not inside mapHeader’s stacking context */
  left:12px; right:12px;
  bottom: calc(16px + env(safe-area-inset-bottom));
  z-index: 20;                     /* > #wxSheet’s 6, < overlay modal’s 30 */
  display:flex; align-items:center; gap:10px;
  padding:10px 12px; border-radius:16px;
  background:rgba(16,17,20,.85); color:#fff;
  box-shadow:0 10px 24px rgba(0,0,0,.28), 0 0 0 1px rgba(255,255,255,.08) inset;
    display:none;
}
#sheetScroll{
  /* you already have padding-bottom: 28vh; add a little extra so
     the “Next 24 hours” header isn’t under the player when at bottom */
  padding-bottom: calc(28vh + 70px);
}


#wxTimeText{ min-width:96px; font-weight:700; letter-spacing:.2px; }
#wxPlay, #wxStep{
  width:36px; height:36px; border:0; border-radius:999px;
  background:#fff; color:#111; display:flex; align-items:center; justify-content:center;
  box-shadow:0 2px 8px rgba(0,0,0,.2);
  cursor:pointer;
}
#wxSeek{
  flex:1; -webkit-appearance:none; appearance:none; height:4px; border-radius:999px;
  background:rgba(255,255,255,.35); outline:none;
}
#wxSeek::-webkit-slider-thumb{
  -webkit-appearance:none; appearance:none; width:18px; height:18px; border-radius:50%;
  background:#fff; border:1px solid rgba(0,0,0,.2); box-shadow:0 1px 3px rgba(0,0,0,.25);
}
/* Replace your .rainBar gradient with this */
.rainBar{
  height: 10px;
  border-radius: 999px;
  overflow: hidden;
  background: linear-gradient(90deg,
    /* light  */ #22c55e 0%,   /* green  */
    /* mod    */ #eab308 60%,  /* yellow */
    /* heavy  */ #f97316 80%,  /* orange */
                  #ef4444 100% /* red    */
  );
  box-shadow: inset 0 0 0 1px rgba(255,255,255,.25);
}

/* Labels under the bar */
#rainLegendBar .labels{
  display:flex; justify-content:space-between; font-size:12px; opacity:.95; margin-top:6px;
}

#rainLegendBar .labels { justify-content:space-between; }
#rainLegendBar .labels span:nth-child(1){ content:'Light'; }
#rainLegendBar .labels span:nth-child(2){ content:'Moderate'; }
#rainLegendBar .labels span:nth-child(3){ content:'Heavy'; }
  
.rainBar {
  height: 10px;
  border-radius: 999px;
  overflow: hidden;
  background: linear-gradient(90deg,
    #4a90e2 0%,   /* light blue */
    #165d7b 30%,  /* green */
    #ffff00 55%,  /* yellow */
    #ff9900 70%,  /* orange */
    #ff0000 85%,  /* red */
    #ff00ff 100%  /* magenta/extreme */
  );
  box-shadow: inset 0 0 0 1px rgba(255,255,255,.25);
}
      
</style>
</head>
<body>
<div class="safeTop"></div>

<!-- ===== Fixed map header ===== -->
<div id="mapHeader">

<?php if ($showBackButton): ?>
<button id="backFab" class="back-fab" aria-label="Back">
  <i class="fa-light fa-chevron-left"></i>
</button>
<?php endif; ?>

<script>
document.addEventListener("DOMContentLoaded", () => {
  const btn = document.getElementById("backFab");
  if (!btn) return;

  btn.addEventListener("click", (e) => {
    e.preventDefault();

    // Inside sheet
    if (window.parent && typeof window.parent.closeTopSheet === "function") {
      window.parent.closeTopSheet();
      return;
    }

    // Normal page
    window.history.back();
  });
});
</script>

  <div id="map"></div>
    <!--
<button id="backFab" class="back-fab" aria-label="Back"
        onclick="window.parent.postMessage({ action: 'returnFromWeather' }, '*')">
  <i class="fa-light fa-chevron-left"></i>
</button>-->
<button id="overlayFab" class="overlay-fab" aria-label="Overlays">
  <i class="fa-light fa-layer-group"></i>
</button>   
    
    
    
   
    
    
    
    
  <div id="wxControl" class="wxControl">
      
     
      
      
    <div class="left">
  <!-- Temperature legend (default) -->
  <div id="tempLegend" class="legend" style="width:100%">
    <span class="lab">Temp</span>
    <div class="grad">
      <div class="gradBar"><!-- <i id="tempTick"></i> --></div>
      <div class="scale" id="legendTicks"></div>
    </div>
  </div>

  <!-- Rain legend (shown when rain is ON) -->
  <div id="rainLegendBar" class="legend" style="width:100%">
  <span class="lab">Precipitation</span>
  <div class="grad">
    <div class="rainBar"></div>
    <div class="labels">
  <span>Light</span>
  <span>Moderate</span>
  <span>Heavy</span>
  <span>Extreme</span>
</div>
  </div>
</div>

</div>

      
    <!--<div class="chips" >
      <button class="chip active" id="toggleRoute" style="display:none">Route</button>
      <button class="chip" id="toggleRain">Rain</button>
      <button class="chip" id="toggleClouds" style="display:none"  disabled title="Wire a cloud tile source to enable">Clouds</button>
      <button class="chip" id="toggleWind"  style="display:none" disabled title="Wire a wind tile source to enable">Wind</button>
    </div>
      -->
    
  </div>
    
      <div id="rainLegend" aria-hidden="true">
  <div class="bar"></div>
  <div class="labels">
    <span>Rain</span>
    <span>Wintry mix</span>
    <span>Snow</span>
  </div>
</div>
    
    
   
    
</div>

    
     <div id="wxPlayer" aria-label="Weather playback">
  <button id="wxPlay" title="Play"><i class="fa-solid fa-play"></i></button>
  <div id="wxTimeText"><span id="wxDay">—</span>&nbsp;<span id="wxClock">--:--</span></div>
  <input id="wxSeek" type="range" min="0" max="24" step="1" value="0">
  <button id="wxStep" title="Step +1h"><i class="fa-solid fa-forward-step"></i></button>
</div>
        
<!-- Overlays modal -->
<div id="overlayModal" class="ov-modal" hidden>
  <div class="ov-panel">
    <div class="ov-head">
      <div class="ov-title">Map Overlays</div>
      <button id="ovClose" class="ov-close" aria-label="Close">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>

      <p>Select a map overlay below to view current conditions. <br><small style="color:#6f7b6f">Tip: Zoom the map out for better visibility</small></p>
    <button id="ovPrecip" class="ov-card">
      <div class="ov-thumb precip"></div>
      <div class="ov-text">
        <div class="ov-name">Precipitation</div>
        <div class="ov-sub">Real-time intensity & forecast </div>
      </div>
      <i class="fa-solid fa-check ov-check"></i>
    </button>

    <button id="ovTemp" class="ov-card">
      <div class="ov-thumb temp"></div>
      <div class="ov-text">
        <div class="ov-name">Temperature</div>
        <div class="ov-sub">Fluctuations along the trail</div>
      </div>
      <i class="fa-solid fa-check ov-check"></i>
    </button>
  </div>
</div>
    
 
    
    
<!-- ===== Bottom sheet ===== -->
<div id="wxSheet">
  
  <div id="sheetScroll">

       <center><img src='https://app.local-tourist.co.uk/new/images/GoGuidePremiumBadge.png' style='width:140px'><br><span style='font-weight:100'>Weather</span></center><br>
    <!-- Summary header -->
    <div id="summaryHeader">
      <div id="summaryRow">
        <div id="summaryCurTemp" style="display:none">--°</div>
          <div style=" font-size:20px; font-weight:600; line-height:1.1; white-space:nowrap;"> <span id="summaryCondition">--</span></div>
      </div>

      <div class="summary-grid">
        <div class="summary-card">
          <div class="icon"><i class="fa-solid fa-temperature-half"></i></div>
          <div class="label">Feels like</div>
          <div class="value" id="summaryFeels">--°</div>
        </div>
        <div class="summary-card">
          <div class="icon"><i class="fa-solid fa-cloud-rain"></i></div>
          <div class="label">Chance of rain</div>
          <div class="value" id="summaryPrecip">--%</div>
        </div>
        <div class="summary-card">
          <div class="icon"><i class="fa-solid fa-sun"></i></div>
          <div class="label">UV index</div>
          <div class="value" id="summaryUV">--</div>
        </div>
        <div class="summary-card">
          <div class="icon"><i class="fa-solid fa-wind"></i></div>
          <div class="label">Wind</div>
          <div class="value" id="summaryWind">--</div>
        </div>
      </div>
    </div>

    <div class="titleRow" style="display:none">
      <div class="pills">
        <div class="pill">H: <strong id="hi">--°</strong></div>
        <div class="pill">L: <strong id="lo">--°</strong></div>
        <div class="pill"><span id="sunrise">Sunrise --</span> • <span id="sunset">Sunset --</span></div>
      </div>
    </div>

    <section class="block">
      <h3>Next 24 hours</h3>
      <div class="hourly" id="hourly"></div>
    </section>

   <section class="block">
  <h3>Route conditions</h3>

  <div class="rc-list">
    <div class="rc-row">
      <div class="rc-ico"><i class="fa-solid fa-cloud-rain"></i></div>
      <div class="rc-label">Chance of precipitation</div>
      <div class="rc-val" id="rc-precip">- %</div>
    </div>

    <div class="rc-row">
      <div class="rc-ico"><i class="fa-solid fa-sun"></i></div>
      <div class="rc-label">UV index</div>
      <div class="rc-val" id="rc-uv">-</div>
    </div>

    <div class="rc-row">
      <div class="rc-ico"><i class="fa-solid fa-wind"></i></div>
      <div class="rc-label">Wind</div>
      <div class="rc-val" id="rc-wind">-</div>
    </div>

    <div class="rc-row">
      <div class="rc-ico"><i class="fa-solid fa-wind"></i></div>
      <div class="rc-label">Wind gusts</div>
      <div class="rc-val" id="rc-gust">-</div>
    </div>

    <div class="rc-row">
      <div class="rc-ico"><i class="fa-solid fa-droplet"></i></div>
      <div class="rc-label">Humidity</div>
      <div class="rc-val" id="rc-humidity">- %</div>
    </div>

    <div class="rc-row">
      <div class="rc-ico"><i class="fa-solid fa-eye"></i></div>
      <div class="rc-label">Visibility</div>
      <div class="rc-val" id="rc-vis">-</div>
    </div>

    <div class="rc-row">
      <div class="rc-ico"><i class="fa-solid fa-cloud"></i></div>
      <div class="rc-label">Cloud cover</div>
      <div class="rc-val" id="rc-cloud">- %</div>
    </div>
  </div>
</section>


    <section class="block" style="display:">
      <h3>Pollen</h3>

        <div class="card" style="display:none">
          <div class="k">European Air Quality Index (EAQI)</div>
          <div class="v" id="aqiValue">-</div>
          <div class="s" id="aqiLabel" style="display:none">-</div>
        </div>
        <div class="card" style="margin-top:12px">
          
          <div class="v" id="pollenLine">- / - / -</div>
          <div class="s">Tree / Grass / Weeds</div>
        </div>
  
    </section>

    <!-- Air quality (EAQI-style card) -->
    <section class="block">
      <h3>Air quality</h3>
      <div class="aq-card">
        <div class="aq-row">
          <div id="aqQualityText">-</div>
          <div class="aq-scale">
            <div class="aq-grad"></div>
            <div id="aqTick" class="aq-tick"></div>
          </div>
        </div>
        <div class="aq-sub">European Air Quality Index (EAQI)</div>
      </div>
    </section>

    <!-- Sun & moon (dark arc card) -->
    <section class="block">
      <h3>Sun & moon</h3>
      <div class="sun-card">
        <svg id="sunArc" viewBox="0 0 300 170" width="100%" height="170" aria-hidden="true">
          <defs>
            <linearGradient id="sunGrad" x1="0%" y1="0%" x2="100%" y2="0%">
              <stop offset="0%"  stop-color="#8a5fff"/>
              <stop offset="50%" stop-color="#e7a3c4"/>
              <stop offset="100%" stop-color="#ae6bff"/>
            </linearGradient>
          </defs>
          <path id="sunArcPath" d="M 20 150 A 130 130 0 0 1 280 150"
                fill="none" stroke="url(#sunGrad)" stroke-width="10" stroke-linecap="round"/>
          <circle id="sunDot" cx="280" cy="150" r="10" fill="#b589ff"/>
        </svg>

        <div class="sun-meta">
          <div class="sun-side">
            <i class="fa-solid fa-sun fa-sm sun-ico"></i>
            <div class="sun-time" id="sunriseTime">--:--</div>
          </div>
          <div class="sun-side" style="text-align:right">
            <div class="sun-time" id="sunsetTime">--:--</div>
            <i class="fa-regular fa-moon fa-sm sun-ico"></i>
          </div>
        </div>

        <div class="sun-daylight" id="daylightLine">Total daylight: - hr - min</div>

        <div class="moon-line">
          <i class="fa-regular fa-moon sun-ico"></i>
          <span id="moonLine">-</span>
        </div>
      </div>
    </section>

    <section class="block" style="margin-left:10px;margin-right:10px">
      <div class="titleRow" style="margin-top:0">
        <h3>Next 7 Days</h3>
      </div>
      <div id="sevenDay" class="seven"></div>
    </section>

    <br><br><br><br><br>
  </div>
</div>

    
  <script>
// ---------- Legend bits ----------
// ---------- Legend bits ----------
let LEGEND_MIN = -10, LEGEND_MAX = 32;   // was -40 / 40
// RainViewer IDs
const RV_SRC = 'rv-precip-src';
const RV_LYR = 'rv-precip';


(function renderLegendTicks(){
  const el = document.getElementById('legendTicks');
  if (el) el.innerHTML = [LEGEND_MIN,-20,0,20,LEGEND_MAX].map(v=>`<span>${v}°</span>`).join('');
  // ensure the moving tick exists
  const bar = document.querySelector('#tempLegend .gradBar');
  if (bar && !document.getElementById('tempTick')) {
    const i = document.createElement('i'); i.id = 'tempTick'; bar.appendChild(i);
  }
})();
function setTempPointer(tempC){
  const el = document.getElementById('tempTick');
  if (!el || tempC == null || !isFinite(tempC)) return;
  const pct = (tempC - LEGEND_MIN)/(LEGEND_MAX-LEGEND_MIN);
  el.style.left = `${Math.max(0,Math.min(1,pct))*100}%`;
}
function swapLegends(showRain){
  const t = document.getElementById('tempLegend');
  const r = document.getElementById('rainLegendBar');
  if (t) t.hidden = !!showRain;
  if (r) r.hidden = !showRain;
}

// ---------- Config from PHP ----------
const MAPBOX_TOKEN = "<?= defined('MAPBOX_TOKEN') ? addslashes((string)MAPBOX_TOKEN) : '' ?>";
const isPremium    = <?= $premium ? 'true' : 'true' ?>;
const routeId      = "<?= htmlspecialchars($routeId, ENT_QUOTES) ?>";

// ---------- Globals ----------
let map;
let routeCoords = [];
let centerLngLat = [-3.0, 54.5];
const tempSamples = [];

// ---------- Mapbox init ----------
mapboxgl.accessToken = MAPBOX_TOKEN;
map = new mapboxgl.Map({
  container: 'map',
  style: 'mapbox://styles/mapbox/outdoors-v12',
  center: centerLngLat,
  zoom: 5,
  attributionControl: false
});
function firstSymbolLayerId(){
  const L = map.getStyle().layers || [];
  for (const l of L) if (l.type === 'symbol') return l.id;
}
      
      
    // =============================
// FIX: Ensure route + overlays survive style reloads
// =============================
map.on("styledata", () => {
  // Re-add temperature tiles
  addOWM1Layers();

  // Re-add RainViewer (precip)
  addRainviewerLayer();

  // Re-add the route if we have one
  if (typeof routeCoords !== "undefined" && routeCoords.length > 1) {
    addRoute(routeCoords);
  }
});
  

// ---------- Overlay system (OpenWeather Maps 1.0 — the old, working tiles) ----------
let overlayMode = 'temp';  // 'temp' | 'precip'
const OWM_APPID = 'ff53b47faa3a97c07b3c913883ba6d22';

const OWM1_TEMP_SRC='owm-temp-src',   OWM1_TEMP_LAYER='owm-temp';


function addOWM1Layers(){
  // ===== Temperature (unchanged) =====
  if (!map.getSource('owm-temp-src')) {
    map.addSource('owm-temp-src', {
      type:'raster',
      tiles:[`https://tile.openweathermap.org/map/temp_new/{z}/{x}/{y}.png?appid=${OWM_APPID}`],
      tileSize:256,
      attribution:'© OpenWeather'
    });
  }
  if (!map.getLayer('owm-temp')) {
    map.addLayer(
      { id:'owm-temp', type:'raster', source:'owm-temp-src',
        layout:{ visibility:'none' },
        paint:{ 'raster-opacity':0.8 } },
      firstSymbolLayerId()
    );
  }

 
 
}

function setLayerVisible(id, visible){
  if (map.getLayer(id)) map.setLayoutProperty(id,'visibility', visible?'visible':'none');
}
// ---------- Overlay system ----------
let savedView = null;      // remember view before zooming out for precip

function applyOverlayMode(mode){
  overlayMode = mode;

 
  // Temperature visible when NOT in precip mode
  setLayerVisible(OWM1_TEMP_LAYER, mode !== 'precip');

  // RainViewer visible when precip mode
  setLayerVisible(RV_LYR,          mode === 'precip');

  swapLegends(mode === 'precip');
  refreshOverlayCards?.();


  // Zoom/restore as you had, plus OPTIONAL basemap switch
  if (mode === 'precip') {
    if (!savedView) {
      savedView = {
        center: map.getCenter(),
        zoom:   map.getZoom(),
        bearing: map.getBearing(),
        pitch:  map.getPitch(),
        style:  map.getStyle().sprite // poor-man's marker to know we changed
      };
    }
    // OPTIONAL: switch to a dark style for contrast
    // map.setStyle('mapbox://styles/mapbox/dark-v11');  // uncomment if you want
    const targetZoom = Math.max(5.5, map.getZoom() - 2.5);
    map.easeTo({ zoom: targetZoom, duration: 700, easing: t => t });
  } else {
    if (savedView) {
      // OPTIONAL: switch back to outdoors if you changed it
      // map.setStyle('mapbox://styles/mapbox/outdoors-v12'); // uncomment if you switched to dark
      map.easeTo({
        center: savedView.center,
        zoom:   savedView.zoom,
        bearing: savedView.bearing,
        pitch:  savedView.pitch,
        duration: 600
      });
      savedView = null;
    }
  }
}

// Get latest finished radar timestamp from RainViewer
async function getRainviewerNow() {
  const meta = await fetch('https://api.rainviewer.com/public/weather-maps.json').then(r => r.json());
  return meta?.radar?.past?.at(-1)?.time ?? null; // last "past" frame
}

// Create RainViewer raster layer (green→yellow→orange→red like AllTrails)
async function addRainviewerLayer() {
  // clean up any old OWM precip layer/source by ID (strings, not constants)
  if (map.getLayer('owm-precip'))      map.removeLayer('owm-precip');
  if (map.getSource('owm-precip-src')) map.removeSource('owm-precip-src');

  const t = await getRainviewerNow();
  if (!t) { console.warn('No RainViewer timestamp'); return; }

  if (!map.getSource(RV_SRC)) {
    map.addSource(RV_SRC, {
      type: 'raster',
      // {z}/{x}/{y}/<palette>/<smooth>_<snow>.png → 2/1_1 = classic palette, smoothed, include snow
      tiles: [`https://tilecache.rainviewer.com/v2/radar/${t}/256/{z}/{x}/{y}/2/1_1.png`],
      tileSize: 256,
      attribution: '© RainViewer'
    });
  }

  if (!map.getLayer(RV_LYR)) {
    map.addLayer(
      {
        id: RV_LYR,
        type: 'raster',
        source: RV_SRC,
        layout: { visibility: 'none' },   // start hidden; shown in precip mode
        paint:  { 'raster-opacity': 0.88, 'raster-resampling': 'linear' }
      },
      firstSymbolLayerId()
    );
  }
}



map.on('load', async () => {
  addOWM1Layers();         // temp only
  await addRainviewerLayer(); // precip
  applyOverlayMode(overlayMode);
});

      
      
      

// ---------- Player UI (scrubs hourly forecast; tiles remain “now”) ----------
const wxSeek  = document.getElementById('wxSeek');
const wxPlay  = document.getElementById('wxPlay');
const wxStep  = document.getElementById('wxStep');
const wxDay   = document.getElementById('wxDay');
const wxClock = document.getElementById('wxClock');

let wxPlaying=false, wxTimer=null, wxForecast=null, baseEpoch=Math.floor(Date.now()/1000);

function setHourOffset(h){                 // h: 0..24
  h = Math.max(0, Math.min(24, Math.round(h)));
  if (wxSeek) wxSeek.value = String(h);

  const target  = baseEpoch + h*3600;      // 1h steps for the UI
  const d = new Date(target*1000);
  if (wxDay)   wxDay.textContent   = d.toLocaleDateString('en-GB',{weekday:'short'});
  if (wxClock) wxClock.textContent = d.toLocaleTimeString('en-GB',{hour:'2-digit',minute:'2-digit'});

  // Update header text + legend pointer from hourly forecast
  if (wxForecast){
    const hdat = findHourlyByEpoch(wxForecast, target);
    if (hdat){
      const tFeels = Math.round(Number(hdat.feelslike_c ?? hdat.temp_c));
      setTxt('summaryCurTemp', Number.isFinite(tFeels) ? `${tFeels}°` : '--°');
      setTxt('summaryCondition', hdat.condition?.text || '--');
      setTempPointer(hdat.temp_c);
    }
  }
}
function findHourlyByEpoch(data, epoch){
  let best=null, bestD=Infinity;
  for (const fd of (data.forecast?.forecastday||[])) {
    for (const h of (fd.hour||[])) {
      const t = new Date(String(h.time).replace(' ','T')).getTime()/1000;
      const d = Math.abs(t-epoch);
      if (d<bestD){ bestD=d; best=h; }
    }
  }
  return best;
}
wxSeek?.addEventListener('input', e => setHourOffset(Number(e.target.value)));
wxStep?.addEventListener('click', () => setHourOffset(Number(wxSeek.value)+1));
wxPlay?.addEventListener('click', () => {
  if (wxPlaying){ wxPlaying=false; clearInterval(wxTimer); wxPlay.innerHTML='<i class="fa-solid fa-play"></i>'; }
  else{
    wxPlaying=true; wxPlay.innerHTML='<i class="fa-solid fa-pause"></i>';
    wxTimer = setInterval(()=> setHourOffset((Number(wxSeek.value)+1)%25), 900);
  }
});

// ---------- Overlay modal wiring ----------
const overlayFab   = document.getElementById('overlayFab');
const overlayModal = document.getElementById('overlayModal');
const ovClose      = document.getElementById('ovClose');
const ovPrecip     = document.getElementById('ovPrecip');
const ovTemp       = document.getElementById('ovTemp');

function openOverlayModal(){ overlayModal?.classList.add('open'); overlayModal?.removeAttribute('hidden'); }
function closeOverlayModal(){ overlayModal?.classList.remove('open'); overlayModal?.setAttribute('hidden',''); }
function refreshOverlayCards(){
  ovPrecip?.classList.toggle('selected', overlayMode==='precip');
  ovTemp  ?.classList.toggle('selected', overlayMode==='temp');
}
overlayFab?.addEventListener('click', openOverlayModal);
ovClose?.addEventListener('click', closeOverlayModal);
overlayModal?.addEventListener('click', e => { if (e.target===overlayModal) closeOverlayModal(); });
ovPrecip?.addEventListener('click', ()=>{ applyOverlayMode('precip'); closeOverlayModal(); });
ovTemp  ?.addEventListener('click', ()=>{ applyOverlayMode('temp');   closeOverlayModal(); });

             
             console.log("DEBUG routeId =", routeId);
// ---------- Boot ----------
(async function boot(){
  try{
    // Route
    const rd = await fetch(`https://app.local-tourist.co.uk/new/api/fetch_route_data.php?id=${encodeURIComponent(routeId)}`).then(r=>r.json());
    routeCoords = (rd.track || []).map(p=>[Number(p.lon), Number(p.lat)]).filter(c=>isFinite(c[0])&&isFinite(c[1]));
    if (routeCoords.length > 1){
      addRoute(routeCoords); fitToRoute(routeCoords);
      centerLngLat = midpoint(routeCoords[0], routeCoords[Math.floor(routeCoords.length/2)]);
    } else if (routeCoords.length === 1){
      centerLngLat = routeCoords[0]; map.setCenter(centerLngLat);
    }

    // Forecast (WeatherAPI via your proxy)
    const lat = centerLngLat[1], lon = centerLngLat[0];
    const days = 7;
    const forecast = await getForecast(lat, lon, days);
    wxForecast = forecast;
    baseEpoch = Number(forecast?.location?.localtime_epoch) || Math.floor(Date.now()/1000);

    // First frame + UI
    setHourOffset(0);
    renderNow(forecast);
    renderHourly(forecast);
    renderDaily(forecast, days);

    await addTempBadgesAlongRoute();
    updateLegendFromSamples();
    loadPollen(lat, lon);
  }catch(err){ console.error(err); }
})();

// ---------- Small helpers / rendering ----------
function setTxt(id, v){ const el=document.getElementById(id); if (el) el.textContent=v; }
function parseLocal(dtStr){ return new Date((dtStr||'').replace(' ','T')); }

function nearestHourly(data){
  const now=parseLocal(data.location?.localtime||new Date().toISOString());
  let best=null, bestD=1e12;
  for(const fd of (data.forecast?.forecastday||[])){
    for(const h of (fd.hour||[])){
      const t=parseLocal(h.time), d=Math.abs(t-now);
      if(d<bestD){bestD=d;best=h;}
    }
  }
  return best;
}

function daylightDurationClock(srStr, ssStr){
  const toMin = s => { const m=/(\d{1,2}):(\d{2})\s*(AM|PM)?/i.exec(String(s||'')); if(!m) return null; let h=+m[1], min=+m[2]; if(m[3]){ const ap=m[3].toUpperCase(); h=(h%12)+(ap==='PM'?12:0);} return h*60+min; };
  const a=toMin(srStr), b=toMin(ssStr); if(a==null||b==null) return {h:'-',m:'-'};
  const end=(b>=a)?b:(b+1440); const mins=end-a; return {h:Math.floor(mins/60), m:mins%60};
}
function localMinsFromWeatherLocaltime(localtimeStr){
  const m=/(\d{4}-\d{2}-\d{2})\s+(\d{2}):(\d{2})/.exec(String(localtimeStr||'')); 
  if(m) return (+m[2])*60+(+m[3]); const d=new Date(); return d.getHours()*60+d.getMinutes();
}
function fracDay(srStr, ssStr, localtimeStr){
  const toMin = s => { const m=/(\d{1,2}):(\d{2})\s*(AM|PM)?/i.exec(String(s||'')); if(!m) return null; let h=+m[1], min=+m[2]; if(m[3]){ const ap=m[3].toUpperCase(); h=(h%12)+(ap==='PM'?12:0);} return h*60+min; };
  const a=toMin(srStr), b=toMin(ssStr); if(a==null||b==null) return null;
  const end=(b>=a)?b:(b+1440); const now=localMinsFromWeatherLocaltime(localtimeStr); const cur=(now>=a)?now:(now+1440);
  return Math.max(0,Math.min(1,(cur-a)/(end-a)));
}
function placeSunDot(frac){
  frac=Math.max(0,Math.min(1,frac));
  const r=130,cx=150,cy=150,theta=Math.PI*(1-frac);
  const x=cx+r*Math.cos(theta), y=cy-r*Math.sin(theta);
  const dot=document.getElementById('sunDot'); if(dot){ dot.setAttribute('cx',x.toFixed(1)); dot.setAttribute('cy',y.toFixed(1)); }
}
function eaqiFromPM25(pm){
  if(pm==null) return null; const v=Number(pm); if(!isFinite(v)) return null;
  if(v<=10) return {band:0,label:'Good'};
  if(v<=20) return {band:1,label:'Fair'};
  if(v<=25) return {band:2,label:'Moderate'};
  if(v<=50) return {band:3,label:'Poor'};
  return {band:4,label:'Very Poor'};
}
function eaqiFromEPA(epa){
  const map={1:{band:0,label:'Good'},2:{band:1,label:'Fair'},3:{band:2,label:'Moderate'},4:{band:3,label:'Poor'},5:{band:4,label:'Very Poor'},6:{band:4,label:'Very Poor'}};
  return map[epa]||null;
}
function setAirQualityUIFrom(curAQ){
  const pm=curAQ?.pm2_5, epa=curAQ?.['us-epa-index'];
  let res=eaqiFromPM25(pm)||eaqiFromEPA(epa);
  const txt=document.getElementById('aqQualityText');
  const tick=document.getElementById('aqTick');
  if(!res){ if(txt) txt.textContent='-'; if(tick) tick.style.left='50%'; return; }
  if(txt) txt.textContent=res.label;
  const centers=[10,30,50,70,90];
  if(tick) tick.style.left=centers[res.band]+'%';
}

async function getForecast(lat, lon, days){
  const url = `proxy/proxy_weatherapi.php?endpoint=forecast&q=${lat},${lon}&days=${days}&aqi=yes&alerts=no`;
  const res = await fetch(url, { cache:'no-store' });
  const data = await res.json();
  if (data?.error) throw new Error(JSON.stringify(data.error));
  return data;
}

function setSunUI(astro, localtimeStr){
  const s1 = astro?.sunrise || '--:--';
  const s2 = astro?.sunset  || '--:--';
  setTxt('sunriseTime', s1); setTxt('sunsetTime', s2);
  const dur = daylightDurationClock(s1, s2);
  const dlEl = document.getElementById('daylightLine');
  if (dlEl) dlEl.textContent = (dur.h==='-') ? 'Total daylight: - hr - min' : `Total daylight: ${dur.h} hr ${dur.m} min`;
  const f = fracDay(s1, s2, localtimeStr); if (f!=null) placeSunDot(f);
  const phase = astro?.moon_phase || '-';
  const illum = astro?.moon_illumination ? `${astro.moon_illumination}% illuminated` : '';
  setTxt('moonLine', `${phase}${illum ? ', '+illum : ''}`);
}

function renderNow(data){
  const cur=data.current||{}, day0=data.forecast?.forecastday?.[0]?.day||{};
  setTxt('summaryCurTemp', Math.round(cur.temp_c??0)+'°');
  setTxt('summaryCondition', cur.condition?.text || '--');
  setTxt('summaryFeels', Math.round(cur.feelslike_c??cur.temp_c??0)+'°');
  setTxt('summaryUV', cur.uv!=null ? cur.uv : '--');
  setTxt('summaryWind', `${Math.round(cur.wind_kph||0)} kmh ${cur.wind_dir||''}`);

  // headline precip (robust)
  const ch = (function smartChanceOfPrecip(data, hoursAhead = 6){
    const now = new Date((data.location?.localtime || '').replace(' ','T') || Date.now());
    const out = [];
    for (const fd of (data.forecast?.forecastday || [])) {
      for (const h of (fd.hour || [])) {
        const t = new Date(h.time.replace(' ','T'));
        if (t >= now) { out.push(h); if (out.length >= hoursAhead) break; }
      } if (out.length >= hoursAhead) break;
    }
    if (!out.length) return null;
    const TRACE_MM = 0.05;
    const arr = out.map(h=>{
      let p=Number(h?.chance_of_rain ?? 0), mm=Number(h?.precip_mm ?? 0), will=Number(h?.will_it_rain ?? 0);
      if (!will && (mm === 0 || mm < TRACE_MM)) return 0;
      if (mm < TRACE_MM){ if (p>=90) p=5; else if (p>=60) p=10; }
      return Math.max(0,Math.min(100,Math.round(p)));
    }).sort((a,b)=>a-b);
    const a=Math.floor(arr.length*0.25), b=Math.ceil(arr.length*0.75);
    const mid=arr.slice(a,b);
    return Math.round(mid.reduce((s,v)=>s+v,0)/mid.length);
  })(data);
  setTxt('summaryPrecip', (ch==null?'--':ch)+'%');
  setTxt('rc-precip', ch==null?'— %':`${ch} %`);

  // hi/lo
  setTxt('hi', Math.round(day0.maxtemp_c??0)+'°');
  setTxt('lo', Math.round(day0.mintemp_c??0)+'°');

  // cloud cover
  const hNow = nearestHourly(data);
  const cloudPct = (hNow?.cloud!=null) ? hNow.cloud : (cur.cloud!=null ? cur.cloud : null);
  setTxt('rc-cloud', cloudPct==null?'- %':`${cloudPct} %`);

  const uv = cur.uv ?? null;
  const uvRiskText = uv==null ? '-' : (uv<3?'Low':uv<6?'Moderate':uv<8?'High':uv<11?'Very high':'Extreme');
  setTxt('rc-uv', uv==null ? '-' : `${uv} - ${uvRiskText}`);
  setTxt('rc-wind', `${Math.round(cur.wind_kph||0)} km/h ${cur.wind_dir||''}`);
  setTxt('rc-gust', `${Math.round(cur.gust_kph||0)} km/h`);
  setTxt('rc-humidity', cur.humidity!=null ? `${cur.humidity} %` : '- %');
  setTxt('rc-vis', cur.vis_km!=null ? `${cur.vis_km} kilometres` : '-');

  // AQ
  const aq=cur.air_quality||{}, epa=aq['us-epa-index']||0;
  setTxt('aqiValue', epa || '-');
  setTxt('aqiLabel', ['-','Good','Moderate','Unhealthy for SG','Unhealthy','Very Unhealthy','Hazardous'][epa] || '-');
  setAirQualityUIFrom(aq);

  // Sun & Moon
  setSunUI(data.forecast?.forecastday?.[0]?.astro||{}, data.location?.localtime);

  // pointer at "now"
  setTempPointer(cur.temp_c);
}
</script>
    <script>
function renderHourly(data) {
    const fd = data.forecast?.forecastday || [];
    if (fd.length < 1) return;

    // Merge TODAY + TOMORROW into one list
    const hours = [
        ...(fd[0].hour || []),
        ...(fd[1]?.hour || [])
    ];

    const now = new Date();

    // Find nearest current hour
    const idx = hours.findIndex(h =>
        new Date(h.time.replace(" ","T")).getTime() >= now.getTime() - 30*60*1000
    );

    const start = idx >= 0 ? idx : 0;

    // Take next 24 hours always
    const slice = hours.slice(start, start + 24);

    const curFeels = Math.round(Number(data.current?.feelslike_c));

    const tiles = slice.map((h, i) => {
        const feels = Math.round(Number(h.feelslike_c));
        const tempForTile = (
            i === 0 && Number.isFinite(curFeels)
                ? curFeels
                : (Number.isFinite(feels) ? feels : Math.round(Number(h.temp_c)))
        );

        const t = new Date(h.time.replace(" ","T"));
        const label = i === 0 ? "Now" : t.getHours().toString().padStart(2, "0") + ":00";

        return `
            <div class="hr">
                <div class="s">${label}</div>
                <img src="https:${h.condition.icon}" alt="">
                <div style="font-weight:700">${tempForTile}°</div>
            </div>`;
    }).join("");

    const el = document.getElementById("hourly");
    if (el) el.innerHTML = tiles;
}

function renderDaily(data, maxDays){
  const days=(data.forecast?.forecastday||[]).slice(0,maxDays);
  const all=[]; days.forEach(d=>{all.push(d.day.mintemp_c,d.day.maxtemp_c);});
  const gmin=Math.min(...all), gmax=Math.max(...all), span=Math.max(1,gmax-gmin);
  const wrap=document.getElementById('sevenDay'); if (!wrap) return;
  wrap.innerHTML=days.map((d,idx)=>{
    const dt=new Date(d.date+'T00:00:00'); const name=idx===0?'Today':dt.toLocaleDateString('en-GB',{weekday:'short'});
    const lo=Math.round(d.day.mintemp_c), hi=Math.round(d.day.maxtemp_c);
    const left=((lo-gmin)/span)*100, width=((hi-lo)/span)*100;
    return `<div class="row"><div style="width:56px">${name}</div>
      <img src="https:${d.day.condition.icon}" width="28" height="28" alt="">
      <div class="w-100"><div class="bar"><span style="left:${left}%;width:${width}%"></span></div></div>
      <div class="tempCell"><span class="muted">${lo}°</span>&nbsp;<b>/ ${hi}°</b></div></div>`;
  }).join('');
}

// ---------- Map helpers ----------
function addRoute(coords){
  const src='route';
  const geo={type:'Feature',geometry:{type:'LineString',coordinates:coords}};
  const add=()=>{
    if(!map.getSource(src)) map.addSource(src,{type:'geojson',data:geo});
    if(!map.getLayer('route-line')){
      map.addLayer({id:'route-line',type:'line',source:src,paint:{'line-color':'#ec5e1e','line-width':4}});
      if(map.getLayer(OWM1_TEMP_LAYER)) map.moveLayer('route-line');
    }
  };
  if(map.loaded()) add(); else map.on('load',add);
}
function fitToRoute(coords){
  const b=new mapboxgl.LngLatBounds(coords[0],coords[0]); coords.forEach(c=>b.extend(c));
  map.fitBounds(b,{padding:30,duration:0});
}
function midpoint(a,b){return[(a[0]+b[0])/2,(a[1]+b[1])/2];}

// ---------- Route temp badges + legend tweak ----------
async function addTempBadgesAlongRoute(){
  if(!routeCoords.length) return;
  const pts=samplePoints(routeCoords,5);
  const results=await Promise.all(pts.map(p=>fetch(`proxy/proxy_weatherapi.php?endpoint=current&q=${p[1]},${p[0]}&aqi=no`).then(r=>r.json()).catch(()=>null)));
  results.forEach((r,i)=>{
    if(!r||r.error) return;
    const t=Math.round(r.current?.temp_c??NaN);
    if(Number.isFinite(t)) tempSamples.push(t);
    const el=document.createElement('div');
    el.className='marker-label'; el.textContent=Number.isFinite(t)?`${t}°`:'-';
    new mapboxgl.Marker({element:el,anchor:'bottom'}).setLngLat(pts[i]).addTo(map);
  });
}
function samplePoints(coords,n){ if(coords.length<=n) return coords; const out=[], step=(coords.length-1)/(n-1); for(let i=0;i<n;i++) out.push(coords[Math.round(i*step)]); return out; }
function updateLegendFromSamples(){
  if(!tempSamples.length) return;
  let mn=Math.min(...tempSamples), mx=Math.max(...tempSamples);
  if(mx-mn<10){ const pad=(10-(mx-mn))/2; mn=Math.floor(mn-pad); mx=Math.ceil(mx+pad); }
  // Only used if you have dedicated min/max labels; harmless no-ops otherwise.
  setTxt('legendMin', String(mn)); setTxt('legendMax', String(mx));
}

// ---------- Pollen (Open-Meteo proxy) ----------
async function loadPollen(lat, lon){
  try{
    const p = await fetch(`proxy/proxy_openmeteo_pollen.php?lat=${lat}&lon=${lon}`).then(r=>r.json());
    if (!p || !p.hourly) return;
    const H=p.hourly, T=H.time||[];
    function avgNext(arr,n=24){ if(!Array.isArray(arr)||!arr.length) return null; let start=0;
      if (Array.isArray(T)&&T.length){ const now=Date.now(); for(let i=0;i<T.length;i++){ const ti=Date.parse(T[i]); if(!Number.isNaN(ti)&&ti>=now){ start=i; break; } } }
      const slice=arr.slice(start,start+n); let s=0,c=0; for(const v of slice){ const x=Number(v); if(Number.isFinite(x)){ s+=x; c++; } } return c? s/c : null; }
    const combine = vals => { const xs = vals.filter(v=>v!=null); return xs.length ? xs.reduce((a,b)=>a+b,0)/xs.length : null; };
    const tree = combine([avgNext(H.alder_pollen), avgNext(H.birch_pollen), avgNext(H.olive_pollen)]);
    const grass= avgNext(H.grass_pollen);
    const weed = combine([avgNext(H.ragweed_pollen), avgNext(H.mugwort_pollen)]);
    function lvl(v){ if(v==null) return '—'; if(v<10) return 'Low'; if(v<30) return 'Moderate'; if(v<60) return 'High'; return 'Very High'; }
    const el=document.getElementById('pollenLine'); if (el) el.textContent = `${lvl(tree)} / ${lvl(grass)} / ${lvl(weed)}`;
  }catch(e){ console.warn('Pollen fetch failed', e); }
}

// ---------- Bottom sheet drag (guarded) ----------
(function sheetDrag(){
  const sheet = document.getElementById('wxSheet');
  const handle = document.getElementById('dragHandle');
  if (!sheet || !handle) return;
  const vh = () => Math.max(document.documentElement.clientHeight, window.innerHeight||0);
  const anchors=[0.06,0.32,0.72]; let cur=1, startY=0, startT=0, dragging=false;
  function setT(i){ cur=i; sheet.style.transform=`translateY(${anchors[i]*vh()}px)`; }
  setT(1);
  function onStart(e){ dragging=true; startY=('touches'in e)?e.touches[0].clientY:e.clientY;
    const m=/translateY\(([-\d.]+)px\)/.exec(getComputedStyle(sheet).transform)||[0,anchors[cur]*vh()];
    startT=parseFloat(m[1])||anchors[cur]*vh(); sheet.style.transition='none'; }
  function onMove(e){ if(!dragging) return; const y=('touches'in e)?e.touches[0].clientY:e.clientY; const dy=y-startY;
    const next=Math.min(vh()*0.9, Math.max(0,startT+dy)); sheet.style.transform=`translateY(${next}px)`; }
  function onEnd(){ if(!dragging) return; dragging=false; sheet.style.transition='transform .18s ease';
    const m=/translateY\(([-\d.]+)px\)/.exec(getComputedStyle(sheet).transform)||[0,anchors[cur]*vh()];
    const y=parseFloat(m[1]); let idx=0,best=Infinity; for (let i=0;i<anchors.length;i++){ const ay=anchors[i]*vh(); const d=Math.abs(y-ay); if(d<best){best=d; idx=i;} }
    setT(idx); }
  handle.addEventListener('pointerdown', onStart);
  window.addEventListener('pointermove', onMove);
  window.addEventListener('pointerup', onEnd);
  handle.addEventListener('touchstart', onStart, {passive:true});
  window.addEventListener('touchmove', onMove, {passive:false});
  window.addEventListener('touchend', onEnd);
})();
</script>

    
    
    
</body>
</html>
