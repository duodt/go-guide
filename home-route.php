<?php 
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/repositories/routes.php';

ob_start();
header('Content-Type: text/html; charset=utf-8');
$RouteID=$_GET['ID'];
$showBackButton = isset($_GET['options']) && $_GET['options'] == 1;
?>

<script>
window.onRouteSavedSuccessfully = window.onRouteSavedSuccessfully || function(r){};
window.updateDownloadProgress = window.updateDownloadProgress || function(p){};
window.onRouteAlreadySaved = window.onRouteAlreadySaved || function(r){};
window.onDownloadFailed = window.onDownloadFailed || function(m){};
window.checkIfRouteDownloaded = window.checkIfRouteDownloaded || function(r){};
</script>

<?php
$token = bin2hex(random_bytes(16)); // 16 bytes = 32 hex characters 
    
$ID = $_GET['ID'] ?? 0;

// Connect to DB (you already have this)
$db = goguide_db();
if ($db->connect_error) {
    die("Unable to connect database: " . $db->connect_error);
}
$db->set_charset("utf8mb4");
// Fetch images for the route
$Userpics = mysqli_query($db, "
 SELECT image_file AS img, thumbnail_path, reduced_image
FROM route_pics
WHERE route_id = '$ID'
  AND approved = 1
  AND (image_deleted IS NULL OR image_deleted = 0)


  UNION ALL

  SELECT wrri.file_path AS img, wrri.thumbnail_path, wrri.reduced_image
FROM walking_route_rating_images wrri
JOIN walking_route_ratings wrr ON wrri.rating_id = wrr.id
WHERE wrr.route_id = '$ID'
  AND wrri.approved = 1
  AND (wrri.media_deleted IS NULL OR wrri.media_deleted = '')
") or die('Error!' . mysqli_error($db));


$src = trim($src);

if ($src !== '' && !preg_match('/^https?:\/\//', $src)) {
  $src = "https://app.local-tourist.co.uk/new/" . ltrim($src, '/');
}


$hasPics = mysqli_num_rows($Userpics) > 0;

// If no images, use fallback
$fallbackImage = 'https://app.local-tourist.co.uk/new/images/placeholderImage3.png';



$auth = goguide_auth_user('login.php');
$user_token = $auth['token'];
$user_logged_in = (int)$auth['user_id'];
$currentUser = $auth['user'];
$first_name = $currentUser['first_name'] ?? '';
$last_name = $currentUser['last_name'] ?? '';
$picture = $currentUser['picture'] ?? goguide_default_profile_picture();
$premium = $currentUser['premium'] ?? 0;
$units = $currentUser['units'] ?? '';

$RouteID=$_GET['ID'];




function haversineDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371; // in km

    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon/2) * sin($dLon/2);

    $c = 2 * atan2(sqrt($a), sqrt(1-$a));

    return $earthRadius * $c; // returns distance in km
}

$trackPoints = [];
$result = mysqli_query($db, "SELECT lat, lon FROM tracks WHERE route_id = '$RouteID' ORDER BY idx ASC");

while ($row = mysqli_fetch_assoc($result)) {
    $trackPoints[] = [$row['lat'], $row['lon']];
}

$totalDistance = 0;
for ($i = 1; $i < count($trackPoints); $i++) {
    $point1 = $trackPoints[$i - 1];
    $point2 = $trackPoints[$i];
    $totalDistance += haversineDistance($point1[0], $point1[1], $point2[0], $point2[1]);
}


$routeDetail = goguide_route_detail((int)$RouteID) ?? [];
$row = $routeDetail;
$walk_name =$row ['name'];
$walk_description =$row ['description'];
$short_walk_description =$row ['short_description'];
$location_id =$row ['location_id'];
$difficulty=$row['difficulty'];
$rating=$row['rating'];
$region=$row['region'];
$preview_image=$row['preview_image'];
$elevation_gain=$row['google_elevation_gain'];
$needs=$row['needs'];
$RouteType=$row['routeType'];
$user_drawn=$row['user_drawn'];
$created_by=$row['created_by'];
$suitability=$row['suitability'];
$suitabilityArray = explode(',', $suitability ?? '');
$attractions=$row['attractions'];
$attractionsArray = explode(',', $attractions ?? '');
$distance = $totalDistance;


if($rating=='Moderate'){$ratingType='primary';}
if($rating=='Easy'){$ratingType='success';}
if($rating=='Difficult'){$ratingType='danger';}

 if($difficulty=='Easy'){$difficultybadge='success';}
                        if($difficulty=='Moderate'){$difficultybadge='warning';}
                        if($difficulty=='Hard'){$difficultybadge='danger';}

$descSource = $walk_description ?? '';
if (strlen($descSource) > 50) {
    $pos = strpos($descSource, ' ', 50);
    if ($pos === false) {
        $Desc = $descSource; // No space found after 50th char
    } else {
        $Desc = substr($descSource, 0, $pos);
    }
} else {
    $Desc = $descSource;
}

$result = $db->query("SELECT idx FROM tracks where route_id='$RouteID' order by idx asc");

$StartL=mysqli_query($db, "SELECT * FROM tracks where route_id='$RouteID' order by idx asc limit 1")or die('Error!' . mysqli_error($db));
$row = mysqli_fetch_array($StartL);										 
$startLat =$row ['lat'];
$startLng =$row ['lon'];

$EndtL=mysqli_query($db, "SELECT * FROM tracks where route_id='$RouteID' order by idx desc limit 1")or die('Error!' . mysqli_error($db));
$row = mysqli_fetch_array($EndtL);										 
$EndLat =$row ['lat'];
$EndLng =$row ['lon'];

$Ratings=mysqli_query($db, "select * from walking_route_ratings where route_id='$RouteID'")or die('Error!' . mysqli_error($db));
$AllRatings=mysqli_num_rows($Ratings);

$SumRating=mysqli_query($db, "select sum(rating) as total from walking_route_ratings where route_id='$RouteID'")or die('Error!' . mysqli_error($db));
$row = mysqli_fetch_array($SumRating);										 
$TotalRating =$row ['total'];

$RatingAverage = ($AllRatings > 0) ? ($TotalRating / $AllRatings) : 0;



$sql0 = "INSERT INTO user_activity (user_id, activity_type, module, subject_id)
VALUES ('$user_logged_in', 'View', 'Route', '$RouteID')";
if ($db->query($sql0) === TRUE) { } else { }
$row = $routeDetail;
$walk_name =$row ['name'];
$walk_description =$row ['description'];
$short_walk_description =$row ['short_description'];
//$distance =$row ['distance'];
$difficulty=$row['difficulty'];
$rating=$row['rating'];
$preview_image=$row['preview_image'];
$url_to_route=$row['url_to_route'];
$no_reviews=$row['no_reviews'];
$RouteType=$row['routeType'];
$suitability=$row['suitability'];
$location_name=$row['location_name'];
$suitabilityArray = explode(',', $suitability);
$attractions=$row['attractions'];
$attractionsArray = explode(',', $attractions);




switch ($RouteType) {
    case 'Circular':
        $TypeIcon = 'arrows-repeat'; // 🔁
        break;
    case 'Out and Back':
        $TypeIcon = 'arrows-left-right'; // ↔
        break;
    case 'Point to Point':
        $TypeIcon = 'arrow-right'; // →
        break;
    default:
        $TypeIcon = 'minus'; // fallback icon
}
?>

<?php
/**
 * Decode repeatedly-encoded HTML entities, fix common mojibake,
 * strip any HTML tags, normalise whitespace. DB is untouched.
 */
