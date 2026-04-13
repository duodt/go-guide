(function () {
  if (window.GoGuideSheets) {
    return;
  }

  function toBool(value, fallback) {
    if (value === undefined || value === null || value === "") {
      return fallback;
    }

    if (typeof value === "boolean") {
      return value;
    }

    const normalized = String(value).toLowerCase();
    return normalized === "1" || normalized === "true" || normalized === "yes";
  }

  function toList(value) {
    if (Array.isArray(value)) {
      return value.filter(Boolean);
    }

    if (typeof value !== "string" || value.trim() === "") {
      return [];
    }

    return value
      .split(",")
      .map((item) => item.trim())
      .filter(Boolean);
  }

  function resolveOptions(overrides) {
    const stackEl = document.getElementById("sheetStack");
    const dataset = stackEl ? stackEl.dataset : {};

    return {
      firstDirection: overrides.firstDirection || dataset.firstDirection || "bottom",
      nestedDirection: overrides.nestedDirection || dataset.nestedDirection || "bottom",
      hideTabBar: toBool(
        overrides.hideTabBar !== undefined ? overrides.hideTabBar : dataset.hideTabBar,
        false
      ),
      blurActive: toBool(
        overrides.blurActive !== undefined ? overrides.blurActive : dataset.blurActive,
        false
      ),
      topBackdropOnly: toBool(
        overrides.topBackdropOnly !== undefined
          ? overrides.topBackdropOnly
          : dataset.topBackdropOnly,
        false
      ),
      reloadOnCloseMatch:
        overrides.reloadOnCloseMatch !== undefined
          ? toList(overrides.reloadOnCloseMatch)
          : toList(dataset.reloadOnCloseMatch),
      closeIconColor:
        overrides.closeIconColor !== undefined
          ? overrides.closeIconColor
          : dataset.closeIconColor || "",
    };
  }

  function directionClasses(direction) {
    return direction === "right"
      ? { enter: "from-right", open: "open-right" }
      : { enter: "from-bottom", open: "open-bottom" };
  }

  function callAppNav(action) {
    if (typeof window.appNav === "function") {
      window.appNav(action);
    }
  }

  function shouldReload(src, rules) {
    return rules.some((rule) => src.includes(rule));
  }

  const state = {
    entries: [],
    options: resolveOptions(window.OPEN_SHEET_CONFIG || {}),
  };

  function getStackEl() {
    return document.getElementById("sheetStack");
  }

  function updateBackdropInteractivity() {
    if (!state.options.topBackdropOnly) {
      state.entries.forEach((entry) => {
        entry.backdrop.style.pointerEvents = "auto";
      });
      return;
    }

    state.entries.forEach((entry, index) => {
      entry.backdrop.style.pointerEvents =
        index === state.entries.length - 1 ? "auto" : "none";
    });
  }

  function closeEntry(entry, options) {
    const closeOptions = options || {};
    if (!entry) {
      return;
    }

    const index = state.entries.indexOf(entry);
    if (index === -1) {
      return;
    }

    const iframe = entry.sheet.querySelector("iframe");
    const src = iframe ? iframe.src : entry.url || "";
    const willBeEmpty = state.entries.length === 1;
    const reloadAfterClose =
      !closeOptions.skipReload &&
      shouldReload(src, state.options.reloadOnCloseMatch);

    if (willBeEmpty && entry.hideTabBar) {
      callAppNav("showTabBar");
    }

    entry.sheet.classList.remove(entry.classes.open);
    entry.backdrop.classList.remove("show");

    setTimeout(() => {
      entry.sheet.remove();
      entry.backdrop.remove();

      const currentIndex = state.entries.indexOf(entry);
      if (currentIndex !== -1) {
        state.entries.splice(currentIndex, 1);
      }

      updateBackdropInteractivity();

      if (state.entries.length === 0) {
        document.body.classList.remove("sheet-lock");
      }

      if (reloadAfterClose) {
        window.location.reload();
      }
    }, 350);
  }

  function openSheet(url) {
    const stackEl = getStackEl();
    if (!stackEl) {
      window.location.href = url;
      return;
    }

    if (state.options.blurActive && document.activeElement) {
      document.activeElement.blur();
    }

    const isFirstSheet = state.entries.length === 0;
    const direction = isFirstSheet
      ? state.options.firstDirection
      : state.options.nestedDirection;
    const classes = directionClasses(direction);

    const entryHideTabBar = !!state.options.hideTabBar;

    if (isFirstSheet && entryHideTabBar) {
      callAppNav("hideTabBar");
    }

    document.body.classList.add("sheet-lock");

    const backdrop = document.createElement("div");
    backdrop.className = "sheet-backdrop";

    const sheet = document.createElement("div");
    sheet.className = "sheet " + classes.enter;

    const iconStyle = state.options.closeIconColor
      ? ' style="color:' + state.options.closeIconColor + '"'
      : "";
    const hideCloseButton = url.includes("complete_basic_profile.php");

    sheet.innerHTML =
      (hideCloseButton
        ? ""
        : '<button class="sheet-close"><i class="fa fa-times"' +
          iconStyle +
          "></i></button>") +
      '<iframe src="' +
      url +
      '" style="border:0;width:100%;height:100%"></iframe>';

    const entry = {
      sheet,
      backdrop,
      isFirstSheet,
      direction,
      classes,
      url,
      hideTabBar: entryHideTabBar
    };
    state.entries.push(entry);

    const closeThisSheet = function (event) {
      if (event) {
        event.stopPropagation();
      }
      closeEntry(entry);
    };

    const closeBtn = sheet.querySelector(".sheet-close");
    if (closeBtn) {
      closeBtn.onclick = closeThisSheet;
    }
    if (!hideCloseButton) {
      backdrop.onclick = closeThisSheet;
    }

    stackEl.appendChild(backdrop);
    stackEl.appendChild(sheet);

    updateBackdropInteractivity();

    requestAnimationFrame(() => {
      backdrop.classList.add("show");
      sheet.classList.add(classes.open);
    });
  }

  function closeTopSheet() {
    closeEntry(state.entries[state.entries.length - 1]);
  }

  function closeAllSheets(options) {
    const closeOptions = options || {};

    while (state.entries.length) {
      const entry = state.entries.pop();
      entry.sheet.remove();
      entry.backdrop.remove();
    }

    document.body.classList.remove("sheet-lock");

    if (state.entries.some((entry) => entry.hideTabBar)) {
      callAppNav("showTabBar");
    }

    if (typeof closeOptions.afterClose === "function") {
      closeOptions.afterClose();
    }
  }

  function getTopEntry() {
    return state.entries[state.entries.length - 1] || null;
  }

  function configure(options) {
    state.options = Object.assign({}, state.options, resolveOptions(options || {}));
    updateBackdropInteractivity();
  }

  const api = {
    configure: configure,
    openSheet: openSheet,
    closeEntry: closeEntry,
    closeTopSheet: closeTopSheet,
    closeAllSheets: closeAllSheets,
    getEntries: function () {
      return state.entries.slice();
    },
    getTopEntry: getTopEntry,
  };

  window.GoGuideSheets = api;
  window.openSheet = openSheet;
  window.closeTopSheet = closeTopSheet;
})();
