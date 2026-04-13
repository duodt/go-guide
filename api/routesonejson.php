<?php

require_once __DIR__ . '/../includes/config.php';

//header('Content-Type: application/json; charset=utf-8');

$agent = $_SERVER["HTTP_USER_AGENT"];

// Create connection and select DB 
$db = goguide_db(); 
 
if ($db->connect_error) { 
    die("Unable to connect database: " . $db->connect_error); 
} 




$sth = mysqli_query($db, "SELECT * from routes");
for ($ii = 1; $ii <= mysqli_num_rows($sth); $ii++) {
$row = mysqli_fetch_array($sth);
$ID=$row['id'];
     
$rows[] = $row;

print json_encode($rows);
$myFile = "json/$ID.json";
$fh = fopen($myFile, 'a') or die("can't open file");    
$transformed_string = json_encode($row);
fwrite($fh, $transformed_string);
fclose($fh);
    
    
}
?>
