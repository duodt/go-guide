<?php

require_once __DIR__ . '/../config.php';

if (!function_exists('goguide_default_profile_picture')) {
    function goguide_default_profile_picture(): string
    {
        return 'https://local-tourist.co.uk/app2/assets/images/avatar/avatar.jpg';
    }
}

if (!function_exists('goguide_absolute_asset_url')) {
    function goguide_absolute_asset_url(string $path): string
    {
        if ($path === '') {
            return $path;
        }

        if (preg_match('/^https?:\/\//i', $path)) {
            return $path;
        }

        return 'https://app.local-tourist.co.uk/new/' . ltrim($path, '/');
    }
}

if (!function_exists('goguide_user_by_id')) {
    function goguide_user_by_id(int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }

        $db = goguide_db();
        $stmt = $db->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        return $row ?: null;
    }
}

function goguide_user_display_picture(array $user): string
{
    $picture = (string)($user['picture'] ?? '');
    $approved = (int)($user['profile_pic_approved'] ?? 1);

    if ($picture === '' || $approved === 0) {
        return goguide_default_profile_picture();
    }

    return $picture;
}

function goguide_user_latest_profile_picture(int $userId, ?string $fallback = null): array
{
    $fallback = $fallback ?: goguide_default_profile_picture();

    $db = goguide_db();
    $stmt = $db->prepare(
        'SELECT file_url, approved
         FROM user_profile_pics
         WHERE user_id = ?
           AND (image_deleted IS NULL OR image_deleted = 0)
         ORDER BY id DESC
         LIMIT 1'
    );

    if (!$stmt) {
        return [
            'file_url' => goguide_absolute_asset_url($fallback),
            'approved' => 1,
        ];
    }

    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if (!$row) {
        return [
            'file_url' => goguide_absolute_asset_url($fallback),
            'approved' => 1,
        ];
    }

    return [
        'file_url' => goguide_absolute_asset_url((string)($row['file_url'] ?? $fallback)),
        'approved' => (int)($row['approved'] ?? 1),
    ];
}

function goguide_user_follow_counts(int $userId): array
{
    $db = goguide_db();
    $counts = [
        'followers' => 0,
        'following' => 0,
    ];

    $stmt = $db->prepare('SELECT COUNT(*) AS total FROM user_follows WHERE followed_id = ?');
    if ($stmt) {
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $counts['followers'] = (int)($row['total'] ?? 0);
        $stmt->close();
    }

    $stmt = $db->prepare('SELECT COUNT(*) AS total FROM user_follows WHERE follower_id = ?');
    if ($stmt) {
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $counts['following'] = (int)($row['total'] ?? 0);
        $stmt->close();
    }

    return $counts;
}

function goguide_user_contribution_counts(int $userId): array
{
    $db = goguide_db();

    $reviewCount = 0;
    $photoCount = 0;

    $stmt = $db->prepare(
        "SELECT COUNT(*) AS count
         FROM walking_route_ratings
         WHERE user_id = ?
           AND review IS NOT NULL
           AND review != ''"
    );
    if ($stmt) {
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $reviewCount += (int)($row['count'] ?? 0);
        $stmt->close();
    }

    $stmt = $db->prepare(
        "SELECT COUNT(*) AS count
         FROM company_reviews
         WHERE user_id = ?
           AND review IS NOT NULL
           AND review != ''"
    );
    if ($stmt) {
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $reviewCount += (int)($row['count'] ?? 0);
        $stmt->close();
    }

    $stmt = $db->prepare(
        'SELECT COUNT(*) AS count
         FROM route_pics
         WHERE user_id = ?
           AND approved = 1
           AND (image_deleted IS NULL OR image_deleted = 0)'
    );
    if ($stmt) {
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $photoCount = (int)($row['count'] ?? 0);
        $stmt->close();
    }

    return [
        'review_count' => $reviewCount,
        'photo_count' => $photoCount,
    ];
}
