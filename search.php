<!DOCTYPE html>
<?php
require_once __DIR__ . '/includes/auth.php';

$auth = goguide_auth_user();
$user_token = $auth['token'] ?? '';
$user_logged_in = $auth['user_id'] ?? 0;
$currentUser = $auth['user'] ?? [];

$first_name = $currentUser['first_name'] ?? '';
$last_name = $currentUser['last_name'] ?? '';
$picture = $currentUser['picture'] ?? goguide_default_profile_picture();
$Search=$_GET['Search'];
$LocationGet=$_GET['Location'];

$Search=trim($Search);

if($LocationGet!=''){
 $locations=mysqli_query($db, "SELECT * FROM locations where enabled=1")or die('Error!' . mysqli_error());
$row = mysqli_fetch_array($locations);
$location_id =$row ['id'];
$location_name =$row ['location_name'];
$location_image =$row ['picture'];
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
	
    <!-- Favicons Icon -->
	<link rel="shortcut icon" type="image/x-icon" href="assets/images/favicon.png" />
    
    <!-- Title -->
	<title>Search - <?php echo $Search ?></title>
	
	<!-- PWA Version -->
	<link rel="manifest" href="manifest.json">
    
    <!-- Stylesheets -->
	<link rel="stylesheet" href="assets/vendor/bootstrap-touchspin/dist/jquery.bootstrap-touchspin.min.css">
    <link rel="stylesheet" href="assets/vendor/swiper/swiper-bundle.min.css">
    <link rel="stylesheet" type="text/css" href="assets/css/style.css?v=1.1">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@100;300;400;700;900&family=Roboto+Slab:wght@100;300;500;600;800&display=swap" rel="stylesheet">
 <script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
</head>   
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
     <script src="assets/js/set-theme.js"></script>
<?php $mode=$_COOKIE['mode']; if($mode=='Dark'){$mode='theme-dark';}?>
<body class="bg-white <?php echo $mode; ?>" id='myDIV' className='body' onload="javascript:getLocation();">
<div class="page-wraper">
    
    
    
        <script src="https://maps.google.com/maps/api/js?sensor=false&v=3&libraries=geometry"></script>
 <style>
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
     header i {color:black !important;}
    .theme-dark header i {color:white !important;}
     .theme-dark h5 {color:white !important;}
    </style>
     
    
 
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
   <br><br>
    
   
    <div style='margin:20px'>
         <h2>Search</h2>
     <form action="search.php" method="get">
					<div class="mb-3 input-group input-radius">
						<span class="input-group-text">
							<svg width="24" height="24" viewBox="0 0 24 24" fill="none">
								<path d="M20.5605 18.4395L16.7528 14.6318C17.5395 13.446 18 12.0262 18 10.5C18 6.3645 14.6355 3 10.5 3C6.3645 3 3 6.3645 3 10.5C3 14.6355 6.3645 18 10.5 18C12.0262 18 13.446 17.5395 14.6318 16.7528L18.4395 20.5605C19.0245 21.1462 19.9755 21.1462 20.5605 20.5605C21.1462 19.9748 21.1462 19.0252 20.5605 18.4395ZM5.25 10.5C5.25 7.605 7.605 5.25 10.5 5.25C13.395 5.25 15.75 7.605 15.75 10.5C15.75 13.395 13.395 15.75 10.5 15.75C7.605 15.75 5.25 13.395 5.25 10.5Z" fill="#B9B9B9"/>
							</svg>
						</span>
                        <input type="text" style='' name='Search' value="<?php echo $Search ?>" class="form-control main-in ps-0 bs-0">
					</div>
                </form>
    </div>
    
    
    <!-- Page Content -->
    <div class="page-content">
        <div class="content-inner pt-0">
			<div class="container fb">
                <!-- Search -->
               
                <div class="dashboard-area">
                    
                    
                    
                    
                    
                    
<style>
  .card {
      min-width: 180px;
      border-radius: 15px;
      background: #fff;
      box-shadow: 0 2px 6px rgba(0,0,0,0.1);
      overflow: hidden;
      flex-shrink: 0;
    }

    .card img {
      width: 100%;
      height: 210px;
      object-fit: cover;
    }

    .badge {
      position: absolute;
      background: black;
      color: white;
      padding: 3px 10px;
      font-size: 12px;
      border-radius: 5px;
      margin: 10px;
    }

    .card-content {
      padding: 10px;
    }

    .card-content h3 {
      margin: 0;
      font-size: 14px;
      font-weight: 700;
    }

    .card-content p {
      margin: 5px 0;
      font-size: 12px;
      color: grey;
    }

    .card-meta {
      display: flex;
      justify-content: space-between;
      font-size: 11px;
      margin-top: 5px;
    }
</style>                

                    
                    
                    
			       
            
                    
                    
                    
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
  .app_card {margin-top:40px;margin-bottom:40px;background-color:white;border-radius:20px;border-top-left-radius:0px;padding:10px;box-shadow: rgba(0, 0, 0, 0.16) 0px 2px 2px, rgba(0, 0, 0, 0.23) 0px 2px 2px;}
        
        .theme-dark .app_card {margin-top:40px;margin-bottom:40px;background-color:#26282b;border-radius:20px;border-top-left-radius:0px;padding:10px;box-shadow: rgba(0, 0, 0, 0.16) 0px 2px 2px, rgba(0, 0, 0, 0.23) 0px 2px 2px;}
      
    </style> 
       

                 
                    
                   
                  
                    <div class="title-bar" style="margin-top:-10px">
                        <h4 class="title" style='margin-bottom:0px'> Routes</h4> 
                        </div>
                    
                    
                       <?php 
                    

                        $routes=mysqli_query($db, "SELECT * from routes where name like '%$Search%' and enabled = 1")or die('Error loding results' . mysqli_error());         

                        $TotalRoutes = mysqli_num_rows($routes);	

                        if($TotalRoutes==0){echo"Sorry, no eoutes found for your search";} else {

                            
echo"<p style='margin-top:-10px'>$TotalRoutes route"; if($TotalRoutes!='1'){echo"s";} echo"  matching '$Search'</p>";
                        echo' ';
                            
                    
                        for ($ii = 1; $ii <= mysqli_num_rows($routes); $ii++) {
                        $row = mysqli_fetch_array($routes);
                        $offer_id =$row ['id'];
                        $walk_name =$row ['name'];
                        $walk_description =$row ['short_description'];
                        $distance =$row ['distance'];
                        $location_id=$row['location_id'];
                        $rating=$row['rating'];
                        $RouteType=$row['routeType'];
                        $difficulty=$row['difficulty'];
                        $preview_image=$row['preview_image'];
                        $distanceFromMe=$row['distanceFromMe'];
                        
                        
                        if($difficulty=='Easy'){$difficultybadge='success';}
                        if($difficulty=='Moderate'){$difficultybadge='warning';}
                        if($difficulty=='Hard'){$difficultybadge='danger';}
                        
                       

                        if($rating=='Moderate'){$ratingType='primary';}
                        if($rating=='Easy'){$ratingType='success';}
                        if($rating=='Difficult'){$ratingType='danger';}

                        $str = preg_replace('/\<[\/]{0,1}div[^\>]*\>/i', '', $walk_description);
                        $pos=strpos($str, ' ', 100);
                        $Desc=substr($walk_description,0,$pos );
                            
                           if($preview_image=='https://goguide.co.uk/admin/routes/'){$preview_image="images/awaitingImageWalk.png";}
                        ?>
                    
                    
                    
                    
   <a href='beta-route.php?ID=<?php echo $offer_id ?>' style="color:black">
    <div class="card" >
      <div style="position: relative;">
        <img src="<?php echo $preview_image ?>" alt="Scafell Pike">
      </div>
      <div class="card-content">
        <h3><?php echo $walk_name ?></h3>
          <p><span><?php echo $difficulty ?> &nbsp;&nbsp; | &nbsp;&nbsp;</span>
              <span><?php echo $distance ?>km &nbsp;&nbsp; | &nbsp;&nbsp;</span>
            <span><?php echo $RouteType ?></span></p>
       
      </div>
    </div>
        </a>
                    
                    
                    
                   
                    
<?php }} ?>
                    
                    <hr>
                    
                    
                                        
<div class="title-bar" style="margin-top:10px">
                        <h4 class="title" style='margin-bottom:0px'> Businesses</h4> 
                        </div>                    
<?php 
  
$offers=mysqli_query($db, "
SELECT c.*, ca.name, ca.icon, l.location_name as 'lname' FROM companies c 
left join locations l on l.id=c.location_id 
left join categories ca on ca.id=c.category
where (c.company_name like '%$Search%' or c.tags like '%$Search%' or ca.name like '%$Search%') and c.sales_status='5' and category!=3")or die('Error loding results' . mysqli_error());         
       
$Total = mysqli_num_rows($offers);	

if($Total==0){echo"Sorry, no business listings found for your search<br><br>";} else {
    echo"<p style='margin-top:-10px'>$Total business"; if($Total!='1'){echo"es";} echo"  matching '$Search'</p>";
for ($ii = 1; $ii <= mysqli_num_rows($offers); $ii++) {     
$row = mysqli_fetch_array($offers);										 
$company_logo =$row ['logo']; 
$company_name =$row ['company_name'];
$location_id =$row ['location_id'];
$address_line_1 =$row ['address_line_1'];
$id =$row ['id'];
 $lname =$row ['lname']; 
 $category =$row ['name']; 
$categoryIcon =$row ['icon'];
    
    
$files=mysqli_query($db, "SELECT * from contact_files where contact_id='$id' and file_type='image' order by display_order")or die('Error loding results' . mysqli_error());         $row = mysqli_fetch_array($files);										 
$file =$row ['file_location']; 
  
    ?>
                    
   

                    <a href='company.php?ID=<?php echo $id ?>' style="color:black">
    <div class="card" >
      <div style="position: relative;">
        <img src="<?php echo $file ?>" alt="Scafell Pike">
      </div>
      <div class="card-content">
        <h3><?php echo $company_name ?></h3>
        <p><?php echo $lname ?></p>
        <div class="card-meta">
          <span><i class='fa fa-<?php echo $categoryIcon ?>'></i> <?php echo $category ?></span>
          
        </div>
      </div>
    </div>
        </a>
                    
                    
        
    

                    
               
                    <?php } } ?>                 
                    
                    
                    

          			<!-- Item box Start -->
                   <!-- <a href="product.html" class="btn btn-outline-primary btn-rounded btn-block" style="border-;">VIEW MORE</a>--><br><br>
                    
                    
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
