<?php ob_start(); 
require_once __DIR__ . '/includes/config.php';

$Rnd = bin2hex(openssl_random_pseudo_bytes(10));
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
        width:300px;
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
 $pause_seconds=$_GET['paused_seconds'];    
    
$END=date('Y-m-d H:i:s');
    $Token=$_GET['Token'];
$sql13 = "update user_freewalk_activity SET paused_seconds='$pause_seconds', elevation_gain='$elevation',  average_speed='$speed', end_time='$END', distance_travelled='$distance', time_taken='$totaltime', time_of_day='$TOD' where route_token='$Token'" or die('<br><br>Main Insert Error ' . mysqli_error());    
if ($db->query($sql13) === TRUE) { } 
else { echo "<b> Error -  " . $sql13 . "<br>" . $db->error;} 
       

    
function foo($seconds) {
  $t = round($seconds);
  return sprintf('%02d:%02d:%02d', ($t/3600),($t/60%60), $t%60);
} 
    
$minutes = $total_time; // 12 minutes and 45 seconds
$seconds = (int) round($minutes * 60);
$formatted = gmdate("H:i:s", $seconds);    
 $speed = $_GET['speed'] ?? '0.00';
    ?>
   
    <div class="page-wraper">
       <div class="page-content bottom-content">
        <div class="container">
      <br><br><br><br>
    
        
    
            
         <div id='head' style="display:">
        <h2 style="margin-top:-40px;font-size:30px;color:black">Great route, <?php echo $first_name ?>!</h2>
             <p style='font-size:16px'>Could you give us some info on this route?</p>
        </div>
            
            <div id="routeTitle" style="display:none;">
  <h2 id="routeNameDisplay" style="font-size:30px; color:black;margin-top:-40px;"></h2>
</div>
            
        <br><br>
        
    <!--    <div class='row' id="statsSection">
            
            
            <div class='col-6 col-md-3' style='margin-bottom:30px'>
        <div id='time' style="display:">
        <p style='margin:0px;color:black;font-size:18px;font-weight:400'>Time</p>
        <h1 style='margin:0px;color:#ec5e1e'><?php echo $_GET['totaltime'];?></h1>
        </div>
            </div>
            
            
              <div class='col-6 col-md-3' style='margin-bottom:30px'>
        <div id='time' style="display:">
        <p style='margin:0px;color:black;font-size:18px;font-weight:400'>Elevation Gain</p>
        <h1 style='margin:0px;color:#ec5e1e'><?php echo $elevation;?>ft</h1>
        </div>
            </div>
            
            <div class='col-6 col-md-3'>
        <div id='distance' style="display:">
         <p style='margin:0px;color:black;font-size:18px;font-weight:400'>Distance </p>
        <h1 style='margin:0px;display:inline-block;color:#ec5e1e' id='distanceWalked'><?php echo $_GET['distance'];?></h1><p style='display:inline-block;color:#ec5e1e'>km</p>
        </div>
            </div>
        
            
            <div class='col-6 col-md-3'>
        <div id='speed' style="display:">
         <p style='margin:0px;color:black;font-size:18px;font-weight:400'>Avg. Speed</p>
        <h1 style='margin:0px;display:inline-block;color:#ec5e1e' id='speedData'><?php echo $speed ?></h1><p style='display:inline-block;color:#ec5e1e'>kmh</p>
        </div>
            </div>
            
            
      
            
            
            
        </div> -->
          <br><br>
