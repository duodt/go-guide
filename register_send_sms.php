<?php

require_once __DIR__ . '/includes/config.php';

ob_start();
session_start();
header('Content-Type: application/json');

// -------------------- Generate 6-digit code --------------------
function generateCode($length = 6) {
    $digits = '0123456789';
    $out = '';
    for ($i = 0; $i < $length; $i++) {
        $out .= $digits[random_int(0, strlen($digits) - 1)];
    }
    return $out;
}
$Code = generateCode(6);

// -------------------- Read incoming JSON --------------------
$rawPostData = file_get_contents("php://input");
$decoded = json_decode($rawPostData, true);
$inputMobile = isset($decoded['phone']) ? trim($decoded['phone']) : '';

// -------------------- Validate input --------------------
if ($inputMobile === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'No mobile number provided.']);
    exit;
}

// -------------------- UK phone normalisation to E.164 --------------------
// Accepts +447..., 07..., 447..., 7...
$fullMobile = goguide_normalize_phone($inputMobile);
if ($fullMobile === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid mobile number.']);
    exit;
}

// -------------------- Database configuration --------------------
// -------------------- Connect to DB --------------------
$db = goguide_db(); 
if ($db->connect_error) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed.']);
    exit;
}

// -------------------- Reject already-completed accounts --------------------
$stmt = $db->prepare("
    SELECT id, first_name, last_name, email
    FROM users
    WHERE mobile = ?
    ORDER BY id DESC
");
$stmt->bind_param("s", $fullMobile);
$stmt->execute();
$existing = $stmt->get_result();
while ($row = $existing->fetch_assoc()) {
    $isComplete = trim((string)($row['first_name'] ?? '')) !== ''
        && trim((string)($row['last_name'] ?? '')) !== ''
        && trim((string)($row['email'] ?? '')) !== '';

    if ($isComplete) {
        http_response_code(409);
        echo json_encode(['status' => 'error', 'message' => 'This mobile number is already registered.']);
        $stmt->close();
        exit;
    }
}
$stmt->close();

// -------------------- Send SMS via ClickSend --------------------
try {
    $payload = [
        'messages' => [[
            'source' => 'php',
            // If alphanumeric sender ID isn't approved for UK on your account, remove 'from' to use your ClickSend number
            'from'   => 'GOGUIDE', 
            'to'     => $fullMobile,
            'body'   => "Your Go Guide registration code is $Code"
        ]]
    ];

    $ch = curl_init('https://rest.clicksend.com/v3/sms/send');
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Accept: application/json']);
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

    if ($httpCode === 401 || $httpCode === 403) {
        $msg = $resp['response_msg'] ?? $resp['error'] ?? 'Unauthorized';
        throw new Exception('ClickSend authorization failed: ' . $msg . '. Check username and API key.');
    }

    $ok = ($httpCode === 200) &&
          is_array($resp) &&
          (
              (isset($resp['response_code']) && strtoupper((string)$resp['response_code']) === 'SUCCESS') ||
              (isset($resp['http_code']) && (int)$resp['http_code'] === 200)
          );

    if (!$ok) {
        $errMsg = $resp['response_msg'] ?? $resp['error'] ?? ('HTTP ' . $httpCode);
        throw new Exception('ClickSend error: ' . $errMsg);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Failed to send SMS: ' . $e->getMessage()]);
    exit;
}

// -------------------- Save code in sms_codes table --------------------
$stmt = $db->prepare("INSERT INTO sms_codes (phone, code, created_at) VALUES (?, ?, NOW())");
$stmt->bind_param("ss", $fullMobile, $Code);
$stmt->execute();
$stmt->close();

// -------------------- Return success JSON --------------------
echo json_encode([
    'status'  => 'sent',
    // preserve your original response style but ensure correct E.164
    'mobile'  => ltrim($fullMobile, '+'), 
    'message' => "A 6 digit verification code has been sent to $inputMobile."
]);
