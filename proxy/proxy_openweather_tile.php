<?php
declare(strict_types=1);
require_once __DIR__.'/config.php'; // defines OPENWEATHER_KEY

$layer = $_GET['layer'] ?? 'temp_new';
$z = (int)($_GET['z'] ?? 0);
$x = (int)($_GET['x'] ?? 0);
$y = (int)($_GET['y'] ?? 0);

$upstream = "https://tile.openweathermap.org/map/{$layer}/{$z}/{$x}/{$y}.png?appid=".urlencode(OPENWEATHER_KEY);

$ctx = stream_context_create(['http'=>['method'=>'GET','timeout'=>10]]);
$img = @file_get_contents($upstream, false, $ctx);
if ($img === false) { http_response_code(502); exit; }
header('Content-Type: image/png');
header('Cache-Control: public, max-age=600');
echo $img;
