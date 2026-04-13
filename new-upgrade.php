<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Go Guide Premium</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper/swiper-bundle.min.css"/>
      <script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
    <style>
    body {
      font-family: system-ui, sans-serif;
      margin: 0;
      background: #fff;
      padding: 20px;
    }

    .modal {
      max-width: 400px;
      margin: auto;
      position: relative;
    }

    .close-btn {
      position: absolute;
      top: 0;
      right: 0;
      font-size: 28px;
      background: none;
      border: none;
        margin-top:50px;
    }

    .logo {
      font-weight: bold;
      font-size: 24px;
      color: #ed5f1e;
      margin-top: 10px;
    }

    .logo span {
      color: #000;
      font-weight: 300;
    }

    .description {
      font-size: 15px;
      margin: 10px 0 20px;
    }

    .description strong {
      font-weight: 600;
    }

    .swiper {
      width: 100%;
      padding-top: 30px;
      padding-bottom: 50px;
    }

    .swiper-slide {
      background-position: center;
      background-size: cover;
      width: 260px;
      height: 360px;
      border-radius: 12px;
      overflow: hidden;
      position: relative;
    }

  .slide-overlay {
  position: absolute;
  bottom: 0;
  left: 0;
  width: 100%;
  height: 50%;
  background: linear-gradient(to top, rgba(0, 0, 0, 0.9), transparent);
  z-index: 1;
}
.slide-caption {
  position: absolute;
  bottom: 0;
  left: 0;
  width: 100%;
  padding: 12px;
  color: #fff;
  box-sizing: border-box;
  z-index: 2;
}

    .slide-caption h3 {
      margin: 0;
      font-size: 16px;
      font-weight: bold;
    }

    .slide-caption p {
      margin: 2px 0 0;
      font-size: 13px;
      font-weight: 400;
    }

    .trial {
      font-weight: bold;
      font-size: 18px;
        text-align:center;
        margn-top:-10px;
    }

    .section-title {
      font-size: 16px;
      font-weight: 600;
      margin: 20px 0 10px;
    }

    .badge {
      display: inline-block;
      padding: 2px 6px;
      font-size: 12px;
      color: white;
      background: #ed5f1e;
      border-radius: 4px;
      margin-left: 4px;
    }

    .plan-button {
      background: #ed5f1e;
      color: white;
      border: none;
      width: 100%;
      font-size: 16px;
      font-weight: bold;
      padding: 14px;
      border-radius: 8px;
      margin: 24px 0 12px;
    }

    .footer-note {
      font-size: 12px;
      text-align: center;
      color: #555;
    }
    .plan-legend {
  margin-bottom: 10px;
}

.plan-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 15px;
  margin-bottom: 20px;
}

.plan-table th,
.plan-table td {
  text-align: left;
  padding: 12px 8px;
  border-bottom: 1px solid #eee;
}

.plan-table th {
  font-weight: 600;
  font-size: 14px;
  color: #333;
}

.plan-table td.cross {
  text-align: center;
  color: #ed5f1e;
  font-size: 18px;
}

.plan-table td.tick {
  text-align: center;
  color: #ed5f1e;
  font-size: 18px;
}
.plan-options {
  display: flex;
  flex-direction: column;
  gap: 12px;
  margin: 20px 0;
}

.plan-card {
  position: relative;
  display: flex;
  justify-content: space-between;
  padding: 14px 16px;
  border-radius: 12px;
  border: 1px solid #ccc;
  background: #fff;
  align-items: center;
}


.plan-card.selected {
  border: 2px solid #ed5f1e;
}

.plan-left {
  display: flex;
  flex-direction: column;
}

.plan-title {
  font-weight: 600;
  font-size: 16px;
  display: flex;
  align-items: center;
  gap: 6px;
}

.plan-sub {
  font-size: 13px;
  color: #666;
  margin-top: 2px;
}

.plan-right {
  text-align: right;
}

.plan-price {
  font-size: 18px;
  font-weight: bold;
}

