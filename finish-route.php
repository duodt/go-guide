<?php ob_start(); 

ini_set('display_errors', 1); ini_set('display_startup_errors', 1); error_reporting(E_ALL);


require_once __DIR__ . '/includes/config.php';

function logFinishRoute($label, $data = []) {
    $logFile = __DIR__ . '/finish_route_debug.txt';

    $entry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'label'     => $label,
        'data'      => $data
    ];

    $log  = "=============================\n";
    $log .= json_encode($entry, JSON_PRETTY_PRINT);
    $log .= "\n\n";

    file_put_contents($logFile, $log, FILE_APPEND | LOCK_EX);
}

logFinishRoute('REQUEST_RECEIVED', [
    'method' => $_SERVER['REQUEST_METHOD'] ?? '',
    'url'    => $_SERVER['REQUEST_URI'] ?? '',
    'GET'    => $_GET,
    'POST'   => $_POST,
]);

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
	
    <!-- Favicons Icon -->
	<link rel="shortcut icon" type="image/x-icon" href="assets/images/favicon.png" />
    
    <!-- Title -->
	<title>Discover</title>
	
	<!-- PWA Version -->
	<link rel="manifest" href="manifest.json">
    
    <!-- Stylesheets -->
	<link rel="stylesheet" href="assets/vendor/bootstrap-touchspin/dist/jquery.bootstrap-touchspin.min.css">
    <link rel="stylesheet" href="assets/vendor/swiper/swiper-bundle.min.css">
    <link rel="stylesheet" type="text/css" href="assets/css/style.css?b=1">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@100;300;400;700;900&family=Roboto+Slab:wght@100;300;500;600;800&display=swap" rel="stylesheet">
 <script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
</head>   
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
    
<body>
  <?php

$routeId = (int)($_GET['ID'] ?? 0);
if (!$routeId) {
?>
    <style>
    .error-screen {
        position: fixed;
        inset: 0;
        background: #fff;
        display: flex;
        flex-direction: column;
        justify-content: space-between; /* pushes button to bottom */
        padding: 40px 20px 30px;
        text-align: center;
        z-index: 9999;
    }

    .error-content {
        margin-top: auto;
        margin-bottom: auto; /* vertically centers content */
        max-width: 420px;
        width: 100%;
        margin-left: auto;
        margin-right: auto;
    }

    .error-content h2 {
        font-size: 1.4rem;
        font-weight: 700;
        margin-bottom: 10px;
        color: #000;
    }

    .error-content p {
        color: #555;
        font-size: 0.95rem;
        margin-bottom: 20px;
    }

    .error-footer {
        width: 100%;
        max-width: 420px;
        margin: 0 auto;
    }

    .error-footer .home-btn {
        display: block;
        width: 100%;
        padding: 14px;
        background: #ec5e1e;
        color: #fff;
        text-decoration: none;
        border-radius: 10px;
        font-weight: 600;
    }
</style>

<div class="error-screen">
    
    <div class="error-content">
        <img src='https://cdn.iconscout.com/icon/free/png-256/free-nauseous-emoji-icon-svg-download-png-4042441.png' style="width:100px"><br><br>
        <h2>Sorry, there was an error saving your route.</h2>
        <p>Please head back home and try again.</p>
    </div>

    <div class="error-footer">
        <a href="routeMap.php" class="home-btn">Close</a>
    </div>

</div>
<?php
    exit;
}

