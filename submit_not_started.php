<?php
require_once __DIR__ . '/includes/config.php';

$Token   = $_POST['Token'] ?? '';
$routeId = $_POST['ID'] ?? '';
$reason  = trim($_POST['reason'] ?? '');

$feedbackSubmitted = false;

// ✅ Get the logged-in user from the session token cookie
$user_token = $_COOKIE['tkn'] ?? '';
$user_logged_in = null;
$first_name = '';

if ($user_token) {
    $sessionQuery = $db->prepare("SELECT user_id FROM session_tokens WHERE session_token = ?");
    $sessionQuery->bind_param("s", $user_token);
    $sessionQuery->execute();
    $sessionResult = $sessionQuery->get_result();
    if ($sessionRow = $sessionResult->fetch_assoc()) {
        $user_logged_in = $sessionRow['user_id'];
    }
}

if ($user_logged_in) {
    $userQuery = $db->prepare("SELECT first_name, last_name, picture FROM users WHERE id = ?");
    $userQuery->bind_param("i", $user_logged_in);
    $userQuery->execute();
    $userResult = $userQuery->get_result();
    if ($userRow = $userResult->fetch_assoc()) {
        $first_name = $userRow['first_name'];
        $last_name = $userRow['last_name'];
        $picture = $userRow['picture'];
    }
}

// ✅ If feedback provided, insert + delete old route data
if (!empty($reason) && !empty($Token) && !empty($user_logged_in)) {

    // Insert feedback
    $stmt = $db->prepare("
        INSERT INTO route_feedback_not_started (user_id, route_id, route_token, reason, submitted_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
    $stmt->bind_param("iiss", $user_logged_in, $routeId, $Token, $reason);
    $stmt->execute();

    // Delete any unfinished activity for that route
    $delete = $db->prepare("DELETE FROM user_route_activity WHERE route_token = ?");
    $delete->bind_param("s", $Token);
    $delete->execute();

    $feedbackSubmitted = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Route Feedback</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="assets/css/style.css">

<!DOCTYPE html>
<html lang="en">
<head>
	<!-- Meta -->
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, minimum-scale=1, minimal-ui, viewport-fit=cover">
	<meta name="theme-color" content="#2196f3">
	<meta name="author" content="DexignZone" /> 
    <meta name="keywords" content="" /> 
    <meta name="robots" content="" /> 
	<meta name="description" content="Foodia - Food Restaurant Mobile App Template ( Bootstrap 5 + PWA )"/>
	<meta property="og:title" content="Foodia - Food Restaurant Mobile App Template ( Bootstrap 5 + PWA )" />
	<meta property="og:description" content="Foodia - Food Restaurant Mobile App Template ( Bootstrap 5 + PWA )" />
	<meta property="og:image" content="https://makaanlelo.com/tf_products_007/foodia/xhtml/social-image.png"/>
	<meta name="format-detection" content="telephone=no">
	
    <!-- Favicons Icon -->
	<link rel="shortcut icon" type="image/x-icon" href="assets/images/favicon.png" />
    
    <!-- Title -->
	<title>Discover</title>
	
	<!-- PWA Version -->
	<link rel="manifest" href="manifest.json">
    
    <!-- Stylesheets -->
	<link rel="stylesheet" href="assets/vendor/bootstrap-touchspin/dist/jquery.bootstrap-touchspin.min.css">
    <link rel="stylesheet" href="assets/vendor/swiper/swiper-bundle.min.css">
    <link rel="stylesheet" type="text/css" href="assets/css/style.css?b=1">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@100;300;400;700;900&family=Roboto+Slab:wght@100;300;500;600;800&display=swap" rel="stylesheet">
 <script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
</head>   
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
    
<body>
    
    <style>
body {
  margin: 0;
  font-family: "Lato", sans-serif;
  background: #fff;
}
.container {
  max-width: 600px;
  margin: 80px auto 100px;
  padding: 0 20px;
  text-align: center;
}
h2 {
  font-size: 1.3rem;
  font-weight: 700;
  margin-bottom: 6px;
}
p {
  color: #555;
  font-size: 0.95rem;
  margin-bottom: 12px;
}
textarea {
  display: block;
  width: 100%;
  border: 1px solid #ddd;
  border-radius: 8px;
  height: 90px;
  font-size: 0.95rem;
  padding: 10px;
  box-sizing: border-box;
  resize: none;
  outline: none;
  margin-bottom: 16px;
}
button {
  display: block;
  width: 100%;
  background: #000;
  color: #fff;
  border: none;
  border-radius: 8px;
  padding: 12px 0;
  font-size: 0.95rem;
  cursor: pointer;
}
.message {
  background: #f9f9f9;
  border: 1px solid #ddd;
  border-radius: 10px;
  padding: 30px;
  text-align: center;
}
.footer {
  position: fixed;
  bottom: 0;
  left: 0;
  right: 0;
  background: #fff;
  border-top: 1px solid #ddd;
  display: flex;
  justify-content: center;
  align-items: center;
  padding: 14px 0;
  font-size: 14px;
  color: #777;
}
</style>
<div class="container">
<?php if ($feedbackSubmitted): ?>
  <div class="message" style="margin-top:120px">
    <h2>Thanks, <?php echo"$first_name";?>!</h2>
    <p>We appreciate your feedback,it will help us to improve future routes and app updates.</p>
  </div>
<?php else: ?>
  <h2>It looks like you didn’t start the route</h2>
  <p>Could you tell us why?</p>
  <form action="submit_not_started.php" method="POST">
    <input type="hidden" name="Token" value="<?= htmlspecialchars($Token) ?>">
    <input type="hidden" name="ID" value="<?= htmlspecialchars($routeId) ?>">
    <textarea name="reason" placeholder="e.g. bad weather, ran out of time, forgot to start tracking..."></textarea>
    <button type="submit">Submit Feedback</button>
  </form>
<?php endif; ?>
</div>

<div class="footer">
  <?php include('Footer.php'); ?>
</div>
</body>
</html>
