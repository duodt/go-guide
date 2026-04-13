<?php ob_start(); 
require_once __DIR__ . '/includes/config.php';

$user_token=$_COOKIE['tkn'];

$result402=mysqli_query($db, "SELECT * FROM session_tokens where session_token='$user_token'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result402);										 
$user_logged_in =$row ['user_id']; 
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
     <script src="assets/js/set-theme.js"></script>
<?php $mode=$_COOKIE['mode']; if($mode=='Dark'){$mode='theme-dark';}?>
<body class="bg-white <?php echo $mode; ?>" id='myDIV' className='body' onload="javascript:getLocation();">
<div class="page-wraper" style="padding:20px">
  
    
    <center>
    <br><br><br><br><br><br><br><br><br>
    <i class='fa fa-check-circle fa-bounce ' style="font-size:100px;color:#ec5e1e;--fa-animation-iteration-count: 2;"></i>
        
        <h3 style="margin-top:20px">Profile Updated</h3>
    <br><br><br><br><br><br> <br><br>
      <small>Redirecting...</small>
       
        

    <?php 
         $Rnd = bin2hex(openssl_random_pseudo_bytes(10)); // 20 chars 
        
$ID=$_GET['ID'];
header("Refresh: 1; url=edit-profile.php?Random=$Rnd");

 