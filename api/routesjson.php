<?php

require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json; charset=utf-8');

$agent = $_SERVER["HTTP_USER_AGENT"];

// Create connection and select DB 
$db = goguide_db(); 
 
if ($db->connect_error) { 
    die("Unable to connect database: " . $db->connect_error); 
} 


$sth = mysqli_query($db, "SELECT * from routes");
$rows = array();
while($r = mysqli_fetch_assoc($sth)) {
    $rows[] = $r;
}
print json_encode($rows);
?>
