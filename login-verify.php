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
	<title>Trips</title>
	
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
<?php $mode=$_COOKIE['mode']; if($mode=='Dark'){$mode='theme-dark';}?>
<body class="bg-white <?php echo $mode; ?>" id='myDIV' className='body'>
<div class="page-wraper">
    
    
    <!-- Header End -->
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
    </style>
   
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
        <script src="https://maps.google.com/maps/api/js?sensor=false&v=3&libraries=geometry"></script>
 <script src="assets/js/set-theme.js"></script>
        <header class="header" style="z-index: 9999999;border-bottom:0px !important;background-color:rgb(237, 95, 30);margin-top:-50px;padding-top:70px;position:fixed;width:100%">
        <div class="main">
            <div class="container">
                <div class="header-content" style="margin-top:38px;z-index: 9999999;">
                   
                 
                    <div class='row' style="width:110%">
                        <div class='col-12'>
                      <h1 style="display:inline-block;float:left;color:white;font-weight:900;margin:0px;font-size:2rem;margin-top:-10px">
                        
                        <?php echo "Login Verification"; ?></h1>
                        </div>
                        
                    </div>
                        
                    
                   <!-- <div class="right-content">
                              <span id='distance' style="color:black !important"></span>
                    </div>-->
                </div>
            </div>
        </div>
    </header>
  
    
    
    <script type="text/javascript" src="https://cdn.jsdelivr.net/jquery/latest/jquery.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
    
    
    
    
    
    
    
    <!-- Page Content -->
    <div class="page-content" style="margin-top:">
        <div class="content-inner pt-0">
			<div class="container fb">
                <!-- Search -->
               <?php  $ID=$_GET['ID']; ?>
                
               <!-- Dashboard Area -->
                <div class="dashboard-area" style="margin-top:90px">
                    
                   
                    
                    
                  
                   
                
              
                    
                    
          <br>
       <?php 
$request_token = $_GET['request_token'] ?? '';

// Fetch login attempt details
$result47212 = mysqli_query($db, "SELECT * FROM website_login_audit WHERE request_token='$request_token'");
$row = mysqli_fetch_array($result47212);

$date = $row['timestamp'] ?? 'Unknown';
$city = $row['city'] ?? 'Unknown';
$region = $row['region'] ?? 'Unknown';
$country = $row['country'] ?? 'Unknown';
$browser = $row['browser'] ?? 'Unknown';
$os = $row['os'] ?? 'Unknown';

$date = date("d F Y - H:i", strtotime($row['timestamp']));
                    
?>

<!-- App Screen Container -->

   

    <!-- Notification -->
    <div class="alert-box">
        <p style="font-size:16px;font-weight:bold"><?php echo $first_name; ?>, someone has just tried to log into your account online. Please review the request below</p>
    </div>

    <!-- Login Details Card -->
    <div class="info-card">
        <div class="info-row"><b>Date/Time:</b> <span><?php echo $date; ?></span></div>
        <div class="info-row"><b>Location:</b> <span><?php echo "$city, $region, $country"; ?></span></div>
        <div class="info-row"><b>Operating System:</b> <span><?php echo $os; ?></span></div>
        <div class="info-row"><b>Browser:</b> <span><?php echo $browser; ?></span></div>
    </div>

    <!-- Action Buttons -->
    <div class="button-group">
        <a href="login-rejected.php?ID=<?php echo $ID; ?>" class="btn btn-danger">No, Block Request</a>
        <a href="login-approved.php?ID=<?php echo $ID; ?>" class="btn btn-success">Yes, It Was Me</a>
    </div>


<!-- Styles for App-Like UI -->
<style> 

.app-container {
    width: 90%;
    max-width: 400px;
    background: #fff;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.1);
    text-align: center;
}

.app-header {
    font-size: 22px;
    font-weight: bold;
    margin-bottom: 10px;
}

.alert-box {
    background: #ffe0b3;
    padding: 15px;
    border-radius: 8px;
    color: #333;
    font-size: 16px;
    margin-bottom: 15px;
    padding-bottom:7px;
}

.info-card {
    background: #fff;
    border-radius: 10px;
    padding: 15px;
    box-shadow: 0px 3px 8px rgba(0, 0, 0, 0.1);
    margin-bottom: 20px;
    text-align: left;
}

.info-row {
    padding: 8px 0;
    font-size: 15px;
    display: flex;
    justify-content: space-between;
    border-bottom: 1px solid #ddd;
}

.info-row:last-child {
    border-bottom: none;
}

.button-group {
    display: flex;
    gap: 10px;
    flex-direction: column;
}

.btn {
    text-decoration: none;
    font-size: 16px;
    padding: 12px;
    border-radius: 8px;
    text-align: center;
    font-weight: bold;
    display: block;
}

.btn-danger {
    background: #ff4d4d;
    color: white;
}

.btn-danger:hover {
    background: #e60000;
}

.btn-success {
    background: #4caf50;
    color: white;
}

.btn-success:hover {
    background: #2e7d32;
}
</style>

        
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