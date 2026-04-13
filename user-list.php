<?php

require_once __DIR__ . '/includes/config.php';

$Rnd = bin2hex(random_bytes(10));

$db = goguide_db();
if ($db->connect_error) die("DB connection failed");
$db->set_charset("utf8mb4");

/* Logged-in user (optional but useful) */
$user_token = $_COOKIE['tkn'] ?? '';
$current_user_id = 0;

if ($user_token) {
    $stmt = $db->prepare("SELECT user_id FROM session_tokens WHERE session_token=? LIMIT 1");
    $stmt->bind_param("s",$user_token);
    $stmt->execute();
    $current_user_id = (int)($stmt->get_result()->fetch_assoc()['user_id'] ?? 0);
    $stmt->close();
}

$list_id = (int)($_GET['id'] ?? 0);
if (!$list_id) die("Invalid list");

/* Get list + owner */
$stmt = $db->prepare("
    SELECT l.*, u.first_name, u.last_name
    FROM user_lists l
    JOIN users u ON u.id = l.user_id
    WHERE l.id = ?
    LIMIT 1
");
$stmt->bind_param("i",$list_id);
$stmt->execute();
$list = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$list) die("List not found");

/* Visibility check */
$is_owner = $current_user_id === (int)$list['user_id'];

if (!$is_owner && $list['visibility'] !== 'public') {
    die("This list is private");
}

/* Routes */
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
body{
  margin:0;
  background:#f6f6f6;
  font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;
}

.wrap{
  padding:120px 20px 40px;
}

h1{
  font-size:28px;
  margin:0 0 6px;
}

.desc{
  color:#666;
  font-size:15px;
  margin-bottom:20px;
}

.owner{
  font-size:14px;
  color:#999;
  margin-bottom:30px;
}

.route-card{
  background:#fff;
  border-radius:24px;
  overflow:hidden;
  margin-bottom:24px;
  box-shadow:0 2px 10px rgba(0,0,0,.05);
  cursor:pointer;
}

.route-img{
  height:230px;
  background-size:cover;
  background-position:center;
  display:flex;
  align-items:center;
  justify-content:center;
  font-size:40px;
  color:#bbb;
  background-color:#eee;
}

.route-body{
  padding:20px;
}

.route-title{
  font-size:20px;
  font-weight:700;
  margin-bottom:16px;
}

.stats{
  display:flex;
  justify-content:space-between;
  font-size:15px;
  color:#444;
}

.empty{
  text-align:center;
  padding:80px 20px;
  color:#888;
  font-size:16px;
}
/* ===== CLONE ACTION SHEET ===== */

.options-backdrop{
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,.35);
  opacity: 0;
  pointer-events: none;
  transition: opacity .2s ease;
  z-index: 1500000;
}

.options-backdrop.open{
  opacity: 1;
  pointer-events: auto;
}

.action-sheet{
  position: fixed;
  left: 0;
  right: 0;
  bottom: 0;
  padding: 10px 12px 18px;
  transform: translateY(110%);
  transition: transform .22s ease;
  z-index: 1500001;
}

.action-sheet.open{
  transform: translateY(0);
}

.sheet-card{
  border-radius: 14px;
  overflow: hidden;
  box-shadow: 0 12px 30px rgba(0,0,0,.18);
  margin-bottom: 10px;
  background: #fff;
}

.sheet-item{
  width: 100%;
  border: 0;
  background: transparent;
  padding: 16px;
  font-size: 17px;
  text-align: center;
  cursor: pointer;
}

.sheet-cancel{
  font-weight: 700;
}    
</style>
</head>
<body>

<div class="wrap">

  <h1><?= htmlspecialchars($list['name']) ?></h1>

  <?php if(!empty($list['description'])): ?>
    <div class="desc"><?= htmlspecialchars($list['description']) ?></div>
  <?php endif; ?>

  <div class="owner">
    Created by <?= htmlspecialchars($list['first_name'] . ' ' . $list['last_name']) ?>
  </div>

    
    
    
    <?php if (!$is_owner): ?>
  <div style="margin-bottom:30px;">
    <button onclick="openCloneSheet()"
      style="
        background:#ed5f1e;
        color:#fff;
        border:0;
        padding:10px 13px;
        border-radius:14px;
        cursor:pointer;margin-top:-18px
      ">
      <i class="fa-light fa-copy"></i> Clone this list
    </button>
  </div>
