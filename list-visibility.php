<?php
$list_id = (int)$_GET['id'];
$current = $_GET['current'] ?? 'private';
?>
<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
body{
  margin:0;
  background:#f6f6f6;
  font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;
  color:#111;
}

.page{
  padding:30px 20px 140px;
}
    
.wrap{padding:30px 20px}
h1{font-size:24px;margin-bottom:20px}

.card{
  background:#fff;
  border-radius:16px;
  padding:18px;
  margin-bottom:16px;
  border:2px solid transparent;
  cursor:pointer;
}

.card.active{
  border-color:#ed5f1e;
}

.card-title{font-weight:700;margin-bottom:6px}
.card-desc{font-size:14px;color:#666}
</style>
</head>
<body>

<div class="wrap" style="padding-top:100px">
<h1>List Visibility</h1>

<div class="card <?= $current=='private'?'active':'' ?>"
     onclick="selectVisibility('private')">
  <div class="card-title">Only me</div>
  <div class="card-desc">Only you can see this list.</div>
</div>

<div class="card <?= $current=='followers'?'active':'' ?>"
     onclick="selectVisibility('followers')">
  <div class="card-title">Followers</div>
  <div class="card-desc">Only your followers can see this list.</div>
</div>

<div class="card <?= $current=='public'?'active':'' ?>"
     onclick="selectVisibility('public')">
  <div class="card-title">Public</div>
  <div class="card-desc">Anyone can view this list.</div>
</div>

</div>

    
    
  <script>
function selectVisibility(value){
    console.log("selected a visability");
  const parentWin = window.parent;

  // Find all sheet iframes in the parent stack
  const iframes = parentWin.document.querySelectorAll('#sheetStack .sheet iframe');

  // Current sheet is the last iframe; previous sheet (list-edit.php) is second-last
  const prevIframe = iframes.length >= 2 ? iframes[iframes.length - 2] : null;

  // Send visibility back to sheet 3 (list-edit.php)
  if (prevIframe && prevIframe.contentWindow) {
    prevIframe.contentWindow.postMessage({
      type: "setVisibility",
      value: value
    }, "*");
  }

  // Close only this top sheet (list-visibility.php)
  if (typeof parentWin.closeTopSheet === "function") {
    parentWin.closeTopSheet();
  } else {
    parentWin.postMessage("close-sheet", "*");
  }
}
</script>
</body>
</html>