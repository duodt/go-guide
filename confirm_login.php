<?php ob_start();


function generateRandomString($length = 86) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
//print_r($_POST);

$one=$_POST['one'];
$user_id=$_POST['user_id'];
$inputMobile=$_POST['mobile'];
$cide=$_POST['cide'];



require_once __DIR__ . '/includes/config.php';

if($one==$cide){
    
$result66=mysqli_query($db, "SELECT * FROM users where id='$user_id'")or die('Error!' . mysqli_error());           
$Found = mysqli_num_rows($result66);
echo"users: $Found<br>";
$row = mysqli_fetch_array($result66);										 
$id =$row ['id'];  
$first_name =$row ['first_name']; 
$last_name =$row ['last_name']; 


$SessionToken=generateRandomString();
$expire_time = date('Y-m-d H:i:s', strtotime('+364 days'));
    

$sql13 = "INSERT INTO session_tokens (user_id, session_token, login_type, admin, expires, username) 
SELECT '$id', '$SessionToken', 'apple', 'User', '$expire_time', '$email'" or die('<br><br>Main Insert Error ' . mysqli_error());    
if ($db->query($sql13) === TRUE) {   echo"";} 
else { echo "<b> Error -  " . $sql13 . "<br>" . $db->error;}    
    
setcookie("tkn", "$SessionToken", time() + (3600 * 364), "/");  

header("Location: /new/index.php");

    
}
else {
    header("Location: /new/login2.php?Q=LWPWC");
}
?>

