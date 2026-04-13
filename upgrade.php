<?php 
require_once __DIR__ . '/includes/config.php';

ob_start(); header("location:new-upgrade.php"); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Go Guide Premium</title>
    <script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #fff;
            margin: 0;
            padding: 20px;
            height: 100vh;
           
            flex-direction: column;
            justify-content: space-between;
            box-sizing: border-box;
        }
        .close-btn {
            position: absolute;
           border-radius:50%;
            background: #eee;
            border: none;
            font-size: 20px;
            cursor: pointer;
            height:40px;
            width:40px;
            margin-left:-30px;
            color:black !important;
        }
        .features-container {
            border: 1px solid #ddd;
            border-radius: 10px;
            padding: 15px;
            width: 100%;
        }
        .checkmark-box {
            border-left: 1px solid #ddd;
            border-radius: 10px;
            padding: 15px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
        }
        .lock-icon {
            font-size: 20px;
            color: #ed5f1e;
            margin-bottom: 10px;
        }
        .checkmark {
            color: #ed5f1e;
            font-size: 18px;
            margin-bottom: 8px;
        }
        .buttons {
            position: fixed;
            bottom: 0;
            left: 0;
            width: 100%;
            background: white;
            padding: 15px;
            box-shadow: 0 -2px 5px rgba(0, 0, 0, 0.1);
            text-align: center;
        }
        .buttons button {
            width: 90%;
            max-width: 400px;
            padding: 12px;
            border: none;
            border-radius: 25px;
            font-size: 14px;
            color: white;
            cursor: pointer;
            font-weight: bold;
            background: #ed5f1e;
            margin: 5px 0;
        }
        .row.align-items-start {
            align-items: start;
        }
         @keyframes fadeIn {
      from { opacity: 0; transform: translateY(10px); }
      to { opacity: 1; transform: translateY(0); }
    }
    </style>
</head>
<body>
  
   <br><br> 
    
    <?php 
    
// Connect to DB (you already have this)
$db = goguide_db();
if ($db->connect_error) {
    die("Unable to connect database: " . $db->connect_error);
}


$user_token=$_COOKIE['tkn'];

if($user_token==''){header("location:login.php");}


$result402=mysqli_query($db, "SELECT * FROM session_tokens where session_token='$user_token'")or die('Error' . mysqli_error());
$row = mysqli_fetch_array($result402);
$user_logged_in =$row ['user_id'];


$result302=mysqli_query($db, "SELECT * FROM users where id='$user_logged_in'")or die('Error' . mysqli_error());
$row = mysqli_fetch_array($result302);
$first_name =$row ['first_name'];
$last_name =$row ['last_name'];
$picture =$row ['picture'];
$premium = $row ['premium'];
$units = $row['units'];
if($picture==''){$picture='https://local-tourist.co.uk/app2/assets/images/avatar/avatar.jpg';}

    
    
    $sql0 = "INSERT INTO user_activity (user_id, activity_type, module, subject_id)
VALUES ('$user_logged_in', 'View', 'Upgrade', '0')";
if ($db->query($sql0) === TRUE) { } else { }

    
    ?>
   
    <style>
         :root {
      --accent: #ed5f1e;
      --bg-light: #fff;
      --text: #000;
      --subtext: #666;
    }
.trial-banner {
      background: #fff2ec;
      border: 2px dashed var(--accent);
      border-radius: 10px;
      padding: 12px 16px;
      margin: 15px 0;
      font-size: 1em;
      text-align: center;
    }
    .trial-banner strong {
      display: block;
      font-size: 1.2em;
      color: var(--accent);
      margin-bottom: 6px;
    }
.feature-table {
  background-color: #eee;
  border-radius: 12px;
  padding: 20px;
  max-width: 400px;
  font-family: sans-serif;
  box-shadow: 0 0 10px rgba(0,0,0,0.05);
}

.feature-table table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
}

