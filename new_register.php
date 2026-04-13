<script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
<link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">

<style>
  * { box-sizing: border-box; }
  html, body {
    margin: 0;
    padding: 0;
    height: 100%;
    overflow-x: hidden;
    font-family: 'Lato', sans-serif;
    position: relative;
  }

  body {
    background: url('images/loginbg.jpeg') no-repeat center center/cover;
  }

  body::before {
    content: "";
    position: absolute;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background-color: rgba(0, 0, 0, 0.3);
    z-index: 0;
  }

  .step-progress {
    display: flex;
    justify-content: space-between;
    gap: 6px;
    margin: 20px auto 10px;
    width: 90%;
    max-width: 360px;
    position: relative;
    z-index: 2;
      top:80px;
  }
  .step-progress .dot {
    flex: 1;
    height: 6px;
    background: rgba(255, 255, 255, 0.4);
    border-radius: 4px;
    transition: background 0.3s ease;
  }
  .step-progress .dot.active { background: #ed5f1e; }

  .gg-logo-wrapper {
    display: flex;
    justify-content: center;
    margin: 0 auto 10px;
    position: relative;
    z-index: 2;
      top:100px
  }
  .gg-logo {
    width: 80px;
    height: 80px;
    object-fit: contain;
  }

  .form-wrapper {
    position: relative;
    z-index: 2;
    width: 100%;
    max-width: 100vw;
    padding: 0 1.5rem;
  }

  .register-step {
    display: none;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    text-align: center;
    padding: 2rem 0;
    min-height: 60vh;
    transition: opacity 0.3s ease;
  }

  .register-step.active {
    display: flex;
  }

  h2 {
    font-size: 1.4rem;
    color: #fff;
    font-weight: bold;
    margin-bottom: 1.5rem;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.6);
  }

  input {
    padding: 1rem;
    border-radius: 10px;
    border: 2px solid #fff;
    font-size: 1rem;
    width: 100%;
    max-width: 360px;
    text-align: center;
    margin-bottom: 1rem;
    background: rgba(255,255,255,0.95);
    color: #000;
  }

  button {
    background: #fff;
    color: black;
    font-weight: bold;
    font-size: 1rem;
    padding: 1rem;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    width: 100%;
    max-width: 360px;
    margin-top: 10px;
  }
    
    .button-row {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    margin-top: 10px;
    width: 100%;
    max-width: 360px;
  }

  .button-row button:first-child {
    flex: 1;
  }
  .button-row button:last-child {
    flex: 4;
  }
</style>

<div class="step-progress">
  <span class="dot active" id="dot-1"></span>
  <span class="dot" id="dot-2"></span>
  <span class="dot" id="dot-3"></span>
  <span class="dot" id="dot-4"></span>
  <span class="dot" id="dot-5"></span>
  <span class="dot" id="dot-6"></span>
  <span class="dot" id="dot-7"></span>
</div>

<div class="gg-logo-wrapper">
  <img src="images/ggicon.png" alt="Go Guide Logo" class="gg-logo" />
</div>


