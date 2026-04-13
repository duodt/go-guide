<script>
window.onload = function () {
  if (window.webkit?.messageHandlers?.upgradeSuccess) {
    console.log("📡 Sending upgradeSuccess postMessage from upgrade-success.php");
    window.webkit.messageHandlers.upgradeSuccess.postMessage("go");
  }
};
</script>
<?php ob_start();
require_once __DIR__ . '/includes/config.php';

// Database configuration  //
// Create connection and select DB 
$db = goguide_db(); 
 
if ($db->connect_error) { 
    die("Unable to connect database: " . $db->connect_error); 
} 
 
$user_token=$_COOKIE['tkn'];
if($user_token==''){header("location:onboard.php");}

$result402=mysqli_query($db, "SELECT * FROM session_tokens where session_token='$user_token'")or die('Error' . mysqli_error());             
$row = mysqli_fetch_array($result402);										 
$user_logged_in =$row ['user_id']; 

?>



<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$input = file_get_contents('php://input');
$data = json_decode($input, true);
$receipt = $data['receipt'] ?? null;
$sharedSecret = '6d6ec83d881640259d49e871fdb5eed9';

$productId = $transactionId = $purchaseDate = $expiresDate = $productType = 'Not found';

function formatAppleDate($rawDate) {
    try {
        $date = new DateTime($rawDate);
        return $date->format('Y-m-d H:i');
    } catch (Exception $e) {
        return $rawDate;
    }
}

