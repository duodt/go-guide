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
$Location=$_GET['Loc'];

$ID=$_GET['ID'];
$category=mysqli_query($db, "SELECT * from activity_types where ID='$ID'")or die('Error!' . mysqli_error());         
$row = mysqli_fetch_array($category);										   
$activity_category_name =$row ['name']; 
$image =$row ['image'];   

$Loc=$_GET['Loc'];
$TheSelectedLocations=mysqli_query($db, "SELECT * from locations where ID='$Loc'")or die('Error!' . mysqli_error());         
$row = mysqli_fetch_array($TheSelectedLocations);										   
$selected_location_name =$row ['location_name']; 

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
                   
                 
                    <div class='row' style="width:100%">
                        <div class='col-1'>
                      <h1 style="display:inline-block;float:left;color:white;font-weight:900;margin:0px;font-size:1.8rem;margin-top:-10px">
                          <a href='#' onclick="history.back()" style="color:white"><i class='fa fa-chevron-left'></i></a> </h1>
                        </div>
                         <div class='col-11'>
                              <h1 style="display:inline-block;color:white;font-weight:900;font-size:1.5rem;margin-top:-10px">
                         <?php echo $activity_category_name; if($Loc!=''){ echo" in $selected_location_name";} ?></h1>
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
                
                
                <!-- Dashboard Area -->
                <div class="dashboard-area" style="margin-top:120px">
                    
                   
                    
                    
                       
                
              
                    
   <style>
                      
        .app_card {margin-top:40px;margin-bottom:40px;background-color:white;border-radius:20px;border-top-left-radius:0px;padding:10px;box-shadow: rgba(0, 0, 0, 0.16) 0px 2px 2px, rgba(0, 0, 0, 0.23) 0px 2px 2px;}
        
        .theme-dark .app_card {margin-top:40px;margin-bottom:40px;background-color:#26282b;border-radius:20px;border-top-left-radius:0px;padding:10px;box-shadow: rgba(0, 0, 0, 0.16) 0px 2px 2px, rgba(0, 0, 0, 0.23) 0px 2px 2px;}
      
                    </style>    
                    
                    
      <?php 
function first_sentence($content) {

    $pos = strpos($content, '.');
    return substr($content, 0, $pos+1);
   
}?>                 
<?php $ActType=$_GET['ID']; $Loc=$_GET['Loc'];
                    
$servs=mysqli_query($db, "SELECT cs.*, c.type FROM company_services cs
LEFT join companies c on c.id=cs.company_id
where cs.activity_type_id='$ActType' and c.type='Sponsor' and c.location_id like '%$Loc%'")or die('Error!' . mysqli_error());
$noServs=mysqli_num_rows($servs);
  if($noServs==0){echo"<br><br><center>There's nothing to show here yet<br><br><a href='activity_categories.php'>Browse all activities</a></center><br><br>";}else {                               
for ($iiservice = 1; $iiservice <= mysqli_num_rows($servs); $iiservice++) {            
$row = mysqli_fetch_array($servs);										 
$id =$row ['id'];  
$name =$row ['name']; 
$url =$row ['url']; 
$image =$row ['image']; 
$details =$row ['details']; 
$price =$row ['price'];
$price_type =$row ['price_type'];
$timestamp =$row ['created'];
$enabled =$row ['enabled'];
$company_id =$row ['company_id'];

$TheDateF = date("d/m/Y", strtotime($timestamp));
$TheTimeF = date("g:i a", strtotime($timestamp));
   
 
$companies=mysqli_query($db, "select * from companies where id='$company_id'")or die('Error!' . mysqli_error());            
$row = mysqli_fetch_array($companies);										 
$company_category =$row ['category']; 
$company_logo =$row ['logo']; 
$service_type =$row ['service_type'];  
$company_name =$row ['company_name'];
$location_id =$row ['location_id'];
$customer_type=$row['type'];
    
$small = substr($details, 0, 80);

                    ?>
<div class='app_card' style="margin-top:10px;padding-bottom: 0px;margin-bottom:20px" data-bs-toggle="offcanvas" data-bs-target="#deal_<?php echo $offer_id ?>">
<h5 class="title" style="font-weight:bold;font-size:19px;color:rgb(237, 95, 30) !important;margin-top:10px"><?php echo $name ?></h5>
<h6 class="title" style="font-weight:500;line-height:1.2;font-size: 14px;margin-top:2px">
By <strong style='font-weight:bold'><?php echo $company_name ?></strong>
</h6>
<p style='margin-top:10px'><?php echo $small ?>...</p>
    
<div style='background-image:url(<?php echo $image ?>);margin-left:-10px;width:106%;border-bottom-left-radius:20px;border-bottom-right-radius:20px;width:106%;background-size:cover;background-repeat:no-repeat;background-position:center center;height:300px'>
</div> 


</div> 

                           
<?php }} ?>
    


      
                    
                    
                    
                 
                  
                    
                    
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
