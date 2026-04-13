<?php
require_once __DIR__ . '/includes/config.php';

$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) {
  echo json_encode(["error" => "Not logged in"]);
  exit;
}

$res = $db->query("SELECT user_id FROM session_tokens WHERE session_token = '$user_token'");
$row = $res->fetch_assoc();
$user_id = (int)($row['user_id'] ?? 0);

if (!$user_id) {
  echo json_encode(["error" => "Invalid session"]);
  exit;
}

$new_status = ($_POST['public_profile'] == '1') ? 1 : 0;
$db->query("UPDATE users SET public_profile = $new_status WHERE id = $user_id");

echo json_encode(["success" => true, "public_profile" => $new_status]);
?>
