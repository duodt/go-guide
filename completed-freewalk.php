<?php ob_start();

//ini_set('display_errors', 1); ini_set('display_startup_errors', 1); error_reporting(E_ALL);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

function generateRandomString($length = 16) {
    return bin2hex(random_bytes($length / 2));
}

$Rand = generateRandomString(32);

$auth = goguide_auth_user('login.php');
$user_token = $auth['token'];
$user_logged_in = $auth['user_id'];
$currentUser = $auth['user'];
$first_name = $currentUser['first_name'] ?? '';
$last_name = $currentUser['last_name'] ?? '';
$picture = $currentUser['picture'] ?? goguide_default_profile_picture();
$units = $currentUser['units'] ?? '';

$RouteID=$_GET['ID'];




// Get route ID from URL
$route_id = (int)$_GET['ID'];

$result = mysqli_query(
    $db,
    "SELECT route_token
     FROM user_freewalk_activity
     WHERE id = $route_id
     LIMIT 1"
);

if (!$result || mysqli_num_rows($result) === 0) {
    echo "Route ID $route_id not found.";
    exit;
}

$row = mysqli_fetch_assoc($result);
$route_token = $row['route_token'];




$elevationQuery = $db->prepare("SELECT elevation FROM user_freewalk_tracking WHERE route_token = ? AND elevation IS NOT NULL ORDER BY timestamp ASC");
$elevationQuery->bind_param("s", $route_token);
$elevationQuery->execute();
$elevationQuery->bind_result($elevation);

$prev = null;
$gain = 0;

while ($elevationQuery->fetch()) {
    $curr = floatval($elevation);

    if ($prev !== null) {
        $delta = $curr - $prev;

        // This threshold filters tiny GPS noise, but keeps real uphill
        if ($delta >= 0.25) {
            $gain += $delta;
        }
    }

    $prev = $curr;
}

$elevationQuery->close();

$elevation_ft = round($gain * 3.28084);



$pointsQuery = $db->prepare("SELECT lat, lng, elevation FROM user_freewalk_tracking WHERE route_token = ? AND elevation IS NOT NULL ORDER BY timestamp ASC");
$pointsQuery->bind_param("s", $route_token);
$pointsQuery->execute();
$pointsQuery->bind_result($lat, $lng, $elevation);

$elevations = [];
$distances = [];
$prevLat = $prevLng = null;
$totalDistance = 0;
$rollingWindow = [];
$windowSize = 3;

$prevElevation = null;
$prevLat = $prevLng = null;
$lastDistance = 0;
$totalDistance = 0;

while ($pointsQuery->fetch()) {
    $currentElevation = floatval($elevation);

    // Basic sanity check
    if ($currentElevation <= 0 || $currentElevation > 5000) continue;

    $distanceSegment = 0;

    if ($prevLat !== null && $prevLng !== null) {
        $earthRadius = 6371;
        $dLat = deg2rad($lat - $prevLat);
        $dLon = deg2rad($lng - $prevLng);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($prevLat)) * cos(deg2rad($lat)) * sin($dLon / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        $distanceSegment = $earthRadius * $c;
        $totalDistance += $distanceSegment;
    }

    // ✅ NEW: Skip vertical spikes (e.g. >300m per km, which is super steep)
    if ($prevElevation !== null && $distanceSegment > 0) {
        $slope = abs($currentElevation - $prevElevation) / $distanceSegment; // meters/km
        if ($slope > 300) {
            continue;
        }
    }

    $distances[] = $totalDistance;
    $elevations[] = $currentElevation * 3.28084; // full precision in feet

    $lastDistance = $totalDistance;
    $prevElevation = $currentElevation;
    $routeCoords[] = ['lat' => $lat, 'lng' => $lng];
    $prevLat = $lat;
    $prevLng = $lng;
}



$pointsQuery->close();





// ✅ Directly sample from raw distances + elevations
$sampledPoints = [];
for ($i = 0; $i < count($distances); $i++) {
    $sampledPoints[] = [
        'x' => round($distances[$i], 3),  // already in km
        'y' => $elevations[$i]
    ];
}

function haversineDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371000; // in metres
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $lat1 = deg2rad($lat1);
    $lat2 = deg2rad($lat2);

    $a = sin($dLat/2) * sin($dLat/2) +
         sin($dLon/2) * sin($dLon/2) * cos($lat1) * cos($lat2); 
    $c = 2 * atan2(sqrt($a), sqrt(1-$a)); 
    return $earthRadius * $c; // in metres
}

