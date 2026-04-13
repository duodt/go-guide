<?php
$current = $_GET['current'] ?? 'Public';
?>
<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link rel="stylesheet" href="assets/css/style.css">
<script src="https://kit.fontawesome.com/92727ac460.js" crossorigin="anonymous"></script>

<style>
.visibility-sheet {
  padding: 24px 16px 120px;
  background: #fff;
}

.visibility-title {
  font-size: 22px;
  font-weight: 700;
  margin-bottom: 6px;
}

.visibility-sub {
  font-size: 14px;
  color: #666;
  margin-bottom: 20px;
}

.visibility-option {
  border: 2px solid #e5e5e5;
  border-radius: 14px;
  padding: 16px;
  margin-bottom: 14px;
  cursor: pointer;
  display: flex;
  gap: 12px;
  align-items: flex-start;
}

.visibility-option.active {
  border-color: #ed5f1e;
}

.visibility-dot {
  width: 16px;
  height: 16px;
  border-radius: 50%;
  border: 2px solid #ccc;
  margin-top: 4px;
  flex-shrink: 0;
}

.visibility-option.active .visibility-dot {
  background: #ed5f1e;
  border-color: #ed5f1e;
}

.visibility-option h4 {
  margin: 0 0 4px;
  font-size: 16px;
  font-weight: 700;
}

.visibility-option p {
  margin: 0;
  font-size: 14px;
  color: #555;
}

.visibility-save {
  position: fixed;
  bottom: 0;
  left: 0;
  width: 100%;
  padding: 16px;
  background: #fff;
  border-top: 1px solid #eee;
}

.visibility-save button {
  width: 100%;
  background: #ed5f1e;
  color: #fff;
  border: none;
  border-radius: 12px;
  padding: 14px;
  font-size: 16px;
  font-weight: 700;
}
</style>
</head>

<body>

<div class="visibility-sheet" style='padding-top:60px'>

  <div class="visibility-title" style='margin-left:60px'>Activity Privacy</div>
  <div class="visibility-sub" style='margin-left:60px'>
    Control who sees this activity and how it’s shared.
  </div>

  <div class="visibility-option <?= $current === 'Only Me' ? 'active' : '' ?>"
       data-value="Only Me">
    <div class="visibility-dot"></div>
    <div>
      <h4>Only me</h4>
      <p>Only you and any participants you add can see this activity. It won’t appear on your profile or anywhere else on Go Guide.</p>
    </div>
  </div>

  <div class="visibility-option <?= $current === 'Followers' ? 'active' : '' ?>"
       data-value="Followers">
    <div class="visibility-dot"></div>
    <div>
      <h4>Followers</h4>
      <p>Visible to people who follow you on Go Guide. This activity will appear on your profile for followers only.</p>
    </div>
  </div>

  <div class="visibility-option <?= $current === 'Public' ? 'active' : '' ?>"
       data-value="Public">
    <div class="visibility-dot"></div>
    <div>
      <h4>Public</h4>
      <p>Visible to anyone on Go Guide. This activity may appear on routes pages and your profile.</p>
    </div>
  </div>

</div>

<div class="visibility-save">
  <button onclick="saveVisibility()">Save</button>
</div>
<script>
function saveVisibility() {

  // Find the previous sheet's iframe (the Edit sheet)
  const frames = window.parent.document.querySelectorAll('#sheetStack iframe');
  if (frames.length < 2) return;

  const editFrame = frames[frames.length - 2];

  // Send value directly to Edit sheet iframe
  editFrame.contentWindow.postMessage({
    type: 'visibilitySelected',
    value: selectedVisibility
  }, '*');

  // Close THIS sheet
  if (window.parent && typeof window.parent.closeCurrentSheet === 'function') {
    window.parent.closeCurrentSheet();
  }
}
</script>




<script>
/* Holds the currently selected visibility */
let selectedVisibility = '<?= addslashes($current) ?>';
</script>

<script>
/* Handle option clicks */
document.querySelectorAll('.visibility-option').forEach(option => {
  option.addEventListener('click', () => {

    // Remove active state from all
    document.querySelectorAll('.visibility-option')
      .forEach(o => o.classList.remove('active'));

    // Activate clicked option
    option.classList.add('active');

    // Store selected value
    selectedVisibility = option.dataset.value;
  });
});
</script>

</body>
</html>
