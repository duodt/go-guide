<?php 
require_once __DIR__ . '/includes/config.php';

//ini_set('display_errors', 1); ini_set('display_startup_errors', 1); error_reporting(E_ALL);
ob_start();
header('Content-Type: text/html; charset=utf-8');

$Rand = bin2hex(random_bytes(10)); // 20 chars


$ActivityID = (int)($_GET['ID'] ?? 0);
$showBackButton = isset($_GET['options']) && $_GET['options'] == 1;

/* =========================
   DB CONNECT
========================= */
$db = goguide_db();
if ($db->connect_error) die("DB error");
$db->set_charset("utf8mb4");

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
$premium = (int)$user['premium'];
$units   = $user['units'] ?? 'Metric';



/* =========================
   DELETE ACTIVITY
========================= */
if (isset($_POST['delete_activity'])) {

    $deleteId = (int)$_POST['delete_activity'];

    // Make sure user owns this activity
    $stmt = $db->prepare("
        DELETE FROM user_route_activity
        WHERE id = ?
        AND user_id = ?
        LIMIT 1
    ");

    $stmt->bind_param("ii", $deleteId, $user_logged_in);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        echo "success";
    } else {
        echo "not_found";
    }

    exit;
}


/* =========================
   ACTIVITY (SOURCE OF TRUTH)
========================= */
$stmt = $db->prepare("
  SELECT *
  FROM user_route_activity
  WHERE id = ?
  LIMIT 1
");
$stmt->bind_param("i", $ActivityID);
$stmt->execute();
$actRes = $stmt->get_result();
$activity = $actRes->fetch_assoc();

if (!$activity) {
  http_response_code(404);
  ?>
  <!DOCTYPE html>
  <html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
    <title>Activity not found</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
      :root{
        --bg:#f6f7fb;
        --card:#ffffff;
        --text:#111827;
        --muted:#6b7280;
        --accent:#ed5f1e;
        --accent-soft:#fff3ec;
        --border:#eceef3;
        --shadow:0 12px 30px rgba(16,24,40,.08);
      }

      *{box-sizing:border-box}

      body{
        margin:0;
        min-height:100vh;
        display:flex;
        align-items:center;
        justify-content:center;
        padding:24px;
        font-family:'Inter',sans-serif;
        background:
          radial-gradient(circle at top left, #fff4ee 0, transparent 35%),
          radial-gradient(circle at bottom right, #fff7f2 0, transparent 30%),
          var(--bg);
        color:var(--text);
      }

      .empty-wrap{
        width:100%;
        max-width:420px;
      }

      .empty-card{
        background:var(--card);
        border:1px solid var(--border);
        border-radius:24px;
        box-shadow:var(--shadow);
        padding:28px 22px;
        text-align:center;
      }

      .empty-icon{
        width:72px;
        height:72px;
        margin:0 auto 18px;
        border-radius:20px;
        display:flex;
        align-items:center;
        justify-content:center;
        background:linear-gradient(180deg, #fff7f2 0%, #ffe8dd 100%);
        color:var(--accent);
        font-size:34px;
        font-weight:800;
      }

      .empty-title{
        margin:0 0 8px;
        font-size:24px;
        line-height:1.15;
        font-weight:800;
        letter-spacing:-0.02em;
      }

      .empty-copy{
        margin:0 auto;
        max-width:300px;
        color:var(--muted);
        font-size:15px;
        line-height:1.55;
      }

      .empty-actions{
        display:flex;
        gap:10px;
        margin-top:22px;
      }

      .btn{
        appearance:none;
        border:none;
        border-radius:14px;
        padding:14px 16px;
        font:inherit;
        font-weight:700;
        cursor:pointer;
        text-decoration:none;
        display:inline-flex;
        align-items:center;
        justify-content:center;
        flex:1;
        transition:transform .15s ease, box-shadow .15s ease, background .15s ease;
      }

      .btn:active{
        transform:scale(.98);
      }

      .btn-primary{
        background:var(--accent);
        color:#fff;
        box-shadow:0 8px 18px rgba(237,95,30,.22);
      }

      .btn-secondary{
        background:var(--accent-soft);
        color:var(--accent);
        border:1px solid #ffd8c6;
      }

      .empty-foot{
        margin-top:14px;
        font-size:13px;
        color:#9aa1ad;
      }
    </style>
  </head>
  <body>
    <div class="empty-wrap">
      <div class="empty-card">
        <div class="empty-icon">!</div>
        <h1 class="empty-title">Activity not found</h1>
        <p class="empty-copy">
          This activity may have been deleted, is no longer available, or the link is invalid.
        </p>
      </div>
    </div>
  </body>
  </html>
  <?php
  exit;
}

$route_id    = (int)$activity['route_id'];
$route_token = $activity['route_token'];


$activityDistance = trim($activity['distance_travelled'] ?? '');
$activityElevation = trim($activity['elevation_gain'] ?? '');
$activityTime = trim($activity['time_taken'] ?? '');
$pausedSeconds = (int)($activity['paused_seconds'] ?? 0);
$pausedText = formatPausedDuration($pausedSeconds);

$isOwner = ($user_logged_in === (int)$activity['user_id']);


$logPeaks = (string)($activity['peaks_covered'] ?? '');

preg_match_all('/\b[1-9]\d*\b/', $logPeaks, $matches);
$wainwrightCount = count($matches[0]);

$distanceKm = (float)($activity['distance_travelled'] ?? 0);
$timeTaken  = trim($activity['time_taken'] ?? '');

$avgSpeed = null;

if ($distanceKm > 0 && $timeTaken !== '') {
  $parts = array_map('intval', explode(':', $timeTaken));

  if (count($parts) === 3) {
    [$h, $m, $s] = $parts;
  } elseif (count($parts) === 2) {
    [$m, $s] = $parts;
    $h = 0;
  } else {
    $h = $m = $s = 0;
  }

  $totalSeconds = ($h * 3600) + ($m * 60) + $s;

  if ($totalSeconds > 0) {
    $avgSpeed = $distanceKm / ($totalSeconds / 3600);
  }
}

/* =========================
   ACTIVITY META (HEADER)
========================= */
$activityMetaRes = mysqli_query($db, "
  SELECT 
    ura.*,
    u.first_name,
    u.last_name,
    upp.file_url AS profile_pic
  FROM user_route_activity ura
  JOIN users u ON u.id = ura.user_id
  LEFT JOIN user_profile_pics upp 
    ON upp.user_id = ura.user_id
   AND upp.approved = 1
   AND (upp.image_deleted IS NULL OR upp.image_deleted = 0)
  WHERE ura.id = '$ActivityID'
  ORDER BY upp.timestamp DESC
  LIMIT 1
");

$activityMeta = mysqli_fetch_assoc($activityMetaRes);

$firstName = trim($activityMeta['first_name'] ?? '');
$lastName  = trim($activityMeta['last_name'] ?? '');

$fullName = trim($firstName . ' ' . $lastName);


$visibility = $activityMeta['visibility'] ?? 'Public';
$WrightsCovered = $activityMeta['peaks_covered'];
$profilePic = $activityMeta['profile_pic']
  ? absImg($activityMeta['profile_pic'])
  : 'https://local-tourist.co.uk/app2/assets/images/avatar/avatar.jpg';

$startTime = $activityMeta['start_time']
  ? new DateTime($activityMeta['start_time'])
  : null;

$endTime = $activityMeta['end_time']
  ? new DateTime($activityMeta['end_time'])
  : null;


  $visibilityIcon = 'fa-users';
$visibilityLabel = 'Everyone';

switch ($visibility) {
  case 'Only Me':
    $visibilityIcon  = 'fa-lock';
    $visibilityLabel = 'Only Me';
    break;

  case 'Followers':
    $visibilityIcon  = 'fa-user-group';
    $visibilityLabel = 'Followers';
    break;

  default:
    $visibilityIcon  = 'fa-users';
    $visibilityLabel = 'Public';
}


/* =========================
   ROUTE (LABEL / PREVIEW ONLY)
========================= */
$routeRes = mysqli_query($db, "
  SELECT r.name, r.preview_image, r.deleted
  FROM routes r
  WHERE r.id = '$route_id'
");
$route = mysqli_fetch_assoc($routeRes);

$routeDeleted = (int)($route['deleted'] ?? 0);

$walk_name     = $route['name'] ?? 'Walk';
$preview_image = $route['preview_image'] ?? '';
$fallbackImage = 'https://app.local-tourist.co.uk/new/images/placeholderImage3.png';

/* =========================
   IMAGE HELPERS
========================= */
function absImg($p) {
  if (!$p) return '';
  return preg_match('/^https?:\/\//', $p)
    ? $p
    : "https://app.local-tourist.co.uk/new/" . ltrim($p, '/');
}

function isRealImageFile($urlOrPath) {
  if (!$urlOrPath) return false;
  $path = parse_url($urlOrPath, PHP_URL_PATH) ?: $urlOrPath;
  $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
  return in_array($ext, ['jpg','jpeg','png','webp','gif']);
}

/**
 * Build a dedupe key that won't collide like basename() does.
 * This fixes “only 2 images show” when reduced filenames repeat.
 */
function imgKey($full, $thumb='') {
  return sha1($full . '|' . $thumb);
}

/* =========================
   BUILD IMAGE SET (OWNER ONLY)
   - Only images from THIS activity (route_token)
   - Only if viewer is owner
   - If none → show AddPhotos.png
========================= */

$allImages = [];

if ($isOwner) {

  $stmt = $db->prepare("
    SELECT reduced_image, image_file
    FROM route_pics
    WHERE route_token = ?
      AND approved = 1
      AND (image_deleted IS NULL OR image_deleted = 0)
    ORDER BY timestamp DESC
  ");
  $stmt->bind_param("s", $route_token);
  $stmt->execute();
  $res = $stmt->get_result();

  while ($row = $res->fetch_assoc()) {

    $full = absImg($row['reduced_image'] ?: $row['image_file']);

    if (!$full || !isRealImageFile($full)) continue;

    $allImages[] = [
      'full'  => $full,
      'thumb' => $full
    ];
  }
}

/* =========================
   FALLBACK
========================= */



/* ---- review images (ONLY this user) ---- */
$reviews = mysqli_query($db, "
  SELECT wrri.file_path, wrri.thumbnail_path, wrri.reduced_image
  FROM walking_route_rating_images wrri
  JOIN walking_route_ratings wrr ON wrri.rating_id = wrr.id
  WHERE wrr.route_id = '$route_id'
    AND wrr.user_id = '$activity[user_id]'
    AND wrri.approved = 1
    AND (wrri.media_deleted IS NULL OR wrri.media_deleted = '')
  ORDER BY wrri.uploaded_at DESC
");

while ($row = mysqli_fetch_assoc($reviews)) {

  $full = absImg($row['reduced_image'] ?: $row['file_path']);
  if (!$full || !isRealImageFile($full)) continue;

  $thumb = absImg($row['thumbnail_path']);
  if ($thumb && !isRealImageFile($thumb)) $thumb = '';

  $allImages[] = [
    'full'  => $full,
    'thumb' => $thumb ?: $full
  ];
}


if (empty($allImages)) {

  if ($isOwner) {
    // Owner sees Add Photos button
    $allImages[] = [
     'full'  => 'https://app.local-tourist.co.uk/staging/AddPhotosHR.png',
'thumb' => 'https://app.local-tourist.co.uk/staging/AddPhotosHR.png',
      'is_add_button' => true
    ];
  } else {
    // Other users see neutral default image
    $allImages[] = [
      'full'  => 'https://app.local-tourist.co.uk/staging/NoImagesYetHR.png',
      'thumb' => 'https://app.local-tourist.co.uk/staging/NoImagesYetHR.png'
    ];
  }

}


/* =========================
   VIEW LOG
========================= */
mysqli_query($db, "
  INSERT INTO user_activity (user_id, activity_type, module, subject_id)
  VALUES ('$user_logged_in', 'Activity View', 'Activity', '$ActivityID')
");


$activityDateLine = '';

if ($startTime && $endTime) {
  $activityDateLine =
    $startTime->format('D jS M Y') .
    ' · ' .
    $startTime->format('H:i') .
    ' - ' .
    $endTime->format('H:i');
}
function displayOrDash($val, $suffix = '') {
  if ($val === null || $val === '' || $val === '0' || $val === '0.0') {
    return '-';
  }
  return htmlspecialchars($val) . $suffix;
}

function formatPace($distanceKm, $timeTaken) {
  if ($distanceKm <= 0 || !$timeTaken) return '-';

  $parts = array_map('intval', explode(':', $timeTaken));

  if (count($parts) === 3) {
    [$h, $m, $s] = $parts;
  } elseif (count($parts) === 2) {
    [$m, $s] = $parts;
    $h = 0;
  } else {
    return '-';
  }

  $totalSeconds = ($h * 3600) + ($m * 60) + $s;
  if ($totalSeconds <= 0) return '-';

  $secondsPerKm = $totalSeconds / $distanceKm;

  $paceMin = floor($secondsPerKm / 60);
  $paceSec = round($secondsPerKm % 60);

  // handle 59.6 → 60 rollover
  if ($paceSec === 60) {
    $paceMin++;
    $paceSec = 0;
  }

  return sprintf('%d:%02d', $paceMin, $paceSec);
}



function formatPausedDuration($seconds): string {
  $seconds = (int)$seconds;

  if ($seconds <= 0) {
    return '';
  }

  if ($seconds < 60) {
    return $seconds . ' second' . ($seconds === 1 ? '' : 's');
  }

  $minutes = floor($seconds / 60);
  $remainingSeconds = $seconds % 60;

  if ($remainingSeconds === 0) {
    return $minutes . ' minute' . ($minutes === 1 ? '' : 's');
  }

  return $minutes . ' minute' . ($minutes === 1 ? '' : 's') . ' ' .
         $remainingSeconds . ' second' . ($remainingSeconds === 1 ? '' : 's');
}


$peaksCoveredRaw = (string)($activityMeta['peaks_covered'] ?? '');

// extract valid peak IDs (ignore 0, junk, empty)
preg_match_all('/\b[1-9]\d*\b/', $peaksCoveredRaw, $m);
$activityPeakIds = array_unique($m[0]);

$activityHasWainwrights = count($activityPeakIds) > 0;


$TOTAL_WAINWRIGHTS = 214;

// fetch all completed peaks for this user (routes + manual)
$stmt = $db->prepare("
  SELECT peaks_covered
  FROM user_route_activity
  WHERE user_id = ?
");
$stmt->bind_param('i', $user_logged_in);
$stmt->execute();
$res = $stmt->get_result();

$completedPeaks = [];

while ($row = $res->fetch_assoc()) {
  if (!$row['peaks_covered']) continue;
  preg_match_all('/\b[1-9]\d*\b/', $row['peaks_covered'], $mm);
  $completedPeaks = array_merge($completedPeaks, $mm[0]);
}

// manual peaks
$stmt = $db->prepare("
  SELECT peak_id FROM manual_peaks
  WHERE user_id = ? AND enabled = 1
");
$stmt->bind_param('i', $user_logged_in);
$stmt->execute();
$res = $stmt->get_result();

while ($r = $res->fetch_assoc()) {
  $completedPeaks[] = $r['peak_id'];
}

$completedPeaks = array_unique($completedPeaks);
$completedCount = count($completedPeaks);


$radius = 30; // ⬅️ bigger circle
$circumference = 2 * pi() * $radius;
$offset = $circumference - ($completedCount / $TOTAL_WAINWRIGHTS) * $circumference;



?>




<script>
  const unitSystem = '<?= $units ?>'; // will be 'Metric' or 'Imperial'
</script>
<!DOCTYPE html>
<html lang="en">
<head>
	<!-- Meta -->
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, minimum-scale=1, minimal-ui, viewport-fit=cover">

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <!-- Favicons Icon -->
	<link rel="shortcut icon" type="image/x-icon" href="assets/images/favicon.png" />
    
    <!-- Title -->
	<title>Route</title>
	
	<!-- PWA Version -->
	<link rel="manifest" href="manifest.json">
    
    <!-- Stylesheets -->
	<link rel="stylesheet" href="assets/vendor/bootstrap-touchspin/dist/jquery.bootstrap-touchspin.min.css">
    <link rel="stylesheet" href="assets/vendor/swiper/swiper-bundle.min.css">
    <link rel="stylesheet" type="text/css" href="assets/css/style.css?v=1.1">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css" />
<script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js"></script>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@100;300;400;700;900&family=Roboto+Slab:wght@100;300;500;600;800&display=swap" rel="stylesheet">
<script src="https://kit.fontawesome.com/92727ac460.js" crossorigin="anonymous"></script>
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
    
</head>   
<body class="bg-white">
<div class="page-wraper"> 
    
   
   
   <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Inter', sans-serif;
    }

    body {
      background: #f5f5f5;
      color: #000;
        padding-bottom: 80px;
    }
      
      .page-wraper {
  overflow: visible !important;
}

    .container {
      width: 100%;
      max-width: 430px;
      margin: 0 auto;
      background: #fff;
      overflow: hidden;
    }

    .image-section {
      position: relative;
      height: 300px;
      background: url('https://images.unsplash.com/photo-1528763380143-65b3a2ba2c7a?ixlib=rb-4.0.3&auto=format&fit=crop&w=900&q=80') center/cover no-repeat;
      border-bottom: 1px solid #ddd;
    }

    .image-section .btn {
      position: absolute;
      top: 16px;
      background: white;
      border-radius: 999px;
      padding: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: bold;
      border: none;
      cursor: pointer;
    }

    .image-section .btn.back {
      left: 16px;
    }

    .image-section .btn.settings {
      right: 16px;
    }

    .image-section .dots {
      position: absolute;
      bottom: 10px;
      left: 50%;
      transform: translateX(-50%);
      display: flex;
      gap: 6px;
    }

    .image-section .dots span {
      width: 6px;
      height: 6px;
      background: #fff;
      opacity: 0.7;
      border-radius: 999px;
    }

    .image-section .dots span.active {
      width: 8px;
      height: 8px;
      background: #fff;
      opacity: 1;
    }

   

    .tabs div {
      flex: 1;
      text-align: center;
      padding: 12px 4px;
      cursor: pointer;
      font-weight: 500;
      color: #333;
    }

    .tabs div.active {
      border-bottom: 2px solid #ff6724;
      color: #ff6724;
    }


    .title {
      font-size: 20px;
      font-weight: 700;
      margin-bottom: 4px;
    }

    .location {
      font-size: 14px;
      color: #999;
      margin-bottom: 16px;
    }

    .info-grid {
      display: grid;
      grid-template-columns: 1fr 1fr 1fr;
      gap: 10px;
      font-size: 13px;
      margin-bottom: 20px;
        row-gap: 24px; 
    }

    .info-grid div strong {
      display: block;
      font-size: 15px;
      margin-bottom: 2px;
    }

    .buttons {
      justify-content: space-between;
      padding: 0 16px 16px;
      gap: 10px;
    }

    .btn-download {
      width:49%;
      background: #ed5f1e;
      color: #fff;
      padding: 14px;
      font-weight: 600;
      border: none;
      border-radius: 12px;
      font-size: 14px;
        border:1px solid #ed5f1e;
    }

    .btn-open {
      flex: 1;
      background: #fff;
      color: #000;
      padding: 14px;
      font-weight: 600;
      border: 1px solid #000;
      border-radius: 12px;
      font-size: 14px;
    }
      .image-slider {
  height:200;
  position: relative;
  overflow: hidden;
  display: flex;
  scroll-snap-type: x mandatory;
  overflow-x: auto;
  border-bottom: 1px solid #ddd;

}

.image-slider::-webkit-scrollbar {
  display: none;
}

.slide {
  min-width: 100%;
  height: 100%;
  background-size: cover;
  background-position: center;
  scroll-snap-align: start;
  flex-shrink: 0;
}
.dots {
  position: absolute;
  bottom: 10px;
  left: 50%;
  transform: translateX(-50%);
  display: flex;
  gap: 6px;
  z-index: 10;
}

.dots span {
  width: 6px;
  height: 6px;
  background: #fff;
  opacity: 0.5;
  border-radius: 50%;
  transition: all 0.2s ease;
}

.dots span.active {
  width: 8px;
  height: 8px;
  opacity: 1;
}


.swiper-slide {
  position: relative;
}

.swiper-overlay {
  position: absolute;
  inset: 0;
  display: flex;
  justify-content: center;
  align-items: center;
}

.all-photos-btn {
  background: rgba(255, 255, 255, 0.2);
  color: #fff;
  font-weight: bold;
  padding: 10px 20px;
  border: 2px solid #fff;
  border-radius: 999px;
  font-size: 14px;
}
.swiper {
  width: 100vw;
  height: 370px;
    z-index: 1;
}

.swiper-slide img {
    width: 100%;
    height:300px;
    object-fit: cover;
    min-height: 280px;
}



.swiper-overlay {
  position: absolute;
  inset: 0;
  display: flex;
  justify-content: center;
  align-items: center;
}

.all-photos-btn {
  background: rgba(255, 255, 255, 0.2);
  color: #fff;
  font-weight: bold;
  padding: 10px 20px;
  border: 2px solid #fff;
  border-radius: 999px;
  font-size: 14px;
  backdrop-filter: blur(4px);
}
.tabs-container {
  position: sticky;
  top: 0;
  z-index: 100;
  background: #fff;
  border-bottom: 1px solid #eee;
}


.tabs {
  display: flex;
  gap: 14px;
  padding: 0 16px;
  white-space: nowrap;
    overflow: scroll;
}

.tab-link {
  text-decoration: none;
  color: inherit;
  flex-shrink: 0;
}

.tab {
  padding: 14px 0;
  font-size: 15px;
  font-weight: 500;
  border-bottom: 2px solid transparent;
}

.tab.active {
  color: #ed5f1e;
  border-bottom: 2px solid #ed5f1e;
}

.section-divider {
  height: 1px;
  background-color: #eee;
  margin: 20px 0;
  margin-left: -16px;
  margin-right: -16px;
}
.footer-buttons {
  position: fixed;
  bottom: 0;
  left: 0;
  width: 100%;
  background: #fff;
  padding: 12px 16px;
  gap: 10px;
  justify-content: space-between;
  border-top: 1px solid #ddd;
  box-shadow: 0 -2px 8px rgba(0,0,0,0.05);
  z-index: 999;
}

.btn-download, .btn-open {
  flex: 1;
  font-size: 14px;
  font-weight: 600;
  padding: 14px;
  border-radius: 12px;
  border: none;
  cursor: pointer;
}

.btn-download {
  background: #ed5f1e;
  color: #fff;
}

.btn-open {
  background: #fff;
  color: #000;
  border: 1px solid #000;
    width:49%;
}
.footer-buttons {
  transition: transform 0.3s ease;
}

.tabs-container.sticky-shadow {
  box-shadow: 0 2px 5px rgba(0,0,0,0.05);
}
 .tabs-container {
  width: 100%;
  background: #fff;
  border-bottom: 1px solid #eee;
  z-index: 100;
  transition: all 0.2s ease;
}


.tab-section {
  scroll-margin-top: 100px; /* Offset for fixed tabs */
    margin-top:30px;
}
#mapView {
  width: 100%;
  height: 300px;
  border-radius: 10px;
  overflow: hidden; /* 👈 KEY PART */
  position: relative;
}
.tabs-spacer {
  height: 0;
  transition: height 0.2s ease;
}

.tabs-spacer.active {
  height: 70px;
}  

.route-card-link {
  text-decoration: none;
  color: inherit;
}
/* Override old route-card rules so they don't affect nearby cards */
#nearbyRoutes .route-card,
#nearbyRoutes .route-thumb,
#nearbyRoutes .route-details {
    all: unset;
}

.route-title {
  font-weight: 600;
  font-size: 14px;
  line-height: 1.2;
  display: -webkit-box;
  -webkit-line-clamp: 2; /* limit to 2 lines */
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.route-meta {
  font-size: 13px;
  color: #666;
  margin-top: 8px;
}
.kit-box {

  margin-bottom: 1em;
}

.kit-header {
  background: #ed5f1e;
  padding: 10px 15px;
  font-weight: bold;
  cursor: pointer;
  display: flex;
  justify-content: space-between;
  align-items: center;
     display: flex;
  justify-content: space-between;
  align-items: center;
  cursor: pointer;
    color:white;
    border-top-right-radius: 12px;
    border-top-left-radius: 12px;
}
       
       

.kit-header .chevron {
  transition: transform 0.3s ease;
}

.kit-box .kit-list {
  display: none;
}

.kit-box.open .kit-list {
  display: block;
}

.kit-list {
  list-style-type: disc;
  padding-left: 40px;
  margin: 0;
  display: none;
}

.kit-box.open .kit-list {
  display: block;
}
.kit-list li {
  margin-bottom: 8px;
  font-size: 14px;
  color: #333;
}
ul.kit-list {
  all: revert;
  list-style-type: disc;
  list-style-position: inside;
  padding: 16px 24px;
}
ul, li {
  list-style: disc !important;
}
.kit-header .chevron i {
  transition: transform 0.3s ease;
}

.kit-box.open .chevron i {
  transform: rotate(180deg);
}



.dropdown-menu {
  display: none;
  position: absolute;
  right: 0;
  top: 100px;
  background: white;
  border-radius: 12px;
  box-shadow: 0 8px 20px rgba(0,0,0,0.15);
  overflow: hidden;
  z-index: 9999999999;
    margin-right:20px;
}


.dropdown-menu a {
  display: flex;
  gap: 10px;
  align-items: center;
  padding: 12px 16px;
  font-size: 14px;
  color: #000;
  text-decoration: none;
  white-space: nowrap;
}

.dropdown-menu a:hover {
  background-color: #f3f3f3;
}


.trip-popup-content {
  padding: 20px;
}
.popup-overlay {
  display: none;
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,0.4);
  z-index: 10000;
}

.trip-popup {
  position: fixed;
  bottom: 0;
  left: 0;
  width: 100%;
  max-height: 50%;
  background: #fff;
  border-top-left-radius: 16px;
  border-top-right-radius: 16px;
  padding: 20px;
  box-shadow: 0 -4px 20px rgba(0,0,0,0.1);
  overflow-y: auto;
  animation: slideUp 0.3s ease;
}

@keyframes slideUp {
  from { transform: translateY(100%); }
  to { transform: translateY(0); }
}

.popup-close {
  background: none;
  border: none;
  font-size: 24px;
  position: absolute;
  top: 8px;
  right: 12px;
  cursor: pointer;
}
.trip-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.4);
  z-index: 1000;
  display: none;
}

.trip-popup {
  transform: translateY(100%);
  transition: transform 0.3s ease;
  position: fixed;
  bottom: 0;
  left: 0;
  width: 100%;
  max-height: 50%;
  background: #fff;
  z-index: 1001;
  border-top-left-radius: 20px;
  border-top-right-radius: 20px;
  overflow-y: auto;
  padding: 20px;
}

.trip-popup-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-weight: bold;
  margin-bottom: 10px;
}

.trip-close-btn {
  background: none;
  border: none;
  font-size: 24px;
  line-height: 1;
  cursor: pointer;
}
.trip-popup {
  transform: translateY(100%);
  transition: transform 0.3s ease;
  visibility: hidden;
}
.trip-popup.active {
  transform: translateY(0%);
  visibility: visible;
}
.tag {
  background: #f5f5f5;
  border: 1px solid #ccc;
  border-radius: 16px;
  font-size: 12px;
  padding: 4px 10px;
  display: inline-block;
}
.scroll-header {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  height: 44px;
  background: #fff;
  color: #000;
  z-index: 999;
  box-shadow: 0 1px 5px rgba(0,0,0,0.06);
  display: none;
  align-items: center;
  justify-content: center;
  padding: 0 16px;
  font-size: 15px;
  font-weight: 600;
  border-bottom: 1px solid #eee;
}

.scroll-header.show {
  display: flex;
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
   
/* Options sheet */
.action-sheet { z-index: 1500001; }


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

  .pause-banner {
  margin: 14px 16px 8px 16px;
  padding: 14px 16px;
  border-radius: 16px;
  background: linear-gradient(180deg, #fff8f3 0%, #fff3ea 100%);
  border: 1px solid #ffd7bf;
  display: flex;
  align-items: flex-start;
  gap: 12px;
}

.pause-banner-icon {
  width: 38px;
  height: 38px;
  min-width: 38px;
  border-radius: 50%;
  background: #ed5f1e;
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 16px;
}

.pause-banner-text {
  flex: 1;
}

.pause-banner-title {
  font-size: 15px;
  font-weight: 800;
  color: #111;
  margin-bottom: 3px;
}

.pause-banner-copy {
  font-size: 14px;
  line-height: 1.45;
  color: #5f5f5f;
}
</style>

<body>
  <!-- full width image slider at the top -->
    
<style>
        .Light {background-color:#fff !important}
        .Dark {background-color:#191b1f !important}
        .header .main-bar .header-content .left-content h4{ color:white !important}
    
        
        .theme-dark #preloader {background-color: #191b1f;}
        .header .main-bar.sticky-header { height:110px;padding-top: 40px; border-bottom:1px solid #eee; margin-bottom:20px; }
        .header .main-bar { padding-top: 45px; }
        
        .header .main-bar.sticky-header .header-content .left-content h4{ color:black !important; display:inline-block !important;}
        .header .main-bar.sticky-header .header-content .left-content h5{ color:black !important; display:inline-block !important;}
        .header .main-bar.sticky-header .header-content .right-content h5{ color:black !important; display:inline-block !important;}
        .header .main-bar.sticky-header .header-content .left-content i{ color:black !important; display:inline-block !important;}
        .header .header-content .left-content h4{ color:white !important}
        .header .header-content .left-content i{ color:white !important}
       .theme-dark .aqBt8GEfHa8tUN4Kud9f { color:white !important }
        .header .main-bar.sticky-header .header-content .right-content h5{ color:white !important; display:inline-block !important;}
        
     .theme-dark   .header .main-bar.sticky-header .header-content .left-content i {color: white !important;}
        
        .app_card {margin-top:40px;margin-bottom:40px;background-color:transparent;padding:10px;}
        
        .theme-dark .app_card {margin-top:40px;margin-bottom:40px;background-color:#26282b;border-radius:20px;border-top-left-radius:0px;padding:10px;box-shadow: rgba(0, 0, 0, 0.16) 0px 2px 2px, rgba(0, 0, 0, 0.23) 0px 2px 2px;}
        
        .header.transparent {
    position: absolute;
    width: 100%;
    top: 0;
    background: transparent;
    border: 0;
    left: 0;
    z-index: 999;
}
            .header .sticky-header {
box-shadow: none !important;
    }    
    .main-bar.sticky-header { {
box-shadow: none !important;

        }
       
    </style>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
    

   
<style>
/* Target only dots inside .mySwiper */
.mySwiper .swiper-pagination-bullet {
  background: rgba(0, 0, 0, 0.6); /* darker dots */
  opacity: 1;
  width: 10px;
  height: 10px;
}

.mySwiper .swiper-pagination-bullet-active {
  background: #fff;
  border: 2px solid rgba(0, 0, 0, 0.6);
}

/* Optional: move dots higher */
.mySwiper .swiper-pagination {
  bottom: 14px !important;
}
</style>

    
    <header class="header transparent">
        <div class="main-bars">
            <div class="container" style="background-color:transparent">
                <div class="header-content">
                    
                    
                    <div class="left-content">
                   
<?php if ($showBackButton): ?>
  <i id="backBtn" class="fa-light fa-circle-chevron-left" style="color:black;font-size:30px;" aria-hidden="true"></i>

  </button>
<?php endif; ?>

                    </div>
                    
                    
                    <div class="mid-content" style="text-align:center;width:20%" id='replacemef'><br>
                    

                    </div>
                    
                    
                      <div class="right-content"> 

                      
<?php if($_GET['preview']!=1){?>
                          
 <div class="glass-pill" style='position:fixed;margin-top: 30px;margin-left:<?php if($_GET['preview']!=1){?> -100px <?php } else {?> -60px; <?php } ?>'>
    <span>
      <i class="fa-light fa-share-from-square" onclick="shareRoute()"></i>
    </span>

    

    <span onclick="openOptionsSheet()">
      <i class="fa fa-ellipsis"></i>
    </span>

  </div>
    <?php } ?>
<div class="dropdown-menu">
 <?php if($_GET['preview']!=1){?> <a id="" class="favourite-icon"><i class="fa-light fa-image-circle-plus" id='favouriteIcon'></i> <?= htmlspecialchars($mediaButtonLabel) ?>Media</a> 

<a id="" class="favourite-icon"><i class="fa-light fa-pencil" id='favouriteIcon'></i> Edit Details</a>  <?php } ?>

   <a id="" class="favourite-icon"><i class="fa-light fa-heart" id='favouriteIcon'></i> Add to List</a> 

 <a href="https://maps.apple.com/?daddr=<?php echo $startLat ?>,<?php echo $startLng ?>&dirflg=d" target="_parent">     <i class="fa-light fa-location-arrow"></i> Directions</a>

<?php if($_GET['preview']!=1){?> <a  onclick="shareRoute()"><i class="fa-light fa-share-alt"></i> Share</a>

  <a  href='' style='color:red'><i class="fa-light fa-trash"></i> Delete</a><?php } ?>
</div>
</div>
                    
                    </div>
                       
<script>
$(document).ready(function() {
  $('.options-button').click(function(e) {
    e.stopPropagation(); // Prevent click from bubbling
    $('.dropdown-menu').toggle(); // Toggle visibility
  });

  // Hide dropdown when clicking outside
  $(document).click(function() {
    $('.dropdown-menu').hide();
  });

  // Prevent dropdown from closing when clicked inside
  $('.dropdown-menu').click(function(e) {
    e.stopPropagation();
  });
});
</script>
       
<script>
$(document).ready(function() {
  let topbarVisible = false;

  $(document).scroll(function() {
    var y = $(this).scrollTop();

    if (y > 100) {
      if (!topbarVisible) {
        $('.topbarmenu').stop(true, true).slideDown();
        topbarVisible = true;
      }
      $('#mid').fadeIn();
      $('.movemedown').css('margin-top', '15px');
      $('.main-bar').addClass('sticky-header');
      $('.options-dropdown').css('border', '1px solid black');
    } else {
      if (topbarVisible) {
        $('.topbarmenu').stop(true, true).slideUp();
        topbarVisible = false;
      }
      $('#mid').fadeOut();
      $('.movemedown').css('margin-top', '10px');
      $('.main-bar').removeClass('sticky-header');
      $('.options-dropdown').css('border', 'none');
    }
  });
});
    
    if (window.mapboxgl) {
  initMap();
}

</script>
                
                </div>
            </div>
        
    </header>
  
      <script>
  document.addEventListener("DOMContentLoaded", () => {
  const backBtn = document.getElementById("backBtn");
  if (!backBtn) return;

  backBtn.addEventListener("click", (e) => {
    e.preventDefault();

    // If inside a sheet, close ONLY this sheet
    if (window.parent && typeof window.parent.closeTopSheet === "function") {
      window.parent.closeTopSheet();
      return;
    }

    // Standalone fallback
    window.history.back();
  });
});

</script>

    

<!-- Swiper output -->
<div class="swiper mySwiper" style="height:285px">
  <div class="swiper-wrapper">
    <?php foreach ($allImages as $i => $img): ?>
      <?php if ($i < 5): ?>
        <div class="swiper-slide<?= ($i === 4 && count($allImages) > 5) ? ' position-relative' : '' ?>">
          
  

            
         <?php if (!empty($img['is_add_button'])): ?>

  <?php if ($isOwner): ?>
    <!-- Owner: clickable Add Photos -->
    <img
      src="https://app.local-tourist.co.uk/staging/AddPhotosHR.png"
      style="width:100%; height:285px; object-fit:cover; cursor:pointer;"
      onclick="openEditRouteModal()">
  <?php else: ?>
    <!-- Not owner: NOT clickable -->
    <img
      src="assets/images/activity-default.jpg"
      style="width:100%; height:285px; object-fit:cover;">
  <?php endif; ?>

<?php else: ?>

  <!-- Real images -->
  <img
    src="<?= htmlspecialchars($img['full']) ?>"
    data-full="<?= htmlspecialchars($img['full']) ?>"
    class="open-gallery"
    loading="<?= $i === 0 ? 'eager' : 'lazy' ?>"
    style="width:100%; height:285px; object-fit:cover;">

<?php endif; ?>


            <?php if ($i === 4 && count($allImages) > 5 && empty($img['is_add_button'])): ?>
            <div class="swiper-overlay">
              <button type="button" class="all-photos-btn open-gallery">All photos</button>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
  <div class="swiper-pagination"></div>
</div>


  
  <?php if ($pausedSeconds > 0): ?>
  <div class="pause-banner">
    <div class="pause-banner-icon">
      <i class="fa-regular fa-circle-pause"></i>
    </div>

    <div class="pause-banner-text">
     
      <div class="pause-banner-copy">
       You took a pause for <strong><?= htmlspecialchars($pausedText) ?></strong> during this activity.
      </div>
    </div>
  </div>
<?php endif; ?>
  

<!-- Activity Header -->
<div style="display:flex; gap:14px; padding:16px 16px 6px 16px; align-items:center;margin-top:28px">

  <!-- Profile image -->
  <a href="profile.php?ID=<?= (int)$activity['user_id'] ?>&Rand=<?php echo $Rand ?>">
    <img
    src="<?= htmlspecialchars($profilePic) ?>"
    alt="User"
    style="
      width:68px;
      height:68px;
      border-radius:50%;
      object-fit:cover;
      flex-shrink:0;
      margin-top:-6px;
    "
                                      ></a>
    
    
<?php
$timeOfDay = trim($activityMeta['time_of_day'] ?? '');

if ($timeOfDay === '' && $startTime instanceof DateTime) {
  $h = (int)$startTime->format('H');
  if ($h < 12) $timeOfDay = 'Morning';
  elseif ($h < 17) $timeOfDay = 'Afternoon';
  elseif ($h < 21) $timeOfDay = 'Evening';
  else $timeOfDay = 'Night';
}

$label = $timeOfDay !== '' ? $timeOfDay . ' walk' : 'Walk';
?>




  <!-- Text -->
  <div style="flex:1">
    <div style="font-size:17px; font-weight:700; line-height:1.2">
  <?php echo $fullName ?>'s <?= htmlspecialchars($label) ?> at <?= htmlspecialchars($walk_name) ?>
</div>

    <?php if ($activityDateLine): ?>
      <div style="margin-top:4px; font-size:14px; color:#8a8a8a; font-weight:500">
        <?= htmlspecialchars($activityDateLine) ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php if($_GET['preview']!=1){?>
<!-- Visibility -->
<div style="display:flex; gap:10px; align-items:center; padding:0 16px 12px 16px; color:#000;margin-top:20px">
  <i class="fa-light <?= $visibilityIcon ?>" style="font-size:18px"></i>
  <span style="font-size:16px; font-weight:600">
    Activity Visibility: <strong><?= htmlspecialchars($visibilityLabel) ?></strong>
  </span>
</div>
<?php } ?>


      

          
 
    

      


    
<style>
    .image-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 10px;
  margin-top: 10px;
}

.image-tile {
  position: relative;
  aspect-ratio: 1 / 1;
  border-radius: 12px;
  overflow: hidden;
  background: #f2f2f2;
}

.image-tile img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.image-remove {
  position: absolute;
  top: 6px;
  right: 6px;
  background: rgba(0,0,0,0.6);
  color: white;
  border-radius: 50%;
  width: 22px;
  height: 22px;
  font-size: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

.image-add-tile {
  aspect-ratio: 1 / 1;
  border-radius: 12px;
  border: 2px dashed #ddd;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  color: #888;
  cursor: pointer;
  gap: 6px;
}

.image-add-tile i {
  font-size: 20px;
}

    </style>
    
    
    <?php
$editImages = [];

// Route pics only (these are what the owner can delete)
$res = mysqli_query($db, "
  SELECT id, image_file 
  FROM route_pics
  WHERE route_id = '$route_id'
    AND user_id = '$user_logged_in'
    AND approved = 1
    AND (image_deleted IS NULL OR image_deleted = 0)
");

while ($r = mysqli_fetch_assoc($res)) {
  $src = $r['image_file'];
  if (!preg_match('/^https?:\/\//', $src)) {
    $src = "https://app.local-tourist.co.uk/new/" . ltrim($src, '/');
  }

  $editImages[] = [
    'id'  => (int)$r['id'],
    'src' => $src
  ];
}
  
$hasEditImages = !empty($editImages);
$mediaButtonLabel = $hasEditImages ? 'Add/Edit Photos' : 'Add Photos';  
?>
<script>
  const existingImages = <?= json_encode($editImages, JSON_UNESCAPED_SLASHES) ?>;
</script>

    
    
    <div id="editRouteModal" class="modal"
     style="display:none;position:fixed;inset:0;z-index:100000;
            background:rgba(0,0,0,0.5);align-items:flex-end">

  <div style="
    background:#fff;
    width:100%;
    border-top-left-radius:20px;
    border-top-right-radius:20px;
    padding:20px;
    max-height:90vh;
    overflow:auto;
  ">

    <div style="display:flex;justify-content:space-between;align-items:center">
     <h4 style="margin-bottom:20px"><?= htmlspecialchars($mediaButtonLabel) ?></h4>
      <button onclick="closeEditRouteModal()" style="border:none;background:none;font-size:22px">&times;</button>
    </div>

    <form id="editRouteForm">
    <input type="hidden" name="route_id" value="<?= (int)$route_id ?>">

      <!--<label>Route name</label>
      <input type="text" name="name" class="form-control"
             value="<?= htmlspecialchars($walk_name) ?>" required>

      <label style="margin-top:12px">Route Description</label>
      <textarea name="description" class="form-control" rows="4"><?= htmlspecialchars($walk_description_raw) ?></textarea>

      <label style="margin-top:16px;font-weight:600">Photos</label>
-->
<div id="imageGrid" class="image-grid">
  <label class="image-add-tile">
    <input type="file" id="imageInput" multiple accept="image/*" hidden>
    <i class="fa-light fa-plus"></i>
    <span>Add photos</span>
  </label>
</div>


      <button type="submit"
              style="margin-top:16px;width:100%;margin-bottom:20px"
              class="btn btn-primary">
        Save changes
      </button>
    </form>

  </div>
</div>

     <script>


function closeEditRouteModal(){
  const modal = document.getElementById('editRouteModal');
  if (!modal) return;

  modal.style.display = 'none';
  document.body.classList.remove('modal-open');
}

document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('editRouteForm');
  if (!form) return;

  form.addEventListener('submit', function(e){
    e.preventDefault();

    const formData = new FormData(form);
      
      // 🔥 send deleted image IDs
deletedImageIds.forEach(id => {
  formData.append('delete_images[]', id);
});


    // ✅ append selected images (from image grid)
    if (typeof selectedImages !== 'undefined' && Array.isArray(selectedImages)) {
      selectedImages.forEach(file => {
        formData.append('images[]', file);
      });
    }

    fetch('route-edit-save.php', {
      method: 'POST',
      body: formData
    })
    .then(r => r.json())
    .then(res => {
      if (!res.success) {
        alert(res.error || 'Save failed');
        return;
      }

      // ✅ Update route title
      const titleEl = document.querySelector('.title');
      if (titleEl && titleEl.childNodes.length) {
        titleEl.childNodes[0].textContent = res.name;
      }

      // ✅ Update or create description safely
      if (res.description !== undefined) {
        let descEl = document.querySelector('.description');

        if (!descEl) {
          descEl = document.createElement('div');
          descEl.className = 'description';
          descEl.style.fontSize = '14px';

          // insert after first divider (best visual location)
          const divider = document.querySelector('.section-divider');
          if (divider && divider.parentNode) {
            divider.parentNode.insertBefore(descEl, divider.nextSibling);
          }
        }

        descEl.innerHTML = res.description.replace(/\n/g, '<br>');
      }

      const url = new URL(window.location.href);
url.searchParams.set('cb', Date.now()); // cache buster
window.location.replace(url.toString());
    })
    .catch(err => {
      console.error('Save error:', err);
      alert('Something went wrong saving the route');
    });
  });
});
</script>
    
<div class="container" style='padding-top: 0px !important;'>

       
        
        <div class="section-divider" style='margin-top:8px'></div>
     <h4 style="margin-top:10px;
    font-size: 22px;
    margin-bottom: 30px;
">Completed Activity</h4>
<div class="info-grid" style="margin-bottom:20px">

  <!-- Time -->
  <div> Time
    <strong style="font-size:18px;font-weight:900">
      <?= displayOrDash($activityTime) ?>
    </strong>
   
  </div>

  <!-- Distance -->
  <div> Distance
    <strong style="font-size:18px;font-weight:900">
      <?= displayOrDash($activityDistance, $units === 'Imperial' ? 'mi' : 'km') ?>
    </strong>
   
  </div>

  <!-- Elevation Gain -->
  <div>Elevation Gain
  <strong style="font-size:18px;font-weight:900">
    <?php
      if ($activityElevation !== '' && $activityElevation !== null) {

        $elev = (float)$activityElevation;

        if ($units === 'Imperial') {
          echo round($elev * 3.28084) . 'ft';
        } else {
          echo round($elev) . 'm';
        }

      } else {
        echo '-';
      }
    ?>
  </strong>
</div>


  <!-- Average Speed -->
 <div style='margin-top:10px'>Average Speed
  <strong style="font-size:18px;font-weight:900">
    <?php
      if ($avgSpeed !== null) {
        echo $units === 'Imperial'
          ? round($avgSpeed / 1.609, 1) . 'mph'
          : round($avgSpeed, 1) . 'km/h';
      } else {
        echo '-';
      }
    ?>
  </strong>
  
</div>


  <!-- Average Pace -->
  <div style='margin-top:10px'>Average Pace
  <strong style="font-size:18px;font-weight:900">
    <?= formatPace($distanceKm, $timeTaken) ?> km
  </strong>
  
</div>



<?php if ($wainwrightCount > 0): ?>
  <div style="margin-top:10px">
    Wainwrights
    <strong style="font-size:18px;font-weight:900">
      <?= $wainwrightCount ?>
    </strong>
  </div>
<?php endif; ?>


</div>

<?php if($_GET['preview']!=1){?>
<?php if ($activityHasWainwrights): ?> 
    
        <div class="section-divider"></div>

         <h4 style="margin-top:10px;
    font-size: 22px;
    margin-bottom: 30px;
">Challenges</h4>

<div style="
  border:1px solid #eee;
  border-radius:14px;
  padding:16px;
  display:flex;
  align-items:center;
  gap:16px;
  margin-top:20px;
">

  <!-- Progress ring -->
<div style="position:relative;width:80px;height:80px;">
  <svg width="80" height="80" style="transform:rotate(-90deg)">
    <circle
      r="<?= $radius ?>"
      cx="40"
      cy="40"
      stroke="#eee"
      stroke-width="8"
      fill="none"
    />
    <circle
      r="<?= $radius ?>"
      cx="40"
      cy="40"
      stroke="#ed5f1e"
      stroke-width="8"
      stroke-linecap="round"
      fill="none"
      stroke-dasharray="<?= $circumference ?>"
      stroke-dashoffset="<?= $offset ?>"
    />
  </svg>

  <div style="
    position:absolute;
    inset:0;
    display:flex;
    align-items:center;
    justify-content:center;
    font-weight:800;
    font-size:18px;
  ">
    <?= $completedCount ?>
  </div>
</div>


  <!-- Text -->
    
  <div style="flex:1">
    <div style="font-weight:700;font-size:15px;">
      Wainwright Tracker
    </div>
    <div style="font-size:14px;color:#666;">
      Your progress
      <strong><?= $completedCount ?> of <?= $TOTAL_WAINWRIGHTS ?></strong>
    </div>
    <div style="font-size:13px;color:#888;margin-top:2px;">
      Well done! <?= count($activityPeakIds) ?> Wainwright<?= count($activityPeakIds) > 1 ? 's' : '' ?>
      added to the tracker
    </div>

    <!-- Link -->
  <div style="font-size:13px;color:#ed5f1e;font-weight:600;white-space:nowrap;" onclick="openWr()">
    View tracker →
  </div>
  </div>

  

</div>

<?php endif; ?>
    <?php } ?>


        

        
        <div class="section-divider"></div>

 
    
    
      <style>
        .bullet-line {
  margin-bottom: 0.75em;
  padding-left: 1em;
  text-indent: -0.6em;
}
</style>  
        
        
  <h4 style="
    font-size: 22px;
    margin-bottom: 26px;
">Map</h4>
       
        
  <iframe
      id="calendar"
      src="completed-route-map.php?Token=<?= $route_token ?>&R=<?= $Rand ?>"
      style="width:100%;height:280px;border:0;border-radius:16px;margin-top:-10px">
    </iframe>

     <div class="tap-hint" style="text-align:center;margin-top:8px">
      <span id="expandMap" style='color:#ec5e1e'>See larger map</span> ·
      <span id="gradientMap" style='color:#ec5e1e'>Elevation map</span>
    </div>



<script>
const iframe = document.getElementById('calendar');
const expandBtn = document.getElementById('expandMap');
const gradientBtn = document.getElementById('gradientMap');

let isExpanded = false;
let isGradient = false;

expandBtn.onclick = () => {
  isExpanded = !isExpanded;

  iframe.style.height = isExpanded ? '400px' : '280px';
  expandBtn.textContent = isExpanded ? 'See smaller map' : 'See larger map';
};

// Elevation toggle
gradientBtn.onclick = () => {
  isGradient = !isGradient;

  iframe.src = isGradient
    ? `completed-route-map-gradient.php?Token=<?= $route_token ?>&R=<?= $Rand ?>`
    : `completed-route-map.php?Token=<?= $route_token ?>&R=<?= $Rand ?>`;

  gradientBtn.textContent = isGradient ? 'Standard map' : 'Elevation map';
};
</script>
                
   

<button 
    type="button"
    onclick="open3D('<?php echo $_GET['ID']; ?>')"
    style="
      width:100%;margin-top:10px;
      background:#ed5f1e;color:#fff;
      padding:10px;
      font-weight:600;
      border:none;
      border-radius:10px;
      font-size:14px;
      border:1px solid #ed5f1e;margin-top:23px">
    <i class="fa-regular fa-play"></i> &nbsp; 
    <?php if($_GET['preview']==1){ echo"3D Preview"; } else { echo"Playback";} ?>
</button>



                     
 
  <br>
          
<script>
function open3D(routeId) {
  const params = new URLSearchParams(window.location.search);
  const hasOptions = params.get('options') === '1';

  let url = `3d_playback.php?Token=<?php echo $route_token ?>&options=1&rand=561&_cb=${Date.now()}`;
  if (hasOptions) {
    url += '&options=1';
  }

  // Inside a sheet → ask the host to push a new one
  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet(url, "3D Preview");
    return;
  }

  // Standalone page fallback
  if (typeof window.openSheet === "function") {
    window.openSheet(url, "3D Preview");
    return;
  }

  // Last resort
  window.location.href = url;
}
</script>



      

    
    
    
    
    <div class="section-divider" style="margin-top:30px"></div>
    

   
  
    


   <!-- <h4 style="
    font-size: 22px;
    margin-bottom: 6px;
">Elevation Profile</h4>
    <iframe
      src="completed-route-chart.php?Token=<?= $route_token ?>&R=<?= $Rand ?>"
      style="width:100%;height:220px;border:0;border-radius:16px;margin-bottom:20px">
    </iframe>

    -->
        
    
   
  <div class="footer-buttons" style="padding-bottom:30px">

<?php if($_GET['preview']!=1){ ?>

  <button
    class="btn-download"
    id="downloadButton"
    <?= ($routeDeleted === 1) ? 'style="width:100%;"' : '' ?>
  >
    <i class="fa-regular fa-star"></i>
    &nbsp;&nbsp; Leave a Review
  </button>

<?php } ?>

<?php if ($routeDeleted !== 1): ?>
  <button
    class="btn-open"
    <?php if($_GET['preview']==1){ echo "style='width:100%'"; } ?>
    onclick="openOverview(<?= (int)$route_id ?>, <?= (int)$ActivityID ?>)"
  >
    <i class="fa-regular fa-location-arrow"></i>
    &nbsp;&nbsp; Open <?php if($_GET['preview']==1){ echo" Route ";}?> 
  </button>
<?php endif; ?>

</div>


    
    </div>
  </div>
    
<script>
    
function openOverview(routeId, activityId) {
  const params = new URLSearchParams(window.location.search);

  const hasOptions = params.get('options') === '1';
  const isPreview  = params.get('preview') === '1';

  let url = `completed-route-overview.php?id=${routeId}&activity=${activityId}&r=${Math.random().toString(36).slice(2, 10)}`;

  if (hasOptions) {
    url += '&options=1';
  }

  if (isPreview) {
    url += '&preview=1';
  }

  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet(url, "Route overview");
    return;
  }

  window.location.href = url;
}
    
</script>


<script>
function openWr() {
  let url = `wainwrights.php?r=${Math.random().toString(36).slice(2, 10)}`;
  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet(url, "Route overview");
    return;
  }
  window.location.href = url;
}
</script>

    
    <script>
const routeId = "<?= htmlspecialchars($_GET['ID'] ?? '') ?>";
const userId = "<?= htmlspecialchars($user_logged_in ?? '') ?>";

function downloadForOffline() {
  const downloadButton = document.getElementById("downloadButton");
  const progressContainer = document.getElementById("downloadProgressContainer");
  const bar = document.getElementById("downloadProgressBar");

  // Reset UI
  bar.style.width = "0%";
  progressContainer.style.display = "block";
  downloadButton.innerHTML = '<i class="fa fa-spinner fa-spin"></i>&nbsp;';

  // Fire the real Swift download (even though we don’t track progress)
  if (window.webkit?.messageHandlers?.routeDownloader) {
    window.webkit.messageHandlers.routeDownloader.postMessage({
      type: "downloadRoute",
      routeId: routeId,
      userId: userId
    });
  }

  // 🌟 Fake UI Progress — smooth animation
  let percent = 0;
  const interval = setInterval(() => {
    percent += 5; // speed of the bar
    if (percent > 100) percent = 100;

    bar.style.width = percent + "%";

    // When complete: stop spinner, show success
    if (percent === 100) {
      clearInterval(interval);
      setTimeout(() => {
        downloadButton.innerHTML = '<i class="fa fa-check"></i> Downloaded';
        downloadButton.disabled = true;
      }, 300);

      // Hide progress container
      setTimeout(() => {
        progressContainer.style.display = "none";
      }, 1500);
    }
  }, 120); // controls duration (~2 seconds total)
}


window.onRouteSavedSuccessfully = function(routeId) {
  console.log("✅ Route JSON saved: " + routeId);
  if (window.webkit?.messageHandlers?.routeDownloader) {
    window.webkit.messageHandlers.routeDownloader.postMessage({
      type: "downloadTilesForRoute",
      routeId: routeId
    });
  }
};

window.updateDownloadProgress = function(percent) {
  const bar = document.getElementById("downloadProgressBar");
  const container = document.getElementById("downloadProgressContainer");
  const downloadButton = document.getElementById("downloadButton");

    console.log("🔥 PROGRESS: ", percent);
    
  if (bar) bar.style.width = percent + '%';

  if (percent === 100 && downloadButton) {
    downloadButton.innerHTML = '<i class="fa fa-check"></i> Downloaded';
    downloadButton.disabled = true;
    downloadButton.style.opacity = "0.8";
    downloadButton.style.cursor = "not-allowed";

    setTimeout(() => {
      if (container) container.style.display = 'none';
    }, 2000);
  }
};

window.onRouteAlreadySaved = function(routeId) {
  const btn = document.getElementById("downloadButton");
  if (btn) {
    btn.innerHTML = '<i class="fa fa-check"></i> Downloaded';
    btn.disabled = true;
  }
  document.getElementById("downloadProgressContainer").style.display = "none";
};

window.onDownloadFailed = function(message) {
  alert("Download failed: " + message);
  const btn = document.getElementById("downloadButton");
  if (btn) {
    btn.innerHTML = '<i class="fa fa-exclamation"></i> Failed';
  }
};

window.checkIfRouteDownloaded = function(routeId) {
  if (window.webkit?.messageHandlers?.routeDownloader) {
    window.webkit.messageHandlers.routeDownloader.postMessage({
      type: "checkRouteDownloaded",
      routeId: routeId
    });
  }
};

document.addEventListener("DOMContentLoaded", function () {
  if (routeId) {
    window.checkIfRouteDownloaded(routeId);
  }
});
</script>


<style>
    .offcanvas-body {
  background-color: #000;
  padding: 1rem;
  min-height: 300px;
  overflow-y: auto;
}
#allPhotosGrid img {
  background: #222;
}
#allPhotosGrid .col-4 {
  padding: 8px;
}

#allPhotosGrid img {
  width: 100%;
  height: auto;
  border-radius: 8px;
  object-fit: cover;
}
#allPhotosGrid img {
  aspect-ratio: 1 / 1;
  object-fit: cover;
  width: 100%;
  border-radius: 8px;
}
.modal-open {
  overflow: hidden;
}


.thumbsSwiper .swiper-slide-thumb-active {
  border: 3px solid #fff;
  border-radius: 6px;
}
    

.gallery-item {
  position: relative;
  width: 100%;
  height: 100%;
  overflow: hidden;
  border-radius: 12px;
}


.gallery-item img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
  border-radius: 12px;
}

.date-overlay {
  position: absolute;
  bottom: 20px;
  left: 12px;
  font-size: 16px;
  font-weight: 500;
  color: white;
  text-shadow: 0px 1px 4px rgba(0, 0, 0, 0.5);
}
    
.grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
  column-gap: 6px;
  row-gap: 0px; /* You can even try 0px */
  list-style: none;
}


.prev, .next {
  position: absolute;
  top: 50%;
  color: white;
  font-size: 40px;
  padding: 16px;
  cursor: pointer;
  user-select: none;
  z-index: 100000;
  transform: translateY(-50%);
}

.prev { left: 20px; }
.next { right: 20px; }    

    
.grid {
  list-style: none;
  padding: 0;
  margin: 0;
  row-gap: 0;
}

.grid li {
  padding: 0;
  margin: 0;
}

.grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
  gap: 4px; /* tight but consistent */
  padding: 0;
  margin: 0;
  list-style: none;
}

.grid li,
.grid figure,
.gallery-item {
  margin: 0;
  padding: 0;
  line-height: 0;
}

.gallery-item {
  width: 100%;
  overflow: hidden;
  border-radius: 12px;
}

.gallery-item img {
  width: 100%;
  height: auto; /* ← allows natural height */
  object-fit: cover;
  display: block;
  border-radius: 12px;
}

 .source-badge {
  position: absolute;
  top: 10px;
  left: 12px;
  background: rgba(0,0,0,0.6);
  color: #fff;
  padding: 8px;
  font-size: 12px;
  border-radius: 6px;
  z-index: 10;
}
.gallery-item {
  position: relative;
}
.gallery-item {
  position: relative;
  width: 100%;
  aspect-ratio: 3 / 4; /* Make them tall and consistent */
  overflow: hidden;
  border-radius: 12px;
}

.gallery-item img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
  border-radius: 12px;
}


