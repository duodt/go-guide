<?php

require_once __DIR__ . '/includes/config.php';

session_start();

// Show errors (for dev)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// DB config
$db = goguide_db(); 
if ($db->connect_error) { 
    die("Unable to connect to database: " . $db->connect_error); 
}

// Get POST JSON input
$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

$phone = $data['phone'] ?? '';
$code = $data['code'] ?? '';

// ✅ Normalise phone to +44 format
$formattedPhone = goguide_normalize_phone((string)$phone);
if ($formattedPhone === '') {
    echo json_encode([
        'status' => 'fail',
        'message' => 'Invalid mobile number'
    ]);
    exit;
}

// ✅ Check the code
$stmt = $db->prepare("SELECT * FROM sms_codes WHERE phone = ? AND code = ? AND created_at > NOW() - INTERVAL 10 MINUTE");
$stmt->bind_param("ss", $formattedPhone, $code);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode([
        'status' => 'fail',
        'message' => 'Incorrect or expired code'
    ]);
    exit;
}

// ✅ Delete used code
$stmt = $db->prepare("DELETE FROM sms_codes WHERE phone = ?");
$stmt->bind_param("s", $formattedPhone);
$stmt->execute();

// ✅ Mark phone as verified for the final registration step
$_SESSION['pending_registration_phone'] = $formattedPhone;
$_SESSION['pending_registration_verified_at'] = time();

echo json_encode([
    'status' => 'success',
    'phone' => $formattedPhone
]);
?>
