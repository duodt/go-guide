<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/repositories/users.php';

function goguide_cookie_token(): string
{
    return (string)($_COOKIE['tkn'] ?? '');
}

function goguide_session_user_id(?string $token = null): ?int
{
    $token = $token ?? goguide_cookie_token();
    if ($token === '') {
        return null;
    }

    $db = goguide_db();
    $stmt = $db->prepare('SELECT user_id FROM session_tokens WHERE session_token = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('s', $token);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if (!$row || empty($row['user_id'])) {
        return null;
    }

    return (int)$row['user_id'];
}

function goguide_auth_user(?string $redirect = null): ?array
{
    $token = goguide_cookie_token();
    $userId = goguide_session_user_id($token);

    if (!$userId) {
        if ($redirect !== null) {
            header('location:' . $redirect);
            exit;
        }

        return null;
    }

    $user = goguide_user_by_id($userId);
    if (!$user) {
        if ($redirect !== null) {
            header('location:' . $redirect);
            exit;
        }

        return null;
    }

    if (empty($user['picture'])) {
        $user['picture'] = goguide_default_profile_picture();
    }

    return [
        'token' => $token,
        'user_id' => $userId,
        'user' => $user,
    ];
}

function goguide_user_has_required_profile(array $user): bool
{
    $requiredFields = ['first_name', 'last_name', 'email', 'mobile'];

    foreach ($requiredFields as $field) {
        if (trim((string)($user[$field] ?? '')) === '') {
            return false;
        }
    }

    return true;
}

function goguide_profile_completion_url(): string
{
    return 'edit-profile.php?complete=1';
}

function goguide_require_complete_profile(array $user, ?string $redirect = null): void
{
    if (goguide_user_has_required_profile($user)) {
        return;
    }

    header('location:' . ($redirect ?? goguide_profile_completion_url()));
    exit;
}

function goguide_create_session_token(int $userId, string $loginType, string $username): string
{
    $db = goguide_db();
    $sessionToken = bin2hex(random_bytes(32));
    $expireTime = date('Y-m-d H:i:s', strtotime('+1 year'));

    $stmt = $db->prepare(
        'INSERT INTO session_tokens (user_id, session_token, login_type, admin, expires, username) VALUES (?, ?, ?, ?, ?, ?)'
    );

    if (!$stmt) {
        die('Unable to create session token.');
    }

    $admin = 'User';
    $stmt->bind_param('isssss', $userId, $sessionToken, $loginType, $admin, $expireTime, $username);
    $stmt->execute();
    $stmt->close();

    setcookie('tkn', $sessionToken, time() + (3600 * 24 * 364), '/');

    return $sessionToken;
}