.badge-user {
  background-color: rgba(0, 0, 0, 0.6);
}

.badge-go-guide {
  background-color: #ed5f1e;
}

</style>

    
  
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css">
<script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js"></script>
    
<div class="modal fade" id="galleryModal" tabindex="-1" aria-hidden="true" style="background-color:white">
  <div class="modal-dialog modal-fullscreen">
    <div class="modal-content bg-black text-white">
      
      <div class="modal-body p-0" style="background-color:white;padding:10px !important">
        
          <i class='fa fa-times fa-lg' style='color:black;margin-top:70px;margin-left:85vw;' data-bs-dismiss="modal"></i>
          
      <ul class="grid" style="overflow:scroll;margin-top:17px">

<?php
// ---------- CONFIG ----------
$imageExtensions = ['jpg','jpeg','png','gif','webp'];
$stockFull = absImg($preview_image ?: $fallbackImage);

// ---------- STEP 1: FILTER TO IMAGES ONLY ----------
$filteredImages = [];

foreach ($allImages as $img) {
  $full = $img['full'] ?? '';
  if (!$full) continue;

  $ext = strtolower(pathinfo(parse_url($full, PHP_URL_PATH), PATHINFO_EXTENSION));
  if (!in_array($ext, $imageExtensions)) continue; // ❌ skip .mov, .mp4, etc

  $filteredImages[] = $img;
}

