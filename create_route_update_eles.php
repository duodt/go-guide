<?php 
require_once __DIR__ . '/includes/config.php';

ob_start();
// Connect to DB
$db = goguide_db();
if ($db->connect_error) {
    die("Unable to connect to database: " . $db->connect_error);
}
header("Content-Type: application/json");

$GOOGLE_API_KEY = 'AIzaSyCLkExdhaTEMdWhHBFmncyxxTaUlOQj3xE';
$CHUNK_SIZE = 200;


$ID = $_GET['ID'] ?? null;
if (!$ID) {
    echo json_encode(["error" => "Missing route ID"]);
    exit;
}

session_start();

// Store total rows for this route
if (!isset($_SESSION['total_rows'])) {
    $countStmt = $db->prepare("SELECT COUNT(*) FROM tracks WHERE route_id = ?");
    $countStmt->bind_param("s", $ID);
    $countStmt->execute();
    $countStmt->bind_result($totalCount);
    $countStmt->fetch();
    $countStmt->close();
    $_SESSION['total_rows'] = $totalCount;
}
$totalRows = $_SESSION['total_rows'] ?? 0;

// Set or reuse run ID
if (!isset($_SESSION['ele_update_run'])) {
    $_SESSION['ele_update_run'] = bin2hex(random_bytes(8));
}
$RUN_ID = $_SESSION['ele_update_run'];

// Fetch unprocessed rows for this run
$stmt = $db->prepare("
  SELECT fileId, ROUND(lat,6) AS lat, ROUND(lon,6) AS lon
  FROM tracks
  WHERE route_id = ? AND (ele_updated_run IS NULL OR ele_updated_run != ?)
  LIMIT ?
");
$stmt->bind_param("ssi", $ID, $RUN_ID, $CHUNK_SIZE);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    unset($_SESSION['ele_update_run']);
    unset($_SESSION['total_rows']);
    echo json_encode(["done" => true, "total" => $totalRows]);
    exit;
}

$locations = [];
$fileMap = [];

while ($row = $result->fetch_assoc()) {
    $locations[] = $row['lat'] . ',' . $row['lon'];
    $fileMap[] = $row['fileId'];
}
$stmt->close();

// Fetch elevations from Google
$locationsParam = implode('|', $locations);
$url = "https://maps.googleapis.com/maps/api/elevation/json?locations=" . urlencode($locationsParam) . "&key=" . $GOOGLE_API_KEY;

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
]);
$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);
if (!isset($data['results']) || $data['status'] !== 'OK') {
    echo json_encode(["error" => "Google API error: " . ($data['status'] ?? 'Unknown')]);
    exit;
}

// Update database with elevations
$updated = 0;
$updateStmt = $db->prepare("UPDATE tracks SET ele = ?, ele_updated_run = ? WHERE fileId = ?");
foreach ($data['results'] as $i => $res) {
    if (!isset($fileMap[$i])) continue;

    $ele = round($res['elevation'], 2);
    $fileId = $fileMap[$i];

    $updateStmt->bind_param("dss", $ele, $RUN_ID, $fileId);
    if ($updateStmt->execute()) $updated++;
}
$updateStmt->close();

// Return result
echo json_encode([
    "updated" => $updated,
    "done" => false,
    "total" => $totalRows
]);

header("location:route.php?ID=$ID");