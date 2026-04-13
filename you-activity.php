<?php
if (!isset($res)) return;
?>

<div class="feed">
<?php while ($row = mysqli_fetch_assoc($res)):

  if (!has_nonzero_duration($row['time_taken'])) continue;

  $rawDist = (float)preg_replace('/[^0-9.]/','',$row['distance_travelled']);
  if ($rawDist < 0.05) continue;

  $dist = $units === 'Imperial'
    ? round($rawDist/1.60934,1).' mi'
    : round($rawDist,1).' km';

  $timeOfDay = ucfirst(trim($row['time_of_day'] ?? ''));
  $name = $row['activity_type']==='freewalk'
    ? trim($timeOfDay.' Track & Go')
    : clean_text_for_view(trim($timeOfDay.' walk at '.$row['title']));

  $img = 'https://app.local-tourist.co.uk/new/images/awaitingheader10.png';
  if (!empty($row['preview_image'])) {
    $img = preg_match('/^https?:\/\//',$row['preview_image'])
      ? $row['preview_image']
      : 'https://app.local-tourist.co.uk/new/'.ltrim($row['preview_image'],'/');
  }

  $sheetPage = $row['activity_type'] === 'route'
    ? 'new-completed-route.php'
    : 'new-completed-freewalk.php';
?>

<a href="#"
   class="activity-card"
   data-date="<?= date('Y-m-d', strtotime($row['datetime'])) ?>"
   onclick="openSheet('<?= $sheetPage ?>?ID=<?= (int)$row['id'] ?>&RandomString=' + randomString()); return false;">

  <div class="activity-image" style="background-image:url('<?= htmlspecialchars($img) ?>')">
    <button class="activity-delete"
      onclick="event.stopPropagation();
        confirmDeleteActivity(
          <?= $user_logged_in ?>,
          <?= (int)$row['id'] ?>,
          '<?= $row['route_token'] ?>',
          '<?= $row['activity_type'] ?>',
          this
        );">
      <i class="fa-light fa-trash"></i>
    </button>
  </div>

  <div class="activity-body">
    <div class="activity-title"><?= htmlspecialchars($name) ?></div>

    <div class="activity-meta">
      <span><i class="fa-light fa-calendar"></i> <?= date('j M Y', strtotime($row['datetime'])) ?></span>
      <span><i class="fa-light fa-route"></i> <?= $dist ?></span>
      <span><i class="fa-light fa-clock"></i> <?= format_duration($row['time_taken']) ?></span>
    </div>
  </div>
</a>

<?php endwhile; ?>
</div>
