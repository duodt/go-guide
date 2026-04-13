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
   SAVE
--------------------------- */

if ($_SERVER['REQUEST_METHOD']==='POST') {

    $marketing_email = ($_POST['marketing_email'] ?? '0') === '1' ? 1 : 0;
    $marketing_sms   = ($_POST['marketing_sms'] ?? '0') === '1' ? 1 : 0;

    $stmt = $db->prepare("
        UPDATE users
        SET marketing_email=?,
            marketing_sms=?
        WHERE id=?
    ");

    $stmt->bind_param("iii",$marketing_email,$marketing_sms,$user_id);
    $stmt->execute();
    $stmt->close();

    echo "<script>parent.postMessage('close-sheet','*');</script>";
    exit;
}


/* ---------------------------
   LOAD CURRENT
--------------------------- */

$stmt = $db->prepare("
    SELECT marketing_email, marketing_sms
    FROM users WHERE id=?
");
$stmt->bind_param("i",$user_id);
$stmt->execute();
$settings = $stmt->get_result()->fetch_assoc();
$stmt->close();

function isOn($v){ return (int)$v===1; }

?>
<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
body{margin:0;font-family:-apple-system,system-ui;background:#f6f6f6}
.wrap{padding:24px;padding-top:100px;padding-bottom:120px}
h1{font-size:28px;margin-bottom:10px}

.intro{
  background:#fff;
  padding:18px;
  border-radius:18px;
  margin-bottom:25px;
  font-size:14px;
  color:#666;
  line-height:1.5;
}

.card{
  background:#fff;
  border-radius:18px;
  padding:18px;
  margin-bottom:16px;
  display:flex;
  justify-content:space-between;
  align-items:center;
}

.card-left{max-width:60%}
.title{font-weight:700;font-size:16px}
.meta{font-size:13px;color:#777;margin-top:6px}

.segmented{
  display:flex;
  background:#eee;
  border-radius:30px;
  padding:4px;
  width:120px;
}

.segmented input{display:none;}

.segmented label{
  flex:1;
  text-align:center;
  padding:6px 0;
  border-radius:20px;
  font-size:13px;
  font-weight:600;
  cursor:pointer;
  transition:.2s;
  color:#555;
}

.segmented input:checked + label{
  background:#ed5f1e;
  color:#fff;
}

.bottom-bar{
  position:fixed;
  left:0;
  right:0;
  bottom:0;
  background:#fff;
  padding:16px 20px;
  box-shadow:0 -6px 20px rgba(0,0,0,.06);
  border-top:1px solid #eee;
}

.save-btn{
  width:100%;
  background:#ed5f1e;
  color:#fff;
  padding:16px;
  border-radius:14px;
  font-weight:700;
  font-size:17px;
  border:none;
}
</style>
</head>
<body>

<form method="post">

<div class="wrap">
<h1>Marketing Preferences</h1>

<div class="intro">
Choose how you'd like to hear from us about new features, updates and special offers.
You can change these preferences at any time.
</div>

<!-- EMAIL -->
<div class="card">
  <div class="card-left">
    <div class="title">Email Updates</div>
    <div class="meta">
      Receive occasional emails about new features, routes and exclusive offers.
    </div>
  </div>

  <div class="segmented">

    <input type="radio"
           id="marketing_email_0"
           name="marketing_email"
           value="0"
           <?= !isOn($settings['marketing_email'])?'checked':'' ?>>
    <label for="marketing_email_0">Off</label>

    <input type="radio"
           id="marketing_email_1"
           name="marketing_email"
           value="1"
           <?= isOn($settings['marketing_email'])?'checked':'' ?>>
    <label for="marketing_email_1">On</label>

  </div>
</div>

<!-- SMS -->
<div class="card">
  <div class="card-left">
    <div class="title">SMS Updates</div>
    <div class="meta">
      Receive occasional SMS messages about new features, routes and exclusive offers.
    </div>
  </div>

  <div class="segmented">

    <input type="radio"
           id="marketing_sms_0"
           name="marketing_sms"
           value="0"
           <?= !isOn($settings['marketing_sms'])?'checked':'' ?>>
    <label for="marketing_sms_0">Off</label>

    <input type="radio"
           id="marketing_sms_1"
           name="marketing_sms"
           value="1"
           <?= isOn($settings['marketing_sms'])?'checked':'' ?>>
    <label for="marketing_sms_1">On</label>

  </div>
</div>

</div>

<div class="bottom-bar">
  <button type="submit" class="save-btn">Save Changes</button>
</div>

</form>

</body>
</html>