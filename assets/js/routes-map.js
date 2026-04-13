function openRouteFromMap(id) {
  openSheet(`home-route.php?ID=${encodeURIComponent(id)}&v=${Date.now()}`);
}


/* ========= CONFIG ========= */
const MAPBOX_TOKEN = "pk.eyJ1IjoiZHVvZHQiLCJhIjoiY2xnejBpamxxMGV6cDNscXhwZm9tYjVoZyJ9.sdvFK95_ptD097uyHcGCfw";

const API_GEOJSON = "./routes_fetch/fetch_routes_geojson.php";
const API_NEAREST = "./routes_fetch/fetch_nearest_route.php";
const API_TRACK   = "./routes_fetch/fetch_route_track.php"; // returns [[lng,lat],...]

const DEFAULT_CENTER = [-1.75, 53.80];


/* ========= STATE ========= */
let map;
let lastFetchKey = "";
let fetchTimer = null;

const state = {
  q: "",
  difficulty: "",
  routeType: "",
  minRating: "",
  lengthMin: "",
  lengthMax: "",
  radiusMi: 30,
  activities: "",
  attractions: "",
  suitability: "",
  wainwright: "",  
  userLat: null,
  userLng: null,
  centerLat: null,
  centerLng: null,
  recommendedIds: new Set(),
  selectedId: null,
  lastItemsById: new Map()
};



let lastGeojson = null;

const SNAP_SMALL = 0.16;
const FULL_PADDING = 175;

/* ========= UI ========= */
const el = {
  totalCount: document.getElementById("totalCount"),
  sheetContent: document.getElementById("sheetContent"),
  bottomSheet: document.getElementById("bottomSheet"),
  sheetHandle: document.getElementById("sheetHandle"),
  sheetFullBtn: document.getElementById("sheetFullBtn"),

  searchInput: document.getElementById("searchInput"),
  searchClear: document.getElementById("searchClear"),
  planNewBtn: document.getElementById("planNewBtn"),

  radiusChip: document.getElementById("radiusChip"),
  radiusChipText: document.getElementById("radiusChipText"),
  filtersChip: document.getElementById("filtersChip"),

  routePreview: document.getElementById("routePreview"),

  filtersModal: document.getElementById("filtersModal"),
  filtersBackdrop: document.getElementById("filtersBackdrop"),
  filtersClose: document.getElementById("filtersClose"),
  filtersClear: document.getElementById("filtersClear"),
  filtersApply: document.getElementById("filtersApply"),

  difficultySeg: document.getElementById("difficultySeg"),
  routeTypeSelect: document.getElementById("routeTypeSelect"),
  minRatingSelect: document.getElementById("minRatingSelect"),
  lengthMin: document.getElementById("lengthMin"),
  lengthMax: document.getElementById("lengthMax"),
  radiusSlider: document.getElementById("radiusSlider"),
  radiusValue: document.getElementById("radiusValue"),
};

function escapeHtml(s) {
  return String(s ?? "")
    .replaceAll("&","&amp;")
    .replaceAll("<","&lt;")
    .replaceAll(">","&gt;")
    .replaceAll('"',"&quot;")
    .replaceAll("'","&#039;");
}

function debounceFetch(ms = 250) {
  clearTimeout(fetchTimer);
  fetchTimer = setTimeout(fetchRoutesForViewport, ms);
}

function formatCount(n) {
  const num = Number(n) || 0;
  if (num >= 1000) return `${Math.floor(num/1000)}k+`;
  if (num >= 100) return `${Math.floor(num/10)*10}+`;
  return String(num);
}

function openFilters() {
  el.filtersModal.classList.add("show");
  el.filtersModal.setAttribute("aria-hidden", "false");
  appNav("hideTabBar");
}

function closeFilters() {
  el.filtersModal.classList.remove("show");
  el.filtersModal.setAttribute("aria-hidden", "true");
  appNav("showTabBar");
}

function setDifficulty(value) {
  state.difficulty = value;
  [...el.difficultySeg.querySelectorAll(".seg")].forEach(btn => {
    btn.classList.toggle("on", btn.dataset.value === value);
  });
}

function getBoundsParams() {
  const b = map.getBounds();
  return {
    minLng: b.getWest(),
    minLat: b.getSouth(),
    maxLng: b.getEast(),
    maxLat: b.getNorth(),
  };
}

async function loadRecommendedIds() {
  // needs userLat/userLng to be meaningful
  if (state.userLat == null || state.userLng == null) return;

  try {
    const res = await fetch(window.location.origin + "/staging/api/recommendation-engine.php", {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: new URLSearchParams({ lat: state.userLat, lng: state.userLng }).toString()
    });

    if (!res.ok) return;

    const data = await res.json();
    const ids = (data?.routes || []).map(r => String(r.id));

    state.recommendedIds = new Set(ids);

    // re-render cards so badges appear
    renderCards([...state.lastItemsById.values()]);
  } catch (e) {
    console.warn("loadRecommendedIds failed", e);
  }
}
                 

function buildQueryParams() {
  const b = getBoundsParams();
  const params = new URLSearchParams();

  params.set("minLat", b.minLat);
  params.set("maxLat", b.maxLat);
  params.set("minLng", b.minLng);
  params.set("maxLng", b.maxLng);

const center = map.getCenter();
params.set("centerLat", center.lat);
params.set("centerLng", center.lng);


  if (state.q) params.set("q", state.q);
  if (state.difficulty !== "") params.set("difficulty", state.difficulty);
    if (state.activities) params.set("activities", state.activities);
if (state.attractions) params.set("attractions", state.attractions);
if (state.suitability) params.set("suitability", state.suitability);
  if (state.routeType !== "") params.set("routeType", state.routeType);
  if (state.minRating !== "") params.set("minRating", state.minRating);
  if (state.lengthMin !== "") params.set("lengthMin", state.lengthMin);
  if (state.lengthMax !== "") params.set("lengthMax", state.lengthMax);
    if (state.suitability) params.set("suitability", state.suitability);
if (state.wainwright) params.set("wainwright", state.wainwright);


 if (state.radiusMi) {
  params.set("radiusMi", String(state.radiusMi));
}


  params.set("_", String(Date.now()));
  return params;
}

