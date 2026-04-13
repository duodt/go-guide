<?php

require_once __DIR__ . '/includes/config.php';

ob_start();
header('Content-Type: text/html; charset=utf-8');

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
$user = mysqli_fetch_assoc($userRes);
if (!$user) die('Invalid session');

$user_id = (int)$user['id'];
$profile_id = isset($_GET['id']) ? (int)$_GET['id'] : $user_id;

$resProfile = $db->query("SELECT first_name FROM users WHERE id = $profile_id LIMIT 1");
$profileUser = $resProfile ? $resProfile->fetch_assoc() : null;
$profileFirstName = $profileUser['first_name'] ?? '';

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
  WHERE r.user_id = $profile_id
    AND wri.approved = 1
    AND (wri.media_deleted IS NULL OR wri.media_deleted = '')
");

while ($row = $res->fetch_assoc()) {
  $uploads[] = [
    'type' => 'Review',
    'image' => $row['reduced_image'] ?: $row['file_path'],
    'route_id' => $row['route_id'],
    'route_name' => $row['route_name'],
    'date' => $row['uploaded_at']
  ];
}

/* ================= ROUTE PICS ================= */

$res = $db->query("
  SELECT reduced_image,image_file,timestamp,route_id
  FROM route_pics
  WHERE user_id = $profile_id
    AND approved = 1
    AND (image_deleted IS NULL OR image_deleted = 0)
");

while ($row = $res->fetch_assoc()) {
  $route = $db->query("SELECT name FROM routes WHERE id = {$row['route_id']}")->fetch_assoc();
  $uploads[] = [
    'type' => 'Route Pic',
    'image' => $row['reduced_image'] ?: $row['image_file'],
    'route_id' => $row['route_id'],
    'route_name' => $route['name'] ?? 'Route',
    'date' => $row['timestamp']
  ];
}

/* ================= FREEWALK ================= */

$res = $db->query("
  SELECT file_path,uploaded_at,route_id
  FROM user_freewalk_images
  WHERE user_id = $profile_id
");

while ($row = $res->fetch_assoc()) {
  $route = $db->query("SELECT name FROM routes WHERE id = {$row['route_id']}")->fetch_assoc();
  $uploads[] = [
    'type' => 'Freewalk',
    'image' => $row['file_path'],
    'route_id' => $row['route_id'],
    'route_name' => $route['name'] ?? 'Route',
    'date' => $row['uploaded_at']
  ];
}

usort($uploads, fn($a,$b)=>strtotime($b['date'])-strtotime($a['date']));
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<title>Uploads</title>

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

/* ================= VIEWER ================= */

#viewer{
  display:none;
  position:fixed;
  inset:0;
  background:#000;
  z-index:9999;
  flex-direction:column;
}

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

<h1>
<?php
if ($profile_id === $user_id) {
    echo "My Uploads";
} else {
    echo htmlspecialchars($profileFirstName) . "'s Uploads";
}
?>
</h1>

<?php if(empty($uploads)): ?>
<p style="text-align:center;color:#888;margin-top:60px;">
No uploads yet.
</p>
<?php endif; ?>

<div class="grid">
<?php foreach($uploads as $i=>$u):
  $img = $u['image'];
  if(!preg_match('/^https?:\/\//',$img)){
    $img="https://app.local-tourist.co.uk/new/".ltrim($img,'/');
  }
?>
  <div class="tile"
       onclick="openViewer(<?= $i ?>)"
       data-image="<?= htmlspecialchars($img) ?>"
       data-type="<?= htmlspecialchars($u['type']) ?>"
       data-route="<?= htmlspecialchars($u['route_name']) ?>"
       data-date="<?= date("j M Y",strtotime($u['date'])) ?>"
       data-routeid="<?= (int)$u['route_id'] ?>">

    <img src="<?= htmlspecialchars($img) ?>"
         onerror="this.closest('.tile').remove();">

    <div class="badge">
      <?php if($u['type'] === 'Review'): ?>
        <i class="fa fa-star"></i>
      <?php else: ?>
        <i class="fa fa-route"></i>
      <?php endif; ?>
      <?= $u['type'] ?>
    </div>

  </div>
<?php endforeach; ?>
</div>

<!-- VIEWER -->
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
    <div class="viewer-route" id="viewerRoute"></div>
     <a id="viewerBtn" class="viewer-btn" style='display:none'>View Route</a>
  </div>

</div>

<script>
let current=0;
const tiles=document.querySelectorAll('.tile');
const viewer=document.getElementById('viewer');

function openViewer(i){
  current=i;
  updateViewer();
  viewer.style.display='flex';

  // Hide parent sheet close button
  window.parent.postMessage({ type: "hide-sheet-close" }, "*");
}

function updateViewer(){
  const t=tiles[current];
  viewerImg.src=t.dataset.image;

  if(t.dataset.type==="Review"){
    viewerType.innerHTML="<i class='fa fa-star'></i> Review";
  } else if(t.dataset.type==="Route Pic"){
    viewerType.innerHTML="<i class='fa fa-camera'></i> Route Pic";
  } else {
    viewerType.innerHTML="<i class='fa fa-person-walking'></i> Freewalk";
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