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
$items = $_POST['items'] ?? [];

if (!is_array($items) || !$items) {
    http_response_code(400);
    echo 'error';
    exit;
}

$deleted = 0;

foreach ($items as $item) {
    $parts = explode('|', (string)$item, 3);
    $type = trim($parts[0] ?? '');
    $routeId = (int)($parts[1] ?? 0);
    $rawImage = trim($parts[2] ?? '');

    if ($type === '' || $rawImage === '') {
        continue;
    }

    if ($type === 'Review') {
        $stmt = $db->prepare(
            'DELETE wrri
             FROM walking_route_rating_images wrri
             JOIN walking_route_ratings r ON wrri.rating_id = r.id
             WHERE r.user_id = ?
               AND (wrri.file_path = ? OR wrri.reduced_image = ?)'
        );
        if (!$stmt) {
            continue;
        }

        $stmt->bind_param('iss', $userId, $rawImage, $rawImage);
        $stmt->execute();
        $deleted += (int)$stmt->affected_rows;
        $stmt->close();
        continue;
    }

    if ($type === 'Route Pic') {
        $stmt = $db->prepare(
            'DELETE FROM route_pics
             WHERE user_id = ?
               AND (image_file = ? OR reduced_image = ?)
               AND (? = 0 OR route_id = ?)'
        );
        if (!$stmt) {
            continue;
        }

        $stmt->bind_param('issii', $userId, $rawImage, $rawImage, $routeId, $routeId);
        $stmt->execute();
        $deleted += (int)$stmt->affected_rows;
        $stmt->close();
        continue;
    }

    if ($type === 'Freewalk') {
        $stmt = $db->prepare(
            'DELETE FROM user_freewalk_images
             WHERE user_id = ?
               AND image_file = ?
               AND (? = 0 OR route_id = ?)'
        );
        if (!$stmt) {
            continue;
        }

        $stmt->bind_param('isii', $userId, $rawImage, $routeId, $routeId);
        $stmt->execute();
        $deleted += (int)$stmt->affected_rows;
        $stmt->close();
        continue;
    }
}

echo $deleted > 0 ? 'success' : 'error';