.plan-unit {
  font-size: 13px;
  color: #666;
}

.dot {
  display: inline-block;
  width: 6px;
  height: 6px;
  background-color: #2ecc71;
  border-radius: 50%;
}

.discount-badge {
  position: absolute;
  top: -10px;
  right: -10px;
  background: #2ecc71;
  color: #fff;
  font-size: 12px;
  padding: 3px 8px;
  border-radius: 10px;
  font-weight: bold;
  z-index: 2;
  box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
}

      .fixed-footer {
  position: fixed;
  bottom: 0;
  left: 0;
  width: 100%;
  background: #fff;
  padding: 12px 20px 8px;
  box-shadow: 0 -1px 8px rgba(0, 0, 0, 0.05);
  z-index: 999;
  box-sizing: border-box;
}

.plan-button {
  background: #ed5f1e;
  color: white;
  border: none;
  width: 100%;
  font-size: 16px;
  font-weight: bold;
  padding: 14px;
  border-radius: 8px;
  margin-bottom: 6px;
}

.footer-note {
  font-size: 12px;
  text-align: center;
  color: #555;
}
.see-more {
  font-size: 16px;
  margin-top: 20px;
  animation: pulse 2s infinite;
}

.bounce {
  display: inline-block;
  animation: bounce 1.2s infinite;
  font-size: 20px;
  margin-top: 4px;
}

@keyframes bounce {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(5px); }
}

@keyframes pulse {
  0% { opacity: 1; }
  50% { opacity: 0.6; }
  100% { opacity: 1; }
}

  </style>
</head>
<body>
    <div id="loadingSpinner" style="
  position: fixed;
  top: 0; left: 0;
  width: 100vw;
  height: 100vh;
  background: rgba(0,0,0,0.5);
  z-index: 9999;
  display: none;
  align-items: center;
  justify-content: center;
  font-size: 22px;
  font-weight: bold;
  color: white;
    display:none;
    padding-left:45vw;
   padding-top:50vh;
">
  <i class='fa fa-spinner fa-spin fa-2x'></i>
  
</div>


    
  <div class="modal" <?php if($_GET['close']=='false'){?> style='margin-top:-50px' <?php } ?>>
     <?php if($_GET['close']!='false'){?> <a href="javascript:history.back()" style="color:black"> <button class="close-btn"><i class='fa fa-times' style='color:black'></i></button></a><?php } ?>
    <center><img src="images/GoGuidePremiumBadge.png" style="margin-left:-8px;margin-top:50px;width:230px"></center>
    <div class="description" style="text-align:center;margin-top:0px">
      Go Guide Premium connects you with nature and the local businesses that <strong>make every adventure unforgettable.</strong>
    </div>

    <!-- Swiper -->
    <div class="swiper mySwiper" style="margin-top:-26px">
      <div class="swiper-wrapper">
        <div class="swiper-slide" style="background-image:url('upgradePics/1.png')">
         <div class="slide-overlay"></div>
            <div class="slide-caption">
            <h3>Create & Share Routes</h3>
            <p>Build your route, your way. Save it. Share it with friends.</p>
          </div>
        </div>
        <div class="swiper-slide" style="background-image:url('upgradePics/2.png">
          <div class="slide-overlay"></div>
            <div class="slide-caption">
            <h3>3D Route Previews</h3>
            <p>Know exactly what to expect before you go.</p>
          </div>
        </div>
        <div class="swiper-slide" style="background-image:url('upgradePics/3.png')">
          <div class="slide-overlay"></div>
            <div class="slide-caption">
            <h3>Offline Maps</h3>
            <p>Download and explore routes without signal.</p>
          </div>
        </div>
          <div class="swiper-slide" style="background-image:url('upgradePics/4.png')">
          <div class="slide-overlay"></div>
              <div class="slide-caption">
            <h3>Live Sharing</h3>
            <p>Let friends & family follow your route in real time</p>
          </div>
        </div>
         
          <div class="swiper-slide" style="background-image:url('upgradePics/5.png')">
         <div class="slide-overlay"></div>
              <div class="slide-caption">
            <h3>Exclusive Discounts</h3>
            <p>Save on Food, Drink & Activities.</p>
          </div>
        </div>
          
      </div>
    </div>

      <div class="trial" style="margin-top:-30px"><span style='color:#2ecc71'>FREE 3-DAY TRIAL!</span><br><small> Cancel anytime.</small></div>



      
      
      <div id="planOptions" class="plan-options">
  <div class="plan-card selected" onclick="triggerIAP('0012', 'https://app.local-tourist.co.uk/new/upgrade-success.php?q=1', 'https://app.local-tourist.co.uk/new/upgrade.php')">
  <div class="plan-left">
    <div class="plan-title">Yearly <span class="dot"></span> <strong>£19.99</strong></div>
    <div class="plan-sub" style="color:#2ecc71">Free 3 day trial</div>
  </div>
  <div class="plan-right">
    <div class="plan-price">£1.67</div>
    <div class="plan-unit">Per Month</div>
  </div>

  <!-- ✅ move this outside the flow -->
  <div class="discount-badge">-44% off!</div>
