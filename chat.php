<!DOCTYPE html>
<?php
require_once __DIR__ . '/includes/config.php';

$user_token=$_COOKIE['tkn'];

if($user_token==''){header("location:login.php");}


$result402=mysqli_query($db, "SELECT * FROM session_tokens where session_token='$user_token'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result402);										 
$user_logged_in =$row ['user_id']; 


$result302=mysqli_query($db, "SELECT * FROM users where id='$user_logged_in'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result302);										 
$first_name =$row ['first_name'];  
$last_name =$row ['last_name']; 
$picture =$row ['picture'];
$email =$row ['email'];

if($picture==''){$picture='https://local-tourist.co.uk/app2/assets/images/avatar/avatar.jpg';}

$ID=$_GET['ID'];
$support=mysqli_query($db, "SELECT * FROM support where id='$ID'")or die('Error!' . mysqli_error());          
$row = mysqli_fetch_array($support);										 
$id =$row ['id'];  
$subject =$row ['subject']; 
$category =$row ['category']; 
$chat_started =$row ['chat_started']; 
$chat_status =$row ['chat_status']; 
$chat_started = date("d/m/Y", strtotime($chat_started)); 
    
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
    <title>Chat with Support</title>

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
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
     <script src="assets/js/set-theme.js"></script>
<?php $mode=$_COOKIE['mode']; if($mode=='Dark'){$mode='theme-dark';}?>
<body class="bg-white <?php echo $mode; ?>" id='myDIV' className='body' onload="javascript:getLocation();">
<div class="page-wraper">


    <!-- Preloader -->
    <div id="preloader">
        <div class="spinner"></div>
    </div>
    <!-- Preloader end-->
    <style>
        .demo-wrap {
            overflow: hidden;
            position: relative;
            height:25vh;
        }

        .demo-bg {
            background-color: rgba(0,0,0, 0.5);
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            height:30vh;
            padding: 35px;
            padding-top:70px;
        }

        .demo-content {
            position: relative;
        }

    </style>

    <!-- Header -->
    <header class="header">
        <div class="main-bar">
            <div class="container">
                <div class="header-content" style="padding-top:50px;padding-bottom:10px">
                    <div class="left-content" style="width:100%">
                        <a href="support.php">
                            <svg width="18" height="18" viewBox="0 0 10 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M9.03033 0.46967C9.2966 0.735936 9.3208 1.1526 9.10295 1.44621L9.03033 1.53033L2.561 8L9.03033 14.4697C9.2966 14.7359 9.3208 15.1526 9.10295 15.4462L9.03033 15.5303C8.76406 15.7966 8.3474 15.8208 8.05379 15.6029L7.96967 15.5303L0.96967 8.53033C0.703403 8.26406 0.679197 7.8474 0.897052 7.55379L0.96967 7.46967L7.96967 0.46967C8.26256 0.176777 8.73744 0.176777 9.03033 0.46967Z" fill="#a19fa8"/>
                            </svg>
                        </a>
                        <h5 class="mb-2 ms-2" style="margin-top:10px">Request <?php echo $ID ?></h5>
                    </div>

                </div>
            </div>
        </div>
    </header>
    <!-- Header End -->


    <!-- Page Content -->
    <div class="page-content">
        <div class="content-inner pt-0">
            <div class="container fb">

                <div class="dashboard-area">
       

        
    <style>
 .typing {
    align-items: center;
    display: flex;
    height: 17px;
}
        .typing .dot:nth-child(1) {
    animation-delay: 200ms;
}
.typing .dot {
    animation: mercuryTypingAnimation 1.8s infinite ease-in-out;
    background-color: #99cbcf;
    height: 5px;
    border-radius: 50%;
    margin-right: 0.25rem;
    vertical-align: middle;
    width: 5px;
    display: inline-block;
}
        
        .hk-chat-popup .chat-popup-body ul.list-unstyled {
    width: 100%;
    margin: 0 auto;
    padding: 1.25rem 0;
}
.list-unstyled {
    padding-left: 0;
    list-style: none;
}
        
        .avatar.avatar-rounded .avatar-img, .avatar.avatar-rounded .initial-wrap {
    border-radius: 50%;
}
.avatar .avatar-img, .avatar .initial-wrap {
    width: 100%;
    height: 100%;
    border-radius: 0.5rem;
    -o-object-fit: cover;
    object-fit: cover;
}
html, body, div, span, applet, object, iframe, p, pre, a, abbr, acronym, address, big, cite, del, dfn, em, img, ins, kbd, q, s, samp, small, strike, strong, sub, sup, tt, var, b, u, i, center, dl, dt, dd, fieldset, form, label, legend, caption, article, aside, canvas, details, embed, figure, figcaption, footer, header, hgroup, menu, nav, output, ruby, section, summary, time, mark, audio, video {
    margin: 0;
    padding: 0;
    border: 0;
}
img, svg {
    vertical-align: middle;
}
*, ::after, ::before {
    box-sizing: border-box;
}
.hk-chat-popup header {
    background: #262a2e;
    display: -webkit-box;
    display: -ms-flexbox;
    display: flex;
    -webkit-box-align: center;
    -ms-flex-align: center;
    align-items: center;
    justify-content: space-between;
    -webkit-justify-content: space-between;
    -ms-flex-pack: space-between;
    flex-shrink: 0;
    Padding: 0.5rem 1.25rem;
    height: 64px;
}
html, body, div, span, applet, object, iframe, p, pre, a, abbr, acronym, address, big, cite, del, dfn, em, img, ins, kbd, q, s, samp, small, strike, strong, sub, sup, tt, var, b, u, i, center, dl, dt, dd, fieldset, form, label, legend, caption, article, aside, canvas, details, embed, figure, figcaption, footer, header, hgroup, menu, nav, output, ruby, section, summary, time, mark, audio, video {
    margin: 0;
    padding: 0;
    border: 0;
}
        .hk-chat-popup .chat-popup-body {
    overflow: auto;
    flex: 1 1 auto;
}
        .nicescroll-bar {
    height: 100%;
    width: 100%;
}
[data-simplebar] {
    position: relative;
    flex-direction: column;
    flex-wrap: wrap;
    justify-content: flex-start;
    align-content: flex-start;
    align-items: flex-start;
}
html, body, div, span, applet, object, iframe, p, pre, a, abbr, acronym, address, big, cite, del, dfn, em, img, ins, kbd, q, s, samp, small, strike, strong, sub, sup, tt, var, b, u, i, center, dl, dt, dd, fieldset, form, label, legend, caption, article, aside, canvas, details, embed, figure, figcaption, footer, header, hgroup, menu, nav, output, ruby, section, summary, time, mark, audio, video {
    margin: 0;
    padding: 0;
    border: 0;
}
*, ::after, ::before {
    box-sizing: border-box;
}

  .simplebar-wrapper {
    overflow: hidden;
    width: inherit;
    height: inherit;
    max-width: inherit;
    max-height: inherit;
}
        simplebar-height-auto-observer-wrapper {
    box-sizing: inherit!important;
    height: 100%;
    width: 100%;
    max-width: 1px;
    position: relative;
    float: left;
    max-height: 1px;
    overflow: hidden;
    z-index: -1;
    padding: 0;
    margin: 0;
    pointer-events: none;
    flex-grow: inherit;
    flex-shrink: 0;
    flex-basis: 0;
}
        
        .simplebar-mask {
    direction: inherit;
    position: absolute;
    overflow: hidden;
    padding: 0;
    margin: 0;
    left: 0;
    top: 0;
    bottom: 0;
    right: 0;
    width: auto!important;
    height: auto!important;
    z-index: 0;
}
        
        .simplebar-offset {
    direction: inherit!important;
    box-sizing: inherit!important;
    resize: none!important;
    position: absolute;
    top: 0;
    left: 0;
    bottom: 0;
    right: 0;
    padding: 0;
    margin: 0;
    -webkit-overflow-scrolling: touch;
}
simplebar-content-wrapper {
    direction: inherit;
    box-sizing: border-box!important;
    position: relative;
    display: block;
    height: 100%;
    width: auto;
    max-width: 100%;
    max-height: 100%;
    scrollbar-width: none;
    -ms-overflow-style: none;
}
.hk-chat-popup .chat-popup-body .contact-list-wrap {
    padding: 0 1.25rem 1.25rem;
}.hk-chat-popup .chat-popup-body ul.list-unstyled {
    width: 95%;
    margin: 0 auto;
    padding: 1.25rem 0;
}
        .hk-chat-popup .chat-popup-body .media.received {
    margin-bottom: 1.25rem;
}
.media {
    display: -ms-flexbox;
    display: flex;
    -ms-flex-align: start;
    align-items: flex-start;
}
.avatar.avatar-xs {
    width: 2rem;
    height: 2rem;
}
.avatar {
    position: relative;
    display: inline-block;
    width: 4rem;
    height: 4rem;
    vertical-align: middle;
    background-color: transparent;
}
        .avatar.avatar-rounded .avatar-img, .avatar.avatar-rounded .initial-wrap {
    border-radius: 50%;
}
.avatar .avatar-img, .avatar .initial-wrap {
    width: 100%;
    height: 100%;
    border-radius: 0.5rem;
    -o-object-fit: cover;
    object-fit: cover;
}

        .hk-chat-popup .chat-popup-body .media .media-body {
    margin-left: 0.75rem;
}
.media-body {
    -ms-flex: 1;
    flex: 1;
        }
        .hk-chat-popup .chat-popup-body .media .media-body.msg-docs {
    display: -webkit-box;
    display: -ms-flexbox;
    display: flex;
    -ms-flex-wrap: wrap;
    flex-wrap: wrap;
}
.hk-chat-popup .chat-popup-body .media .media-body {
    margin-left: 0.75rem;
}.hk-chat-popup .chat-popup-body .media.received .media-body .msg-box > div {
    background: #f2f2f2;
}
.hk-chat-popup .chat-popup-body .media .media-body .msg-box > div {
    padding: 0.625rem 1rem;
    border-radius: 1.25rem;
    display: inline-block;
    position: relative;
}
        
.hk-chat-popup .chat-popup-body .media.received .media-body .msg-box:first-child > div {
    border-top-left-radius: 0;
}
        .hk-chat-popup .chat-popup-body .media.received .media-body .msg-box:first-child > div {
    border-top-left-radius: 0;
}
.hk-chat-popup .chat-popup-body .media.received .media-body .msg-box > div {
    background: #f2f2f2;
}
        .hk-chat-popup .chat-popup-body .media .media-body .msg-box > div p:first-child {
    color: #262a2e;
}
        .hk-chat-popup .chat-popup-body .media .media-body .msg-box > div .chat-time {
    display: block;
    text-transform: uppercase;
    font-size: 0.75rem;
    margin-top: 0.25rem;
    opacity: .5;
}
        .hk-chat-popup .chat-popup-body .media .media-body .msg-box .msg-action {
    margin-left: 1rem;
    opacity: 0;
    display: -webkit-box;
    display: -ms-flexbox;
    display: flex;
    padding: 0;
    background: transparent !important;
    position: absolute;
    top: 0;
    right: 0;
    z-index: 1;
}
html, body, div, span, applet, object, iframe, p, pre, a, abbr, acronym, address, big, cite, del, dfn, em, img, ins, kbd, q, s, samp, small, strike, strong, sub, sup, tt, var, b, u, i, center, dl, dt, dd, fieldset, form, label, legend, caption, article, aside, canvas, details, embed, figure, figcaption, footer, header, hgroup, menu, nav, output, ruby, section, summary, time, mark, audio, video {
    margin: 0;
    padding: 0;
    border: 0;
}
    
        .msg-box{
            margin-bottom:12px;
        }
        }
        
        
        
        
        
        
        
        
        
        
        
        
        
        
        
        
        
        
        
        
        
        
        
        
        
        @keyframes mercuryTypingAnimation {
	0% {
		transform: translateY(0px);
		background-color:$primary_light_3;
	}
	28% {
		transform: translateY(-7px);
		background-color:$primary_light_2;
	}
	44% {
		transform: translateY(0px);
		background-color: $primary_light_1;
	}
}
.typing {
	align-items: center;
	display: flex;
	height: 17px;
        }
	.typing .dot {
		animation: mercuryTypingAnimation 1.8s infinite ease-in-out;
		background-color: $primary_light_3;
		height: 5px;
		border-radius:50%;
		margin-right: .25rem;
		vertical-align: middle;
		width: 5px;
		display: inline-block;
		&:nth-child(1) {
			animation-delay: 200ms;
		}
		&:nth-child(2) {
			animation-delay: 300ms;
		}
		&:nth-child(3) {
			animation-delay: 400ms;
		}
		&:last-child {
			margin-right: 0;
		}
	}

 
			.received {
				margin-bottom:1.25rem;
        }.received .media-body .msg-box .dig {
						 {
							background:#f2f2f2;
						}
						
				
        }

        
        
       .chatfooter {
		background-color:white;
		margin-top:-1px;
		position:relative;
		@include transition(all 0.2s ease);
		display: -webkit-box;
		display: -ms-flexbox;
		display: flex;
		-webkit-box-align: center;
		-ms-flex-align: center;
		align-items: center;
		justify-content: space-between;
		-webkit-justify-content: space-between;
		-ms-flex-pack: space-between;
		
	}
        
        
        .hk-chat-popup .chat-popup-body .media .media-body .msg-box > div {
            background-;
            color:white;
        }
        
        @keyframes mercuryTypingAnimation {
	0% {
		transform: translateY(0px);
		background-color:$primary_light_3;
	}
	28% {
		transform: translateY(-7px);
		background-color:$primary_light_2;
	}
	44% {
		transform: translateY(0px);
		background-color: $primary_light_1;
	}
</style>    
        
        
       <div class="hk-chat-popup" style="margin-top:0px" >
			<div class="chat-popup-body" style="height:67vh">
				<div data-simplebar="init" class="nicescroll-bar"><div class="simplebar-wrapper" style="margin: 0px;"><div class="simplebar-height-auto-observer-wrapper"><div class="simplebar-height-auto-observer"></div></div><div class="simplebar-mask"><div class="simplebar-offset" style="right: 0px; bottom: 0px;"><div class="simplebar-content-wrapper" style="height: 100%; overflow: hidden scroll;"><div class="simplebar-content" style="padding: 0px;">
					<div>
						<ul class="list-unstyled">
							<!--
                            <li class="media received" style="margin-bottom:12px">
								<div class="avatar avatar-xs avatar-rounded">
									<img src="https://admin.local-tourist.co.uk/iconOnly.png" alt="user" class="avatar-img" style="object-fit: contain;">
								</div>
								<div class="media-body">
									<div class="msg-box">
										<div style="background-">
											<p style="color:white">Cool, lets talk about it tomorrow</p>
											<span class="chat-time" style="color: grey;">10:52 PM</span>
											<div class="msg-action">
												<a href="#" class="btn btn-sm btn-icon btn-flush-dark btn-rounded flush-soft-hover dropdown-toggle no-caret" data-bs-toggle="dropdown"><span class="icon"><span class="feather-icon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-more-vertical"><circle cx="12" cy="12" r="1"></circle><circle cx="12" cy="5" r="1"></circle><circle cx="12" cy="19" r="1"></circle></svg></span></span></a>
												<div class="dropdown-menu dropdown-menu-end">
													<a class="dropdown-item" href="#">Reply</a>
													<a class="dropdown-item" href="#">Forward</a>
													<a class="dropdown-item" href="#">Copy</a>
												</div>
											</div>
										</div>
									</div>
									
								</div>
							</li>
							-->
							<li class="media sent" style="margin-bottom:12px">
								<div class="media-body">
									<div class="msg-box" style="float:right;width:88%">
										<div style="background-color:#f2f2f2;border-bottom-right-radius: 0px;">
											<p style=""><?php echo $subject ?></p>
											<span class="chat-time" style="text-align:right;color:#6f6f6f">11:52 PM</span>
											
										</div>
									</div>
								</div>
                                
							</li>
							
                            
                            <!-- TYPING
                                    <li class="media sent typing-wrap" style="margin-bottom:12px">
								<div class="avatar avatar-xs avatar-rounded">
									<img src="https://admin.local-tourist.co.uk/iconOnly.png" alt="user" class="avatar-img" style="object-fit: contain;">
								</div>
								<div class="media-body">
									<div class="msg-box">
										<div style='background-color: black;'>
											<div class="typing" >
											  <div class="dot" style='background-color:white'></div>
											  <div class="dot" style='background-color:white'></div>
											  <div class="dot" style='background-color:white'></div>
											</div>
										</div>
									</div>
								</div>
							</li>
-->
						</ul>
                        
                        <p style='color:grey;text-align:center'><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br>
                            Thank you for contacting us. We will reply to you here as soon as possible. You can add additional comments below</p>
					</div>
				</div></div></div></div>

                        <div class="simplebar-placeholder" style="width: 380px; height: 868px;"></div></div><div class="simplebar-track simplebar-horizontal" style="visibility: hidden;"><div class="simplebar-scrollbar" style="width: 0px; display: none;"></div></div><div class="simplebar-track simplebar-vertical" style="visibility: visible;"><div class="simplebar-scrollbar" style="height: 208px; transform: translate3d(0px, 0px, 0px); display: block;"></div></div></div>
			</div>
			<footer class="chatfooter" style="margin-left:-15px;border-top:1px solid #eee">
				<div class="input-group">
					<!--<div class="input-group-text overflow-show border-0">
						<button class="btn btn-icon btn-flush-dark flush-soft-hover btn-rounded dropdown-toggle no-caret" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
							<span class="icon"><span class="feather-icon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-share"><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"></path><polyline points="16 6 12 2 8 6"></polyline><line x1="12" y1="2" x2="12" y2="15"></line></svg></span></span>
						</button>
						<div class="dropdown-menu">
							<a class="dropdown-item" href="#">
								<div class="d-flex align-items-center">
									<div class="avatar avatar-icon avatar-xs avatar-soft-primary avatar-rounded me-3">
										<span class="initial-wrap">
											<i class="ri-image-line"></i>
										</span>
									</div>
									<div>
										<span class="h6 mb-0">Photo or Video Library</span>
									</div>
								</div>
							</a>
							<a class="dropdown-item" href="#">
								<div class="d-flex align-items-center">
									<div class="avatar avatar-icon avatar-xs avatar-soft-info avatar-rounded me-3">
										<span class="initial-wrap">
											<i class="ri-file-4-line"></i>
										</span>
									</div>
									<div>
										<span class="h6 mb-0">Documents</span>
									</div>
								</div>
							</a>
							<a class="dropdown-item" href="#">
								<div class="d-flex align-items-center">
									<div class="avatar avatar-icon avatar-xs avatar-soft-success avatar-rounded me-3">
										<span class="initial-wrap">
											<i class="ri-map-pin-line"></i>
										</span>
									</div>
									<div>
										<span class="h6 mb-0">Location</span>
									</div>
								</div>
							</a>
							<a class="dropdown-item" href="#">
								<div class="d-flex align-items-center">
									<div class="avatar avatar-icon avatar-xs avatar-soft-blue avatar-rounded me-3">
										<span class="initial-wrap">
											<i class="ri-contacts-line"></i>
										</span>
									</div>
									<div>
										<span class="h6 mb-0">Contact</span>
									</div>
								</div>
							</a>
						</div>
					</div>-->
					<input type="text" id="input_msg_chat_popup" name="send-msg" class="input-msg-send form-control border-0 shadow-none" placeholder="Type an update...">
					
				</div>
			</footer>
		</div>


      
    </main>
    <!-- Main End -->

          <?php include('Footer.php');?>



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