// ---------- STEP 2: DETECT REAL IMAGES ----------
$hasRealImages = false;

foreach ($allImages as $img) {
  if (empty($img['is_add_button']) && !str_contains($img['full'], 'NoImagesYet')) {
    $hasRealImages = true;
    break;
  }
}

// ---------- STEP 3: RENDER ----------
foreach ($filteredImages as $img):

  // hide stock if real images exist
  if ($hasRealImages && $img['full'] === $stockFull) {
    continue;
  }

  $thumb = $img['thumb'];
  $full  = $img['full'];

  $isStock = ($full === $stockFull);
  
if ($isStock) {
  $sourceLabel = 'Go Guide Stock Image';
} else {
  if ($isOwner) {
    $sourceLabel = 'Your Image';
  } else {
    $first = htmlspecialchars($firstName);
    $sourceLabel = $first . "'s Image";
  }
}

  $badgeClass  = $isStock ? 'badge-go-guide' : 'badge-user';
?>

  <li>
    <figure>
      <div class="gallery-item">

        <div class="source-badge <?= $badgeClass ?>">
          <?= htmlspecialchars($sourceLabel) ?>
        </div>

        <img
          src="<?= htmlspecialchars($thumb) ?>"
          data-full="<?= htmlspecialchars($full) ?>"
          class="gallery-thumb"
          loading="lazy"
          decoding="async"
        >

      </div>
    </figure>
  </li>

