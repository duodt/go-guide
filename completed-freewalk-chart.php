<?php

require_once __DIR__ . '/includes/config.php';

// --- DB SETUP ---
$db = goguide_db();
if ($db->connect_error) {
    die("Unable to connect to database: " . $db->connect_error);
}

// --- Get route_token from URL ---
$route_token = isset($_GET['Token']) ? $_GET['Token'] : '';
if (!$route_token) {
    die("No route token provided.");
}

// --- Fetch coordinates + elevation ---
// --- Fetch coordinates + elevation ---
$stmt = $db->prepare("
    SELECT lat, lng, elevation 
    FROM user_freewalk_tracking 
    WHERE route_token = ? 
      AND lat IS NOT NULL 
      AND lng IS NOT NULL 
    ORDER BY timestamp ASC
");
$stmt->bind_param("s", $route_token);
$stmt->execute();
$result = $stmt->get_result();

$elevations = [];
$totalDistance = 0;

$prevLat = $prevLng = $prevElevation = null;
$hasStartedElevation = false;

function haversine($lat1, $lon1, $lat2, $lon2) {
    $R = 6371000; // metres
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat/2)**2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2)**2;
    return $R * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

while ($row = $result->fetch_assoc()) {
    $lat = floatval($row['lat']);
    $lng = floatval($row['lng']);
    $elev = isset($row['elevation']) ? floatval($row['elevation']) : 0;

    // 🚫 Ignore invalid or 0 elevation readings
    if ($elev <= 0 || $elev > 5000) continue;

    // Wait until we see first valid elevation
    if (!$hasStartedElevation) {
        $hasStartedElevation = true;
        $prevLat = $lat;
        $prevLng = $lng;
        $prevElevation = $elev;
        $totalDistance = 0;
        continue;
    }

    // --- Distance calc ---
    $segmentDist = haversine($prevLat, $prevLng, $lat, $lng);
    $totalDistance += $segmentDist;

    // --- Filter insane slope jumps (>300 m per km) ---
    if ($segmentDist > 0) {
        $slope = abs($elev - $prevElevation) / ($segmentDist / 1000);
        if ($slope > 300) continue;
    }

    // --- Store valid points ---
    $elevations[] = [
        'distance'  => round($totalDistance / 1000, 3),
        'elevation' => round($elev * 3.28084, 1) // m→ft
    ];

    $prevLat = $lat;
    $prevLng = $lng;
    $prevElevation = $elev;
}

$stmt->close();
$db->close();

if (count($elevations) < 2) {
    die("Not enough data to draw elevation chart.");
}

$elevationsJson = json_encode($elevations);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Elevation Chart</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
</head>
<body>
    <canvas id="elevationChart" style="height:200px"></canvas>


   <script>
const elevationData = <?= $elevationsJson ?>;
const distances = elevationData.map(p => p.distance);
const elevations = elevationData.map(p => p.elevation);

const ctx = document.getElementById('elevationChart').getContext('2d');

// Brand colours
const brand = '#EC5E1E';

// Soft gradient fill
const gradient = ctx.createLinearGradient(0, 0, 0, 200);
gradient.addColorStop(0, 'rgba(236,94,30,0.35)');
gradient.addColorStop(1, 'rgba(236,94,30,0.02)');

const maxElevation = Math.max(...elevations);
const paddedMax = Math.ceil((maxElevation + 100) / 50) * 50;

new Chart(ctx, {
  type: 'line',
  data: {
    labels: distances,
    datasets: [{
      data: elevations,
      borderColor: brand,
      backgroundColor: gradient,
      fill: true,
      tension: 0.45,
      borderWidth: 3,
      pointRadius: 0,
      pointHitRadius: 14
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: { display: false },
      tooltip: {
        backgroundColor: '#0E1020',
        titleColor: '#fff',
        bodyColor: '#fff',
        padding: 12,
        cornerRadius: 12,
        displayColors: false,
        callbacks: {
          label: ctx => `${ctx.parsed.y} ft`
        }
      }
    },
    scales: {
  x: {
    display: true,
    grid: {
      display: false
    },
    ticks: {
      color: '#8B90A7',
      font: {
        size: 11,
        weight: '600'
      },
      maxTicksLimit: 6,
      callback: v => `${v} km`
    }
  },
  y: {
    display: true,
    suggestedMax: paddedMax,
    grid: {
      color: 'rgba(0,0,0,0.04)',
      drawBorder: false
    },
    ticks: {
      color: '#8B90A7',
      font: {
        size: 11,
        weight: '600'
      },
      callback: v => `${v} ft`
    }
  }
}

  }
});


    </script>
</body>
</html>
