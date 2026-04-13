<?php

require_once __DIR__ . '/includes/config.php';

// --- DB config ---
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = goguide_db();
$db->set_charset('utf8mb4');

header('Content-Type: text/plain');

// --- Inputs ---
$userId     = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
// route_id can be empty for freewalks – treat as optional
$routeId    = (isset($_POST['route_id']) && $_POST['route_id'] !== '') ? (int)$_POST['route_id'] : null;
$routeToken = $_POST['route_token'] ?? '';
$kind       = $_POST['kind'] ?? ''; // "route" | "freewalk" | ""

if (!$userId || $routeToken === '') {
  http_response_code(400);
  echo "error";
  exit;
}

// tighten token a little
$routeToken = substr(preg_replace('/[^A-Za-z0-9_\-]/', '', $routeToken), 0, 128);

$totalDeleted = 0;

// Helper to run a DELETE with optional route_id condition
$deleteWithOptionalRouteId = function(mysqli $db, string $table, int $userId, string $token, ?int $routeId) use (&$totalDeleted) {
  $sql = "DELETE FROM {$table} WHERE user_id = ? AND route_token = ?";
  $types = "is";
  $args  = [$userId, $token];

  if ($routeId !== null) {
    $sql  .= " AND route_id = ?";
    $types .= "i";
    $args[] = $routeId;
  }

  $stmt = $db->prepare($sql);
  $stmt->bind_param($types, ...$args);
  $stmt->execute();
  $totalDeleted += $stmt->affected_rows;
  $stmt->close();
};

// --- 1) Tracking rows (always try route tracking) ---
$deleteWithOptionalRouteId($db, "user_route_tracking", $userId, $routeToken, $routeId);

// If you also have a freewalk tracking table, delete there too (only if it exists)
try {
  $chk = $db->query("SHOW TABLES LIKE 'user_freewalk_tracking'");
  if ($chk && $chk->num_rows) {
    $deleteWithOptionalRouteId($db, "user_freewalk_tracking", $userId, $routeToken, $routeId);
  }
  if ($chk) $chk->close();
} catch (Throwable $e) {
  // ignore if table doesn't exist / no perms
}

// --- 2) Activity rows ---
// Prefer the hinted table, but also try the other so we succeed even if `kind` wasn’t sent
$activityTables = ($kind === 'freewalk')
  ? ['user_freewalk_activity', 'user_route_activity']
  : ['user_route_activity', 'user_freewalk_activity'];

foreach ($activityTables as $t) {
  $deleteWithOptionalRouteId($db, $t, $userId, $routeToken, $routeId);
}

// If you ALSO want to remove any user photos linked to this walk, uncomment below:
// $stmt = $db->prepare("UPDATE route_pics SET image_deleted = 1 WHERE user_id = ? AND route_token = ?");
// $stmt->bind_param("is", $userId, $routeToken);
// $stmt->execute();
// $totalDeleted += $stmt->affected_rows;
// $stmt->close();

echo ($totalDeleted > 0) ? "success" : "error";
