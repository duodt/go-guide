<?php //print_r($_POST);

require_once __DIR__ . '/../includes/config.php';

// Retrieve POST data and convert JSON to PHP array 

$mobile=$_POST['mobile'];
$user_id=$_POST['user_id'];
$email=$_POST['email'];



    $query = "UPDATE users SET  email='$email' where id='$user_id'"; 
    $insert = $db->query($query); 


echo"<input type='hidden' name='email' value='$email'>
<input type='hidden' name='user_id' value='$user_id'>
<input type='hidden' name='mobile' value='+44$mobile'>
";




?>
