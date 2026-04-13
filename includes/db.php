<?php
require_once __DIR__ . '/config.php';

$user_token = $_COOKIE['tkn'] ?? '';

$result402 = mysqli_query($db, "SELECT * FROM session_tokens WHERE session_token='$user_token'") or die('Error: ' . mysqli_error($db));
$row = mysqli_fetch_array($result402);
$user_logged_in = (int)($row['user_id'] ?? 0);
$userId=$user_logged_in;
if (!$user_logged_in) {
    header("Location: onboard.php");
    exit;
}
