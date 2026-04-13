<!DOCTYPE html>
<?php
require_once __DIR__ . '/includes/config.php';

$n = 32;
function getRandomString($n)
{
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $randomString = '';

    for ($i = 0; $i < $n; $i++) {
        $index = rand(0, strlen($characters) - 1);
        $randomString .= $characters[$index];
    }

    return $randomString;
}

$Random=getRandomString($n); 


$user_token=$_GET['User'];
$Token = $_GET['Token'];
$RouteID = $_GET['RouteID'];


$result4402=mysqli_query($db, "SELECT * FROM user_live_location where share_token='$Token'")or die('Error 4402' . mysqli_error());             
$allpoints = mysqli_num_rows($result4402);
$MidPoint=$allpoints/2;
$MidPoint=round($MidPoint);



$result4202=mysqli_query($db, "SELECT * FROM user_live_location where share_token='$Token' order by id desc limit 1")or die("Error 57 - $Token " . mysqli_error());           
$row = mysqli_fetch_array($result4202);										 
$midLat =$row ['lat']; 
$midLon =$row ['lon']; 



$sql = "SELECT lat, lon FROM  user_live_location where share_token='$Token' order by id asc";

$result = $db->query($sql);

// Store the waypoints in a PHP array
$waypoints = array();
$coordinates = array();
if ($result->num_rows > 0) {
  while($row = $result->fetch_assoc()) {
    $waypoints[] = array($row["lon"], $row["lat"]);
    $coordinates[] = $row['lat'] . ',' . $row['lon'];
  }
}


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
<body class="bg-white" >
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
   /* height: 500px; */
}
    .mapboxgl-ctrl-top-right {
   
    margin-top: 20px;
}
 
    </style>
    
        <script src="https://maps.google.com/maps/api/js?sensor=false&v=3&libraries=geometry"></script>

 <script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script> 
        
<div class="flex relative" style="height:100vh" >

  <div class="flex-child-grow" id="map" ></div>
</div>
     <br>
 
       
      <!--   <div style="padding:12px;height:260px;overflow-x: hidden;overflow-y: scroll;">
         <h4 style='margin:0px;color:black'>Directions</h4>
     <p style="marfin:0px"><?php echo $distance ?> | <?php echo $time ?><br>
             <span style='font-size:10px;color:black'>Tap a direction to show on the map</span></p><hr>-->
       
         
        <!-- <div class='row' style='margin-top:0px'>
     <div class='col-md-1 col-1' style='padding-top:0px'>
     <i class='fa fa-map-marker' style='color:green'></i>
     </div>
     <div class='col-md-11 col-11'>
     <strong style='font-weight:900;color:black'>Start at point A on the map </strong>
     </div>
     </div><hr>-->
<?php

// $apiEndpoint = 'https://api.mapbox.com/directions/v5/mapbox/driving/';
// $params = array(
//     'access_token' => 'pk.eyJ1IjoiZHVvZHQiLCJhIjoiY2xnejBpamxxMGV6cDNscXhwZm9tYjVoZyJ9.sdvFK95_ptD097uyHcGCfw',
//     'geometries' => 'geojson',
//     'overview' => 'full',
//     'steps' => 'false',
//     'alternatives' => 'false',
//     'coordinates' => implode(';', $coordinates)
// );

// // Build the API request URL
// $requestUrl = $apiEndpoint . '?' . http_build_query($params);

