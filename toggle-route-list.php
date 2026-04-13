<?php

require_once __DIR__ . '/includes/config.php';

header('Content-Type: application/json');
ini_set('display_errors', 1);
error_reporting(E_ALL);

$db = goguide_db();
if ($db->connect_error) {
    echo json_encode(['success'=>false,'error'=>'DB connection failed']);
    exit;
}
$db->set_charset("utf8mb4");

$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) {
    echo json_encode(['success'=>false,'error'=>'Not logged in']);
    exit;
}

$stmt = $db->prepare("SELECT user_id FROM session_tokens WHERE session_token=? LIMIT 1");
$stmt->bind_param("s",$user_token);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$user_id = (int)($user['user_id'] ?? 0);
if (!$user_id) {
    echo json_encode(['success'=>false,'error'=>'Invalid session']);
    exit;
}

$list_id  = (int)($_POST['list_id'] ?? 0);
$route_id = (int)($_POST['route_id'] ?? 0);

if (!$list_id || !$route_id) {
    echo json_encode(['success'=>false,'error'=>'Missing data']);
    exit;
}

/* Make sure list belongs to user */
$stmt = $db->prepare("SELECT id FROM user_lists WHERE id=? AND user_id=? LIMIT 1");
$stmt->bind_param("ii",$list_id,$user_id);
$stmt->execute();
$exists = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$exists) {
    echo json_encode(['success'=>false,'error'=>'List not found']);
    exit;
}

/* Check if already exists */
$stmt = $db->prepare("SELECT id FROM user_list_routes WHERE list_id=? AND route_id=? LIMIT 1");
$stmt->bind_param("ii",$list_id,$route_id);
$stmt->execute();
$existing = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($existing) {
    // Remove
    $stmt = $db->prepare("DELETE FROM user_list_routes WHERE list_id=? AND route_id=?");
    $stmt->bind_param("ii",$list_id,$route_id);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['success'=>true,'status'=>'removed']);
    exit;
} else {
    // Add
    $stmt = $db->prepare("INSERT INTO user_list_routes (list_id,route_id,created_at) VALUES (?,?,NOW())");
    $stmt->bind_param("ii",$list_id,$route_id);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['success'=>true,'status'=>'added']);
    exit;
}