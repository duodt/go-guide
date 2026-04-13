<?php ob_start();
      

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

if($picture==''){$picture='https://app.local-tourist.co.uk/assets/images/avatar/avatar.jpg';}
?>

<!DOCTYPE html>
<!-- Html Start -->
<html lang="en">
  <!-- Head Start -->
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <meta name="description" content="Fastkart" />
    <meta name="keywords" content="Fastkart" />
    <meta name="author" content="Fastkart" />
    <link rel="manifest" href="./manifest.json" />
    <title> Register </title>
    <link rel="icon" href="assets/images/favicon.png" type="image/x-icon" />
    <link rel="apple-touch-icon" href="assets/images/favicon.png" />
    <meta name="theme-color" content="#0baf9a" />
    <meta name="apple-mobile-web-app-capable" content="yes" />
    <meta name="apple-mobile-web-app-status-bar-style" content="black" />
    <meta name="apple-mobile-web-app-title" content="Fastkart" />
    <meta name="msapplication-TileImage" content="assets/images/favicon.png" />
    <meta name="msapplication-TileColor" content="#FFFFFF" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />

    <!-- Bootstrap 5 -->
    <link rel="stylesheet" id="rtl-link" type="text/css" href="../assets/css/vendors/bootstrap.css" />

    <!-- Iconly Icon css -->
    <link rel="stylesheet" type="text/css" href="../assets/css/iconly.css" />

    <!-- Style css -->
    <link rel="stylesheet" id="change-link" type="text/css" href="../assets/css/style.css" />
  </head>
  <!-- Head End -->

  <!-- Body Start -->
  <body>
    <div class="bg-pattern-wrap ratio2_1" style="background-image:url(https://upload.wikimedia.org/wikipedia/commons/thumb/a/ab/Keswick_Panorama_-_Oct_2009.jpg/1200px-Keswick_Panorama_-_Oct_2009.jpg)">

    
<style>
    .btn-solid{background-color:#ec5e1e; border-color:#ec5e1e}
        </style>
    <!-- Main Start -->
    <main class="main-wrap login-page mb-xxl" >
        <div style="margin:-20px;background-image:url(https://upload.wikimedia.org/wikipedia/commons/thumb/a/ab/Keswick_Panorama_-_Oct_2009.jpg/1200px-Keswick_Panorama_-_Oct_2009.jpg);background-size:cover;background-repeat:no-repeat;height:300px">
        <div style='background-color:rgba(0,0,0,0.5);height:300px;;padding-left:0px'><br><br><br><br><br><center><img src='images/GGLOGOLiftC.png' style="margin-top:20px;width:250px"></center>
        </div></div>
      <!-- Login Section Start --><br><br>
      <section class="login-section p-0">
  <script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
       
 <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.3/jquery.min.js"></script>
   <form id='uploadProfilePic' action="uploadImage.php"  method="post"  enctype="multipart/form-data"> 
    
       <input type="file" id="imgupload" name='fileToUpload' style="display:none" onchange="PreviewImage();"/> 
    
       <main class="main-wrap setting-page mb-xxl"> 
       
       <center><h1 style="font-weight:900;color:#fff;margin-bottom:20px;margin-top:-70px">Welcome, <?php echo $first_name ?></h1>
          <br> <h3 style="font-weight:bold">Let's build your profile</h3></center><br><br>
           
           
       <style>
        .form-control {
           padding: calc(9px + (12 - 9) * ((100vw - 320px) / (1920 - 320))) 15px;
    background-color: #fafafa;
    border: 1px solid #000;
    color: #222;
    font-size: calc(14px + (16 - 14) * ((100vw - 320px) / (1920 - 320)));
}
           }
           </style>    
 <!-- Email Input start -->
           What's your date of birth?
          <div class="input-box">
            <input type="date" placeholder="DOB" name='dob' required class="form-control" inputmode="date"/>
        
          </div>
          <!-- Email Input End -->
           <br>
           
          Where are you from? (Hometown)
          <div class="input-box">
        <input type='text' name='hometown' placeholder="Hometown" required class="form-control">      
         
        
          </div>
          <!-- Email Input End -->
           
           <br>
        
           What's your gender
          <div class="input-box">
          <select class='form-control' name='gender' required>
            <option selected disabled></option>  
              <option value='Male'>Male</option>
                <option value='Female'>Female</option>
                <option value='Other'>Other</option>
            </select>
            
          </div>
          <!-- Email Input End -->
           <hr>
          
      <center> <span style="font-size:18px;font-weight:700;font-family: -apple-system,BlinkMacSystemFont,SF UI Text,Helvetica Neue,Helvetica,Arial,sans-serif;">Finally, please upload or take a new profile photo below</span><br><br>
       </center>
      <div class="user-panel" style="margin-top:-8px">
        <div class="media">
          <div class="avatar-wrap">
            <a href="javascript:void(0)" id='OpenImgUpload'> <img src="https://app.local-tourist.co.uk/assets/images/avatar/avatar.jpg" alt="avatar" id='prv'></a>
            <span class="edit" id='OpenImgUpload2' style="background-color:#ec5e1e;"> <i class='fa fa-plus' style='color:white'></i></span>
          </div>
         
        </div>
      </div>
           <center> <p style="color:#ec5e1e;" onclick="showButton();hideSkip();" id='skip'>Skip photo upload</p></center>
           <button onclick="javascript:showDiv();hideDiv();" class="log-out" id='button' type="submit" style="display:none;background-color:#ec5e1e;;width:100%;color:white;padding: 8px 30px;font-weight: 600;font-size: calc(16px + (18 - 16) * ((100vw - 320px) / (1920 - 320)));border-radius: 9px;">Continue</button>
           <div id='tow' style="display:none"><center><i class='fa fa-spinner fa-spin fa-lg'></i></center></div>
    
    </main>
      </form>
          <script>
          function showDiv() {
    div = document.getElementById('tow');
    div.style.display = "block";
}
              
               function showButton() {
    div = document.getElementById('button');
    div.style.display = "block";
}
              
              
               function hideSkip() {
    div = document.getElementById('skip');
    div.style.display = "none";
}
              
              function hideDiv() {
    div = document.getElementById('button');
    div.style.display = "none";
}
          </script>
   <script>
     $('#OpenImgUpload').click(function(){ $('#imgupload').trigger('click'); });
         $('#OpenImgUpload2').click(function(){ $('#imgupload').trigger('click'); });
      
      </script>
      
      
      <script>
       function PreviewImage() {
        var oFReader = new FileReader();
        oFReader.readAsDataURL(document.getElementById("imgupload").files[0]);

        oFReader.onload = function (oFREvent) {
            document.getElementById("prv").src = oFREvent.target.result;
              $("#button").show();
        };
    };
      </script>
    </div>
        </div>
        <!-- Social Section End -->
      </section>
      <!-- Login Section End -->

    </main>
    <!-- Main End -->

    <script src="../assets/js/jquery-3.6.0.min.js"></script>

    <!-- Bootstrap Js -->
    <script src="assets/js/bootstrap.bundle.min.js"></script>

    <!-- Feather Icon -->
    <script src="assets/js/feather.min.js"></script>

    <!-- Theme Setting js -->
    <script src="assets/js/theme-setting.js"></script>

    <!-- Script js -->
    <script src="../assets/js/script.js"></script>
  </body>
  <!-- Body End -->
</html>
<!-- Html End -->
