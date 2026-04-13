<?php

require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

// Direct DB connection
$db = goguide_db();
if ($db->connect_error) {
    die(json_encode(['error' => 'Database connection failed']));
}

$sql = "
  SELECT 
    id, name, distance, difficulty, short_description, preview_image,
    startLat, startLng, destLat, destLng
  FROM routes
  WHERE enabled = 1 AND startLat IS NOT NULL AND startLng IS NOT NULL
";
$result = $db->query($sql);

$routes = [];

while ($row = $result->fetch_assoc()) {
    $image = trim($row['preview_image']);
    if ($image === "https://goguide.co.uk/admin/routes/") {
        $image = "https://app.local-tourist.co.uk/new/images/awaitingheader10.png";
    }

    $routes[] = [
        'id' => $row['id'],
        'name' => $row['name'],
        'distance' => $row['distance'],
        'difficulty' => $row['difficulty'],
        'short_description' => $row['short_description'],
        'preview_image' => $image,
        'start_lat' => (float)$row['startLat'],
        'start_lon' => (float)$row['startLng'],
        'end_lat' => (float)$row['destLat'],
        'end_lon' => (float)$row['destLng']
    ];
}

echo json_encode($routes);
$db->close();
