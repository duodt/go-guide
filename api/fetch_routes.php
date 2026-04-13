<?php

require_once __DIR__ . '/../includes/config.php';

// 1. Clean output buffer
ob_start();
ini_set('memory_limit', '1024M'); // 1GB
// 2. Prevent HTML/PHP warnings corrupting JSON
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_error.log');

// 3. Set correct content type
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");



// Database connection
$db = goguide_db();
if ($db->connect_error) {
    die(json_encode(['error' => 'Database connection failed']));
}


// Input parameters
$lat = $_GET['lat'];
$lng = $_GET['lng'];

if (!is_numeric($lat) || !is_numeric($lng)) {
    echo json_encode(['error' => 'Invalid latitude or longitude']);
    exit;
}

$distance_calc = "IFNULL((6371 * acos(
    cos(radians($lat)) * cos(radians(CAST(r.startLat AS DECIMAL(10,7)))) *
    cos(radians(CAST(r.startLng AS DECIMAL(10,7))) - radians($lng)) +
    sin(radians($lat)) * sin(radians(CAST(r.startLat AS DECIMAL(10,7))))
)), 99999)";



$offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
$mapOnly = isset($_GET['mapOnly']) && $_GET['mapOnly'] === 'true';



// Filters from GET
$sort = $_GET['sort'] ?? 'top_rated';
$difficulty = $_GET['difficulty'] ?? '';
$routeType = $_GET['routeType'] ?? '';
$suitability = $_GET['suitability'] ?? '';
$activity = $_GET['activity'] ?? '';
$attractions = $_GET['attractions'] ?? '';
$minRating = isset($_GET['starRating']) ? floatval($_GET['starRating']) : 0;
$maxDistance = isset($_GET['maxDistance']) ? floatval($_GET['maxDistance']) : 9999;
$minRouteLength = isset($_GET['minRouteLength']) ? floatval($_GET['minRouteLength']) : 0;
$maxRouteLength = isset($_GET['maxRouteLength']) ? floatval($_GET['maxRouteLength']) : 9999;
$minElevation = isset($_GET['minElevation']) ? intval($_GET['minElevation']) : 0;
$maxElevation = isset($_GET['maxElevation']) ? intval($_GET['maxElevation']) : 9999;
$peaksFilter = isset($_GET['peaksFilter']) && $_GET['peaksFilter'] === 'true';
$categoriesFilter = $_GET['categoriesFilter'] ?? '';
$search = $_GET['search'] ?? '';
$peakRoute = $_GET['peakRoute'] ?? '';










// Base SQL
$sql_base = "FROM routes r
             JOIN master_locations ml ON r.location_id = ml.id
             WHERE r.enabled = 1";


// Add the route length filter to the SQL query
if ($minRouteLength && $maxRouteLength) {
    $sql_base .= " AND CAST(r.distance AS DECIMAL(10,2)) BETWEEN $minRouteLength AND $maxRouteLength";
}

// Filters Logic
if ($search) {
    $sql_base .= " AND r.name LIKE '%" . $db->real_escape_string($search) . "%'";
}
if ($difficulty) {
    $sql_base .= " AND r.difficulty = '" . $db->real_escape_string($difficulty) . "'";
}
if ($routeType) {
    $sql_base .= " AND r.routeType = '" . $db->real_escape_string($routeType) . "'";
}
if ($activity) {
    $sql_base .= " AND r.activities REGEXP '[[:<:]]" . $db->real_escape_string($activity) . "[[:>:]]'";
}


if ($suitability) {
    foreach (explode(',', $suitability) as $suit) {
        $sql_base .= " AND FIND_IN_SET('" . $db->real_escape_string(trim($suit)) . "', r.suitability)";
    }
}
if ($attractions) {
    foreach (explode(',', $attractions) as $attr) {
        $sql_base .= " AND FIND_IN_SET('" . $db->real_escape_string(trim($attr)) . "', r.attractions)";
    }
}
if ($peaksFilter) {
    $sql_base .= " AND r.categories LIKE '%Iconic Peaks%'";
}
if ($categoriesFilter) {
    $sql_base .= " AND FIND_IN_SET('" . $db->real_escape_string($categoriesFilter) . "', r.categories)";
}

