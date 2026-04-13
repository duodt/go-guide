<?php

require_once __DIR__ . '/includes/config.php';

header('Content-Type: application/json');

// --- CONFIG ---
// --- DB CONNECT ---
$conn = goguide_db();
if ($conn->connect_error) {
    echo json_encode(['status' => 'error', 'msg' => 'DB Connection failed']);
    exit;
}

// -------------------------
// 🔐 AUTH: GET USER VIA COOKIE TOKEN
// -------------------------
$user_id = null;

if (!empty($_COOKIE['tkn'])) {
    $stmt = $conn->prepare("SELECT user_id FROM session_tokens WHERE session_token = ?");
    $stmt->bind_param("s", $_COOKIE['tkn']);
    $stmt->execute();
    $stmt->bind_result($user_id);
    $stmt->fetch();
    $stmt->close();
}

if (!$user_id) {
    echo json_encode(['status' => 'error', 'msg' => 'User not authenticated']);
    exit;
}

// -------------------------
// 📥 READ POSTED LOCATION DATA
// -------------------------
$route_token   = $_POST['route_token']  ?? null;
$lat           = $_POST['lat']          ?? null;
$lon           = $_POST['lon']          ?? null;
$elevation     = $_POST['elevation']    ?? 0;
$time_elapsed  = $_POST['time_elapsed'] ?? 0;
$distance_mi   = $_POST['distance_mi']  ?? 0;
$estimated_end = $_POST['estimated_end'] ?? null;

$route_id = 0; // Freewalk ALWAYS = 0

if (!$route_token || !$lat || !$lon) {
    echo json_encode(['status' => 'error', 'msg' => 'Missing required fields']);
    exit;
}

// -------------------------
// 🟦 FREEWALK ACTIVITY: INSERT ON FIRST UPDATE
// -------------------------

// Check if an activity already exists for this route token
$stmt0 = $conn->prepare("SELECT id FROM user_freewalk_activity WHERE route_token = ? LIMIT 1");
$stmt0->bind_param("s", $route_token);
$stmt0->execute();
$stmt0->store_result();

if ($stmt0->num_rows == 0) {
    // No activity exists — create one now
    $start_time = date("Y-m-d H:i:s");
    
    $hour = (int)date("G"); // 0–23

if ($hour >= 5 && $hour < 12) {
    $time_of_day = "Morning";
} elseif ($hour >= 12 && $hour < 17) {
    $time_of_day = "Afternoon";
} else {
    $time_of_day = "Evening";
}


    $stmtA = $conn->prepare("
        INSERT INTO user_freewalk_activity
        (user_id, route_id, time_taken, start_time, end_time, route_token, time_of_day, average_speed, distance_travelled, elevation_gain, offline)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    // initial values
    $zero = "0";
    $zero_num = 0;

    $stmtA->bind_param(
        "iisssssddii",
        $user_id,
        $route_id,
        $zero,          // time_taken (updated later)
        $start_time,    // start time
        $start_time,    // end_time will be updated on finish
        $route_token,
        $time_of_day,
        $zero_num,      // avg speed
        $zero_num,      // distance
        $zero_num,      // elevation
        $zero_num       // offline flag
    );

    $stmtA->execute();
    $stmtA->close();
}

$stmt0->close();

// -------------------------
// 📝 INSERT INTO FREEWALK TRACKING TABLE
// -------------------------

$stmt = $conn->prepare("
    INSERT INTO user_freewalk_tracking 
    (user_id, route_id, route_token, lat, lng, elevation, time_elapsed, distance_mi, estimated_end)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
");

$stmt->bind_param(
    'iisssdids',
    $user_id,
    $route_id,
    $route_token,
    $lat,
    $lon,
    $elevation,
    $time_elapsed,
    $distance_mi,
    $estimated_end
);

$stmt->execute();
$stmt->close();

// -------------------------
// 📍 UPDATE LIVE LOCATION TABLE
// -------------------------
$session_key = "session_" . $route_token;
$share_key   = "public_" . $route_token;

$stmt2 = $conn->prepare("
    INSERT INTO user_live_location (session, share_token, user_id, lon, lat)
    VALUES (?, ?, ?, ?, ?)
");

$stmt2->bind_param("ssidd", $session_key, $share_key, $user_id, $lon, $lat);
$stmt2->execute();
$stmt2->close();

// -------------------------
echo json_encode(['status' => 'ok']);
?>
