<script src="https://kit.fontawesome.com/92727ac460.js" crossorigin="anonymous"></script>
<?php $FooterStr = bin2hex(openssl_random_pseudo_bytes(10)); 


$user_token=$_COOKIE['tkn'];


$result402=mysqli_query($db, "SELECT * FROM session_tokens where session_token='$user_token'")or die('Error' . mysqli_error());
$row = mysqli_fetch_array($result402);
$user_logged_in =$row ['user_id'];


$result302=mysqli_query($db, "SELECT * FROM users where id='$user_logged_in'")or die('Error' . mysqli_error());
$row = mysqli_fetch_array($result302);
$first_name =$row ['first_name'];
$last_name =$row ['last_name'];
$picture =$row ['picture'];
$premium = $row ['premium'];
$units = $row['units'];


$requestUri = $_SERVER['REQUEST_URI'];

function footerActive($needle) {
  global $requestUri;
  return strpos($requestUri, $needle) !== false ? 'active' : '';
}



?>

 <style>
.app-footer {
  all: initial;
  position: fixed;
  left: 50%;
  bottom: 16px;
  transform: translateX(-50%);
}

/* FOOTER ITEM */
.footer-item {
  flex: 1;
  text-align: center;
  text-decoration: none;

  color: #111;
  font-size: 12px;
  font-weight: 500;

  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;

  padding: 10px 0; /* vertical size of pill */

  border-radius: 16px; /* less rounded than bar */

  transition:
    background-color 0.25s ease,
    transform 0.18s cubic-bezier(0.2, 0.8, 0.2, 1);
}

/* ICON */
.footer-item i {
  font-size: 20px;
  margin-bottom: 4px;
  color: inherit;
}
  .app-footer,
.app-footer * {
  box-sizing: border-box;
}

/* ACTIVE STATE — full-height glass pill */
.footer-item.active {
  background: rgba(255,255,255,0.1);
  font-weight: 500;
  color:#ec5e1e !important;
    border-radius: 30px;

}
.footer-item.active i {
  color:#ec5e1e;
}

/* Press interaction (glass tap) */
.footer-item:active {
  transform: scale(0.96);
}

/* Remove default tap / focus styles */
.footer-item,
.footer-item:visited,
.footer-item:focus,
.footer-item:focus-visible {
  color: inherit;
  outline: none;
  text-decoration: none;
  -webkit-tap-highlight-color: transparent;
}

/* SAFE AREA SUPPORT (iOS) */
@supports (padding-bottom: env(safe-area-inset-bottom)) {
  .app-footer {
    bottom: calc(16px + env(safe-area-inset-bottom));
  }
}
/* === KILL ALL MOBILE TAP / FOCUS FLASHES === */
.app-footer a,
.app-footer a:active,
.app-footer a:focus,
.app-footer a:focus-visible,
.app-footer a:hover {
  background: transparent !important;
  outline: none !important;
  box-shadow: none !important;
  color: black !important;
}

/* iOS tap highlight */
.app-footer a {
  -webkit-tap-highlight-color: rgba(0,0,0,0);
  font-size: 10px;
}

/* Prevent Safari from applying its own pressed state */
.app-footer a:active {
  background-color: transparent !important;
}

/* Accessibility-safe: only show focus if keyboard is used */
.app-footer a:focus:not(:focus-visible) {
  outline: none;
}
.app-footer {
    position: fixed;
    left: 50%;
    bottom: 16px;
    transform: translateX(-50%);
    font-family: system-ui, -apple-system, BlinkMacSystemFont, sans-serif !important;
    display: flex;
    align-items: stretch;
    padding: 6px;
    background: rgba(255, 255, 255, 0.48);
    backdrop-filter: blur(14px);
    border-radius: 42px;
    height: 70px !important;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12), inset 0 0 0 1px rgba(0, 0, 0, 0.04);
    z-index: 1000;
    height:60px !important;
    width: 340px !important;
   /* border:1px solid #eee; */
}

</style>

<nav id="goguide-browser-footer" class="app-footer" style="display:none;">
  <a href="routeMap.php?rand=<?php echo $FooterStr ?>" class="footer-item <?= footerActive('/routeMap.php') ?>" style='font-size:10px'>
    <i class="fa-light fa-route"></i>
    <span>Routes</span>
  </a>

    <a  href="activity.php?rand=<?php echo $FooterStr ?>" class="footer-item <?= footerActive('/activity.php') ?>">
    <i class="fa-light fa-arrow-trend-up"></i>
    <span>Activity</span>
  </a>
    
  

  <a href="#" onclick='openFreeWalk("<?php echo $user_logged_in ?>");' class="footer-item">
    <i class="fa-light fa-location-arrow"></i>
    <span>Navigate</span>
  </a>

    <a href="challenges.php?rand=<?php echo $FooterStr ?>&Filter=all" class="footer-item <?= footerActive('/challenges.php') ?>">
    <i class="fa-light fa-trophy"></i>
    <span>Challenges</span>
  </a>
  

  <a href="newmenu.php?rand=<?php echo $FooterStr ?>"class="footer-item <?= footerActive('/newmenu.php') ?>">
    <i class="fa-light fa-user"></i>
    <span>Profile</span>
  </a>
</nav>



<script>
function goguideIsNativeAppWebView() {
  return !!(
    window.webkit?.messageHandlers?.appNavigation ||
    window.webkit?.messageHandlers?.routeDownloader ||
    window.webkit?.messageHandlers?.openRoute ||
    window.webkit?.messageHandlers?.upgradeSuccess ||
    window.webkit?.messageHandlers?.userContext
  );
}

document.addEventListener('DOMContentLoaded', function () {
  var footer = document.getElementById('goguide-browser-footer');
  if (!footer) return;

  if (!goguideIsNativeAppWebView()) {
    footer.style.display = 'flex';
    document.body.style.paddingBottom = '110px';
  }
});

function lightHaptic(url) {
  if (isWebViewBrowser) {
    window.location.href = url;
    loadInnerHref("lighthaptic://");
  } else {
    window.location.href = url;
  }
}

/* used when we've already just changed the window.location.href but
want to change it again for API calls - iOS */
function loadInnerHref(url) {
  iFrame = document.createElement("iframe");
  iFrame.setAttribute("src", url); 
  document.body.appendChild(iFrame);
  iFrame.parentNode.removeChild(iFrame);
  iFrame = null;
}
</script>

<script>
  window.fbAsyncInit = function() {
    FB.init({
      appId      : '1346892252595378',
      xfbml      : true,
      version    : 'v18.0'
    });
    FB.AppEvents.logPageView();
  };

  (function(d, s, id){
     var js, fjs = d.getElementsByTagName(s)[0];
     if (d.getElementById(id)) {return;}
     js = d.createElement(s); js.id = id;
     js.src = "https://connect.facebook.net/en_US/sdk.js";
     fjs.parentNode.insertBefore(js, fjs);
   }(document, 'script', 'facebook-jssdk'));
    
    
    
</script>


                                
<script>
 function openFreeWalk(userId) {
  if (window.webkit && window.webkit.messageHandlers.routeDownloader) {
    window.webkit.messageHandlers.routeDownloader.postMessage({
      type: "openFreeWalk",
      user_id: userId,
      is_premium: <?php echo ($premium == 1 ? 'true' : 'false'); ?>
    });
  } else {
    alert("Please update the app to use Track &amp; Go.");
  }
}

</script>
