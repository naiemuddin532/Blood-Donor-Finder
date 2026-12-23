document.getElementById("loginForm").addEventListener("submit", function (e) {
  e.preventDefault();
  var email = document.getElementById("email").value.trim();
  var password = document.getElementById("password").value;

  if (email === "" || password === "") { showMsg("Please enter your email and password", "error"); return; }
  if (!/^\S+@\S+\.\S+$/.test(email)) { showMsg("Enter a valid email address", "error"); return; }

  sendForm(this, "auth/login", function (res) {
    if (res.success) {
      showMsg(res.message, "success");
      window.location.href = res.redirect;
    } else {
      showMsg(res.message, "error");
    }
  });
});
