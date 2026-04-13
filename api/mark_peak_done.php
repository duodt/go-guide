  <?php
require_once __DIR__ . '/../includes/config.php';

$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) exit('No token');

$stmt = $pdo->prepare("SELECT user_id FROM session_tokens WHERE session_token = ?");
$stmt->execute([$user_token]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) exit('Invalid session');

$userId = $row['user_id'];
$peakId = $_POST['peak_id'] ?? '';

if (!is_numeric($peakId)) exit('Invalid peak');

$stmt = $pdo->prepare("INSERT IGNORE INTO manual_peaks (user_id, peak_id, enabled) VALUES (?, ?, 1)");
$stmt->execute([$userId, $peakId]);

echo 'success';

    ?>
