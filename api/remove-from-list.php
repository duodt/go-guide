<?php

require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

$db = goguide_db();
if ($db->connect_error) {
    echo json_encode(['success'=>false]);
    exit;
}
$db->set_charset("utf8mb4");

$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) {
    echo json_encode(['success'=>false]);
    exit;
}

$stmt = $db->prepare("SELECT user_id FROM session_tokens WHERE session_token=? LIMIT 1");
$stmt->bind_param("s",$user_token);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

$user_id = (int)($row['user_id'] ?? 0);
if (!$user_id){
    echo json_encode(['success'=>false]);
    exit;
}

$list_id  = (int)($_POST['list_id'] ?? 0);
$route_id = (int)($_POST['route_id'] ?? 0);

if(!$list_id || !$route_id){
    echo json_encode(['success'=>false]);
    exit;
}

/* Confirm ownership */
$stmt = $db->prepare("SELECT id FROM user_lists WHERE id=? AND user_id=? LIMIT 1");
$stmt->bind_param("ii",$list_id,$user_id);
$stmt->execute();
$exists = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$exists){
    echo json_encode(['success'=>false]);
    exit;
}

/* Delete relation */
$stmt = $db->prepare("DELETE FROM user_list_routes WHERE list_id=? AND route_id=?");
$stmt->bind_param("ii",$list_id,$route_id);
$stmt->execute();
$stmt->close();

echo json_encode(['success'=>true]);
