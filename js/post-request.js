function updateAlerts() {
  var group = document.getElementById("group").value;
  var area = document.getElementById("area").value;
  var donors = DONORS[group + "|" + area] || 0;
  var banks = BANKS[area] || 0;

  document.getElementById("alertBadge").textContent = group;
  document.getElementById("alertDonors").textContent = donors + " available " + group + " donor" + (donors === 1 ? "" : "s");
  document.getElementById("alertDonorsSub").textContent = "Eligible donors in " + area;
  document.getElementById("alertBanks").textContent = banks + " blood bank" + (banks === 1 ? "" : "s");
  document.getElementById("alertBanksSub").textContent = "All hospital blood banks in " + area;
}
document.getElementById("group").addEventListener("change", updateAlerts);
document.getElementById("area").addEventListener("change", updateAlerts);
updateAlerts();

document.getElementById("postForm").addEventListener("submit", function (e) {
  e.preventDefault();
  var hospital = document.getElementById("hospital").value.trim();
  var units = Number(document.getElementById("units").value);

  if (hospital.length < 3) { showMsg("Enter the hospital name", "error"); return; }
  if (!(units >= 1 && units <= 10)) { showMsg("Units must be between 1 and 10", "error"); return; }

  sendForm(this, "request/create", function (res) {
    if (res.success) {
      showMsg(res.message, "success");
      window.location.href = res.redirect;
    } else {
      showMsg(res.message, "error");
    }
  });
});
