<!DOCTYPE html>
<?php
require_once __DIR__ . '/../includes/config.php';

$routeid=$_GET['token'];
 
$result402=mysqli_query($db, "SELECT * FROM user_route_activity where route_token='$routeid'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result402);										 
$start_time =$row ['start_time']; 

echo"Token: $routeid<br>SELECT * FROM user_route_activity where route_token='$routeid'<br>Start: $start_time<br>";
?>


<script>
// Set the date we're counting down to
var countDownDate = new Date("<?php echo $start_time ?>").getTime();

// Update the count down every 1 second
var x = setInterval(function() {

  // Get todays date and time
  var now = new Date().getTime();

  // Find the distance between now and the count down date
  var distance = now - countDownDate;

  // Time calculations for days, hours, minutes and seconds
  var days = Math.floor(distance / (1000 * 60 * 60 * 24));
  var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
  var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
  var seconds = Math.floor((distance % (1000 * 60)) / 1000);

  // Display the result in the element with id="demo"
  document.getElementById("countup").innerHTML = hours + "h "
  + minutes + "m " + seconds + "s ";

  // If the count down is finished, write some text 
  if (distance < 0) {
    clearInterval(x);
    document.getElementById("countup").innerHTML = "EXPIRED";
  }
}, 1000);
</script> 

<span id='countup'></span>
