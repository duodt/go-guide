<?php

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/repositories/users.php';

/* =========================
   ERROR REPORTING (ENABLE WHEN NEEDED)
========================= */
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

// Source - https://stackoverflow.com/a
// Posted by Stephen Watkins, modified by community. See post 'Timeline' for change history
// Retrieved 2026-01-16, License - CC BY-SA 4.0

function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';

    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[random_int(0, $charactersLength - 1)];
    }

    return $randomString;
}

$R=generateRandomString();

/* =========================
   DB
========================= */
$db = goguide_db();
/* =========================
   AUTH
========================= */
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

$profilePic = $user['picture'] ?: 'images/avatar.jpg';

$profilePicRes = mysqli_query($db, "
  SELECT file_url
  FROM user_profile_pics
  WHERE user_id = $user_logged_in
    AND approved = 1
    AND (image_deleted IS NULL OR image_deleted = 0)
  ORDER BY timestamp DESC
  LIMIT 1
");

if ($profilePicRes && $profilePicRow = mysqli_fetch_assoc($profilePicRes)) {
  if (!empty($profilePicRow['file_url'])) {
    $profilePic = $profilePicRow['file_url'];
  }
}
$profilePic = goguide_absolute_asset_url($profilePic);
/* =========================
   UNREAD NOTIFICATIONS
========================= */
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

/* =========================
   HELPERS
========================= */
function clean_text_for_view(string $s): string {
  return trim(strip_tags($s));
}


/* =========================
   TAB
========================= */
$activityId = isset($_GET['ID']) ? (int)$_GET['ID'] : 0;
$tab = $activityId > 0 ? 'you' : ($_GET['tab'] ?? 'you');

/* =========================
   BASE UNION
========================= */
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
    ufa.visibilty AS visibility
  FROM user_freewalk_activity ufa
)
";

/* =========================
   TAB QUERIES
========================= */
if ($tab === 'following') {

  $sql = "
SELECT 
  a.*, 
  wr.rating AS rating,
  u.first_name, 
  u.last_name,
  COALESCE(upp.file_url, u.picture) AS profile_pic,
  (
    SELECT COUNT(*)
    FROM user_follows uf2
    WHERE uf2.followed_id = u.id
  ) AS followers_count
FROM ($baseUnion) a
JOIN user_follows f ON f.followed_id = a.user_id
JOIN users u ON u.id = a.user_id
LEFT JOIN walking_route_ratings wr
  ON wr.token = a.route_token
  AND wr.user_id = CAST(a.user_id AS CHAR)
LEFT JOIN (
  SELECT p1.user_id, p1.file_url
  FROM user_profile_pics p1
  JOIN (
    SELECT user_id, MAX(timestamp) AS max_ts
    FROM user_profile_pics
    WHERE approved = 1
      AND (image_deleted IS NULL OR image_deleted = 0)
    GROUP BY user_id
  ) latest
    ON latest.user_id = p1.user_id
   AND latest.max_ts = p1.timestamp
) upp ON upp.user_id = u.id
WHERE f.follower_id = $user_logged_in
  AND a.visibility = 'Public'
  AND u.public_profile = 1
  AND a.distance_travelled IS NOT NULL
  AND a.distance_travelled != ''
  AND CAST(a.distance_travelled AS DECIMAL(10,3)) > 0
ORDER BY a.datetime DESC
LIMIT 100
";

} elseif ($tab === 'community') {

  $sql = "
SELECT 
  a.*,
  wr.rating AS rating,
  u.first_name,
  u.last_name,
  COALESCE(upp.file_url, u.picture) AS profile_pic,
  (
    SELECT COUNT(*)
    FROM user_follows uf2
    WHERE uf2.followed_id = u.id
  ) AS followers_count
FROM ($baseUnion) a
JOIN users u ON u.id = a.user_id
LEFT JOIN walking_route_ratings wr
  ON wr.token = a.route_token
  AND wr.user_id = CAST(a.user_id AS CHAR)
LEFT JOIN (
  SELECT p1.user_id, p1.file_url
  FROM user_profile_pics p1
  JOIN (
    SELECT user_id, MAX(timestamp) AS max_ts
    FROM user_profile_pics
    WHERE approved = 1
      AND (image_deleted IS NULL OR image_deleted = 0)
    GROUP BY user_id
  ) latest
    ON latest.user_id = p1.user_id
   AND latest.max_ts = p1.timestamp
) upp ON upp.user_id = u.id
WHERE a.visibility = 'Public'
  AND u.public_profile = 1
  AND a.distance_travelled IS NOT NULL
  AND a.distance_travelled != ''
  AND CAST(a.distance_travelled AS DECIMAL(10,3)) > 0
  AND a.user_id != $user_logged_in
ORDER BY a.datetime DESC
LIMIT 100
";
} else {

  $sql = "
  SELECT a.*
  FROM ($baseUnion) a
  WHERE a.user_id = $user_logged_in
    AND a.distance_travelled IS NOT NULL
    AND a.distance_travelled != ''
  ORDER BY COALESCE(NULLIF(a.start_time,''), a.datetime) DESC
  LIMIT 150
  ";
}

$res = mysqli_query($db, $sql);
if (!$res) die(mysqli_error($db));
$hasActivity = mysqli_num_rows($res) > 0;

$routePicsByToken = [];

