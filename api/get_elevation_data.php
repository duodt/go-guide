<?php

require_once __DIR__ . '/../includes/config.php';

$route_id = $_GET['route_id'] ?? null;
if (!$route_id) {
    die("Missing route ID");
}

// DB connection (your credentials)
$db = goguide_db(); 
if ($db->connect_error) {
    die("Database connection failed: " . $db->connect_error);
}

// Get ordered track points
$stmt = $db->prepare("SELECT lat, lon, ele FROM tracks WHERE route_id = ? ORDER BY idx ASC");
$stmt->bind_param("i", $route_id);
$stmt->execute();
$result = $stmt->get_result();

$points = [];
$prevLat = $prevLon = null;
$totalDistance = 0;

function haversine($lat1, $lon1, $lat2, $lon2) {
    $R = 6371; // Radius of Earth in km
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon/2) * sin($dLon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return $R * $c;
}

// Build data array
while ($row = $result->fetch_assoc()) {
    $lat = $row['lat'];
    $lon = $row['lon'];
    $ele = round($row['ele'], 1);

    if ($prevLat !== null && $prevLon !== null) {
        $distance = haversine($prevLat, $prevLon, $lat, $lon);
        $totalDistance += $distance;
    }

    $points[] = [
        'distance' => round($totalDistance, 2),
        'elevation' => $ele
    ];

    $prevLat = $lat;
    $prevLon = $lon;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Elevation Gain Chart</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-family: sans-serif;
            padding: 20px;
        }
        canvas {
            max-width: 100%;
        }
    </style>
</head>
<body>
    <canvas id="elevationChart" height="180"></canvas>

    <script>
    const chartData = <?php echo json_encode($points); ?>;

    const distances = chartData.map(p => p.distance);
    const elevations = chartData.map(p => p.elevation);

    const ctx = document.getElementById('elevationChart').getContext('2d');
   new Chart(document.getElementById('elevationChart'), {
    type: 'line',
    data: {
        labels: distances,
        datasets: [{
            label: 'Elevation',
            data: elevations,
            fill: true,
            borderColor: '#ed5f1e',
            backgroundColor: 'rgba(237, 95, 30, 0.2)',
            tension: 0.3,
            pointRadius: 0
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
             x: {
            display: false // ✅ Hide bottom axis completely
        },
           y: {
    ticks: {
        callback: function(value) {
            return value + 'm'; // ✅ Add 'm' to the number
        },
        stepSize: 200
    },
    title: {
        display: false
    }
}
        }
    }
});
 </script>
</body>
</html>
