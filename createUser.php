<?php ob_start(); session_start();

require_once __DIR__ . '/includes/config.php';

// Retrieve POST data and convert JSON to PHP array 

$userData = json_encode($_POST); 
$data = json_decode($userData); 


  $query = "INSERT INTO users SET first_name = '$data->fname', last_name = '$data->lname', email = '$data->email', mobile = '$data->mob', password = '$data->pw', created = NOW(), modified = NOW()"; 
   $insert = $db->query($query); 
$last_id = $db->insert_id;
 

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
$SessionExpiry = date("Y-m-d H:i:s", strtotime("+364 dats"));
$expire_time = date('Y-m-d H:i:s', strtotime('+364 days'));
 
   setcookie("tkn", "$SessionToken", time() + (3600 * 2), "/");  
 
    
    
$sql13 = "INSERT INTO session_tokens (user_id, session_token, login_type, admin, expires, username) 
SELECT '$last_id', '$SessionToken', 'Account Creation', 'User', '$expire_time', '$data->email'" or die('<br><br>Main Insert Error ' . mysqli_error());    
if ($db->query($sql13) === TRUE) {   echo"";} 
else { echo "<b> Error -  " . $sql13 . "<br>" . $db->error;}    
    
header("location:createProfile.php?q=New");   


        ?></pre>