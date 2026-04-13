<?php

require_once __DIR__ . '/includes/config.php';

$db = goguide_db();
if ($db->connect_error) { die("Unable to connect database: " . $db->connect_error); }

$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) { header("location: login2.php"); exit; }

$sess = mysqli_query($db, "SELECT * FROM session_tokens WHERE session_token='$user_token'");
$row  = mysqli_fetch_assoc($sess);
$userId = $row["user_id"] ?? 0;







/* =========================================================
   MASTER CHALLENGE ENGINE
========================================================= */

function calculateChallengeProgress($db, $userId, $challenge) {

    switch ($challenge['challenge_name']) {

        case 'wainwright':
            return calculateWainwrightProgress($db, $userId);

        case '2026_km':
            return calculate2026KmProgress($db, $userId, $challenge['max_number']);

        default:
            return [
                'completed' => 0,
                'total' => (float)$challenge['max_number']
            ];
    }
}


/* =========================================================
   WAINWRIGHT CHALLENGE
========================================================= */

function calculateWainwrightProgress($db, $userId) {

    // 1) All valid Wainwright peaks
    $sql = "
        SELECT id
        FROM landmarks
        WHERE landmark_type = 'peak'
          AND approved = 1
          AND wainwright = 1
    ";
    $result = $db->query($sql);

    $allPeaks = [];
    while ($row = $result->fetch_assoc()) {
        $allPeaks[] = (int)$row['id'];
    }
    $totalPeaks = count($allPeaks);

    $completedPeaks = [];

    // 2) Peaks from route activity peaks_covered (CSV list of IDs)
    $stmt = $db->prepare("
        SELECT peaks_covered
        FROM user_route_activity
        WHERE user_id = ?
          AND peaks_covered IS NOT NULL
          AND peaks_covered <> ''
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $res = $stmt->get_result();

    while ($row = $res->fetch_assoc()) {
        $csv = $row['peaks_covered'];
        $split = array_map('trim', explode(',', $csv));

        foreach ($split as $val) {
            if ($val !== '' && ctype_digit($val)) {
                $completedPeaks[] = (int)$val;
            }
        }
    }

    // 3) Manual peaks
    $stmt = $db->prepare("
        SELECT peak_id
        FROM manual_peaks
        WHERE user_id = ?
          AND enabled = 1
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $res = $stmt->get_result();

    while ($row = $res->fetch_assoc()) {
        $completedPeaks[] = (int)$row['peak_id'];
    }

    // 4) Unique + only count ones that are actually Wainwright peaks
    $completedPeaks = array_values(array_unique($completedPeaks));
    $completedCount = count(array_intersect($allPeaks, $completedPeaks));

    return [
        'completed' => $completedCount,
        'total'     => $totalPeaks
    ];
}

/* =========================================================
   2026 KM CHALLENGE
   - Sums BOTH activity tables
   - Current year only
========================================================= */

function calculate2026KmProgress($db, $userId, $targetKm) {

    // Sum route activity distance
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


    // Sum freewalk activity distance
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


    $totalDistance = $total1 + $total2;

    // Optional: cap at target
    if ($totalDistance > $targetKm) {
        $totalDistance = $targetKm;
    }

    return [
       'completed' => round($totalDistance),
        'total' => (float)$targetKm
    ];
}
