var roleRadios = document.querySelectorAll('input[name="role"]');

function updateFields() {
  var role = document.querySelector('input[name="role"]:checked').value;
  document.getElementById("bloodGroupBox").classList.toggle("hide", role === "staff" || role === "admin");
  document.getElementById("lastDonatedBox").classList.toggle("hide", role !== "donor");
  document.getElementById("areaBox").classList.toggle("hide", role === "admin");
  document.getElementById("hospitalGroup").classList.toggle("hide", role !== "staff");
  document.getElementById("codeGroup").classList.toggle("hide", role !== "admin");
}
for (var i = 0; i < roleRadios.length; i++) roleRadios[i].addEventListener("change", updateFields);
updateFields();

document.getElementById("registerForm").addEventListener("submit", function (e) {
  e.preventDefault();
  var form = this;

  var role = document.querySelector('input[name="role"]:checked').value;
  var name = document.getElementById("name").value.trim();
  var email = document.getElementById("email").value.trim().toLowerCase();
  var phone = document.getElementById("phone").value.trim();
  var hospital = document.getElementById("hospital").value.trim();
  var bloodGroup = document.getElementById("bloodGroup").value;
  var area = document.getElementById("area").value;
  var lastDonated = document.getElementById("lastDonated").value;
  var adminCode = document.getElementById("adminCode").value;
  var password = document.getElementById("password").value;
  var confirm = document.getElementById("confirm").value;
  var terms = document.getElementById("terms").checked;

  if (name.length < 3) {
    showMsg("Enter your full name (at least 3 letters)", "error");
    return;
  }
  if (!/^\S+@\S+\.\S+$/.test(email)) {
    showMsg("Enter a valid email address", "error");
    return;
  }
  if (!/^01[3-9][0-9]{8}$/.test(phone)) {
    showMsg("Enter a valid phone number like 01700000000", "error");
    return;
  }
  if (role === "staff" && hospital.length < 3) {
    showMsg("Enter the hospital or blood bank name", "error");
    return;
  }
  if (role === "donor" && lastDonated !== "" && new Date(lastDonated) > new Date()) {
    showMsg("Last donation date cannot be in the future", "error");
    return;
  }
  if (role === "admin" && adminCode === "") {
    showMsg("Enter the admin access code", "error");
    return;
  }
  if (password.length < 8) {
    showMsg("Password must be at least 8 characters", "error");
    return;
  }
  if (password !== confirm) {
    showMsg("Passwords do not match", "error");
    return;
  }
  if (!terms) {
    showMsg("Please tick the agreement box", "error");
    return;
  }

  sendForm(form, "auth/register", function (res) {
    if (res.success) {
      showMsg("Account created! Taking you to login...", "success");
      window.location.href = res.redirect;
    } else {
      showMsg(res.message, "error");
    }
  });
});
