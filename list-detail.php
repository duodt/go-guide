<?php

require_once __DIR__ . '/includes/config.php';

$Rnd = bin2hex(random_bytes(10)); // 20 chars


$db = goguide_db();
if ($db->connect_error) die("DB connection failed");
$db->set_charset("utf8mb4");

$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) die("Not logged in");

$stmt = $db->prepare("SELECT user_id FROM session_tokens WHERE session_token=? LIMIT 1");
$stmt->bind_param("s",$user_token);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

$user_id = (int)($row['user_id'] ?? 0);
if (!$user_id) die("Invalid session");

$list_id = (int)($_GET['id'] ?? 0);
if (!$list_id) die("Invalid list");

$stmt = $db->prepare("SELECT * FROM user_lists WHERE id=? AND user_id=? LIMIT 1");
$stmt->bind_param("ii",$list_id,$user_id);
$stmt->execute();
$list = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$list) die("List not found");

$stmt = $db->prepare("
  SELECT r.id, r.name, r.preview_image, r.difficulty, r.distance, r.google_elevation_gain
  FROM routes r
  JOIN user_list_routes lr ON lr.route_id = r.id
  WHERE lr.list_id = ?
  ORDER BY lr.id DESC
");
$stmt->bind_param("i",$list_id);
$stmt->execute();
$routes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

?>
<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
 <script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
   
    
<style>
html, body {
  margin: 0;
  padding: 0;
  overflow-x: hidden;
  max-width: 100%;
}

*, *::before, *::after {
  box-sizing: border-box;
}
  
body{
  margin:0;
  background:#fff;
  font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;
}

.wrap{
  padding:120px 20px 40px;
}

/* ===== GLASS PILL (MATCH ROUTE PAGE) ===== */

.glass-pill{
  position:fixed;
  top:20px;
  right:20px;
  display:flex;
  gap:14px;
  padding:12px 16px;
  border-radius:40px;
  background:rgba(255,255,255,.65);
  backdrop-filter:blur(20px);
  box-shadow:0 8px 20px rgba(0,0,0,.15);
  z-index:2000;
}

.glass-pill span{
  font-size:18px;
  cursor:pointer;
}

/* ===== HEADER ===== */

h1{
  font-size:28px;
  margin:0 0 6px;
}

.desc{
  color:#666;
  font-size:15px;
  margin-bottom:30px;
}

/* ===== ROUTE CARD (MATCH YOUR DESIGN) ===== */


.route-options-btn{
  position:absolute;
  top:12px;
  right:12px;
  width:38px;
  height:38px;
  border-radius:50%;
  background:rgba(255,255,255,.92);
  display:flex;
  align-items:center;
  justify-content:center;
  box-shadow:0 4px 12px rgba(0,0,0,.12);
  cursor:pointer;
  transition:transform .15s ease, background .15s ease;
  z-index:5;
}

.route-options-btn i{
  font-size:16px;
  color:#111;
}

.route-options-btn:active{
  transform:scale(.9);
  background:#f2f2f2;
}
    
.route-body{
  padding:20px;
  background-color: transparent;
}


/* ===== EMPTY ===== */

.empty{
  text-align:center;
  padding:80px 20px;
  color:#888;
  font-size:16px;
}

/* ===== ACTION SHEET (MATCH ROUTE PAGE) ===== */

.options-backdrop{
  position:fixed;
  inset:0;
  background:rgba(0,0,0,.4);
  opacity:0;
  pointer-events:none;
  transition:.25s ease;
  z-index:3000;
}



.sheet-open .options-backdrop{
  opacity:1;
  pointer-events:auto;
}


.sheet-card{
  background:#fff;
  border-top-left-radius:24px;
  border-top-right-radius:24px;
  overflow:hidden;
}

.sheet-item{
  width:100%;
  padding:20px;
  font-size:18px;
  background:#fff;
  border:none;
  border-bottom:1px solid #eee;
}

.sheet-danger{
  color:#e53935;
  font-weight:600;
}

.sheet-cancel{
  font-weight:600;
}

 
.glass-pill {
    display: flex;
    align-items: center;
    padding: 8px 14px;
    gap: 2px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(2.5px) saturate(80%);
    -webkit-backdrop-filter: blur(14px) saturate(180%);
    border: 1px solid rgba(255, 255, 255, 0.35);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12), inset 0 1px 0 rgba(255, 255, 255, 0.6);
    z-index: 999;
}

