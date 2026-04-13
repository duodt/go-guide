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

$stmt = $db->prepare("
    SELECT premium,
           premium_expiry,
           premium_commence,
           premium_type,
           premium_transaction_id,
           auto_renew_status,
           free_premium
    FROM users
    WHERE id=?
");
$stmt->bind_param("i",$user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

$premium        = (int)$user['premium'];
$freePremium    = (int)$user['free_premium'];
$expiryRaw      = $user['premium_expiry'];
$autoRenew      = (int)$user['auto_renew_status'];
$type           = $user['premium_type'];

$isActive = ($premium == 1);
$isExpired = ($premium == 0 && $expiryRaw);

?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
body{margin:0;font-family:-apple-system,system-ui;background:#f6f6f6;}
.wrap{padding:24px;padding-top:100px;padding-bottom:120px;}
h1{font-size:28px;font-weight:800;margin-bottom:30px;}
.card{
  background:#fff;
  padding:20px;
  border-radius:20px;
  margin-bottom:18px;
  box-shadow:0 4px 12px rgba(0,0,0,.04);
}
.status-active{color:#16a34a;font-weight:700;}
.status-expired{color:#dc2626;font-weight:700;}
.status-inactive{color:#999;font-weight:700;}
.btn{
  display:block;
  text-align:center;
  padding:14px;
  border-radius:14px;
  font-weight:700;
  text-decoration:none;
  margin-top:12px;
}
.btn-primary{background:#ed5f1e;color:#fff;}
.btn-secondary{background:#f1f1f1;color:#333;}
.small{font-size:13px;color:#777;margin-top:6px;}
.footer-box{
  position:fixed;
  bottom:0;
  left:0;
  right:0;
  background:#fff;
  padding:20px;
  box-shadow:0 -4px 12px rgba(0,0,0,.05);
}
</style>
</head>
<body>

<div class="wrap">

<h1>Go Guide Premium</h1>

<!-- STATUS -->
<div class="card">
 
<strong style="text-">Subscription Status</strong><br><br>

<?php if($freePremium == 1): ?>
    <div class="status-active">Free Premium Access</div>
    <div class="small">This account has complimentary Premium access.</div>

<?php elseif($isActive): ?>
    <div class="status-active">Premium Active</div>
   

    <?php if($autoRenew == 1): ?>
        <div class="small">Auto-renew is enabled via Apple.</div>
    <?php else: ?>
        <div class="small">Auto-renew is turned off.</div>
    <?php endif; ?>

<?php elseif($isExpired): ?>
    <div class="status-expired">Premium Expired</div>
    <div class="small">
        Expired on <?= date("j F Y", $expiry); ?>
    </div>

<?php else: ?>
    <div class="status-inactive">Not Subscribed</div>
    <div class="small">Upgrade to unlock Premium features.</div>
<?php endif; ?>

</div>



<!-- ACTIONS -->
<div class="card">
<strong>Manage Subscription</strong>
<div class="small">
Subscriptions are securely managed by Apple. Any billing changes must be made in your App Store settings.
</div>
<!--
<a href="https://apps.apple.com/account/subscriptions"
   target="_blank"
   rel="noopener noreferrer"
   class="btn btn-secondary">
   Manage in App Store
</a>
-->


</div>
<a href="#" class="btn btn-secondary" onclick="restorePurchases(); return false;">
   Restore Purchases
</a>

<a href="#" class="btn btn-secondary" style="background-color:#ec5e1e;color:white" onclick="parent.openSheet('support.php?Rand=<?php echo $Rnd ?>&options=1'); return false;">
   Get help with your subscription
</a>
</div>

<?php if(!$isActive && $freePremium != 1): ?>
<div class="footer-box">
    <a href="#" class="btn btn-primary" onclick="startPremium(); return false;">
        Upgrade to Premium
    </a>
</div>
<?php endif; ?>

<script>
  function restorePurchases() {
    if (window.webkit && window.webkit.messageHandlers && window.webkit.messageHandlers.routeDownloader) {
      window.webkit.messageHandlers.routeDownloader.postMessage({ type: "restore" });
    } else {
      alert("🚫 Restore Purchases feature is not currently available");
    }
  }



</script>

</body>
</html>