<?php
ob_start();
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

$Rnd = bin2hex(random_bytes(10)); // 20 chars

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require_once __DIR__ . "/includes/db.php";

if (empty($_COOKIE['tkn'])) {
    header("Location: onboard.php");
    exit;
}
$user_token = $_COOKIE['tkn'];

$result402 = mysqli_query($db, "SELECT * FROM session_tokens WHERE session_token='$user_token'") or die('Error: ' . mysqli_error($db));
$row = mysqli_fetch_array($result402);
$user_logged_in = (int)($row['user_id'] ?? 0);

if (!$user_logged_in) {
    header("Location: onboard.php");
    exit;
}


/* -----------------------------
   User
----------------------------- */
$result302 = mysqli_query($db, "SELECT * FROM users WHERE id='$user_logged_in'") or die('Error: ' . mysqli_error($db));
$u = mysqli_fetch_array($result302);

$first_name = $u['first_name'] ?? '';
$last_name  = $u['last_name'] ?? '';
$picture    = $u['picture'] ?? '';
$hometown    = $u['hometown'] ?? '';
$email      = $u['email'] ?? '';
$premium    = (int)($u['premium'] ?? 0);
$units      = $u['units'] ?? 'Metric';
$public_profile = (int)($u['public_profile'] ?? 0);

$profile_pic_approved = (int)($u['profile_pic_approved'] ?? 0);
if ($picture == '' || $profile_pic_approved == 0) {
  $picture = 'https://local-tourist.co.uk/app2/assets/images/avatar/avatar.jpg';
}

