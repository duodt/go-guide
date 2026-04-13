<script src="https://maps.google.com/maps/api/js?sensor=false&v=3&libraries=geometry"></script>

 <script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.4/jquery.min.js"></script>


<script>
navigator.geolocation.watchPosition(function(position) {
console.log("i'm tracking you!");
window.location.replace("index.php");
},
function(error) {
if (error.code == error.PERMISSION_DENIED)
console.log("you denied me :-(");
window.location.replace("location-required.php");
});
</script>

<center>
<br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br><br>
    
    <i class='fa fa-spinner fa-spin fa-5x'></i>
    
</center>