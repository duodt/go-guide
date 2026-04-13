<?php

require_once __DIR__ . '/../includes/config.php';

$db = goguide_db();

if ($db->connect_error) {
    http_response_code(500);
    echo "DB connection failed: " . $db->connect_error;
    exit;
}

// Debug output container
echo "<pre style='font-size: 14px;'>";

// Grab inputs
$onesignalId = $_POST['onesignal_id'] ?? '(missing)';
$user_token = $_COOKIE['tkn'] ?? '(missing)';

echo "OneSignal ID: $onesignalId\n";
echo "User Token: $user_token\n";

// Validate inputs
if (strlen($onesignalId) < 10) {
    echo "❌ Invalid OneSignal ID";
    exit;
}
if ($user_token === '(missing)') {
    echo "❌ Cookie 'tkn' not found";
    exit;
}

// Look up user from token
$stmt = $db->prepare("SELECT user_id FROM session_tokens WHERE session_token = ?");
$stmt->bind_param("s", $user_token);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    echo "❌ No user found with this token";
    exit;
}

$user_id = $user['user_id'];
echo "✅ Found user ID: $user_id\n";

// Save OneSignal ID
$stmt = $db->prepare("UPDATE users SET player_id = ? WHERE id = ?");
$stmt->bind_param("si", $onesignalId, $user_id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    echo "✅ OneSignal ID updated successfully!";
} else {
    echo "⚠️ Nothing updated. (Maybe same ID already set)";
}

echo "</pre>";
