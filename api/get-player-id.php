<?php ob_start(); 
session_start();
function isMobile() {
    return preg_match("/(android|avantgo|blackberry|bolt|boost|cricket|docomo|fone|hiptop|mini|mobi|palm|phone|pie|tablet|up\.browser|up\.link|webos|wos)/i", $_SERVER["HTTP_USER_AGENT"]);
}
require_once __DIR__ . '/../includes/config.php';

$user_token=$_COOKIE['tkn'];

$result402=mysqli_query($db, "SELECT * FROM session_tokens where session_token='$user_token'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result402);										 
$user_logged_in =$row ['user_id']; 

?>



<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>

<script>
window.onload = function() {
window.location.href = "getonesignalplayerid://";
//alert(onesignalplayerid);
window.location("registerLogin.php");
//alert("let's go again!");
};
    
setTimeout(function () {
window.location.href = "getonesignalplayerid://";
alert(onesignalplayerid);
console.log('index.php?Q='+onesignalplayerid);
document.cookie = 'playerID='+onesignalplayerid+'; expires=Wed, 1 Jan 2070 13:47:11 UTC; path=/';     
},100); // 5 seconds
</script>

    
    
    <?php
    
$playerID=$_COOKIE['playerID'];

$query = "UPDATE users SET player_id = '$playerID' WHERE id = '$user_logged_in'"; 
$update = $db->query($query); 

echo"<center>DONE - $playerID";
    ?>
    
    
    
                     
<script>
$(document).ready(function(){
$.ajax({
url: 'api/set-player-id.php',    
type : 'GET',
success: function(res) {
$('#nearestMe2').html(res);
},
error: function() {
$('#nearestMe2').text('An error occurred');
}
});
});
    });
</script> 
    
    <div id='nearestMe2'>...</div>
    
<hr>  
    
