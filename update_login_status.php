<?php
require_once __DIR__ . '/includes/config.php';

header('Content-Type: application/json');

$user_token=$_COOKIE['tkn'];

$result402=mysqli_query($db, "SELECT * FROM session_tokens where session_token='$user_token'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result402);										 
$user_logged_in =$row ['user_id']; 

// Log entire POST request
error_log("🔹 Received POST data: " . json_encode($_POST));

$request_token = $_POST['request_token'] ?? '';
$status = $_POST['status'] ?? '';

if (!$request_token || !in_array($status, ['confirmed', 'rejected'])) {
    error_log("🚨 ERROR: Invalid request parameters. Received: " . json_encode($_POST));
    echo json_encode(["success" => false, "error" => "Invalid request parameters. Received: " . json_encode($_POST)]);
    exit;
}

// Check if the token exists before updating
$checkQuery = "SELECT * FROM website_login_audit WHERE request_token = ?";
$checkStmt = $db->prepare($checkQuery);
$checkStmt->bind_param("s", $request_token);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows === 0) {
    error_log("🚨 ERROR: Request token '$request_token' not found in database.");
    echo json_encode(["success" => false, "error" => "Invalid request token: " . $request_token]);
    exit;
}

// Determine column to update
$column = ($status === 'confirmed') ? 'confirmed' : 'rejected';

// Update database
$sql = "UPDATE website_login_audit SET $column = 1 WHERE request_token = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("s", $request_token);

if ($stmt->execute()) {
    error_log("✅ SUCCESS: Login status updated in DB for token $request_token.");
    echo json_encode(["success" => true]);
} else {
    error_log("🚨 ERROR: Database update failed.");
    echo json_encode(["success" => false, "error" => $stmt->error]);
}

$stmt->close();
$db->close();
?>
