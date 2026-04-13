<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../includes/config.php';

$key = defined('WEATHERAPI_KEY') ? trim((string)WEATHERAPI_KEY) : '';
if ($key === '') {
  http_response_code(500);
  echo json_encode(['error' => 'Missing WEATHERAPI_KEY in config.php']);
  exit;
}

$endpoint = $_GET['endpoint'] ?? 'forecast';
$allowed  = ['forecast','current','astronomy','history'];
if (!in_array($endpoint, $allowed, true)) {
  http_response_code(400);
  echo json_encode(['error' => 'Invalid endpoint']); exit;
}
$map = [
  'forecast'  => 'forecast.json',
  'current'   => 'current.json',
  'astronomy' => 'astronomy.json',
  'history'   => 'history.json'
];

$params = $_GET;
unset($params['endpoint']);
$params['key'] = $key; // force our key

$url = 'https://api.weatherapi.com/v1/' . $map[$endpoint] . '?' . http_build_query($params);

// cURL
$ch = curl_init($url);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_FOLLOWLOCATION => true,
  CURLOPT_TIMEOUT => 20,
  CURLOPT_CONNECTTIMEOUT => 10,
  CURLOPT_HTTPHEADER => ['Accept: application/json'],
  CURLOPT_USERAGENT => 'local-tourist/1.0 (+app.local-tourist.co.uk)',
]);
$body = curl_exec($ch);
$errno = curl_errno($ch);
$http  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// If WeatherAPI returned an error, pass their body through so we can read the reason.
if ($errno || $http >= 400 || !$body) {
  http_response_code($http ?: 502);
  echo $body ?: json_encode([
    'error' => 'weatherapi_proxy_failed',
    'http'  => $http,
    'curl_errno' => $errno
  ]);
  exit;
}

echo $body;
