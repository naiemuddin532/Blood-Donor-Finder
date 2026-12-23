var rows = document.querySelectorAll("#recentList .list-row");
for (var i = 0; i < rows.length; i++) {
  rows[i].style.cursor = "pointer";
  rows[i].addEventListener("click", function () {
    window.location.href = APP.base + "/index.php?url=request/mine";
  });
}
