<?php
// skip_not_started.php
require_once __DIR__ . '/includes/config.php';

if ($db->connect_error) { 
    die("Unable to connect database: " . $db->connect_error); 
}

$Token = $_GET['Token'] ?? '';

if (!empty($Token)) {
    $stmt = $db->prepare("DELETE FROM user_route_activity WHERE route_token = ?");
    $stmt->bind_param("s", $Token);
    $stmt->execute();
}

// 🔹 Generate a random string for the redirect query parameter
$rand = bin2hex(random_bytes(5)); // e.g. "a7f3d9b2c1"

// Redirect safely back to routes with unique query string
header("Location: routeMap.php?=$rand&RouteSkipped=1");
exit;
?>
