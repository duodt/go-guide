<?php

require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

// Database credentials
// Connect
$db = goguide_db();
if ($db->connect_error) {
  echo json_encode(['error' => 'Database connection failed']);
  exit;
}

// Fetch landmarks
$query = "SELECT id, name, latitude, longitude, image_path 
          FROM landmarks 
          WHERE approved = 1 AND image_deleted = 0 and landmark_type = 'Hidden Gem'";
$result = $db->query($query);

$landmarks = [];
while ($row = $result->fetch_assoc()) {
  $landmarks[] = [
    'id'    => (int)$row['id'],
    'name'  => $row['name'],
    'lat'   => (float)$row['latitude'],
    'lng'   => (float)$row['longitude'],
    'image' => '/new/resize_landmark_image.php?src=' . urlencode($row['image_path'])

  ];
}

echo json_encode($landmarks);
