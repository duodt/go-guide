<?php

require_once __DIR__ . '/includes/auth.php';

$auth = goguide_auth_user('login-form.php');
$target = goguide_user_has_required_profile($auth['user'])
    ? 'routeMap.php'
    : goguide_profile_completion_url();
?>
<script>
function appNav(action) {
  if (window.webkit?.messageHandlers?.appNavigation) {
    window.webkit.messageHandlers.appNavigation.postMessage({ action });
  }
}

document.addEventListener("DOMContentLoaded", function () {
  appNav("showTabBar");
  <?php if ($target === 'routeMap.php'): ?>
  appNav("goToRoutes");
  <?php endif; ?>

  setTimeout(function () {
    window.location.replace("<?php echo htmlspecialchars($target, ENT_QUOTES); ?>");
  }, 150);
});
</script>

<br><br><br><br>Loading...<br><br><br><br>
