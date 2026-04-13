<?php

require_once __DIR__ . '/includes/config.php';

// messages-thread.php (refreshed UI to match the "Support list" page style, but keeps your features)

// ---------- DB + Session ----------
$db = goguide_db();
if ($db->connect_error) { die("Unable to connect database: " . $db->connect_error); }
$db->set_charset("utf8mb4");

$user_token = $_COOKIE['tkn'] ?? '';
if ($user_token === '') { header("location:login.php"); exit; }

// secure token lookup
$user_logged_in = null;
if ($stmt = $db->prepare("SELECT user_id FROM session_tokens WHERE session_token=? LIMIT 1")) {
    $stmt->bind_param("s", $user_token);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $user_logged_in = $row['user_id'] ?? null;
    $stmt->close();
} 
if (!$user_logged_in) { header("location:login.php"); exit; }

// user details (optional)
$first_name = $last_name = $picture = $email = '';
if ($stmt = $db->prepare("SELECT first_name,last_name,picture,email FROM users WHERE id=? LIMIT 1")) {
    $stmt->bind_param("i", $user_logged_in);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    if ($row) {
        $first_name = $row['first_name'] ?? '';
        $last_name  = $row['last_name'] ?? '';
        $picture    = $row['picture'] ?? '';
        $email      = $row['email'] ?? '';
    }
}
if ($picture === '') { $picture = 'https://local-tourist.co.uk/app2/assets/images/avatar/avatar.jpg'; }

// ---------- Get thread ----------
$thread_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($thread_id <= 0) { header("location:support.php"); exit; }

$thread = null;
if ($stmt = $db->prepare("SELECT id,user_id,subject,status,updated_at FROM support_threads WHERE id=? AND user_id=? LIMIT 1")) {
    $stmt->bind_param("ii", $thread_id, $user_logged_in);
    $stmt->execute();
    $res = $stmt->get_result();
    $thread = $res ? $res->fetch_assoc() : null;
    $stmt->close();
}
if (!$thread) { header("location:support.php"); exit; }

// ---------- Mark admin messages read ----------
$now = date('Y-m-d H:i:s');
if ($stmt = $db->prepare("
  UPDATE support_messages
  SET read_by_user_at = ?
  WHERE thread_id = ? AND user_id IS NULL AND read_by_user_at IS NULL
")) {
    $stmt->bind_param("si", $now, $thread_id);
    $stmt->execute();
    $stmt->close();
}

// ---------- Actions ----------
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Close / Reopen
    if (isset($_POST['action']) && in_array($_POST['action'], ['close','reopen'], true)) {
        $newStatus = ($_POST['action']==='close') ? 'closed' : 'open';
        $now = date('Y-m-d H:i:s');

        if ($stmt = $db->prepare("UPDATE support_threads SET status=?, updated_at=? WHERE id=? AND user_id=?")) {
            $stmt->bind_param("ssii", $newStatus, $now, $thread_id, $user_logged_in);
            $stmt->execute();
            $stmt->close();

            $thread['status'] = $newStatus;
            $thread['updated_at'] = $now;
            $success = ($newStatus === 'closed') ? "Conversation has been closed" : "Conversation Started";
        }
    }

    // Reply (text + optional image)
    if (isset($_POST['send_message'])) {
        $body = trim($_POST['message'] ?? '');
        $hasFile = isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE;

        if (!$hasFile && $body === '') {
            $errors[] = "Please write a message or attach an image.";
        } else {
            $now = date('Y-m-d H:i:s');
            $imgMsg = null;

            if ($hasFile && isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $tmp  = $_FILES['photo']['tmp_name'];
                $size = (int)$_FILES['photo']['size'];

                $fi = new finfo(FILEINFO_MIME_TYPE);
                $mime = $fi->file($tmp);
                $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];

                if (!isset($allowed[$mime])) {
                    $errors[] = "Only JPG, PNG, WEBP or GIF images are allowed.";
                } elseif ($size > 6 * 1024 * 1024) {
                    $errors[] = "Image too large (max 6MB).";
                } else {
                    $ext = $allowed[$mime];
                    $dir = __DIR__ . "/uploads/support/" . $thread_id . "/";
                    if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
                    $fname = bin2hex(random_bytes(8)) . "." . $ext;
                    $destFs = $dir . $fname;

                    if (move_uploaded_file($tmp, $destFs)) {
                        $public = "uploads/support/" . $thread_id . "/" . $fname;
                        $imgMsg = "IMG::" . $public;
                    } else {
                        $errors[] = "Failed to save the uploaded image.";
                    }
                }
            } elseif ($hasFile) {
                $errors[] = "Upload failed (code " . (int)($_FILES['photo']['error']) . ").";
            }

            if (empty($errors)) {
                $db->begin_transaction();
                try {
                    $insert = function($text) use ($db, $thread_id, $user_logged_in, $now) {
                        $stmt = $db->prepare("
                            INSERT INTO support_messages (thread_id, user_id, body, created_at, read_by_admin_at, read_by_user_at)
                            VALUES (?, ?, ?, ?, NULL, ?)
                        ");
                        if (!$stmt) throw new Exception("prep");
                        $stmt->bind_param("iisss", $thread_id, $user_logged_in, $text, $now, $now);
                        $stmt->execute();
                        $stmt->close();
                    };

                    if ($imgMsg) $insert($imgMsg);
                    if ($body !== '') $insert($body);

                    $newStatus = ($thread['status']==='closed') ? 'open' : $thread['status'];
                    $stmt2 = $db->prepare("UPDATE support_threads SET updated_at=?, status=? WHERE id=?");
                    $stmt2->bind_param("ssi", $now, $newStatus, $thread_id);
                    $stmt2->execute();
                    $stmt2->close();

                    $db->commit();

                    header("Location: messages-thread.php?id=".$thread_id."#bottom");
                    exit;
                } catch (Exception $e) {
                    $db->rollback();
                    $errors[] = "Could not send message.";
                }
            }
        }
    }
}

