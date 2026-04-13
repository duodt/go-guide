<?php

require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json; charset=utf-8');
$db = goguide_db(); 

if ($db->connect_error) {
    die("Connection failed: " . $db->connect_error);
}

// Fetch enabled routes with joined location names
$query = $db->query("
    SELECT 
        ml.location_name, 
        r.*
    FROM 
        routes r
    LEFT JOIN 
        locations l ON l.id = r.location_id
    LEFT JOIN 
        master_locations ml ON ml.id = l.master_location_id
    WHERE 
        r.enabled = 1
");

$routes = [];

while ($row = $query->fetch_assoc()) {
    $route_id = $row['id'];

    // Fetch track points from the 'tracks' table
    $trackQuery = $db->query("
        SELECT lat, lon 
        FROM tracks 
        WHERE route_id = $route_id 
        ORDER BY idx ASC
    ");

    $track = [];
    while ($point = $trackQuery->fetch_assoc()) {
        // GeoJSON format: [longitude, latitude]
        $track[] = [(float)$point['lon'], (float)$point['lat']];
    }

    // Attach the track to this route
    $row['track'] = $track;

    // Optional: parse any JSON columns here if needed
    // $row['images'] = json_decode($row['images_json']);

    $routes[] = $row;
}

// Output JSON
header('Content-Type: application/json');
echo json_encode($routes);