function makeFetchKey() {
  if (!map || !map.loaded()) return "invalid";

  const b = map.getBounds();
  const center = map.getCenter();

  return [
    b.getWest().toFixed(4),
    b.getSouth().toFixed(4),
    b.getEast().toFixed(4),
    b.getNorth().toFixed(4),

    center.lng.toFixed(4),
    center.lat.toFixed(4),

    state.q || "",
    state.wainwright || "",
    state.difficulty || "",
    state.routeType || "",
    state.minRating || "",
    state.lengthMin || "",
    state.lengthMax || "",
    state.activities || "",
    state.attractions || "",
    state.suitability || "",
    String(state.radiusMi || "")
  ].join("|");
}



/* ========= ROUTE PREVIEW + TRACK ========= */
function hideRoutePreview() {
  el.routePreview.style.display = "none";
  el.routePreview.setAttribute("aria-hidden", "true");
    updateFloatingButtonsPosition();
}

function getDefaultImg(r) {
  const img = String(r?.preview_image || "").trim();

  if (img && img !== "" && img !== "null") {
    return img;
  }

  return "https://app.local-tourist.co.uk/new/images/awaitingheader10.png";
}

let previewRoutes = [];
let previewIndex = 0;
                     
function showRoutePreview(route) {
  if (!route) return;

  const isRec = state.recommendedIds.has(String(route.id));              
                 
  const img = getDefaultImg(route);
  const title = escapeHtml(route.name || "Unnamed route");

  const diff = escapeHtml(route.difficulty || "Route");
  const dist = route.distance ? `${escapeHtml(route.distance)} mi` : "";
  const region = route.region ? escapeHtml(route.region) : "";

const elevRaw = route.google_elevation_gain ?? route.elevation_gain ?? route.elevation ?? "";
const elevNum = elevRaw !== "" ? Number(elevRaw) : NaN;
const elev = Number.isFinite(elevNum) ? `${Math.round(elevNum)} m` : "";

  const pills = [
    `<span class="preview-pill">
       <i class="fa-solid fa-person-hiking"></i> ${diff}
     </span>`,

    dist ? `
      <span class="preview-pill">
        <i class="fa-solid fa-route"></i> ${dist}
      </span>` : "",

  ].filter(Boolean).join("");

  // 👇 Now inject HTML (after pills exists)
  el.routePreview.innerHTML = `
  <div class="preview-wrapper">

${previewRoutes.length > 1 ? `
  <div class="preview-badge">
    ${previewIndex + 1} of ${previewRoutes.length}
  </div>
` : ""}


    <div class="preview-card" data-id="${escapeHtml(route.id)}">
${isRec ? `<div class="rec-badge" style="top:10px;left:10px;font-size:12px;margin-left:-3px">Recommended</div>` : ""}
      <div class="preview-img" style="background-image:url('${escapeHtml(img)}')"></div>
      <div class="preview-body">
        <div class="preview-title">${title}</div>
        <div class="preview-meta">${pills}</div>
      </div>

      <div class="preview-close">
        <i class="fa-solid fa-xmark"></i>
      </div>
     </div>
  </div>
  `;

  el.routePreview.style.display = "block";
  updatePreviewBottom();
updateFloatingButtonsPosition();

  // ✅ Close button
  const closeBtn = el.routePreview.querySelector(".preview-close");
  closeBtn.addEventListener("click", (e) => {
    e.stopPropagation();

    state.selectedId = null;

    if (map.getSource("selected")) {
      map.getSource("selected").setData({
        type: "FeatureCollection",
        features: []
      });
    }

    if (map.getLayer("routeTrackLine")) map.removeLayer("routeTrackLine");
    if (map.getSource("routeTrack")) map.removeSource("routeTrack");

    hideRoutePreview();

// 👇 Zoom back to standard view
  map.flyTo({
    zoom: 9,          // your default zoom
    speed: 1.2
  });

  });

  // ✅ Tap card opens route
  const card = el.routePreview.querySelector(".preview-card");

let startX = 0;

card.addEventListener("touchstart", (e) => {
  startX = e.touches[0].clientX;
});

card.addEventListener("touchend", (e) => {
  const endX = e.changedTouches[0].clientX;
  const diff = endX - startX;

 if (Math.abs(diff) > 50) {

  if (diff < 0) {
    previewIndex++;
  } else {
    previewIndex--;
  }

  if (previewIndex < 0) previewIndex = previewRoutes.length - 1;
  if (previewIndex >= previewRoutes.length) previewIndex = 0;

  showRoutePreview(previewRoutes[previewIndex]);

const newRoute = previewRoutes[previewIndex];

// 1️⃣ Move selected dot
const feature = lastGeojson.features.find(f =>
  String(f.properties.id) === String(newRoute.id)
);

if (feature) {
  setSelectedOnMap(feature);

  map.flyTo({
    center: feature.geometry.coordinates,
    speed: 1.2
  });
}

// 2️⃣ Redraw route line
drawRouteTrack(newRoute.id);


}

});


  card.addEventListener("click", () => {
    openRouteFromMap(route.id);
  });
}