.feature-table th {
  font-weight: 600;
  padding-bottom: 10px;
  border-bottom: 1px solid #ccc;
}

.feature-table td {
  padding: 4px 0;
  vertical-align: middle;
    font-size:13px;
}

.feature-table .x {
  color: #d9534f; /* red */
  font-weight: bold;
text-align: center;
}

.feature-table .check {
  color: #28a745; /* green */
  font-weight: bold;
text-align: center;
}
 .pricing-options {
     
      max-width: 400px;
      margin: auto;
    }

    .pricing-button {
      position: relative;
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 16px;
      border: 2px solid #ccc;
      border-radius: 12px;
      background: white;
      cursor: pointer;
      text-align: left;
      width: 100%;
      transition: border-color 0.3s;
    }

    .pricing-button.selected {
      border-color: #28a745;
      background: #fdfefc;
    }

    .pricing-button .left .title {
      font-weight: bold;
      font-size: 16px;
      display: flex;
      align-items: center;
      gap: 6px;
        color:black;
    }

    .pricing-button .left .subtitle {
      font-size: 12px;
      color: #555;
      margin-top: 4px;
    }

    .pricing-button .right {
      text-align: right;
    }

    .per-month {
      font-weight: bold;
      font-size: 16px;
        color:black;
    }

    .label {
      font-size: 14px;
      color: #555;
      margin-top: 4px;
    }

    .dot {
      display: inline-block;
      width: 8px;
      height: 8px;
      border-radius: 50%;
    }

    .green {
      background-color: #28a745;
    }

    .grey {
      background-color: #999;
    }

    .badge {
      position: absolute;
      top: -10px;
      right: 0px;
      background-color: #28a745;
      color: white;
      font-size: 12px;
      padding: 2px 8px;
      border-radius: 12px;
      font-weight: bold;
    }
     .btn-learn {
      margin: 40px auto;
      display: block;
      padding: 12px 24px;
      border: none;
      background-color: #28a745;
      color: white;
      font-size: 16px;
      border-radius: 8px;
      cursor: pointer;
    }

/* Modal backdrop */
    .modal-overlay {
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, 0.4);
      display: none;
      z-index: 999;
      justify-content: flex-end;
         display: none;
  flex-direction: column;
  justify-content: flex-end;
    }

    /* Bottom sheet */
    .modal-content {
      background: white;
      width: 100%;
      border-radius: 24px 24px 0 0;
      padding: 30px 20px 40px;
      max-height: 90vh;
      overflow-y: auto;
      animation: slideUp 0.3s ease-out;
      position: relative;
    }

    /* Slide up animation */
    @keyframes slideUp {
      from {
        transform: translateY(100%);
      }
      to {
        transform: translateY(0);
      }
    }

        .modal-close-btn {
      position: absolute;
      top: 14px;
      right: 20px;
      font-size: 24px;
      cursor: pointer;
      color: #555;
    }
        .modal-overlay.show {
  display: flex;
}
        
        
    .feature {
      display: flex;
      align-items: flex-start;
      margin-bottom: 20px;
    }

    .feature-icon {
      color: #28a745;
      font-size: 22px;
      margin-right: 12px;
      line-height: 1.2;
    }

    .feature-text {
      font-size: 14.5px;
      line-height: 1.45;
    }

    .feature-text strong {
      display: block;
      font-weight: 600;
      margin-bottom: 2px;
      font-size: 15.5px;
    }

</style>
    
    
    
    <div class='row' style="margin-top:-6px">
        <div class='col-11' style="margin-top:35px">
           <img src='images/GoGuidePremiumBadge.png' style="margin-left:-8px;width:300px">
            
            <h2 style="font-weight:900">Unlock Everything!</h2>
        </div>
        
        <div class='col-1' style="margin-top:px">
        <a href="javascript:history.back()"><button class="close-btn"><i class='fa-light fa-times'></i></button></a>
        </div>
    </div>
   
    
     <div class="trial-banner">
      <strong>Start Free Today!</strong>
      Enjoy full access for 3 days - no charge unless you stay subscribed.
    </div>
    
        <!-- HTML -->
