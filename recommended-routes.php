<?php 

require_once __DIR__ . '/includes/config.php';

$db = goguide_db();
if ($db->connect_error) { die("DB Error"); }

$user_token = $_COOKIE['tkn'] ?? '';
if (!$user_token) { header("location: login2.php"); exit; }

$sess = mysqli_query($db, "SELECT * FROM session_tokens WHERE session_token='$user_token'");
$row  = mysqli_fetch_assoc($sess);
$user_id = $row["user_id"] ?? 0;
if (!$user_id) { header("location: login2.php"); exit; }
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,viewport-fit=cover">
<title>Recommended Routes</title>
<link rel="stylesheet" href="https://kit.fontawesome.com/cb63abcb90.css">
  <link rel="stylesheet" href="assets/css/routes-map.css?v=286s4377777" />    
<style>
body{margin:0;background:#fff;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto}
.wrapper{padding:20px 16px 120px}
.header{font-size:26px;font-weight:900;margin-bottom:20px;display:flex;gap:10px;align-items:center}
.route-name{font-weight:700;font-size:16px;margin-bottom:6px}
.meta{font-size:13px;color:#666;display:flex;flex-wrap:wrap;gap:12px}
.meta span{display:flex;gap:5px;align-items:center}
.reason{margin-top:10px;background:#fff3ec;padding:8px 10px;border-radius:10px;font-size:13px;font-weight:600;color:#ec5e1e;display:flex;gap:6px;align-items:center}
.loader{text-align:center;margin-top:50px;font-size:14px;color:#666}
.profile-summary{
    background:#ffffff;
    padding:16px;
    border-radius:16px;
    margin-bottom:20px;
    font-size:14px;
    line-height:1.5;
    box-shadow:0 6px 18px rgba(0,0,0,0.05);
    display:flex;
    gap:10px;
    align-items:flex-start;
}
.profile-summary i{
    color:#ec5e1e;
    margin-top:3px;
}    
.pref-cta{
    margin-top:12px;
    background:#ec5e1e;
    color:white;
    border:none;
    border-radius:14px;
    padding:10px 16px;
    font-weight:700;
    font-size:13px;
}
.profile-summary{
    display:flex;
    flex-direction:column;
}    
    .editPrefsBtn{
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: #fff;
    border: none;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 12px rgba(0, 0, 0, .2);
    color: black !important;
        margin-left:auto;
        border:0;
    }

    .route-card{
  background:transparent;
  border-radius:0;
  overflow:visible;
  box-shadow:none;
  margin-bottom:33px;
  cursor:pointer;
  transition:.2s;
        border:0px;
}

.route-card:active{
  transform:scale(.985);
}

.route-img{
  width:100%;
  height:200px;
  object-fit:cover;
  border-radius:20px;
  display:block;
}

.route-body{
  padding:18px 6px 0 6px;
}

.route-name{
  font-weight:800;
  font-size:16px;
  line-height:1.2;
  color:#111;
  margin-bottom:14px;
  letter-spacing:-0.02em;
}

.meta{
  display:grid;
  grid-template-columns:repeat(3,1fr);
  gap:14px;
  margin-bottom:14px;
}

.meta span{
  display:flex;
  flex-direction:column;
  align-items:flex-start;
  gap:0;
}

.meta span i{
  display:none;
}

.meta-label{
  font-size:14px;
  line-height:1.2;
  color:#8f95ad;
  font-weight:500;
  margin-bottom:10px;
}

.meta-value{
  font-size:13px;
  line-height:1.1;
  font-weight:500;
  color:#0c0c0c;
  letter-spacing:-0.02em;
}

.reason{
  margin-top:8px;
  background:transparent;
  padding:0;
  border-radius:0;
  font-size:13px;
  font-weight:600;
  color:#ec5e1e;
  display:flex;
  gap:6px;
  align-items:flex-start;
  line-height:1.4;
}
</style>
</head>
<body>

<div class="wrapper" style="padding-top:120px">
<div class="header">
Recommended For You
    
    <button id="editPrefsBtn" class="editPrefsBtn">
  <i class="fa-solid fa-sliders"></i>
</button>
    
</div>

<div id="content"><br><br><br><br>
<div class="loader" style="font-size:18px">
<i class="fa-solid fa-circle-notch fa-spin fa-2x"></i><br><br>
Updating recommended routes...
</div>
</div>
</div>

    

    
<script>
function loadRoutes(lat,lng){

    fetch(window.location.origin + "/staging/api/recommendation-engine.php",{
        method:"POST",
        headers:{"Content-Type":"application/x-www-form-urlencoded"},
        body:"lat="+lat+"&lng="+lng
    })
 .then(res => res.json())
.then(response => {

    let data = response.routes;
    let summary = response.summary;

  let html = "";

if(summary){
    html += `
    <div class="profile-summary">
        <div style="flex:1">
            <i class="fa-solid fa-chart-line" style="margin-right:6px;color:#ec5e1e"></i>
            ${summary}
        </div>
    `;

    if(response.showPreferencesCTA){
        html += `
        <button class="pref-cta" onclick="window.parent.openSheet('recommendation-preferences.php?v='+Date.now())">
            Set Preferences
        </button>
        `;
    }

    html += `</div>`;
}

    if(data.length === 0){
        html += "<div class='loader'>No recommendations found near you.</div>";
    } else {

        data.forEach(r => {
           html += `
<div class="route-card" onclick="window.parent.openSheet('home-route.php?ID=${r.id}&v=${Date.now()}')">
    <img class="route-img" src="${r.preview_image}">
    <div class="route-body">
        <div class="route-name">${r.name}</div>

        <div class="meta">
            <span>
              <div class="meta-label">Distance</div>
              <div class="meta-value">${r.distance} mi</div>
            </span>

            <span>
              <div class="meta-label">Elevation Gain</div>
              <div class="meta-value">${r.elevation} m</div>
            </span>

            <span>
              <div class="meta-label">From You</div>
              <div class="meta-value">${r.distance_from_you} mi away</div>
            </span>
        </div>

        <div class="reason">
            <i class="fa-solid fa-lightbulb"></i>
            <span>${r.reason}</span>
        </div>
    </div>
</div>
`;
        });

    }

    document.getElementById("content").innerHTML = html;
})
    .catch(err=>{
        document.getElementById("content").innerHTML=
            "<div class='loader'>Could not load recommendations.</div>";
    });
}


/* ----------------------------
   LIVE GEOLOCATION (SAFE)
---------------------------- */

let started = false;

function initLocation(){

  if(!navigator.geolocation){
    return fallbackLocation();
  }

  navigator.geolocation.getCurrentPosition(
    pos=>{
      started = true;
      loadRoutes(pos.coords.latitude,pos.coords.longitude);
    },
    err=>{
      fallbackLocation();
    },
    {
      enableHighAccuracy:false,
      timeout:6000,
      maximumAge:60000
    }
  );

  // Safety fallback ONLY if geolocation never returned
  setTimeout(()=>{
    if(!started){
      fallbackLocation();
    }
  },8000);
}

function fallbackLocation(){
  document.getElementById("content").innerHTML = `
    <div class="loader">
      We couldn’t access your location.<br><br>
      Please enable location services to see nearby recommendations.
    </div>
  `;
}

initLocation();
    
window.refreshRecommendations = function(){
    if(typeof initLocation === "function"){
        initLocation();
    }
};
    
    
document.getElementById("editPrefsBtn").addEventListener("click", function(){
    window.parent.openSheet("recommendation-preferences.php?v=" + Date.now());
});    
    
  
</script>

  
</body>
</html>
