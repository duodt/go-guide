<?php
require_once __DIR__ . '/includes/config.php';

$coords = $_GET['locations'] ?? '';
$key = GOOGLE_ELEVATION_API_KEY;

$url = "https://maps.googleapis.com/maps/api/elevation/json?locations=" . urlencode($coords) . "&key=" . $key;

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);

// Allow CORS from your frontend
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

echo $response;
