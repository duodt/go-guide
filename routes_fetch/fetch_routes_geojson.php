<?php
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/db.php";

/**
 * Returns:
 * { geojson: FeatureCollection, total: number, items: [] }
 *
 * Supports:
 * - bbox: minLat,maxLat,minLng,maxLng (required)
 * - centerLat, centerLng + radiusMi (optional)
 * - q (optional): name contains
 * - difficulty, routeType, minRating, lengthMin, lengthMax (optional)
 */

function getf($k, $default=null) {
  return isset($_GET[$k]) ? trim($_GET[$k]) : $default;
}
$activities  = getf("activities", "");
$attractions = getf("attractions", "");
$suitability = getf("suitability", "");
$minLat = getf("minLat");
$maxLat = getf("maxLat");
$minLng = getf("minLng");
$maxLng = getf("maxLng");
$wainwright = getf("wainwright", "");

if ($minLat === null || $maxLat === null || $minLng === null || $maxLng === null) {
  http_response_code(400);
  echo json_encode(["error" => "Missing bbox params"]);
  exit;
}

$centerLat = getf("centerLat");
$centerLng = getf("centerLng");
$radiusMi  = getf("radiusMi");

$q         = getf("q", "");
$difficulty= getf("difficulty", "");
$routeType = getf("routeType", "");
$minRating = getf("minRating", "");
$lengthMin = getf("lengthMin", "");
$lengthMax = getf("lengthMax", "");

/* Base constraints */
$where = [];
$params = [];
$types = "";

$where[] = "r.enabled = 1";
$where[] = "(r.deleted IS NULL OR r.deleted = 0)";
$where[] = "(r.user_created IS NULL OR r.user_created = 0)";
$where[] = "r.startLat IS NOT NULL AND r.startLng IS NOT NULL AND r.startLat <> '' AND r.startLng <> ''";

/* bbox (CAST because varchar columns) */
$where[] = "CAST(r.startLat AS DECIMAL(10,7)) BETWEEN ? AND ?";
$types .= "dd";
$params[] = (float)$minLat;
$params[] = (float)$maxLat;

$where[] = "CAST(r.startLng AS DECIMAL(10,7)) BETWEEN ? AND ?";
$types .= "dd";
$params[] = (float)$minLng;
$params[] = (float)$maxLng;

/* Search by name */
if ($q !== "" && mb_strlen($q) >= 2) {
  $where[] = "r.name LIKE ?";
  $types .= "s";
  $params[] = "%" . $q . "%";
}

/* Filters */
if ($difficulty !== "") {
  $where[] = "r.difficulty = ?";
  $types .= "s";
  $params[] = $difficulty;
}

if ($routeType !== "") {
  $where[] = "r.routeType = ?";
  $types .= "s";
  $params[] = $routeType;
}

if ($minRating !== "") {
  $where[] = "CAST(r.rating AS DECIMAL(3,2)) >= ?";
  $types .= "d";
  $params[] = (float)$minRating;
}

if ($lengthMin !== "") {
  $where[] = "CAST(r.distance AS DECIMAL(10,2)) >= ?";
  $types .= "d";
  $params[] = (float)$lengthMin;
}
if ($lengthMax !== "") {
  $where[] = "CAST(r.distance AS DECIMAL(10,2)) <= ?";
  $types .= "d";
  $params[] = (float)$lengthMax;
}
if ($activities !== "" && $activities !== "Any") {
  $where[] = "FIND_IN_SET(?, r.activities)";
  $types .= "s";
  $params[] = $activities;
}

if ($attractions !== "") {
  $where[] = "FIND_IN_SET(?, r.attractions)";
  $types .= "s";
  $params[] = $attractions;
}

if ($suitability !== "") {
  $where[] = "FIND_IN_SET(?, r.suitability)";
  $types .= "s";
  $params[] = $suitability;
}
if ($wainwright !== "") {
  $where[] = "FIND_IN_SET(?, r.peaks)";
  $types .= "s";
  $params[] = $wainwright;
}

/**
 * Radius filter (optional) around map center.
 * Uses Haversine in SQL.
 */
$distanceSql = null;
if ($radiusMi !== null && $centerLat !== null && $centerLng !== null && $radiusMi !== "") {
  $distanceSql = "
    (3959
      * ACOS(
          COS(RADIANS(?)) * COS(RADIANS(CAST(r.startLat AS DECIMAL(10,7))))
          * COS(RADIANS(CAST(r.startLng AS DECIMAL(10,7))) - RADIANS(?))
          + SIN(RADIANS(?)) * SIN(RADIANS(CAST(r.startLat AS DECIMAL(10,7))))
        )
    )
  ";
  $where[] = "$distanceSql <= ?";
  $types .= "dddd";
  $params[] = (float)$centerLat;
  $params[] = (float)$centerLng;
  $params[] = (float)$centerLat;
  $params[] = (float)$radiusMi;
}

