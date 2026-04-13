<?php

require_once __DIR__ . '/includes/config.php';

header('Content-Type: application/json');

$user_token = $_COOKIE['tkn'] ?? '';
if ($user_token === '') {
    echo json_encode(['success'=>false,'error'=>'Not logged in']);
    exit;
}

$db = goguide_db();
if ($db->connect_error) {
    echo json_encode(['success'=>false,'error'=>'DB connection failed']);
    exit;
}
$db->set_charset("utf8mb4");

/* Get user from session */
$stmt = $db->prepare("SELECT user_id FROM session_tokens WHERE session_token = ? LIMIT 1");
$stmt->bind_param("s", $user_token);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

$user_id = (int)($row['user_id'] ?? 0);

if ($user_id <= 0) {
    echo json_encode(['success'=>false,'error'=>'Invalid session']);
    exit;
}

/* Get list id */
$list_id = (int)($_POST['id'] ?? 0);

if ($list_id <= 0) {
    echo json_encode(['success'=>false,'error'=>'Invalid list ID']);
    exit;
}

/* Confirm list belongs to user */
$stmt = $db->prepare("SELECT id FROM user_lists WHERE id = ? AND user_id = ? LIMIT 1");
$stmt->bind_param("ii", $list_id, $user_id);
$stmt->execute();
$exists = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$exists) {
    echo json_encode(['success'=>false,'error'=>'List not found']);
    exit;
}

/* Optional: delete related routes first (if no FK cascade) */
$stmt = $db->prepare("DELETE FROM user_list_routes WHERE list_id = ?");
$stmt->bind_param("i", $list_id);
$stmt->execute();
$stmt->close();

/* Delete list */
$stmt = $db->prepare("DELETE FROM user_lists WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $list_id, $user_id);
$stmt->execute();
$stmt->close();

echo json_encode(['success'=>true]);
exit;