/* -----------------------------
   Profile pic from user_profile_pics (unchanged)
----------------------------- */
$result3021 = mysqli_query($db, "
  SELECT * FROM user_profile_pics
  WHERE user_id = '$user_logged_in'
    AND (image_deleted IS NULL OR image_deleted = 0)
  ORDER BY id DESC
") or die('Error: ' . mysqli_error($db));
$p = mysqli_fetch_array($result3021);

$file_url = $p['file_url'] ?? $picture;
$approved = (int)($p['approved'] ?? 1);

if (!preg_match('/^https?:\/\//', $file_url)) {
    $file_url = 'https://app.local-tourist.co.uk/new/' . $file_url;
}

$user_id = $user_logged_in;
?>

<link
  href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap-grid.min.css"
  rel="stylesheet"
>


<style>
  :root {
  --orange: #ff5a1f;
  --text: #000;
  --muted: #9b9b9b;
  --line: #ededed;
}

* {
  box-sizing: border-box;
  font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
}

body {
  margin: 0;
  background: #fff;
}

.app {
  max-width: 390px;
  margin: 0 auto;
  padding: 16px;
}
.top-bar { display:flex; justify-content:space-between; margin-bottom:8px; }
.icons span {
  margin-left: 16px;
  font-size: 18px;
}

/* Profile */
.profile {
  position: relative;
}
.avatar-wrap { position:relative; width:72px; height:72px; }
.avatar-wrap img { width:100px; height:100px; border-radius:50%; object-fit:cover; }
.location { font-size:18px; font-weight:500; }
.since { font-size:14px; color:#b0b0b0; margin-top:2px; }
.follow-row { display:flex; align-items:center; margin-top:26px; }
.follow-row > div { margin-right:28px; }
.label { font-size:14px; color:#555; display:block; }
.follow-row strong { font-size:18px; }
.badge { margin-left:auto; width:32px; height:32px; border-radius:50%; color:#fff; display:flex; align-items:center; justify-content:center; font-weight:800; }
hr { border:none; border-top:1px solid var(--line); margin:20px 0; }
.stats-header { display:flex; justify-content:space-between; align-items:center; }
.stats-header h2 { font-size:18px; margin:0; }
.see-all { font-size:15px; }
.stats-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-top:14px; }
.stat { border-radius:14px; padding:14px; background-color:#f9f9f9; }
.stat span { font-size:14px; color:#777; }
.stat strong { display:block; font-size:22px; margin-top:4px; }
.menu-card { margin-top:24px; border-radius:16px; background:#fff; box-shadow:0 0 0 1px var(--line); overflow:hidden; }
.menu-item { display:flex; justify-content:space-between; align-items:center; padding:16px; border-bottom:1px solid var(--line); font-size:14px; }
.menu-item:last-child { border-bottom:none; }
body.sheet-lock { overflow:hidden; }
#sheetStack { position:fixed; inset:0; pointer-events:none; z-index:999999; }
.sheet-backdrop { position:absolute; inset:0; background:rgba(0,0,0,.4); opacity:0; transition:opacity .3s ease; pointer-events:auto; }
.sheet-backdrop.show { opacity:1; }
.sheet { position:fixed; inset:0; background:#fff; transition:transform .35s cubic-bezier(.2,.8,.2,1); pointer-events:auto; }
.sheet.from-right { transform:translateX(100%); transition:transform .32s cubic-bezier(.4,0,.2,1); }
.sheet.from-right.open-right { transform:translateX(0); }
.sheet.from-bottom { transform:translateY(100%); opacity:0; transition: transform .65s cubic-bezier(.16,1,.3,1), opacity .45s ease; }
.sheet.from-bottom.open-bottom { transform:translateY(0); opacity:1; }
.sheet-close { position:fixed; top:50px; left:16px; width:44px; height:44px; border-radius:50%; background:#fff; border:none; display:flex; align-items:center; justify-content:center; font-size:20px; color:#000; cursor:pointer; box-shadow:0 4px 12px rgba(0,0,0,.2); z-index:1000000; }
.sheet-body { height:100%; overflow-y:auto; }
.action-sheet { position:fixed; left:0; right:0; bottom:0; padding:10px 12px 18px; transform:translateY(110%); transition:transform .22s ease; z-index:9999; }
.sheet-handle { width:44px; height:5px; border-radius:999px; background:rgba(255,255,255,.75); margin:0 auto 10px; }
.sheet-card { border-radius:14px; overflow:hidden; box-shadow:0 12px 30px rgba(0,0,0,.18); margin-bottom:10px; background:rgba(255,255,255,.7); backdrop-filter:blur(2.5px) saturate(80%); -webkit-backdrop-filter:blur(14px) saturate(180%); }
.sheet-item { width:100%; border:0; background:transparent; padding:14px 16px; font-size:17px; line-height:1.2; text-align:center; color:#111; cursor:pointer; }
.sheet-item + .sheet-item { border-top:1px solid rgba(0,0,0,.08); }
.sheet-item:active { background:rgba(0,0,0,.06); }
.sheet-danger { color:#ff3b30; font-weight:600; }
.sheet-cancel { font-weight:700; }
.sheet-open .action-sheet { transform:translateY(0); }
.options-backdrop { position:fixed; inset:0; background:rgba(0,0,0,.35); opacity:0; pointer-events:none; transition:opacity .2s ease; z-index:1500000; }
.sheet-open .options-backdrop { opacity:1; pointer-events:auto; }

.edit {
position: absolute;
    bottom: 0;
    right: -25;
    width: 25px;
    height: 25px;
    background: #fff;
    border-radius: 50%;
    font-size: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    top: 75 !important;
}

.profile h1 {
  font-size: 30px;
  font-weight: 600;
  margin: 12px 0 2px;
  margin-top:30px;
}
.options-backdrop{
  z-index: 1500000; /* BELOW action sheet, ABOVE app */
}
/* Sheet stack (iframe pages) */
#sheetStack { z-index: 1000000; }

/* Options sheet */
.action-sheet { z-index: 1500001; }

/* Options backdrop */
.options-backdrop { z-index: 1500000; }

.sheet-open .options-backdrop{
  opacity: 1;
  pointer-events: auto;
}

/* STACK BACKDROP — must be absolute, NOT fixed */
.sheet-backdrop{
  position: absolute;
  inset: 0;
  background: rgba(0,0,0,.4);
  opacity: 0;
  pointer-events: auto;
  transition: opacity .3s ease;
}

.sheet-backdrop.show{
  opacity: 1;
}
#sheetStack{
  position: fixed;
  inset: 0;
  z-index: 2000000;
}

.sheet{
  z-index: 2000001;
}
.top-bar {
  display: flex;
  align-items: center;
  padding: 12px;
}

.glass-pill {
    display: flex;
    align-items: center;
    padding: 8px 14px;
    gap: 2px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(2.5px) saturate(80%);
    -webkit-backdrop-filter: blur(14px) saturate(180%);
    border: 1px solid rgba(255, 255, 255, 0.35);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12), inset 0 1px 0 rgba(255, 255, 255, 0.6);
    z-index: 999;
}

.glass-pill span {
  width: 34px;
  height: 34px;

  display: flex;
  align-items: center;
  justify-content: center;

  border-radius: 50%;
  cursor: pointer;

  transition: background 0.15s ease, transform 0.15s ease;
}

.glass-pill span i,
.glass-pill .ellipsis {
  font-size: 18px;
  color: #000;
}

.ellipsis {
  line-height: 1;
  margin-top: -2px;
}

/* Tap feedback */
.glass-pill span:active {
  background: rgba(0, 0, 0, 0.08);
  transform: scale(0.92);
}
#sheetStack {
  pointer-events: none;
}

#sheetStack .sheet,
#sheetStack .sheet-backdrop {
  pointer-events: auto;
}
.options-backdrop {
  pointer-events: none;
}

.sheet-open .options-backdrop {
  pointer-events: auto;
}
.top-bar {
  position: fixed;
  top: 50px !important;
  left:20px;
  z-index: 999; /* above everything */
  margin-left: 10px !important;
}

.setting {
  background-color: #eee;
  padding: 10px;
  width: 100%;
  border: 0;
  color: black;
  height: 50px;
  padding-top:15px;
  align-items: center;  
  margin-bottom:14px;
}
.spacerTop {margin-top:24px;border-top:1px solid #eee;}

.title{
    font-weight: 900;
    font-size: 28px;
    letter-spacing: -.2px;
}
</style>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, max-scale=1.0">
<script src="https://kit.fontawesome.com/92727ac460.js" crossorigin="anonymous"></script>
<title>Profile</title>
</head>
<body>
<br>
<div class='app' style='padding-top:80px'>
<!-- Top icons -->
<div class="top-bar" style='position:fixed;width:90%'>
  <div class="spacer"></div>
</div>
  

<div class="title" style="margin-top:20px">Settings</div>


<h3 style='margin-top:32px'>Account &amp; Profile</h3>
  <div class='setting' onclick="parent.openSheet('edit-profile.php?Rand=<?php echo $Rnd ?>&options=1'); return false;" > 
    <div class='row' >
        <div class='col-1'><i class='fa fa-pencil'></i> </div>
         <div class='col-9'>Edit Profile  </div>
           <div class='col-2' style='text-align:right'><i class='fa fa-chevron-right'></i> </div>
</div>
</div>

<div class='setting' onclick="parent.openSheet('settings-privacy.php?Rand=<?php echo $Rnd ?>&options=1'); return false;" > 
    <div class='row' >
        <div class='col-1'><i class='fa fa-lock'></i> </div>
         <div class='col-9'>Profile Privacy Settings  </div>
           <div class='col-2' style='text-align:right'><i class='fa fa-chevron-right'></i> </div>
</div>
</div>



<div class='setting' onclick="parent.openSheet('settings-marketing.php?Rand=<?php echo $Rnd ?>&options=1'); return false;" > 
    <div class='row' >
        <div class='col-1'><i class='fa fa-megaphone'></i> </div>
         <div class='col-9'>Marketing Preferences  </div>
           <div class='col-2' style='text-align:right'><i class='fa fa-chevron-right'></i> </div>
</div>
</div>


<div class='setting' onclick="parent.openSheet('settings-premium.php?Rand=<?php echo $Rnd ?>&options=1'); return false;"> 
    <div class='row' >
        <div class='col-1'><i class='fa fa-medal'></i> </div>
         <div class='col-9'>Manage Go Guide Premium  </div>
           <div class='col-2' style='text-align:right'><i class='fa fa-chevron-right'></i> </div>
</div>
</div>


<!--
<div class='setting' > 
    <div class='row' >
        <div class='col-1'><i class='fa fa-ban'></i> </div>
         <div class='col-9'>Blocked Users </div>
           <div class='col-2' style='text-align:right'><i class='fa fa-chevron-right'></i> </div>
</div>
</div>
   --> 
    


<div class='spacerTop'></div>

<h3>Contact Us</h3>



<div class='setting'  onclick="parent.openSheet('support.php?Rand=<?php echo $Rnd ?>&options=1'); return false;">
    <div class='row' >
        <div class='col-1'><i class='fa fa-question-circle'></i> </div>
         <div class='col-9'>Help &amp; Support </div>
           <div class='col-2' style='text-align:right'><i class='fa fa-chevron-right'></i> </div>
</div>
</div>
    
    
   <div class='spacerTop'></div> 
    
<h3>App Settings</h3>

<div class='setting' onclick="openAppleHealthSettings()">
  <div class='row'>
    <div class='col-1'><i class='fa fa-heart'></i></div>
    <div class='col-9'>Apple Health</div>
    <div class='col-2' style='text-align:right'><i class='fa fa-chevron-right'></i></div>
  </div>
</div>


<div class='setting' onclick="restorePurchases()">
    <div class='row' >
        <div class='col-1'><i class='fa fa-wallet'></i> </div>
         <div class='col-9'>Restore Purchases </div>
           <div class='col-2' style='text-align:right'><i class='fa fa-chevron-right'></i> </div>
</div>
</div>

 <script>
  function restorePurchases() {
    if (window.webkit && window.webkit.messageHandlers && window.webkit.messageHandlers.restorePurchases) {
      window.webkit.messageHandlers.restorePurchases.postMessage({ type: "restore" });
    } else {
      alert("🚫 Restore Purchases feature is not currently available");
    }
  }
</script>
      <script>
  function openAppleHealthSettings() {
    if (
      window.webkit &&
      window.webkit.messageHandlers &&
      window.webkit.messageHandlers.openAppleHealthSettings
    ) {
      window.webkit.messageHandlers.openAppleHealthSettings.postMessage({});
    } else {
      alert("Apple Health settings are only available in the app");
    }
  }

  function restorePurchases() {
    if (window.webkit && window.webkit.messageHandlers && window.webkit.messageHandlers.restorePurchases) {
      window.webkit.messageHandlers.restorePurchases.postMessage({ type: "restore" });
    } else {
      alert("🚫 Restore Purchases feature is not currently available");
    }
  }
</script>
         

<div class='spacerTop'></div>

<h3>Legal</h3>

<div class='setting' onclick="parent.openSheet('terms.php?Rand=<?php echo $Rnd ?>&options=1'); return false;"> 
    <div class='row' >
        <div class='col-1'><i class='fa fa-gavel'></i> </div>
         <div class='col-9'>Terms of Use </div>
           <div class='col-2' style='text-align:right'><i class='fa fa-chevron-right'></i> </div>
</div>
</div>


<div class='setting' onclick="parent.openSheet('settings-privacy-policy.php?Rand=<?php echo $Rnd ?>&options=1'); return false;"> 
    <div class='row' >
        <div class='col-1'><i class='fa fa-eye'></i> </div>
         <div class='col-9'>Privacy Policy  </div>
           <div class='col-2' style='text-align:right'><i class='fa fa-chevron-right'></i> </div>
</div>
</div>

<div class='spacerTop'></div>
<br>
<center><span onclick="parent.openSheet('settings-deactivate.php?Rand=<?php echo $Rnd ?>&options=1'); return false;" style='color:red;text-decoration:none'><i class='fa fa-times'></i> Deactivate my account</span>
    <br><br>
    
    
    
    
