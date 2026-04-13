<?php


require_once __DIR__ . '/includes/config.php';

// Create connection and select DB 
$db = goguide_db();


$Token=$_GET['Token'];
$user_token=$_COOKIE['tkn'];

if($user_token==''){header("location:login.php");}


$result402=mysqli_query($db, "SELECT * FROM session_tokens where session_token='$user_token'")or die('Error' . mysqli_error());
$row = mysqli_fetch_array($result402);
$user_logged_in =$row ['user_id'];

$Date=date('Y-m-d H:i:s');

if ($db->connect_error) {
die("Unable to connect database: " . $db->connect_error);
}


    if($_POST['lat'] && $_POST['long']){
      $lat = $_POST['lat'];
      $long = $_POST['long'];

      $q = "INSERT INTO user_live_location (share_token, session, user_id, lat, lon) VALUES ('$Token', '$user_token', '$user_logged_in', '$lat', '$long')";

      $query = mysqli_query($db, $q);

      if($query){
          echo json_encode("Data Inserted Successfully - $lat,$long - $Date");
          }
      else {
          echo json_encode("INSERT INTO user_live_location (share_token, session, user_id, lat, lon) VALUES ('$Token', '$user_token', '$user_logged_in', '$lat', '$long')");
          }
      }
?>