.glass-pill span {
  width: 34px;
  height: 34px;

  display: flex;
  align-items: center;
  justify-content: center;

  border-radius: 50%;
  cursor: pointer;

  transition: background 0.15s ease, transform 0.15s ease;
}

.glass-pill span i,
.glass-pill .ellipsis {
  font-size: 18px;
  color: #000;
}

.ellipsis {
  line-height: 1;
  margin-top: -2px;
}

/* Tap feedback */
.glass-pill span:active {
  background: rgba(0, 0, 0, 0.08);
  transform: scale(0.92);
}
#sheetStack {
  pointer-events: none;
}

#sheetStack .sheet,
#sheetStack .sheet-backdrop {
  pointer-events: auto;
}
.options-backdrop {
  pointer-events: none;
}

.sheet-open .options-backdrop {
  pointer-events: auto;
}
.top-bar {
  position: fixed;
  top: 50px !important;
  left:20px;
  z-index: 999; /* above everything */
  margin-left: 10px !important;
}
   
/* Options sheet */
.action-sheet { z-index: 1500001; }


.action-sheet{
  position: fixed;
  left: 0;
  right: 0;
  bottom: 0;
  padding: 10px 12px 18px;
  transform: translateY(110%);
  transition: transform .22s ease;
  z-index: 9999;
}

.sheet-handle{
  width: 44px;
  height: 5px;
  border-radius: 999px;
  background: rgba(255,255,255,.75);
  margin: 0 auto 10px;
}

.sheet-card{
  border-radius: 14px;
  overflow: hidden;
  box-shadow: 0 12px 30px rgba(0,0,0,.18);
  margin-bottom: 10px;
  background: rgba(255, 255, 255, 0.7);
    backdrop-filter: blur(2.5px) saturate(80%);
    -webkit-backdrop-filter: blur(14px) saturate(180%);
}

.sheet-item{
  width: 100%;
  border: 0;
  background: transparent;
  padding: 14px 16px;
  font-size: 17px;
  line-height: 1.2;
  text-align: center;
  color: #111;
  cursor: pointer;
}

.sheet-item + .sheet-item{
  border-top: 1px solid rgba(0,0,0,.08);
}

.sheet-item:active{
  background: rgba(0,0,0,.06);
}

.sheet-danger{
  color: #ff3b30; /* iOS destructive red */
  font-weight: 600;
}

.sheet-cancel{
  font-weight: 700;
}


.sheet-open .action-sheet{
  transform: translateY(0);
}
.options-backdrop{
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,.35);
  opacity: 0;
  pointer-events: none;
  transition: opacity .2s ease;
  z-index: 1500000; /* BELOW action sheet, ABOVE app */
}

.sheet-open .options-backdrop{
  opacity: 1;
  pointer-events: auto;
}


/* Sheet stack (iframe pages) */
#sheetStack { z-index: 1000000; }

/* Options sheet */
.action-sheet { z-index: 1500001; }

.options-backdrop{
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,.35);
  opacity: 0;
  pointer-events: none;
  transition: opacity .2s ease;
  z-index: 9998;
}

.options-backdrop.open{
  opacity: 1;
  pointer-events: auto;
}

#actionSheet,
#routeSheet{
  position: fixed !important;
  left: 0 !important;
  right: 0 !important;
  bottom: -420px !important;
  padding: 10px 12px 18px !important;
  box-sizing: border-box !important;
  z-index: 9999 !important;
  opacity: 0;
  pointer-events: none;
  transition: bottom .22s ease, opacity .22s ease;
  transform: none !important;
}

#actionSheet.sheet-visible,
#routeSheet.sheet-visible{
  bottom: 0 !important;
  opacity: 1 !important;
  pointer-events: auto !important;
}
.route-card{
  background:transparent;
  border-radius:0;
  overflow:visible;
  margin-bottom:28px;
  cursor:pointer;
}

.route-img{
  width:100%;
  aspect-ratio:1.42 / 1;
  background-size:cover;
  background-position:center;
  display:flex;
  align-items:center;
  justify-content:center;
  font-size:40px;
  color:#bbb;
  background-color:#eee;
  position:relative;
  border-radius:20px;
  overflow:hidden;
}

.route-body{
  padding:18px 6px 0 6px;
  background:transparent;
}

