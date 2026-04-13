<?php 
//print_r($_POST);

$inputMobile=$_POST['mobile'];


require_once __DIR__ . '/includes/config.php';

// Retrieve POST data and convert JSON to PHP array 

$mobile=$_POST['mobile'];
$user_id=$_POST['user_id'];
$one=$_POST['one'];




echo"<input type='hidden' name='user_id' value='$user_id'>
<input type='hidden' name='mobile' value='+44$inputMobile'>
<input type='hidden' name='one' value='$one'>
";

$client->messages->create(
    // the number you'd like to send the message to
    "+44$inputMobile",
    [
        // A Twilio phone number you purchased at twilio.com/console
        'from' => 'GO GUIDE',
        'body' => "Your Go Guide UK code is $Code"
    ]
);


$str2 = substr($inputMobile, 10);

echo"+44$inputMobile";


?>