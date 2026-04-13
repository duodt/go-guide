<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

/*
|--------------------------------------------------------------------------
| Config
|--------------------------------------------------------------------------
*/
$mapboxToken = MAPBOX_TOKEN;

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/
function respondAndExit(string $message): void {
    http_response_code(400);
    echo $message;
    exit;
}



/**
 * Reduce points for smoother rendering on huge routes.
 * Keeps first and last, samples evenly through the route.
 */
function downsampleRoute(array $points, int $maxPoints = 1800): array {
    $count = count($points);

    if ($count <= $maxPoints) {
        return $points;
    }

    $result = [];
    $step = ($count - 1) / ($maxPoints - 1);

    for ($i = 0; $i < $maxPoints; $i++) {
        $index = (int) round($i * $step);
        $index = min($index, $count - 1);
        $result[] = $points[$index];
    }

    return $result;
}

/*
|--------------------------------------------------------------------------
| Input
|--------------------------------------------------------------------------
*/
$token = isset($_GET['Token']) ? trim((string)$_GET['Token']) : '';
$options = isset($_GET['options']) ? (int)$_GET['options'] : 0;

if ($token === '') {
    respondAndExit('Missing route token.');
}

/*
|--------------------------------------------------------------------------
| DB
|--------------------------------------------------------------------------
*/
$pdo = goguide_pdo();

$sql = "
    SELECT lng, lat
    FROM user_route_tracking
    WHERE route_token = :token
      AND lat IS NOT NULL
      AND lng IS NOT NULL
    ORDER BY timestamp ASC
";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':token', $token, PDO::PARAM_STR);

try {
    $stmt->execute();
    $rows = $stmt->fetchAll();
} catch (PDOException $e) {
    respondAndExit('Failed to load route.');
}

if (!$rows || count($rows) < 2) {
    respondAndExit('No route data found.');
}

$route = [];
foreach ($rows as $row) {
    $lng = (float)$row['lng'];
    $lat = (float)$row['lat'];

    // Basic sanity filter
    if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
        continue;
    }

    $route[] = [$lng, $lat];
}

if (count($route) < 2) {
    respondAndExit('Route data is invalid.');
}

// Downsample very large routes to keep animation smooth
$route = downsampleRoute($route, 200);