// ---------- Load messages ----------
$messages = [];
if ($stmt = $db->prepare("SELECT id, thread_id, user_id, body, created_at FROM support_messages WHERE thread_id=? ORDER BY created_at ASC, id ASC")) {
    $stmt->bind_param("i", $thread_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) $messages[] = $r;
    $stmt->close();
}

$status = strtolower($thread['status'] ?? 'open');
$badgeClass = ($status==='open') ? 'badge-open' : (($status==='pending') ? 'badge-pending' : 'badge-closed');
?>
<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>

<style>
*{ box-sizing:border-box; }
body{
  margin:0;
  font-family:-apple-system,system-ui;
  background:#f6f6f6;
}

/* Match previous page spacing */
.wrap{
  padding:20px;
  padding-top:86px;
  padding-bottom:140px; /* room for fixed composer */
}

.headerbar{
  position:fixed;
  top:0; left:0; right:0;
  background:#fff;
  border-bottom:1px solid #eee;
  padding:18px 20px 14px;
  z-index:1000;
    padding-top:120px
}

.header-top{
  display:flex;
  align-items:center;
  gap:10px;
}

.back{
  text-decoration:none;
  color:#000;
  font-size:18px;
  width:40px;height:40px;
  border-radius:12px;
  display:flex;align-items:center;justify-content:center;
  background:#fff;
  border:1px solid #eee;
}

.h-title{
  font-size:18px;
  font-weight:800;
  line-height:1.15;
  margin:0;
  max-width: calc(100vw - 130px);
  overflow:hidden;
  text-overflow:ellipsis;
  white-space:nowrap;
}

.h-sub{
  margin-top:4px;
  font-size:13px;
  color:#777;
  display:flex;
  align-items:center;
  gap:10px;
}