try {
   
    // 1. Get peaks
    $peakQuery = $pdo->prepare("SELECT id, name, latitude, longitude FROM landmarks WHERE approved = 1 AND LOWER(landmark_type) LIKE '%peak%'");
    $peakQuery->execute();
    $peaks = $peakQuery->fetchAll(PDO::FETCH_ASSOC);

    // 2. Get tracking points for this route token
    $trackingQuery = $pdo->prepare("SELECT lat, lng FROM user_freewalk_activity WHERE route_token = ?");
    $trackingQuery->execute([$route_token]);
    $trackingPoints = $trackingQuery->fetchAll(PDO::FETCH_ASSOC);

    // 3. Loop and match
    $coveredPeakNames = [];

    foreach ($peaks as $peak) {
        foreach ($trackingPoints as $point) {
            $dist = haversineDistance($peak['latitude'], $peak['longitude'], $point['lat'], $point['lng']);
            if ($dist <= 100) {
                $coveredPeakNames[] = $peak['name'];
                break; // stop checking this peak once matched
            }
        }
    }

    // 4. Build message
    $peakMessage = '';
    if (!empty($coveredPeakNames)) {
        $names = implode(', ', array_unique($coveredPeakNames));
        
        
       $peakCount = count($coveredPeakNames);
$peakList = '<ul style="list-style:none; padding:0; margin:0;">';
foreach (array_unique($coveredPeakNames) as $name) {
    $peakList .= "<li><i class='fa-solid fa-circle-check' style='color:#28a745; margin-right:8px;'></i>$name</li>";
}
$peakList .= '</ul>';


$itOrThey = $peakCount > 1 ? "They've" : "It's";
$peakWord = $peakCount > 1 ? 'peaks' : 'peak';

$peakMessage = "
  🏔️ You climbed <strong>$peakCount $peakWord in this route</strong>. 
  $itOrThey been added to your Wainwright tracker.
  <br>
  <a href='#' id='togglePeakList' style='color:#007bff;text-decoration:underline;'>See more</a>
  <div id='peakList' style='display:none;margin-top:10px;'>$peakList</div>
";


        
    }

} catch (PDOException $e) {
    $peakMessage = ''; // fallback
    error_log("Peak detection failed: " . $e->getMessage());
}



$activity=mysqli_query($db, "SELECT * from user_freewalk_activity where id='$RouteID' order by id desc")or die('Error showing activity!' . mysqli_error());          
$row = mysqli_fetch_array($activity);										 
$time_taken =$row ['time_taken']; 
$start_time =$row ['start_time']; 
$end_time =$row ['end_time']; 
$datetime =$row ['datetime']; 
$TOD =$row ['time_of_day'];
$user_rating =$row ['rating']; 
$RouteID =$row ['route_id']; 
$elevation_gain =$row ['elevation_gain']; 
$RouteToken =$row ['route_token']; 
$offline =$row ['offline']; 
$distance_travelled =$row ['distance_travelled'];
$the_route_token =$row ['route_token'];