<?php endforeach; ?>

</ul>

          
      </div>
    </div>
  </div>
</div>
    
    <style>
    #fullscreenModal {
  display: none;
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.95);
  z-index: 9999;
  align-items: center;
  justify-content: center;
  flex-direction: column;
        padding-bottom:50px;
}
</style>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const modalEl = document.getElementById('galleryModal');
  if (!modalEl) return;

  modalEl.addEventListener('hidden.bs.modal', () => {
    try {
      const sheetClose = window.parent.document.querySelector('.sheet-close');
      if (sheetClose) sheetClose.style.display = '';
    } catch (e) {}
  });
});
</script>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const galleryModal = document.getElementById('galleryModal');
  if (!galleryModal) return;

galleryModal.addEventListener('show.bs.modal', () => {
  try {
    window.parent.postMessage({ type: "lockSheet" }, "*");
  } catch(e){}
});

  galleryModal.addEventListener('hidden.bs.modal', () => {
  try {
    window.parent.postMessage({ type: "unlockSheet" }, "*");
  } catch(e){}
});

});
</script>

   <style>
.fs-spinner {
  width: 48px;
  height: 48px;
  border: 4px solid rgba(255,255,255,0.25);
  border-top-color: #fff;
  border-radius: 50%;
  animation: fs-spin 0.9s linear infinite;
}

