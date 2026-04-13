<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

function logToFile($message) {
    $logFile = __DIR__ . '/upload_log.txt';  // Change name/location if needed
    $timestamp = date('[Y-m-d H:i:s]');
    file_put_contents($logFile, "$timestamp $message\n", FILE_APPEND);
}


logToFile("🧪 Uploaded image count: " . count($_FILES['images']['name']));


ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/my_debug.log');

// DB config
require_once __DIR__ . '/includes/config.php';

if ($db->connect_error) {
    die("DB connection failed: " . $db->connect_error);
}

// Get user ID from session
$sessionToken = $_COOKIE['tkn'] ?? '';
$sessionTokenEsc = $db->real_escape_string($sessionToken);
$userRes = $db->query("SELECT user_id FROM session_tokens WHERE session_token = '$sessionTokenEsc'");
if (!$userRes || $userRes->num_rows === 0) {
    http_response_code(401);
    die("Not logged in.");
}
$userId = $userRes->fetch_assoc()['user_id'];

// Get POST data
$userToken = $db->real_escape_string($_POST['Token'] ?? '');
$name = $db->real_escape_string($_POST['route_name'] ?? '');
$description = $db->real_escape_string($_POST['route_description'] ?? '');
$difficulty = $db->real_escape_string($_POST['route_difficulty'] ?? '');
$rating = isset($_POST['user_rating']) && is_numeric($_POST['user_rating']) ? $_POST['user_rating'] : '';
$needs = $db->real_escape_string($_POST['gear_needed'] ?? '');
$comments = $db->real_escape_string($_POST['review_notes'] ?? '');
$suitability = $db->real_escape_string(isset($_POST['tags']) ? implode(', ', $_POST['tags']) : '');
$attractions = $db->real_escape_string(isset($_POST['features']) ? implode(', ', $_POST['features']) : '');
$activities = $db->real_escape_string(isset($_POST['activities']) ? implode(', ', $_POST['activities']) : '');
$noReviews = 1;

// Fetch stats
$stats = json_decode(@file_get_contents("https://app.local-tourist.co.uk/new/calculate_freewalk_stats.php?Token=" . urlencode($userToken)), true);
$distance = floatval($stats['distance_km'] ?? 0);
$elevation = floatval($stats['gain_m'] ?? 0);

// Determine routeType
$routeType = 'Point to Point';
$coordRes = $db->query("SELECT lat, lng FROM user_freewalk_tracking WHERE route_token = '$userToken' ORDER BY timestamp ASC");
$coords = [];
while ($row = $coordRes->fetch_assoc()) $coords[] = $row;

function haversine($lat1, $lon1, $lat2, $lon2) {
    $R = 6371000;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat/2)**2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2)**2;
    return $R * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

if (count($coords) > 1) {
    $start = $coords[0];
    $end = $coords[count($coords) - 1];
    $distBetween = haversine($start['lat'], $start['lng'], $end['lat'], $end['lng']);
    if ($distBetween < 150) $routeType = 'Circular';
    elseif ($distBetween < 500) $routeType = 'Out and Back';

    $mid = floor(count($coords) / 2);
    $halfA = array_slice($coords, 0, $mid);
    $halfB = array_reverse(array_slice($coords, -$mid));
    $matches = 0;
    for ($i = 0; $i < count($halfA); $i++) {
        $d = haversine($halfA[$i]['lat'], $halfA[$i]['lng'], $halfB[$i]['lat'], $halfB[$i]['lng']);
        if ($d < 20) $matches++;
    }
    if (($matches / count($halfA)) > 0.6) $routeType = 'Out and Back';
}

// ✅ Insert with all correct fields
$sql = "INSERT INTO routes (
    name, description, distance, elevation_gain, difficulty, rating,
    suitability, attractions, activities,
    user_token, created_by, user_comments, needs, no_reviews, routeType,
    enabled, user_created, google_elevation_gain
) VALUES (
    '$name', '$description', '$distance', '$elevation', '$difficulty', '$rating',
    '$suitability', '$attractions', '$activities',
    '$userToken', '$userId', '$comments', '$needs', '$noReviews', '$routeType',
    0, 1, '$elevation'
)";
if (!$db->query($sql)) {
    http_response_code(500);
    die("SQL insert error: " . $db->error);
}
$route_id = $db->insert_id;

// ✅ Insert track points
$pointsRes = $db->query("SELECT lat, lng, elevation FROM user_freewalk_tracking WHERE route_token = '$userToken' ORDER BY timestamp ASC");
$idx = 0;
while ($row = $pointsRes->fetch_assoc()) {
    $lat = floatval($row['lat']);
    $lon = floatval($row['lng']);
    $ele = is_numeric($row['elevation']) ? floatval($row['elevation']) : 'NULL';
    $eleSQL = is_numeric($ele) ? $ele : 'NULL';
    $db->query("INSERT INTO tracks (idx, lat, lon, ele, route_id) VALUES ($idx, $lat, $lon, $eleSQL, $route_id)");
    $idx++;
}

// ✅ Upload images
$uploadDir = __DIR__ . "/uploads/freewalk_images/";
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

// Scan for all uploaded files named 'images[]'
$images = [];
foreach ($_FILES as $field => $fileGroup) {
    if (strpos($field, 'images') === 0 && is_array($fileGroup['tmp_name'])) {
        for ($i = 0; $i < count($fileGroup['tmp_name']); $i++) {
            $images[] = [
                'name' => $fileGroup['name'][$i],
                'tmp_name' => $fileGroup['tmp_name'][$i],
                'error' => $fileGroup['error'][$i],
                'type' => $fileGroup['type'][$i],
                'size' => $fileGroup['size'][$i]
            ];
        }
    }
}

$fileCount = count($images);
logToFile("🧪 Attempting to upload $fileCount images...");

if ($fileCount > 0) {
    foreach ($images as $i => $file) {
        $originalName = $file['name'];
        $tmpName = $file['tmp_name'];
        $errorCode = $file['error'];

        if ($errorCode !== UPLOAD_ERR_OK) {
            logToFile("🚫 File $i ($originalName) upload error code: $errorCode");
            continue;
        }

        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
            logToFile("⚠️ Skipping unsupported file type: $originalName");
            continue;
        }

        $newName = uniqid("img_") . "." . $ext;
        $targetPath = $uploadDir . $newName;
        $relativePath = "uploads/freewalk_images/" . $newName;
        $picId = uniqid("pic_");

        if (move_uploaded_file($tmpName, $targetPath)) {
            $query = "INSERT INTO route_pics (user_id, route_id, image_file, approved, route_token, pic_id)
                      VALUES ($userId, $route_id, '$relativePath', 0, '$userToken', '$picId')";

            if (!$db->query($query)) {
                logToFile("❌ DB insert failed for '$originalName': " . $db->error);
            } else {
                logToFile("✅ Uploaded and saved: $originalName → $relativePath");
            }
        } else {
            logToFile("❌ Failed to move: $originalName → $targetPath");
        }
    }
} else {
    logToFile("⚠️ No images found in \$_FILES (after scanning all fields)");
}




echo "✅ Route ID $route_id saved with $idx waypoints, images, and metadata.";
?>
