<?php

require_once __DIR__ . '/includes/config.php';

$db = goguide_db();

$user_token = $_COOKIE['tkn'] ?? '';
if(!$user_token){ exit; }

$sess = $db->query("SELECT * FROM session_tokens WHERE session_token='$user_token'");
$row  = $sess->fetch_assoc();
$user_id = $row["user_id"] ?? 0;
if(!$user_id){ exit; }

$pref = $db->query("SELECT * FROM user_recommendation_preferences WHERE user_id='$user_id'")->fetch_assoc();

function decodePref($val){
    return $val ? json_decode($val,true) : [];
}

$distBuckets = decodePref($pref['preferred_distance_buckets'] ?? null);
$elevBuckets = decodePref($pref['preferred_elevation_buckets'] ?? null);
$travelBuckets = decodePref($pref['preferred_travel_buckets'] ?? null);
$routeTypes = decodePref($pref['preferred_route_types'] ?? null);
$difficulty = decodePref($pref['preferred_difficulties'] ?? null);
$attractions = decodePref($pref['preferred_attractions'] ?? null);
$suitability = decodePref($pref['preferred_suitability'] ?? null);
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="https://kit.fontawesome.com/cb63abcb90.css">

<style>
body{
    margin:0;
    background:#f4f6f9;
    font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif;
}
.wrapper{
    padding:110px 18px 140px;
}
.title{
    font-size:26px;
    font-weight:900;
    margin-bottom:6px;
}
.subtitle{
    font-size:14px;
    color:#666;
    margin-bottom:25px;
}
.card{
    background:white;
    border-radius:22px;
    padding:18px;
    margin-bottom:18px;
    box-shadow:0 8px 20px rgba(0,0,0,0.05);
}
.card h3{
    margin:0 0 15px;
    font-size:16px;
}
.grid{
    display:grid;
    grid-template-columns:repeat(2,1fr);
    gap:10px;
}
.option{
    padding:14px;
    border-radius:16px;
    background:#f4f6f9;
    text-align:center;
    font-weight:700;
    border:2px solid transparent;
    font-size:13px;
}
.option.active{
    background:#ec5e1e;
    color:white;
}
.bottom-bar{
    position:fixed;
    bottom:0;
    left:0;
    width:100%;
    background:white;
    padding:16px;
    box-shadow:0 -6px 20px rgba(0,0,0,0.06);
}
.save-btn{
    width:93%;
    padding:16px;
    border:none;
    border-radius:18px;
    background:#ec5e1e;
    color:white;
    font-weight:900;
    font-size:16px;
}
.section-divider{
    height:1px;
    background:#eee;
    margin:25px 0;
}
.small{
    font-size:12px;
    color:#888;
    margin-bottom:10px;
}
.reset-btn{
    margin-top:12px;
    text-align:center;
    font-size:13px;
    color:#ec5e1e;
    font-weight:600;
    margin-left:-40px;
}
.reset-btn:hover{
    color:#ec5e1e;
}    
</style>
</head>
<body>

<div class="wrapper">

<div class="title">Your Preferences</div>
<div class="subtitle">Select everything that matches how you like to explore.</div>

<form id="prefForm">

<!-- DISTANCE -->
<div class="card">
<h3>Distance</h3>
<div class="grid" data-group="distance">
<?php
$distanceOptions = [
"short"=>"Short (0–5 mi)",
"medium"=>"Medium (5–10 mi)",
"long"=>"Long (10–20 mi)",
"epic"=>"Epic (20+ mi)"
];
foreach($distanceOptions as $key=>$label){
$active = in_array($key,$distBuckets) ? "active" : "";
echo "<div class='option $active' data-value='$key'>$label</div>";
}
?>
</div>
<input type="hidden" name="distance_buckets" id="distanceInput">
</div>

<!-- ELEVATION -->
<div class="card">
<h3>Elevation</h3>
<div class="grid" data-group="elevation">
<?php
$elevOptions = [
"gentle"=>"Gentle (0–200m)",
"steady"=>"Steady (200–500m)",
"challenging"=>"Challenging (500–900m)",
"mountain"=>"Mountain (900m+)"
];
foreach($elevOptions as $key=>$label){
$active = in_array($key,$elevBuckets) ? "active" : "";
echo "<div class='option $active' data-value='$key'>$label</div>";
}
?>
</div>
<input type="hidden" name="elevation_buckets" id="elevationInput">
</div>

<!-- TRAVEL -->
<div class="card">
<h3>Travel Distance</h3>
<div class="grid" data-group="travel">
<?php
$travelOptions = [
"nearby"=>"Nearby (0–20mi)",
"daytrip"=>"Day Trip (20–60mi)",
"weekend"=>"Weekend (60–120mi)"
];
foreach($travelOptions as $key=>$label){
$active = in_array($key,$travelBuckets) ? "active" : "";
echo "<div class='option $active' data-value='$key'>$label</div>";
}
?>
</div>
<input type="hidden" name="travel_buckets" id="travelInput">
</div>



