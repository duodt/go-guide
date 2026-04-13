<?php ob_start();
require_once __DIR__ . '/includes/config.php';

$user_token=$_COOKIE['tkn'];


$dob=$_POST['dob'];
$hometown=$_POST['hometown'];
$gender=$_POST['gender'];


$result402=mysqli_query($db, "SELECT * FROM session_tokens where session_token='$user_token'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result402);										 
$user_logged_in =$row ['user_id']; 


$result302=mysqli_query($db, "SELECT * FROM users where id='$user_logged_in'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result302);										 
$first_name =$row ['first_name'];  
$last_name =$row ['last_name']; 
$picture =$row ['picture'];



$target_dir = "uploads/profile_pics/$user_logged_in_";
$target_file = $target_dir . basename($_FILES["fileToUpload"]["name"]);
$uploadOk = 1;
$imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));





// Check if $uploadOk is set to 0 by an error
if ($uploadOk == 0) {
  echo "Sorry, your file was not uploaded.";
// if everything is ok, try to upload file
} else {
  if (move_uploaded_file($_FILES["fileToUpload"]["tmp_name"], $target_file)) {
    echo "The file ". htmlspecialchars( basename( $_FILES["fileToUpload"]["name"])). " has been uploaded.";
      
      
         $query = "UPDATE users SET dob='$dob', gender='$gender', hometown='$hometown', picture = '$target_file' WHERE id = '$user_logged_in'"; 
        $update = $db->query($query); 
      
      
  } else {
    echo "Sorry, there was an error uploading your file.";
  }
}

header("location:welcome.php");
?>