$routeResult = $db->query("SELECT name, peaks FROM routes WHERE id = $routeId");
if (!$routeResult || $routeResult->num_rows === 0) {
    echo "Route not found.";
    exit;
}
$route = $routeResult->fetch_assoc();
// Clean up empty entries
$peaks = array_filter(array_map('trim', explode(',', $route['peaks'])));

    
    ?>
    
 <style>
    h1 { font-size: 1.5rem; margin-bottom: 10px; }
    ul { padding-left: 20px; }
    li { margin-bottom: 8px; }
    .btn {
      display: block;
      width: 100%;
      margin-top: 20px;
      padding: 14px;
      font-size: 1rem;
      border: none;
      border-radius: 10px;
      font-weight: bold;
      cursor: pointer;
    }
    .btn.green { background: #4CAF50; color: white; }
    .btn.grey { background: #ccc; color: #333; }
     
     
   .star-rating {
  display: flex;
  justify-content: center; /* Centers horizontally */
  gap: 30px; /* Space between stars */
  font-size: 2.5rem;
  cursor: pointer;
  margin: 30px 0;
}

    .star {
      color: lightgray;
    }
 .star {
  color: lightgray;
}
.star {
  color: lightgray;
  transition: color 0.2s;
}
.star.selected {
  color: gold;
}
.options {
      display: none;
      margin-top: 10px;
      flex-wrap: wrap;
      gap: 10px;
    }
    .options.visible {
      display: flex;
    }
 .option-button {
  padding: 8px 12px;
  border: 1px solid #ccc;
  border-radius: 6px;
  background: #fff;
  cursor: pointer;
  transition: all 0.2s ease;
}

.option-button.selected {
  background: #ec5e1e;
  color: #fff;
  border-color: #ec5e1e;
  font-weight: bold;
}

    .footer {
      position: fixed;
      bottom: 0;
      left: 0;
      right: 0;
      background: #fff;
      border-top: 1px solid #ddd;
      display: flex;
      justify-content: space-between;
      padding: 10px 20px;
         z-index: 1000;
         background: #fff;
    }
    .steps {
      flex-grow: 1;
      display: flex;
      gap: 30px;
      align-items: center;
        margin-bottom:20px;
    }
   .step {
  height: 6px;
  flex: 1;
  background: #bbb; /* or even #aaa */
  border-radius: 3px;
       width:75px;
}

    .step.active {
      background: #000;
    }
   
    .buttons {
  display: flex;
  justify-content: space-between;
  align-items: center;
  width: 100%;
}
     .buttons button {
      padding: 10px 16px;
      border-radius: 6px;
      border: 1px solid #000;
      background: #fff;
      cursor: pointer;
    }
    .buttons .continue {
      background: #000;
      color: #fff;
    }
     
     
  </style>
    
   
<?php 
    
$elevation = isset($_GET['elevation']) ? intval($_GET['elevation']) : 0;
    
 $total_time=$_GET['totaltime']; $Completed=date('D jS M Y');
    
    $time = date("H");
    $timezone = date("e");
    if ($time < "12") {
        $TOD= "Morning";
    } else
    if ($time >= "12" && $time < "17") {
        $TOD="Afternoon";
    } else
    if ($time >= "17" && $time < "19") {
        $TOD="Evening";
    } else
    if ($time >= "19") {
        $TOD="Evening";
    }
    
    
$Token=$_GET['Token'];
$activity=mysqli_query($db, "SELECT * from user_route_activity where route_token='$Token' order by id desc")or die('Error showing activity!' . mysqli_error());   
$row = mysqli_fetch_array($activity);										 
$time_taken =$row ['time_taken']; 
$start_time =$row ['start_time']; 
$end_time =$row ['end_time']; 
$datetime =$row ['datetime']; 
$time_of_day =$row ['time_of_day']; 
$user_rating =$row ['rating'];
$route_id =$row ['route_id']; 
    
$Started = date("H:i:s", strtotime($start_time));  
$Current=date('H:i:s');
//echo"$Started to $Current<br>";
    

$start = strtotime($Started);
$end = strtotime($Current);
$mins = ($end - $start) / 60;
//$mins=round($mins);
//echo $mins;
$Secs=$mins*60;

    
$duration  = "$total_time";
$duration = strtotime("2000-01-01 00:00:00 +{$duration} minutes");


$user_token=$_COOKIE['tkn'];

$result402=mysqli_query($db, "SELECT * FROM session_tokens where session_token='$user_token'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result402);										 
$user_logged_in =$row ['user_id']; 


$result302=mysqli_query($db, "SELECT * FROM users where id='$user_logged_in'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result302);										 
$first_name =$row ['first_name'];  
$last_name =$row ['last_name']; 
$picture =$row ['picture'];

//header("Refresh: 3; url=hotel.php?ID=$ID&Rating$rate");

    
$activity=mysqli_query($db, "SELECT * from user_route_activity where id='$RouteID' order by id desc")or die('Error showing activity!' . mysqli_error());          
$row = mysqli_fetch_array($activity);										 
$time_taken =$row ['time_taken']; 
$start_time =$row ['start_time']; 
$end_time =$row ['end_time']; 
$datetime =$row ['datetime']; 
$time_of_day =$row ['time_of_day']; 
$user_rating =$row ['rating'];
$route_id =$row ['route_id']; 


$result4022=mysqli_query($db, "SELECT * FROM routes where id='$RouteID'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result4022);										 
$walk_name =$row ['name'];
$walk_description =$row ['description'];
$distance =$row ['distance'];
$difficulty=$row['difficulty'];
$rating=$row['rating'];
$preview_image=$row['preview_image'];
$url_to_route=$row['url_to_route'];

$Token=$_GET['Token'];
$distance=$_GET['distance'];
$totaltime=$_GET['totaltime'];
    
  $speed = $_GET['speed'] ?? '0.00';  
$END=date('Y-m-d H:i:s');
    $Token=$_GET['Token'];
    $pause_seconds=$_GET['paused_seconds'];
$sql13 = "
UPDATE user_route_activity 
SET 
    elevation_gain      = '$elevation',
    average_speed       = '$speed',
    end_time            = '$END',
    distance_travelled  = '$distance',
    time_taken          = '$totaltime',
    time_of_day         = '$TOD',
    paused_seconds       = '$pause_seconds'
WHERE route_token = '$Token'
";

logFinishRoute('SQL_UPDATE_user_route_activity_ATTEMPT', [
    'sql' => $sql13
]);

if ($db->query($sql13) === TRUE) {
    logFinishRoute('SQL_UPDATE_user_route_activity_SUCCESS', [
        'affected_rows' => $db->affected_rows
    ]);
} else {
    logFinishRoute('SQL_UPDATE_user_route_activity_ERROR', [
        'error' => $db->error,
        'sql'   => $sql13
    ]);
}
       

    
function foo($seconds) {
  $t = round($seconds);
  return sprintf('%02d:%02d:%02d', ($t/3600),($t/60%60), $t%60);
} 
    
$minutes = $total_time; // 12 minutes and 45 seconds
$seconds = (int) round($minutes * 60);
$formatted = gmdate("H:i:s", $seconds);    
 $speed = $_GET['speed'] ?? '0.00';
    ?>
    
    
    
    <?php
$Token = $_GET['Token'] ?? '';
$routeId = $_GET['ID'] ?? 0;
$distance = isset($_GET['distance']) ? floatval($_GET['distance']) : 0;

// If the route wasn't started (distance under 0.1km)
if ($distance = 0) {
?>
  <style>
      .fullscreen-message {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: #fff;
  text-align: center;
  z-index: 9999;
  padding-top: 80px;          /* vertical spacing from top */
  padding-left: 16px;         /* small side gaps */
  padding-right: 16px;
  box-sizing: border-box;
}

.fullscreen-message h2 {
  font-size: 1.3rem;
  font-weight: 700;
  color: #000;
  margin: 0 0 6px 0;
}

.fullscreen-message p {
  color: #555;
  font-size: 0.95rem;
  margin-bottom: 12px;
}

.fullscreen-message form {
  display: block;
  margin: 0 auto;
  max-width: 600px;           /* prevents textarea being too wide on large screens */
}

.fullscreen-message textarea {
  display: block;
  width: 100%;                /* fills available width */
  border: 1px solid #ddd;
  border-radius: 8px;
  height: 90px;
  font-size: 0.95rem;
  padding: 10px;
  box-sizing: border-box;
  resize: none;
  outline: none;
  margin-bottom: 16px;
}

.fullscreen-message button {
  display: block;
  width: 100%;
  background: #000;
  color: #fff;
  border: none;
  border-radius: 8px;
  padding: 12px 0;
  font-size: 0.95rem;
  cursor: pointer;
}

  </style>

  <div class="fullscreen-message" style='padding-top:300px'>
    <h2>It looks like you didn’t start the route</h2>
    <p style="margin-bottom:20px">Could you tell us why?</p>

    <form id="noStartForm" method="POST" action="submit_not_started.php">
      <input type="hidden" name="Token" value="<?= htmlspecialchars($Token) ?>">
      <input type="hidden" name="ID" value="<?= htmlspecialchars($routeId) ?>">
      <textarea name="reason" placeholder="e.g. bad weather, ran out of time, tracking issues..."></textarea><br>
      <button type="submit">Submit Feedback</button>
    </form>
      
<br>
<center>
  <a href="skip_not_started.php?Token=<?= urlencode($Token) ?>">Skip</a>
</center>

  </div>
 
    
               <div class="footer">
                   <?php include('Footer.php'); ?>
<?php
 // exit; // Stop page rendering here
}
?>

   
    <div class="page-wraper">
       <div class="page-content bottom-content">
        <div class="container">
      <br><br><br><br>
    
        
    
            
       
        
        <div class='row' id="statsSection">
              <div id='head' style="display:inline-block">
        <h2 style="margin-top:-40px;font-size:30px;color:black">Good work, <?php echo $first_name ?>!</h1>
        </div>
        <br><br>
            
            <div class='col-6 col-md-3' style='margin-bottom:30px'>
        <div id='time' style="display:">
        <p style='margin:0px;color:black;font-size:18px;font-weight:400'>Time</p>
        <h1 style='margin:0px;color:#000'><?php echo $_GET['totaltime'];?></h1>
        </div>
            </div>
            
            
              <div class='col-6 col-md-3' style='margin-bottom:30px'>
        <div id='time' style="display:">
        <p style='margin:0px;color:black;font-size:18px;font-weight:400'>Elevation Gain</p>
        <h1 style='margin:0px;color:#000'><?php echo $elevation;?> <p style='display:inline-block;color:#000'>m</p></h1>
        </div>
            </div>
            
            <div class='col-6 col-md-3'>
        <div id='distance' style="display:">
         <p style='margin:0px;color:black;font-size:18px;font-weight:400'>Distance </p>
        <h1 style='margin:0px;display:inline-block;color:#000' id='distanceWalked'><?php echo $_GET['distance'];?></h1><p style='display:inline-block;color:#000'> &nbsp; km</p>
        </div>
            </div>
        
            
            <div class='col-6 col-md-3'>
        <div id='speed' style="display:">
         <p style='margin:0px;color:black;font-size:18px;font-weight:400'>Avg. Speed</p>
        <h1 style='margin:0px;display:inline-block;color:#000' id='speedData'><?php echo $speed ?></h1><p style='display:inline-block;color:#000'> &nbsp; km/h</p>
        </div>
            </div>
            
            
      
            
            
            
        </div>
          <br><br>
<style>
            <style>
  .form-stage {
    margin-top: 20px;
  }

  
  textarea, input[type="text"] {
    width: 100%;
    margin-top: 10px;
    font-size: 16px;
    padding: 10px;
    border: 1px solid #ccc;
    border-radius: 4px;
  }
.footer {
  position: fixed;
  bottom: 0;
  left: 0;
  right: 0;
  background: #fff;
  padding: 14px 20px 34px; /* bottom padding so it's not hidden by iOS bar */
  border-top: 1px solid #ddd;
  box-shadow: 0 -1px 4px rgba(0, 0, 0, 0.05);
  z-index: 1000;
}

.steps {
  display: flex;
  gap: 20px;
  margin-bottom: 16px;
}

.step {
  height: 3px;
  flex: 1;
  background: #e0e0e0;
  border-radius: 1.5px;
}

.step.active {
  background: #000;
}

.buttons {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.skip-link {
  font-weight: bold;
  text-decoration: underline;
  color: #000;
  font-size: 16px;
}

.continue {
  padding: 10px 18px;
  font-size: 16px;
  border-radius: 10px;
  border: 1px solid #000;
  background: #fff;
  color: #000;
  font-weight: 500;
  cursor: pointer;
}
 .grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);

      gap: 5px;
    }

    .cell {
      border: 1px solid #444;
      display: flex;
      justify-content: center;
      align-items: center;
      overflow: hidden;
      background-color: #fff;
    }

    .cell img {
      max-width: 100%;
      max-height: 100%;
      object-fit: cover;
    }
 input[type="file"] {
      display: none;
    }
.upload-btn {
  font-size: 24px;
  color: #555;
  text-align: center;
  cursor: pointer;
grid-column: 1 / -1;     /* Span full width */
height: 100px;           /* Fixed height */
  display: flex;
  justify-content: center;
  align-items: center;
  flex-direction: column;
}
    
</style>

         
        <form id="walk-feedback-form" action="submit_route_feedback.php" method="POST" enctype="multipart/form-data" style="background-color:#fff;margin-top:-40px;border-radius:10px;padding:20px">

             <input type="hidden" name="ID" value="<?= htmlspecialchars($_GET['ID']) ?>">
        <input type="hidden" name="Token" value="<?= htmlspecialchars($_GET['Token']) ?>">

  <!-- STAGE 1: Rating + Option Buttons (YOUR ORIGINAL BLOCK) -->
  <div class="form-stage" data-stage="1">
    <h3>How did your walk go?</h3>
    <p style="margin:0px;font-size:16px">Share a few helpful thoughts with fellow walkers.</p>
    <div class="star-rating" id="stars"></div>
    <div id="rating-message" style="text-align:left; font-size:16px; margin-top:0px;"></div>

    <!-- ✅ Your untouched block starts here -->
    <div id="option-groups">
      <div class="options" data-rating="5">
        <div class="option-button">Stunning views</div>
        <div class="option-button">Dog Friendly</div>
        <div class="option-button">Family friendly</div>
        <div class="option-button">Easy to park</div>
        <div class="option-button">Well marked</div>
        <div class="option-button">Good facilities</div>
        <div class="option-button">Pub or cafe nearby</div>
        <div class="option-button">Good weather</div>
        <div class="option-button">Would recommend</div>
      </div>

      <div class="options" data-rating="4">
        <div class="option-button">Great in places</div>
        <div class="option-button">Confusing signage</div>
        <div class="option-button">A bit crowded</div>
        <div class="option-button">Some tricky sections</div>
        <div class="option-button">Steep in parts</div>
        <div class="option-button">Muddy or uneven</div>
        <div class="option-button">Parking was difficult</div>
        <div class="option-button">Not as expected</div>
        <div class="option-button">Mixed experience</div>
        <div class="option-button">Poor weather</div>
        <div class="option-button">Wasn’t properly prepared</div>
      </div>

      <div class="options" data-rating="3">
        <div class="option-button">Poorly maintained</div>
        <div class="option-button">Overgrown or blocked</div>
        <div class="option-button">Unsafe path</div>
        <div class="option-button">No signage</div>
        <div class="option-button">Not as described</div>
        <div class="option-button">Extremely crowded</div>
        <div class="option-button">Parking nightmare</div>
        <div class="option-button">Wouldn't recommend</div>
        <div class="option-button">Bad weather</div>
        <div class="option-button">No Facilities</div>
        <div class="option-button">Wasn’t properly prepared</div>
      </div>

      <div class="options" data-rating="2">
        <div class="option-button">Wouldn’t recommend</div>
        <div class="option-button">Overgrown or blocked</div>
        <div class="option-button">Bad weather</div>
        <div class="option-button">No signage</div>
        <div class="option-button">Unsafe path</div>
      </div>

      <div class="options" data-rating="1">
        <div class="option-button">Dangerous</div>
        <div class="option-button">Not worth it</div>
        <div class="option-button">Poorly maintained</div>
        <div class="option-button">Waste of time</div>
      </div>
    </div>
    <!-- ✅ Your untouched block ends here -->

    
  </div>

  <!-- STAGE 2: Comment box -->
  <div class="form-stage" data-stage="2" style="display:none;">
    <h3>Add photos from your walk?</h3>
     <p style="margin:0px;font-size:16px">We may feature them on the route page to help future walkers know what it’s really like.</p><br>
      
      <div class="grid" id="imageGrid">
    <label class="cell upload-btn" for="imageInput">
  <img src='https://static-00.iconduck.com/assets.00/camera-add-icon-256x256-l8dfpb4h.png' style="width:50px">
  <input type="file" id="imageInput"  multiple>

</label>

    
  </div>
<script>

  let fileBuffer = [];
  const input = document.getElementById('imageInput');
  const grid = document.getElementById('imageGrid');

  input.addEventListener('change', (event) => {
    const newFiles = Array.from(event.target.files);

    newFiles.forEach((file) => {
      fileBuffer.push(file);

      const reader = new FileReader();
      reader.onload = () => {
        const cell = document.createElement('div');
        cell.className = 'cell';

        const fileType = file.type;

        if (fileType.startsWith('video/')) {
          const video = document.createElement('video');
          video.controls = true;
          video.playsInline = true;
          video.style.width = '100%';
          video.style.maxHeight = '200px';

          const source = document.createElement('source');
          source.src = reader.result;
          source.type = fileType;

          video.appendChild(source);
          cell.appendChild(video);
        } else if (fileType.startsWith('image/')) {
          const img = document.createElement('img');
          img.src = reader.result;
          img.style.maxWidth = '100%';
          img.style.maxHeight = '100%';
          img.style.objectFit = 'cover';
          cell.appendChild(img);
        }

        // Insert before the last cell (upload button)
        const uploadBtn = document.querySelector('.upload-btn');
        grid.appendChild(cell);
      };

      reader.readAsDataURL(file);
    });

    // Clear input so same file can be re-selected
    input.value = '';
  });


</script>

   
  </div>
            
            
  <style>
textarea::placeholder {
  color: #888; /* Light grey */
}
      .form-control::placeholder{
  color: #888; /* Light grey */
      }
      .radio-group {
  display: block;
}

.radio-button {
  display: block;
  border: 1px solid #ccc;
  border-radius: 8px;
  padding: 12px;
  margin-bottom: 10px;
  font-weight: bold;
  cursor: pointer;
  transition: all 0.2s ease;
}

.radio-button input[type="radio"] {
  display: none;
}




.radio-button span {
  pointer-events: none;
}

.radio-button input[type="radio"]:checked + span {
  font-weight: bold;
  background-color: #f0f0f0;
}

/* Optional: highlight the selected button visually */
.radio-button:has(input[type="radio"]:checked) {
  border-color: #000;
  background-color: #f0f0f0;
}
 .submit-spinner i {
    font-size: 16px;
    color: white;
  }

  #submitButton:disabled {
    opacity: 0.7;
    pointer-events: none;
  }
            </style>          
            

  <!-- STAGE 3: Upload -->
  <div class="form-stage" data-stage="3" style="display:none;">
    <h3>How challenging did you find this walk?</h3>
        <p style="margin:0px;font-size:16px">Your answer helps other walkers choose routes that suit them.</p><br>
   
    <div class="radio-group">
  <label class="radio-button">
    <input type="radio" name="difficulty" value="easy">
    <span>Easy</span>
  </label>

  <label class="radio-button">
    <input type="radio" name="difficulty" value="moderate">
    <span>Moderate</span>
  </label>

  <label class="radio-button">
    <input type="radio" name="difficulty" value="hard">
    <span>Hard</span>
  </label>
</div>
      
      <br>
      
      <h3>How busy did it feel?</h3>
      
    <div class="radio-group">
  <label class="radio-button">
    <input type="radio" name="busy" value="Empty - Had it to myself">
    <span>Empty - Had it to myself</span>
  </label>

  <label class="radio-button">
    <input type="radio" name="busy" value="Very Quiet - barely saw anyone">
    <span>Very Quiet - barely saw anyone</span>
  </label>

  <label class="radio-button">
    <input type="radio" name="busy" value="A few walkers around">
    <span>A few walkers around</span>
  </label>

  <label class="radio-button">
    <input type="radio" name="busy" value="A steady flow of people">
    <span>A steady flow of people</span>
  </label>

  <label class="radio-button">
    <input type="radio" name="busy" value="Popular but enjoyable">
    <span>Popular but enjoyable</span>
  </label>

  <label class="radio-button">
    <input type="radio" name="busy" value="Felt too crowded">
    <span>Felt too crowded</span>
  </label>
</div>

</div>
   
            

  <!-- STAGE 4: Name + Submit -->
  <div class="form-stage" data-stage="4" style="display:none;">
      <h3> Anything others should know before heading out?</h3>
       <p style="margin:0px;font-size:16px">Share useful details to help fellow walkers feel prepaired.</p><br>
      
      <textarea name='details' class='form-control' rows=5 placeholder="Think about things like terrain, difficulty, facilities, or anything you’d have liked to know in advance."></textarea>
  </div>

</form>

<style>
            #continueButton:disabled {
  opacity: 0.5;
  cursor: not-allowed;
  background-color: #f0f0f0 !important;
  color: #999 !important;
  border-color: #ccc !important;
}
</style>
            
            
            
           <div class="footer">
  <div class="steps">
    <div class="step active"></div>
    <div class="step"></div>
    <div class="step"></div>
    <div class="step"></div>
  </div>
  <div class="buttons">
    <a href='end-route.php?ID=<?php echo $_GET['ID'] ?>&Token=<?php echo $_GET['Token'] ?>&totaltime=<?php echo $_GET['totaltime']?>' class="skip-link">Skip Review</a>
  
<button id="backButton" class="continue" style="background-color:#eee;color:black;border:0px;display: none;"><i class='fa fa-chevron-left'></i> Back</button>
  
      <button id="continueButton" disabled class="continue next-button" style="background-color:white;border-radius:10px;border:1px solid black;color:black">Continue <i class='fa fa-chevron-right'></i></button>
<button id="submitButton" class="continue" style="display:none; background-color:black; border-radius:10px; border:1px solid black; color:white; position:relative;">
  <span class="submit-text">Submit</span>
  <span class="submit-spinner" style="display:none; position:absolute; right:12px; top:50%; transform:translateY(-50%);">
    <i class="fa fa-spinner fa-spin"></i>
  </span>
</button>

  </div>
</div>

<script>
  let currentStage = 1;


document.querySelectorAll('.next-button').forEach(button => {
  button.addEventListener('click', () => {
    document.querySelector(`.form-stage[data-stage="${currentStage}"]`).style.display = 'none';
    currentStage++;

    // Show next stage
    const nextStage = document.querySelector(`.form-stage[data-stage="${currentStage}"]`);
    if (nextStage) {
      nextStage.style.display = 'block';
    }

    // Update step indicators
    const steps = document.querySelectorAll('.step');
    steps.forEach((step, index) => {
      step.classList.toggle('active', index === currentStage - 1);
    });

    // 🟨 If last stage, show submit instead of continue
const skipLink = document.querySelector('.skip-link');
const backButton = document.getElementById('backButton');

// Always hide skip and show back if beyond stage 1
if (currentStage > 1) {
  skipLink.style.display = 'none';
  backButton.style.display = 'inline-block';
} else {
  skipLink.style.display = 'inline-block';
  backButton.style.display = 'none';
}

// Show submit only on final stage
if (currentStage === 4) {
  document.getElementById('continueButton').style.display = 'none';
  document.getElementById('submitButton').style.display = 'inline-block';
} else {
  document.getElementById('continueButton').style.display = 'inline-block';
  document.getElementById('submitButton').style.display = 'none';
}

  });
});


    document.getElementById('backButton').addEventListener('click', function (e) {
  e.preventDefault();

  // Hide current stage
  document.querySelector(`.form-stage[data-stage="${currentStage}"]`).style.display = 'none';
  currentStage--;

  // Show previous stage
  document.querySelector(`.form-stage[data-stage="${currentStage}"]`).style.display = 'block';

  // Update step indicators
  const steps = document.querySelectorAll('.step');
  steps.forEach((step, index) => {
    step.classList.toggle('active', index === currentStage - 1);
  });

  // Manage button visibility
  const skipLink = document.querySelector('.skip-link');
  const backButton = document.getElementById('backButton');

  if (currentStage === 1) {
    skipLink.style.display = 'inline-block';
    backButton.style.display = 'none';
  } else {
    skipLink.style.display = 'none';
    backButton.style.display = 'inline-block';
  }

  document.getElementById('submitButton').style.display = 'none';
  document.getElementById('continueButton').style.display = 'inline-block';
});


document.getElementById('submitButton').addEventListener('click', function () {
  const submitBtn = document.getElementById('submitButton');
  const form = document.getElementById('walk-feedback-form');
  const formData = new FormData(form);

  // ✅ Prevent multiple taps
  submitBtn.disabled = true;
  document.querySelector('.submit-text').textContent = "Submitting...";
  document.querySelector('.submit-spinner').style.display = "inline-block";

  // Collect tags
  const selectedTags = [];
  document.querySelectorAll('.option-button.selected').forEach(btn => {
    selectedTags.push(btn.textContent.trim());
  });

  // Append form data
  formData.append('rating', selectedRating);
  formData.append('tags', selectedTags.join(','));
  formData.append('route_id', "<?php echo $routeId; ?>");
  formData.append('token', "<?php echo htmlspecialchars($_GET['Token']); ?>");

  // Append files
  fileBuffer.forEach((file) => {
    formData.append('images[]', file);
  });

  // Submit
  fetch('submit_route_feedback.php', {
    method: 'POST',
    body: formData
  })
    .then(response => response.text())
    .then(data => {
      console.log("Server response:", data);
      alert("Thanks for your feedback!");
      window.location.href = "end-route.php?ID=<?php echo $_GET['ID'] ?>&Token=<?php echo $_GET['Token'] ?>&totaltime=<?php echo $_GET['totaltime'] ?>";
    })
    .catch(error => {
      console.error("Error:", error);
      alert("Something went wrong. Please try again.");
      submitBtn.disabled = false;
      document.querySelector('.submit-text').textContent = "Submit";
      document.querySelector('.submit-spinner').style.display = "none";
    });
});

</script>


<script>
  const starsContainer = document.getElementById("stars");
  const optionGroups = document.querySelectorAll(".options");
  const ratingMessage = document.getElementById("rating-message");

  let selectedRating = 0;

  for (let i = 1; i <= 5; i++) {
    const star = document.createElement("span");
    star.textContent = "\u2605"; // Unicode star character
    star.classList.add("star");
    star.dataset.value = i;

star.addEventListener("click", () => {
  selectedRating = i;
  updateStars();
  showOptionsForRating(i);

  // 👇 Hide stats section
  const stats = document.getElementById('statsSection');
  if (stats) {
    stats.style.display = 'none';
  }

  // ✅ Enable the continue button now that a rating is selected
  document.getElementById('continueButton').disabled = false;
    
  document.getElementById('head').display = none;
});



    starsContainer.appendChild(star);
  }

  function updateStars() {
    const stars = starsContainer.querySelectorAll(".star");
    stars.forEach(star => {
      const value = parseInt(star.dataset.value);
      star.classList.remove("selected");
      if (value <= selectedRating) {
        star.classList.add("selected");
      }
    });
  }

  function showOptionsForRating(rating) {
    optionGroups.forEach(group => {
      const groupRating = parseInt(group.dataset.rating);
      group.classList.toggle("visible", groupRating === rating);
    });

    // Show a message based on selected star rating
    switch (rating) {
      case 5:
        ratingMessage.textContent = "Awesome! What made this walk special?";
        break;
      case 4:
        ratingMessage.textContent = "Great! What did you enjoy about this walk?";
        break;
      case 3:
        ratingMessage.textContent = "What should others know?";
        break;
      case 2:
        ratingMessage.textContent = "What could've been better?";
        break;
      case 1:
        ratingMessage.textContent = "What went wrong?";
        break;
      default:
        ratingMessage.textContent = "";
    }
  }
    
    // Allow toggling selected option buttons
document.querySelectorAll('.option-button').forEach(button => {
  button.addEventListener('click', () => {
    button.classList.toggle('selected');
  });
});
</script>

      
    
            
            
            
        
            
            <!--<div id='points' style="display:;">
      <br><br><br><br><br><br><br><br><br><br><br><br><br><br><br>
      <form method="get" action="end-route.php">



        <input type="hidden" name="ID" value="<?= htmlspecialchars($_GET['ID']) ?>">
        <input type="hidden" name="Token" value="<?= htmlspecialchars($_GET['Token']) ?>">
        <input type="hidden" name="totaltime" value="<?= htmlspecialchars($_GET['totaltime']) ?>">
        <input type="hidden" name="TOD" value="<?php echo $TOD; ?>">

        <button type="submit" name="log_peaks" value="0" class="btn green">Continue</button>
      </form>
   
</div>--><br><br><br><br>
            
        
        <?php if (!empty($peaks)): ?>
      <!-- <div id='points' style="display:;">
  <div class='card'>
    <div class='card-body'>
      <p style="font-size:18px">This route covered the following Wainwrights. 
          <br><small>Select the ones you’d like to add to your Wainwright Tracker:</small></p>

      <form method="get" action="end-route.php">
        <input type="hidden" name="ID" value="<?= htmlspecialchars($_GET['ID']) ?>">
        <input type="hidden" name="Token" value="<?= htmlspecialchars($_GET['Token']) ?>">
        <input type="hidden" name="totaltime" value="<?= htmlspecialchars($_GET['totaltime']) ?>">
          <input type="hidden" name="TOD" value="<?php echo $TOD; ?>">

        <ul style="margin-top:8px;margin-bottom:8px; list-style: none; padding-left: 0;">
          <?php foreach ($peaks as $p): ?>
            <li style="border:1px solid black;padding:6px;border-radius:4px;margin-bottom:6px;">
              <label style="display: flex; align-items: center;">
                <input type="checkbox" name="selected_peaks[]" value="<?= htmlspecialchars($p) ?>" checked style="margin-right: 10px;">
                <i class='fa fa-mountains' style="margin-right: 6px;"></i> <?= htmlspecialchars($p) ?>
              </label>
            </li>
          <?php endforeach; ?>
        </ul>

        

        <button type="submit" name="log_peaks" value="1" class="btn green">Continue</button>

      </form>
    </div>
  </div>
</div>
<?php else: ?>
<div id='points' style="display:;">
      <br><br><br><br><br><br><br><br><br><br><br><br><br><br><br>
      <form method="get" action="end-route.php">
        <input type="hidden" name="ID" value="<?= htmlspecialchars($_GET['ID']) ?>">
        <input type="hidden" name="Token" value="<?= htmlspecialchars($_GET['Token']) ?>">
        <input type="hidden" name="totaltime" value="<?= htmlspecialchars($_GET['totaltime']) ?>">
        <input type="hidden" name="TOD" value="<?php echo $TOD; ?>">

        <button type="submit" name="log_peaks" value="0" class="btn green">Continue</button>
      </form>
   
</div>
<?php endif; ?>-->
            
           </div>
        </div>
    </div>
    </body>
</html>
        
     
   
        
        <!--<br><br><br><br><br>
        <!--<div id='continue' style="display:none">
            <a href='end-route.php?ID=<?php echo $_GET['ID'] ?>&Token=<?php echo $_GET['Token'] ?>&totaltime=<?php echo $_GET['totaltime']?>'>
      <button class='btn btn-primary' style="width:100%;background-color:white;border:1px solid black;border-radius:20px;color:black;">Continue &nbsp;&nbsp;&nbsp; <i class='fa fa-chevron-right'></i></button>
            </a>
        </div>
        -->
            
        
    
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>   
<?php $Token=$_GET['Token'];?>              
    
    
    <?php

$params = array_merge($_GET, $_POST);

header('Location: end-route.php?' . http_build_query($params));
exit;