// // Make the API request using curl
// echo $requestUrl; exit;
// $curl = curl_init();
// curl_setopt_array($curl, array(
//     CURLOPT_RETURNTRANSFER => true,
//     CURLOPT_URL => $requestUrl,
//     CURLOPT_RETURNTRANSFER => true,
//     CURLOPT_ENCODING => '',
//     CURLOPT_MAXREDIRS => 10,
//     CURLOPT_TIMEOUT => 0,
//     CURLOPT_FOLLOWLOCATION => true,
//     CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
//     CURLOPT_CUSTOMREQUEST => 'GET',
//     CURLOPT_HTTPHEADER => array(
//     'X-DreamFactory-API-Key: f78ff90f8af196b4251287051fe86fb63600c3e0414a6ce63cc7903083738470',
//     'date: 2023-04-01',
//     'Content-Type: application/json',
//     'Auth-Api-Key: 5f2a749e-d913-4807-b2ca-cad047a39e95'
//     ),
// ));
// $response = curl_exec($curl);
// curl_close($curl);
    /*
$points_array = array_chunk($coordinates, 25);
$datas = array();
$datas = [];
for ($x = 0; $x < count($points_array); $x++)
{
  $points = $points_array[$x];
  $points2 = implode(';', $points);
  
  $curl = curl_init();

  curl_setopt_array($curl, array(
  // CURLOPT_URL => "https://api.mapbox.com/directions/v5/mapbox/walking/$startlat%2C$startlng%3B$destlat%2C$destlng?alternatives=true&annotations=distance%2Cduration&continue_straight=true&geometries=geojson&language=en&overview=full&steps=true&access_token=pk.eyJ1IjoiZHVvZHQiLCJhIjoiY2xnejBpamxxMGV6cDNscXhwZm9tYjVoZyJ9.sdvFK95_ptD097uyHcGCfw",
  CURLOPT_URL => "https://api.mapbox.com/directions/v5/mapbox/walking/{$points2}?alternatives=true&annotations=distance%2Cduration&continue_straight=false&waypoints_per_route=true&geometries=geojson&language=en&overview=false&steps=true&access_token=pk.eyJ1IjoiZHVvZHQiLCJhIjoiY2xnejBpamxxMGV6cDNscXhwZm9tYjVoZyJ9.sdvFK95_ptD097uyHcGCfw",
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_ENCODING => '',
  CURLOPT_MAXREDIRS => 10,
  CURLOPT_TIMEOUT => 0,
  CURLOPT_FOLLOWLOCATION => true,
  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
  CURLOPT_CUSTOMREQUEST => 'GET',
  CURLOPT_HTTPHEADER => array(
  'Content-Type: application/json'
  ),
  ));

  $response = curl_exec($curl);

  curl_close($curl);

  $data = json_decode($response);

  $datas = array_merge($datas,$data->routes);
}

foreach($datas as $mydata) {
foreach($mydata->legs as $leg) {     
foreach($leg->steps as $step) {        
         

    
    
$Distance=$step->distance*0.000621371192;
$DistanceType='mi';
$DistanceShow=number_format((float)$Distance, 1, '.', '');     
    if($Distance < 0.1){
$Distance=$step->distance*3.2808399;  
$DistanceType='ft';   
$DistanceShow=number_format((float)$Distance, 0, '.', '');            
    }       
    
    $instruction=$step->maneuver->instruction;
    
    
     if (strpos($instruction, 'destination') == false) {

    echo"<div class='row'>
    <div class='col-md-1 col-1' style='padding-top:12px;color:black'>";
    if (strpos($instruction, 'Ferry') !== false) {
      echo"<i class='fa fa-ferry fa-lg' style='color:black'></i> &nbsp;"; 
    }
    
    if (strpos($instruction, 'Turn left') !== false) {
      echo"<i class='fa fa-arrow-left fa-lg' style='color:black'></i> &nbsp;"; 
    }
     if (strpos($instruction, 'Turn right') !== false) {
    echo"<i class='fa fa-arrow-right fa-lg' style='color:black'></i> &nbsp;";
    }
       if (strpos($instruction, 'Keep left') !== false) {
      echo"<i class='fa fa-chevron-left fa-lg' style='color:black'></i> &nbsp;"; 
    }
     if (strpos($instruction, 'Keep right') !== false) {
    echo"<i class='fa fa-chevron-right fa-lg' style='color:black'></i> &nbsp;";
    }
        if (strpos($instruction, 'sharp left') !== false) {
      echo"<i class='fa fa-square-left fa-lg' style='color:black'></i> &nbsp;"; 
    }
     if (strpos($instruction, 'sharp right') !== false) {
    echo"<i class='fa fa-square-right fa-lg' style='color:black'></i> &nbsp;";
    }
     if (strpos($instruction, 'Walk') !== false) {
    echo"<i class='fa fa-person-hiking fa-lg' style='color:black'></i> &nbsp;";
    }
     if (strpos($instruction, 'Bear right') !== false) {
      echo"<i class='fa fa-up-right fa-lg' style='color:black'></i> &nbsp;"; 
    }
     if (strpos($instruction, 'Bear left') !== false) {
      echo"<i class='fa fa-up-left fa-lg' style='color:black'></i> &nbsp;"; 
    }
    if (strpos($instruction, 'ferry') !== false) {
      echo"<i class='fa fa-ferry fa-lg' style='color:black'></i> &nbsp;"; 
    }
    
    
    echo"</div>
    <div class='col-md-11 col-11' id='"; echo $step->maneuver->location[0];echo"'>";
  echo"<strong style='font-weight:900;color:black'>";  echo $step->maneuver->instruction; echo"</strong>";
   // echo"<br> Location:";
    //  echo $step->maneuver->location[0];
    //echo",";
    //echo $step->maneuver->location[1];
  if (strpos($instruction, 'destination') == false) {    
    echo"<br><small>Then continue for ";
    echo $DistanceShow;
    echo" $DistanceType  </small>";}
    else { echo"<br><small>Route Completed";}
    echo"
    </div>
    </div>
    <hr>";
     }
   ?>

         
         
<script>
document.getElementById('<?php echo $step->maneuver->location[0]; ?>').addEventListener('click', () => {
// Fly to a random location
map.flyTo({
center: [<?php echo $step->maneuver->location[0]; ?>,<?php echo $step->maneuver->location[1]; ?>],
duration: 1400,
zoom:16,
essential: false // this animation is considered essential with respect to prefers-reduced-motion
});
});
</script>

         
         
<?php
}}} */
?>
     
        
         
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
         