if (!empty($peakRoute)) {
    $sql_base .= " AND FIND_IN_SET('" . $db->real_escape_string($peakRoute) . "', r.peaks)";
}

// Star rating, length, elevation filters
$sql_base .= " AND CAST(r.rating AS DECIMAL(3,2)) >= $minRating";
$sql_base .= " AND CAST(r.distance AS DECIMAL(10,2)) BETWEEN 0 AND $maxRouteLength";
$sql_base .= " AND r.elevation_gain BETWEEN 0 AND $maxElevation";

// Total Count Query
$totalCountQuery = "SELECT COUNT(*) AS total
                    FROM (SELECT r.id, $distance_calc AS distanceAway $sql_base HAVING distanceAway <= $maxDistance) AS subquery";
$totalCountResult = $db->query($totalCountQuery);
$totalCount = ($totalCountResult && $row = $totalCountResult->fetch_assoc()) ? intval($row['total']) : 0;

// Sorting Logic
switch ($sort) {
    case 'top_rated':
        $order = "ORDER BY r.no_reviews DESC";
        break;
    case 'most_reviewed':
        $order = "ORDER BY r.no_reviews DESC";
        break;
    case 'closest':
        $order = "ORDER BY distanceAway ASC";
        break;
    case 'newly_added':
        $order = "ORDER BY r.activityTime DESC";
        break;
    default:
        $order = "ORDER BY CAST(r.rating AS DECIMAL(3,2)) DESC";
}

$query = "SELECT r.id, r.name, ml.location_name, r.startLat, r.startLng, r.difficulty, r.distance,
          r.rating, r.routeType, r.activities, r.preview_image, r.elevation_gain,
          $distance_calc AS distanceAway
          $sql_base
          HAVING distanceAway <= $maxDistance
          $order";





$mapOnly = isset($_GET['mapOnly']) && $_GET['mapOnly'] === 'true';
if ($mapOnly) {
    $limit = 9999;
    $offset = 0;

    // Rebuild query specifically for mapOnly using subquery + WHERE
    $query = "SELECT * FROM (
        SELECT r.id, r.name, ml.location_name, r.startLat, r.startLng, r.difficulty, r.distance,
               r.rating, r.routeType, r.activities, r.preview_image, r.elevation_gain,
               $distance_calc AS distanceAway
               $sql_base
    ) AS subquery
    WHERE distanceAway <= $maxDistance
    $order
    LIMIT $limit OFFSET $offset";
}

$result = $db->query($query);




// Fetch Results
$routes = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
       $route_id = intval($row['id']);

$routes[] = [
    'id' => $route_id,
    'name' => $row['name'],
    'location_name' => $row['location_name'],
    'startLat' => floatval($row['startLat']),
    'startLng' => floatval($row['startLng']),
    'difficulty' => $row['difficulty'],
    'distance' => floatval($row['distance']),
    'rating' => floatval($row['rating']),
    'routeType' => $row['routeType'],
    'activity' => $row['activities'],
    'preview_image' => $row['preview_image'],
    'elevation_gain' => intval($row['elevation_gain']),
    'distanceAway' => round($row['distanceAway'], 2),
   // 'track' => $allTracks[$route_id] ?? [] // ✅ attached here
];

    }
}
ob_end_clean();

// Output JSON
echo json_encode([
    'totalCount' => $totalCount,
    'routes' => $routes,
]);
// Debugging: Check distance calculations and filter behavior
file_put_contents('debug_routes.txt', print_r($routes, true), FILE_APPEND);
file_put_contents('debug_sql_query.txt', $query . "\n", FILE_APPEND);