<div class="feature-table" style="margin-top:-10px">
  <table>
    <thead>
      <tr>
        <th style='font-size:12px;'>Feature</th>
        <th style='font-size:12px;text-align:center'>Free</th>
        <th style='font-size:12px;text-align:center'>Premium</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>Number of Routes (Per Month)</td>
        <td style='text-align:center'>0</td>
        <td style='text-align:center'>∞</td>
      </tr>
      <tr>
        <td>Exclusive Discounts (Per Month)</td>
        <td style='text-align:center'>0</td>
        <td style='text-align:center'>∞</td>
      </tr>
      <tr>
        <td>Offline Maps</td>
        <td class="x">✕</td>
        <td class="check">✔︎</td>
      </tr>
        <tr>
        <td>Create Your Own Routes</td>
        <td class="x">✕</td>
        <td class="check">✔︎</td>
      </tr>
      <tr>
        <td>3D Route Previews</td>
        <td class="x">✕</td>
        <td class="check">✔︎</td>
      </tr>
      <tr>
        <td>Wrong Turn Alert</td>
        <td class="x">✕</td>
        <td class="check">✔︎</td>
      </tr>
      <tr>
        <td>Live Weather</td>
        <td class="x">✕</td>
        <td class="check">✔︎</td>
      </tr>
      <tr>
        <td>Live Sharing</td>
        <td class="x">✕</td>
        <td class="check">✔︎</td>
      </tr>
      <tr>
        <td>Create & Share Trips</td>
        <td class="x">✕</td>
        <td class="check">✔︎</td>
      </tr>
    </tbody>
  </table>
    
  

</div>

     <center><a href='#' onclick="openModal()" style="color:black;margin-top:8px"><u> Explore The Full Benefits</u></a></center>

    
    
  <div class="modal-overlay" id="featureModal">
  <div class="modal-content">
    <span class="modal-close-btn" onclick="closeModal()">&times;</span>
    <h2 style="font-weight:700">Go Guide Premium</h2>
<br>
    <div class="feature">
      <div class="feature-icon" style='color:green'>✔︎</div>
      <div class="feature-text">
        <strong>Unlimited Routes</strong>
        Never miss a stunning walk again
      </div>
    </div>

    <div class="feature">
      <div class="feature-icon" style='color:green'>✔︎</div>
      <div class="feature-text">
        <strong>Offline Maps</strong>
        Explore with confidence – even with no signal
      </div>
    </div>
      
      
      <div class="feature">
      <div class="feature-icon" style='color:green'>✔︎</div>
      <div class="feature-text">
        <strong>Create & Share Routes</strong>
        Open the map and start walking, we'll track you and create a route
      </div>
    </div>
      

    <div class="feature">
      <div class="feature-icon" style='color:green'>✔︎</div>
      <div class="feature-text">
        <strong>3D Route Previews</strong>
        Know exactly what to expect before you go
      </div>
    </div>

    <div class="feature">
      <div class="feature-icon" style='color:green'>✔︎</div>
      <div class="feature-text">
        <strong>Exclusive Discounts</strong>
        Save on Food, Drink & Activities
      </div>
    </div>

    <div class="feature">
      <div class="feature-icon" style='color:green'>✔︎</div>
      <div class="feature-text">
        <strong>Live Sharing</strong>
        Keep friends and family in the loop
      </div>
    </div>

    <div class="feature">
      <div class="feature-icon" style='color:green'>✔︎</div>
      <div class="feature-text">
        <strong>Wrong Turn Alerts</strong>
        Stay safe on the trail
      </div>
    </div>

    <div class="feature">
      <div class="feature-icon" style='color:green'>✔︎</div>
      <div class="feature-text">
        <strong>Live Weather</strong>
        Be prepared, Not surprised
      </div>
    </div>
  </div>
