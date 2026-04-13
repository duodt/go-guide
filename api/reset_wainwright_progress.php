<?php
require_once __DIR__ . '/../includes/config.php';

$user_token = $_COOKIE['tkn'] ?? '';


$stmt = $pdo->prepare("SELECT user_id FROM session_tokens WHERE session_token = ?");
$stmt->execute([$user_token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || empty($user['user_id'])) {
    header("Location: onboard.php");
    exit;
}

$userId = (int)$user['user_id'];


echo "User ID: $userId<br>";

// ✅ Reset route activity
$stmt = $pdo->prepare("UPDATE user_route_activity SET peaks_covered = '' WHERE user_id = ?");
$stmt->execute([$userId]);

// ✅ Delete manual peaks
$stmt = $pdo->prepare("DELETE FROM manual_peaks WHERE user_id = ?");
$stmt->execute([$userId]);

header("Location: wainwrights.php");
exit;
