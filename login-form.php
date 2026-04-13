<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign In – Go Guide</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>

<!-- Apple Sign-In -->
<script type="text/javascript" src="https://appleid.cdn-apple.com/appleauth/static/jsapi/appleid/1/en_US/appleid.auth.js"></script>

<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Inter', sans-serif; }
body { background:#f6f6f6; min-height:100vh; display:flex; flex-direction:column; }
.page { flex:1; padding:100px 24px 20px; display:flex; flex-direction:column; }

.close-btn{
  position:absolute; top:60px; right:20px; width:42px; height:42px; border-radius:50%;
  background:#e9e9e9; display:flex; align-items:center; justify-content:center;
  font-size:18px; cursor:pointer;
}

h1 { font-size:32px; font-weight:800; margin-bottom:18px; }
.sub { color:#777; font-size:14px; line-height:1.6; margin-bottom:18px; }

.btn{
  width:100%; padding:18px; border-radius:30px; font-size:16px; font-weight:600;
  display:flex; align-items:center; justify-content:center; gap:12px;
  margin-bottom:18px; cursor:pointer; transition:all .2s ease;
}
.btn:active{ transform:scale(0.97); }
.btn-apple{ background:#000; color:#fff; border:none; }
.btn-phone{ background:#fff; border:1px solid #ddd; color:#111; }
.btn-ghost{ background:#f3f3f3; border:1px solid #e3e3e3; color:#111; }

.panel{ display:none; }
.panel.active{ display:block; }

.field{
  width:100%;
  padding:16px 18px;
  border-radius:18px;
  border:1px solid #ddd;
  font-size:18px;
  background:#fff;
  margin:14px 0 8px;
}

.small-link{ color:#111; font-weight:600; text-decoration:underline; cursor:pointer; display:inline-block; margin-top:12px; }
.error{ color:#b00020; font-size:13px; margin-top:10px; }
.ok{ color:#1b7f3b; font-size:13px; margin-top:10px; }

.terms{ padding:20px 24px 30px; font-size:13px; color:#777; line-height:1.6; text-align:center; }
.terms a{ color:#000; font-weight:600; text-decoration:underline; }

.note {
  margin-top:10px;
  font-size:13px;
  color:#777;
  line-height:1.5;
}
</style>
</head>

<body>

<div class="close-btn" id="closeBtn">✕</div>

<div class="page">

  <!-- PANEL 1: CHOOSE SIGN-IN METHOD -->
  <div id="panelChoice" class="panel active">
    <h1 style="margin-top:50px">Sign in</h1>
    <div class="sub">Choose how you’d like to sign in.</div>

    <button class="btn btn-apple" id="btnApple" type="button"> Sign in with Apple</button>
    <button class="btn btn-phone" id="btnPhone" type="button">📱 Sign in with Phone Number</button>

    <div class="note">
      Don’t have an account?
      <a href="new_register.php" style="color:#111;font-weight:600;text-decoration:underline;">Create one</a>
    </div>
  </div>

  <!-- PANEL 2: PHONE NUMBER -->
  <div id="panelPhone" class="panel">
    <h1 style="margin-top:50px">Your phone number</h1>
    <div class="sub">We’ll text you a 6-digit code to sign you in.</div>

    <form id="PhoneSendForm">
      <input class="field" id="phoneNumber" type="tel" inputmode="numeric" value="07" />
      <button class="btn btn-phone" type="submit" id="sendBtn">Send code</button>
    </form>

    <span class="small-link"  id="backToChoice1">Back</span>
    <div id="sendErr" class="error"></div>
    <div id="sendOk" class="ok"></div>
  </div>

  <!-- PANEL 3: VERIFY CODE -->
  <div id="panelCode" class="panel">
    <h1 style="margin-top:50px">Verification code</h1>
    <div class="sub">Enter the 6-digit code we sent.</div>

    <form id="PhoneVerifyForm">
      <input class="field" id="verifyCode" type="tel" inputmode="numeric" maxlength="6" placeholder="123456" />
      <button class="btn btn-phone" type="submit" id="verifyBtn">Verify</button>
    </form>

    <span class="small-link" id="backToPhone">Back</span>
    <div id="verifyErr" class="error"></div>
  </div>

</div>

<div class="terms">
  By continuing, you agree to our
  <a href="https://goguide.uk/terms.php" target="_blank" rel="noopener">Terms of Service</a> and
  <a href="https://goguide.uk/privacy.php" target="_blank" rel="noopener">Privacy Policy</a>.
</div>

<!-- Hidden Apple button like old page -->
<button style="display:none" id="appleid-signin" data-type="sign in"></button>

  
  
  <script>
function appNav(action) {
  if (window.webkit?.messageHandlers?.appNavigation) {
    window.webkit.messageHandlers.appNavigation.postMessage({ action });
  }
}

function hideAppNav() {
  appNav("hideTabBar");
}

function showAppNav() {
  appNav("showTabBar");
}

document.addEventListener("DOMContentLoaded", hideAppNav);
window.addEventListener("pageshow", hideAppNav);
</script>
  
<script>
let LOGIN_PHONE = "";

function showPanel(id){
  document.querySelectorAll(".panel").forEach(p => p.classList.remove("active"));
  document.getElementById(id).classList.add("active");
}

function setErr(elId, msg){ document.getElementById(elId).textContent = msg || ""; }
function setOk(elId, msg){ document.getElementById(elId).textContent = msg || ""; }

document.getElementById("btnPhone").addEventListener("click", () => {
  showPanel("panelPhone");
  setTimeout(() => document.getElementById("phoneNumber").focus(), 50);
});

document.getElementById("backToChoice1").addEventListener("click", () => showPanel("panelChoice"));

document.getElementById("backToPhone").addEventListener("click", () => {
  showPanel("panelPhone");
  setTimeout(() => document.getElementById("phoneNumber").focus(), 50);
});

// Close X: back through flow first, then history.back()
document.getElementById("closeBtn").addEventListener("click", () => {
  if (document.getElementById("panelCode").classList.contains("active")) return showPanel("panelPhone");
  if (document.getElementById("panelPhone").classList.contains("active")) return showPanel("panelChoice");

  showAppNav();
  setTimeout(() => window.history.back(), 150);
});
</script>

<script>
// ============================
// SEND LOGIN CODE (existing endpoint)
// POST JSON { phone } to send_sms_code.php
// ============================
$("#PhoneSendForm").on("submit", function(e){
  e.preventDefault();

  setErr("sendErr","");
  setOk("sendOk","");

  const phone = ($("#phoneNumber").val() || "").trim();
  if(!phone){ setErr("sendErr","Enter your mobile number"); return; }

  LOGIN_PHONE = phone;

  $("#sendBtn").prop("disabled", true).text("Sending...");

  fetch("send_sms_code.php", {
    method: "POST",
    headers: { "Content-Type":"application/json" },
    body: JSON.stringify({ phone })
  })
  .then(r => r.json())
  .then(res => {
    if(res.status === "sent"){
      setOk("sendOk", res.message || "Code sent.");
      showPanel("panelCode");
      setTimeout(() => document.getElementById("verifyCode").focus(), 50);
    } else if(res.status === "unregistered"){
      setErr("sendErr", "That number isn't registered. Create an account first.");
    } else {
      setErr("sendErr", res.message || "Could not send code.");
    }
  })
  .catch(() => setErr("sendErr","Something went wrong. Please try again."))
  .finally(() => $("#sendBtn").prop("disabled", false).text("Send code"));
});

// ============================
// VERIFY LOGIN CODE (existing endpoint)
// POST JSON { phone, code } to verify_sms_code.php
// IMPORTANT: credentials:'include' (your old working fix)
// ============================
$("#PhoneVerifyForm").on("submit", function(e){
  e.preventDefault();

  setErr("verifyErr","");

  const code = ($("#verifyCode").val() || "").trim();
  if(!code){ setErr("verifyErr","Enter the 6-digit code"); return; }

  const phone = (LOGIN_PHONE || ($("#phoneNumber").val() || "").trim()).trim();
  if(!phone){ setErr("verifyErr","Missing phone number. Go back and try again."); return; }

  $("#verifyBtn").prop("disabled", true).text("Verifying...");

  fetch("verify_sms_code.php", {
    method: "POST",
    headers: { "Content-Type":"application/json" },
    credentials: "include",
    body: JSON.stringify({ phone, code })
  })
  .then(r => r.json())
  .then(res => {
    if(res.status === "success"){
      // iOS / cookie settle
      document.body.innerHTML =
        "<div style='font-family:Inter,sans-serif;text-align:center;padding-top:30vh;color:#111;'>" +
        "<div style='font-size:18px;font-weight:700;margin-bottom:10px;'>Logging you in…</div>" +
        "<div style='color:#777;'>Just a moment</div>" +
        "</div>";
     showAppNav();
setTimeout(() => window.location.href = "loginProcess.php?Q=dfhdfsssaa", 150);
    } else if(res.status === "fail"){
      setErr("verifyErr","Incorrect code. Please try again.");
    } else {
      setErr("verifyErr", res.message || "Something went wrong.");
    }
  })
  .catch(() => setErr("verifyErr","Unable to verify. Please try again."))
  .finally(() => $("#verifyBtn").prop("disabled", false).text("Verify"));
});
</script>

<script>
// ============================
// APPLE SIGN-IN (same as your working flow)
// ============================
document.getElementById("btnApple").addEventListener("click", () => {
  document.getElementById("appleid-signin").click();
});

AppleID.auth.init({
  clientId : "uk.goguide.signin",
  scope : "name email",
  redirectURI : "https://app.local-tourist.co.uk/new/loginWithApple.php",
  usePopup : false
});

// If you prefer the JS sign-in + fetch(signin_apple.php) approach instead of redirect,
// replace the click handler with AppleID.auth.signIn() like your old page.
</script>

</body>
</html>