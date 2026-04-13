<?php ob_start();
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

if($picture==''){$picture='https://local-tourist.co.uk/app2/assets/images/avatar/avatar.jpg';}





/* This sets the $time variable to the current hour in the 24 hour clock format */
    $time = date("H");
    /* Set the $timezone variable to become the current timezone */
    $timezone = date("e");
    /* If the time is less than 1200 hours, show good morning */
    if ($time < "12") {
       $TOD="Morning";
    } else
    /* If the time is grater than or equal to 1200 hours, but less than 1700 hours, so good afternoon */
    if ($time >= "12" && $time < "17") {
        $TOD="Afternoon";
    } else
    /* Should the time be between or equal to 1700 and 1900 hours, show good evening */
    if ($time >= "17" && $time < "19") {
         $TOD="Evening";
    } else
    /* Finally, show good night if the time is greater than or equal to 1900 hours */
    if ($time >= "19") {
       $TOD="Evening";
    }



$RouteID=$_GET['routeID'];
$RouteToken=$_GET['routeToken'];
print_r($_GET);

$start=date('Y-m-d H:i:s');
$start = date('Y-m-d H:i:s', time() + (6 * 60) + 20);  // 4 minutes and 20 seconds from now

$sql13 = "INSERT INTO user_route_activity (user_id, route_id, start_time, end_time, time_taken, route_token, time_of_day) 
VALUES('$user_logged_in', '$RouteID', '$start', '', '', '$RouteToken', '$TOD')" or die('<br><br>Main Insert Error ' . mysqli_error());    
if ($db->query($sql13) === TRUE) { echo"Started Route OK";} 
else { echo "<b> Error -  " . $sql13 . "<br>" . $db->error;} 


$sql133 = "INSERT INTO user_location_share_links (user_id, token) 
VALUES('$user_logged_in', '$RouteToken')" or die('<br><br>Main Insert Error ' . mysqli_error());    
if ($db->query($sql133) === TRUE) { } 
else { echo "<b> Error -  " . $sql133 . "<br>" . $db->error;} 

