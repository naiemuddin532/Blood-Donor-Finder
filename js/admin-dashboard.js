function reloadPending() {
  api("admin/pending").then(function (res) {
    if (!res.success) return;
    document.getElementById("pendingBody").innerHTML = res.html;
    document.getElementById("kPending").textContent = res.pending;
    document.getElementById("kPendingSub").textContent = res.sub;
  });
}

document.getElementById("pendingBody").addEventListener("click", function (e) {
  var action = e.target.getAttribute("data-a");
  var id = e.target.getAttribute("data-id");
  if (!action) return;

  if (action === "reject" && !confirm("Reject and delete this account?")) return;

  post("admin/userAction", { id: id, act: action === "reject" ? "delete" : "approve" }).then(function (res) {
    toast(res.message, res.success ? "" : "error");
    if (res.success) reloadPending();
  });
});