function clean_text_for_view(string $s): string {
    // 1) Trim and normalise line endings
    $s = str_replace(["\r\n", "\r"], "\n", trim($s));

    // 2) Repeatedly decode entities (handles &amp;amp;amp;rsquo; → ’)
    $prev = null; $i = 0;
    while ($s !== $prev && $i < 6) {
        $prev = $s;
        // decode both named (&rsquo;) and numeric (&#8217;) entities
        $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $i++;
    }

    // 3) Fix common UTF-8 mojibake that slipped in as Windows-1252
    $map = [
        "â€™" => "’", "â€˜" => "‘",
        "â€œ" => "“", "â€" => "”", "â€�" => "”",
        "â€“" => "–", "â€”" => "—",
        "â€¢" => "•",
        "Â "  => " ",  // stray non-breaking space
    ];
    $s = strtr($s, $map);

    // 4) Strip any remaining HTML tags (keeps plain text only)
    $s = strip_tags($s);

    // 5) Collapse excessive spaces but keep paragraphs/new lines
    //    (collapse 3+ newlines to 2, multiple spaces to single)
    $s = preg_replace("/\n{3,}/", "\n\n", $s);
    $s = preg_replace("/[ \t]{2,}/", " ", $s);

    // 6) Trim again
    return trim($s);
}

// ------- after you load from DB -------
$walk_description_raw = $row['description'] ?? '';
$short_walk_description_raw = $row['short_description'] ?? '';
$needs_raw = $row['needs'] ?? '';

// Clean for display (no DB writes)
$walk_description = clean_text_for_view($walk_description_raw);
$short_walk_description = clean_text_for_view($short_walk_description_raw);
$needs = clean_text_for_view($needs_raw);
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
 <script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
     <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
    
</head>   
<body class="bg-white">
<div class="page-wraper"> 
    
   
    <?php
    function shorten($string, $maxLength) {
    return substr($string, 0, $maxLength);
}
    
    $url = "https://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
$query_string = parse_url($url, PHP_URL_QUERY);
    
    ?>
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
  height: 450px;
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
    height: 450px;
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
        
            <div class="container" style="background-color:transparent">
                <div class="header-content">
                    
                    
                    <div class="left-content">
                   


                    </div>
                    
                    
                    <div class="mid-content" style="text-align:center;width:20%" id='replacemef'><br>
                    

                    </div>
                    
                    
                      <div class="right-content"> 

 <div class="glass-pill" style='position:fixed;margin-top: 30px;margin-left: -150px;'>
    <span><a href="https://maps.apple.com/?daddr=<?php echo $startLat ?>,<?php echo $startLng ?>&dirflg=d" target="_parent">
      <i class="fa-light fa-location-arrow"></i></a>
    </span>

    <span  onclick="shareRoute()">
      <i class="fa-light fa-share-from-square"></i>
    </span>

    <span onclick="openOptionsSheet()">
      <i class="fa fa-ellipsis"></i>

    </span>
  </div>
                          
                          
                          

                         <!-- <div class='movemedown options-dropdown' style='padding:10px;margin-top:10px;background-color:white;border-radius:12px;font-weight:normal;font-size:12px;height:40px;width:auto;text-align:center;padding-top:8px'>
                          <span style="z-index:99999999999;color:black;font-size:14px;margin-bottom:12px" class='options-button'>Route Options <i class='fa-light fa-chevron-down' style="font-size:14px;color:black"></i></span>
                          </div>
-->

<div class="dropdown-menu">
 <a href="https://maps.apple.com/?daddr=<?php echo $startLat ?>,<?php echo $startLng ?>&dirflg=d" target="_parent">     <i class="fa-light fa-location-arrow"></i> Directions</a>
<?php if($premium==1){?><a href="#" onclick="openTripPopup()"><i class="fa-light fa-suitcase"></i> Add to trip</a><?php } else { ?> <a href="upgrade.php"><i class="fa-light fa-suitcase"></i> Add to trip</a><?php } ?>
<a  id="favouriteBtn" class="favourite-icon"><i class="fa-light fa-heart" id='favouriteIcon'></i> Save</a>
<a  onclick="shareRoute()"><i class="fa-light fa-share-alt"></i> Share</a>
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

    
<?php
$previewFilename = basename($preview_image);
?>
<?php
// Build unified image list
$allImages = [];
$seen = [];

// Add preview image first (if set)
// Add preview image first (or fallback if missing)
$previewSrc = $preview_image ?: $fallbackImage;

$previewFull = preg_match('/^https?:\/\//', $previewSrc)
  ? $previewSrc
  : "https://app.local-tourist.co.uk/new/" . ltrim($previewSrc, '/');

$allImages[] = [
  'full'  => $previewFull,
  'thumb' => $previewFull
];

$seen[] = basename($previewFull);