<?php endif; ?>
    
    
  <?php if(empty($routes)): ?>
    <div class="empty">No routes in this list yet.</div>
  <?php endif; ?>

  <?php foreach($routes as $r): ?>
  <div class="route-card" onclick="openRoute(<?= $r['id'] ?>)">
    <?php if (!empty($r['preview_image'])): ?>
      <div class="route-img"
           style="background-image:url('<?= htmlspecialchars($r['preview_image']) ?>')">
      </div>
    <?php else: ?>
      <div class="route-img">
        <i class="fa-solid fa-list"></i>
      </div>
    <?php endif; ?>

    <div class="route-body">
      <div class="route-title">
        <?= htmlspecialchars($r['name']) ?>
      </div>

      <div class="stats">
        <div><?= htmlspecialchars($r['difficulty']) ?></div>
        <div><?= htmlspecialchars($r['distance']) ?> km</div>
        <div><?= htmlspecialchars($r['google_elevation_gain']) ?> m</div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>

</div>
    
    
<div id="cloneBackdrop" class="options-backdrop"></div>

<div id="cloneSheet" class="action-sheet">

  <!-- Info card -->
  <div class="sheet-card" style="padding:20px;text-align:center;">
    <div style="font-size:18px;font-weight:700;margin-bottom:10px;">
      Clone this list?
    </div>

    <div style="font-size:14px;color:#666;line-height:1.6;">
      This will:<br>
      • Create a copy of this list<br>
      • Copy all routes into your profile<br>
      • Set it to private
    </div>
  </div>

  <!-- Primary action -->
  <div class="sheet-card">
    <button class="sheet-item"
            style="color:#000;font-weight:700;"
            onclick="confirmClone()">
      Clone List
    </button>
  </div>

  <!-- Cancel -->
  <div class="sheet-card" style="margin-top:10px;">
    <button class="sheet-item sheet-cancel" style="color:red"
            onclick="closeCloneSheet()">
      Cancel
    </button>
  </div>

</div>   

<script>
function openRoute(id){
  const url = "home-route.php?ID=" + id + "&R=<?= $Rnd ?>";

  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet(url);
  } else {
    window.location.href = url;
  }
}
</script>
<script>
    function cloneList(){

  fetch('clone-list.php', {
    method: 'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body:'list_id=<?= $list_id ?>'
  })
  .then(r => r.json())
  .then(data => {

    if(data.success){

      const newId = data.new_list_id;

      const url = "list-detail.php?id=" + newId + "&R=<?= $Rnd ?>";

      if (window.parent && typeof window.parent.openSheet === "function") {
        window.parent.openSheet(url);
      } else {
        window.location.href = url;
      }

    } else {
      alert(data.error || "Clone failed");
    }

  });
}
function openCloneSheet(){
  document.getElementById('cloneSheet').classList.add('open');
  document.getElementById('cloneBackdrop').classList.add('open');
}

function closeCloneSheet(){
  document.getElementById('cloneSheet').classList.remove('open');
  document.getElementById('cloneBackdrop').classList.remove('open');
}

document.getElementById('cloneBackdrop')
  .addEventListener('click', closeCloneSheet);

function confirmClone(){

  closeCloneSheet();

  fetch('clone-list.php', {
    method: 'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body:'list_id=<?= $list_id ?>'
  })
  .then(r => r.json())
  .then(data => {

    if(data.success){

      const newId = data.new_list_id;
      const url = "list-detail.php?id=" + newId + "&R=<?= $Rnd ?>";

      if (window.parent && typeof window.parent.openSheet === "function") {
        window.parent.openSheet(url);
      } else {
        window.location.href = url;
      }

    } else {
      alert(data.error || "Clone failed");
    }

  });
} </script>
</body>
</html>