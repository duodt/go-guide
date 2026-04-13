<?php
ob_start();
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

$Rnd = bin2hex(random_bytes(10)); // 20 chars

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require_once __DIR__ . "/includes/db.php";
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/repositories/users.php";

$auth = goguide_auth_user('onboard.php');
$user_token = $auth['token'];
$user_logged_in = (int)$auth['user_id'];
$u = $auth['user'];


/* -----------------------------
   Unread Notifications Count
----------------------------- */
$UnreadNotifications = 0;

$stmt = $db->prepare("
    SELECT COUNT(*) 
    FROM user_notifications 
    WHERE user_id = ? 
      AND is_read = 0
");
$stmt->bind_param("i", $user_logged_in);
$stmt->execute();
$stmt->bind_result($UnreadNotifications);
$stmt->fetch();
$stmt->close();

/* -----------------------------
   Unread support messages (unchanged)
----------------------------- */
$UnreadThreads = [];
$sql = "
  SELECT sm.thread_id, COUNT(*) AS unread_count, MAX(sm.created_at) AS last_at
  FROM support_messages sm
  JOIN support_threads st ON st.id = sm.thread_id
  WHERE st.user_id = ?
    AND st.status IN ('open','pending')
    AND sm.user_id IS NULL
    AND sm.read_by_user_at IS NULL
  GROUP BY sm.thread_id
  ORDER BY last_at DESC
";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $user_logged_in);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) {
  $UnreadThreads[(int)$r['thread_id']] = (int)$r['unread_count'];
}
$stmt->close();

$UnrepliedFromAdmin = array_sum($UnreadThreads);

$targetHref = 'support.php';
if (count($UnreadThreads) === 1) {
  $singleThreadId = array_key_first($UnreadThreads);
  $targetHref = 'messages-thread.php?id=' . $singleThreadId;
}

/* -----------------------------
   User
----------------------------- */
$first_name = $u['first_name'] ?? '';
$last_name  = $u['last_name'] ?? '';
$picture    = goguide_user_display_picture($u);
$hometown    = $u['hometown'] ?? '';
$email      = $u['email'] ?? '';
$premium    = (int)($u['premium'] ?? 0);
$units      = $u['units'] ?? 'Metric';
$public_profile = (int)($u['public_profile'] ?? 0);

/* -----------------------------
   Profile pic from user_profile_pics (unchanged)
----------------------------- */
$profilePicData = goguide_user_latest_profile_picture($user_logged_in, $picture);
$file_url = $profilePicData['file_url'];
$approved = (int)$profilePicData['approved'];

$user_id = $user_logged_in;

/* -----------------------------
   Contributions counts (unchanged)
----------------------------- */
$contributionCounts = goguide_user_contribution_counts($user_logged_in);
$review_count = (int)$contributionCounts['review_count'];
$photo_count = (int)$contributionCounts['photo_count'];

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
    WHERE user_id = $user_id
    UNION ALL
    SELECT
      CAST(distance_travelled AS DECIMAL(10,2))                AS distance,
      CAST(elevation_gain * 0.3048 AS DECIMAL(10,2))           AS elevation,
      TIME_TO_SEC(STR_TO_DATE(time_taken, '%H:%i:%s'))         AS seconds,
      COALESCE(NULLIF(start_time,''), datetime)                AS dt
    FROM user_freewalk_activity
    WHERE user_id = $user_id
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
   WHERE followed_id = $user_logged_in"
);
$followers = (int)(mysqli_fetch_assoc($resFollowers)['total'] ?? 0);

