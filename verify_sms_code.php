<?php
session_start();

// ✅ Show all errors (development only)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

// ✅ DB config
require_once __DIR__ . '/includes/config.php';

if ($db->connect_error) {
    echo json_encode(['status' => 'error', 'message' => 'DB connection failed']);
    exit;
}

// ✅ Get and parse input
$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

$rawPhone = $data['phone'] ?? '';
$code = trim($data['code'] ?? '');

// ✅ Normalise phone to +44 format
$numericPhone = preg_replace('/[^0-9]/', '', $rawPhone);
$numericPhone = ltrim($numericPhone, '0');
$formattedPhone = '+44' . $numericPhone;

// ✅ Check if code matches
$stmt = $db->prepare("SELECT * FROM sms_codes WHERE phone = ? AND code = ? AND created_at > NOW() - INTERVAL 10 MINUTE");
$stmt->bind_param("ss", $formattedPhone, $code);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode([
        'status' => 'fail',
        'message' => 'Code not found or expired',
        'debug' => [
            'phone' => $formattedPhone,
            'code' => $code
        ]
    ]);
    exit;
}
$stmt->close();

// ✅ Delete used code
$delStmt = $db->prepare("DELETE FROM sms_codes WHERE phone = ?");
$delStmt->bind_param("s", $formattedPhone);
$delStmt->execute();
$delStmt->close();

// ✅ Look up user
$userId = null;
$userStmt = $db->prepare("SELECT id FROM users WHERE mobile = ? LIMIT 1");
$userStmt->bind_param("s", $formattedPhone);
$userStmt->execute();
$userStmt->bind_result($userId);
$userStmt->fetch();
$userStmt->close();

if (!$userId) {
    echo json_encode([
        'status' => 'unregistered',
        'message' => 'User not found',
        'debug' => [
            'phone' => $formattedPhone
        ]
    ]);
    exit;
}

// ✅ Start session
$_SESSION['user_id'] = $userId;

// ✅ Generate session token
$SessionToken = bin2hex(random_bytes(32));
$expireTime = date('Y-m-d H:i:s', strtotime('+1 year'));

$tokenStmt = $db->prepare("INSERT INTO session_tokens (user_id, session_token, login_type, admin, expires, username) VALUES (?, ?, 'phone', 'User', ?, ?)");
$tokenStmt->bind_param("isss", $userId, $SessionToken, $expireTime, $formattedPhone);
$tokenStmt->execute();
$tokenStmt->close();

setcookie("tkn", $SessionToken, [
  'expires' => time() + (3600 * 24 * 365),
  'path' => '/',
  'secure' => true,           // ✅ required on HTTPS
  'httponly' => false,        // ✅ allow access from JavaScript if needed
  'samesite' => 'None'        // ✅ required for iOS WebView compatibility
]);


echo json_encode(['status' => 'success']);
exit;
