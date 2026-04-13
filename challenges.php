<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'challenge_calculations.php';


$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) { header("location: login2.php"); exit; }

$sess = mysqli_query($db, "SELECT * FROM session_tokens WHERE session_token='$user_token'");
$row  = mysqli_fetch_assoc($sess);
$userId = $row["user_id"] ?? 0;

$rand = bin2hex(random_bytes(5));
$challenges = [];

/* ================================
   FETCH CHALLENGES
================================ */
$res = $db->query("SELECT * FROM challenges WHERE enabled = 1 ORDER BY id ASC");
while ($row = $res->fetch_assoc()) {
    $challenges[] = $row;
}

/* ================================
   FETCH USER OPT-INS
================================ */
$userChallenges = [];

$stmt = $db->prepare("SELECT challenge_id FROM user_challenges WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $userChallenges[] = (int)$row['challenge_id'];
}

/* ================================
   COMBINED USER ACTIVITY STATS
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
$stmt->bind_param("ii", $userId, $userId);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

$longestActivity   = round((float)($stats['longest_activity'] ?? 0), 1);
$totalDistance     = round((float)($stats['total_distance'] ?? 0), 1);
$biggestElevation  = round((float)($stats['biggest_elevation'] ?? 0));
$totalElevation    = round((float)($stats['total_elevation'] ?? 0));

/* ================================
   LONGEST ACTIVITY (TIME)
================================ */
$stmt = $db->prepare("
    SELECT MAX(duration_seconds) as longest_duration
    FROM (
        SELECT TIME_TO_SEC(time_taken) as duration_seconds
        FROM user_route_activity
        WHERE user_id = ?

        UNION ALL

        SELECT TIME_TO_SEC(time_taken) as duration_seconds
        FROM user_freewalk_activity
        WHERE user_id = ?
    ) as combined
");
$stmt->bind_param("ii", $userId, $userId);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();

$longestSeconds = (int)($res['longest_duration'] ?? 0);
$hours = floor($longestSeconds / 3600);
$minutes = floor(($longestSeconds % 3600) / 60);
$longestTimeFormatted = $hours > 0 ? "{$hours}h {$minutes}m" : "{$minutes}m";
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<script src="https://kit.fontawesome.com/92727ac460.js" crossorigin="anonymous"></script>
<title>Challenges</title>

<style>
body {
    margin: 0;
    font-family: -apple-system, BlinkMacSystemFont, sans-serif;
   background-color:#f6f6f6;
    
}


.swiper-slide {
    transition: transform 0.3s ease;
}

.swiper-slide:not(.swiper-slide-active) {
    transform: scale(0.92);
    opacity: 0.7;
}


h1 {
    font-weight: 900;
    font-size: 28px;
    letter-spacing: -.2px;
    margin-bottom: 20px;
}

.challenge-card {
    background: #ffffff;
    border-radius: 20px;
    padding: 22px;
    margin-bottom: 25px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.05);
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
}

.card-title {
    font-size: 20px;
    font-weight: 600;
}

.premium-badge {
    background: #ff6a00;
    color: white;
    padding: 6px 12px;
    border-radius: 18px;
    font-size: 12px;
}

.progress-container {
    display: flex;
    align-items: center;
    gap: 18px;
}

.progress-text h3 {
    margin: 0;
    font-weight: 500;
    color: #555;
    font-size: 15px;
}

.progress-text h2 {
    margin: 6px 0;
    font-size: 24px;
}

.progress-text p {
    margin: 0;
    color: #777;
    font-size: 14px;
}

.progress-ring {
    width: 110px;
    height: 110px;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
}


.progress-ring svg {
    transform: rotate(-90deg);
}

.progress-ring circle {
    fill: none;
    stroke-width: 10;
    stroke-linecap: round;
}

.progress-bg {
    stroke: #e6e6e6;
}

.progress-fill {
    stroke: #ff6a00;
    transition: stroke-dashoffset 1s ease;
}


.progress-label {
    position: absolute;
    font-weight: 600;
    text-align: center;
    line-height: 1.2;
}


.button {
    margin-top: 18px;
    width: 100%;
    padding: 10px 0;
    border-radius: 16px;
    font-size: 15px;
    font-weight: 600;
    background: #666;
    color: white;
    text-align: center;
    cursor: pointer;
    transition: background 0.2s ease;
    text-decoration: none;
    display: block;
}

.button:hover {
    background: #444;
}
.achievements-wrapper {
    margin-top: 60px;
    margin-bottom: 30px;
}

.achievements-section {
    transition: background-color 0.6s ease;
    background-color: #e8e1d3;
}

    
.achievement-slide {
    border-radius: 30px;
    padding: 40px 20px;
    text-align: center;
    height: 240px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    transition: transform 0.3s ease;
}



.icon {
    font-size: 70px;
    margin-bottom: 20px;
}

.stat-title {
    font-size: 18px;
    opacity: 0.7;
    margin-bottom: 10px;
}

.stat-value {
    font-size: 42px;
    font-weight: 800;
}