// Fetch additional images from all sources
$imageQuery = mysqli_query($db, "
  (
    SELECT 
      image_file AS img,
      thumbnail_path,
      reduced_image
    FROM route_pics
    WHERE route_id = '$ID'
      AND approved = 1
      AND (image_deleted IS NULL OR image_deleted = 0)
  )
  UNION ALL
  (
    SELECT 
      wrri.file_path AS img,
      wrri.thumbnail_path,
      wrri.reduced_image
    FROM walking_route_rating_images wrri
    JOIN walking_route_ratings wrr ON wrri.rating_id = wrr.id
    WHERE wrr.route_id = '$ID'
      AND wrri.approved = 1
      AND (wrri.media_deleted IS NULL OR wrri.media_deleted = '')
  )
  UNION ALL
  (
    SELECT 
      file_location AS img,
      thumbnail_path,
      reduced_image
    FROM route_files
    WHERE route_id = '$ID'
      AND file_type = 'Image'
  )
") or die('Image fetch error: ' . mysqli_error($db));

// Add images if not duplicate
while ($row = mysqli_fetch_assoc($imageQuery)) {
  $img = trim($row['img']);
  $basename = basename($img);
  if (in_array($basename, $seen)) continue;
  $seen[] = $basename;

 if (!empty($row['reduced_image'])) {
  $fullSrc = preg_match('/^https?:\/\//', $row['reduced_image'])
    ? $row['reduced_image']
    : "https://app.local-tourist.co.uk/new/" . ltrim($row['reduced_image'], '/');
} else {
  $fullSrc = preg_match('/^https?:\/\//', $img)
    ? $img
    : "https://app.local-tourist.co.uk/new/" . ltrim($img, '/');
}



  $allImages[] = [
  'full'  => $fullSrc,
  'thumb' => !empty($row['thumbnail_path'])
    ? "https://app.local-tourist.co.uk/new/" . ltrim($row['thumbnail_path'], '/')
    : $fullSrc
];

}
?>

<!-- Swiper output -->
<div class="swiper mySwiper" style="height:450px">
  <div class="swiper-wrapper">
    <?php foreach ($allImages as $i => $img): ?>
      <?php if ($i < 5): ?>
        <div class="swiper-slide<?= ($i === 4 && count($allImages) > 5) ? ' position-relative' : '' ?>">
          
  

            
           <img
  src="<?= htmlspecialchars($img['full']) ?>"
  data-full="<?= htmlspecialchars($img['full']) ?>"
  class="open-gallery"
  loading="<?= $i === 0 ? 'eager' : 'lazy' ?>"
  style="width:100%; height:450px; object-fit:cover;
         <?= ($i === 4 && count($allImages) > 5) ? 'filter:brightness(0.4);' : '' ?>">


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




      
    <div id="tripOverlay" class="trip-overlay" onclick="closeTripPopup()"></div>

<div id="tripPopup" class="trip-popup">
  <div class="trip-popup-header">
    <span class="trip-popup-title"></span>
    <button class="trip-close-btn" onclick="closeTripPopup()">&times;</button>
  </div>
  <div class="trip-popup-content" id="tripAdd">
  
      
      
               
    <script>
      function shareRoute() {
  if (navigator.share) {
    navigator.share({
      title: 'Check out this route!',
      text: 'Check out this route I just found. Download the Go Guide app today to hike the same route as me.',
      url: 'https://apple.co/47gIqyA'
    })
    .then(() => console.log('✅ Shared'))
    .catch((error) => console.log('❌ Error sharing', error));
  } else {
    alert('Sharing not supported on this browser');
  }
}

      </script>                            
            
              
                
<?php $ID=$_GET['ID'];
$tri=mysqli_query($db, "SELECT * from trip_activities where user_id='$user_logged_in' and company_id='$ID' and activity_type='Route'")or die('Error fetching trip!' . mysqli_error()); 	 
$ExistOnTrpip=mysqli_num_rows($tri); 
?>

               
                    
                       
                      
   <?php $ID=$_GET['ID'];
$offer=mysqli_query($db, "SELECT * from trips where user_id='$user_logged_in'")or die('Error!' . mysqli_error($db)); 
$AllCreatedTrips=mysqli_num_rows($offer);
              if($AllCreatedTrips==0){ echo" <h4 style='font-size:28px;;font-weight:bold;margin-bottom:20px'>Add to a trip</h4>
              
              <br><h6 style='font-weight:400'>You haven't created any trips yet.<br><br><a href='trips.php'>
              <button class='btn btn-primary' type='button' style='width:100%;border:0px;background-color:#ec5e1e;height:40px' > Create &amp; Manage Trips</button></a>";} else {
                
                  echo" <h4 style='font-size:20px;margin-top:-10px;font-weight:bold;margin-bottom:20px'>Select a trip</h4>";
                  echo" <form action='add-route-to-trip.php' method='get' id='AddToTripForm'>";
 ?>
            
        
<input type='hidden' name='id' value='<?php echo $ID ?>'>
                      
                <?php 
for ($ii = 1; $ii <= mysqli_num_rows($offer); $ii++) {            
$row = mysqli_fetch_array($offer);										 
$id =$row ['id'];  
$title =$row ['name']; 
$from_date =$row ['from_date']; 
$to_date =$row ['to_date']; 

$CurrentActivity=$_GET['ID'];

$CheckExisting=mysqli_query($db, "SELECT * from trip_activities where user_id='$user_logged_in' and trip_id='$id' and company_id='$CurrentActivity'")or die('Error!' . mysqli_error($db)); 
$CheckExistingAll=mysqli_num_rows($CheckExisting);
    


   ?>                         
		
<div class='row' style=';font-size:16px;font-weight:500;margin-bottom:20px'>
    <div class='col-10'><label for='<?php echo $id ?>'> <?php echo $title ?> <?php if($CheckExistingAll!=0){echo"<br><small><i>Already added</i></small>";}?></label></div>
<div class='col-2'><input type='radio' onclick="fillDiv()" name='trip' id='<?php echo $id ?>' value='<?php echo $id ?>' required  <?php if($CheckExistingAll!=0){echo"disabled";}?>></div>
</div>     
      <?php }} ?>
  
     
            <div id='tripDate' ></div>
            <br>

<script>  
function fillDiv(){
$("#tripDate").load("get-trip.php?ID=<?php echo $id ?>");  
return false;  
}
</script>
        <?php if($AllCreatedTrips==0){} else {?>
        <div class="menubar-area" style="position:relative;padding-bottom: 40px;box-shadow: 0 0px 0px 0 rgba(0, 0, 0, 0);margin-top:2px">
		<div class="toolbar-inner menubar-nav" style="display:inline">
		
<div class='row' style="width:100%;margin-left:-50px">
    <div class='col-8 col-md-6' style="padding-left:26px;;font-weight:bold;text-decoration:underline;font-size:16px"><a href='trips.php' style="text-decoration:none">Manage Trips</a></div>
<div class='col-4 col-md-6' style="text-align:right"><button class="btn btn-success" type="submit" style="margin-left:60px;margin-top:-8px;color:white;width:100%;background-color:#ec5e1e;border:0px;height:40px" >Save</button></div>
                        </div>
            

        
            
		</div>
	</div>
                    </form>
                
<?php } ?>
        
           <script>
// this is the id of the form
$("#AddToTripForm").submit(function(e) {

e.preventDefault(); // avoid to execute the actual submit of the form.

var form = $(this);
var actionUrl = form.attr('action');

$.ajax({
type: "GET",
url: actionUrl,
data: form.serialize(), // serializes the form's elements.
success: function(data)
{
$("#tripAdd").html(data);
    
    setTimeout(function() {
    location.reload();
}, 1500);
    
}
});

});</script>

            
    
    
  </div>
</div>


    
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
  WHERE route_id = '$RouteID'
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
      <h4 style="margin-bottom:20px">Edit route</h4>
      <button onclick="closeEditRouteModal()" style="border:none;background:none;font-size:22px">&times;</button>
    </div>

    <form id="editRouteForm">
      <input type="hidden" name="route_id" value="<?= $RouteID ?>">

      <label>Route name</label>
      <input type="text" name="name" class="form-control"
             value="<?= htmlspecialchars($walk_name) ?>" required>

      <label style="margin-top:12px">Route Description</label>
      <textarea name="description" class="form-control" rows="4"><?= htmlspecialchars($walk_description_raw) ?></textarea>

      <label style="margin-top:16px;font-weight:600">Photos</label>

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
    
<div class="container">

    <div class="content">
        
        
        <?php if($created_by==$user_logged_in){echo"<span class='badge badge-primary'>You ";
                                               
                if($user_drawn==1){echo"drew";} else {echo"created";} echo" this route - it can only be viewed by you</span>";}?>
        
        <div class="tab-section" id="overview" style="margin-top:-10px">
      <div class="title" style="margin-top:16px"><?php echo clean_text_for_view($walk_name); ?>
    
         <?php if($created_by==$user_logged_in){?> 
  <i class="fa-light fa-pencil"
     style="font-size:14px;cursor:pointer;margin-left:8px"
     onclick="openEditRouteModal()"></i>
<?php } ?>
</div>
              <?php if($created_by!=$user_logged_in){?> 
      <div class="location"><i class='fa-light fa-map-marker'></i> <?php echo $location_name ?>
            <?php } ?>
            
            <?php if($region!=''){ echo"<span class='badge badge-secondary' style='background-color:#ddd;color:black;font-weight:normal;margin-left:20px'><i class='fa-light fa-trees'></i> $region</span>";}?> 
            </div>

        
        <div class="section-divider"></div>
        
     <div class="info-grid">
  <div><strong class="distance" data-meters="" style="font-size:18px;font-weight:900"></strong>Route Length</div>
  <div><strong class="elevation"  style="font-size:18px;font-weight:900"></strong>Elevation Gain</div>
  <div><strong id="time" style='font-size:18px;font-weight:900'><i class='fa fa-spinner fa-spin'></i></strong>Estimated Time</div>
  <div><strong  style='font-size:18px;font-weight:900'><?php if($difficulty==''){echo"<i class='fa fa-minus'></i>";} else { echo $difficulty; } ?></strong>Difficulty</div>
  <div><strong  style='font-size:18px;font-weight:900'><i class="fa-solid fa-<?= $TypeIcon ?>" style="margin-bottom:10px"></i></strong> Route Type</div>
<?php if($location_id==1){?>  <div><strong id="wainwrights" style='font-size:18px;font-weight:900'><i class='fa fa-spinner fa-spin'></i></strong>Wainwrights</div><?php } else {  ?>
       <div><strong  style='font-size:18px;font-weight:900'>-</strong> Rating</div>
         <?php } ?>
</div>
        
        <div class="section-divider"></div>

            
           <a href="https://maps.apple.com/?daddr=<?php echo $startLat ?>,<?php echo $startLng ?>&dirflg=d" target="_parent">   
    <button class="btn btn-light" style="background-color:white;border:1px solid black;color:black;border-radius:10px;width: 100%; display: flex; align-items: center; justify-content: center;">
        <i class="fa fa-car" style="margin-right: 8px;"></i> Get Directions to Car Park
                            </button></a>
            
   <?php if (!empty($walk_description)): ?>
  <br>
  <div class="description" style="font-size:14px">
    <?= nl2br(htmlspecialchars($walk_description, ENT_QUOTES, 'UTF-8')) ?>
  </div>
<?php endif; ?>

            
            
             
            
            
            
           
    
    

  
        
        
    </div>
    
    
      <style>
        .bullet-line {
  margin-bottom: 0.75em;
  padding-left: 1em;
  text-indent: -0.6em;
}
</style>  
        
        
        
         <div class="tab-section" id="tips">
             
             <?php if($needs!=''){?>
            <div class="kit-box">
  <div class="kit-header" onclick="toggleKitBox(this)">
    What You'll Need
   <span class="chevron"><i class="fas fa-chevron-down"></i></span>
  </div>
  <div class="kit-list" style="padding:14px;border:1px solid #eee">
  <?php
$lines = explode("\n", $needs);
foreach ($lines as $line) {
    $cleanLine = trim($line);

    // normalize common mojibake / entities → real UTF-8
    $map = [
        'â€¢'   => '•',   // bad bullet
        '&bull;' => '•',
        '&#8226;' => '•',

        'â€”'   => '-',   // bad em dash
        '&mdash;' => '-',
        '&#8212;' => '-',

        'â€“'   => '–',   // bad en dash
        '&ndash;' => '–',
        '&#8211;' => '–',

        'â€™'   => '’',   // right single quote
        '&#8217;' => '’',
        '&rsquo;' => '’',

        'â€œ'   => '“',   // left double quote
        '&#8220;' => '“',
        '&ldquo;' => '“',

        'â€�'   => '”',   // right double quote
        '&#8221;' => '”',
        '&rdquo;' => '”',
    ];
    $cleanLine = strtr($cleanLine, $map);

    // strip any leading bullets
    $cleanLine = preg_replace('/^(•)\s*/u', '', $cleanLine);

    // escape HTML (but keep UTF-8 symbols)
    $cleanLine = htmlspecialchars($cleanLine, ENT_NOQUOTES, 'UTF-8');

    // prepend one clean bullet
    echo "<div class='bullet-line'>&bull; $cleanLine</div>";
}

?>
</div>
             </div>
<?php } ?>


              
             
             
        </div>
             
    <?php if ($walk_description!=''){?>      <div class="section-divider" style="margin-top:40px"></div> <?php } ?>
    
    
    
    <div class="tab-section" id="map">
        <link href="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.css" rel="stylesheet">
<script src="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.js"></script>

            <a id="3d"></a>
         <a href="route-overview.php?id=<?= $RouteID ?>&Rand=<?= $token ?><?= $showBackButton ? '&options=1' : '' ?>">
  <div id="mapView"></div>
</a>

                
   <?php if ($premium == 1 && $distance >= 1) { ?>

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
      border:1px solid #ed5f1e;">
    <i class="fa-regular fa-map"></i> &nbsp; 3D Preview
</button>

<?php } elseif ($distance >= 1) { ?>

<a href="upgrade.php">
<button 
    type="button"
    style="
      width:100%;margin-top:10px;
      background:#ed5f1e;color:#fff;
      padding:10px;
      font-weight:600;
      border:none;
      border-radius:10px;
      font-size:14px;
      border:1px solid #ed5f1e;">
    <i class="fa-regular fa-map"></i> &nbsp; 3D Preview
</button>
</a>

<?php } ?>

                     
 
  <br>
          
<script>
function open3D(routeId) {
  const params = new URLSearchParams(window.location.search);
  const hasOptions = params.get('options') === '1';

  let url = `3d-2_original.php?id=${routeId}&_cb=${Date.now()}`;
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
    

function openSaveToList(){
  closeOptionsSheet();

  const routeId = "<?= (int)$RouteID ?>";
  const params = new URLSearchParams(window.location.search);
  const hasOptions = params.get('options') === '1';

  let url = `add-to-list.php?Rand=<?php echo $token ?>&route_id=${routeId}`;
  if (hasOptions) url += '&options=1';

  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet(url, "Save to list");
    return;
  }
  window.location.href = url;
}
</script>  




        <script>
  mapboxgl.accessToken = '<?= MAPBOX_TOKEN ?>';

  const routeIdn = new URLSearchParams(window.location.search).get('ID');

  fetch('api/fetch_route_data.php?Rand=<?= $Randtoken ?>&id=' + routeIdn)
  .then(res => res.json())
  .then(data => {
    const coords = data.track.map(p => [p.lon, p.lat]);
    if (coords.length < 2) return;

    const start = coords[0]; // [lng, lat]

      
    
      const distDisplay = document.querySelector(".distance");
if (distDisplay && data.route.distance) {
  const meters = data.route.distance * 1000;
  distDisplay.dataset.meters = meters;

  const isImperial = unitSystem === "Imperial";
  distDisplay.textContent = isImperial
   ? (meters * 3.28084 / 5280).toFixed(2) + " mi"
  : (meters / 1000).toFixed(1) + " km";  // ← Change from 2 to 1
}

      
const elevDisplay = document.querySelector(".elevation");
if (elevDisplay && data.route.elevation_gain !== undefined && data.route.elevation_gain !== null) {
  const elevation = data.route.elevation_gain;

  const isImperial = unitSystem === "Imperial";
  elevDisplay.textContent = isImperial
    ? Math.round(elevation * 3.28084) + " ft"
    : Math.round(elevation) + " m";

  elevDisplay.style.visibility = 'visible';
}

      
const baseLat = <?= floatval($startLat) ?>;
const baseLng = <?= floatval($startLng) ?>;

    function calcDistance(lat1, lon1, lat2, lon2) {
    const R = 6371;
    const dLat = (lat2-lat1) * Math.PI/180;
    const dLon = (lon2-lon1) * Math.PI/180;
    const a =
        Math.sin(dLat/2)**2 +
        Math.cos(lat1*Math.PI/180) *
        Math.cos(lat2*Math.PI/180) *
        Math.sin(dLon/2)**2;

    return R * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a)));
}
  
      
    // ✅ Nearby routes call here:

