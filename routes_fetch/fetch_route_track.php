<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . "/db.php";

$route_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($route_id <= 0) {
  http_response_code(400);
  echo json_encode(["error" => "Missing route ID"]);
  exit;
}

// Expect tracks table: route_id, lat, lon, idx
$sql = "SELECT lat, lon FROM tracks WHERE route_id = ? ORDER BY idx ASC";
$stmt = $db->prepare($sql);
if (!$stmt) {
  http_response_code(500);
  echo json_encode(["error" => "Prepare failed"]);
  exit;
}
$stmt->bind_param("i", $route_id);
$stmt->execute();
$res = $stmt->get_result();

$track = [];
while ($row = $res->fetch_assoc()) {
  $track[] = [(float)$row['lon'], (float)$row['lat']];
}

echo json_encode($track);