.route-title{
  font-size:16px;
  line-height:1.2;
  font-weight:800;
  color:#0c0c0c;
  letter-spacing:-0.02em;
  margin:0 0 16px 0;
}

.stats{
  display:grid;
  grid-template-columns:repeat(3,1fr);
  gap:14px;
  align-items:start;
}

.stat{
  min-width:0;
}

.stat .label{
  font-size:14px;
  line-height:1.2;
  color:#8f95ad;
  font-weight:500;
  margin-bottom:10px;
}

.stat .value{
  font-size:13px;
  line-height:1.1;
  font-weight:500;
  color:#0c0c0c;
  letter-spacing:-0.02em;
}

@media (max-width:480px){
  .route-title{
    font-size:16px;
  }

  .stat .label,
  .stat .value{
    font-size:13px;
  }
}

</style>
</head>
<body>

<!-- ===== GLASS PILL ===== -->

 <?php if (strtolower($list['name']) !== 'favourites'): ?>
<div class="glass-pill" style="position:fixed; top:60px; right:20px;">
    <span onclick="openOptionsSheet()">
      <i class="fa fa-ellipsis"></i>
    </span>
  </div>
<?php endif; ?>

<div class="wrap">

  <h1><?= htmlspecialchars($list['name']) ?></h1>
  <div class="desc"><?= htmlspecialchars($list['description'] ?? '') ?>...</div>

  <?php if(empty($routes)): ?>
    <div class="empty">No routes in this list yet.</div>
  <?php endif; ?>

  <?php foreach($routes as $r): ?>
  <div class="route-card" id="routeCard<?= $r['id'] ?>" onclick="openRoute(<?= $r['id'] ?>)">
    <?php if (!empty($r['preview_image'])): ?>
  <div class="route-img"
       style="background-image:url('<?= htmlspecialchars($r['preview_image']) ?>')">

    <div class="route-options-btn"
         onclick="openRouteOptions(<?= $r['id'] ?>); event.stopPropagation();">
      <i class="fa fa-ellipsis"></i>
    </div>

  </div>
<?php else: ?>
  <div class="route-img">
    <i class="fa-solid fa-list"></i>

    <div class="route-options-btn"
         onclick="openRouteOptions(<?= $r['id'] ?>); event.stopPropagation();">
      <i class="fa fa-ellipsis"></i>
    </div>

  </div>
<?php endif; ?>

    <div class="route-body">

  <div style="display:flex; justify-content:space-between; align-items:flex-start;margin-left:-16px;margin-top:-8px">
    <div class="route-title">
      <?= htmlspecialchars($r['name']) ?>
    </div>

    
  </div>

  <div class="stats" style="margin-left:-16px">
    <div><i class='fa fa-route'></i> <?= htmlspecialchars($r['difficulty']) ?></div>
    <div><i class='fa fa-person-hiking'></i> <?= htmlspecialchars($r['distance']) ?>km</div>
    <div><i class='fa fa-mountain'></i> <?= htmlspecialchars($r['google_elevation_gain']) ?>m</div>
  </div>
</div>
  </div>
  <?php endforeach; ?>

</div>

<!-- ===== SHEET ===== -->

<div id="optionsBackdrop" class="options-backdrop"></div>

<div id="actionSheet" class="action-sheet">
  <div class="sheet-card">
    <button class="sheet-item" onclick="editList()">Edit list</button>
    <button class="sheet-item sheet-danger" onclick="deleteList()">Delete list</button>
  </div>

  <div class="sheet-card" style="margin-top:10px;">
    <button class="sheet-item sheet-cancel" onclick="closeOptionsSheet()">Cancel</button>
  </div>
</div>

    
<div id="routeSheet" class="action-sheet">
  <div class="sheet-card">
    <button class="sheet-item sheet-danger" onclick="removeFromList()">Remove from list</button>
  </div>

  <div class="sheet-card" style="margin-top:10px;">
    <button class="sheet-item sheet-cancel" onclick="closeRouteSheet()">Cancel</button>
  </div>
</div>    
<script>
let selectedRouteId = null;

function openOptionsSheet(){
  document.getElementById('actionSheet').classList.add('sheet-visible');
  document.getElementById('optionsBackdrop').classList.add('open');
}

function closeOptionsSheet(){
  document.getElementById('actionSheet').classList.remove('sheet-visible');
  document.getElementById('optionsBackdrop').classList.remove('open');
}

