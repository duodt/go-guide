<?php ob_start(); ?>

<meta name="viewport" content="width=device-width, initial-scale=1.0">
<div style="margin-top:50px;padding:20px">
<?php

print_r($_GET);

require_once __DIR__ . '/includes/config.php';

$user_token      = $_COOKIE['tkn'] ?? '';
$RouteID         = $_GET['ID'] ?? '';
$LogPeaks        = $_GET['LogPeaks'] ?? '';
$PausedSeconds   = $_GET['paused_seconds'] ?? 0;
$selectedPeaks   = $_GET['selected_peaks'] ?? [];
$TKN             = $_GET['Token'] ?? '';

$result402 = mysqli_query($db, "SELECT * FROM session_tokens WHERE session_token='$user_token'") or die('Error ' . mysqli_error($db));
$row = mysqli_fetch_array($result402);
$user_logged_in = $row['user_id'] ?? '';

$result403 = mysqli_query($db, "SELECT * FROM user_route_activity WHERE route_token='$TKN'") or die('Error ' . mysqli_error($db));
$row = mysqli_fetch_array($result403);
$Completed_ID = $row['id'] ?? '';

if (!is_array($selectedPeaks)) {
    $selectedPeaks = [$selectedPeaks];
}

$peaksCsv = $db->real_escape_string(implode(', ', $selectedPeaks));

echo "<br><br>Paused for $PausedSeconds<br><br>";
echo "UPDATE user_route_activity SET paused_seconds='$PausedSeconds', peaks_covered='$peaksCsv' WHERE route_token='$TKN'";

$sql13 = "UPDATE user_route_activity 
          SET paused_seconds='$PausedSeconds', peaks_covered='$peaksCsv' 
          WHERE route_token='$TKN'";

if ($db->query($sql13) === TRUE) {
    echo "<br><br>Updated OK";
} else {
    echo "<b>Error - " . $sql13 . "<br>" . $db->error;
}

//header("Location: activity.php?ID=$Completed_ID")
header("Location: activity.php");
exit;

?>
</div>