</div>


  <div class="plan-card" onclick="triggerIAP('0011', 'https://app.local-tourist.co.uk/new/upgrade-success.php?q=1', 'https://app.local-tourist.co.uk/new/upgrade.php')">
    <div class="plan-left">
      <div class="plan-title">Monthly <span class="dot"></span> <strong>£2.99</strong></div>
      <div class="plan-sub"></div>
    </div>
    <div class="plan-right">
      <div class="plan-price">£2.99</div>
      <div class="plan-unit">Per Month</div>
    </div>
  </div>
</div>
     
    




      
      
     
      
      <center>
      <i class='fa fa-star'></i> Rated 5 stars · Trusted by 2,000+ UK walkers
      </center>

      
   
  </div>
<script>
  //  alert('testing');
  function scrollToPlans() {
    const el = document.getElementById('planOptions');
    if (el) {
      el.scrollIntoView({ behavior: 'smooth' });
    }
  }
</script>
  <script src="https://cdn.jsdelivr.net/npm/swiper/swiper-bundle.min.js"></script>
 <script>
function triggerIAP(productId, successUrl, expiredUrl) {
  document.getElementById('loadingSpinner').style.display = 'inline-block';

  console.log("🔔 Button clicked");

  // Optional fallback to hide spinner after 10s
  setTimeout(() => {
    if (spinner) spinner.style.display = 'none';
  }, 10000);

  if (window.webkit?.messageHandlers?.subscribeToProduct) {
    console.log("📡 Sending to JSBridge...");
    window.webkit.messageHandlers.subscribeToProduct.postMessage({
      product: productId,
      success: successUrl,
      expired: expiredUrl
    });
  } else {
    console.log("❌ Bridge not available");
    if (spinner) spinner.style.display = 'none';
    alert("Please update to the latest version of the app to subscribe.");
  }
}


  

</script>

    
<!-- JS -->
<script>
  function openModal() {
    document.getElementById('featureModal').style.display = 'flex';
  }

  function closeModal() {
    document.getElementById('featureModal').style.display = 'none';
  }

  // Optional: Close when clicking outside modal
  document.getElementById('featureModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
  });
</script>
    <script>
    var swiper = new Swiper(".mySwiper", {
      effect: "coverflow",
      grabCursor: true,
      centeredSlides: true,
      loop: true,
      slidesPerView: 'auto',
      coverflowEffect: {
        rotate: 30,
        stretch: 0,
        depth: 120,
        modifier: 1,
        slideShadows: false,
      },
      autoplay: {
        delay: 30000,
        disableOnInteraction: false,
      },
    });

    document.querySelector('.close-btn').addEventListener('click', () => {
      document.querySelector('.modal').style.display = 'none';
    });
  </script>
    
    
</body>
</html>
