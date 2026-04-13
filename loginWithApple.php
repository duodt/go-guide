<?php

session_start();

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

$idToken = (string)($_POST['id_token'] ?? '');
$userJson = $_POST['user'] ?? null;

if ($idToken === '') {
    echo 'Missing Apple token';
    exit;
}

$parts = explode('.', $idToken);
if (count($parts) < 2) {
    echo 'Invalid Apple token';
    exit;
}

$payload = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);
if (!is_array($payload)) {
    echo 'Invalid Apple token payload';
    exit;
}

$oauthUid = (string)($payload['sub'] ?? '');
$email = trim((string)($payload['email'] ?? ''));
$firstName = '';
$lastName = '';

if ($userJson) {
    $user = json_decode((string)$userJson, true);
    if (is_array($user)) {
        $firstName = trim((string)($user['name']['firstName'] ?? ''));
        $lastName = trim((string)($user['name']['lastName'] ?? ''));
        $email = trim((string)($user['email'] ?? $email));
    }
}

if ($oauthUid === '') {
    echo 'Invalid Apple account';
    exit;
}

$db = goguide_db();
$now = date('Y-m-d H:i:s');

if (($firstName === '' || $lastName === '') && $email !== '') {
    $stmt = $db->prepare('SELECT first_name, last_name FROM apple_users WHERE email = ? ORDER BY user_id DESC LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $appleUser = $stmt->get_result()->fetch_assoc() ?: [];
        $stmt->close();

        $firstName = $firstName !== '' ? $firstName : trim((string)($appleUser['first_name'] ?? ''));
        $lastName = $lastName !== '' ? $lastName : trim((string)($appleUser['last_name'] ?? ''));
    }
}

$userId = null;

$stmt = $db->prepare('SELECT id, first_name, last_name, email, mobile FROM users WHERE oauth_provider = ? AND oauth_uid = ? LIMIT 1');
$provider = 'apple';
$stmt->bind_param('ss', $provider, $oauthUid);
$stmt->execute();
$existingUser = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$existingUser && $email !== '') {
    $stmt = $db->prepare('SELECT id, first_name, last_name, email, mobile FROM users WHERE oauth_provider = ? AND email = ? LIMIT 1');
    $stmt->bind_param('ss', $provider, $email);
    $stmt->execute();
    $existingUser = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if ($existingUser) {
    $userId = (int)$existingUser['id'];
    $firstName = $firstName !== '' ? $firstName : trim((string)($existingUser['first_name'] ?? ''));
    $lastName = $lastName !== '' ? $lastName : trim((string)($existingUser['last_name'] ?? ''));
    $email = $email !== '' ? $email : trim((string)($existingUser['email'] ?? ''));

    $stmt = $db->prepare("
        UPDATE users SET
            oauth_uid = ?,
            first_name = ?,
            last_name = ?,
            email = ?,
            modified = ?
        WHERE id = ?
    ");
    $stmt->bind_param('sssssi', $oauthUid, $firstName, $lastName, $email, $now, $userId);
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

    header('Location: complete-social-signup.php');
    exit;
}

if ($email !== '' && ($firstName !== '' || $lastName !== '')) {
    $stmt = $db->prepare('SELECT user_id FROM apple_users WHERE email = ? LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $knownAppleUser = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$knownAppleUser) {
            $stmt = $db->prepare('INSERT INTO apple_users (user_id, email, first_name, last_name) VALUES (?, ?, ?, ?)');
            if ($stmt) {
                $stmt->bind_param('isss', $userId, $email, $firstName, $lastName);
                $stmt->execute();
                $stmt->close();
            }
        }
    }
}

$_SESSION['user_id'] = $userId;
goguide_create_session_token($userId, 'apple', $email !== '' ? $email : $oauthUid);

$user = goguide_user_by_id($userId) ?? [];
$target = goguide_user_has_required_profile($user)
    ? 'routeMap.php'
    : goguide_profile_completion_url();

header('Location: ' . $target);
exit;