.badge{
  font-size:11px;
  padding:6px 10px;
  border-radius:20px;
  font-weight:800;
  text-transform:uppercase;
}
.badge-open{background:#e8f5e9;color:#1b5e20;}
.badge-pending{background:#fff8e1;color:#795400;}
.badge-closed{background:#eceff1;color:#37474f;}

/* Alerts */
.alert{
  background:#fff;
  border-radius:18px;
  padding:14px 16px;
  margin-bottom:14px;
  border:1px solid #eee;
}
.alert-danger{ border-color:#ffd0d0; }
.alert-success{ border-color:#cfead6; }

/* Chat */
.chat{
  display:flex;
  flex-direction:column;
  gap:10px;
}

.msg-row{ display:flex; width:100%; }
.msg-row.mine{ justify-content:flex-end; }
.msg-row.theirs{ justify-content:flex-start; }

.bubble{
  padding:10px 14px;
  border-radius:18px;
  font-size:16px;
  line-height:1.35;
  max-width:min(78%, 520px);
  word-wrap:break-word;
  box-shadow:0 6px 18px rgba(0,0,0,.04);
}

.mine .bubble{
    margin-left:100px;
  background:#0b93f6;
  color:#fff;
  border-bottom-right-radius:8px;
}

.theirs .bubble{
  background:#fff;
  color:#000;
  border:1px solid #eee;
  border-bottom-left-radius:8px;
}

.meta{
  font-size:12px;
  color:#777;
  margin-top:5px;
}
.mine .meta{ text-align:right; padding-right:8px; }
.theirs .meta{ text-align:left;  padding-left:8px; }

.bubble.media{
  padding:0;
  background:transparent;
  border:0;
  box-shadow:none;
}
.bubble-image{
  display:block;
  max-width:min(78vw, 520px);
  max-height:60vh;
  border-radius:18px;
  border:1px solid rgba(0,0,0,.08);
  box-shadow:0 8px 22px rgba(0,0,0,.10);
}
.mine .bubble-image{ border:2px solid rgba(11,147,246,.55); }

/* SLA */
.sla{
  background:#fff;
  border:1px solid #eee;
  border-radius:18px;
  padding:12px 14px;
  color:#777;
  font-size:13px;
  margin:14px 0 0;
  text-align:center;
}

/* Fixed composer */
.composer{
  position:fixed;
  left:0; right:0; bottom:0;
  background:#fff;
  border-top:1px solid #eee;
  padding:12px 14px calc(24px + env(safe-area-inset-bottom));
  z-index:1100;
}

.composer-inner{
  display:flex;
  gap:10px;
  align-items:flex-end;
  max-width:900px;
  margin:0 auto;
}

.input-shell{
  flex:1;
  display:flex;
  align-items:flex-end;
  gap:8px;
  background:#fff;
  border:1px solid #ddd;
  border-radius:22px;
  padding:6px 10px;
}

.btn-icon{
  border:0;
  background:transparent;
  width:36px;height:36px;
  border-radius:999px;
  display:flex;align-items:center;justify-content:center;
  color:#777;
}
.btn-icon:active{ transform:scale(.98); }

textarea{
  border:0;
  outline:0;
  resize:none;
  width:100%;
  max-height:140px;
  padding:6px 4px;
  font-size:16px;
  font-family:inherit;
  background:transparent;
}
textarea::placeholder{ color:#aaa; }

.send-btn{
  background:#ec5f1e;
  color:#fff;
  border:0;
  border-radius:14px;
  padding:14px 16px;
  font-weight:800;
  font-size:15px;
  min-width:92px;
}
.send-btn:disabled{ opacity:.55; }

#thumbWrap{
  display:none;
  align-items:center;
  gap:6px;
}
#thumbWrap img{
  width:34px;height:34px;
  object-fit:cover;
  border-radius:8px;
  border:1px solid rgba(0,0,0,.12);
}
#thumbWrap button{
  border:0;background:transparent;
  width:28px;height:28px;border-radius:50%;
  display:flex;align-items:center;justify-content:center;
  color:#777;
}
#thumbWrap button:hover{ background:rgba(0,0,0,.06); }
</style>
</head>
<body>

<!-- Header -->
<div class="headerbar">
  <div class="header-top">
    <div style="min-width:0;">
      <h1 class="h-title"><?php echo htmlspecialchars($thread['subject']); ?></h1>
      <div class="h-sub">
        <span class="badge <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($status); ?></span>
        <span>Updated <?php echo htmlspecialchars(date('d M Y', strtotime($thread['updated_at']))); ?></span>
      </div>
    </div>

    <!-- Quick actions -->
    <div style="margin-left:auto; display:flex; gap:8px; display:none">
      <form method="post" style="margin:0;">
        <?php if ($status !== 'closed'): ?>
          <input type="hidden" name="action" value="close">
          <button class="btn-icon" type="submit" title="Close conversation" aria-label="Close">
            <i class="fa-regular fa-circle-xmark" style='fa-fa'></i>
          </button>
        <?php else: ?>
          <input type="hidden" name="action" value="reopen">
          <button class="btn-icon" type="submit" title="Reopen conversation" aria-label="Reopen">
            <i class="fa-regular fa-circle-check" style='fa-fa'></i>
          </button>
        <?php endif; ?>
      </form>
    </div>
  </div>
</div>

<div class="wrap" style="padding-top:200px">

  <?php if ($errors): ?>
    <div class="alert alert-danger">
      <?php foreach($errors as $e){ echo htmlspecialchars($e)."<br>"; } ?>
    </div>
  <?php endif; ?>

  <?php if ($success): ?>
    <div class="alert alert-success">
      <?php echo htmlspecialchars($success); ?>
    </div>
  <?php endif; ?>

  <!-- Chat -->
  <div class="chat">
    <?php if (empty($messages)): ?>
      <div class="alert" style="text-align:center;color:#777;">No messages yet. Send the first one below.</div>
    <?php else: ?>
      <?php foreach ($messages as $m):
        $mine = ((string)$m['user_id'] === (string)$user_logged_in);
        $rowClass = $mine ? 'mine' : 'theirs';
        $isImage = (substr((string)$m['body'], 0, 5) === 'IMG::');
        $imgSrc  = $isImage ? substr((string)$m['body'], 5) : '';
      ?>
        <div class="msg-row <?php echo $rowClass; ?>">
          <div>
            <?php if ($isImage): ?>
              <div class="bubble media">
                <a href="<?php echo htmlspecialchars($imgSrc); ?>" target="_blank" rel="noopener">
                  <img class="bubble-image" src="<?php echo htmlspecialchars($imgSrc); ?>" alt="attachment">
                </a>
              </div>
            <?php else: ?>
              <div class="bubble"><?php echo nl2br(htmlspecialchars($m['body'])); ?></div>
            <?php endif; ?>

            <div class="meta">
              <?php echo htmlspecialchars(date('d M Y, H:i', strtotime($m['created_at']))); ?>
              · <?php echo $mine ? 'You' : 'Support'; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>

    <div id="bottom"></div>
  </div>

  <div class="sla">
    <i class="fa-regular fa-clock"></i>
    Our average response time is between 1 &amp; 2 hours.
  </div>

</div>

<!-- Composer -->
<div class="composer">
  <form method="post" id="composerForm" class="composer-inner" autocomplete="off" enctype="multipart/form-data">
    <input type="hidden" name="send_message" value="1">
    <input type="file" id="attachInput" name="photo" accept="image/*" capture="environment" hidden>

    <div class="input-shell">
      <button id="attachBtn" class="btn-icon" type="button" title="Attach photo" aria-label="Attach photo">
        <i class="fa-regular fa-paperclip"></i>
      </button>

      <div id="thumbWrap"></div>

      <textarea id="composerTextarea" name="message" rows="1" placeholder="Type a message…"></textarea>
    </div>

    <button id="sendBtn" class="send-btn" type="submit" disabled>
      <i class="fa-regular fa-paper-plane"></i> Send
    </button>
  </form>
</div>

<script>
// scroll to bottom on load
(function(){
  const bottom = document.getElementById('bottom');
  if (bottom) bottom.scrollIntoView({ behavior: 'instant', block:'end' });
})();

// autosize + enable send if text or file exists
(function(){
  const form   = document.getElementById('composerForm');
  const ta     = document.getElementById('composerTextarea');
  const send   = document.getElementById('sendBtn');
  const attachBtn = document.getElementById('attachBtn');
  const attachInp = document.getElementById('attachInput');
  const thumbWrap = document.getElementById('thumbWrap');

  function autosize(){
    ta.style.height = 'auto';
    ta.style.height = Math.min(ta.scrollHeight, 140) + 'px';
  }

  function enableSend(){
    const hasText = ta.value.trim().length > 0;
    const hasFile = attachInp.files && attachInp.files.length > 0;
    send.disabled = !(hasText || hasFile);
  }

  if (ta){
    ta.addEventListener('input', function(){
      autosize();
      enableSend();
    });
    autosize();
  }

  if (attachBtn && attachInp){
    attachBtn.addEventListener('click', () => attachInp.click());

    attachInp.addEventListener('change', () => {
      thumbWrap.innerHTML = '';
      if (attachInp.files && attachInp.files[0]) {
        const f = attachInp.files[0];
        if (!/^image\/(jpeg|png|webp|gif)/.test(f.type)) {
          alert('Please choose an image (JPG/PNG/WEBP/GIF).');
          attachInp.value = '';
          enableSend();
          return;
        }
        const url = URL.createObjectURL(f);
        const img = document.createElement('img');
        img.src = url;

        const rm = document.createElement('button');
        rm.type = 'button';
        rm.innerHTML = '<i class="fa-solid fa-xmark"></i>';
        rm.title = 'Remove';
        rm.addEventListener('click', () => {
          URL.revokeObjectURL(url);
          attachInp.value = '';
          thumbWrap.style.display = 'none';
          thumbWrap.innerHTML = '';
          enableSend();
        });

        thumbWrap.appendChild(img);
        thumbWrap.appendChild(rm);
        thumbWrap.style.display = 'flex';
      } else {
        thumbWrap.style.display = 'none';
      }
      enableSend();
    });
  }

  // Ctrl/Cmd + Enter to send
  if (ta){
    ta.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
        if (!send.disabled) form.submit();
      }
    });
  }
})();
</script>

</body>
</html>