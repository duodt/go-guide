<?php

require_once __DIR__ . '/includes/config.php';

// DB connection
$conn = goguide_db();
if ($conn->connect_error) die("Connection failed");

$token = $_GET['token'] ?? '';
if (!$token) die("No route token");

$stmt = $conn->prepare("SELECT ura.*, u.first_name FROM user_freewalk_activity ura JOIN users u ON ura.user_id = u.id WHERE ura.route_token = ? LIMIT 1");$stmt->bind_param("s", $token);
$stmt->execute();
$activity = $stmt->get_result()->fetch_assoc();
if (!$activity) die("Invalid token");

$dateStr = date("j M Y", strtotime($activity['datetime']));

$stmt = $conn->prepare("SELECT lat, lng FROM user_freewalk_tracking WHERE route_token = ? ORDER BY timestamp ASC");
$stmt->bind_param("s", $token);
$stmt->execute();
$coords = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$track = [];
foreach ($coords as $point) {
    $track[] = [(float)$point['lat'], (float)$point['lng']];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Share Your Activity</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script src="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.js"></script>
  <link href="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.css" rel="stylesheet">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@500;700&display=swap" rel="stylesheet">
  <style>
    body {
      margin: 0;
      background: #fff;
      color: #000;
      font-family: 'Inter', sans-serif;
      text-align: center;
    }
    #carousel {
      display: flex;
      overflow-x: scroll;
      scroll-snap-type: x mandatory;
      width: 100%;
      max-width: 420px;
      margin: 20px auto;
      border-radius: 20px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.5);
      scroll-behavior: smooth;
    }
    .shareCard {
      position: relative;
      flex: 0 0 100%;
      height: 560px;
      scroll-snap-align: center;
      overflow: hidden;
      background: #111;
      border-radius: 20px;
    }
    .map {
      position: absolute;
      top: 0; left: 0;
      width: 100%;
      height: 100%;
      z-index: 1;
    }
    .overlay-top {
      position: absolute;
      top: 0;
      width: 100%;
      z-index: 2;
      color: white;
      padding: 20px 16px 10px 16px;
      box-sizing: border-box;
      text-align: center;
      background: transparent;
      mask-image: linear-gradient(to bottom, rgba(0, 0, 0, 1) 60%, rgba(0, 0, 0, 0) 100%);
      -webkit-mask-image: linear-gradient(to bottom, rgba(0, 0, 0, 1) 60%, rgba(0, 0, 0, 0) 100%);
      backdrop-filter: blur(2px);
      padding-bottom: 40px;
    }
    .overlay-top h3 {
      margin: 0;
      font-size: 18px;
      font-weight: 700;
      line-height: 1.3;
    }
    .overlay-bottom {
      position: absolute;
      bottom: 0;
      width: 100%;
      z-index: 2;
      color: white;
      padding: 24px 20px;
      box-sizing: border-box;
      background: transparent;
      mask-image: linear-gradient(to top, rgba(0, 0, 0, 1) 60%, rgba(0, 0, 0, 0) 100%);
      -webkit-mask-image: linear-gradient(to top, rgba(0, 0, 0, 1) 60%, rgba(0, 0, 0, 0) 100%);
      backdrop-filter: blur(2px);
    }
    .stats {
      display: flex;
      justify-content: space-between;
      margin-top: 20px;
    }
    .stat-box {
      background: rgba(255,255,255,0.7);
      padding: 12px 14px;
      border-radius: 10px;
      flex: 1;
      margin: 0 6px;
    }
    .stat-box small {
      display: block;
      font-size: 12px;
      color: #000;
      margin-top: 6px;
    }
    .download-btn {
      margin-top: 20px;
      padding: 12px 24px;
      font-size: 16px;
      background: #fff;
      color: black;
      border: 1px solid black;
      border-radius: 8px;
      cursor: pointer;
    }
      /* Make satellite heading white */
.shareCard:nth-child(2) .overlay-top h3,
.shareCard:nth-child(2) .overlay-top div {
  color: white !important;
  text-shadow: 0 1px 3px rgba(0, 0, 0, 0.8);
}
#dots {
  display: flex;
  justify-content: center;
  margin-top: 10px;
  gap: 10px;
}