.achievementsSwiper .swiper-slide {
    width: 40%;
}
/* Lock background scroll when sheets are open */
body.sheet-lock {
  overflow: hidden;
}

/* Sheet stack root */
#sheetStack {
  position: fixed;
  inset: 0;
  pointer-events: none;
  z-index: 999999;   /* ← reduce this */
}

/* Backdrop */
.sheet-backdrop {
  position: absolute;
  inset: 0;
  background: rgba(0,0,0,.4);
  opacity: 0;
  transition: opacity .3s ease;
  pointer-events: auto;
}

.sheet-backdrop.show {
  opacity: 1;
}

/* Base sheet */
.sheet {
  position: fixed;
  inset: 0;
  background: #fff;
  transition: transform .35s cubic-bezier(.2,.8,.2,1);
  pointer-events: auto;
}

/* FIRST sheet → from RIGHT */
.sheet.from-right {
  transform: translateX(100%);
  transition: transform .32s cubic-bezier(.4, 0, .2, 1);
}
.sheet.from-right.open-right {
  transform: translateX(0);
}

/* OTHER sheets → from BOTTOM */
.sheet.from-bottom {
  transform: translateY(100%);
  opacity: 0;
  transition:
    transform .65s cubic-bezier(.16, 1, .3, 1),
    opacity  .45s ease;
}

.sheet.from-bottom.open-bottom {
  transform: translateY(0);
  opacity: 1;
}

/* Close button */
.sheet-close {
  position: fixed;
  top: 50px;
  left: 16px;
  width: 44px;
  height: 44px;
  border-radius: 50%;
  background: #fff;
  border: none;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 20px;
  color: #000;
  cursor: pointer;
  box-shadow: 0 4px 12px rgba(0,0,0,.2);
  z-index: 1000000;
}
.optin-modal {
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,.5);
  display: none;
  align-items: center;
  justify-content: center;
  z-index: 9999999;
}
.optin-modal.show { display:flex; }

.optin-content {
  background:#fff;
  padding:30px;
  border-radius:20px;
  width:90%;
  max-width:400px;
  text-align:center;
    margin:14px;
}

.confirm-btn {
  width:100%;
  padding:12px;
  border:none;
  border-radius:14px;
  background:#ff6a00;
  color:#fff;
  font-weight:600;
  margin-top:15px;
    font-size:16px;
}

.cancel-btn {
  width:100%;
  padding:10px;
  border:none;
  border-radius:14px;
  background:#ddd;
    color:black;
  margin-top:10px;
    font-size:16px;
}
</style>
</head>
<body>

    
    
    <div class="achievements-section" style="padding-top:50px">
    <div class="achievements-wrapper">
        <center><h1 style='color:white'>Achievements</h1></center>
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
   <div style='padding:20px'> 
<h1 style="margin-top:-20px">Challenges</h1>

<?php foreach ($challenges as $challenge): ?>

<?php
$title   = htmlspecialchars($challenge['title']);
$baseUrl = $challenge['url'];
$separator = (strpos($baseUrl, '?') !== false) ? '&' : '?';
$urlWithRand = htmlspecialchars($baseUrl . $separator . 'rand=' . $rand);
$premium = (int)$challenge['premium'];

$isOptedIn = in_array((int)$challenge['id'], $userChallenges);

$current = 0;
$max = 0;
$percent = 0;
$offset = 0;

if ($isOptedIn) {
    $progress = calculateChallengeProgress($db, $userId, $challenge);
    $current = $progress['completed'];
    $max     = $progress['total'];

    $percent = $max > 0 ? $current / $max : 0;
    $radius = 50;
    $circumference = 2 * pi() * $radius;
    $offset = $circumference - ($percent * $circumference);
}
?>

<div class="challenge-card" data-challenge-id="<?= (int)$challenge['id'] ?>">
    <div class="card-header">
        <div class="card-title"><?= $title ?></div>
        <?php if ($premium): ?>
            <div class="premium-badge">Premium</div>
        <?php endif; ?>
    </div>

    <?php if ($isOptedIn): ?>

        <div class="progress-container">
            <div class="progress-ring">
                <svg width="110" height="110" viewBox="0 0 110 110">
                    <circle class="progress-bg" cx="55" cy="55" r="50"></circle>
                    <circle class="progress-fill"
                        cx="55" cy="55" r="50"
                        stroke-dasharray="<?= $circumference ?>"
                        stroke-dashoffset="<?= $offset ?>">
                    </circle>
                </svg>
                <div class="progress-label">
                    <?= $current ?><br>/<?= $max ?>
                </div>
            </div>

            <div class="progress-text">
                <h3>Your progress</h3>
                <h2><?= $current ?> of <?= $max ?></h2>
                <p><?= ($max - $current) ?> remaining</p>
            </div>
        </div>

        <a href="javascript:void(0);" 
           onclick="openSheet('<?= $urlWithRand ?>');" 
           class="button">
            View Progress
        </a>

    <?php else: ?>

        

    
    <?php if (!empty($challenge['short_description'])): ?>
     <div style="padding:10px 0; color:#777;">
     <?= htmlspecialchars($challenge['short_description']) ?>
    </div>
