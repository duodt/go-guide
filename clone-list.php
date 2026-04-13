<?php

require_once __DIR__ . '/includes/config.php';

header('Content-Type: application/json');

$db = goguide_db();
if ($db->connect_error) {
    echo json_encode(['success'=>false,'error'=>'DB connection failed']);
    exit;
}
$db->set_charset("utf8mb4");

/* Logged-in user */
$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) {
    echo json_encode(['success'=>false,'error'=>'Not logged in']);
    exit;
}

$stmt = $db->prepare("SELECT user_id FROM session_tokens WHERE session_token=? LIMIT 1");
$stmt->bind_param("s",$user_token);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

$current_user_id = (int)($row['user_id'] ?? 0);
if (!$current_user_id) {
    echo json_encode(['success'=>false,'error'=>'Invalid session']);
    exit;
}

/* Original list */
$list_id = (int)($_POST['list_id'] ?? 0);
if (!$list_id) {
    echo json_encode(['success'=>false,'error'=>'Invalid list']);
    exit;
}

$stmt = $db->prepare("
    SELECT name, description, visibility, user_id
    FROM user_lists
    WHERE id = ?
    LIMIT 1
");
$stmt->bind_param("i",$list_id);
$stmt->execute();
$original = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$original) {
    echo json_encode(['success'=>false,'error'=>'List not found']);
    exit;
}

/* Don't clone private list unless owner */
if ($original['visibility'] !== 'public' && $original['user_id'] != $current_user_id) {
    echo json_encode(['success'=>false,'error'=>'List is private']);
    exit;
}

/* Create new list */
$new_name = $original['name'] . " (Copy)";
$new_desc = $original['description'];
$new_visibility = 'private';

$stmt = $db->prepare("
    INSERT INTO user_lists (user_id, name, description, visibility, created_at, updated_at)
    VALUES (?, ?, ?, ?, NOW(), NOW())
");
$stmt->bind_param("isss",$current_user_id,$new_name,$new_desc,$new_visibility);
$stmt->execute();
$new_list_id = $stmt->insert_id;
$stmt->close();

/* Copy routes */
$stmt = $db->prepare("
    INSERT INTO user_list_routes (list_id, route_id)
    SELECT ?, route_id
    FROM user_list_routes
    WHERE list_id = ?
");
$stmt->bind_param("ii",$new_list_id,$list_id);
$stmt->execute();
$stmt->close();

echo json_encode([
    'success'=>true,
    'new_list_id'=>$new_list_id
]);