// Following count
$resFollowing = mysqli_query(
  $db,
  "SELECT COUNT(*) AS total
   FROM user_follows
   WHERE follower_id = $user_logged_in"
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
    WHERE user_id = $user_id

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
    WHERE user_id = $user_id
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

<style>
  :root {
  --orange: #ff5a1f;
  --text: #000;
  --muted: #9b9b9b;
  --line: #ededed;
}

body {
  margin: 0;
  background: #fff;
  font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
}

.app {
  max-width: 390px;
  margin: 0 auto;
  padding: 16px;
}

.top-bar { display:flex;justify-content:space-between;margin-bottom:8px; }
.avatar-wrap { position:relative;width:72px;height:72px; }
.avatar-wrap img { width:100px;height:100px;border-radius:50%;object-fit:cover; }
.location { font-size:18px;font-weight:500; }
.since { font-size:14px;color:#b0b0b0;margin-top:2px; }
.follow-row { display:flex;align-items:center;margin-top:26px; }
.follow-row > div { margin-right:28px; }
.follow-row strong { font-size:18px; }
.sheet-body { height:100%;overflow-y:auto; }
body.sheet-lock { overflow:hidden; }
#sheetStack { position:fixed;inset:0;pointer-events:none;z-index:999999; }
.sheet-backdrop { position:absolute;inset:0;background:rgba(0,0,0,.4);opacity:0;transition:opacity .3s ease;pointer-events:auto; }
.sheet-backdrop.show { opacity:1; }
.sheet { position:fixed;inset:0;background:#fff;transition:transform .35s cubic-bezier(.2,.8,.2,1);pointer-events:auto; }
.sheet.from-right { transform:translateX(100%);transition:transform .32s cubic-bezier(.4,0,.2,1); }
.sheet.from-right.open-right { transform:translateX(0); }
.sheet.from-bottom { transform:translateY(100%);opacity:0;transition: transform .65s cubic-bezier(.16,1,.3,1), opacity .45s ease; }
.sheet.from-bottom.open-bottom { transform:translateY(0);opacity:1; }
.sheet-close { position:fixed; top:50px; left:16px; width:44px; height:44px; border-radius:50%; background:#fff; border:none; display:flex; align-items:center; justify-content:center; font-size:20px; color:#000; cursor:pointer; box-shadow:0 4px 12px rgba(0,0,0,.2); z-index:1000000; }
.label { font-size:14px;color:#555;display:block; }
.badge { margin-left:auto;width:32px;height:32px;border-radius:50%;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800; }
hr { border:none;border-top:1px solid var(--line);margin:20px 0; }
.stats-header { display:flex;justify-content:space-between;align-items:center; }
.stats-header h2 { font-size:18px;margin:0; }
.see-all { font-size:15px; }
.stats-grid { display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:14px; }
.stat { border-radius:14px;padding:14px;background-color:#f9f9f9; }
.stat span { font-size:14px;color:#777; }
.stat strong { display:block;font-size:22px;margin-top:4px; }
.menu-card { margin-top:24px;border-radius:16px;background:#fff;box-shadow:0 0 0 1px var(--line);overflow:hidden; }
.menu-item { display:flex;justify-content:space-between;align-items:center;padding:16px;border-bottom:1px solid var(--line);font-size:14px; }
.menu-item:last-child { border-bottom:none; }
.action-sheet { position:fixed;left:0;right:0;bottom:0;padding:10px 12px 18px;transform:translateY(110%);transition:transform .22s ease;z-index:9999; }
.sheet-handle { width:44px;height:5px;border-radius:999px;background:rgba(255,255,255,.75);margin:0 auto 10px; }
.sheet-card { border-radius:14px;overflow:hidden;box-shadow:0 12px 30px rgba(0,0,0,.18);margin-bottom:10px;background:rgba(255,255,255,.7);backdrop-filter:blur(2.5px) saturate(80%);-webkit-backdrop-filter:blur(14px) saturate(180%); }
.sheet-item { width:100%;border:0;background:transparent;padding:14px 16px;font-size:17px;line-height:1.2;text-align:center;color:#111;cursor:pointer; }
.sheet-item + .sheet-item { border-top:1px solid rgba(0,0,0,.08); }
.sheet-item:active { background:rgba(0,0,0,.06); }
.sheet-danger { color:#ff3b30;font-weight:600; }
.sheet-cancel { font-weight:700; }
.sheet-open .action-sheet { transform:translateY(0); }
.options-backdrop { position:fixed;inset:0;background:rgba(0,0,0,.35);opacity:0;pointer-events:none;transition:opacity .2s ease;z-index:1500000; }
.sheet-open .options-backdrop { opacity:1;pointer-events:auto; }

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
  font-weight: 800;
    font-size: 28px;
    letter-spacing: -.2px;
  margin-top:30px;
      margin-bottom:0px;
}

.label {
  font-size: 14px;
  color: #555;
  display: block;
}

.badge {
  margin-left: auto;
  width: 32px;
  height: 32px;
  border-radius: 50%;
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 800;
}

hr {
  border: none;
  border-top: 1px solid var(--line);
  margin: 20px 0;
}

/* Stats */
.stats-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.stats-header h2 {
  font-size: 18px;
  margin: 0;
}

.see-all {
  font-size: 15px;
}

.stats-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
  margin-top: 14px;
}

.stat {
  border-radius: 14px;
  padding: 14px;
  background-color:#f9f9f9;
}

.stat span {
  font-size: 14px;
  color: #777;
}

.stat strong {
  display: block;
  font-size: 22px;
  margin-top: 4px;
}

/* Menu */
.menu-card {
  margin-top: 24px;
  border-radius: 16px;
  background: #fff;
  box-shadow: 0 0 0 1px var(--line);
  overflow: hidden;
}

.menu-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px;
  border-bottom: 1px solid var(--line);
  font-size: 14px;
  font-weight:800px;
}

.menu-item:last-child {
  border-bottom: none;
}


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
.top-bar {
  display: flex;
  align-items: center;
  padding: 12px;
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

.bell-icon {
  position: relative;
}

.glass-pill {
  overflow: visible;
}

.bell-badge {
  position: absolute;

  top: -8px;     /* move up more */
  right: -10px;  /* move right more */

  width: 10px;   /* half the size */
  height: 10px;

  background: #ff3b30;
  color: #fff;

  font-size: 7px;   /* smaller text */
  font-weight: 700;

  border-radius: 50%;

  display: flex;
  align-items: center;
  justify-content: center;

  box-shadow: 0 0 0 2px #fff;
  pointer-events: none;
}
.glass-pill .bell-badge {
  width: 23px !important;
  height: 23px !important;
  min-width: 10px !important;
  padding: 0 !important;

  top: -8px;
  right: -10px;

  font-size: 11px;
  border-radius: 50%;
}   
.capture-mode .mapboxgl-control-container {
  display: none !important;
}  
</style>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, max-scale=1.0">
<script src="https://kit.fontawesome.com/92727ac460.js" crossorigin="anonymous"></script>
<title>Profile</title>
</head>
<body>
<br>
<div class="app" style='padding-top:80px'>
<!-- Top icons -->
<div class="top-bar" style='position:fixed;width:90%'>
  <div class="spacer"></div>

  <div class="glass-pill">
    <span class="bell-icon"
      onclick="openSheet('<?php echo $targetHref ?>?Rand=<?php echo $Rnd ?>&options=1'); return false;">

  <i class="fa-light fa-question-circle"></i>

  <?php if ($UnrepliedFromAdmin > 0): ?>
    <span class="bell-badge">
      <?= $UnrepliedFromAdmin > 99 ? '99+' : $UnrepliedFromAdmin ?>
    </span>
  <?php endif; ?>

</span>

   <span class="bell-icon"
      onclick="openSheet('notifications-sheet.php?Rand=<?php echo $Rnd ?>&options=1'); return false;">

  <i class="fa-light fa-bell"></i>

  <?php if ($UnreadNotifications > 0): ?>
    <span class="bell-badge">
      <?= $UnreadNotifications > 99 ? '99+' : $UnreadNotifications ?>
    </span>
  <?php endif; ?>

</span>
    <span onclick="openSheet('settings.php?Rand=<?php echo $Rnd ?>&options=1'); return false;">
      <i class="fa-light fa-cog"></i>

    </span>
  </div>
</div>


  <!-- Profile header -->
  <div class="profile"> 
    <div class="avatar-wrap">
      <a href='#' onclick="openSheet('edit-profile.php?Rand=<?php echo $Rnd ?>&options=1'); return false;" style='color:black;text-decoration:none'>
      <div style="position:relative; width:100px; height:100px;">
  <img src="<?php echo htmlspecialchars($file_url); ?>"
       style="width:100px;height:100px;border-radius:50%;object-fit:cover;
       <?php if(!$approved): ?>filter:blur(4px);<?php endif; ?>">

  <?php if(!$approved): ?>
    <div style="
      position:absolute;
      inset:0;
      background:rgba(0,0,0,.45);
      color:#fff;
      display:flex;
      align-items:center;
      justify-content:center;
      font-weight:700;
      font-size:12px;
      text-align:center;
      border-radius:50%;
    ">
      Under Review
    </div>
  <?php endif; ?>
</div>
      <a href='#' onclick="openSheet('edit-profile.php?Rand=<?php echo $Rnd ?>&options=1'); return false;" style='color:black;text-decoration:none'>
        <span class="edit"><i class='fa-light fa-pencil'></i></span></a>
</a>
    </div>

    <h1 style='margin-top:42px'><?php echo $first_name?> <?php echo $last_name?>  </h1>
    <div class="location"><?php echo $hometown ?></div>
    <div class="since"><?php echo $member_since ?></div>

    <div class="follow-row">

  <div style="cursor:pointer"
       onclick="openFollowSheet('followers')">
    <span class="label">Followers</span>
    <strong><?php echo $followers ?></strong>
  </div>

  <div style="cursor:pointer"
       onclick="openFollowSheet('following')">
    <span class="label">Following</span>
    <strong><?php echo $following ?></strong>
  </div>
  </div>
      
      <?php if ($premium === 1): ?>

      <img src="images/GoGuidePremium.png" style="margin-top:10px;width:100px;border-radius:10px;float:right;margin-top:-30px;margin-bottom:40px" onclick="openSheet('settings-premium.php?Rand=<?php echo $Rnd ?>&options=1'); return false;">
<?php endif; ?>
 

  <!-- Stats -->
  <div class="stats-header" style="margin-top:40px;border-top:1px solid #eee;padding-top:20px">
    <h2>This Year</h2>
    <span class="see-all"><a href='#' onclick="openSheet('newstats.php?Rand=<?php echo $Rnd ?>&options=1'); return false;" style='color:black;text-decoration:none'>See all →</a></span>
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

  <hr>
  <!-- Menu card -->
  <div class="menu-card">
    
    
    <div class="menu-item" onclick="openSheet('myLists.php?Rand=<?php echo $Rnd ?>&options=1'); return false;">
      <span style='font-weight:700'><i class='fa-light fa-list'></i> &nbsp;&nbsp;&nbsp;My Lists
    &nbsp;&nbsp;</span>
       <span><i class='fa-light fa-chevron-right'></i></span>
    </div>
    <div class="menu-item" onclick="openSheet('created-routes.php?Rand=<?php echo $Rnd ?>&options=1'); return false;">
      <span style='font-weight:700'><i class='fa-light fa-pencil'></i> &nbsp;&nbsp;&nbsp;My Created routes</span>
      <span><i class='fa-light fa-chevron-right'></i></span>
    </div>
    <div class="menu-item" onclick="openOfflineRoutes()">
      <span style='font-weight:700'><i class='fa-light fa-download'></i> &nbsp;&nbsp;&nbsp;My Downloaded routes</span>
       <span><i class='fa-light fa-chevron-right'></i></span>
    </div>
   <!-- <div class="menu-item" onclick="openSheet('wainwrights.php?Rand=<?php echo $Rnd ?>&options=1'); return false;">
      <span style='font-weight:700'><i class='fa-light fa-medal'></i> &nbsp;&nbsp;&nbsp;Challenges</span>
      <span><i class='fa-light fa-chevron-right'></i></span>
    </div>-->
    <div class="menu-item" onclick="openSheet('myUploads.php?Rand=<?php echo $Rnd ?>&options=1'); return false;">
      <span style='font-weight:700'><i class='fa-light fa-image'></i> &nbsp;&nbsp;&nbsp; My Uploads</span>
       <span><i class='fa-light fa-chevron-right'></i></span>
    </div>
    <div class="menu-item" onclick="openSheet('myReviews.php?Rand=<?php echo $Rnd ?>&options=1'); return false;">
      <span style='font-weight:700'><i class='fa-light fa-star'></i> &nbsp;&nbsp;&nbsp; My Reviews</span>
       <span><i class='fa-light fa-chevron-right'></i></span>
    </div>
    <div class="menu-item" onclick="openOfflineAreaDownloader()">
      <span style='font-weight:700'><i class='fa-light fa-download'></i> &nbsp;&nbsp;&nbsp; Download Routes by Region</span>
       <span><i class='fa-light fa-chevron-right'></i></span>
    </div>
  </div>

    
    <button style='border:2px solid #dc3545; padding:10px; background-color:white;font-size:16px;width:100%;border-radius:30px;margin-top:20px;color:#dc3545' type="button" onclick="location.href='logout.php?Rand=<?php echo $Rnd ?>'">
      Logout
    </button>
   
</div>
<br><br><br><br><br><br>



<!-- Backdrop -->
<div id="optionsBackdrop" class="options-backdrop"></div>
<!-- Bottom Sheet -->
<div id="actionSheet" class="action-sheet" role="dialog" aria-modal="true" aria-hidden="true">
  

  <div class="sheet-card">
    <button class="sheet-item" type="button" onclick="openSheet('profile.php?Rand=<?php echo $Rnd ?>&options=1'); return false;">
      Edit Profile
    </button>

    
    <button class="sheet-item" type="button" onclick="openSheet('profile.php?Rand=<?php echo $Rnd ?>&options=1'); return false;">
      Privacy Settings
    </button>



    <button class="sheet-item" type="button" onclick="openSheet('profile.php?Rand=<?php echo $Rnd ?>&options=1'); return false;">
      Notification Settings
    </button>


    <button class="sheet-item" type="button"  onclick="restorePurchases()">
      Restore Purchases
    </button>

    <button class="sheet-item" type="button" onclick="openSheet('terms.php?Rand=<?php echo $Rnd ?>&options=1'); return false;">
      Terms of Use
    </button>

    <button class="sheet-item" type="button" onclick="openSheet('https://goguide.co.uk/privacy/?Rand=<?php echo $Rnd ?>/?Rand=<?php echo $Rnd ?>&options=1'); return false;">
      Privacy Policy
    </button>

    <button class="sheet-item sheet-danger" type="button" onclick="location.href='logout.php?Rand=<?php echo $Rnd ?>'">
      Logout
    </button>

    <button class="sheet-item sheet-danger" type="button" onclick="deactivateAccount()">
      Deactivate My Account
    </button>
  </div>

  <div class="sheet-card">
  <button class="sheet-item sheet-cancel" type="button" onclick="closeOptionsSheet()">
  Cancel
</button>

  </div>
</div>
  </div>
<?php include('Footer.php'); ?>
    
</body>
</html>


<script>
function openOfflineAreaDownloader() {
  if (window.webkit?.messageHandlers?.appNavigation) {
    window.webkit.messageHandlers.appNavigation.postMessage({
      action: "openOfflineAreaDownloader"
    });
  }
}
</script>

<script>
function appNav(action) {
  if (
    window.webkit &&
    window.webkit.messageHandlers &&
    window.webkit.messageHandlers.appNavigation
  ) {
    window.webkit.messageHandlers.appNavigation.postMessage({ action: action });
  }
}
</script>
<script>
function openFollowSheet(tab) {

  const profileId = "<?= $user_logged_in ?>";
  const url = `followers-list.php?Rand=<?= $Rnd ?>&id=${profileId}&tab=${tab}`;

  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet(url);
  } else if (typeof openSheet === "function") {
    openSheet(url);
  } else {
    window.location.href = url;
  }
}
</script>

<script>
function lightHaptic(url) {
  if (typeof isWebViewBrowser !== "undefined" && isWebViewBrowser) {
    window.location.href = url;
    loadInnerHref("lighthaptic://");
  } else {
    window.location.href = url;
  }
}
function loadInnerHref(url) {
  iFrame = document.createElement("iframe");
  iFrame.setAttribute("src", url);
  document.body.appendChild(iFrame);
  iFrame.parentNode.removeChild(iFrame);
  iFrame = null;
}
</script>

<script>
  window.fbAsyncInit = function() {
    FB.init({ appId:'1346892252595378', xfbml:true, version:'v18.0' });
    FB.AppEvents.logPageView();
  };
  (function(d, s, id){
     var js, fjs = d.getElementsByTagName(s)[0];
     if (d.getElementById(id)) {return;}
     js = d.createElement(s); js.id = id;
     js.src = "https://connect.facebook.net/en_US/sdk.js";
     fjs.parentNode.insertBefore(js, fjs);
   }(document, 'script', 'facebook-jssdk'));
</script>

<div id="sheetStack"></div>


<script>
(function () {
  window.OPEN_SHEET_CONFIG = {
    firstDirection: "bottom",
    nestedDirection: "bottom",
    hideTabBar: true,
    topBackdropOnly: true,
    reloadOnCloseMatch: ["edit-profile.php"]
  };
})();
</script>
<script src="assets/js/functions/open-sheet.js"></script>
<script>
(function () {

window.addEventListener("message", function (event) {
  const d = event.data;

  if (d?.type === "account-deactivated") {
    if (window.GoGuideSheets) {
      window.GoGuideSheets.closeAllSheets();
    }

    window.location.href = "logout.php?deactivated=1";
    return;
  }

  /* 🔵 FORCE CLOSE (optional if still used elsewhere) */
  if (d?.type === "force-close-all-sheets") {
    if (window.GoGuideSheets) {
      window.GoGuideSheets.closeAllSheets();
    }
    return;
  }

  /* 🟢 Close single sheet */
  if (d === "close-sheet" || d?.type === "close-sheet") {
    const shouldRefresh = d?.refresh === true;
    window.closeTopSheet();
    if (shouldRefresh) {
      setTimeout(() => {
        window.location.reload();
      }, 350);
    }
  }

  /* Hide close button */
  if (d?.type === "hide-sheet-close") {
    const topEntry = window.GoGuideSheets?.getTopEntry();
    if (topEntry) {
      const btn = topEntry.sheet.querySelector(".sheet-close");
      if (btn) btn.style.display = "none";
    }
  }

  /* Show close button */
  if (d?.type === "show-sheet-close") {
    const topEntry = window.GoGuideSheets?.getTopEntry();
    if (topEntry) {
      const btn = topEntry.sheet.querySelector(".sheet-close");
      if (btn) btn.style.display = "flex";
    }
  }
});
})();
</script> 




<!-- WKWebView + native handlers (UNCHANGED) -->
<script>
function openFreeWalk(userId) {
  if (window.webkit && window.webkit.messageHandlers.routeDownloader) {
    window.webkit.messageHandlers.routeDownloader.postMessage({
      type: "openFreeWalk",
      user_id: userId,
      is_premium: <?php echo ($premium == 1 ? 'true' : 'false'); ?>
    });
  } else {
    alert("Please update the app.");
  }
}
</script>

<script>
window.deleteAllDownloads = function() {
  if (window.webkit && window.webkit.messageHandlers && window.webkit.messageHandlers.routeDownloader) {
    alert("✅ All downloads have been deleted successfully!");
    window.webkit.messageHandlers.routeDownloader.postMessage({ type: "deleteAllDownloads" });
    setTimeout(function() {
      window.location.href = "menu.php?R=<?php echo $Rnd ?>";
    }, 200);
  } else {
    alert("Please update the app to use this feature");
  }
};
</script>

<script>
function restorePurchases() {
  if (window.webkit && window.webkit.messageHandlers && window.webkit.messageHandlers.routeDownloader) {
    window.webkit.messageHandlers.routeDownloader.postMessage({ type: "restore" });
  } else {
    alert("🚫 restorePurchases handler not available");
  }
}
</script>

<script>
function openOfflineRoutes() {
  if (window.webkit && window.webkit.messageHandlers && window.webkit.messageHandlers.routeDownloader) {
    window.webkit.messageHandlers.routeDownloader.postMessage({ type: "showOfflineRoutes" });
  } else {
    alert("Please update the app to use this feature");
  }
}
</script>

<script>
function updateOfflineRouteCount(count) {
  const el = document.getElementById("routeCount");
  if (el) el.textContent = count;
  localStorage.setItem("offlineRouteCount", count);
}
</script>

<script>const optionsBackdrop = document.getElementById('optionsBackdrop');
const actionSheet = document.getElementById('actionSheet');

function openOptionsSheet(){
  document.documentElement.classList.add('sheet-open');
  appNav("hideTabBar");
}

function closeOptionsSheet(){
  document.documentElement.classList.remove('sheet-open');
  appNav("showTabBar");
}

optionsBackdrop.addEventListener('click', closeOptionsSheet);

</script>

    
    <script>
document.addEventListener("DOMContentLoaded", function () {
  const params = new URLSearchParams(window.location.search);
  const sheet = params.get("Sheet");

  if (sheet === "CreatedRoutes") {
    openSheet("created-routes.php?Rand=<?php echo $Rnd ?>&options=1");
  }
});
</script>
