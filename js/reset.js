var step1 = document.getElementById("verifyForm");
var step2 = document.getElementById("newPassForm");

step1.addEventListener("submit", function (e) {
  e.preventDefault();
  var email = document.getElementById("email").value.trim();
  var phone = document.getElementById("phone").value.trim();

  if (!/^\S+@\S+\.\S+$/.test(email)) { showMsg("Enter a valid email address", "error"); return; }
  if (!/^01[3-9][0-9]{8}$/.test(phone)) { showMsg("Enter a valid phone number like 01700000000", "error"); return; }

  sendForm(this, "auth/resetVerify", function (res) {
    if (!res.success) { showMsg(res.message, "error"); return; }
    showMsg(res.message, "success");
    step1.classList.remove("active");
    step2.classList.add("active");
  });
});

step2.addEventListener("submit", function (e) {
  e.preventDefault();
  var pass = document.getElementById("newPass").value;
  var confirm = document.getElementById("confirmPass").value;

  if (pass.length < 8) { showMsg("Password must be at least 8 characters", "error"); return; }
  if (pass !== confirm) { showMsg("Passwords do not match", "error"); return; }

  sendForm(this, "auth/resetSave", function (res) {
    if (res.success) {
      showMsg("Password changed! Taking you to login...", "success");
      window.location.href = res.redirect;
    } else {
      showMsg(res.message, "error");
    }
  });
});
