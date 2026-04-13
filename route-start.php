<!DOCTYPE html>
<?php
require_once __DIR__ . '/includes/config.php';

$user_token=$_COOKIE['tkn'];
$RouteID=$_GET['RouteID'];

$result4022=mysqli_query($db, "SELECT * FROM routes where id='$RouteID'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result4022);										 
$routename =$row ['name']; 
$routedesc =$row ['description']; 
$distance =$row ['distance']; 
$time =$row ['time']; 
$startlat=$row['startLat'];
$startlng=$row['startLng'];
$destlat=$row['destLat'];
$destlng=$row['destLng'];

$result402=mysqli_query($db, "SELECT * FROM session_tokens where session_token='$user_token'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result402);										 
$user_logged_in =$row ['user_id']; 


$result302=mysqli_query($db, "SELECT * FROM users where id='$user_logged_in'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result302);										 
$first_name =$row ['first_name'];  
$last_name =$row ['last_name']; 
$picture =$row ['picture'];

if($picture==''){$picture='https://local-tourist.co.uk/app2/assets/images/avatar/avatar.jpg';}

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
	<meta name="viewport" content="initial-scale=1,maximum-scale=1,user-scalable=no">
<link href="https://api.mapbox.com/mapbox-gl-js/v2.14.1/mapbox-gl.css" rel="stylesheet">
<script src="https://api.mapbox.com/mapbox-gl-js/v2.14.1/mapbox-gl.js"></script>
<script src='https://api.mapbox.com/mapbox-gl-js/plugins/mapbox-gl-directions/v3.1.3/mapbox-gl-directions.js'></script>
<link rel='stylesheet' href='https://api.mapbox.com/mapbox-gl-js/plugins/mapbox-gl-directions/v3.1.3/mapbox-gl-directions.css' type='text/css' />
<link href="https://api.mapbox.com/mapbox-assembly/v1.3.0/assembly.min.css" rel="stylesheet"/>
<script src='https://unpkg.com/@turf/turf@6/turf.min.js'></script>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.4/jquery.min.js"></script>
    <!-- Favicons Icon -->
	<link rel="shortcut icon" type="image/x-icon" href="assets/images/favicon.png" />
    
    <!-- Title -->
	<title>Route</title>
	
	<!-- PWA Version -->
	<link rel="manifest" href="manifest.json">
    
    <!-- Stylesheets -->
	<link rel="stylesheet" href="assets/vendor/bootstrap-touchspin/dist/jquery.bootstrap-touchspin.min.css">
    <link rel="stylesheet" href="assets/vendor/swiper/swiper-bundle.min.css">
    <link rel="stylesheet" type="text/css" href="assets/css/style.css">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@100;300;400;700;900&family=Roboto+Slab:wght@100;300;500;600;800&display=swap" rel="stylesheet">
 <script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
</head>   
<body class="bg-white" onload="getLocation()">
<div class="page-wraper">
    
    <!-- Header -->
	
    <!-- Header End -->
<script>

function getLocation() {

var x = document.getElementById("distanceFromStart");

navigator.geolocation.getCurrentPosition(
function(position) {
var latLngA = new google.maps.LatLng(position.coords.latitude,position.coords.longitude);
var latLngB = new google.maps.LatLng(<?php echo $startlat ?>, <?php echo $startlng ?>);
var distance = google.maps.geometry.spherical.computeDistanceBetween(latLngA, latLngB);

  var miles= distance*0.000621371192;
               // alert(miles);//In metres

//x.innerHTML = 'You are ' + miles.toFixed(1) + ' miles away form the start';
//alert ('lat:' + position.coords.latitude + 'long' + position.coords.longitude);

},
function() {
alert("geolocation not supported!!");
}
);
}

</script>
 
    
<style>
    .directions-control.directions-control {
   /* width: 100%;
   /* max-width: 100%;
   /* height: 500px;
}
    </style>
    
        <script src="https://maps.google.com/maps/api/js?sensor=false&v=3&libraries=geometry"></script>

   <header class="header" style="border-bottom:0px !important;">
        <div class="" style="position: fixed; width: 100%; z-index: 999999999; background-color: white;">
            <div class="container">
                <div class="header-content" style="padding-top:58px;padding-bottom:0px">
                   <div class='row' style="margin-top:0px;width:100%">
                    <div class='col-md-1 col-1'><h1 style="margin-top:-10px"><a href='route.php?ID=<?php echo $RouteID ?>'><i class='fa fa-chevron-left'></i></a></h1></div>
                        <div class='col-md-10 col-10'>
                    <h2 style="margin-top:-10px;color:black"><?php echo $routename ?></h2>
                </div>
                      <div class='col-md-1 col-1'>
                          <h1 style="color:black"><i class='fa-light fa-info-circle' data-bs-toggle="offcanvas" data-bs-target="#offcanvasBottom2" ></i></h1>
                    </div>
                    </div>
        </div>
        </div>
        </div>
    </header>
   
    
   
      
    
    
    
    
    
    
      <!-- Option Bar -->
    <div class="offcanvas offcanvas-bottom" tabindex="-1" id="offcanvasBottom2">
        <div class="container">
            <div class="offcanvas-body small text-left">
                
               <div style='padding:10px;border:1px solid black;border-radius:4px'>
                    
                    <center><img src='https://corpassets.what3words.com/wp-content/uploads/2020/09/w3w_HorizontalLogo_RGB_Fullcolour_ENG.png' style='height:50px'>
                    
                   <p style='margin:0px'>  <span style='font-weight:600'>Starting Point: </span>
              
                
                
<?php

$curl = curl_init();

curl_setopt_array($curl, array(
CURLOPT_URL => "https://api.what3words.com/v3/convert-to-3wa?coordinates=$startlng,$startlat&key=FB0N5YDU",
CURLOPT_RETURNTRANSFER => true,
CURLOPT_ENCODING => '',
CURLOPT_MAXREDIRS => 10,
CURLOPT_TIMEOUT => 0,
CURLOPT_FOLLOWLOCATION => true,
CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
CURLOPT_CUSTOMREQUEST => 'GET',
CURLOPT_HTTPHEADER => array(
'X-DreamFactory-API-Key: f78ff90f8af196b4251287051fe86fb63600c3e0414a6ce63cc7903083738470',
'date: 2023-04-01',
'Content-Type: application/json',
'Auth-Api-Key: 5f2a749e-d913-4807-b2ca-cad047a39e95'
),
));

$response = curl_exec($curl);

curl_close($curl);
$data = json_decode($response);
    
    echo"  <a href='https://what3words.com/$data->words' target='_BLANK'> $data->words</a>";    ?>         
                
             </p>  
                
                
   <p style='margin:0px'><span style='font-weight:600'>Finishing Point: </span>
              
                
                
<?php

$curl = curl_init();

curl_setopt_array($curl, array(
CURLOPT_URL => "https://api.what3words.com/v3/convert-to-3wa?coordinates=$destlng,$destlat&key=FB0N5YDU",
CURLOPT_RETURNTRANSFER => true,
CURLOPT_ENCODING => '',
CURLOPT_MAXREDIRS => 10,
CURLOPT_TIMEOUT => 0,
CURLOPT_FOLLOWLOCATION => true,
CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
CURLOPT_CUSTOMREQUEST => 'GET',
CURLOPT_HTTPHEADER => array(
'X-DreamFactory-API-Key: f78ff90f8af196b4251287051fe86fb63600c3e0414a6ce63cc7903083738470',
'date: 2023-04-01',
'Content-Type: application/json',
'Auth-Api-Key: 5f2a749e-d913-4807-b2ca-cad047a39e95'
),
));

$response = curl_exec($curl);

curl_close($curl);
$data = json_decode($response);
    
    echo"  <a href='https://what3words.com/$data->words' target='_BLANK'> $data->words</a>";    ?>         
                
             </p> 
                  </center>              
                </div><br>
                <p> <?php echo $routedesc ?></p>

<hr>
<div class='row'>

                        <div class='col-6'><center>
                                <p style='font-weight:900'>Distance</p>
                                <p style='color: rgb(69, 60, 144); font-size: 1.25rem;font-family: -apple-system,BlinkMacSystemFont,SF UI Text,Helvetica Neue,Helvetica,Arial,sans-serif;'><?php echo $distance ?> <span style='color: rgb(69, 60, 144);font-size: 0.75rem;'>mi</span></p>
                            </center>
                        </div>


                        <div class='col-6'><center>
                                <p style='font-weight:900'>Duration</p>
                                <p style='color: rgb(69, 60, 144); font-size: 1.25rem;font-family: -apple-system,BlinkMacSystemFont,SF UI Text,Helvetica Neue,Helvetica,Arial,sans-serif;'><?php echo $time ?></p>
                            </center>
                        </div>

<!--
                        <div class='col-4'><center>
                                <p style='font-weight:900'>Difficulty</p>
                                <?php echo"<div class='badge badge-$ratingType' style='font-size:18px;margin-top:-2px;font-weight:500;font-family: -apple-system,BlinkMacSystemFont,SF UI Text,Helvetica Neue,Helvetica,Arial,sans-serif;'>$rating</div>";?>
                            </center>
                        </div>
-->
                    </div>
                
                <hr>
                <center>
                  <!--  <a href='newmapsat.php?RouteID=<?php echo $RouteID ?>'>
                  <button class='btn' style="font-size:12px;text-align:center;padding:20px;font-weight:900;margin-bottom:0px;border-radius:10px;background-color:black;color:white;font-family: -apple-system,BlinkMacSystemFont,SF UI Text,Helvetica Neue,Helvetica,Arial,sans-serif;"> Satellite Map </button>
                    </a>-->
                
            
                <script src="https://code.jquery.com/jquery-3.2.1.slim.min.js" integrity="sha384-KJ3o2DKtIkvYIK3UENzmM7KCkRr/rE9/Qpg6aAZGJwFDMVNA/GpGFF93hXpG5KkN" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.12.9/dist/umd/popper.min.js" integrity="sha384-ApNbgh9B+Y1QKtv3Rn7W3mgPxhU9K/ScQsAP7hUibX39j7fakFPskvXusvfa0b4Q" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/js/bootstrap.min.js" integrity="sha384-JZR6Spejh4U02d8jOt6vLEHfe/JQGiRRSQQxSfFWpi1MquVdAyjUar5+76PVCmYl" crossorigin="anonymous"></script>
                    
                <div class="dropdown show">
  <a class="btn btn-primary dropdown-toggle" href="#" role="button" id="dropdownMenuLink" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
   Map Type
  </a>

  <div class="dropdown-menu" aria-labelledby="dropdownMenuLink" style="border:1px solid black;margin-left:-40px;width:60%">
   <a class="dropdown-item" href="newmap.php?RouteID=<?php echo $RouteID ?>">Outdoors</a>
    <a class="dropdown-item" href="newmapsat.php?RouteID=<?php echo $RouteID ?>">Satellite</a>
    <a class="dropdown-item" href="newmapstreets.php?RouteID=<?php echo $RouteID ?>">Streets</a>
      <a class="dropdown-item" href="newmapdark.php?RouteID=<?php echo $RouteID ?>">Dark</a> 
      <a class="dropdown-item" href="newmaplight.php?RouteID=<?php echo $RouteID ?>">Light</a>  
  </div>
</div>
                
                </center>
            </div>
        </div>
    </div>


    
  <style>
    hr {
    margin: 0.4rem;
    color: inherit;
    background-color: currentColor;
    border: 0;
    opacity: 0.25;
}
      .row {
    --bs-gutter-x: 0px; 
      }
    </style>  
    
   <!-- Page Content -->
    <div class="page-content" style="padding-bottom:30px;margin-top:70px">
        <div class="content-inner pt-0">
			
 <script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script> 
         
<div class="flex relative" style="height:60vh" >

  <div class="flex-child-grow" id="map" ></div>
</div>
     
            
           

            
     <div style="padding:12px;height:260px;overflow-x: hidden;overflow-y: scroll;">
         <h4 style='margin:0px;'>Directions</h4>
        
       
         

        
         
<?php
    $startLat = -74.63458;
    $startLng = 40.00789;
    $destLat = -74.54943847656448;
    $destLng = 40.09251340326446;
if(!empty($_GET['RouteID'])){

  $id = (int) $_GET['RouteID'];
 

    $sql = "SELECT * FROM routes where id = ".$id;
    $returnData = [];

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        $returnData = $stmt->fetch(PDO::FETCH_ASSOC);
      
    } catch (Exception $e) {
        die($e);
    }
  
  if(!empty($returnData)){
    $startLat = $returnData['startLat'];
    $startLng = $returnData['startLng'];
    $destLat = $returnData['destLat'];
    $destLng = $returnData['destLng'];
  }
}


?>
         


<script>

var startLat = <?php echo $startLat ?>;
var startLng = <?php echo $startLng ?>;
var destLat = <?php echo $destLat ?>;
var destLng = <?php echo $destLng ?>;

// Client
mapboxgl.accessToken = '<?= MAPBOX_TOKEN ?>';


const  map = new mapboxgl.Map({ 
container: 'map',
style: 'mapbox://styles/mapbox/outdoors-v12',
center: [startLat, startLng], // starting position [lng, lat]
zoom: 13 // starting zoom
});

const  directions = new MapboxDirections({
accessToken: mapboxgl.accessToken,
unit: 'imperial',
profile: 'mapbox/walking',
interactive: false,
controls: {
inputs: false,
instructions: false,
profileSwitcher: false,
attributionControl: false,
    
}
});

map.addControl(directions);
map.on('load', () => {

directions.setOrigin([startLat, startLng]);
let bounds = new mapboxgl.LngLatBounds();
bounds.extend([startLat, startLng]);
bounds.extend([destLat, destLng]);
directions.setDestination([destLat, destLng]);
map.fitBounds(bounds, {padding: 900, duration: 3000});
    
});

map.addLayer({
'id': 'route',
'type': 'line',
'source': {
'type': 'geojson',
'data': geojson
},
'layout': {
'line-join': 'round',
'line-cap': 'round'
},
'paint': {
'line-color': '#ff0000',
'line-width': 5,
'line-opacity': 0.75
}
});

    
map.addControl(new mapboxgl.NavigationControl());  
// Add geolocate control to the map.
map.addControl(
new mapboxgl.GeolocateControl({
positionOptions: {
enableHighAccuracy: true
},
// When active the map will receive updates to the device's location as it changes.
trackUserLocation: true,
// Draw an arrow next to the location dot to indicate which direction the device is heading.
showUserHeading: true
})
);

</script>
 
 
                    
              
          
              
		
		</div>
        
    </div>    
     
	

	<!-- PWA Offcanvas 
	<div class="offcanvas offcanvas-bottom pwa-offcanvas">
		<div class="container">
			<div class="offcanvas-body small">
				<img class="logo" src="assets/images/icon.png" alt="">
				<h5 class="title">Foodia on Your Home Screen</h5>
				<p>Install Foodia - Food Restaurant on your home screen, and access it just like a regular app</p>
				<a href="javascrpit:void(0);" class="btn btn-sm btn-primary pwa-btn">Add to Home Screen</a>
				<a href="javascrpit:void(0);" class="btn btn-sm pwa-close light btn-secondary ms-2">Maybe later</a>
			</div>
		</div>
	</div>
	<div class="offcanvas-backdrop pwa-backdrop"></div>
	<!-- PWA Offcanvas End -->
	
</div>  
<!--**********************************
    Scripts
***********************************-->
<script src="assets/js/jquery.js"></script>
<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="assets/vendor/swiper/swiper-bundle.min.js"></script><!-- Swiper -->
<script src="assets/js/dz.carousel.js"></script><!-- Swiper -->
<script src="assets/vendor/bootstrap-touchspin/dist/jquery.bootstrap-touchspin.min.js"></script><!-- Swiper -->
<script src="assets/js/settings.js"></script>
<script src="assets/js/custom.js"></script>
<script src="assets/js/index.js" defer></script>
<script>
    $(".stepper").TouchSpin();
</script>
</body>
</html>