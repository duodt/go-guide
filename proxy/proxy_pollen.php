<?php
header('Content-Type: application/json; charset=utf-8');
$lat = floatval($_GET['lat'] ?? 0);
$lon = floatval($_GET['lon'] ?? 0);
if (!$lat || !$lon) { http_response_code(400); echo json_encode(['error'=>'missing']); exit; }

$u = "https://pollen-api.open-meteo.com/v1/forecast?latitude=$lat&longitude=$lon&daily=allergen_index_tree,allergen_index_grass,allergen_index_weed&timezone=auto";
$ch = curl_init($u);
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>15, CURLOPT_CONNECTTIMEOUT=>10, CURLOPT_HTTPHEADER=>['Accept: application/json']]);
$body = curl_exec($ch);
$err  = curl_error($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($err || $code>=400 || !$body) { http_response_code(502); echo json_encode(['error'=>'pollen_failed','detail'=>$err,'code'=>$code]); exit; }
echo $body;
