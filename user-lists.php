<?php


require_once __DIR__ . '/includes/config.php';

$db = goguide_db();
if ($db->connect_error) die("DB connection failed");
$db->set_charset("utf8mb4");

/* Logged in user */
$user_token = $_COOKIE['tkn'] ?? '';
$current_user_id = 0;

if ($user_token) {
    $stmt = $db->prepare("SELECT user_id FROM session_tokens WHERE session_token=? LIMIT 1");
    $stmt->bind_param("s",$user_token);
    $stmt->execute();
    $current_user_id = (int)($stmt->get_result()->fetch_assoc()['user_id'] ?? 0);
    $stmt->close();
}

/* Target user (whose lists we are viewing) */
$target_user_id = (int)($_GET['id'] ?? 0);
if (!$target_user_id) die("Invalid user");

/* Random */
$R = bin2hex(random_bytes(10));

/* Get lists (respect visibility) */
$stmt = $db->prepare("
  SELECT 
    l.id, 
    l.name,
    l.visibility,

    (SELECT COUNT(*) 
     FROM user_list_routes lr 
     WHERE lr.list_id = l.id
    ) AS total,

    (SELECT r.preview_image
     FROM user_list_routes lr2
     JOIN routes r ON r.id = lr2.route_id
     WHERE lr2.list_id = l.id
     ORDER BY lr2.id ASC
     LIMIT 1
    ) AS thumbnail

  FROM user_lists l
  WHERE l.user_id = ?
  AND (
        l.visibility = 'public'
        OR l.user_id = ?
      )
  ORDER BY l.created_at DESC
");

$stmt->bind_param("ii",$target_user_id,$current_user_id);
$stmt->execute();
$lists = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>

<style>
body{margin:0;font-family:-apple-system,system-ui;background:#f6f6f6}

.wrap{
  padding:20px;
  display:flex;
  flex-direction:column;
}

h1{font-size:28px;margin-bottom:20px}

.card{
  background:#fff;
  border-radius:18px;
  padding:14px;
  display:flex;
  align-items:center;
  justify-content:space-between;
  margin-bottom:14px;
  cursor:pointer;
}

.card-left{
  display:flex;
  align-items:center;
  gap:14px;
}

.thumb{
  width:60px;
  height:60px;
  border-radius:12px;
  background:#fff;
  background-size:cover;
  background-position:center;
  display:flex;
  align-items:center;
  justify-content:center;
  font-size:22px;
  color:#000;
  border:1px solid #eee;
}

.title{font-weight:700;font-size:17px}
.meta{font-size:13px;color:#777;margin-top:4px}
.arrow{font-size:22px;color:#999}
</style>
</head>
<body>

<div class="wrap" style="padding-top:100px">
<h1>Lists</h1>

<?php if(empty($lists)): ?>
  <div style="color:#777;">No public lists available.</div>
<?php endif; ?>

<?php foreach($lists as $l): ?>
<div class="card"
     onclick="openListDetail(<?= $l['id'] ?>)">

  <div class="card-left">

    <?php if (strtolower($l['name']) === 'favourites'): ?>
      <div class="thumb">
        <i class="fa-light fa-heart"></i>
      </div>
    <?php elseif (!empty($l['thumbnail'])): ?>
      <div class="thumb"
           style="background-image:url('<?= htmlspecialchars($l['thumbnail']) ?>')">
      </div>
    <?php else: ?>
      <div class="thumb">
        <i class="fa-light fa-list"></i>
      </div>
    <?php endif; ?>

    <div>
      <div class="title"><?= htmlspecialchars($l['name']) ?></div>
      <div class="meta"><?= $l['total'] ?> Activities</div>
    </div>
  </div>

  <div class="arrow">
    <i class='fa-light fa-chevron-right'></i>
  </div>
</div>
<?php endforeach; ?>

</div>

<script>
function openListDetail(id){
  const url = "user-list.php?id=" + id + "&R=<?= $R ?>";

  if (window.parent && typeof window.parent.openSheet === "function") {
    window.parent.openSheet(url);
  } else {
    window.location.href = url;
  }
}
</script>

</body>
</html>