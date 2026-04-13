<?php
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/db.php";

/**
 * Simple fallback: pick a sensible default route coordinate.
 * (If you want nearest-to-user fallback, pass ?lat=..&lng=.. and I’ll adjust this.)
 */
$sql = "
  SELECT
    CAST(startLat AS DECIMAL(10,7)) AS lat,
    CAST(startLng AS DECIMAL(10,7)) AS lng
  FROM routes
  WHERE enabled = 1
    AND (deleted IS NULL OR deleted = 0)
    AND (user_created IS NULL OR user_created = 0)
    AND startLat IS NOT NULL AND startLng IS NOT NULL AND startLat <> '' AND startLng <> ''
  ORDER BY id DESC
  LIMIT 1
";

$res = $db->query($sql);
if ($res && $row = $res->fetch_assoc()) {
  echo json_encode(["lat" => (float)$row["lat"], "lng" => (float)$row["lng"]]);
  exit;
}

echo json_encode(["lat" => 53.80, "lng" => -1.75]);
