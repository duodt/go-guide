<?php

require_once __DIR__ . '/includes/config.php';

$conn = goguide_db();
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Read JSON
$data = json_decode(file_get_contents("php://input"), true);

// Logging
$logPath = __DIR__ . "/offline_freewalk_sql_debug_log.txt";
file_put_contents(
    $logPath,
    "=== " . date('Y-m-d H:i:s') . " ===\n" .
    json_encode($data, JSON_PRETTY_PRINT) . "\n\n",
    FILE_APPEND
);

// Validate routeToken
if (empty($data['routeToken'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Missing routeToken"]);
    exit;
}

$routeToken = $data['routeToken'];

if (!isset($data['userId']) || !is_numeric($data['userId'])) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Invalid or missing userId"
    ]);
    exit;
}

$userId = (int)$data['userId'];

if ($userId <= 1) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Refusing invalid userId"
    ]);
    exit;
}


$routeId    = intval($data['routeId'] ?? 0); // still required for tracking uniqueness

$response = [];

/* =========================================================
   FREEWALK SUMMARY → user_freewalk_activity
========================================================= */

if (isset($data['startTime'], $data['endTime'])) {

    $startTs = is_numeric($data['startTime']) ? $data['startTime'] : strtotime($data['startTime']);
    $endTs   = is_numeric($data['endTime'])   ? $data['endTime']   : strtotime($data['endTime']);

    $startTime = date('Y-m-d H:i:s', $startTs);
    $endTime   = date('Y-m-d H:i:s', $endTs);
    $timeTaken = gmdate("H:i:s", $endTs - $startTs);

    $timeOfDay = date('H', $startTs) < 12 ? 'morning' :
                 (date('H', $startTs) < 18 ? 'afternoon' : 'evening');

$distanceMeters = isset($data['distance']) ? (float)$data['distance'] : 0;
$distanceKm     = round($distanceMeters / 1000, 3); // e.g. 1.234 km

$speed          = $data['speed'] ?? '0';
$elevationMeters = isset($data['elevationGain']) ? (float)$data['elevationGain'] : 0;
$elevationFeet   = round($elevationMeters * 3.28084, 1); // feet, 1 decimal


    $offline        = 1;

    // Deduplicate
    $check = $conn->prepare(
        "SELECT COUNT(*) FROM user_freewalk_activity
         WHERE user_id = ? AND route_token = ? AND start_time = ?"
    );
    $check->bind_param("iss", $userId, $routeToken, $startTime);
    $check->execute();
    $check->bind_result($exists);
    $check->fetch();
    $check->close();

    if ($exists == 0) {

        $stmt = $conn->prepare("
            INSERT INTO user_freewalk_activity (
                user_id, route_id, time_taken, start_time, end_time,
                route_token, datetime, time_of_day,
                average_speed, distance_travelled,
                elevation_gain, offline
            ) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?)
        ");

$stmt->bind_param(
    "iissssssddi",
    $userId,
    $routeId,
    $timeTaken,
    $startTime,
    $endTime,
    $routeToken,
    $timeOfDay,
    $speed,
    $distanceKm,
    $elevationFeet,
    $offline
);



        if ($stmt->execute()) {
            $response[] = ["status" => "success", "message" => "FreeWalk summary saved"];
        } else {
            $response[] = ["status" => "error", "sql_error" => $stmt->error];
        }

        $stmt->close();
    }
}

/* =========================================================
   FREEWALK TRACKING → user_freewalk_tracking
========================================================= */

if (!empty($data['walkedCoordinates']) && is_array($data['walkedCoordinates'])) {

    $lastBlock = 0;

    foreach ($data['walkedCoordinates'] as $point) {

        if (!isset($point['timestamp'], $point['lat'], $point['lng'])) continue;

        $ts = strtotime($point['timestamp']);
        if (!$ts) continue;

        // 5-second dedupe window
        $block = floor($ts / 5) * 5;
        if ($block === $lastBlock) continue;
        $lastBlock = $block;

        $lat  = round($point['lat'], 6);
        $lng  = round($point['lng'], 6);
        $ele  = isset($point['ele']) ? round($point['ele'], 1) : null;
        $time = date('Y-m-d H:i:s', $ts);

        $insert = $conn->prepare("
            INSERT IGNORE INTO user_freewalk_tracking
            (user_id, route_id, route_token, lat, lng, elevation, timestamp)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $insert->bind_param(
            "iisssss",
            $userId,
            $routeId,
            $routeToken,
            $lat,
            $lng,
            $ele,
            $time
        );

        $insert->execute();
        $insert->close();
    }

    $response[] = ["status" => "success", "message" => "FreeWalk tracking saved"];
}

/* ========================================================= */

if (empty($response)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "No valid FreeWalk data"]);
} else {
    http_response_code(200);
    echo json_encode($response);
}

$conn->close();
