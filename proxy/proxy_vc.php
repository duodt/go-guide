<?php
require_once __DIR__ . '/../includes/config.php';
header('Content-Type: application/json; charset=utf-8');
$lat = floatval($_GET['lat'] ?? 0);
$lon = floatval($_GET['lon'] ?? 0);
$units = $_GET['units'] ?? 'metric'; // 'metric' | 'us'
if (!$lat || !$lon || !defined('VISUALCROSSING_API_KEY')) { http_response_code(400); echo json_encode(['error'=>'missing']); exit; }

$unitGroup = ($units === 'us') ? 'us' : 'metric';
$u = "https://weather.visualcrossing.com/VisualCrossingWebServices/rest/services/timeline/$lat,$lon?unitGroup=$unitGroup&include=days,hours&iconSet=icons2&key=".urlencode(VISUALCROSSING_API_KEY);

$ch = curl_init($u);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER=>true,
  CURLOPT_TIMEOUT=>15,
  CURLOPT_CONNECTTIMEOUT=>10,
  CURLOPT_HTTPHEADER=>['Accept: application/json']
]);
$body = curl_exec($ch);
$err  = curl_error($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($err || $code>=400 || !$body) { http_response_code(502); echo json_encode(['error'=>'vc_failed','detail'=>$err,'code'=>$code]); exit; }
echo $body;
