<?php


require_once __DIR__ . '/includes/config.php';

$db = goguide_db();
if ($db->connect_error) die("DB connection failed");
$db->set_charset("utf8mb4");

$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) die("Not logged in");

$stmt = $db->prepare("SELECT user_id FROM session_tokens WHERE session_token=?");
$stmt->bind_param("s",$user_token);
$stmt->execute();
$stmt->bind_result($user_id);
$stmt->fetch();
$stmt->close();

if (!$user_id) die("Invalid session");


/* ---------------------------
   SAVE SETTINGS
--------------------------- */

if ($_SERVER['REQUEST_METHOD']==='POST') {

    $profile_visibility = $_POST['profile_visibility'] ?? 'public';

    $fields = [
        'show_activity_stats',
        'show_followers_count',
        'show_following_count',
        'show_images',
        'show_reviews',
        'show_lists',
        'show_challenges',
        'show_location'
    ];

    $values = [];
    foreach ($fields as $f) {
        $values[$f] = ($_POST[$f] ?? '0') === '1' ? 1 : 0;
    }

    $stmt = $db->prepare("
        UPDATE users SET
            profile_visibility=?,
            show_activity_stats=?,
            show_followers_count=?,
            show_following_count=?,
            show_images=?,
            show_reviews=?,
            show_lists=?,
            show_challenges=?,
            show_location=?
        WHERE id=?
    ");

    $stmt->bind_param(
        "siiiiiiiii",
        $profile_visibility,
        $values['show_activity_stats'],
        $values['show_followers_count'],
        $values['show_following_count'],
        $values['show_images'],
        $values['show_reviews'],
        $values['show_lists'],
        $values['show_challenges'],
        $values['show_location'],
        $user_id
    );

    $stmt->execute();
    $stmt->close();

    echo "<script>parent.postMessage('close-sheet','*');</script>";
    exit;
}


/* ---------------------------
   LOAD CURRENT SETTINGS
--------------------------- */

$stmt = $db->prepare("
SELECT profile_visibility,
       show_activity_stats,
       show_followers_count,
       show_following_count,
       show_images,
       show_reviews,
       show_lists,
       show_challenges,
       show_location
FROM users WHERE id=?
");
$stmt->bind_param("i",$user_id);
$stmt->execute();
$privacy = $stmt->get_result()->fetch_assoc();
$stmt->close();

function isOn($val){ return (int)$val === 1; }

?>
<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
body{margin:0;font-family:-apple-system,system-ui;background:#f6f6f6}
.wrap{padding:24px;padding-top:100px; padding-bottom:120px;}
h1{font-size:28px;margin-bottom:30px}

.card{
  background:#fff;
  border-radius:18px;
  padding:18px;
  margin-bottom:16px;
  display:flex;
  justify-content:space-between;
  align-items:center;
}

.title{font-weight:700;font-size:16px}

.toggle{
  position:relative;
  width:70px;
  height:34px;
}

.toggle input{
  display:none;
}

.slider{
  position:absolute;
  cursor:pointer;
  top:0;left:0;right:0;bottom:0;
  background:#ddd;
  transition:.3s;
  border-radius:34px;
}

.slider:before{
  position:absolute;
  content:"";
  height:28px;
  width:28px;
  left:3px;
  bottom:3px;
  background:white;
  transition:.3s;
  border-radius:50%;
}

input:checked + .slider{
  background:#ec5e1e;
}

input:checked + .slider:before{
  transform:translateX(36px);
}

.bottom-bar {
  position: fixed;
  left: 0;
  right: 0;
  bottom: 0;
  background: #fff;
  padding: 16px 20px;
  box-shadow: 0 -6px 20px rgba(0,0,0,.06);
  border-top: 1px solid #eee;
}

.save-btn {
  width: 100%;
  background: #ec5e1e;
  color: #fff;
  padding: 16px;
  border-radius: 14px;
  font-weight: 700;
  font-size: 17px;
  border: none;
}
select{
  padding:8px;
  border-radius:10px;
  border:1px solid #ddd;
}
    .segmented {
  display:flex;
  background:#eee;
  border-radius:30px;
  padding:4px;
  width:180px;
}

.segmented input {
  display:none;
}

.segmented label {
  flex:1;
  text-align:center;
  padding:8px 0;
  border-radius:20px;
  font-size:14px;
  font-weight:600;
  cursor:pointer;
  transition:all .2s ease;
  color:#555;
}

.segmented input:checked + label {
  background:#ec5e1e;
  color:#fff;
}
.intro{
  background:#fff;
  padding:18px;
  border-radius:18px;
  margin-bottom:25px;
  font-size:14px;
  color:#666;
  line-height:1.5;
}    
</style>
</head>
<body>

<div class="wrap">
<h1>Profile Privacy Settings</h1>

    
    
    
<div class='intro'>
<strong>Decide how you appear to others.</strong><br>
Control who can see your profile and activity details.
</div>
    
    
<form method="post">

<!-- PROFILE VISIBILITY -->

<div class="card">
  <div class="title">Profile Visibility</div>
  <select name="profile_visibility">
    <option value="public" <?= $privacy['profile_visibility']=='public'?'selected':'' ?>>Public</option>
    <option value="followers" <?= $privacy['profile_visibility']=='followers'?'selected':'' ?>>Followers Only</option>
    <option value="private" <?= $privacy['profile_visibility']=='private'?'selected':'' ?>>Private</option>
  </select>
</div>

<?php
$sections = [
    'show_location' => 'Location',
    'show_activity_stats' => 'Activity Stats',
    'show_followers_count' => 'Followers Count',
    'show_following_count' => 'Following Count',
    'show_images' => 'Images',
    'show_reviews' => 'Reviews',
    'show_lists' => 'Lists',
    'show_challenges' => 'Challenges'
];

foreach($sections as $field => $label):
?>

<div class="card">
  <div class="title"><?= $label ?></div>

  <div class="segmented">

  <input type="radio"
         id="<?= $field ?>_0"
         name="<?= $field ?>"
         value="0"
         <?= !isOn($privacy[$field]) ? 'checked' : '' ?>>
  <label for="<?= $field ?>_0">Private</label>

  <input type="radio"
         id="<?= $field ?>_1"
         name="<?= $field ?>"
         value="1"
         <?= isOn($privacy[$field]) ? 'checked' : '' ?>>
  <label for="<?= $field ?>_1">Public</label>

</div>
</div>

<?php endforeach; ?>

<div class="bottom-bar">
  <button class="save-btn">Save Changes</button>
</div>

</form>
</div>

</body>
</html>