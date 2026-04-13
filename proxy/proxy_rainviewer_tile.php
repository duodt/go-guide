<?php
declare(strict_types=1);
error_reporting(0);

if (isset($_GET['ping'])) {
  // respond with a guaranteed-valid 1x1 transparent PNG
  while (ob_get_level()) { @ob_end_clean(); }
  header('Content-Type: image/png');
  echo base64_decode(BLANK_PNG_B64, true);
  exit;
}


// strip any buffered output so only PNG bytes go out
while (ob_get_level()) { @ob_end_clean(); }

// health checks
if (isset($_GET['debug'])) { header('Content-Type:text/plain'); echo "proxy ok\n"; exit; }
if (isset($_GET['blank'])) {
  header('Content-Type:image/png');
  echo base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+9z6cAAAAASUVORK5CYII=');
  exit;
}

$z = max(0, (int)($_GET['z'] ?? 0));
$x = max(0, (int)($_GET['x'] ?? 0));
$y = max(0, (int)($_GET['y'] ?? 0));

$up = "https://tilecache.rainviewer.com/v2/radar/now/256/$z/$x/$y/2/1_1.png";

$ch = curl_init($up);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_FOLLOWLOCATION => true,
  CURLOPT_TIMEOUT        => 8,
  CURLOPT_CONNECTTIMEOUT => 4,
  CURLOPT_ENCODING       => '',               // auto-decompress gzip/deflate
  CURLOPT_HTTPHEADER     => ['Accept: image/png','User-Agent: LT-Radar-Proxy'],
]);
$body  = curl_exec($ch);
$code  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// Always answer with a PNG (real tile or 1x1 transparent)
header('Content-Type: image/png');
header('Cache-Control: public, max-age=120');

$pngSig = "\x89PNG\x0D\x0A\x1A\x0A";
$ok = ($code === 200 && $body !== false && strlen((string)$body) >= 8 && strncmp($body, $pngSig, 8) === 0);

if ($ok) { echo $body; exit; }

// fallback: 1x1 transparent PNG so Mapbox never throws "could not be decoded"
echo base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+9z6cAAAAASUVORK5CYII=');
