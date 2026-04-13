<?php

require_once __DIR__ . '/includes/config.php';

// ---------- AUTH ----------
$db = goguide_db();
if ($db->connect_error) { die("DB Error"); }

$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) { header("location: login2.php"); exit; }

$sess = mysqli_query($db, "SELECT * FROM session_tokens WHERE session_token='$user_token'");
$row  = mysqli_fetch_assoc($sess);
$userId = $row["user_id"] ?? 0;

// ---------- TARGET ----------
$targetKm = 2026;

// ---------- FETCH TOTAL DISTANCE (THIS YEAR) ----------
$stmt1 = $db->prepare("
    SELECT SUM(CAST(distance_travelled AS DECIMAL(10,2))) as total1
    FROM user_route_activity
    WHERE user_id = ?
    AND YEAR(datetime) = YEAR(CURDATE())
");
$stmt1->bind_param("i", $userId);
$stmt1->execute();
$res1 = $stmt1->get_result()->fetch_assoc();
$total1 = (float)($res1['total1'] ?? 0);

$stmt2 = $db->prepare("
    SELECT SUM(CAST(distance_travelled AS DECIMAL(10,2))) as total2
    FROM user_freewalk_activity
    WHERE user_id = ?
    AND YEAR(datetime) = YEAR(CURDATE())
");
$stmt2->bind_param("i", $userId);
$stmt2->execute();
$res2 = $stmt2->get_result()->fetch_assoc();
$total2 = (float)($res2['total2'] ?? 0);

$totalDistance = round($total1 + $total2);

// Cap at target
if ($totalDistance > $targetKm) {
    $totalDistance = $targetKm;
}

$percent = ($totalDistance / $targetKm) * 100;
$remaining = max(0, $targetKm - $totalDistance);


// ---------- FETCH ALL ACTIVITY (THIS YEAR) ----------
$activities = [];

$sql = "
(
    SELECT 
        route_name as name, 
        distance_travelled, 
        datetime,
        time_of_day,
        'freewalk' as type
    FROM user_freewalk_activity
    WHERE user_id = ?
    AND YEAR(datetime) = YEAR(CURDATE())
    AND distance_travelled >= 1
)
UNION ALL
(
    SELECT 
        r.name, 
        ura.distance_travelled, 
        ura.datetime,
        NULL as time_of_day,
        'route' as type
    FROM user_route_activity ura
    JOIN routes r ON ura.route_id = r.id
    WHERE ura.user_id = ?
    AND YEAR(ura.datetime) = YEAR(CURDATE())
    AND ura.distance_travelled >= 1
)
ORDER BY datetime DESC

";

$stmt = $db->prepare($sql);
$stmt->bind_param("ii", $userId, $userId);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $activities[] = $row;
}
?>


<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Walk 2,026km in 2026</title>

<style>
body {
    margin:0;
    font-family:-apple-system, BlinkMacSystemFont, sans-serif;
    background:#f2f2f2;
    padding:20px;
}

h1 {
    font-size:24px;
    font-weight:800;
    margin-top:40px;
}

.progress-card {
    background:white;
    border-radius:20px;
    padding:24px;
    margin-bottom:30px;
    box-shadow:0 8px 20px rgba(0,0,0,0.05);
}

.progress-title {
    font-size:20px;
    font-weight:600;
    margin-bottom:10px;
}

.progress-number {
    font-size:28px;
    font-weight:800;
}

.progress-bar-wrapper {
    margin-top:20px;
    height:16px;
    background:#e6e6e6;
    border-radius:20px;
    overflow:hidden;
}

.progress-bar {
    height:100%;
    background:#ff6a00;
    width: <?= $percent ?>%;
    transition:width .6s ease;
}

.remaining {
    margin-top:10px;
    color:#666;
}

.activity-card {
    background:white;
    border-radius:14px;
    padding:15px 18px;
    margin-bottom:12px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    box-shadow:0 4px 12px rgba(0,0,0,0.04);
}

.activity-name {
    font-weight:600;
}

.activity-meta {
    font-size:13px;
    color:#777;
}

.activity-distance {
    font-weight:700;
}
</style>
</head>
<body>

<h1 style="margin-top:100px">Walk 2,026km in 2026</h1>

<div class="progress-card">
    <div class="progress-title">Your Progress</div>
    <div class="progress-number"><?= $totalDistance ?> of <?= $targetKm ?> km</div>

    <div class="progress-bar-wrapper">
        <div class="progress-bar"></div>
    </div>

    <div class="remaining"><?= $remaining ?> km remaining</div>
</div>

    
<?php foreach ($activities as $activity): 
    if ((float)$activity['distance_travelled'] < 1) continue;
?>

<div class="activity-card">
    <div style="width: 70%;">
        <div class="activity-name">
         <?php
if ($activity['type'] === 'freewalk') {
    $timeLabel = $activity['time_of_day'] ?: 'Track & Go';
    echo htmlspecialchars($timeLabel . ' Track & Go');
} else {
    echo htmlspecialchars($activity['name']);
}
?>

        </div>
        <div class="activity-meta">
            <?= date("j M Y", strtotime($activity['datetime'])) ?>
        </div>
    </div>
    <div class="activity-distance">
       <?= number_format((float)$activity['distance_travelled'], 1) ?> km
    </div>
</div>
<?php endforeach; ?>

</body>
</html>