fetch(`api/fetch_nearby_routes.php?lat=${start[1]}&lng=${start[0]}&exclude=${routeIdn}`)
  .then(res => res.json())
  .then(data => {
    if (!Array.isArray(data.routes)) return;

    const container = document.getElementById('nearbyRoutes');
container.innerHTML = '';

// Build cards correctly
data.routes.forEach(route => {

    // Calculate distance from this route’s start
    let dist = calcDistance(
        baseLat,
        baseLng,
        parseFloat(route.startLat),
        parseFloat(route.startLng)
    );

    // Decide icon + text
    let iconHtml, distanceText;

    if (dist < 0.05) { 
        // < 50 metres → same start
        iconHtml = "<i class='fa fa-check'></i>";
        distanceText = "Same starting point as this route";
    } else {
        iconHtml = "<i class='fa fa-route'></i>";
        distanceText = `${dist.toFixed(1)}km away from this route`;
    }

  const card = document.createElement("a");
card.href = "#";

card.addEventListener("click", (e) => {
  e.preventDefault();

  const url = `home-route.php?ID=${route.id}&options=1`;

  // If inside a sheet → ask the host to open another sheet
  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet(url, "Route");
    return;
  }

  // Fallback if opened directly
  window.location.href = url;
});

    
    card.className = "route-card route-card--nearby";
    card.style.minWidth = "220px";

    card.innerHTML = `
        <div class="route-card-img" style="background-image:url('${route.preview_image || "https://app.local-tourist.co.uk/new/images/awaitingheader10.png"}')"></div>

        <div class="route-card-header">
            <div class="route-card-name">${route.name}</div>
            <div class="route-card-meta">${parseFloat(route.distance).toFixed(1)}km · ${route.difficulty}</div>
        </div>

        <div class="route-card-footer" style='border-top:1px solid #eee'>
            <span>${iconHtml} ${distanceText}</span>
        </div>
    `;

    container.appendChild(card);
});



  
    
    
     const map = new mapboxgl.Map({
        container: 'mapView',
        style: 'mapbox://styles/mapbox/outdoors-v12',
        interactive: false,
        attributionControl: false
      });

      map.on('load', () => {
        // Add route line
        map.addSource('route', {
          type: 'geojson',
          data: {
            type: 'Feature',
            geometry: {
              type: 'LineString',
              coordinates: coords
            }
          }
        });

        map.addLayer({
          id: 'route-line',
          type: 'line',
          source: 'route',
          layout: { 'line-join': 'round', 'line-cap': 'round' },
          paint: {
            'line-color': '#2c88ff',
            'line-width': 4
          }
        });

        // Fit bounds to route
        const bounds = coords.reduce(
          (b, coord) => b.extend(coord),
          new mapboxgl.LngLatBounds(start, start)
        );
        map.fitBounds(bounds, { padding: 30, duration: 0 });

        // Add start/end markers
        if (start[0] === end[0] && start[1] === end[1]) {
          const markerEl = document.createElement('div');
          markerEl.style = `
            width: 14px; height: 14px; border-radius: 50%;
            border: 2px solid white; background: linear-gradient(45deg, green 50%, red 50%);
            box-shadow: 0 0 5px rgba(0,0,0,0.3);
          `;
          new mapboxgl.Marker(markerEl).setLngLat(start).addTo(map);
        } else {
          const makeMarker = (color, coords) => {
            const el = document.createElement('div');
            el.style = `
              width: 14px; height: 14px; border-radius: 50%;
              background: ${color}; border: 2px solid white;
              box-shadow: 0 0 5px rgba(0,0,0,0.3);
            `;
            new mapboxgl.Marker(el).setLngLat(coords).addTo(map);
          };
          makeMarker('green', start);
          makeMarker('red', end);
        }
      });
    
  })
  .catch(err => {
    console.error("Nearby routes fetch failed:", err);
  });
  })
  .catch(err => console.error('Map load error:', err));

         
         
        
