<?php

require_once __DIR__ . '/includes/config.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
ini_set('display_errors', 1);
error_reporting(E_ALL);

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

$db = goguide_db();
$db->set_charset("utf8mb4");

/* Validate Session */
$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) {
    die("Not logged in");
}

$stmt = $db->prepare("SELECT user_id FROM session_tokens WHERE session_token=?");
$stmt->bind_param("s", $user_token);
$stmt->execute();
$stmt->bind_result($user_id);
$stmt->fetch();
$stmt->close();

if (!$user_id) {
    die("Invalid session");
}

/* Fetch current mobile so we can move it */
$current_mobile = null;
$stmt = $db->prepare("SELECT mobile FROM users WHERE id=? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($current_mobile);
$stmt->fetch();
$stmt->close();

/*
  Deactivate Account + move mobile to deactivated_mobile_number and clear mobile
  NOTE: requires users.deactivated_mobile_number column AND users.mobile must allow NULL
*/
$stmt = $db->prepare("
    UPDATE users
    SET enabled = 0,
        deactivated = 1,
        deactivated_at = NOW(),
        deactivated_mobile_number = ?,
        mobile = NULL
    WHERE id = ?
");
$stmt->bind_param("si", $current_mobile, $user_id);
$stmt->execute();
$stmt->close();

/* Invalidate Sessions */
$stmt = $db->prepare("DELETE FROM session_tokens WHERE user_id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->close();

/* Clear cookie */
setcookie("tkn", "", time() - 3600, "/");
?>
<!DOCTYPE html>
<html>
<body>
<script>
if (window.parent) {
  window.parent.postMessage({ type: "account-deactivated" }, "*");
}
</script>
</body>
</html>