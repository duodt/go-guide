<?php
require_once __DIR__ . "/includes/db.php";

$id = (int)($_POST['id'] ?? 0);
if (!$id) exit;

$stmt = $db->prepare("
  UPDATE user_notifications
  SET is_read = 1
  WHERE id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->close();