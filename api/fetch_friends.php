<?php

require_once __DIR__ . '/../includes/config.php';

// Database config
$db = goguide_db(); 
if ($db->connect_error) { 
    die("Unable to connect database: " . $db->connect_error); 
}

$query = $_GET['query'] ?? '';
$sql = "SELECT id, first_name, last_name, picture, hometown FROM users 
        WHERE CONCAT(first_name, ' ', last_name) LIKE ? AND public_profile=1 LIMIT 20";
$stmt = $db->prepare($sql);
$param = "%$query%";
$stmt->bind_param("s", $param);
$stmt->execute();
$result = $stmt->get_result();

$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}
echo json_encode($users);