@keyframes fs-spin {
  to { transform: rotate(360deg); }
}
</style>
 
    <!-- Fullscreen Modal -->
<div id="fullscreenModal" class="modal"
     style="
       display: none;
       position: fixed;
       top: 0;
       left: 0;
       width: 100vw;
       height: 100vh;
       background: rgba(0, 0, 0, 0.95); /* 🖤 Black overlay */
       z-index: 9999;
       align-items: center;
       justify-content: center;
       flex-direction: column;
     ">
  <span class="close cursor" onclick="closeFullscreen()" style="
    position: absolute;
    top: 60px;
    right: 20px;
    font-size: 30px;
    color: white;
    cursor: pointer;">&times;</span>

  <a class="prev" onclick="changeFullscreen(-1)" style="color: white; font-size: 40px; position: absolute; left: 20px;">&#10094;</a>
  <a class="next" onclick="changeFullscreen(1)" style="color: white; font-size: 40px; position: absolute; right: 20px;">&#10095;</a>

    
    <div id="fullscreenLoader"
     style="
       position:absolute;
       inset:0;
       display:flex;
       align-items:center;
       justify-content:center;
       z-index:10001;
       pointer-events:none;
     ">
  <div class="fs-spinner"></div>
</div>

    
  <img id="fullscreenImage" src="" style="max-width: 95vw; max-height: 90vh; border-radius: 10px; box-shadow: 0 0 20px rgba(0,0,0,0.5)">
