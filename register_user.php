<?php

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

session_start();
header('Content-Type: application/json');

$db = goguide_db();
if ($db->connect_error) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed.']);
    exit;
}

$verifiedPhone = (string)($_SESSION['pending_registration_phone'] ?? '');
$verifiedAt = (int)($_SESSION['pending_registration_verified_at'] ?? 0);

if ($verifiedPhone === '' || $verifiedAt < (time() - 1800)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Please verify your phone number again before creating your account.'
    ]);
    exit;
}

$postedPhone = goguide_normalize_phone((string)($_POST['phone'] ?? ''));
$firstName = trim((string)($_POST['first_name'] ?? ''));
$lastName = trim((string)($_POST['last_name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$dob = trim((string)($_POST['dob'] ?? ''));
$userAgent = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
$now = date('Y-m-d H:i:s');

if ($postedPhone === '' || $postedPhone !== $verifiedPhone) {
    echo json_encode(['status' => 'error', 'message' => 'Phone verification no longer matches this signup.']);
    exit;
}

if ($firstName === '' || $lastName === '' || $email === '' || $dob === '') {
    echo json_encode(['status' => 'error', 'message' => 'Please complete all required fields.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status' => 'error', 'message' => 'Please enter a valid email address.']);
    exit;
}

$picturePath = 'uploads/default-profile.png';
$uploadedImage = false;

if (isset($_FILES['profile_pic']) && (int)$_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
    $ext = strtolower((string)pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
    $filename = uniqid('profile_', true) . ($ext !== '' ? '.' . $ext : '');
    $uploadDir = __DIR__ . '/uploads/profile_pics/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $targetFile = $uploadDir . $filename;
    if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $targetFile)) {
        $picturePath = 'uploads/profile_pics/' . $filename;
        $uploadedImage = true;
    }
}

$completeUser = null;
$stmt = $db->prepare("
    SELECT id, first_name, last_name, email
    FROM users
    WHERE mobile = ?
    ORDER BY id DESC
");
$stmt->bind_param('s', $postedPhone);
$stmt->execute();
$result = $stmt->get_result();
$placeholderIds = [];

while ($row = $result->fetch_assoc()) {
    $hasCompleteProfile = trim((string)($row['first_name'] ?? '')) !== ''
        && trim((string)($row['last_name'] ?? '')) !== ''
        && trim((string)($row['email'] ?? '')) !== '';

    if ($hasCompleteProfile) {
        $completeUser = $row;
        break;
    }

    $placeholderIds[] = (int)$row['id'];
}
$stmt->close();

if ($completeUser) {
    echo json_encode(['status' => 'error', 'message' => 'This mobile number is already registered.']);
    exit;
}

$stmt = $db->prepare("
    SELECT id
    FROM users
    WHERE email = ?
      AND email <> ''
      AND mobile <> ?
    ORDER BY id DESC
    LIMIT 1
");
$stmt->bind_param('ss', $email, $postedPhone);
$stmt->execute();
$emailConflict = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($emailConflict) {
    echo json_encode(['status' => 'error', 'message' => 'That email address is already in use.']);
    exit;
}

$userId = null;

if (!empty($placeholderIds)) {
    $userId = (int)$placeholderIds[0];
    $stmt = $db->prepare("
        UPDATE users SET
            oauth_provider = 'phone',
            first_name = ?,
            last_name = ?,
            email = ?,
            picture = ?,
            dob = ?,
            mobile = ?,
            enabled = 1,
            deactivated = 0,
            user_agent = ?,
            modified = ?
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->bind_param(
        'ssssssssi',
        $firstName,
        $lastName,
        $email,
        $picturePath,
        $dob,
        $postedPhone,
        $userAgent,
        $now,
        $userId
    );
    $stmt->execute();
    $stmt->close();
} else {
    $stmt = $db->prepare("
        INSERT INTO users (
            oauth_provider, first_name, last_name, email, picture, dob,
            created, modified, deactivated, mobile, enabled, marketting,
            user_agent, test_user, last_activity, profile_pic_approved, premium
        ) VALUES (
            'phone', ?, ?, ?, ?, ?, ?, ?, 0, ?, 1, 0, ?, 0, ?, 0, 0
        )
    ");
    $stmt->bind_param(
        'ssssssssss',
        $firstName,
        $lastName,
        $email,
        $picturePath,
        $dob,
        $now,
        $now,
        $postedPhone,
        $userAgent,
        $now
    );
    $stmt->execute();
    $userId = (int)$stmt->insert_id;
    $stmt->close();
}

if ($uploadedImage) {
    $stmt = $db->prepare("
        INSERT INTO user_profile_pics (user_id, file_url, approved)
        VALUES (?, ?, 0)
    ");
    $stmt->bind_param('is', $userId, $picturePath);
    $stmt->execute();
    $stmt->close();
}

$_SESSION['user_id'] = $userId;
goguide_create_session_token($userId, 'phone', $postedPhone);
unset($_SESSION['pending_registration_phone'], $_SESSION['pending_registration_verified_at']);

echo json_encode([
    'status' => 'success',
    'user_id' => $userId
]);