$routeJson = json_encode(
    $route,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_NUMERIC_CHECK
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover"
    />
    <title>Route Replay</title>

    <link rel="shortcut icon" type="image/x-icon" href="assets/images/favicon.png" />
    <link rel="manifest" href="manifest.json">

    <link rel="stylesheet" href="https://api.mapbox.com/mapbox-gl-js/v3.4.0/mapbox-gl.css">
    <link rel="stylesheet" href="assets/css/style.css?v=2.0">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <script src="https://kit.fontawesome.com/cb63abcb90.js" crossorigin="anonymous"></script>
    <script src="https://api.mapbox.com/mapbox-gl-js/v3.4.0/mapbox-gl.js"></script>

    <style>
        :root {
            --card-bg: rgba(255,255,255,0.92);
            --card-border: rgba(255,255,255,0.55);
            --text: #111827;
            --muted: #6b7280;
            --brand: #2563eb;
            --brand-2: #16a34a;
            --shadow: 0 12px 40px rgba(0,0,0,0.14);
            --radius: 22px;
        }

        * {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            font-family: 'Inter', sans-serif;
            background: #f8fafc;
            overflow: hidden;
        }

        #map {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
        }

        .top-bar {
            position: fixed;
            top: env(safe-area-inset-top, 0);
            left: 0;
            right: 0;
            z-index: 20;
            padding: 16px 16px 0;
            pointer-events: none;
            margin-top:50px;
        }

        .top-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            pointer-events: none;
        }

        .back-btn,
        .info-pill,
        .control-card {
            pointer-events: auto;
        }

        .back-btn {
            width: 46px;
            height: 46px;
            border: 0;
            border-radius: 999px;
            background: var(--card-bg);
            backdrop-filter: blur(14px);
            box-shadow: var(--shadow);
            color: var(--text);
            font-size: 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .info-pill {
            margin-left: auto;
            min-width: 170px;
            padding: 12px 14px;
            border-radius: 18px;
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            backdrop-filter: blur(16px);
            box-shadow: var(--shadow);
            color: var(--text);
        }

        .info-pill .row-line {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            font-size: 13px;
            line-height: 1.5;
        }

        .info-pill .label {
            color: var(--muted);
        }

        .bottom-wrap {
            position: fixed;
            left: 0;
            right: 0;
            bottom: env(safe-area-inset-bottom, 0);
            z-index: 20;
            padding: 16px;
            display: flex;
            justify-content: center;
            pointer-events: none;
        }

        .control-card {
            width: min(760px, 100%);
            border-radius: 26px;
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            backdrop-filter: blur(16px);
            box-shadow: var(--shadow);
            padding: 16px;
            transition: opacity 0.35s ease, transform 0.35s ease;
            pointer-events: auto;
        }

        .control-card.hidden {
            opacity: 0;
            transform: translateY(14px);
            pointer-events: none;
        }

        .control-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
        }

        .title-wrap h1 {
            margin: 0;
            font-size: 18px;
            font-weight: 800;
            color: var(--text);
        }

        .title-wrap p {
            margin: 4px 0 0;
            font-size: 13px;
            color: var(--muted);
        }

        .icon-btn {
            width: 42px;
            height: 42px;
            border-radius: 999px;
            border: 0;
            background: #eef2ff;
            color: #1e3a8a;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 16px;
            transition: transform 0.15s ease, background 0.15s ease;
        }

        .icon-btn:hover {
            transform: translateY(-1px);
            background: #dbeafe;
        }

        .progress-wrap {
            margin-bottom: 14px;
        }

        .progress-track {
            position: relative;
            width: 100%;
            height: 8px;
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.10);
            overflow: visible;
            cursor: pointer;
        }

        .progress-fill {
            position: absolute;
            top: 0;
            left: 0;
            height: 100%;
            width: 0%;
            border-radius: 999px;
            background: linear-gradient(90deg, var(--brand-2), var(--brand));
        }

        .progress-thumb {
            position: absolute;
            top: 50%;
            left: 0%;
            width: 18px;
            height: 18px;
            border-radius: 999px;
            background: white;
            border: 3px solid var(--brand);
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.25);
            transform: translate(-50%, -50%);
            z-index: 2;
        }

        .meta-row {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }

        .chip {
            padding: 10px 12px;
            border-radius: 14px;
            background: rgba(255,255,255,0.75);
            border: 1px solid rgba(0,0,0,0.04);
            font-size: 13px;
            color: var(--text);
        }

        .chip span {
            color: var(--muted);
            margin-right: 6px;
        }

        .speed-row,
        .style-row {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .seg-btn {
            border: 0;
            border-radius: 14px;
            padding: 10px 14px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            background: #f3f4f6;
            color: #111827;
            transition: all 0.15s ease;
        }

        .seg-btn.active {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .seg-btn:hover {
            transform: translateY(-1px);
        }

        .section-label {
            font-size: 12px;
            font-weight: 700;
            color: var(--muted);
            margin: 0 0 8px;
            text-transform: uppercase;
            letter-spacing: .08em;
        }

        .marker-dot {
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: radial-gradient(circle at 35% 35%, #fff 0%, #fff 15%, #22c55e 18%, #16a34a 100%);
            box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.18);
        }

        @media (max-width: 640px) {
            .info-pill {
                min-width: 150px;
            }

            .title-wrap h1 {
                font-size: 16px;
            }

            .control-card {
                padding: 14px;
                border-radius: 22px;
            }
        }
        .control-card {
    width: min(760px, 100%);
    border-radius: 26px;
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    backdrop-filter: blur(16px);
    box-shadow: var(--shadow);
    padding: 12px;
    transition: opacity 0.35s ease, transform 0.35s ease, max-height 0.25s ease, padding 0.25s ease;
    pointer-events: auto;
    overflow: hidden;
}

.control-card.hidden {
    opacity: 0;
    transform: translateY(14px);
    pointer-events: none;
}

.control-card.compact {
    width: min(520px, calc(100% - 24px));
    padding: 10px 12px;
    border-radius: 18px;
}

.compact-bar {
    display: block;
}

.expanded-panel {
    display: none;
}

.control-card.expanded {
    width: min(760px, 100%);
    padding: 16px;
    border-radius: 26px;
}

.control-card.expanded .compact-bar {
    display: none;
}

.control-card.expanded .expanded-panel {
    display: block;
}

.compact-track {
    height: 6px;
}

.progress-track {
    position: relative;
    width: 100%;
    height: 8px;
    border-radius: 999px;
    background: rgba(15, 23, 42, 0.10);
    overflow: visible;
    cursor: pointer;
}

.progress-fill {
    position: absolute;
    top: 0;
    left: 0;
    height: 100%;
    width: 0%;
    border-radius: 999px;
    background: linear-gradient(90deg, var(--brand-2), var(--brand));
}

.progress-thumb {
    position: absolute;
    top: 50%;
    left: 0%;
    width: 18px;
    height: 18px;
    border-radius: 999px;
    background: white;
    border: 3px solid var(--brand);
    box-shadow: 0 4px 14px rgba(37, 99, 235, 0.25);
    transform: translate(-50%, -50%);
    z-index: 2;
}

.compact .progress-thumb {
    width: 14px;
    height: 14px;
    border-width: 2px;
}
.compact-bar {
    display: flex;
    align-items: center;
    gap: 10px;
}

.compact-expand-btn {
    width: 32px;
    height: 32px;
    flex: 0 0 32px;
    border: 0;
    border-radius: 999px;
    background: #eef2ff;
    color: #1d4ed8;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 13px;
}

.compact-expand-btn:hover {
    background: #dbeafe;
}
        .mapboxgl-ctrl-top-right{
            display:none;
        }    
</style>
</head>
<body>

<div id="map"></div>

<div class="top-bar">
    <div class="top-row">
        <?php if ($options !== 1): ?>
            <button class="back-btn" onclick="window.history.back(); return false;" aria-label="Go back">
                <i class="fa fa-chevron-left"></i>
            </button>
        <?php else: ?>
            <div></div>
        <?php endif; ?>

        <div class="info-pill">
            <div class="row-line">
                <span class="label">Distance</span>
                <strong><span id="distanceLabel">0.0</span> km</strong>
            </div>
            <div class="row-line">
                <span class="label">Elevation</span>
                <strong><span id="elevationLabel">0</span> m</strong>
            </div>
        </div>
    </div>
</div>

<div class="bottom-wrap">
    <div id="controlPanel" class="control-card compact">
        <div id="compactBar" class="compact-bar">
    <button id="expandPanelBtn" class="compact-expand-btn" type="button" aria-label="Open controls">
        <i class="fa-solid fa-chevron-up"></i>
    </button>

    <div id="progressTrack" class="progress-track compact-track">
        <div id="progressFill" class="progress-fill"></div>
        <div id="progressThumb" class="progress-thumb"></div>
    </div>
</div>
        <div id="expandedPanel" class="expanded-panel">
            <div class="control-head">
                <div class="title-wrap">
                    <h1>Your Activity Replay</h1>
                    <!--<p>Smoother playback, faster loading, cleaner controls</p>-->
                </div>

                <div style="display:flex; gap:8px;">
                    <button id="togglePanelBtn" class="icon-btn" aria-label="Collapse controls">
                        <i class="fa-solid fa-chevron-down"></i>
                    </button>
                    <button id="playPauseBtn" class="icon-btn" aria-label="Pause replay">
                        <i id="playPauseIcon" class="fa-solid fa-pause"></i>
                    </button>
                </div>
            </div>

            <div class="progress-wrap">
                <div id="progressTrackLarge" class="progress-track">
                    <div id="progressFillLarge" class="progress-fill"></div>
                    <div id="progressThumbLarge" class="progress-thumb"></div>
                </div>
            </div>

            <div class="meta-row">
                <div class="chip"><span>Progress</span><strong id="progressPercent">0%</strong></div>
                <div class="chip"><span>Waypoints</span><strong id="pointsLabel">0</strong></div>
                <div class="chip" style="display:none"><span>Mode</span><strong>3D Replay</strong></div>
            </div>

            <p class="section-label">Replay speed</p>
           
            <div class="speed-row" id="speedButtons">
    <button class="seg-btn" data-kmh="10" style="display:none">Snail</button>
    <button class="seg-btn" data-kmh="40">Slow</button>
    <button class="seg-btn active" data-kmh="120">Normal</button>
    <button class="seg-btn" data-kmh="400">Fast</button>
    <button class="seg-btn" data-kmh="1200" style="display:none">Very Fast</button>
</div>

            <div style="height: 12px;"></div>

            <p class="section-label">Map style</p>
            <div class="style-row" id="styleButtons">
                <button class="seg-btn active" data-style="mapbox://styles/mapbox/satellite-streets-v12">Satellite</button>
                <button class="seg-btn" data-style="mapbox://styles/mapbox/outdoors-v12">Terrain</button>
                <button class="seg-btn" data-style="mapbox://styles/mapbox/streets-v12">Streets</button>
            </div>
        </div>
    </div>
</div>
<script>
    
    
(() => {
    const rawRoute = <?php echo $routeJson; ?>;
    
    
    
    
    const mapboxToken = <?php echo json_encode($mapboxToken, JSON_UNESCAPED_SLASHES); ?>;

    if (!Array.isArray(rawRoute) || rawRoute.length < 2) {
        return;
    }

    mapboxgl.accessToken = mapboxToken;

 const els = {
    controlPanel: document.getElementById('controlPanel'),
    compactBar: document.getElementById('compactBar'),
    expandedPanel: document.getElementById('expandedPanel'),
    togglePanelBtn: document.getElementById('togglePanelBtn'),
    expandPanelBtn: document.getElementById('expandPanelBtn'),
     
    distanceLabel: document.getElementById('distanceLabel'),
    elevationLabel: document.getElementById('elevationLabel'),
    progressPercent: document.getElementById('progressPercent'),
    pointsLabel: document.getElementById('pointsLabel'),

    progressTrack: document.getElementById('progressTrack'),
    progressFill: document.getElementById('progressFill'),
    progressThumb: document.getElementById('progressThumb'),

    progressTrackLarge: document.getElementById('progressTrackLarge'),
    progressFillLarge: document.getElementById('progressFillLarge'),
    progressThumbLarge: document.getElementById('progressThumbLarge'),

    playPauseBtn: document.getElementById('playPauseBtn'),
    playPauseIcon: document.getElementById('playPauseIcon'),
    speedButtons: document.getElementById('speedButtons'),
    styleButtons: document.getElementById('styleButtons'),
};

    els.pointsLabel.textContent = rawRoute.length.toLocaleString();

    function haversineKm(a, b) {
        const toRad = deg => deg * Math.PI / 180;
        const R = 6371;

        const dLat = toRad(b[1] - a[1]);
        const dLng = toRad(b[0] - a[0]);

        const lat1 = toRad(a[1]);
        const lat2 = toRad(b[1]);

        const h =
            Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(lat1) * Math.cos(lat2) *
            Math.sin(dLng / 2) * Math.sin(dLng / 2);

        return 2 * R * Math.atan2(Math.sqrt(h), Math.sqrt(1 - h));
    }

    function bearingBetween(a, b) {
        const toRad = deg => deg * Math.PI / 180;
        const toDeg = rad => rad * 180 / Math.PI;

        const lng1 = toRad(a[0]);
        const lat1 = toRad(a[1]);
        const lng2 = toRad(b[0]);
        const lat2 = toRad(b[1]);

        const y = Math.sin(lng2 - lng1) * Math.cos(lat2);
        const x =
            Math.cos(lat1) * Math.sin(lat2) -
            Math.sin(lat1) * Math.cos(lat2) * Math.cos(lng2 - lng1);

        return (toDeg(Math.atan2(y, x)) + 360) % 360;
    }
    
    function getLookAheadPoint(progress, distanceKmAhead = 0.05) {
    const targetKm = totalKm * progress + distanceKmAhead;

    let low = 0;
    let high = cumulative.length - 1;

    while (low < high) {
        const mid = Math.floor((low + high) / 2);
        if (cumulative[mid] < targetKm) {
            low = mid + 1;
        } else {
            high = mid;
        }
    }

    return rawRoute[Math.min(low, rawRoute.length - 1)];
}


    function smoothBearing(prev, next, factor = 0.18) {
        const delta = ((next - prev + 540) % 360) - 180;
        return (prev + delta * factor + 360) % 360;
    }

    function lerp(a, b, t) {
        return a + (b - a) * t;
    }

    function getBounds(coords) {
        let minLng = coords[0][0];
        let maxLng = coords[0][0];
        let minLat = coords[0][1];
        let maxLat = coords[0][1];

        for (let i = 1; i < coords.length; i++) {
            const [lng, lat] = coords[i];
            if (lng < minLng) minLng = lng;
            if (lng > maxLng) maxLng = lng;
            if (lat < minLat) minLat = lat;
            if (lat > maxLat) maxLat = lat;
        }

        return [[minLng, minLat], [maxLng, maxLat]];
    }

    function computeCameraOffset(target, bearingDeg, distanceMeters) {
        const bearingRad = bearingDeg * Math.PI / 180;
        const latFactor = 1 / 111320;
        const lngFactor = 1 / (111320 * Math.cos(target.lat * Math.PI / 180));

        const dx = Math.sin(-bearingRad) * distanceMeters;
        const dy = Math.cos(-bearingRad) * distanceMeters;

        return {
            lng: target.lng + (dx * lngFactor),
            lat: target.lat - (dy * latFactor)
        };
    }

    // Build cumulative distance lookup once
    const cumulative = [0];
    let totalKm = 0;

    for (let i = 1; i < rawRoute.length; i++) {
        totalKm += haversineKm(rawRoute[i - 1], rawRoute[i]);
        cumulative.push(totalKm);
    }

    
    function getPointAtProgress(progress) {
        progress = Math.max(0, Math.min(1, progress));

        const targetKm = totalKm * progress;

        // Binary search
        let low = 0;
        let high = cumulative.length - 1;

        while (low < high) {
            const mid = Math.floor((low + high) / 2);
            if (cumulative[mid] < targetKm) {
                low = mid + 1;
            } else {
                high = mid;
            }
        }

        const i = Math.max(1, low);
        const prevKm = cumulative[i - 1];
        const nextKm = cumulative[i];
        const segmentKm = Math.max(nextKm - prevKm, 0.000001);
        const t = (targetKm - prevKm) / segmentKm;

        const a = rawRoute[i - 1];
        const b = rawRoute[i];

        return {
            coord: [
                lerp(a[0], b[0], t),
                lerp(a[1], b[1], t)
            ],
            segmentIndex: i,
            segmentT: t
        };
    }

    const initialBearing = bearingBetween(rawRoute[0], rawRoute[1]);

  const map = new mapboxgl.Map({
    container: 'map',
    style: 'mapbox://styles/mapbox/satellite-streets-v12',
    center: rawRoute[0],
    zoom: 13,
    pitch: 40,
    bearing: initialBearing,
    antialias: true,
    attributionControl: false
});

    map.addControl(new mapboxgl.NavigationControl({ visualizePitch: true }), 'top-right');

    const markerEl = document.createElement('div');
    markerEl.className = 'marker-dot';

    const marker = new mapboxgl.Marker({ element: markerEl })
        .setLngLat(rawRoute[0])
        .addTo(map);

    let currentStyle = 'mapbox://styles/mapbox/satellite-streets-v12';
   
    let replaySpeedKmh = 12;
    let playbackSeconds = 180;
    const minPlaybackSeconds = 12;
   const maxPlaybackSeconds = 800;
    let progress = 0;
    let paused = false;
    let dragging = false;
    let animationFrameId = null;
    let startTime = null;
    let pausedProgress = 0;
    let currentBearing = initialBearing;
    let lastPanelTimer = null;

    let panelExpanded = false;

   
    
function clamp(value, min, max) {
    return Math.max(min, Math.min(max, value));
}

function recalculatePlaybackSeconds() {
    const rawSeconds = (totalKm / replaySpeedKmh) * 3600;

 playbackSeconds = Math.max(rawSeconds, minPlaybackSeconds);
}
    
recalculatePlaybackSeconds();
    
function setPanelExpanded(expanded) {
    panelExpanded = expanded;
    els.controlPanel.classList.toggle('expanded', expanded);
    els.controlPanel.classList.toggle('compact', !expanded);
}
    
    
  function showPanelTemporarily() {
    clearTimeout(lastPanelTimer);
    els.controlPanel.classList.remove('hidden');

    lastPanelTimer = setTimeout(() => {
        if (!dragging && !paused) {
            setPanelExpanded(false);
        }
    }, 3500);
}

    function updateProgressUI(p) {
    const pct = Math.round(p * 100);

    els.progressFill.style.width = pct + '%';
    els.progressThumb.style.left = pct + '%';

    els.progressFillLarge.style.width = pct + '%';
    els.progressThumbLarge.style.left = pct + '%';

    els.progressPercent.textContent = pct + '%';
}
    function updateStats(currentCoord) {
        const walkedKm = totalKm * progress;
        els.distanceLabel.textContent = walkedKm.toFixed(1);

        const terrainElevation = map.queryTerrainElevation(
            { lng: currentCoord[0], lat: currentCoord[1] },
            { exaggerated: false }
        );

        els.elevationLabel.textContent = Number.isFinite(terrainElevation)
            ? Math.round(terrainElevation)
            : 0;
    }

    function fitRouteQuick() {
        map.fitBounds(getBounds(rawRoute), {
            padding: { top: 90, right: 40, bottom: 180, left: 40 },
            duration: 500
        });
    }

    function setPaused(nextPaused) {
        paused = nextPaused;
        els.playPauseIcon.className = paused ? 'fa-solid fa-play' : 'fa-solid fa-pause';

        if (!paused) {
            startTime = performance.now() - (pausedProgress * playbackSeconds * 1000);
            animationFrameId = requestAnimationFrame(animate);
        } else if (animationFrameId) {
            cancelAnimationFrame(animationFrameId);
            animationFrameId = null;
        }

        showPanelTemporarily();
    }

function setSpeed(kmh) {
    replaySpeedKmh = kmh;
    recalculatePlaybackSeconds();

    pausedProgress = progress;

    if (!paused) {
        startTime = performance.now() - (pausedProgress * playbackSeconds * 1000);
    }

    [...els.speedButtons.querySelectorAll('.seg-btn')].forEach(btn => {
        btn.classList.toggle('active', Number(btn.dataset.kmh) === kmh);
    });
}

    function applyRouteLayers() {
        if (map.getSource('mapbox-dem')) return;

       map.addSource('mapbox-dem', {
    type: 'raster-dem',
    url: 'mapbox://mapbox.mapbox-terrain-dem-v1',
    tileSize: 512,
    maxzoom: 13
});

        map.setTerrain({
            source: 'mapbox-dem',
            exaggeration: 1.2
        });

        map.setFog({
            range: [-0.5, 2],
            color: '#f8fafc',
            'high-color': '#dbeafe',
            'space-color': '#e0f2fe'
        });

        if (!map.getSource('route')) {
            map.addSource('route', {
                type: 'geojson',
                lineMetrics: true,
                data: {
                    type: 'FeatureCollection',
                    features: [
                        {
                            type: 'Feature',
                            properties: {},
                            geometry: {
                                type: 'LineString',
                                coordinates: rawRoute
                            }
                        }
                    ]
                }
            });
        }

        if (!map.getLayer('route-base')) {
            map.addLayer({
                id: 'route-base',
                type: 'line',
                source: 'route',
                paint: {
                    'line-color': 'rgba(255,255,255,0.45)',
                    'line-width': 8
                }
            });
        }

        if (!map.getLayer('route-active')) {
            map.addLayer({
                id: 'route-active',
                type: 'line',
                source: 'route',
                paint: {
                    'line-width': 5,
                    'line-gradient': [
                        'interpolate',
                        ['linear'],
                        ['line-progress'],
                        0, '#22c55e',
                        1, '#2563eb'
                    ]
                }
            });
        }
    }

function updateRouteGradient(p) {
    if (!map.getLayer('route-active')) return;

    const safeP = Math.max(0, Math.min(1, p));

    map.setPaintProperty('route-active', 'line-gradient', [
        'step',
        ['line-progress'],
        '#22c55e',
        safeP,
        '#2563eb'
    ]);
}

    
function followCamera(coord, segmentIndex) {
    const aheadPoint = getLookAheadPoint(progress, 0.07);
    const rawBearing = bearingBetween(coord, aheadPoint);

    currentBearing = smoothBearing(currentBearing, rawBearing, 0.038);

    const target = { lng: coord[0], lat: coord[1] };
    const routeScale = Math.max(1, Math.sqrt(totalKm));

    // In-between: higher than original, lower than birds-eye
    const followDistanceMeters = Math.min(360, Math.max(125, 125 + routeScale * 24));
    const cameraAltitude = Math.min(1500, Math.max(430, 430 + routeScale * 95));

    const cameraTarget = computeCameraOffset(target, currentBearing, followDistanceMeters);

    const camera = map.getFreeCameraOptions();
    camera.position = mapboxgl.MercatorCoordinate.fromLngLat(
        cameraTarget,
        cameraAltitude
    );
    camera.lookAtPoint(target);
    map.setFreeCameraOptions(camera);
}
    
function renderAtProgress(p, moveCamera = true) {
        progress = Math.max(0, Math.min(1, p));
        pausedProgress = progress;

        const point = getPointAtProgress(progress);
        const coord = point.coord;

        marker.setLngLat(coord);
        updateProgressUI(progress);
        updateStats(coord);
        updateRouteGradient(progress);

        if (moveCamera) {
            followCamera(coord, point.segmentIndex);
        }
    }

    function animate(ts) {
        if (paused || dragging) return;

        if (startTime === null) {
            startTime = ts - (pausedProgress * playbackSeconds * 1000);
        }

        const elapsed = ts - startTime;
        const nextProgress = elapsed / (playbackSeconds * 1000);

        if (nextProgress >= 1) {
            renderAtProgress(1, true);

            // restart smoothly after short pause
          setTimeout(() => {
    progress = 0;
    pausedProgress = 0;
    currentBearing = initialBearing;
    startTime = performance.now();

    renderAtProgress(0, true);

    if (animationFrameId) {
        cancelAnimationFrame(animationFrameId);
    }

    animationFrameId = requestAnimationFrame(animate);
    showPanelTemporarily();
}, 250);

            return;
        }

        renderAtProgress(nextProgress, true);
        animationFrameId = requestAnimationFrame(animate);
    }

  function getTrackPercentFromClientX(trackEl, clientX) {
    const rect = trackEl.getBoundingClientRect();
    const x = Math.max(0, Math.min(clientX - rect.left, rect.width));
    return rect.width ? (x / rect.width) : 0;
}

    function beginScrub() {
        dragging = true;
        if (animationFrameId) {
            cancelAnimationFrame(animationFrameId);
            animationFrameId = null;
        }
        fitRouteQuick();
        showPanelTemporarily();
    }

    function scrubToPercent(percent) {
        renderAtProgress(percent, false);
    }

    function endScrub() {
        dragging = false;
        const point = getPointAtProgress(progress);
      map.easeTo({
    center: point.coord,
    zoom: 13,
    bearing: currentBearing,
    pitch: 40,
    duration: 700
});

        if (!paused) {
            startTime = performance.now() - (pausedProgress * playbackSeconds * 1000);
            animationFrameId = requestAnimationFrame(animate);
        }

        showPanelTemporarily();
    }

    els.playPauseBtn.addEventListener('click', () => {
        setPaused(!paused);
    });

  els.speedButtons.addEventListener('click', (e) => {
    const btn = e.target.closest('.seg-btn');
    if (!btn) return;

    const kmh = Number(btn.dataset.kmh);
    if (!kmh) return;

    setSpeed(kmh);
});

    els.styleButtons.addEventListener('click', (e) => {
        const btn = e.target.closest('.seg-btn');
        if (!btn) return;

        const newStyle = btn.dataset.style;
        if (!newStyle || newStyle === currentStyle) return;

        currentStyle = newStyle;

        [...els.styleButtons.querySelectorAll('.seg-btn')].forEach(b => {
            b.classList.toggle('active', b === btn);
        });

        map.setStyle(newStyle);
    });

   function bindScrubEvents(trackEl) {
    trackEl.addEventListener('mousedown', (e) => {
        beginScrub();
        scrubToPercent(getTrackPercentFromClientX(trackEl, e.clientX));
    });

    trackEl.addEventListener('touchstart', (e) => {
        beginScrub();
        scrubToPercent(getTrackPercentFromClientX(trackEl, e.touches[0].clientX));
    }, { passive: true });

    trackEl.addEventListener('click', (e) => {
        const percent = getTrackPercentFromClientX(trackEl, e.clientX);
        renderAtProgress(percent, true);
        startTime = performance.now() - (pausedProgress * playbackSeconds * 1000);
        showPanelTemporarily();
    });
}

bindScrubEvents(els.progressTrack);
bindScrubEvents(els.progressTrackLarge);

window.addEventListener('mousemove', (e) => {
    if (!dragging) return;
    const activeTrack = panelExpanded ? els.progressTrackLarge : els.progressTrack;
    scrubToPercent(getTrackPercentFromClientX(activeTrack, e.clientX));
});

window.addEventListener('touchmove', (e) => {
    if (!dragging) return;
    const activeTrack = panelExpanded ? els.progressTrackLarge : els.progressTrack;
    scrubToPercent(getTrackPercentFromClientX(activeTrack, e.touches[0].clientX));
}, { passive: true });

window.addEventListener('mouseup', () => {
    if (!dragging) return;
    endScrub();
});

window.addEventListener('touchend', () => {
    if (!dragging) return;
    endScrub();
});
    
els.compactBar.addEventListener('click', (e) => {
    // Ignore clicks on the scrub bar itself
    if (e.target.closest('#progressTrack')) return;

    setPanelExpanded(true);
    showPanelTemporarily();
});

if (els.expandPanelBtn) {
    els.expandPanelBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        setPanelExpanded(true);
        showPanelTemporarily();
    });
}

if (els.togglePanelBtn) {
    els.togglePanelBtn.addEventListener('click', () => {
        setPanelExpanded(false);
        showPanelTemporarily();
    });
}    

    // Show controls on interaction
  map.on('click', () => {
    setPanelExpanded(false);
    showPanelTemporarily();
});

map.on('dragstart', showPanelTemporarily);
map.on('zoomstart', showPanelTemporarily);

map.on('style.load', () => {
    applyRouteLayers();
    updateRouteGradient(progress);
});

map.on('load', () => {
    applyRouteLayers();

    const bounds = getBounds(rawRoute);
    map.fitBounds(bounds, {
        padding: { top: 90, right: 40, bottom: 180, left: 40 },
        duration: 0
    });

    setPanelExpanded(false);

    marker.setLngLat(rawRoute[0]);
    progress = 0;
    pausedProgress = 0;
    currentBearing = initialBearing;

    renderAtProgress(0, true);
    updateRouteGradient(0);
    updateProgressUI(0);
    updateStats(rawRoute[0]);

    setTimeout(() => {
        startTime = performance.now();
        animationFrameId = requestAnimationFrame(animate);
        showPanelTemporarily();
    }, 150);
});
    // default active speed
   setSpeed(120);
})();
</script>

<script src="assets/js/jquery.js"></script>
<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/settings.js"></script>
<script src="assets/js/custom.js"></script>
</body>
</html>
