<?php


require_once __DIR__ . '/includes/config.php';

$user_token = $_COOKIE['tkn'] ?? '';
if ($user_token === '') die("Not logged in");

$db = goguide_db();
if ($db->connect_error) die("DB connection failed");
$db->set_charset("utf8mb4");

$stmt = $db->prepare("SELECT user_id FROM session_tokens WHERE session_token = ? LIMIT 1");
$stmt->bind_param("s", $user_token);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

$user_id = (int)($row['user_id'] ?? 0);
if ($user_id <= 0) die("Invalid session");

$list_id = (int)($_GET['id'] ?? 0);

$name = "";
$description = "";
$visibility = "public";

if($list_id){
$stmt = $db->prepare("SELECT name,description,visibility FROM user_lists WHERE id=? AND user_id=?");
$stmt->bind_param("ii",$list_id,$user_id);
$stmt->execute();
$list = $stmt->get_result()->fetch_assoc();
$stmt->close();

if($list){
  $name = $list['name'];
  $description = $list['description'];
  $visibility = $list['visibility'] ?? 'private';
}
}

?>
<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>

body{
  margin:0;
  background:#f6f6f6;
  font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;
  color:#111;
}

.page{
  padding:30px 20px 140px;
}

h1{
  font-size:28px;
  font-weight:700;
  margin-bottom:30px;
}

.section{
  margin-bottom:28px;
}

.label{
  font-size:16px;
  font-weight:600;
  margin-bottom:12px;
}

.input,
.textarea{
  width:100%;
  background:#fff;
  border-radius:14px;
  border:1px solid #e5e5e5;
  padding:16px;
  font-size:16px;
  outline:none;
}

.textarea{
  min-height:110px;
  resize:none;
    font-family: inherit;
}

.row-card{
  background:#fff;
  border-radius:14px;
  padding:18px;
  display:flex;
  justify-content:space-between;
  align-items:center;
  border:1px solid #e5e5e5;
  font-size:16px;
    width: 100%;
}

.row-left{
  display:flex;
  align-items:center;
  gap:12px;
}

.row-icon{
  font-size:18px;
}

.row-value{
  color:#666;
  font-size:15px;
}

.chevron{
  color:#999;
  font-size:18px;
}

/* Bottom Save Button */

.bottom-bar{
  position:fixed;
  left:20px;
  right:20px;
  bottom:30px;
}

