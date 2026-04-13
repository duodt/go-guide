<?php
$src = $_GET['src'] ?? '';
$size = 50;

// Validate URL
if (!filter_var($src, FILTER_VALIDATE_URL)) {
  http_response_code(400);
  exit('Invalid or missing image URL');
}

// Download image
$imgData = @file_get_contents($src);
if (!$imgData) {
  http_response_code(404);
  exit('Could not fetch image');
}

$img = @imagecreatefromstring($imgData);
if (!$img) {
  http_response_code(415);
  exit('Unsupported image format');
}

// Resize
$thumb = imagescale($img, $size, $size);

// Output
header('Content-Type: image/jpeg');
imagejpeg($thumb, null, 70);

imagedestroy($img);
imagedestroy($thumb);
