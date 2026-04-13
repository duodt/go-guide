<?php


require_once __DIR__ . '/includes/config.php';

// --- DB CONNECTION ---
$db = goguide_db();
if ($db->connect_errno) {
    http_response_code(500);
    die("db-connection-failed");
}

// --- INPUTS ---
$userId  = isset($_POST['user_id'])  ? intval($_POST['user_id'])  : 0;
$routeId = isset($_POST['route_id']) ? intval($_POST['route_id']) : 0;

if ($userId <= 0 || $routeId <= 0) {
    echo "missing-parameters";
    exit;
}

// --- WRAP OPERATIONS IN A TRANSACTION ---
$db->begin_transaction();

try {
    // 1. Mark ROUTE as deleted
    $stmt1 = $db->prepare("UPDATE routes SET deleted = 1 WHERE created_by = ? AND id = ?");
    $stmt1->bind_param("ii", $userId, $routeId);
    $stmt1->execute();
    $rows1 = $stmt1->affected_rows;
    $stmt1->close();

    // 2. Delete TRACKS belonging to the route
    $stmt2 = $db->prepare("DELETE FROM tracks WHERE route_id = ?");
    $stmt2->bind_param("i", $routeId);
    $stmt2->execute();
    $rows2 = $stmt2->affected_rows;
    $stmt2->close();

    // Commit transaction
    $db->commit();

    // Output result
    if ($rows1 > 0 || $rows2 > 0) {
        echo "success";
    } else {
        echo "no-matching-rows";
    }

} catch (Exception $e) {

    // Rollback on error
    $db->rollback();
    http_response_code(500);
    echo "error";
}

$db->close();
?>
