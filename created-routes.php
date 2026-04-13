<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

/* =========================
   INCLUDES (EXISTING)
========================= */
require_once __DIR__ . '/includes/db.php';

/* =========================
   AUTH (EXACTLY AS BEFORE)
========================= */
if (empty($_COOKIE['tkn'])) {
  header("Location: onboard.php");
  exit;
}

$user_token = mysqli_real_escape_string($db, $_COOKIE['tkn']);
$resTok = mysqli_query($db, "SELECT user_id FROM session_tokens WHERE session_token='$user_token'");
$rowTok = mysqli_fetch_assoc($resTok);
$user_logged_in = (int)($rowTok['user_id'] ?? 0);

if (!$user_logged_in) {
  header("Location: onboard.php");
  exit;
}

$Rnd = bin2hex(random_bytes(10));


function clean_text_for_view(string $s): string {
    $s = str_replace(["\r\n", "\r"], "\n", trim($s));

    // Repeatedly decode entities (handles double-encoded text)
    $prev = null;
    $i = 0;
    while ($s !== $prev && $i < 6) {
        $prev = $s;
        $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $i++;
    }

    // Fix common UTF-8 mojibake
    $map = [
        "â€™" => "’",
        "â€˜" => "‘",
        "â€œ" => "“",
        "â€" => "”",
        "â€“" => "–",
        "â€”" => "—",
        "Â "  => " "
    ];

    $s = strtr($s, $map);
    $s = strip_tags($s);
    $s = preg_replace("/\n{3,}/", "\n\n", $s);
    $s = preg_replace("/[ \t]{2,}/", " ", $s);

    return trim($s);
}


/* =========================
   USER SETTINGS
========================= */
$resUser = mysqli_query($db, "SELECT units FROM users WHERE id=$user_logged_in");
$rowUser = mysqli_fetch_assoc($resUser);
$units = $rowUser['units'] ?? 'Metric';

/* =========================
   COMPLETED ACTIVITIES QUERY
   (ROUTES + FREEWALKS)
========================= */
$sql = "
SELECT * FROM routes where created_by = $user_logged_in and deleted is NULL order by id desc ";


$res = mysqli_query($db, $sql);
if (!$res) {
  die(mysqli_error($db));
}

?>
<!DOCTYPE html>
<html lang="en"> 
<head>  
<meta name="viewport" content="width=device-width, initial-scale=1.0,maximum-scale=1.0">
  <?php include __DIR__ . '/includes/header.php'; ?>
  <title>Completed Activities</title>
</head>

<body>
<style>
.app{padding:0px;}
  .activity-card {
  display: block;
  margin-bottom: 18px;
  border-radius: 18px;
  overflow: hidden;
  background: #fff;
  box-shadow: 0 6px 18px rgba(0,0,0,.08);
  text-decoration: none;
  color: inherit;
}

/* IMAGE */
.activity-image {
  position: relative;
  height: 180px;
  background-size: cover;
  background-position: center;
}

/* DELETE ICON */
.activity-delete {
  position: absolute;
  top: 12px;
  right: 12px;
  width: 36px;
  height: 36px;
  border-radius: 50%;
  border: none;
  background: rgba(255,255,255,.9);
  box-shadow: 0 2px 8px rgba(0,0,0,.25);
  cursor: pointer;
}

.activity-delete i {
  color: #333;
  font-size: 14px;
}

/* BODY */
.activity-body {
  padding: 14px 16px 16px;
}

