<?php ob_start(); 


require_once __DIR__ . '/includes/config.php';

$user_token=$_COOKIE['tkn'];

if($user_token==''){header("location:login.php");}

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
<div class="page-wraper">
  
    
    <center><br><br><br><br><br><br><br><br>
    
    <img src='images/Check.gif' style='width:350px'>
        
        <h3 style="margin-top:-40px">Review Saved</h3>
    
    <?php 
$ID=$_GET['ID'];
$Token=$_GET['Token'];
        
        
$RatingOfMine=mysqli_query($db, "select * from user_route_activity where route_token='$Token'")or die('Error!' . mysqli_error());
$row = mysqli_fetch_array($RatingOfMine);
$route_id =$row ['route_id'];
$id =$row ['id'];

        
header("Refresh: 1.5; url=completed-route.php?ID=$id");

 