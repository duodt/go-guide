<?php
header('Content-Type: text/html; charset=utf-8');

$routeId = $_GET['id'] ?? 0;

require_once __DIR__ . '/includes/config.php';

if ($db->connect_error) {
    die("Database error");
}
$db->set_charset("utf8mb4");

// Require login
$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) {
    echo "<script>window.location.href='login.php';</script>";
    exit;
}

$tokenRes = $db->query("SELECT user_id FROM session_tokens WHERE session_token='$user_token'");
$userRow  = $tokenRes->fetch_assoc();
$userId   = $userRow['user_id'] ?? 0;

$routeRes = $db->query("SELECT name FROM routes WHERE id='$routeId'");
$routeRow = $routeRes->fetch_assoc();
$routeName = $routeRow['name'] ?? 'Route';


$userEmail = "";

if ($userId) {
    $userRes = $db->query("SELECT email FROM users WHERE id='$userId'");
    if ($userRes && $userRes->num_rows > 0) {
        $userData = $userRes->fetch_assoc();
        $userEmail = $userData['email'] ?? "";
    }
}

?>
<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>

<style>
body{
  background:#fff;
  font-family:Inter, sans-serif;
  padding:20px;
}
h2{
  font-weight:700;
  margin-bottom:6px;
}
.sub{
  font-size:14px;
  color:#666;
  margin-bottom:20px;
}
.form-group{
  margin-bottom:16px;
}
label{
  font-weight:600;
  font-size:14px;
}
select, textarea, input{
  width:100%;
  padding:12px;
  border-radius:12px;
  border:1px solid #ddd;
  font-size:14px;
}
textarea{
  min-height:120px;
  resize:none;
}
.btn-submit{
  width:100%;
  background:#ed5f1e;
  color:#fff;
  border:none;
  padding:14px;
  border-radius:12px;
  font-weight:600;
  margin-top:10px;
}
.success-box{
  text-align:center;
  padding:40px 20px;
}
.success-box i{
  font-size:40px;
  color:#28a745;
}
</style>
</head>

<body>

<div id="reportForm">
  <h2 style="margin-top:100px">Report an Issue</h2>
  <div class="sub">Route: <strong><?= htmlspecialchars($routeName) ?></strong></div>

  <form id="issueForm">
    <input type="hidden" name="route_id" value="<?= $routeId ?>">

    <div class="form-group">
      <label>What’s the issue?</label>
      <select name="issue_type" required>
        <option value="">Select an issue</option>
        <option value="Incorrect information">Incorrect information</option>
        <option value="Route problem">Route problem (blocked / unsafe)</option>
        <option value="Map issue">Map issue</option>
        <option value="Offensive content">Offensive content</option>
        <option value="Other">Other</option>
      </select>
    </div>

    <div class="form-group">
      <label>Additional details (optional)</label>
      <textarea name="message" placeholder="Tell us more..."></textarea>
    </div>

    <div class="form-group">
      <label>Your email </label>
      <input type="email" name="email" value="<?php echo $userEmail ?>"  placeplaceholder="So we can follow up">
    </div>

    <button type="submit" class="btn-submit">
      Submit Report
    </button>
  </form>
</div>

<div id="successMessage" style="display:none;margin-top:100px">
  <div class="success-box">
    <i class="fa fa-check-circle"></i>
    <h3 style="margin-top:20px">Report Sent</h3>
    <p>Thanks for helping improve Go Guide.</p>
  </div>
</div>

<script>
$("#issueForm").submit(function(e){
  e.preventDefault();

  $.post("api/save-route-issue.php", $(this).serialize(), function(res){
    if(res.success){
      $("#reportForm").hide();
      $("#successMessage").show();

      setTimeout(function(){
        if(window.parent && typeof window.parent.closeTopSheet === "function"){
          window.parent.closeTopSheet();
        }
      }, 1800);
    } else {
      alert("Something went wrong.");
    }
  }, "json");
});
</script>

</body>
</html>
