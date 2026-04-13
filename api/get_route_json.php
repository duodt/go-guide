<?php

require_once __DIR__ . '/../includes/config.php';

// Set correct headers
header('Content-Type: application/json');

// Validate input
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing route ID']);
    exit;
}

// DB setup
try {
    $pdo = goguide_pdo();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'DB connection failed']);
    exit;
}

// Fetch route coordinates
$sql = "SELECT lon, lat FROM tracks WHERE route_id = :id AND lat IS NOT NULL AND lon IS NOT NULL";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$route = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format
$routes = ['target' => [], 'camera' => []];
foreach ($route as $track) {
    $lon = $track['lon'];
    $lat = $track['lat'];
    if (is_numeric($lon) && is_numeric($lat)) {
        $routes['target'][] = [(float)$lon, (float)$lat];
        $routes['camera'][] = [(float)$lon, (float)$lat];
    }
}

echo json_encode($routes, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
