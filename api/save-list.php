<?php

require_once __DIR__ . '/../includes/config.php';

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

/* Get user */
$stmt = $db->prepare("SELECT user_id FROM session_tokens WHERE session_token=? LIMIT 1");
$stmt->bind_param("s", $user_token);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

$user_id = (int)($row['user_id'] ?? 0);
if ($user_id <= 0) {
    echo json_encode(['success'=>false,'error'=>'Invalid session']);
    exit;
}

/* Get POST */
$list_id    = (int)($_POST['id'] ?? 0);
$name       = trim($_POST['name'] ?? '');
$desc       = trim($_POST['description'] ?? '');
$visibility = strtolower(trim($_POST['visibility'] ?? 'private'));

if ($name === '') {
    echo json_encode(['success'=>false,'error'=>'Missing required fields']);
    exit;
}

$allowed = ['private','followers','public'];
if (!in_array($visibility, $allowed)) {
    $visibility = 'private';
}

if ($list_id > 0) {

    /* UPDATE */
    $stmt = $db->prepare("SELECT id FROM user_lists WHERE id=? AND user_id=? LIMIT 1");
    $stmt->bind_param("ii", $list_id, $user_id);
    $stmt->execute();
    $exists = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$exists) {
        echo json_encode(['success'=>false,'error'=>'List not found']);
        exit;
    }

    $stmt = $db->prepare("
        UPDATE user_lists
        SET name=?, description=?, visibility=?, updated_at=NOW()
        WHERE id=? AND user_id=?
    ");
    $stmt->bind_param("sssii", $name, $desc, $visibility, $list_id, $user_id);
    $stmt->execute();
    $stmt->close();

} else {

    /* CREATE */
    $stmt = $db->prepare("
        INSERT INTO user_lists (user_id, name, description, visibility)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->bind_param("isss", $user_id, $name, $desc, $visibility);
    $stmt->execute();
    $list_id = $stmt->insert_id;
    $stmt->close();
}

echo json_encode(['success'=>true, 'id'=>$list_id]);
exit;
