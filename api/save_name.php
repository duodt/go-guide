<?php //print_r($_POST);



function generateRandomWord($length = 10) {
    $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

function generateRandomWordOne($length = 6) {
    $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

function generateRandomWordTwo($length = 3) {
    $characters = '0123456789';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

$one=generateRandomWord();
$two=generateRandomWordOne();
$thr=generateRandomWordTwo();
$password="$one-$two-$thr";

require_once __DIR__ . '/../includes/config.php';

// Retrieve POST data and convert JSON to PHP array 

$mobile=$_POST['mobile'];
$user_id=$_POST['user_id'];
$full_name=$_POST['full_name'];
$email=$_POST['email'];


$first=strtok("$full_name", ' ');
$last = strstr($full_name, " ");

$query = "UPDATE users SET password='$password', first_name='$first', last_name='$last' where id='$user_id'"; 
$insert = $db->query($query); 


echo"           <form action='loginAuth.php' method='post'>
                 <input type='hidden' name='one' value='$email'>
                 <input type='hidden' name='two' value='$password'>
                 
                   
                <button type='submit' style='margin-left:0px;color:white;background-color:transparent;border:1px solid white;height:46px;font-weight:500;border-radius:30px;width:98%;font-size:18px' class='btn'>Start Exploring</button>
                </form>
";

?>