/* TITLE */
.activity-title {
  font-weight: 900;
  font-size: 16px;
  line-height: 1.2;
  margin-bottom: 4px;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* SUBTITLE */
.activity-subtitle {
  font-size: 13px;
  color: #777;
  margin-bottom: 10px;
}

/* META ROW */
.activity-meta {
  display: flex;
  justify-content: space-between;
  font-size: 13px;
  font-weight: 600;
  color: #444;
}

.activity-meta span {
  white-space: nowrap;
}

.filter-tabs {
  display: flex;
  gap: 8px;
  margin: 14px 0 18px;
}

.filter-tab {
  padding: 10px 16px;
  border-radius: 999px;
  border: 1px solid #ddd;
  background: #fff;
  font-weight: 700;
  cursor: pointer;
  color: #777;
}

.filter-tab.active {
  background: #000;
  color: #fff;
  border-color: #000;
}
.route-filter-tabs {
  margin: 12px 0 18px;
}
.profile-header {
    background: #fff;
    padding: 16px 16px 0;
    border-bottom: 1px solid #eee;
    padding-top: 120px;
}
.Atabs {
    display: flex;
    gap: 24px;
    margin-top: 18px;
}
.Atabs {
    display: flex;
    gap: 20px;
    margin-top: 12px;
}
.Atabs a.active {
    color: #000;
    border-bottom: 2px solid #000;
}
.Atabs a {
    padding-bottom: 12px;
    text-decoration: none;
    font-weight: 600;
    color: #9a9a9a;
}
body {
  margin: 0;
  background: #f7f7f7;
}

.fixed-top-area {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  background: #fff;
  z-index: 1000;
  border-bottom: 1px solid #eee;
  padding-top: 100px;
}

.profile-header {
  padding: 18px 18px 10px;
}

.profile-header .title {
  font-size: 26px;
  font-weight: 800;
  margin-bottom: 14px;
}

.route-filter-tabs {
  display: flex;
  gap: 20px;
}

.route-filter-tabs a {
  text-decoration: none;
  font-weight: 600;
  color: #9a9a9a;
  padding-bottom: 10px;
  border-bottom: 2px solid transparent;
}

.route-filter-tabs a.active {
  color: #000;
  border-bottom: 2px solid #000;
}

.search-wrapper {
  padding: 10px 18px 16px;
}

#searchInput {
  width: 100%;
  padding: 12px;
  border-radius: 14px;
  border: 1px solid #e2e2e2;
  font-size: 16px;
}    
.cards-scroll-area {
  position: absolute;
  top: 230px;
  left: 0;
  right: 0;
  bottom: 0;
  overflow-y: auto;
  padding: 18px;
  -webkit-overflow-scrolling: touch;
}    
</style>


  <!-- =========================
       TOP BAR
  ========================= -->

<div class="fixed-top-area">
  <div class="profile-header" style="pading-top:30px !important">

  <div class="profile-header-row">

    <!-- LEFT: Avatar + Name -->
    
         <div class="title" style='margin-top:0px;font-size: 28px;'>My Created Routes</div>
      <div style="width:42px"></div>
      </div>
   

    
   <div class="Atabs route-filter-tabs" style='margin-top:30px;margin-bottom: 0px;'>
  <a href="#" class="active" data-filter="all">All</a>
  <a href="#" data-filter="drawn">Drawn</a>
  <a href="#" data-filter="track">Track &amp; Go</a>
</div>



 </div>
 
</div>

  <!-- =========================
       LIST
  ========================= -->
  <div class="cards-scroll-area">

     
    <input
  type="text"
  id="searchInput"
  placeholder="Search your activities..."
  style="
    border-radius:14px;
    padding:12px;
    border:1px solid var(--stroke);
    font-weight:700;
    width:100%;
    font-size:16px;margin-bottom:12px;
  "
>
  
<?php if (mysqli_num_rows($res) === 0): ?>
  <div class="card" style="padding:20px;text-align:center">
    <h3>No created routes yet</h3>
  </div>
<?php endif; ?>

<?php while ($row = mysqli_fetch_assoc($res)):
  

  $id    = (int)$row['id'];
$name = clean_text_for_view($row['name'] ?? '');

