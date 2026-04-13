// assets/js/routes.js — new clean logic to match your full setup

let offset = 0;
const limit = 10;
let isFetching = false;
let currentFilters = {};
let totalRoutes = 0;

const routesList = document.getElementById("routesList");
const loadMoreBtn = document.getElementById("loadMore");
const routesCount = document.getElementById("routesCount");

// Fetch routes from server
async function fetchRoutes(append = false) {
  if (isFetching) return;
  isFetching = true;
  loadMoreBtn.disabled = true;
  if (!append) offset = 0;

  const params = new URLSearchParams({
    ...currentFilters,
    offset,
    limit
  });

  try {
    const res = await fetch(`api/fetch_routes.php?${params}`);
    const data = await res.json();

    if (!append) routesList.innerHTML = "";
    data.routes.forEach(renderRoute);
    totalRoutes = data.total;
    updateCount();

    offset += data.routes.length;
    loadMoreBtn.style.display = offset < totalRoutes ? "block" : "none";
  } catch (e) {
    console.error("Failed to fetch routes", e);
  } finally {
    isFetching = false;
    loadMoreBtn.disabled = false;
  }
}

function renderRoute(route) {
  const card = document.createElement("div");
  card.className = "app_card";
  card.innerHTML = `
    <h3>${route.name}</h3>
    <p>${route.distance} km • ${route.difficulty} • ${route.elevation} m</p>
  `;
  routesList.appendChild(card);
}

function updateCount() {
  routesCount.innerText = `${totalRoutes} routes found`;
}

function applyFilters() {
  currentFilters = {
    distance: document.getElementById("distanceSlider").value,
    elevation: document.getElementById("elevationSlider").value,
    difficulty: document.getElementById("difficultySelect").value,
    routeType: document.getElementById("routeTypeSelect").value,
    suitability: getMulti("suitabilitySelect"),
    activity: getMulti("activitySelect"),
    attractions: getMulti("attractionsSelect"),
    sort: document.getElementById("sortSelect").value,
  };
  fetchRoutes(false);
}

function getMulti(id) {
  const el = document.getElementById(id);
  return Array.from(el.selectedOptions).map(opt => opt.value).join(',');
}

document.getElementById("applyFilters").addEventListener("click", applyFilters);
document.getElementById("loadMore").addEventListener("click", () => fetchRoutes(true));

// Filter pills
const pills = document.querySelectorAll(".pill");
pills.forEach(pill => {
  pill.addEventListener("click", () => {
    pills.forEach(p => p.classList.remove("active"));
    pill.classList.add("active");

    switch (pill.dataset.filter) {
      case "nearby":
        currentFilters.sort = "distance";
        break;
      case "top-rated":
        currentFilters.sort = "rating";
        break;
      case "iconic":
        currentFilters.peaksFilter = true;
        break;
      case "hidden-gems":
        currentFilters.attractions = "hidden";
        break;
      case "dog-friendly":
        currentFilters.suitability = "dogs";
        break;
      case "family":
        currentFilters.suitability = "family";
        break;
    }
    fetchRoutes(false);
  });
});

// Initial load
fetchRoutes();
