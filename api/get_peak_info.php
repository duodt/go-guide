<?php
// Connect to DB (mysqli)
require_once __DIR__ . '/../includes/config.php';

if ($db->connect_error) {
    die("Connection failed: " . $db->connect_error);
}

// Get session token from cookie
$user_token = $_COOKIE['tkn'] ?? '';
if (empty($user_token)) {
    http_response_code(403);
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

// Get user ID from session_tokens
$user_token = $db->real_escape_string($user_token);
$result = $db->query("SELECT user_id FROM session_tokens WHERE session_token = '$user_token'");
if (!$result || $result->num_rows === 0) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid session']);
    exit;
}
$row = $result->fetch_assoc();
$userId = (int)$row['user_id'];

// Get the full peak name (with elevation) from query
$peak = $_GET['peak_id'] ?? '';
if (empty($peak)) {
    http_response_code(400);
    echo json_encode(['error' => 'No peak specified']);
    exit;
}

// Clean the peak name for LIKE
$peak = trim($peak);
$likePeak = $db->real_escape_string("%$peak%");

file_put_contents('debug.log', "User ID: $userId\n", FILE_APPEND);
file_put_contents('debug.log', "Looking for peak: $peak\n", FILE_APPEND);

$peakId = intval($_GET['peak_id'] ?? 0);

$query = "SELECT r.name, ura.datetime 
          FROM user_route_activity ura 
          JOIN routes r ON ura.route_id = r.id 
          WHERE ura.user_id = $userId 
            AND ura.log_peaks = 1 
            AND FIND_IN_SET($peakId, ura.peaks_covered)
          ORDER BY ura.datetime DESC";
$result = $db->query($query);
if (!$result) {
    file_put_contents('debug.log', "Query failed: " . $db->error . "\n", FILE_APPEND);
    http_response_code(500);
    echo json_encode(['error' => 'Query failed']);
    exit;
}

$html = '';
if ($result->num_rows > 0) {
    $html .= '<div style="margin-top: 10px; font-weight: normal;">Completed Routes:</div>';
    while ($row = $result->fetch_assoc()) {
        $name = htmlspecialchars($row['name'] ?? 'Unnamed route');
        $datetimeRaw = $row['datetime'] ?? '';
        $date = $datetimeRaw ? date("j M Y", strtotime($datetimeRaw)) : 'Unknown date';

        $html .= "<div style='margin-top: 8px;background: white;
            border: 1px solid #ddd;
            border-radius: 10px;
            padding: 10px 15px;'>"
               . "<strong>🏔 $name</strong><br>"
               . "<small>📅 Completed on <strong>$date</strong></small>"
               . "</div>";
    }
}
 else {
    $html .= '<div>No completed routes found for this peak.</div>';
}

header('Content-Type: application/json');
echo json_encode(['html' => $html]);
file_put_contents('debug.log', "Found " . $result->num_rows . " matches\n", FILE_APPEND);
