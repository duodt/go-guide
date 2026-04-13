<?php
declare(strict_types=1);
error_reporting(0);

// ---- inputs ----
$lat = isset($_GET['lat']) ? (float)$_GET['lat'] : 0.0;
$lon = isset($_GET['lon']) ? (float)$_GET['lon'] : 0.0;
$debug = isset($_GET['debug']) ? 1 : 0;

// Open-Meteo AIR QUALITY endpoint (not pollen-api, not /v1/forecast)
$hourly = implode(',', [
  'alder_pollen','birch_pollen','grass_pollen',
  'mugwort_pollen','olive_pollen','ragweed_pollen'
]);

$q = http_build_query([
  'latitude'  => $lat,
  'longitude' => $lon,
  'timezone'  => 'auto',
  'hourly'    => $hourly,
]);

$upstream = "https://air-quality-api.open-meteo.com/v1/air-quality?$q";

// ---- request ----
$ch = curl_init($upstream);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_FOLLOWLOCATION => true,
  CURLOPT_CONNECTTIMEOUT => 6,
  CURLOPT_TIMEOUT        => 12,
  CURLOPT_USERAGENT      => 'LocalTourist/1.0',
  CURLOPT_SSL_VERIFYPEER => true,
  CURLOPT_SSL_VERIFYHOST => 2,
  CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,         // avoid flaky IPv6 routes
  CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,     // some hosts dislike HTTP/2 via curl
  CURLOPT_HTTPHEADER     => ['Accept: application/json'],
]);

$body = curl_exec($ch);
$code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
$errn = curl_errno($ch);
$err  = curl_error($ch);
curl_close($ch);

// ---- response ----
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: public, max-age=300');
header('X-Proxy-Upstream: '.$upstream);

if ($code === 200 && $body !== false) {
  // Optionally surface debug alongside the upstream on success
  if ($debug) {
    echo json_encode([
      'proxy_debug' => ['ok' => true, 'http_code' => $code, 'upstream' => $upstream],
      'upstream'    => json_decode($body, true),
    ]);
    exit;
  }
  echo $body;
  exit;
}

// On failure, return 502 with details (so you can see *why* in browser)
http_response_code(502);
echo json_encode([
  'error'      => 'pollen_unavailable',
  'http_code'  => $code,
  'curl_errno' => $errn,
  'message'    => $err ?: 'Upstream returned non-200',
  'upstream'   => $upstream,
]);
