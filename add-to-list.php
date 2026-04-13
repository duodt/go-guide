<?php

require_once __DIR__ . '/includes/config.php';

ob_start();
header('Content-Type: text/html; charset=utf-8');

$route_id = isset($_GET['route_id']) ? (int)$_GET['route_id'] : 0;
if ($route_id <= 0) exit("Missing route_id");

$db = goguide_db();
$db->set_charset("utf8mb4");

$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) exit("Not logged in");

$stmt = $db->prepare("SELECT user_id FROM session_tokens WHERE session_token=? LIMIT 1");
$stmt->bind_param("s",$user_token);
$stmt->execute();
$user_logged_in = (int)($stmt->get_result()->fetch_assoc()['user_id'] ?? 0);
$stmt->close();
if (!$user_logged_in) exit("Invalid session");

/* Lists */
$stmt = $db->prepare("
  SELECT l.id,l.name,
  EXISTS(
    SELECT 1 FROM user_list_routes lr
    WHERE lr.list_id=l.id AND lr.route_id=?
  ) AS contains_route
  FROM user_lists l
  WHERE l.user_id=?
  ORDER BY l.created_at DESC
");
$stmt->bind_param("ii",$route_id,$user_logged_in);
$stmt->execute();
$lists = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/* Route name */
$route_name = "Route";
$stmt = $db->prepare("SELECT name FROM routes WHERE id=? LIMIT 1");
$stmt->bind_param("i",$route_id);
$stmt->execute();
$r = $stmt->get_result()->fetch_assoc();
$stmt->close();
if(!empty($r['name'])) $route_name = $r['name'];
?>
<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<style>

body{
  margin:0;
  background:#f6f6f6;
  font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;
  color:#111;
}

.page{
  padding:100px 20px 140px;
}

h1{
  font-size:28px;
  font-weight:700;
  margin-bottom:6px;
}

.subtitle{
  font-size:15px;
  color:#666;
  margin-bottom:30px;
}

.section-label{
  font-size:16px;
  font-weight:600;
  margin-bottom:14px;
}

.list-card{
  background:#fff;
  border-radius:16px;
  padding:18px;
  margin-bottom:14px;
  display:flex;
  justify-content:space-between;
  align-items:center;
  cursor:pointer;
  border:2px solid transparent;
  transition:.15s ease;
}

.list-card.active{
  border-color:#ed5f1e;
  background:rgba(237,95,30,.05);
}

.list-left{
  display:flex;
  flex-direction:column;
}

.list-name{
  font-size:17px;
  font-weight:700;
}

.list-meta{
  font-size:14px;
  color:#777;
  margin-top:4px;
}

.check{
  width:28px;
  height:28px;
  border-radius:50%;
  border:1px solid #ddd;
  display:flex;
  align-items:center;
  justify-content:center;
  font-size:14px;
}

.list-card.active .check{
  background:#ed5f1e;
  color:#fff;
  border-color:#ed5f1e;
}

.bottom-bar{
  position:fixed;
  left:20px;
  right:20px;
  bottom:30px;
}

.new-btn{
  width:100%;
  background:#ed5f1e;
  color:#fff;
  border:none;
  padding:18px;
  font-size:18px;
  font-weight:700;
  border-radius:16px;
  cursor:pointer;
}

#toast{
  position:fixed;
  bottom:100px;
  left:50%;
  transform:translateX(-50%);
  background:#111;
  color:#fff;
  padding:12px 20px;
  border-radius:30px;
  font-size:14px;
  display:none;
}

</style>
</head>
<body>

<div class="page">

  <h1>Save to list</h1>
  <div class="subtitle"><?= htmlspecialchars($route_name) ?></div>

  <div class="section-label">Your lists</div>

  <?php foreach($lists as $l): ?>
    <div class="list-card <?= $l['contains_route']?'active':'' ?>"
         data-id="<?= $l['id'] ?>">
      <div class="list-left">
        <div class="list-name"><?= htmlspecialchars($l['name']) ?></div>
        <div class="list-meta">
          <?= $l['contains_route']?'Saved':'Tap to save' ?>
        </div>
      </div>
      <div class="check"><?= $l['contains_route']?'✓':'' ?></div>
    </div>
  <?php endforeach; ?>

</div>

<div class="bottom-bar">
  <button class="new-btn" id="newListBtn">Create new list</button>
</div>

<div id="toast"></div>

<script>
const ROUTE_ID = <?= $route_id ?>;
const toast = document.getElementById("toast");

function showToast(msg){
  toast.innerText = msg;
  toast.style.display = "block";
  setTimeout(()=> toast.style.display="none",1500);
}

function reloadParentSheets(){
  if(window.parent){
    setTimeout(()=>{
      const sheets = window.parent.document.querySelectorAll('.sheet iframe');
      sheets.forEach(i=>{
        try{ i.contentWindow.location.reload(); }catch(e){}
      });
    },1200);
  }
}

document.querySelectorAll('.list-card').forEach(card=>{
  card.addEventListener('click', async ()=>{
    const id = card.dataset.id;

    const res = await fetch('toggle-route-list.php',{
      method:'POST',
      headers:{'Content-Type':'application/x-www-form-urlencoded'},
      body:`list_id=${id}&route_id=${ROUTE_ID}`
    });

    const data = await res.json();
    if(!data.success){
      showToast("Error");
      return;
    }

    if(data.status==='added'){
      card.classList.add('active');
      card.querySelector('.check').innerText='✓';
      card.querySelector('.list-meta').innerText='Saved';
      showToast("Saved to list");
    } else {
      card.classList.remove('active');
      card.querySelector('.check').innerText='';
      card.querySelector('.list-meta').innerText='Tap to save';
      showToast("Removed from list");
    }

    reloadParentSheets();
  });
});

document.getElementById("newListBtn").addEventListener("click",()=>{
  if(window.parent && typeof window.parent.openSheet==="function"){
    window.parent.openSheet("list-edit.php");
  } else {
    window.location.href = "list-edit.php";
  }
});
</script>

</body>
</html>