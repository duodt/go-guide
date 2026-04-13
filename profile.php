<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
?>

<link
  href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap-grid.min.css"
  rel="stylesheet"
>

<style>
:root {
  --orange: #ff5a1f;
  --text: #000;
  --muted: #9b9b9b;
  --line: #ededed;
}

body {
  margin:0;
  font-family: system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
  background:#f6f6f6;
}
.app { max-width:390px; margin:0 auto; padding:16px; }
.avatar-wrap { position:relative; width:72px; height:72px; }
.avatar-wrap img { width:100px; height:100px; border-radius:50%; object-fit:cover; }
.location { font-size:18px; font-weight:500; }
.since { font-size:14px; color:#b0b0b0; margin-top:2px; }
.follow-row { display:flex; align-items:center; margin-top:26px; }
.follow-row > div { margin-right:28px; }
.label { font-size:14px; color:#555; display:block; }
.follow-row strong { font-size:18px; }
.badge { margin-left:auto; height:32px; width:32px; border-radius:50%; color:#fff; display:flex; align-items:center; justify-content:center; font-weight:800; }
hr { border:none; border-top:1px solid var(--line); margin:20px 0; }
.stats-header { display:flex; justify-content:space-between; align-items:center; }
.stats-header h2 { font-size:18px; margin:0; }
.see-all { font-size:15px; }
.stats-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-top:14px; }
.stat { border-radius:14px; padding:14px; background-color:#f9f9f9; }
.stat span { font-size:14px; color:#777; }
.stat strong { display:block; font-size:22px; margin-top:4px; }
.menu-card { margin-top:24px; border-radius:16px; background:#fff; box-shadow:0 0 0 1px var(--line); overflow:hidden; }
.menu-item { display:flex; justify-content:space-between; align-items:center; padding:16px; border-bottom:1px solid var(--line); font-size:14px; }
.menu-item:last-child { border-bottom:none; }
body.sheet-lock { overflow:hidden; }
#sheetStack { position:fixed; inset:0; pointer-events:none; z-index:999999; }
.sheet-backdrop { position:absolute; inset:0; background:rgba(0,0,0,.4); opacity:0; transition:opacity .3s ease; pointer-events:auto; }
.sheet-backdrop.show { opacity:1; }
.sheet { position:fixed; inset:0; background:#fff; transition:transform .35s cubic-bezier(.2,.8,.2,1); pointer-events:auto; }
.sheet.from-right { transform:translateX(100%); transition:transform .32s cubic-bezier(.4,0,.2,1); }
.sheet.from-right.open-right { transform:translateX(0); }
.sheet.from-bottom { transform:translateY(100%); opacity:0; transition: transform .65s cubic-bezier(.16,1,.3,1), opacity .45s ease; }
.sheet.from-bottom.open-bottom { transform:translateY(0); opacity:1; }
.sheet-close { position:fixed; top:50px; left:16px; width:44px; height:44px; border-radius:50%; background:#fff; border:none; display:flex; align-items:center; justify-content:center; font-size:20px; color:#000; cursor:pointer; box-shadow:0 4px 12px rgba(0,0,0,.2); z-index:1000000; }
.sheet-body { height:100%; overflow-y:auto; }
.action-sheet { position:fixed; left:0; right:0; bottom:0; padding:10px 12px 18px; transform:translateY(110%); transition:transform .22s ease; z-index:999999999; }
.sheet-handle { width:44px; height:5px; border-radius:999px; background:rgba(255,255,255,.75); margin:0 auto 10px; }
.sheet-card { border-radius:14px; overflow:hidden; box-shadow:0 12px 30px rgba(0,0,0,.18); margin-bottom:10px; background:rgba(255,255,255,.7); backdrop-filter:blur(2.5px) saturate(80%); -webkit-backdrop-filter:blur(14px) saturate(180%); }
.sheet-item { width:100%; border:0; background:transparent; padding:14px 16px; font-size:17px; line-height:1.2; text-align:center; color:#111; cursor:pointer; }
.sheet-item + .sheet-item { border-top:1px solid rgba(0,0,0,.08); }
.sheet-item:active { background:rgba(0,0,0,.06); }
.sheet-danger { color:#ff3b30; font-weight:600; }
.sheet-cancel { font-weight:700; }
.sheet-open .action-sheet { transform:translateY(0); }

/* header + tabs */
.header { padding:16px;background:#fff;border-bottom:1px solid #eee; }

    
.Atabs {
  position: sticky;
  top: 100px;
  height: 60px;
  display: flex;
  background: #fff;
  z-index: 1500;
  border-bottom: 1px solid #eee;

  /* 👇 THIS makes them full width */
  margin-left: -16px;
  margin-right: -16px;
  padding: 0;
}

.Atabs span {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 600;
  color: #999;
  cursor: pointer;
}

.Atabs span.active {
  color: #000;
  border-bottom: 2px solid #000;
}
    
/* feed */
.feed { padding-top:16px;max-width:600px;margin:auto; }

/* === COMPLETED ACTIVITY CARD (YOU TAB) === */
.activity-card {
  display:block;
  margin-bottom:18px;
  border-radius:18px;
  overflow:hidden;
  background:#fff;
  box-shadow:0 6px 18px rgba(0,0,0,.08);
  text-decoration:none;
  color:inherit;
}
.activity-image {
  height:180px;
  background-size:cover;
  background-position:center;
  position:relative;
}
.activity-body { padding:14px 16px 16px; }
.activity-title { font-weight:700;font-size:16px;margin-bottom:16px; }
.activity-meta { display:flex;justify-content:space-between;font-size:13px;font-weight:600; }

/* delete */
.activity-delete {
  position:absolute;top:12px;right:12px;
  width:36px;height:36px;border-radius:50%;
  border:none;background:rgba(255,255,255,.9);
  cursor:pointer;
}

/* === SOCIAL CARD === */
.card {
  background:#fff;border-radius:18px;
  overflow:hidden;margin-bottom:20px;
}
.card img { width:100%;height:220px;object-fit:cover; }
.card-body { padding:14px; }
.user-row { display:flex;gap:10px;align-items:center;margin-bottom:8px; }
.user-row img { width:28px;height:28px;border-radius:50%; }
.stats { display:flex;gap:18px;font-size:14px;margin-top:10px; }

.profile-header {
  background:#fff;
  padding:16px 16px 0;
  border-bottom:1px solid #eee;
  padding-top:80px;
}

.profile-header-row {
  display:flex;
  justify-content:space-between;
  align-items:center;
}

/* LEFT */
.profile-user {
  display:flex;
  align-items:center;
  gap:14px;
}

.profile-avatar {
  width:56px;
  height:56px;
  border-radius:50%;
  object-fit:cover;
}

.profile-name {
  font-weight:900;
  font-size:18px;
  line-height:1.2;
}

.profile-meta {
  margin-top:2px;
  font-size:14px;
  color:#8b8b8b;
  font-weight:500;
}

/* RIGHT ICONS */
.profile-actions {
  display:flex;
  gap:18px;
  font-size:18px;
  color:#111;
}

.profile-actions i {
  cursor:pointer;
}



.Atabs a {
  padding-bottom:12px;
  text-decoration:none;
  font-weight:600;
  color:#9a9a9a;
}

.Atabs a.active {
  color:#000;
  border-bottom:2px solid #000;
}
.activity-search {
  display:flex;
  align-items:center;
  gap:10px;
  margin:12px 0;
}

.activity-search input {
  flex:1;
  border-radius:14px;
  padding:12px;
  border:1px solid #ddd;
  font-weight:700;
}

.activity-search button {
  width:44px;
  height:44px;
  border-radius:50%;
  border:1px solid #ddd;
  background:#fff;
  cursor:pointer;
  display:flex;
  align-items:center;
  justify-content:center;
}

.activity-search button i {
  font-size:18px;
}

/* date picker */
.date-filter {
  display:none;
  align-items:center;
  gap:8px;
  margin-bottom:12px;
}

.date-filter input[type="date"] {
  padding:8px 10px;
  border-radius:10px;
  border:1px solid #ddd;
  font-weight:600;
}

.date-filter button {
  padding:8px 12px;
  border-radius:10px;
  border:1px solid #ddd;
  background:#f5f5f5;
  font-weight:600;
  cursor:pointer;
}
.date-field {
  display: flex;
  flex-direction: column;
  gap: 4px;
  width: 40%;
}

.date-field label {
  font-size: 12px;
  font-weight: 600;
  color: #777;
}
.tab-content {
  display: none;
min-height:90vh;
}
.tab-content.active {
  display: block;
}


  :root {
  --orange: #ff5a1f;
  --text: #000;
  --muted: #9b9b9b;
  --line: #ededed;
}

* {
  box-sizing: border-box;
  font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
}

body {
  margin: 0;
  background: #fff;
}

.app {
  max-width: 390px;
  margin: 0 auto;
  padding: 16px;
}



.icons span {
  margin-left: 16px;
  font-size: 18px;
}

/* Profile */
.profile {
  position: relative;
}

.edit {
position: absolute;
    bottom: 0;
    right: -25;
    width: 25px;
    height: 25px;
    background: #fff;
    border-radius: 50%;
    font-size: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    top: 75 !important;
}

.profile h1 {
  font-size: 30px;
  font-weight: 600;
  margin: 12px 0 2px;
  margin-top:30px;
}




/* Sheet stack (iframe pages) */
#sheetStack { z-index: 1000000; }



/* Options backdrop */
.options-backdrop { z-index: 1500000; }


.options-backdrop{
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,.35);
  opacity: 0;
  pointer-events: none;
  transition: opacity .2s ease;
  z-index: 1500000;
}

.sheet-open .options-backdrop{
  opacity: 1;
  pointer-events: auto;
}

/* STACK BACKDROP — must be absolute, NOT fixed */
.sheet-backdrop{
  position: absolute;
  inset: 0;
  background: rgba(0,0,0,.4);
  opacity: 0;
  pointer-events: auto;
  transition: opacity .3s ease;
}

.sheet-backdrop.show{
  opacity: 1;
}
#sheetStack{
  position: fixed;
  inset: 0;
  z-index: 2000000;
}

.sheet{
  z-index: 2000001;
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


.tab-content {
  display: none;
}

.tab-content.active {
  display: block;
}

.setting {
  background-color: #eee;
    padding: 10px;
    width: 100%;
    border: 0;
    color: black;
    height: 60px;
    padding-top: 20px;
    align-items: center;
    margin-bottom: 14px;
    font-size: 18px;
    border-radius:6px;
}


.Atabs.is-stuck {
  padding-top: 100px;
  border-bottom: 1px solid #eee;
}
#followBtn.following{
  background-color:#e6e6e6 !important;
  color:#111 !important;
} 
#followBtn.is-loading{
  visibility: hidden;   /* keeps layout space so nothing jumps */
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
 .sheet-open .action-sheet {
  transform: translateY(0);
}   
.fixed-header {
position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: 100px;
    background: #fff;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    padding: 0 16px;
    z-index: 2000;
    padding-top: 40px;
}    
  .tab-content {
  scroll-margin-top: 180px; /* 120 header + 60 tabs */
}
</style>
<?php require_once __DIR__ . "/includes/db.php";

$Rnd = bin2hex(random_bytes(10)); // 20 chars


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

$user_logged_in = (int)$user['id'];
$units = $user['units'] ?? 'Metric';



$profile_id = isset($_GET['ID']) ? (int)$_GET['ID'] : $user_logged_in;



$viewer_id = $user_logged_in;   // currently logged in
$profile_user_id = $profile_id;    // profile being viewed

$stmt = $db->prepare("
SELECT profile_visibility,
       show_activity_stats,
       show_followers_count,
       show_following_count,
       show_images,
       show_reviews,
       show_lists,
       show_challenges,
       show_location
FROM users
WHERE id=?
");
$stmt->bind_param("i", $profile_user_id);
$stmt->execute();
$res = $stmt->get_result();
$privacy = $res->fetch_assoc();
$stmt->close();



$isFollower = false;

if ($viewer_id != $profile_user_id) {
    $check = $db->prepare("
        SELECT 1 FROM user_follows
        WHERE follower_id=? AND followed_id=?
        LIMIT 1
    ");
    $check->bind_param("ii", $viewer_id, $profile_user_id);
    $check->execute();
    $check->store_result();
    $isFollower = $check->num_rows > 0;
    $check->close();
}

$followersOnlyLock = (
    $privacy['profile_visibility'] === 'followers'
    && $viewer_id != $profile_user_id
    && !$isFollower
);





// 🚨 PROFILE VISIBILITY ENFORCEMENT
if ($profile_user_id != $viewer_id) {

    if ($privacy['profile_visibility'] === 'private') {
       die('
<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
body{
  margin:0;
  font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;
  background:#f6f6f6;
  display:flex;
  align-items:center;
  justify-content:center;
  height:100vh;
}

.lock-card{
  background:#fff;
  padding:40px 30px;
  border-radius:22px;
  text-align:center;
  box-shadow:0 10px 30px rgba(0,0,0,.08);
  max-width:320px;
}

.lock-icon{
  font-size:42px;
  margin-bottom:18px;
}

.lock-title{
  font-size:22px;
  font-weight:700;
  margin-bottom:10px;
}

.lock-sub{
  font-size:15px;
  color:#777;
  line-height:1.5;
}
</style>
</head>
<body>

<div class="lock-card">
  <div class="lock-icon">🔒</div>
  <div class="lock-title">This profile is private</div>
  <div class="lock-sub">
    This user has chosen to keep their profile hidden.
  </div>
</div>

</body>
</html>
');
    }

   }



function has_nonzero_duration($time) {
  if (!$time) return false;

  $parts = array_map('intval', explode(':', $time));

  // Normalize to seconds
  if (count($parts) === 3) {
    [$h, $m, $s] = $parts;
  } elseif (count($parts) === 2) {
    $h = 0;
    [$m, $s] = $parts;
  } else {
    return false;
  }

  $totalSeconds = ($h * 3600) + ($m * 60) + $s;

  // 👇 THIS IS THE KEY RULE
  return $totalSeconds >= 60;
}

function clean_text_for_view($s) {
  return trim(strip_tags($s));
}


function format_duration($time) {
  if (!$time) return '';

  $parts = array_map('intval', explode(':', $time));

  // HH:MM:SS
  if (count($parts) === 3) {
    [$h, $m, $s] = $parts;
  }
  // MM:SS
  elseif (count($parts) === 2) {
    $h = 0;
    [$m, $s] = $parts;
  } else {
    return htmlspecialchars($time);
  }

  $out = [];
  if ($h > 0) $out[] = $h . 'h';
  if ($m > 0 || !$out) $out[] = $m . 'm';

  return implode(' ', $out);
}

$baseUnion = "
(
  SELECT
    ura.id,
    ura.user_id,
    'route' AS activity_type,
    ura.route_id,
    ura.route_token,
    ura.time_taken,
    ura.start_time,
    ura.datetime,
    ura.time_of_day,
    ura.distance_travelled,
    ura.elevation_gain,
    r.name AS title,
    r.preview_image,
    ura.visibility
  FROM user_route_activity ura
  LEFT JOIN routes r ON r.id = ura.route_id
)
UNION ALL
(
  SELECT
    ufa.id,
    ufa.user_id,
    'freewalk' AS activity_type,
    ufa.route_id,
    ufa.route_token,
    ufa.time_taken,
    ufa.start_time,
    ufa.datetime,
    ufa.time_of_day,
    ufa.distance_travelled,
    ufa.elevation_gain,
    ufa.route_name AS title,
    ufa.preview_image,
    ufa.visibility AS visibility
  FROM user_freewalk_activity ufa
)
";

$sql = "
  SELECT a.*
  FROM ($baseUnion) a
  WHERE a.user_id = $profile_id
    AND a.distance_travelled IS NOT NULL
    AND a.distance_travelled != ''
    AND CAST(a.distance_travelled AS DECIMAL(10,3)) > 0
    AND (a.visibility = 'public' OR a.user_id = $viewer_id)
  ORDER BY COALESCE(NULLIF(a.start_time,''), a.datetime) DESC
  LIMIT 50
";
$res = mysqli_query($db, $sql);
if (!$res) {
    die("Activity query failed: " . mysqli_error($db));
}



/* -----------------------------
   User
----------------------------- */
$result302 = mysqli_query($db, "SELECT * FROM users WHERE id='$profile_id'") or die('Error: ' . mysqli_error($db));
$u = mysqli_fetch_array($result302);

$first_name = $u['first_name'] ?? '';
$last_name  = $u['last_name'] ?? '';
$picture    = $u['picture'] ?? '';
$hometown    = $u['hometown'] ?? '';
$email      = $u['email'] ?? '';
$premium    = (int)($u['premium'] ?? 0);
$units      = $u['units'] ?? 'Metric';
$public_profile = (int)($u['public_profile'] ?? 0);

$profile_pic_approved = (int)($u['profile_pic_approved'] ?? 0);
if ($picture == '' || $profile_pic_approved == 0) {
  $picture = 'https://local-tourist.co.uk/app2/assets/images/avatar/avatar.jpg';
}

/* -----------------------------
   Profile pic from user_profile_pics (unchanged)
----------------------------- */
$result3021 = mysqli_query($db, "
  SELECT * FROM user_profile_pics
  WHERE user_id = '$profile_id'
    AND (image_deleted IS NULL OR image_deleted = 0)
  ORDER BY id DESC
") or die('Error: ' . mysqli_error($db));
$p = mysqli_fetch_array($result3021);

$file_url = $p['file_url'] ?? $picture;
$approved = (int)($p['approved'] ?? 1);

if (!preg_match('/^https?:\/\//', $file_url)) {
    $file_url = 'https://app.local-tourist.co.uk/new/' . $file_url;
}

$user_id = $user_logged_in;



/* -----------------------------
   Contributions counts (unchanged)
----------------------------- */
$review_count = 0;
$photo_count  = 0;

$q1 = "SELECT COUNT(*) as count FROM walking_route_ratings WHERE user_id = '$profile_id' AND review IS NOT NULL AND review != ''";
$res1 = mysqli_query($db, $q1);
$row1 = mysqli_fetch_assoc($res1);
$review_count += (int)$row1['count'];

$q2 = "SELECT COUNT(*) as count FROM company_reviews WHERE user_id = '$profile_id' AND review IS NOT NULL AND review != ''";
$res2 = mysqli_query($db, $q2);
$row2 = mysqli_fetch_assoc($res2);
$review_count += (int)$row2['count'];

$q3 = "SELECT COUNT(*) as count FROM route_pics WHERE user_id = '$profile_id' AND approved=1 AND (image_deleted IS NULL OR image_deleted = 0)";
$res3 = mysqli_query($db, $q3);
$row3 = mysqli_fetch_assoc($res3);
$photo_count = (int)$row3['count'];

/* -----------------------------
   Combined stats (UNCHANGED from your original)
----------------------------- */
$year = date('Y');

$aggQuery = "
  SELECT
    COUNT(*)                                  AS completed_activities,
    SUM(distance)                             AS total_distance_km,
    SUM(elevation)                            AS total_elevation_m,
    SEC_TO_TIME(SUM(seconds))                 AS total_time,
    COUNT(DISTINCT DATE(dt))                  AS days_active
  FROM (
    SELECT
      CAST(distance_travelled AS DECIMAL(10,2))                AS distance,
      CAST(elevation_gain     AS DECIMAL(10,2))                AS elevation,
      TIME_TO_SEC(STR_TO_DATE(time_taken, '%H:%i:%s'))         AS seconds,
      COALESCE(NULLIF(start_time,''), datetime)                AS dt
    FROM user_route_activity
    WHERE user_id = $profile_id
    UNION ALL
    SELECT
      CAST(distance_travelled AS DECIMAL(10,2))                AS distance,
      CAST(elevation_gain * 0.3048 AS DECIMAL(10,2))           AS elevation,
      TIME_TO_SEC(STR_TO_DATE(time_taken, '%H:%i:%s'))         AS seconds,
      COALESCE(NULLIF(start_time,''), datetime)                AS dt
    FROM user_freewalk_activity
    WHERE user_id = $profile_id
  ) t
";
$resAgg = mysqli_query($db, $aggQuery);
$agg = mysqli_fetch_assoc($resAgg) ?: [];

$completed_activities = (int)($agg['completed_activities'] ?? 0);
$days_active          = (int)($agg['days_active'] ?? 0);
$total_time_raw       = $agg['total_time'] ?? '00:00:00';

$distance_km = (float)($agg['total_distance_km'] ?? 0);
$elevation_m = (float)($agg['total_elevation_m'] ?? 0);

if ($units === 'Imperial') {
    $display_distance = round($distance_km / 1.60934, 1);      // mi
    $display_elev     = round($elevation_m * 3.28084);         // ft
} else {
    $display_distance = round($distance_km, 1);                // km
    $display_elev     = round($elevation_m);                   // m
}

$total_distance   = number_format($display_distance, 1);
$total_elevation  = number_format($display_elev);
$completed_routes = $completed_activities;

// Format total time as "1h 16m"
$total_time_display = '0h 0m';

if ($total_time_raw && $total_time_raw !== '00:00:00') {
    list($h, $m, $s) = array_map('intval', explode(':', $total_time_raw));

    if ($h > 0) {
        $total_time_display = "{$h}h {$m}m";
    } else {
        $total_time_display = "{$m}m";
    }
}




// Followers count
$resFollowers = mysqli_query(
  $db,
  "SELECT COUNT(*) AS total
   FROM user_follows
   WHERE followed_id = $profile_id"
);
$followers = (int)(mysqli_fetch_assoc($resFollowers)['total'] ?? 0);

// Following count
$resFollowing = mysqli_query(
  $db,
  "SELECT COUNT(*) AS total
   FROM user_follows
   WHERE follower_id = $profile_id"
);
$following = (int)(mysqli_fetch_assoc($resFollowing)['total'] ?? 0);


// Member since
$member_since_raw = $u['created'] ?? null;

$member_since = '';
if ($member_since_raw) {
    $dt = new DateTime($member_since_raw);
    $member_since = 'Member since ' . $dt->format('F Y'); // e.g. May 2025
}



/* -----------------------------
   Combined stats (UNCHANGED from your original)
----------------------------- */
$year = (int)date('Y');
$start = $year . "-01-01 00:00:00";
$end   = ($year + 1) . "-01-01 00:00:00";

$aggQuery = "
  SELECT
    COUNT(*) AS completed_activities,
    SUM(distance) AS total_distance_km,
    SUM(elevation) AS total_elevation_m,
    SEC_TO_TIME(SUM(seconds)) AS total_time,
    COUNT(DISTINCT DATE(dt)) AS days_active
  FROM (
    SELECT
      CAST(distance_travelled AS DECIMAL(10,2)) AS distance,
      CAST(elevation_gain AS DECIMAL(10,2)) AS elevation,
      TIME_TO_SEC(STR_TO_DATE(time_taken, '%H:%i:%s')) AS seconds,
      COALESCE(start_time, datetime) AS dt
    FROM user_route_activity
    WHERE user_id = $profile_id

    UNION ALL

    SELECT
      CAST(distance_travelled AS DECIMAL(10,2)) AS distance,
      CAST(elevation_gain * 0.3048 AS DECIMAL(10,2)) AS elevation,
      TIME_TO_SEC(STR_TO_DATE(time_taken, '%H:%i:%s')) AS seconds,
      COALESCE(
        STR_TO_DATE(NULLIF(start_time,''), '%Y-%m-%d %H:%i:%s'),
        datetime
      ) AS dt
    FROM user_freewalk_activity
    WHERE user_id = $profile_id
  ) t
  WHERE dt >= '$start' AND dt < '$end'
";

$resAgg = mysqli_query($db, $aggQuery);
$agg = mysqli_fetch_assoc($resAgg) ?: [];

$completed_activities = (int)($agg['completed_activities'] ?? 0);
$days_active          = (int)($agg['days_active'] ?? 0);
$total_time_raw       = $agg['total_time'] ?? '00:00:00';

$distance_km = (float)($agg['total_distance_km'] ?? 0);
$elevation_m = (float)($agg['total_elevation_m'] ?? 0);

if ($units === 'Imperial') {
    $display_distance = round($distance_km / 1.60934, 1);      // mi
    $display_elev     = round($elevation_m * 3.28084);         // ft
} else {
    $display_distance = round($distance_km, 1);                // km
    $display_elev     = round($elevation_m);                   // m
}

$total_distance   = number_format($display_distance, 1);
$total_elevation  = number_format($display_elev);
$completed_routes = $completed_activities;

?>



<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script src="https://kit.fontawesome.com/92727ac460.js" crossorigin="anonymous"></script>
<title>Profile</title>
</head>
<body>
<br>
<div class="app" style="margin-top:65px">
<!-- Top icons -->
<div class="fixed-header">
  <div class="glass-pill">
    <span onclick="openOptionsSheet()">
      <i class="fa fa-ellipsis"></i>
    </span>
  </div>
</div>
    
 <!-- Profile header -->
  <div class="profile"> 
    <div class="avatar-wrap" style="margin-top:20px">
      
        <!--
        <a href='#' onclick="openSheet('profile.php?Rand=<?php echo $Rnd ?>&options=1'); return false;" style='color:black;text-decoration:none'>
-->
      <img src="<?php echo $file_url?>" alt="">
    <!--  <a href='#' onclick="editProfile()" style='color:black;text-decoration:none'>
        <span class="edit"><i class='fa-light fa-pencil'></i></span></a>
</a> -->
    </div>

    <h1 style='margin-top:42px'><?php echo $first_name?> <?php echo $last_name?>  </h1>
   
      <?php if (($privacy['show_location'] ?? 1) || $viewer_id == $profile_user_id): ?>
  <?php if (!empty($hometown)): ?>
    <div class="location"><?php echo htmlspecialchars($hometown) ?></div>
  <?php endif; ?>
<?php endif; ?>
      
    <!--<div class="since"><?php echo $member_since ?></div>-->

      <?php if ((int)$premium === 1): ?>
  <img src="images/GoGuidePremium.png"
       style="margin-top:10px;width:100px;border-radius:10px">
<?php endif; ?>
      
    <div class="follow-row">
     <?php if ($privacy['show_followers_count'] || $viewer_id == $profile_user_id): ?>
        
<div onclick="openFollowersSheet()" style="cursor:pointer">
  <span class="label">Followers</span>
  <strong id="followerCount"><?php echo $followers; ?></strong>
</div>
<?php endif; ?>
        
        
      <?php if ($privacy['show_following_count'] || $viewer_id == $profile_user_id): ?>
<div onclick="openFollowingSheet()" style="cursor:pointer">
  <span class="label">Following</span>
  <strong id="followingCount"><?php echo $following; ?></strong>
</div>
<?php endif; ?>
        
        
        <?php if ($viewer_id != $profile_user_id): ?>
      <div class="badge">
    <button
  id="followBtn"
  class="is-loading"
  style="background-color:#ec5e1e;border-radius:7px;color:white;font-size:12px;padding:8px;border:0px"
  onclick="toggleFollow()">
  <i class='fa-solid fa-plus'></i> Follow
</button>    
    </div>
        <?php endif; ?>
    </div>
  </div>

  <hr>

<?php if ($followersOnlyLock): ?>
  <div style="
      margin-top:60px;
      text-align:center;
      color:#777;
      font-size:16px;
  ">
    🔒 This account is visible to followers only.
  </div>
<?php endif; ?>
    
    
<?php if (!$followersOnlyLock): ?>    

  <!-- Stats -->
    <?php if ($privacy['show_activity_stats'] || $viewer_id == $profile_user_id): ?>
  <div class="stats-header">
    <h2>This Year</h2>
<span class="see-all"><span onclick="openStats()" style='color:black;text-decoration:none'>See all →</span></span>
  </div>

  <div class="stats-grid">
    <div class="stat">
      <span>Total Distance</span>
      <strong><?php echo $total_distance ?>km</strong>
    </div>
    <div class="stat">
      <span>Total Elevation Gain</span>
      <strong><?php echo $total_elevation ?>m</strong>
    </div>
    <div class="stat">
      <span>Total Time</span>
      <strong><?php echo $total_time_display ?></strong>
    </div>
    <div class="stat">
      <span>Total Activities</span>
      <strong><?php echo $completed_activities ?></strong>
    </div>
  </div>
<?php endif; ?>

  <!-- Menu card -->



<div class="Atabs" style="margin-top:0px">
  <span class="tab-link active" data-tab="tab-feed">Feed</span>
  <span class="tab-link" data-tab="tab-more">More</span>
</div>
<div class="tab-wrapper">
<div class="tab-content active" id="tab-feed">
 
  <div class="feed" >

  <?php
  while ($row = mysqli_fetch_assoc($res)) {

    if (!has_nonzero_duration($row['time_taken'])) continue;

    $rawDist = (float)preg_replace('/[^0-9.]/','',$row['distance_travelled']);
    if ($rawDist < 0.05) continue;

    $dist = $units === 'Imperial'
      ? round($rawDist / 1.60934, 1) . ' mi'
      : round($rawDist, 1) . ' km';

    $timeOfDay = ucfirst(trim($row['time_of_day'] ?? ''));
    $name = $row['activity_type'] === 'freewalk'
      ? $timeOfDay . ' Track & Go'
      : $timeOfDay . ' walk at ' . clean_text_for_view($row['title']);

    $img = 'https://app.local-tourist.co.uk/new/images/awaitingheader10.png';
    if (!empty($row['preview_image'])) {
      $img = preg_match('/^https?:\/\//', $row['preview_image'])
        ? $row['preview_image']
        : 'https://app.local-tourist.co.uk/new/' . ltrim($row['preview_image'], '/');
    }

    $sheetPage = $row['activity_type'] === 'route'
      ? 'new-completed-route.php'
      : 'new-completed-freewalk.php';
  ?>

 <a href="#"
   class="activity-card"
   onclick="openActivity('<?= $sheetPage ?>', <?= (int)$row['id'] ?>); return false;">


    <div class="activity-image" style="background-image:url('<?= htmlspecialchars($img) ?>')">
     <!-- <button class="activity-delete"
        onclick="event.stopPropagation();
          confirmDeleteActivity(
            <?= $profile_id ?>,
            <?= (int)$row['id'] ?>,
            '<?= $row['route_token'] ?>',
            '<?= $row['activity_type'] ?>',
            this
          );">
        <i class="fa-light fa-trash"></i>
      </button>-->
    </div>

    <div class="activity-body">
      <div class="activity-title"><?= htmlspecialchars($name) ?></div>
      <div class="activity-meta">
        <span><i class="fa-light fa-calendar"></i> <?= date('j M Y', strtotime($row['datetime'])) ?></span>
        <span><i class="fa-light fa-route"></i> <?= $dist ?></span>
        <span><i class="fa-light fa-clock"></i> <?= format_duration($row['time_taken']) ?></span>
      </div>
    </div>
  </a>

  <?php } ?>

  </div>
</div>

    
<?php
$showImages     = $privacy['show_images'] || $viewer_id == $profile_user_id;
$showReviews    = $privacy['show_reviews'] || $viewer_id == $profile_user_id;
$showLists      = $privacy['show_lists'] || $viewer_id == $profile_user_id;
$showChallenges = $privacy['show_challenges'] || $viewer_id == $profile_user_id;

$anythingVisible = $showImages || $showReviews || $showLists || $showChallenges;
?>
    
<div class="tab-content" id="tab-more" style="height:100vh">
  <div style="padding:16px">

<?php if ($anythingVisible): ?>

  <?php if ($showImages): ?>
  <div class="setting" onclick="openImages()">
    <div class="row">
      <div class="col-2"><i class="fa fa-image"></i></div>
      <div class="col-8">Images</div>
      <div class="col-2" style="text-align:right">
        <i class="fa fa-chevron-right"></i>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($showReviews): ?>
  <div class="setting" onclick="openReviews()">
    <div class="row">
      <div class="col-2"><i class="fa fa-star"></i></div>
      <div class="col-8">Reviews</div>
      <div class="col-2" style="text-align:right">
        <i class="fa fa-chevron-right"></i>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($showLists): ?>
  <div class="setting" onclick="openUserLists()">
    <div class="row">
      <div class="col-2"><i class="fa fa-list"></i></div>
      <div class="col-8">Lists</div>
      <div class="col-2" style="text-align:right">
        <i class="fa fa-chevron-right"></i>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($showChallenges): ?>
  <div class="setting" onclick="openChallenges()">
    <div class="row">
      <div class="col-2"><i class="fa fa-trophy"></i></div>
      <div class="col-8">Challenges</div>
      <div class="col-2" style="text-align:right">
        <i class="fa fa-chevron-right"></i>
      </div>
    </div>
  </div>
  <?php endif; ?>

<?php else: ?>

  <!-- 🔒 All hidden message -->
  <div style="
  margin-top:80px;
  background:#fff;
  padding:30px;
  border-radius:20px;
  text-align:center;
  box-shadow:0 6px 18px rgba(0,0,0,.05);
">
  <div style="font-size:28px;margin-bottom:12px;">🔒</div>
  <div style="font-weight:600;">Content Hidden</div>
  <div style="color:#777;margin-top:6px;">
    This user has restricted access to their additional information.
  </div>
</div>
<?php endif; ?>

  </div>
</div>    

</div>
    
    <?php endif; ?>
    
    
    <div id="optionsBackdrop" class="options-backdrop"></div>
    <div id="actionSheet" class="action-sheet" role="dialog" aria-modal="true" aria-hidden="true" style="">
  

  <div class="sheet-card">
   
    <!--<button class="sheet-item" type="button" onclick="restorePurchases()">
    Block
    </button>-->

    
<button class="sheet-item" type="button" onclick="openReportIssue()">
  Report 
</button>

   
</div>
  <div class="sheet-card">
  <button class="sheet-item sheet-cancel" type="button" onclick="closeOptionsSheet()">
  Cancel
</button>

  </div>
        
        
</div>
    </div>
    
    
    
    
    
    </body>
    
<script>

function openOptionsSheet(){
  document.documentElement.classList.add('sheet-open');
}

function closeOptionsSheet(){
  const sheet = document.getElementById('actionSheet');

  if (sheet.contains(document.activeElement)) {
    document.activeElement.blur();
  }

  sheet.setAttribute('aria-hidden', 'true');
  document.documentElement.classList.remove('sheet-open');
}
    
function openReportIssue() {
  closeOptionsSheet();

  const profileId = "<?= $profile_id ?>";
  const url = `report-user-issue.php?id=${profileId}&Rand=<?php echo $Rnd ?>`;

  console.log("Opening:", url);

  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet(url, "Report Issue");
  } else {
    window.location.href = url;
  }
}
    
let feedScrollPosition = 0;    
document.addEventListener('DOMContentLoaded', () => {
  const tabs = document.querySelectorAll('.tab-link');
  const tabBar = document.querySelector('.Atabs');

  tabs.forEach(tab => {
    tab.addEventListener('click', e => {
      e.preventDefault();

      const target = tab.dataset.tab;
      if (!target) return;

      // Switch active tab
      tabs.forEach(t => t.classList.remove('active'));
      tab.classList.add('active');

      document.querySelectorAll('.tab-content').forEach(c => {
        c.classList.remove('active');
      });

      const panel = document.getElementById(target);
      if (panel) {
  panel.classList.add('active');

  const tabWrapper = document.querySelector('.tab-wrapper');

  // If leaving Feed → remember position
 if (target === 'tab-more') {
  feedScrollPosition = window.pageYOffset;

  const tabWrapper = document.querySelector('.tab-wrapper');

  const y =
    tabWrapper.getBoundingClientRect().top +
    window.pageYOffset -
    180;

  // Only scroll if we're below the desired position
  if (window.pageYOffset > y) {
    window.scrollTo({
      top: y,
      behavior: 'auto'
    });
  }
}

  // If going back to Feed → restore previous scroll
  if (target === 'tab-feed') {
    window.scrollTo({
      top: feedScrollPosition,
      behavior: 'auto'
    });
  }
}
    });
  });
});  

</script>



<script>
function openStats() {
  const profileId = "<?= $profile_id ?>";
  const url = `user-stats.php?id=${profileId}`;

  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet(url, "Stats");
    return;
  }

  window.location.href = url;
}


function openImages() {
  const profileId = "<?= $profile_id ?>";
  const url = `user-uploads.php?id=${profileId}&Rand=<?= $Rnd ?>`;

  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet(url, "Images");
    return;
  }

  window.location.href = url;
}
    
function openUserLists() {
  const profileId = "<?= $profile_id ?>";
  const url = `user-lists.php?id=${profileId}&Rand=<?= $Rnd ?>`;

  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet(url, "Lists");
    return;
  }

  window.location.href = url;
}
    
function openReviews() {
  const profileId = "<?= $profile_id ?>";
  const url = `user-reviews.php?id=${profileId}&Rand=<?= $Rnd ?>`;

  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet(url, "Reviews");
    return;
  }

  window.location.href = url;
}
    
    
function openChallenges() {
const profileId = "<?= $profile_id ?>";
const url = `user-challenges.php?id=${profileId}&Rand=<?= $Rnd ?>`;

if (window.parent && typeof window.parent.openSheet === "function") {
window.parent.openSheet(url, "Challenges");
return;
}

window.location.href = url;
}

function editProfile() {
  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet(`edit-profile.php`, "Edit");
    return;
  }
  window.location.href = url;
}

</script>

<script>
function openActivity(sheetPage, id) {
  const url = `${sheetPage}?ID=${id}&preview=1&R=${Math.random().toString(36).slice(2)}`;
    
  // If inside parent sheet stack (your app)
  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet(url);
    return;
  }

  // Fallback: normal navigation
  window.location.href = url;
}
</script>

<script>

    
const userId = new URLSearchParams(window.location.search).get('ID');    
 const loggedInUserId = <?= (int)$user_logged_in ?>;
let isFollowing = false;
    
    
function setFollowButton(isFollowing){
  const btn = document.getElementById('followBtn');
  if (!btn) return;

  if (isFollowing) {
    btn.innerHTML = "<i class='fa fa-check'></i> Unfollow";
  } else {
    btn.innerHTML = "<i class='fa fa-plus'></i> Follow";
  }
}
    

    
    


function setFollowButton(state){
  const btn = document.getElementById('followBtn');
  if (!btn) return;

  btn.classList.remove('is-loading'); // ✅ show it only when ready
  btn.classList.toggle('following', state);
  btn.innerHTML = state
    ? "<i class='fa-solid fa-check'></i> Following"
    : "<i class='fa-solid fa-plus'></i> Follow";
}

    
    function toggleFollow() {
  const btn = document.getElementById('followBtn');
  btn.disabled = true;

  fetch('toggle_follow.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `followed_id=${encodeURIComponent(userId)}`
  })
  .then(res => res.json())
  .then(data => {
    if (!data.success) {
      throw new Error(data.error || 'Toggle failed');
    }

    // We reload to re-evaluate followers-only lock
    window.location.reload();
  })
  .catch(err => {
    console.error(err);
    alert(err.message);
    btn.disabled = false;
  });
}
    
    
document.addEventListener('DOMContentLoaded', () => {
  fetch(`api/get_follow_stats.php?id=${encodeURIComponent(userId)}&t=${Date.now()}`)
    .then(r => r.json())
    .then(stats => {

      isFollowing = !!stats.isFollowing;
      setFollowButton(isFollowing);

      const fc = document.getElementById('followerCount');
      const fg = document.getElementById('followingCount');

      if (fc && fc.textContent !== '-') {
        fc.textContent = stats.followers;
      }

      if (fg && fg.textContent !== '-') {
        fg.textContent = stats.following;
      }

    });
}); 

</script>
    
    <script>
function openFollowersSheet() {
  const profileId = "<?= $profile_id ?>";
  const url = `followers-list.php?r=<?= $Rnd ?>&id=${profileId}&tab=followers`;

  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet(url);
  } else {
    window.location.href = url;
  }
}

function openFollowingSheet() {
  const profileId = "<?= $profile_id ?>";
  const url = `followers-list.php?r=<?= $Rnd ?>&id=${profileId}&tab=following`;

  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet(url);
  } else {
    window.location.href = url;
  }
}
</script>
