<?php
// routes_fetch/fetch_routes_by_button.php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/config.php';

if ($db->connect_error) { http_response_code(500); die("DB connect error: " . $db->connect_error); }

/* ---------- Inputs ---------- */
$filter       = $_GET['filter'] ?? 'all_routes';           // all_routes | my | nearby | peaks | iconic | dog_friendly | family_friendly
$sort         = $_GET['sort'] ?? 'top_rated';              // closest | top_rated | newly_added …
$lengthMin    = isset($_GET['lengthMin']) ? (float)$_GET['lengthMin'] : 0;
$lengthMax    = isset($_GET['lengthMax']) ? (float)$_GET['lengthMax'] : 60;
$elevationMax = isset($_GET['elevationMax']) ? (float)$_GET['elevationMax'] : 5000;
$maxDistance  = isset($_GET['maxDistance']) ? (float)$_GET['maxDistance'] : null;

$activity     = trim($_GET['activity'] ?? '');             // matched against CSV column `activities`
$difficulty   = trim($_GET['difficulty'] ?? '');           // Easy | Moderate | Hard
$routeType    = trim($_GET['route_type'] ?? '');           // Circular | Out and Back | Point to Point
$minRating    = isset($_GET['minRating']) ? (float)$_GET['minRating'] : null;

$peakName     = trim($_GET['peak'] ?? '');                 // Wainwright name (matched against CSV `peaks`)
$suitability  = isset($_GET['suitability']) ? (array)$_GET['suitability'] : [];   // CSV `suitability`
$attractions  = isset($_GET['attractions']) ? (array)$_GET['attractions'] : [];   // CSV `attractions`

$userId       = (isset($_GET['user_id']) && is_numeric($_GET['user_id'])) ? (int)$_GET['user_id'] : null;

$lat = (isset($_GET['lat']) && is_numeric($_GET['lat'])) ? (float)$_GET['lat'] : null;
$lng = (isset($_GET['lng']) && is_numeric($_GET['lng'])) ? (float)$_GET['lng'] : null;
$haveLocation = ($lat !== null && $lng !== null);

/* ---------- SELECT (include distance only if needed) ---------- */
$select = "SELECT ml.location_name, r.*";
$needDistance = $haveLocation && (
  $sort === 'closest' ||
  $filter === 'nearby' ||
  ($maxDistance !== null && $maxDistance < 9999)
);

if ($needDistance) {
  // distance in miles; note: startLat/startLng are VARCHAR → CAST to DECIMAL
  $select .= ",
    (3959 * ACOS(
      COS(RADIANS($lat)) * COS(RADIANS(CAST(r.startLat AS DECIMAL(10,6)))) *
      COS(RADIANS(CAST(r.startLng AS DECIMAL(10,6))) - RADIANS($lng)) +
      SIN(RADIANS($lat)) * SIN(RADIANS(CAST(r.startLat AS DECIMAL(10,6))))
    )) AS distance_miles";
}

$sql = "$select
FROM routes r
LEFT JOIN master_locations ml ON ml.id = r.location_id
WHERE r.enabled = 1
";

/* ---------- WHEREs ---------- */
$wheres = [];

/* Public vs My Routes */
if ($userId === null) {
  // Hide user-created routes in public lists
  $wheres[] = "(r.user_created IS NULL OR r.user_created = 0 OR r.user_created = '')";
} else {
  $wheres[] = "CAST(r.user_created AS UNSIGNED) = {$userId}";
}

/* Numeric filters (cast string columns) */
$wheres[] = "(CAST(r.distance AS DECIMAL(10,2)) BETWEEN {$lengthMin} AND {$lengthMax})";
$wheres[] = "(CAST(r.google_elevation_gain AS DECIMAL(10,2)) <= {$elevationMax})";

/* Difficulty (exact) */
if ($difficulty !== '') {
  $safe = $db->real_escape_string($difficulty);
  $wheres[] = "r.difficulty = '{$safe}'";
}

/* Route type (exact; column is routeType) */
if ($routeType !== '') {
  $safe = $db->real_escape_string($routeType);
  $wheres[] = "r.routeType = '{$safe}'";
}

/* Activity (in CSV `activities`) */
if ($activity !== '') {
  $safe = $db->real_escape_string($activity);
  $wheres[] = "FIND_IN_SET('{$safe}', r.activities)";
}

/* Min rating (cast rating VARCHAR→DECIMAL) */
if ($minRating !== null && $minRating > 0) {
  $wheres[] = "(CAST(r.rating AS DECIMAL(3,2)) >= {$minRating})";
}

/* Suitability CSV (each requested value must be present) */
foreach ($suitability as $s) {
  $safe = $db->real_escape_string($s);
  $wheres[] = "FIND_IN_SET('{$safe}', r.suitability)";
}

/* Attractions CSV */
foreach ($attractions as $a) {
  $safe = $db->real_escape_string($a);
  $wheres[] = "FIND_IN_SET('{$safe}', r.attractions)";
}

/* Peak / Wainwrights (CSV `peaks`) */
if ($peakName !== '') {
  $safe = $db->real_escape_string($peakName);
  $wheres[] = "FIND_IN_SET('{$safe}', r.peaks)";
}

/* Top chips → to schema */
switch ($filter) {
  case 'nearby':
    // filtered later via HAVING + ORDER + LIMIT (closest 12)
    break;

  case 'peaks': // “Iconic Peaks” chip
    $wheres[] = "FIND_IN_SET('Iconic Peaks', r.categories)";
    break;

  case 'iconic': // “Hidden Gems” chip
    $wheres[] = "FIND_IN_SET('Lesser Known Hidden Gems', r.categories)";
    break;

  case 'dog_friendly':
    $wheres[] = "FIND_IN_SET('Dog Friendly', r.suitability)";
    break;

  case 'family_friendly':
    $wheres[] = "FIND_IN_SET('Family Friendly', r.suitability)";
    break;

  case 'my':
  case 'all_routes':
  default:
    // nothing extra
    break;
}

if (!empty($wheres)) {
  $sql .= " AND " . implode(" AND ", $wheres);
}

/* ---------- HAVING (distance alias) ---------- */
$having = [];
if ($needDistance && $maxDistance !== null && $maxDistance < 9999) {
  $having[] = "distance_miles <= " . (float)$maxDistance;
}
if (!empty($having)) {
  $sql .= " HAVING " . implode(" AND ", $having);
}

/* ---------- ORDER / LIMIT ---------- */
if (($sort === 'closest' || $filter === 'nearby') && $needDistance) {
  $sql .= " ORDER BY distance_miles ASC, r.id ASC";
} elseif ($sort === 'newly_added') {
  $sql .= " ORDER BY r.activityTime DESC, r.id DESC";
} else { // top_rated or default
  $sql .= " ORDER BY CAST(r.rating AS DECIMAL(3,2)) DESC, r.id ASC";
}

/* Nearby must return only the closest 12 */
if ($filter === 'nearby' && $needDistance) {
  $sql .= " LIMIT 12";
}

/* ---------- Run ---------- */
if (isset($_GET['debug'])) {
  header('Content-Type: text/plain; charset=utf-8');
  echo $sql;
  exit;
}

$result = $db->query($sql);
if (!$result) {
  http_response_code(500);
  echo json_encode(["error" => $db->error, "sql" => $sql]);
  exit;
}

$routes = [];
while ($row = $result->fetch_assoc()) {
  $routes[] = $row;
}

echo json_encode($routes);
