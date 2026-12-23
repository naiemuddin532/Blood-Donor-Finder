function load(id) {
  api("admin/reports", { params: { id: id || 0 } }).then(function (res) {
    if (!res.success) { toast(res.message, "error"); return; }
    document.getElementById("reportBody").innerHTML = res.list;
    document.getElementById("detail").innerHTML = res.detail;
  });
}

document.getElementById("reportBody").addEventListener("click", function (e) {
  var id = e.target.getAttribute("data-id");
  if (id) load(id);
});

document.getElementById("detail").addEventListener("click", function (e) {
  var action = e.target.getAttribute("data-a");
  var id = e.target.getAttribute("data-id");
  if (!action) return;

  if (action === "block" && !confirm("Block this user?")) return;

  post("admin/reportAction", { id: id, act: action }).then(function (res) {
    toast(res.message, res.success ? "" : "error");
    if (res.success) load(id);
  });
});
