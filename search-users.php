<?php

require_once __DIR__ . '/includes/config.php';

$db = goguide_db();
$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) exit;

$userRes = mysqli_query($db,"
  SELECT u.id
  FROM session_tokens s
  JOIN users u ON u.id = s.user_id
  WHERE s.session_token = '$user_token'
");
$user = mysqli_fetch_assoc($userRes);
if (!$user) exit;

$user_logged_in = (int)$user['id'];
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width,initial-scale=1, maximum-scale=1.0">
<script src="https://kit.fontawesome.com/92727ac460.js" crossorigin="anonymous"></script>

<style>
body{
  margin:0;
  font-family:-apple-system,system-ui;
  background:#fff;
}

.wrap{
  padding:20px;
  padding-top:100px;
}

.search-input{
  width:100%;
  padding:14px;
  border-radius:14px;
  border:1px solid #ddd;
  font-weight:700;
  font-size:16px;
  box-sizing:border-box;
}

.user-row{
  display:flex;
  align-items:center;
  gap:12px;
  padding:14px 0;
  border-bottom:1px solid #eee;
  text-decoration:none;
  color:#000;
}

.user-row img{
  width:44px;
  height:44px;
  border-radius:50%;
  object-fit:cover;
}

.user-name{
  font-weight:700;
}
</style>
</head>
<body>

<div class="wrap">

<h2 style="">Find People</h2>

<input
  type="text"
  id="search"
  class="search-input"
  placeholder="Search by name..."
  autocomplete="off"
  
>

<div id="results"></div>

</div>

<script>
const search = document.getElementById("search");
const results = document.getElementById("results");

search.addEventListener("input", function() {
  const q = this.value.trim();

  if (q.length < 2) {
    results.innerHTML = "";
    return;
  }

  fetch("search-users-ajax.php?q=" 
      + encodeURIComponent(q) 
      + "&rand=" + Date.now())
    .then(r => r.text())
    .then(html => {
      results.innerHTML = html;
    });
});
</script>
<script>
window.addEventListener("load", function() {
  setTimeout(function() {
    const input = document.getElementById("search");
    if (input) {
      input.focus();
    }
  }, 300);
});
</script>
</body>
</html>