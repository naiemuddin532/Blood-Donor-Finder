var FILTER = "all";

function load() {
  var text = document.getElementById("search").value.trim();
  api("admin/users", { params: { filter: FILTER, q: text } }).then(function (res) {
    if (!res.success) { toast(res.message, "error"); return; }
    document.getElementById("tabs").innerHTML = res.tabs;
    document.getElementById("userBody").innerHTML = res.rows;
  });
}

document.getElementById("tabs").addEventListener("click", function (e) {
  var f = e.target.getAttribute("data-filter");
  if (f) { FILTER = f; load(); }
});

var timer = null;
document.getElementById("search").addEventListener("input", function () {
  clearTimeout(timer);
  timer = setTimeout(load, 250);
});

document.getElementById("userBody").addEventListener("click", function (e) {
  var action = e.target.getAttribute("data-a");
  var id = e.target.getAttribute("data-id");
  if (!action) return;

  if (action === "delete" && !confirm("Delete this user and all related data?")) return;

  post("admin/userAction", { id: id, act: action }).then(function (res) {
    toast(res.message, res.success ? "" : "error");
    if (res.success) load();
  });
});
