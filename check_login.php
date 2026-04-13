<?php // Prevent caching issues (optional but useful)
header("Cache-Control: no-cache, must-revalidate");
header("Expires: Sat, 26 Jul 2098 05:00:00 GMT");

    
require_once __DIR__ . '/includes/config.php';

$user_token=$_COOKIE['tkn'];

$result402=mysqli_query($db, "SELECT * FROM session_tokens where session_token='$user_token'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result402);										 
$user_logged_in =$row ['user_id']; 


$sql_query = "SELECT * FROM website_login_audit 
WHERE user_id = '$user_logged_in' 
AND timestamp >= NOW() - INTERVAL 10 MINUTE AND confirmed IS NULL and rejected IS NULL
ORDER BY timestamp DESC LIMIT 1";

$webLogins = mysqli_query($db, $sql_query);
$response = ["sql_query" => $sql_query];

if ($row = mysqli_fetch_assoc($webLogins)) {
    // Format the date with suffix
    function formatDateWithSuffix($timestamp) {
        if (!$timestamp) return "Unknown";
        $dateObj = new DateTime($timestamp);
        $day = $dateObj->format('j');
        $month = $dateObj->format('F');
        $year = $dateObj->format('Y');
        $time = $dateObj->format('g:ia');

        $suffix = ($day % 10 == 1 && $day != 11) ? "st" :
                  (($day % 10 == 2 && $day != 12) ? "nd" :
                  (($day % 10 == 3 && $day != 13) ? "rd" : "th"));

        return "$day$suffix $month $year at $time";
    }

    $response["found"] = true;
    $response["request_token"] = $row['request_token'];
    $response["date"] = formatDateWithSuffix($row['timestamp']);
    $response["city"] = $row['city'] ?? "Unknown";
    $response["region"] = $row['region'] ?? "Unknown";
    $response["country"] = $row['country'] ?? "Unknown";
    $response["browser"] = $row['browser'] ?? "Unknown";
    $response["os"] = $row['os'] ?? "Unknown";
} else {
    $response["found"] = false;
}

echo json_encode($response, JSON_PRETTY_PRINT);
exit;
?>
