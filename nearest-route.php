<?php
require_once __DIR__ . '/includes/config.php';

$lat = floatval($_GET['lat'] ?? 0);
$lng = floatval($_GET['lng'] ?? 0);

$q = $db->query("
    SELECT id, name, short_description, preview_image, distance, difficulty, google_elevation_gain,
    ROUND(
        6371 * ACOS(
            COS(RADIANS($lat)) * COS(RADIANS(startLat)) *
            COS(RADIANS(startLng) - RADIANS($lng)) +
            SIN(RADIANS($lat)) * SIN(RADIANS(startLat))
        )
    , 1) AS distance_km
    FROM routes
    WHERE enabled = 1
    ORDER BY distance_km ASC
    LIMIT 1
");

echo json_encode($q->fetch_assoc());
