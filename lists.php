<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

/* =========================
   INCLUDES (EXISTING)
========================= */
require_once __DIR__ . '/includes/db.php';

/* =========================
   AUTH (EXACTLY AS BEFORE)
========================= */
if (empty($_COOKIE['tkn'])) {
  header("Location: onboard.php");
  exit;
}

$user_token = mysqli_real_escape_string($db, $_COOKIE['tkn']);
$resTok = mysqli_query($db, "SELECT user_id FROM session_tokens WHERE session_token='$user_token'");
$rowTok = mysqli_fetch_assoc($resTok);
$user_logged_in = (int)($rowTok['user_id'] ?? 0);

if (!$user_logged_in) {
  header("Location: onboard.php");
  exit;
}

$Rnd = bin2hex(random_bytes(10));


?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include __DIR__ . '/includes/header.php'; ?>
  <title>Lists </title>
</head>

<body>
<style>
.app{padding:0px;}
  .activity-card {
  display: block;
  margin-bottom: 18px;
  border-radius: 18px;
  overflow: hidden;
  background: #fff;
  box-shadow: 0 6px 18px rgba(0,0,0,.08);
  text-decoration: none;
  color: inherit;
}

/* IMAGE */
.activity-image {
  position: relative;
  height: 180px;
  background-size: cover;
  background-position: center;
}

/* DELETE ICON */
.activity-delete {
  position: absolute;
  top: 12px;
  right: 12px;
  width: 36px;
  height: 36px;
  border-radius: 50%;
  border: none;
  background: rgba(255,255,255,.9);
  box-shadow: 0 2px 8px rgba(0,0,0,.25);
  cursor: pointer;
}

.activity-delete i {
  color: #333;
  font-size: 14px;
}

/* BODY */
.activity-body {
  padding: 14px 16px 16px;
}

/* TITLE */
.activity-title {
  font-weight: 900;
  font-size: 16px;
  line-height: 1.2;
  margin-bottom: 4px;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* SUBTITLE */
.activity-subtitle {
  font-size: 13px;
  color: #777;
  margin-bottom: 10px;
}

/* META ROW */
.activity-meta {
  display: flex;
  justify-content: space-between;
  font-size: 13px;
  font-weight: 600;
  color: #444;
}

.activity-meta span {
  white-space: nowrap;
}

.filter-tabs {
  display: flex;
  gap: 8px;
  margin: 14px 0 18px;
}

.filter-tab {
  padding: 10px 16px;
  border-radius: 999px;
  border: 1px solid #ddd;
  background: #fff;
  font-weight: 700;
  cursor: pointer;
  color: #777;
}

.filter-tab.active {
  background: #000;
  color: #fff;
  border-color: #000;
}
.route-filter-tabs {
  margin: 12px 0 18px;
}
.profile-header {
    padding: 16px 16px 0;
    padding-top: 120px;
}
.Atabs {
    display: flex;
    gap: 24px;
    margin-top: 18px;
}
.Atabs {
    display: flex;
    gap: 20px;
    margin-top: 12px;
}
.Atabs a.active {
    color: #000;
    border-bottom: 2px solid #000;
}
.Atabs a {
    padding-bottom: 12px;
    text-decoration: none;
    font-weight: 600;
    color: #9a9a9a;
}
</style>


  <!-- =========================
       TOP BAR
  ========================= -->


  <div class="profile-header" style="pading-top:30px !important">

  <div class="profile-header-row">

    <!-- LEFT: Avatar + Name -->
    
         <div class="title">Lists </div>
      <div style="width:42px"></div>
      </div>
   

</div>

</div>

 