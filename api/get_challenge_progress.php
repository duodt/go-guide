<?php
require_once 'includes/db.php';
require_once 'challenge_calculations.php';

$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) {
    echo json_encode(['success' => false]);
    exit;
}

$sess = mysqli_query($db, "SELECT * FROM session_tokens WHERE session_token='$user_token'");
$row  = mysqli_fetch_assoc($sess);
$userId = (int)($row["user_id"] ?? 0);

$challengeId = (int)($_GET['challenge_id'] ?? 0);

if (!$userId || !$challengeId) {
    echo json_encode(['success' => false]);
    exit;
}

$res = $db->prepare("SELECT * FROM challenges WHERE id = ?");
$res->bind_param("i", $challengeId);
$res->execute();
$challenge = $res->get_result()->fetch_assoc();

$progress = calculateChallengeProgress($db, $userId, $challenge);

echo json_encode([
    'success' => true,
    'completed' => (int)$progress['completed'],
    'total' => (int)$progress['total']
]);