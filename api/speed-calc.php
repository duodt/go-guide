<?php

require_once __DIR__ . '/../includes/config.php';

// Database configuration 
// Create connection and select DB 
$conn = goguide_db(); 
 
if ($db->connect_error) { 
    die("Unable to connect database: " . $db->connect_error); 
} 


// Function to calculate the distance between two coordinates in kilometers
function haversineGreatCircleDistance($lat1, $lon1, $lat2, $lon2, $earthRadius = 6371) {
    $lat1 = deg2rad($lat1);
    $lon1 = deg2rad($lon1);
    $lat2 = deg2rad($lat2);
    $lon2 = deg2rad($lon2);

    $latDelta = $lat2 - $lat1;
    $lonDelta = $lon2 - $lon1;

    $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
      cos($lat1) * cos($lat2) * pow(sin($lonDelta / 2), 2)));
    return $angle * $earthRadius;
}

$share_token = isset($_GET['sharetoken']) ? $_GET['sharetoken'] : '';

if (empty($share_token)) {
    die("Share token is missing.");
}

$sql = "SELECT * FROM user_live_location WHERE share_token = ? ORDER BY date_time";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Database query preparation failed: " . $conn->error);
}

$stmt->bind_param("s", $share_token);
$stmt->execute();
$result = $stmt->get_result();

$locations = [];
while ($row = $result->fetch_assoc()) {
    $locations[] = $row;
}

$stmt->close();

// Set this flag to true for debugging purposes
$debug = false;
?>

     
        <?php if (count($locations) < 2): ?>
            0.0
            <?php if ($debug): ?>
                <pre class="debug"><?php print_r($locations); ?></pre>
            <?php endif; ?>
        <?php else: ?>
            <table style="display: none">
                <tr>
                    <th>Coordinates</th>
                    <th>Speed (KM/H / MPH)</th>
                </tr>
                <?php
                $totalDistance = 0;
                $totalTime = 0;
                $lastValidSpeedKMH = 0;
                $lastValidSpeedMPH = 0;

                for ($i = 1; $i < count($locations); $i++) {
                    $lat1 = $locations[$i-1]['lat'];
                    $lon1 = $locations[$i-1]['lon'];
                    $lat2 = $locations[$i]['lat'];
                    $lon2 = $locations[$i]['lon'];
                    
                    $datetime1 = new DateTime($locations[$i-1]['date_time']);
                    $datetime2 = new DateTime($locations[$i]['date_time']);
                    
                    $interval = $datetime1->diff($datetime2);
                    $hours = $interval->h + ($interval->i / 60) + ($interval->s / 3600);

                    if ($hours > 0) {
                        $distance = haversineGreatCircleDistance($lat1, $lon1, $lat2, $lon2);
                        $speedKMH = $distance / $hours;
                        $speedMPH = $speedKMH * 0.621371;

                        $totalDistance += $distance;
                        $totalTime += $hours;

                        // Store the last valid speed
                        if ($speedKMH > 0) {
                            $lastValidSpeedKMH = $speedKMH;
                            $lastValidSpeedMPH = $speedMPH;
                        }

                        echo "<tr>";
                        echo "<td>($lat1, $lon1) to ($lat2, $lon2)</td>";
                        echo "<td>" . round($speedKMH, 2) . " KM/H / " . round($speedMPH, 2) . " MPH</td>";
                        echo "</tr>";
                    }
                }

                if ($totalTime > 0) {
                    $averageSpeedKMH = $totalDistance / $totalTime;
                    $averageSpeedMPH = $averageSpeedKMH * 0.621371;
                } else {
                    $averageSpeedKMH = 0;
                    $averageSpeedMPH = 0;
                }
                ?>
            </table>
            <!--<h2>Total Average Speed: <?php echo round($averageSpeedKMH, 1); ?> KM/H / <?php echo round($averageSpeedMPH, 1); ?> MPH</h2>-->
  
<?php 
if($lastValidSpeedMPH < 1) {echo"0.0";}else 
{ echo number_format((float)$averageSpeedKMH, 1, '.', ''); } ?> 
        <?php endif; ?>
   
