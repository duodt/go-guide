<?php

require_once __DIR__ . '/includes/config.php';

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
ob_start();
header('Content-Type: text/html; charset=utf-8');

$ActivityID = (int)($_GET['ID'] ?? $_POST['activity_id'] ?? 0);

$db = goguide_db();
/* SAVE */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $route_name    = trim($_POST['route_name'] ?? '');
  $description   = trim($_POST['description'] ?? '');
  $activity_type = trim($_POST['activity_type'] ?? '');
  $visibilty     = trim($_POST['visibilty'] ?? '');

  $stmt = $db->prepare("
  UPDATE user_freewalk_activity
  SET route_name = ?, route_description = ?, activity = ?, visibilty = ?
  WHERE id = ?
");
  $stmt->bind_param("ssssi", $route_name, $description, $activity_type, $visibilty, $ActivityID);
  $stmt->execute();
  $stmt->close();

  /* upload new images */
  if (!empty($_FILES['new_images']['name'][0])) {
    $uploadDir = __DIR__ . '/uploads/freewalk/';
    $dbPath    = 'uploads/freewalk/';

    if (!is_dir($uploadDir)) {
      mkdir($uploadDir, 0777, true);
    }

    foreach ($_FILES['new_images']['tmp_name'] as $i => $tmp) {
      if (!is_uploaded_file($tmp)) continue;

      $name = $_FILES['new_images']['name'][$i] ?? '';
      $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
      if (!in_array($ext, ['jpg','jpeg','png','webp','gif'])) continue;

      $newName = uniqid('fw_', true) . '.' . $ext;
      $dest    = $uploadDir . $newName;

      if (move_uploaded_file($tmp, $dest)) {
        $filePath = $dbPath . $newName;

        $imgStmt = $db->prepare("
          INSERT INTO user_freewalk_images (route_id, image_file, moderated, uploaded_at)
          VALUES (?, ?, 1, NOW())
        ");
        $imgStmt->bind_param("is", $ActivityID, $filePath);
        $imgStmt->execute();
        $imgStmt->close();
      }
    }
  }

  echo 'OK';
  exit;
}

$activity = $db->query("
  SELECT * FROM user_freewalk_activity WHERE id = $ActivityID
")->fetch_assoc();

if (!$activity) die('Activity not found');

$images = [];
$res = $db->query("
  SELECT id, image_file
  FROM user_freewalk_images
  WHERE route_id = $ActivityID
    AND moderated = 1
  ORDER BY uploaded_at DESC
");
while ($r = $res->fetch_assoc()) $images[] = $r;

function absImg($p) {
  return preg_match('/^https?:\/\//', $p)
    ? $p
    : "https://app.local-tourist.co.uk/new/" . ltrim($p, '/');
}
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link rel="stylesheet" href="assets/css/style.css">
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
<script src="https://kit.fontawesome.com/92727ac460.js" crossorigin="anonymous"></script>

<style>
/* HARD OVERRIDES — stop theme bleed */
.edit-sheet * { box-sizing: border-box; }
.edit-divider { height:1px; background:#e6e6e6; margin:24px 0; }

/* Sheet */
.edit-sheet {
  position: fixed;
  inset: 0;
  background: #fff;
  z-index: 1000;
  display: flex;
  flex-direction: column;
}

/* Header */
.edit-header {
  display:flex;
  align-items:center;
  gap:12px;
  padding:16px;
  border-bottom:1px solid #eee;
}
.edit-header h2 {
  font-size:20px;
  font-weight:700;
  margin:0;
}
.edit-close {
  background:none;
  border:none;
  font-size:26px;
  cursor:pointer;
}

/* Content */
.edit-content {
  padding:16px;
  overflow-y:auto;
}

.edit-label {
  font-size:14px;
  font-weight:600;
  margin:20px 0 6px;
}

/* Inputs */
.edit-input,
.edit-textarea {
  width:100%;
  border:1px solid #ddd;
  border-radius:12px;
  padding:12px;
  font-size:15px;
}
.edit-textarea { resize:none; min-height:70px; }

/* Select rows (icons restored) */
.edit-row {
  display:flex;
  align-items:center;
  gap:12px;
  padding:14px 12px;
  border:1px solid #ddd;
  border-radius:12px;
  cursor:pointer;
}
.edit-row span { flex:1; font-size:15px; font-weight:500; }
.edit-row i { font-size:16px; }

/* Media grid */
.media-grid {
  display:grid;
  grid-template-columns:repeat(4,1fr);
  gap:10px;
}
.media-tile {
  position:relative;
  aspect-ratio:1/1;
  border-radius:12px;
  overflow:hidden;
  background:#f2f2f2;
}
.media-tile img {
  width:100%;
  height:100%;
  object-fit:cover;
}
.media-remove {
  position:absolute;
  top:6px;
  right:6px;
  width:22px;
  height:22px;
  border-radius:50%;
  background:rgba(0,0,0,.6);
  color:#fff;
  display:flex;
  align-items:center;
  justify-content:center;
  font-size:14px;
  cursor:pointer;
}
.media-add {
  border:2px dashed #ddd;
  display:flex;
  align-items:center;
  justify-content:center;
  color:#888;
  cursor:pointer;
}

/* Save */
.edit-save {
  margin-top:24px;
  width:100%;
}
</style>
</head>

<body>

<div class="edit-sheet" style='padding-top:45px'>

  <div class="edit-header">
    
    <h2 style='margin-left:60px'>Edit details</h2>
  </div>

  <form id="editActivityForm" class="edit-content" enctype="multipart/form-data">

    <!-- NAME -->
    <div class="edit-label">Activity name</div>
    <input class="edit-input" name="route_name"
      value="<?= htmlspecialchars($activity['route_name'] ?? 'Track & Go') ?>">

    <!-- DESCRIPTION -->
    <div class="edit-label">Description</div>
    <textarea class="edit-textarea" name="description"
      placeholder="Add a description of your activity"><?= htmlspecialchars($activity['description'] ?? '') ?></textarea>

    <!-- ACTIVITY TYPE -->
    <!-- ACTIVITY TYPE -->
<div class="edit-label">Activity Type</div>
<select class="edit-input" name="activity_type" id="activityType">
  <?php
    $activityOptions = [
      'Hiking',
      'Walking',
      'Cycling',
      'Running'
    ];

    $selectedActivity = $activity['activity_type'] ?? 'Hiking';

    foreach ($activityOptions as $option):
  ?>
    <option value="<?= htmlspecialchars($option) ?>" <?= $selectedActivity === $option ? 'selected' : '' ?>>
      <?= htmlspecialchars($option) ?>
    </option>
  <?php endforeach; ?>
</select>

    <div class="edit-divider"></div>

    <!-- MEDIA -->
    <div class="edit-label">Media</div>
    <div class="media-grid">

      <?php foreach ($images as $img): ?>
        <div class="media-tile">
          <img src="<?= absImg($img['image_file']) ?>">
          <div class="media-remove" data-id="<?= $img['id'] ?>">×</div>
        </div>
      <?php endforeach; ?>

      <label class="media-tile media-add">
        <i class="fa-light fa-plus"></i>
        <input type="file" name="new_images[]" multiple hidden>
      </label>
    </div>

    <div class="edit-divider"></div>

    <!-- VISIBILITY -->
<div class="edit-label">Visibility</div>
<select class="edit-input" name="visibilty" id="visibilityValue">
  <?php
    $visibilityOptions = ['Only Me', 'Following', 'Public'];
    $selectedVisibility = $activity['visibilty'] ?? 'Public';

    foreach ($visibilityOptions as $option):
  ?>
    <option value="<?= htmlspecialchars($option) ?>" <?= $selectedVisibility === $option ? 'selected' : '' ?>>
      <?= htmlspecialchars($option) ?>
    </option>
  <?php endforeach; ?>
</select>

    <input type="hidden" name="activity_id" value="<?= $ActivityID ?>">

    <button class="btn btn-primary edit-save" type="submit">
      Save changes
    </button>

  </form>
</div>

<script>
function closeSheet() {
  window.parent?.closeTopSheet ? window.parent.closeTopSheet() : history.back();
}

/* Delete image */
$('.media-remove').on('click', function(){
  const tile = $(this).closest('.media-tile');
  $.post('activity-image-delete.php', { id: $(this).data('id') }, () => tile.remove());
});

/* Submit */
$('#editActivityForm').on('submit', function(e){
  e.preventDefault();
  $.ajax({
   url: window.location.href,
    method:'POST',
    data:new FormData(this),
    processData:false,
    contentType:false,
    success:() => { closeSheet(); window.parent.location.reload(); }
  });
});

/* Picker hooks (you already use this pattern elsewhere) */
function openTypePicker() {
  const rand = Math.random().toString(36).slice(2);

  window.parent.openSheet(
    'activity-type-picker.php?current=' +
      encodeURIComponent(document.getElementById('activityType').value) +
      '&_=' + rand,
    'Activity type'
  );
}


function openVisibilityPicker() {
  const rand = Math.random().toString(36).slice(2);

  window.parent.openSheet(
    'activity-visibility-picker.php?current=' +
      encodeURIComponent($('#visibilityValue').val()) +
      '&_=' + rand,
    'Visibility'
  );
}

</script>


<script>
window.addEventListener('message', function(e) {
  if (!e.data || !e.data.type) return;

  if (e.data.type === 'visibilitySelected') {
    document.getElementById('visibilityValue').value = e.data.value;
    document.getElementById('visibilityLabel').textContent = e.data.value;
  }

  if (e.data.type === 'activityTypeSelected') {
    document.getElementById('activityType').value = e.data.value;
    document.getElementById('activityTypeLabel').textContent = e.data.value;
  }
});

</script>
<script>
/* Image preview for new uploads */
document.querySelector('.media-add input[type="file"]').addEventListener('change', function (e) {
  const files = Array.from(e.target.files);
  const grid = document.querySelector('.media-grid');
  const addTile = document.querySelector('.media-add');

  files.forEach(file => {
    if (!file.type.startsWith('image/')) return;

    const tile = document.createElement('div');
    tile.className = 'media-tile';

    const img = document.createElement('img');
    img.src = URL.createObjectURL(file);

    const remove = document.createElement('div');
    remove.className = 'media-remove';
    remove.innerHTML = '×';

    remove.onclick = () => {
      tile.remove();
      // NOTE: removing preview does NOT remove file from input
      // (that’s fine — backend will ignore unused slots)
    };

    tile.appendChild(img);
    tile.appendChild(remove);

    // Insert BEFORE the + tile
    grid.insertBefore(tile, addTile);
  });

  // Optional: reset input so same file can be re-added
  e.target.value = '';
});
</script>

</body>
</html>
