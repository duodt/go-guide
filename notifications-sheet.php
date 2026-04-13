<?php
require_once __DIR__ . "/includes/db.php";
require_once __DIR__ . '/includes/repositories/users.php';

$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) { header("location:login.php"); exit; }

$userRes = mysqli_query($db, "
  SELECT u.*
  FROM session_tokens s
  JOIN users u ON u.id = s.user_id
  WHERE s.session_token = '$user_token'
");
$user = mysqli_fetch_assoc($userRes);
if (!$user) die('Invalid session');

$user_id = (int)$user['id'];

// Get notifications
$res = $db->query("
SELECT n.*, u.first_name, u.last_name,
       COALESCE(upp.file_url, u.picture) AS profile_pic
FROM user_notifications n
JOIN users u ON u.id = n.actor_id
LEFT JOIN (
    SELECT p1.user_id, p1.file_url
    FROM user_profile_pics p1
    JOIN (
        SELECT user_id, MAX(timestamp) AS max_ts
        FROM user_profile_pics
        WHERE approved = 1
          AND (image_deleted IS NULL OR image_deleted = 0)
        GROUP BY user_id
    ) latest
      ON latest.user_id = p1.user_id
     AND latest.max_ts = p1.timestamp
) upp ON upp.user_id = u.id
WHERE n.user_id = $user_id
ORDER BY n.created_at DESC
LIMIT 100
");
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Notifications</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>

body{
  margin:0;
  font-family:-apple-system,BlinkMacSystemFont,sans-serif;
  background:#fff;
  padding-top:80px;
}

.sheet-header{
  padding:16px;
  font-weight:800;
  font-size:28px;
  margin-top:20px;
}

.notification{
  display:flex;
  align-items:center;
  gap:14px;
  padding:16px;
  border-bottom:1px solid #eee;
  cursor:pointer;
  transition:background .15s ease;
}

.notification.unread{
  background:#f5f9ff;
}

.notification:hover{
  background:#f2f2f2;
}

.notification img{
  width:44px;
  height:44px;
  border-radius:50%;
  object-fit:cover;
}

.notification-text{
  flex:1;
  font-size:15px;
}

.notification-time{
  font-size:12px;
  color:#999;
  margin-top:4px;
}

.empty{
  padding:40px;
  text-align:center;
  color:#777;
}

</style>
</head>
<body>

<div class="sheet-header">
  Notifications
</div>

<?php if($res->num_rows === 0): ?>
  <div class="empty">No notifications yet.</div>
<?php endif; ?>

<?php while($n = $res->fetch_assoc()):

  $pic = goguide_absolute_asset_url((string)($n['profile_pic'] ?: goguide_default_profile_picture()));

?>

<div class="notification <?= $n['is_read'] ? '' : 'unread' ?>"
     onclick="openNotification(<?= (int)$n['id'] ?>, <?= (int)$n['actor_id'] ?>)">
  
  <img src="<?= htmlspecialchars($pic) ?>">
  
  <div class="notification-text">
    <strong><?= htmlspecialchars($n['first_name'].' '.$n['last_name']) ?></strong>
    started following you
    <div class="notification-time">
      <?= date('j M Y · H:i', strtotime($n['created_at'])) ?>
    </div>
  </div>

</div>

<?php endwhile; ?>

<script>
function openNotification(notificationId, actorId){

  fetch('api/mark-notification-read.php', {
    method: 'POST',
    headers: {'Content-Type':'application/x-www-form-urlencoded'},
    body: 'id=' + notificationId
  });

  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet('profile.php?ID=' + actorId);
  } else {
    window.location.href = 'profile.php?ID=' + actorId;
  }
}
</script>

</body>
</html>