async function drawRouteTrack(routeId) {
  if (!map) return;

  if (map.getLayer("routeTrackLine")) map.removeLayer("routeTrackLine");
  if (map.getSource("routeTrack")) map.removeSource("routeTrack");

  try {
    const res = await fetch(
      `${API_TRACK}?id=${encodeURIComponent(routeId)}&_=` + Date.now(),
      { headers: { Accept: "application/json" } }
    );

    if (!res.ok) return;

    const coords = await res.json();
    if (!Array.isArray(coords) || coords.length < 2) return;

    map.addSource("routeTrack", {
      type: "geojson",
      data: {
        type: "Feature",
        geometry: {
          type: "LineString",
          coordinates: coords
        }
      }
    });

    map.addLayer({
      id: "routeTrackLine",
      type: "line",
      source: "routeTrack",
      layout: {
        "line-cap": "round",
        "line-join": "round"
      },
      paint: {
        "line-width": 5,
        "line-color": "#EC5E1E"
      }
    });

    // 🔥 FIT MAP TO FULL ROUTE
    const bounds = new mapboxgl.LngLatBounds();
    coords.forEach(coord => bounds.extend(coord));

    const sheetHeight = el.bottomSheet.getBoundingClientRect().height;

    map.fitBounds(bounds, {
      padding: {
        top: 80,
        left: 50,
        right: 50,
        bottom: sheetHeight + 80
      },
      duration: 800
    });

  } catch (e) {
    console.error("Route track error:", e);
  }
}



function setSelectedOnMap(feature) {
  if (!feature) return;
  state.selectedId = String(feature.properties?.id ?? "");

  // Update selected source
  const sel = {
    type: "FeatureCollection",
    features: [feature]
  };
  const src = map.getSource("selected");
  if (src) src.setData(sel);
}

/* ========= LIST ========= */
function lastGeojsonFeatureById(id) {
  if (!lastGeojson || !lastGeojson.features) return null;
  return lastGeojson.features.find(f => String(f.properties?.id) === String(id));
}

function renderCards(items) {
  el.sheetContent.innerHTML = "";

  if (!Array.isArray(items) || items.length === 0) {
    el.sheetContent.innerHTML = `
      <div style="padding:16px;color:rgba(0,0,0,.6);text-align:center;">
        No routes found in map area.
      </div>
    `;
    return;
  }

  // map for quick selection
  state.lastItemsById = new Map();
  items.forEach(r => state.lastItemsById.set(String(r.id), r));

 el.sheetContent.innerHTML = items.map(r => {
  const img = getDefaultImg(r);
  const distance = r.distance ? parseFloat(r.distance).toFixed(1) : "0.0";
  const difficulty = r.difficulty || "Moderate";
  const elevation = r.google_elevation_gain || "0";
  const routeType = r.routeType || "Out and Back";

  const isRec = state.recommendedIds.has(String(r.id));

  return `
  <article class="route-card route-card--nearby nearby-card" data-id="${escapeHtml(r.id)}">

    <div class="route-card-image-wrap">
      <div class="route-card-image" style="background-image:url('${escapeHtml(img)}');"></div>

      ${isRec ? `
        <div class="rec-badge">
          <i class="fa fa-wand-sparkles"></i> Recommended for you
        </div>
      ` : ``}
    </div>

    <div class="route-card-content">
      <div class="route-card-title">${escapeHtml(r.name)}</div>

      <div class="route-card-date">
        ${escapeHtml(r.region || "")}
      </div>

      <div class="route-card-stats">
        <div class="route-card-stat">
          <div class="label">Difficulty</div>
          <div class="value">${escapeHtml(difficulty)}</div>
        </div>

        <div class="route-card-stat">
          <div class="label">Distance</div>
          <div class="value">${distance} km</div>
        </div>

        <div class="route-card-stat">
          <div class="label">Elevation Gain</div>
          <div class="value">${escapeHtml(elevation)}m</div>
        </div>
      </div>
    </div>

  </article>
`;
}).join("");

el.sheetContent.querySelectorAll(".route-card").forEach(card => {
  card.addEventListener("click", () => {
    const id = card.dataset.id;
    if (!id) return;

    openRouteFromMap(id); // 👈 uses your sheet logic
  });
});
}


 
/* ========= FETCH ========= */
async function fetchRoutesForViewport() {
  if (!map || !map.loaded()) return;

  const key = makeFetchKey();
  if (key === "invalid") return;
  if (key === lastFetchKey) return;
  lastFetchKey = key;




  const params = buildQueryParams();

  try {
    const res = await fetch(`${API_GEOJSON}?${params.toString()}`, { headers: { Accept: "application/json" } });
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    const data = await res.json();

    const geojson = data.geojson || { type: "FeatureCollection", features: [] };
    const total = data.total ?? 0;
    const items = data.items || [];

    lastGeojson = geojson;

    el.totalCount.textContent = formatCount(total);
    renderCards(items);

    const src = map.getSource("routes");
    if (src) src.setData(geojson);

    // Clear selection if it no longer exists
    if (state.selectedId) {
      const still = geojson.features?.some(f => String(f.properties?.id) === String(state.selectedId));
      if (!still) {
        state.selectedId = null;
        hideRoutePreview();
        if (map.getSource("selected")) map.getSource("selected").setData({type:"FeatureCollection",features:[]});
        if (map.getLayer("routeTrackLine")) map.removeLayer("routeTrackLine");
        if (map.getSource("routeTrack")) map.removeSource("routeTrack");
      }
    }

  } catch (err) {
    console.error("❌ fetchRoutesForViewport failed:", err);
  }
}



function updateFloatingButtonsPosition() {
  const mapStyleBtn = document.getElementById("mapStyleBtn");
  const locateBtn   = document.getElementById("locateBtn");

  if (!mapStyleBtn || !locateBtn) return;

  const isCardOpen = el.routePreview.style.display === "block";

  if (isCardOpen) {
    // Move buttons UP above preview card
    mapStyleBtn.style.bottom = "360px";
    locateBtn.style.bottom   = "300px";
  } else {
    // Move buttons back DOWN to normal position
    mapStyleBtn.style.bottom = "240px";
    locateBtn.style.bottom   = "180px";
  }
}