function openRouteOptions(routeId){
  selectedRouteId = routeId;
  document.getElementById('routeSheet').classList.add('sheet-visible');
  document.getElementById('optionsBackdrop').classList.add('open');
}

function closeRouteSheet(){
  document.getElementById('routeSheet').classList.remove('sheet-visible');
  document.getElementById('optionsBackdrop').classList.remove('open');
}

document.getElementById('optionsBackdrop').addEventListener('click', function(){
  closeOptionsSheet();
  closeRouteSheet();
});

  
  function removeFromList(){

  if(!selectedRouteId) return;

  fetch('api/remove-from-list.php', {
    method: 'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body:'list_id=<?= $list_id ?>&route_id=' + selectedRouteId
  })
  .then(r => r.json())
  .then(data=>{
    if(data.success){

      // Remove card visually
      const card = document.getElementById('routeCard' + selectedRouteId);
      if(card){
        card.style.transition = "opacity .2s ease, transform .2s ease";
        card.style.opacity = "0";
        card.style.transform = "scale(.95)";
        setTimeout(()=> card.remove(), 200);
      }

      closeRouteSheet();

      // Reload all open sheets in parent stack
      if(window.parent){
        setTimeout(() => {
          const sheets = window.parent.document.querySelectorAll('.sheet iframe');
          sheets.forEach(iframe => {
            try {
              iframe.contentWindow.location.reload();
            } catch(e){}
          });
        }, 250);
      }

    } else {
      alert(data.error || "Failed");
    }
  });
}
document.getElementById('optionsBackdrop').addEventListener('click', closeOptionsSheet);

function editList(){
  const url = "list-edit.php?id=<?= $list_id ?>&R=<?php echo $Rnd ?>";

  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet(url);
  } else {
    window.location.href = url;
  }
}

function changeVisibility(){
  const url = "list-visibility.php?id=<?= $list_id ?>&R=<?php echo $Rnd ?>";

  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet(url);
  } else {
    window.location.href = url;
  }
}

function deleteList(){

  if(!confirm("Delete this list?")) return;

  fetch('delete-list.php', {
    method: 'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body:'id=<?= $list_id ?>'
  })
  .then(r => r.json())
  .then(data=>{
    if(data.success){

      // Close current sheet
      if(window.parent && typeof window.parent.closeTopSheet === "function"){
        window.parent.closeTopSheet();

        // Reload all remaining sheets
        setTimeout(() => {
          const sheets = window.parent.document.querySelectorAll('.sheet iframe');
          sheets.forEach(i => {
            try { i.contentWindow.location.reload(); } catch(e){}
          });
        }, 200);
      }

    } else {
      alert(data.error || "Delete failed");
    }
  });
}

function openRoute(id){
  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet('home-route.php?rand=<?php echo $Rnd ?>&ID=' + id);
  } else {
    window.location.href = 'home-route.php?rand=<?php echo $Rnd ?>&ID=' + id;
  }
}

</script>
<script>
    let selectedRouteId = null;

function openRouteOptions(routeId){
  selectedRouteId = routeId;
  document.getElementById('routeSheet').classList.add('open');
document.getElementById('optionsBackdrop').classList.add('open');
}

function closeRouteSheet(){
  document.getElementById('routeSheet').classList.remove('open');
document.getElementById('optionsBackdrop').classList.remove('open');
}

function removeFromList(){

  if(!selectedRouteId) return;

  fetch('api/remove-from-list.php', {
    method: 'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body:'list_id=<?= $list_id ?>&route_id=' + selectedRouteId
  })
  .then(r => r.json())
  .then(data=>{
    if(data.success){

      // Remove card visually
      const card = document.getElementById('routeCard' + selectedRouteId);
      if(card){
        card.style.transition = "opacity .2s ease, transform .2s ease";
        card.style.opacity = "0";
        card.style.transform = "scale(.95)";
        setTimeout(()=> card.remove(), 200);
      }

      closeRouteSheet();

      // 🔥 Reload all open sheets (parent stack)
      if(window.parent){

        setTimeout(() => {

          const sheets = window.parent.document.querySelectorAll('.sheet iframe');

          sheets.forEach(iframe => {
            try {
              iframe.contentWindow.location.reload();
            } catch(e){}
          });

        }, 250);
      }

    } else {
      alert(data.error || "Failed");
    }
  });
}
    
    </script>
</body>
</html>
