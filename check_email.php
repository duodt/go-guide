<?php
require_once __DIR__ . '/includes/config.php';

?>
<script src="https://kit.fontawesome.com/70473a951a.js" crossorigin="anonymous"></script>

 <style>
    
.alert-danger {
    color: #721c24;
    background-color: #f8d7da;
    border-color: #f5c6cb;
}
.alert {
    position: relative;
    padding: 0.75rem 1.25rem;
    margin-bottom: 1rem;
    border: 1px solid transparent;
    border-radius: 0.25rem;
}    
</style>
<?php
//print_r($_POST); 


if(!empty($_POST["email"])) {
    $email=$_POST['email'];
        
$result1=mysqli_query($db, "SELECT * FROM users where email='$email' and enabled!=0")or die('Error!' . mysqli_error());   
$user_count = mysqli_num_rows($result1);
    
  if($user_count!=0) {
      echo "<br><div class='alert alert-danger'><center><i class='fa fa-exclamation-circle fa-bounce'></i> <b>Looks like you are already registered! </b><br><a href='login.php'> Please login here </a></div>";
  }else{
?>



                       <!-- Email Input start -->
          <div class="input-box">
            <input type="text" placeholder="First Name" name='fname' required class="form-control" />
            <i class="iconly-Profile icli"></i>
          </div>
          <!-- Email Input End -->
            
            
            <!-- Email Input start -->
          <div class="input-box">
            <input type="text" placeholder="Last Name" name='lname' required class="form-control" />
            <i class="iconly-Profile icli"></i>
          </div>
          <!-- Email Input End -->

        
            
        <!-- Email Input start -->
          <div class="input-box">
            <input type="text" placeholder="Mobile Number" name='mob' required class="form-control" inputmode="numeric" pattern="[0-9]*" />
            <i data-feather="phone"></i>
          </div>
          <!-- Email Input End -->



 <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
          <!-- Password Input start -->
          <div class="input-box">
            <input type="password" id='myInput' placeholder="Create a Password" name='pw' required class="form-control" />
            <i class="iconly-Hide icli showHidePassword" onclick="myFunction()"></i>
          </div>
          <!-- Password Input End -->
            
            <!-- Password Input start -->
        <div class='row'><div class='col-1'>
            <input type="checkbox" required style="margin-top:6px"> </div>
            <div class='col-11' style="text-align:left;font-family: -apple-system,BlinkMacSystemFont,SF UI Text,Helvetica Neue,Helvetica,Arial,sans-serif;">I have read and agree to the <a href='https://goguide.uk/terms.php?Type=PlainText' target="_blank" style='color:#FF2D55;'> General Terms &amp; Conditions</a>
          </div></div>
          <!-- Password Input End -->


    <!-- Password Input start -->
        <div class='row'><div class='col-1'>
            <input type="checkbox" name='marketting' value="1" style="margin-top:6px"> </div>
            <div class='col-11' style="text-align:left;font-family: -apple-system,BlinkMacSystemFont,SF UI Text,Helvetica Neue,Helvetica,Arial,sans-serif;">I agree to receive discounts and news via email
          </div></div>
          <!-- Password Input End -->

            
<br><br>
          <button type="submit" class="btn-solid">Continue</button>
          <span class="content-color font-sm d-block text-center fw-600" style="font-family: -apple-system,BlinkMacSystemFont,SF UI Text,Helvetica Neue,Helvetica,Arial,sans-serif;">Already have an Account? <a href="login.php" class="underline">Log In </a></span>
           

<?php 
  }
}

?>

<script>
function myFunction() {
  var x = document.getElementById("myInput");
  if (x.type === "password") {
    x.type = "text";
  } else {
    x.type = "password";
  }
}
</script>