function attachMapClickHandlers() {

  map.on("click", "unclustered", async (e) => {

    const f = e.features && e.features[0];
    if (!f) return;

    const id = String(f.properties?.id ?? "");
    setSelectedOnMap(f);

    const sheetHeight = el.bottomSheet.getBoundingClientRect().height;
    const verticalOffset = sheetHeight - 280;

    map.flyTo({
      center: f.geometry.coordinates,
      zoom: Math.max(map.getZoom(), 12),
      speed: 1.2,
      offset: [0, verticalOffset]
    });

    const clickedCoords = f.geometry.coordinates;

    const MAX_DISTANCE_MI = 0.7;

    function distanceInMiles(coord1, coord2) {
      const R = 3958.8;
      const dLat = (coord2[1] - coord1[1]) * Math.PI / 180;
      const dLon = (coord2[0] - coord1[0]) * Math.PI / 180;
      const lat1 = coord1[1] * Math.PI / 180;
      const lat2 = coord2[1] * Math.PI / 180;

      const a =
        Math.sin(dLat/2)**2 +
        Math.sin(dLon/2)**2 *
        Math.cos(lat1) * Math.cos(lat2);

      const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));

      return R * c;
    }

    previewRoutes = lastGeojson.features
      .filter(feat => {
        const dist = distanceInMiles(clickedCoords, feat.geometry.coordinates);
        return dist <= MAX_DISTANCE_MI;
      })
      .map(feat =>
        state.lastItemsById.get(String(feat.properties.id)) || feat.properties
      );

    previewRoutes.sort((a, b) => {
      if (String(a.id) === id) return -1;
      if (String(b.id) === id) return 1;
      return 0;
    });

    previewIndex = 0;

    showRoutePreview(previewRoutes[previewIndex]);
    await drawRouteTrack(id);
    updatePreviewBottom();
  });

}


/* ========= MAP ========= */
function initMap(centerLngLat) {
  mapboxgl.accessToken = MAPBOX_TOKEN;

  map = new mapboxgl.Map({
    container: "map",
    // Light map for all-white UI
   style: "mapbox://styles/mapbox/outdoors-v12",
    center: centerLngLat,
    zoom: 9
  });

  map.on("load", () => {
    // clustered routes source
    map.addSource("routes", {
  type: "geojson",
  data: { type: "FeatureCollection", features: [] },
  cluster: false
});

    // selected route source (single point)
    map.addSource("selected", {
      type: "geojson",
      data: { type: "FeatureCollection", features: [] }
    });


// 👤 User location source
map.addSource("user-location", {
  type: "geojson",
  data: {
    type: "FeatureCollection",
    features: []
  }
});


    map.addLayer({
      id: "clusters",
      type: "circle",
      source: "routes",
      filter: ["has", "point_count"],
      paint: {
        "circle-radius": 18,
        "circle-color": "#F6C000",
        "circle-stroke-width": 2,
        "circle-stroke-color": "#ffffff"
      }
    });

    map.addLayer({
      id: "cluster-count",
      type: "symbol",
      source: "routes",
      filter: ["has", "point_count"],
      layout: { "text-field": "{point_count_abbreviated}", "text-size": 12 },
      paint: { "text-color": "#111" }
    });

    map.addLayer({
      id: "unclustered",
      type: "circle",
      source: "routes",
      filter: ["!", ["has", "point_count"]],
      paint: {
        "circle-radius": 7,
        "circle-color": "#EC5E1E",
        "circle-stroke-width": 3,
        "circle-stroke-color": "#ffffff"
      }
    });

    // selected marker overlay
    map.addLayer({
      id: "selected-dot",
      type: "circle",
      source: "selected",
      paint: {
        "circle-radius": 10,
        "circle-color": "#111",
        "circle-stroke-width": 4,
        "circle-stroke-color": "#ffffff"
      }
    });

map.addLayer({
  id: "user-location-dot",
  type: "circle",
  source: "user-location",
  paint: {
    "circle-radius": 8,
    "circle-color": "#2A7FFF",
    "circle-stroke-width": 3,
    "circle-stroke-color": "#ffffff"
  }
});

attachMapClickHandlers();


    map.on("click", "clusters", (e) => {
      const features = map.queryRenderedFeatures(e.point, { layers: ["clusters"] });
      if (!features.length) return;
      const clusterId = features[0].properties.cluster_id;
      map.getSource("routes").getClusterExpansionZoom(clusterId, (err, zoom) => {
        if (err) return;
        map.easeTo({ center: features[0].geometry.coordinates, zoom });
      });
    });

    map.on("click", "unclustered", async (e) => {
      const f = e.features && e.features[0];
      if (!f) return;

      const props = f.properties || {};
      const id = String(props.id ?? "");
      setSelectedOnMap(f);

      const sheetHeight = el.bottomSheet.getBoundingClientRect().height;

// Lift it much higher
const verticalOffset = sheetHeight - 280;


map.flyTo({
  center: f.geometry.coordinates,
  speed: 1.2,
  offset: [0, verticalOffset]
});


      // prefer full route object from list if present (includes region)
      const clickedCoords = f.geometry.coordinates;

// max distance in miles (change this)
const MAX_DISTANCE_MI = 0.7; // 👈 adjust

function distanceInMiles(coord1, coord2) {
  const R = 3958.8; // Earth radius in miles
  const dLat = (coord2[1] - coord1[1]) * Math.PI / 180;
  const dLon = (coord2[0] - coord1[0]) * Math.PI / 180;

  const lat1 = coord1[1] * Math.PI / 180;
  const lat2 = coord2[1] * Math.PI / 180;

  const a =
    Math.sin(dLat/2) * Math.sin(dLat/2) +
    Math.sin(dLon/2) * Math.sin(dLon/2) *
    Math.cos(lat1) * Math.cos(lat2);

  const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));

  return R * c;
}

previewRoutes = lastGeojson.features
  .filter(feat => {
    const dist = distanceInMiles(clickedCoords, feat.geometry.coordinates);
    return dist <= MAX_DISTANCE_MI;
  })
  .map(feat =>
    state.lastItemsById.get(String(feat.properties.id)) || feat.properties
  );

// Move tapped route to front
previewRoutes.sort((a, b) => {
  if (String(a.id) === id) return -1;
  if (String(b.id) === id) return 1;
  return 0;
});

previewIndex = 0;


if (previewIndex === -1) {
  previewIndex = 0;
}

showRoutePreview(previewRoutes[previewIndex]);


      await drawRouteTrack(id);

      // if sheet is very tall, keep preview visible
      updatePreviewBottom();
    });

    // Tap on blank map hides preview (but keeps selection)
    map.on("click", (e) => {
      const feats = map.queryRenderedFeatures(e.point, { layers: ["unclustered", "clusters"] });
      if (feats.length) return;
    //  hideRoutePreview();
    });


// 👤 Show user location if we have it
if (state.userLat != null && state.userLng != null) {
  const userSource = map.getSource("user-location");

  if (userSource) {
    userSource.setData({
      type: "FeatureCollection",
      features: [{
        type: "Feature",
        geometry: {
          type: "Point",
          coordinates: [state.userLng, state.userLat]
        }
      }]
    });
  }
}


    map.once("idle", () => fetchRoutesForViewport());
  map.on("idle", () => {
  debounceFetch(200);
});
  });
}
 
