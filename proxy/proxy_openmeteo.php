<?php
header('Content-Type: application/json; charset=utf-8');

$lat = isset($_GET['lat']) ? floatval($_GET['lat']) : null;
$lon = isset($_GET['lon']) ? floatval($_GET['lon']) : null;
if ($lat === null || $lon === null) { http_response_code(400); echo json_encode(['error'=>'lat/lon required']); exit; }

function get($url) {
  $ch = curl_init($url);
  curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>15, CURLOPT_SSL_VERIFYPEER=>true]);
  $res = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  return ($res !== false && $code < 400) ? json_decode($res, true) : null;
}

$air = get("https://air-quality-api.open-meteo.com/v1/air-quality?latitude={$lat}&longitude={$lon}&hourly=european_aqi,us_aqi,pm10,pm2_5,ozone,nitrogen_dioxide,sulphur_dioxide,carbon_monoxide&timezone=auto");

// Pollen endpoint sometimes isn’t resolvable from some networks; we’ll try and fallback gracefully.
$pollen = get("https://pollen-api.open-meteo.com/v1/forecast?latitude={$lat}&longitude={$lon}&hourly=tree_pollen,grass_pollen,weed_pollen&timezone=auto");

echo json_encode(['air'=>$air, 'pollen'=>$pollen]);
