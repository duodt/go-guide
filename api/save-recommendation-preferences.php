<?php

require_once __DIR__ . '/../includes/config.php';

$db = goguide_db();

$user_token = $_COOKIE['tkn'] ?? '';
if(!$user_token){ exit; }

$sess = $db->query("SELECT user_id FROM session_tokens WHERE session_token='$user_token'");
$row  = $sess->fetch_assoc();
$user_id = intval($row["user_id"] ?? 0);
if(!$user_id){ exit; }

/* ===============================
   RESET SUPPORT
================================ */

if(isset($_GET['reset'])){

    if(!$user_id){
        echo "NO USER";
        exit;
    }

    $deleted = $db->query("DELETE FROM user_recommendation_preferences WHERE user_id='$user_id'");

    if(!$deleted){
        echo "DELETE FAILED";
    } else {
        echo "DELETED";
    }

    exit;
}

/* ===============================
   Helper: Clean JSON
================================ */

function clean_json_array($value){
    if(!$value) return null;

    $decoded = json_decode($value, true);
    if(!is_array($decoded)) return null;

    // Remove empty values
    $decoded = array_filter($decoded, function($v){
        return trim($v) !== '';
    });

    if(empty($decoded)) return null;

    return json_encode(array_values($decoded));
}

/* ===============================
   Collect & Clean Inputs
================================ */

$distance_buckets   = clean_json_array($_POST['distance_buckets'] ?? null);
$elevation_buckets  = clean_json_array($_POST['elevation_buckets'] ?? null);
$travel_buckets     = clean_json_array($_POST['travel_buckets'] ?? null);
$route_types        = clean_json_array($_POST['route_types'] ?? null);
$difficulties       = clean_json_array($_POST['difficulties'] ?? null);
$attractions        = clean_json_array($_POST['attractions'] ?? null);
$suitability        = clean_json_array($_POST['suitability'] ?? null);

/* ===============================
   Insert or Update
================================ */

$stmt = $db->prepare("
INSERT INTO user_recommendation_preferences
(user_id,
 preferred_distance_buckets,
 preferred_elevation_buckets,
 preferred_travel_buckets,
 preferred_route_types,
 preferred_difficulties,
 preferred_attractions,
 preferred_suitability)
VALUES (?,?,?,?,?,?,?,?)
ON DUPLICATE KEY UPDATE
preferred_distance_buckets = VALUES(preferred_distance_buckets),
preferred_elevation_buckets = VALUES(preferred_elevation_buckets),
preferred_travel_buckets = VALUES(preferred_travel_buckets),
preferred_route_types = VALUES(preferred_route_types),
preferred_difficulties = VALUES(preferred_difficulties),
preferred_attractions = VALUES(preferred_attractions),
preferred_suitability = VALUES(preferred_suitability)
");

$stmt->bind_param(
    "isssssss",
    $user_id,
    $distance_buckets,
    $elevation_buckets,
    $travel_buckets,
    $route_types,
    $difficulties,
    $attractions,
    $suitability
);

$stmt->execute();

echo "ok";