/* ========= SEARCH (REAL) ========= */
async function geocodePlace(query) {
  const url = `https://api.mapbox.com/geocoding/v5/mapbox.places/${encodeURIComponent(query)}.json?access_token=${MAPBOX_TOKEN}&limit=1&country=gb`;
  const res = await fetch(url);
  if (!res.ok) return null;
  const data = await res.json();
  const f = data?.features?.[0];
  if (!f?.center) return null;
  return { lng: f.center[0], lat: f.center[1] };
}

/* ========= BOTTOM SHEET DRAG + SNAPS ========= */


function setSheetSnap(mode) {

  el.bottomSheet.dataset.snap = mode;

  if (mode === "full") {

    el.bottomSheet.style.top = "0";
    el.bottomSheet.style.bottom = "0";
    el.bottomSheet.style.height = "100dvh";
    el.bottomSheet.style.borderRadius = "0";

    // ✅ use constant instead of hardcoded value
    el.bottomSheet.style.paddingTop = FULL_PADDING + "px";

    el.sheetHandle.style.visibility = "hidden";

  } else {

    el.bottomSheet.style.top = "auto";
    el.bottomSheet.style.bottom = "0";
    el.bottomSheet.style.height =
      Math.round(window.innerHeight * SNAP_SMALL) + "px";

    el.bottomSheet.style.borderRadius = "26px 26px 0 0";

    // ✅ small mode = zero padding
    el.bottomSheet.style.paddingTop = "0px";

    el.sheetHandle.style.visibility = "visible";
  }

  updatePreviewBottom();

  const mapToggleBtn = document.getElementById("mapToggleBtn");

  if (mapToggleBtn) {
    if (mode === "full") {
      mapToggleBtn.classList.add("show");
    } else {
      mapToggleBtn.classList.remove("show");
    }
  }
}





function updatePreviewBottom() {
  const sheetH = el.bottomSheet.getBoundingClientRect().height;
  el.routePreview.style.bottom = (sheetH + 16) + "px";
}

function enableSheetDrag() {
  const sheet = el.bottomSheet;
  const handle = el.sheetHandle;

  let startY = 0;
  let startH = 0;
  let dragging = false;

const onMove = (clientY) => {
  const dy = startY - clientY;
  const newH = Math.max(120, Math.min(window.innerHeight, startH + dy));

  sheet.style.height = newH + "px";

  // ---- INTERPOLATED PADDING ----
  const smallHeight = window.innerHeight * SNAP_SMALL;
  const maxHeight = window.innerHeight;

  const progress = Math.min(
    1,
    Math.max(0, (newH - smallHeight) / (maxHeight - smallHeight))
  );

  const dynamicPadding = FULL_PADDING * progress;
  sheet.style.paddingTop = dynamicPadding + "px";

  updatePreviewBottom();
};


const onEnd = () => {
  if (!dragging) return;
  dragging = false;

    sheet.style.transition = "";
    
  const mode = sheet.dataset.snap || "small";

if (mode === "small") {
  // ALWAYS promote to full when dragging from small
  setSheetSnap("full");
} else {
  // In full mode you can still allow snap down
  setSheetSnap("small");
}


  document.body.style.userSelect = "";
};



const start = (clientY) => {
  dragging = true;
  startY = clientY;
  startH = sheet.getBoundingClientRect().height;
  sheet.style.transition = "none";
  document.body.style.userSelect = "none";

  window.addEventListener("touchmove", touchMove, { passive: false });
  window.addEventListener("touchend", touchEnd);
};


  // Touch
sheet.addEventListener("touchstart", (e) => {

  const mode = sheet.dataset.snap || "small";
  const rect = sheet.getBoundingClientRect();
  const touchY = e.touches[0].clientY;

  // Only allow drag from top 100px in small mode
  if (mode === "small") {
    if (touchY <= rect.top + 100) {
      start(touchY);
    }
  }

  // In full mode allow drag ONLY from handle
  if (mode === "full" && e.target.closest("#sheetHandle")) {
    start(touchY);
  }

}, { passive: false });



    

  const touchMove = (e) => {
  if (!dragging) return;

  e.preventDefault(); // only prevent scroll while dragging
  onMove(e.touches[0].clientY);
};
    
const touchEnd = () => {
  window.removeEventListener("touchmove", touchMove);
  window.removeEventListener("touchend", touchEnd);
  onEnd();
};


  // Mouse (desktop)
  handle.addEventListener("mousedown", (e) => {
    start(e.clientY);
  });

  window.addEventListener("mousemove", (e) => {
    if (!dragging) return;
    onMove(e.clientY);
  });

  window.addEventListener("mouseup", onEnd);

  // full screen toggle
el.sheetFullBtn.addEventListener("click", () => {
 const cur = el.bottomSheet.dataset.snap || "small";

  if (cur === "full") {

    // Clear search input
    const sheetSearchInput = document.getElementById("sheetSearchInput");
    if (sheetSearchInput) sheetSearchInput.value = "";

    // Show search icon again
    const sheetSearchIcon = document.getElementById("sheetSearchIcon");
    const sheetSearchBack = document.getElementById("sheetSearchBack");
    if (sheetSearchIcon) sheetSearchIcon.style.display = "flex";
    if (sheetSearchBack) sheetSearchBack.style.display = "none";

    // 🔥 BRING BACK COUNT
    
    if (sheetCount) sheetCount.style.display = "block";

    // Force cards to re-render
    state.q = "";
    lastFetchKey = "";
    fetchRoutesForViewport();

   setSheetSnap("small");

  } else {
    setSheetSnap("full");
  }
});




  window.addEventListener("resize", () => {
    const cur = sheet.dataset.snap || "mid";
    setSheetSnap(cur);
  });
}

