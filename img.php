<?php
$src = $_GET['src'] ?? '';
$w   = (int)($_GET['w'] ?? 400);
if (!$src) exit;

// Convert full URL → local path
if (str_starts_with($src, 'http')) {
  $parsed = parse_url($src);
  $src = $parsed['path'] ?? '';
}

// Security: prevent traversal
$src = str_replace(['..', '\\'], '', $src);

// Base directory (site root)
$base = $_SERVER['DOCUMENT_ROOT'];

$path = realpath($base . $src);
if (!$path || !file_exists($path)) exit;

$info = getimagesize($path);
if (!$info) exit;

[$ow, $oh, $type] = $info;
$ratio = $oh / $ow;
$h = (int)($w * $ratio);

// Cache
$cacheDir = __DIR__ . '/cache/';
@mkdir($cacheDir, 0755, true);
$cacheFile = $cacheDir . md5($path.$w) . '.jpg';

if (file_exists($cacheFile)) {
  header("Content-Type: image/jpeg");
  readfile($cacheFile);
  exit;
}

// Load image
switch ($type) {
  case IMAGETYPE_JPEG: $img = imagecreatefromjpeg($path); break;
  case IMAGETYPE_PNG:  $img = imagecreatefrompng($path); break;
  default: exit;
}

$dst = imagecreatetruecolor($w, $h);
imagecopyresampled($dst, $img, 0,0,0,0, $w,$h, $ow,$oh);
imagejpeg($dst, $cacheFile, 82);

header("Content-Type: image/jpeg");
readfile($cacheFile);
