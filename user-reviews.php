<?php

require_once __DIR__ . '/includes/config.php';

ob_start();
header('Content-Type: text/html; charset=utf-8');

$db = goguide_db();
if ($db->connect_error) die("DB error");
$db->set_charset("utf8mb4");

/* =========================
   AUTH
========================= */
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

$user_logged_in = (int)$user['id'];
$profile_id = isset($_GET['id']) ? (int)$_GET['id'] : $user_logged_in;

$resProfile = $db->query("SELECT first_name FROM users WHERE id = $profile_id LIMIT 1");
$profileUser = $resProfile ? $resProfile->fetch_assoc() : null;
$profileFirstName = $profileUser['first_name'] ?? '';

/* =========================
   FETCH REVIEWS
========================= */

$stmt = $db->prepare("
  SELECT 
    r.id as review_id,
    r.rating,
    r.review,
    r.created,
    r.tags,
    r.difficulty,
    r.busy,
    rt.id as route_id,
    rt.name as route_name,
    rt.preview_image
  FROM walking_route_ratings r
  LEFT JOIN routes rt ON rt.id = r.route_id
  WHERE r.user_id = ?
  ORDER BY r.created DESC
");

$stmt->bind_param("i", $profile_id);
$stmt->execute();
$reviews = $stmt->get_result();
?>
<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>My Reviews</title>

<style>
body {
  margin:0;
  font-family:-apple-system,BlinkMacSystemFont,sans-serif;
  background:#f5f5f5;
  padding:20px;
}

h1 {
  font-size:24px;
  font-weight:800;
  margin:40px 0 20px;
}

.review-card {
  background:#fff;
  border-radius:20px;
  padding:18px;
  margin-bottom:18px;
  box-shadow:0 8px 20px rgba(0,0,0,0.05);
}

.route-header {
  display:flex;
  gap:14px;
  align-items:center;
  margin-bottom:14px;
}

.route-thumb {
  width:70px;
  height:70px;
  border-radius:14px;
  object-fit:cover;
  flex-shrink:0;
}

.route-title {
  font-weight:700;
  font-size:16px;
}

.review-date {
  font-size:13px;
  color:#888;
  margin-top:2px;
}

.stars {
  color:#ed5f1e;
  margin-bottom:10px;
}

.review-text {
  font-size:14px;
  line-height:1.5;
  margin-bottom:10px;
}

.meta-tags {
  display:flex;
  flex-wrap:wrap;
  gap:6px;
  margin-top:8px;
}

.tag {
  background:#f3f3f3;
  border-radius:999px;
  padding:6px 10px;
  font-size:12px;
  font-weight:500;
}

.review-image {
  width:100%;
  border-radius:14px;
  margin-top:12px;
  object-fit:cover;
  max-height:240px;
}

.empty {
  text-align:center;
  color:#888;
  margin-top:60px;
  font-size:15px;
}
a {
  text-decoration:none;
  color:inherit;
}
</style>
</head>
<body>
    
    
<h1 style="margin-top:100px">
<?= ($profile_id === $user_logged_in)
    ? "My Reviews"
    : htmlspecialchars($profileFirstName) . "'s Reviews" ?>
</h1>
<?php if ($reviews->num_rows === 0): ?>
  <div class="empty">
    You haven’t left any reviews yet.
  </div>
<?php endif; ?>

<?php while ($row = $reviews->fetch_assoc()): ?>

<?php
// Fetch first approved image
$imgRes = $db->query("
  SELECT reduced_image
  FROM walking_route_rating_images
  WHERE rating_id = {$row['review_id']}
  AND approved = 1
  AND (media_deleted IS NULL OR media_deleted = '')
  LIMIT 1
");
$img = $imgRes->fetch_assoc();
$reviewImage = $img['reduced_image'] ?? null;

$routeImage = $row['preview_image']
  ? "" . ltrim($row['preview_image'], '/')
  : "https://app.local-tourist.co.uk/new/images/placeholderImage3.png";
?>

<a href="completed-route-overview.php?id=<?= (int)$row['route_id'] ?>">

<div class="review-card">

  <div class="route-header">
    <img src="<?= htmlspecialchars($routeImage) ?>" class="route-thumb">
    <div>
      <div class="route-title">
        <?= htmlspecialchars($row['route_name'] ?? 'Route') ?>
      </div>
      <div class="review-date">
        <?= date("j M Y", strtotime($row['created'])) ?>
      </div>
    </div>
  </div>

  <div class="stars">
    <?php
      for ($i=1; $i<=5; $i++) {
        echo $i <= $row['rating']
          ? "<i class='fa-solid fa-star'></i>"
          : "<i class='fa-regular fa-star'></i>";
      }
    ?>
  </div>

  <?php if ($row['review']): ?>
    <div class="review-text">
      <?= nl2br(htmlspecialchars($row['review'])) ?>
    </div>
  <?php endif; ?>

  <?php if ($row['difficulty'] || $row['busy'] || $row['tags']): ?>
  <div class="meta-tags">
    <?php if ($row['difficulty']): ?>
      <span class="tag"><?= htmlspecialchars($row['difficulty']) ?></span>
    <?php endif; ?>
    <?php if ($row['busy']): ?>
      <span class="tag"><?= htmlspecialchars($row['busy']) ?></span>
    <?php endif; ?>
    <?php
      if ($row['tags']) {
        $tags = explode(',', $row['tags']);
        foreach ($tags as $t) {
          echo "<span class='tag'>" . htmlspecialchars(trim($t)) . "</span>";
        }
      }
    ?>
  </div>
  <?php endif; ?>

  <?php if ($reviewImage): ?>
    <img src="../new/<?= htmlspecialchars($reviewImage) ?>" class="review-image">
  <?php endif; ?>

</div>
</a>

<?php endwhile; ?>

<script src="https://kit.fontawesome.com/92727ac460.js"></script>

</body>
</html>
