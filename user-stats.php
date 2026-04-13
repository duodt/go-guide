<?php
require_once __DIR__ . '/includes/db.php';

/* ============================
   Auth: get user from cookie
============================ */
$user_token = $_COOKIE['tkn'] ?? '';
if ($user_token === '') { header("location:onboard.php"); exit; }

$stmt = $db->prepare("SELECT user_id FROM session_tokens WHERE session_token = ? LIMIT 1");
$stmt->bind_param("s", $user_token);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
$stmt->close();

if (!$row) { header("location:onboard.php"); exit; }
$viewer_user_id = (int)$row['user_id'];

// user being viewed from URL, e.g. user-stats.php?id=152
$profile_user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($profile_user_id <= 0) {
  header("location:onboard.php");
  exit;
}

/* ============================
   User profile
============================ */
$stmt = $db->prepare("SELECT first_name, last_name, picture, email, units FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $profile_user_id);
$stmt->execute();
$res = $stmt->get_result();
$u = $res->fetch_assoc();
$stmt->close();

$first_name = $u['first_name'] ?? '';
$last_name  = $u['last_name'] ?? '';
$units      = $u['units'] ?? 'Metric';

$stmt = $db->prepare("
  SELECT file_url, approved
  FROM user_profile_pics
  WHERE user_id = ? AND (image_deleted IS NULL OR image_deleted = 0)
  ORDER BY id DESC LIMIT 1
");
$stmt->bind_param("i", $profile_user_id);
$stmt->execute();
$res = $stmt->get_result();
$pp = $res->fetch_assoc();
$stmt->close();

$file_url = $pp['file_url'] ?? ($u['picture'] ?? '');
if ($file_url && !preg_match('#^https?://#i', $file_url)) {
  $file_url = 'https://app.local-tourist.co.uk/new/' . ltrim($file_url, '/');
}

/* ============================
   Helpers
============================ */


function norm_km($s){ $t=trim((string)$s); if($t==='')return 0.0;
  if(preg_match('/([\d\.,]+)/',$t,$m)){ $n=(float)str_replace(',','.', $m[1]);
    if(stripos($t,'mi')!==false) return $n*1.60934; return $n; } return 0.0; }
function norm_meters($s){ $t=trim((string)$s); if($t==='')return 0.0;
  if(preg_match('/([\d\.,]+)/',$t,$m)){ $n=(float)str_replace(',','.', $m[1]);
    if(stripos($t,'ft')!==false) return $n*0.3048; return $n; } return 0.0; }
function norm_minutes($tt,$start=null,$end=null){
  $tt=trim((string)$tt);
  if($tt!==''){
    if(preg_match('/(\d+)\s*h/i',$tt,$mh)){ $h=(int)$mh[1]; $m=0; if(preg_match('/(\d+)\s*m/i',$tt,$mm))$m=(int)$mm[1]; return $h*60+$m; }
    if(preg_match('/(\d+)\s*m/i',$tt,$mm)) return (int)$mm[1];
    if(preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/',$tt,$m)){ $h=(int)$m[1]; $mi=(int)$m[2]; $s=isset($m[3])?(int)$m[3]:0; return $h*60+$mi+(int)round($s/60); }
  }
  $ds=$start?strtotime($start):null; $de=$end?strtotime($end):null;
  return ($ds&&$de&&$de>$ds)?(int)round(($de-$ds)/60):0;
}

/* ============================
   Load rows (ALL TIME for tabs)
============================ */
$rows=[];

$stmt = $db->prepare("
  SELECT
    COALESCE(NULLIF(a.start_time,''), a.datetime) AS dt,
    a.distance_travelled,
    a.elevation_gain,
    a.time_taken,
    a.start_time,
    a.end_time,
    a.route_id,

    r.id AS r_id,
    r.name AS r_name,
    r.difficulty AS r_difficulty,
    r.preview_image AS r_preview_image,
    r.distance AS r_distance,
    r.elevation_gain AS r_elevation_gain,
    r.slug AS r_slug
  FROM user_route_activity a
  LEFT JOIN routes r ON r.id = a.route_id
  WHERE a.user_id = ?
");
$stmt->bind_param("i",$profile_user_id);
$stmt->execute();
$res=$stmt->get_result();
while($r=$res->fetch_assoc()){ $r['source']='route'; $rows[]=$r; }
$stmt->close();

$stmt = $db->prepare("
  SELECT 
    COALESCE(NULLIF(start_time,''), datetime) AS dt,
    distance_travelled,
    elevation_gain,
    time_taken,
    start_time,
    end_time,
    preview_image
  FROM user_freewalk_activity
  WHERE user_id = ?
");
$stmt->bind_param("i",$profile_user_id);
$stmt->execute();
$res=$stmt->get_result();
while($r=$res->fetch_assoc()){ $r['source']='freewalk'; $rows[]=$r; }
$stmt->close();

/* ============================
   Normalize to walk records
============================ */
$activities = [];

foreach($rows as $r){
  $dt=$r['dt']??''; $ts=$dt?strtotime($dt):0; if(!$ts) continue;

  $km = norm_km($r['distance_travelled']);
    
    // 🚫 Skip zero-distance activities
  if ($km <= 0) continue;
    
  $m  = ($r['source']==='freewalk')
        ? ((float)$r['elevation_gain']*0.3048)
        : norm_meters($r['elevation_gain']);

  $route = null;
$image = '';

// ROUTE activity
if ($r['source'] === 'route') {

    $image = $r['r_preview_image'] ?? '';

    if ($image && !preg_match('#^https?://#i', $image)) {
        $image = 'https://app.local-tourist.co.uk/new/' . ltrim($image,'/');
    }

    $route = [
      'id' => (int)($r['r_id'] ?? 0),
      'name' => (string)($r['r_name'] ?? 'Route'),
      'difficulty' => (string)($r['r_difficulty'] ?? ''),
      'slug' => (string)($r['r_slug'] ?? ''),
    ];
}

// FREEWALK activity
if ($r['source'] === 'freewalk') {

    $image = $r['preview_image'] ?? '';

    if ($image && !preg_match('#^https?://#i', $image)) {
        $image = 'https://app.local-tourist.co.uk/new/' . ltrim($image,'/');
    }
}

 $activities[] = [
  'ts'=>$ts,
  'day'=>date('Y-m-d',$ts),
  'month'=>date('Y-m',$ts),
  'year'=>(int)date('Y',$ts),
  'km'=>$km,
  'm'=>$m,
  'min'=>norm_minutes($r['time_taken'],$r['start_time'],$r['end_time']),
  'source'=>$r['source'],
  'route'=>$route,
  'image'=>$image,   // 👈 THIS IS THE IMPORTANT LINE
];
}

/* ============================
   Imperial conversion settings
============================ */
$distance_label = ($units==='Imperial') ? 'mi' : 'km';
$elev_label     = ($units==='Imperial') ? 'ft' : 'm';
$km_to_unit = ($units==='Imperial') ? (1/1.60934) : 1.0;
$m_to_unit  = ($units==='Imperial') ? 3.28084 : 1.0;

/* ============================
   Aggregate maps for JS
============================ */
$daily = [];   // Y-m-d => sums
$monthly = []; // Y-m => sums
$yearly = [];  // Y => sums

$min_ts = null; $max_ts = null;

foreach($activities as $w){
  $min_ts = ($min_ts===null) ? $w['ts'] : min($min_ts, $w['ts']);
  $max_ts = ($max_ts===null) ? $w['ts'] : max($max_ts, $w['ts']);

  $d = $w['day'];
  $mo = $w['month'];
  $y = (string)$w['year'];

  if(!isset($daily[$d]))   $daily[$d]   = ['km'=>0.0,'m'=>0.0,'min'=>0,'count'=>0];
  if(!isset($monthly[$mo]))$monthly[$mo]= ['km'=>0.0,'m'=>0.0,'min'=>0,'count'=>0];
  if(!isset($yearly[$y]))  $yearly[$y]  = ['km'=>0.0,'m'=>0.0,'min'=>0,'count'=>0];

  $daily[$d]['km']    += $w['km'];
  $daily[$d]['m']     += $w['m'];
  $daily[$d]['min']   += $w['min'];
  $daily[$d]['count'] += 1;

  $monthly[$mo]['km']    += $w['km'];
  $monthly[$mo]['m']     += $w['m'];
  $monthly[$mo]['min']   += $w['min'];
  $monthly[$mo]['count'] += 1;

  $yearly[$y]['km']    += $w['km'];
  $yearly[$y]['m']     += $w['m'];
  $yearly[$y]['min']   += $w['min'];
  $yearly[$y]['count'] += 1;
}

/* Convert aggregates to user units */
foreach($daily as $k=>$v){
  $daily[$k]['km'] = $v['km'] * $km_to_unit;
  $daily[$k]['m']  = $v['m']  * $m_to_unit;
}
foreach($monthly as $k=>$v){
  $monthly[$k]['km'] = $v['km'] * $km_to_unit;
  $monthly[$k]['m']  = $v['m']  * $m_to_unit;
}
foreach($yearly as $k=>$v){
  $yearly[$k]['km'] = $v['km'] * $km_to_unit;
  $yearly[$k]['m']  = $v['m']  * $m_to_unit;
}

/* Default year for initial view (current year) */
$default_year = (int)date('Y');
$page_title = "Stats";
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
<script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
  <title><?= htmlspecialchars($page_title) ?></title>

  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

  <style>
    input,
button,
textarea {
  font-size: 16px;
}

    :root{
      --bg:#ffffff;
      --text:#0b0b0f;
      --muted:#8b90a7;
      --card:#ffffff;
      --card-border:#e9ebf2;
      --seg-bg:#f2f3f6;
      --accent:#ff6a2a;
      --shadow:0 2px 10px rgba(15, 23, 42, .06);
      --radius:16px;
      --radius2:18px;
      --pad:16px;
      --font:-apple-system, BlinkMacSystemFont, "SF Pro Display","SF Pro Text", Inter, system-ui, Segoe UI, Roboto, Helvetica, Arial, sans-serif;
    }

    html,body{ height:100%; background:var(--bg); margin:0; font-family:var(--font); color:var(--text); }
    *{ box-sizing:border-box; -webkit-tap-highlight-color: transparent; }
    .wrap{ max-width:430px; margin:0 auto; padding:18px 16px 18px; }

    /* top row */
    .toprow{ display:flex; align-items:center; gap:10px; margin-bottom:14px; }
    .close{
      width:34px; height:34px; border-radius:999px;
      display:grid; place-items:center; color:var(--text);
      border:1px solid transparent;
    }
    .close span{ font-size:28px; line-height:1; transform:translateY(-1px); }

    /* segmented control */
    .seg{
      flex:1;
      background:var(--seg-bg);
      border-radius:999px;
      padding:4px;
      display:flex;
      gap:4px;
    }
    .seg button{
      flex:1;
      border:0;
      background:transparent;
      color:var(--text);
      font-weight:600;
      font-size:13px;
      padding:8px 6px;
      border-radius:999px;
      cursor:pointer;
    }
    .seg button.active{
      background:#fff;
      box-shadow:0 1px 2px rgba(0,0,0,.06);
    }

    /* chart area */
    .chartArea{
      position:relative;
      margin-top:6px;
      padding-top:6px;
    }
    .valueCard{
      position:absolute;
      left:50%;
      top:18px;
      width:220px;
      background:#fff;
      border:2px solid var(--accent);
      border-radius:14px;
      padding:14px 14px 12px;
      box-shadow:0 2px 12px rgba(0,0,0,.04);
      z-index:10;
    }
    .valueRow{ display:flex; align-items:center; justify-content:space-between; gap:10px; }
    .valueBig{ font-size:22px; font-weight:800; letter-spacing:-.02em; }
    .valueSub{ margin-top:2px; font-size:12px; color:var(--muted); font-weight:600; }
    .chev{ font-size:22px; color:#1f2937; opacity:.85; transform:translateY(-1px); }

 .chartWrap{
  height:330px;
  padding-top:80px; /* 👈 RESERVED SPACE FOR CARD */
  border-radius:18px;
  background:transparent;
  position:relative;
}

    canvas{ width:100% !important; height:100% !important; }

    /* bottom cards */
    .statsGrid{
      display:grid;
      grid-template-columns:1fr 1fr;
      gap:12px;
      margin-top:14px;
    }
    .statCard{
      background:var(--card);
      border:2px solid var(--card-border);
      border-radius:14px;
      padding:14px 14px 12px;
      box-shadow:0 0 0 rgba(0,0,0,0);
      cursor:pointer;
      user-select:none;
    }
    .statCard.active{ border-color:var(--accent); }
    .statLabel{ font-size:12px; font-weight:700; color:#6b7280; }
    .statValue{ margin-top:4px; font-size:20px; font-weight:900; letter-spacing:-.02em; }
    .statRange{ margin-top:2px; font-size:12px; color:var(--muted); font-weight:600; }

    /* Custom range row */
    .rangeRow{
      display:none;
      align-items:center;
      gap:10px;
      margin:10px 0 6px;
    }
    .rangeRow.show{ display:flex; }
    .rangeInput{
      flex:1;
      border:1px solid #e5e7eb;
      background:#fff;
      border-radius:10px;
      padding:10px 12px;
      font-weight:700;
      color:#111827;
      font-size:14px;
    }
    .rangeInput::placeholder{ color:#c0c4d1; font-weight:700; }
    .rangeClear{
      width:36px; height:36px; border-radius:10px;
      border:1px solid #e5e7eb; background:#fff;
      font-size:18px; font-weight:800; cursor:pointer;
      display:grid; place-items:center; color:black;
    }

    /* Datepicker modal */
   .dpOverlay{
  overflow:hidden;
}

    .dpOverlay.show{ display:flex; }
    .dp{
  margin-top:110px;
  width:calc(100vw - 32px);   /* 👈 force fit viewport */
  max-width:390px;
  background:#fff;
  border-radius:18px;
  box-shadow:0 18px 60px rgba(0,0,0,.12);
  padding:16px 16px 14px;
  border:1px solid #eef0f6;
}

    .dpTop{
      display:flex; align-items:center; justify-content:space-between;
      margin-bottom:10px;
    }
    .dpTitle{ font-weight:900; letter-spacing:-.02em; }
    .dpClose{
      width:34px; height:34px; border-radius:999px; border:1px solid #eef0f6;
      background:#fff; font-size:20px; font-weight:900; cursor:pointer;
      display:grid; place-items:center;
    }
    .dpDow{
      display:grid; grid-template-columns:repeat(7,1fr);
      gap:6px; color:#9aa0b3; font-weight:800; font-size:12px;
      margin:10px 0 8px;
      text-align:center;
    }
    .dpGrid{
      display:grid; grid-template-columns:repeat(7,1fr);
      gap:6px;
    }
    .dpDay{
      height:40px;
      border-radius:12px;
      display:grid; place-items:center;
      font-weight:800;
      color:#111827;
      cursor:pointer;
      user-select:none;
    }
    .dpDay.mute{ color:#c4c8d6; cursor:default; }
    .dpDay.sel{ background:rgba(255,106,42,.14); color:#111827; border:1px solid rgba(255,106,42,.35); }
    .dpNav{
      display:flex; gap:8px; align-items:center;
    }
    .dpBtn{
      width:34px; height:34px; border-radius:12px;
      border:1px solid #eef0f6; background:#fff;
      font-size:16px; font-weight:900; cursor:pointer;
      display:grid; place-items:center;
    }
.valueLine{
  position:absolute;
  width:3px;
  background:grey;
  opacity:.85;
  z-index:4;
}


.chartWrap canvas{
  position:relative;
  z-index:1;
}

.valueLine{
  z-index:5;
}
.title {
    font-weight: 800;
    font-size: 24px;
    letter-spacing: -.2px;
}
.sheetOverlay{
  position:fixed;
  inset:0;
  background:rgba(0,0,0,.35);
  display:none;
  z-index:2000;
}

.sheetOverlay.show{ display:block; }

.sheet{
  position:absolute;
  left:0; right:0; bottom:0;
  height:85vh;                  /* full screen */
  background:#fff;
  border-top-left-radius:22px;
  border-top-right-radius:22px;
  transform:translateY(12px);
  animation:sheetIn .18s ease-out forwards;
  box-shadow:0 -20px 60px rgba(0,0,0,.18);
  display:flex;
  flex-direction:column;
  padding-bottom: env(safe-area-inset-bottom);
}

@keyframes sheetIn{
  to { transform:translateY(0); }
}

.sheetHandle{
  width:44px;
  height:5px;
  border-radius:999px;
  background:#e5e7eb;
  margin:10px auto 6px;
}

.sheetTop{
  display:flex;
  align-items:center;
  justify-content:space-between;
  padding:10px 16px 12px;
  border-bottom:1px solid #eef0f6;
}

.sheetTitle{
  font-weight:900;
  letter-spacing:-.02em;
  font-size:24px;
}

.sheetClose{
  width:36px; height:36px;
  border-radius:999px;
  border:1px solid #eef0f6;
  background:#fff;
  font-size:22px;
  font-weight:900;
  cursor:pointer;
  display:grid;
  place-items:center;
    color:black;
}

.sheetBody{
  padding:14px 14px 18px;
  overflow:auto;
  -webkit-overflow-scrolling:touch;
}

/* Route card */
.routeCard{
  border-radius:22px;
  border:1px solid #eef0f6;
  overflow:hidden;
  background:#fff;
  box-shadow:0 10px 28px rgba(15,23,42,.08);
  margin-bottom:14px;
}

.routeImg{
  width:100%;
  height:180px;
  object-fit:cover;
  display:block;
  background:#f3f4f6;
}

.routeInner{
  padding:14px 16px 14px;
}

.routeName{
  font-size:16px;
  font-weight:600;
  letter-spacing:-.02em;
  margin:0 0 10px;
}

.routeMeta{
  display:flex;
  gap:18px;
  align-items:center;
  font-weight:800;
  color:#111827;
    font-size:12px;
}

.metaItem{
  display:flex;
  align-items:center;
  gap:8px;
  color:#111827;
    font-weight: 400;
}

.metaSub{
  color:#6b7280;
    font-size:12px;
}
  .sheetSub{
  font-size:13px;
  color:#6b7280;
  font-weight:600;
  margin-top:4px;
}  
</style>
</head>

<body>
  <div class="wrap" style='margin-top:90px'>

  <div class="profile-header" style="pading-top:30px !important">

  <div class="profile-header-row">

    <!-- LEFT: Avatar + Name -->
    
        <?php $title_name = trim($first_name); ?>
<div class="title" style="font-size: 28px;margin-top:10px">
  <?= htmlspecialchars($title_name) ?><?= (substr($title_name, -1) === 's' || substr($title_name, -1) === 'S') ? "'" : "'s" ?> Stats
</div>
      <div style="width:42px"></div>
      </div>
   

</div>
    <div class="toprow" style='margin-top:20px'>
     

      <div class="seg" role="tablist" aria-label="Period">
        <button class="active" data-period="week"  type="button">Week</button>
        <button data-period="month" type="button">Month</button>
        <button data-period="year"  type="button">Year</button>
        <button data-period="all"   type="button">All</button>
        <button data-period="custom" type="button">Custom</button>
      </div>
    </div>

    <div class="rangeRow" id="rangeRow">
     <input class="rangeInput" id="fromInput" type="date">
<input class="rangeInput" id="toInput" type="date">

      <button class="rangeClear" id="clearRange" type="button">×</button>
    </div>

  <div class="chartArea">

  <div class="valueCard" id="valueCard" role="button" tabindex="0">
    <div class="valueRow">
      <div>
        <div class="valueBig" id="vcValue">0.00 <?= htmlspecialchars($distance_label) ?></div>
        <div class="valueSub" id="vcSub">Today</div>
      </div>
<div class="chev" id="valueChevron">›</div>
    </div>
  </div>

  <!-- 👇 MOVE valueLine HERE -->
  <div class="valueLine" id="valueLine"></div>

  <div class="chartWrap">
    <canvas id="chart"></canvas>
  </div>

</div>

    <div class="statsGrid" aria-label="Totals">
      <div class="statCard active" data-metric="distance" id="cardDistance">
        <div class="statLabel">Total Distance</div>
        <div class="statValue" id="totDistance">0.00 <?= htmlspecialchars($distance_label) ?></div>
        <div class="statRange" id="rangeDistance">—</div>
      </div>

      <div class="statCard" data-metric="elevation" id="cardElevation">
        <div class="statLabel">Total Elevation Gain</div>
        <div class="statValue" id="totElevation">0 <?= htmlspecialchars($elev_label) ?></div>
        <div class="statRange" id="rangeElevation">—</div>
      </div>

      <div class="statCard" data-metric="time" id="cardTime">
        <div class="statLabel">Total Time</div>
        <div class="statValue" id="totTime">0h 0m</div>
        <div class="statRange" id="rangeTime">—</div>
      </div>

      <div class="statCard" data-metric="activities" id="cardActivities">
        <div class="statLabel">Total Activities</div>
        <div class="statValue" id="totActivities">0</div>
        <div class="statRange" id="rangeActivities">—</div>
      </div>
    </div>
  </div>

  <!-- Datepicker -->
  <div class="dpOverlay" id="dpOverlay" aria-hidden="true" style='display:none'>
    <div class="dp" role="dialog" aria-modal="true">
      <div class="dpTop">
        <div class="dpNav">
          <button class="dpBtn" id="dpPrev" type="button">‹</button>
          <div class="dpTitle" id="dpTitle">February 2026</div>
          <button class="dpBtn" id="dpNext" type="button">›</button>
        </div>
        <button class="dpClose" id="dpClose" type="button">×</button>
      </div>

      <div class="dpDow">
        <div>M</div><div>T</div><div>W</div><div>T</div><div>F</div><div>S</div><div>S</div>
      </div>
      <div class="dpGrid" id="dpGrid"></div>
    </div>
  </div>

    
     <div class="sheetOverlay" id="sheetOverlay" aria-hidden="true">
  <div class="sheet" role="dialog" aria-modal="true">
    

   <div class="sheetTop">
  <div>
    <div class="sheetTitle" id="sheetTitle">Activities</div>
    <div class="sheetSub" id="sheetSub"></div>
  </div>

  <button class="sheetClose" id="sheetClose" type="button">
    <i class='fa-light fa-times'></i>
  </button>
</div>

    <div class="sheetBody" id="sheetList"></div>
  </div>
</div>
    
<script>
/* ============================
   Data from PHP
============================ */
const UNITS = <?= json_encode($units) ?>;
const DIST_LABEL = <?= json_encode($distance_label) ?>;
const ELEV_LABEL = <?= json_encode($elev_label) ?>;
const DAILY   = <?= json_encode($daily) ?>;     // { "YYYY-MM-DD": {km,m,min,count} }
const MONTHLY = <?= json_encode($monthly) ?>;   // { "YYYY-MM": {km,m,min,count} }
const YEARLY  = <?= json_encode($yearly) ?>;    // { "YYYY": {km,m,min,count} }
const MIN_TS  = <?= json_encode($min_ts ? (int)$min_ts : null) ?>;
const MAX_TS  = <?= json_encode($max_ts ? (int)$max_ts : null) ?>;

/* ============================
   Helpers
============================ */
const pad2 = n => String(n).padStart(2,'0');
let activePointIndex = null;

function getBiggestPointIndex(values) {
  let biggest = 0;
  let index = 0;

  for (let i = 0; i < values.length; i++) {
    if (values[i] > biggest) {
      biggest = values[i];
      index = i;
    }
  }

  return index;
}



function moveLineToIndex(index){
  if (!chart) return;

  const line = document.getElementById('valueLine');
  const card = document.getElementById('valueCard');
  const chartAreaEl = document.querySelector('.chartArea');

  const meta = chart.getDatasetMeta(0);
  const point = meta.data[index];
  if (!point) return;

  const canvasRect = chart.canvas.getBoundingClientRect();
  const areaRect   = chartAreaEl.getBoundingClientRect();

  // canvas → chartArea coordinates
  const pointX = canvasRect.left - areaRect.left + point.x;
  const pointY = canvasRect.top  - areaRect.top  + point.y;

  // card bottom (TRUE visual edge)
  const cardRect = card.getBoundingClientRect();
const cardBottomY = cardRect.bottom - areaRect.top + 1;


  // center card on point
  const cardWidth = card.offsetWidth;
  let cardX = pointX - cardWidth / 2;
  cardX = Math.max(8, Math.min(chartAreaEl.clientWidth - cardWidth - 8, cardX));
  card.style.left = `${cardX}px`;

  // draw line
  const topY = Math.min(pointY, cardBottomY);
  const height = Math.abs(pointY - cardBottomY);

  line.style.left = `${pointX}px`;
  line.style.top = `${topY}px`;
  line.style.height = `${height}px`;
  line.style.display = 'block';
}










function ymd(d){
  return `${d.getFullYear()}-${pad2(d.getMonth()+1)}-${pad2(d.getDate())}`;
}
function ym(d){
  return `${d.getFullYear()}-${pad2(d.getMonth()+1)}`;
}
function fmtRange(start, end){
  // "Jan 12 – Jan 18, 2025" style
  const optA = {month:'short', day:'numeric'};
  const optB = {month:'short', day:'numeric', year:'numeric'};
  const sameYear = start.getFullYear() === end.getFullYear();
  const sameMonth = start.getMonth() === end.getMonth();
  if (sameYear){
    if (sameMonth){
  // Jan 12 – 18 2025
  const left = start.toLocaleDateString(undefined, {month:'short', day:'numeric'});
  const right = `${end.getDate()} ${end.getFullYear()}`;
  return `${left} - ${right}`;
}
    return `${start.toLocaleDateString(undefined,optA)} - ${end.toLocaleDateString(undefined,optB)}`;
  }
  return `${start.toLocaleDateString(undefined,optB)} - ${end.toLocaleDateString(undefined,optB)}`;
}
function fmtMonthYear(d){
  return d.toLocaleDateString(undefined,{month:'long', year:'numeric'});
}
function minutesToHm(min){
  min = Math.max(0, Math.round(min));
  const h = Math.floor(min/60);
  const m = min%60;
  return `${h}h ${m}m`;
}
function sumMetricInDays(start, end){
  // inclusive start, inclusive end
  let km=0,m=0,min=0,count=0;
  const cur = new Date(start);
  while(cur <= end){
    const key = ymd(cur);
    if (DAILY[key]){
      km += +DAILY[key].km || 0;
      m  += +DAILY[key].m  || 0;
      min += +DAILY[key].min || 0;
      count += +DAILY[key].count || 0;
    }
    cur.setDate(cur.getDate()+1);
  }
  return {km,m,min,count};
}
function weekStartMonday(d){
  const x = new Date(d);
  const day = (x.getDay()+6)%7; // Mon=0
  x.setDate(x.getDate()-day);
  x.setHours(0,0,0,0);
  return x;
}

/* ============================
   UI State
============================ */
let state = {
  period: 'week',            // week | month | year | all | custom
  metric: 'distance',        // distance | elevation | time | activities
  focusDate: new Date(),     // used for week/month/year focus
  customFrom: null,
  customTo: null,
  picking: 'from'            // datepicker: from/to
};

/* Clamp focusDate to available data if no data today */


/* ============================
   Segmented control
============================ */
document.querySelectorAll('.seg button').forEach(btn=>{
  btn.addEventListener('click', ()=>{
    document.querySelectorAll('.seg button').forEach(b=>b.classList.remove('active'));
    btn.classList.add('active');
    state.period = btn.dataset.period;

    // show/hide custom row
    document.getElementById('rangeRow').classList.toggle('show', state.period==='custom');

    // default custom range: this week
    if (state.period==='custom' && (!state.customFrom || !state.customTo)){
      const ws = weekStartMonday(state.focusDate);
      const we = new Date(ws); we.setDate(we.getDate()+6);
      state.customFrom = ws;
      state.customTo = we;
      syncCustomInputs();
    }

    renderAll();
  });
});

/* ============================
   Stat cards switch dataset
============================ */
document.querySelectorAll('.statCard').forEach(card=>{
  card.addEventListener('click', ()=>{
    document.querySelectorAll('.statCard').forEach(c=>c.classList.remove('active'));
    card.classList.add('active');
    state.metric = card.dataset.metric;
    renderAll();
  });
});

/* ============================
   Custom range inputs + picker
============================ */
const fromInput = document.getElementById('fromInput');
const toInput   = document.getElementById('toInput');

fromInput.addEventListener('click', ()=>{ state.picking='from'; openDatepicker(state.customFrom || state.focusDate); });
toInput.addEventListener('click',   ()=>{ state.picking='to';   openDatepicker(state.customTo   || state.focusDate); });

document.getElementById('clearRange').addEventListener('click', ()=>{
  state.customFrom = null;
  state.customTo = null;
  fromInput.value = '';
  toInput.value = '';
  renderAll();
});

function syncCustomInputs(){
  fromInput.value = state.customFrom ? ymd(state.customFrom) : '';
  toInput.value   = state.customTo   ? ymd(state.customTo)   : '';
}

/* ============================
   Datepicker (simple iOS-like)
============================ */
const dpOverlay = document.getElementById('dpOverlay');
const dpGrid = document.getElementById('dpGrid');
const dpTitle = document.getElementById('dpTitle');
let dpView = new Date(); dpView.setDate(1);

document.getElementById('dpClose').addEventListener('click', closeDatepicker);
dpOverlay.addEventListener('click', (e)=>{ if(e.target === dpOverlay) closeDatepicker(); });

document.getElementById('dpPrev').addEventListener('click', ()=>{
  dpView.setMonth(dpView.getMonth()-1);
  drawDatepicker();
});
document.getElementById('dpNext').addEventListener('click', ()=>{
  dpView.setMonth(dpView.getMonth()+1);
  drawDatepicker();
});

function openDatepicker(seedDate){
  dpView = new Date(seedDate || new Date());
  dpView.setDate(1);
  dpOverlay.classList.add('show');
  dpOverlay.setAttribute('aria-hidden','false');
  drawDatepicker();
}
function closeDatepicker(){
  dpOverlay.classList.remove('show');
  dpOverlay.setAttribute('aria-hidden','true');
}
function drawDatepicker(){
  dpTitle.textContent = fmtMonthYear(dpView);

  dpGrid.innerHTML = '';
  const first = new Date(dpView);
  const last = new Date(dpView); last.setMonth(last.getMonth()+1); last.setDate(0);

  // Monday-first index
  const firstDow = (first.getDay()+6)%7; // 0..6
  for(let i=0;i<firstDow;i++){
    const div = document.createElement('div');
    div.className='dpDay mute';
    div.textContent='';
    dpGrid.appendChild(div);
  }

  const selected = (state.picking==='from' ? state.customFrom : state.customTo);
  const selKey = selected ? ymd(selected) : null;

  for(let d=1; d<=last.getDate(); d++){
    const cur = new Date(dpView.getFullYear(), dpView.getMonth(), d);
    const key = ymd(cur);

    const div = document.createElement('div');
    div.className = 'dpDay' + (selKey===key ? ' sel' : '');
    div.textContent = String(d);

    div.addEventListener('click', ()=>{
      if (state.picking==='from'){
        state.customFrom = cur;
        // auto-correct if from > to
        if (state.customTo && state.customFrom > state.customTo) state.customTo = new Date(cur);
      } else {
        state.customTo = cur;
        if (state.customFrom && state.customFrom > state.customTo) state.customFrom = new Date(cur);
      }
      syncCustomInputs();
      closeDatepicker();
      renderAll();
    });

    dpGrid.appendChild(div);
  }
}

/* ============================
   Chart
============================ */
const ctx = document.getElementById('chart');
let chart;

function buildPeriodSeries(){
  const metric = state.metric;

  // returns {labels, values, pointsMeta, rangeStart, rangeEnd}
  const now = new Date(state.focusDate);
  now.setHours(0,0,0,0);

  if (state.period === 'week'){
    const ws = weekStartMonday(now);
    const labels = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
    const values = [];
    const pointsMeta = [];
    for(let i=0;i<7;i++){
      const d = new Date(ws); d.setDate(ws.getDate()+i);
      const key = ymd(d);
      const rec = DAILY[key] || {km:0,m:0,min:0,count:0};
      values.push(metricValue(rec, metric));
      pointsMeta.push({date: new Date(d), label: labels[i]});
    }
    const we = new Date(ws); we.setDate(we.getDate()+6);
    return {labels, values, pointsMeta, rangeStart: ws, rangeEnd: we};
  }

  if (state.period === 'month'){
    const ms = new Date(now.getFullYear(), now.getMonth(), 1);
    const me = new Date(now.getFullYear(), now.getMonth()+1, 0);
    const days = me.getDate();
    const labels = [];
    const values = [];
    const pointsMeta = [];
    for(let d=1; d<=days; d++){
      const cur = new Date(now.getFullYear(), now.getMonth(), d);
      const key = ymd(cur);
      const rec = DAILY[key] || {km:0,m:0,min:0,count:0};
      labels.push(String(d));
      values.push(metricValue(rec, metric));
      pointsMeta.push({date: new Date(cur), label: String(d)});
    }
    return {labels, values, pointsMeta, rangeStart: ms, rangeEnd: me};
  }

  if (state.period === 'year'){
    const ys = new Date(now.getFullYear(), 0, 1);
    const ye = new Date(now.getFullYear(), 11, 31);
    const labels = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    const values = [];
    const pointsMeta = [];
    for(let m=0; m<12; m++){
      const key = `${now.getFullYear()}-${pad2(m+1)}`;
      const rec = MONTHLY[key] || {km:0,m:0,min:0,count:0};
      values.push(metricValue(rec, metric));
      pointsMeta.push({date: new Date(now.getFullYear(), m, 1), label: labels[m], monthKey: key});
    }
    return {labels, values, pointsMeta, rangeStart: ys, rangeEnd: ye};
  }

  if (state.period === 'all'){
    const years = Object.keys(YEARLY).sort((a,b)=>+a-+b);
    const labels = years;
    const values = years.map(y => metricValue(YEARLY[y] || {km:0,m:0,min:0,count:0}, metric));
    const pointsMeta = years.map(y => ({year:+y}));
    const rs = years.length ? new Date(+years[0],0,1) : new Date(now);
    const re = years.length ? new Date(+years[years.length-1],11,31) : new Date(now);
    return {labels, values, pointsMeta, rangeStart: rs, rangeEnd: re};
  }

  // custom
  const start = state.customFrom ? new Date(state.customFrom) : weekStartMonday(now);
  const end   = state.customTo   ? new Date(state.customTo)   : (()=>{ const x=new Date(start); x.setDate(x.getDate()+6); return x; })();
  start.setHours(0,0,0,0); end.setHours(0,0,0,0);

  // If range <= 35 days show daily ticks, else show monthly ticks
  const days = Math.floor((end-start)/(24*3600*1000))+1;

  if (days <= 35){
    const labels = [];
    const values = [];
    const pointsMeta = [];
    const cur = new Date(start);
    while(cur <= end){
      labels.push(String(cur.getDate()));
      const key = ymd(cur);
      const rec = DAILY[key] || {km:0,m:0,min:0,count:0};
      values.push(metricValue(rec, metric));
      pointsMeta.push({date: new Date(cur)});
      cur.setDate(cur.getDate()+1);
    }
    return {labels, values, pointsMeta, rangeStart: start, rangeEnd: end};
  } else {
    // monthly buckets within range
    const labels = [];
    const values = [];
    const pointsMeta = [];
    let cur = new Date(start.getFullYear(), start.getMonth(), 1);
    const endMonth = new Date(end.getFullYear(), end.getMonth(), 1);

    while(cur <= endMonth){
      const key = ym(cur);
      const rec = MONTHLY[key] || {km:0,m:0,min:0,count:0};
      labels.push(cur.toLocaleDateString(undefined,{month:'short'}));
      values.push(metricValue(rec, metric));
      pointsMeta.push({monthKey:key, date:new Date(cur)});
      cur.setMonth(cur.getMonth()+1);
    }
    return {labels, values, pointsMeta, rangeStart: start, rangeEnd: end};
  }
}

function metricValue(rec, metric){
  if (metric==='distance') return +(rec.km || 0);
  if (metric==='elevation') return +(rec.m || 0);
  if (metric==='time') return +((rec.min || 0)/60); // hours in chart
  return +(rec.count || 0);
}

function yTickFormat(value){
  if (state.metric==='distance') {
 return `${Number(value).toFixed(1)} ${DIST_LABEL}`;
  }

  if (state.metric==='elevation') {
    return `${value} ${ELEV_LABEL}`;
  }

  if (state.metric==='time') {
    const totalMinutes = Math.round(value * 60);

    if (totalMinutes < 60) {
      return `${totalMinutes}m`;        // under 1 hour
    }

    const h = Math.floor(totalMinutes / 60);
    const m = totalMinutes % 60;

    return m === 0 
      ? `${h}h`                         // exact hour
      : `${h}h ${m}m`;                  // hours + mins
  }

  return `${value}`;
}


let currentSeries = null;

/* ============================
   Render
============================ */
function renderAll(){
  const series = buildPeriodSeries();
currentSeries = series;

  renderChart(series);
  renderTotals(series);

  // pick the highest point AFTER chart exists
  activePointIndex = getBiggestPointIndex(series.values);
  renderHeaderCard(series);
}



function renderHeaderCard(series){
  const idx = (activePointIndex != null) ? activePointIndex : 0;
  const val = series.values[idx] ?? 0;

    const chevron = document.getElementById('valueChevron');

if (!val || val === 0) {
  chevron.style.display = 'none';
} else {
  chevron.style.display = 'block';
}
    
  const vcValue = document.getElementById('vcValue');
  const vcSub   = document.getElementById('vcSub');

  if (state.metric==='distance'){
    vcValue.textContent = `${val.toFixed(2)} ${DIST_LABEL}`;
  } else if (state.metric==='elevation'){
    vcValue.textContent = `${Math.round(val)} ${ELEV_LABEL}`;
  } else if (state.metric==='time'){
    const minutes = Math.round((val||0)*60);
    vcValue.textContent = minutesToHm(minutes);
  } else {
    vcValue.textContent = `${Math.round(val)}`;
  }

const meta = series.pointsMeta[idx];

if (meta) {

  // WEEK view → show full day
  if (state.period === 'week' && meta.date) {
    vcSub.textContent = meta.date.toLocaleDateString(undefined,{
      weekday:'short',
      day:'numeric',
      month:'short',
      year:'numeric'
    });
  }

  // MONTH view → show day + month + year (no weekday)
  else if (state.period === 'month' && meta.date) {
    vcSub.textContent = meta.date.toLocaleDateString(undefined,{
      day:'numeric',
      month:'short',
      year:'numeric'
    });
  }

  // YEAR view → show month + year only
  else if (state.period === 'year' && meta.date) {
    vcSub.textContent = meta.date.toLocaleDateString(undefined,{
      month:'long',
      year:'numeric'
    });
  }

  // ALL view → show year only
  else if (state.period === 'all' && meta.year) {
    vcSub.textContent = meta.year;
  }

// CUSTOM → daily bucket
else if (state.period === 'custom' && meta.date && !meta.monthKey) {
  vcSub.textContent = meta.date.toLocaleDateString(undefined,{
    day:'numeric',
    month:'short',
    year:'numeric'
  });
}

// CUSTOM → monthly bucket
else if (state.period === 'custom' && meta.monthKey) {
  const [y,m] = meta.monthKey.split('-');
  const d = new Date(y, m-1, 1);
  vcSub.textContent = d.toLocaleDateString(undefined,{
    month:'long',
    year:'numeric'
  });
}

} else {
  vcSub.textContent = fmtRange(series.rangeStart, series.rangeEnd);
}

  moveLineToIndex(idx);
}



function renderTotals(series){
  const totals = (state.period === 'custom')
    ? sumMetricInDays(series.rangeStart, series.rangeEnd)
    : sumMetricInDays(series.rangeStart, series.rangeEnd);

  document.getElementById('totDistance').textContent =
    `${totals.km.toFixed(2)} ${DIST_LABEL}`;
  document.getElementById('totElevation').textContent =
    `${Math.round(totals.m)} ${ELEV_LABEL}`;
  document.getElementById('totTime').textContent =
    minutesToHm(totals.min);
  document.getElementById('totActivities').textContent =
    totals.count;

  const rangeText = fmtRange(series.rangeStart, series.rangeEnd);
  document.getElementById('rangeDistance').textContent = rangeText;
  document.getElementById('rangeElevation').textContent = rangeText;
  document.getElementById('rangeTime').textContent = rangeText;
  document.getElementById('rangeActivities').textContent = rangeText;
}

function renderChart(series){
  if (chart) chart.destroy();

  chart = new Chart(ctx, {
    type: 'bar',
    data: {
      labels: series.labels,
      datasets: [{
  data: series.values,

  backgroundColor: '#ec5e1e',
  borderColor: '#ec5e1e',
  borderWidth: 0,

  borderRadius: {
    topLeft: 8,
    topRight: 8,
    bottomLeft: 0,
    bottomRight: 0
  },
  borderSkipped: 'bottom',

  barPercentage: 0.6,
  categoryPercentage: 0.8
}]

    },
  options: {
  responsive: true,
  maintainAspectRatio: false,

  animation: false,


  plugins: {
    legend: { display: false },
    tooltip: { enabled: false }
  },

 onClick: (e) => {
  const points = chart.getElementsAtEventForMode(
    e,
    'nearest',
    { intersect: true },
    true
  );

  if (points.length && currentSeries) {
    activePointIndex = points[0].index;
    renderHeaderCard(currentSeries);
  }
}
,

  scales: {
    x: {
      grid: { display: false }
    },
    y: {
  position: 'right',
  beginAtZero: true,

  ticks: {
    count: 3,
    padding: 8,
    callback: (v) => yTickFormat(v)
  },

  grid: {
    drawBorder: false,
    color: 'rgba(0,0,0,0.08)',
    lineWidth: 1
  },

  border: {
    display: false           // 👈 THIS removes the vertical line
  }
}

  }
}

  });
  
}

/* ============================
   Init
============================ */
document.addEventListener('DOMContentLoaded', ()=>{
  document.getElementById('rangeRow').classList.remove('show');
  renderAll();
});

fromInput.addEventListener('change', () => {
  state.customFrom = fromInput.value ? new Date(fromInput.value) : null;
  renderAll();
});

toInput.addEventListener('change', () => {
  state.customTo = toInput.value ? new Date(toInput.value) : null;
  renderAll();
});
    

    
</script>
    
    <script>
        
    const ACTIVITIES = <?= json_encode($activities ?? []) ?> || [];
        function openSheet(title, meta){

  const overlay = document.getElementById('sheetOverlay');
  const body    = document.getElementById('sheetList');
  const sub     = document.getElementById('sheetSub');

  document.getElementById('sheetTitle').textContent = title || 'Activities';

  /* ============================
     Subtitle logic (PERIOD AWARE)
  ============================ */

  if (meta) {

    // WEEK → full weekday
    if (state.period === 'week' && meta.date) {
      sub.textContent = meta.date.toLocaleDateString(undefined,{
        weekday:'short',
        day:'numeric',
        month:'short',
        year:'numeric'
      });
    }

    // MONTH → day month year (no weekday)
    else if (state.period === 'month' && meta.date) {
      sub.textContent = meta.date.toLocaleDateString(undefined,{
        day:'numeric',
        month:'short',
        year:'numeric'
      });
    }

    // YEAR → month + year only
    else if (state.period === 'year' && meta.date) {
      sub.textContent = meta.date.toLocaleDateString(undefined,{
        month:'long',
        year:'numeric'
      });
    }

    // ALL → just year
    else if (state.period === 'all' && meta.year) {
      sub.textContent = meta.year;
    }

   
// CUSTOM → daily bucket
else if (state.period === 'custom' && meta.date && !meta.monthKey) {
  sub.textContent = meta.date.toLocaleDateString(undefined,{
    day:'numeric',
    month:'short',
    year:'numeric'
  });
}

// CUSTOM → monthly bucket
else if (state.period === 'custom' && meta.monthKey) {
  const [y,m] = meta.monthKey.split('-');
  const d = new Date(y, m-1, 1);
  sub.textContent = d.toLocaleDateString(undefined,{
    month:'long',
    year:'numeric'
  });
}
  }

  // Fallback to full range
  else if (currentSeries) {
    sub.textContent = fmtRange(
      currentSeries.rangeStart,
      currentSeries.rangeEnd
    );
  }

  /* ============================
     Open sheet
  ============================ */

  overlay.classList.add('show');
  overlay.setAttribute('aria-hidden','false');
  document.body.style.overflow = 'hidden';

  // Always scroll to top when reopening
  body.scrollTop = 0;
}
        
        
        
function closeSheet(){
  const overlay = document.getElementById('sheetOverlay');
  overlay.classList.remove('show');
  overlay.setAttribute('aria-hidden','true');
  document.body.style.overflow = '';
}

document.getElementById('sheetClose').addEventListener('click', closeSheet);
document.getElementById('sheetOverlay').addEventListener('click', (e)=>{
  if (e.target.id === 'sheetOverlay') closeSheet();
});

function fmtDistance(valKm){
  if (UNITS === 'Imperial') return `${(valKm/1.60934).toFixed(1)} mi`;
  return `${valKm.toFixed(1)} km`;
}
function fmtElev(valM){
  if (UNITS === 'Imperial') return `${Math.round(valM*3.28084)} ft`;
  return `${Math.round(valM)} m`;
}

function filterActivitiesForPoint(meta){
  if (!currentSeries || !meta) return [];

  // WEEK / MONTH / single-day CUSTOM
  if (meta.date && !meta.monthKey && !meta.year) {
    const key = ymd(meta.date);
    return ACTIVITIES.filter(a => a.day === key);
  }

  // YEAR / monthly CUSTOM bucket
  if (meta.monthKey) {
    return ACTIVITIES.filter(a => a.month === meta.monthKey);
  }

  // ALL / yearly bucket
  if (meta.year) {
    return ACTIVITIES.filter(a => String(a.year) === String(meta.year));
  }

  return [];
}
function renderActivitiesSheet(list){
  const container = document.getElementById('sheetList');
  container.innerHTML = '';

  if (!list.length){
    container.innerHTML = `
      <div style="padding:20px;font-weight:800;">
        No activities for this selection.
      </div>
    `;
    return;
  }

  list.forEach(a => {

    const dateObj = new Date(a.ts * 1000);

    const formattedDate = dateObj.toLocaleDateString(undefined,{
      weekday:'short',
      day:'numeric',
      month:'short',
      year:'numeric'
    });

    const formattedTime = dateObj.toLocaleTimeString(undefined,{
      hour:'2-digit',
      minute:'2-digit'
    });

    const distance = a.km || 0;
    const elevation = a.m || 0;
    const duration = a.min || 0;

    const img = a.image
  ? `<img class="routeImg" src="${a.image}" alt="">`
  : `<div class="routeImg" style="background:#f3f4f6"></div>`;

    const title = (a.route && a.route.name)
      ? a.route.name
      : 'Track & Go';

    const card = document.createElement('div');
    card.className = 'routeCard';

    card.innerHTML = `
      ${img}
      <div class="routeInner">

        <div class="routeName">${title}</div>

        <div class="metaSub" style="margin-bottom:10px;">
          ${formattedDate} • ${formattedTime}
        </div>

        <div class="routeMeta" style="flex-wrap:wrap; gap:12px;">
          <div class="metaItem">
            <i class='fa-light fa-clock'></i>  ${minutesToHm(duration)} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
          </div>

          <div class="metaItem">
             <i class='fa-light fa-route'></i>  ${distance.toFixed(2)} ${DIST_LABEL} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
          </div>

          <div class="metaItem">
             <i class='fa-light fa-mountain'></i>  ${Math.round(elevation)} ${ELEV_LABEL}
          </div>
        </div>

      </div>
    `;

    container.appendChild(card);
  });
}
// chevron click
document.querySelector('.chev').addEventListener('click', () => {
  if (activePointIndex == null || !currentSeries) return;

  const meta = currentSeries.pointsMeta[activePointIndex];
  const list = filterActivitiesForPoint(meta);

  openSheet('Activities', meta);
  renderActivitiesSheet(list);
});
    </script>
    
   
    
    
    
</body>
</html>