.dot {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  background: #bbb;
  transition: background 0.3s ease;
}

.dot.active {
  background: #000;
}
#carousel {
  -ms-overflow-style: none;  /* IE/Edge */
  scrollbar-width: none;     /* Firefox */
}

#carousel::-webkit-scrollbar {
  display: none;             /* Chrome/Safari */
}
.page-header {
  display: flex;
  align-items: center;
  justify-content: center;
  position: relative;
  margin-top: 80px;
}

.page-header h2 {
  margin: 0;
  font-size: 20px;
}

.back-btn {
  position: absolute;
  left: 16px;
  top: 50%;
  transform: translateY(-50%);
  text-decoration: none;
}
.chevron {
  font-size: 24px;
  color: #000;
}
   a.mapboxgl-ctrl-logo { display:none !important}
    .mapboxgl-ctrl-bottom-right {display:none !important}
 </style>
</head>
<body>

<h2 style="margin-top:120px;text-align:left !important;margin-left:26px;font-size: 1.8rem;margin-bottom: 10px;ont-family: -apple-system, BlinkMacSystemFont, sans-serif;">Share activity</h2>

<div id="carousel" style="width:90%;margin:20px">
  <?php foreach (['outdoors-v12', 'satellite-streets-v12'] as $i => $style): ?>
  <div class="shareCard">
    <div class="map" id="map-<?= $i ?>"></div>
    <div class="overlay-top">
      <h3 style="color:black">
<img src="https://app.local-tourist.co.uk/new/images/ggicon.png" crossorigin="anonymous" style="height:46px; vertical-align: middle; margin-right: 6px;">
        <br><?= htmlspecialchars($activity['first_name']) ?>’s Hike
      </h3>
      <div style="font-size: 13px; color: #000; margin-top: 4px; margin-bottom: 10px"><?= $dateStr ?></div>
    </div>
    <div class="overlay-bottom">
      <div class="stats">
        <div class="stat-box" style='color:black'>
          <?= $activity['distance_travelled'] ?> km
          <small>Distance</small>
        </div>
        <div class="stat-box" style='color:black'>
          <?= $activity['time_taken'] ?>
          <small>Time</small>
        </div>
        <div class="stat-box" style='color:black'>
         <?= intval($activity['elevation_gain']) ?> m
          <small>Elevation</small>
        </div>
      </div>
    </div>
    <div class="logo">GoGuide</div>
  </div>
  <?php endforeach; ?>
</div>
    
    <div id="dots">
  <span class="dot active"></span>
  <span class="dot"></span>
</div>

<button class="download-btn" id="downloadImageButton">Save Image</button>

<script>
  mapboxgl.accessToken = '<?= MAPBOX_TOKEN ?>';
  const coords = <?= json_encode($track) ?>;
  const bounds = new mapboxgl.LngLatBounds();
  coords.forEach(([lat, lng]) => bounds.extend([lng, lat]));

  function getDistanceMeters([lat1, lon1], [lat2, lon2]) {
    const R = 6371000, toRad = deg => deg * Math.PI / 180;
    const dLat = toRad(lat2 - lat1), dLon = toRad(lon2 - lon1);
    const a = Math.sin(dLat/2)**2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon/2)**2;
    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
  }

  function initMap(mapId, styleUrl) {
    const map = new mapboxgl.Map({
      container: mapId,
      style: 'mapbox://styles/mapbox/' + styleUrl,
      center: bounds.getCenter(),
      zoom: 14,
      interactive: false,
      preserveDrawingBuffer: true
    });

    map.on('load', () => {
      map.addSource('route', {
        type: 'geojson',
        data: {
          type: 'Feature',
          geometry: {
            type: 'LineString',
            coordinates: coords.map(([lat, lng]) => [lng, lat])
          }
        }
      });
      map.addLayer({
        id: 'route-line',
        type: 'line',
        source: 'route',
        layout: { 'line-cap': 'round', 'line-join': 'round' },
        paint: { 'line-color': '#00ff55', 'line-width': 4 }
      });

      const start = coords[0], end = coords[coords.length - 1];
      const isSame = getDistanceMeters(start, end) < 5;

      const markerStyle = {
        'circle-radius': 6,
        'circle-stroke-width': 2,
        'circle-stroke-color': '#000'
      };

      if (isSame) {
        map.addLayer({
          id: 'startend-marker',
          type: 'circle',
          source: { type: 'geojson', data: { type: 'Feature', geometry: { type: 'Point', coordinates: [start[1], start[0]] } } },
          paint: { ...markerStyle, 'circle-color': '#fff' }
        });
        const el = document.createElement('div');
        el.style.cssText = "width:16px;height:16px;border-radius:50%;background:linear-gradient(to right,#00cc66 50%,#ff4444 50%);border:2px solid #000";
        new mapboxgl.Marker(el).setLngLat([start[1], start[0]]).addTo(map);
      } else {
        map.addLayer({
          id: 'start-marker',
          type: 'circle',
          source: { type: 'geojson', data: { type: 'Feature', geometry: { type: 'Point', coordinates: [start[1], start[0]] } } },
          paint: { ...markerStyle, 'circle-color': '#00cc66' }
        });
        map.addLayer({
          id: 'end-marker',
          type: 'circle',
          source: { type: 'geojson', data: { type: 'Feature', geometry: { type: 'Point', coordinates: [end[1], end[0]] } } },
          paint: { ...markerStyle, 'circle-color': '#ff4444' }
        });
      }

      map.fitBounds(bounds, { padding: { top: 130, bottom: 130, left: 30, right: 30 }, duration: 0 });
    });
  }

  initMap('map-0', 'outdoors-v12');
  initMap('map-1', 'satellite-streets-v12');

    