<?php
                      
 if ($allpoints < 400) {
       $ZoomL=12;
    } else
    if ($allpoints >= "400" && $allpoints < "500") {
       $ZoomL=10;
    } else
    if ($allpoints >= "500" && $allpoints < "1000") {
       $ZoomL=10;
    } else
    if ($allpoints >= "1000") {
         $ZoomL=10;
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
style: 'mapbox://styles/mapbox/streets-v11',
    

center: [<?php echo $midLon ?>, <?php echo $midLat ?>],
zoom: <?php echo "15"; ?> // starting zoom
});


// const  directions = new MapboxDirections({
// accessToken: mapboxgl.accessToken,
// unit: 'imperial',
// profile: 'mapbox/walking',
// interactive: false,
// controls: {
// inputs: false,
// instructions: false,
// profileSwitcher: false,
// attributionControl: false,
    
// }
// });

// map.addControl(directions);
var geojson = {
    'type': 'FeatureCollection',
    'features': [{
      'type': 'Feature',
      'geometry': {
        'type': 'LineString',
        'coordinates': [<?php foreach ($waypoints as $waypoint) { echo "[".$waypoint[0].", ".$waypoint[1]."],"; } ?>]
      }
    }]
  };
                              
map.on('load', () => {

// directions.setOrigin([startLat, startLng]);
// let bounds = new mapboxgl.LngLatBounds();
// bounds.extend([startLat, startLng]);
// bounds.extend([destLat, destLng]);
// directions.setDestination([destLat, destLng]);
// map.fitBounds(bounds, {padding: 900, duration: 3000});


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
'line-color': '#000000',
'line-width': 5,
'line-opacity': 0.75
}
});


  // new mapboxgl.Marker({"color":"#000000"})
//    .setLngLat([<?php echo $waypoints[0][0]; ?>, <?php echo $waypoints[0][1]; ?>])
//    .addTo(map);
  new mapboxgl.Marker({"color":"#04AA6D"})
    .setLngLat([<?php echo end($waypoints)[0]; ?>, <?php echo end($waypoints)[1]; ?>])
    .addTo(map);
});
    console.log("<?php echo $waypoints[0][0]; ?>, <?php echo $waypoints[0][1]; ?>");
    console.log("<?php echo end($waypoints)[0]; ?>, <?php echo end($waypoints)[1]; ?>");
    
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

 const inputs = document.getElementsByClassName('change-style');
    
    for (const input of inputs) {
if(input.querySelector('input[type="radio"]').checked){
input.querySelector('i').style.display = 'flex';
input.querySelector('input[type="radio"]').style.display = 'none';
} else {
input.querySelector('i').style.display = 'none';
input.querySelector('input[type="radio"]').style.display = 'block';
}
input.onclick = (layer) => {
const layerId = input.id;
input.querySelector('input[type="radio"]').checked = true;
    
for (const input of inputs) {
    if(input.querySelector('input[type="radio"]').checked){
        input.querySelector('i').style.display = 'flex';
        input.querySelector('input[type="radio"]').style.display = 'none';
    } else {
        input.querySelector('i').style.display = 'none';
        input.querySelector('input[type="radio"]').style.display = 'block';
    }
}

map.setStyle('mapbox://styles/mapbox/' + layerId);
if (map.getLayer('route')) map.removeLayer('route');

map.on('style.load', function() {


  map.addLayer({
    id: 'my-line-layer',
    type: 'line',
    'source': {
    'type': 'geojson',
    'data': geojson
    },
    layout: {
      'line-join': 'round',
      'line-cap': 'round'
    },
    'paint': {
    'line-color': '#000000',
    'line-width': 5,
    'line-opacity': 0.75
    }
  });
});

  // set the map's style to the current style to reload the map
};
}   
    
</script>
 
 
                    
              
          
              
		
		</div>
        
    </div>    
     
	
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