<?php

require_once __DIR__ . '/../includes/config.php';

header("Content-Type: application/json");

$db = goguide_db();

$user_token = $_COOKIE['tkn'] ?? '';
if(!$user_token){ echo json_encode([]); exit; }

$sess = $db->query("SELECT * FROM session_tokens WHERE session_token='$user_token'");
$row  = $sess->fetch_assoc();
$user_id = $row["user_id"] ?? 0;
if(!$user_id){ echo json_encode([]); exit; }

$userLat = floatval($_POST['lat'] ?? 0);
$userLng = floatval($_POST['lng'] ?? 0);
if(!$userLat || !$userLng){ echo json_encode([]); exit; }

/* ======================================================
   LOAD USER PREFERENCES (OVERRIDES)
====================================================== */

$pref = $db->query("
    SELECT * FROM user_recommendation_preferences 
    WHERE user_id='$user_id'
")->fetch_assoc();

$hasOverrides = $pref ? true : false;

/* ======================================================
   STEP 1 — Detect History
====================================================== */

$historyCount = $db->query("
    SELECT COUNT(*) as total 
    FROM user_route_activity 
    WHERE user_id='$user_id'
")->fetch_assoc()['total'];

$hasHistory = ($historyCount > 0);

/* ======================================================
   STEP 2 — Build Behaviour Profile
====================================================== */

$avgDistance = 0;
$avgElev     = 0;
$maxElev     = 0;

if($hasHistory){

    $stats = $db->query("
        SELECT 
        AVG(CAST(r.distance AS DECIMAL(10,2))) as avg_distance,
        AVG(CAST(r.google_elevation_gain AS DECIMAL(10,2))) as avg_elev,
        MAX(CAST(r.google_elevation_gain AS DECIMAL(10,2))) as max_elev
        FROM user_route_activity ura
        JOIN routes r ON ura.route_id=r.id
        WHERE ura.user_id='$user_id'
    ")->fetch_assoc();

    $avgDistance = floatval($stats['avg_distance']);
    $avgElev     = floatval($stats['avg_elev']);
    $maxElev     = floatval($stats['max_elev']);
}

/* ======================================================
   STEP 3 — Exclude Completed Routes
====================================================== */

$completed = [];
$res = $db->query("SELECT route_id FROM user_route_activity WHERE user_id='$user_id'");
while($r=$res->fetch_assoc()) $completed[] = $r['route_id'];

$completedList = implode(",",array_map('intval',$completed));
if(!$completedList) $completedList = "0";

/* ======================================================
   STEP 4 — Pull Candidate Routes
====================================================== */

$routes = $db->query("
SELECT r.*,
(3959 * acos(
cos(radians($userLat)) * cos(radians(r.startLat)) *
cos(radians(r.startLng) - radians($userLng)) +
sin(radians($userLat)) * sin(radians(r.startLat))
)) AS distance_from_user
FROM routes r
WHERE r.enabled=1
AND r.deleted IS NULL
AND r.id NOT IN ($completedList)
HAVING distance_from_user <= 120
");

$output = [];

/* ======================================================
   SMART SCORING ENGINE
====================================================== */

function bucket_match_score($routeValue, $buckets, $type){
    if(!$buckets) return 0;

    $score = 0;

    foreach($buckets as $bucket){

        switch($type){

            case "distance":
                if($bucket=="short" && $routeValue<=5) $score++;
                if($bucket=="medium" && $routeValue>5 && $routeValue<=10) $score++;
                if($bucket=="long" && $routeValue>10 && $routeValue<=20) $score++;
                if($bucket=="epic" && $routeValue>20) $score++;
            break;

            case "elevation":
                if($bucket=="gentle" && $routeValue<=200) $score++;
                if($bucket=="steady" && $routeValue>200 && $routeValue<=500) $score++;
                if($bucket=="challenging" && $routeValue>500 && $routeValue<=900) $score++;
                if($bucket=="mountain" && $routeValue>900) $score++;
            break;

            case "travel":
                if($bucket=="nearby" && $routeValue<=20) $score++;
                if($bucket=="daytrip" && $routeValue>20 && $routeValue<=60) $score++;
                if($bucket=="weekend" && $routeValue>60) $score++;
            break;
        }
    }

    return $score;
}

$output = [];

while($route = $routes->fetch_assoc()){

    $score = 0;
    $reasons = [];

    $routeDistance = floatval($route['distance']);
    $routeElev     = floatval($route['google_elevation_gain']);
    $geoDist       = floatval($route['distance_from_user']);

    /* =============================
       1️⃣ PREFERENCE MATCHING
    ============================== */

    if($hasOverrides){

        $distBuckets = json_decode($pref['preferred_distance_buckets'] ?? "[]",true);
        $elevBuckets = json_decode($pref['preferred_elevation_buckets'] ?? "[]",true);
        $travelBuckets = json_decode($pref['preferred_travel_buckets'] ?? "[]",true);
        $routeTypes = json_decode($pref['preferred_route_types'] ?? "[]",true);
        $difficulties = json_decode($pref['preferred_difficulties'] ?? "[]",true);
        $attractions = json_decode($pref['preferred_attractions'] ?? "[]",true);
        $suitability = json_decode($pref['preferred_suitability'] ?? "[]",true);

        $distanceScore = bucket_match_score($routeDistance,$distBuckets,"distance");
        $elevScore     = bucket_match_score($routeElev,$elevBuckets,"elevation");
        $travelScore   = bucket_match_score($geoDist,$travelBuckets,"travel");

        $score += $distanceScore * 15;
        $score += $elevScore * 15;
        $score += $travelScore * 10;

        if($distanceScore) $reasons[]="Matches your preferred distance";
        if($elevScore) $reasons[]="Matches your elevation preference";
        if($travelScore) $reasons[]="Within your travel range";

        if($routeTypes && in_array($route['routeType'],$routeTypes)){
            $score += 15;
            $reasons[]="Preferred route type";
        }

        if($difficulties && in_array($route['difficulty'],$difficulties)){
            $score += 10;
            $reasons[]="Matches your difficulty level";
        }

        /* Partial attraction overlap */
        if($attractions){
            $routeAttr = explode(",",$route['attractions']);
            $overlap = array_intersect($attractions,$routeAttr);
            $score += count($overlap) * 5;
            if($overlap) $reasons[]="Includes attractions you enjoy";
        }

        /* Partial suitability overlap */
        if($suitability){
            $routeSuit = explode(",",$route['suitability']);
            $overlap = array_intersect($suitability,$routeSuit);
            $score += count($overlap) * 5;
        }
    }

    /* =============================
       2️⃣ BEHAVIOURAL SIMILARITY
    ============================== */

    if($hasHistory){

        if($avgDistance>0){
            $distanceDiff = abs($routeDistance-$avgDistance);
            $score += max(0, 20 - ($distanceDiff*2));
        }

        if($avgElev>0){
            $elevDiff = abs($routeElev-$avgElev);
            $score += max(0, 20 - ($elevDiff/40));
        }
    }

    /* =============================
       3️⃣ GEO DECAY
    ============================== */

    $geoScore = max(0, 20 - ($geoDist/6));
    $score += $geoScore;

    /* =============================
       4️⃣ POPULARITY LIGHT BOOST
    ============================== */

    $score += min(5,floatval($route['rating'])/1);

    if(empty($reasons)){
        if($hasOverrides){
            $reasons[]="Suggested based on your preferences";
        } elseif($hasHistory){
            $reasons[]="Based on your activity patterns";
        } else {
            $reasons[]="Popular near your location";
        }
    }

    $route['score']=$score;
    $route['reason']=implode(" • ",$reasons);
    $route['distance_from_you']=round($geoDist,1);
    $route['elevation']=$routeElev;

    $output[]=$route;
}
/* ======================================================
   SORT
====================================================== */

usort($output, function($a, $b){
    return $b['score'] <=> $a['score'];
});

/* ======================================================
   SUMMARY
====================================================== */

/* ======================================================
   SUMMARY
====================================================== */

$showPreferencesCTA = false;

if(!$hasHistory && !$hasOverrides){

   $summary = "You haven’t logged any activity yet. As you explore, we’ll learn what you enjoy and personalise your recommendations. In the meantime, tell us your preferences to tailor routes just for you.";

    $showPreferencesCTA = true;

} elseif($hasOverrides){

    $summary = "Your recommendations are tailored using your saved preferences.";

} else {

    $distanceText = $avgDistance > 0
        ? "around ".round($avgDistance,1)." miles"
        : "varied distances";

    $elevText = $avgElev > 0
        ? "with about ".round($avgElev)."m elevation gain"
        : "with mixed elevation";

    $summary = "From your history you prefer routes $distanceText $elevText, usually close to your location.";
}

/* ======================================================
   OUTPUT
====================================================== */

echo json_encode([
    "summary" => $summary,
    "routes"  => array_slice($output, 0, 20),
    "showPreferencesCTA" => $showPreferencesCTA
]);
