<?php 
//print_r($_POST);


require_once __DIR__ . '/includes/config.php';

$user_token=$_COOKIE['tkn'];

if($user_token==''){header("location:login.php");}

$result402=mysqli_query($db, "SELECT * FROM session_tokens where session_token='$user_token'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result402);										 
$user_logged_in =$row ['user_id']; 


$ID=$_POST['id'];
$rate=$_POST['rate'];
$review=$_POST['review'];
$token=$_POST['token'];

$sql13 = "INSERT INTO walking_route_ratings (user_id, rating, route_id, review, token) 
SELECT '$user_logged_in', '$rate', '$ID', '$review', '$token' " or die('<br><br>Main Insert Error ' . mysqli_error());    
if ($db->query($sql13) === TRUE) { } 
else { echo "<b> Error -  " . $sql13 . "<br>" . $db->error;} 


 

  $query = "INSERT INTO competition_entry_user_activity SET competition_id='$comp_id', activity = 'CompletedRoute', subject_id='$ID', user_id = '$user_logged_in', created = NOW()"; 
   $insert = $db->query($query); 


header("location:completed-route.php?ID=$ID&Rating=1&Score=$rate&Rewards=1")
    
?>
   
              