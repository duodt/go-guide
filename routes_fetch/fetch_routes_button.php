<?php

require_once __DIR__ . '/../includes/config.php';

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');       // always return JSON

// ---- DB CONNECT ----
$db = goguide_db();
if ($db->connect_error) {
    echo json_encode(['error' => 'DB connect failed']);
    exit;
}

// ---- SESSION / USER ----
$user_token = $_COOKIE['tkn'] ?? '';
$user_logged_in = 0;
if ($user_token !== '') {
    // minimal safe lookup
    $stmt = $db->prepare("SELECT user_id FROM session_tokens WHERE session_token = ?");
    $stmt->bind_param("s", $user_token);
    if ($stmt->execute()) {
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $user_logged_in = (int)$row['user_id'];
        }
    }
    $stmt->close();
}

// ---- INPUTS ----
$filter     = $_GET['filter'] ?? 'all';
$distance   = $_GET['distance'] ?? null;   // unused in this endpoint as written
$difficulty = $_GET['difficulty'] ?? null; // unused here
$location   = $_GET['location'] ?? null;   // unused here
$length     = $_GET['length'] ?? null;     // unused here
$elevation  = $_GET['elevation'] ?? null;  // unused here

$lat = (isset($_GET['lat']) && is_numeric($_GET['lat'])) ? (float)$_GET['lat'] : null;
$lng = (isset($_GET['lng']) && is_numeric($_GET['lng'])) ? (float)$_GET['lng'] : null;
$hasLocation = ($lat !== null && $lng !== null);

// ---- QUERY BUILD ----
try {

    if ($filter === 'my') {
        // User's own routes
        $uid = (int)$user_logged_in;
        $sql = "
            SELECT *
            FROM routes
            WHERE created_by = {$uid}
        ";
    } else {
    // Haversine in MILES; every RADIANS() has ONE argument only.
    $distanceExpr = $hasLocation
        ? "(3959 * ACOS(LEAST(1, GREATEST(-1,
              COS(RADIANS($lat)) * COS(RADIANS(r.startLat)) * COS(RADIANS(r.startLng) - RADIANS($lng)) +
              SIN(RADIANS($lat)) * SIN(RADIANS(r.startLat))
           ))))"
        : "NULL";

    $uid = (int)$user_logged_in;

    $sql = "
        SELECT
            ml.location_name,
            r.*,
            $distanceExpr AS distance_miles
        FROM routes r
        LEFT JOIN locations l         ON l.id  = r.location_id
        LEFT JOIN master_locations ml ON ml.id = l.master_location_id
        WHERE (r.enabled = 1 OR r.created_by = $uid)
    ";

    /* Category/suitability filters */
    if ($filter === 'iconic') {
        $sql .= " AND r.categories LIKE '%Gems%'";
    } elseif ($filter === 'dog_friendly') {
        $sql .= " AND r.suitability LIKE '%Dog%'";
    } elseif ($filter === 'peaks') {
        $sql .= " AND r.categories LIKE '%Iconic%'";
    } elseif ($filter === 'family_friendly') {
        $sql .= " AND r.suitability LIKE '%Child%'";
    }

    /* Proximity filter (only if lat/lng present) */
    if ($filter === 'nearby' && $hasLocation) {
        $sql .= " HAVING distance_miles <= 20 ORDER BY distance_miles ASC";
    } else {
        $sql .= " ORDER BY r.rating DESC";
    }
}


    $result = $db->query($sql);
    if (!$result) {
        echo json_encode(['error' => $db->error]);
        exit;
    }

    $routes = [];
    while ($row = $result->fetch_assoc()) {
        $routes[] = $row;
    }

    echo json_encode($routes);
    exit;

} catch (Throwable $e) {
    echo json_encode(['error' => $e->getMessage()]);
    exit;
}
