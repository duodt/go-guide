<?php

require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

// --- DB connection (copied from your page) ---
$db = goguide_db();
if ($db->connect_error) {
  echo json_encode([]);
  exit;
}

// --- Query ---
$q = trim($_GET['q'] ?? '');
if (strlen($q) < 2) {
  echo json_encode([]);
  exit;
}

$stmt = $db->prepare("
  SELECT id, name, latitude, longitude, wainwright
  FROM landmarks
  WHERE image_deleted = 0
    AND name LIKE ?
  ORDER BY name ASC
  LIMIT 10
");

$like = "%$q%";
$stmt->bind_param("s", $like);
$stmt->execute();
$result = $stmt->get_result();

$out = [];
while ($row = $result->fetch_assoc()) {
  $out[] = [
    'id' => (int)$row['id'],
    'name' => $row['name'],
    'lng' => (float)$row['longitude'],
    'lat' => (float)$row['latitude'],
    'wainwright' => (int)$row['wainwright']
  ];
}

echo json_encode($out);