if ($receipt) {
    $payload = json_encode([
        "receipt-data" => $receipt,
        "password" => $sharedSecret,
        "exclude-old-transactions" => true
    ]);

    $url = "https://buy.itunes.apple.com/verifyReceipt";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    $response = curl_exec($ch);
    curl_close($ch);

    $result = json_decode($response, true);
    file_put_contents("debug-latest.json", json_encode($result, JSON_PRETTY_PRINT));

    $allReceipts = $result['latest_receipt_info'] ?? $result['receipt']['in_app'] ?? [];

    // Sort by most recent expiry date
    usort($allReceipts, function ($a, $b) {
        return ($b['expires_date_ms'] ?? 0) <=> ($a['expires_date_ms'] ?? 0);
    });

    $latest = $allReceipts[0] ?? null;

    if ($latest) {
        $productId     = $latest['product_id'] ?? 'unknown';
        $transactionId = $latest['original_transaction_id'] ?? 'unknown';
        $purchaseDate  = isset($latest['purchase_date']) ? formatAppleDate($latest['purchase_date']) : 'Not found';
        $expiresDate   = isset($latest['expires_date'])  ? formatAppleDate($latest['expires_date'])  : 'Not found';

        if ($productId === '0011') {
            $productType = 'Monthly';
        } elseif ($productId === '0012') {
            $productType = 'Annually';
        }
        
        
        // ---- Add this inside the "if ($latest)" block ----

// This assumes $db and $user_logged_in are available above this file.
// If not, include your DB connection and session user logic here.
if (!isset($user_logged_in)) {
    // fallback for testing
    $user_logged_in = $_SESSION['user_id'] ?? 1; // default to 1 if not set
}

// Update database
if (isset($db) && $user_logged_in) {
    $stmt = $db->prepare("UPDATE users SET premium = 1, premium_expiry = ?, premium_commence = ?, premium_type = ?, premium_transaction_id = ? WHERE id = ?");
    $stmt->bind_param("ssssi", $expiresDate, $purchaseDate, $productType, $latestTransactionId, $user_logged_in);
    $stmt->execute();
    $stmt->close();
    
    
    // Save a new subscription record in user_subscriptions
$originalTransactionId = $latest['original_transaction_id'] ?? '';
$latestTransactionId = $latest['transaction_id'] ?? '';
$autoRenewStatus = $result['pending_renewal_info'][0]['auto_renew_status'] ?? 1;
$rawPayload = json_encode($result, JSON_PRETTY_PRINT);

// Check if this original_transaction_id already exists
$check = $db->prepare("SELECT id FROM user_subscriptions WHERE original_transaction_id = ?");
$check->bind_param("s", $originalTransactionId);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    // Update existing row
    $check->bind_result($subId);
    $check->fetch();
    $update = $db->prepare("UPDATE user_subscriptions SET 
        product_id = ?, 
        latest_transaction_id = ?, 
        purchase_date = ?, 
        expires_date = ?, 
        auto_renew_status = ?, 
        subscription_status = 'active', 
        last_apple_payload = ? 
        WHERE id = ?");
    $update->bind_param(
        "ssssisi",
        $productId,
        $latestTransactionId,
        $purchaseDate,
        $expiresDate,
        $autoRenewStatus,
        $rawPayload,
        $subId
    );
    $update->execute();
    $update->close();
} else {
    // Insert new subscription
    $insertStmt = $db->prepare("INSERT INTO user_subscriptions (
        user_id, product_id, original_transaction_id, latest_transaction_id,
        purchase_date, expires_date, auto_renew_status, subscription_status, last_apple_payload
    ) VALUES (?, ?, ?, ?, ?, ?, ?, 'active', ?)");

    $insertStmt->bind_param(
        "isssssis",
        $user_logged_in,
        $productId,
        $originalTransactionId,
        $latestTransactionId,
        $purchaseDate,
        $expiresDate,
        $autoRenewStatus,
        $rawPayload
    );
    $insertStmt->execute();
    $insertStmt->close();
    
    // Also update users table with premium details after insert
$stmt = $db->prepare("UPDATE users SET premium = 1, premium_expiry = ?, premium_commence = ?, premium_type = ?, premium_transaction_id = ? WHERE id = ?");
$stmt->bind_param("ssssi", $expiresDate, $purchaseDate, $productType, $latestTransactionId, $user_logged_in);
$stmt->execute();
$stmt->close();
}
$check->close();

    
    
} else {
    file_put_contents("db-error.log", "Missing DB or user ID\n", FILE_APPEND);
}

        
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    
    <!-- Meta -->
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, minimum-scale=1, minimal-ui, viewport-fit=cover">
	<meta name="theme-color">
	<meta name="author" content="Duo" /> 
    <meta name="keywords" content="" /> 
    <meta name="robots" content="" /> 
	
	
    <!-- Favicons Icon -->
	<link rel="shortcut icon" type="image/x-icon" href="assets/images/favicon.png" />
    
    <!-- Title -->
	<title>Go Guide</title>
	
	<!-- PWA Version -->
	<link rel="manifest" href="manifest.json">
    
    <!-- Stylesheets -->
	<link rel="stylesheet" href="assets/vendor/bootstrap-touchspin/dist/jquery.bootstrap-touchspin.min.css">
    <link rel="stylesheet" href="assets/vendor/swiper/swiper-bundle.min.css">
    <link rel="stylesheet" type="text/css" href="assets/css/style.css?v=1.1">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@100;300;400;700;900&family=Roboto+Slab:wght@100;300;500;600;800&display=swap" rel="stylesheet">
 <script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
     <script src="assets/js/set-theme.js"></script>

    <meta charset="UTF-8">
    <title>Premium Success</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, sans-serif;
            margin: 0;
            background-color: #f9f9f9;
            text-align: center;
            padding: 40px 20px;
        }

        .confetti-icon {
            background: url('https://cdn-icons-png.flaticon.com/512/190/190411.png') no-repeat center;
            background-size: contain;
            width: 100px;
            height: 100px;
            margin: 0 auto 20px;
            position: relative;
        }

        .confetti-icon::after {
            content: "";
            background-size: cover;
            position: absolute;
            top: -60px;
            left: -60px;
            width: 220px;
            height: 220px;
            pointer-events: none;
        }

        h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }

        p.sub {
            font-size: 16px;
            color: #555;
            margin-bottom: 30px;
        }

        .card {
    background: white;
    border-radius: 25px 25px 0 0;
    padding: 20px;
    box-shadow: 0 -6px 20px rgba(0, 0, 0, 0.05);
    text-align: left;
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    max-width: none;
    width: 100%;
    box-sizing: border-box;
            top:340px
}


        .card h2 {
            font-size: 18px;
            margin-bottom: 20px;
        }

        .card ul {
            list-style: none;
            padding: 0;
        }

        .card ul li {
            padding-left: 24px;
            margin-bottom: 10px;
            position: relative;
            font-size: 15px;
            line-height: 1.4;
        }

        .card ul li::before {
            content: '✓';
            color: #00cc66;
            font-weight: bold;
            position: absolute;
            left: 0;
        }

        .status {
            font-size: 16px;
            line-height: 1.6;
            margin-top: 20px;
        }

        .button {
            display: inline-block;
            margin-top: 25px;
            padding: 14px 24px;
            background-color: white;
            color: black;
            font-weight: bold;
            border-radius: 12px;
            border: 1px solid #ddd;
            font-size: 16px;
            text-decoration: none;
        }

        .button:active {
            background: #f0f0f0;
        }
    </style>
