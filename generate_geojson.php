<?php 
require_once __DIR__ . '/includes/config.php';

header('Content-type: application/json'); ?>

<?php
// Establish a database connection using PDO
try {
    $pdo = goguide_pdo();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Get the ID from the URL parameter
$id = isset($_GET['id']) ? $_GET['id'] : 0;

if ($id === null) {
    die("ID parameter is missing.");
}

// Prepare and execute the SQL query
$sql = "SELECT lon, lat FROM tracks WHERE route_id = :id";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':id', $id, PDO::PARAM_INT);

try {
    $stmt->execute();
    $route = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Query failed: " . $e->getMessage());
}


// Build the routes array
//$routes = ['target' => [], 'camera' => []];
foreach ($route as $track) {
    $routes[] = [$track['lon'], $track['lat']];

}

// Encode the data to JSON
$jsonRoutes = json_encode($routes, JSON_NUMERIC_CHECK);
$jsonRoutes = json_decode($jsonRoutes);


// Database configuration 
// Create connection and select DB 
$conn = goguide_db(); 
 
if ($conn->connect_error) { 
    die("Unable to connect database: " . $conn->connect_error); 
} 




$query="SELECT * FROM tracks where route_id=1";             

$result = mysqli_query($conn, $query);

$data = array(); //setting up an empty PHP array for the data to go into

if($result = mysqli_query($conn,$query)) {
  while ($row = mysqli_fetch_assoc($result))
  {
    $data[] = $row;
  }
}



$jsonData =json_encode($data);
$original_data = json_decode($jsonData, true);
$features = array();
foreach($original_data as $key => $value) {
   $features[] = array(
        'type' => 'Feature',
        'geometry' => array(
            'type' => 'Point',
            'coordinates' => array(
               $jsonRoutes 
             ),
         ),
    );
}
$new_data = array(
    'type' => 'FeatureCollection',
    'features' => $features,
);

$final_data = json_encode($new_data, JSON_PRETTY_PRINT);
print_r($final_data);