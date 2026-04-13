<?php
// DB connection
require_once __DIR__ . '/includes/config.php';

$user_token = $_COOKIE['tkn'];


if (empty($user_token)) {
    header("Location: onboard.php");
    exit;
}

// Use PDO to fetch the user ID
$stmt = $pdo->prepare("SELECT user_id FROM session_tokens WHERE session_token = ?");
$stmt->execute([$user_token]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    header("Location: onboard.php");
    exit;
}

$userId = $row['user_id'];

// Fetch all enabled peaks
$stmt = $pdo->prepare("SELECT id, name,
       CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(name, '(', -1), 'm', 1) AS UNSIGNED) AS elevation
FROM landmarks
WHERE landmark_type = 'peak' AND approved = 1 AND wainwright = 1
ORDER BY elevation ASC");
$stmt->execute();
$allPeaks = $stmt->fetchAll(PDO::FETCH_ASSOC);



// Fetch completed route IDs where log_peaks = 1
$stmt = $pdo->prepare("SELECT route_id FROM user_route_activity WHERE user_id = ?");
$stmt->execute([$userId]);
$completedRouteIds = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'route_id');

// Fetch peak names from user_route_activity's peaks_covered column
// 1. Get peak IDs from user_route_activity (peaks_covered)
$completedPeaks = [];
if (!empty($completedRouteIds)) {
    $placeholders = implode(',', array_fill(0, count($completedRouteIds), '?'));

    $sql = "SELECT peaks_covered FROM user_route_activity 
            WHERE user_id = ? AND route_id IN ($placeholders)";

    $stmt = $pdo->prepare($sql);
    $params = array_merge([$userId], $completedRouteIds);
    $stmt->execute($params);

    $peaksRaw = $stmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($peaksRaw as $row) {
        $split = array_map('trim', explode(',', $row));
        $completedPeaks = array_merge($completedPeaks, $split);
    }
}

// 2. Add peaks manually marked as completed
$stmt = $pdo->prepare("SELECT peak_id FROM manual_peaks WHERE user_id = ? AND enabled = 1");
$stmt->execute([$userId]);
$manualPeaks = $stmt->fetchAll(PDO::FETCH_COLUMN);

$completedPeaks = array_merge($completedPeaks, $manualPeaks);

// 3. Clean up
$completedPeaks = array_unique(array_filter($completedPeaks, fn($id) => is_numeric($id)));




// Fix: convert covered peak IDs to integers
$completedPeaks = array_unique(array_filter($completedPeaks, fn($id) => is_numeric($id)));

// Filter completed and remaining by comparing IDs
$completed = array_filter($allPeaks, fn($peak) => in_array($peak['id'], $completedPeaks));
$remaining = array_filter($allPeaks, fn($peak) => !in_array($peak['id'], $completedPeaks));

// Progress values
$totalPeaks = count($allPeaks);
$completedCount = count($completed);
$remainingCount = $totalPeaks - $completedCount;



if ($completedCount == 0) {
    $progressMessage = "Let’s get started — 214 peaks await!";
} elseif ($completedCount == 1) {
    $progressMessage = "Nice start —  213 peaks to go!";
} elseif ($completedCount < 10) {
    $progressMessage = "You’re on your way — $remainingCount peaks to go!";
} elseif ($completedCount < 50) {
    $progressMessage = "Great progress — $remainingCount peaks left!";
} elseif ($completedCount < 150) {
    $progressMessage = "You’re crushing it — just $remainingCount peaks to go!";
} else {
    $progressMessage = "Almost there — only $remainingCount to go!";
}


// Circle math
$radius = 54;
$circumference = 2 * pi() * $radius;
$offset = $circumference - ($completedCount / $totalPeaks) * $circumference;


?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Wainwright Tracker</title>
 <script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
     <!-- Stylesheets -->
   
