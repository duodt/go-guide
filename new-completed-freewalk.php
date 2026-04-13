<?php

require_once __DIR__ . '/includes/config.php';

// ini_set('display_errors', 1); ini_set('display_startup_errors', 1); error_reporting(E_ALL);

ob_start();
header('Content-Type: text/html; charset=utf-8');

$ActivityID     = (int)($_GET['ID'] ?? 0);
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
if (!$user_token) {
  header("location:login.php");
  exit;
}

$userRes = mysqli_query($db, "
  SELECT u.*
  FROM session_tokens s
  JOIN users u ON u.id = s.user_id
  WHERE s.session_token = '$user_token'
");
$user = mysqli_fetch_assoc($userRes);
if (!$user) die('Invalid session');

$user_logged_in = (int)$user['id'];
$premium        = (int)$user['premium'];
$units          = $user['units'] ?? 'Metric';

/* =====================================================
   GUARANTEED VISIBILITY DEFAULTS (CRITICAL)
===================================================== */
$visibility        = 'Public';
$visibilityIcon    = 'fa-users';
$visibilityLabel   = 'Public';




/* =========================
   DELETE ACTIVITY
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_activity'])) {

    $deleteId = (int)$_POST['delete_activity'];

    // Make sure this activity belongs to the logged in user
    $check = $db->prepare("
        SELECT id 
        FROM user_freewalk_activity 
        WHERE id = ? AND user_id = ?
        LIMIT 1
    ");
    $check->bind_param("ii", $deleteId, $user_logged_in);
    $check->execute();
    $check->store_result();

    if ($check->num_rows === 0) {
        http_response_code(403);
        echo "Not allowed";
        exit;
    }

    // Delete related images first
    $delImages = $db->prepare("
        DELETE FROM user_freewalk_images 
        WHERE route_id = ? AND user_id = ?
    ");
    $delImages->bind_param("ii", $deleteId, $user_logged_in);
    $delImages->execute();

    // Delete activity
    $del = $db->prepare("
        DELETE FROM user_freewalk_activity 
        WHERE id = ? AND user_id = ?
        LIMIT 1
    ");
    $del->bind_param("ii", $deleteId, $user_logged_in);
    $del->execute();

    echo "success";
    exit;
}



/* =========================
   FREEWALK ACTIVITY (SOURCE OF TRUTH)
========================= */
$actRes = mysqli_query($db, "
  SELECT *
  FROM user_freewalk_activity
  WHERE id = '$ActivityID'
");
$activity = mysqli_fetch_assoc($actRes);
if (!$activity) die('Activity not found');

$activityOwnerId = (int)$activity['user_id'];
$canEdit         = ($user_logged_in === $activityOwnerId);

$route_id    = (int)$activity['route_id'];     // legacy usage (open buttons etc)
$route_token = $activity['route_token'];       // maps / charts

$activityDistance  = trim($activity['distance_travelled'] ?? '');
$activityElevation = trim($activity['elevation_gain'] ?? '');
$activityTime      = trim($activity['time_taken'] ?? '');
$activityPeaks     = (int)($activity['log_peaks'] ?? 0);

$distanceKm = (float)($activity['distance_travelled'] ?? 0);
$timeTaken  = trim($activity['time_taken'] ?? '');

$pausedSeconds = (int)($activity['paused_seconds'] ?? 0);
$pausedText = formatPausedDuration($pausedSeconds);

/* =========================
   AVERAGE SPEED (UNCHANGED)
========================= */
$avgSpeed = null;
if ($distanceKm > 0 && $timeTaken !== '') {
  $parts = array_map('intval', explode(':', $timeTaken));
  [$h, $m, $s] = array_pad($parts, 3, 0);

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
    fwa.*,
    upp.file_url AS profile_pic
  FROM user_freewalk_activity fwa
  LEFT JOIN user_profile_pics upp 
    ON upp.user_id = fwa.user_id
   AND upp.approved = 1
   AND (upp.image_deleted IS NULL OR upp.image_deleted = 0)
  WHERE fwa.id = '$ActivityID'
  ORDER BY upp.timestamp DESC
  LIMIT 1
");

$activityMeta = mysqli_fetch_assoc($activityMetaRes);

/* ---- visibility (freewalk column is `visibilty` typo) ---- */
$visibility = trim((string)($activityMeta['visibilty'] ?? 'Public'));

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

/* ---- profile pic ---- */
$profilePic = !empty($activityMeta['profile_pic'])
  ? absImg($activityMeta['profile_pic'])
  : 'https://app.local-tourist.co.uk/new/avatar-default.png';

/* ---- times ---- */
$startTime = $activityMeta['start_time']
  ? new DateTime($activityMeta['start_time'])
  : null;

$endTime = $activityMeta['end_time']
  ? new DateTime($activityMeta['end_time'])
  : null;

/* =========================
   FREEWALK LABEL / PREVIEW
========================= */
$walk_name     = $activity['route_name'] ?? 'Walk';
$preview_image = $activity['preview_image'] ?? '';
$fallbackImage = 'https://app.local-tourist.co.uk/staging/AddPhotosHR.png';

/* =========================
   IMAGE HELPERS (UNCHANGED)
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

function imgKey($full) {
  return sha1($full);
}

/* =========================
   BUILD IMAGE SET (FREEWALK ONLY)
========================= */
$allImages     = [];
$seen          = [];
$hasRealImages = false;

$pics = mysqli_query($db, "
  SELECT image_file
  FROM user_freewalk_images
  WHERE route_id = '$ActivityID'
    AND user_id = '{$activity['user_id']}'
    AND approved = 1
  ORDER BY uploaded_at DESC
");

while ($row = mysqli_fetch_assoc($pics)) {
  $full = absImg($row['image_file']);
  if (!$full || !isRealImageFile($full)) continue;

  $k = imgKey($full);
  if (isset($seen[$k])) continue;
  $seen[$k] = true;

  $hasRealImages = true;
  $allImages[] = [
    'full'  => $full,
    'thumb' => $full
  ];
}

/* ---- fallback only if no real images ---- */
if (!$hasRealImages) {
  $img = absImg($preview_image ?: $fallbackImage);
  $allImages[] = [
    'full'  => $img,
    'thumb' => $img
  ];
}

/* =========================
   VIEW LOG
========================= */
mysqli_query($db, "
  INSERT INTO user_activity (user_id, activity_type, module, subject_id)
  VALUES ('$user_logged_in', 'Activity View', 'Freewalk', '$ActivityID')
");

/* =========================
   DISPLAY HELPERS
========================= */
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
  if ($val === null || $val === '' || $val === '0' || $val === '0.0') return '-';
  return htmlspecialchars($val) . $suffix;
}

function formatPace($distanceKm, $timeTaken) {
  if ($distanceKm <= 0 || !$timeTaken) return '-';

  $parts = array_map('intval', explode(':', $timeTaken));
  [$h, $m, $s] = array_pad($parts, 3, 0);

  $totalSeconds = ($h * 3600) + ($m * 60) + $s;
  if ($totalSeconds <= 0) return '-';

  $secondsPerKm = $totalSeconds / $distanceKm;
  $paceMin = floor($secondsPerKm / 60);
  $paceSec = round($secondsPerKm % 60);
  if ($paceSec === 60) { $paceMin++; $paceSec = 0; }

  return sprintf('%d:%02d', $paceMin, $paceSec);
}

function formatPausedDuration($seconds) {
  $seconds = (int)$seconds;

  if ($seconds <= 0) return '';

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


?>



<script>
  const unitSystem = '<?= $units ?>'; // 'Metric' or 'Imperial'
  
  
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

  <!-- =========================
       STYLES (KEEP ALL)
  ========================== -->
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
      width: 49%;
      background: #ed5f1e;
      color: #fff;
      padding: 14px;
      font-weight: 600;
      border: none;
      border-radius: 12px;
      font-size: 14px;
      border: 1px solid #ed5f1e;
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
      height: 200;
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
      height: 300px;
      object-fit: cover;
      min-height: 280px;
    }

    .all-photos-btn {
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
      transition: transform 0.3s ease;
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

    .btn-open {
      background: #fff;
      color: #000;
      border: 1px solid #000;
      width: 49%;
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
      scroll-margin-top: 100px;
      margin-top: 30px;
    }

    #mapView {
      width: 100%;
      height: 300px;
      border-radius: 10px;
      overflow: hidden;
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
      -webkit-line-clamp: 2;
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
      color: white;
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
      margin-right: 20px;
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

    .trip-popup-content { padding: 20px; }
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
      transform: translateY(100%);
      transition: transform 0.3s ease;
      visibility: hidden;
      z-index: 1001;
      border-top-left-radius: 20px;
      border-top-right-radius: 20px;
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

  <!-- NOTE: your original file had a second <body>. Keeping markup structure otherwise unchanged. -->
  <body>

  <!-- =========================
       THEME OVERRIDES (KEEP)
  ========================== -->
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

    .theme-dark .header .main-bar.sticky-header .header-content .left-content i {color: white !important;}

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

    .header .sticky-header { box-shadow: none !important; }

    /* NOTE: original had a syntax issue here: ".main-bar.sticky-header { {". Kept visually as-is would break parsing.
       Fixing the extra "{" is safe and *only* affects CSS validity (not layout intention). */
    .main-bar.sticky-header {
      box-shadow: none !important;
    }
  </style>

  <!-- Swiper dots style -->
  <style>
    .mySwiper .swiper-pagination-bullet {
      background: rgba(0, 0, 0, 0.6);
      opacity: 1;
      width: 10px;
      height: 10px;
    }

    .mySwiper .swiper-pagination-bullet-active {
      background: #fff;
      border: 2px solid rgba(0, 0, 0, 0.6);
    }

    .mySwiper .swiper-pagination {
      bottom: 14px !important;
    }
  </style>

  <!-- =========================
       HEADER
  ========================== -->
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

          <div class="mid-content" style="text-align:center;width:20%" id="replacemef"><br></div>

          <div class="right-content">
           
            
            <?php if ($canEdit): ?>
 <div class="glass-pill" style='position:fixed;margin-top: 30px;margin-left: -140px;'>
    <span>
      <i class="fa-light fa-share-from-square" onclick="shareRoute()"></i>
    </span>

    <span>
      <i class="fa-light fa-pencil" onclick="openEditActivity()"></i>
    </span>

    <span onclick="openOptionsSheet()">
      <i class="fa fa-ellipsis"></i>

    </span>
  </div>
<?php endif; ?>
            

            <div class="dropdown-menu">
              <a id="" class="favourite-icon"><i class="fa-light fa-image-circle-plus" id="favouriteIcon"></i> Add Media</a>
              <a id="" onclick="openEditActivity()" class="favourite-icon"><i class="fa-light fa-pencil" id="favouriteIcon"></i> Edit Details</a>
            <!--  <a id="" class="favourite-icon"><i class="fa-light fa-heart" id="favouriteIcon"></i> Add to List</a>

              <!-- Removed: Directions link used undefined $startLat/$startLng in the provided file -->

              <a onclick="shareRoute()"><i class="fa-light fa-share-alt"></i> Share</a>
              <a href="" style="color:red"><i class="fa-light fa-trash"></i> Delete</a>
            </div>
          </div>

          <!-- dropdown toggle -->
          <script>
            $(document).ready(function () {
              $('.options-button').click(function (e) {
                e.stopPropagation();
                $('.dropdown-menu').toggle();
              });

              $(document).click(function () {
                $('.dropdown-menu').hide();
              });

              $('.dropdown-menu').click(function (e) {
                e.stopPropagation();
              });
            });
          </script>

          <!-- sticky header scroll behaviour -->
          <script>
            $(document).ready(function () {
              let topbarVisible = false;

              $(document).scroll(function () {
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
          </script>

        </div>
      </div>
    </div>
  </header>

  <!-- back button handler -->
  <script>
    document.addEventListener("DOMContentLoaded", () => {
      const backBtn = document.getElementById("backBtn");
      if (!backBtn) return;

      backBtn.addEventListener("click", (e) => {
        e.preventDefault();

        if (window.parent && typeof window.parent.closeTopSheet === "function") {
          window.parent.closeTopSheet();
          return;
        }

        window.history.back();
      });
    });
  </script>

  <!-- =========================
       SWIPER
  ========================== -->
  <div class="swiper mySwiper" style="height:285px">
    <div class="swiper-wrapper">
      <?php foreach ($allImages as $i => $img): ?>
        <?php if ($i < 5): ?>
          <div class="swiper-slide<?= ($i === 4 && count($allImages) > 5) ? ' position-relative' : '' ?>">
            <img
              src="<?= htmlspecialchars($img['full']) ?>"
              data-full="<?= htmlspecialchars($img['full']) ?>"
              class="open-gallery"
              loading="<?= $i === 0 ? 'eager' : 'lazy' ?>"
              style="width:100%; height:285px; object-fit:cover; <?= ($i === 4 && count($allImages) > 5) ? 'filter:brightness(0.4);' : '' ?>"
            >
            <?php if ($i === 4 && count($allImages) > 5): ?>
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
        You took a pause for <strong><?= htmlspecialchars($pausedText) ?> during this activity</strong>.
      </div>
    </div>
  </div>
<?php endif; ?>
  <!-- =========================
       ACTIVITY HEADER
  ========================== -->
  <div style="display:flex; gap:14px; padding:16px 16px 6px 16px; align-items:center;margin-top:28px">
    <img
      src="<?= htmlspecialchars($profilePic) ?>"
      alt="User"
      style="width:68px;height:68px;border-radius:50%;object-fit:cover;flex-shrink:0;margin-top:-6px;"
    >

    <div style="flex:1">
     <?php
$timeOfDay = ucfirst(trim($activity['time_of_day'] ?? ''));
$customTitle = trim($activity['route_name'] ?? '');
$headerTitle = $customTitle !== '' ? $customTitle : trim($timeOfDay . ' Track & Go');
?>
<div style="font-size:17px; font-weight:700; line-height:1.2">
  <?= htmlspecialchars($headerTitle) ?>
</div>

      <?php if ($activityDateLine): ?>
        <div style="margin-top:4px; font-size:14px; color:#8a8a8a; font-weight:500">
          <?= htmlspecialchars($activityDateLine) ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div style="display:flex; gap:10px; align-items:center; padding:0 16px 12px 16px; color:#000;margin-top:20px">
    <i class="fa-light <?= $visibilityIcon ?>" style="font-size:18px"></i>
    <span style="font-size:16px; font-weight:600">
      Activity Visibility: <strong><?= htmlspecialchars($visibilityLabel) ?></strong>
    </span>
  </div>

  <!-- =========================
       EDIT IMAGE GRID STYLES (KEEP)
  ========================== -->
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
  </style>

  <!-- =========================
       MAIN CONTENT
  ========================== -->
  <div class="container" style="padding-top:0px !important;">

    <div class="section-divider" style="margin-top:8px"></div>

    <h4 style="margin-top:10px;font-size:22px;margin-bottom:30px;">Completed Activity</h4>

    <div class="info-grid" style="margin-bottom:20px">
      <div>
        Time
        <strong style="font-size:18px;font-weight:900"><?= displayOrDash($activityTime) ?></strong>
      </div>

      <div>
        Distance
        <strong style="font-size:18px;font-weight:900">
          <?= displayOrDash($activityDistance, $units === 'Imperial' ? 'mi' : 'km') ?>
        </strong>
      </div>

      <div>
        Elevation Gain
        <strong style="font-size:18px;font-weight:900">
          <?= displayOrDash($activityElevation, $units === 'Imperial' ? 'ft' : 'm') ?>
        </strong>
      </div>

      <div style="margin-top:10px">
        Average Speed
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

      <div style="margin-top:10px">
        Average Pace
        <strong style="font-size:18px;font-weight:900">
          <?= formatPace($distanceKm, $timeTaken) ?> km
        </strong>
      </div>
    </div>

    <div class="section-divider"></div>

    <style>
      .bullet-line {
        margin-bottom: 0.75em;
        padding-left: 1em;
        text-indent: -0.6em;
      }
    </style>

    <h4 style="font-size:22px;margin-bottom:26px;">Map</h4>

    <iframe
      id="calendar"
      src="completed-freewalk-map.php?Token=<?= $route_token ?>"
      style="width:100%;height:280px;border:0;border-radius:16px;margin-top:-10px"
    ></iframe>

    <div class="tap-hint" style="text-align:center;margin-top:8px">
      <span id="expandMap" style="color:#ec5e1e">See larger map</span> ·
      <span id="gradientMap" style="color:#ec5e1e">Elevation map</span>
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

      gradientBtn.onclick = () => {
        isGradient = !isGradient;

        iframe.src = isGradient
          ? `completed-freewalk-map-gradient.php?Token=<?= $route_token ?>`
          : `completed-freewalk-map.php?Token=<?= $route_token ?>`;

        gradientBtn.textContent = isGradient ? 'Standard map' : 'Elevation map';
      };
    </script>

    <button
      type="button"
      onclick="open3D('<?php echo $_GET['ID']; ?>')"
      style="width:100%;background:#ed5f1e;color:#fff;padding:10px;font-weight:600;border:none;border-radius:10px;font-size:14px;border:1px solid #ed5f1e;margin-top:23px"
    >
      <i class="fa-regular fa-play"></i> &nbsp; 3D Playback
    </button>

    <br>

    <script>
      function open3D(routeId) {
        const params = new URLSearchParams(window.location.search);
        const hasOptions = params.get('options') === '1';

        let url = `freewalk_3d_playback.php?Token=<?php echo $route_token?>&options=1&_cb=${Date.now()}`;
        if (hasOptions) url += '&options=1';

        if (window.parent && typeof window.parent.openSheet === "function") {
          window.parent.openSheet(url, "3D Preview");
          return;
        }

        if (typeof window.openSheet === "function") {
          window.openSheet(url, "3D Preview");
          return;
        }

        window.location.href = url;
      }
    </script>

    <div class="section-divider" style="margin-top:30px"></div>

    <h4 style="font-size:22px;margin-bottom:6px;">Elevation Profile</h4>

    <iframe
      src="completed-freewalk-chart.php?Token=<?= $route_token ?>"
      style="width:100%;height:220px;border:0;border-radius:16px;margin-bottom:20px"
    ></iframe>

    <div class="footer-buttons" style="padding-bottom:30px">
      <button class="btn-download" onclick="openEditActivity()">
        <i class="fa-regular fa-pencil" aria-hidden="true"></i>
        &nbsp;&nbsp; Edit Details
      </button>

      <button class="btn-open" onclick="openOverview(<?= (int)$route_id ?>)">
        <i class="fa-regular fa-location-arrow" aria-hidden="true"></i>
        &nbsp;&nbsp; Open
      </button>

      <br>

      <div id="downloadProgressContainer" style="display:none;width:100%;background:#eee;height:8px;border-radius:4px;overflow:hidden;margin-top:10px">
        <div id="downloadProgressBar" style="width:0%;height:100%;background:#5cb85c;transition:width 0.2s ease"></div>
      </div>
    </div>

  </div><!-- /.container -->

  <script>
    function openOverview(routeId) {
      const params = new URLSearchParams(window.location.search);
      const hasOptions = params.get('options') === '1';

      let url = `route-overview.php?id=${routeId}&r=${Math.random().toString(36).slice(2, 10)}`;
      if (hasOptions) url += '&options=1';

      if (window.parent && typeof window.parent.openSheet === "function") {
        window.parent.openSheet(url, "Route overview");
        return;
      }

      window.location.href = url;
    }
  </script>

  <!-- =========================
       DOWNLOAD / NATIVE BRIDGE (KEEP)
  ========================== -->
  <script>
    const routeId = "<?= htmlspecialchars($_GET['ID'] ?? '') ?>";
    const userId  = "<?= htmlspecialchars($user_logged_in ?? '') ?>";

    function downloadForOffline() {
      const downloadButton = document.getElementById("downloadButton");
      const progressContainer = document.getElementById("downloadProgressContainer");
      const bar = document.getElementById("downloadProgressBar");

      bar.style.width = "0%";
      progressContainer.style.display = "block";
      downloadButton.innerHTML = '<i class="fa fa-spinner fa-spin"></i>&nbsp;';

      if (window.webkit?.messageHandlers?.routeDownloader) {
        window.webkit.messageHandlers.routeDownloader.postMessage({
          type: "downloadRoute",
          routeId: routeId,
          userId: userId
        });
      }

      let percent = 0;
      const interval = setInterval(() => {
        percent += 5;
        if (percent > 100) percent = 100;

        bar.style.width = percent + "%";

        if (percent === 100) {
          clearInterval(interval);
          setTimeout(() => {
            downloadButton.innerHTML = '<i class="fa fa-check"></i> Downloaded';
            downloadButton.disabled = true;
          }, 300);

          setTimeout(() => {
            progressContainer.style.display = "none";
          }, 1500);
        }
      }, 120);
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

  <!-- =========================
       GALLERY + FULLSCREEN (KEEP)
  ========================== -->
  <style>
    .offcanvas-body {
      background-color: #000;
      padding: 1rem;
      min-height: 300px;
      overflow-y: auto;
    }

    #allPhotosGrid img { background: #222; }
    #allPhotosGrid .col-4 { padding: 8px; }

    #allPhotosGrid img {
      width: 100%;
      height: auto;
      border-radius: 8px;
      object-fit: cover;
      aspect-ratio: 1 / 1;
    }

    .modal-open { overflow: hidden; }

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
      row-gap: 0px;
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
      gap: 4px;
    }

    .grid li { padding: 0; margin: 0; }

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
      aspect-ratio: 3 / 4;
    }

    .gallery-item img {
      width: 100%;
      height: 100%;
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

    .badge-user { background-color: rgba(0, 0, 0, 0.6); }
    .badge-go-guide { background-color: #ed5f1e; }
  </style>

  <div class="modal fade" id="galleryModal" tabindex="-1" aria-hidden="true" style="background-color:white">
    <div class="modal-dialog modal-fullscreen">
      <div class="modal-content bg-black text-white">
        <div class="modal-body p-0" style="background-color:white;padding:10px !important">
          <i class="fa fa-times fa-lg" style="color:black;margin-top:70px;margin-left:85vw;" data-bs-dismiss="modal"></i>

          <ul class="grid" style="overflow:scroll;margin-top:17px">
            <?php
              $imageExtensions = ['jpg','jpeg','png','gif','webp'];
              $stockFull = absImg($preview_image ?: $fallbackImage);

              $filteredImages = [];
              foreach ($allImages as $img) {
                $full = $img['full'] ?? '';
                if (!$full) continue;

                $ext = strtolower(pathinfo(parse_url($full, PHP_URL_PATH), PATHINFO_EXTENSION));
                if (!in_array($ext, $imageExtensions)) continue;

                $filteredImages[] = $img;
              }

              $hasRealImages = false;
              foreach ($filteredImages as $img) {
                if (($img['full'] ?? '') !== $stockFull) {
                  $hasRealImages = true;
                  break;
                }
              }

              foreach ($filteredImages as $img):
                if ($hasRealImages && ($img['full'] ?? '') === $stockFull) continue;

                $thumb = $img['thumb'];
                $full  = $img['full'];

                $isStock = ($full === $stockFull);
                $sourceLabel = $isStock ? 'Go Guide Stock Image' : 'Your Image';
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
      padding-bottom: 50px;
    }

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

  <div id="fullscreenModal" class="modal" style="display:none;position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.95);z-index:9999;align-items:center;justify-content:center;flex-direction:column;">
    <span class="close cursor" onclick="closeFullscreen()" style="position:absolute;top:60px;right:20px;font-size:30px;color:white;cursor:pointer;">&times;</span>

    <a class="prev" onclick="changeFullscreen(-1)" style="color:white;font-size:40px;position:absolute;left:20px;">&#10094;</a>
    <a class="next" onclick="changeFullscreen(1)" style="color:white;font-size:40px;position:absolute;right:20px;">&#10095;</a>

    <div id="fullscreenLoader" style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;z-index:10001;pointer-events:none;">
      <div class="fs-spinner"></div>
    </div>

    <img id="fullscreenImage" src="" style="max-width:95vw;max-height:90vh;border-radius:10px;box-shadow:0 0 20px rgba(0,0,0,0.5)">
  </div>

  <div id="videoFullscreenModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.95);z-index:9999;align-items:center;justify-content:center;">
    <span onclick="closeVideoFullscreen()" style="position:absolute;top:60px;right:20px;font-size:30px;color:white;cursor:pointer;">&times;</span>

    <video id="fullscreenVideo" controls autoplay playsinline style="max-width:95vw;max-height:90vh;border-radius:12px"></video>
  </div>





<script>
    
    let actionSheet;

document.addEventListener("DOMContentLoaded", function () {
  actionSheet = document.getElementById('actionSheet');
});

function openOptionsSheet(){
  document.documentElement.classList.add('sheet-open');
  if (actionSheet) {
    actionSheet.setAttribute('aria-hidden', 'false');
  }
}

function closeOptionsSheet(){
  document.documentElement.classList.remove('sheet-open');
  if (actionSheet) {
    actionSheet.setAttribute('aria-hidden', 'true');
  }
  document.activeElement?.blur();
}


</script>



<!-- Backdrop -->
<div id="optionsBackdrop" class="options-backdrop"></div>
<!-- Bottom Sheet -->
<div id="actionSheet" class="action-sheet" role="dialog" aria-modal="true" aria-hidden="true">
  

  <div class="sheet-card">
    <button class="sheet-item" type="button" onclick="openEditActivity()">
     Edit Details
    </button>

    <button class="sheet-item" type="button"  onclick="openEditActivity()">
      Add Media
    </button>

    <!--<button class="sheet-item" type="button">
      Add to List
    </button>
-->
   
    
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
    // Make this safe even if not declared elsewhere
    let fullscreenImages = [];

    let currentFullscreenIndex = 0;

    function openFullscreen(index) {
      if (!fullscreenImages.length) return;

      currentFullscreenIndex = index;

      const modal  = document.getElementById('fullscreenModal');
      const img    = document.getElementById('fullscreenImage');
      const loader = document.getElementById('fullscreenLoader');

      modal.style.display = 'flex';
      loader.style.display = 'flex';

      const src = fullscreenImages[currentFullscreenIndex];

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

      const galleryModal = document.getElementById('galleryModal');
      const galleryIsOpen =
        galleryModal &&
        (galleryModal.classList.contains('show') || galleryModal.style.display === 'block');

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

      if (currentFullscreenIndex < 0) currentFullscreenIndex = fullscreenImages.length - 1;
      if (currentFullscreenIndex >= fullscreenImages.length) currentFullscreenIndex = 0;

      const img    = document.getElementById('fullscreenImage');
      const loader = document.getElementById('fullscreenLoader');
      const src    = fullscreenImages[currentFullscreenIndex];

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

      fullscreenImages = Array.from(document.querySelectorAll(".gallery-thumb"))
        .map(i => i.dataset.full || i.src);

      const clickedSrc = img.dataset.full || img.src;
      const index = fullscreenImages.indexOf(clickedSrc);
      if (index === -1) return;

      openFullscreen(index);
    });

    function openVideoFullscreen(src) {
      const modal = document.getElementById("videoFullscreenModal");
      const video = document.getElementById("fullscreenVideo");

      video.src = src;
      modal.style.display = "flex";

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

      try {
        const sheetClose = window.parent.document.querySelector('.sheet-close');
        if (sheetClose) sheetClose.style.display = '';
      } catch(e) {}
    }
  </script>

  <script>
    document.addEventListener("DOMContentLoaded", () => {
      document.querySelectorAll(".open-gallery").forEach(el => {
        el.addEventListener("click", e => {
          e.preventDefault();
          e.stopPropagation();

          const modalEl = document.getElementById("galleryModal");
          const modal = new bootstrap.Modal(modalEl);
          modal.show();
        });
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
    (function () {
      const modal = document.getElementById("fullscreenModal");
      if (!modal) return;

      let startX = 0;
      let startY = 0;
      let isSwiping = false;

      const SWIPE_THRESHOLD = 40;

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

        if (Math.abs(dy) > Math.abs(dx)) {
          isSwiping = false;
          return;
        }

        e.preventDefault();
      }, { passive: false });

      modal.addEventListener("touchend", e => {
        if (!isSwiping) return;

        const t = e.changedTouches[0];
        const dx = t.clientX - startX;

        if (Math.abs(dx) > SWIPE_THRESHOLD) {
          if (dx < 0) changeFullscreen(1);
          else changeFullscreen(-1);
        }

        isSwiping = false;
      });
    })();
  </script>
<script>
function openEditActivity() {
  const params = new URLSearchParams(window.location.search);
  const hasOptions = params.get('options') === '1';

  let url = `freewalk-edit-details.php?ID=<?= (int)$ActivityID ?>&r=${Math.random().toString(36).slice(2, 10)}`;
  if (hasOptions) url += '&options=1';

  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet(url, "Edit details");
    return;
  }

  window.location.href = url;
}
</script>
    
    <script>
function deleteActivity() {

  if (!confirm("Are you sure you want to delete this activity? This cannot be undone.")) {
    return;
  }

  fetch("new-completed-freewalk.php?ID=<?= (int)$ActivityID ?>", {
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

        // 🔥 Then close sheet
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



</div><!-- /.page-wraper -->
</body>
</html>
<script>
function shareRoute() {
  const routeToken = <?= json_encode($route_token) ?>;
  const rand = Math.random().toString(36).slice(2, 12);

  const url = `share-freewalk.php?token=<?= $route_token ?>&Rand=${encodeURIComponent(rand)}`;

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