<div class="form-wrapper">
    
    
  <div class="register-step active" id="step-1">
    <h2>Hey! What's your mobile number?</h2>
    <input type="tel" id="reg_phone" inputmode="numeric" pattern="[0-9]*" placeholder="07123456789" autocomplete="tel" oninput="this.value = this.value.replace(/\s+/g, '')" />
    
      
      
      <div class="button-row">
      <button onclick="window.location.href='register2.php';"><i class='fa-light fa-chevron-left'></i></button>
      <button onclick="sendPin()">Send Code</button>
    </div>
      
      </div>
 
  <div class="register-step" id="step-2">
    <h2>We've text you a 6 digit code. Please enter it below to continue</h2>
    <input id="reg_code" type="tel" inputmode="numeric" pattern="[0-9]*" maxlength="6" placeholder="Enter 6-digit code" />
    <div class="button-row">
      <button onclick="goToStep(1)"><i class='fa-light fa-chevron-left'></i></button>
      <button onclick="verifyPin()">Verify</button>
    </div>
  </div>

  <div class="register-step" id="step-3">
    <h2>Let’s start with your first name</h2>
    <input type="text" id="reg_firstname" required autocomplete="given-name" />
    <div class="button-row">
      <button onclick="goToStep(2)"><i class='fa-light fa-chevron-left'></i></button>
      <button onclick="validateAndGo(4, 'reg_firstname')">Continue</button>
    </div>
  </div>

  <div class="register-step" id="step-4">
    <h2>And your last name?</h2>
    <input type="text" id="reg_lastname" required autocomplete="family-name" />
    <div class="button-row">
      <button onclick="goToStep(3)"><i class='fa-light fa-chevron-left'></i></button>
      <button onclick="validateAndGo(5, 'reg_lastname')">Continue</button>
    </div>
  </div>

  <div class="register-step" id="step-5">
    <h2>Your email address?</h2>
    <input type="email" id="reg_email" required autocomplete="email" />
    <div class="button-row">
      <button onclick="goToStep(4)"><i class='fa-light fa-chevron-left'></i></button>
      <button onclick="validateAndGo(6, 'reg_email')">Continue</button>
    </div>
  </div>

  <div class="register-step" id="step-6">
    <h2>When’s your birthday? 🎉</h2>
    <input type="date" id="reg_dob" required style="min-width: 100%; max-width: 360px; font-size: 1rem; padding: 1rem; border-radius: 10px; border: 2px solid #fff; background: rgba(255,255,255,0.95); color: #000;" autocomplete="bday" />

    <div class="button-row">
      <button onclick="goToStep(5)"><i class='fa-light fa-chevron-left'></i></button>
      <button onclick="validateAndGo(7, 'reg_dob')">Continue</button>
    </div>
  </div>

  <div class="register-step" id="step-7" style="text-align: center; padding: 1.5rem;">
  <h2 style="font-size: 1.5rem; margin-bottom: 1rem;">Pick a great photo for your profile!</h2>
  
  <label for="profile_pic" style="display: inline-block; margin-bottom: 1rem; cursor: pointer;">
    <div id="preview_container" style="width: 120px; height: 120px; margin: 0 auto; border-radius: 50%; overflow: hidden; background: #f0f0f0; display: flex; align-items: center; justify-content: center;">
      <img id="profile_preview" style="width: 100%; height: 100%; object-fit: cover; display: none;" />
      <span id="placeholder_icon" style="font-size: 2rem; color: #ccc;"><i class="fa fa-camera"></i></span>
    </div>
    <input type="file" id="profile_pic" accept="image/*" onchange="previewImage()" style="display: none;" />
  </label>

  <div class="button-row" style="display: flex; justify-content: space-between; gap: 1rem; margin-top: 2rem;">
    <button onclick="goToStep(6)" style="flex: 1; padding: 0.75rem; font-size: 1rem;">
      <i class='fa-light fa-chevron-left'></i> Back
    </button>
    <button onclick="submitRegistration()" style="flex: 1; padding: 0.75rem; font-size: 1rem;">
      Finish
    </button>
  </div>

  <button onclick="submitRegistration(true)" style="background: #ddd; color: #555; margin-top: 1rem; padding: 0.75rem 1.5rem; font-size: 1rem; border-radius: 0.5rem;">
    Skip Photo
  </button>
</div>

    
    <div id="loadingSpinner" style="display: none; margin-top: 1.5rem; text-align: center;">
  <i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: #fff;"></i>
</div>
    
<script>
function previewImage() {
  const input = document.getElementById('profile_pic');
  const preview = document.getElementById('profile_preview');
  const icon = document.getElementById('placeholder_icon');

  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = function (e) {
      preview.src = e.target.result;
      preview.style.display = 'block';
      icon.style.display = 'none';
    };
    reader.readAsDataURL(input.files[0]);
  }
}
</script>

</div>
  
    
   


<div id="errorMessage" style="
  display: none;
  color: #fff;
  background: rgba(255, 0, 0, 0.8);
  padding: 1rem;
  border-radius: 10px;
  margin-bottom: 1rem;
  text-align: center;
  position: relative;
  z-index: 10;
                              margin-top:-80px;
"></div>
<script>
function showError(message) {
  const box = document.getElementById('errorMessage');
  box.textContent = message;
  box.style.display = 'block';
  setTimeout(() => {
    box.style.display = 'none';
  }, 5000);
}
</script>
    