<!-- ROUTE TYPE -->
<div class="card">
<h3>Route Type</h3>
<div class="grid" data-group="routeType">
<?php
$types = ["Circular","Out and Back","Point to Point"];
foreach($types as $type){
$active = in_array($type,$routeTypes) ? "active" : "";
echo "<div class='option $active' data-value='$type'>$type</div>";
}
?>
</div>
<input type="hidden" name="route_types" id="routeTypeInput">
</div>

<!-- DIFFICULTY -->
<div class="card">
<h3>Difficulty</h3>
<div class="grid" data-group="difficulty">
<?php
$difficulties = ["Easy","Moderate","Hard"];
foreach($difficulties as $d){
$active = in_array($d,$difficulty) ? "active" : "";
echo "<div class='option $active' data-value='$d'>$d</div>";
}
?>
</div>
<input type="hidden" name="difficulties" id="difficultyInput">
</div>

<!-- ATTRACTIONS -->
<div class="card">
<h3>Attractions</h3>
<div class="small">Select features you enjoy.</div>
<div class="grid" data-group="attractions">
<?php
$res = $db->query("SELECT name FROM filter_route_attractions WHERE enabled=1 ORDER BY name ASC");
while($row=$res->fetch_assoc()){
$name = $row['name'];
$active = in_array($name,$attractions) ? "active" : "";
echo "<div class='option $active' data-value=\"$name\">$name</div>";
}
?>
</div>
<input type="hidden" name="attractions" id="attractionsInput">
</div>

<!-- SUITABILITY -->
<div class="card">
<h3>Suitability</h3>
<div class="grid" data-group="suitability">
<?php
$res = $db->query("SELECT name FROM filter_route_suitability WHERE enabled=1 ORDER BY name ASC");
while($row=$res->fetch_assoc()){
$name = $row['name'];
$active = in_array($name,$suitability) ? "active" : "";
echo "<div class='option $active' data-value=\"$name\">$name</div>";
}
?>
</div>
<input type="hidden" name="suitability" id="suitabilityInput">
</div>

</form>
</div>

<div class="bottom-bar" style="padding-bottom:50px">
    <button class="save-btn">Save Preferences</button>

    <?php if($pref): ?>
        <div class="reset-btn" id="resetBtn">
            Use automatic recommendations instead
        </div>
    <?php endif; ?>
</div>
    
    
    <script>
/* -----------------------------
   Toggle Options
----------------------------- */

document.querySelectorAll(".option").forEach(opt => {
    opt.addEventListener("click", function(){
        this.classList.toggle("active");
    });
});

function collect(group){
    let values = [];
    document.querySelectorAll(`[data-group='${group}'] .option.active`)
        .forEach(el => values.push(el.dataset.value));
    return JSON.stringify(values);
}

/* -----------------------------
   Helper: Refresh + Close Sheet
----------------------------- */

function refreshAndClose(){

    // Close THIS preferences sheet
    if(window.top && typeof window.top.closeTopSheet === "function"){
        window.top.closeTopSheet();
    }

    // Small delay to allow sheet animation
    setTimeout(function(){

        // Close recommended sheet (now top sheet)
        if(window.top && typeof window.top.closeTopSheet === "function"){
            window.top.closeTopSheet();
        }

        // Re-open recommended sheet fresh
        setTimeout(function(){
            if(window.top && typeof window.top.openSheet === "function"){
                window.top.openSheet("recommended-routes.php?v=" + Date.now());
            }
        }, 300);

    }, 300);
}

/* -----------------------------
   Save Preferences
----------------------------- */

document.querySelector(".save-btn").addEventListener("click", function(){

    document.getElementById("distanceInput").value   = collect("distance");
    document.getElementById("elevationInput").value  = collect("elevation");
    document.getElementById("travelInput").value     = collect("travel");
    document.getElementById("routeTypeInput").value  = collect("routeType");
    document.getElementById("difficultyInput").value = collect("difficulty");
    document.getElementById("attractionsInput").value= collect("attractions");
    document.getElementById("suitabilityInput").value= collect("suitability");

    fetch("api/save-recommendation-preferences.php?v=" + Date.now(), {
        method: "POST",
        credentials: "same-origin",
        body: new FormData(document.getElementById("prefForm"))
    })
    .then(res => res.text())
    .then(() => {
        refreshAndClose();
    });
});


/* -----------------------------
   Reset Preferences
----------------------------- */

const resetBtn = document.getElementById("resetBtn");

if(resetBtn){
    resetBtn.addEventListener("click", function(){

        if(!confirm("Switch back to automatic recommendations based on your activity?")){
            return;
        }

        fetch("api/save-recommendation-preferences.php?reset=1&v=" + Date.now(), {
            method: "GET",
            credentials: "same-origin"
        })
        .then(res => res.text())
        .then(() => {
            refreshAndClose();
        });
    });
}
</script>

</body>
</html>