</div>

<div id="videoFullscreenModal"
     style="
       display:none;
       position:fixed;
       inset:0;
       background:rgba(0,0,0,0.95);
       z-index:9999;
       align-items:center;
       justify-content:center;
     ">
  <span onclick="closeVideoFullscreen()"
        style="
          position:absolute;
          top:60px;
          right:20px;
          font-size:30px;
          color:white;
          cursor:pointer;
        ">&times;</span>

  <video id="fullscreenVideo"
         controls
         autoplay
         playsinline
         style="max-width:95vw;max-height:90vh;border-radius:12px">
  </video>
</div>





<script>const optionsBackdrop = document.getElementById('optionsBackdrop');
const actionSheet = document.getElementById('actionSheet');

function openOptionsSheet(){
  document.documentElement.classList.add('sheet-open');
}

function closeOptionsSheet(){
  document.documentElement.classList.remove('sheet-open');
}

optionsBackdrop.addEventListener('click', closeOptionsSheet);

</script>



<!-- Backdrop -->
<div id="optionsBackdrop" class="options-backdrop"></div>
<!-- Bottom Sheet -->
<div id="actionSheet" class="action-sheet" role="dialog" aria-modal="true" aria-hidden="true">
  

  <div class="sheet-card">


    <!--button class="sheet-item" type="button" onclick="openEditActivity()">
     Edit Details
    </button>-->

   <button class="sheet-item" type="button" onclick="openEditRouteModal()">
  <?= htmlspecialchars($mediaButtonLabel) ?>
