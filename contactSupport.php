<?php ob_start();
print_r($_POST);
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


function generateRandomString($length = 21) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}
$Tok=generateRandomString();

$subject=$_POST['subject'];
$detail=$_POST['detail'];


$sql = "INSERT INTO support (customer_id, category, subject, chat_status, token)
VALUES ('$user_logged_in', '$subject',  '$detail', '1', '$Tok')";

if ($db->query($sql) === TRUE) {
  echo "New record created successfully";
      $last_id = $db->insert_id;
    
    
}
else {echo"<pre>INSERT INTO support (customer_id, category, subject, chat_status, token)
VALUES ('$user_logged_in', '$subject',  '$detail', '1', '$Tok')</pre>";
     }

header("location:chat.php?ID=$last_id&New=1");
?>
