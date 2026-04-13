<?php

require_once __DIR__ . '/includes/config.php';

$db = goguide_db();
$Rnd = bin2hex(openssl_random_pseudo_bytes(10)); 


$q = trim($_GET['q'] ?? '');
if (strlen($q) < 2) exit;

$stmt = $db->prepare("
SELECT 
  u.id,
  u.first_name,
  u.last_name,
  u.picture,
  upp.file_url AS approved_pic
FROM users u

LEFT JOIN user_profile_pics upp 
  ON upp.user_id = u.id
  AND upp.approved = 1
  AND upp.image_deleted IS NULL
  AND upp.id = (
      SELECT MAX(id)
      FROM user_profile_pics
      WHERE user_id = u.id
        AND approved = 1
        AND image_deleted IS NULL
  )

WHERE u.profile_visibility IN ('public','followers')
AND (
     u.first_name LIKE CONCAT('%', ?, '%')
  OR u.last_name LIKE CONCAT('%', ?, '%')
  OR CONCAT(u.first_name, ' ', u.last_name) LIKE CONCAT('%', ?, '%')
)

ORDER BY u.first_name
LIMIT 100
");

$stmt->bind_param("sss", $q, $q, $q);
$stmt->execute();
$res = $stmt->get_result();

while ($u = $res->fetch_assoc()) {

  // Avatar logic
  if (!empty($u['approved_pic'])) {
      $pic = '../new/' . ltrim($u['approved_pic'], '/');
  } elseif (!empty($u['picture'])) {
      $pic = '../new/' . ltrim($u['picture'], '/');
  } else {
      $pic = '../new/uploads/default-profile.png';
  }

  echo '
  <a href="#"
     onclick="parent.openSheet(\'profile.php?r='.$Rnd.'&ID='.$u['id'].'\'); return false;"
     style="
       display:flex;
       align-items:center;
       gap:14px;
       padding:14px 0;
       border-bottom:1px solid #eee;
       text-decoration:none;
       color:#000;
     ">

    <img src="'.$pic.'"
         style="
           width:44px;
           height:44px;
           border-radius:50%;
           object-fit:cover;
         ">

    <div style="font-weight:700;">
      '.htmlspecialchars($u['first_name'].' '.$u['last_name']).'
    </div>

  </a>';
}