<?php

require_once __DIR__ . '/includes/config.php';

header('Content-Type: application/json');

// --------------------
// DB CONNECTION
// --------------------
$db = goguide_db();
if ($db->connect_error) {
    echo json_encode(['success' => false, 'error' => 'DB connection failed']);
    exit;
}
$db->set_charset("utf8mb4");

// --------------------
// AUTH
// --------------------
$user_token = $_COOKIE['tkn'] ?? '';
$route_id   = (int)($_POST['route_id'] ?? 0);

if (!$user_token || $route_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Missing data']);
    exit;
}

// Validate session
$sess = $db->prepare("SELECT user_id FROM session_tokens WHERE session_token = ?");
$sess->bind_param("s", $user_token);
$sess->execute();
$res = $sess->get_result()->fetch_assoc();

$user_id = (int)($res['user_id'] ?? 0);
if ($user_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

// Validate ownership + get route_token from the user's activity
$own = $db->prepare("
  SELECT id, route_id, route_token
  FROM user_route_activity
  WHERE route_id = ? AND user_id = ?
  ORDER BY id DESC
  LIMIT 1
");
$own->bind_param("ii", $route_id, $user_id);
$own->execute();
$row = $own->get_result()->fetch_assoc();

if (!$row) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$route_token = trim($row['route_token'] ?? '');



// --------------------
// DELETE IMAGES (DB ONLY, KEEP FILES)
// --------------------
if (!empty($_POST['delete_images']) && is_array($_POST['delete_images'])) {

    foreach ($_POST['delete_images'] as $imgId) {
        $imgId = (int)$imgId;
        if ($imgId <= 0) continue;

        // fetch image path first
        $imgRes = $db->prepare("
          SELECT image_file 
          FROM route_pics 
          WHERE id = ? AND route_id = ?
        ");
        $imgRes->bind_param("ii", $imgId, $route_id);
        $imgRes->execute();
        $imgRow = $imgRes->get_result()->fetch_assoc();

        if (!$imgRow) continue;

        $imgPath = $imgRow['image_file'];

        // delete DB row (leave file on disk)
        $del = $db->prepare("
          DELETE FROM route_pics 
          WHERE id = ? AND route_id = ?
        ");
        $del->bind_param("ii", $imgId, $route_id);
        $del->execute();

        // clear preview_image if it pointed to this image
        $clear = $db->prepare("
          UPDATE routes
          SET preview_image = NULL
          WHERE id = ? AND preview_image = ?
        ");
        $clear->bind_param("is", $route_id, $imgPath);
        $clear->execute();
    }
}

// --------------------
// IMAGE UPLOADS → route_pics
// --------------------
$uploadDir  = dirname(__DIR__) . "/new/uploads/route_pics/";
$publicPath = "/uploads/route_pics/";

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

if (!empty($_FILES['images']['name'][0])) {

    foreach ($_FILES['images']['tmp_name'] as $i => $tmp) {

        if (!is_uploaded_file($tmp)) continue;

        $origName = $_FILES['images']['name'][$i];
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        if (!in_array($ext, ['jpg','jpeg','png','webp','heic'])) continue;

        $filename = uniqid('rp_', true) . '.' . $ext;
        $dest = $uploadDir . $filename;

        if (!move_uploaded_file($tmp, $dest)) continue;

        $ins = $db->prepare("
  INSERT INTO route_pics
    (user_id, route_id, route_token, image_file, approved, moderated)
  VALUES (?, ?, ?, ?, 1, 1)
");

$path = $publicPath . $filename;
$ins->bind_param("iiss", $user_id, $route_id, $route_token, $path);
$ins->execute();
    }
}

// --------------------
// RESPONSE
// --------------------
echo json_encode([
    'success' => true
]);