</head>   
    
    
  <style>
      
   
    body { font-family: sans-serif; margin: 0; background: #fff; color: #333; padding: 20px; 
        /*background-image: url('images/peak.png');*/
        background-size: contain;background-repeat: no-repeat}
    .container { max-width: 500px; margin: auto; }
    h1 { font-size: 1.8rem; margin-bottom: 10px; }
    .progress-ring { position: relative; width: 120px; height: 120px; margin: 20px auto; }
    .progress-ring svg { transform: rotate(-90deg); }
    .progress-ring circle { fill: none; stroke-width: 8; stroke: #e6e6e6; }
    .progress-ring circle:nth-child(2) {
      stroke: #ec5e1e;
      stroke-linecap: round;
      stroke-dasharray: <?= $circumference ?>;
      stroke-dashoffset: <?= $offset ?>;
    }
    .progress-text { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center; }
    .progress-text .main { font-size: 1.8rem; font-weight: bold; }
    .progress-text .sub { font-size: 1rem; color: #666; }
    .message { text-align: center; margin-bottom: 20px; font-size: 0.95rem; }
    .toggle { display: flex; margin: 0 auto 20px; max-width: 100%; border: 1px solid #ccc; border-radius: 10px; overflow: hidden; }
    .toggle .tab { color:black; flex: 1; padding: 10px; border: none; background: #fff; font-weight: bold; font-size: 0.95rem; display: flex; align-items: center; justify-content: center; cursor: pointer; }
    .toggle .tab i { margin-right: 5px; color:black; }
    .toggle .tab.active { background: #ec5e1e; color: white; }
      .toggle .tab.active i { background: #ec5e1e; color: white; }
    .list { display: flex; flex-direction: column; gap: 10px; height:70vh; overflow: scroll}
    .card { background: white; border: 1px solid #ddd; border-radius: 10px; padding: 10px 15px; display: flex; align-items: center; justify-content: space-between; }
    .card .left { color: #ec5e1e; font-size: 1.2rem; margin-right: 10px; }
    .card .info { flex: 1; }
    .card .info strong { display: block; font-weight: bold; margin-bottom: 4px; }
    .card .right { color: #f08d60; font-size: 1.2rem; }
.modal {
  position: fixed;
  bottom: 0;
  left: 0;
  width: 90%;
  min-height: 40%;
  background: #fff;
  border-top-left-radius: 16px;
  border-top-right-radius: 16px;
  box-shadow: 0 -2px 10px rgba(0,0,0,0.2);
  display: none;
  flex-direction: column;
  padding: 20px 20px 40px;
  z-index: 9999;
  animation: slideUp 0.3s ease-out;
  overflow-y: auto;
}

.modal-overlay {
  position: fixed;
  top: 0; left: 0;
  width: 100vw; height: 100vh;
  background: rgba(0, 0, 0, 0.5);
  z-index: 9998;
  display: flex;
  align-items: flex-end;
}


@keyframes slideUp {
  from { transform: translateY(100%); }
  to { transform: translateY(0); }
}

.modal h3 {
  margin-top: 20px;
  margin-bottom: 10px;
}

.modal ul {
  padding: 0;
  list-style: none;
}

.modal li {
  margin-bottom: 12px;
  border-bottom: 1px solid #eee;
  padding-bottom: 8px;
}

.close {
  position: absolute;
  top: 10px;
  right: 20px;
  font-size: 1.8rem;
  font-weight: bold;
  color: #333;
  cursor: pointer;
  z-index: 10000;
}



  </style>
</head>
<body>
  <div class="container"  style='padding-top:80px'>
      
<i class="fa fa-ellipsis-h" onclick="openActionSheet()" style="position:absolute; top:120px; right:24px; font-size:1.5rem; color:#444; cursor:pointer;"></i>
      
    <h1>
         
    Track Wainwrights</h1>
    <div class="progress-ring">
      <svg width="120" height="120">
        <circle r="54" cx="60" cy="60" />
        <circle r="54" cx="60" cy="60" />
      </svg>
      <div class="progress-text">
        <div class="main"><?= $completedCount ?></div>
        <div class="sub">/<?= $totalPeaks ?></div>
      </div>
    </div>
    <p class="message"><?= $progressMessage ?></p>
    <div class="toggle">
      <button class="tab active" onclick="showTab('all')" style='border-right:1px solid #eee'><i class="fa fa-list"></i> All</button>
      <button class="tab" onclick="showTab('completed')" style='border-right:1px solid #eee'><i class="fa fa-check-circle"></i> Completed</button>
      <button class="tab" onclick="showTab('remaining')" style='border-right:1px solid #eee'><i class="fa fa-mountain"></i> Remaining</button>
    </div>
      
      
     <div style="position: relative; margin-bottom: 15px;width:92%">
  <i class="fa fa-search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #aaa;"></i>
  <input type="text" id="searchPeaks" placeholder="Search Wainwrights..." 
         style="width: 94%; padding: 10px 10px 10px 38px; border: 1px solid #ccc; border-radius: 8px; font-size: 1rem;">
</div>


      
  <div id="all" class="list tab-content">
  <?php foreach ($allPeaks as $peak): ?>
    <?php
      $name = $peak['name'];
      $elevation = '—';
      if (preg_match('/^(.*?)\s*\(([^)]+)\)\s*$/', $name, $matches)) {
    $name = trim($matches[1]);
    $elevation = trim($matches[2]);
}
    ?>
    <div class="card peak-card">
      <?php $isCompleted = in_array($peak['id'], $completedPeaks); ?>
<div class="left" style="color: <?= $isCompleted ? '#ec5e1e' : '#000' ?>">
  <i class="<?= $isCompleted ? 'fa fa-check-circle' : 'fa-regular fa-clock' ?>"></i>
</div>
      <div class="info" style="display: flex; justify-content: space-between; align-items: center; gap: 10px;">
  <div>
  <strong class="peak-name"
        data-peak-id="<?= $peak['id'] ?>"
        style="cursor: pointer;">
  <?= htmlspecialchars($name) ?>
</strong>
    <div>Elevation: <?= htmlspecialchars($elevation) ?></div>
  </div>
  <?php if (!$isCompleted): ?>
    <button onclick="markAsCompleted(<?= $peak['id'] ?>)" 
            style="background:#ec5e1e; color:#fff; border:none; padding:6px 10px; border-radius:6px; font-size:0.8rem; white-space: nowrap;margin-right:24px;">
      Mark Complete
    </button>
  <?php endif; ?>
</div>

      <div class="right"><i class="fa fa-mountain"></i></div>
    </div>
  <?php endforeach; ?>
</div>

<div id="completed" class="list tab-content" style="display:none">
  <?php foreach ($completed as $peak): ?>
    <?php
      $name = $peak['name'];
      $elevation = '—';
      if (preg_match('/^(.*?)\s*\(([^)]+)\)\s*$/', $name, $matches)) {
    $name = trim($matches[1]);
    $elevation = trim($matches[2]);
}
    ?>
    <div class="card peak-card">
      <div class="left"><i class="fa fa-check-circle" style="color: #ec5e1e;"></i></div>
      <div class="info">
       <?php
// Original name from DB
$originalName = $peak['name'];

// Extract name and elevation
$name = $originalName;
$elevation = '—';
if (preg_match('/^(.*?)\s*\(([^)]+)\)\s*$/', $name, $matches)) {
    $name = trim($matches[1]);
    $elevation = trim($matches[2]);
} 
?>
<strong class="peak-name"
        data-peak-id="<?= $peak['id'] ?>"
        style="cursor: pointer;">
  <?= htmlspecialchars($name) ?>
</strong>
        <div>Elevation: <?= htmlspecialchars($elevation) ?></div>
      </div>
      <div class="right"><i class="fa fa-mountain"></i></div>
    </div>
  <?php endforeach; ?>
</div>

<div id="remaining" class="list tab-content" style="display:none">
  <?php foreach ($remaining as $peak): ?>
    <?php
      $originalName = $peak['name'];
      $name = $originalName;
      $elevation = ' - ';
      if (preg_match('/^(.*?)\s*\(([^)]+)\)$/', $originalName, $matches)) {
          $name = trim($matches[1]);
          $elevation = trim($matches[2]);
      }
    ?>
   <div class="card peak-card">
      <div class="left"><i class="fa-regular fa-clock" style="color: #000;"></i></div>
      <div class="info" style="display: flex; justify-content: space-between; align-items: center; gap: 10px;">
  <div>
    <strong class="peak-name"
            data-peak="<?= htmlspecialchars($originalName) ?>"
            style="cursor: pointer;">
      <?= htmlspecialchars($name) ?>
    </strong>
    <div>Elevation: <?= htmlspecialchars($elevation) ?></div>
  </div>
  <?php if (!in_array($peak['id'], $completedPeaks)): ?>
    <button onclick="markAsCompleted(<?= $peak['id'] ?>)" 
            style="background:#ec5e1e; color:#fff; border:none; padding:6px 10px; border-radius:6px; font-size:0.8rem; white-space: nowrap;margin-right:24px;">
      Mark Complete
    </button>
  <?php endif; ?>
</div>

      <div class="right"><i class="fa fa-mountain"></i></div>
    </div>
  <?php endforeach; ?>
</div>
</div>
    
    
 <div id="modalOverlay" class="modal-overlay" onclick="closeModal()" style="display: none;">
  <div id="peakModal" class="modal" onclick="event.stopPropagation();">
    <span class="close" onclick="closeModal()">×</span>
    <h3 id="peakTitle">Wainwright Info</h3>
   <ul id="modalRouteList"></ul>
  </div>
</div>


    

  <script>
    function showTab(id) {
      document.querySelectorAll('.tab-content').forEach(el => el.style.display = 'none');
      document.getElementById(id).style.display = 'flex';
      document.querySelectorAll('.tab').forEach(el => el.classList.remove('active'));
      const index = ['all', 'completed', 'remaining'].indexOf(id);
      document.querySelectorAll('.tab')[index].classList.add('active');
    }
      
      window.addEventListener('DOMContentLoaded', () => {
  const params = new URLSearchParams(window.location.search);
  const tab = params.get('tab');
  if (tab === 'completed') {
    showTab('completed');
  }
});
      
  </script>
    
    <script>
function closeModal() {
  document.getElementById('modalOverlay').style.display = 'none';
}

document.querySelectorAll('.peak-name').forEach(el => {
  el.addEventListener('click', function () {
    const peakId = this.dataset.peakId;

    fetch('api/get_peak_info.php?peak_id=' + encodeURIComponent(peakId))
      .then(res => res.json())
      .then(data => {
        document.getElementById('peakTitle').innerText = el.textContent;

        const list = document.getElementById('modalRouteList');
        list.innerHTML = data.html;

        document.getElementById('peakModal').style.display = 'flex';
        document.getElementById('modalOverlay').style.display = 'flex';
      });
  });
});


</script>

    
   <script>
document.getElementById('searchPeaks').addEventListener('input', function () {
  const term = this.value.toLowerCase();

  // Find the currently visible tab
  const activeTab = document.querySelector('.tab-content:not([style*="display: none"])');

  if (!activeTab) return;

  const cards = activeTab.querySelectorAll('.peak-card');
  cards.forEach(card => {
    const name = card.querySelector('.peak-name')?.textContent.toLowerCase() || '';
    card.style.display = name.includes(term) ? 'flex' : 'none';
  });
});
</script>

    
    
    <script>
function openActionSheet() {
  document.getElementById('actionSheet').style.display = 'block';
    document.getElementById('modalOverlay').style.display = 'flex';
}

function closeActionSheet() {
  document.getElementById('actionSheet').style.display = 'none';
    document.getElementById('modalOverlay').style.display = 'none';
}

function confirmReset() {
  document.getElementById('confirmResetModal').style.display = 'flex';
    document.getElementById('actionSheet').style.display = 'none';
    document.getElementById('modalOverlay').style.display = 'none';
}
function closeConfirmModal() {
  document.getElementById('confirmResetModal').style.display = 'none';
}

function performReset() {
  window.location.href = 'api/reset_wainwright_progress.php?R=<?php $Rnd ?>';
}

</script>

    <?php $Rnd = bin2hex(openssl_random_pseudo_bytes(10)); ?>
<!-- iPhone-style action sheet -->
<div id="actionSheet" style="display:none; position:fixed; bottom:0; left:0; width:90%; background:#f9f9f9; border-top-left-radius:16px; border-top-right-radius:16px; box-shadow:0 -2px 10px rgba(0,0,0,0.2); z-index:9999; padding:20px;">
  <button onclick="confirmReset()" style="width:100%; padding:15px; background:#ff3b30; color:#fff; border:none; border-radius:12px; font-weight:bold; font-size:1rem;">Reset All Progress</button>
  <button onclick="closeActionSheet()" style="width:100%; padding:15px; background:#eee; color:#333; border:none; border-radius:12px; font-size:1rem; margin-top:10px;">Cancel</button>
</div>

    
    <!-- Custom confirm modal -->
<div id="confirmResetModal" style="display:none !important; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:10000; display:flex; align-items:center; justify-content:center;">
  <div style="background:#fff; padding:20px 25px; border-radius:12px; width:80%; max-width:320px; text-align:center;">
    <p style="margin-bottom:20px; font-size:1rem;">Are you sure you want to reset all progress?</p>
    <button onclick="performReset()" style="width:100%; padding:12px; background:#ff3b30; color:#fff; border:none; border-radius:8px; font-weight:bold;">Yes, Reset</button>
    <button onclick="closeConfirmModal()" style="width:100%; margin-top:10px; padding:12px; background:#eee; color:#333; border:none; border-radius:8px;">Cancel</button>
  </div>
</div>


<script>
function markAsCompleted(peakId) {
  fetch('api/mark_peak_done.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded'
    },
    body: 'peak_id=' + encodeURIComponent(peakId)
  })
  .then(res => res.text())
  .then(response => {
    if (response.trim() === 'success') { 
      alert('Wainwright has been marked as completed');
      window.location.href = window.location.pathname + '?tab=completed&Rand=<?php echo $Rnd ?>';
    } else {
      alert('Something went wrong. Please try again.');
    }
  })
  .catch(err => {
    console.error(err);
    alert('Error occurred. Please try again later.');
  });
}

</script>

  
</body>
</html>
