<?php
$RouteID = $_GET['id'] ?? '';
$user_token = $_COOKIE['tkn'] ?? '';

// You can validate the token or user here if needed

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8" />
  <title>Download Route</title>
  <style>
    body { font-family: sans-serif; padding: 20px; }
    .btn {
      padding: 12px 20px;
      font-size: 14px;
      font-weight: 500;
      color: #000;
      background: white;
      border: 1.5px solid #000;
      border-radius: 14px;
      box-shadow: 0 2px 6px rgba(0,0,0,0.06);
      width: 100%;
      text-align: center;
      cursor: pointer;
    }
    #progressContainer {
      display: none;
      width: 100%;
      background: #eee;
      height: 8px;
      border-radius: 4px;
      overflow: hidden;
      margin-top: 10px;
    }
    #progressBar {
      width: 0%;
      height: 100%;
      background: #5cb85c;
      transition: width 0.2s ease;
    }
  </style>
</head>
<body>

<h2>Download Route for Offline Use</h2>
<p>This will save the route and offline tiles to your device.</p>

<button class="btn" id="downloadBtn" onclick="downloadRoute()">
  <i class="fa fa-download"></i> Download
</button>

<div id="progressContainer">
  <div id="progressBar"></div>
</div>

<script>
const routeId = "<?= htmlspecialchars($RouteID) ?>";
const userId = "<?= htmlspecialchars($user_token) ?>";

function downloadRoute() {
  const btn = document.getElementById("downloadBtn");
  const progressContainer = document.getElementById("progressContainer");

  btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Downloading...';
  progressContainer.style.display = 'block';

  if (window.webkit?.messageHandlers?.routeDownloader) {
    window.webkit.messageHandlers.routeDownloader.postMessage({
      type: "downloadRoute",
      routeId: routeId,
      userId: userId
    });
  } else {
    alert("This feature requires the Go Guide app.");
  }
}

// Called when JSON saved
window.onRouteSavedSuccessfully = function(routeId) {
  if (window.webkit?.messageHandlers?.routeDownloader) {
    window.webkit.messageHandlers.routeDownloader.postMessage({
      type: "downloadTilesForRoute",
      routeId: routeId
    });
  }
};

// Called when already downloaded
window.onRouteAlreadySaved = function(routeId) {
  document.getElementById("downloadBtn").innerHTML = '<i class="fa fa-check"></i> Downloaded';
  document.getElementById("downloadBtn").disabled = true;
}

// Called if failed
window.onDownloadFailed = function(message) {
  document.getElementById("downloadBtn").innerHTML = '<i class="fa fa-times"></i> Failed';
  alert("Download failed: " + message);
}

// Called to update progress bar
window.updateDownloadProgress = function(percent) {
  document.getElementById("progressBar").style.width = percent + '%';
  if (percent === 100) {
    document.getElementById("downloadBtn").innerHTML = '<i class="fa fa-check"></i> Downloaded';
  }
};

// Called on load
document.addEventListener("DOMContentLoaded", function () {
  if (routeId && window.webkit?.messageHandlers?.routeDownloader) {
    window.webkit.messageHandlers.routeDownloader.postMessage({
      type: "checkRouteDownloaded",
      routeId: routeId
    });
  }
});
</script>

</body>
</html>
