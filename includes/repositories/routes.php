<?php

require_once __DIR__ . '/../config.php';

function goguide_route_by_id(int $routeId): ?array
{
    if ($routeId <= 0) {
        return null;
    }

    $db = goguide_db();
    $stmt = $db->prepare('SELECT * FROM routes WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('i', $routeId);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $row ?: null;
}

function goguide_route_detail(int $routeId): ?array
{
    if ($routeId <= 0) {
        return null;
    }

    $db = goguide_db();
    $stmt = $db->prepare(
        "SELECT r.*, ml.location_name AS location_name
         FROM routes r
         LEFT JOIN master_locations ml ON ml.id = r.location_id
         WHERE r.id = ?
         LIMIT 1"
    );

    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('i', $routeId);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $row ?: null;
}
