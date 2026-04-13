<?php

require_once __DIR__ . '/includes/config.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');

// No SDK required for ClickSend; using cURL
// require('vendor/autoload.php'); // <- not needed now

// -------------------- DB credentials --------------------
// -------------------- Connect to DB --------------------
$db = goguide_db(); 
if ($db->connect_error) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit;
}

// -------------------- Get & validate input --------------------
$raw = file_get_contents("php://input");
$data = json_decode($raw, true);
$rawPhone = $data['phone'] ?? '';
$rawPhone = trim($rawPhone);

if (!$rawPhone) {
    echo json_encode(['status' => 'error', 'message' => 'Phone number missing']);
    exit;
}

// -------------------- UK phone normalisation to E.164 --------------------
// Accepts +447..., 07..., 447..., 7...
$formattedPhone = goguide_normalize_phone($rawPhone);

if ($formattedPhone === '') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid phone number']);
    exit;
}
// -------------------- Check if user exists --------------------
$checkUser = $db->prepare("
    SELECT id, enabled, deactivated 
    FROM users 
    WHERE mobile = ?
");
$checkUser->bind_param("s", $formattedPhone);
$checkUser->execute();
$checkUser->bind_result($userId, $enabled, $deactivated);
$checkUser->fetch();

if (!$userId) {
    echo json_encode([
        'status' => 'unregistered'
    ]);
    $checkUser->close();
    exit;
}

if ((int)$enabled === 0 || (int)$deactivated === 1) {
    echo json_encode([
        'status' => 'deactivated',
        'message' => 'No account exists with this mobile number.'
    ]);
    $checkUser->close();
    exit;
}

$checkUser->close();

// -------------------- Generate 6-digit code --------------------
$code = random_int(100000, 999999);

// -------------------- Clear previous codes --------------------
$stmtDelete = $db->prepare("DELETE FROM sms_codes WHERE phone = ?");
$stmtDelete->bind_param("s", $formattedPhone);
$stmtDelete->execute();
$stmtDelete->close();

// -------------------- Insert new code --------------------
$stmtInsert = $db->prepare("INSERT INTO sms_codes (phone, code, created_at) VALUES (?, ?, NOW())");
$stmtInsert->bind_param("ss", $formattedPhone, $code);
$stmtInsert->execute();
$stmtInsert->close();

// -------------------- Send SMS via ClickSend --------------------
try {
    $payload = [
        'messages' => [[
            'source' => 'php',
            // If your alphanumeric sender ID is approved, keep this.
            // Otherwise, remove 'from' to use your ClickSend number.
            'from'   => 'GOGUIDE',
            'to'     => $formattedPhone,
            'body'   => "Your Go Guide authentication code is: $code"
        ]]
    ];

    $ch = curl_init('https://rest.clicksend.com/v3/sms/send');
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_USERPWD, CLICKSEND_USERNAME . ':' . CLICKSEND_API_KEY);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        throw new Exception('cURL error: ' . $curlErr);
    }

    $resp = json_decode($response, true);

    // ClickSend typically returns HTTP 200 with {"http_code":200,"response_code":"SUCCESS", ...}
    $isOk = ($httpCode === 200)
        && is_array($resp)
        && (
            (isset($resp['response_code']) && strtoupper((string)$resp['response_code']) === 'SUCCESS')
            || (isset($resp['http_code']) && (int)$resp['http_code'] === 200)
        );

    if (!$isOk) {
        // Try to surface a useful error message
        $errMsg = $resp['response_msg'] ?? $resp['error'] ?? ('HTTP ' . $httpCode);
        throw new Exception('ClickSend error: ' . $errMsg);
    }

    echo json_encode([
        'status' => 'sent',
        'phone'  => $formattedPhone,
        'clicksend' => [
            'http_code'     => $resp['http_code'] ?? $httpCode,
            'response_code' => $resp['response_code'] ?? null,
            'response_msg'  => $resp['response_msg'] ?? null
        ]
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => $e->getMessage()
    ]);
}
?>