function replaceMapWithStaticImage(card) {
  const mapEl = card.querySelector('.map');
  if (!mapEl) return;

  const width = card.offsetWidth;
  const height = card.offsetHeight;

  // Get bounds from global `coords` array
  const bounds = coords.reduce((b, [lat, lng]) => {
    b.extend([lng, lat]);
    return b;
  }, new mapboxgl.LngLatBounds([coords[0][1], coords[0][0]], [coords[0][1], coords[0][0]]));

  const [sw, ne] = [bounds.getSouthWest(), bounds.getNorthEast()];
  const bbox = `${sw.lng},${sw.lat},${ne.lng},${ne.lat}`;
  const token = mapboxgl.accessToken;

  const staticUrl = `https://api.mapbox.com/styles/v1/mapbox/outdoors-v12/static/[${coords.map(c => `pin-l-circle+00cc66(${c[1]},${c[0]})`).join(',')}]/[${bbox}]/${width}x${height}?access_token=${token}`;

  const img = new Image();
  img.src = staticUrl;
  img.style.position = 'absolute';
  img.style.top = '0';
  img.style.left = '0';
  img.style.width = '100%';
  img.style.height = '100%';
  img.style.zIndex = '1';

  mapEl.style.display = 'none';
  card.insertBefore(img, card.firstChild);
}
    
function getCurrentCard() {
  const carousel = document.getElementById("carousel");
  const cards = document.querySelectorAll(".shareCard");
  const scrollLeft = carousel.scrollLeft;
  const cardWidth = cards[0].offsetWidth;
  const index = Math.round(scrollLeft / cardWidth);
  return cards[index];
}



document.getElementById("downloadImageButton").addEventListener("click", function () {
  const currentCard = getCurrentCard();

  html2canvas(currentCard, {
    useCORS: true,
    allowTaint: true,
    scale: 2
  }).then(canvas => {
    const dataUrl = canvas.toDataURL("image/png");

    const isIOSApp =
      window.webkit &&
      window.webkit.messageHandlers &&
      window.webkit.messageHandlers.saveImage;

    if (isIOSApp) {
      window.webkit.messageHandlers.saveImage.postMessage({
        dataUrl: dataUrl
      });
      return;
    }

    // Normal browser fallback
    const link = document.createElement("a");
    link.href = dataUrl;
    link.download = "my-hike.png";
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  });
});


    
const carousel = document.getElementById("carousel");
const dots = document.querySelectorAll(".dot");

carousel.addEventListener("scroll", () => {
  const cardWidth = carousel.offsetWidth;
  const index = Math.round(carousel.scrollLeft / cardWidth);

  dots.forEach((dot, i) => {
    dot.classList.toggle("active", i === index);
  });
});
    

</script>
  
  
  

</body>
</html>
