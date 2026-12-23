var APP = {
  base: document.querySelector('meta[name="app-base"]').content
};

function api(route, opts) {
  opts = opts || {};
  var url = APP.base + "/index.php?url=" + route;
  if (opts.params) url += "&" + new URLSearchParams(opts.params).toString();

  var init = {
    method: opts.method || "GET",
    credentials: "same-origin",
    headers: { "X-Requested-With": "XMLHttpRequest" }
  };
  if (opts.body) init.body = (opts.body instanceof HTMLFormElement) ? new FormData(opts.body) : opts.body;

  return fetch(url, init)
    .then(function (r) {
      return r.json().catch(function () { return { success: false, errors: ["Server error. Please try again."] }; });
    })
    .then(function (res) {
      if (res.success === false && res.errors) { res.message = res.errors.join("\n"); }
      if (res.success === false && res.redirect) { window.location.href = res.redirect; }
      return res;
    })
    .catch(function () {
      return { success: false, message: "Network problem. Please try again." };
    });
}

function sendForm(form, route, done) {
  var btn = form.querySelector('button[type="submit"]');
  if (btn) btn.disabled = true;
  api(route, { method: "POST", body: form }).then(function (res) {
    if (btn) btn.disabled = false;
    done(res);
  });
}

function post(route, data) {
  var body = new FormData();
  for (var key in data) body.append(key, data[key]);
  return api(route, { method: "POST", body: body });
}

function showMsg(text, type, id) {
  var box = document.getElementById(id || "msg");
  box.textContent = text;
  box.className = "msg " + type;
}

function toast(text, type) {
  var t = document.createElement("div");
  t.className = "toast " + (type || "");
  t.textContent = text;
  document.body.appendChild(t);
  setTimeout(function () { t.remove(); }, 3000);
}

function esc(text) {
  return String(text == null ? "" : text).replace(/[&<>"']/g, function (c) {
    return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
  });
}

function openModal(html) {
  var m = document.getElementById("modal");
  if (!m) {
    m = document.createElement("div");
    m.id = "modal";
    m.className = "modal";
    document.body.appendChild(m);
  }
  m.innerHTML = '<div class="modal-box">' + html + "</div>";
  m.style.display = "flex";
  m.onclick = function (e) { if (e.target === m) closeModal(); };
}
function closeModal() {
  var m = document.getElementById("modal");
  if (m) m.style.display = "none";
}

var flash = document.getElementById("flash");
if (flash) toast(flash.textContent, flash.getAttribute("data-type"));

var bellBtn = document.getElementById("bellBtn");

function setBadge(n) {
  var badge = document.getElementById("bellBadge");
  badge.textContent = n;
  badge.style.display = n > 0 ? "" : "none";
}

if (bellBtn) {

  bellBtn.addEventListener("click", function () {
    var panel = document.getElementById("notifPanel");
    panel.classList.toggle("show");
    if (panel.classList.contains("show") && document.getElementById("bellBadge").style.display !== "none") {
      post("notification/markRead", {}).then(function () { setBadge(0); });
    }
  });
  document.addEventListener("click", function (e) {
    if (!document.querySelector(".bell-wrap").contains(e.target)) {
      document.getElementById("notifPanel").classList.remove("show");
    }
  });

  setInterval(function () {
    if (document.hidden) return;
    api("notification/latest").then(function (res) {
      if (!res.success) return;
      document.getElementById("bellItems").innerHTML = res.html;
      if (!document.getElementById("notifPanel").classList.contains("show")) setBadge(res.unread);
    });
  }, 30000);
}