/* ========= BOOT ========= */
async function centerMapOnUserOrNearest() {
  const geo = await new Promise(resolve => {
    if (!navigator.geolocation) return resolve(null);
    navigator.geolocation.getCurrentPosition(
      pos => resolve({ lat: pos.coords.latitude, lng: pos.coords.longitude }),
      () => resolve(null),
      { enableHighAccuracy: true, timeout: 5500, maximumAge: 30000 }
    );
  });

  if (geo) {
    state.userLat = geo.lat;
    state.userLng = geo.lng;
      
      if (map && map.getSource("user-location")) {
  map.getSource("user-location").setData({
    type: "FeatureCollection",
    features: [{
      type: "Feature",
      geometry: {
        type: "Point",
        coordinates: [geo.lng, geo.lat]
      }
    }]
  });
}

      
    return [geo.lng, geo.lat];
  }

  try {
    const res = await fetch(API_NEAREST, { headers: { "Accept":"application/json" } });
    if (res.ok) {
      const data = await res.json();
      if (data && data.lng != null && data.lat != null) return [Number(data.lng), Number(data.lat)];
    }
  } catch (e) {}

  return [-1.75, 53.80];
}

function wireUI() {
    
    
const sheetCount = document.querySelector(".sheet-count");
const totalCountEl = document.getElementById("totalCount");
    
const mapStyleBtn = document.getElementById("mapStyleBtn");

let currentStyle = "outdoors";

if (mapStyleBtn) {
  mapStyleBtn.addEventListener("click", () => {

    if (currentStyle === "outdoors") {
      map.setStyle("mapbox://styles/mapbox/satellite-streets-v12");
      currentStyle = "satellite";
    } else {
      map.setStyle("mapbox://styles/mapbox/outdoors-v12");
      currentStyle = "outdoors";
    }

    // 👇 THIS IS THE IMPORTANT BIT
    map.once("style.load", () => {
      reAddMapLayers();
    });

  });
}


    
    const moreBtn = document.getElementById("moreBtn");
const moreModal = document.getElementById("moreModal");
const moreBackdrop = document.getElementById("moreBackdrop");
const moreClose = document.getElementById("moreClose");
const morePlanNew = document.getElementById("morePlanNew");

if (moreBtn) {
  moreBtn.addEventListener("click", () => {
    moreModal.classList.add("show");
    moreModal.setAttribute("aria-hidden", "false");
  });
}

function closeMore() {
  moreModal.classList.remove("show");
  moreModal.setAttribute("aria-hidden", "true");
}

if (moreBackdrop) moreBackdrop.addEventListener("click", closeMore);
if (moreClose) moreClose.addEventListener("click", closeMore);

if (morePlanNew) {
  morePlanNew.addEventListener("click", () => {
    closeMore();
    el.planNewBtn?.click(); // reuse your existing logic
  });
}

    
    const mapToggleBtn = document.getElementById("mapToggleBtn");

if (mapToggleBtn) {
  mapToggleBtn.addEventListener("click", () => {
    console.log("MAP BUTTON CLICKED");
    setSheetSnap("small");
  });
}


    // 📍 Locate Me Button
const locateBtn = document.getElementById("locateBtn");

if (locateBtn) {
  locateBtn.addEventListener("click", async () => {
    if (state.userLat == null || state.userLng == null) {
      alert("Location not available");
      return;
    }

    const userSource = map.getSource("user-location");
    if (userSource) {
      userSource.setData({
        type: "FeatureCollection",
        features: [{
          type: "Feature",
          geometry: {
            type: "Point",
            coordinates: [state.userLng, state.userLat]
          }
        }]
      });
    }

    map.flyTo({
      center: [state.userLng, state.userLat],
      zoom: 13,
      speed: 1.2
    });

    await loadRecommendedIds();
    lastFetchKey = "";
    fetchRoutesForViewport();
  });
}



  /* =====================================================
     FULL SCREEN SHEET SEARCH + AUTOCOMPLETE
  ====================================================== */

  const sheetSearchInput = document.getElementById("sheetSearchInput");
  const sheetFilterBtn   = document.getElementById("sheetFilterBtn");
  const suggestionsBox   = document.getElementById("searchSuggestions");

    
    /* ===== SEARCH ICON ↔ BACK BUTTON TOGGLE (SAFE VERSION) ===== */
const searchIcon = document.querySelector(".search-icon");
const searchIconI = document.querySelector(".search-icon i");

if (el.searchInput && searchIcon && searchIconI) {

  // Toggle icon on typing
  el.searchInput.addEventListener("input", () => {

    const hasText = el.searchInput.value.trim().length > 0;

    searchIconI.className = hasText
      ? "fa fa-arrow-left"
      : "fa fa-search";
  });

  // Click behaviour
searchIcon.addEventListener("click", () => {

  const hasText = el.searchInput.value.trim().length > 0;

  if (hasText) {

    el.searchInput.value = "";
    searchIconI.className = "fa fa-search";

    state.q = "";
    lastFetchKey = "";

    const sheetCount = document.querySelector(".sheet-count");
    if (sheetCount && el.totalCount) {
     
    }

    fetchRoutesForViewport();
    el.searchInput.blur();
  }

});


}




    
  let suggestionTimer = null;

 function attachAutocomplete(inputEl) {
  if (!inputEl) return;

  let suggestionTimer = null;

  inputEl.addEventListener("input", () => {
    const q = inputEl.value.trim();
    clearTimeout(suggestionTimer);

if (q.length < 2) {

if (sheetCount && el.totalCount) {
  
}


  lastFetchKey = "";
  fetchRoutesForViewport();
  return;
}


      suggestionTimer = setTimeout(async () => {

  try {

    // 1️⃣ Fetch routes from DB
    const dbRes = await fetch(
      `api/search_suggestions.php?q=${encodeURIComponent(q)}`
    );
    const dbResults = await dbRes.json();

    // 2️⃣ Fetch places from Mapbox
    const geoRes = await fetch(
      `https://api.mapbox.com/geocoding/v5/mapbox.places/${encodeURIComponent(q)}.json?access_token=${MAPBOX_TOKEN}&country=gb&types=place,locality,postcode&limit=5`
    );
    const geoData = await geoRes.json();
    const geoResults = geoData?.features || [];

    // 3️⃣ Merge results
    const combined = [];

    // Add routes first
    dbResults.forEach(r => {
      combined.push({
        type: "route",
        id: r.id,
        name: r.name,
        region: r.region
      });
    });

    // Then places
    geoResults.forEach(p => {
      combined.push({
        type: "location",
        name: p.text,
        full: p.place_name,
        lng: p.center[0],
        lat: p.center[1]
      });
    });

    if (!combined.length) {
      el.sheetContent.innerHTML = `
        <div style="padding:20px;text-align:center;color:#777;">
          No results found
        </div>
      `;
      return;
    }

    // 4️⃣ Render
    el.sheetContent.innerHTML = combined.map(r => {

      if (r.type === "route") {
        return `
          <div class="search-result-row"
               data-type="route"
               data-id="${r.id}">
               
            <div class="search-result-icon">
              <i class="fa-solid fa-route"></i>
            </div>

            <div class="search-result-text">
              <div class="search-result-title">${r.name}</div>
              <div class="search-result-sub">Route • ${r.region || ''}</div>
            </div>
          </div>
        `;
      }

      return `
        <div class="search-result-row"
             data-type="location"
             data-lng="${r.lng}"
             data-lat="${r.lat}"
             data-name="${r.full}">
             
          <div class="search-result-icon">
            <i class="fa-solid fa-location-dot"></i>
          </div>

          <div class="search-result-text">
            <div class="search-result-title">${r.name}</div>
            <div class="search-result-sub">${r.full}</div>
          </div>
        </div>
      `;
    }).join("");

  } catch (err) {
    console.error(err);
  }

}, 250);

      
      
  });

  // click result
  el.sheetContent.addEventListener("click", async (e) => {
    const row = e.target.closest(".search-result-row");
    if (!row) return;

    const type = row.dataset.type;

if (type === "route") {

  openRouteFromMap(row.dataset.id);

} else if (type === "location") {

  const lat = Number(row.dataset.lat);
  const lng = Number(row.dataset.lng);

  if (!isNaN(lat) && !isNaN(lng)) {

    state.centerLat = lat;
    state.centerLng = lng;

    hideRoutePreview();
    setSheetSnap("small");

    map.flyTo({
      center: [lng, lat],
      zoom: 10,
      speed: 1.2
    });
      lastFetchKey = "";
   
  }
}






  });
}

/* Attach to BOTH search inputs */
attachAutocomplete(sheetSearchInput);
attachAutocomplete(el.searchInput);


  if (sheetFilterBtn) {
    sheetFilterBtn.addEventListener("click", openFilters);
  }


  /* =====================================================
   PLAN NEW BUTTON
===================================================== */

if (el.planNewBtn) {
  el.planNewBtn.addEventListener("click", () => {

  
  if (window.webkit && window.webkit.messageHandlers && window.webkit.messageHandlers.routeDownloader) {
    window.webkit.messageHandlers.routeDownloader.postMessage({ type: "openDrawRoute" });
  } else {
    alert("Please update the app to use this feature");
  }

      
  });
}


  /* =====================================================
     TOP SEARCH BAR (ORIGINAL HEADER SEARCH)
  ====================================================== */

 if (el.searchInput) {

  el.searchInput.addEventListener("focus", () => {
    // Expand sheet to full
    setSheetSnap("full");

    // Small delay so animation finishes
    setTimeout(() => {
      const bigSearch = document.getElementById("sheetSearchInput");
      if (bigSearch) {
        bigSearch.focus();
        bigSearch.select();
      }
    }, 250);
  });

}


  /* =====================================================
     FILTERS + RADIUS
  ====================================================== */

  const radiusDropdown = document.getElementById("radiusDropdown");

el.radiusChip.addEventListener("click", (e) => {
  e.stopPropagation();
  radiusDropdown.classList.toggle("show");
});



document.querySelectorAll(".radius-option").forEach(option => {
  option.addEventListener("click", () => {

    const mi = Number(option.dataset.mi);

    state.radiusMi = mi;
    el.radiusChipText.textContent = `Within ${mi} miles`;

    radiusDropdown.classList.remove("show");

    lastFetchKey = "";
    fetchRoutesForViewport();
  });
});


document.addEventListener("click", () => {
  radiusDropdown.classList.remove("show");
});

  if (el.filtersChip) el.filtersChip.addEventListener("click", openFilters);
  if (el.filtersBackdrop) el.filtersBackdrop.addEventListener("click", closeFilters);
  if (el.filtersClose) el.filtersClose.addEventListener("click", closeFilters);

  if (el.difficultySeg) {
    el.difficultySeg.addEventListener("click", (e) => {
      const btn = e.target.closest(".seg");
      if (!btn) return;

      [...el.difficultySeg.querySelectorAll(".seg")]
        .forEach(b => b.classList.remove("on"));

      btn.classList.add("on");
      setDifficulty(btn.dataset.value);
    });
  }

  if (el.radiusSlider) {
    el.radiusSlider.addEventListener("input", () => {
      state.radiusMi = Number(el.radiusSlider.value);
      el.radiusValue.textContent = `${state.radiusMi} mi`;
      el.radiusChipText.textContent =
        `Within ${state.radiusMi} miles`;
    });
  }

  if (el.filtersApply) {
    el.filtersApply.addEventListener("click", () => {
      state.routeType = el.routeTypeSelect.value;
      state.minRating = el.minRatingSelect.value;
      state.lengthMin = el.lengthMin.value.trim();
      state.lengthMax = el.lengthMax.value.trim();
state.activities = document.getElementById("activitySelect").value;
state.attractions = document.getElementById("attractionsSelect").value;
state.suitability = document.getElementById("suitabilitySelect").value;
state.wainwright = document.getElementById("wainwrightSelect").value;
        
      closeFilters();
      debounceFetch(50);
    });
  }

  if (el.filtersClear) {
    el.filtersClear.addEventListener("click", () => {

      state.difficulty = "";
      state.routeType = "";
      state.minRating = "";
      state.lengthMin = "";
      state.lengthMax = "";
      state.radiusMi = 10;
state.activities = "";
state.attractions = "";
state.suitability = "";
state.wainwright = "";
        
document.getElementById("wainwrightSelect").value = "";
document.getElementById("activitySelect").value = "";
document.getElementById("attractionsSelect").value = "";
document.getElementById("suitabilitySelect").value = "";
      el.routeTypeSelect.value = "";
      el.minRatingSelect.value = "";
      el.lengthMin.value = "";
      el.lengthMax.value = "";
      el.radiusSlider.value = "10";
      el.radiusValue.textContent = "10 mi";
      el.radiusChipText.textContent = " Within 30 miles";

      setDifficulty("");
      closeFilters();
      debounceFetch(50);
    });
  }
}

