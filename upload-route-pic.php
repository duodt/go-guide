<?php 


require_once __DIR__ . '/includes/config.php';

// Create connection and select DB 
$db = goguide_db(); 
 
if ($db->connect_error) { 
    die("Unable to connect database: " . $db->connect_error); 
} 


function generateRandomString($length = 64) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[random_int(0, $charactersLength - 1)];
    }
    return $randomString;
}


$PicID=generateRandomString();

$user_token=$_COOKIE['tkn'];

$result402=mysqli_query($db, "SELECT * FROM session_tokens where session_token='$user_token'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result402);										 
$user_logged_in =$row ['user_id']; 


$result302=mysqli_query($db, "SELECT * FROM users where id='$user_logged_in'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result302);										 
$first_name =$row ['first_name'];  
$last_name =$row ['last_name']; 
$picture =$row ['picture'];
//print_r($_POST);


 $Route=$_POST['RouteID'];
$lat=$_POST['lat'];
$long=$_POST['long'];
$token=$_POST['RouteToken'];
    
$target_dir = "uploads/route_pics/";


$FillerCert = $target_dir ."$PicID".'.'. pathinfo($_FILES["RoutePic"]["name"] ,PATHINFO_EXTENSION); //get the file extension and append it to the new file name

if (move_uploaded_file($_FILES["RoutePic"]["tmp_name"],  $FillerCert)) {        
echo "<div id='upsuc' class='alert alert-success' style='color:black;text-align:center;font-weight:bold'>Media has been uploaded and is awaiting approval.</div>";
}
    
$sql13 = "INSERT INTO route_pics (route_token, user_id, route_id, image_file, lat, longi, pic_id) 
VALUES('$token', '$user_logged_in', '$Route', '$FillerCert', '$lat', '$long', '$PicID')" or die('<br><br>Main Insert Error ' . mysqli_error());    
if ($db->query($sql13) === TRUE) {   } 
else { echo "<b> Error -  " . $sql13 . "<br>" . $db->error;}    

    ?>