$whereSql = implode(" AND ", $where);

/* Total count */
$countSql = "SELECT COUNT(*) AS cnt FROM routes r WHERE $whereSql";
$stmt = $db->prepare($countSql);
if (!$stmt) {
  http_response_code(500);
  echo json_encode(["error" => "Prepare failed (count)"]);
  exit;
}
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();
$total = 0;
if ($row = $res->fetch_assoc()) $total = (int)$row["cnt"];
$stmt->close();

/* Items + GeoJSON features */
$limitMap = 500;
$limitItems = 400; // more list items for full-screen list

$orderItems = "ORDER BY CAST(r.rating AS DECIMAL(3,2)) DESC";
$selectDistance = "NULL AS dist_mi";
$distanceTypes = "";
$distanceParams = [];

if ($centerLat !== null && $centerLng !== null && $centerLat !== "" && $centerLng !== "") {
  $selectDistance = ($distanceSql ? "$distanceSql AS dist_mi" : "
    (3959 * ACOS(
      COS(RADIANS(?)) * COS(RADIANS(CAST(r.startLat AS DECIMAL(10,7))))
      * COS(RADIANS(CAST(r.startLng AS DECIMAL(10,7))) - RADIANS(?))
      + SIN(RADIANS(?)) * SIN(RADIANS(CAST(r.startLat AS DECIMAL(10,7))))
    )) AS dist_mi
  ");
  $orderItems = "ORDER BY dist_mi ASC";
  $distanceTypes = "ddd";
  $distanceParams = [(float)$centerLat, (float)$centerLng, (float)$centerLat];
}

$itemSql = "
  SELECT
    r.id, r.name, r.preview_image, r.difficulty, r.distance, r.rating, r.region, r.google_elevation_gain,
    $selectDistance
  FROM routes r
  WHERE $whereSql
  $orderItems
  LIMIT $limitItems
";

$itemTypes = $distanceTypes . $types;
$itemParams = array_merge($distanceParams, $params);

$stmt = $db->prepare($itemSql);
if (!$stmt) {
  http_response_code(500);
  echo json_encode(["error" => "Prepare failed (items)"]);
  exit;
}
$stmt->bind_param($itemTypes, ...$itemParams);
$stmt->execute();
$itemRes = $stmt->get_result();

$items = [];
while ($r = $itemRes->fetch_assoc()) {
  $items[] = [
    "id" => (int)$r["id"],
    "name" => $r["name"],
    "preview_image" => $r["preview_image"],
    "difficulty" => $r["difficulty"],
    "distance" => $r["distance"],
    "rating" => $r["rating"],
    "region" => $r["region"],
      "google_elevation_gain" => $r["google_elevation_gain"],
  ];
}
$stmt->close();

/* Map points (lightweight) */
$mapSql = "
  SELECT
    r.id, r.name,
    CAST(r.startLat AS DECIMAL(10,7)) AS lat,
    CAST(r.startLng AS DECIMAL(10,7)) AS lng,
    r.preview_image, r.difficulty, r.distance, r.rating, r.region
  FROM routes r
  WHERE $whereSql
  LIMIT $limitMap
";

$stmt = $db->prepare($mapSql);
if (!$stmt) {
  http_response_code(500);
  echo json_encode(["error" => "Prepare failed (map)"]);
  exit;
}
$stmt->bind_param($types, ...$params);
$stmt->execute();
$mapRes = $stmt->get_result();

$features = [];
while ($r = $mapRes->fetch_assoc()) {
  $lat = (float)$r["lat"];
  $lng = (float)$r["lng"];
  $features[] = [
    "type" => "Feature",
    "geometry" => [
      "type" => "Point",
      "coordinates" => [$lng, $lat]
    ],
    "properties" => [
      "id" => (int)$r["id"],
      "name" => $r["name"],
      "preview_image" => $r["preview_image"],
      "difficulty" => $r["difficulty"],
      "distance" => $r["distance"],
      "rating" => $r["rating"],
      "region" => $r["region"],
        "google_elevation_gain" => $row["google_elevation_gain"],
    ]
  ];
}
$stmt->close();

echo json_encode([
  "total" => $total,
  "items" => $items,
  "geojson" => [
    "type" => "FeatureCollection",
    "features" => $features
  ]
]);
