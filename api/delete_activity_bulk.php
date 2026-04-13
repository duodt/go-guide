<?php

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/includes/auth.php';

header('Content-Type: text/plain');

$auth = goguide_auth_user();
if (!$auth) {
    http_response_code(401);
    echo 'error';
    exit;
}

$db = goguide_db();
$userId = (int)$auth['user_id'];
$activities = $_POST['activities'] ?? [];

if (!is_array($activities) || !$activities) {
    http_response_code(400);
    echo 'error';
    exit;
}

$deleted = 0;

foreach ($activities as $item) {
    $item = (string)$item;
    if (!preg_match('/^(route|freewalk):(\d+)$/', $item, $matches)) {
        continue;
    }

    $type = $matches[1];
    $id = (int)$matches[2];
    if ($id <= 0) {
        continue;
    }

    $table = $type === 'freewalk' ? 'user_freewalk_activity' : 'user_route_activity';
    $stmt = $db->prepare("DELETE FROM {$table} WHERE id = ? AND user_id = ?");
    if (!$stmt) {
        continue;
    }

    $stmt->bind_param('ii', $id, $userId);
    $stmt->execute();
    $deleted += (int)$stmt->affected_rows;
    $stmt->close();
}

echo $deleted > 0 ? 'success' : 'error';
