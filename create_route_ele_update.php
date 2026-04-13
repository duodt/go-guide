<!DOCTYPE html>
<html>
<head>
  <title>Updating Elevations...</title>
  <style>
    body { font-family: sans-serif; text-align: center; padding: 50px; }
    #spinner {
      border: 6px solid #f3f3f3;
      border-top: 6px solid #333;
      border-radius: 50%;
      width: 50px;
      height: 50px;
      animation: spin 1s linear infinite;
      margin: 20px auto;
    }
    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
    .progress-container {
      width: 100%;
      max-width: 400px;
      height: 20px;
      background: #ddd;
      border-radius: 10px;
      margin: 20px auto;
      overflow: hidden;
    }
    .progress-bar {
      height: 100%;
      width: 0%;
      background: #4CAF50;
      transition: width 0.3s ease;
    }
  </style>
</head>
<body>

<?php $ID = $_GET['ID'] ?? ''; ?>

<h2>Syncing Elevation Data...</h2>
<div id="spinner"></div>
<div id="statusName">Syncing...</div>
<p id='status'></p>
<div class="progress-container">
  <div class="progress-bar" id="progressBar"></div>
</div>
<p id="progressText">0%</p>

<script>
  const ID = <?= json_encode($ID) ?>;
  let total = 0;
  let totalRows = null;
  let maxAttempts = 100;
  let attempts = 0;

  function updateProgress() {
    if (!totalRows || totalRows === 0) return;
    const percent = Math.min(100, Math.round((total / totalRows) * 100));
    document.getElementById("progressBar").style.width = percent + "%";
    document.getElementById("progressText").innerText = percent + "%";
  }

  function updateElevation() {
    if (attempts++ > maxAttempts) {
      document.getElementById("status").innerHTML = "⚠️ Too many attempts. Aborting.";
      document.getElementById("spinner").style.display = "none";
      return;
    }

    fetch("update_eles.php?ID=" + encodeURIComponent(ID))
      .then(res => res.json())
      .then(data => {
        const status = document.getElementById("status");

        if (data.total) {
          totalRows = data.total;
        }

        if (data.done) {
          updateProgress();
          //status.innerHTML = `✅ Elevation update complete. <br><br>Redirecting...`;
          document.getElementById("spinner").style.display = "none";
            document.getElementById("statusName").style.display = "none";
          setTimeout(() => {
            window.location.href = "route.php?ID=" + encodeURIComponent(ID);
          }, 500);
        } else if (data.error) {
          status.innerHTML = "❌ Error: " + data.error;
          document.getElementById("spinner").style.display = "none";
             document.getElementById("statusName").style.display = "none";
        } else {
          total += data.updated;
          updateProgress();
         // status.innerHTML = `Progress: ${total} of ${totalRows ?? "?"} elevations`;
          setTimeout(updateElevation, 1000);
        }
      })
      .catch(err => {
        document.getElementById("status").innerHTML = "❌ Network error.";
        document.getElementById("spinner").style.display = "none";
         document.getElementById("statusName").style.display = "none";
      });
  }

  updateElevation();
</script>

</body>
</html>
