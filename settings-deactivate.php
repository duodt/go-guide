<?php


require_once __DIR__ . '/includes/config.php';

$db = goguide_db();
$db->set_charset("utf8mb4");

$user_token = $_COOKIE['tkn'] ?? '';
if(!$user_token){ die("Not logged in"); }

$stmt = $db->prepare("SELECT user_id FROM session_tokens WHERE session_token=?");
$stmt->bind_param("s",$user_token);
$stmt->execute();
$stmt->bind_result($user_id);
$stmt->fetch();
$stmt->close();

if(!$user_id){ die("Invalid session"); }

/* =========================================
   HANDLE DEACTIVATION
========================================= */

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_deactivate'])){

    // Recommended: SOFT DELETE
    $stmt = $db->prepare("UPDATE users SET account_deleted=1, deleted_at=NOW() WHERE id=?");
    $stmt->bind_param("i",$user_id);
    $stmt->execute();
    $stmt->close();

    // Optional: invalidate sessions
    $stmt = $db->prepare("DELETE FROM session_tokens WHERE user_id=?");
    $stmt->bind_param("i",$user_id);
    $stmt->execute();
    $stmt->close();

    setcookie("tkn","",time()-3600,"/");

    echo "<script>window.location='goodbye.php';</script>";
    exit;
}

/* 
// HARD DELETE OPTION (use carefully)
$stmt = $db->prepare("DELETE FROM users WHERE id=?");
*/

?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
body{margin:0;font-family:-apple-system,system-ui;background:#f6f6f6;}
.wrap{padding:24px;padding-top:100px;padding-bottom:140px;}
h1{font-size:28px;font-weight:800;margin-bottom:30px;}

.card{
  background:#fff;
  padding:20px;
  border-radius:20px;
  margin-bottom:18px;
  box-shadow:0 4px 12px rgba(0,0,0,.04);
}

.warning-box{
  background:#eef1f5;
  border-radius:20px;
  padding:20px;
  margin-bottom:25px;
  border:3px solid red;
}

.warning-title{
  font-weight:800;
  font-size:18px;
}

.checkbox-row{
  display:flex;
  align-items:flex-start;
  gap:12px;
  margin-bottom:20px;
}

.checkbox-row input{
  width:22px;
  height:22px;
  margin-top:3px;
}

.checkbox-row label{
  font-size:16px;
  line-height:1.5;
}

.btn{
  display:block;
  text-align:center;
  padding:14px;
  border-radius:14px;
  font-weight:700;
  text-decoration:none;
  margin-top:12px;
    font-size:16px;
    width:100%;
}

.btn-danger{
  background:#dc2626;
  color:#fff;
}

.btn-disabled{
  background:#f1f1f1;
  color:#aaa;
}

.footer-box{
  position:fixed;
  bottom:0;
  left:0;
  right:0;
  background:#fff;
  padding:20px;
  box-shadow:0 -4px 12px rgba(0,0,0,.05);
  display:flex;
  flex-direction:column;
  align-items:center;   /* centers horizontally */
    padding-bottom:20px;
}

.small{
  font-size:13px;
  color:#777;
}
</style>
</head>
<body>

<div class="wrap">

<h1>Deactivate Account</h1>

<div class="warning-box">
  <div class="warning-title">
    ⚠️ Warning! Only continue if you would like to deactivate your account. All personal and activity data will be removed permanently.
  </div>
</div>

<form method="POST" action='deactivate-account.php'>

<div class="card">

<div class="checkbox-row">
  <input type="checkbox" id="c1">
  <label for="c1">
    I understand my personal data, activity history, challenges, stats and lists will all be removed permanently
  </label>
</div>


<div class="checkbox-row">
  <input type="checkbox" id="c4">
  <label for="c4">
    I understand that although deleting my account removes personal data, public routes, images, and contributions I have created may remain available within the app and may continue to be used by other users. 
  </label>
</div>
    
<div class="checkbox-row">
  <input type="checkbox" id="c3">
  <label for="c3">
    I understand that deleting my account is permanent and to use Go Guide again, I will need to re-register
  </label>
</div>    

<input type="hidden" name="confirm_deactivate" value="1">

</div>

<div class="footer-box">
  <button type="submit" id="deactivateBtn" class="btn btn-disabled" disabled>
    Permanently Deactivate Account
  </button>
  <div class="small" style="text-align:center;margin-top:10px;">
    This action cannot be undone.
  </div>
</div>

</form>

</div>

<script>
const checkboxes = document.querySelectorAll("input[type='checkbox']");
const btn = document.getElementById("deactivateBtn");

checkboxes.forEach(cb=>{
  cb.addEventListener("change", ()=>{
    const allChecked = [...checkboxes].every(c=>c.checked);
    btn.disabled = !allChecked;
    btn.className = allChecked ? "btn btn-danger" : "btn btn-disabled";
  });
});
</script>

</body>
</html>