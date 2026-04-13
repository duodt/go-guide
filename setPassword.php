<?php ob_start();
require_once __DIR__ . '/includes/config.php';

echo"<pre>";
print_r($_POST);



$id=$_POST['id'];
$one=$_POST['one'];


    
$query = "UPDATE users SET password='$one'  WHERE id = '$id'"; 
$update = $db->query($query);     


$result302=mysqli_query($db, "SELECT * FROM users where id='$id'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result302);										 
$em =$row ['email'];  


header("location:login.php?Reset=True&U=$em");
?>