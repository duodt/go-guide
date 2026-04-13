<?php

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

$auth = goguide_auth_user('login.php');
$db = goguide_db();
$userId = (int)$auth['user_id'];
$user = $auth['user'];

$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

if ($isPost) {
    $firstName = trim((string)($_POST['fname'] ?? ''));
    $lastName = trim((string)($_POST['sname'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));

    if ($firstName === '' || $lastName === '' || $email === '') {
        header('Location: complete_basic_profile.php?error=' . urlencode('Please complete all required fields.'));
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header('Location: complete_basic_profile.php?error=' . urlencode('Please enter a valid email address.'));
        exit;
    }

    $stmt = $db->prepare('SELECT id FROM users WHERE email = ? AND id <> ? AND email <> "" LIMIT 1');
    if (!$stmt) {
        header('Location: complete_basic_profile.php?error=' . urlencode('We could not save your details right now.'));
        exit;
    }

    $stmt->bind_param('si', $email, $userId);
    $stmt->execute();
    $conflict = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($conflict) {
        header('Location: complete_basic_profile.php?error=' . urlencode('That email address is already in use.'));
        exit;
    }

    $mobile = trim((string)($user['mobile'] ?? ''));
    $now = date('Y-m-d H:i:s');

    $stmt = $db->prepare('
        UPDATE users
        SET first_name = ?, last_name = ?, email = ?, mobile = ?, modified = ?
        WHERE id = ?
    ');

    if (!$stmt) {
        header('Location: complete_basic_profile.php?error=' . urlencode('We could not save your details right now.'));
        exit;
    }

    $stmt->bind_param('sssssi', $firstName, $lastName, $email, $mobile, $now, $userId);
    $stmt->execute();
    $stmt->close();

    $successUrl = 'routeMap.php?profile_completed=1&v=' . time();

    if (isset($_GET['embedded']) && $_GET['embedded'] === '1') {
        ?>
        <!doctype html>
        <html>
        <head>
          <meta charset="utf-8">
          <meta name="viewport" content="width=device-width,initial-scale=1">
        </head>
        <body>
        <script>
          if (window.parent) {
            try {
              if (window.parent.GoGuideSheets && typeof window.parent.GoGuideSheets.closeAllSheets === 'function') {
                window.parent.GoGuideSheets.closeAllSheets({
                  afterClose: function () {
                    if (window.parent.location) {
                      window.parent.location.href = <?= json_encode($successUrl) ?>;
                    }
                  }
                });
              } else if (window.parent.location) {
                window.parent.location.href = <?= json_encode($successUrl) ?>;
              }
            } catch (e) {}
          } else {
            window.location.href = <?= json_encode($successUrl) ?>;
          }
        </script>
        </body>
        </html>
        <?php
        exit;
    }

    header('Location: ' . $successUrl);
    exit;
}

$firstName = trim((string)($user['first_name'] ?? ''));
$lastName = trim((string)($user['last_name'] ?? ''));
$email = trim((string)($user['email'] ?? ''));
$error = trim((string)($_GET['error'] ?? ''));
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Complete Profile</title>
<script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
<style>
  body{
    margin:0;
    font-family:-apple-system,system-ui;
    background:#f6f6f6;
  }
  .wrap{
    max-width:720px;
    margin:auto;
    padding:20px;
    padding-top:100px;
    padding-bottom:32px;
  }
  .kicker{
    display:inline-flex;
    align-items:center;
    gap:8px;
    background:rgba(236,95,30,0.08);
    color:#b54f1c;
    border-radius:999px;
    padding:9px 12px;
    font-size:13px;
    font-weight:700;
    margin-bottom:18px;
  }
  h1{
    font-size:30px;
    line-height:1.05;
    margin:0 0 10px;
    color:#111;
    letter-spacing:-0.04em;
  }
  .sub{
    color:#666;
    font-size:15px;
    margin:0 0 26px;
    line-height:1.5;
  }
  .error{
    margin-bottom:22px;
    padding:14px 16px;
    border-radius:18px;
    background:rgba(236,95,30,0.08);
    color:#111;
    font-weight:600;
    font-size:15px;
    display:flex;
    align-items:flex-start;
    gap:10px;
    border:1px solid rgba(236,95,30,0.15);
  }
  .field{
    margin-bottom:16px;
  }
  label{
    display:block;
    font-weight:700;
    font-size:13px;
    color:#4f4f4f;
    margin-bottom:6px;
  }
  input{
    width:100%;
    padding:14px;
    border-radius:14px;
    border:1px solid #e5e5e5;
    box-sizing:border-box;
    font-family:-apple-system,system-ui;
    font-size:16px;
    background:#fff;
  }
  input:focus{
    outline:none;
    border-color:#ec5f1e;
    box-shadow:0 0 0 3px rgba(236,95,30,.08);
  }
  .btn{
    display:block;
    width:100%;
    border:0;
    border-radius:14px;
    background:#ec5e1e;
    color:#fff;
    font-size:16px;
    font-weight:800;
    padding:15px 18px;
    margin-top:6px;
  }
  .note{
    margin-top:14px;
    font-size:13px;
    color:#7a726b;
    text-align:center;
    line-height:1.45;
  }
</style>
</head>
<body>
  <script>
    (function () {
      if (window.parent && window.parent !== window) {
        try {
          const closeBtn = window.parent.document.querySelector('.sheet-close');
          if (closeBtn) {
            closeBtn.style.display = 'none';
          }

          const backdrops = window.parent.document.querySelectorAll('.sheet-backdrop');
          if (backdrops.length) {
            backdrops[backdrops.length - 1].style.pointerEvents = 'none';
          }
        } catch (e) {}
      }
    })();
  </script>
  <div class="wrap">
    <div class="kicker"><i class="fa-solid fa-user-pen"></i> Incomplete Account</div>
    <h1>Complete your profile</h1>
    <p class="sub">Just a few details to finish setting up your account. Once they’re saved, you can dive straight into the app.</p>

    <?php if ($error !== ''): ?>
      <div class="error"><i class="fa-solid fa-circle-exclamation" style="color:#ec5f1e;margin-top:2px;"></i><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="post" action="complete_basic_profile.php">
      <div class="field">
        <label for="fname">First name</label>
        <input id="fname" type="text" name="fname" required value="<?php echo htmlspecialchars($firstName); ?>" autocomplete="given-name">
      </div>
      <div class="field">
        <label for="sname">Last name</label>
        <input id="sname" type="text" name="sname" required value="<?php echo htmlspecialchars($lastName); ?>" autocomplete="family-name">
      </div>
      <div class="field">
        <label for="email">Email address</label>
        <input id="email" type="email" name="email" required value="<?php echo htmlspecialchars($email); ?>" autocomplete="email">
      </div>
      <button class="btn" type="submit">Save and continue</button>
      <div class="note">These details are required to keep your account secure and complete.</div>
    </form>
  </div>
</body>
</html>
