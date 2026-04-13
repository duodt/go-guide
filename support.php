<!DOCTYPE html>
<?php
require_once __DIR__ . '/includes/config.php';

// -----------------------------
// Database configuration
// -----------------------------
// Create connection and select DB
$db = goguide_db();
if ($db->connect_error) {
    die("Unable to connect database: " . $db->connect_error);
}
$db->set_charset("utf8mb4");

// -----------------------------
// Auth / session
// -----------------------------
$user_token = $_COOKIE['tkn'] ?? '';
if ($user_token === '') { header("location:login.php"); exit; }

// Use prepared statement for token lookup
$user_logged_in = null;
if ($stmt = $db->prepare("SELECT user_id FROM session_tokens WHERE session_token = ? LIMIT 1")) {
    $stmt->bind_param("s", $user_token);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $user_logged_in = $row['user_id'] ?? null;
    $stmt->close();
}
if (!$user_logged_in) { header("location:login.php"); exit; }

// Fetch user (optional; kept because your original page had it)
$first_name = $last_name = $picture = $email = '';
if ($stmt = $db->prepare("SELECT first_name,last_name,picture,email FROM users WHERE id = ? LIMIT 1")) {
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

// -----------------------------
// Create new thread handler
// -----------------------------
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_thread'])) {
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($subject === '') $errors[] = "Please add a subject.";
    if ($message === '') $errors[] = "Please write a message.";

    if (!$errors) {
        $status = 'open';
        $now = date('Y-m-d H:i:s');

        if ($stmt = $db->prepare("INSERT INTO support_threads (user_id, subject, status, updated_at) VALUES (?, ?, ?, ?)")) {
            $stmt->bind_param("isss", $user_logged_in, $subject, $status, $now);
            $stmt->execute();
            $thread_id = $stmt->insert_id;
            $stmt->close();

            if ($thread_id) {
                if ($stmt2 = $db->prepare("INSERT INTO support_messages (thread_id, user_id, body, created_at) VALUES (?, ?, ?, ?)")) {
                    $stmt2->bind_param("iiss", $thread_id, $user_logged_in, $message, $now);
                    $stmt2->execute();
                    $stmt2->close();

                    if ($stmt3 = $db->prepare("UPDATE support_threads SET updated_at = ? WHERE id = ?")) {
                        $stmt3->bind_param("si", $now, $thread_id);
                        $stmt3->execute();
                        $stmt3->close();
                    }

                    $success = "Conversation created.";

                    // Optional: open modal on reload to show success (or you can close it)
                    // We'll auto-close it in JS if you want; see JS below.
                } else {
                    $errors[] = "Could not save message.";
                }
            } else {
                $errors[] = "Could not create conversation.";
            }
        } else {
            $errors[] = "Could not create conversation.";
        }
    }
}

// -----------------------------
// Fetch conversations for this user
// -----------------------------
$threads = [];
$q = "
SELECT 
  st.id, st.subject, st.status, st.updated_at,
  (
    SELECT COUNT(*) 
    FROM support_messages sm 
    WHERE sm.thread_id = st.id 
      AND sm.user_id IS NULL
      AND sm.read_by_user_at IS NULL
  ) AS unread_admin
FROM support_threads st
WHERE st.user_id = ?
ORDER BY 
  CASE WHEN st.status IN ('open','pending') THEN 0 ELSE 1 END,
  st.updated_at DESC
";

if ($stmt = $db->prepare($q)) {
    $stmt->bind_param("i", $user_logged_in);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) $threads[] = $r;
    $stmt->close();
}
?>
<html>
<head>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>

<style>
* { box-sizing: border-box; }    
body{
  margin:0;
  font-family:-apple-system,system-ui;
  background:#f6f6f6;
}

.wrap{
  padding:20px;
  padding-top:100px;
  padding-bottom:120px;
}

h1{
  font-size:28px;
  margin-bottom:8px;
}

.subtext{
  color:#777;
  font-size:14px;
  margin-bottom:20px;
}

.card{
  background:#fff;
  border-radius:18px;
  padding:16px;
  display:flex;
  align-items:center;
  justify-content:space-between;
  margin-bottom:14px;
  text-decoration:none;
  color:#000;
}

.card-left{
  display:flex;
  align-items:center;
  gap:14px;
}

.thumb{
  width:50px;
  height:50px;
  border-radius:12px;
  background:#fff;
  border:1px solid #eee;
  display:flex;
  align-items:center;
  justify-content:center;
  font-size:20px;
}

.title{
  font-weight:700;
  font-size:16px;
}

.meta{
  font-size:13px;
  color:#777;
  margin-top:4px;
}

.badge{
  font-size:11px;
  padding:6px 10px;
  border-radius:20px;
  font-weight:700;
}

