<?php ob_start(); 
$user_token = $_COOKIE['tkn'] ?? '';
if ($user_token) {
    header("location:routeMap.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Go Guide</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css" />
<script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js"></script>

<style>
* {
  margin:0;
  padding:0;
  box-sizing:border-box;
  font-family:'Inter', sans-serif;
}

body {
  height:100vh;
  overflow:hidden;
  display:flex;
  flex-direction:column;
  background:#fff;
}

/* ===== TOP SECTION (background goes here) ===== */
.top-section {
  height:55vh;
  position:relative;
  display:flex;
  flex-direction:column;
}

/* Dark overlay */
.top-section::after {
  content:"";
  position:absolute;
  inset:0;
  background:linear-gradient(to bottom, rgba(0,0,0,0.35), rgba(0,0,0,0.1));
  pointer-events:none;
  z-index:1;
}

/* ===== HEADER ===== */
.header {
  padding-top:70px;
  display:flex;
  justify-content:center;
  align-items:center;
  z-index:2;
}

.header img {
  height:38px;
}

/* ===== HERO ===== */
.hero {
  flex:1;
  display:flex;
  align-items:flex-end;
  justify-content:center;
  position:relative;
  z-index:2;
}

/* ===== PHONE FRAME ===== */
.phone-frame {
  width:200px;
  height:420px;
  background:#000;
  border-radius:36px;
  padding:8px;
  box-shadow:0 50px 100px rgba(0,0,0,0.4);
  transform:translateY(40px); /* hang over */
}

.phone-screen {
  width:100%;
  height:100%;
  border-radius:24px;
  overflow:hidden;
  background:#fff;
}

.swiper {
  width:100%;
  height:100%;
}

.swiper-slide img {
  width:100%;
  height:100%;
  object-fit:cover;
}

/* ===== BOTTOM ===== */
.bottom {
  flex:1;
    padding:50px 28px 40px;
  background:#fff;
  display:flex;
  flex-direction:column;
  justify-content:flex-start;
    padding-top: 140px;
}

.headline {
  font-size:24px;
  font-weight:800;
  margin-bottom:12px;
  transition:opacity .25s ease;
    margin-top:-50px;
}

.subtext {
  font-size:16px;
  color:#666;
  margin-bottom:32px;
  line-height:1.5;
  transition:opacity .25s ease;
}

.btn-primary {
  width:100%;
  padding:18px;
  border-radius:28px;
  background:#ed5f1e;
  color:#fff;
  font-weight:600;
  font-size:17px;
  border:none;
  margin-bottom:16px;
}

.btn-secondary {
  text-align:center;
  font-size:16px;
  color:#ed5f1e;
  font-weight:600;
}

/* Pagination */
.swiper-pagination-bullet {
  background:#ddd;
  opacity:1;
}

.swiper-pagination-bullet-active {
  background:#ed5f1e;
}
.top-section {
  height:60vh;
  position:relative;
  overflow:visible;
}

.bg-layer {
  position:absolute;
  inset:0;
  background-size:cover;
  background-position:center;
  background-repeat:no-repeat;
  transition:opacity .6s ease;
  z-index:0;
}


.bg1 { opacity:1; }
.bg2 { opacity:0; }

.top-section::after {
  content:"";
  position:absolute;
  inset:0;
  background:linear-gradient(to bottom, rgba(0,0,0,.35), rgba(0,0,0,.1));
  pointer-events:none;
  z-index:1;
}
.header,
.hero {
  position:relative;
  z-index:2;
}
    
</style>
</head>
<body>

<div class="top-section">
  <div class="bg-layer bg1"></div>
  <div class="bg-layer bg2"></div>


  <div class="header">
    <img src="https://goguide.co.uk/new/Logo.png" alt="Go Guide">
  </div>

  <div class="hero">

    <div class="phone-frame">
      <div class="phone-screen">

        <div class="swiper mySwiper">
          <div class="swiper-wrapper">

            <div class="swiper-slide"
                 data-bg="https://goguide.co.uk/admin/routes/all/uploads/Ogden_Reservoir,_Yorskhire.jpeg"
                 data-title="Explore Without Limits"
                 data-sub="Uncover new routes and unforgettable landscapes.">
              <img src="images/login-ss1.png">
            </div>

            <div class="swiper-slide"
                 data-bg="https://app.local-tourist.co.uk/new/uploads/reduced/9c58735436748a89435d8d913ae3f157.jpg"
                 data-title="Visualise Every Climb"
                 data-sub="Experience the route in 3D before you lace up.">
              <img src="images/login-ss2.png">
            </div>

            <div class="swiper-slide"
                 data-bg="https://goguide.co.uk/admin/routes/all/uploads/Helvellyn.jpeg"
                 data-title="Prepared for Anything"
                 data-sub="See detailed weather insights before you head out.">
              <img src="images/login-ss3.png">
            </div>

          </div>

          <div class="swiper-pagination"></div>
        </div>

      </div>
    </div>

  </div>

</div>

<div class="bottom">

  <div class="headline" id="headline"></div>
  <div class="subtext" id="subtext"></div>

  <button class="btn-primary" onclick="window.location.href='signup.php'">
    Sign Up Free
  </button>

  <div class="btn-secondary" onclick="window.location.href='login-form.php?Q=ehjsdfgdghvassssaa'">
    Log In
  </div>

</div>

<script>
    const headline = document.getElementById('headline');
const subtext = document.getElementById('subtext');

const bg1 = document.querySelector('.bg1');
const bg2 = document.querySelector('.bg2');
let bgToggle = true;

const swiper = new Swiper(".mySwiper", {
  pagination: {
    el: ".swiper-pagination",
    clickable: true,
  },
  on: {
    init: function() {
      updateContent(this.slides[this.activeIndex]);
    },
    slideChange: function() {
      updateContent(this.slides[this.activeIndex]);
    }
  }
});

function updateContent(slide) {
  const bg = slide.getAttribute("data-bg");
  const title = slide.getAttribute("data-title");
  const sub = slide.getAttribute("data-sub");

  const activeBg = bgToggle ? bg2 : bg1;
  const inactiveBg = bgToggle ? bg1 : bg2;

  activeBg.style.backgroundImage = `url('${bg}')`;
  activeBg.style.opacity = 1;
  inactiveBg.style.opacity = 0;

  bgToggle = !bgToggle;

  headline.style.opacity = 0;
  subtext.style.opacity = 0;

  setTimeout(() => {
    headline.textContent = title;
    subtext.textContent = sub;
    headline.style.opacity = 1;
    subtext.style.opacity = 1;
  }, 200);
}

</script>

  
  <script>
function hideAppNav() {
  if (window.webkit?.messageHandlers?.appNavigation) {
    window.webkit.messageHandlers.appNavigation.postMessage({
      action: "hideTabBar"
    });
  }
}

function showAppNav() {
  if (window.webkit?.messageHandlers?.appNavigation) {
    window.webkit.messageHandlers.appNavigation.postMessage({
      action: "showTabBar"
    });
  }
}

document.addEventListener("DOMContentLoaded", hideAppNav);
window.addEventListener("pageshow", hideAppNav);
</script>
  
</body>
</html>