<style>

  .form-stage {
    margin-top: -80px;
     background-color:white;
      padding:20px;
      border-radius:10px;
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
    

  .ai-badge {
    background: linear-gradient(to right, #f0f0f0, #ffffff);
    border: 1px solid #ccc;
    border-radius: 20px;
    font-size: 12px;
    padding: 4px 10px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-weight: 500;
    color: #333;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
  }

  .ai-badge i {
    color: #ec5e1e;
    font-size: 14px;
  }
    
    .options-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 10px;
}

.option-button {
  padding: 8px 12px;
  border: 1px solid #ccc;
  border-radius: 6px;
  background: #fff;
  cursor: pointer;
  transition: all 0.2s ease;
  font-size: 15px;
}

.option-button.selected {
  background: #ec5e1e;
  color: #fff;
  border-color: #ec5e1e;
  font-weight: bold;
}

</style>


         
 <form id="freewalk-route-form" action="submit_freewalk.php" method="POST" enctype="multipart/form-data" style="margin-top:-50px">
  <input type="hidden" name="Token" value="<?= htmlspecialchars($_GET['Token']) ?>">

  <!-- Route Name -->
  <div class="form-stage" data-stage="1">
        <h3>Name your route</h3>
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap;">
  <p style="margin: 0px; font-size: 16px;">Give your walk a clear, memorable name</p>
  
</div>
     
    <input type="text" name="route_name" id="route_name_input" placeholder="e.g. Woodland Loop via Summit View" required>
      <span class="ai-badge" style="margin-top: 6px;">
    <i class="fa fa-magic"></i> AI generated mame – feel free to amend
  </span>
      
      <br><br>
      
      
      <div class="form-group" style="margin-top: 20px;">
          
           <h3>Difficulty</h3>
          
  <label for="route_difficulty" >How difficult would you say this route is?</label>
  <select name="route_difficulty" id="route_difficulty" required style="padding-left:10px;margin-top:10px">
    <option value="">Select...</option>
    <option value="Easy">Easy</option>
    <option value="Moderate">Moderate</option>
    <option value="Hard">Hard</option>
  </select>
  <div id="difficultyHelper" style="font-size: 13px; color: #555; margin-top: 6px;">
    <i class="fa fa-wand-magic-sparkles" style="margin-right: 5px;"></i>  Analysing <i class='fa fa-spinner fa-spin'></i>
  </div>
</div>

      
  </div>

  <div class="form-stage" data-stage="2" style="display:none;">
  <h3>Describe your route</h3>
<div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap;">
  <p style="margin: 0px; font-size: 16px;">What should others know about this walk?</p>
  
</div>



  <div class="description-wrapper" style="position: relative;">
    <textarea name='route_description' class='form-control' rows=6 placeholder="Include terrain, highlights, access, etc." required style='height:300px'></textarea>
    
     
  </div>
</div>


  <!-- Upload Images -->
  <div class="form-stage" data-stage="3" style="display:none;">
    <h3>Add photos from your walk</h3>
    <p style="margin:0px;margin-bottom:10px;font-size:16px">Photos help others visualise the route</p>
    
    <div class="grid" id="imageGrid">
      <label class="cell upload-btn" for="imageInput">
        <img src='https://static-00.iconduck.com/assets.00/camera-add-icon-256x256-l8dfpb4h.png' style="width:50px">
        <input type="file" id="imageInput" name="images[]" multiple>
      </label>
    </div>
  </div>
     
     
     
    
  <div class="form-stage" data-stage="4" style="display:none;">
    <h3>Attractions</h3>
    <p style="margin:0px;margin-bottom:10px;font-size:16px">What did you pass or experience along the way?</p>
    
   
  <div class="options-grid">
    <label class="option-button">
      <input type="checkbox" name="features[]" value="Waterfall" hidden> Waterfall
    </label>
    <label class="option-button">
      <input type="checkbox" name="features[]" value="Lake" hidden> Lake
    </label>
    <label class="option-button">
      <input type="checkbox" name="features[]" value="Viewpoints" hidden> Viewpoints
    </label>
    <label class="option-button">
      <input type="checkbox" name="features[]" value="Forest" hidden> Forest
    </label>
    <label class="option-button">
      <input type="checkbox" name="features[]" value="River" hidden> River
    </label>
    <label class="option-button">
      <input type="checkbox" name="features[]" value="Wildlife" hidden> Wildlife
    </label>
    <label class="option-button">
      <input type="checkbox" name="features[]" value="Cave" hidden> Cave
    </label>
    <label class="option-button">
      <input type="checkbox" name="features[]" value="Railway Path" hidden> Railway Path
    </label>
    <label class="option-button">
      <input type="checkbox" name="features[]" value="Historic Site" hidden> Historic Site
    </label>
    <label class="option-button">
      <input type="checkbox" name="features[]" value="Pub Walk" hidden> Pub Walk
    </label>
    <label class="option-button">
      <input type="checkbox" name="features[]" value="Bird Watching" hidden> Bird Watching
    </label>
    <label class="option-button">
      <input type="checkbox" name="features[]" value="Beach" hidden> Beach
    </label>
  </div>
</div>

     
     
     
     
     <div class="form-stage" data-stage="5" style="display:none;">
  <h3> Suitability</h3>
  <p>Who or what is this route good for?</p>

  <div class="options-grid">
    <label class="option-button">
      <input type="checkbox" name="tags[]" value="Dog Friendly" hidden> Dog Friendly
    </label>
    <label class="option-button">
      <input type="checkbox" name="tags[]" value="Dogs on a Lead" hidden> Dogs on a Lead
    </label>
    <label class="option-button">
      <input type="checkbox" name="tags[]" value="Child Friendly" hidden> Child Friendly
    </label>
    <label class="option-button">
      <input type="checkbox" name="tags[]" value="Wheelchair Friendly" hidden> Wheelchair Friendly
    </label>
    <label class="option-button">
      <input type="checkbox" name="tags[]" value="Pram Friendly" hidden> Pram Friendly
    </label>
    <label class="option-button">
      <input type="checkbox" name="tags[]" value="Paved" hidden> Paved
    </label>
    <label class="option-button">
      <input type="checkbox" name="tags[]" value="Partially Paved" hidden> Partially Paved
    </label>
    <label class="option-button">
      <input type="checkbox" name="tags[]" value="Rocky" hidden> Rocky
    </label>
    <label class="option-button">
      <input type="checkbox" name="tags[]" value="No Shade" hidden> No Shade
    </label>
    <label class="option-button">
      <input type="checkbox" name="tags[]" value="Scrambling" hidden> Scrambling
    </label>

    <label class="option-button">
      <input type="checkbox" name="tags[]" value="Off Track" hidden> Off Track
    </label>
  </div>
</div>

     
     
     
     <div class="form-stage" data-stage="6" style="display:none;">
  <h3>Activities</h3>
  <p>What was this route great for?</p>

  <div class="options-grid">
    <label class="option-button">
      <input type="checkbox" name="activities[]" value="Hiking" hidden> Hiking
    </label>
    <label class="option-button">
      <input type="checkbox" name="activities[]" value="Walking" hidden> Walking
    </label>
    <label class="option-button">
      <input type="checkbox" name="activities[]" value="Running" hidden> Running
    </label>
    <label class="option-button">
      <input type="checkbox" name="activities[]" value="Camping" hidden> Camping
    </label>
  </div>
</div>

     

     
     
     
     <div class="form-stage" data-stage="7" style="display:none;">
  <h3>What you’ll need <span style="font-weight:400;">(Optional)</span></h3>
         <textarea type="text" name="gear_needed" placeholder="Any gear you'd recommend bringing?"></textarea>

  <br><br>

  <h3 style="margin-top:18px">Rate this route</h3>
  <p style="margin-bottom:10px;">How would you rate it overall.</p>
  <div id="stars" class="star-rating" style="margin-top:-10px"></div>
  <input type="hidden" name="user_rating" id="user_rating" value="">

  <br>

  <h3 style="margin-top:-18px">Notes for Go Guide <span style="font-weight:400;">(Optional)</span></h3>
  <p>Anything else you’d like to tell us before we review it?</p>
  <textarea name="review_notes" placeholder="e.g. Access issues, closures, or suggestions" rows="4" style="width:100%;padding:10px;margin-top:10px;"></textarea>
</div>

     
  <!-- Submit -->
  <div class="form-stage" data-stage="8" style="display:none;">
  <h3>Ready to submit, <?php echo $first_name ?>?</h3><br>
  
<div style='padding:10px;background-color:#eee;border-radius:10px'>      
    <h6>Route Summary</h6>
    
<ul style="list-style: none; padding-left: 0;">
<li> Route Name: <span id="routeNamePreview" style="font-weight:bold">...</span>
  <li>Distance: <span id="routeDistance" style="font-weight:bold">Calculating...</span></li>
  <li>Elevation Gain: <span id="elevationGain" style="font-weight:bold">Calculating...</span></li>
</ul>
      </div>
      <br>
    Routes you submit may be reviewed and made available to other Go Guide users. Your personal details will not be shared.
  </p>
</div>
</form>

 
            
            
           <div class="footer">
  <div class="steps">
    <div class="step active"></div>
    <div class="step"></div>
      <div class="step"></div>
    <div class="step"></div>
      <div class="step"></div>
    <div class="step"></div>
      <div class="step"></div>
      <div class="step"></div>
  </div>

               
               <div class="buttons">
  <button id="backButton" class="continue" style="background-color:#eee;color:black;border:0px;display: none;"><i class='fa fa-chevron-left'></i> Back</button>
  
                   
<a href='activity.php?Rand=<?php echo $rnd ?>&Token=<?php echo $_GET['Token']; ?>' class="skip-link" id="skipLink">Skip</a>

                   
  <button id="continueButton" class="continue next-button">Next <i class='fa fa-chevron-right'></i></button>
  <button id="submitButton" class="continue" style="display:none;">
  <span class="submit-text">Submit</span>
  <span class="submit-spinner" style="display:none;">
    <i class="fa fa-spinner fa-spin"></i>
  </span>
</button>
</div>
               
               
</div>
<script>
const token = "<?php echo htmlspecialchars($_GET['Token']); ?>";
fetch(`generate_freewalk_difficulty.php?Token=${token}`)
  .then(res => res.json())
  .then(data => {
    console.log("🎯 Difficulty response:", data);
    if (data.difficulty) {
      const select = document.getElementById('route_difficulty');
      const helper = document.getElementById('difficultyHelper');
      const difficulty = data.difficulty.charAt(0).toUpperCase() + data.difficulty.slice(1).toLowerCase();

      select.value = difficulty;
      helper.innerHTML = ``;
    }
  })
  .catch(err => console.error("❌ Error fetching difficulty:", err));


document.querySelectorAll('.option-button').forEach(button => {
  button.addEventListener('click', () => {
    const checkbox = button.querySelector('input[type="checkbox"]');
    checkbox.checked = !checkbox.checked;
    button.classList.toggle('selected', checkbox.checked);
  });
});


let queuedImages = []; // Holds all selected images

document.getElementById('imageInput').addEventListener('change', function (event) {
    const files = event.target.files;
    const grid = document.getElementById('imageGrid');

    for (const file of files) {
        if (!file.type.startsWith('image/')) continue;

        queuedImages.push(file); // Save the image

        const reader = new FileReader();
        reader.onload = function (e) {
            const cell = document.createElement('div');
            cell.className = 'cell preview';

            const img = document.createElement('img');
            img.src = e.target.result;

            cell.appendChild(img);
            grid.appendChild(cell);
        };

        reader.readAsDataURL(file);
    }

    // ✅ Reset input so same file can be selected again
    this.value = "";
});
</script>

           
           


            <script>
document.addEventListener('DOMContentLoaded', () => {
  const token = "<?php echo htmlspecialchars($_GET['Token']); ?>";
  const nameInput = document.querySelector("input[name='route_name']");
  const overlay = document.querySelector(".spinner-overlay");

  // Optional loading state
  if (overlay) overlay.style.display = "flex";
  if (nameInput) nameInput.placeholder = "Generating route name...";

  fetch(`generate_freewalk_name.php?Token=${token}`)
    .then(res => res.json())
    .then(data => {
      if (data.name && nameInput) {
        nameInput.value = data.name;
      }
    })
    .catch(err => {
      console.error("Failed to load route name", err);
      if (nameInput) nameInput.placeholder = "Enter a walk name";
    })
    .finally(() => {
      if (overlay) overlay.style.display = "none";
    });
});
</script>

            
<script>
  let currentStage = 1;

 document.querySelectorAll('.next-button').forEach(button => {
  button.addEventListener('click', () => {
    // Hide current step
    document.querySelector(`.form-stage[data-stage="${currentStage}"]`).style.display = 'none';

    // Increment step
    currentStage++;

      
     if (currentStage === 8) {
  const routeName = document.getElementById('route_name_input').value;
  document.getElementById('routeNamePreview').textContent = routeName || "this route";
}
      
      
      
      const token = "<?php echo htmlspecialchars($_GET['Token']); ?>";

fetch(`freewalk_calc_ele.php?Token=${token}&Rand=<?php echo $Rnd ?>`)
  .then(res => res.json())
  .then(data => {
    document.getElementById('routeDistance').textContent = `${data.distance_km}km`;
    document.getElementById('elevationGain').textContent = `${data.gain_m}m`;
  })
  .catch(err => {
    console.error("Error fetching route stats:", err);
    document.getElementById('routeDistance').textContent = "Unavailable";
    document.getElementById('elevationGain').textContent = "Unavailable";
  });


      
    // Show next step
    const nextStage = document.querySelector(`.form-stage[data-stage="${currentStage}"]`);
    if (nextStage) nextStage.style.display = 'block';

    // Update step indicator bar
    const steps = document.querySelectorAll('.step');
    steps.forEach((step, index) => {
      step.classList.toggle('active', index === currentStage - 1);
    });

    // Show/hide buttons
    document.getElementById('head').style.display = currentStage === 1 ? 'block' : 'none';  
    document.getElementById('backButton').style.display = currentStage > 1 ? 'inline-block' : 'none';
    document.getElementById('continueButton').style.display = currentStage === 8 ? 'none' : 'inline-block';
    document.getElementById('submitButton').style.display = currentStage === 8 ? 'inline-block' : 'none';
    document.getElementById('skipLink').style.display = currentStage === 1 ? 'inline-block' : 'none';
      
      if (currentStage > 1) {
  const routeNameInput = document.getElementById('route_name_input');
  const routeTitleDiv = document.getElementById('routeTitle');
  const routeNameDisplay = document.getElementById('routeNameDisplay');

  if (routeNameInput && routeNameInput.value.trim() !== "") {
    routeNameDisplay.textContent = routeNameInput.value;
    routeTitleDiv.style.display = "block";
  }
}


  });
});

  document.getElementById('submitButton').addEventListener('click', function () {
    const submitBtn = document.getElementById('submitButton');
    const form = document.getElementById('freewalk-route-form');
   
      const formData = new FormData(form);
queuedImages.forEach((file, index) => {
    formData.append('images[]', file); // Add all queued images
});

      
      const imageInput = document.getElementById('imageInput');
console.log("🧪 Images selected:", imageInput.files.length);
for (let i = 0; i < imageInput.files.length; i++) {
  console.log("🖼", imageInput.files[i].name);
}


    // ✅ Prevent multiple taps
    submitBtn.disabled = true;
    document.querySelector('.submit-text').textContent = "Submitting...";
    document.querySelector('.submit-spinner').style.display = "inline-block";

    // Submit
    fetch('submit_freewalk.php', {
      method: 'POST',
      body: formData
    })
      .then(response => response.text())
      .then(data => {
        console.log("Server response:", data);
        alert("Thanks – your route has been saved.");
      window.location.href = "created-routes.php?Rand=<?php echo $rnd ?>&Token=<?php echo $_GET['Token']; ?>";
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
  document.getElementById('backButton').addEventListener('click', () => {
    // Hide current stage
    document.querySelector(`.form-stage[data-stage="${currentStage}"]`).style.display = 'none';

    // Decrement stage
    currentStage--;
document.getElementById('head').style.display = currentStage === 1 ? 'block' : 'none';
    // Show previous stage
    const previousStage = document.querySelector(`.form-stage[data-stage="${currentStage}"]`);
    if (previousStage) previousStage.style.display = 'block';

    // Update step indicators
    const steps = document.querySelectorAll('.step');
    steps.forEach((step, index) => {
      step.classList.toggle('active', index === currentStage - 1);
    });

    // Hide submit button and show continue button if not on final stage
    if (currentStage < 4) {
     document.getElementById('submitButton').style.display = currentStage === 8 ? 'inline-block' : 'none';
document.getElementById('continueButton').style.display = currentStage === 8 ? 'none' : 'inline-block';
    }

    // Hide back button on first stage
    if (currentStage === 1) {
      document.getElementById('backButton').style.display = 'none';
        document.getElementById('skipLink').style.display = currentStage === 1 ? 'inline-block' : 'none';
        document.getElementById('routeTitle').style.display = 'none';

    }
  });
</script>

            
<script>
document.addEventListener("DOMContentLoaded", () => {
  const starsContainer = document.getElementById("stars");
  const userRatingInput = document.getElementById("user_rating");
  let selectedRating = 0;

  for (let i = 1; i <= 5; i++) {
    const star = document.createElement("span");
    star.textContent = "★";
    star.classList.add("star");
    star.dataset.value = i;

    star.addEventListener("click", () => {
      selectedRating = i;
      userRatingInput.value = i; // ✅ ACTUALLY SETS IT
      updateStars();
    });

    starsContainer.appendChild(star);
  }

  function updateStars() {
    const stars = starsContainer.querySelectorAll(".star");
    stars.forEach(star => {
      const value = parseInt(star.dataset.value);
      star.classList.toggle("selected", value <= selectedRating);
    });
  }
});
</script>


      
    
            
            
            
        
        <br><br><br><br>
            
        
            
           </div>
        </div>
    </div>
    </body>
</html>
        
     
   
      
            
        
    
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>   
<?php $Token=$_GET['Token'];?>              
 
         
 