<script>
function goToStep(n) {
  document.querySelectorAll('.register-step').forEach((step, i) => {
    step.classList.toggle('active', i === n - 1);
  });
  document.querySelectorAll('.step-progress .dot').forEach((dot, i) => {
    dot.classList.toggle('active', i < n);
  });
  setTimeout(() => {
    const current = document.querySelector(`#step-${n} input`);
    if (current) current.focus();
  }, 100);
}

function validateAndGo(nextStep, inputId) {
  const val = document.getElementById(inputId).value.trim();
  if (!val) {
    alert('Please fill out this field to continue.');
    return;
  }
  goToStep(nextStep);
}
function sendPin() {
  const phone = document.getElementById('reg_phone').value.trim();
  if (!phone) return showError("Enter your mobile number");

  fetch('register_send_sms.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ phone })
  })
  .then(res => res.json())
  .then(res => {
    if (res.status === 'sent') {
      // Add hidden fields
      const wrapper = document.querySelector('.form-wrapper');

      const hiddenUser = document.createElement('input');
      hiddenUser.type = 'hidden';
      hiddenUser.name = 'user_id';
      hiddenUser.value = res.user_id;

      const hiddenMobile = document.createElement('input');
      hiddenMobile.type = 'hidden';
      hiddenMobile.name = 'mobile';
      hiddenMobile.value = res.mobile;

      wrapper.appendChild(hiddenUser);
      wrapper.appendChild(hiddenMobile);

      goToStep(2);
    } else {
      showError(res.message || 'Could not send code');
    }
  })
  .catch(() => {
    showError("Something went wrong. Please try again.");
  });
}

function verifyPin() {
  const phone = document.getElementById('reg_phone').value.trim();
  const code = document.getElementById('reg_code').value.trim();
  if (!code) return alert("Enter the code");
  fetch('verify_sms_code_register.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ phone, code })
  })
  .then(res => res.json())
  .then(res => {
    if (res.status === 'success') goToStep(3);
    else alert('Incorrect code');
  });
}

function previewImage() {
  const file = document.getElementById('profile_pic').files[0];
  const preview = document.getElementById('profile_preview');
  if (file) {
    const reader = new FileReader();
    reader.onload = function (e) {
      preview.src = e.target.result;
      preview.style.display = 'block';
    };
    reader.readAsDataURL(file);
  }
}
function submitRegistration(skipPhoto = false) {
  const phone = document.getElementById("reg_phone").value.trim();
  const first = document.getElementById("reg_firstname").value.trim();
  const last = document.getElementById("reg_lastname").value.trim();
  const email = document.getElementById("reg_email").value.trim();
  const dob = document.getElementById("reg_dob").value;

  if (!phone || !first || !last || !email || !dob) {
    alert("Please complete all required fields.");
    return;
  }

  const formData = new FormData();
  formData.append("phone", phone);
  formData.append("first_name", first);
  formData.append("last_name", last);
  formData.append("email", email);
  formData.append("dob", dob);
  formData.append("skip_photo", skipPhoto ? "1" : "0");

  if (!skipPhoto) {
    const file = document.getElementById("profile_pic").files[0];
    if (file) {
      formData.append("profile_pic", file);
    }
  }

  // Show spinner and disable buttons
  document.getElementById("loadingSpinner").style.display = "block";
  const buttons = document.querySelectorAll("#step-7 button");
  buttons.forEach(btn => btn.disabled = true);

  fetch("register_user.php", {
    method: "POST",
    body: formData
  })
  .then(res => res.json())
  .then(res => {
    document.getElementById("loadingSpinner").style.display = "none";
    buttons.forEach(btn => btn.disabled = false);

    if (res.status === "success") {
      alert("You’re all set. Let’s explore! 🙌");
      window.location.href = "/new/index.php";
    } else {
      alert(res.message || "Something went wrong.");
    }
  })
  .catch(() => {
    document.getElementById("loadingSpinner").style.display = "none";
    buttons.forEach(btn => btn.disabled = false);
    alert("Something went wrong. Please try again.");
  });
}

</script>