function applyNativeLocationToState(loc) {
  if (!loc || typeof loc.lat !== "number" || typeof loc.lng !== "number") return false;

  state.userLat = loc.lat;
  state.userLng = loc.lng;

  if (map && map.getSource("user-location")) {
    map.getSource("user-location").setData({
      type: "FeatureCollection",
      features: [{
        type: "Feature",
        geometry: {
          type: "Point",
          coordinates: [state.userLng, state.userLat]
        }
      }]
    });
  }

  return true;
}

window.addEventListener("app-native-location", async (e) => {
  if (!applyNativeLocationToState(e.detail)) return;

  if (map) {
    map.flyTo({
      center: [state.userLng, state.userLat],
      zoom: Math.max(map.getZoom(), 9),
      speed: 1.2
    });

    await loadRecommendedIds();
    lastFetchKey = "";
    fetchRoutesForViewport();
  }
});



(async function boot(){
  wireUI();
  enableSheetDrag();
  setSheetSnap("small");
  setDifficulty("");

  let center = DEFAULT_CENTER;

  if (applyNativeLocationToState(window.APP_NATIVE_LOCATION)) {
    center = [state.userLng, state.userLat];
  }

  initMap(center);

  if (state.userLat != null && state.userLng != null) {
    await loadRecommendedIds();
    lastFetchKey = "";
    fetchRoutesForViewport();
  }

  el.radiusChipText.textContent = `Within ${state.radiusMi} miles`;
  el.radiusValue.textContent = `${state.radiusMi} mi`;
})();





