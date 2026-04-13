<?php 

require_once __DIR__ . '/includes/config.php';

$conn = goguide_db();
if ($conn->connect_error) {
    http_response_code(500);
    echo "Database connection failed";
    exit;
}


$user_token = $_COOKIE['tkn'] ?? '';

$user_logged_in = null;
if (!empty($user_token)) {
    $result402 = mysqli_query($conn, "SELECT * FROM session_tokens WHERE session_token='$user_token'") or die('Error: ' . mysqli_error($conn));
    $row = mysqli_fetch_array($result402);
    if ($row && isset($row['user_id'])) {
        $user_logged_in = $row['user_id'];
    }
}


// Ensure the uploads directory exists
$uploadDir = 'uploads/map-features/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

// Get form values
$name = $_POST['landmark_name'] ?? '';
$latitude = $_POST['latitude'] ?? '';
$longitude = $_POST['longitude'] ?? '';
$type = $_POST['landmark_type'] ?? '';
$imagePath = null;

// Handle image upload
if (isset($_FILES['landmark_image']) && $_FILES['landmark_image']['error'] === UPLOAD_ERR_OK) {
    $tmpName = $_FILES['landmark_image']['tmp_name'];
    $originalName = basename($_FILES['landmark_image']['name']);
    $ext = pathinfo($originalName, PATHINFO_EXTENSION);
    $safeName = uniqid('landmark_', true) . '.' . $ext;
    $destination = $uploadDir . $safeName;

    if (move_uploaded_file($tmpName, $destination)) {
        $imagePath = 'https://app.local-tourist.co.uk/new/' . $destination;
    } else {
        http_response_code(500);
        echo "Image upload failed.";
        exit;
    }
}

// Prepare and execute insert
$stmt = $conn->prepare("INSERT INTO landmarks (name, latitude, longitude, image_path, landmark_type, approved, user_id) VALUES (?, ?, ?, ?, ?, 0, ?)");
$stmt->bind_param("sddssi", $name, $latitude, $longitude, $imagePath, $type, $user_logged_in);

if ($stmt->execute()) {
    echo "success";
} else {
    http_response_code(500);
    echo "Database insert failed.";
}

$stmt->close();
$conn->close();
?>