$result4022=mysqli_query($db, "SELECT * FROM routes where id='$RouteID'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result4022);										 
$walk_name =$row ['name'];
$walk_description =$row ['description'];
$distance =$row ['distance'];
$difficulty=$row['difficulty'];
$rating=$row['rating'];
$preview_image=$row['preview_image'];

if($rating=='Moderate'){$ratingType='primary';}
if($rating=='Easy'){$ratingType='success';}
if($rating=='Difficult'){$ratingType='danger';}

 if($difficulty=='Easy'){$difficultybadge='success';}
                        if($difficulty=='Moderate'){$difficultybadge='warning';}
                        if($difficulty=='Hard'){$difficultybadge='danger';}


if($preview_image=='https://goguide.co.uk/admin/routes/'){$preview_image='images/awaitingheader10.png';}


// Format walk date
$walkDate = date("D jS M Y", strtotime($datetime)); // e.g. Mon 31st May 2025

$startTimeFormatted = date("H:i", strtotime($start_time)); // 24-hour format
$endTimeFormatted = date("H:i", strtotime($end_time));



?>


<!DOCTYPE html>
<html lang="en">
<head>
	<!-- Meta -->
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, minimum-scale=1, minimal-ui, viewport-fit=cover">
	<meta name="theme-color" content="#2196f3">
	<meta name="author" content="DexignZone" /> 
    <meta name="keywords" content="" /> 
    <meta name="robots" content="" /> 
	<meta name="description" content="Foodia - Food Restaurant Mobile App Template ( Bootstrap 5 + PWA )"/>
	<meta property="og:title" content="Foodia - Food Restaurant Mobile App Template ( Bootstrap 5 + PWA )" />
	<meta property="og:description" content="Foodia - Food Restaurant Mobile App Template ( Bootstrap 5 + PWA )" />
	<meta property="og:image" content="https://makaanlelo.com/tf_products_007/foodia/xhtml/social-image.png"/>
	<meta name="format-detection" content="telephone=no">
	
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    
    <!-- Favicons Icon -->
	<link rel="shortcut icon" type="image/x-icon" href="assets/images/favicon.png" />
    
    <!-- Title -->
	<title>Route</title>
	
	<!-- PWA Version -->
	<link rel="manifest" href="manifest.json">
    
    <!-- Stylesheets -->
	<link rel="stylesheet" href="assets/vendor/bootstrap-touchspin/dist/jquery.bootstrap-touchspin.min.css">
    <link rel="stylesheet" href="assets/vendor/swiper/swiper-bundle.min.css">
    <link rel="stylesheet" type="text/css" href="assets/css/style.css?v=1">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@100;300;400;700;900&family=Roboto+Slab:wght@100;300;500;600;800&display=swap" rel="stylesheet">
 <script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
</head>   
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
    
<body class="bg-white <?php echo $mode; ?>" id='myDIV' className='body' onload="javascript:getLocation();">
<div class="page-wraper"> 
 
   
    
   
    
	<!-- Header -->
    <header class="header transparent">
        <style>
            .demo-wrap {
                overflow: hidden;
                position: relative;
                height:27vh;
                
            }

            .demo-bg {
                
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                height:27vh;
                padding: 25px;
                padding-top:88px;
            }

           

    .canvas-top { width:100%;background-color:white;position:fixed;padding-top:0px;margin-top:-30px;padding-bottom:0px}
   .theme-dark .canvas-top {  width:100%;background-color:#191b1f;position:fixed;padding-top:0px;margin-top:-30px;padding-bottom:0px}}
                    </style>
        <script src="https://maps.google.com/maps/api/js?sensor=false&v=3&libraries=geometry"></script>
 <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>             
        <div style='width:100%;background-color:white;position:fixed;padding:10px;padding-top:80px;z-index:99999999;box-shadow:0 2px 6px rgba(0,0,0,0.1);'>

             <div class='row'>
                 
                 <div class='col-2' style="margin-left:9px"><a href="completed-routes.php"><i class="fa-light fa-circle-chevron-left" style="color:black;font-size:30px;" ></i></a>
                    </div>
                    <div class='col-9'><h3>Completed Activity</h3>
                    </div>
                </div>
        </div>
       </header>
    <!-- Header End -->

    
    
                           <!-- review Bar -->
    <div class="offcanvas offcanvas-bottom" tabindex="-1" id="review">
        <div class="container" style="min-height: 62vh"> 
            <div class="offcanvas-body small text-left" style="overflow:scroll;padding:0px"><br><br>
             <div class='canvas-top'>
                <br>&nbsp;&nbsp;&nbsp;
                 <i class='fa-light fa-times fa-2x' style="" data-bs-toggle="offcanvas" data-bs-target="#reviews"></i><br>
                </div><br><center>

  <form action='RateCompletedRoute.php' method="post" style="margin-top:0px">
                        <input type='hidden' name='id' value='<?php echo $RouteID ?>'>
      <input type='hidden' name='token' value='<?php echo $RouteToken ?>'>
                <h4 style="">How was the route?</h4>
                <div class='row'><div class='col-12'><center>
                                <div class="rate" style="text-align:center;margin-left:23%">
                                    <input type="radio" id="star5" name="rate" value="5" />
                                    <label for="star5" title="text">5 stars</label>
                                    <input type="radio" id="star4" name="rate" value="4" style='margin-left:10px'/>
                                    <label for="star4" title="text">4 stars</label>
                                    <input type="radio" id="star3" name="rate" value="3" style='margin-left:10px'/>
                                    <label for="star3" title="text">3 stars</label>
                                    <input type="radio" id="star2" name="rate" value="2" style='margin-left:10px'/>
                                    <label for="star2" title="text">2 stars</label>
                                    <input type="radio" id="star1" name="rate" value="1" style='margin-left:10px' required/>
                                    <label for="star1" title="text">1 star</label>
                                </div>
                    </center></div>
                            
                        </div>
                <br>
                
                
<textarea name='review' rows="4" class="form-control" required placeholder="People look for details like these:
• Route conditions like insects or mud
• Helpful guidance on where to park and how to be prepared"></textarea>
                <br><br><br>
                <button type='submit' class='btn' style='background-color:#ed5f1e;font-size:20px;color:white;width:100%'>Submit Review</button>
                </form>
            </div>
        </div>
    </div>

    <style>

        .rate {
            float: left;
            height: 46px;
            padding: 0 10px;
        }
        .rate:not(:checked) > input {
            position:absolute;
            top:-9999px;
        }
        .rate:not(:checked) > label {
            float:right;
            width:1em;
            overflow:hidden;
            white-space:nowrap;
            cursor:pointer;
            font-size:30px;
            margin-left:0px;
            margin-right:2px;
            text-align:center;
            color:#ccc;
        }
        .rate:not(:checked) > label:before {
            content: '★ ';
        }
        .rate > input:checked ~ label {
            color: #ffc700;
        }
        .rate:not(:checked) > label:hover,
        .rate:not(:checked) > label:hover ~ label {
            color: #deb217;
        }
        .rate > input:checked + label:hover,
        .rate > input:checked + label:hover ~ label,
        .rate > input:checked ~ label:hover,
        .rate > input:checked ~ label:hover ~ label,
        .rate > label:hover ~ input:checked ~ label {
            color: #c59b08;
        }

        /* Modified from: https://github.com/mukulkant/Star-rating-using-pure-css */
    </style>

    
   
    <!-- Option Bar -->
    <div class="offcanvas offcanvas-bottom" tabindex="-1" id="offcanvasBottom2">
        <div class="container">
            <div class="offcanvas-body small text-center">
                <i class="fa fa-4x fa-star-circle text-warning"></i>
               <!-- <h5 class="m-t15 m-b10">Rate Route</h5>-->


                <?php $Route_ID=$_GET['ID'];
                $Myratings=mysqli_query($db, "select * from walking_route_ratings where token='$the_route_token'")or die('Error!' . mysqli_error());
                $Myrating=mysqli_num_rows($Myratings);
                if($Myrating==0){
                    ?>
                    <form action='RateRoute.php' method="get">
                        <input type='hidden' name='id' value='<?php echo $_GET['ID']; ?>'>

                        <p><br>Rate by selecting a number of stars 1 to 5</p>
                        <div class='row'><div class='col-7'>
                                <div class="rate" style="text-align:center;margin-left:-6px">
                                    <input type="radio" id="star5" name="rate" value="5" />
                                    <label for="star5" title="text">5 stars</label>
                                    <input type="radio" id="star4" name="rate" value="4" />
                                    <label for="star4" title="text">4 stars</label>
                                    <input type="radio" id="star3" name="rate" value="3" />
                                    <label for="star3" title="text">3 stars</label>
                                    <input type="radio" id="star2" name="rate" value="2" />
                                    <label for="star2" title="text">2 stars</label>
                                    <input type="radio" id="star1" name="rate" value="1" />
                                    <label for="star1" title="text">1 star</label>
                                </div>
                            </div>
                            <div class='col-5'><center>
                                    <button type='submit' class='btn btn-solid' style='background-color:white;;margin-top:3px'>Submit <i class='fa-light fa-arrow-right'></i></button>
                                </center>
                            </div>
                        </div><br><br><br>
                    </form>

                <?php }
                else {
                    $Route_id=$_GET['ID'];
                    $RatingOfMine=mysqli_query($db, "select * from walking_route_ratings where route_id='$Route_ID' and user_id='$user_logged_in'")or die('Error!' . mysqli_error());
                    $row = mysqli_fetch_array($RatingOfMine);
                    $MyRating =$row ['rating'];
                    $RatedOn =$row ['created'];

                    $RatedOn=date("jS M Y", strtotime($RatedOn));

                    echo"<center><h2>Thanks, $first_name!</h2> <br><h3>You rated this route $MyRating/5 on $RatedOn.<br><br></h3><br>
    <small><a href='RemoveRating.php?ID=$Route_id' style='color:#FF2D55'>Remove rating?</a></small></center><br>&nbsp;";}?>



            </div>
        </div>
    </div>


    
        <div class="page-content" style="margin-top:150px">
          
  
        <div class="content-body fb">

            <div class="container">
                
              
<h3 style="">
Your <?php echo $TOD ?> activity <span class='badge badge-primary'>Track & Go </span>
                </h3>
<p style='font-size:14px;margin-top:0px'><?= $walkDate ?>,  <?= $startTimeFormatted ?> – <?= $endTimeFormatted ?> </p>
                   
             
                
                
 <style>
                
.hidden {
  display: none;
}

svg {
  width: 20px;
  height: 20px;
  margin-right: 7px;
}

button:hover, .button:hover {
  border-color: #cdd;
}

.share-button, .copy-link {
  padding-left: 30px;
  padding-right: 30px;
}

.share-button, .share-dialog {
 margin-bottom:50px;
}

.share-dialog {
  display: none;
  width: 95%;
  max-width: 500px;
  box-shadow: 0 8px 16px rgba(0,0,0,.15);
  z-index: -1;
  border: 1px solid #ddd;
  padding: 20px;
  border-radius: 4px;
  background-color: #fff;
}

.share-dialog.is-open {
  display: block;
  z-index: 2;
}



.targets {
  display: grid;
  grid-template-rows: 1fr 1fr;
  grid-template-columns: 1fr 1fr;
  grid-gap: 20px;
  margin-bottom: 20px;
}

.close-button {
  background-color: transparent;
  border: none;
  padding: 0;
}

.close-button svg {
  margin-right: 0;
}

.link {
  display: flex;
  justify-content: center;
  align-items: center;
  padding: 10px;
  border-radius: 4px;
  background-color: #eee;
}

.pen-url {
  margin-right: 15px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
                </style>     
                
    <?php if ($peakMessage): ?>
  <div style="margin-bottom:10px;background:#f1f7ed; padding:15px; border-radius:10px; margin-top:10px; text-align:center; color:#155724; font-size:16px;">
    <?= $peakMessage ?>
  </div>
<?php endif; ?>
                
                
<script>
document.addEventListener('DOMContentLoaded', function () {
  const toggle = document.getElementById('togglePeakList');
  const list = document.getElementById('peakList');
  if (toggle && list) {
    toggle.addEventListener('click', function(e) {
      e.preventDefault();
      list.style.display = (list.style.display === 'none') ? 'block' : 'none';
      toggle.innerText = list.style.display === 'block' ? 'See less' : 'See more';
    });
  }
});
</script>
         
                                <?php 
$mi = $distance_travelled * 0.621371;

                // Convert time_taken (hh:mm:ss) to seconds
$timeParts = explode(':', $time_taken);
$totalSeconds = ($timeParts[0] ?? 0) * 3600 + ($timeParts[1] ?? 0) * 60 + ($timeParts[2] ?? 0);

// Avoid division by zero
if ($totalSeconds > 0 && $distance_travelled > 0) {
    $hours = $totalSeconds / 3600;
    $averageSpeed = $distance_travelled / $hours; // km/h

    $paceInMinutes = $totalSeconds / 60 / $distance_travelled; // min/km
    $paceMin = floor($paceInMinutes);
    $paceSec = round(($paceInMinutes - $paceMin) * 60);
    $paceFormatted = sprintf("%d:%02d/km", $paceMin, $paceSec);
} else {
    $averageSpeed = 0;
    $paceFormatted = "N/A";
}

         ?>
                
<style>
                #calendar {
  border-radius: 10px;
  width: 100%;
  height: 200px;
  border: none;
  transition: height 0.4s ease;
}

#calendar.expanded {
  height: 400px;
}
                </style>         
 <iframe 
  id="calendar" 
  src='https://app.local-tourist.co.uk/new/completed-freewalk-map.php?Token=<?php echo $RouteToken ?>&R=<?php echo $Rand ?>' 
  style='border-radius:10px; ' 
  width="100%;" 
  height="200px" 
  frameborder="0">
</iframe>
                <div style='color:black;text-align:center;margin-bottom:5px;font-size:14px'>
                    
 <div style="color:black;text-align:center;margin-bottom:5px;">
  <span id="expandMap" style="text-decoration:underline; cursor:pointer;">See Larger Map</span>
  &nbsp;&nbsp;&nbsp;
  <span id="gradientMap" style="text-decoration:underline; cursor:pointer;">Elevation Map</span>
</div>

<?php if ($distance_travelled > 1) { ?>  <br>      
 <a href='3d_playback.php?Token=<?php echo $RouteToken ?>'><button style='width:48%;border:1px solid black;border-radius:10px;padding:10px;background-color:white'><i class='fa-light fa-map'></i> 3D Plyback </button></a>
                    
<!--<a href='share-completed-route.php?token=<?php echo $RouteToken ?>'><button style='width:48%;border:1px solid black;border-radius:10px;padding:10px;background-color:white'><i class='fa-light fa-share'></i> Share </button></a>-->
                    
<br><?php } ?>
                    <script>
const token = '<?= $route_token ?? $_GET["Token"] ?? "" ?>';
const iframe = document.getElementById('calendar');
const gradientBtn = document.getElementById('gradientMap');
const expandBtn = document.getElementById('expandMap');

let isGradient = false;

// Toggle elevation map
gradientBtn.addEventListener('click', () => {
  if (!isGradient) {
    iframe.src = `https://app.local-tourist.co.uk/new/completed-freewalk-map-gradient.php?Token=${token}&R=<?php echo $Rand ?>`;
    gradientBtn.textContent = 'Standard Map';
    iframe.classList.add('expanded'); // expand on gradient view
    expandBtn.textContent = 'See Smaller Map';
  } else {
    iframe.src = `https://app.local-tourist.co.uk/new/completed-freewalk-map.php?Token=${token}&R=<?php echo $Rand ?>`;
    gradientBtn.textContent = 'Elevation Map';
    iframe.classList.remove('expanded'); // collapse on normal view
    expandBtn.textContent = 'See Larger Map';
  }
  isGradient = !isGradient;
});

// Toggle manual expand/shrink
expandBtn.addEventListener('click', function(e) {
  e.preventDefault();
  iframe.classList.toggle('expanded');
  this.textContent = iframe.classList.contains('expanded') ? 'See Smaller Map' : 'See Larger Map';
});
</script>
 
                <br>
                
                <div class='route_overview'>
                    
                    
                    <center>
                        <strong style='font-size:20px;'><i class="fa-light fa-clock"></i> Your Time:</strong><br>
                      <h3>
0<?php echo  $time_taken ?>
</h3>
                       

                        
                        </center>
                    
                    <br>
                    <div class='row' style="margin-bottom:-10px">
                        <div class='col-6'><center>
                                <p style='font-weight:900;margin:0px'><i class="fa-light fa-route"></i> Distance Travelled:</p>
                                <p style='margin:0px;font-size: 1.25rem;'>
                                <?php 
if ($units == 'Imperial') {
    echo round($distance_travelled / 1.609, 2); 
    echo "mi"; 
} else { 
    echo round($distance_travelled, 2); 
    echo "km";
}
?>   
                                    
                               
</p>
                            </center>
                        </div>


                        <div class='col-6'><center>
                                <p style='font-weight:900;margin:0px'><i class="fa-light fa-chart-sine"></i> Elevation Gain:</p>
                                <p style='margin:0px;font-size: 1.25rem;'>
                                <?php 
if ($units == 'Imperial') {
    echo round($elevation_gain );       // (assumes it's already feet)
    echo "ft";
} else {
    echo round($elevation_gain / 3.281); // converts feet → metres
    echo "m";
}
?>

                            </center>
                        </div>

                        
                        <div class='col-6' style='margin-top:20px'><center>
                                <p style='font-weight:900;margin:0px'><i class="fa-light fa-gauge-max"></i> Average Speed:</p>
                                <p style='margin:0px;font-size: 1.25rem;'> <?php if($units=='Imperial'){echo round($averageSpeed /  1.609, 2); echo"mph"; } else { echo round($averageSpeed); echo"kmh";}?> </p>
                            </center>
                        </div>

                        
                  <div class='col-6' style='margin-top:20px'><center>
    <p style='font-weight:900;margin:0px'>
        <i class="fa-light fa-person-walking"></i> Average Pace:
    </p>
    <p style='margin:0px;font-size: 1.25rem;'>
        <?php 
        if ($units == 'Imperial') {
            // Convert min/km → min/mile
            $paceInMinutesPerMile = ($totalSeconds / 60) / ($distance_travelled * 0.621371);
            $paceMin = floor($paceInMinutesPerMile);
            $paceSec = round(($paceInMinutesPerMile - $paceMin) * 60);
            echo sprintf("%d:%02d min/mi", $paceMin, $paceSec);
        } else {
            echo $paceFormatted; // already "min/km"
        }
        ?>
    </p>
</center></div>


                </div>
                  
<br>

                
         <script>

const shareButton = document.querySelector('.share-button');
const shareDialog = document.querySelector('.share-dialog');
const closeButton = document.querySelector('.close-button');

shareButton.addEventListener('click', event => {
  if (navigator.share) { 
   navigator.share({
      title: 'I hiked <?php echo $walk_name ?> in <?php echo  $time_taken ?>.💪\n\nDownload Go Guide to hike the same route.\n\nhttps://apple.co/47gIqyA.',
     //   url: 'https://apple.co/47gIqyA'
    }).then(() => {
      console.log('Thanks for sharing!');
    })
    .catch(console.error);
    } else {
        shareDialog.classList.add('is-open');
    }
});

closeButton.addEventListener('click', event => {
  shareDialog.classList.remove('is-open');
});



                </script>         
                
                

          

                    </div>

                
                <br>
                
                
                <div class="share-dialog">
  <header>
    <h3 class="dialog-title">Share this pen</h3>
    <button class="close-button"><svg><use href="#close"></use></svg></button>
  </header>
  <div class="targets">
    <a class="button">
      <svg>
        <use href="#facebook"></use>
      </svg>
      <span>Facebook</span>
    </a>
    
    <a class="button">
      <svg>
        <use href="#twitter"></use>
      </svg>
      <span>Twitter</span>
    </a>
    
    <a class="button">
      <svg>
        <use href="#linkedin"></use>
      </svg>
      <span>LinkedIn</span>
    </a>
    
    <a class="button">
      <svg>
        <use href="#email"></use>
      </svg>
      <span>Email</span>
    </a>
  </div>
  <div class="link">
    <div class="pen-url">https://codepen.io/ayoisaiah/pen/YbNazJ</div>
    <button class="copy-link">Copy Link</button>
  </div>
</div>
      
                
<style>
.route_overview{padding: 10px;background: rgb(247, 247, 247);border-radius: 10px;padding-bottom: 2px;}

.theme-dark .route_overview{
background-color:transparent; border:1px solid white;
padding: 12px;border-radius: 8px;}
</style>
                

                <style>
                    .shadowbox{
                        background-image: linear-gradient(to bottom,rgba(0,0,0,0) 50%, rgba(0,0,0,0.8) 100%, rgba(0,0,0,0.9) 100%);width:100%;top:100% !important; margin-top:-18px !important;}</style>
                <!-- Banner Section Start -->




          
     
     <p style='font-weight:700;margin:0px;font-size:20px'> Elevation Profile</p>

                    
                     <iframe 

  src='https://app.local-tourist.co.uk/new/completed-freewalk-chart.php?Token=<?php echo $RouteToken ?>&R=<?php echo $Rand ?>' 
  style='border-radius:10px; ' 
  width="100%;" 
  height="200px" 
  frameborder="0">
</iframe>
                    
                
                
                
                 <br><a href='https://goguide.co.uk/trackandgo/?token=<?php echo $RouteToken ?>' target='_BLANK'>
                      <button class='btn btn-primary' style='width:100%;'><i class='fa fa-share'></i> &nbsp; Share Activity</button>
                    </a>
         <br><br>
            </div>
		</div>    
    </div>    
    <!-- Page Content End -->
	
    
    <!-- Footer -->
	<div class="footer fixed" style="padding-bottom:14px">
		<div class="container">
            <?php include('Footer.php'); ?>

</div>
	</div>
    <!-- Footer End -->
	
</div> 
    
   <script>
const maxDistance = <?= floatval($distance_travelled) ?>;

</script>
 
<?php include('Footer.php'); ?>
    
<!--**********************************
    Scripts
***********************************-->
<script src="assets/js/jquery.js"></script>
<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/dz.carousel.js"></script><!-- Swiper -->
<script src="assets/vendor/swiper/swiper-bundle.min.js"></script><!-- Swiper -->
<script src="assets/vendor/bootstrap-touchspin/dist/jquery.bootstrap-touchspin.min.js"></script><!-- Swiper -->
<script src="assets/js/settings.js"></script>
<script src="assets/js/custom.js"></script>
<script>
    $(".stepper").TouchSpin();
</script>
</body>
</html>
