<?php

session_start();

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

$rawData = file_get_contents('php://input');
$data = json_decode($rawData, true);

$idToken = (string)($data['id_token'] ?? '');
if ($idToken === '') {
    echo 'No ID token provided.';
    exit;
}

$parts = explode('.', $idToken);
if (count($parts) < 2) {
    echo 'Invalid ID token.';
    exit;
}

$decoded = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);
if (!is_array($decoded)) {
    echo 'Invalid ID token payload.';
    exit;
}

$oauthUid = (string)($decoded['sub'] ?? '');
$email = trim((string)($decoded['email'] ?? ($data['email'] ?? '')));
$firstName = trim((string)($data['first_name'] ?? ''));
$lastName = trim((string)($data['last_name'] ?? ''));

if ($oauthUid === '') {
    echo 'Invalid Apple account.';
    exit;
}

$db = goguide_db();
$now = date('Y-m-d H:i:s');
$provider = 'apple';
$userId = null;

$stmt = $db->prepare('SELECT id, first_name, last_name, email FROM users WHERE oauth_provider = ? AND oauth_uid = ? LIMIT 1');
$stmt->bind_param('ss', $provider, $oauthUid);
$stmt->execute();
$existingUser = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($existingUser) {
    $userId = (int)$existingUser['id'];
    $firstName = $firstName !== '' ? $firstName : trim((string)($existingUser['first_name'] ?? ''));
    $lastName = $lastName !== '' ? $lastName : trim((string)($existingUser['last_name'] ?? ''));
    $email = $email !== '' ? $email : trim((string)($existingUser['email'] ?? ''));

    $stmt = $db->prepare('UPDATE users SET first_name = ?, last_name = ?, email = ?, modified = ? WHERE id = ?');
    $stmt->bind_param('ssssi', $firstName, $lastName, $email, $now, $userId);
    $stmt->execute();
    $stmt->close();
} else {
    $_SESSION['pending_oauth_signup'] = [
        'provider' => 'apple',
        'oauth_uid' => $oauthUid,
        'first_name' => $firstName,
        'last_name' => $lastName,
        'email' => $email,
        'picture' => '',
    ];

    header('Location: /new/complete-social-signup.php');
    exit;
}

$_SESSION['user_id'] = $userId;
goguide_create_session_token($userId, 'apple', $email !== '' ? $email : $oauthUid);

$user = goguide_user_by_id($userId) ?? [];
$target = goguide_user_has_required_profile($user)
    ? '/new/routeMap.php'
    : '/new/' . goguide_profile_completion_url();

header('Location: ' . $target);
exit;
