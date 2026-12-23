function search() {
  var form = document.getElementById("searchForm");
  var params = { group: form.group.value, area: form.area.value, searched: 1 };
  if (document.getElementById("onlyAvailable").checked) params.only = 1;

  api("recipient/findDonors", { params: params }).then(function (res) {
    if (!res.success) { toast(res.message, "error"); return; }
    document.getElementById("resultTitle").textContent = res.title;
    document.getElementById("donorGrid").innerHTML = res.html;
  });
}
document.getElementById("searchForm").addEventListener("submit", function (e) {
  e.preventDefault();
  search();
});

document.getElementById("group").addEventListener("change", search);
document.getElementById("area").addEventListener("change", search);
document.getElementById("onlyAvailable").addEventListener("change", search);

document.getElementById("donorGrid").addEventListener("click", function (e) {
  var reportId = e.target.getAttribute("data-report");
  var donorId = e.target.getAttribute("data-id");

  if (reportId) {
    openModal(
      "<h3>Report " + esc(e.target.getAttribute("data-name")) + "</h3>" +
      "<p>Tell the admin what is wrong with this donor.</p>" +
      '<div id="msg" class="msg"></div>' +
      '<form id="reportForm" novalidate>' +
        '<input type="hidden" name="donor_id" value="' + esc(reportId) + '">' +
        '<div class="form-group"><textarea id="reason" name="reason" rows="4" placeholder="Example: the phone is always off, fake profile..."></textarea></div>' +
        '<div class="modal-actions"><button type="button" class="btn light" id="cancelBtn">Cancel</button><button type="submit" class="btn">Send report</button></div>' +
      "</form>"
    );
    document.getElementById("cancelBtn").onclick = closeModal;
    document.getElementById("reportForm").onsubmit = function (ev) {
      ev.preventDefault();
      if (document.getElementById("reason").value.trim().length < 10) {
        showMsg("Write at least 10 letters so the admin can understand", "error");
        return;
      }
      sendForm(this, "recipient/report", function (res) {
        if (res.success) { closeModal(); toast(res.message); } else { showMsg(res.message, "error"); }
      });
    };
    return;
  }

  if (donorId) {
    openModal(
      "<h3>Request blood from " + esc(e.target.getAttribute("data-name")) + "</h3>" +
      "<p>" + esc(e.target.getAttribute("data-group")) + " donor in " + esc(e.target.getAttribute("data-area")) + ". Only this donor will be notified.</p>" +
      '<div id="msg" class="msg"></div>' +
      '<form id="directForm" novalidate>' +
        '<input type="hidden" name="donor_id" value="' + esc(donorId) + '">' +
        '<div class="form-group"><label>Hospital</label><input type="text" id="hospital" name="hospital" placeholder="City Care Hospital"></div>' +
        '<div class="row-2">' +
          '<div class="form-group"><label>Units needed</label><select name="units"><option>1</option><option>2</option><option>3</option><option>4</option></select></div>' +
          '<div class="form-group"><label>Needed within</label><select name="hours"><option value="6">6 hours</option><option value="24">24 hours</option><option value="72">3 days</option></select></div>' +
        "</div>" +
        '<div class="modal-actions"><button type="button" class="btn light" id="cancelBtn">Cancel</button><button type="submit" class="btn">Send request</button></div>' +
      "</form>"
    );
    document.getElementById("cancelBtn").onclick = closeModal;
    document.getElementById("directForm").onsubmit = function (ev) {
      ev.preventDefault();
      if (document.getElementById("hospital").value.trim().length < 3) {
        showMsg("Enter the hospital name", "error");
        return;
      }
      sendForm(this, "recipient/directRequest", function (res) {
        if (res.success) { closeModal(); toast(res.message); } else { showMsg(res.message, "error"); }
      });
    };
  }
});
