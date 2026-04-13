<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/config.php';

if ($db->connect_error) { http_response_code(500); die("DB connect error: " . $db->connect_error); }

/* ---------- Inputs ---------- */
$locationId = isset($_GET['location_id']) ? trim($_GET['location_id']) : null;
$sort       = $_GET['sort'] ?? 'top_rated';

$lat = (isset($_GET['lat']) && is_numeric($_GET['lat'])) ? (float)$_GET['lat'] : null;
$lng = (isset($_GET['lng']) && is_numeric($_GET['lng'])) ? (float)$_GET['lng'] : null;
$haveLocation = ($lat !== null && $lng !== null);


/* ---------- SELECT + DISTANCE ---------- */
$select = "
    SELECT 
        ml.location_name,
        r.*
";

$needDistance = $haveLocation && ($sort === 'closest');

if ($needDistance) {
    $select .= ",
        (3959 * ACOS(
            COS(RADIANS($lat)) * COS(RADIANS(CAST(r.startLat AS DECIMAL(10,6)))) *
            COS(RADIANS(CAST(r.startLng AS DECIMAL(10,6))) - RADIANS($lng)) +
            SIN(RADIANS($lat)) * SIN(RADIANS(CAST(r.startLat AS DECIMAL(10,6))))
        )) AS distance_miles
    ";
}


/* ---------- MAIN QUERY ---------- */
$sql = "$select
FROM routes r
LEFT JOIN master_locations ml ON ml.id = r.location_id
WHERE r.enabled = 1
";


/* ---------- FILTER BY MASTER LOCATION ---------- */
if ($locationId && $locationId !== "all") {
    // location_id is VARCHAR → must be quoted
    $safeLoc = $db->real_escape_string($locationId);
    $sql .= " AND r.location_id = '$safeLoc' ";
}


/* ---------- ORDERING ---------- */
if ($sort === 'closest' && $needDistance) {
    $sql .= " ORDER BY distance_miles ASC, r.id ASC";

} elseif ($sort === 'newly_added') {
    $sql .= " ORDER BY r.activityTime DESC, r.id DESC";

} else {
    $sql .= " ORDER BY CAST(r.rating AS DECIMAL(3,2)) DESC, r.id ASC";
}


/* ---------- DEBUG ---------- */
if (isset($_GET['debug'])) {
    header("Content-Type: text/plain");
    echo $sql;
    exit;
}


/* ---------- RUN ---------- */
$result = $db->query($sql);

if (!$result) {
    echo json_encode([
        "error" => $db->error,
        "sql"   => $sql
    ]);
    exit;
}

$routes = [];
while ($row = $result->fetch_assoc()) {
    $routes[] = $row;
}

echo json_encode($routes);
