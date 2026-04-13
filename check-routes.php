<?php ob_start();
require_once __DIR__ . '/includes/config.php';

//print_r($_GET);

$suitability=$_GET['suitability'];  
$GetDifficulty=$_GET['difficulty'];  
$GetMaxMiles=$_GET['maxMiles'];
$GetAttraction=$_GET['attraction'];
$GetType=$_GET['routeType'];
$minDistance=$_GET['minDistance'];
$maxDistance=$_GET['maxDistance'];

 $sql  = 'SELECT * FROM routes ';
                    $sql .= 'WHERE enabled = 1 ';

                    if (array_key_exists('Location', $_GET)) { if($GetLocation!=''){
                        $Title .="<span class='badge badge-success' style='background-color:rgb(237, 95, 30);'>$selected_location_name</span> ";
                        $sql .= sprintf('AND location_id = %d ', intval($_GET["Location"]));
                    }}

                    if (array_key_exists('difficulty', $_GET)) { if($GetDifficulty!=''){
                        $Title .=" <span class='badge badge-success' style='background-color:rgb(237, 95, 30);'>$GetDifficulty</span> ";
                        $sql .= sprintf('AND difficulty = "%s" ', $db->real_escape_string($GetDifficulty));
                    }}
    
                    if (array_key_exists('suitability', $_GET)) { if($suitability!=''){
                        $Title .=" <span class='badge badge-success' style='background-color:rgb(237, 95, 30);'>$GetDifficulty</span> ";
                        $sql .= sprintf("AND suitability LIKE '%%%s%%' ", $db->real_escape_string($suitability));
                    }}
    
                     if (array_key_exists('attraction', $_GET)) { if($GetAttraction!=''){
                        $Title .=" <span class='badge badge-success' style='background-color:rgb(237, 95, 30);'>$GetAttraction</span> ";
                        $sql .= sprintf("AND attractions LIKE '%%%s%%' ", $db->real_escape_string($GetAttraction));
                    }}

                    if (array_key_exists('attraction', $_GET)) { if($GetType!=''){
                        $Title .=" <span class='badge badge-success' style='background-color:rgb(237, 95, 30);'>$GetType</span> ";
                        $sql .= sprintf("AND RouteType LIKE '%%%s%%' ", $db->real_escape_string($GetType));
                    }}
                    
                     if (array_key_exists('minDistance', $_GET)) { if($minDistance!=''){
                           $Title .=" <span class='badge badge-success' style='background-color:rgb(237, 95, 30);'>Min $minDistance miles </span>";
                        $sql .= sprintf('AND distance >= %d ', intval($_GET["minDistance"]));
                    }}

                    if (array_key_exists('maxDistance', $_GET)) { if($maxDistance!=''){
                           $Title .=" <span class='badge badge-success' style='background-color:rgb(237, 95, 30);'>Max $maxDistance miles </span>";
                        $sql .= sprintf('AND distance <= %d ', intval($_GET["maxDistance"]));
                    }}
                     
                   // echo"$sql";


                    $routes=mysqli_query($db, $sql)or die('Error!' . mysqli_error());
                    $TotalRoutesToShow= mysqli_num_rows($routes);

echo"Show $TotalRoutesToShow Routes";
                    