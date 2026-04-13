<?php
require_once 'includes/db.php';
session_start();

$user_token = $_COOKIE['tkn'] ?? '';

if (!$user_token) {
    echo json_encode(['success' => false]);
    exit;
}

$sess = mysqli_query($db, "SELECT * FROM session_tokens WHERE session_token='$user_token'");
$row  = mysqli_fetch_assoc($sess);
$userId = (int)($row["user_id"] ?? 0);

if (!$userId) {
    echo json_encode(['success' => false]);
    exit;
}


$challengeId = (int)$_POST['challenge_id'];

$stmt = $db->prepare("
    INSERT IGNORE INTO user_challenges (user_id, challenge_id)
    VALUES (?, ?)
");
$stmt->bind_param("ii", $userId, $challengeId);
$success = $stmt->execute();

echo json_encode(['success' => $success]);