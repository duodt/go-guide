<?php

require_once __DIR__ . '/includes/config.php';

$conn = goguide_db();
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Read and log incoming JSON
$data = json_decode(file_get_contents("php://input"), true);
file_put_contents("offline_debug_log.txt", date('Y-m-d H:i:s') . ":\n" . json_encode($data, JSON_PRETTY_PRINT) . "\n\n", FILE_APPEND);
$logPath = __DIR__ . "/offline_sql_debug_log.txt";
file_put_contents($logPath, "=== " . date('Y-m-d H:i:s') . " ===\n", FILE_APPEND);
file_put_contents($logPath, "Incoming JSON:\n" . json_encode($data, JSON_PRETTY_PRINT) . "\n", FILE_APPEND);

// Validate required routeToken
if (!isset($data['routeToken']) || empty($data['routeToken'])) {
    http_response_code(400);
    file_put_contents($logPath, "❌ Missing routeToken\n", FILE_APPEND);
    echo json_encode(["status" => "error", "message" => "Missing required routeToken"]);
    exit;
}

$routeToken = $data['routeToken'];
$userId = isset($data['userId']) ? intval($data['userId']) : 0;
$routeId = isset($data['routeId']) ? intval($data['routeId']) : 0;
$response = [];

// ✅ Summary insert
if (isset($data['startTime'], $data['endTime'])) {
    $startTimeRaw = $data['startTime'];
    $endTimeRaw = $data['endTime'];
    $startTimestamp = is_numeric($startTimeRaw) ? $startTimeRaw : strtotime($startTimeRaw);
    $endTimestamp = is_numeric($endTimeRaw) ? $endTimeRaw : strtotime($endTimeRaw);
    $startTime = date('Y-m-d H:i:s', $startTimestamp);
    $endTime = date('Y-m-d H:i:s', $endTimestamp);
    $timeTaken = gmdate("H:i:s", $endTimestamp - $startTimestamp);

    $timeOfDay = date('H', $startTimestamp) < 12
        ? 'morning'
        : (date('H', $startTimestamp) < 18 ? 'afternoon' : 'evening');

    $distance = isset($data['totalDistance']) ? $data['totalDistance'] : (isset($data['distance']) ? $data['distance'] : '0');
    $speed = isset($data['speed']) ? $data['speed'] : '0.00';
    $elevationGain = isset($data['elevationGain']) ? $data['elevationGain'] : '0';

    $rating = null;
    $logPeaks = null;
    $peaksCovered = null;

    $check = $conn->prepare("SELECT COUNT(*) FROM user_route_activity WHERE user_id = ? AND route_id = ? AND start_time = ?");
    $check->bind_param("iis", $userId, $routeId, $startTime);
    $check->execute();
    $check->bind_result($count);
    $check->fetch();
    $check->close();

    if ($count > 0) {
        file_put_contents($logPath, "⚠️ Summary duplicate skipped.\n", FILE_APPEND);
        $response[] = ["status" => "duplicate", "message" => "Route summary already logged."];
    } else {
     $offline = 1; // or set dynamically

$stmt = $conn->prepare("INSERT INTO user_route_activity (
    user_id, route_id, time_taken, start_time, end_time, route_token,
    distance_travelled, datetime, time_of_day, average_speed, elevation_gain,
    rating, log_peaks, peaks_covered, offline
) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?)");

$stmt->bind_param(
    "iissssssssssis",
    $userId,
    $routeId,
    $timeTaken,
    $startTime,
    $endTime,
    $routeToken,
    $distance,
    $timeOfDay,
    $speed,
    $elevationGain,
    $rating,
    $logPeaks,
    $peaksCovered,
    $offline
);


        if ($stmt->execute()) {
    file_put_contents($logPath, "✅ Summary inserted using routeToken: $routeToken\n", FILE_APPEND);
    $response[] = ["status" => "success", "message" => "Route summary saved."];
} else {
    if (strpos($stmt->error, 'Duplicate entry') !== false) {
        file_put_contents($logPath, "⚠️ Duplicate summary insert prevented by DB.\n", FILE_APPEND);
        $response[] = ["status" => "duplicate", "message" => "Route summary already exists."];
    } else {
        file_put_contents($logPath, "❌ Summary insert failed: " . $stmt->error . "\n", FILE_APPEND);
        $response[] = ["status" => "error", "message" => "Failed to save summary.", "sql_error" => $stmt->error];
    }
}


        $stmt->close();
    }
}

// ✅ Tracking insert: one point per 5s window, rounded for deduplication
if (isset($data['walkedCoordinates']) && is_array($data['walkedCoordinates'])) {
    $inserted = 0;
    $skipped = 0;
    $filtered = 0;

    $points = array_filter($data['walkedCoordinates'], function($p) {
        return isset($p['timestamp']) && isset($p['lat']) && isset($p['lng']);
    });

    usort($points, function($a, $b) {
        return strtotime($a['timestamp']) <=> strtotime($b['timestamp']);
    });

    $lastBlockTime = 0;

    foreach ($points as $point) {
        $ts = strtotime($point['timestamp']);
        if (!$ts) continue;

        $block = floor($ts / 5) * 5;
        if ($block === $lastBlockTime) {
            $filtered++;
            continue;
        }
        $lastBlockTime = $block;

        $lat = round($point['lat'], 6);
        $lng = round($point['lng'], 6);
        $ele = isset($point['ele']) ? round($point['ele'], 1) : null;
        $timestampStr = date('Y-m-d H:i:s', $ts);

        $check = $conn->prepare("SELECT COUNT(*) FROM user_route_tracking WHERE user_id = ? AND route_id = ? AND lat = ? AND lng = ? AND elevation = ? AND timestamp = ?");
        $check->bind_param("iissss", $userId, $routeId, $lat, $lng, $ele, $timestampStr);
        $check->execute();
        $check->bind_result($exists);
        $check->fetch();
        $check->close();

        if ($exists > 0) {
            $skipped++;
            continue;
        }

        $insert = $conn->prepare("INSERT INTO user_route_tracking (
            user_id, route_id, route_token, lat, lng, elevation, timestamp
        ) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $insert->bind_param("iisssss", $userId, $routeId, $routeToken, $lat, $lng, $ele, $timestampStr);
        if ($insert->execute()) $inserted++;
        $insert->close();
    }

    file_put_contents($logPath, "✅ Inserted $inserted (max 1 per 5s), skipped $skipped duplicates, filtered $filtered extra.\n", FILE_APPEND);
    $response[] = ["status" => "success", "message" => "$inserted inserted, $skipped skipped, $filtered filtered."];
}

// ✅ Final response
if (empty($response)) {
    http_response_code(400);
    file_put_contents($logPath, "❌ No valid data processed.\n", FILE_APPEND);
    echo json_encode(["status" => "error", "message" => "Missing or invalid data."]);
} else {
    http_response_code(200);
    echo json_encode($response);
}

$conn->close();
?>