$dist = $row['distance'];
$date= $row['activityTime'];
$elevation= $row['google_elevation_gain'];
$user_drawn= $row['user_drawn'];

  

  $img = 'https://app.local-tourist.co.uk/new/images/awaitingheader10.png';
  if (!empty($row['preview_image']) && $row['preview_image'] !== 'https://goguide.co.uk/admin/routes/') {
    $img = preg_match('/^https?:\/\//', $row['preview_image'])
      ? $row['preview_image']
      : 'https://app.local-tourist.co.uk/new/' . ltrim($row['preview_image'],'/');
  }

?>
<div
   class="activity-card"
data-type="<?= $user_drawn ? 'drawn' : 'track' ?>"
   onclick="parent.openSheet('home-route.php?ID=<?= $id ?>&Rand=<?= $Rnd ?>'); return false;">


  <div class="activity-image"
       style="background-image:url('<?= htmlspecialchars($img) ?>')">

   <button class="activity-delete"
        onclick="event.stopPropagation(); confirmDeleteActivity(
  <?= (int)$user_logged_in ?>,
  <?= (int)$row['id'] ?>,
  this
);">
  <i class="fa fa-trash"></i>
</button>


  </div>

  <div class="activity-body">

    <div class="activity-title">
      <?= $name ?>
    </div>

    <div style='font-size:12px;margin-top:10px;margin-bottom:10px'><?php if($user_drawn==1){echo"<i class='fa fa-pencil'></i> Created by Drawing";} else { echo"<i class='fa fa-location-arrow'></i> Created by Track & Go";}?></div>
    

    <div class="activity-meta">
      <span>Created on <?= date('d/m/Y', strtotime($date)) ?></span>
      <span><i class='fa-light fa-route'></i> <?= $dist ?>km</span>
      <span><i class='fa-light fa-mountain'></i> <?= $elevation ?>m</span>
    </div>

  </div>
      </div>


<?php endwhile; ?>

  </div>
</div>
</div>



<script>
document.getElementById('searchInput')?.addEventListener('input', function () {
  const q = this.value.toLowerCase();
  document.querySelectorAll('.section .activity-card').forEach(card => {
    card.style.display = card.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
});
</script>

</body>
</html>





<script>
function confirmDeleteActivity(userId, activityId, btn) {

  if (!confirm("Are you sure you want to delete this activity? This cannot be undone.")) {
    return;
  }

  const card = btn.closest('.activity-card');

  fetch('delete_created_route_ajax.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body:
      'user_id='      + encodeURIComponent(userId) +
      '&route_id=' + encodeURIComponent(activityId)
  })
  .then(r => r.text())
  .then(txt => {
    console.log("Server response:", txt); // DEBUG

    if (txt.trim() === 'success') {
      card.style.transition = 'opacity .4s ease';
      card.style.opacity = '0';
      setTimeout(() => card.remove(), 400);
    } else {
      alert("Server said: " + txt);
    }
  })
  .catch(err => {
    console.error(err);
    alert("An error occurred while deleting.");
  });
}    
</script>

<script>
let activeFilter = 'all';

const searchInput = document.getElementById('searchInput');
const filterTabs = document.querySelectorAll('.route-filter-tabs a');
const cards = document.querySelectorAll('.activity-card');

function applyFilters() {
  const q = searchInput.value.toLowerCase();

  cards.forEach(card => {
    const matchesSearch =
      card.textContent.toLowerCase().includes(q);

    const matchesTab =
      activeFilter === 'all' ||
      card.dataset.type === activeFilter;

    card.style.display =
      matchesSearch && matchesTab ? '' : 'none';
  });
}

// Search
searchInput?.addEventListener('input', applyFilters);

// Tabs
filterTabs.forEach(tab => {
  tab.addEventListener('click', e => {
    e.preventDefault();

    filterTabs.forEach(t => t.classList.remove('active'));
    tab.classList.add('active');

    activeFilter = tab.dataset.filter;
    applyFilters();
  });
});
</script>

