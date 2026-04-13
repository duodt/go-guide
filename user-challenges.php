<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'includes/db.php';
require_once 'challenge_calculations.php';

/* ================================
   AUTH
================================ */
$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) { header("location: login2.php"); exit; }

$sess = mysqli_query($db, "SELECT * FROM session_tokens WHERE session_token='$user_token'");
$row  = mysqli_fetch_assoc($sess);

$user_logged_in = (int)($row["user_id"] ?? 0);
$profile_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($profile_id <= 0) {
    die("Invalid user.");
}

$rand = bin2hex(random_bytes(5));
$challenges = [];



/* ================================
   FETCH PROFILE USER
================================ */
$userStmt = $db->prepare("SELECT first_name FROM users WHERE id = ?");
$userStmt->bind_param("i", $profile_id);
$userStmt->execute();
$userResult = $userStmt->get_result();
$userRow = $userResult->fetch_assoc();

$first_name = $userRow['first_name'] ?? '';
$display_name = htmlspecialchars($first_name);

$display_name = htmlspecialchars($first_name ?? '');

/* ================================
   FETCH ONLY USER'S OPTED-IN CHALLENGES
================================ */
$stmt = $db->prepare("
    SELECT c.*
    FROM challenges c
    INNER JOIN user_challenges uc 
        ON uc.challenge_id = c.id
    WHERE uc.user_id = ?
      AND c.enabled = 1
    ORDER BY c.id ASC
");
$stmt->bind_param("i", $profile_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $challenges[] = $row;
}

/* ================================
   USER ACHIEVEMENT STATS
================================ */
$stmt = $db->prepare("
    SELECT 
        MAX(distance) as longest_activity,
        SUM(distance) as total_distance,
        MAX(elevation) as biggest_elevation,
        SUM(elevation) as total_elevation
    FROM (
        SELECT CAST(distance_travelled AS DECIMAL(10,2)) as distance,
               CAST(elevation_gain AS DECIMAL(10,2)) as elevation
        FROM user_route_activity WHERE user_id = ?
        UNION ALL
        SELECT CAST(distance_travelled AS DECIMAL(10,2)),
               CAST(elevation_gain AS DECIMAL(10,2))
        FROM user_freewalk_activity WHERE user_id = ?
    ) as combined
");
$stmt->bind_param("ii", $profile_id, $profile_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

$longestActivity   = round((float)($stats['longest_activity'] ?? 0), 1);
$totalDistance     = round((float)($stats['total_distance'] ?? 0), 1);
$biggestElevation  = round((float)($stats['biggest_elevation'] ?? 0));
$totalElevation    = round((float)($stats['total_elevation'] ?? 0));

/* ================================
   LONGEST ACTIVITY TIME
================================ */
$stmt = $db->prepare("
    SELECT MAX(duration_seconds) as longest_duration
    FROM (
        SELECT TIME_TO_SEC(time_taken) as duration_seconds
        FROM user_route_activity WHERE user_id = ?
        UNION ALL
        SELECT TIME_TO_SEC(time_taken)
        FROM user_freewalk_activity WHERE user_id = ?
    ) as combined
");
$stmt->bind_param("ii", $profile_id, $profile_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();

$longestSeconds = (int)($res['longest_duration'] ?? 0);
$hours = floor($longestSeconds / 3600);
$minutes = floor(($longestSeconds % 3600) / 60);
$longestTimeFormatted = $hours > 0 ? "{$hours}h {$minutes}m" : "{$minutes}m";
?>
<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<script src="https://kit.fontawesome.com/92727ac460.js" crossorigin="anonymous"></script>
    <title>User Challenges</title>

<style>
body { margin:0;font-family:-apple-system,BlinkMacSystemFont,sans-serif;background:#f6f6f6; }
h1 { font-weight:800;font-size:24px;margin-bottom:20px; }

.challenge-card {
    background:#fff;border-radius:20px;padding:22px;margin-bottom:25px;
    box-shadow:0 8px 20px rgba(0,0,0,0.05);
}

.card-header { display:flex;justify-content:space-between;align-items:center;margin-bottom:18px; }
.card-title { font-size:20px;font-weight:600; }
.premium-badge { background:#ff6a00;color:white;padding:6px 12px;border-radius:18px;font-size:12px; }

.progress-container { display:flex;align-items:center;gap:18px; }
.progress-ring { width:110px;height:110px;position:relative;display:flex;align-items:center;justify-content:center; }
.progress-ring svg { transform:rotate(-90deg); }
.progress-ring circle { fill:none;stroke-width:10;stroke-linecap:round; }
.progress-bg { stroke:#e6e6e6; }
.progress-fill { stroke:#ff6a00; }
.progress-label { position:absolute;font-weight:600;text-align:center; }

.button {
    margin-top:18px;width:100%;padding:10px 0;border-radius:16px;
    font-size:15px;font-weight:600;background:#666;color:white;
    text-align:center;text-decoration:none;display:block;
}
.achievements-section { background:#e8e1d3;padding-top:50px; }
.achievement-slide { border-radius:30px;padding:40px 20px;text-align:center;height:240px;display:flex;flex-direction:column;justify-content:center; }
.icon { font-size:70px;margin-bottom:20px; }
.stat-title { font-size:18px;opacity:0.7;margin-bottom:10px; }
.stat-value { font-size:42px;font-weight:800; }

.swiper-slide:not(.swiper-slide-active){transform:scale(0.92);opacity:0.7;}
</style>
</head>
<body>

<div class="achievements-section">
<div style="margin-bottom:30px">
<center><h1 style="color:white;margin-top:70px"><?= $display_name ?>'s Achievements</h1></center>
<div class="swiper achievementsSwiper">
<div class="swiper-wrapper">

 <!-- Slide 1 -->
            <div class="swiper-slide achievement-slide tone-1">
                <div class="icon"><i class='fa-light fa-route'></i></div>
                <div class="stat-title">Most Distance</div>
                <div class="stat-value"><?= $longestActivity ?>km</div>
            </div>

            <!-- Slide 2 -->
            <div class="swiper-slide achievement-slide tone-2">
                <div class="icon"><i class='fa-light fa-mountain'></i></div>
                <div class="stat-title">Highest Point</div>
                <div class="stat-value"><?= $biggestElevation ?> m</div>
            </div>

            <!-- Slide 3 -->
            <div class="swiper-slide achievement-slide tone-3">
                <div class="icon"><i class='fa-light fa-arrow-trend-up'></i></div>
                <div class="stat-title">Most Elevation</div>
                <div class="stat-value"><?php echo round($totalDistance) ?>km</div>

            </div>

            
            
            <div class="swiper-slide achievement-slide tone-3">
                <div class="icon"><i class='fa-light fa-clock'></i></div>
                <div class="stat-title">Longest Activity</div>
                <div class="stat-value"><?= $longestTimeFormatted ?></div>

            </div>

</div>
</div>
</div>
</div>

<div style="padding:20px">
<h1><?= $display_name ?>'s Challenges</h1>

<?php if (empty($challenges)): ?>
<div style="color:#777;">This user hasn’t joined any challenges yet.</div>
<?php endif; ?>

<?php foreach ($challenges as $challenge): ?>

<?php
$title   = htmlspecialchars($challenge['title']);
$premium = (int)$challenge['premium'];
$progress = calculateChallengeProgress($db, $profile_id, $challenge);

$current = $progress['completed'];
$max     = $progress['total'];

$percent = $max > 0 ? $current / $max : 0;
$radius = 50;
$circumference = 2 * pi() * $radius;
$offset = $circumference - ($percent * $circumference);
?>

<div class="challenge-card">
<div class="card-header">
<div class="card-title"><?= $title ?></div>
<?php if ($premium): ?><div class="premium-badge">Premium</div><?php endif; ?>
</div>

<div class="progress-container">
<div class="progress-ring">
<svg width="110" height="110">
<circle class="progress-bg" cx="55" cy="55" r="50"></circle>
<circle class="progress-fill"
cx="55" cy="55" r="50"
stroke-dasharray="<?= $circumference ?>"
stroke-dashoffset="<?= $offset ?>"></circle>
</svg>
<div class="progress-label"><?= $current ?><br>/<?= $max ?></div>
</div>

<div>
<h3>Progress</h3>
<h2><?= $current ?> of <?= $max ?></h2>
<p><?= max(0, $max - $current) ?> remaining</p>
</div>
</div>
</div>

<?php endforeach; ?>

</div>

<script>
const bgColors = [
    '#f08d60',
    '#c5b08d',
    '#9da79a',
    '#a37764'
];

const section = document.querySelector('.achievements-section');

new Swiper('.achievementsSwiper', {
    slidesPerView: 'auto',
    centeredSlides: true,
    spaceBetween: 24,
    loop: false,

    on: {
        init: function () {
            section.style.backgroundColor = bgColors[this.activeIndex];
        },
        slideChange: function () {
            section.style.backgroundColor = bgColors[this.activeIndex];
        }
    }
});
</script>

</body>
</html>