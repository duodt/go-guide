<?php  ob_start();
print_r($_POST);


require_once __DIR__ . '/includes/config.php';

$user_token=$_COOKIE['tkn'];

if($user_token==''){header("location:login.php");}

$result402=mysqli_query($db, "SELECT * FROM session_tokens where session_token='$user_token'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result402);										 
$user_logged_in =$row ['user_id']; 


$ID=$_POST['ID'];
$Token=$_POST['Token'];
$rate=$_POST['rate'];
$review=$_POST['review'];

$review=$db -> real_escape_string($_POST['review']);


$sql13 = "INSERT INTO walking_route_ratings (route_id, user_id, rating, review, token) 
SELECT '$ID', '$user_logged_in', '$rate', '$review', '$Token' " or die('<br><br>Main Insert Error ' . mysqli_error());    
if ($db->query($sql13) === TRUE) { } 
else { echo "<b> Error -  " . $sql13 . "<br>" . $db->error;} 


$sql0 = "INSERT INTO user_activity (user_id, activity_type, module, subject_id)
VALUES ('$user_logged_in', 'Created', 'Route Review', '$ID')";
if ($db->query($sql0) === TRUE) { } else { }


header("location:route-review-submitted.php?ID=$ID&Token=$Token")
 
?>
   
              