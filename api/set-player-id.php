<?php ob_start(); 
session_start();

require_once __DIR__ . '/../includes/config.php';

$user_token=$_COOKIE['tkn'];

$result402=mysqli_query($db, "SELECT * FROM session_tokens where session_token='$user_token'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result402);										 
$user_logged_in =$row ['user_id']; 




$playerID=$_COOKIE['playerID'];

$query = "UPDATE users SET player_id = '$playerID' WHERE id = '$user_logged_in'"; 
$update = $db->query($query); 

echo"<center>DONE - $playerID";
