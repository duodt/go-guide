<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/config.php';

$q = $_GET['q'] ?? '';
if (strlen($q) < 2) {
    echo json_encode([]);
    exit;
}

$stmt = $db->prepare("
  SELECT ml.location_name, r.*
  FROM routes r
  LEFT JOIN master_locations ml ON ml.id = r.location_id
  WHERE r.enabled = 1
    AND COALESCE(NULLIF(r.user_created, ''), 0) = 0   
    AND r.name LIKE CONCAT('%', ?, '%')
  ORDER BY r.rating DESC
  LIMIT 50
");

$stmt->bind_param("s", $q);
$stmt->execute();
$result = $stmt->get_result();

$routes = [];
while ($row = $result->fetch_assoc()) {
    $routes[] = $row;
}

echo json_encode($routes);
