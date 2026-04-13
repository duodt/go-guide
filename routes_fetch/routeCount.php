<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/config.php';

if ($db->connect_error) {
    echo json_encode(["count" => 0]);
    exit;
}

$result = $db->query("SELECT COUNT(*) as total FROM routes WHERE enabled = 1");
$row = $result->fetch_assoc();
echo json_encode(["count" => $row['total']]);
