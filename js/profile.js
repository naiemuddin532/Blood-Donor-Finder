document.getElementById("infoForm").addEventListener("submit", function (e) {
  e.preventDefault();
  var name = document.getElementById("name").value.trim();
  var email = document.getElementById("email").value.trim();
  var phone = document.getElementById("phone").value.trim();
  var hospital = document.getElementById("hospital");

  if (name.length < 3) { showMsg("Enter your full name", "error"); return; }
  if (!/^\S+@\S+\.\S+$/.test(email)) { showMsg("Enter a valid email address", "error"); return; }
  if (!/^01[3-9][0-9]{8}$/.test(phone)) { showMsg("Enter a valid phone number like 01700000000", "error"); return; }
  if (hospital && hospital.value.trim().length < 3) { showMsg("Enter the hospital or blood bank name", "error"); return; }

  sendForm(this, "profile/update", function (res) {
    if (!res.success) { showMsg(res.message, "error"); return; }
    showMsg(res.message, "success");

    document.getElementById("sideName").textContent = res.user.name;
    document.getElementById("sideEmail").innerHTML = "&#9993; " + esc(res.user.email);
    document.getElementById("sideArea").innerHTML = res.user.area ? "&#128205; " + esc(res.user.area) + ", Dhaka" : "";
    if (!res.user.hasPhoto) {
      document.getElementById("photo").textContent = res.user.initials;
      document.getElementById("navAvatar").textContent = res.user.initials;
    }
  });
});

document.getElementById("cancelEdit").addEventListener("click", function () {
  document.getElementById("infoForm").reset();
  document.getElementById("msg").className = "msg";
});

document.getElementById("photoBtn").addEventListener("click", function () {
  document.getElementById("photoInput").click();
});
document.getElementById("photoInput").addEventListener("change", function () {
  var file = this.files[0];
  if (!file) return;
  if (file.size > 300 * 1024) {
    toast("Photo is too big. Choose one under 300 KB", "error");
    this.value = "";
    return;
  }
  var input = this;
  api("profile/photo", { method: "POST", body: new FormData(document.getElementById("photoForm")) }).then(function (res) {
    input.value = "";
    toast(res.message, res.success ? "" : "error");
    if (res.success) {
      var img = '<img src="' + esc(res.photo) + '" alt="">';
      document.getElementById("photo").innerHTML = img;
      document.getElementById("navAvatar").innerHTML = img;
    }
  });
});

document.getElementById("passForm").addEventListener("submit", function (e) {
  e.preventDefault();
  var oldPass = document.getElementById("oldPass").value;
  var newPass = document.getElementById("newPass").value;

  if (oldPass === "") { showMsg("Enter your current password", "error", "passMsg"); return; }
  if (newPass.length < 8) { showMsg("New password must be at least 8 characters", "error", "passMsg"); return; }
  if (newPass === oldPass) { showMsg("New password must be different", "error", "passMsg"); return; }

  var form = this;
  sendForm(form, "profile/password", function (res) {
    showMsg(res.message, res.success ? "success" : "error", "passMsg");
    if (res.success) form.reset();
  });
});

document.getElementById("deleteForm").addEventListener("submit", function (e) {
  e.preventDefault();
  if (!confirm("Delete your account for good? This cannot be undone.")) return;
  sendForm(this, "profile/delete", function (res) {
    if (res.success) window.location.href = res.redirect; else toast(res.message, "error");
  });
});