if ($tab === 'you') {
  $picsRes = mysqli_query($db, "
    SELECT rp.route_token, rp.image_file, rp.reduced_image, rp.timestamp
    FROM route_pics rp
    JOIN (
      SELECT route_token, MAX(timestamp) AS max_ts
      FROM route_pics
      WHERE route_token IS NOT NULL
        AND route_token != ''
        AND approved = 1
        AND (image_deleted IS NULL OR image_deleted = 0)
      GROUP BY route_token
    ) latest
      ON latest.route_token = rp.route_token
     AND latest.max_ts = rp.timestamp
    WHERE rp.approved = 1
      AND (rp.image_deleted IS NULL OR rp.image_deleted = 0)
  ");

  while ($pic = mysqli_fetch_assoc($picsRes)) {
    $token = trim($pic['route_token'] ?? '');
    if ($token === '') continue;

    $src = trim($pic['reduced_image'] ?: $pic['image_file']);
    if ($src === '') continue;

    if (!preg_match('/^https?:\/\//', $src)) {
      $src = 'https://app.local-tourist.co.uk/new/' . ltrim($src, '/');
    }

    $routePicsByToken[$token] = $src;
  }
}

function format_duration($time): string {
  if (!$time) return '';

  $parts = array_map('intval', explode(':', $time));

  if (count($parts) === 3) {
    [$h, $m, $s] = $parts;
  } elseif (count($parts) === 2) {
    $h = 0;
    [$m, $s] = $parts;
  } else {
    return htmlspecialchars($time);
  }

  $totalMinutes = ($h * 60) + $m + ($s >= 30 ? 1 : 0);
  $hours = floor($totalMinutes / 60);
  $minutes = $totalMinutes % 60;

  if ($hours > 0) {
    return $hours . 'h ' . $minutes . 'm';
  }

  return $minutes . 'm';
}

function has_nonzero_duration($time): bool {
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

function render_stars($rating) {
  if (!$rating) return '';

  $rating = (int)$rating;
  $out = '<div class="social-stars">';
  
  for ($i = 1; $i <= 5; $i++) {
    $out .= $i <= $rating
      ? '<i class="fa fa-star"></i>'
      : '<i class="fa fa-star" style="opacity:.2"></i>';
  }

  $out .= '</div>';
  return $out;
}



function ordinal_suffix($day): string {
  if (!in_array(($day % 100), [11, 12, 13])) {
    switch ($day % 10) {
      case 1: return 'st';
      case 2: return 'nd';
      case 3: return 'rd';
    }
  }
  return 'th';
}

function format_card_datetime_range($startDateTime, $timeTaken): string {
  if (empty($startDateTime)) return '';

  try {
    $start = new DateTime($startDateTime);
  } catch (Exception $e) {
    return '';
  }

  $dayNum = (int)$start->format('j');
  $datePart = $start->format('D ') . $dayNum . ordinal_suffix($dayNum) . $start->format(' M Y');
  $startTime = $start->format('H:i');

  $endTime = '';
  if (!empty($timeTaken)) {
    $parts = array_map('intval', explode(':', $timeTaken));

    if (count($parts) === 3) {
      [$h, $m, $s] = $parts;
    } elseif (count($parts) === 2) {
      $h = 0;
      [$m, $s] = $parts;
    } else {
      $h = $m = $s = 0;
    }

    $end = clone $start;
    $end->modify("+{$h} hours +{$m} minutes +{$s} seconds");
    $endTime = $end->format('H:i');
  }

  if ($endTime !== '') {
    return $datePart . ' · ' . $startTime . ' - ' . $endTime;
  }

  return $datePart . ' · ' . $startTime;
}

function social_profile_pic_src($src): string {
  $src = trim((string)$src);
  if ($src === '') {
    return goguide_default_profile_picture();
  }

  return goguide_absolute_asset_url($src);
}
?>
<!doctype html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, minimum-scale=1, minimal-ui, viewport-fit=cover">
<script src="https://kit.fontawesome.com/92727ac460.js" crossorigin="anonymous"></script>
<meta charset="utf-8">
<title>Activity</title>
<style>
html, body {
  width: 100%;
  max-width: 100%;
  margin: 0;
  padding: 0;
  overflow-x: hidden;
  background: #fff;
  font-family: system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
}

.feed { padding:16px;max-width:600px;margin:auto; }
.Atabs { display:flex;gap:24px;margin-top:18px; }
.Atabs a { color:#999;text-decoration:none;padding-bottom:12px; }
.Atabs a.active { color:#000;border-bottom:2px solid #000; }
.card { background:#fff;border-radius:18px;overflow:hidden;margin-bottom:20px; }
.card-body { padding:14px; }
.profile-header { background:#fff;padding:80px 16px 0;border-bottom:1px solid #eee; }
.profile-header-row { display:flex;justify-content:space-between;align-items:center; }
.profile-user { display:flex;align-items:center;gap:14px; }
.profile-avatar { width:56px;height:56px;border-radius:50%;object-fit:cover; }
.profile-name { font-weight:900;font-size:24px;line-height:1.2; }
.profile-meta { margin-top:2px;font-size:14px;color:#8b8b8b;font-weight:500; }
.profile-actions { display:flex;gap:18px;font-size:18px;color:#111; }
.profile-actions i { cursor:pointer; }
.date-modal { position:fixed;inset:0;z-index:1000010;display:none; }
.date-modal.show { display:block; }
.date-modal-backdrop { position:absolute;inset:0;background:rgba(0,0,0,.28);backdrop-filter:blur(3px);-webkit-backdrop-filter:blur(3px); }
.date-modal-card { position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);width:calc(100% - 32px);max-width:420px;background:#fff;border-radius:24px;padding:18px;box-shadow:0 20px 50px rgba(0,0,0,.18);box-sizing:border-box; }
.date-modal-header { display:flex;align-items:center;justify-content:space-between;margin-bottom:18px; }
.date-modal-title { font-size:18px;font-weight:800;color:#111;letter-spacing:-0.02em; }
.date-modal-close { width:38px;height:38px;border:none;border-radius:50%;background:#f3f3f3;color:#111;display:flex;align-items:center;justify-content:center;cursor:pointer; }
.date-modal-body { display:flex;flex-direction:column;gap:14px; }
.date-modal-actions { display:flex;gap:10px;margin-top:20px; }
.date-field { display:flex;flex-direction:column;gap:6px;width:100%; }
.date-field label { font-size:13px;font-weight:700;color:#666;padding-left:2px; }
.date-field input[type="date"] { width:100%;min-height:52px;padding:0 14px;border-radius:14px;border:1px solid #dedede;background:#fff;box-sizing:border-box;font-size:16px;font-weight:600;color:#111;-webkit-appearance:none;appearance:none; }
.date-btn { flex:1;min-height:48px;border-radius:14px;border:none;font-size:15px;font-weight:700;cursor:pointer; }
.date-btn-secondary { background:#f3f3f3;color:#111; }
.date-btn-primary { background:#111;color:#fff; }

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
.card img { width:100%;height:220px;object-fit:cover; }
.user-row { display:flex;gap:10px;align-items:center;margin-bottom:8px; }
.user-row img { width:28px;height:28px;border-radius:50%; }
.stats { display:flex;gap:18px;font-size:14px;margin-top:10px; }

  .activity-search-wrap {
  margin: 20px;
}

.activity-search-bar {
  display: flex;
  align-items: center;
  width: 100%;
  min-height: 48px;
  background: #fff;
  border: 1px solid #e4e4e4;
  border-radius: 999px;
  padding: 0 12px 0 16px;
  box-sizing: border-box;
}

.activity-search-icon {
  width: 34px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #6f6f6f;
  font-size: 18px;
  flex-shrink: 0;
}

.activity-search-bar input {
  flex: 1;
  border: none;
  background: transparent;
  outline: none;
  padding: 0 12px;
  font-size: 14px;
  font-weight: 500;
  color: #111;
  min-width: 0;
}

.activity-search-bar input::placeholder {
  color: #7d7d7d;
  font-weight: 500;
}

.activity-filter-btn {
  width: 52px;
  height: 40px;
  border: none;
  border-left: 1px solid #e6e6e6;
  background: transparent;
  color: #5f5f5f;
  font-size: 18px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 0;
  flex-shrink: 0;
}
.activity-tabs-row{
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:12px;
  margin-top:50px;
}

.activity-edit-btn{
  border:0;
  background:transparent;
  color:#111;
  border-radius:999px;
  padding:8px 10px;
  font-size:14px;
  font-weight:700;
  line-height:1;
  margin-top: -12px;
color: #9a9a9a;
}

.activity-edit-actions{
  display:none;
  align-items:center;
  gap:10px;
  margin-left:auto;
}

.activity-edit-actions.show{
  display:flex;
}

.activity-edit-mini-btn{
  border:1px solid #e5e5e5;
  background:#fff;
  color:#111;
  border-radius:999px;
  padding:9px 14px;
  font-size:13px;
  font-weight:700;
  line-height:1;
}

.activity-edit-mini-btn.primary{
  background:#ec5e1e;
  color:#fff;
  border-color:#ec5e1e;
}

.you-card{
  position:relative;
}

.you-select{
  position:absolute;
  left: 4px;
    top: 84px;
  width:22px;
  height:22px;
  border-radius:50%;
  border:2px solid #c7c7c7;
  background:#fff;
  display:none;
  align-items:center;
  justify-content:center;
  box-shadow:0 2px 6px rgba(0,0,0,.08);
  z-index:3;
}

.you-select::after{
  content:'';
  width:10px;
  height:10px;
  border-radius:50%;
  background:#ec5e1e;
  transform:scale(0);
  transition:transform .12s ease;
}

.you-card.edit-mode{
  padding-left:38px;
}

.you-card.edit-mode .you-select{
  display:flex;
}

.you-card.selected .you-select{
  border-color:#ec5e1e;
}

.you-card.selected .you-select::after{
  transform:scale(1);
}

.you-card.edit-mode .you-image{
  margin-left:0;
}

  

</style>
</head>

<body>

<div class="profile-header" style='pading-top:50px !important'>

  <div class="profile-header-row">

    <!-- LEFT: Avatar + Name -->
    <div class="profile-user" ><a href='newmenu.php'>
      <img 
  class="profile-avatar"
  src="<?= htmlspecialchars($profilePic) ?>"
  alt=""
>
      </a>
      <div>
        <div class="profile-name">
          <?= htmlspecialchars($user['first_name'].' '.$user['last_name']) ?>
        </div>
        <div class="profile-meta">
          Followers <?= number_format($followers) ?>
&nbsp; • &nbsp;
Following <?= number_format($following) ?>

        </div>
      </div>
    </div>

    
    
    
    
    <!-- RIGHT: Icons -->
    <div class="profile-actions">
     
  <span class="bell-icon"
      onclick="openSheet('notifications-sheet.php?R=<?php echo $R ?>')">

  <i class="fa-light fa-bell"></i>

  <?php if ($UnreadNotifications > 0): ?>
    <span class="bell-badge">
      <?= $UnreadNotifications > 99 ? '99+' : $UnreadNotifications ?>
    </span>
  <?php endif; ?>

</span>

    </div>

  </div>

  <!-- TABS -->
  <div class="activity-tabs-row">
    <div class="Atabs" style="margin-top:0">
      <a href="?tab=you&R=<?php echo $R ?>" class="<?= $tab==='you'?'active':'' ?>">You</a>
      <a href="?tab=following&R=<?php echo $R ?>" class="<?= $tab==='following'?'active':'' ?>">Following</a>
      <a href="?tab=community&R=<?php echo $R ?>" class="<?= $tab==='community'?'active':'' ?>">Community</a>
    </div>

    <?php if ($tab === 'you'): ?>
      <button id="editActivitiesBtn" type="button" class="activity-edit-btn" aria-label="Edit activities">
        <i class="fa-regular fa-pen"></i>
      </button>
    <?php endif; ?>
  </div>

</div>
<?php if ($tab === 'you'): 
  ?>
 
<div class="activity-search-wrap">

  <div class="activity-search-bar">
    <div class="activity-search-icon">
      <i class="fa-regular fa-magnifying-glass"></i>
    </div>

    <input
      type="text"
      id="searchInput"
      placeholder="Search Your Activities..."
      autocomplete="off"
    >

    <button id="dateToggle" type="button" class="activity-filter-btn" aria-label="Filter by date">
      <i class="fa-regular fa-calendar-days"></i>
    </button>
  </div>

  <div id="activityEditActions" class="activity-edit-actions" style="margin:14px 0 18px;">
    <button id="selectAllActivitiesBtn" type="button" class="activity-edit-mini-btn">Select All</button>
    <button id="deleteSelectedActivitiesBtn" type="button" class="activity-edit-mini-btn primary">Delete</button>
  </div>

  <div id="dateModal" class="date-modal">
    <div class="date-modal-backdrop"></div>

    <div class="date-modal-card">
      <div class="date-modal-header">
        <div class="date-modal-title">Filter by date</div>
        <button id="closeDateModal" type="button" class="date-modal-close" aria-label="Close">
          <i class="fa fa-times"></i>
        </button>
      </div>

      <div class="date-modal-body">
        <div class="date-field">
          <label for="dateFrom">From</label>
          <input type="date" id="dateFrom">
        </div>

        <div class="date-field">
          <label for="dateTo">To</label>
          <input type="date" id="dateTo">
        </div>
      </div>

      <div class="date-modal-actions">
        <button id="clearDates" class="date-btn date-btn-secondary" type="button">Clear</button>
        <button id="applyDates" class="date-btn date-btn-primary" type="button">Apply</button>
      </div>
    </div>
  </div>

</div>
<?php endif; ?>


  

<?php if ($tab === 'following'): ?>
     <input type="text" onclick="openSheet('search-users.php?R=<?php echo $R ?>')" id="searchUsers" placeholder="Find people..."  style="border-radius:14px;padding:12px;border:1px solid #ddd;width:84%;margin:20px;font-size: 14px;
    font-weight: 500;">
<?php endif ?> 
    
<?php if ($tab === 'community'): ?>
  <input type="text"
         onclick="openSheet('search-users.php?R=<?php echo $R ?>')"
         placeholder="Find people..."
         style="
           border-radius:14px;
           padding:12px;
           border:1px solid #ddd;
           width:84%;
           margin:20px; font-size: 14px;
    font-weight: 500;
         ">
<?php endif; ?>
    
<div class="feed" style='margin-bottom:60px'>

<?php while ($row = mysqli_fetch_assoc($res)):
  
  //if (!has_nonzero_duration($row['time_taken'])) {
  //continue;
//}
  
?>

    
    


<?php if ($tab === 'you'): 

  $rawDist = (float)preg_replace('/[^0-9.]/','',$row['distance_travelled']);
 // if ($rawDist < 0.05) continue;

  $dist = $units === 'Imperial'
    ? round($rawDist/1.60934,1).'mi'
    : round($rawDist,1).'km';

  $timeOfDay = ucfirst(trim($row['time_of_day'] ?? ''));
$customTitle = trim($row['title'] ?? '');

$name = $row['activity_type'] === 'freewalk'
  ? ($customTitle !== '' ? $customTitle : trim($timeOfDay . ' Activity'))
  : clean_text_for_view(trim($timeOfDay . ' walk at ' . $row['title']));

$img = 'https://app.local-tourist.co.uk/new/images/awaitingheader10.png';

$routeToken = trim($row['route_token'] ?? '');
if ($routeToken !== '' && isset($routePicsByToken[$routeToken])) {
  $img = $routePicsByToken[$routeToken];
} elseif (!empty($row['preview_image'])) {
  $img = preg_match('/^https?:\/\//', $row['preview_image'])
    ? $row['preview_image']
    : 'https://app.local-tourist.co.uk/new/' . ltrim($row['preview_image'], '/');
}

  $sheet = $row['activity_type']==='route'
    ? "new-completed-route.php?ID={$row['id']}"
    : "new-completed-freewalk.php?ID={$row['id']}";
?>

<?php
$sheetPage = $row['activity_type'] === 'route'
  ? 'new-completed-route.php'
  : 'new-completed-freewalk.php';
?>


  
<?php
$youDateLine = format_card_datetime_range($row['datetime'], $row['time_taken']);
$youElevation = $units === 'Imperial'
  ? round((float)$row['elevation_gain'] * 3.28084) . 'ft'
  : round((float)$row['elevation_gain']) . 'm';
?>

<div class="you-card"
     data-activity-id="<?= (int)$row['id'] ?>"
     data-activity-type="<?= htmlspecialchars($row['activity_type']) ?>"
     data-date="<?= htmlspecialchars(date('Y-m-d', strtotime($row['datetime']))) ?>"
     onclick="handleYouCardTap(event, this, '<?= $sheetPage ?>?ID=<?= (int)$row['id'] ?>&RandomString=' + randomString());">

  <div class="you-select" aria-hidden="true"></div>

  <div class="you-image"
       style="background-image:url('<?= htmlspecialchars($img) ?>')"></div>

  <div class="you-content">

    <div class="you-title">
      <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>
      <?php if ($row['activity_type'] === 'freewalk'): ?>
        <span style="color:#8f95ad;font-weight:500;"> (Track &amp; Go)</span>
      <?php endif; ?>
    </div>

    <div class="you-date"><?= htmlspecialchars($youDateLine) ?></div>

    <div class="you-stats">
      <div class="you-stat">
        <div class="label">Distance</div>
        <div class="value"><?= htmlspecialchars($dist) ?></div>
      </div>

      <div class="you-stat">
        <div class="label">Elevation Gain</div>
        <div class="value"><?= htmlspecialchars($youElevation) ?></div>
      </div>

      <div class="you-stat">
        <div class="label">Time</div>
        <div class="value"><?= htmlspecialchars(format_duration($row['time_taken'])) ?></div>
      </div>
    </div>

    <?= render_stars($row['rating'] ?? null) ?>

  </div>
</div>  
  
  
  <?php else:

  $rawDist = (float)preg_replace('/[^0-9.]/','',$row['distance_travelled']);
  if ($rawDist < 0.05) continue;

  $dist = $units === 'Imperial'
    ? round($rawDist / 1.60934, 1) . 'mi'
    : round($rawDist, 1) . 'km';

  $elevation = $units === 'Imperial'
    ? round((float)$row['elevation_gain'] * 3.28084) . 'ft'
    : round((float)$row['elevation_gain']) . 'm';

  $routeName = trim((string)$row['title']);
  $title = $routeName !== '' ? $routeName : 'Untitled activity';

  $dateLine = format_card_datetime_range($row['datetime'], $row['time_taken']);

  $img = 'https://app.local-tourist.co.uk/new/images/awaitingheader10.png';
  if (!empty($row['preview_image'])) {
    $img = preg_match('/^https?:\/\//', $row['preview_image'])
      ? $row['preview_image']
      : 'https://app.local-tourist.co.uk/new/' . ltrim($row['preview_image'], '/');
  }

  $sheetPage = $row['activity_type'] === 'route'
    ? 'new-completed-route.php'
    : 'new-completed-freewalk.php';

  $profilePicSrc = social_profile_pic_src($row['profile_pic'] ?: 'images/avatar.jpg');
  $fullName = trim($row['first_name'] . ' ' . $row['last_name']);
  $followersCount = (int)($row['followers_count'] ?? 0);
?>

<div class="social-card"
     onclick="openSheet('<?= $sheetPage ?>?ID=<?= (int)$row['id'] ?>&preview=1&RandomString=' + randomString());">

  <div class="social-shell">

    <div class="social-header"
         onclick="
           event.stopPropagation();
           openSheet('profile.php?ID=<?= (int)$row['user_id'] ?>&RandomString=' + randomString());
         ">
      <div class="social-user">
        <img src="<?= htmlspecialchars($profilePicSrc) ?>" alt="">
        <div>
          <div class="social-name"><?= htmlspecialchars($fullName) ?></div>
          <div class="social-followers">Followers <?= number_format($followersCount) ?></div>
        </div>
      </div>
    </div>

    <div class="social-image"
         style="background-image:url('<?= htmlspecialchars($img) ?>')"></div>

    <div class="social-content">
      <div class="social-title"><?= htmlspecialchars($title) ?></div>

      <div class="social-date"><?= htmlspecialchars($dateLine) ?></div>

      <div class="social-stats">
        <div class="social-stat">
          <div class="label">Distance</div>
          <div class="value"><?= htmlspecialchars($dist) ?></div>
        </div>

        <div class="social-stat">
          <div class="label">Elevation Gain</div>
          <div class="value"><?= htmlspecialchars($elevation) ?></div>
        </div>

        <div class="social-stat">
          <div class="label">Time</div>
          <div class="value"><?= htmlspecialchars(format_duration($row['time_taken'])) ?></div>
        </div>
      </div>

      <?= render_stars($row['rating'] ?? null) ?>
    </div>

  </div>
</div>
  


<?php endif; ?>
<?php endwhile; ?>

  
  <?php if (!$hasActivity): ?>
  <div class="empty-activity">
    <div class="empty-activity-icon">
      <i class="fa-regular fa-map"></i>
    </div>
    <div class="empty-activity-title">
      Nothing to show here...yet
    </div>
    <div class="empty-activity-text">
  <?php if ($tab === 'you'): ?>
    Ready for your first walk?<br>Your completed activity will show here once you get started.
  <?php elseif ($tab === 'following'): ?>
    When people you follow complete activities, their activity will appear here.
  <?php else: ?>
    This is where you’ll be able to discover activity from the wider Go Guide community.
  <?php endif; ?>
</div>
  </div>
<?php endif; ?>

<script>
const searchInput = document.getElementById('searchInput');
const dateToggle  = document.getElementById('dateToggle');

const dateModal       = document.getElementById('dateModal');
const dateFrom        = document.getElementById('dateFrom');
const dateTo          = document.getElementById('dateTo');
const clearDates      = document.getElementById('clearDates');
const applyDates      = document.getElementById('applyDates');
const closeDateModal  = document.getElementById('closeDateModal');
const dateBackdrop    = document.querySelector('.date-modal-backdrop');
const editActivitiesBtn = document.getElementById('editActivitiesBtn');
const activityEditActions = document.getElementById('activityEditActions');
const selectAllActivitiesBtn = document.getElementById('selectAllActivitiesBtn');
const deleteSelectedActivitiesBtn = document.getElementById('deleteSelectedActivitiesBtn');
let activityEditMode = false;
  
function applyFilters() {
  const q = searchInput.value.toLowerCase();
const from = dateFrom.value ? new Date(dateFrom.value + 'T00:00:00') : null;
const to   = dateTo.value ? new Date(dateTo.value + 'T23:59:59') : null;
  
document.querySelectorAll('.you-card').forEach(card => {
    const text = card.textContent.toLowerCase();
    const cardDate = new Date(card.dataset.date);

    let visible = true;

    if (q && !text.includes(q)) visible = false;
    if (from && cardDate < from) visible = false;
    if (to && cardDate > to) visible = false;

    card.style.display = visible ? '' : 'none';
  });
}

function handleYouCardTap(event, card, sheetUrl) {
  if (activityEditMode) {
    if (event) {
      event.preventDefault();
      event.stopPropagation();
    }
    card.classList.toggle('selected');
    updateActivityEditUI();
    return;
  }

  openSheet(sheetUrl);
}

searchInput?.addEventListener('input', applyFilters);
function updateActivityEditUI() {
  const cards = Array.from(document.querySelectorAll('.you-card'));
  const selectedCards = cards.filter(card => card.classList.contains('selected'));

  cards.forEach(card => {
    card.classList.toggle('edit-mode', activityEditMode);
  });

  if (editActivitiesBtn) {
    editActivitiesBtn.innerHTML = activityEditMode
      ? 'Done'
      : '<i class="fa-regular fa-pen"></i>';
  }

  if (activityEditActions) {
    activityEditActions.classList.toggle('show', activityEditMode);
  }

  if (selectAllActivitiesBtn) {
    selectAllActivitiesBtn.textContent = selectedCards.length === cards.length && cards.length > 0
      ? 'Deselect All'
      : 'Select All';
  }
}

function setAllActivitySelections(selected) {
  document.querySelectorAll('.you-card').forEach(card => {
    card.classList.toggle('selected', selected);
  });
  updateActivityEditUI();
}

function getSelectedActivities() {
  return Array.from(document.querySelectorAll('.you-card.selected')).map(card => ({
    id: card.dataset.activityId,
    type: card.dataset.activityType
  }));
}

editActivitiesBtn?.addEventListener('click', () => {
  activityEditMode = !activityEditMode;
  if (!activityEditMode) {
    setAllActivitySelections(false);
  } else {
    updateActivityEditUI();
  }
});

selectAllActivitiesBtn?.addEventListener('click', () => {
  const cards = Array.from(document.querySelectorAll('.you-card'));
  const selectedCount = cards.filter(card => card.classList.contains('selected')).length;
  setAllActivitySelections(!(selectedCount === cards.length && cards.length > 0));
});

deleteSelectedActivitiesBtn?.addEventListener('click', () => {
  const items = getSelectedActivities();
  if (!items.length) {
    alert('Please select at least one activity.');
    return;
  }

  if (!confirm(`Delete ${items.length} selected activity${items.length === 1 ? '' : 'ies'}? This cannot be undone.`)) {
    return;
  }

  const params = new URLSearchParams();
  params.append('user_id', <?= (int)$user_logged_in ?>);
  items.forEach(item => {
    params.append('activities[]', `${item.type}:${item.id}`);
  });

  fetch('api/delete_activity_bulk.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: params.toString()
  })
  .then(r => r.text())
  .then(txt => {
    if (txt.trim() === 'success') {
      items.forEach(item => {
        const card = document.querySelector(`.you-card[data-activity-id="${item.id}"][data-activity-type="${item.type}"]`);
        if (card) {
          card.style.transition = 'opacity .25s ease, transform .25s ease';
          card.style.opacity = '0';
          card.style.transform = 'scale(.98)';
          setTimeout(() => card.remove(), 260);
        }
      });
      activityEditMode = false;
      updateActivityEditUI();
    } else {
      alert('Failed to delete the selected items. Please try again.');
    }
  })
  .catch(() => {
    alert('An error occurred while deleting.');
  });
});

document.addEventListener('click', (e) => {
  const card = e.target.closest?.('.you-card');
  if (!activityEditMode || !card) return;
  if (e.target.closest('.you-select')) {
    card.classList.toggle('selected');
    updateActivityEditUI();
    e.preventDefault();
    e.stopPropagation();
  }
}, true);

updateActivityEditUI();
dateFrom?.addEventListener('change', applyFilters);
dateTo?.addEventListener('change', applyFilters);

function openDateModal() {
  if (!dateModal) return;
  dateModal.classList.add('show');
  document.body.classList.add('sheet-lock');
}

function closeDateFilterModal() {
  if (!dateModal) return;
  dateModal.classList.remove('show');
  document.body.classList.remove('sheet-lock');
}

dateToggle?.addEventListener('click', openDateModal);
closeDateModal?.addEventListener('click', closeDateFilterModal);
dateBackdrop?.addEventListener('click', closeDateFilterModal);

applyDates?.addEventListener('click', () => {
  applyFilters();
  closeDateFilterModal();
});

clearDates?.addEventListener('click', () => {
  dateFrom.value = '';
  dateTo.value = '';
  applyFilters();
  closeDateFilterModal();
});

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape' && dateModal?.classList.contains('show')) {
    closeDateFilterModal();
  }
});  
</script>

  

</body>
</html>
<script>
function confirmDeleteActivity(userId, activityId, routeToken, kind, btn) {
  if (!confirm("Are you sure you want to delete this activity? This cannot be undone.")) {
    return;
  }

  const card = btn.closest('.activity-card');

  fetch('delete_completed_route_ajax.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body:
      'user_id='      + encodeURIComponent(userId) +
      '&activity_id=' + encodeURIComponent(activityId) +
      '&route_token=' + encodeURIComponent(routeToken || '') +
      '&kind='        + encodeURIComponent(kind || '')
  })
  .then(r => r.text())
  .then(txt => {
    if (txt.trim() === 'success') {
      card.style.transition = 'opacity .4s ease';
      card.style.opacity = '0';
      setTimeout(() => card.remove(), 400);
    } else {
      alert("Failed to delete this item. Please try again.");
    }
  })
  .catch(() => {
    alert("An error occurred while deleting.");
  });
}
</script>




<style>
  body.sheet-lock { overflow:hidden; }

#sheetStack {
  position:fixed;
  inset:0;
  pointer-events:none;
  z-index:999999;
}

.sheet-backdrop {
  position:absolute;
  inset:0;
  background:rgba(0,0,0,.4);
  opacity:0;
  transition:opacity .3s ease;
  pointer-events:auto;
}

.sheet-backdrop.show { opacity:1; }

.sheet {
  position:fixed;
  inset:0;
  background:#fff;
  pointer-events:auto;
}

.sheet.from-bottom {
  transform:translateY(100%);
  opacity:0;
  transition:
    transform .65s cubic-bezier(.16,1,.3,1),
    opacity .45s ease;
}

.sheet.from-bottom.open-bottom {
  transform:translateY(0);
  opacity:1;
}


/* Close button */
.sheet-close {
  position: fixed;
  top: 50px;
  left: 16px;
  width: 44px;
  height: 44px;
  border-radius: 50%;
  background: #fff;
  border: none;

  display: flex;
  align-items: center;
  justify-content: center;

  font-size: 20px;
  color: #000;
  cursor: pointer;

  box-shadow: 0 4px 12px rgba(0,0,0,.2);
  z-index: 1000000;
}

.sheet-close{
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
    margin-top:10px;
}
.profile-actions {
  display: flex;
  gap: 18px;
  font-size: 18px;
  color: #111;
}

.bell-icon {
  position: relative;
  cursor: pointer;
}

.bell-badge {
  position: absolute;
  top: -16px;
  right: -8px;

  width: 22px;
  height: 22px;

  background: #ff3b30;
  color: #fff;

  font-size: 11px;
  font-weight: 700;

  border-radius: 50%;

  display: flex;
  align-items: center;
  justify-content: center;

  box-shadow: 0 0 0 2px #fff;
  pointer-events: none;
}
/* === NEW FOLLOWING / COMMUNITY CARD === */

.social-card {
  background:transparent;
  cursor:pointer;
  margin-bottom:60px;
}
    
    .social-header {
  padding:16px;
}

.social-image {
  height:200px;
  background-size:cover;
  background-position:center;
  border-radius:12px;
  margin:0 16px;
  position:relative;
  margin-left:0px;
}
  
.you-image {
  height:200px;
  background-size:cover;
  background-position:center;
  border-radius:12px;
  margin:0 16px;
  position:relative;
  margin-left:0px;
}  

.social-content {
  padding:20px 16px 0 16px;
}


.social-user {
  display:flex;
  align-items:center;
  gap:12px;
}

.social-user img {
  width:44px;
  height:44px;
  border-radius:50%;
  object-fit:cover;
}

.social-name {
  font-weight:700;
  font-size:16px;
}

.social-date {
  font-size:13px;
  color:#777;
}


.recap-pill {
  position:absolute;
  top:16px;
  right:16px;
  background:#fff;
  padding:10px 18px;
  border-radius:999px;
  font-weight:600;
  font-size:14px;
  display:flex;
  gap:8px;
  align-items:center;
}



.social-title {
  font-size:16px;
  font-weight:800;
  margin-bottom:8px;
}

.social-route {
  font-size:15px;
  color:#666;
  margin-bottom:20px;
}

.social-stats {
  display:flex;
  justify-content:space-between;
  align-items:center;
  margin-bottom:18px;
}

.social-stats .label {
  font-size:12px;
  color:#888;
}

.social-stats .value {
  font-weight:700;
  margin-top:2px;
}

.download-icon {
  width:40px;
  height:40px;
  border-radius:50%;
  border:2px solid #111;
  display:flex;
  align-items:center;
  justify-content:center;
}

.social-stars {
  display:flex;
  gap:2px;
  font-size:13px;
}    
    /* === YOU TAB CARD === */

.you-card {
  background:transparent;
  margin-bottom:36px;
  cursor:pointer;
}



.you-content {
  padding: 22px 6px 0 6px;
}

.you-title {
  font-size:16px;
  font-weight:800;
  margin-bottom:8px;
}

.you-stats {
  display:flex;
  justify-content:space-between;
  align-items:center;
  margin-bottom:18px;
}

.you-stats .label {
  font-size: 14px;
  line-height: 1.2;
  color: #8f95ad;
  font-weight: 500;
  margin-bottom: 10px;
}

.you-stats .value {
  font-weight:700;
  margin-top:2px;
}
.you-route {
  margin-bottom:18px;
  font-size:14px;
}
.empty-activity {
  background: #fff;
  border-radius: 18px;
  padding: 32px 20px;
  text-align: center;
  margin: 24px 16px;
  box-shadow: 0 6px 18px rgba(0,0,0,.06);
}

.empty-activity-icon {
  width: 64px;
  height: 64px;
  border-radius: 50%;
  background: #f5f5f5;
  margin: 0 auto 16px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 24px;
  color: #111;
}

.empty-activity-title {
  font-size: 18px;
  font-weight: 800;
  margin-bottom: 8px;
}

.empty-activity-text {
  font-size: 14px;
  color: #777;
  line-height: 1.5;
}
  .trackgo-badge {
  display: inline-flex;
  align-items: center;
  padding: 7px;
  border-radius: 999px;
  background: #ec5e1e;
  color: #fff;
  font-size: 12px;
  font-weight: 700;
  border: 1px solid #e2e2e2;
  margin-top:-10px;
}
/* === FOLLOWING / COMMUNITY CARD - EXACT STYLE === */

.feed {
  padding: 20px 18px 90px;
  max-width: 720px;
  margin: auto;
}

.social-card {
  cursor: pointer;
}

.social-shell {
  border-radius: 34px;
}

.social-header {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 6px 6px 18px 6px;
}

.social-user {
  display: flex;
  align-items: center;
  gap: 14px;
}

.social-user img {
  width: 62px;
  height: 62px;
  border-radius: 50%;
  object-fit: cover;
  flex-shrink: 0;
}

.social-name {
  font-size: 20px;
  line-height: 1.1;
  font-weight: bold;
  color: #0c0c0c;
  letter-spacing: -0.02em;
}

.social-followers {
  margin-top: 6px;
  font-size: 12px;
  line-height: 1.2;
  font-weight: 600;
  color: #8f95ad;
}

.social-image {
  width: 100%;
  aspect-ratio: 1.42 / 1;
  background-size: cover;
  background-position: center;
  border-radius: 20px;
  overflow: hidden;
}

.social-content {
  padding: 22px 6px 0 6px;
}


.social-date {
  font-size: 13px;
  line-height: 1.35;
  color: #8f95ad;
  font-weight: normal;
  margin-bottom: 18px;
}

.social-stats {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 14px;
  align-items: start;
}

.social-stat .label {
  font-size: 14px;
  line-height: 1.2;
  color: #8f95ad;
  font-weight: 500;
  margin-bottom: 10px;
}

.social-stat .value {
  font-size: 13px;
  line-height: 1.1;
  font-weight: 500;
  color: #0c0c0c;
  letter-spacing: -0.02em;
}

.social-stars {
  display: flex;
  gap: 3px;
  margin-top: 16px;
  font-size: 13px;
}

@media (max-width: 480px) {
  .feed {
    padding: 18px 12px 90px;
  }

  .social-user img {
    width: 56px;
    height: 56px;
  }

  .social-name {
    font-size: 18px;
  }


  .social-stat .label {
    font-size: 13px;
  }
}  
  
/* === YOU CARD === */

.you-card {
  background: transparent;
  margin-bottom: 60px;
  cursor: pointer;
}

.you-image {
  width: 100%;
  aspect-ratio: 1.42 / 1;
  background-size: cover;
  background-position: center;
  border-radius: 20px;
  overflow: hidden;
  position: relative;
  margin: 0;
}

.you-content {
  padding: 22px 6px 0 6px;
}

.you-title {
  font-size: 16px;
  font-weight: 800;
  color: #0c0c0c;
  letter-spacing: -0.02em;
  line-height: 1.2;
  margin-bottom: 10px;
}

.you-date {
  font-size: 13px;
  line-height: 1.35;
  color: #8f95ad;
  font-weight: 400;
  margin-bottom: 18px;
}

.you-stats {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 14px;
  align-items: start;
  margin-bottom: 0;
}

.you-stat .label {
  font-size: 14px;
  line-height: 1.2;
  color: #8f95ad;
  font-weight: 500;
  margin-bottom: 10px;
}

.you-stat .value {
  font-size: 13px;
  line-height: 1.1;
  font-weight: 500;
  color: #0c0c0c;
  letter-spacing: -0.02em;
}

.you-route {
  margin-bottom: 12px;
  font-size: 13px;
  color: #8f95ad;
}

.you-route a {
  color: #8f95ad !important;
  text-decoration: none;
}

.you-route a:active,
.you-route a:focus,
.you-route a:hover {
  color: #8f95ad !important;
  text-decoration: none;
}

@media (max-width: 480px) {
  .you-title {
    font-size: 16px;
  }

  .you-stat .label {
    font-size: 13px;
  }

  .you-stat .value {
    font-size: 13px;
  }
}  
</style>
<div id="sheetStack"></div>

  
  
<script>
function randomString(len = 20) {
  const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
  let out = '';
  for (let i = 0; i < len; i++) {
    out += chars.charAt(Math.floor(Math.random() * chars.length));
  }
  return out;
}
</script>

<script>
function appNav(action) {
  if (
    window.webkit &&
    window.webkit.messageHandlers &&
    window.webkit.messageHandlers.appNavigation
  ) {
    window.webkit.messageHandlers.appNavigation.postMessage({
      action: action
    });
  }
}
</script>
  
  
<script>
(function () {
  window.OPEN_SHEET_CONFIG = {
    firstDirection: "bottom",
    nestedDirection: "bottom",
    hideTabBar: true,
    topBackdropOnly: true,
    blurActive: true,
    closeIconColor: "black"
  };
})();
</script>
<script src="assets/js/functions/open-sheet.js"></script>
<script>
window.addEventListener("message", function (event) {
  const d = event.data;
  if (!d || !d.type) return;

  const topEntry = window.GoGuideSheets?.getTopEntry();
  if (!topEntry) return;

  const closeBtn = topEntry.sheet.querySelector(".sheet-close");
  if (!closeBtn) return;

  if (d.type === "hide-sheet-close") {
    closeBtn.style.display = "none";
  }

  if (d.type === "show-sheet-close") {
    closeBtn.style.display = "flex";
  }
});
</script>
    
    <script>

(function () {
  const params = new URLSearchParams(window.location.search);
  const sheet = params.get("Sheet");
  const activityId = params.get("ID");

  if (sheet) {
    setTimeout(() => {
      openSheet(sheet);
    }, 300);
    return;
  }

  if (activityId) {
    setTimeout(() => {
      openSheet('new-completed-route.php?ID=' + encodeURIComponent(activityId) + '&RandomString=' + randomString());
    }, 300);
  }
})();
</script>
    
</div>
<?php include('Footer.php'); ?>
<script>
document.getElementById("startRouteButton").addEventListener("click", function () {
  const debug = document.getElementById("debug");

  const payload = {
    routeId: "<?= $ID ?>",
    userId: "<?= $user_logged_in ?>",
    isPremium: <?= $premium ? 'true' : 'false' ?>,
    unitSystem: unitSystem
  };

  if (window.webkit && window.webkit.messageHandlers && window.webkit.messageHandlers.openRoute) {
    debug.textContent = "✅ Sending to Swift";
    window.webkit.messageHandlers.openRoute.postMessage(payload);
  } else {
    debug.textContent = "❌ Bridge not available for route ID <?= $ID ?>";
  }
});
</script>
</div>
</body>
</html>