document.addEventListener("DOMContentLoaded", () => {
  const btn = document.getElementById("mapToggleBtn");
  if (btn) {
    btn.addEventListener("click", () => {
      console.log("MAP CLICK");
      setSheetSnap("small");
    });
  }
});

function reAddMapLayers() {

  // --- ROUTES SOURCE ---
  map.addSource("routes", {
    type: "geojson",
    data: lastGeojson || { type: "FeatureCollection", features: [] },
    cluster: false
  });

  map.addLayer({
    id: "unclustered",
    type: "circle",
    source: "routes",
    filter: ["!", ["has", "point_count"]],
    paint: {
      "circle-radius": 7,
      "circle-color": "#EC5E1E",
      "circle-stroke-width": 3,
      "circle-stroke-color": "#ffffff"
    }
  });

  // --- SELECTED ---
  map.addSource("selected", {
    type: "geojson",
    data: { type: "FeatureCollection", features: [] }
  });

  map.addLayer({
    id: "selected-dot",
    type: "circle",
    source: "selected",
    paint: {
      "circle-radius": 10,
      "circle-color": "#111",
      "circle-stroke-width": 4,
      "circle-stroke-color": "#ffffff"
    }
  });

  // --- USER LOCATION ---
  map.addSource("user-location", {
    type: "geojson",
    data: {
      type: "FeatureCollection",
      features: state.userLat != null ? [{
        type: "Feature",
        geometry: {
          type: "Point",
          coordinates: [state.userLng, state.userLat]
        }
      }] : []
    }
  });

  map.addLayer({
    id: "user-location-dot",
    type: "circle",
    source: "user-location",
    paint: {
      "circle-radius": 8,
      "circle-color": "#2A7FFF",
      "circle-stroke-width": 3,
      "circle-stroke-color": "#ffffff"
    }
  });

    // reload data
  lastFetchKey = "";
  fetchRoutesForViewport();
  attachMapClickHandlers();

  // restore selected route + drawn track after style change
  if (state.selectedId) {
    const feature = lastGeojsonFeatureById(state.selectedId);

    if (feature) {
      setSelectedOnMap(feature);
    }

    drawRouteTrack(state.selectedId);
  }
}
