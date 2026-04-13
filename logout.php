<?php

require_once __DIR__ . '/includes/config.php';

session_start();


function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';

    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[random_int(0, $charactersLength - 1)];
    }

    return $randomString;
}

$R=generateRandomString();


// DB config (optional for token deletion)
$db = goguide_db();

// Remove session token from DB (optional security)
if (isset($_COOKIE['tkn'])) {
    $token = $_COOKIE['tkn'];

    $stmt = $db->prepare("DELETE FROM session_tokens WHERE session_token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $stmt->close();
}

// Destroy PHP session
$_SESSION = [];
session_destroy();

// Remove the token cookie
setcookie("tkn", "", time() - 3600, "/");

// Redirect to login screen
header("Location: app-login.php?R=$R");
exit;
