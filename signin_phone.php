<!DOCTYPE html>
<html lang="en">
<head>
  <script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
  <script src="https://appleid.cdn-apple.com/appleauth/static/jsapi/appleid/1/en_US/appleid.auth.js"></script>
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>

  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login Screen</title>
  <style>
    /* [your original styles remain unchanged] */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body, html {
      height: 100%;
      font-family: sans-serif;
    }

    .background {
      background: url('images/loginbg.webp') no-repeat center center/cover;
      height: 100vh;
      width: 100%;
      display: flex;
      flex-direction: column;
      justify-content: flex-end;
      align-items: center;
      padding-bottom: 4rem;
    }

    .headline {
      color: white;
      font-size: 1.8rem;
      font-weight: bold;
      margin-bottom: 10rem;
      text-align: center;
      margin-top: 40px;
    }

    button.btn, a.btn {
      display: flex;
      align-items: center;
      justify-content: center;
      position: relative;
      border-radius: 50px;
      padding: 1rem 2rem;
      font-size: 1rem;
      font-weight: bold;
      width: 90%;
      max-width: 350px;
      margin-bottom: 1rem;
      cursor: pointer;
      text-decoration: none;
      border: none;
      background-color: white;
      color: black;
    }

    .create {
      background-color: white;
      color: black;
    }

    .sign {
      background-color: #ed5f1e;
      color: white;
    }

    .icon {
      background-color: #ed5f1e;
      color: white;
      border-radius: 50%;
      width: 32px;
      height: 32px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: bold;
      font-size: 1rem;
      position: absolute;
      left: 16px;
    }

    .top-section {
      display: flex;
      flex-direction: column;
      align-items: center;
      margin-top: auto;
      padding-bottom: 2rem;
    }

    .bottom-section {
      width: 100%;
      display: flex;
      flex-direction: column;
      align-items: center;
    }

    .logo {
      width: 80px;
      margin-bottom: 19rem;
    }

    .signin-options {
      width: 100%;
      display: flex;
      flex-direction: column;
      align-items: center;
    }

    .btn.phone .icon { background-color: #444; }
    .btn.fb .icon { background-color: #3b5998; }
    .btn.apple .icon { background-color: #000; }
    .btn.google .icon { background-color: #ed5f1e; }

    a.btn { color: black; text-decoration: none; }
    a.btn:visited { color: black; }
    a.btn:hover, a.btn:active { color: black; }

    .phone-login-wrapper {
      width: 100%;
      display: flex;
      flex-direction: column;
      align-items: center;
      margin-top: 2rem;
      padding: 0 1rem;
    }

    .phone-card {
      border-radius: 20px;
      padding: 1rem;
      width: 100%;
      max-width: 350px;
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
    }

    .phone-card input {
      width: 100%;
      padding: 1rem;
      font-size: 1rem;
      border: none;
      border-radius: 12px;
      margin-bottom: 1rem;
      background: #f5f5f5;
      box-shadow: inset 0 0 0 2px #ccc;
    }

    .phone-card input:focus {
      outline: none;
      box-shadow: inset 0 0 0 2px #ed5f1e;
    }

    .phone-card button {
      width: 100%;
      padding: 1rem;
      font-size: 1rem;
      font-weight: bold;
      background-color: #ed5f1e;
      color: white;
      border: none;
      border-radius: 30px;
      cursor: pointer;
      transition: 0.2s ease;
    }

    .phone-card button:hover {
      background-color: #d94e16;
    }
  </style>
</head>
<body>
  <div class="background">
    <div class="top-section">
      <img src="images/ggicon.png" alt="Logo" class="logo" />
      <div class="headline" style="width:100%;position: absolute; top: 47%; left: 50%; transform: translateX(-50%); color: white;">
       &nbsp;
      </div>
    </div>

    <!-- ✅ Error message box -->
    <div id="loginErrorMessage" style="
      display: none;
      color: #fff;
      background: rgba(255, 0, 0, 0.8);
      padding: 1rem;
      border-radius: 10px;
      margin-bottom: 1rem;
      text-align: center;
      font-weight: bold;
    "></div>

    <div class="bottom-section" style="padding-top:50px">
      <div class="phone-login-wrapper">
        <div class="phone-card">
          <div id="phone-step-1">
            <input type="text" id="phoneNumber" placeholder="Enter your mobile number" inputmode="numeric" pattern="[0-9]*" autocomplete="tel" oninput="this.value = this.value.replace(/\s+/g, '')" />
            <button onclick="sendPhoneCode()">Send Code</button>
          </div>

          <div id="phone-step-2" style="display: none;">
            <input type="text" id="verifyCode" placeholder="Enter 6-digit code" inputmode="numeric" pattern="[0-9]*" maxlength="6" />
            <button onclick="verifyPhoneCode()">Verify</button>
          </div>
        </div>
      </div>
    </div>
  </div>
<?php
    function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';

    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[random_int(0, $charactersLength - 1)];
    }

    return $randomString;
}

$Rand = generateRandomString();

    ?>
  <script>
    function showLoginError(message) {
      const box = document.getElementById('loginErrorMessage');
     box.innerHTML = message;

      box.style.display = 'block';
      setTimeout(() => {
        box.style.display = 'none';
      }, 5000);
    }

    function sendPhoneCode() {
      const phone = document.getElementById('phoneNumber').value.trim();

      fetch('send_sms_code.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ phone })
      })
      .then(res => res.json())
      .then(res => {
        if (res.status === 'sent') {
          document.getElementById('phone-step-1').style.display = 'none';
          document.getElementById('phone-step-2').style.display = 'block';
        } else if (res.status === 'unregistered') {
          showLoginError("That number isn't registered. <a href='new_register.php' style='color:white'><u>Sign up?</u>");
        } else {
          showLoginError(res.message || 'Could not send code.');
        }
      })
      .catch(() => {
        showLoginError("Something went wrong. Please try again.");
      });
    }

    function verifyPhoneCode() {
      const phone = document.getElementById('phoneNumber').value.trim();
      const code = document.getElementById('verifyCode').value.trim();

      fetch('verify_sms_code.php', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  credentials: 'include', // ✅ CRITICAL fix
  body: JSON.stringify({ phone, code })
})

      .then(res => res.json())
      .then(res => {
        if (res.status === 'success') {
  // iOS fix: wait before navigating so cookie sticks
  document.body.innerHTML = "<div style='color:white;text-align:center;margin-top:50%;font-size:18px;'>Logging you in...</div>";
  setTimeout(() => {
    window.location.href = '/new/index.php?Rand=<?php echo $Rand ?>';
  }, 1000);
}
 else if (res.status === 'fail') {
          showLoginError("Incorrect code. Please try again.");
        } else {
          showLoginError(res.message || "Something went wrong.");
        }
      })
      .catch(() => {
        showLoginError("Unable to verify. Please try again.");
      });
    }
  </script>
</body>
</html>
