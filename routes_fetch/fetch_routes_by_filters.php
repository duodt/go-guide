<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/config.php';

if ($db->connect_error) {
    die(json_encode(["error" => "Database connection failed"]));
}

// Collect GET parameters
$sort         = $_GET['sort'] ?? 'top_rated';
$activity     = $_GET['activity'] ?? '';
$maxDist      = isset($_GET['maxDistance']) ? (int)$_GET['maxDistance'] : 9999; // proximity slider (miles)
$difficulty   = $_GET['difficulty'] ?? '';
$lengthMin    = $_GET['lengthMin'] ?? '';
$lengthMax    = $_GET['lengthMax'] ?? '';
$elevationMax = $_GET['elevationMax'] ?? '';
$suitability  = $_GET['suitability'] ?? [];
$attractions  = $_GET['attractions'] ?? [];
$peak         = $_GET['peak'] ?? '';
$routeType    = $_GET['route_type'] ?? '';
$minRating    = $_GET['minRating'] ?? '';
$categories   = $_GET['categories'] ?? [];

// Location for "closest"
$lat = (isset($_GET['lat']) && is_numeric($_GET['lat'])) ? (float)$_GET['lat'] : null;
$lng = (isset($_GET['lng']) && is_numeric($_GET['lng'])) ? (float)$_GET['lng'] : null;
$haveLocation = ($lat !== null && $lng !== null);

// ---- SELECT (add distance if needed) ----
$select = "SELECT r.id, r.*, ml.location_name";
$needDistance = $haveLocation && ($sort === 'closest' || ($maxDist > 0 && $maxDist < 9999));

if ($needDistance) {
    // distance in miles; clamp inner value with LEAST/GREATEST to avoid domain errors in ACOS
    $select .= ",
      (3959 * ACOS(
        LEAST(1, GREATEST(-1,
          COS(RADIANS($lat)) * COS(RADIANS(r.startLat)) *
          COS(RADIANS(r.startLng) - RADIANS($lng)) +
          SIN(RADIANS($lat)) * SIN(RADIANS(r.startLat))
        ))
      )) AS distance_miles";
}

// ---- FROM / WHERE (prepared for filters) ----
$sql = "$select
FROM routes r
LEFT JOIN master_locations ml ON ml.id = r.location_id
WHERE 1=1
AND r.enabled = 1
  AND (r.created_by IS NULL OR r.created_by = 0)";

$types  = '';
$values = [];

// Filters
if ($activity !== '') {
    $sql .= " AND r.activities LIKE ?";
    $types .= 's';
    $values[] = "%$activity%";
}

// IMPORTANT: maxDistance is *proximity*, not route length — do NOT filter r.distance with it.
// Route length filters:
if ($lengthMin !== '' && is_numeric($lengthMin)) {
    $sql .= " AND r.distance >= ?";
    $types .= 'd';
    $values[] = (float)$lengthMin;
}
if ($lengthMax !== '' && is_numeric($lengthMax)) {
    $sql .= " AND r.distance <= ?";
    $types .= 'd';
    $values[] = (float)$lengthMax;
}

if ($difficulty !== '') {
    $sql .= " AND r.difficulty = ?";
    $types .= 's';
    $values[] = $difficulty;
}

if ($elevationMax !== '' && is_numeric($elevationMax)) {
    $sql .= " AND r.elevation_gain <= ?";
    $types .= 'd';
    $values[] = (float)$elevationMax;
}

if ($peak !== '') {
    $sql .= " AND r.peaks LIKE ?";
    $types .= 's';
    $values[] = "%$peak%";
}

if ($routeType !== '') {
    $sql .= " AND r.routeType = ?";
    $types .= 's';
    $values[] = $routeType;
}

if ($minRating !== '' && is_numeric($minRating)) {
    $sql .= " AND r.rating >= ?";
    $types .= 'd';
    $values[] = (float)$minRating;
}

// Suitability (multi)
if (!empty($suitability)) {
    if (!is_array($suitability)) $suitability = [$suitability];
    foreach ($suitability as $suit) {
        $sql .= " AND r.suitability LIKE ?";
        $types .= 's';
        $values[] = "%$suit%";
    }
}

// Attractions (multi)
if (!empty($attractions)) {
    if (!is_array($attractions)) $attractions = [$attractions];
    foreach ($attractions as $attr) {
        $sql .= " AND r.attractions LIKE ?";
        $types .= 's';
        $values[] = "%$attr%";
    }
}

// Categories (optional future)
if (!empty($categories)) {
    if (!is_array($categories)) $categories = [$categories];
    foreach ($categories as $cat) {
        $sql .= " AND r.category_names LIKE ?";
        $types .= 's';
        $values[] = "%$cat%";
    }
}

$sql .= " AND r.enabled = 1";

// ---- HAVING (for proximity limit) ----
$having = '';
if ($needDistance && $maxDist > 0 && $maxDist < 9999) {
    // We can safely use a bound param with HAVING
    $having .= " HAVING distance_miles <= ?";
    $types .= 'd';
    $values[] = (float)$maxDist;
}
$sql .= $having;

// ---- ORDER BY ----
if ($sort === 'closest' && $needDistance) {
    $sql .= " ORDER BY distance_miles ASC, r.id ASC";
} elseif ($sort === 'newly_added') {
    $sql .= " ORDER BY r.id DESC";
} else { // top_rated default
    $sql .= " ORDER BY r.rating DESC, r.id DESC";
}

// ---- Prepare / Execute ----
$stmt = $db->prepare($sql);
if (!$stmt) {
    echo json_encode([
        "error"    => "SQL Prepare Failed",
        "sql"      => $sql,
        "db_error" => $db->error
    ]);
    exit;
}

if ($types !== '') {
    $stmt->bind_param($types, ...$values);
}

$stmt->execute();
$res = $stmt->get_result();

$out = [];
while ($row = $res->fetch_assoc()) {
    $out[] = $row;
}

echo json_encode($out);
