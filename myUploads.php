<?php

require_once __DIR__ . '/includes/config.php';

ob_start();
header('Content-Type: text/html; charset=utf-8');

function myuploads_log_error(string $message): void
{
  error_log('[myUploads] ' . $message);
}

$db = goguide_db();
if ($db->connect_error) die("DB error");
$db->set_charset("utf8mb4");

/* ================= AUTH ================= */

$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) { header("location:login.php"); exit; }

$userRes = mysqli_query($db, "
  SELECT u.*
  FROM session_tokens s
  JOIN users u ON u.id = s.user_id
  WHERE s.session_token = '$user_token'
");
if (!$userRes) {
  myuploads_log_error('Failed to load user session: ' . mysqli_error($db));
  http_response_code(500);
  die('Session error');
}
$user = mysqli_fetch_assoc($userRes);
if (!$user) die('Invalid session');

$user_id = (int)$user['id'];

$uploads = [];

/* ================= REVIEW IMAGES ================= */

$res = $db->query("
  SELECT 
    wri.reduced_image,
    wri.file_path,
    wri.uploaded_at,
    r.route_id,
    rt.name as route_name
  FROM walking_route_rating_images wri
  JOIN walking_route_ratings r ON wri.rating_id = r.id
  LEFT JOIN routes rt ON rt.id = r.route_id
  WHERE r.user_id = $user_id
    AND wri.approved = 1
    AND (wri.media_deleted IS NULL OR wri.media_deleted = '')
");

if ($res) {
while ($row = $res->fetch_assoc()) {
  $uploads[] = [
    'type' => 'Review',
    'image' => $row['reduced_image'] ?: $row['file_path'],
    'route_id' => $row['route_id'],
    'route_name' => $row['route_name'],
    'date' => $row['uploaded_at']
  ];
}
} else {
  myuploads_log_error('Review images query failed: ' . $db->error);
}

/* ================= ROUTE PICS ================= */

$res = $db->query("
  SELECT reduced_image,image_file,timestamp,route_id
  FROM route_pics
  WHERE user_id = $user_id
    AND approved = 1
    AND (image_deleted IS NULL OR image_deleted = 0)
");

if ($res) {
while ($row = $res->fetch_assoc()) {
  $routeId = (int)($row['route_id'] ?? 0);
  $route = [];
  if ($routeId > 0) {
    $routeRes = $db->query("SELECT name FROM routes WHERE id = $routeId");
    if (!$routeRes) {
      myuploads_log_error('Route lookup failed for route_id ' . $routeId . ': ' . $db->error);
    } else {
      $route = $routeRes->fetch_assoc() ?: [];
    }
  }
  $uploads[] = [
    'type' => 'Route Pic',
    'image' => $row['reduced_image'] ?: $row['image_file'],
    'route_id' => $row['route_id'],
    'route_name' => $route['name'] ?? 'Route',
    'date' => $row['timestamp']
  ];
}
} else {
  myuploads_log_error('Route pics query failed: ' . $db->error);
}

/* ================= FREEWALK ================= */

$res = $db->query("
  SELECT image_file,uploaded_at,route_id
  FROM user_freewalk_images
  WHERE user_id = $user_id
");

if ($res) {
while ($row = $res->fetch_assoc()) {
  $routeId = (int)($row['route_id'] ?? 0);
  $route = [];
  if ($routeId > 0) {
    $routeRes = $db->query("SELECT name FROM routes WHERE id = $routeId");
    if (!$routeRes) {
      myuploads_log_error('Freewalk route lookup failed for route_id ' . $routeId . ': ' . $db->error);
    } else {
      $route = $routeRes->fetch_assoc() ?: [];
    }
  }
  $uploads[] = [
    'type' => 'Freewalk',
    'image' => $row['image_file'],
    'route_id' => $row['route_id'],
    'route_name' => $route['name'] ?? 'Route',
    'date' => $row['uploaded_at']
  ];
}
} else {
  myuploads_log_error('Freewalk query failed: ' . $db->error);
}

usort($uploads, function ($a, $b) {
  return strtotime($b['date']) - strtotime($a['date']);
});
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<script src="https://kit.fontawesome.com/92727ac460.js" crossorigin="anonymous"></script>
<title>My Uploads</title>

<style>
body{
  margin:0;
  background:#f5f5f5;
  font-family:-apple-system,BlinkMacSystemFont,sans-serif;
  padding:20px;
}

h1{
  font-size:28px;
  font-weight:800;
  margin:100px 0 20px;
}

.top-actions{
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:12px;
  margin-bottom:14px;
}

.edit-btn{
  border:0;
  background:transparent;
  color:#9a9a9a;
  font-size:16px;
  font-weight:700;
  padding:8px 10px;
  margin-top:-80px;
}

.bulk-actions{
  display:none;
  gap:10px;
  margin-bottom:14px;
}

.bulk-actions.show{
  display:flex;
}

.bulk-btn{
  border:1px solid #e5e5e5;
  background:#fff;
  color:#111;
  border-radius:999px;
  padding:10px 14px;
  font-size:13px;
  font-weight:700;
}

.bulk-btn.primary{
  background:#ed5f1e;
  color:#fff;
  border-color:#ed5f1e;
}

.grid{
  display:grid;
  grid-template-columns:repeat(3,1fr);
  gap:8px;
}

.tile{
  aspect-ratio:1/1;
  overflow:hidden;
  border-radius:18px;
  cursor:pointer;
  position:relative;
}

.tile.edit-mode{
  padding-left:0;
}

.tile-select{
  position:absolute;
  top:10px;
  left:10px;
  width:22px;
  height:22px;
  border-radius:50%;
  border:2px solid rgba(255,255,255,.9);
  background:rgba(255,255,255,.9);
  display:none;
  z-index:3;
  box-shadow:0 2px 8px rgba(0,0,0,.18);
}

.tile-select::after{
  content:'';
  position:absolute;
  inset:4px;
  border-radius:50%;
  background:#ed5f1e;
  transform:scale(0);
  transition:transform .12s ease;
}

.tile.selected .tile-select{
  border-color:#ed5f1e;
}

.tile.selected .tile-select::after{
  transform:scale(1);
}

.tile.edit-mode .tile-select{
  display:block;
}

.tile img{
  width:100%;
  height:100%;
  object-fit:cover;
}

.badge{
  position:absolute;
  bottom:8px;
  left:8px;
  background:rgba(0,0,0,0.65);
  color:#fff;
  font-size:11px;
  padding:4px 8px;
  border-radius:999px;
}

/* ================= FULLSCREEN VIEWER ================= */

#viewer{
  display:none;
  position:fixed;
  inset:0;
  background:#000;
  z-index:9999;
  flex-direction:column;
}

/* Close button */
.viewer-close{
  position:absolute;
  top:50px;
  right:20px;
  width:44px;
  height:44px;
  border-radius:50%;
  background:rgba(255,255,255,0.15);
  backdrop-filter:blur(10px);
  display:flex;
  align-items:center;
  justify-content:center;
  color:#fff;
  font-size:22px;
  cursor:pointer;
  z-index:20;
}

/* Arrows */
.viewer-arrow{
  position:absolute;
  top:50%;
  transform:translateY(-50%);
  font-size:38px;
  color:#fff;
  padding:16px;
  cursor:pointer;
  user-select:none;
  z-index:15;
}

.viewer-prev{ left:10px; }
.viewer-next{ right:10px; }

/* Image area */
.viewer-image-area{
  flex:1;
  display:flex;
  align-items:center;
  justify-content:center;
  padding:80px 20px 20px;
}

#viewerImg{
  max-width:92vw;
  max-height:75vh;
  border-radius:22px;
  object-fit:contain;
}

/* Footer */
.viewer-info{
  background:#111;
  padding:28px 22px calc(48px + env(safe-area-inset-bottom));
  color:#fff;
}

.viewer-info-top{
  display:flex;
  justify-content:space-between;
  align-items:center;
  margin-bottom:14px;
}

.viewer-badge{
  background:#ed5f1e;
  padding:6px 14px;
  border-radius:999px;
  font-size:12px;
  font-weight:600;
}

.viewer-date{
  font-size:13px;
  color:#aaa;
}

.viewer-route{
  font-size:22px;
  font-weight:800;
  margin-bottom:18px;
}

.viewer-btn{
  display:inline-block;
  background:#ed5f1e;
  padding:14px 22px;
  border-radius:14px;
  font-weight:700;
  text-decoration:none;
  color:#fff;
  font-size:16px;
}
</style>
</head>
<body>

<h1>My Uploads</h1>

<div class="top-actions">
  <div></div>
  <button id="editUploadsBtn" type="button" class="edit-btn" aria-label="Edit uploads">
   <i class='fa fa-pencil'></i>
  </button>
</div>

<div id="bulkActions" class="bulk-actions">
  <button id="selectAllBtn" type="button" class="bulk-btn">Select All</button>
  <button id="deleteSelectedBtn" type="button" class="bulk-btn primary">Delete</button>
</div>

<?php if(empty($uploads)): ?>
<p style="text-align:center;color:#888;margin-top:60px;">
You haven't uploaded anything yet.
</p>
<?php endif; ?>

<div class="grid">
<?php foreach($uploads as $i=>$u):
  $rawImg = $u['image'];
  $img = $rawImg;
  if(!preg_match('/^https?:\/\//',$img)){
    $img="https://app.local-tourist.co.uk/new/".ltrim($img,'/');
  }
?>
  <div class="tile"
       onclick="handleTileTap(event, this, <?= $i ?>)"
       data-index="<?= (int)$i ?>"
       data-raw-image="<?= htmlspecialchars($rawImg) ?>"
       data-image="<?= htmlspecialchars($img) ?>"
       data-type="<?= htmlspecialchars($u['type']) ?>"
       data-route="<?= htmlspecialchars($u['route_name']) ?>"
       data-date="<?= date("j M Y",strtotime($u['date'])) ?>"
       data-routeid="<?= (int)$u['route_id'] ?>">
    <div class="tile-select" aria-hidden="true"></div>
    <img src="<?= htmlspecialchars($img) ?>"
     onerror="this.closest('.tile').remove();">
    
      <div class="badge">
  <?php if($u['type'] === 'Review'): ?>
    <i class="fa fa-star" style="margin-right:4px;"></i>
  <?php else: ?>
    <i class="fa fa-route" style="margin-right:4px;"></i>
  <?php endif; ?>
  <?= $u['type'] ?>
</div>
      
  </div>
<?php endforeach; ?>
</div>

<!-- FULLSCREEN VIEWER -->
<div id="viewer">

  <div class="viewer-close" onclick="closeViewer()">&times;</div>
  <div class="viewer-arrow viewer-prev" onclick="changeSlide(-1)">&#10094;</div>
  <div class="viewer-arrow viewer-next" onclick="changeSlide(1)">&#10095;</div>

  <div class="viewer-image-area">
    <img id="viewerImg">
  </div>

  <div class="viewer-info">
    <div class="viewer-info-top">
      <div class="viewer-badge" id="viewerType"></div>
      <div class="viewer-date" id="viewerDate"></div>
    </div>
    <div class="viewer-route" id="viewerRoute" ></div>
    <a id="viewerBtn" class="viewer-btn" style='display:none'>View Route</a>
  </div>

</div>

<script>
let current=0;
const tiles=document.querySelectorAll('.tile');
const viewer=document.getElementById('viewer');
const editUploadsBtn=document.getElementById('editUploadsBtn');
const bulkActions=document.getElementById('bulkActions');
const selectAllBtn=document.getElementById('selectAllBtn');
const deleteSelectedBtn=document.getElementById('deleteSelectedBtn');
let editMode=false;

function setEditMode(on){
  editMode=on;
  tiles.forEach(tile => {
    tile.classList.toggle('edit-mode', editMode);
    if (!editMode) tile.classList.remove('selected');
  });
  bulkActions.classList.toggle('show', editMode);
  editUploadsBtn.textContent = editMode ? 'Done' : '✎';
  updateSelectAllLabel();
}

function updateSelectAllLabel(){
  const selected = document.querySelectorAll('.tile.selected').length;
  selectAllBtn.textContent = (selected === tiles.length && tiles.length > 0) ? 'Deselect All' : 'Select All';
}

function handleTileTap(event, tile, i){
  if (editMode) {
    event.preventDefault();
    event.stopPropagation();
    tile.classList.toggle('selected');
    updateSelectAllLabel();
    return;
  }
  openViewer(i);
}

function openViewer(i){
  if (editMode) return;
  current=i;
  updateViewer();
  viewer.style.display='flex';

  // Hide parent sheet close button
  window.parent.postMessage({ type: "hide-sheet-close" }, "*");
}

function updateViewer(){
  const t=tiles[current];
  viewerImg.src=t.dataset.image;
if(t.dataset.type === "Review"){
  viewerType.innerHTML = "<i class='fa fa-star'></i> Review";
}
else if(t.dataset.type === "Route Pic"){
  viewerType.innerHTML = "<i class='fa fa-camera'></i> Route Pic";
}
else if(t.dataset.type === "Freewalk"){
  viewerType.innerHTML = "<i class='fa fa-person-walking'></i> Freewalk";
}
  viewerRoute.textContent=t.dataset.route;
  viewerDate.textContent=t.dataset.date;
  viewerBtn.href="completed-route-overview.php?id="+t.dataset.routeid;
}

function closeViewer(){
  viewer.style.display='none';

  // Show parent sheet close button again
  window.parent.postMessage({ type: "show-sheet-close" }, "*");
}

function changeSlide(dir){
  current+=dir;
  if(current<0) current=tiles.length-1;
  if(current>=tiles.length) current=0;
  updateViewer();
}

editUploadsBtn?.addEventListener('click', () => {
  setEditMode(!editMode);
});

selectAllBtn?.addEventListener('click', () => {
  const selectedCount = document.querySelectorAll('.tile.selected').length;
  const shouldSelectAll = !(selectedCount === tiles.length && tiles.length > 0);
  tiles.forEach(tile => tile.classList.toggle('selected', shouldSelectAll));
  updateSelectAllLabel();
});

deleteSelectedBtn?.addEventListener('click', () => {
  const selected = Array.from(document.querySelectorAll('.tile.selected'));
  if (!selected.length) {
    alert('Please select at least one image.');
    return;
  }

  if (!confirm(`Delete ${selected.length} selected ${selected.length === 1 ? 'image' : 'images'}? This cannot be undone.`)) {
    return;
  }

  const payload = new URLSearchParams();
  selected.forEach(tile => {
    payload.append('items[]', [
      tile.dataset.type || '',
      tile.dataset.routeid || '',
      tile.dataset.rawImage || ''
    ].join('|'));
  });

  fetch('api/delete_my_uploads_bulk.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: payload.toString()
  })
  .then(r => r.text())
  .then(txt => {
    if (txt.trim() === 'success') {
      selected.forEach(tile => {
        tile.style.transition = 'opacity .25s ease, transform .25s ease';
        tile.style.opacity = '0';
        tile.style.transform = 'scale(.97)';
        setTimeout(() => tile.remove(), 260);
      });
      setEditMode(false);
    } else {
      alert('Failed to delete selected images.');
    }
  })
  .catch(() => {
    alert('An error occurred while deleting.');
  });
});

/* Swipe */
let startX=0;
viewer.addEventListener('touchstart',e=>{
  startX=e.touches[0].clientX;
},{passive:true});

viewer.addEventListener('touchend',e=>{
  let diff=e.changedTouches[0].clientX-startX;
  if(Math.abs(diff)>40){
    diff<0?changeSlide(1):changeSlide(-1);
  }
});
</script>

</body>
</html>