</button>


   <!-- <button class="sheet-item" type="button">
      Add to List
    </button>-->

   
    
   <button class="sheet-item sheet-danger" type="button" onclick="deleteActivity()">
  Delete Activity
</button>

  </div>

  <div class="sheet-card">
  <button class="sheet-item sheet-cancel" type="button" onclick="closeOptionsSheet()">
  Cancel
</button>

  </div>
</div>



  <script>
let currentFullscreenIndex = 0;

function openFullscreen(index) {
  if (!fullscreenImages.length) return;

  currentFullscreenIndex = index;

  const modal = document.getElementById('fullscreenModal');
  const img = document.getElementById('fullscreenImage');
  const loader = document.getElementById('fullscreenLoader');

  modal.style.display = 'flex';
  loader.style.display = 'flex';

  const src = fullscreenImages[currentFullscreenIndex];

  // Preload image cleanly
  const preload = new Image();
  preload.onload = () => {
    img.src = src;
    loader.style.display = 'none';
  };
  preload.onerror = () => {
    loader.style.display = 'none';
  };

  preload.src = src;

  try {
    const sheetClose = window.parent.document.querySelector('.sheet-close');
    if (sheetClose) sheetClose.style.display = 'none';
  } catch (e) {}
}



function closeFullscreen() {
  document.getElementById('fullscreenModal').style.display = 'none';

  // 🔒 Only restore parent X if gallery modal is NOT open
  const galleryModal = document.getElementById('galleryModal');
  const galleryIsOpen =
    galleryModal &&
    (galleryModal.classList.contains('show') ||
     galleryModal.style.display === 'block');

  if (!galleryIsOpen) {
    try {
      const sheetClose = window.parent.document.querySelector('.sheet-close');
      if (sheetClose) sheetClose.style.display = '';
    } catch (e) {}
  }
}


function closeFullscreen() {
  document.getElementById('fullscreenModal').style.display = 'none';

  // 🔒 Only restore parent X if gallery modal is NOT open
  const galleryModal = document.getElementById('galleryModal');
  const galleryIsOpen =
    galleryModal &&
    (galleryModal.classList.contains('show') ||
     galleryModal.style.display === 'block');

  if (!galleryIsOpen) {
    try {
      const sheetClose = window.parent.document.querySelector('.sheet-close');
      if (sheetClose) sheetClose.style.display = '';
    } catch (e) {}
  }
}




function changeFullscreen(n) {
  if (!fullscreenImages.length) return;

  currentFullscreenIndex += n;

  if (currentFullscreenIndex < 0) {
    currentFullscreenIndex = fullscreenImages.length - 1;
  }
  if (currentFullscreenIndex >= fullscreenImages.length) {
    currentFullscreenIndex = 0;
  }

  const img = document.getElementById('fullscreenImage');
  const loader = document.getElementById('fullscreenLoader');
  const src = fullscreenImages[currentFullscreenIndex];

  loader.style.display = 'flex';

  const preload = new Image();
  preload.onload = () => {
    img.src = src;
    loader.style.display = 'none';
  };
  preload.onerror = () => {
    loader.style.display = 'none';
  };

  preload.src = src;
}




document.addEventListener("click", e => {
  const img = e.target.closest(".gallery-thumb");
  if (!img) return;

  e.preventDefault();
  e.stopPropagation();

  const images = Array.from(document.querySelectorAll(".gallery-thumb"))
    .map(i => i.dataset.full || i.src);

  const index = images.indexOf(img.dataset.full || img.src);
  if (index === -1) return;

  openFullscreen(index);
});

      
    function openVideoFullscreen(src) {
  const modal = document.getElementById("videoFullscreenModal");
  const video = document.getElementById("fullscreenVideo");

  video.src = src;
  modal.style.display = "flex";

  // Hide parent sheet close button
  try {
    const sheetClose = window.parent.document.querySelector('.sheet-close');
    if (sheetClose) sheetClose.style.display = 'none';
  } catch(e) {}
}

function closeVideoFullscreen() {
  const modal = document.getElementById("videoFullscreenModal");
  const video = document.getElementById("fullscreenVideo");

  video.pause();
  video.src = "";
  modal.style.display = "none";

  // Restore parent sheet close button
  try {
    const sheetClose = window.parent.document.querySelector('.sheet-close');
    if (sheetClose) sheetClose.style.display = '';
  } catch(e) {}
}
  
</script> </div>

      
<script>
document.addEventListener("DOMContentLoaded", () => {
const allowGalleryOpen = <?= ($hasRealImages ? 'true' : 'false') ?>;

if (allowGalleryOpen) {
  document.querySelectorAll(".open-gallery").forEach(el => {
    el.addEventListener("click", e => {
      e.preventDefault();
      e.stopPropagation();

      const modalEl = document.getElementById("galleryModal");
      const modal = new bootstrap.Modal(modalEl);
      modal.show();
    });
  });
}
});


</script>





  <script>
  const tabs = document.querySelectorAll('.tab');
  tabs.forEach(tab => {
    tab.addEventListener('click', () => {
      tabs.forEach(t => t.classList.remove('active'));
      tab.classList.add('active');
    });
  });
</script>
    
   <script>
 
  const apiUrl = `api/fetch_route_data.php?id=${routeId}`;

  fetch(apiUrl)
  .then(res => res.json())
  .then(data => {
    const route = data.route;
    const landmarks = data.landmarks || [];

    if (!route) return;

    document.getElementById('time').textContent = route.estimated_time || '-';

    // Infer difficulty (optional fallback)
    const diff = getDifficultyFromStats(route.distance, route.elevation_gain);
    
    // ✅ Count peaks as Wainwrights
const wainwrightCount = landmarks.filter(l => parseInt(l.wainwright) === 1).length;

    document.getElementById('wainwrights').textContent = wainwrightCount;
      console.log(wainwrightCount)
  })
  .catch(err => {
    console.error('Failed to load route data:', err);
  });