<?php endif; ?>
  
    <div style="padding:10px 0; color:#777;">
            Join this challenge to start tracking your progress.
        </div>
    
   <a href="javascript:void(0);"
   class="button optInBtn"
   style="background-color:#ec5e1e"
   data-id="<?= (int)$challenge['id'] ?>"
   data-title="<?= htmlspecialchars($challenge['title'], ENT_QUOTES) ?>"
   data-description="<?= htmlspecialchars($challenge['description'], ENT_QUOTES) ?>"
   data-image="<?= htmlspecialchars($challenge['image'], ENT_QUOTES) ?>"
   data-max="<?= (int)$challenge['max_number'] ?>"
   data-url="<?= htmlspecialchars($urlWithRand, ENT_QUOTES) ?>">
   Opt In
</a>

    <?php endif; ?>

</div>

<?php endforeach; ?>
</div><br><br><br>
    
    
    
    
<div id="optInModal" class="optin-modal">
  <div class="optin-content">

    

    <h2 id="optInTitle"></h2>

    <p id="optInDescription" style="margin-top:10px;"></p>

    <button id="confirmOptIn" class="confirm-btn">
        Confirm Opt In
    </button>

    <button onclick="closeOptInModal()" class="cancel-btn">
        Cancel
    </button>

  </div>
</div>
    
    
<div id="sheetStack"></div>
    
    
    
    
<?php include('Footer.php'); ?>

<script>
let selectedChallengeId = null;
let selectedChallengeMax = 0;
let selectedChallengeUrl = "";
let selectedChallengePremium = 0;
let selectedChallengeTitle = "";    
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
<script>
function appNav(action) {
  if (
    window.webkit &&
    window.webkit.messageHandlers &&
    window.webkit.messageHandlers.appNavigation
  ) {
    window.webkit.messageHandlers.appNavigation.postMessage({ action: action });
  }
}

window.OPEN_SHEET_CONFIG = {
  firstDirection: "right",
  nestedDirection: "bottom",
  hideTabBar: true
};



document.addEventListener("click", function(e){

    let el = e.target;

    // Walk up DOM tree until we find .optInBtn
    while (el && !el.classList?.contains("optInBtn")) {
        el = el.parentElement;
    }

    if (!el) return;

   selectedChallengeId = el.dataset.id;
selectedChallengeMax = parseInt(el.dataset.max || "0", 10);
selectedChallengeUrl = el.dataset.url || "";
selectedChallengeTitle = el.dataset.title || "";

    document.getElementById("optInTitle").innerText =
        el.dataset.title;

    document.getElementById("optInDescription").innerHTML =
        el.dataset.description || '';

    document.getElementById("optInModal")
        .classList.add("show");

});

function closeOptInModal() {
    document.getElementById("optInModal").classList.remove("show");
    appNav("showTabBar");
}
           
           document.getElementById("confirmOptIn").addEventListener("click", function(){

    if (!selectedChallengeId) {
        console.log("No challenge selected");
        return;
    }

    const formData = new FormData();
    formData.append("challenge_id", selectedChallengeId);

    fetch("api/opt_in_challenge.php", {
        method: "POST",
        body: formData
    })
    .then(response => response.json())
    .then(data => {

      if (data.success) {

    closeOptInModal();

    fetch("api/get_challenge_progress.php?challenge_id=" + selectedChallengeId)
        .then(res => res.json())
        .then(progressData => {

            if (!progressData.success) return;

            const current = progressData.completed;
            const max = progressData.total;

            const radius = 50;
            const circumference = 2 * Math.PI * radius;
            const percent = max > 0 ? (current / max) : 0;
            const offset = circumference - (percent * circumference);

            const card = document.querySelector(
                '.challenge-card[data-challenge-id="' + selectedChallengeId + '"]'
            );

            if (!card) return;

            card.innerHTML = `
                <div class="card-header">
                    <div class="card-title">${selectedChallengeTitle}</div>
                </div>

                <div class="progress-container">
                    <div class="progress-ring">
                        <svg width="110" height="110" viewBox="0 0 110 110">
                            <circle class="progress-bg" cx="55" cy="55" r="50"></circle>
                            <circle class="progress-fill"
                                cx="55" cy="55" r="50"
                                stroke-dasharray="${circumference}"
                                stroke-dashoffset="${offset}">
                            </circle>
                        </svg>
                        <div class="progress-label">
                            ${current}<br>/${max}
                        </div>
                    </div>

                    <div class="progress-text">
                        <h3>Your progress</h3>
                        <h2>${current} of ${max}</h2>
                        <p>${max - current} remaining</p>
                    </div>
                </div>

                <a href="javascript:void(0);"
                   onclick="openSheet('${selectedChallengeUrl}');"
                   class="button">
                    View Progress
                </a>
            `;
        });
}
        else {
            alert("Failed to opt in.");
        }

    })
    .catch(error => {
        console.error(error);
        alert("Server error.");
    });

});
</script>
<script src="assets/js/functions/open-sheet.js"></script>
    
    </body>
</html>
