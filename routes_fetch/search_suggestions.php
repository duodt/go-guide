<?php
require_once 'db.php'; // must define $db (mysqli)
header('Content-Type: application/json');

$q = trim($_GET['q'] ?? '');

if (strlen($q) < 2) {
    echo json_encode([]);
    exit;
}

$qLike = "%" . $q . "%";

/* ===================== */
/* ROUTE NAME SEARCH     */
/* ===================== */

$stmt1 = $db->prepare("
    SELECT 
        r.id,
        r.name,
        COALESCE(m.location_name, '') AS region,
        'route' AS type
    FROM routes r
    LEFT JOIN master_locations m 
        ON r.location_id = m.id
    WHERE r.enabled = 1
      AND (r.deleted IS NULL OR r.deleted = 0)
      AND r.name LIKE ?
    ORDER BY r.name ASC
    LIMIT 5
");

$stmt1->bind_param("s", $qLike);
$stmt1->execute();
$result1 = $stmt1->get_result();
$routes = $result1->fetch_all(MYSQLI_ASSOC);
$stmt1->close();

/* ===================== */
/* MASTER LOCATIONS SEARCH */
/* ===================== */

$stmt2 = $db->prepare("
    SELECT 
        m.id,
        m.location_name AS name,
        m.location_name AS region,
        'location' AS type
    FROM master_locations m
    WHERE m.enabled = 1
      AND m.location_name LIKE ?
    ORDER BY m.location_name ASC
    LIMIT 5
");

$stmt2->bind_param("s", $qLike);
$stmt2->execute();
$result2 = $stmt2->get_result();
$locations = $result2->fetch_all(MYSQLI_ASSOC);
$stmt2->close();

/* ===================== */
/* MERGE + RETURN        */
/* ===================== */

echo json_encode(array_merge($routes, $locations));
