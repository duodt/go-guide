<!DOCTYPE html>
<?php
require_once __DIR__ . '/includes/config.php';

$user_token=$_COOKIE['tkn'];

$result402=mysqli_query($db, "SELECT * FROM session_tokens where session_token='$user_token'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result402);										 
$user_logged_in =$row ['user_id']; 


$result302=mysqli_query($db, "SELECT * FROM users where id='$user_logged_in'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result302);										 
$first_name =$row ['first_name'];  
$last_name =$row ['last_name']; 
$picture =$row ['picture'];

if($picture==''){$picture='https://local-tourist.co.uk/app2/assets/images/avatar/avatar.jpg';}
$Location=$_GET['ID'];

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
	<title>Activities</title>
	
	<!-- PWA Version -->
	<link rel="manifest" href="manifest.json">
    
    <!-- Stylesheets -->
	<link rel="stylesheet" href="assets/vendor/bootstrap-touchspin/dist/jquery.bootstrap-touchspin.min.css">
    <link rel="stylesheet" href="assets/vendor/swiper/swiper-bundle.min.css">
    <link rel="stylesheet" type="text/css" href="assets/css/style.css?v=2">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@100;300;400;700;900&family=Roboto+Slab:wght@100;300;500;600;800&display=swap" rel="stylesheet">
 <script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
</head>   
     <script src="assets/js/set-theme.js"></script>
<?php $mode=$_COOKIE['mode']; if($mode=='Dark'){$mode='theme-dark';}?>
<body class="bg-white <?php echo $mode; ?>" id='myDIV' className='body' onload="javascript:getLocation();">
<div class="page-wraper">
    
    
    <!-- Header End -->
    <style>
        .Light {background-color:#f2f2f2 !important}
        .Dark {background-color:#191b1f !important}
        
        
    ::placeholder { /* Chrome, Firefox, Opera, Safari 10.1+ */
  color: black !important;
  opacity: 1; /* Firefox */
}

:-ms-input-placeholder { /* Internet Explorer 10-11 */
  color: black !important;
}

::-ms-input-placeholder { /* Microsoft Edge */
  color: black !important;
}
    </style>
   
    
        <script src="https://maps.google.com/maps/api/js?sensor=false&v=3&libraries=geometry"></script>

    
    <header class="header" style="z-index: 9999999;border-bottom:0px !important;background-color:rgb(237, 95, 30);margin-top:-50px;padding-top:85px;position:fixed;width:100%">
        <div class="main">
            <div class="container">
                <div class="header-content" style="margin-top:38px;z-index: 9999999;">
                   
                 
                    <div class='row' style="width:110%">
                        <div class='col-12'>
                      <h1 style="display:inline-block;float:left;color:white;font-weight:900;margin:0px;font-size:2rem;margin-top:-10px"><i class='fa fa-chevron-left' onclick="history.back()"></i>  
                          <?php echo "Activities"; ?></h1>
                        </div>
                     
                    </div>
                        
                    
                   <!-- <div class="right-content">
                              <span id='distance' style="color:black !important"></span>
                    </div>-->
                </div>
            </div>
        </div>
    </header>
    
   
    <script>
        
        

function getLocation() {
    
var x = document.getElementById("distance");
    
  navigator.geolocation.getCurrentPosition(
            function(position) {
                var latLngA = new google.maps.LatLng(position.coords.latitude,position.coords.longitude);
                var latLngB = new google.maps.LatLng(<?php echo $lattitude ?>, <?php echo $longitude ?>);
                var distance = google.maps.geometry.spherical.computeDistanceBetween(latLngA, latLngB);
                
                var miles= distance*0.000621371192;
               // alert(miles);//In metres
                
                x.innerHTML = miles.toFixed(1) + ' miles away';
                
            },
            function() {
                alert("geolocation not supported!!");
            }
    );
}

         

    </script>
   
    
    <!-- Page Content -->
    <div class="page-content" style="margin-top:-10px">
        <div class="content-inner pt-0">
			<div class="container fb">
                <!-- Search -->
               <?php  $ID=$_GET['ID']; ?>
                
                <p style='font-size:20px;;margin:0px;margin-top:50px'></p>
                
                <!-- Dashboard Area -->
                <div class="dashboard-area" style="margin-top:120px">
                    
                   
                    
                    
                       
                
              
                    
                    
          <br>
    <div class='row' style="margin-top:10px;margin-left:0px;border-bottom:1px solid:#eee;">                
 <?php
$offer=mysqli_query($db, "
SELECT * from activity_types where enabled=1 order by name asc
")or die('Error!' . mysqli_error()); 
for ($ii = 1; $ii <= mysqli_num_rows($offer); $ii++) {            
$row = mysqli_fetch_array($offer);										 
$id =$row ['id'];  
$name =$row ['name']; 
$image =$row ['image']; 
    ?>                         
		

<div class='col-md-6 col-6'  onclick="location.href='activity_category.php?ID=<?php echo $id ?>'">
<div style="height:140px;border-radius:6px;background-image:url(<?php echo $image ?>);background-size:cover;background-repeat:no-repeat;background-position:center">
</div>

<div class="text-content" style="padding-top:3px;">
<h5 class="title" style=""><?php echo $name ?></h5>
<p style=''><?php echo"$location"; ?></p>
<small style=""><i class='fa fa-<?php echo $icon ?>'></i> <?php echo $cname ?></small>
</div>
</div>    


<?php } ?>
</div>

      
                    
                    
                    
                 
                  
                    
                    
				</div>
			</div>    
		</div>
        
    </div>    
      <?php include('Footer.php'); ?>
	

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