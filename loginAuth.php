<?php ob_start();  ?>
<script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
<body style="height:120vh;background-color:#ec5f1e !important;">
    
    <center>
   <br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br> <i class='fa fa-spinner fa-spin fa-4x' style="color:white;font-size:100px"></i>
        <br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br>
    <?php
session_start();
function isMobile() {
    return preg_match("/(android|avantgo|blackberry|bolt|boost|cricket|docomo|fone|hiptop|mini|mobi|palm|phone|pie|tablet|up\.browser|up\.link|webos|wos)/i", $_SERVER["HTTP_USER_AGENT"]);
}
require_once __DIR__ . '/includes/config.php';

$user_token=$_COOKIE['tkn'];

$result402=mysqli_query($db, "SELECT * FROM session_tokens where session_token='$user_token'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result402);										 
$user_logged_in =$row ['user_id']; 


if(isMobile()){


function generateRandomString($length = 86) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

$SessionToken=generateRandomString();
$SessionExpiry = date("Y-m-d H:i:s", strtotime("+1 hours"));

$adminLoggingsIn=$_POST['admin'];
$myusername=$_POST['one'];
$mypassword=$_POST['two'];
$r=$_POST['R'];

$tbl_name1='users';
//echo"<br><br><br><br><br><br><br><br>SELECT * FROM users WHERE  password='$mypassword'  and email='$myusername' ";

$result47212=mysqli_query($db, "SELECT * FROM users WHERE  password='$mypassword'  and email='$myusername' and enabled='1' ")or die('Error 84' . mysqli_error()); 
$count=mysqli_num_rows($result47212);
//echo"<br><br><br>Found $count<br><br><br>";
if($count==1)
{
$result=mysqli_query($result47212);
$row = mysqli_fetch_array($result47212);
$full_name = $row ['first_name'];	
$user_id = $row ['id'];	
$emailaddress = $row ['email'];	

setcookie("tkn", "$SessionToken", time() + (3600 * 364), "/");  
  
$now = date("Y-m-d H:i:s");
$expire_time = date('Y-m-d H:i:s', strtotime('+2 hours'));
    
$sql13 = "INSERT INTO session_tokens (user_id, session_token, username, admin, expires) 
SELECT '$user_id', '$SessionToken', '$emailaddress', '0', '$expire_time'" or die('<br><br>Main Insert Error ' . mysqli_error());    
if ($db->query($sql13) === TRUE) {   echo"";} 
else { echo "<b> Error -  " . $sql13 . "<br>" . $db->error;}    
  
$_SESSION['id']=$user_id;
 
$payload="{'external_user_id':'6'}";
?>

    <div id='DceID' onclick="javascript:myFunction()"></div>


<script>
window.onload = function() {
window.location.href = "getonesignalplayerid://";
alert(onesignalplayerid);
document.cookie = 'playerID='+onesignalplayerid+'; expires=Wed, 1 Jan 2070 13:47:11 UTC; path=/'
window.location("registerLogin.php");
alert("let's go again!");
};
    
setTimeout(function () {
   window.location.href= 'index.php?Q='+onesignalplayerid; // the redirect goes here
},500); // 5 seconds
</script>
     
<?php
header("refresh:3;url=index.php?U=$myusername");    ;
}
else {echo"Not found ";  
header("location:login.php?P=Fail&U=$myusername");
}

    
}

else 
    
{ echo"2";

$result302=mysqli_query($db, "SELECT * FROM users where id='$user_logged_in'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result302);										 
$first_name =$row ['first_name'];  
$last_name =$row ['last_name']; 
$picture =$row ['picture'];
$email =$row ['email'];

if($picture==''){$picture='https://local-tourist.co.uk/app2/assets/images/avatar/avatar.jpg';}

function generateRandomString($length = 86) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

$SessionToken=generateRandomString();
$SessionExpiry = date("Y-m-d H:i:s", strtotime("+1 hours"));

$adminLoggingIn=$_POST['admin'];
$myusername=$_POST['one'];
$mypassword=$_POST['two'];
$r=$_POST['R'];

$tbl_name1='users';
//echo"SELECT * FROM users WHERE  password='$mypassword'  and email='$myusername' ";

$result47212=mysqli_query($db, "SELECT * FROM users WHERE  password='$mypassword'  and email='$myusername' and enabled='1' ")or die('Error 84' . mysqli_error()); 
$count=mysqli_num_rows($result47212);

if($count==1)
{
$result=mysqli_query($result47212);
$row = mysqli_fetch_array($result47212);
$full_name = $row ['first_name'];	
$user_id = $row ['id'];	
$emailaddress = $row ['email'];	

setcookie("tkn", "$SessionToken", time() + (3600 * 364), "/");  
  
$now = date("Y-m-d H:i:s");
$expire_time = date('Y-m-d H:i:s', strtotime('+2 hours'));
    
$sql13 = "INSERT INTO session_tokens (user_id, session_token, username, admin, expires) 
SELECT '$user_id', '$SessionToken', '$emailaddress', '0', '$expire_time'" or die('<br><br>Main Insert Error ' . mysqli_error());    
if ($db->query($sql13) === TRUE) {   echo"";} 
else { echo "<b> Error -  " . $sql13 . "<br>" . $db->error;}    
  
$_SESSION['id']=$user_id;
 
$payload="{'external_user_id':'6'}";
?>

    <div id='DceID' onclick="javascript:myFunction()"></div>


     
<?php
    header("location:index.php?U=$myusername");
}
else {echo"Not found ";  
header("location:login.php?P=Fail&U=$myusername");
}
}
?>