</script>

    </div>
    
    
    
    <div class="section-divider" style="margin-top:30px"></div>
    

    <div class="tab-section" id="weather">
        <p style='font-size:20px;font-weight:bold;'>Weather Conditions</p>
  <style>
    /* ====== Screenshot-accurate visuals ====== */
    .wx-wrap{max-width:480px;margin:0 auto}
    .wx-top{display:flex;flex-direction:column;align-items:center;gap:10px;margin-bottom:18px}
    .wx-row{display:flex;gap:18px;align-items:center;justify-content:center;color:#111}
    .wx-small{display:flex;align-items:center;gap:8px;font-size:14px}
    .wx-big{font-size:88px;line-height:1;font-weight:800;letter-spacing:-1.5px;margin:2px 0 6px}
    .wx-icon{width:18px;height:18px;opacity:.9}
    .wx-sep{height:14px;width:1px;background:#e6e6e6}

    .trail-card{
      border-radius:26px;
      border:1px solid #eaeaea;
      background:linear-gradient(160deg,#fbfaf4 0%,#f0f7fb 100%);
      padding:20px;
      box-shadow:0 2px 0 rgba(0,0,0,0.02) inset;
    }
    .trail-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px}
    .trail-title{font-weight:400;font-size:18px;margin-bottom:12px}
    .trail-peak{color:#7B61FF;font-weight:800;display:flex;align-items:center;gap:6px}
    .trail-line{height:1px;background:#ececec;margin:14px 0}
    .trail-item{display:flex;gap:14px}
    .trail-glyph{width:22px;height:22px;margin-top:2px;opacity:.9}
    .trail-text h4{font-size:16px;font-weight:800;margin:0}
    .trail-text small{display:block;color:#666;margin-top:6px}
    .wx-chip{
      display:inline-flex;align-items:center;gap:10px;
      margin-top:16px;background:#fff;border-radius:24px;border:1px solid #e7e7e7;
      padding:10px 16px;font-weight:800;box-shadow:0 6px 18px rgba(0,0,0,0.06)
    }
    /* simple reset for the section title, we’ll add it ourselves */
    #weather h3{display:none}
  </style>

  <div class="wx-wrap" id="wxCard">
    <!-- Header row (small) -->
    <div class="wx-row">
      <!-- phase/condition icon -->
      <svg class="wx-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M21 12.3A9 9 0 0 1 11.7 3 7.5 7.5 0 1 0 21 12.3Z" stroke="#111" stroke-width="1.6" stroke-linecap="round"/></svg>
      <span id="wxCondText">—</span>
    </div>

    <!-- Big temp -->
    <div class="wx-top">
      <div class="wx-big" id="wxTemp">0°</div>

      <!-- Mini metrics row: hi/lo, pop, sunrise, sunset -->
      <div class="wx-row" style="gap:14px;">
        <div class="wx-small" id="wxHiLo">
          <i class='fa-light fa-temperature-three-quarters'></i>
          0° / 0°
        </div>
        <div class="wx-sep"></div>
        <div class="wx-small" id="wxPop">
          <svg class="wx-icon" viewBox="0 0 24 24" fill="none"><path d="M7 10c0-3 5-7 5-7s5 4 5 7a5 5 0 1 1-10 0Z" stroke="#111" stroke-width="1.6"/></svg>
          0%
        </div>
        <div class="wx-sep"></div>
        <div class="wx-small" id="wxRise">
          <i class="fa-light fa-sunrise"></i>
          --:--
        </div>
        <div class="wx-sep"></div>
        <div class="wx-small" id="wxSet">
          <i class="fa-light fa-sunset"></i>
          --:--
        </div>
      </div>
    </div>

       <?php if($premium==1){ ?> 
    <!-- Trail conditions card -->
    <div class="trail-card">
      <div class="trail-head">
        <div class="trail-title">Route conditions</div>
        <div class="trail-peak">
          <img src="https://app.local-tourist.co.uk/staging/images/GoGuidePremiumBadge.png" style="width:130px;margin-top:-12px">
        </div>
      </div>

      <div class="trail-item" style="margin-top:20px">
        <i class="fa-light fa-grid-round"></i>
        <div class="trail-text">
          <h4 id="terrainTitle">—</h4>
          <small id="precipText">— mm Precipitation last 72 hrs</small>
        </div>
      </div>

      <div class="trail-line"></div>

      <div class="trail-item">
        <i class="fa-light fa-wind"></i>
        <div class="trail-text">
          <h4 id="windTitle">—</h4>
          <small id="windText">— km/h —</small>
        </div>
      </div>

      <div class="trail-line"></div>

      <div class="trail-item">
        <i class="fa-light fa-sun-bright"></i>
        <div class="trail-text">
          <h4 id="uvTitle">Low UV index</h4>
          <small id="uvText">— — Minimal sun exposure risk</small>
        </div>
      </div>

        
      <center><button type="button" class="wx-chip" onclick="openWeather(<?= $ID ?>)" style="color:black">
        <img src="images/WeatherMapBadge.png" alt="" style="width:26px;height:26px;border-radius:50%;box-shadow:0 1px 4px rgba(0,0,0,.12)">
        Weather map & more
          </a></center>
    </div>
      <?php } ?>
  </div>
<script>
function openWeather(id) {
  const params = new URLSearchParams(window.location.search);
  const hasOptions = params.get('options') === '1';

  let url = `route_weather.php?id=${id}`;
  if (hasOptions) {
    url += '&options=1';
  }

  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet(url, "Weather");
    return;
  }

  window.location.href = url;
}

</script>
        <script>
(async function () {
  const lat = <?= json_encode($startLat) ?>;
  const lon = <?= json_encode($startLng) ?>;

  // ===== helpers (kept compatible with your UI) =====
  const unitSystem = (typeof window.unitSystem !== "undefined") ? window.unitSystem : "Metric";
  const speedUnit = unitSystem === "Imperial" ? "mph" : "km/h"; // WeatherAPI returns kph
  const cap = s => s ? s.charAt(0).toUpperCase() + s.slice(1) : "—";
  const uvRisk = u => u < 3 ? "Low" : u < 6 ? "Moderate" : u < 8 ? "High" : u < 11 ? "Very High" : "Extreme";
  const toTimeHM = isoOrStr => {
    const d = (typeof isoOrStr === "string") ? new Date(isoOrStr) : isoOrStr;
    return d.toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" });
  };
  const kmhToMs = k => k / 3.6;
  const kmhToMph = k => k / 1.609344;
  const compass = deg => ["N","NNE","NE","ENE","E","ESE","SE","SSE","S","SSW","SW","WSW","W","WNW","NW","NNW"][Math.round(deg/22.5)%16];
  const beaufortFromMs = ms => {
    const b = [0.2,1.5,3.3,5.5,7.9,10.7,13.8,17.1,20.7,24.4,28.4,32.6,9e9];
    const t = ["Calm","Light breeze","Light breeze","Gentle breeze","Moderate breeze","Fresh breeze","Strong breeze","High wind","Gale","Strong gale","Storm","Violent storm","Hurricane"];
    for (let i = 0; i < b.length; i++) if (ms <= b[i]) return t[i];
    return "Windy";
  };

  // Proxy wrapper to match route_weather.php style
  const wx = endpoint => params =>
    fetch(`proxy/proxy_weatherapi.php?endpoint=${endpoint}&` + new URLSearchParams(params)).then(r => r.json());

  const getForecast = wx('forecast'); // q, days, aqi, alerts
  const getHistory  = wx('history');  // q, dt (YYYY-MM-DD)

  // ===== fetch WeatherAPI data (same source as route_weather.php) =====
  const days = (<?= (int)($premium ?? 0) ?> === 1) ? 7 : 3; // keep your premium gating

  // Current + forecast
  const forecast = await getForecast({
    q: `${lat},${lon}`,
    days: String(days),
    aqi: "yes",
    alerts: "no"
  });

  // Try to build a true 72h precipitation sum using the history endpoint (if available on your plan).
  // We’ll fall back gracefully if the plan doesn’t include history.
  async function sumLast72hPrecipMm(lat, lon) {
    try {
      const now = new Date();
      const fmt = d => d.toISOString().slice(0,10);
      const d0 = fmt(new Date(now.getFullYear(), now.getMonth(), now.getDate()));
      const d1 = fmt(new Date(now.getFullYear(), now.getMonth(), now.getDate()-1));
      const d2 = fmt(new Date(now.getFullYear(), now.getMonth(), now.getDate()-2));

      const [h0, h1, h2] = await Promise.all([
        getHistory({ q: `${lat},${lon}`, dt: d0 }).catch(() => null),
        getHistory({ q: `${lat},${lon}`, dt: d1 }).catch(() => null),
        getHistory({ q: `${lat},${lon}`, dt: d2 }).catch(() => null)
      ]);

      const sumDay = h => {
        if (!h || !h.forecast || !h.forecast.forecastday || !h.forecast.forecastday[0]) return 0;
        const hours = h.forecast.forecastday[0].hour || [];
        return hours.reduce((s, hr) => s + (Number(hr.precip_mm) || 0), 0);
      };

      const mm = sumDay(h0) + sumDay(h1) + sumDay(h2);
      return isFinite(mm) ? mm : 0;
    } catch {
      return null;
    }
  }

  const mm72 = await sumLast72hPrecipMm(lat, lon);

  // ===== normalize to your UI fields (like route_weather.php) =====
  // WeatherAPI current
  const cur = (forecast && forecast.current) || {};
  const loc = (forecast && forecast.location) || {};
  const daysArr = (forecast && forecast.forecast && forecast.forecast.forecastday) || [];

  const today = daysArr[0] || {};
  const astro = today.astro || {};
  const day0  = today.day  || {};

  // Big temp (air temp in °C → match your UI; convert only for display if needed)
  let tempC = Number(cur.temp_c) || 0;
  let feelsC = Number(cur.feelslike_c);
  const temp = Math.round(tempC);

  // Condition text/icon
  const cond = (cur.condition && cur.condition.text) ? cur.condition.text : "—";

  // Hi/Lo for today
  const hi = Math.round(Number(day0.maxtemp_c) || tempC);
  const lo = Math.round(Number(day0.mintemp_c) || tempC);

  // POP (use first hour of today if present, else today’s daily chance_of_rain/snow)
  let pop = 0;
  const firstHour = (today.hour && today.hour[0]) ? today.hour[0] : null;
  if (firstHour && typeof firstHour.chance_of_rain === "number") {
    pop = firstHour.chance_of_rain;
  } else if (typeof day0.daily_chance_of_rain === "number") {
    pop = day0.daily_chance_of_rain;
  }
  pop = Math.round(pop || 0);

  // Sunrise/Sunset (strings like "06:21 AM") → show as-is
  const sunrise = astro.sunrise || "--:--";
  const sunset  = astro.sunset  || "--:--";

  // Wind
  const windKph   = Number(cur.wind_kph) || 0;
  const windDeg   = Number(cur.wind_degree) || 0;
  const windMs    = kmhToMs(windKph);
  const windTitle = beaufortFromMs(windMs);
  const windVal   = (unitSystem === "Imperial") ? Math.round(kmhToMph(windKph)) : Math.round(windKph);
  const windText  = `${isFinite(windVal) ? windVal : "—"} ${speedUnit} ${compass(windDeg)}`;

  // UV
  const uvIdx = (typeof cur.uv === "number") ? cur.uv : 2;
  const uvTxt = uvRisk(uvIdx);

  // Terrain heuristic (re-using your buckets). If history is unavailable, estimate from last 24h forecast precip.
  let precip72 = mm72;
  if (precip72 == null) {
    // fallback: sum last 24h (today's hourly) so UI shows something sensible
    const hours = (today.hour || []).slice(0, 24);
    precip72 = hours.reduce((s, h) => s + (Number(h.precip_mm) || 0), 0);
  }
  const terrain = (precip72 < 5) ? "Dry terrain"
                : (precip72 < 20) ? "Damp in places"
                : (precip72 < 40) ? "Wet / muddy"
                : "Very wet / saturated";

  // ===== write to UI (same element IDs you already have) =====
  document.getElementById("wxCondText").textContent = cap(cond);
  document.getElementById("wxTemp").textContent     = `${temp}°`;

  document.getElementById("wxHiLo").innerHTML =
    `<i class="fa-light fa-temperature-three-quarters"></i> ${hi}° / ${lo}°`;

  document.getElementById("wxPop").innerHTML =
    `<i class="fa-light fa-raindrops"></i>${isFinite(pop) ? pop : 0}%`;

  // Note: astro strings already like "06:21 AM" – keep them verbatim
  document.getElementById("wxRise").lastChild.nodeValue = " " + (sunrise || "--:--");
  document.getElementById("wxSet").lastChild.nodeValue  = " " + (sunset  || "--:--");

  // Premium card fields
  const elTerrainTitle = document.getElementById("terrainTitle");
  if (elTerrainTitle) elTerrainTitle.textContent = terrain;

  const elPrecipText = document.getElementById("precipText");
  if (elPrecipText)  elPrecipText.textContent   = `${(Number(precip72) || 0).toFixed(1)} mm Precipitation last 72 hrs`;

  const elWindTitle = document.getElementById("windTitle");
  if (elWindTitle)  elWindTitle.textContent = windTitle;

  const elWindText = document.getElementById("windText");
  if (elWindText)   elWindText.textContent  = windText;

  const elUvTitle = document.getElementById("uvTitle");
  if (elUvTitle)   elUvTitle.textContent = `${uvTxt} UV index`;

  const elUvText = document.getElementById("uvText");
  if (elUvText)    elUvText.textContent  = `${Math.round(uvIdx)} - ${uvTxt} sun exposure risk`;
})();
</script>

</div>
    <br>
       
  
    
<?php
        // Fetch total reviews and average score
$ratingQuery = mysqli_query($db, "
  SELECT COUNT(*) AS total_reviews, 
         ROUND(AVG(rating), 1) AS average_rating 
  FROM walking_route_ratings 
  WHERE route_id = '$ID' 
    AND rating IS NOT NULL
") or die('Error: ' . mysqli_error($db));

$ratingRow = mysqli_fetch_assoc($ratingQuery);
$totalReviews = (int)$ratingRow['total_reviews'];
$averageRating = $ratingRow['average_rating'] !== null ? number_format($ratingRow['average_rating'], 1) : '0';
   
        ?>
        
     <div class="section-divider" style="margin-top:0px"></div>
    
    <div class="tab-section" id="reviews">
    <p style='font-size:20px;font-weight:bold;'>Go Guide User Rating</p>
         
                   <p style="margin-top:-10px;font-size:30px;margin-bottom:0px;font-weight:normal"><?php echo $averageRating ?>/5 <i class='fa fa-light fa-star'></i></p>
                                <p>Based on <?= $totalReviews ?> review<?= $totalReviews > 1 ? 's' : '' ?></p>
        
        
<style>
.media-slider {
display: flex;
gap: 10px;
overflow-x: auto;
padding-bottom: 6px;
margin-bottom: 16px;

scroll-snap-type: x mandatory;
-webkit-overflow-scrolling: touch;
}

.media-slider::-webkit-scrollbar {
display: none;
}

.media-slide {
flex: 0 0 auto;
scroll-snap-align: start;
}

.media-slide img,
.media-slide video {
height: 130px;
width: auto;
border-radius: 10px;
object-fit: cover;
cursor: pointer;
}
.media-slide video {
  width: 130px;        /* ✅ MUST be explicit */
  height: 130px;
  object-fit: cover;
  border-radius: 10px;
  background: #000;    /* prevents white flash */
  display: block;
}
    
</style>  
         
<?php
$reviews = mysqli_query($db, "
  SELECT r.*, u.first_name, u.last_name, u.picture
  FROM walking_route_ratings r
  LEFT JOIN users u ON r.user_id = u.id
  WHERE r.route_id = '$ID' 
  ORDER BY r.created DESC
  LIMIT 5
") or die('Error fetching reviews: ' . mysqli_error($db));

while ($row = mysqli_fetch_array($reviews)) {
  $ratingId   = $row['id'];
  $userName   = $row['first_name'] . ' ' . $row['last_name'];
  $dateObj    = new DateTime($row['created']);
  $dateFormatted = $dateObj->format('l jS F Y');
$stars = str_repeat('<i class="fa-solid fa-star" style="color:#f90"></i>', (int)$row['rating']);

    $reviewText = nl2br(
    htmlspecialchars(
        clean_text_for_view($row['review'] ?? ''),
        ENT_QUOTES,
        'UTF-8'
    )
);
    
  $difficulty = htmlspecialchars($row['difficulty']);
  $busy       = htmlspecialchars($row['busy']);
  $avatar     = $row['picture'] ?: 'https://local-tourist.co.uk/app2/assets/images/avatar/avatar.jpg';

  // Fetch approved media for this rating
  $mediaQuery = mysqli_query($db, "
  SELECT file_path, thumbnail_path
  FROM walking_route_rating_images 
  WHERE rating_id = '$ratingId' 
    AND approved = 1 
    AND (media_deleted IS NULL OR media_deleted = '')
");


  $mediaImages = [];
  while ($m = mysqli_fetch_assoc($mediaQuery)) {
    $ext = strtolower(pathinfo($m['file_path'], PATHINFO_EXTENSION));

$mediaImages[] = [
  'src' => $m['file_path'],
  'type' => in_array($ext, ['mp4', 'webm', 'mov']) ? 'video' : 'image'
];

  }
?>

<div class="review-card" style="border-top:1px solid #eee; padding-top:16px; margin-top:16px">
  <div style="display:flex; justify-content:space-between; align-items:center">
    <div style="display:flex; gap:10px; align-items:center">
    
        <img src="../<?= htmlspecialchars($avatar) ?>" alt="User" style="width:38px; height:38px; border-radius:50%; object-fit:cover;">

      <div style="font-weight:600;"><?= htmlspecialchars($userName) ?></div>
    </div>
    <div style="font-size:13px; color:#888"><?= $dateFormatted ?></div>
    
  </div>
  
<div style="margin-top:-8px;margin-left:45px;margin-bottom:20px"><?= $stars ?></div>


  <?php
$tagList = array_filter(array_map('trim', explode(',', $row['tags'])));
if (!empty($tagList)) {
    echo "<div style='display:flex; flex-wrap:wrap; gap:6px; margin:6px 0; margin-bottom:20px'>";
    foreach ($tagList as $tag) {
        echo "<span class='tag'>" . htmlspecialchars($tag) . "</span>";
    }
    echo "</div>";
}
?>

  <div style="font-size:14px; margin-bottom:6px; margin-top:20px"><?= $reviewText ?></div>

  <div style="font-size:12px; font-weight:600; color:#444; margin-top:20px">
  <?php if (!empty($difficulty)) { ?>
    <strong>Difficulty:</strong>
    <span style="text-transform:capitalize">
      <?= htmlspecialchars($difficulty, ENT_QUOTES, 'UTF-8') ?>
    </span><br>
  <?php } ?>

  <?php if (!empty($busy)) { ?>
    <strong>Popularity:</strong>
    <span style="text-transform:capitalize">
      <?= htmlspecialchars($busy, ENT_QUOTES, 'UTF-8') ?>
    </span>
  <?php } ?>
</div>
    
    

  <!-- Image gallery -->
 <?php if (!empty($mediaImages)): ?>
  <div class="media-slider">
    <?php foreach ($mediaImages as $media): ?>
      <div class="media-slide">
      <?php
$src = $media['src'];
$type = $media['type'];

$isExternal = preg_match('/^https?:\/\//', $src);
$fullSrc = $isExternal
  ? $src
  : "https://app.local-tourist.co.uk/new/" . ltrim($src, '/');
?>

<?php if ($type === 'image'): ?>
  <?php
$thumbSrc = !empty($media['thumbnail_path'])
  ? "https://app.local-tourist.co.uk/new/" . ltrim($media['thumbnail_path'], '/')
  : $fullSrc;
?>

<img
  src="<?= htmlspecialchars($thumbSrc) ?>"
  data-full="<?= htmlspecialchars($fullSrc) ?>"
  class="tap-preview"
  loading="lazy"
>

<?php else: ?>
  <video
    src="<?= htmlspecialchars($fullSrc) ?>"
    class="tap-preview"
    muted
    poster="https://www.biblecenterchurch.com/wp-content/uploads/2018/10/video-placeholder.png";
    playsinline
    preload="metadata"
    style="height:130px;border-radius:10px"
  ></video>
<?php endif; ?>

      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>    
 
</div>

<?php } ?>
<script>
let fullscreenImages = [];

document.addEventListener("DOMContentLoaded", () => {
  fullscreenImages = Array.from(document.querySelectorAll(".gallery-thumb"))
    .map(img => img.dataset.full || img.src);
});

</script>
<script>
document.addEventListener("click", e => {
  const el = e.target.closest(".tap-preview");
  if (!el) return;

  // If video → let browser handle it
  if (el.tagName === "VIDEO") {
  openVideoFullscreen(el.src);
  return;
}

 openSingleFullscreen(el.dataset.full || el.src);


});

    
    function openSingleFullscreen(src) {
  document.getElementById('fullscreenImage').src = src;
  document.getElementById('fullscreenModal').style.display = 'flex';

  try {
    const sheetClose = window.parent.document.querySelector('.sheet-close');
    if (sheetClose) sheetClose.style.display = 'none';
  } catch(e){}
}

</script>

                  
</div>

    
     <div class="section-divider" style="margin-top:30px"></div>
    

        
        
        <section class="section" id="nearbySection">
    <div class="section-header">
        <p style='font-size:20px;font-weight:bold;'>Nearby Routes</p>
    </div>

    <div class="scroller-row" id="nearbyRoutes"></div>
</section>

        
        

   
</div>
    
    
    <style>
.scroller-row {
    display: flex;
    gap: 12px;
    overflow-x: auto;
    padding-bottom: 8px;
    margin-bottom:12px;
}
.scroller-row::-webkit-scrollbar { display:none; }

.route-card {
    min-width: 220px !important;
    border-radius: 22px !important;
    overflow: hidden !important;
    background: #fff !important;
    border:2px solid #eee !important;
}

.route-card--nearby .route-card-img {
    height: 110px;
    background-size: cover;
    background-position: center;
}

.route-card-header {
    padding: 10px 12px 6px;
}

.route-card-footer {
    padding: 6px 10px 10px;
    display: flex;
    justify-content: space-between;
    font-size: 11px;
}

.route-card-name {
    font-size: 14px;
    font-weight: 600;
    min-height: 34px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.route-card-meta {
    font-size: 11px;
    color: #666;
}


                 
.floating-button {
      position: fixed;
      bottom: 100px;
      left: 16px;
      right: 16px;
      background-color: rgba(0,0,0,0.7); /* dark background */
      color: white;
      padding: 10px;
      border-radius: 16px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
      z-index: 9999999;
    }

    .floating-button .text {
      font-size: 16px;
    }

    .floating-button .arrow {
      font-size: 20px;
    }

    .floating-button .icon {
      margin-right: 10px;
      font-size: 18px;
      color: #ec5e1e;
    }
        
                </style>
   
        
        
    
   <?php if ($premium == 1) { ?>
  <div class="footer-buttons" style="padding-bottom:30px">
    <button
      class="btn-download"
      onclick="downloadForOffline()"
      id="downloadButton"
    >
      <i class="fa-regular fa-circle-arrow-down" aria-hidden="true"></i>
      &nbsp;&nbsp; Download
    </button>

    <button
      class="btn-open"
      onclick="openOverview(<?= (int)$RouteID ?>)"
    >
      <i class="fa-regular fa-map" aria-hidden="true"></i>
      &nbsp;&nbsp; Open
    </button>

    <br>

    <div
      id="downloadProgressContainer"
      style="display:none;width:100%;background:#eee;height:8px;border-radius:4px;overflow:hidden;margin-top:10px"
    >
      <div
        id="downloadProgressBar"
        style="width:0%;height:100%;background:#5cb85c;transition:width 0.2s ease"
      ></div>
    </div>
  </div>

<?php } else { ?>

  <div class="footer-buttons" style="padding-bottom:30px">
    <button
      class="btn-download"
      onclick="window.location.href='upgrade.php'"
    >
      <i class="fa-regular fa-circle-arrow-down" aria-hidden="true"></i>
      &nbsp;&nbsp; Download
    </button>

    <button
      class="btn-open"
      onclick="openOverview(<?= (int)$RouteID ?>)"
    >
      <i class="fa-regular fa-map" aria-hidden="true"></i>
      &nbsp;&nbsp; Open
    </button>
  </div>

<?php } ?>

    
    </div>
  </div>
    
<script>
function openOverview(routeId) {
  const params = new URLSearchParams(window.location.search);
  const hasOptions = params.get('options') === '1';

  let url = `route-overview.php?id=${routeId}&r=${Math.random().toString(36).slice(2, 10)}`;
  if (hasOptions) {
    url += '&options=1';
  }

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
        downloadButton.innerHTML = '<i class="fa fa-check"></i> Route Downloaded';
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
  if (!btn) return;

  // Change text
  btn.innerHTML = '<i class="fa fa-check"></i> Downloaded';

  // Disable interaction
  btn.disabled = true;

  // Remove orange style class (adjust if yours is different)
  btn.classList.remove("btn-orange");
  btn.classList.remove("download-btn");

  // Add downloaded styling
  btn.classList.add("btn-downloaded");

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
.btn-downloaded {
  background-color: #e5e5e5 !important;
  color: #666 !important;
  border: none;
  cursor: not-allowed !important;
  opacity: 1 !important;
}    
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
$ID = $_GET['ID'];
$images = mysqli_query($db, "
 (
  SELECT 
    '$preview_image' AS img,
    NULL AS thumbnail_path,
    NULL AS reduced_image,
    NOW() AS ts,
    'Go Guide Stock Image' AS source_label
 )
 UNION ALL
 (
  SELECT 
    image_file AS img,
    thumbnail_path,
    reduced_image,
    timestamp AS ts,
    'User Image' AS source_label
  FROM route_pics
  WHERE route_id = '$ID'
    AND approved = 1
    AND (image_deleted IS NULL OR image_deleted = 0)
 )
 UNION ALL
 (
  SELECT 
    wrri.file_path AS img,
    wrri.thumbnail_path,
    wrri.reduced_image,
    wrri.uploaded_at AS ts,
    'User Image' AS source_label
  FROM walking_route_rating_images wrri
  JOIN walking_route_ratings wrr ON wrri.rating_id = wrr.id
  WHERE wrr.route_id = '$ID'
    AND wrri.approved = 1
    AND (wrri.media_deleted IS NULL OR wrri.media_deleted = '')
 )
 UNION ALL
 (
  SELECT 
    file_location AS img,
    thumbnail_path,
    reduced_image,
    timestamp AS ts,
    'Go Guide Stock Image' AS source_label
  FROM route_files
  WHERE route_id = '$ID'
    AND file_type = 'Image'
 )
 ORDER BY ts DESC
") or die('Error: ' . mysqli_error($db));


$index = 0;
while ($row = mysqli_fetch_array($images)):
  $src = $row['img'];
  $sourceLabel = $row['source_label'];
  $formattedDate = date('F j', strtotime($row['ts']));

  // Add full URL prefix if not already absolute
  if (!preg_match('/^https?:\/\//', $src)) {
    $src = "https://app.local-tourist.co.uk/new/" . ltrim($src, '/');
  }
?>
  <li>
    <figure>
      <div class="gallery-item">
        <?php
  $badgeClass = ($sourceLabel === 'Go Guide Stock Image') ? 'badge-go-guide' : 'badge-user';
?>
<div class="source-badge <?= $badgeClass ?>"><?= htmlspecialchars($sourceLabel) ?></div>


<?php
if (!empty($row['reduced_image'])) {
  $full = preg_match('/^https?:\/\//', $row['reduced_image'])
    ? $row['reduced_image']
    : "https://app.local-tourist.co.uk/new/" . ltrim($row['reduced_image'], '/');
} else {
  $full = $src;
}


$thumb = !empty($row['thumbnail_path'])
  ? "https://app.local-tourist.co.uk/new/" . ltrim($row['thumbnail_path'], '/')
  : $full;
?>
<img
  src="<?= htmlspecialchars($thumb) ?>"
  data-full="<?= htmlspecialchars($full) ?>"
  class="gallery-thumb"
  loading="lazy"
  decoding="async">


          <div class="date-overlay"><?= $formattedDate ?></div>
      </div>
    </figure>
  </li>
<?php
  $index++;
endwhile;
?>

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





<!-- Backdrop -->
<div id="optionsBackdrop" class="options-backdrop"></div>
<!-- Bottom Sheet -->
<div id="actionSheet" class="action-sheet" role="dialog" aria-modal="true" aria-hidden="true">
  

  <div class="sheet-card">
   
<button class="sheet-item" type="button" onclick="openSaveToList()">
  Save to List
</button>

    <button class="sheet-item" type="button" onclick="shareRoute()">
     Share
    </button>

<button class="sheet-item" type="button" onclick="openReportIssue()">
  Report Issue
</button>

   
</div>
  <div class="sheet-card">
  <button class="sheet-item sheet-cancel" type="button" onclick="closeOptionsSheet()">
  Cancel
</button>

  </div>
</div>
  <script>


function openOptionsSheet(){
  document.documentElement.classList.add('sheet-open');
}

function closeOptionsSheet(){
  document.documentElement.classList.remove('sheet-open');
}

      
      function openReportIssue(){
  closeOptionsSheet();

  const routeId = "<?= $RouteID ?>";
  const params = new URLSearchParams(window.location.search);
  const hasOptions = params.get('options') === '1';

  let url = `report-route-issue.php?id=${routeId}&Rand=<?php echo $token ?>`;
  if (hasOptions) url += '&options=1';

  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet(url, "Report Issue");
  } else {
    window.location.href = url;
  }
}
      
      
optionsBackdrop.addEventListener('click', closeOptionsSheet);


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
  const modal = document.getElementById('editRouteModal');
  if (!modal) return;

  modal.style.display = 'flex';
  document.body.classList.add('modal-open');

  renderImages(); // 👈 single render call
}
</script>
