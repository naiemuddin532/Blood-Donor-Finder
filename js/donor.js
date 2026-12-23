(function () {
  var baseMeta = document.querySelector('meta[name="app-base"]');
  var basePath = baseMeta ? baseMeta.getAttribute("content") : "";
  var csrfEl = document.getElementById("donorCsrf");
  var csrf = csrfEl ? csrfEl.value : "";

  function donorPost(route, data, done) {
    var xhr = new XMLHttpRequest();
    xhr.open("POST", basePath + "/index.php?url=" + route, true);
    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
    xhr.setRequestHeader("X-Requested-With", "XMLHttpRequest");
    xhr.onload = function () {
      try {
        done(JSON.parse(xhr.responseText));
      } catch (e) {
        done({ ok: false, message: "Request failed." });
      }
    };
    xhr.onerror = function () {
      done({ ok: false, message: "Network error." });
    };
    xhr.send(data + "&csrf=" + encodeURIComponent(csrf));
  }

  var toggle = document.getElementById("availToggle");
  if (toggle) {
    toggle.onchange = function () {
      donorPost("donor/availability", "available=" + (toggle.checked ? 1 : 0), function (res) {
        if (typeof toast === "function") {
          toast(res.message, res.ok ? "success" : "error");
        } else {
          alert(res.message);
        }
      });
    };
  }

  document.querySelectorAll(".request-btn").forEach(function (btn) {
    btn.onclick = function () {
      var body = "action=" + encodeURIComponent(btn.dataset.action) + "&id=" + encodeURIComponent(btn.dataset.id);
      donorPost("donor/respond", body, function (res) {
        if (typeof toast === "function") {
          toast(res.message, res.ok ? "success" : "error");
        } else {
          alert(res.message);
        }
        if (res.ok) {
          setTimeout(function () { location.reload(); }, 500);
        }
      });
    };
  });

  var form = document.getElementById("donationForm");
  if (form) {
    form.onsubmit = function () {
      var error = "";
      if (form.donation_date.value === "") error = "Please choose a donation date.";
      else if (form.donation_date.value > form.donation_date.max) error = "Date cannot be in the future.";
      else if (form.hospital.value === "") error = "Please select a hospital or camp.";
      document.getElementById("formError").textContent = error;
      return error === "";
    };
  }
})();