</div>

 
  <script>
function triggerIAP(productId, successUrl, expiredUrl) {
  const spinner = document.getElementById('loadingSpinner');
  if (spinner) spinner.style.display = 'flex'; // Show spinner

  console.log("🔔 Button clicked");

  // Optional fallback to hide spinner after 10s
  setTimeout(() => {
    if (spinner) spinner.style.display = 'none';
  }, 10000);

  if (window.webkit?.messageHandlers?.subscribeToProduct) {
    console.log("📡 Sending to JSBridge...");
    window.webkit.messageHandlers.subscribeToProduct.postMessage({
      product: productId,
      success: successUrl,
      expired: expiredUrl
    });
  } else {
    console.log("❌ Bridge not available");
    if (spinner) spinner.style.display = 'none';
    alert("Please update to the latest version of the app to subscribe.");
  }
}


  

</script>

    
<!-- JS -->
<script>
  function openModal() {
    document.getElementById('featureModal').style.display = 'flex';
  }

  function closeModal() {
    document.getElementById('featureModal').style.display = 'none';
  }

  // Optional: Close when clicking outside modal
  document.getElementById('featureModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
  });
</script>
<br>
  <!-- Yearly Button --> 
  <button class="pricing-button selected" onclick="triggerIAP('0012', 'https://app.local-tourist.co.uk/new/upgrade-success.php?q=1', 'https://app.local-tourist.co.uk/new/upgrade.php')" style="width:48%;display:inline-block">
  
    <div class="left">
      <div class="title">Yearly <span class="dot green"></span> <span class="price">£19.99</span></div>
      <div class="subtitle">Billed at £19.99 annually</div>
    </div>
    
    <span class="badge">-44% off!</span>
  </button>
 
  <!-- Monthly Button -->
  <button class="pricing-button" onclick="triggerIAP('0011', 'https://app.local-tourist.co.uk/new/upgrade-success.php?q=1', 'https://app.local-tourist.co.uk/new/upgrade.php')" style="width:48%;display:inline-block">
    <div class="left">
      <div class="title">Monthly <span class="dot grey"></span> <span class="price">£2.99 </span></div>
      <div class="subtitle">Billed at £2.99 monthly</div>
    </div>
       <span class="badge">3 days free!</span>
  </button>

<br><br>
  <center><small>No Commitment, Cancel anytime.</small></center>
    
    
    

    
 
  <script>
  document.querySelectorAll('.pricing-button').forEach(button => {
    button.addEventListener('click', () => {
      // Reset all buttons
      document.querySelectorAll('.pricing-button').forEach(btn => {
        btn.classList.remove('selected');
        const dot = btn.querySelector('.dot');
        if (dot) {
          dot.classList.remove('green');
          dot.classList.add('grey');
        }
      });

      // Activate selected
      button.classList.add('selected');
      const dot = button.querySelector('.dot');
      if (dot) {
        dot.classList.remove('grey');
        dot.classList.add('green');
      }

      // 🔥 Manually call triggerIAP here with correct product ID
      if (button.innerText.includes('Yearly')) {
        triggerIAP('0012', 'https://app.local-tourist.co.uk/new/upgrade-success.php?q=1', 'https://app.local-tourist.co.uk/new/upgrade.php');
      } else {
        triggerIAP('0011', 'https://app.local-tourist.co.uk/new/upgrade-success.php?q=1', 'https://app.local-tourist.co.uk/new/upgrade.php');
      }
    });
  });
</script>

    
    
      
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
  
    
    
    <div id="loadingSpinner" style="
  position: fixed;
  top: 0; left: 0;
  width: 100vw;
  height: 100vh;
  background: rgba(255,255,255,0.8);
  z-index: 9999;
  display: none;
  align-items: center;
  justify-content: center;
  font-size: 22px;
  font-weight: bold;
  color: black;
">
  <div class="spinner-border" role="status"></div>
  
</div>

    
</body>
</html>