.badge-open{background:#e8f5e9;color:#1b5e20;}
.badge-pending{background:#fff8e1;color:#795400;}
.badge-closed{background:#eceff1;color:#37474f;}

.save-bar{
  position:fixed;
  left:0;
  right:0;
  bottom:0;
  background:#fff;
  padding:20px;
  border-top:1px solid #eee;
}

.save-btn{
  width:100%;
  background:#ec5f1e;
  color:#fff;
  padding:16px;
  border-radius:14px;
  text-align:center;
  font-weight:700;
  font-size:17px;
  border:none;
}

.empty{
  background:#fff;
  border-radius:18px;
  padding:30px;
  text-align:center;
}

/* optional: small “awaiting” dot */
.dot{
  display:inline-block;
  width:8px;height:8px;border-radius:50%;
  background:#f5a623;
  margin-left:8px;
  vertical-align:middle;
}
    textarea{
  font-family:inherit;
}
</style>
</head>
<body>

<div class="wrap">

<h1>Support</h1>
<div class="subtext">
View your conversations with our team or start a new one if you need help.
</div>

<?php if ($success): ?>
  <div style="background:#e8f5e9;color:#1b5e20;padding:12px 14px;border-radius:14px;margin-bottom:14px;font-weight:700;">
    <?php echo htmlspecialchars($success); ?>
  </div>
<?php endif; ?>

<?php if (empty($threads)): ?>

<div class="empty">
  <div style="font-size:40px;margin-bottom:10px;">💬</div>
  <div style="font-weight:700;margin-bottom:6px;">No conversations yet</div>
  <div style="font-size:14px;color:#777;">When you contact support, your messages will appear here.</div>
</div>

<?php else: ?>

<?php foreach ($threads as $t): 
  $status = strtolower($t['status'] ?? 'open');
  $badgeClass = $status==='open' ? 'badge-open' : ($status==='pending' ? 'badge-pending' : 'badge-closed');
  $updated = !empty($t['updated_at']) ? date('d M Y', strtotime($t['updated_at'])) : '';
  $awaiting = ((int)($t['unread_admin'] ?? 0) > 0);
?>

<a href="messages-thread.php?id=<?php echo (int)$t['id']; ?>&Y=125" class="card">
  <div class="card-left">
    <div class="thumb">
      <i class="fa-regular fa-message"></i>
    </div>
    <div>
      <div class="title">
        <?php echo htmlspecialchars($t['subject'] ?? ''); ?>
        <?php if ($awaiting): ?><span class="dot" title="Awaiting your response"></span><?php endif; ?>
      </div>
      <div class="meta">
        Updated <?php echo htmlspecialchars($updated); ?>
      </div>
    </div>
  </div>

  <div class="badge <?php echo $badgeClass; ?>">
    <?php echo htmlspecialchars(ucfirst($status)); ?>
  </div>
</a>

<?php endforeach; ?>
<?php endif; ?>

</div>

<!-- Fixed bottom action bar -->
<div class="save-bar">
  <button class="save-btn" onclick="openModal()">
    <i class="fa-regular fa-plus"></i> Start a conversation
  </button>
</div>

<!-- Simple modal -->
<div id="newModal" style="display:none;
  position:fixed;
  inset:0;
  background:#fff;
  z-index:999;
  overflow:auto;
  padding:20px;
  padding-top:100px;">
  <h2 style="margin-top:100px;">New Conversation</h2>

  <?php if ($errors): ?>
    <div style="color:red;margin-bottom:10px;">
      <?php foreach($errors as $e){ echo htmlspecialchars($e)."<br>"; } ?>
    </div>
  <?php endif; ?>

  <form method="post" action="">
    <input type="hidden" name="create_thread" value="1">

    <div style="margin-bottom:14px;">
      <label>Subject</label>
      <input type="text" name="subject" required
        value="<?php echo htmlspecialchars($_POST['subject'] ?? ''); ?>"
        style="width:100%;padding:12px;border-radius:10px;border:1px solid #ddd;">
    </div>

    <div style="margin-bottom:20px;">
      <label>Message</label>
      <textarea name="message" rows="4" required
        style="width:100%;padding:12px;border-radius:10px;border:1px solid #ddd;"><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
    </div>

    <button class="save-btn">Send Message</button>
    <br><br>
    <button type="button" onclick="closeModal()" style="background:none;border:none;color:#777;">Cancel</button>
  </form>
</div>

<script>
function openModal(){
  document.getElementById('newModal').style.display='block';
}
function closeModal(){
  document.getElementById('newModal').style.display='none';
}

// If there were validation errors, reopen modal after POST so user sees them
<?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_thread']) && $errors): ?>
openModal();
<?php endif; ?>

// Optional: if success, close modal (in case it was open)
<?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_thread']) && !$errors && $success): ?>
closeModal();
<?php endif; ?>
</script>

</body>
</html>