</head>
<body>

    <div id='log'></div>
    <div class="confetti-icon" style="margin-top:30px"></div>

    <h1>Welcome to Premium!</h1>
    <p class="sub">You’ve just unlocked every feature – your next adventure starts now.</p>

    <div class="card">
        <h2>Here’s what you can do:</h2>
        <ul>
            <li>Explore Unlimited Routes</li>
            <li>Unlock Exclusive Local Offers</li>
            <li>Find Routes & Businesses Nearest to you</li>
            <li>Use Offline Maps & 3D Previews</li>
            <li>Check Live Weather Conditions</li>
            <li>Stay on Track with Live Sharing + Wrong Turn Alerts</li>
        </ul>

<center>
    <button id='exploreBtn' class="button" style='text-align:center;'>Start Exploring</button>
    </center>
    </div>

</body>
</html>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const btn = document.getElementById("exploreBtn");
  if (btn) {
    btn.addEventListener("click", function () {
      //console.log("✅ Start Exploring clicked");
      window.location.href = "menu.php"; // or whatever it should do
    });
  }
});
</script>
 

<!-- ✅ HTML visible in your app's WebView 
<h1>✅ Subscription Successful</h1>
<p><strong>Product ID:</strong> <?= htmlspecialchars($productId) ?></p>
<p><strong>Subscription Type:</strong> <?= htmlspecialchars($productType) ?></p>
<p><strong>Purchased:</strong> <?= htmlspecialchars($purchaseDate) ?></p>
<p><strong>Expires:</strong> <?= htmlspecialchars($expiresDate) ?></p>
<p><strong>Transaction ID:</strong> <?= htmlspecialchars($transactionId) ?></p>
-->
    
    </div>

    
  

  <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.5.1/dist/confetti.browser.min.js"></script>
  <script>
    const duration = 5 * 1000;
    const animationEnd = Date.now() + duration;
    const defaults = { startVelocity: 30, spread: 360, ticks: 60, zIndex: 0 };

    function randomInRange(min, max) {
      return Math.random() * (max - min) + min;
    }

    const interval = setInterval(function() {
      const timeLeft = animationEnd - Date.now();

      if (timeLeft <= 0) {
        return clearInterval(interval);
      }

      confetti({
        particleCount: 5,
        origin: {
          x: randomInRange(0.1, 0.3),
          y: Math.random() - 0.2
        },
        ...defaults
      });
      confetti({
        particleCount: 5,
        origin: {
          x: randomInRange(0.7, 0.9),
          y: Math.random() - 0.2
        },
        ...defaults
      });
    }, 250);
  </script>
</body>
</html>
