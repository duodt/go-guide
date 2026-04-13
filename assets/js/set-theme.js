
                    function setLight() {
  $("body").removeClass("theme-dark");
  $("body").addClass("");
}

function setDark() {
  $("body").addClass("theme-dark");
  $("body").removeClass("");
}

function setMode() {
  // have a variable to indicate what mode
  // we should apply at the end of the procedure
  let lightMode;

  // always unregister media listener,
  // because we only need it if mode is not set,
  // which then we'll have to read media queries using matchMedia
  unregisterMediaListener();

  switch (localStorage.getItem("mode")) {
    case "": {
      lightMode = true;
      $("#light").prop("checked", true);
        alert('light');
      break;
    }
    case "theme-dark": {
      lightMode = false;
      $("#dark").prop("checked", true);
         alert('dark');
      break;
    }
    default: {
      // using system setting
      $("#default").prop("checked", true);
      // set lightMode indicator using the matchMedia query result
      lightMode = window.matchMedia("(prefers-color-scheme: light)").matches;
      // and register media change listener for changes
      registerMediaListener();
    }
  }

  // allpy new input values
  $('input[name="theme"]').change();

  // set the actual mode
  if (lightMode) {
    setLight();
   //   alert('light mode enabled');
  } else {
    setDark();
   //   alert('dark mode enabled');
  }
}

let mm;
function registerMediaListener() {
  mm = window.matchMedia("(prefers-color-scheme: light)");
  mm.addEventListener("change", onLightSchemeChange);
}

function unregisterMediaListener() {
  if (mm) mm.removeListener(onLightSchemeChange);
}

function onLightSchemeChange(scheme) {
  console.log("onMediachange", scheme, scheme.matches);

  if (scheme.matches) {
    // We have browser/system light mode
    setLight();
  } else {
    setDark();
  }
}

$(document).ready(function () {
  // Check the mode on load and style accordingly
  setMode();

  // add toggle
  $("#toggleTheme").on("click", function () {
    if ($("body").hasClass("theme-dark")) {
      localStorage.setItem("mode", "");
    } else {
      localStorage.setItem("mode", "theme-dark");
    }
    setMode();
  });

  $("#light").on("click", function () {
    localStorage.setItem("mode", "");
    setMode();
  });

  $("#dark").on("click", function () {
    localStorage.setItem("mode", "theme-dark");
    setMode();
  });

  $("#default").on("click", function () {
    localStorage.removeItem("mode");
    setMode();
  });
});

// For selecting radio
$('input[name="theme"]').on("change", function () {
  if ($(this).is(":checked")) {
    $("label.checked").removeClass("checked");
    $(this).closest("label").addClass("checked");
  }
});

//For selecting radio
$('input[name="theme"]').on("change", function () {
  /* localStorage.setItem("state", $(this).val());*/

  if ($(this).is(":checked")) {
    $(".settings__theme > label.checked").removeClass("checked");
    $(this).closest("label").addClass("checked");
  }
});

    
    if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
document.cookie = "mode=Dark";
}
    else {
 document.cookie = "mode=Light"; 
    }


 