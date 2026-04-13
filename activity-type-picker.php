<?php
$current = $_GET['current'] ?? 'Hiking';

$types = [
  'Hiking'  => 'fa-person-hiking',
  'Walking' => 'fa-person-walking',
  'Running' => 'fa-person-running',
  'Cycling' => 'fa-bicycle'
];
?>
<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link rel="stylesheet" href="assets/css/style.css">
<script src="https://kit.fontawesome.com/92727ac460.js" crossorigin="anonymous"></script>

<style>
.picker-sheet {
  position: fixed;
  inset: 0;
  background: #fff;
  display: flex;
  flex-direction: column;
}

.picker-header {
  padding: 16px;
  font-size: 18px;
  font-weight: 700;
  border-bottom: 1px solid #eee;
}

.picker-row {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 16px;
  border-bottom: 1px solid #eee;
  cursor: pointer;
}

.picker-row.active {
  background: #f7f7f7;
}

.picker-row span {
  flex: 1;
  font-size: 15px;
  font-weight: 500;
}
</style>
</head>

<body>

<div class="picker-sheet" style="padding-top:45px">

  <div class="picker-header" style="margin-left:60px">
    Activity type
  </div>

  <?php foreach ($types as $label => $icon): ?>
    <div class="picker-row <?= $current === $label ? 'active' : '' ?>"
         data-value="<?= $label ?>">
      <i class="fa-light <?= $icon ?>"></i>
      <span><?= $label ?></span>
      <?php if ($current === $label): ?>
        <i class="fa-light fa-check"></i>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>

</div>

<script>
document.querySelectorAll('.picker-row').forEach(row => {
  row.addEventListener('click', () => {
    const value = row.dataset.value;

    // Find the previous sheet iframe (Edit sheet)
    const frames = window.parent.document.querySelectorAll('#sheetStack iframe');
    if (frames.length < 2) return;

    const editFrame = frames[frames.length - 2];

    // Send value to Edit sheet
    editFrame.contentWindow.postMessage({
      type: 'activityTypeSelected',
      value: value
    }, '*');

    // Close this picker sheet
    if (window.parent && typeof window.parent.closeCurrentSheet === 'function') {
      window.parent.closeCurrentSheet();
    }
  });
});
</script>

</body>
</html>
