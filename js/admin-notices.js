var form = document.getElementById("noticeForm");

form.addEventListener("submit", function (e) {
  e.preventDefault();
  sendForm(form, "admin/publishNotice", function (res) {
    if (!res.success) { showMsg(res.message, "error"); return; }
    showMsg(res.message, "success");
    form.reset();
    document.getElementById("noticeList").innerHTML = res.html;
  });
});

document.getElementById("noticeList").addEventListener("click", function (e) {
  var id = e.target.getAttribute("data-id");
  if (!id) return;
  if (!confirm("Delete this notice?")) return;
  post("admin/deleteNotice", { id: id }).then(function (res) {
    toast(res.message, res.success ? "" : "error");
    if (res.success) document.getElementById("noticeList").innerHTML = res.html;
  });
});
