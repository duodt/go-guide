<?php

require_once __DIR__ . '/includes/config.php';

// DB config
$db = goguide_db();

if ($db->connect_error) {
    http_response_code(500);
    die("Database connection failed: " . $db->connect_error);
}

// Required input
$token      = $_POST['Token'] ?? '';
$rating     = intval($_POST['rating'] ?? 0);
$review     = trim($_POST['details'] ?? '');
$tags       = trim($_POST['tags'] ?? '');
$difficulty = trim($_POST['difficulty'] ?? '');
$busy       = trim($_POST['busy'] ?? '');
$created_at = date("Y-m-d H:i:s");

// Validate token
if (!$token) {
    http_response_code(400);
    echo "Missing token.";
    exit;
}

// Get user + route from token
$res = $db->query("SELECT * FROM user_route_activity WHERE route_token = '$token' ORDER BY id DESC LIMIT 1");
if (!$res || $res->num_rows === 0) {
    http_response_code(404);
    echo "Invalid token.";
    exit;
}
$data = $res->fetch_assoc();
$userId  = $data['user_id'];
$routeId = $data['route_id'];
$$activityId = $data['id'];

// Save to walking_route_ratings
$stmt = $db->prepare("
    INSERT INTO walking_route_ratings 
    (route_id, user_id, rating, review, token, tags, difficulty, busy, created)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
");
$stmt->bind_param(
    "isissssss",
    $routeId,
    $userId,
    $rating,
    $review,
    $token,
    $tags,
    $difficulty,
    $busy,
    $created_at
);

if (!$stmt->execute()) {
    http_response_code(500);
    echo "Error saving review: " . $stmt->error;
    exit;
}

$ratingId = $stmt->insert_id;

// Handle image uploads
$uploaded = [];
if (!empty($_FILES['images']['name'][0])) {
    $uploadDir = __DIR__ . '/uploads/route_review_media/';
    $webPath = 'uploads/route_review_media/';
    $publicBaseUrl = 'https://app.local-tourist.co.uk/new/';

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    foreach ($_FILES['images']['tmp_name'] as $i => $tmpName) {
        $originalName = basename($_FILES['images']['name'][$i]);
        $extension = pathinfo($originalName, PATHINFO_EXTENSION);
        $safeName = 'img_' . time() . '_' . uniqid() . '.' . strtolower($extension);
        $targetPath = $uploadDir . $safeName;

        if (move_uploaded_file($tmpName, $targetPath)) {
            $filePath = $publicBaseUrl . $webPath . $safeName;
            $uploaded[] = $filePath;

            // Save to walking_route_rating_images
            $stmtImg = $db->prepare("INSERT INTO walking_route_rating_images (rating_id, file_path) VALUES (?, ?)");
            $stmtImg->bind_param("is", $ratingId, $filePath);
            $stmtImg->execute();
        }
    }
}

echo "Success\n";
echo "Rating ID: $ratingId\n";
echo "Route ID: $routeId\n";
echo "User ID: $userId\n";
?>
