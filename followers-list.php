<?php
require_once __DIR__ . "/includes/db.php";

/* ==============================
   Logged In User
============================== */
$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) exit;

$userRes = mysqli_query($db, "
  SELECT u.id
  FROM session_tokens s
  JOIN users u ON u.id = s.user_id
  WHERE s.session_token = '$user_token'
");
$viewer = mysqli_fetch_assoc($userRes);
$viewer_id = (int)($viewer['id'] ?? 0);

$profile_id = (int)($_GET['id'] ?? 0);
$activeTab  = $_GET['tab'] ?? 'followers';


/* ==============================
   Profile Pic Resolver
============================== */
function resolveProfilePicUrl($fileUrl) {

    if (!$fileUrl) {
        return 'https://local-tourist.co.uk/app2/assets/images/avatar/avatar.jpg';
    }

    $fileUrl = trim($fileUrl);

    if (preg_match('/^https?:\/\//i', $fileUrl)) {
        return $fileUrl;
    }

    if (strpos($fileUrl, 'uploads/') === 0) {
        return '../new/' . $fileUrl;
    }

    return '../new/' . ltrim($fileUrl, '/');
}

function getProfilePic($db, $userId) {

  $stmt = $db->prepare("
    SELECT file_url
    FROM user_profile_pics
    WHERE user_id = ?
      AND approved = 1
      AND (image_deleted IS NULL OR image_deleted = 0)
    ORDER BY id DESC
    LIMIT 1
  ");
  $stmt->bind_param("i", $userId);
  $stmt->execute();
  $res = $stmt->get_result();
  $row = $res->fetch_assoc();
  $stmt->close();

  if ($row && !empty($row['file_url'])) {
      return resolveProfilePicUrl($row['file_url']);
  }

  $u = mysqli_fetch_assoc(mysqli_query($db, "
      SELECT picture FROM users WHERE id = $userId
  "));

  if (!empty($u['picture'])) {
      return resolveProfilePicUrl($u['picture']);
  }

  return 'https://local-tourist.co.uk/app2/assets/images/avatar/avatar.jpg';
}


/* ==============================
   Followers
============================== */
$followers = [];

$res = mysqli_query($db, "
  SELECT 
    u.id,
    u.first_name,
    u.last_name,
    EXISTS(
      SELECT 1 FROM user_follows uf
      WHERE uf.follower_id = $viewer_id
      AND uf.followed_id = u.id
    ) AS is_following
  FROM user_follows f
  JOIN users u ON u.id = f.follower_id
  WHERE f.followed_id = $profile_id
");

while ($row = mysqli_fetch_assoc($res)) {
  $row['avatar'] = getProfilePic($db, $row['id']);
  $followers[] = $row;
}


/* ==============================
   Following
============================== */
$following = [];

$res = mysqli_query($db, "
  SELECT 
    u.id,
    u.first_name,
    u.last_name,
    EXISTS(
      SELECT 1 FROM user_follows uf
      WHERE uf.follower_id = $viewer_id
      AND uf.followed_id = u.id
    ) AS is_following
  FROM user_follows f
  JOIN users u ON u.id = f.followed_id
  WHERE f.follower_id = $profile_id
");

while ($row = mysqli_fetch_assoc($res)) {
  $row['avatar'] = getProfilePic($db, $row['id']);
  $following[] = $row;
}
?>

<style>
body{
  margin:0;
  font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto;
  background:#fff;
}

.sheet-header{
  position:sticky;
  top:0;
  background:#fff;
  padding:20px;
  font-size:20px;
  font-weight:700;
  text-align:center;
  border-bottom:1px solid #eee;
  z-index:10;
}

/* Tabs like your Atabs */
.Atabs {
  display:flex;
  background:#fff;
  border-bottom:1px solid #eee;
  position:sticky;
  top:60px;
  z-index:9;
}

.Atabs span {
  flex:1;
  text-align:center;
  padding:16px 0;
  font-weight:600;
  color:#999;
  cursor:pointer;
}

.Atabs span.active {
  color:#000;
  border-bottom:2px solid #000;
}

/* List */
.list { padding:12px 16px; }

.row {
  display:flex;
  justify-content:space-between;
  align-items:center;
  padding:14px 0;
}

.user-left {
  display:flex;
  align-items:center;
  gap:12px;
}

.avatar {
  width:56px;
  height:56px;
  border-radius:50%;
  object-fit:cover;
}

.name {
  font-weight:600;
}

.follow-btn {
  background:#ec5e1e;
  border:none;
  padding:8px 16px;
  border-radius:10px;
  color:#fff;
  font-weight:600;
  cursor:pointer;
}

.tab-content { display:none; }
.tab-content.active { display:block; }

.follow-btn.following {
  background:#e6e6e6;
  color:#111;
}
.follow-btn:disabled {
  opacity:.6;
}
</style>




<div class="Atabs" style="margin-top:100px">
  <span class="tab-link <?= $activeTab==='followers'?'active':'' ?>" data-tab="followersTab">Followers</span>
  <span class="tab-link <?= $activeTab==='following'?'active':'' ?>" data-tab="followingTab">Following</span>
</div>

<!-- Followers -->
<div id="followersTab" class="tab-content <?= $activeTab==='followers'?'active':'' ?>">
  <div class="list">
    <?php foreach($followers as $u): ?>
      <div class="row" onclick="openProfile(<?= (int)$u['id'] ?>)">
        <div class="user-left">
          <img class="avatar" src="<?= htmlspecialchars($u['avatar']) ?>">
          <div class="name">
            <?= htmlspecialchars($u['first_name'].' '.$u['last_name']) ?>
          </div>
        </div>

        <?php if($viewer_id !== (int)$u['id']): ?>
        <button 
          class="follow-btn <?= $u['is_following'] ? 'following':'' ?>"
          data-id="<?= $u['id'] ?>"
          onclick="toggleFollow(this)">
          <?= $u['is_following'] ? 'Following' : 'Follow' ?>
        </button>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</div>


<!-- Following -->
<div id="followingTab" class="tab-content <?= $activeTab==='following'?'active':'' ?>">
  <div class="list">
    <?php foreach($following as $u): ?>
      <div class="row" onclick="openProfile(<?= (int)$u['id'] ?>)">
        <div class="user-left">
          <img class="avatar" src="<?= htmlspecialchars($u['avatar']) ?>">
          <div class="name">
            <?= htmlspecialchars($u['first_name'].' '.$u['last_name']) ?>
          </div>
        </div>

        <?php if($viewer_id !== (int)$u['id']): ?>
        <button 
          class="follow-btn <?= $u['is_following'] ? 'following':'' ?>"
          data-id="<?= $u['id'] ?>"
          onclick="toggleFollow(this)">
          <?= $u['is_following'] ? 'Following' : 'Follow' ?>
        </button>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<script>
document.querySelectorAll('.tab-link').forEach(tab=>{
  tab.addEventListener('click',()=>{
    document.querySelectorAll('.tab-link').forEach(t=>t.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c=>c.classList.remove('active'));
    tab.classList.add('active');
    document.getElementById(tab.dataset.tab).classList.add('active');
  });
});

function toggleFollow(btn){

  const userId = btn.dataset.id;
  btn.disabled = true;

  fetch('toggle_follow.php', {
    method: 'POST',
    headers: {'Content-Type':'application/x-www-form-urlencoded'},
    body: 'followed_id=' + encodeURIComponent(userId)
  })
  .then(r => r.json())
  .then(data => {

    if(!data.success){
      throw new Error(data.error || 'Error');
    }

    btn.classList.toggle('following');

    if(btn.classList.contains('following')){
      btn.textContent = "Following";
    } else {
      btn.textContent = "Follow";
    }

    btn.disabled = false;

  })
  .catch(err=>{
    alert(err.message);
    btn.disabled = false;
  });
}
    
function openProfile(userId){

  const url = `profile.php?ID=${userId}&Rand=${Math.random().toString(36).slice(2)}`;

  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet(url);
    return;
  }

  window.location.href = url;
}
    
</script>