function getDifficultyFromStats(distance, elevation) {
  if (elevation > 1000 || distance > 18) return 'Hard';
  if (elevation > 500 || distance > 10) return 'Moderate';
  return 'Easy';

  }
       
function getRouteTypeIcon(type) {
  switch (type) {
    case 'Circular': return 'arrows-repeat';
    case 'Out and Back': return 'arrows-left-right';
    case 'Point to Point': return 'arrow-right';
    default: return 'route'; // fallback
  }
}
       
</script>
             
<script>
const sections = document.querySelectorAll('.tab-section');
const tabLinks = document.querySelectorAll('.tab-link');
const tabsWrapper = document.getElementById('tabsWrapper');
const spacer = document.getElementById('tabsSpacer');
//const stickyTrigger = tabsWrapper.offsetTop;

function getCurrentSectionId() {
  let current = 'overview'; // default
  const offset = 120;

  sections.forEach(section => {
    const sectionTop = section.offsetTop;
    if (window.scrollY >= sectionTop - offset) {
      current = section.getAttribute('id');
    }
  });

  // ✅ Special case: if near the bottom of the page, force 'nearby'
  const nearBottom = window.innerHeight + window.scrollY >= document.body.offsetHeight - 10;
  if (nearBottom) {
    current = 'nearby'; // or the ID of your last section
  }

  return current;
}



function updateActiveTab() {
  const current = getCurrentSectionId();

  tabLinks.forEach(link => {
    const tab = link.querySelector('.tab');
    const targetId = link.getAttribute('href').substring(1);

    if (targetId === current) {
      tab.classList.add('active');
      link.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
    } else {
      tab.classList.remove('active');
    }
  });
}




// 👇 Both events on scroll
window.addEventListener('scroll', () => {

  updateActiveTab();
});
</script>

<script>
function openTripPopup() {
  document.getElementById('tripOverlay').style.display = 'block';
  document.getElementById('tripPopup').classList.add('active');
}

function closeTripPopup() {
  document.getElementById('tripOverlay').style.display = 'none';
  document.getElementById('tripPopup').classList.remove('active');
}

</script>

    <script>
document.addEventListener('DOMContentLoaded', function () {
    const favBtn = document.getElementById('favouriteBtn');
    const favIcon = document.getElementById('favouriteIcon');
const routeID = "<?= htmlspecialchars($_GET['ID'] ?? '') ?>";


    console.log("Sending route ID:", routeID);

    if (!routeID) return;

    // Check if route is already favourited
    fetch(`check-route-favourite.php?route_id=${routeID}`)
        .then(res => res.json())
        .then(data => {
            if (data.favourited) {
    favIcon.classList.remove('fa-light');
    favIcon.classList.add('fa-solid');
    favIcon.style.color = 'red';
} else {
    favIcon.classList.remove('fa-solid');
    favIcon.classList.add('fa-light');
    favIcon.style.color = 'black';
}
        });

    favBtn.addEventListener('click', () => {
        console.log('saving');
        fetch('route-favourite.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `route_id=${routeID}`
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
              if (data.favourited) {
    favIcon.classList.remove('fa-light');
    favIcon.classList.add('fa-solid');
    favIcon.style.color = 'red';
} else {
    favIcon.classList.remove('fa-solid');
    favIcon.classList.add('fa-light');
    favIcon.style.color = 'black';
}
            }
        });
    });
});
        

</script>




<script>
function toggleKitBox(header) {
  const box = header.closest('.kit-box');
  box.classList.toggle('open');
}
    
    
</script>




<script>
document.addEventListener('DOMContentLoaded', () => {
  applyUnitSettings(unitSystem); // use from earlier script
});

function applyUnitSettings(unit) {
  document.querySelectorAll(".distance").forEach(el => {
    const meters = parseFloat(el.dataset.meters);
    if (!isNaN(meters)) {
      el.textContent = unit === "Metric"
        ? (meters / 1000).toFixed(2) + " km"
        : (meters * 3.28084 / 5280).toFixed(2) + " mi";
    }
  });

  document.querySelectorAll(".elevation").forEach(el => {
    const meters = parseFloat(el.dataset.meters);
    if (!isNaN(meters)) {
      el.textContent = unit === "Metric"
        ? Math.round(meters) + " m"
        : Math.round(meters * 3.28084) + " ft";
    }
  });
}
    


document.addEventListener("DOMContentLoaded", () => {
  new Swiper(".mySwiper", {
    loop: true,

    pagination: {
      el: ".swiper-pagination",
      clickable: true
    },

    slidesPerView: 1,
    spaceBetween: 0,

    grabCursor: true,
    resistanceRatio: 0.85
  });
});
</script>


<script>
document.addEventListener('DOMContentLoaded', () => {
  const galleryModal = document.getElementById('galleryModal');
  if (!galleryModal) return;

  galleryModal.addEventListener('show.bs.modal', () => {
    try {
      const sheetClose = window.parent.document.querySelector('.sheet-close');
      if (sheetClose) sheetClose.style.display = 'none';
    } catch (e) {}
  });

  galleryModal.addEventListener('hidden.bs.modal', () => {
    try {
      const sheetClose = window.parent.document.querySelector('.sheet-close');
      if (sheetClose) sheetClose.style.display = '';
    } catch (e) {}
  });
});
</script>
<script>
(function () {
  const modal = document.getElementById("fullscreenModal");
  if (!modal) return;

  let startX = 0;
  let startY = 0;
  let isSwiping = false;

  const SWIPE_THRESHOLD = 40; // px

  modal.addEventListener("touchstart", e => {
    if (e.touches.length !== 1) return;

    const t = e.touches[0];
    startX = t.clientX;
    startY = t.clientY;
    isSwiping = true;
  }, { passive: true });

  modal.addEventListener("touchmove", e => {
    if (!isSwiping || e.touches.length !== 1) return;

    const t = e.touches[0];
    const dx = t.clientX - startX;
    const dy = t.clientY - startY;

    // Ignore vertical swipes
    if (Math.abs(dy) > Math.abs(dx)) {
      isSwiping = false;
      return;
    }

    // Prevent page scroll during horizontal swipe
    e.preventDefault();
  }, { passive: false });

  modal.addEventListener("touchend", e => {
    if (!isSwiping) return;

    const t = e.changedTouches[0];
    const dx = t.clientX - startX;

    if (Math.abs(dx) > SWIPE_THRESHOLD) {
      if (dx < 0) {
        changeFullscreen(1);   // swipe left → next
      } else {
        changeFullscreen(-1);  // swipe right → prev
      }
    }

    isSwiping = false;
  });
})();
</script>

<script>
const imageInput = document.getElementById('imageInput');
const imageGrid  = document.getElementById('imageGrid');

let selectedImages = [];      // new uploads (File objects)
let deletedImageIds = [];     // existing image IDs to delete

// 🔁 SINGLE render function
function renderImages() {
  // remove all tiles except add-tile
  imageGrid.querySelectorAll('.image-tile').forEach(el => el.remove());

  // 1️⃣ Existing images
  existingImages.forEach(img => {
    if (deletedImageIds.includes(img.id)) return;

    const tile = document.createElement('div');
    tile.className = 'image-tile';

    const image = document.createElement('img');
    image.src = img.src;

    const remove = document.createElement('div');
    remove.className = 'image-remove';
    remove.innerHTML = '&times;';
    remove.onclick = () => {
      if (!deletedImageIds.includes(img.id)) {
        deletedImageIds.push(img.id);
      }
      renderImages();
    };

    tile.appendChild(image);
    tile.appendChild(remove);
    imageGrid.insertBefore(tile, imageGrid.firstChild);
  });

  // 2️⃣ New images
  selectedImages.forEach((file, index) => {
    const tile = document.createElement('div');
    tile.className = 'image-tile';

    const image = document.createElement('img');
    image.src = URL.createObjectURL(file);

    const remove = document.createElement('div');
    remove.className = 'image-remove';
    remove.innerHTML = '&times;';
    remove.onclick = () => {
      selectedImages.splice(index, 1);
      renderImages();
    };

    tile.appendChild(image);
    tile.appendChild(remove);
    imageGrid.insertBefore(tile, imageGrid.firstChild);
  });
}

// ➕ Add new images
imageInput.addEventListener('change', () => {
  [...imageInput.files].forEach(file => {
    selectedImages.push(file);
  });
  imageInput.value = '';
  renderImages();
});

// 🪟 Modal open hook
function openEditRouteModal(){
  closeOptionsSheet(); // close the action sheet first

  const modal = document.getElementById('editRouteModal');
  if (!modal) return;

  modal.style.display = 'flex';
  document.body.classList.add('modal-open');

  renderImages();
}
</script>
    
   <script>
function deleteActivity() {

  if (!confirm("Are you sure you want to delete this activity? This cannot be undone.")) {
    return;
  }

  fetch("new-completed-route.php?ID=<?= (int)$ActivityID ?>", {
    method: "POST",
    headers: {
      "Content-Type": "application/x-www-form-urlencoded"
    },
    body: "delete_activity=<?= (int)$ActivityID ?>"
  })
  .then(res => res.text())
  .then(data => {

    if (data.trim() === "success") {

      if (window.parent) {

        // 🔥 Reload parent FIRST
        window.parent.location.reload();

        // 🔥 Then close this sheet
        if (typeof window.parent.closeTopSheet === "function") {
          window.parent.closeTopSheet();
        }
      }

    } else {
      alert("Delete failed:\n" + data);
    }

  })
  .catch(err => {
    alert("An error occurred while deleting.\n" + err);
  });

}
</script>

<script>
function shareRoute() {
  const routeToken = <?= json_encode($route_token) ?>;
  const rand = Math.random().toString(36).slice(2, 12);

  const url = `share-completed-route.php?token=${encodeURIComponent(routeToken)}&Rand=${encodeURIComponent(rand)}`;

  // If this page is already inside a parent sheet system
  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet(url, "Share activity");
    return;
  }

  // Standalone fallback
  if (typeof window.openSheet === "function") {
    window.openSheet(url, "Share activity");
    return;
  }

  // Last fallback
  window.location.href = url;
}
</script>
