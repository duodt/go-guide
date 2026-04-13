<?php ob_start();
require('vendor/autoload.php');
use Twilio\Rest\Client;
$sid = 'ACea9a499516f9c76a187f1a90cb76bcad';
$token = 'd539cf2b168209c10fbe4ed1aa13bd75';
$client = new Client($sid, $token);

function generateRandomString($length = 6) {
    $characters = '0123456789';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}
$Code=generateRandomString();

$inputMobile=$_POST['mobile'];


require_once __DIR__ . '/includes/config.php';

// Retrieve POST data and convert JSON to PHP array 

$userData = json_encode($_POST); 
$data = json_decode($userData); 



    

$result66=mysqli_query($db, "SELECT * FROM users where mobile LIKE '%$inputMobile'")or die('Error!' . mysqli_error());           
$Found = mysqli_num_rows($result66);
//echo"users: $Found<br>";
$row = mysqli_fetch_array($result66);										 
$id =$row ['id'];  
$first_name =$row ['first_name']; 
$last_name =$row ['last_name']; 

if($Found==0){
echo"<div style='background-color:#ec5f1e !important;margin-top: -400px;padding-top:100px;position: absolute;color:white'><h3 style='margin-bottom:1000px'>No user found with mobile number <span style='color:white !important'>+44$inputMobile</span><br><br> Please <a href='login2.php'  style='color:white !important'>register a new account</a> or try aother number.</h3>";
}

if($Found==1){
echo"<input type='hidden' name='user_id' value='$id'>
<input type='hidden' name='mobile' value='44$inputMobile'>
<input type='hidden' name='cide' value='$Code'>
";

$client->messages->create(
    // the number you'd like to send the message to
    "+44$inputMobile",
    [
        // A Twilio phone number you purchased at twilio.com/console
        'from' => 'GO GUIDE',
        'body' => "Your Go Guide login code is $Code"
    ]
);


$str2 = substr($inputMobile, 10);

//echo"+44$inputMobile";
}

?>