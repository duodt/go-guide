<?php ob_start();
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


$user_token=$_COOKIE['tkn'];
$RouteID = $_GET['ID'];


$result4022=mysqli_query($db, "SELECT * FROM routes where id='$RouteID'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result4022);										 
$routename =$row ['name']; 
$RouteType =$row ['routeType']; 
$routedistance =$row ['distance']; 
$routedescription =$row ['description']; 
 
$result402=mysqli_query($db, "SELECT * FROM session_tokens where session_token='$user_token'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result402);										 
$user_logged_in =$row ['user_id']; 
$user_logged_in = 1;
$first_name ='first_name';  
$last_name ='last_name'; 
$picture ='picture';


?>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>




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





<script>
$(document).ready(function(){
$.ajax({ url: "start-track.php?routeToken=<?php echo $Random ?>&routeID=<?php echo $RouteID ?>",
context: document.body,
success: function(datas){
//  alert("done");
console.log(datas);
}
});
});
</script>  


<?php 
    
    header( "refresh:1;url=beta-route-start.php?Token=$Random&RouteID=$RouteID" );
    
    //header("Location:beta-route-start.php?Token=$Random&RouteID=$RouteID");?>




<!DOCTYPE html>
<html lang="en">
<head>
	<!-- Meta -->
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, minimum-scale=1, minimal-ui, viewport-fit=cover">
	
	<meta name="viewport" content="initial-scale=1,maximum-scale=1,user-scalable=no">
<script src='https://api.mapbox.com/mapbox-gl-js/v3.0.0/mapbox-gl.js'></script>
<link href='https://api.mapbox.com/mapbox-gl-js/v3.0.0/mapbox-gl.css' rel='stylesheet' />
<script src='assets/js/mapbox-gl-directions.js'></script>
<link rel='stylesheet' href='assets/css/mapbox-gl-directions.css' type='text/css' />
<link href="assets/css/assembly.min.css" rel="stylesheet"/>

    
    <script src='assets/js/turf.min.js'></script>
<script src="assets/js/jquery.min.js"></script>
    <!-- Favicons Icon -->
	<link rel="shortcut icon" type="image/x-icon" href="assets/images/favicon.png" />
     <script src="assets/js/set-theme.js"></script>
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
</head>   
<body class="bg-white" style='max-height:100vh;overflow:hidden'>

    
    
    
    <br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br>
    <center>
        <p style='font-size:20px'>
    <i class='fa fa-spinner fa-spin fa-2x' style="font-size:34px"></i><br>
    Loading Route
       
    </center>
    
    </body>
    