.save-btn{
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
/* Fullscreen modal that behaves like a sheet */
.vis-modal{
  position:fixed;
  inset:0;
  z-index:99999;
  display:none;
}

.vis-modal.is-open{
  display:block;
}

.vis-backdrop{
  position:absolute;
  inset:0;
  background:rgba(0,0,0,.35);
}

.vis-panel{
    padding:16px;
  position:absolute;
  inset:0;
  background:#f6f6f6;
  overflow:auto;
  transform:translateY(8px);
  opacity:0;
  transition:transform .18s ease, opacity .18s ease;
}

.vis-modal.is-open .vis-panel{
  transform:translateY(0);
  opacity:1;
}

.card{
  background:#fff;
  border-radius:16px;
  padding:18px;
  margin-bottom:16px;
  border:2px solid transparent;
  cursor:pointer;
}

.card.active{
  border-color:#ed5f1e;
}

.card-title{font-weight:700;margin-bottom:6px}
.card-desc{font-size:14px;color:#666}
/* Reuse your existing card styles (keep yours as-is) */
</style>
</head>
<body>

<div class="page" style="padding-top:100px">

<h1><?= $list_id ? "Edit list" : "Create new list" ?></h1>

<form method="post" action="api/save-list.php" style="width:90%">

<input type="hidden" name="id" value="<?= $list_id ?>">

<div class="section">
  <div class="label">List name</div>
  <input class="input" name="name"
         placeholder="Enter a name"
         value="<?= htmlspecialchars($name) ?>">
</div>

<div class="section">
  <div class="label">List description</div>
  <textarea class="textarea"
            name="description"
            placeholder="Add a description of your list"><?= htmlspecialchars($description) ?></textarea>
</div>

<div class="section">
  <div class="label">Visibility</div>

 <a href="#" id="visibilityRow" style="text-decoration:none;color:inherit;">
  <div class="row-card">
    <div class="row-left">
      <i class="fa-solid fa-users row-icon"></i>
      <div id="visibilityText"><?= ucfirst($visibility) ?></div>
    </div>
    <i class="fa-solid fa-chevron-right chevron"></i>
  </div>
</a>
  <input type="hidden" name="visibility" id="visibilityInput" value="<?= $visibility ?>">
</div>

<div class="bottom-bar">
<button type="button" class="save-btn" onclick="saveList()">Save</button>
</div>

</form>

</div>

    
    
<!-- Visibility Modal -->
<div id="visibilityModal" class="vis-modal" aria-hidden="true">
  <div class="vis-backdrop" onclick="closeVisibilityModal()"></div>

  <div class="vis-panel" role="dialog" aria-modal="true" aria-labelledby="visTitle">
    <div class="vis-wrap" style="padding-top:100px">
      <h1 id="visTitle">List Visibility</h1>

      <div class="card" data-vis="private" onclick="pickVisibility('private')">
        <div class="card-title">Only me</div>
        <div class="card-desc">Only you can see this list.</div>
      </div>

      <div class="card" data-vis="followers" onclick="pickVisibility('followers')">
        <div class="card-title">Followers</div>
        <div class="card-desc">Only your followers can see this list.</div>
      </div>

      <div class="card" data-vis="public" onclick="pickVisibility('public')">
        <div class="card-title">Public</div>
        <div class="card-desc">Anyone can view this list.</div>
      </div>
    </div>
  </div>
</div>  
    
    <div id="toast" style="
  position:fixed;
  bottom:90px;
  left:50%;
  transform:translateX(-50%);
  background:#111;
  color:#fff;
  padding:12px 20px;
  border-radius:30px;
  font-size:14px;
  display:none;
  z-index:999999;
">
</div>

<script>
function showToast(msg){
  const t = document.getElementById("toast");
  t.innerText = msg;
  t.style.display = "block";
  setTimeout(() => {
    t.style.display = "none";
  }, 1500);
}
</script>
 <script>

document.getElementById("visibilityRow").addEventListener("click", function (e) {
  e.preventDefault();
  openVisibilityModal(); // opens the fullscreen modal we added in edit-list.php
});
     

window.addEventListener("message", function(event){

  if(event.data.type === "setVisibility"){
    const value = event.data.value;

    document.getElementById("visibilityInput").value = value;
    document.getElementById("visibilityText").innerText =
      value.charAt(0).toUpperCase() + value.slice(1);
  }



});

</script>
<script>
  // Update these IDs if yours are different:
  const VIS_INPUT_ID = "visibilityInput"; // hidden input that stores value
  const VIS_TEXT_ID  = "visibilityText";  // text/label on the form

  function openVisibilityModal(){
    const modal = document.getElementById("visibilityModal");
    modal.classList.add("is-open");
    modal.setAttribute("aria-hidden", "false");
    document.body.style.overflow = "hidden";

    // Highlight current selection
    const current = (document.getElementById(VIS_INPUT_ID)?.value || "private").toLowerCase();
    document.querySelectorAll("#visibilityModal .card").forEach(card => {
      card.classList.toggle("active", card.dataset.vis === current);
    });
  }

  function closeVisibilityModal(){
    const modal = document.getElementById("visibilityModal");
    modal.classList.remove("is-open");
    modal.setAttribute("aria-hidden", "true");
    document.body.style.overflow = "";
  }

  function pickVisibility(value){
    // set value
    const input = document.getElementById(VIS_INPUT_ID);
    const text  = document.getElementById(VIS_TEXT_ID);

    if (input) input.value = value;

    if (text){
      // pretty label (adjust if you want custom labels)
      const labels = { private: "Only me", followers: "Followers", public: "Public" };
      text.innerText = labels[value] || value;
    }

    // update active border instantly
    document.querySelectorAll("#visibilityModal .card").forEach(card => {
      card.classList.toggle("active", card.dataset.vis === value);
    });

    closeVisibilityModal();
  }

  // ESC to close
  window.addEventListener("keydown", (e) => {
    if (e.key === "Escape"){
      const modal = document.getElementById("visibilityModal");
      if (modal.classList.contains("is-open")) closeVisibilityModal();
    }
  });
</script>
    
    <script>
function saveList(){

  const form = document.querySelector("form");
  const data = new FormData(form);

  fetch('api/save-list.php', {
    method: 'POST',
    body: new URLSearchParams(data)
  })
  .then(r => r.json())
  .then(res => {
    if(res.success){

      showToast("List saved");

      // Close sheet after short delay
    if (window.parent && typeof window.parent.closeTopSheet === "function") {

  const parentWin = window.parent;

  // Close this sheet
  parentWin.closeTopSheet();

  setTimeout(() => {

    const sheets = parentWin.document.querySelectorAll('.sheet iframe');

    sheets.forEach(iframe => {
      try {
        iframe.contentWindow.location.reload();
      } catch(e){}
    });

  }, 200);
}
    } else {
      alert(res.error || "Save failed");
    }
  });
}
</script>
    
</body>
</html>
