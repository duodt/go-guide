<?php


require_once __DIR__ . '/../includes/config.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$conn = goguide_db();
if ($conn->connect_error) {
    http_response_code(500);
    echo "Database connection failed";
    exit;
}

$ID = $_GET['route_id'] ?? 0;
$images = [];

// From route_pics
$routePicsQuery = "
  SELECT image_file, timestamp 
  FROM route_pics 
  WHERE route_id = '$ID' 
    AND approved = 1 
    AND (image_deleted IS NULL OR image_deleted = 0)
";
$result1 = $conn->query($routePicsQuery);
while ($row = $result1->fetch_assoc()) {
    $images[] = [
        'url' => 'https://app.local-tourist.co.uk/new/' . $row['image_file'],
        'date' => date('j M Y', strtotime($row['timestamp']))
    ];
}

// From rating images
$ratingPicsQuery = "
  SELECT wrri.file_path, wrri.timestamp 
  FROM walking_route_rating_images wrri
  JOIN walking_route_ratings wrr ON wrri.rating_id = wrr.id
  WHERE wrr.route_id = '$ID' 
    AND wrri.approved = 1 
    AND (wrri.media_deleted IS NULL OR wrri.media_deleted = '')
";
$result2 = $conn->query($ratingPicsQuery);
if ($result2) {
    while ($row = $result2->fetch_assoc()) {
        $images[] = [
            'url' => 'https://app.local-tourist.co.uk/new/' . $row['file_path'],
            'date' => date('j M Y', strtotime($row['timestamp']))
        ];
    }
} else {
    error_log("Query failed: " . $conn->error); // Optional: log error
}

header('Content-Type: application/json');
echo json_encode($images);
